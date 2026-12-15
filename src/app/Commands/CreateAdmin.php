<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/** php spark tiketin:admin - creates the first Super Admin on a server (no demo passwords). */
class CreateAdmin extends BaseCommand
{
    protected $group       = 'TIKETIN';
    protected $name        = 'tiketin:admin';
    protected $description = 'Create a Super Admin account with a password you choose.';

    public function run(array $params)
    {
        \Config\Database::seeder()->call('ReferenceSeeder');
        $name     = CLI::prompt('Name', null, 'required|min_length[3]');
        $email    = strtolower(CLI::prompt('E-mail', null, 'required|valid_email'));
        $password = CLI::prompt('Password (min 8 characters, shown while typing)', null, 'required|min_length[8]');

        $db = db_connect();
        if ($db->table('users')->where('email', $email)->countAllResults() > 0) {
            CLI::error('That e-mail is already registered.');

            return EXIT_ERROR;
        }
        $db->table('users')->insert([
            'role_id' => $db->table('roles')->where('role_name', 'admin')->get()->getRow()->id,
            'name' => $name, 'email' => $email, 'password' => password_hash($password, PASSWORD_DEFAULT),
            'status' => 'active', 'created_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s'),
        ]);
        CLI::write('Super Admin created.', 'green');
    }
}
