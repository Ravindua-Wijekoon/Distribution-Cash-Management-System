<?php

namespace App\Livewire\BouncedCheques;

use App\Enums\ChequeStatus;
use App\Livewire\Concerns\ConfirmsAction;
use App\Services\BouncedChequeSettlementService;
use Illuminate\Support\Collection;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use RuntimeException;

#[Layout('layouts.app')]
#[Title('Bounced Cheques')]
class Index extends Component
{
    use ConfirmsAction;

    public string $filter = 'outstanding'; // 'outstanding' | 'settled'

    // Which bounced cheque the settle modal is open for.
    public ?string $settlingRowKey = null;

    public string $amount = '';
    public string $paid_on = '';
    public ?string $notes = null;
    public string $method = 'cash';
    public ?string $cheque_number = null;
    public ?string $bank_name = null;
    public ?string $branch = null;
    public ?string $deposit_date = null;

    protected function rules(): array
    {
        return [
            'amount' => ['required', 'numeric', 'gt:0'],
            'paid_on' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:255'],
            'method' => ['required', 'in:cash,cheque'],
            'cheque_number' => ['required_if:method,cheque', 'nullable', 'digits:6'],
            'bank_name' => ['required_if:method,cheque', 'nullable', 'string', 'max:120'],
            'branch' => ['nullable', 'string', 'max:120'],
            'deposit_date' => ['required_if:method,cheque', 'nullable', 'date'],
        ];
    }

    public function setFilter(string $filter): void
    {
        $this->filter = in_array($filter, ['outstanding', 'settled'], true) ? $filter : 'outstanding';
    }

    public function openSettle(string $rowKey): void
    {
        $this->settlingRowKey = $rowKey;
        $this->reset(['amount', 'notes', 'method', 'cheque_number', 'bank_name', 'branch', 'deposit_date']);
        $this->paid_on = now()->toDateString();
        $this->resetValidation();
    }

    public function closeSettle(): void
    {
        $this->settlingRowKey = null;
    }

    public function submitSettle(BouncedChequeSettlementService $service): void
    {
        $data = $this->validate();

        try {
            $service->settle(
                $this->settlingRowKey,
                (float) $data['amount'],
                $data['paid_on'],
                $data['notes'],
                $data['method'],
                $data['method'] === 'cheque' ? [
                    'cheque_number' => $data['cheque_number'],
                    'bank_name' => $data['bank_name'],
                    'branch' => $data['branch'] ?? null,
                    'deposit_date' => $data['deposit_date'],
                ] : null,
            );
        } catch (RuntimeException $e) {
            $this->addError('amount', $e->getMessage());

            return;
        }

        session()->flash('status', 'Settlement of '.number_format((float) $data['amount'], 2).' recorded.');
        $this->closeSettle();
    }

    public function markSettlementDeposited(int $settlementChequeDetailId, BouncedChequeSettlementService $service): void
    {
        $service->markSettlementChequeStatus($settlementChequeDetailId, ChequeStatus::Deposited);
    }

    public function markSettlementCleared(int $settlementChequeDetailId, BouncedChequeSettlementService $service): void
    {
        $service->markSettlementChequeStatus($settlementChequeDetailId, ChequeStatus::Cleared);
    }

    public function markSettlementBounced(int $settlementChequeDetailId, BouncedChequeSettlementService $service): void
    {
        $service->markSettlementChequeStatus($settlementChequeDetailId, ChequeStatus::Bounced);
    }

    public function render(BouncedChequeSettlementService $service)
    {
        $rows = $this->filter === 'settled' ? $service->settled() : $service->outstanding();

        $settlingRow = $this->settlingRowKey
            ? $service->outstanding()->firstWhere('row_key', $this->settlingRowKey)
            : null;

        return view('livewire.bounced-cheques.index', [
            'rows' => $rows,
            'settlingRow' => $settlingRow,
            'outstandingCount' => $this->filter === 'settled' ? null : $rows->count(),
        ]);
    }
}
