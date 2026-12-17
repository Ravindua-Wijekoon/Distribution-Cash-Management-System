<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    @include('pdf.partials.styles')
</head>
<body>
    @include('pdf.partials.header', [
        'title' => 'Distribution Expenses',
        'subtitle' => $subtitleText,
    ])

    <table class="stat-table">
        <tr>
            <td>
                <div class="stat-label">Expenses</div>
                <div class="stat-value">{{ $report['count'] }}</div>
            </td>
            <td>
                <div class="stat-label">Total amount</div>
                <div class="stat-value">{{ number_format($report['total'], 2) }}</div>
            </td>
            <td>
                <div class="stat-label">Report date</div>
                <div class="stat-value" style="font-size: 11px;">{{ $generatedAt->format('Y-m-d') }}</div>
            </td>
        </tr>
    </table>

    @if ($report['by_dealership']->count() > 1)
        <div class="section-title">By dealership</div>
        <table>
            <thead>
                <tr>
                    <th>Dealership</th>
                    <th class="num">Count</th>
                    <th class="num">Amount</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($report['by_dealership'] as $row)
                    <tr>
                        <td>{{ $row->dealership?->name ?? 'Unknown' }}</td>
                        <td class="num">{{ $row->count }}</td>
                        <td class="num">{{ number_format($row->total, 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="muted">No expenses in this range.</td></tr>
                @endforelse
            </tbody>
        </table>
    @endif

    <div class="section-title">By expense type</div>
    <table>
        <thead>
            <tr>
                <th>Expense type</th>
                <th class="num">Count</th>
                <th class="num">Amount</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($report['by_type'] as $row)
                <tr>
                    <td>{{ $row->expense_type?->name ?? 'Unknown' }}</td>
                    <td class="num">{{ $row->count }}</td>
                    <td class="num">{{ number_format($row->total, 2) }}</td>
                </tr>
            @empty
                <tr><td colspan="3" class="muted">No expenses in this range.</td></tr>
            @endforelse
        </tbody>
    </table>

    <div class="section-title">Expenses</div>
    <table>
        <thead>
            <tr>
                <th>Date</th>
                <th>Dealership</th>
                <th>Expense type</th>
                <th class="num">Amount</th>
                <th>Notes</th>
                <th>Recorded by</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($report['rows'] as $row)
                <tr>
                    <td>{{ $row->expense_date->format('Y-m-d') }}</td>
                    <td>{{ $row->dealership?->name ?? 'Unknown' }}</td>
                    <td>{{ $row->distributionExpenseType?->name ?? 'Unknown' }}</td>
                    <td class="num">{{ number_format($row->amount, 2) }}</td>
                    <td>{{ $row->notes ?? '-' }}</td>
                    <td>{{ $row->recordedBy?->name ?? '-' }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="muted">No expenses in this range.</td></tr>
            @endforelse
            <tr class="grand-total-row">
                <td colspan="3">Grand total</td>
                <td class="num">{{ number_format($report['total'], 2) }}</td>
                <td colspan="2"></td>
            </tr>
        </tbody>
    </table>

    <div class="footer">
        Generated {{ $generatedAt->format('Y-m-d H:i') }} · {{ config('kms.owner.name') }}<br>
        This is a system-generated report and does not require a signature.
    </div>
</body>
</html>
