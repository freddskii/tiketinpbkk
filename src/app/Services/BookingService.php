<?php

namespace App\Services;

use DomainException;
use Throwable;

/** Booking creation, stock reservation and expiry. All stock changes are atomic conditional UPDATEs. */
class BookingService
{
    /**
     * @param array<int,int>                                     $qty   ticket_category_id => quantity
     * @param array{name:string,email:string,phone:?string,attendees?:string,referral?:string} $buyer attendees: one "Name, email" per line
     */
    public function create(int $userId, int $eventId, array $qty, array $buyer): array
    {
        $this->expireOverdue();
        $cfg = config('Tiketin');
        $now = date('Y-m-d H:i:s');
        $db  = db_connect();

        $event = $db->table('events')->where('id', $eventId)->where('status', 'published')->where('deleted_at', null)->get()->getRowArray();
        if (! $event) {
            return ['ok' => false, 'error' => 'Event is not available.'];
        }

        $items    = [];
        $subtotal = 0;
        ksort($qty); // always lock ticket rows in the same order, so two bookings cannot deadlock
        foreach ($qty as $tcId => $q) {
            $q = (int) $q;
            if ($q === 0) {
                continue;
            }
            $tc = $db->table('ticket_categories')->where('id', (int) $tcId)->where('event_id', $eventId)->where('deleted_at', null)->get()->getRowArray();
            if ($q < 0 || ! $tc || $tc['status'] !== 'active') {
                return ['ok' => false, 'error' => 'Invalid ticket selection.'];
            }
            if ($now < $tc['sale_start'] || $now > $tc['sale_end']) {
                return ['ok' => false, 'error' => "{$tc['ticket_name']} is not on sale right now."];
            }
            if ($q > (int) $tc['max_per_order']) {
                return ['ok' => false, 'error' => "Maximum {$tc['max_per_order']} {$tc['ticket_name']} tickets per order."];
            }
            $avail = (int) $tc['quota'] - (int) $tc['reserved_qty'] - (int) $tc['sold_qty'];
            if ($q > $avail) {
                return ['ok' => false, 'error' => "Only {$avail} {$tc['ticket_name']} ticket(s) left."];
            }
            $items[] = ['id' => (int) $tc['id'], 'qty' => $q, 'price' => (float) $tc['price'], 'name' => $tc['ticket_name']];
            $subtotal += (float) $tc['price'] * $q;
        }
        if (! $items) {
            return ['ok' => false, 'error' => 'Select at least one ticket.'];
        }

        $attendees = $this->parseAttendees($buyer['attendees'] ?? '', $buyer);
        $fee       = $cfg->adminFee;
        $referral  = strtoupper(trim($buyer['referral'] ?? ''));
        $referrals = new ReferralService();
        $discount  = $referral === '' ? 0 : $referrals->discount($subtotal);
        $total     = $subtotal + $fee - $discount; // Total = (price x qty) + admin fee - discount
        $code      = 'TKT-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(4)));

        try {
            Tx::run(static function ($db) use ($items, $attendees, $code, $userId, $eventId, $buyer, $now, $subtotal, $fee, $total, $cfg, $referral, $referrals, $discount) {
                $referrer = $referral === '' ? null : $referrals->redeem($userId, $referral);
                foreach ($items as $it) {
                    // Atomic reservation: succeeds only while reserved + sold + qty <= quota
                    $db->query(
                        "UPDATE ticket_categories SET reserved_qty = reserved_qty + ? WHERE id = ? AND status = 'active' AND reserved_qty + sold_qty + ? <= quota",
                        [$it['qty'], $it['id'], $it['qty']]
                    );
                    if ($db->affectedRows() < 1) {
                        throw new DomainException("{$it['name']} just sold out or not enough stock left.");
                    }
                }
                $db->table('bookings')->insert([
                    'booking_code' => $code, 'user_id' => $userId, 'event_id' => $eventId,
                    'booker_name' => $buyer['name'], 'booker_email' => $buyer['email'], 'booker_phone' => ($buyer['phone'] ?? '') ?: null,
                    'booking_date' => $now, 'subtotal' => $subtotal, 'admin_fee' => $fee, 'discount' => $discount, 'total_amount' => $total,
                    'referral_code' => $referrer ? $referral : null, 'referrer_id' => $referrer,
                    'status' => 'pending', 'expired_at' => date('Y-m-d H:i:s', time() + $cfg->paymentMinutes * 60),
                    'created_at' => $now, 'updated_at' => $now,
                ]);
                $bookingId = $db->insertID();
                $seat      = 0;
                foreach ($items as $it) {
                    $db->table('booking_items')->insert([
                        'booking_id' => $bookingId, 'ticket_category_id' => $it['id'], 'quantity' => $it['qty'],
                        'unit_price' => $it['price'], 'subtotal' => $it['price'] * $it['qty'], // price snapshot
                        'attendees' => json_encode(array_slice($attendees, $seat, $it['qty'])),
                    ]);
                    $seat += $it['qty'];
                }
            });
        } catch (DomainException $e) {
            return ['ok' => false, 'error' => $e->getMessage()];
        } catch (Throwable $e) {
            log_message('error', 'Booking failed: ' . $e->getMessage());

            return ['ok' => false, 'error' => 'Could not create booking, please try again.'];
        }
        log_activity('booking.create', "Booking {$code} total " . rupiah($total), $userId);

        return ['ok' => true, 'code' => $code];
    }

    /** @return list<array{name:string,email:string}> one entry per "Name, email" line */
    private function parseAttendees(string $text, array $buyer): array
    {
        $list = [];
        foreach (preg_split('/\R/', trim($text), -1, PREG_SPLIT_NO_EMPTY) as $line) {
            [$name, $email] = array_map('trim', explode(',', $line, 2)) + [1 => ''];
            $list[]         = [
                'name'  => mb_substr($name ?: $buyer['name'], 0, 100),
                'email' => filter_var($email, FILTER_VALIDATE_EMAIL) ? mb_substr($email, 0, 191) : $buyer['email'],
            ];
        }

        return $list;
    }

    /** FR-034: expire pending bookings past their deadline and release stock. Run by `php spark booking:expire` and lazily. */
    public function expireOverdue(): int
    {
        $rows = db_connect()->table('bookings')->select('id')->where('status', 'pending')->where('expired_at <', date('Y-m-d H:i:s'))->get()->getResultArray();
        $n    = 0;
        foreach ($rows as $r) {
            $n += $this->release((int) $r['id'], 'expired') ? 1 : 0;
        }

        return $n;
    }

    /** Move a pending booking to expired/cancelled and give the reserved stock back (only once). */
    public function release(int $bookingId, string $newStatus): bool
    {
        try {
            return Tx::run(static function ($db) use ($bookingId, $newStatus) {
                $db->query("UPDATE bookings SET status = ?, updated_at = ? WHERE id = ? AND status = 'pending'", [$newStatus, date('Y-m-d H:i:s'), $bookingId]);
                if ($db->affectedRows() < 1) {
                    return false;
                }
                foreach ($db->table('booking_items')->where('booking_id', $bookingId)->orderBy('ticket_category_id')->get()->getResultArray() as $it) {
                    $db->query('UPDATE ticket_categories SET reserved_qty = reserved_qty - ? WHERE id = ?', [$it['quantity'], $it['ticket_category_id']]);
                }
                $db->query("UPDATE payments SET payment_status = 'expired' WHERE booking_id = ? AND payment_status = 'pending'", [$bookingId]);

                return true;
            });
        } catch (Throwable $e) {
            log_message('error', 'Release failed: ' . $e->getMessage());

            return false;
        }
    }
}
