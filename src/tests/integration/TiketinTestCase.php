<?php

namespace Tests\integration;

use App\Database\Seeds\DatabaseSeeder;
use App\Services\BookingService;
use App\Services\PaymentService;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;

/** Every test starts from freshly migrated and seeded tables in the tiketin_test database. */
abstract class TiketinTestCase extends CIUnitTestCase
{
    use DatabaseTestTrait;

    protected $namespace = 'App';
    protected $refresh   = true;
    protected $seed      = DatabaseSeeder::class;
    protected $basePath  = APPPATH . 'Database';

    protected const SEMINAR    = 1;
    protected const EARLY_BIRD = 1;
    protected const REGULAR    = 2;
    protected const VIP        = 3;
    protected const OFFICER    = 3;
    protected const CUSTOMER   = 4;

    protected function setUp(): void
    {
        parent::setUp();
        helper('tiketin');
        config('Tiketin')->webhookSecret = 'test-secret';
        config('Email')->SMTPHost        = '';
        config('Tiketin')->midtransServerKey = '';
    }

    /** @return array{0:array,1:array} booking row and a pending payment for it */
    protected function order(array $qty, string $attendees = ''): array
    {
        $res = (new BookingService())->create(self::CUSTOMER, self::SEMINAR, $qty, [
            'name' => 'Budi', 'email' => 'budi@example.com', 'phone' => null, 'attendees' => $attendees,
        ]);
        $this->assertTrue($res['ok'], $res['error'] ?? '');
        $booking = $this->db->table('bookings')->where('booking_code', $res['code'])->get()->getRowArray();

        return [$booking, (new PaymentService())->create($booking, 'QRIS')];
    }

    protected function row(string $table, int $id): array
    {
        return $this->db->table($table)->where('id', $id)->get()->getRowArray();
    }

    /** @return array{0:int,1:string} */
    protected function gatewayCallback(array $data, ?string $signature = null): array
    {
        $raw     = json_encode($data);
        $service = new PaymentService();

        return $service->handleCallback($raw, $signature ?? $service->sign($raw));
    }

    protected function paidCallback(array $payment, string $eventId = 'EVT-1'): array
    {
        return ['gateway_event_id' => $eventId, 'payment_reference' => $payment['payment_reference'], 'amount' => (int) $payment['amount'], 'status' => 'paid'];
    }
}
