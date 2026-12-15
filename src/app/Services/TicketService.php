<?php

namespace App\Services;

use Dompdf\Dompdf;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\PngWriter;

/** E-ticket issuing, QR code, PDF, email and atomic check-in. */
class TicketService
{
    /** Base query: one row per e-ticket with booking, event and category info. */
    public function query()
    {
        return db_connect()->table('e_tickets et')
            ->select('et.*, b.booking_code, b.status AS booking_status, b.user_id, e.id AS event_id, e.status AS event_status, e.event_name, e.event_date, e.start_time, e.end_time, e.venue, e.address, tc.ticket_name')
            ->join('booking_items bi', 'bi.id = et.booking_item_id')
            ->join('bookings b', 'b.id = bi.booking_id')
            ->join('events e', 'e.id = b.event_id')
            ->join('ticket_categories tc', 'tc.id = bi.ticket_category_id');
    }

    /** FR-045..047: one e-ticket per seat, each with a unique code and a random QR token. Idempotent per booking. */
    public function issue(int $bookingId): int
    {
        $db = db_connect();
        $b  = $db->table('bookings')->where('id', $bookingId)->get()->getRowArray();
        if (! $b || $this->query()->where('b.id', $bookingId)->countAllResults() > 0) {
            return 0;
        }
        $issued = 0;
        foreach ($db->table('booking_items')->where('booking_id', $bookingId)->orderBy('id')->get()->getResultArray() as $it) {
            $attendees = json_decode((string) $it['attendees'], true) ?: [];
            for ($n = 0; $n < (int) $it['quantity']; $n++, $issued++) {
                $db->table('e_tickets')->insert([
                    'booking_item_id' => $it['id'],
                    'ticket_code'     => 'TK-' . strtoupper(bin2hex(random_bytes(6))),
                    'attendee_name'   => $attendees[$n]['name'] ?? $b['booker_name'],
                    'attendee_email'  => $attendees[$n]['email'] ?? $b['booker_email'],
                    'qr_token'        => bin2hex(random_bytes(32)), // unguessable, not the ticket number
                    'status'          => 'valid',
                    'issued_at'       => date('Y-m-d H:i:s'),
                ]);
            }
        }

        return $issued;
    }

    public function qr(string $token): string
    {
        return (new PngWriter())->write(new QrCode($token, size: 220, margin: 5))->getDataUri();
    }

    /** FR-049: PDF with every field required by the PRD (code, booking, attendee, event, date, venue, category, QR, status). */
    public function pdf(array $tickets): string
    {
        foreach ($tickets as &$t) {
            $t['qr'] = $this->qr($t['qr_token']);
        }
        $pdf = new Dompdf();
        $pdf->loadHtml(view('tickets/pdf', ['tickets' => $tickets]));
        $pdf->setPaper('A5', 'portrait');
        $pdf->render();

        return $pdf->output();
    }

    /** FR-050: sends one mail per attendee address. Never breaks the payment flow. */
    public function email(int $bookingId): void
    {
        $config = config('Email');
        if ($config->SMTPHost === '') {
            return;
        }

        try {
            $byAddress = [];
            foreach ($this->query()->where('b.id', $bookingId)->get()->getResultArray() as $t) {
                $byAddress[$t['attendee_email']][] = $t;
            }
            foreach ($byAddress as $address => $tickets) {
                $mail = service('email', null, false);
                $mail->clear(true);
                $mail->setFrom($config->fromEmail ?: 'no-reply@tiketin.test', $config->fromName ?: 'TIKETIN');
                $mail->setTo($address);
                $mail->setSubject('Your TIKETIN e-tickets - ' . $tickets[0]['event_name']);
                $mail->setMessage('Thank you! Your e-tickets are attached. Booking ' . $tickets[0]['booking_code']);
                $mail->attach($this->pdf($tickets), 'attachment', 'tickets-' . $tickets[0]['booking_code'] . '.pdf', 'application/pdf');
                $mail->send(false) || log_message('error', 'E-ticket email was not sent for booking #' . $bookingId);
            }
        } catch (\Throwable $e) {
            log_message('error', 'E-ticket email failed: ' . $e->getMessage());
        }
    }

    /** FR-052..059: validate a scanned token for the selected event. Every attempt is recorded. */
    public function checkin(string $token, int $eventId, int $officerId): array
    {
        $t = $this->query()->where('et.qr_token', trim($token))->get()->getRowArray();
        if (! $t) {
            return $this->reject(null, $officerId, 'INVALID: ticket not found.');
        }
        $info = ['code' => $t['ticket_code'], 'attendee' => $t['attendee_name'], 'event' => $t['event_name'], 'category' => $t['ticket_name']];
        $id   = (int) $t['id'];
        $why  = match (true) {
            (int) $t['event_id'] !== $eventId     => "REJECTED: ticket is for another event ({$t['event_name']}).",
            $t['event_status'] === 'cancelled'    => 'REJECTED: the event was cancelled.',
            $t['booking_status'] !== 'paid'       => 'REJECTED: booking is not paid.',
            $t['status'] === 'cancelled'          => 'REJECTED: ticket was cancelled.',
            $t['status'] === 'used'               => 'REJECTED: already used at ' . $this->usedAt($id) . '.',
            default                               => null,
        };
        if ($why !== null) {
            return $this->reject($id, $officerId, $why, $info);
        }

        try {
            $done = Tx::run(static function ($db) use ($id, $officerId) {
                // atomic: only one of two simultaneous scans can flip valid -> used
                $db->query("UPDATE e_tickets SET status = 'used' WHERE id = ? AND status = 'valid'", [$id]);
                if ($db->affectedRows() < 1) {
                    return false;
                }
                $db->table('check_ins')->insert(['e_ticket_id' => $id, 'officer_id' => $officerId, 'checkin_time' => date('Y-m-d H:i:s'), 'status' => 'success']);

                return true;
            });
        } catch (\Throwable $e) {
            log_message('error', 'Check-in failed: ' . $e->getMessage());

            return ['ok' => false, 'message' => 'Error while checking in, please retry.', 'ticket' => $info];
        }
        if (! $done) {
            return $this->reject($id, $officerId, 'REJECTED: already used at ' . $this->usedAt($id) . '.', $info);
        }
        log_activity('checkin', "Ticket {$t['ticket_code']} (event #{$eventId})", $officerId);

        return ['ok' => true, 'message' => 'VALID: check-in successful.', 'ticket' => $info + ['time' => date('H:i:s')]];
    }

    private function reject(?int $ticketId, int $officerId, string $message, ?array $info = null): array
    {
        db_connect()->table('check_ins')->insert(['e_ticket_id' => $ticketId, 'officer_id' => $officerId, 'checkin_time' => date('Y-m-d H:i:s'), 'status' => 'rejected']);

        return ['ok' => false, 'message' => $message] + ($info ? ['ticket' => $info] : []);
    }

    private function usedAt(int $ticketId): string
    {
        $r = db_connect()->table('check_ins')->where('e_ticket_id', $ticketId)->where('status', 'success')->get()->getRowArray();

        return $r['checkin_time'] ?? 'an earlier time';
    }
}
