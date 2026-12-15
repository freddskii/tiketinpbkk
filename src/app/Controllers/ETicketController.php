<?php

namespace App\Controllers;

use App\Services\TicketService;

class ETicketController extends BaseController
{
    public function index()
    {
        $svc  = new TicketService();
        $rows = $svc->query()->where('b.user_id', user_id())->where('b.status', 'paid')->orderBy('et.id', 'DESC')->get()->getResultArray();
        foreach ($rows as &$r) {
            $r['qr'] = $svc->qr($r['qr_token']);
        }

        return view('customer/tickets', ['tickets' => $rows]);
    }

    public function pdf(string $code)
    {
        $svc = new TicketService();
        $t   = $svc->query()->where('et.ticket_code', $code)->where('b.user_id', user_id())->where('b.status', 'paid')->get()->getRowArray();
        if (! $t) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound(); // someone else's ticket -> 404
        }

        return $this->response->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', 'attachment; filename="ticket-' . $code . '.pdf"')->setBody($svc->pdf([$t]));
    }

    public function adminIndex()
    {
        $ids = scoped_event_ids();
        $q   = (new TicketService())->query()->orderBy('et.id', 'DESC');
        if ($ids !== null) {
            $q->whereIn('e.id', $ids);
        }

        return view('admin/etickets', ['tickets' => $q->get()->getResultArray()]);
    }
}
