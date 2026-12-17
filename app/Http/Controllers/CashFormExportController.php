<?php

namespace App\Http\Controllers;

use App\Exports\CashFormExport;
use App\Models\CashForm;
use Maatwebsite\Excel\Facades\Excel;

class CashFormExportController extends Controller
{
    public function __invoke(CashForm $form)
    {
        $filename = sprintf(
            'cash-form-%s-%s.xlsx',
            $form->form_date->format('Ymd'),
            str($form->route?->name ?? 'route')->slug()
        );

        return Excel::download(new CashFormExport($form), $filename);
    }
}
