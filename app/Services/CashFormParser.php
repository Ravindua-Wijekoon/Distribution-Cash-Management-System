<?php

namespace App\Services;

use App\Support\Money;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Smalot\PdfParser\Parser as PdfTextParser;

/**
 * Stage 1 — Parse (spec §8.1). Reads the uploaded .xlsx (or .pdf) into a
 * normalised structure: header (dealership/date/route) + body bill lines,
 * while honouring the source nuances:
 *   - section markers (a lone "T/C") set a section label for following lines
 *   - subtotal rows (no name, has amount) are skipped (kept for validation)
 *   - repeated outlets are kept as distinct lines (never deduped)
 *   - float artefacts rounded to 2dp; trailing whitespace trimmed
 */
class CashFormParser
{
    /** Tokens that mark a sub-section rather than a shop. */
    private const SECTION_TOKENS = ['T/C', 'TC', 'T C'];

    /** Dispatches to the xlsx or PDF reader based on the file extension. */
    public function parseAny(string $absolutePath, string $extension): array
    {
        return strtolower($extension) === 'pdf'
            ? $this->parsePdf($absolutePath)
            : $this->parse($absolutePath);
    }

    /**
     * @return array{
     *   header: array{dealership:?string,date:?string,route:?string},
     *   lines: array<int, array{line_no:int, section_label:?string, parsed_name:string, amount:float}>,
     *   subtotals: array<int, array{row:int, amount:float}>,
     *   sheet_count: int
     * }
     */
    public function parse(string $absolutePath, int $sheetIndex = 0): array
    {
        $reader = IOFactory::createReaderForFile($absolutePath);
        $reader->setReadDataOnly(true);
        $spreadsheet = $reader->load($absolutePath);

        $sheetCount = $spreadsheet->getSheetCount();
        $sheet = $spreadsheet->getSheet(min($sheetIndex, $sheetCount - 1));
        $rows = $sheet->toArray(null, true, false, false); // 0-indexed rows & cols

        $header = $this->extractHeader($rows);
        $headerRowIndex = $this->locateColumnHeaderRow($rows);
        $map = $this->mapColumns($rows[$headerRowIndex] ?? []);

        $lines = [];
        $subtotals = [];
        $currentSection = null;
        $lineNo = 0;

        for ($i = $headerRowIndex + 1, $n = count($rows); $i < $n; $i++) {
            $row = $rows[$i];

            $name = trim((string) ($row[$map['name']] ?? ''));
            $amountRaw = $row[$map['amount']] ?? null;
            $hasAmount = is_numeric($amountRaw);

            // Fully blank row.
            if ($name === '' && ! $hasAmount) {
                continue;
            }

            // Section marker: short text, no amount.
            if ($name !== '' && ! $hasAmount && $this->isSectionMarker($name)) {
                $currentSection = strtoupper($name);
                continue;
            }

            // Subtotal: amount present but no outlet name.
            if ($name === '' && $hasAmount) {
                $subtotals[] = ['row' => $i + 1, 'amount' => Money::round($amountRaw)];
                continue;
            }

            // Candidate bill line.
            if ($name !== '') {
                $lines[] = [
                    'line_no' => ++$lineNo,
                    'section_label' => $currentSection,
                    'parsed_name' => $name,
                    'amount' => $hasAmount ? Money::round($amountRaw) : 0.0,
                    'amount_missing' => ! $hasAmount,
                ];
            }
        }

        return [
            'header' => $header,
            'lines' => $lines,
            'subtotals' => $subtotals,
            'sheet_count' => $sheetCount,
        ];
    }

    /**
     * PDF export of the same cash-form template, read via text extraction
     * instead of real spreadsheet cells. Each table row lands as one line of
     * text with the "No." glued directly onto the outlet name (no cell
     * boundary survives PDF export) and the amount trailing after a
     * tab-or-space gap — so columns are recovered with a trailing-money
     * regex per line rather than by cell index. There's no separate
     * dealership/date/route header row on this template, so that part of
     * the return stays empty (harmless: the import screen collects those
     * as manual selections regardless, this is purely a cross-check display).
     */
    public function parsePdf(string $absolutePath): array
    {
        $fullText = (new PdfTextParser())->parseFile($absolutePath)->getText();
        $rawLines = preg_split('/\r\n|\r|\n/', trim($fullText));

        $lines = [];
        $subtotals = [];
        $currentSection = null;
        $lineNo = 0;
        $row = 0;

        foreach ($rawLines as $raw) {
            $row++;
            $text = trim((string) $raw);

            // Blank row, or a row with only its "No." and nothing else.
            if ($text === '' || preg_match('/^\d+$/', $text)) {
                continue;
            }

            // Strip the leading "No." that PDF export glues onto the first cell —
            // but only when it's actually followed by a name (letter/whitespace),
            // not when the digits are the start of a bare subtotal amount like
            // "48,753.73" (no row number at all on a subtotal row).
            $rest = trim(preg_replace('/^\d+(?=[A-Za-z\s])/u', '', $text, 1));

            if ($rest === '') {
                continue;
            }
            if (str_contains(strtolower($rest), 'outlet') && str_contains(strtolower($rest), 'amount')) {
                continue; // column header row
            }

            // Bare amount, no name: a subtotal row.
            if (preg_match('/^[\d,]+\.\d{2}$/', $rest)) {
                $subtotals[] = ['row' => $row, 'amount' => Money::round((float) str_replace(',', '', $rest))];
                continue;
            }

            // Name followed by a trailing amount, separated by whatever
            // whitespace survived export (a real tab between cells, or just
            // a space when the name ran close to the column edge).
            if (preg_match('/^(.*?)\s*([\d,]+\.\d{2})$/u', $rest, $m)) {
                $name = trim($m[1]);
                $amount = Money::round((float) str_replace(',', '', $m[2]));

                if ($name === '') {
                    $subtotals[] = ['row' => $row, 'amount' => $amount];
                    continue;
                }

                $lines[] = [
                    'line_no' => ++$lineNo,
                    'section_label' => $currentSection,
                    'parsed_name' => $name,
                    'amount' => $amount,
                    'amount_missing' => false,
                ];

                continue;
            }

            // No trailing amount at all: either a section marker or a name
            // whose amount didn't extract cleanly — keep it, flagged, so
            // staff can fix it during matching rather than silently drop it.
            if ($this->isSectionMarker($rest)) {
                $currentSection = strtoupper($rest);

                continue;
            }

            $lines[] = [
                'line_no' => ++$lineNo,
                'section_label' => $currentSection,
                'parsed_name' => $rest,
                'amount' => 0.0,
                'amount_missing' => true,
            ];
        }

        return [
            'header' => ['dealership' => null, 'date' => null, 'route' => null],
            'lines' => $lines,
            'subtotals' => $subtotals,
            'sheet_count' => 1,
        ];
    }

    /** First non-empty row carries Dealership · Date · Route. */
    private function extractHeader(array $rows): array
    {
        foreach ($rows as $row) {
            $cells = array_values(array_filter(
                array_map(fn ($c) => trim((string) $c), $row),
                fn ($c) => $c !== ''
            ));
            if (count($cells) >= 1) {
                return [
                    'dealership' => $cells[0] ?? null,
                    'date' => $cells[1] ?? null,
                    'route' => $cells[2] ?? null,
                ];
            }
        }

        return ['dealership' => null, 'date' => null, 'route' => null];
    }

    /** Find the row that looks like "No | Outlet Name | Amount | Cash | Cheque | Credit". */
    private function locateColumnHeaderRow(array $rows): int
    {
        foreach ($rows as $i => $row) {
            $joined = strtolower(implode('|', array_map(fn ($c) => trim((string) $c), $row)));
            if (str_contains($joined, 'outlet') && str_contains($joined, 'amount')) {
                return $i;
            }
        }

        // Fallback: assume row 2 (0-indexed 1) per the source layout.
        return 1;
    }

    /** Map logical columns to indexes from the located header row. */
    private function mapColumns(array $headerRow): array
    {
        $map = ['no' => 0, 'name' => 1, 'amount' => 2, 'cash' => 3, 'cheque' => 4, 'credit' => 5];

        foreach ($headerRow as $idx => $label) {
            $l = strtolower(trim((string) $label));
            if ($l === '') {
                continue;
            }
            if (str_contains($l, 'outlet') || str_contains($l, 'name')) {
                $map['name'] = $idx;
            } elseif (str_contains($l, 'amount')) {
                $map['amount'] = $idx;
            } elseif (str_contains($l, 'cash')) {
                $map['cash'] = $idx;
            } elseif (str_contains($l, 'cheque') || str_contains($l, 'ceq')) {
                $map['cheque'] = $idx;
            } elseif (str_contains($l, 'credit')) {
                $map['credit'] = $idx;
            } elseif (str_contains($l, 'no') && $l === 'no.' || $l === 'no') {
                $map['no'] = $idx;
            }
        }

        return $map;
    }

    private function isSectionMarker(string $name): bool
    {
        $upper = strtoupper(trim($name));
        if (in_array($upper, self::SECTION_TOKENS, true)) {
            return true;
        }

        // Generic short marker: <= 4 chars, contains a slash, no digits.
        return strlen($upper) <= 4 && str_contains($upper, '/') && ! preg_match('/\d/', $upper);
    }
}
