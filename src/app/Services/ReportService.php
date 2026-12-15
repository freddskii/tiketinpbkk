<?php

namespace App\Services;

use Dompdf\Dompdf;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/** Dashboard statistics + the 7 exportable reports (FR-061..068). $ids = event ids in scope (null = all, for admin). */
class ReportService
{
    public const TYPES = [
        'events' => 'Event list', 'sales' => 'Ticket sales', 'payments' => 'Payment transactions', 'revenue' => 'Revenue per event',
        'categories' => 'Sales per ticket category', 'participants' => 'Participant list', 'attendance' => 'Attendance',
    ];

    /** type => [select/from/base-where, event column, date column, tail, headers] */
    private function def(string $type): array
    {
        $paid = "WHERE b.status = 'paid'";

        return [
            'events' => ["SELECT e.event_name, c.category_name, e.event_date, e.venue, e.status, u.name FROM events e JOIN event_categories c ON c.id = e.category_id JOIN users u ON u.id = e.organizer_id WHERE 1=1", 'e.id', 'e.event_date', 'ORDER BY e.event_date', ['Event', 'Category', 'Date', 'Venue', 'Status', 'Organizer']],
            'sales' => ["SELECT b.booking_code, b.booking_date, e.event_name, tc.ticket_name, bi.quantity, bi.unit_price, bi.subtotal FROM booking_items bi JOIN bookings b ON b.id = bi.booking_id JOIN events e ON e.id = b.event_id JOIN ticket_categories tc ON tc.id = bi.ticket_category_id {$paid}", 'e.id', 'b.booking_date', 'ORDER BY b.booking_date DESC', ['Booking', 'Date', 'Event', 'Ticket', 'Qty', 'Unit price', 'Subtotal']],
            'payments' => ['SELECT p.payment_reference, b.booking_code, e.event_name, p.payment_method, p.amount, p.payment_status, p.paid_at FROM payments p JOIN bookings b ON b.id = p.booking_id JOIN events e ON e.id = b.event_id WHERE 1=1', 'e.id', 'p.created_at', 'ORDER BY p.created_at DESC', ['Reference', 'Booking', 'Event', 'Method', 'Amount', 'Status', 'Paid at']],
            'revenue' => ["SELECT e.event_name, COUNT(*) AS trx, SUM(b.total_amount) AS revenue FROM bookings b JOIN events e ON e.id = b.event_id {$paid}", 'e.id', 'b.booking_date', 'GROUP BY e.event_name ORDER BY revenue DESC', ['Event', 'Paid transactions', 'Revenue (Rp)']],
            'categories' => ["SELECT e.event_name, tc.ticket_name, tc.price, tc.quota, tc.sold_qty, tc.reserved_qty, tc.quota - tc.sold_qty - tc.reserved_qty AS available, tc.price * tc.sold_qty AS revenue FROM ticket_categories tc JOIN events e ON e.id = tc.event_id WHERE 1=1", 'e.id', null, 'ORDER BY e.event_name, tc.price', ['Event', 'Ticket', 'Price', 'Quota', 'Sold', 'Reserved', 'Available', 'Revenue']],
            'participants' => ["SELECT et.ticket_code, et.attendee_name, et.attendee_email, e.event_name, tc.ticket_name, b.booking_code, et.status FROM e_tickets et JOIN booking_items bi ON bi.id = et.booking_item_id JOIN bookings b ON b.id = bi.booking_id JOIN events e ON e.id = b.event_id JOIN ticket_categories tc ON tc.id = bi.ticket_category_id {$paid}", 'e.id', 'et.issued_at', 'ORDER BY e.event_name, et.attendee_name', ['Ticket', 'Attendee', 'Email', 'Event', 'Category', 'Booking', 'Status']],
            'attendance' => ["SELECT et.ticket_code, et.attendee_name, e.event_name, et.status, ci.checkin_time, o.name FROM e_tickets et JOIN booking_items bi ON bi.id = et.booking_item_id JOIN bookings b ON b.id = bi.booking_id JOIN events e ON e.id = b.event_id LEFT JOIN check_ins ci ON ci.e_ticket_id = et.id AND ci.status = 'success' LEFT JOIN users o ON o.id = ci.officer_id {$paid}", 'e.id', 'et.issued_at', 'ORDER BY e.event_name, ci.checkin_time', ['Ticket', 'Attendee', 'Event', 'Status', 'Check-in time', 'Officer']],
        ][$type] ?? [];
    }

    public function data(string $type, array $f, ?array $ids): ?array
    {
        $d = $this->def($type);
        if (! $d) {
            return null;
        }
        [$sql, $evCol, $dateCol, $tail, $headers] = $d;
        $bind = [];
        if ($ids !== null) {
            $sql .= " AND {$evCol} IN (" . implode(',', array_map('intval', $ids ?: [0])) . ')';
        }
        if (! empty($f['event_id'])) {
            $sql .= " AND {$evCol} = ?";
            $bind[] = (int) $f['event_id'];
        }
        if ($dateCol && ! empty($f['from'])) {
            $sql .= " AND CAST({$dateCol} AS DATE) >= ?";
            $bind[] = $f['from'];
        }
        if ($dateCol && ! empty($f['to'])) {
            $sql .= " AND CAST({$dateCol} AS DATE) <= ?";
            $bind[] = $f['to'];
        }
        $rows = db_connect()->query("{$sql} {$tail}", $bind)->getResultArray();

        return ['title' => self::TYPES[$type], 'headers' => $headers, 'rows' => array_map('array_values', $rows)];
    }

    public function pdf(array $r): string
    {
        $h = '<style>body{font-family:sans-serif;font-size:10px}table{border-collapse:collapse;width:100%}th,td{border:1px solid #999;padding:3px 5px}th{background:#123B72;color:#fff}</style>'
            . '<h2>TIKETIN - ' . esc($r['title']) . '</h2><p>Generated ' . date('Y-m-d H:i') . '</p><table><tr>';
        foreach ($r['headers'] as $c) {
            $h .= '<th>' . esc($c) . '</th>';
        }
        $h .= '</tr>';
        foreach ($r['rows'] as $row) {
            $h .= '<tr>' . implode('', array_map(static fn ($v) => '<td>' . esc((string) $v) . '</td>', $row)) . '</tr>';
        }
        $pdf = new Dompdf();
        $pdf->loadHtml($h . '</table>');
        $pdf->setPaper('A4', 'landscape');
        $pdf->render();

        return $pdf->output();
    }

    public function xlsx(array $r): string
    {
        $s = new Spreadsheet();
        // Text is written as text: a value such as "=HYPERLINK(...)" typed by a user must never become a formula.
        foreach (array_merge([$r['headers']], $r['rows']) as $y => $row) {
            foreach ($row as $x => $v) {
                $cell = Coordinate::stringFromColumnIndex($x + 1) . ($y + 1);
                is_numeric($v) && ! preg_match('/^(0\d|\+)/', (string) $v)
                    ? $s->getActiveSheet()->setCellValue($cell, $v + 0)
                    : $s->getActiveSheet()->setCellValueExplicit($cell, (string) $v, DataType::TYPE_STRING);
            }
        }
        $s->getActiveSheet()->getStyle('A1:' . chr(64 + count($r['headers'])) . '1')->getFont()->setBold(true);
        ob_start();
        (new Xlsx($s))->save('php://output');

        return ob_get_clean();
    }

    /** FR-068 dashboard numbers for admin (all) or organizer (own events). */
    public function stats(?array $ids): array
    {
        $db = db_connect();
        $in = $ids === null ? '' : ' AND e.id IN (' . implode(',', array_map('intval', $ids ?: [0])) . ')';
        $one = static fn (string $sql) => $db->query($sql)->getRowArray();

        $o = $one("SELECT COUNT(*) AS events FROM events e WHERE e.status <> 'archived' AND e.deleted_at IS NULL{$in}");
        $p = $one("SELECT COUNT(*) AS trx, COALESCE(SUM(b.total_amount),0) AS revenue FROM bookings b JOIN events e ON e.id = b.event_id WHERE b.status = 'paid'{$in}");
        $s = $one("SELECT COALESCE(SUM(bi.quantity),0) AS sold FROM booking_items bi JOIN bookings b ON b.id = bi.booking_id JOIN events e ON e.id = b.event_id WHERE b.status = 'paid'{$in}");
        $q = $one("SELECT COALESCE(SUM(tc.quota),0) AS quota, COALESCE(SUM(tc.quota - tc.sold_qty - tc.reserved_qty),0) AS available FROM ticket_categories tc JOIN events e ON e.id = tc.event_id WHERE tc.status = 'active'{$in}");
        $c = $one("SELECT COUNT(*) AS issued, COALESCE(SUM(CASE WHEN et.status = 'used' THEN 1 ELSE 0 END),0) AS used FROM e_tickets et JOIN booking_items bi ON bi.id = et.booking_item_id JOIN bookings b ON b.id = bi.booking_id JOIN events e ON e.id = b.event_id WHERE 1=1{$in}");

        return [
            'events' => (int) $o['events'], 'trx' => (int) $p['trx'], 'revenue' => (float) $p['revenue'], 'sold' => (int) $s['sold'],
            'quota' => (int) $q['quota'], 'available' => (int) $q['available'], 'issued' => (int) $c['issued'], 'used' => (int) $c['used'],
            'recent' => $db->query("SELECT b.booking_code, b.booker_name, e.event_name, b.total_amount, b.status, b.booking_date FROM bookings b JOIN events e ON e.id = b.event_id WHERE 1=1{$in} ORDER BY b.id DESC LIMIT 8")->getResultArray(),
            'popular' => $db->query("SELECT e.event_name, SUM(bi.quantity) AS sold FROM booking_items bi JOIN bookings b ON b.id = bi.booking_id JOIN events e ON e.id = b.event_id WHERE b.status = 'paid'{$in} GROUP BY e.event_name ORDER BY sold DESC LIMIT 5")->getResultArray(),
            'chart' => $db->query("SELECT DATE(b.booking_date) AS d, SUM(b.total_amount) AS total FROM bookings b JOIN events e ON e.id = b.event_id WHERE b.status = 'paid' AND b.booking_date >= ?{$in} GROUP BY DATE(b.booking_date) ORDER BY d", [date('Y-m-d', strtotime('-13 days'))])->getResultArray(),
        ];
    }
}
