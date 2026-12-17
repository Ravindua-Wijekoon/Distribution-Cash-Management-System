<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    @include('pdf.partials.styles')
</head>
<body>
    @include('pdf.partials.header', [
        'title' => 'Cheque Report',
        'subtitle' => $subtitleText,
    ])

    <table class="stat-table">
        <tr>
            <td>
                <div class="stat-label">Cheques received</div>
                <div class="stat-value">{{ $report['count'] }}</div>
            </td>
            <td>
                <div class="stat-label">Total amount</div>
                <div class="stat-value">{{ number_format($report['total'], 2) }}</div>
            </td>
            <td>
                <div class="stat-label">Bounced</div>
                <div class="stat-value">{{ $report['by_status']->firstWhere('status.value', 'bounced')->count ?? 0 }}</div>
            </td>
            <td>
                <div class="stat-label">Report date</div>
                <div class="stat-value" style="font-size: 11px;">{{ $generatedAt->format('Y-m-d') }}</div>
            </td>
        </tr>
    </table>

    <div class="section-title">By status</div>
    <table>
        <thead>
            <tr>
                <th>Status</th>
                <th class="num">Count</th>
                <th class="num">Amount</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($report['by_status'] as $row)
                <tr>
                    <td>{{ $row->status->label() }}</td>
                    <td class="num">{{ $row->count }}</td>
                    <td class="num">{{ number_format($row->total, 2) }}</td>
                </tr>
            @empty
                <tr><td colspan="3" class="muted">No cheques received in this range.</td></tr>
            @endforelse
        </tbody>
    </table>

    <div class="section-title">Cheques received</div>
    <table>
        <thead>
            <tr>
                <th>Received</th>
                <th>Shop</th>
                <th>Dealership</th>
                <th>Cheque #</th>
                <th>Bank</th>
                <th class="num">Amount</th>
                <th>Deposit date</th>
                <th>Status</th>
                <th>Source</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($report['rows'] as $row)
                <tr>
                    <td>{{ $row->received_date?->format('Y-m-d') }}</td>
                    <td>{{ $row->shop?->name ?? 'Unknown' }}@if ($row->shop?->trashed()) <span class="muted">(deleted)</span>@endif</td>
                    <td>{{ $row->dealership?->name ?? '-' }}</td>
                    <td>{{ $row->cheque_number }}</td>
                    <td>{{ $row->bank_name }}</td>
                    <td class="num">{{ number_format($row->amount, 2) }}</td>
                    <td>{{ $row->deposit_date?->format('Y-m-d') }}</td>
                    <td>{{ $row->status->label() }}</td>
                    <td>{{ $row->source }}</td>
                </tr>
            @empty
                <tr><td colspan="9" class="muted">No cheques received in this range.</td></tr>
            @endforelse
            <tr class="grand-total-row">
                <td colspan="5">Grand total</td>
                <td class="num">{{ number_format($report['total'], 2) }}</td>
                <td colspan="3"></td>
            </tr>
        </tbody>
    </table>

    <div class="footer">
        Generated {{ $generatedAt->format('Y-m-d H:i') }} · {{ config('kms.owner.name') }}<br>
        This is a system-generated report and does not require a signature.
    </div>
</body>
</html>
