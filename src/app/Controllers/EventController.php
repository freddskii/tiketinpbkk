<?php

namespace App\Controllers;

use App\Models\EventModel;

/** Public pages: homepage, event list (search + filter), event detail. */
class EventController extends BaseController
{
    private function base()
    {
        // Only published events are visible to the public; "from" price + availability are computed per event.
        return (new EventModel())->select("events.*, c.category_name,
                (SELECT MIN(price) FROM ticket_categories t WHERE t.event_id = events.id AND t.status = 'active' AND t.deleted_at IS NULL) AS min_price,
                (SELECT COALESCE(SUM(quota - reserved_qty - sold_qty),0) FROM ticket_categories t WHERE t.event_id = events.id AND t.status = 'active') AS available", false)
            ->join('event_categories c', 'c.id = events.category_id')
            ->where('events.status', 'published')->where('events.deleted_at', null);
    }

    public function home()
    {
        return view('home', [
            'upcoming'   => $this->base()->where('events.event_date >=', date('Y-m-d'))->orderBy('events.event_date')->findAll(6),
            'newest'     => $this->base()->orderBy('events.id', 'DESC')->findAll(3),
            'categories' => db_connect()->table('event_categories')->get()->getResultArray(),
        ]);
    }

    public function index()
    {
        $q   = trim((string) $this->request->getGet('q'));
        $cat = (int) $this->request->getGet('category');
        $b   = $this->base();
        if ($q !== '') {
            $b->groupStart()->like('events.event_name', $q)->orLike('events.venue', $q)->groupEnd();
        }
        if ($cat) {
            $b->where('events.category_id', $cat);
        }
        if ($d = $this->request->getGet('date')) {
            $b->where('events.event_date >=', $d);
        }

        return view('events/index', [
            'events' => $b->orderBy('events.event_date')->findAll(), 'q' => $q, 'cat' => $cat, 'date' => $d,
            'categories' => db_connect()->table('event_categories')->get()->getResultArray(),
        ]);
    }

    public function show(string $slug)
    {
        $event = $this->base()->where('events.slug', $slug)->first(); // drafts/archived -> 404
        if (! $event) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        $tickets = db_connect()->table('ticket_categories')->where('event_id', $event['id'])->where('status', 'active')->where('deleted_at', null)->orderBy('price')->get()->getResultArray();

        $email = user_id() ? (db_connect()->table('users')->where('id', user_id())->get()->getRow()->email ?? '') : '';

        return view('events/show', ['event' => $event, 'tickets' => $tickets, 'now' => date('Y-m-d H:i:s'), 'email' => $email]);
    }
}
