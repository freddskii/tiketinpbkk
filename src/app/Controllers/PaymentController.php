<?php

namespace App\Controllers;

use App\Services\PaymentService;
use App\Services\TicketService;

class PaymentController extends BaseController
{
    // ---- Customer
    public function create()
    {
        $b = db_connect()->table('bookings')->where('booking_code', (string) $this->request->getPost('booking_code'))->where('user_id', user_id())->get()->getRowArray();
        $svc = new PaymentService();
        $p   = $b ? $svc->create($b, (string) $this->request->getPost('method')) : null;
        if (! $p) {
            return redirect()->back()->with('error', 'This booking can no longer be paid (expired, cancelled or already paid).');
        }

        if ($svc->usesMidtrans()) {
            $url = $svc->midtransRedirect($p);

            return $url ? redirect()->to($url)
                : redirect()->back()->with('error', 'The payment gateway cannot be reached. Please try again, or contact the organizer to confirm manually.');
        }

        return redirect()->to('/customer/payments/' . $p['payment_reference']);
    }

    public function show(string $ref)
    {
        $p = $this->own($ref);

        return view('customer/payment', ['p' => $p, 'b' => db_connect()->table('bookings')->where('id', $p['booking_id'])->get()->getRowArray()]);
    }

    /** Sandbox gateway buttons: sends a signed callback through the same processing path as the webhook. */
    public function simulate(string $ref)
    {
        if (! config('Tiketin')->simulatorEnabled()) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        $p = $this->own($ref);
        $s = $this->request->getPost('result') === 'paid' ? 'paid' : 'failed';
        [$code, $msg] = (new PaymentService())->simulate($p, $s);
        $this->deliver((int) $p['booking_id'], $msg);

        return redirect()->to('/customer/payments/' . $ref)->with($code === 200 ? 'success' : 'error', "Gateway: {$msg}");
    }

    /** E-tickets are mailed only after the payment transaction has been committed. */
    private function deliver(int $bookingId, string $result): void
    {
        if ($result === 'Paid, tickets issued') {
            (new TicketService())->email($bookingId);
        }
    }

    // ---- Gateway webhook: no session; trust comes only from the HMAC signature
    public function webhook()
    {
        $raw = (string) $this->request->getBody();
        [$code, $msg] = (new PaymentService())->handleCallback($raw, $this->request->getHeaderLine('X-Signature'));
        if ($msg === 'Paid, tickets issued') {
            $d   = json_decode($raw, true);
            $ref = (string) ($d['payment_reference'] ?? $d['order_id'] ?? '');
            $p   = db_connect()->table('payments')->where('payment_reference', $ref)->get()->getRowArray();
            $this->deliver((int) ($p['booking_id'] ?? 0), $msg);
        }

        return $this->response->setStatusCode($code)->setJSON(['message' => $msg]);
    }

    // ---- Admin / organizer
    public function adminIndex()
    {
        $ids = scoped_event_ids();
        $q   = db_connect()->table('payments p')->select('p.*, b.booking_code, b.status AS booking_status, e.event_name')
            ->join('bookings b', 'b.id = p.booking_id')->join('events e', 'e.id = b.event_id')->orderBy('p.id', 'DESC');
        if ($ids !== null) {
            $q->whereIn('e.id', $ids);
        }

        return view('admin/payments', ['payments' => $q->get()->getResultArray()]);
    }

    /** Manual confirmation, the fallback when the gateway cannot be reached (PRD 4.5). */
    public function confirm(int $id)
    {
        $p = db_connect()->table('payments p')->select('p.*, b.event_id')->join('bookings b', 'b.id = p.booking_id')->where('p.id', $id)->get()->getRowArray();
        if (! $p || ! can_manage_event((int) $p['event_id'])) {
            return service('response')->setStatusCode(403)->setBody('403 Forbidden');
        }
        if ($p['payment_status'] !== 'pending') {
            return redirect()->back()->with('error', 'Only a pending payment can be confirmed.');
        }
        [$code, $msg] = (new PaymentService())->simulate($p, 'paid');
        log_activity('payment.manual', "Payment {$p['payment_reference']}: {$msg}");
        $this->deliver((int) $p['booking_id'], $msg);

        return redirect()->back()->with($code === 200 ? 'success' : 'error', $msg);
    }

    /** FR-070: Super Admin records a refund with its reason. */
    public function refund(int $id)
    {
        [$ok, $msg] = (new PaymentService())->refund($id, (string) $this->request->getPost('reason'));

        return redirect()->back()->with($ok ? 'success' : 'error', $msg);
    }

    private function own(string $ref): array
    {
        $p = db_connect()->table('payments p')->select('p.*')->join('bookings b', 'b.id = p.booking_id')
            ->where('p.payment_reference', $ref)->where('b.user_id', user_id())->get()->getRowArray();
        if (! $p) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        return $p;
    }
}
