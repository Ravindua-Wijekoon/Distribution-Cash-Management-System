<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    @include('pdf.partials.styles')
</head>
<body>
    @include('pdf.partials.header', [
        'title' => 'Outstanding Credit Report',
        'subtitle' => $subtitleText,
    ])

    <table class="stat-table">
        <tr>
            <td>
                <div class="stat-label">Total outstanding</div>
                <div class="stat-value">{{ number_format($receivables['total'], 2) }}</div>
            </td>
            <td>
                <div class="stat-label">Shops with a balance</div>
                <div class="stat-value">{{ $receivables['by_shop']->count() }}</div>
            </td>
            <td>
                <div class="stat-label">31+ days</div>
                <div class="stat-value">{{ number_format($receivables['ageing']['31-45'] + $receivables['ageing']['46-60'] + $receivables['ageing']['61+'], 2) }}</div>
            </td>
            <td>
                <div class="stat-label">Report date</div>
                <div class="stat-value" style="font-size: 11px;">{{ $generatedAt->format('Y-m-d') }}</div>
            </td>
        </tr>
    </table>

    <div class="section-title">Ageing</div>
    <table>
        <thead>
            <tr>
                @foreach ($receivables['ageing'] as $bucket => $val)
                    <th>{{ $bucket }} days</th>
                @endforeach
                <th>Total</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                @foreach ($receivables['ageing'] as $val)
                    <td>{{ number_format($val, 2) }}</td>
                @endforeach
                <td class="bold">{{ number_format($receivables['total'], 2) }}</td>
            </tr>
        </tbody>
    </table>

    <div class="section-title">By dealership</div>
    <table>
        <thead>
            <tr>
                <th>Dealership</th>
                <th class="num">Outstanding</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($receivables['by_dealership'] as $row)
                <tr>
                    <td>{{ $row->dealership?->name ?? 'Unassigned' }}</td>
                    <td class="num">{{ number_format($row->total, 2) }}</td>
                </tr>
            @empty
                <tr><td colspan="2" class="muted">No outstanding credit.</td></tr>
            @endforelse
        </tbody>
    </table>

    {{-- Shop-wise breakdown starts on its own page --}}
    <div class="page-break"></div>

    @include('pdf.partials.header', [
        'title' => 'Outstanding Credit Report - By Shop',
        'subtitle' => $subtitleText,
    ])

    <table>
        <thead>
            <tr>
                <th>Shop</th>
                @foreach ($receivables['ageing'] as $bucket => $val)
                    <th class="num">{{ $bucket }} days</th>
                @endforeach
                <th class="num">Total</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($receivables['by_shop'] as $row)
                <tr>
                    <td>{{ $row->shop?->name ?? 'Unknown' }}@if ($row->shop?->trashed()) <span class="muted">(deleted)</span>@endif</td>
                    @foreach ($receivables['ageing'] as $bucket => $val)
                        <td class="num">{{ number_format($row->buckets[$bucket], 2) }}</td>
                    @endforeach
                    <td class="num bold">{{ number_format($row->total, 2) }}</td>
                </tr>
            @empty
                <tr><td colspan="{{ count($receivables['ageing']) + 2 }}" class="muted">No outstanding credit.</td></tr>
            @endforelse
            <tr class="grand-total-row">
                <td>Grand total</td>
                @foreach ($receivables['ageing'] as $val)
                    <td class="num">{{ number_format($val, 2) }}</td>
                @endforeach
                <td class="num">{{ number_format($receivables['total'], 2) }}</td>
            </tr>
        </tbody>
    </table>

    <div class="footer">
        Generated {{ $generatedAt->format('Y-m-d H:i') }} · {{ config('kms.owner.name') }}<br>
        This is a system-generated report and does not require a signature.
    </div>
</body>
</html>
