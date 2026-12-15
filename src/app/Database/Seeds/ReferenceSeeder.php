<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/** Roles and event categories: needed in every environment, safe to run repeatedly. */
class ReferenceSeeder extends Seeder
{
    public function run()
    {
        if ($this->db->table('roles')->countAllResults() === 0) {
            $this->db->table('roles')->insertBatch([
                ['role_name' => 'admin', 'description' => 'Super Admin'],
                ['role_name' => 'organizer', 'description' => 'Event Organizer'],
                ['role_name' => 'officer', 'description' => 'Ticket Officer'],
                ['role_name' => 'customer', 'description' => 'Customer'],
            ]);
        }
        if ($this->db->table('event_categories')->countAllResults() === 0) {
            $names = ['Seminar & Workshop', 'Concert & Performance', 'Education', 'Festival & Exhibition', 'Community'];
            $this->db->table('event_categories')->insertBatch(array_map(static fn ($n) => ['category_name' => $n], $names));
        }
    }
}
