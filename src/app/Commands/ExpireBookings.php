<?php

namespace App\Commands;

use App\Services\BookingService;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/** php spark booking:expire - run every minute (the Docker "scheduler" container or cron). Pages also expire lazily. */
class ExpireBookings extends BaseCommand
{
    protected $group       = 'TIKETIN';
    protected $name        = 'booking:expire';
    protected $description = 'Expire overdue pending bookings and release their reserved stock.';

    public function run(array $params)
    {
        helper('tiketin');
        CLI::write('Expired bookings: ' . (new BookingService())->expireOverdue());
    }
}
