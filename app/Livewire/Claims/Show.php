<?php

namespace App\Livewire\Claims;

use App\Enums\ClaimFormStatus;
use App\Livewire\Concerns\ConfirmsAction;
use App\Livewire\Concerns\ConfirmsDeletion;
use App\Models\ClaimForm;
use App\Models\ClaimType;
use App\Support\Money;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.app')]
#[Title('Claim details')]
class Show extends Component
{
    use ConfirmsDeletion, ConfirmsAction, WithFileUploads;

    public ClaimForm $claim;

    /** [$lineId => ['amount' => '0.00', 'claimed_amount' => '0.00']] — edited live, saved on blur. */
    public array $editableLines = [];

    public ?int $new_claim_type_id = null;
    public string $new_amount = '';
    public string $new_claimed_amount = '';

    /** @var array<\Livewire\Features\SupportFileUploads\TemporaryUploadedFile> */
    public array $newAttachments = [];

    public function mount(ClaimForm $claim): void
    {
        $this->claim = $claim;
        $this->syncEditableLines();
    }

    private function syncEditableLines(): void
    {
        $this->editableLines = $this->claim->lines()->get()->mapWithKeys(fn ($line) => [
            $line->id => [
                'amount' => (string) $line->amount,
                'claimed_amount' => $line->claimed_amount !== null ? (string) $line->claimed_amount : '',
            ],
        ])->all();
    }

    #[Computed]
    public function locked(): bool
    {
        return $this->claim->status === ClaimFormStatus::Closed;
    }

    /** Guard every edit action: a closed claim file is read-only until reopened. */
    private function ensureEditable(): void
    {
        abort_unless(auth()->user()?->can('enter payments'), 403);
        abort_if($this->claim->status === ClaimFormStatus::Closed, 403, 'This claim file is closed and locked.');
    }

    #[Computed]
    public function availableClaimTypes()
    {
        $usedIds = $this->claim->lines()->pluck('claim_type_id');

        return ClaimType::active()->whereNotIn('id', $usedIds)->orderBy('name')->get();
    }

    public function addLine(): void
    {
        $this->ensureEditable();

        $data = $this->validate([
            'new_claim_type_id' => ['required', 'exists:claim_types,id'],
            'new_amount' => ['required', 'numeric', 'min:0'],
            'new_claimed_amount' => ['nullable', 'numeric', 'min:0'],
        ], [], [
            'new_claim_type_id' => 'claim type',
            'new_amount' => 'amount',
            'new_claimed_amount' => 'claimed amount',
        ]);

        if ($this->claim->lines()->where('claim_type_id', $data['new_claim_type_id'])->exists()) {
            $this->addError('new_claim_type_id', 'This claim type has already been added to this file.');

            return;
        }

        $amount = Money::round((float) $data['new_amount']);
        $claimedAmount = $data['new_claimed_amount'] !== null && $data['new_claimed_amount'] !== ''
            ? Money::round((float) $data['new_claimed_amount'])
            : null;

        $this->claim->lines()->create([
            'claim_type_id' => $data['new_claim_type_id'],
            'amount' => $amount,
            'claimed_amount' => $claimedAmount,
            'variance' => $claimedAmount !== null ? Money::round($amount - $claimedAmount) : null,
        ]);

        $this->claim->refresh();
        $this->syncEditableLines();
        $this->reset(['new_claim_type_id', 'new_amount', 'new_claimed_amount']);
        unset($this->availableClaimTypes);
        session()->flash('status', 'Claim type added.');
    }

    /** Fires when a row's Amount/Claimed Amount input loses focus — saves that row instantly. */
    public function updated(string $name): void
    {
        if (str_starts_with($name, 'editableLines.')) {
            [, $lineId] = explode('.', $name);
            $this->saveLine((int) $lineId);
        }
    }

    private function saveLine(int $lineId): void
    {
        $this->ensureEditable();

        $line = $this->claim->lines()->find($lineId);
        if (! $line) {
            return;
        }

        $amount = Money::round((float) ($this->editableLines[$lineId]['amount'] ?? 0));
        $rawClaimed = trim((string) ($this->editableLines[$lineId]['claimed_amount'] ?? ''));
        $claimedAmount = $rawClaimed !== '' ? Money::round((float) $rawClaimed) : null;

        $line->update([
            'amount' => $amount,
            'claimed_amount' => $claimedAmount,
            'variance' => $claimedAmount !== null ? Money::round($amount - $claimedAmount) : null,
        ]);

        $this->editableLines[$lineId] = [
            'amount' => (string) $amount,
            'claimed_amount' => $claimedAmount !== null ? (string) $claimedAmount : '',
        ];
    }

    protected function deleteModel(int $id): void
    {
        $this->ensureEditable();
        $this->claim->lines()->whereKey($id)->delete();
        $this->claim->refresh();
        $this->syncEditableLines();
        unset($this->availableClaimTypes);
        session()->flash('status', 'Claim type removed.');
    }

    #[Computed]
    public function totalAmount(): float
    {
        return Money::round($this->claim->lines->sum('amount'));
    }

    #[Computed]
    public function totalClaimed(): float
    {
        return Money::round($this->claim->lines->sum('claimed_amount'));
    }

    #[Computed]
    public function totalVariance(): float
    {
        return Money::round($this->totalAmount - $this->totalClaimed);
    }

    /** Step 1: confirm before closing (needs at least one line, and every line's Claimed Amount entered). */
    public function confirmClose(): void
    {
        $this->ensureEditable();

        if ($this->claim->lines()->doesntExist()) {
            session()->flash('error', 'Add at least one claim type before closing.');

            return;
        }

        if ($this->claim->lines()->whereNull('claimed_amount')->exists()) {
            session()->flash('error', 'Enter a Claimed Amount for every row before closing.');

            return;
        }

        $this->confirmAction('closeClaim', [], 'Close this claim file? It will be locked from further edits.');
    }

    /** Step 2: lock the file. */
    public function closeClaim(): void
    {
        $this->ensureEditable();

        if ($this->claim->lines()->doesntExist() || $this->claim->lines()->whereNull('claimed_amount')->exists()) {
            session()->flash('error', 'Enter a Claimed Amount for every row before closing.');

            return;
        }

        $this->claim->update(['status' => ClaimFormStatus::Closed, 'closed_at' => now()]);
        $this->claim->refresh();
        unset($this->locked);
        session()->flash('status', 'Claim file closed and locked.');
    }

    public function uploadAttachments(): void
    {
        $this->ensureEditable();

        $this->validate([
            'newAttachments.*' => ['required', 'file', 'mimes:pdf,xls,xlsx,csv,jpg,jpeg,png', 'max:10240'],
        ], [], [
            'newAttachments.*' => 'file',
        ]);

        foreach ($this->newAttachments as $file) {
            $this->claim->attachments()->create([
                'file_path' => $file->store('claims', 'uploads'),
                'original_name' => $file->getClientOriginalName(),
                'uploaded_by' => auth()->id(),
            ]);
        }

        $this->reset(['newAttachments']);
        session()->flash('status', 'File(s) uploaded.');
    }

    public function confirmRemoveAttachment(int $attachmentId): void
    {
        $this->ensureEditable();
        $this->confirmAction('removeAttachment', [$attachmentId], 'Remove this file?');
    }

    public function removeAttachment(int $attachmentId): void
    {
        $this->ensureEditable();

        $attachment = $this->claim->attachments()->find($attachmentId);
        if (! $attachment) {
            return;
        }

        Storage::disk('uploads')->delete($attachment->file_path);
        $attachment->delete();
        session()->flash('status', 'File removed.');
    }

    /** Reopen a closed claim file for edits — admins only. */
    public function reopen(): void
    {
        abort_unless(auth()->user()?->can('edit reconciled forms'), 403);

        if ($this->claim->status === ClaimFormStatus::Closed) {
            $this->claim->update(['status' => ClaimFormStatus::Open, 'closed_at' => null]);
            $this->claim->refresh();
            unset($this->locked);
            session()->flash('status', 'Claim file reopened.');
        }
    }

    public function render()
    {
        $lines = $this->claim->lines()->with('claimType')->orderBy('id')->get();
        $attachments = $this->claim->attachments()->with('uploadedBy')->latest()->get();

        return view('livewire.claims.show', ['lines' => $lines, 'attachments' => $attachments]);
    }
}
