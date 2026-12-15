<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/** TIKETIN business settings. Override in .env, e.g. tiketin.adminFee = 7500 */
class Tiketin extends BaseConfig
{
    public int $adminFee       = 5000; // Rp, added to every booking
    public int $paymentMinutes = 15;   // payment deadline after a booking is created

    /** Referral discount: percent of the ticket subtotal, up to the maximum (Rp). 0 percent turns it off. */
    public int $referralPercent     = 10;
    public int $referralMaxDiscount = 50000;

    /** Shared secret for HMAC-signed callbacks of the generic webhook. Empty = such callbacks are rejected. */
    public string $webhookSecret = '';

    /** Midtrans sandbox server key (payment.serverKey). Empty = the built-in payment simulator is used. */
    public string $midtransServerKey = '';

    /** Allow the simulator buttons when CI_ENVIRONMENT=production (for a demo without a gateway account). */
    public bool $allowSimulator = false;

    public function __construct()
    {
        parent::__construct();
        $this->midtransServerKey = (string) env('payment.serverKey', $this->midtransServerKey);
    }

    public function simulatorEnabled(): bool
    {
        return $this->midtransServerKey === '' && (ENVIRONMENT !== 'production' || $this->allowSimulator);
    }
}
