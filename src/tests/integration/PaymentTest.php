<?php

namespace Tests\integration;

use App\Services\PaymentService;

/** TC-08..11 and TC-20: callbacks, idempotency and refunds. */
final class PaymentTest extends TiketinTestCase
{
    public function testSignedCallbackPaysAndIssuesOneTicketPerSeat(): void
    {
        [$booking, $payment] = $this->order([self::VIP => 2], "Ani, ani@example.com\nBayu");

        $this->assertSame([200, 'Paid, tickets issued'], $this->gatewayCallback($this->paidCallback($payment)));
        $this->assertSame('paid', $this->row('bookings', (int) $booking['id'])['status']);
        $tickets = $this->db->table('e_tickets')->orderBy('id')->get()->getResultArray();
        $this->assertSame(['Ani', 'Bayu'], array_column($tickets, 'attendee_name'));
        $this->assertSame(['ani@example.com', 'budi@example.com'], array_column($tickets, 'attendee_email'));
        $this->assertSame(64, strlen($tickets[0]['qr_token']));
        $this->assertSame('2', (string) $this->row('ticket_categories', self::VIP)['sold_qty']);
    }

    public function testBadSignatureAndWrongAmountAreRejected(): void
    {
        [$booking, $payment] = $this->order([self::VIP => 1]);

        $this->assertSame(401, $this->gatewayCallback($this->paidCallback($payment), 'forged')[0]);
        $this->assertSame(422, $this->gatewayCallback(['amount' => 1] + $this->paidCallback($payment))[0]);
        $this->assertSame('pending', $this->row('bookings', (int) $booking['id'])['status']);
        $this->assertSame(2, $this->db->table('payment_logs')->countAllResults());
    }

    public function testRepeatedCallbacksNeverAddTickets(): void
    {
        [, $payment] = $this->order([self::VIP => 2]);
        $this->gatewayCallback($this->paidCallback($payment));

        $this->assertSame([200, 'Duplicate event ignored'], $this->gatewayCallback($this->paidCallback($payment)));
        $this->assertSame([200, 'Payment already processed'], $this->gatewayCallback($this->paidCallback($payment, 'EVT-2')));
        $this->assertSame(2, $this->db->table('e_tickets')->countAllResults());
    }

    public function testACallbackThatFailedToProcessCanBeRetried(): void
    {
        [$booking, $payment] = $this->order([self::VIP => 1]);
        $this->db->query('RENAME TABLE e_tickets TO e_tickets_away');

        try {
            $failed = $this->gatewayCallback($this->paidCallback($payment));
        } finally {
            $this->db->query('RENAME TABLE e_tickets_away TO e_tickets');
        }
        $this->assertSame(500, $failed[0]);
        $this->assertSame('pending', $this->row('bookings', (int) $booking['id'])['status']);
        $this->assertSame('1', (string) $this->row('ticket_categories', self::VIP)['reserved_qty']);

        $this->assertSame([200, 'Paid, tickets issued'], $this->gatewayCallback($this->paidCallback($payment)));
    }

    public function testPaymentAfterTheDeadlineIssuesNoTicketAndCanBeRefunded(): void
    {
        [$booking, $payment] = $this->order([self::VIP => 1]);
        $this->db->table('bookings')->where('id', $booking['id'])->update(['expired_at' => '2020-01-01 00:00:00']);

        $this->assertStringContainsString('refund', $this->gatewayCallback($this->paidCallback($payment))[1]);
        $this->assertSame(0, $this->db->table('e_tickets')->countAllResults());
        $this->assertTrue((new PaymentService())->refund((int) $payment['id'], 'Paid too late')[0]);
        $this->assertSame('refunded', $this->row('payments', (int) $payment['id'])['payment_status']);
    }

    public function testRefundCancelsTicketsAndReturnsStock(): void
    {
        [$booking, $payment] = $this->order([self::VIP => 2]);
        $this->gatewayCallback($this->paidCallback($payment));

        $this->assertFalse((new PaymentService())->refund((int) $payment['id'], ' ')[0]);
        $this->assertTrue((new PaymentService())->refund((int) $payment['id'], 'Customer asked')[0]);
        $this->assertSame('refunded', $this->row('bookings', (int) $booking['id'])['status']);
        $this->assertSame('0', (string) $this->row('ticket_categories', self::VIP)['sold_qty']);
        $this->assertSame(2, $this->db->table('e_tickets')->where('status', 'cancelled')->countAllResults());
        $this->assertFalse((new PaymentService())->refund((int) $payment['id'], 'again')[0]);
    }

    public function testMidtransNotificationIsVerifiedWithTheServerKey(): void
    {
        config('Tiketin')->midtransServerKey = 'SB-Mid-server-test';
        [$booking, $payment]                 = $this->order([self::VIP => 1]);

        $note = [
            'order_id' => $payment['payment_reference'], 'status_code' => '200', 'gross_amount' => $payment['amount'],
            'transaction_id' => 'abc', 'transaction_status' => 'settlement',
        ];
        $sign = static fn (string $key) => hash('sha512', $note['order_id'] . $note['status_code'] . $note['gross_amount'] . $key);

        $this->assertSame(401, $this->gatewayCallback($note + ['signature_key' => $sign('wrong-key')], '')[0]);
        $this->assertSame(200, $this->gatewayCallback($note + ['signature_key' => $sign('SB-Mid-server-test')], '')[0]);
        $this->assertSame('paid', $this->row('bookings', (int) $booking['id'])['status']);
    }
}
