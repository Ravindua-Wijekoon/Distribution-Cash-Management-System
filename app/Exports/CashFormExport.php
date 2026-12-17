<?php

namespace App\Exports;

use App\Models\CashForm;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithTitle;

/**
 * Exports a reconciled cash form's lines (with payment breakdown) to Excel.
 */
class CashFormExport implements FromCollection, WithHeadings, WithMapping, WithTitle
{
    public function __construct(private CashForm $form)
    {
    }

    public function collection()
    {
        return $this->form->lines()->with('shop')->orderBy('line_no')->get();
    }

    public function headings(): array
    {
        return ['No.', 'Outlet', 'Section', 'Bill', 'Cash', 'Cheque', 'Credit', 'Cancelled', 'Status'];
    }

    public function map($line): array
    {
        return [
            $line->line_no,
            $line->shop->name,
            $line->section_label,
            (float) $line->bill_amount,
            (float) $line->cash_amount,
            (float) $line->cheque_amount,
            (float) $line->credit_amount,
            (float) $line->cancelled_amount,
            $line->status->label(),
        ];
    }

    public function title(): string
    {
        return 'Cash form '.$this->form->id;
    }
}
