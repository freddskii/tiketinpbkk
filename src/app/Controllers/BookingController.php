<?php

namespace App\Controllers;

use App\Services\BookingService;

class BookingController extends BaseController
{
    // ---- Customer
    public function index()
    {
        (new BookingService())->expireOverdue();
        $rows = db_connect()->query('SELECT b.*, e.event_name FROM bookings b JOIN events e ON e.id = b.event_id WHERE b.user_id = ? ORDER BY b.id DESC', [user_id()])->getResultArray();

        return view('customer/bookings', ['bookings' => $rows]);
    }

    public function store()
    {
        $rules = [
            'event_id' => 'required|is_natural_no_zero',
            'name'     => 'required|min_length[3]|max_length[100]',
            'email'    => 'required|valid_email|max_length[191]',
            'phone'    => 'permit_empty|max_length[20]|regex_match[/^[0-9+\- ]+$/]',
            'referral_code' => 'permit_empty|max_length[12]|alpha_numeric',
        ];
        $back = redirect()->back()->withInput();
        if (! $this->validate($rules)) {
            return $back->with('errors', $this->validator->getErrors());
        }
        // Prices/totals are NEVER read from the form: only ticket ids and quantities are.
        $qty = array_map('intval', (array) $this->request->getPost('qty'));
        $res = (new BookingService())->create(user_id(), (int) $this->request->getPost('event_id'), $qty, [
            'name' => $this->request->getPost('name'), 'email' => $this->request->getPost('email'),
            'phone' => $this->request->getPost('phone'), 'attendees' => trim((string) $this->request->getPost('attendees')),
            'referral' => (string) $this->request->getPost('referral_code'),
        ]);
        if (! $res['ok']) {
            return $back->with('error', $res['error']);
        }

        return redirect()->to('/customer/bookings/' . $res['code'])->with('success', 'Booking created. Please pay within the deadline.');
    }

    public function show(string $code)
    {
        (new BookingService())->expireOverdue();
        $b = $this->own($code);
        $db = db_connect();

        return view('customer/booking_detail', [
            'b' => $b,
            'event' => $db->table('events')->where('id', $b['event_id'])->get()->getRowArray(),
            'items' => $db->query('SELECT bi.*, tc.ticket_name FROM booking_items bi JOIN ticket_categories tc ON tc.id = bi.ticket_category_id WHERE bi.booking_id = ?', [$b['id']])->getResultArray(),
            'payments' => $db->table('payments')->where('booking_id', $b['id'])->orderBy('id', 'DESC')->get()->getResultArray(),
            'methods' => \App\Services\PaymentService::METHODS,
        ]);
    }

    public function cancel(string $code)
    {
        $b = $this->own($code);
        $ok = (new BookingService())->release((int) $b['id'], 'cancelled');
        if ($ok) {
            log_activity('booking.cancel', $code);
        }

        return redirect()->to('/customer/bookings')->with($ok ? 'success' : 'error', $ok ? 'Booking cancelled and stock released.' : 'Only pending bookings can be cancelled.');
    }

    // ---- Admin / organizer (own events only)
    public function adminIndex()
    {
        (new BookingService())->expireOverdue();
        $ids = scoped_event_ids();
        $b   = db_connect()->table('bookings b')->select('b.*, e.event_name')->join('events e', 'e.id = b.event_id')->orderBy('b.id', 'DESC');
        if ($ids !== null) {
            $b->whereIn('e.id', $ids);
        }
        if ($s = $this->request->getGet('status')) {
            $b->where('b.status', $s);
        }

        return view('admin/bookings', ['bookings' => $b->get()->getResultArray(), 'status' => $s]);
    }

    /** Ownership check: a customer can only open their own bookings (404 otherwise, no information leak). */
    private function own(string $code): array
    {
        $b = db_connect()->table('bookings')->where('booking_code', $code)->where('user_id', user_id())->get()->getRowArray();
        if (! $b) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        return $b;
    }
}
