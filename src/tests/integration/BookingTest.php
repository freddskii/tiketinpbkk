<?php

namespace Tests\integration;

use App\Services\BookingService;

/** TC-05..07, TC-11, TC-22 and the price rule of PRD 6.3. */
final class BookingTest extends TiketinTestCase
{
    public function testTotalIncludesAdminFeeAndStockIsReserved(): void
    {
        [$booking] = $this->order([self::VIP => 2]);

        $this->assertSame('505000.00', $booking['total_amount']);
        $this->assertSame('pending', $booking['status']);
        $this->assertSame('2', (string) $this->row('ticket_categories', self::VIP)['reserved_qty']);
    }

    public function testBookingMoreThanTheRemainingStockChangesNothing(): void
    {
        $res = (new BookingService())->create(self::CUSTOMER, self::SEMINAR, [self::VIP => 3], ['name' => 'Budi', 'email' => 'b@example.com', 'phone' => null]);

        $this->assertFalse($res['ok']);
        $this->assertSame('0', (string) $this->row('ticket_categories', self::VIP)['reserved_qty']);
        $this->assertSame(0, $this->db->table('bookings')->countAllResults());
    }

    public function testMaximumPerOrderIsEnforced(): void
    {
        $res = (new BookingService())->create(self::CUSTOMER, self::SEMINAR, [self::REGULAR => 6], ['name' => 'Budi', 'email' => 'b@example.com', 'phone' => null]);

        $this->assertStringContainsString('Maximum', $res['error']);
    }

    public function testExpiryReleasesStockOnce(): void
    {
        [$booking, $payment] = $this->order([self::REGULAR => 3]);
        $this->db->table('bookings')->where('id', $booking['id'])->update(['expired_at' => '2020-01-01 00:00:00']);

        $this->assertSame(1, (new BookingService())->expireOverdue());
        $this->assertSame(0, (new BookingService())->expireOverdue());
        $this->assertSame('expired', $this->row('bookings', (int) $booking['id'])['status']);
        $this->assertSame('expired', $this->row('payments', (int) $payment['id'])['payment_status']);
        $this->assertSame('0', (string) $this->row('ticket_categories', self::REGULAR)['reserved_qty']);
    }

    public function testCancellingAPendingBookingReleasesStock(): void
    {
        [$booking] = $this->order([self::REGULAR => 1]);

        $this->assertTrue((new BookingService())->release((int) $booking['id'], 'cancelled'));
        $this->assertFalse((new BookingService())->release((int) $booking['id'], 'cancelled'));
        $this->assertSame('0', (string) $this->row('ticket_categories', self::REGULAR)['reserved_qty']);
    }
}
