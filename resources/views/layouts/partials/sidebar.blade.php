{{-- App sidebar. Permission-aware navigation. --}}
<aside
    x-cloak
    :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
    class="fixed inset-y-0 left-0 z-40 flex w-64 flex-col border-r border-line-light bg-surface-light transition-transform duration-200 dark:border-line-dark dark:bg-surface-dark lg:translate-x-0">

    {{-- Brand --}}
    <div class="flex h-16 items-center justify-between px-5">
        <a href="{{ route('dashboard') }}" wire:navigate>
            <x-ui.logo />
        </a>
        <button @click="sidebarOpen = false" class="text-gray-400 lg:hidden">
            <x-ui.icon name="close" />
        </button>
    </div>

    <nav class="scroll-slim flex-1 space-y-1 overflow-y-auto px-3 pb-6">
        <x-ui.sidebar-link :href="route('dashboard')" icon="dashboard" :active="request()->routeIs('dashboard')">Dashboard</x-ui.sidebar-link>
        <x-ui.sidebar-link :href="route('cash-forms.index')" icon="forms" :active="request()->routeIs('cash-forms.index') || request()->routeIs('cash-forms.reconcile')">Cash Forms</x-ui.sidebar-link>

        @can('upload cash form')
            <x-ui.sidebar-link :href="route('cash-forms.import')" icon="import" :active="request()->routeIs('cash-forms.import')">Import</x-ui.sidebar-link>
        @endcan

        <x-ui.sidebar-link :href="route('cheques.index')" icon="cheque" :active="request()->routeIs('cheques.*')">Cheques</x-ui.sidebar-link>
        <x-ui.sidebar-link :href="route('reports.index')" icon="analytics" :active="request()->routeIs('reports.*')">Reports</x-ui.sidebar-link>

        @can('enter payments')
            <x-ui.sidebar-link :href="route('credit-payments.index')" icon="credit" :active="request()->routeIs('credit-payments.*')">Credit Payments</x-ui.sidebar-link>
            <x-ui.sidebar-link :href="route('bounced-cheques.index')" icon="bounce" :active="request()->routeIs('bounced-cheques.*')">Bounced Cheques</x-ui.sidebar-link>
            <x-ui.sidebar-link :href="route('purchases.index')" icon="purchase" :active="request()->routeIs('purchases.*')">Purchases</x-ui.sidebar-link>
            <x-ui.sidebar-link :href="route('claims.index')" icon="claims" :active="request()->routeIs('claims.*')">Claims</x-ui.sidebar-link>
            <x-ui.sidebar-link :href="route('statutory-payments.index')" icon="bank" :active="request()->routeIs('statutory-payments.*')">EPF & ETF Payments</x-ui.sidebar-link>
            <x-ui.sidebar-link :href="route('tax-payments.index')" icon="tax" :active="request()->routeIs('tax-payments.*')">Tax Payments</x-ui.sidebar-link>
            <x-ui.sidebar-link :href="route('distribution-expenses.index')" icon="expense" :active="request()->routeIs('distribution-expenses.*')">Distribution Expenses</x-ui.sidebar-link>
            <x-ui.sidebar-link :href="route('salary.index')" icon="salary" :active="request()->routeIs('salary.*')">Salary</x-ui.sidebar-link>
        @endcan

        @can('manage master data')
            <x-ui.sidebar-link :href="route('vehicle-expenses.index')" icon="fuel" :active="request()->routeIs('vehicle-expenses.*')">Vehicle Expenses</x-ui.sidebar-link>
        @endcan

        @canany(['manage master data', 'manage users'])
            <p class="px-3 pb-1 pt-5 text-[11px] font-semibold uppercase tracking-wider text-gray-400">Management</p>

            @can('manage master data')
                <x-ui.sidebar-link :href="route('dealerships.index')" icon="dealership" :active="request()->routeIs('dealerships.*')">Dealerships</x-ui.sidebar-link>
                <x-ui.sidebar-link :href="route('routes.index')" icon="route" :active="request()->routeIs('routes.*')">Routes</x-ui.sidebar-link>
                <x-ui.sidebar-link :href="route('shops.index')" icon="shop" :active="request()->routeIs('shops.index')">Shops</x-ui.sidebar-link>
                <x-ui.sidebar-link :href="route('vehicles.index')" icon="vehicle" :active="request()->routeIs('vehicles.*')">Vehicles</x-ui.sidebar-link>
                <x-ui.sidebar-link :href="route('claim-types.index')" icon="claim" :active="request()->routeIs('claim-types.*')">Company Claims Types</x-ui.sidebar-link>
                <x-ui.sidebar-link :href="route('tax-types.index')" icon="tax" :active="request()->routeIs('tax-types.*')">Tax Types</x-ui.sidebar-link>
                <x-ui.sidebar-link :href="route('distribution-expense-types.index')" icon="expense" :active="request()->routeIs('distribution-expense-types.*')">Expense Types</x-ui.sidebar-link>
                <x-ui.sidebar-link :href="route('employees.index')" icon="employee" :active="request()->routeIs('employees.*')">Employees</x-ui.sidebar-link>
            @endcan

            @can('manage users')
                <x-ui.sidebar-link :href="route('users.index')" icon="users" :active="request()->routeIs('users.*')">Users</x-ui.sidebar-link>
            @endcan
        @endcanany
    </nav>

    <div class="border-t border-line-light p-4 text-xs text-gray-400 dark:border-line-dark">
        {{ config('kms.owner.name') }}
    </div>
</aside>

{{-- Mobile overlay --}}
<div x-cloak x-show="sidebarOpen" @click="sidebarOpen = false"
     class="fixed inset-0 z-30 bg-gray-900/50 lg:hidden"></div>
