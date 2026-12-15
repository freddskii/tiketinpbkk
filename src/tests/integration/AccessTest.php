<?php

namespace Tests\integration;

use CodeIgniter\Test\FeatureTestTrait;

/** TC-16, TC-17: role and ownership checks. */
final class AccessTest extends TiketinTestCase
{
    use FeatureTestTrait;

    public function testGuestsAreSentToLogin(): void
    {
        $this->get('customer/bookings')->assertRedirectTo(site_url('login'));
    }

    public function testEachRoleStaysInItsOwnArea(): void
    {
        $customer = ['user_id' => self::CUSTOMER, 'role' => 'customer'];

        $this->withSession($customer)->get('admin/users')->assertStatus(403);
        $this->withSession($customer)->get('officer/scan')->assertStatus(403);
        $this->withSession(['user_id' => self::OFFICER, 'role' => 'officer'])->get('organizer/events')->assertStatus(403);
    }

    public function testTheRoleComesFromTheDatabaseNotTheSession(): void
    {
        $this->withSession(['user_id' => self::CUSTOMER, 'role' => 'admin'])->get('admin/users')->assertStatus(403);
    }

    public function testOrganizersCannotOpenEachOthersEvents(): void
    {
        $this->db->table('users')->insert(['role_id' => 2, 'name' => 'Other', 'email' => 'o2@example.com', 'password' => 'x', 'status' => 'active']);
        $other = ['user_id' => $this->db->insertID(), 'role' => 'organizer'];

        $this->withSession($other)->get('organizer/events/1/edit')->assertStatus(403);
        $this->withSession($other)->get('organizer/events/1/tickets')->assertStatus(403);
    }
}
