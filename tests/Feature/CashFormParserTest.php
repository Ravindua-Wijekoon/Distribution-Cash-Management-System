<?php

namespace Tests\Feature;

use App\Services\CashFormParser;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class CashFormParserTest extends TestCase
{
    private function makeWorkbook(): string
    {
        $ss = new Spreadsheet();
        $sheet = $ss->getActiveSheet();

        // Header row (row 1): Dealership · Date · Route.
        $sheet->fromArray(['Manchee', '2026/05/28', 'GALLE/ALUTHGAMA', 12], null, 'A1');
        // Column header row (row 2).
        $sheet->fromArray(['No.', 'Outlet Name', 'Amount', 'Cash', 'Cheque', 'Credit'], null, 'A2');

        $body = [
            [1, 'Tharanka Lanka Enterprises (Pvt) Ltd', 25278.79],
            [2, 'Emerald Bay Hotels (Pvt) Ltd', 20474.939999999999], // float artefact
            [3, 'NOOIT GEDACHT CASTLE O VILLA ', 5827.25],            // trailing space
            ['', '', 51581.0],                                        // subtotal (no name)
            ['', 'T/C', ''],                                          // section marker
            [4, 'La Forteresse (Pvt) Ltd', 1000.00],
            [5, 'La Forteresse (Pvt) Ltd', 2000.00],                 // repeat - keep distinct
            ['', '', 3000.0],                                         // subtotal
        ];
        $sheet->fromArray($body, null, 'A3');

        $path = tempnam(sys_get_temp_dir(), 'cf_').'.xlsx';
        (new Xlsx($ss))->save($path);

        return $path;
    }

    public function test_it_parses_header_lines_sections_and_subtotals(): void
    {
        $path = $this->makeWorkbook();
        $parsed = (new CashFormParser())->parse($path);
        @unlink($path);

        // Header.
        $this->assertSame('Manchee', $parsed['header']['dealership']);
        $this->assertSame('GALLE/ALUTHGAMA', $parsed['header']['route']);

        // 5 real bill lines (subtotals & the T/C marker excluded).
        $this->assertCount(5, $parsed['lines']);

        // Float artefact rounded to 2dp.
        $emerald = collect($parsed['lines'])->firstWhere('parsed_name', 'Emerald Bay Hotels (Pvt) Ltd');
        $this->assertSame(20474.94, $emerald['amount']);

        // Trailing space trimmed.
        $nooit = $parsed['lines'][2];
        $this->assertSame('NOOIT GEDACHT CASTLE O VILLA', $nooit['parsed_name']);

        // Repeated outlet kept as two distinct lines, both tagged to the T/C section.
        $forteresse = collect($parsed['lines'])->where('parsed_name', 'La Forteresse (Pvt) Ltd');
        $this->assertCount(2, $forteresse);
        $this->assertSame('T/C', $forteresse->first()['section_label']);

        // Two subtotal rows captured separately.
        $this->assertCount(2, $parsed['subtotals']);
    }
}
