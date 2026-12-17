<?php

namespace App\Services;

use App\Enums\CashFormStatus;
use App\Enums\LineStatus;
use App\Models\CashForm;
use App\Models\CashFormLine;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Moves a held bill line onto a different cash form for the same dealership
 * and route — the shop was closed on the original visit, so the bill is
 * carried forward to a later trip instead of forcing an outcome now.
 */
class BillTransferService
{
    public function __construct(private PaymentReconciler $reconciler)
    {
    }

    public function transfer(CashFormLine $line, CashForm $destination): CashFormLine
    {
        if ($line->status !== LineStatus::Held) {
            throw new RuntimeException('Only a held line can be transferred.');
        }

        $origin = $line->cashForm;

        if ($destination->id === $origin->id) {
            throw new RuntimeException('Choose a different cash form to transfer to.');
        }

        if ($destination->dealership_id !== $origin->dealership_id || $destination->route_id !== $origin->route_id) {
            throw new RuntimeException('The destination cash form must be for the same dealership and route.');
        }

        if ($destination->status === CashFormStatus::Closed) {
            throw new RuntimeException('The destination cash form is already completed and locked.');
        }

        if (! $destination->form_date->gt($origin->form_date)) {
            throw new RuntimeException('The destination cash form must be dated after the original one.');
        }

        return DB::transaction(function () use ($line, $origin, $destination) {
            $nextLineNo = (int) $destination->lines()->max('line_no') + 1;

            $line->update([
                'cash_form_id' => $destination->id,
                'transferred_from_cash_form_id' => $origin->id,
                'line_no' => $nextLineNo,
                'status' => LineStatus::Pending,
            ]);

            // The origin may already be closed and locked — only adjust its
            // totals, never its status (see recomputeTotalsOnly docblock).
            $this->reconciler->recomputeTotalsOnly($origin);
            $this->reconciler->recomputeForm($destination->fresh());

            return $line->fresh();
        });
    }
}
