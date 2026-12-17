<?php

namespace App\Livewire\MasterData;

use App\Models\Route as RouteModel;
use App\Models\Shop;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Route shops')]
class RouteShops extends Component
{
    public RouteModel $route;
    public string $search = '';

    public function mount(RouteModel $route): void
    {
        $this->route = $route;
    }

    public function attach(int $shopId): void
    {
        $nextOrder = (int) $this->route->shops()->max('sort_order') + 1;
        $this->route->shops()->syncWithoutDetaching([$shopId => ['sort_order' => $nextOrder]]);
        $this->search = '';
    }

    public ?int $confirmingDetachId = null;

    public function confirmDetach(int $shopId): void
    {
        $this->confirmingDetachId = $shopId;
    }

    public function cancelDetach(): void
    {
        $this->confirmingDetachId = null;
    }

    public function detachConfirmed(): void
    {
        if ($this->confirmingDetachId !== null) {
            $this->route->shops()->detach($this->confirmingDetachId);
        }
        $this->confirmingDetachId = null;
        session()->flash('status', 'Shop removed from route.');
    }

    public function render()
    {
        $assigned = $this->route->shops()->get();
        $assignedIds = $assigned->pluck('id');

        $candidates = collect();
        if (strlen($this->search) >= 2) {
            $candidates = Shop::active()
                ->whereNotIn('id', $assignedIds)
                ->where('name', 'like', "%{$this->search}%")
                ->orderBy('name')
                ->limit(8)
                ->get();
        }

        return view('livewire.master-data.route-shops', [
            'assigned' => $assigned,
            'candidates' => $candidates,
        ]);
    }
}
