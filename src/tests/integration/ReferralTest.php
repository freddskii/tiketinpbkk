<?php

namespace Tests\integration;

use App\Services\BookingService;
use App\Services\ReferralService;

final class ReferralTest extends TiketinTestCase
{
    private function friendsCode(): string
    {
        $this->db->table('users')->insert(['role_id' => 4, 'name' => 'Friend', 'email' => 'friend@example.com', 'password' => 'x', 'status' => 'active']);

        return (new ReferralService())->codeFor((int) $this->db->insertID());
    }

    private function book(string $code, array $qty = [self::VIP => 1]): array
    {
        return (new BookingService())->create(self::CUSTOMER, self::SEMINAR, $qty, [
            'name' => 'Budi', 'email' => 'budi@example.com', 'phone' => null, 'referral' => $code,
        ]);
    }

    private function booking(array $result): array
    {
        $this->assertTrue($result['ok'], $result['error'] ?? '');

        return $this->db->table('bookings')->where('booking_code', $result['code'])->get()->getRowArray();
    }

    public function testAFriendsCodeGivesTheDiscount(): void
    {
        $code    = $this->friendsCode();
        $booking = $this->booking($this->book(' ' . strtolower($code) . ' '));

        $this->assertSame('25000.00', $booking['discount']); // 10% of 250.000
        $this->assertSame('230000.00', $booking['total_amount']);
        $this->assertSame($code, $booking['referral_code']);
    }

    public function testTheDiscountStopsAtTheMaximum(): void
    {
        $booking = $this->booking($this->book($this->friendsCode(), [self::VIP => 2, self::REGULAR => 1]));

        $this->assertSame('50000.00', $booking['discount']);
    }

    public function testOwnAndUnknownCodesAreRefusedAndReserveNothing(): void
    {
        $own = (new ReferralService())->codeFor(self::CUSTOMER);

        $this->assertStringContainsString('own', $this->book($own)['error']);
        $this->assertStringContainsString('not valid', $this->book('NOPE1234')['error']);
        $this->assertSame('0', (string) $this->row('ticket_categories', self::VIP)['reserved_qty']);
        $this->assertSame(0, $this->db->table('bookings')->countAllResults());
    }

    public function testOneDiscountPerAccountUnlessTheBookingWasCancelled(): void
    {
        $code  = $this->friendsCode();
        $first = $this->booking($this->book($code, [self::REGULAR => 1]));

        $this->assertStringContainsString('already used', $this->book($code, [self::REGULAR => 1])['error']);

        (new BookingService())->release((int) $first['id'], 'cancelled');
        $this->assertTrue($this->book($code, [self::REGULAR => 1])['ok']);
    }
}
