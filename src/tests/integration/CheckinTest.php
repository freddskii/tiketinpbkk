<?php

namespace Tests\integration;

use App\Services\PaymentService;
use App\Services\ReportService;
use App\Services\TicketService;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;

/** TC-13..15, plus report export safety. */
final class CheckinTest extends TiketinTestCase
{
    public function testATicketIsAcceptedOnceAndOnlyForItsEvent(): void
    {
        [, $payment] = $this->order([self::VIP => 1]);
        $this->gatewayCallback($this->paidCallback($payment));
        $token   = $this->db->table('e_tickets')->get()->getRow()->qr_token;
        $service = new TicketService();

        $this->assertStringContainsString('another event', $service->checkin($token, 2, self::OFFICER)['message']);
        $this->assertStringContainsString('not found', $service->checkin('nonsense', self::SEMINAR, self::OFFICER)['message']);
        $this->assertTrue($service->checkin($token, self::SEMINAR, self::OFFICER)['ok']);
        $this->assertStringContainsString('already used', $service->checkin($token, self::SEMINAR, self::OFFICER)['message']);
        $this->assertSame(1, $this->db->table('check_ins')->where('status', 'success')->countAllResults());
        $this->assertSame(3, $this->db->table('check_ins')->where('status', 'rejected')->countAllResults());
        $this->assertFalse((new PaymentService())->refund((int) $payment['id'], 'too late')[0]);
    }

    public function testTextTypedByAUserNeverBecomesASpreadsheetFormula(): void
    {
        [, $payment] = $this->order([self::VIP => 1], '=1+1');
        $this->gatewayCallback($this->paidCallback($payment));
        $reports = new ReportService();

        $file = tempnam(sys_get_temp_dir(), 'xlsx');
        file_put_contents($file, $reports->xlsx($reports->data('participants', [], null)));
        $cell = IOFactory::load($file)->getActiveSheet()->getCell('B2');
        unlink($file);

        $this->assertSame('=1+1', $cell->getValue());
        $this->assertSame(DataType::TYPE_STRING, $cell->getDataType());
    }
}
