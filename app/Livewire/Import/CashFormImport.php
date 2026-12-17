<?php

namespace App\Livewire\Import;

use App\Enums\MatchStatus;
use App\Models\Dealership;
use App\Models\ImportBatch;
use App\Models\Route as RouteModel;
use App\Models\Shop;
use App\Models\Vehicle;
use App\Services\BouncedChequeSettlementService;
use App\Services\CashFormImporter;
use App\Services\CashFormParser;
use App\Services\ShopMatcher;
use App\Support\Money;
use App\Support\NameNormalizer;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.app')]
#[Title('Import cash form')]
class CashFormImport extends Component
{
    use WithFileUploads;

    public string $step = 'setup';

    // Setup selections.
    public ?int $dealership_id = null;
    public ?int $route_id = null;
    public ?int $vehicle_id = null;
    public string $form_date = '';
    public ?string $reference_no = null;
    public $file;

    // When toggled, skip the file upload entirely and create an empty cash
    // form whose rows are added by hand afterwards (on the reconcile page).
    public bool $blank = false;

    // Staged rows after parse + match.
    public array $rows = [];
    public array $parsedHeader = [];
    public ?int $batchId = null;
    public string $sourceFilename = '';

    // Per-row resolver state.
    public ?int $activeRow = null;
    public string $rowQuery = '';

    // New-shop creation confirmation.
    public ?int $creatingRow = null;

    public function mount(): void
    {
        $this->form_date = now()->toDateString();
    }

    protected function rules(): array
    {
        return [
            'dealership_id' => ['required', 'exists:dealerships,id'],
            'route_id' => ['required', 'exists:routes,id'],
            'vehicle_id' => ['nullable', 'exists:vehicles,id'],
            'form_date' => ['required', 'date'],
            'reference_no' => ['nullable', 'string', 'max:100'],
            'file' => ['required', 'file', 'mimes:xlsx,xls,pdf', 'max:10240'],
        ];
    }

    public function updatedDealershipId(): void
    {
        $this->route_id = null;
        $this->vehicle_id = null;
    }

    /** Create an empty cash form (no file, no rows) for manual entry. */
    public function createBlank(CashFormImporter $importer)
    {
        $this->validate([
            'dealership_id' => ['required', 'exists:dealerships,id'],
            'route_id' => ['required', 'exists:routes,id'],
            'vehicle_id' => ['nullable', 'exists:vehicles,id'],
            'form_date' => ['required', 'date'],
            'reference_no' => ['nullable', 'string', 'max:100'],
        ]);

        $form = $importer->confirm(
            [
                'dealership_id' => $this->dealership_id,
                'route_id' => $this->route_id,
                'vehicle_id' => $this->vehicle_id,
                'form_date' => $this->form_date,
                'reference_no' => $this->reference_no,
                'source_filename' => null,
                'created_by' => auth()->id(),
            ],
            [],
        );

        session()->flash('status', "Cash form #{$form->id} created blank. Add rows on the reconcile page.");

        return $this->redirectRoute('cash-forms.reconcile', $form, navigate: true);
    }

    /** Parse the uploaded file and run the matching pipeline. */
    public function parse(CashFormParser $parser, ShopMatcher $matcher): void
    {
        $this->validate();

        $path = $this->file->getRealPath();
        $this->sourceFilename = $this->file->getClientOriginalName();
        $storedPath = $this->file->store('cash-forms');

        $parsed = $parser->parseAny($path, $this->file->getClientOriginalExtension());
        $this->parsedHeader = $parsed['header'];

        $batch = ImportBatch::create([
            'dealership_id' => $this->dealership_id,
            'route_id' => $this->route_id,
            'form_date' => $this->form_date,
            'original_filename' => $this->sourceFilename,
            'stored_path' => $storedPath,
            'row_count' => count($parsed['lines']),
            'status' => 'parsed',
            'uploaded_by' => auth()->id(),
        ]);
        $this->batchId = $batch->id;

        $rows = [];
        foreach ($parsed['lines'] as $line) {
            $m = $matcher->match($line['parsed_name']);
            $rows[] = [
                'line_no' => $line['line_no'],
                'section_label' => $line['section_label'],
                'parsed_name' => $line['parsed_name'],
                'amount' => $line['amount'],
                'amount_missing' => $line['amount_missing'] ?? false,
                'status' => $m['status'],
                'shop_id' => $m['shop_id'],
                'shop_name' => $m['shop_name'],
                'score' => $m['score'],
                'tier' => $m['tier'],
                'suggestions' => $m['suggestions'],
            ];
        }
        $this->rows = $rows;
        $this->syncBatchCounts();

        $this->step = 'preview';
    }

    /** Assign a chosen shop to a row (resolves review/new). */
    public function assignShop(int $index, int $shopId): void
    {
        $shop = Shop::find($shopId);
        if (! $shop) {
            return;
        }
        $this->rows[$index]['shop_id'] = $shop->id;
        $this->rows[$index]['shop_name'] = $shop->name;
        $this->rows[$index]['status'] = MatchStatus::Matched->value;
        $this->closeResolver();
        $this->syncBatchCounts();
    }

    /** Opens a plain confirmation before adding a brand-new shop to the shared master. */
    public function promptCreate(int $index): void
    {
        $this->creatingRow = $index;
    }

    public function cancelCreate(): void
    {
        $this->creatingRow = null;
    }

    /** Create a brand-new shared shop from the parsed name, link it, and
     *  auto-link any other unresolved rows that match the new shop. */
    public function createShop(int $index): void
    {
        $name = NameNormalizer::displayName($this->rows[$index]['parsed_name']);
        if ($name === '') {
            return;
        }

        $shop = Shop::create(['name' => $name, 'is_active' => true]);
        $this->assignShop($index, $shop->id);
        $this->autoLinkSimilar($shop->id);
        $this->cancelCreate();
    }

    /**
     * After a new shop is created, re-match the remaining unresolved rows so a
     * repeated outlet (same name appearing several times on the form) links to
     * the new shop instead of being created again.
     */
    private function autoLinkSimilar(int $shopId): void
    {
        $matcher = new ShopMatcher(); // reloads the index, now including the new shop

        foreach ($this->rows as $i => $row) {
            if ($row['shop_id'] !== null) {
                continue; // leave already-resolved rows untouched
            }

            $m = $matcher->match($row['parsed_name']);
            if ($m['status'] === MatchStatus::Matched->value && $m['shop_id'] === $shopId) {
                $this->rows[$i]['shop_id'] = $shopId;
                $this->rows[$i]['shop_name'] = $m['shop_name'];
                $this->rows[$i]['status'] = MatchStatus::Matched->value;
                $this->rows[$i]['score'] = $m['score'];
                $this->rows[$i]['tier'] = $m['tier'];
            }
        }

        $this->syncBatchCounts();
    }

    public function openResolver(int $index): void
    {
        $this->activeRow = $index;
        $this->rowQuery = $this->rows[$index]['parsed_name'];
    }

    public function closeResolver(): void
    {
        $this->activeRow = null;
        $this->rowQuery = '';
    }

    #[Computed]
    public function searchResults()
    {
        if ($this->activeRow === null || strlen(trim($this->rowQuery)) < 2) {
            return collect();
        }

        return Shop::active()
            ->where('name', 'like', '%'.trim($this->rowQuery).'%')
            ->orderBy('name')
            ->limit(8)
            ->get(['id', 'name', 'city']);
    }

    #[Computed]
    public function unresolvedCount(): int
    {
        return collect($this->rows)->filter(
            fn ($r) => $r['shop_id'] === null
                || in_array($r['status'], [MatchStatus::NeedsReview->value, MatchStatus::New->value], true)
        )->count();
    }

    #[Computed]
    public function totalBilled(): float
    {
        return Money::round(collect($this->rows)->sum('amount'));
    }

    public function confirm(CashFormImporter $importer)
    {
        if ($this->unresolvedCount() > 0) {
            $this->addError('confirm', 'Resolve every line before confirming.');

            return null;
        }

        $batch = $this->batchId ? ImportBatch::find($this->batchId) : null;

        $form = $importer->confirm(
            [
                'dealership_id' => $this->dealership_id,
                'route_id' => $this->route_id,
                'vehicle_id' => $this->vehicle_id,
                'form_date' => $this->form_date,
                'reference_no' => $this->reference_no,
                'source_filename' => $this->sourceFilename,
                'created_by' => auth()->id(),
            ],
            $this->rows,
            $batch,
        );

        session()->flash('status', "Cash form #{$form->id} created with ".count($this->rows).' lines.');

        return $this->redirectRoute('cash-forms.reconcile', $form, navigate: true);
    }

    private function syncBatchCounts(): void
    {
        if (! $this->batchId) {
            return;
        }
        $rows = collect($this->rows);
        ImportBatch::whereKey($this->batchId)->update([
            'matched_count' => $rows->where('status', MatchStatus::Matched->value)->count(),
            'needs_review_count' => $rows->where('status', MatchStatus::NeedsReview->value)->count(),
            'new_shop_count' => $rows->where('status', MatchStatus::New->value)->count(),
        ]);
    }

    public function render(BouncedChequeSettlementService $bouncedCheques)
    {
        return view('livewire.import.cash-form-import', [
            'dealerships' => Dealership::active()->orderBy('name')->get(),
            'routes' => $this->dealership_id
                ? RouteModel::active()->where('dealership_id', $this->dealership_id)->orderBy('name')->get()
                : collect(),
            'vehicles' => $this->dealership_id
                ? Vehicle::active()->where('dealership_id', $this->dealership_id)->orderBy('registration_no')->get()
                : collect(),
            // shop_id => amount still owed on an unsettled bounced cheque with this dealership — a
            // non-blocking warning shown per row so staff can judge whether to bill anyway.
            'unsettledBounces' => $this->dealership_id
                ? $bouncedCheques->unsettledAmountsByShopForDealership($this->dealership_id)
                : collect(),
        ]);
    }
}
