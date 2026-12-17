<?php

namespace App\Livewire\Concerns;

/**
 * Drives a custom-styled confirmation modal for an arbitrary component
 * method — the app's alternative to the browser's native wire:confirm
 * dialog, for actions (e.g. marking a cheque bounced) that warrant the same
 * look as ConfirmsDeletion's modal rather than a bare browser popup. A
 * button calls confirmAction() instead of the method directly; the modal's
 * confirm button then calls runConfirmedAction() to dispatch to it.
 */
trait ConfirmsAction
{
    public ?string $confirmingMethod = null;

    public array $confirmingParams = [];

    public string $confirmingMessage = '';

    /** 'primary' for a routine status change, 'danger' for one with a real consequence (e.g. bounced). */
    public string $confirmingVariant = 'primary';

    public function confirmAction(string $method, array $params = [], string $message = 'Are you sure?', string $variant = 'primary'): void
    {
        $this->confirmingMethod = $method;
        $this->confirmingParams = $params;
        $this->confirmingMessage = $message;
        $this->confirmingVariant = $variant;
    }

    public function cancelAction(): void
    {
        $this->confirmingMethod = null;
        $this->confirmingParams = [];
        $this->confirmingMessage = '';
        $this->confirmingVariant = 'primary';
    }

    public function runConfirmedAction(): void
    {
        if ($this->confirmingMethod === null) {
            return;
        }

        $method = $this->confirmingMethod;
        $params = $this->confirmingParams;
        $this->cancelAction();

        // Some target methods (e.g. markSettlementDeposited) lean on Livewire's
        // own dispatch to auto-inject a trailing typed service parameter — that
        // only happens when Livewire itself calls the method from a wire:click.
        // Mirror it here: class-typed parameters are resolved from the
        // container, everything else is filled positionally from $params.
        $args = [];
        foreach ((new \ReflectionMethod($this, $method))->getParameters() as $parameter) {
            $type = $parameter->getType();
            $args[] = ($type instanceof \ReflectionNamedType && ! $type->isBuiltin())
                ? app($type->getName())
                : array_shift($params);
        }

        $this->$method(...$args);
    }
}
