<?php

namespace App\Services;

use CodeIgniter\Database\Exceptions\DatabaseException;
use DomainException;
use Throwable;

/**
 * Payment attempts, gateway callbacks and refunds.
 *
 * Two gateways share one processing path: the built-in simulator (HMAC signature in X-Signature) and
 * Midtrans sandbox (signature_key in the body), which is used when payment.serverKey is set.
 */
class PaymentService
{
    public const METHODS = ['Virtual Account', 'QRIS', 'E-Wallet', 'Bank Transfer'];

    private const MIDTRANS_SNAP = 'https://app.sandbox.midtrans.com/snap/v1/transactions';

    public function usesMidtrans(): bool
    {
        return config('Tiketin')->midtransServerKey !== '';
    }

    public function sign(string $raw): string
    {
        $secret = config('Tiketin')->webhookSecret;

        return $secret === '' ? '' : hash_hmac('sha256', $raw, $secret);
    }

    /** FR-037: a booking may have several payment attempts. */
    public function create(array $booking, string $method): ?array
    {
        if ($booking['status'] !== 'pending' || $booking['expired_at'] < date('Y-m-d H:i:s') || ! in_array($method, self::METHODS, true)) {
            return null;
        }
        $db  = db_connect();
        $ref = 'PAY-' . strtoupper(bin2hex(random_bytes(8)));
        $db->table('payments')->insert([
            'booking_id' => $booking['id'], 'payment_reference' => $ref, 'payment_method' => $method,
            'amount' => $booking['total_amount'], 'payment_status' => 'pending', 'created_at' => date('Y-m-d H:i:s'),
        ]);

        return $db->table('payments')->where('payment_reference', $ref)->get()->getRowArray();
    }

    /** URL of the Midtrans Snap payment page for this attempt, or null if Midtrans cannot be reached. */
    public function midtransRedirect(array $payment): ?string
    {
        try {
            $response = service('curlrequest')->post(self::MIDTRANS_SNAP, [
                'auth'        => [config('Tiketin')->midtransServerKey, ''],
                'headers'     => ['Accept' => 'application/json'],
                'json'        => ['transaction_details' => ['order_id' => $payment['payment_reference'], 'gross_amount' => (int) $payment['amount']]],
                'timeout'     => 10,
                'http_errors' => false,
            ]);
            $body = json_decode((string) $response->getBody(), true);
            if ($response->getStatusCode() === 201 && ! empty($body['redirect_url'])) {
                return $body['redirect_url'];
            }
            log_message('error', 'Midtrans refused the transaction: ' . $response->getStatusCode() . ' ' . $response->getBody());
        } catch (Throwable $e) {
            log_message('error', 'Midtrans unreachable: ' . $e->getMessage());
        }

        return null;
    }

    /** Sandbox simulator / manual confirmation: build a signed callback and push it through the same verified path. */
    public function simulate(array $payment, string $status): array
    {
        $raw = json_encode([
            'gateway_event_id'  => 'EVT-' . bin2hex(random_bytes(12)),
            'payment_reference' => $payment['payment_reference'],
            'amount'            => (int) $payment['amount'],
            'status'            => $status, // paid | failed | expired
        ]);

        return $this->process($raw, json_decode($raw, true), true);
    }

    /** Entry point of POST /webhooks/payment. @return array{0:int,1:string} HTTP status + message */
    public function handleCallback(string $raw, string $signature): array
    {
        $d = json_decode($raw, true);
        $d = is_array($d) ? $d : [];

        if (isset($d['signature_key'])) {
            return $this->handleMidtrans($raw, $d);
        }
        $expected = $this->sign($raw);

        return $this->process($raw, $d, $expected !== '' && $signature !== '' && hash_equals($expected, $signature));
    }

    /** @see https://docs.midtrans.com/docs/https-notification-webhooks */
    private function handleMidtrans(string $raw, array $d): array
    {
        $key   = config('Tiketin')->midtransServerKey;
        $field = static fn (string $k) => is_scalar($d[$k] ?? null) ? (string) $d[$k] : '';
        $valid = $key !== '' && hash_equals(
            hash('sha512', $field('order_id') . $field('status_code') . $field('gross_amount') . $key),
            $field('signature_key')
        );
        $status = match ($field('transaction_status')) {
            'settlement'     => 'paid',
            'capture'        => $field('fraud_status') === 'accept' ? 'paid' : 'pending',
            'deny', 'cancel', 'failure' => 'failed',
            'expire'         => 'expired',
            default          => 'pending',
        };

        return $this->process($raw, [
            'gateway_event_id'  => $field('transaction_id') . ':' . $field('transaction_status'),
            'payment_reference' => $field('order_id'),
            'amount'            => $field('gross_amount'),
            'status'            => $status,
        ], $valid);
    }

    /**
     * The log row and the state change are committed together: if processing fails, nothing is recorded as
     * processed and the gateway's retry is handled normally.
     */
    private function process(string $raw, array $d, bool $valid): array
    {
        $db      = db_connect();
        $eventId = is_scalar($d['gateway_event_id'] ?? null) ? mb_substr((string) $d['gateway_event_id'], 0, 100) : null;
        $ref     = is_scalar($d['payment_reference'] ?? null) ? (string) $d['payment_reference'] : '';
        $payment = $ref === '' ? null : $db->table('payments')->where('payment_reference', $ref)->get()->getRowArray();
        $log     = [
            'payment_id' => $payment['id'] ?? null, 'gateway_event_id' => $eventId, 'signature_valid' => $valid ? 1 : 0,
            'processed_at' => date('Y-m-d H:i:s'),
            // the column is JSON; a body that is not valid JSON is still kept for investigation
            'payload' => json_validate($raw) ? $raw : json_encode(['invalid_body' => mb_scrub(substr($raw, 0, 2000))]),
        ];

        if (! $valid) {
            $db->table('payment_logs')->insert($log);

            return [401, 'Invalid signature'];
        }

        try {
            return Tx::run(function ($db) use ($d, $payment, $log) {
                $db->table('payment_logs')->insert($log); // unique index rejects a replayed event

                return $this->apply($db, $d, $payment);
            });
        } catch (DatabaseException $e) {
            if ($e->getCode() === 1062) {
                return [200, 'Duplicate event ignored'];
            }
            log_message('error', 'Callback processing failed: ' . $e->getMessage());
        } catch (Throwable $e) {
            log_message('error', 'Callback processing failed: ' . $e->getMessage());
        }

        return [500, 'Processing error'];
    }

    private function apply($db, array $d, ?array $payment): array
    {
        if (! $payment) {
            return [404, 'Unknown payment reference'];
        }
        if (! is_numeric($d['amount'] ?? null) || (float) $d['amount'] !== (float) $payment['amount']) {
            return [422, 'Amount mismatch'];
        }
        $status = $d['status'] ?? '';
        if ($status === 'pending') {
            return [200, 'Waiting for payment'];
        }
        if (! in_array($status, ['paid', 'failed', 'expired'], true)) {
            return [422, 'Unknown status'];
        }
        if ($status !== 'paid') { // FR-043: the attempt ends; the booking stays pending until its own deadline
            $db->query("UPDATE payments SET payment_status = ? WHERE id = ? AND payment_status = 'pending'", [$status, $payment['id']]);

            return [200, 'Payment marked ' . $status];
        }

        $now = date('Y-m-d H:i:s');
        $bid = (int) $payment['booking_id'];
        $db->query("UPDATE payments SET payment_status = 'paid', paid_at = ?, updated_at = ? WHERE id = ? AND payment_status IN ('pending','expired','failed')", [$now, $now, $payment['id']]);
        if ($db->affectedRows() < 1) {
            return [200, 'Payment already processed'];
        }
        // The deadline is checked here too, in case the expiry job has not run yet.
        $db->query("UPDATE bookings SET status = 'paid', updated_at = ? WHERE id = ? AND status = 'pending' AND expired_at >= ?", [$now, $bid, $now]);
        if ($db->affectedRows() < 1) {
            log_activity('payment.late', "Payment {$payment['payment_reference']} received for booking #{$bid} that can no longer be paid: refund needed");

            return [200, 'Booking can no longer be paid; flagged for refund'];
        }
        foreach ($db->table('booking_items')->where('booking_id', $bid)->orderBy('ticket_category_id')->get()->getResultArray() as $it) {
            $db->query('UPDATE ticket_categories SET reserved_qty = reserved_qty - ?, sold_qty = sold_qty + ? WHERE id = ?', [$it['quantity'], $it['quantity'], $it['ticket_category_id']]);
        }
        $db->query("UPDATE payments SET payment_status = 'expired' WHERE booking_id = ? AND id <> ? AND payment_status = 'pending'", [$bid, $payment['id']]);
        (new TicketService())->issue($bid);
        log_activity('payment.paid', "Payment {$payment['payment_reference']} -> booking #{$bid} paid");

        return [200, 'Paid, tickets issued'];
    }

    /**
     * FR-070. A paid booking with unused tickets is refunded in full (tickets cancelled, stock returned).
     * A payment that arrived too late only changes the payment, because no ticket or stock is attached to it.
     *
     * @return array{0:bool,1:string}
     */
    public function refund(int $paymentId, string $reason): array
    {
        $reason = trim($reason);
        if ($reason === '') {
            return [false, 'A refund reason is required.'];
        }

        try {
            return Tx::run(static function ($db) use ($paymentId, $reason) {
                $p = $db->query('SELECT * FROM payments WHERE id = ? FOR UPDATE', [$paymentId])->getRowArray();
                if (! $p || $p['payment_status'] !== 'paid') {
                    throw new DomainException('Only a paid payment can be refunded.');
                }
                $b   = $db->query('SELECT * FROM bookings WHERE id = ? FOR UPDATE', [$p['booking_id']])->getRowArray();
                $now = date('Y-m-d H:i:s');
                // Is this the payment that settled the booking? (a second or late payment is money only)
                $settled = $db->table('payments')->where('booking_id', $b['id'])->where('payment_status', 'paid')
                    ->orderBy('paid_at')->orderBy('id')->get()->getRowArray();

                if ($b['status'] === 'paid' && (int) $settled['id'] === $paymentId) {
                    $items = $db->table('booking_items')->where('booking_id', $b['id'])->orderBy('ticket_category_id')->get()->getResultArray();
                    $ids   = array_column($items, 'id');
                    $db->query("UPDATE e_tickets SET status = 'cancelled' WHERE booking_item_id IN ? AND status = 'valid'", [$ids]);
                    if ($db->table('e_tickets')->whereIn('booking_item_id', $ids)->where('status', 'used')->countAllResults() > 0) {
                        throw new DomainException('A ticket of this booking was already used, so it cannot be refunded.');
                    }
                    foreach ($items as $it) {
                        $db->query('UPDATE ticket_categories SET sold_qty = sold_qty - ? WHERE id = ?', [$it['quantity'], $it['ticket_category_id']]);
                    }
                    $db->query("UPDATE bookings SET status = 'refunded', updated_at = ? WHERE id = ?", [$now, $b['id']]);
                }
                $db->query("UPDATE payments SET payment_status = 'refunded', refunded_at = ?, refund_note = ?, updated_at = ? WHERE id = ?", [$now, mb_substr($reason, 0, 255), $now, $paymentId]);
                log_activity('payment.refund', "Payment {$p['payment_reference']}: {$reason}");

                return [true, 'Refund recorded.'];
            });
        } catch (DomainException $e) {
            return [false, $e->getMessage()];
        } catch (Throwable $e) {
            log_message('error', 'Refund failed: ' . $e->getMessage());

            return [false, 'Could not record the refund, please try again.'];
        }
    }
}
