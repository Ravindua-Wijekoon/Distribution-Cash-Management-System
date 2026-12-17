<?php

namespace App\Livewire\MasterData;

use App\Livewire\Concerns\ConfirmsAction;
use App\Livewire\Concerns\ConfirmsDeletion;
use App\Models\Shop;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Shops')]
class Shops extends Component
{
    use WithPagination, ConfirmsDeletion, ConfirmsAction;

    public bool $showForm = false;
    public ?int $editingId = null;

    public string $name = '';
    public ?string $address = null;
    public ?string $city = null;
    public ?string $phone = null;
    public bool $is_active = true;
    public string $search = '';
    public bool $onlyWithCredit = false;

    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:60'],
            'is_active' => ['boolean'],
        ];
    }

    public function create(): void
    {
        $this->reset(['editingId', 'name', 'address', 'city', 'phone', 'is_active']);
        $this->is_active = true;
        $this->resetValidation();
        $this->showForm = true;
    }

    public function edit(Shop $shop): void
    {
        $this->editingId = $shop->id;
        $this->name = $shop->name;
        $this->address = $shop->address;
        $this->city = $shop->city;
        $this->phone = $shop->phone;
        $this->is_active = $shop->is_active;
        $this->resetValidation();
        $this->showForm = true;
    }

    /** New shops save immediately; editing an existing one is confirmed first via ConfirmsAction. */
    public function attemptSave(): void
    {
        if ($this->editingId === null) {
            $this->save();

            return;
        }

        $this->confirmAction('save', [], 'Save changes to this shop?');
    }

    public function save(): void
    {
        $data = $this->validate();
        Shop::updateOrCreate(['id' => $this->editingId], $data);
        $this->showForm = false;
        session()->flash('status', $this->editingId ? 'Shop updated.' : 'Shop created.');
        $this->reset(['editingId', 'name', 'address', 'city', 'phone', 'is_active']);
    }

    public function toggleActive(Shop $shop): void
    {
        $shop->update(['is_active' => ! $shop->is_active]);
    }

    protected function deleteModel(int $id): void
    {
        Shop::find($id)?->delete();
        session()->flash('status', 'Shop deleted.');
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingOnlyWithCredit(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $shops = Shop::query()
            ->withCount(['aliases', 'transactions', 'routes'])
            ->withSum(['transactions as credit_extended' => fn ($q) => $q->whereHas(
                'cashForm', fn ($q) => $q->where('status', 'closed')
            )], 'credit_amount')
            ->withSum(['creditPaymentAllocations as credit_paid' => fn ($q) => $q->whereHas(
                'shopTransaction.cashForm', fn ($q) => $q->where('status', 'closed')
            )], 'amount')
            ->when($this->search, fn ($q) => $q->where('name', 'like', "%{$this->search}%")
                ->orWhere('normalized_name', 'like', '%'.\App\Support\NameNormalizer::normalize($this->search).'%'))
            ->when($this->onlyWithCredit, fn ($q) => $q->havingRaw('(COALESCE(credit_extended,0) - COALESCE(credit_paid,0)) > 0.01'))
            ->orderBy('name')
            ->paginate(15);

        return view('livewire.master-data.shops', compact('shops'));
    }
}
