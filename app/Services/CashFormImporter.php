<?php

namespace App\Services;

use App\Enums\CashFormStatus;
use App\Enums\LineStatus;
use App\Models\CashForm;
use App\Models\CashFormLine;
use App\Models\ImportBatch;
use App\Models\Route as RouteModel;
use App\Models\Shop;
use App\Models\ShopAlias;
use App\Support\Money;
use App\Support\NameNormalizer;
use Illuminate\Support\Facades\DB;

/**
 * Stage 3 — Confirm (spec §8.3 / §8.4). Transactionally creates the cash form
 * and its bill lines from fully-resolved staged rows, links newly-used shops to
 * the route, and captures aliases for the learning loop.
 */
class CashFormImporter
{
    /**
     * @param  array{dealership_id:int, route_id:int, vehicle_id:?int, form_date:string, reference_no:?string, source_filename:?string, created_by:?int}  $context
     * @param  array<int, array{shop_id:int, line_no:int, section_label:?string, parsed_name:string, amount:float|string}>  $rows
     */
    public function confirm(array $context, array $rows, ?ImportBatch $batch = null): CashForm
    {
        return DB::transaction(function () use ($context, $rows, $batch) {
            $totalBilled = collect($rows)->sum(fn ($r) => (float) $r['amount']);

            $form = CashForm::create([
                'dealership_id' => $context['dealership_id'],
                'route_id' => $context['route_id'],
                'vehicle_id' => $context['vehicle_id'] ?? null,
                'form_date' => $context['form_date'],
                'reference_no' => $context['reference_no'] ?? null,
                'source_filename' => $context['source_filename'] ?? null,
                'status' => CashFormStatus::Issued,
                'total_billed' => Money::round($totalBilled),
                'created_by' => $context['created_by'] ?? null,
            ]);

            $routeShopIds = [];

            foreach ($rows as $row) {
                CashFormLine::create([
                    'cash_form_id' => $form->id,
                    'shop_id' => $row['shop_id'],
                    'line_no' => $row['line_no'],
                    'section_label' => $row['section_label'] ?? null,
                    'parsed_name' => $row['parsed_name'],
                    'bill_amount' => Money::round($row['amount']),
                    'status' => LineStatus::Pending,
                ]);

                $routeShopIds[$row['shop_id']] = true;

                $this->captureAlias($row['shop_id'], $row['parsed_name']);
            }

            // Link any shops used here to the route for future planning/filtering.
            $this->linkShopsToRoute($context['route_id'], array_keys($routeShopIds));

            if ($batch) {
                $batch->update([
                    'cash_form_id' => $form->id,
                    'status' => 'confirmed',
                    'row_count' => count($rows),
                ]);
            }

            return $form;
        });
    }

    /**
     * Learning loop: when the raw upload text differs from the matched shop's
     * canonical name, remember it so the next identical spelling auto-matches
     * at Tier 2. Unique index keeps this idempotent.
     */
    private function captureAlias(int $shopId, string $rawText): void
    {
        $normalized = NameNormalizer::normalize($rawText);
        if ($normalized === '') {
            return;
        }

        $shop = Shop::find($shopId);
        if (! $shop || $shop->normalized_name === $normalized) {
            return; // identical to canonical — no alias needed
        }

        ShopAlias::firstOrCreate(
            ['shop_id' => $shopId, 'normalized_alias' => $normalized],
            ['alias_text' => trim($rawText)]
        );
    }

    private function linkShopsToRoute(int $routeId, array $shopIds): void
    {
        $route = RouteModel::find($routeId);
        if (! $route) {
            return;
        }

        $existing = $route->shops()->pluck('shops.id')->all();
        $nextOrder = (int) $route->shops()->max('sort_order');

        foreach ($shopIds as $shopId) {
            if (! in_array($shopId, $existing, true)) {
                $route->shops()->attach($shopId, ['sort_order' => ++$nextOrder]);
            }
        }
    }
}
