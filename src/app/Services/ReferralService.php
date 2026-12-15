<?php

namespace App\Services;

use CodeIgniter\Database\Exceptions\DatabaseException;
use DomainException;

/**
 * Referral codes. A customer shares their code; another customer gets a discount with it.
 * Nobody can use their own code, and an account gets the discount only once
 * (an expired or cancelled booking does not count).
 */
class ReferralService
{
    /** The customer's own code, created the first time it is needed. */
    public function codeFor(int $userId): string
    {
        $db = db_connect();
        for ($try = 0; $try < 5; $try++) {
            $code = $db->table('users')->select('referral_code')->where('id', $userId)->get()->getRow()->referral_code;
            if ($code !== null) {
                return $code;
            }
            try {
                $db->table('users')->where('id', $userId)->where('referral_code', null)->update(['referral_code' => strtoupper(bin2hex(random_bytes(4)))]);
            } catch (DatabaseException $e) {
                // another account already has this code: try a new one
            }
        }

        return (string) $db->table('users')->select('referral_code')->where('id', $userId)->get()->getRow()->referral_code;
    }

    /**
     * Returns the owner of a code the buyer may use. Call it inside a transaction: the buyer's row is locked,
     * so two bookings made at the same moment cannot both get the discount.
     */
    public function redeem(int $buyerId, string $code): int
    {
        $db = db_connect();
        $db->query('SELECT id FROM ' . $db->prefixTable('users') . ' WHERE id = ? FOR UPDATE', [$buyerId]);

        $owner = $db->table('users u')->select('u.id')->join('roles r', 'r.id = u.role_id')
            ->where('u.referral_code', $code)->where('u.status', 'active')->where('r.role_name', 'customer')->get()->getRow();
        if (! $owner || config('Tiketin')->referralPercent <= 0) {
            throw new DomainException('That referral code is not valid.');
        }
        if ((int) $owner->id === $buyerId) {
            throw new DomainException('You cannot use your own referral code.');
        }
        if ($db->table('bookings')->where('user_id', $buyerId)->where('referrer_id IS NOT NULL')->whereIn('status', ['pending', 'paid'])->countAllResults() > 0) {
            throw new DomainException('You have already used a referral discount.');
        }

        return (int) $owner->id;
    }

    public function discount(float $subtotal): int
    {
        $cfg = config('Tiketin');

        return (int) min(floor($subtotal * $cfg->referralPercent / 100), $cfg->referralMaxDiscount);
    }

    /** How many paid bookings used this customer's code. */
    public function paidUses(int $userId): int
    {
        return db_connect()->table('bookings')->where('referrer_id', $userId)->where('status', 'paid')->countAllResults();
    }
}
