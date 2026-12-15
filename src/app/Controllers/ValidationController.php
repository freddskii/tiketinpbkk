<?php

namespace App\Controllers;

use App\Services\TicketService;

/** QR validation / check-in for admin, organizer (own events) and officer (assigned events). */
class ValidationController extends BaseController
{
    public function scan()
    {
        $ids    = scoped_event_ids();
        $events = db_connect()->table('events')->select('id, event_name, event_date')->where('status', 'published')->orderBy('event_date');
        $recap  = db_connect()->table('e_tickets et')->select("e.event_name, COUNT(*) AS issued, SUM(et.status = 'used') AS used", false)
            ->join('booking_items bi', 'bi.id = et.booking_item_id')->join('bookings b', 'b.id = bi.booking_id')->join('events e', 'e.id = b.event_id')
            ->where('et.status !=', 'cancelled')->groupBy('e.id, e.event_name');
        if ($ids !== null) {
            $events->whereIn('id', $ids);
            $recap->whereIn('e.id', $ids);
        }

        return view('officer/scan', ['events' => $events->get()->getResultArray(), 'recap' => $recap->get()->getResultArray(), 'history' => $this->rows(10)]);
    }

    public function checkIn()
    {
        $eventId = (int) $this->request->getPost('event_id');
        if (! can_checkin_event($eventId)) {
            $res = ['ok' => false, 'message' => 'REJECTED: you are not assigned to this event.'];
        } else {
            $res = (new TicketService())->checkin((string) $this->request->getPost('token'), $eventId, user_id());
        }

        return $this->response->setJSON($res + ['csrf' => csrf_hash()]); // the CSRF token changes on each request
    }

    public function history()
    {
        return view('officer/history', ['history' => $this->rows(500)]);
    }

    /** Accepted and rejected scans: own scans plus those for events in the user's scope. */
    private function rows(int $limit): array
    {
        $ids = scoped_event_ids();
        $q   = db_connect()->table('check_ins ci')
            ->select('ci.checkin_time, ci.status, et.ticket_code, et.attendee_name, e.event_name, u.name AS officer')
            ->join('users u', 'u.id = ci.officer_id')
            ->join('e_tickets et', 'et.id = ci.e_ticket_id', 'left')->join('booking_items bi', 'bi.id = et.booking_item_id', 'left')
            ->join('bookings b', 'b.id = bi.booking_id', 'left')->join('events e', 'e.id = b.event_id', 'left')
            ->orderBy('ci.id', 'DESC')->limit($limit);
        if ($ids !== null) {
            $q->groupStart()->whereIn('e.id', $ids)->orWhere('ci.officer_id', user_id())->groupEnd();
        }

        return $q->get()->getResultArray();
    }
}
