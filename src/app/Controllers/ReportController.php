<?php

namespace App\Controllers;

use App\Services\ReportService;

class ReportController extends BaseController
{
    public function index()
    {
        $ids = scoped_event_ids();
        $q   = db_connect()->table('events')->select('id, event_name')->orderBy('event_name');
        if ($ids !== null) {
            $q->whereIn('id', $ids);
        }

        return view('admin/reports', ['types' => ReportService::TYPES, 'events' => $q->get()->getResultArray(), 'f' => $this->filters()]);
    }

    public function event(int $eventId)
    {
        if (! can_manage_event($eventId)) {
            return service('response')->setStatusCode(403)->setBody('403 Forbidden');
        }

        return redirect()->to('/' . area() . '/reports?event_id=' . $eventId);
    }

    public function export(string $type, string $format)
    {
        $svc = new ReportService();
        $r   = in_array($format, ['pdf', 'xlsx'], true) ? $svc->data($type, $this->filters(), scoped_event_ids()) : null;
        if (! $r) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        log_activity('report.export', "{$type}.{$format}");
        $name = "tiketin-{$type}-" . date('Ymd');

        return $format === 'pdf'
            ? $this->response->setHeader('Content-Type', 'application/pdf')->setHeader('Content-Disposition', "attachment; filename=\"{$name}.pdf\"")->setBody($svc->pdf($r))
            : $this->response->setHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')->setHeader('Content-Disposition', "attachment; filename=\"{$name}.xlsx\"")->setBody($svc->xlsx($r));
    }

    private function filters(): array
    {
        $g = $this->request->getGet();
        $ok = static fn ($d) => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $d) ? $d : '';

        return ['from' => $ok($g['from'] ?? ''), 'to' => $ok($g['to'] ?? ''), 'event_id' => (int) ($g['event_id'] ?? 0)];
    }
}
