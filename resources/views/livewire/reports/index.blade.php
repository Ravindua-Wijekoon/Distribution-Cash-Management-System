<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-semibold text-gray-900 dark:text-white">Reports</h1>
        <p class="text-sm text-gray-500 dark:text-gray-400">Generate PDF reports for collections and outstanding credit.</p>
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        <x-ui.card title="Cheque Report" subtitle="Every cheque received (bill payments, credit repayments, bounce settlements) with its current status, in the selected date range and dealerships.">
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <x-input-label value="Dealership" />
                    <x-ui.select wire:model.live="chq_dealership_id" class="mt-1 block w-full">
                        <option value="">All dealerships</option>
                        @foreach ($dealerships as $d)
                            <option value="{{ $d->id }}">{{ $d->name }}</option>
                        @endforeach
                    </x-ui.select>
                </div>
                <div>
                    <x-input-label value="From" />
                    <x-ui.input type="date" wire:model.live="chq_from" class="mt-1 block w-full" />
                </div>
                <div>
                    <x-input-label value="To" />
                    <x-ui.input type="date" wire:model.live="chq_to" class="mt-1 block w-full" />
                </div>
            </div>

            <a href="{{ route('reports.cheques', array_filter([
                    'dealership_ids' => $chq_dealership_id ? [$chq_dealership_id] : [],
                    'from' => $chq_from,
                    'to' => $chq_to,
                ])) }}"
               target="_blank"
               class="mt-4 inline-flex items-center gap-2 rounded-full bg-primary-600 px-4 py-2 text-sm font-medium text-white hover:bg-primary-700">
                <x-ui.icon name="import" class="h-4 w-4" /> Download PDF
            </a>
        </x-ui.card>

        <x-ui.card title="Dealership / Route Collection Summary" subtitle="Billed, cash, cheque, credit and cancelled totals, grouped by dealership and route.">
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <x-input-label value="Dealership" />
                    <x-ui.select wire:model.live="cs_dealership_id" class="mt-1 block w-full">
                        <option value="">All dealerships</option>
                        @foreach ($dealerships as $d)
                            <option value="{{ $d->id }}">{{ $d->name }}</option>
                        @endforeach
                    </x-ui.select>
                </div>
                <div>
                    <x-input-label value="Route" />
                    <x-ui.select wire:model.live="cs_route_id" class="mt-1 block w-full" :disabled="$csRoutes->isEmpty()">
                        <option value="">All routes</option>
                        @foreach ($csRoutes as $r)
                            <option value="{{ $r->id }}">{{ $r->name }}</option>
                        @endforeach
                    </x-ui.select>
                </div>
                <div>
                    <x-input-label value="From" />
                    <x-ui.input type="date" wire:model.live="cs_from" class="mt-1 block w-full" />
                </div>
                <div>
                    <x-input-label value="To" />
                    <x-ui.input type="date" wire:model.live="cs_to" class="mt-1 block w-full" />
                </div>
            </div>

            <a href="{{ route('reports.collection-summary', array_filter([
                    'dealership_id' => $cs_dealership_id,
                    'route_id' => $cs_route_id,
                    'from' => $cs_from,
                    'to' => $cs_to,
                ])) }}"
               target="_blank"
               class="mt-4 inline-flex items-center gap-2 rounded-full bg-primary-600 px-4 py-2 text-sm font-medium text-white hover:bg-primary-700">
                <x-ui.icon name="import" class="h-4 w-4" /> Download PDF
            </a>
        </x-ui.card>

        <x-ui.card title="Outstanding Credit Report" subtitle="Page 1: summary and ageing. Page 2 onward: every shop's balance by age.">
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <x-input-label value="Dealership" />
                    <x-ui.select wire:model.live="cr_dealership_id" class="mt-1 block w-full">
                        <option value="">All dealerships</option>
                        @foreach ($dealerships as $d)
                            <option value="{{ $d->id }}">{{ $d->name }}</option>
                        @endforeach
                    </x-ui.select>
                </div>
                <div>
                    <x-input-label value="Route" />
                    <x-ui.select wire:model.live="cr_route_id" class="mt-1 block w-full" :disabled="$crRoutes->isEmpty()">
                        <option value="">All routes</option>
                        @foreach ($crRoutes as $r)
                            <option value="{{ $r->id }}">{{ $r->name }}</option>
                        @endforeach
                    </x-ui.select>
                </div>
                <div>
                    <x-input-label value="Bills from (optional)" />
                    <x-ui.input type="date" wire:model.live="cr_from" class="mt-1 block w-full" />
                </div>
                <div>
                    <x-input-label value="Bills to (optional)" />
                    <x-ui.input type="date" wire:model.live="cr_to" class="mt-1 block w-full" />
                </div>
            </div>
            <p class="mt-2 text-xs text-gray-400">
                Leave the date fields blank for the total owed right now. Set them to instead scope to balances still
                owed from bills issued in that window - the report still shows today's remaining balance either way.
            </p>

            <a href="{{ route('reports.credit', array_filter([
                    'dealership_id' => $cr_dealership_id,
                    'route_id' => $cr_route_id,
                    'from' => $cr_from,
                    'to' => $cr_to,
                ])) }}"
               target="_blank"
               class="mt-4 inline-flex items-center gap-2 rounded-full bg-primary-600 px-4 py-2 text-sm font-medium text-white hover:bg-primary-700">
                <x-ui.icon name="import" class="h-4 w-4" /> Download PDF
            </a>
        </x-ui.card>

        <x-ui.card title="Dealership-wise Purchasing" subtitle="Stock bought from each dealership's company - total, paid, outstanding credit and reversed, in the selected date range.">
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <x-input-label value="Dealership" />
                    <x-ui.select wire:model.live="pur_dealership_id" class="mt-1 block w-full">
                        <option value="">All dealerships</option>
                        @foreach ($dealerships as $d)
                            <option value="{{ $d->id }}">{{ $d->name }}</option>
                        @endforeach
                    </x-ui.select>
                </div>
                <div>
                    <x-input-label value="From" />
                    <x-ui.input type="date" wire:model.live="pur_from" class="mt-1 block w-full" />
                </div>
                <div>
                    <x-input-label value="To" />
                    <x-ui.input type="date" wire:model.live="pur_to" class="mt-1 block w-full" />
                </div>
            </div>

            <a href="{{ route('reports.purchasing', array_filter([
                    'dealership_id' => $pur_dealership_id,
                    'from' => $pur_from,
                    'to' => $pur_to,
                ])) }}"
               target="_blank"
               class="mt-4 inline-flex items-center gap-2 rounded-full bg-primary-600 px-4 py-2 text-sm font-medium text-white hover:bg-primary-700">
                <x-ui.icon name="import" class="h-4 w-4" /> Download PDF
            </a>
        </x-ui.card>

        <x-ui.card title="Vehicle Expenses" subtitle="Fuel, repair, maintenance, insurance and other costs, grouped by vehicle, in the selected date range.">
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <x-input-label value="Vehicle" />
                    <x-ui.select wire:model.live="ve_vehicle_id" class="mt-1 block w-full">
                        <option value="">All vehicles</option>
                        @foreach ($vehicles as $v)
                            <option value="{{ $v->id }}">{{ $v->registration_no }}{{ $v->name ? ' - '.$v->name : '' }}</option>
                        @endforeach
                    </x-ui.select>
                </div>
                <div>
                    <x-input-label value="From" />
                    <x-ui.input type="date" wire:model.live="ve_from" class="mt-1 block w-full" />
                </div>
                <div>
                    <x-input-label value="To" />
                    <x-ui.input type="date" wire:model.live="ve_to" class="mt-1 block w-full" />
                </div>
            </div>

            <a href="{{ route('reports.vehicle-expenses', array_filter([
                    'vehicle_id' => $ve_vehicle_id,
                    'from' => $ve_from,
                    'to' => $ve_to,
                ])) }}"
               target="_blank"
               class="mt-4 inline-flex items-center gap-2 rounded-full bg-primary-600 px-4 py-2 text-sm font-medium text-white hover:bg-primary-700">
                <x-ui.icon name="import" class="h-4 w-4" /> Download PDF
            </a>
        </x-ui.card>

        <x-ui.card title="Company Claims" subtitle="Discounts, free issue goods, returns and damage claims, grouped by dealership, in the selected date range.">
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <x-input-label value="Dealership" />
                    <x-ui.select wire:model.live="cl_dealership_id" class="mt-1 block w-full">
                        <option value="">All dealerships</option>
                        @foreach ($dealerships as $d)
                            <option value="{{ $d->id }}">{{ $d->name }}</option>
                        @endforeach
                    </x-ui.select>
                </div>
                <div>
                    <x-input-label value="From" />
                    <x-ui.input type="date" wire:model.live="cl_from" class="mt-1 block w-full" />
                </div>
                <div>
                    <x-input-label value="To" />
                    <x-ui.input type="date" wire:model.live="cl_to" class="mt-1 block w-full" />
                </div>
            </div>

            <a href="{{ route('reports.claims', array_filter([
                    'dealership_id' => $cl_dealership_id,
                    'from' => $cl_from,
                    'to' => $cl_to,
                ])) }}"
               target="_blank"
               class="mt-4 inline-flex items-center gap-2 rounded-full bg-primary-600 px-4 py-2 text-sm font-medium text-white hover:bg-primary-700">
                <x-ui.icon name="import" class="h-4 w-4" /> Download PDF
            </a>
        </x-ui.card>

        <x-ui.card title="EPF / ETF Payments" subtitle="Every EPF and ETF payment made, with a subtotal per type, in the selected date range.">
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <x-input-label value="Type" />
                    <x-ui.select wire:model.live="sp_type" class="mt-1 block w-full">
                        <option value="">All types</option>
                        <option value="epf">EPF</option>
                        <option value="etf">ETF</option>
                    </x-ui.select>
                </div>
                <div>
                    <x-input-label value="From" />
                    <x-ui.input type="date" wire:model.live="sp_from" class="mt-1 block w-full" />
                </div>
                <div>
                    <x-input-label value="To" />
                    <x-ui.input type="date" wire:model.live="sp_to" class="mt-1 block w-full" />
                </div>
            </div>

            <a href="{{ route('reports.statutory-payments', array_filter([
                    'type' => $sp_type,
                    'from' => $sp_from,
                    'to' => $sp_to,
                ])) }}"
               target="_blank"
               class="mt-4 inline-flex items-center gap-2 rounded-full bg-primary-600 px-4 py-2 text-sm font-medium text-white hover:bg-primary-700">
                <x-ui.icon name="import" class="h-4 w-4" /> Download PDF
            </a>
        </x-ui.card>

        <x-ui.card title="Tax Payments" subtitle="Every tax payment made, with a subtotal per tax type, in the selected date range.">
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <x-input-label value="Tax type" />
                    <x-ui.select wire:model.live="tp_tax_type_id" class="mt-1 block w-full">
                        <option value="">All tax types</option>
                        @foreach ($taxTypes as $t)
                            <option value="{{ $t->id }}">{{ $t->name }}</option>
                        @endforeach
                    </x-ui.select>
                </div>
                <div>
                    <x-input-label value="From" />
                    <x-ui.input type="date" wire:model.live="tp_from" class="mt-1 block w-full" />
                </div>
                <div>
                    <x-input-label value="To" />
                    <x-ui.input type="date" wire:model.live="tp_to" class="mt-1 block w-full" />
                </div>
            </div>

            <a href="{{ route('reports.tax-payments', array_filter([
                    'tax_type_id' => $tp_tax_type_id,
                    'from' => $tp_from,
                    'to' => $tp_to,
                ])) }}"
               target="_blank"
               class="mt-4 inline-flex items-center gap-2 rounded-full bg-primary-600 px-4 py-2 text-sm font-medium text-white hover:bg-primary-700">
                <x-ui.icon name="import" class="h-4 w-4" /> Download PDF
            </a>
        </x-ui.card>

        <x-ui.card title="Distribution Expenses" subtitle="Operating expenses incurred per dealership, with a subtotal per expense type, in the selected date range.">
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <x-input-label value="Dealership" />
                    <x-ui.select wire:model.live="de_dealership_id" class="mt-1 block w-full">
                        <option value="">All dealerships</option>
                        @foreach ($dealerships as $d)
                            <option value="{{ $d->id }}">{{ $d->name }}</option>
                        @endforeach
                    </x-ui.select>
                </div>
                <div>
                    <x-input-label value="From" />
                    <x-ui.input type="date" wire:model.live="de_from" class="mt-1 block w-full" />
                </div>
                <div>
                    <x-input-label value="To" />
                    <x-ui.input type="date" wire:model.live="de_to" class="mt-1 block w-full" />
                </div>
            </div>

            <a href="{{ route('reports.distribution-expenses', array_filter([
                    'dealership_id' => $de_dealership_id,
                    'from' => $de_from,
                    'to' => $de_to,
                ])) }}"
               target="_blank"
               class="mt-4 inline-flex items-center gap-2 rounded-full bg-primary-600 px-4 py-2 text-sm font-medium text-white hover:bg-primary-700">
                <x-ui.icon name="import" class="h-4 w-4" /> Download PDF
            </a>
        </x-ui.card>
    </div>
</div>
