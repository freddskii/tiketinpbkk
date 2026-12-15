<?php

namespace App\Controllers;

use App\Models\EventModel;
use App\Services\BookingService;

/** Event, ticket category and officer-assignment management (admin: all events, organizer: own events). */
class AdminEventController extends BaseController
{
    public function index()
    {
        $b = db_connect()->table('events e')->select('e.*, c.category_name, u.name AS organizer')
            ->join('event_categories c', 'c.id = e.category_id')->join('users u', 'u.id = e.organizer_id')->orderBy('e.event_date', 'DESC');
        if (user_role() === 'organizer') {
            $b->where('e.organizer_id', user_id());
        }

        return view('admin/events', ['events' => $b->get()->getResultArray()]);
    }

    public function form(?int $id = null)
    {
        $event = $id ? (new EventModel())->find($id) : null;
        if ($id && (! $event || ! can_manage_event($id))) {
            return $this->forbidden();
        }
        $db = db_connect();

        return view('admin/event_form', [
            'event' => $event, 'categories' => $db->table('event_categories')->get()->getResultArray(),
            'organizers' => user_role() === 'admin' ? $db->table('users')->select('id, name')->where('role_id', role_id('organizer'))->get()->getResultArray() : [],
        ]);
    }

    public function save(int $id = 0)
    {
        if ($id && ! can_manage_event($id)) {
            return $this->forbidden();
        }
        $rules = [
            'event_name'  => 'required|min_length[3]|max_length[150]',
            'category_id' => 'required|is_natural_no_zero',
            'event_date'  => 'required|valid_date[Y-m-d]',
            'start_time'  => 'required|regex_match[/^\d{2}:\d{2}(:\d{2})?$/]',
            'end_time'    => 'required|regex_match[/^\d{2}:\d{2}(:\d{2})?$/]',
            'venue'       => 'required|max_length[150]',
            'address'     => 'required|max_length[1000]',
            'status'      => 'required|in_list[draft,published,completed,cancelled,archived]',
            'description' => 'permit_empty',
        ];
        $file = $this->request->getFile('poster');
        $hasFile = $file && $file->getError() !== UPLOAD_ERR_NO_FILE;
        if ($hasFile) { // FR-011: size + real image + MIME + extension whitelist, stored under a random name
            $rules['poster'] = 'uploaded[poster]|max_size[poster,2048]|is_image[poster]|mime_in[poster,image/jpeg,image/png]|ext_in[poster,jpg,jpeg,png]';
        }
        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        if (strtotime($this->request->getPost('end_time')) <= strtotime($this->request->getPost('start_time'))) {
            return redirect()->back()->withInput()->with('errors', ['end_time' => 'End time must be after start time.']);
        }

        $data = $this->request->getPost(['event_name', 'category_id', 'event_date', 'start_time', 'end_time', 'venue', 'address', 'status', 'description']);
        $data['deleted_at']   = $data['status'] === 'archived' ? date('Y-m-d H:i:s') : null;
        $data['organizer_id'] = user_role() === 'admin' ? (int) ($this->request->getPost('organizer_id') ?: user_id()) : user_id();
        if ($hasFile) {
            $data['poster'] = $file->getRandomName();
            $file->move(FCPATH . 'uploads', $data['poster']);
        }
        $m = new EventModel();
        if ($id) {
            unset($data['organizer_id']); // ownership never changes on edit
            $m->update($id, $data);
        } else {
            $data['slug'] = $this->slug($data['event_name']);
            $m->insert($data);
        }
        log_activity($id ? 'event.update' : 'event.create', $data['event_name']);

        $note = $id && $data['status'] === 'cancelled' ? $this->cancelBookings($id) : '';

        return redirect()->to('/' . area() . '/events')->with('success', 'Event saved.' . $note);
    }

    /** FR-010: soft delete, so booking history stays intact. */
    public function archive(int $id)
    {
        if (! can_manage_event($id)) {
            return $this->forbidden();
        }
        (new EventModel())->update($id, ['status' => 'archived', 'deleted_at' => date('Y-m-d H:i:s')]);
        log_activity('event.archive', "Event #{$id}");

        return redirect()->to('/' . area() . '/events')->with('success', 'Event archived.');
    }

    /** Release unpaid bookings of a cancelled event; paid ones are refunded by the Super Admin. */
    private function cancelBookings(int $eventId): string
    {
        $bookings = db_connect()->table('bookings')->select('id, status')->where('event_id', $eventId)->whereIn('status', ['pending', 'paid'])->get()->getResultArray();
        $paid     = 0;
        foreach ($bookings as $b) {
            $b['status'] === 'paid' ? $paid++ : (new BookingService())->release((int) $b['id'], 'cancelled');
        }

        return $paid ? " {$paid} paid booking(s) still need a refund." : '';
    }

    // ---- Ticket categories + officer assignment
    public function tickets(int $eventId)
    {
        if (! can_manage_event($eventId)) {
            return $this->forbidden();
        }
        $db = db_connect();

        return view('admin/tickets', [
            'event'    => (new EventModel())->find($eventId),
            'tickets'  => $db->table('ticket_categories')->where('event_id', $eventId)->orderBy('id')->get()->getResultArray(),
            'officers' => $db->table('event_officers eo')->select('eo.id, u.name, u.email')->join('users u', 'u.id = eo.officer_id')->where('eo.event_id', $eventId)->get()->getResultArray(),
            'allOfficers' => $db->table('users')->select('id, name, email')->where('role_id', role_id('officer'))->where('status', 'active')->get()->getResultArray(),
        ]);
    }

    public function saveTicket(int $eventId, int $id = 0)
    {
        if (! can_manage_event($eventId)) {
            return $this->forbidden();
        }
        $rules = [
            'ticket_name' => 'required|max_length[100]', 'price' => 'required|is_natural', 'quota' => 'required|is_natural_no_zero',
            'max_per_order' => 'required|is_natural_no_zero', 'sale_start' => 'required', 'sale_end' => 'required', 'status' => 'required|in_list[active,inactive]',
        ];
        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        $data = $this->request->getPost(['ticket_name', 'price', 'quota', 'max_per_order', 'status']);
        foreach (['sale_start', 'sale_end'] as $k) {
            $ts = strtotime((string) $this->request->getPost($k));
            if (! $ts) {
                return redirect()->back()->withInput()->with('error', 'Invalid sale period.');
            }
            $data[$k] = date('Y-m-d H:i:s', $ts);
        }
        if ($data['sale_start'] >= $data['sale_end']) {
            return redirect()->back()->withInput()->with('error', 'Sale start must be before sale end.');
        }
        $table = db_connect()->table('ticket_categories');
        if ($id) {
            $t = $table->where('id', $id)->where('event_id', $eventId)->get()->getRowArray();
            if (! $t) {
                return $this->forbidden();
            }
            if ((int) $data['quota'] < (int) $t['reserved_qty'] + (int) $t['sold_qty']) { // never below what is already reserved/sold
                return redirect()->back()->withInput()->with('error', 'Quota cannot be lower than reserved + sold (' . ($t['reserved_qty'] + $t['sold_qty']) . ').');
            }
            db_connect()->table('ticket_categories')->where('id', $id)->update($data);
        } else {
            $table->insert($data + ['event_id' => $eventId]);
        }
        log_activity('ticket.save', "{$data['ticket_name']} (event #{$eventId})");

        return redirect()->back()->with('success', 'Ticket category saved.');
    }

    public function addOfficer(int $eventId)
    {
        $officer = (int) $this->request->getPost('officer_id');
        $valid   = db_connect()->table('users')->where('id', $officer)->where('role_id', role_id('officer'))->countAllResults() > 0;
        if (! can_manage_event($eventId) || ! $valid) {
            return $this->forbidden();
        }
        $exists = db_connect()->table('event_officers')->where('event_id', $eventId)->where('officer_id', $officer)->countAllResults();
        if (! $exists) {
            db_connect()->table('event_officers')->insert(['event_id' => $eventId, 'officer_id' => $officer, 'assigned_at' => date('Y-m-d H:i:s')]);
            log_activity('officer.assign', "Officer #{$officer} -> event #{$eventId}");
        }

        return redirect()->back()->with('success', 'Officer assigned.');
    }

    public function removeOfficer(int $eventId, int $assignmentId)
    {
        if (! can_manage_event($eventId)) {
            return $this->forbidden();
        }
        db_connect()->table('event_officers')->where('id', $assignmentId)->where('event_id', $eventId)->delete();

        return redirect()->back()->with('success', 'Officer removed.');
    }

    private function slug(string $name): string
    {
        $base = url_title($name, '-', true) ?: 'event';
        $slug = $base;
        for ($i = 2; (new EventModel())->where('slug', $slug)->countAllResults() > 0; $i++) {
            $slug = "{$base}-{$i}";
        }

        return $slug;
    }

    private function forbidden()
    {
        return service('response')->setStatusCode(403)->setBody('<h1>403 Forbidden</h1><p>This event is not yours.</p>');
    }
}
