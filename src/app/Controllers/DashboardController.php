<?php

namespace App\Controllers;

use App\Services\BookingService;
use App\Services\ReportService;
use App\Services\TicketService;

class DashboardController extends BaseController
{
    public function index()
    {
        return view('admin/dashboard', ['s' => (new ReportService())->stats(scoped_event_ids())]);
    }

    public function customer()
    {
        (new BookingService())->expireOverdue();
        $db = db_connect();

        return view('customer/dashboard', [
            'counts'   => $db->query("SELECT COUNT(*) AS total, COALESCE(SUM(status = 'pending'), 0) AS pending, COALESCE(SUM(status = 'paid'), 0) AS paid FROM bookings WHERE user_id = ?", [user_id()])->getRowArray(),
            'recent'   => $db->query('SELECT b.*, e.event_name FROM bookings b JOIN events e ON e.id = b.event_id WHERE b.user_id = ? ORDER BY b.id DESC LIMIT 5', [user_id()])->getResultArray(),
            'upcoming' => (new TicketService())->query()->where('b.user_id', user_id())->where('b.status', 'paid')->where('et.status', 'valid')->where('e.event_date >=', date('Y-m-d'))->orderBy('e.event_date')->limit(5)->get()->getResultArray(),
        ]);
    }
}
