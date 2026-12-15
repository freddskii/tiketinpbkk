<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Referral codes: every customer can own one, and a booking remembers which one gave its discount. */
class AddReferralCodes extends Migration
{
    public function up()
    {
        $users    = $this->db->prefixTable('users');
        $bookings = $this->db->prefixTable('bookings');
        $this->db->query("ALTER TABLE {$users} ADD referral_code VARCHAR(12) NULL UNIQUE AFTER phone");
        $this->db->query("ALTER TABLE {$bookings}
            ADD referral_code VARCHAR(12) NULL AFTER discount,
            ADD referrer_id BIGINT UNSIGNED NULL AFTER referral_code,
            ADD CONSTRAINT fk_bookings_referrer FOREIGN KEY (referrer_id) REFERENCES {$users}(id)");
    }

    public function down()
    {
        $this->db->query('ALTER TABLE ' . $this->db->prefixTable('bookings') . ' DROP FOREIGN KEY fk_bookings_referrer, DROP COLUMN referrer_id, DROP COLUMN referral_code');
        $this->db->query('ALTER TABLE ' . $this->db->prefixTable('users') . ' DROP COLUMN referral_code');
    }
}
