<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    @include('pdf.partials.styles')
</head>
<body>
    @include('pdf.partials.header', [
        'title' => 'Tax Payments',
        'subtitle' => $subtitleText,
    ])

    <table class="stat-table">
        <tr>
            <td>
                <div class="stat-label">Payments</div>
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

    <div class="section-title">By tax type</div>
    <table>
        <thead>
            <tr>
                <th>Tax type</th>
                <th class="num">Count</th>
                <th class="num">Amount</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($report['by_tax_type'] as $row)
                <tr>
                    <td>{{ $row->tax_type?->name ?? 'Unknown' }}</td>
                    <td class="num">{{ $row->count }}</td>
                    <td class="num">{{ number_format($row->total, 2) }}</td>
                </tr>
            @empty
                <tr><td colspan="3" class="muted">No payments in this range.</td></tr>
            @endforelse
        </tbody>
    </table>

    <div class="section-title">Payments</div>
    <table>
        <thead>
            <tr>
                <th>Date</th>
                <th>Tax type</th>
                <th class="num">Amount</th>
                <th>Notes</th>
                <th>Recorded by</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($report['rows'] as $row)
                <tr>
                    <td>{{ $row->payment_date->format('Y-m-d') }}</td>
                    <td>{{ $row->taxType?->name ?? 'Unknown' }}</td>
                    <td class="num">{{ number_format($row->amount, 2) }}</td>
                    <td>{{ $row->notes ?? '-' }}</td>
                    <td>{{ $row->recordedBy?->name ?? '-' }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="muted">No payments in this range.</td></tr>
            @endforelse
            <tr class="grand-total-row">
                <td colspan="2">Grand total</td>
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
