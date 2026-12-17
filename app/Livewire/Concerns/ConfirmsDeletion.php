<?php

namespace App\Livewire\Concerns;

/**
 * Drives the custom delete-confirmation modal. The host component implements
 * deleteModel() to perform the (soft) delete; the trait handles the open/confirm
 * /cancel state so every list page shares one consistent flow.
 */
trait ConfirmsDeletion
{
    /** Id of the record awaiting delete confirmation (null = modal closed). */
    public ?int $confirmingDeleteId = null;

    public function confirmDelete(int $id): void
    {
        $this->confirmingDeleteId = $id;
    }

    public function cancelDelete(): void
    {
        $this->confirmingDeleteId = null;
    }

    public function deleteConfirmed(): void
    {
        if ($this->confirmingDeleteId !== null) {
            $this->deleteModel($this->confirmingDeleteId);
        }

        $this->confirmingDeleteId = null;
    }

    /** Perform the soft delete for the given id. */
    abstract protected function deleteModel(int $id): void;
}
