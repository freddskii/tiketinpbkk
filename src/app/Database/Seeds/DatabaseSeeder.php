<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;
use RuntimeException;

/** Demo data. Every demo account uses the password "password123"; never run this on a public server. */
class DatabaseSeeder extends Seeder
{
    public function run()
    {
        if (ENVIRONMENT === 'production') {
            throw new RuntimeException('Demo accounts must not be seeded in production. Use: php spark tiketin:admin');
        }
        $this->call(ReferenceSeeder::class);
        if ($this->db->table('users')->countAllResults() > 0) {
            return; // already seeded
        }

        $now  = date('Y-m-d H:i:s');
        $hash = password_hash('password123', PASSWORD_DEFAULT);
        $role = array_column($this->db->table('roles')->get()->getResultArray(), 'id', 'role_name');
        $ids  = [];
        foreach ([['admin', 'Super Admin'], ['organizer', 'Organizer One'], ['officer', 'Officer One'], ['customer', 'Customer One']] as [$key, $name]) {
            $this->db->table('users')->insert([
                'role_id' => $role[$key], 'name' => $name, 'email' => "{$key}@tiketin.test", 'password' => $hash,
                'status' => 'active', 'created_at' => $now, 'updated_at' => $now,
            ]);
            $ids[$key] = $this->db->insertID();
        }

        $cat    = array_column($this->db->table('event_categories')->get()->getResultArray(), 'id', 'category_name');
        $day    = static fn (int $n) => date('Y-m-d', strtotime("{$n} days"));
        $moment = static fn (int $n) => date('Y-m-d H:i:s', strtotime("{$n} days"));
        $events = [
            ['Seminar & Workshop', 'Tech Seminar 2027', 'tech-seminar-2027', 'A full-day seminar on web, cloud and AI.', 30, '09:00', '16:00', 'Grand Ballroom', 'Jl. Raya No. 1, Surabaya', 'published',
                [['Early Bird', 100000, 10, 5, -10, 20], ['Regular', 150000, 100, 5, -1, 29], ['VIP', 250000, 2, 4, -1, 29]]],
            ['Concert & Performance', 'Jazz Night Live', 'jazz-night-live', 'An evening of live jazz under the stars.', 45, '19:00', '22:30', 'City Park Stage', 'Jl. Taman Kota No. 5, Surabaya', 'published',
                [['Regular', 200000, 200, 6, -1, 44]]],
            ['Education', 'Draft Workshop', 'draft-workshop', 'Not published yet.', 60, '10:00', '12:00', 'Room 101', 'Campus Street 10', 'draft',
                [['Regular', 50000, 30, 3, -1, 59]]],
        ];
        foreach ($events as [$category, $name, $slug, $description, $in, $start, $end, $venue, $address, $status, $tickets]) {
            $this->db->table('events')->insert([
                'organizer_id' => $ids['organizer'], 'category_id' => $cat[$category], 'event_name' => $name, 'slug' => $slug,
                'description' => $description, 'event_date' => $day($in), 'start_time' => $start, 'end_time' => $end,
                'venue' => $venue, 'address' => $address, 'status' => $status, 'created_at' => $now, 'updated_at' => $now,
            ]);
            $eventId = $this->db->insertID();
            foreach ($tickets as [$ticket, $price, $quota, $max, $from, $to]) {
                $this->db->table('ticket_categories')->insert([
                    'event_id' => $eventId, 'ticket_name' => $ticket, 'price' => $price, 'quota' => $quota,
                    'max_per_order' => $max, 'sale_start' => $moment($from), 'sale_end' => $moment($to), 'status' => 'active',
                ]);
            }
            if ($status === 'published') {
                $this->db->table('event_officers')->insert(['event_id' => $eventId, 'officer_id' => $ids['officer'], 'assigned_at' => $now]);
            }
        }
    }
}
