<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    @include('pdf.partials.styles')
</head>
<body>
    @include('pdf.partials.header', [
        'title' => 'Vehicle Expenses',
        'subtitle' => $subtitleText,
    ])

    @php
        $categories = \App\Enums\VehicleExpenseCategory::cases();
        $grand = ['count' => 0, 'total' => 0];
        $grandByCategory = collect($categories)->mapWithKeys(fn ($c) => [$c->value => 0]);
        foreach ($summary as $row) {
            $grand['count'] += $row->expense_count;
            $grand['total'] += $row->total;
            foreach ($categories as $c) {
                $grandByCategory[$c->value] += $row->by_category[$c->value];
            }
        }
    @endphp

    <div class="section-title">Overview</div>
    <table>
        <thead>
            <tr>
                <th>Vehicle</th>
                <th class="num">Expenses</th>
                @foreach ($categories as $c)
                    <th class="num">{{ $c->label() }}</th>
                @endforeach
                <th class="num">Total</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($summary as $row)
                <tr>
                    <td>
                        {{ $row->vehicle?->registration_no ?? 'Unassigned' }}{{ $row->vehicle?->name ? ' - '.$row->vehicle->name : '' }}
                    </td>
                    <td class="num">{{ $row->expense_count }}</td>
                    @foreach ($categories as $c)
                        <td class="num">{{ number_format($row->by_category[$c->value], 2) }}</td>
                    @endforeach
                    <td class="num">{{ number_format($row->total, 2) }}</td>
                </tr>
            @empty
                <tr><td colspan="{{ count($categories) + 3 }}" class="muted">No vehicle expenses in the selected range.</td></tr>
            @endforelse
        </tbody>
        @if ($summary->isNotEmpty())
            <tfoot>
                <tr class="grand-total-row">
                    <td>Grand total</td>
                    <td class="num">{{ $grand['count'] }}</td>
                    @foreach ($categories as $c)
                        <td class="num">{{ number_format($grandByCategory[$c->value], 2) }}</td>
                    @endforeach
                    <td class="num">{{ number_format($grand['total'], 2) }}</td>
                </tr>
            </tfoot>
        @endif
    </table>

    @if ($summary->isNotEmpty())
        <div class="page-break"></div>

        @include('pdf.partials.header', [
            'title' => 'Vehicle Expenses - By Expense',
            'subtitle' => $subtitleText,
        ])

        @foreach ($summary as $row)
            <div class="section-title">
                {{ $row->vehicle?->registration_no ?? 'Unassigned' }}{{ $row->vehicle?->name ? ' - '.$row->vehicle->name : '' }}
            </div>
            <table>
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Category</th>
                        <th class="num">Amount</th>
                        <th>Notes</th>
                        <th>Recorded by</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($row->expenses as $e)
                        <tr>
                            <td>{{ $e->expense_date->format('Y-m-d') }}</td>
                            <td>{{ $e->category->label() }}</td>
                            <td class="num">{{ number_format($e->amount, 2) }}</td>
                            <td>{{ $e->notes ?? '-' }}</td>
                            <td>{{ $e->recordedBy?->name ?? '-' }}</td>
                        </tr>
                    @endforeach
                    <tr class="subtotal-row">
                        <td colspan="2">
                            {{ $row->vehicle?->registration_no ?? 'Unassigned' }} total ({{ $row->expense_count }})
                        </td>
                        <td class="num">{{ number_format($row->total, 2) }}</td>
                        <td colspan="2"></td>
                    </tr>
                </tbody>
            </table>
        @endforeach
    @endif

    <div class="footer">
        Generated {{ $generatedAt->format('Y-m-d H:i') }} · {{ config('kms.owner.name') }}<br>
        This is a system-generated report and does not require a signature.
    </div>
</body>
</html>
