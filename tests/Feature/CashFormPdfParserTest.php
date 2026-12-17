<?php

namespace Tests\Feature;

use App\Services\CashFormParser;
use Barryvdh\DomPDF\Facade\Pdf;
use Tests\TestCase;

class CashFormPdfParserTest extends TestCase
{
    /**
     * A PDF export of the cash-form template. Real-world exports (e.g. from
     * Excel's own "print to PDF") separate cells with a tab, but dompdf (used
     * here to keep the fixture self-contained) sometimes glues adjacent cells
     * together with no gap at all — exercising both cases the parser has to
     * tolerate.
     */
    private function makePdf(): string
    {
        $html = '<table>
            <tr><th>No.</th><th>Outlet Name</th><th>Amount</th><th>Cash</th><th>Cheque</th><th>Credit</th></tr>
            <tr><td>1</td><td>Tharanka Lanka Enterprises (Pvt) Ltd</td><td>25,278.79</td><td></td><td></td><td></td></tr>
            <tr><td>2</td><td>Emerald Bay Hotels (Pvt) Ltd</td><td>20,474.94</td><td></td><td></td><td></td></tr>
            <tr><td></td><td>T/C</td><td></td><td></td><td></td><td></td></tr>
            <tr><td>3</td><td>La Forteresse (Pvt) Ltd</td><td>1,000.00</td><td></td><td></td><td></td></tr>
            <tr><td>4</td><td>La Forteresse (Pvt) Ltd</td><td>2,000.00</td><td></td><td></td><td></td></tr>
            <tr><td>5</td><td></td><td></td><td></td><td></td><td></td></tr>
            <tr><td>6</td><td></td><td></td><td></td><td></td><td></td></tr>
            <tr><td></td><td></td><td>48,753.73</td><td></td><td></td><td></td></tr>
        </table>';

        $path = tempnam(sys_get_temp_dir(), 'cf_pdf_').'.pdf';
        file_put_contents($path, Pdf::loadHTML($html)->output());

        return $path;
    }

    public function test_it_parses_lines_sections_and_subtotals_from_a_pdf(): void
    {
        $path = $this->makePdf();
        $parsed = (new CashFormParser())->parsePdf($path);
        @unlink($path);

        $this->assertCount(4, $parsed['lines']);

        $emerald = collect($parsed['lines'])->firstWhere('parsed_name', 'Emerald Bay Hotels (Pvt) Ltd');
        $this->assertSame(20474.94, $emerald['amount']);
        $this->assertFalse($emerald['amount_missing']);

        $forteresse = collect($parsed['lines'])->where('parsed_name', 'La Forteresse (Pvt) Ltd');
        $this->assertCount(2, $forteresse);
        $this->assertSame('T/C', $forteresse->first()['section_label']);

        $this->assertCount(1, $parsed['subtotals']);
        $this->assertSame(48753.73, $parsed['subtotals'][0]['amount']);
    }

    public function test_parse_any_dispatches_to_pdf_reader_by_extension(): void
    {
        $path = $this->makePdf();
        $parsed = (new CashFormParser())->parseAny($path, 'pdf');
        @unlink($path);

        $this->assertCount(4, $parsed['lines']);
    }
}
