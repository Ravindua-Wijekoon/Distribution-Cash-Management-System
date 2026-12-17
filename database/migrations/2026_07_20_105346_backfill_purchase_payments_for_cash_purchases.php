<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * A cash purchase used to be recorded as just payment_status = 'paid' with
 * no purchase_payments row — now every cash purchase gets one at creation
 * time (same as a settled credit purchase), so it can be reversed instead of
 * silently edited/deleted. Backfill one for any cash purchase recorded
 * before this change.
 */
return new class extends Migration
{
    public function up(): void
    {
        $purchases = DB::table('purchases')
            ->where('method', 'cash')
            ->whereNotExists(function ($query) {
                $query->selectRaw('1')
                    ->from('purchase_payments')
                    ->whereColumn('purchase_payments.purchase_id', 'purchases.id');
            })
            ->get();

        foreach ($purchases as $purchase) {
            DB::table('purchase_payments')->insert([
                'purchase_id' => $purchase->id,
                'dealership_id' => $purchase->dealership_id,
                'method' => 'cash',
                'amount' => $purchase->amount,
                'paid_on' => $purchase->purchased_on,
                'recorded_by' => $purchase->recorded_by,
                'created_at' => $purchase->created_at,
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        // Backfilled rows are indistinguishable from a genuinely re-recorded
        // cash payment after this point — not reversible.
    }
};
