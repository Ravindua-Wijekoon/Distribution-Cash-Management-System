<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    @include('pdf.partials.styles')
</head>
<body>
    @include('pdf.partials.header', [
        'title' => 'Dealership / Route Collection Summary',
        'subtitle' => $subtitleText,
    ])

    @php
        $grand = ['billed' => 0, 'cash' => 0, 'cheque' => 0, 'credit' => 0, 'cancelled' => 0, 'purchased' => 0];
    @endphp

    @forelse ($summary as $d)
        @php
            foreach (['billed', 'cash', 'cheque', 'credit', 'cancelled', 'purchased'] as $k) {
                $grand[$k] += $d->{$k};
            }
            $collected = $d->cash + $d->cheque;
            $rate = $d->purchased > 0 ? round($collected / $d->purchased * 100, 1) : 0;
        @endphp
        <div class="section-title">{{ $d->dealership?->name ?? 'Unassigned' }}</div>
        <table>
            <thead>
                <tr>
                    <th>Route</th>
                    <th class="num">Billed</th>
                    <th class="num">Cash</th>
                    <th class="num">Cheque</th>
                    <th class="num">Credit</th>
                    <th class="num">Cancelled</th>
                    <th class="num">Collected</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($d->routes as $r)
                    <tr>
                        <td>{{ $r->route?->name ?? '-' }}</td>
                        <td class="num">{{ number_format($r->billed, 2) }}</td>
                        <td class="num">{{ number_format($r->cash, 2) }}</td>
                        <td class="num">{{ number_format($r->cheque, 2) }}</td>
                        <td class="num">{{ number_format($r->credit, 2) }}</td>
                        <td class="num">{{ number_format($r->cancelled, 2) }}</td>
                        <td class="num">{{ number_format($r->cash + $r->cheque, 2) }}</td>
                    </tr>
                @endforeach
                <tr class="subtotal-row">
                    <td>{{ $d->dealership?->name ?? 'Unassigned' }} total</td>
                    <td class="num">{{ number_format($d->billed, 2) }}</td>
                    <td class="num">{{ number_format($d->cash, 2) }}</td>
                    <td class="num">{{ number_format($d->cheque, 2) }}</td>
                    <td class="num">{{ number_format($d->credit, 2) }}</td>
                    <td class="num">{{ number_format($d->cancelled, 2) }}</td>
                    <td class="num">{{ number_format($collected, 2) }} <span class="muted">({{ $rate }}%)</span></td>
                </tr>
            </tbody>
        </table>
    @empty
        <p class="muted">No reconciled cash forms in the selected range.</p>
    @endforelse

    @if ($summary->isNotEmpty())
        @php
            $grandCollected = $grand['cash'] + $grand['cheque'];
            $grandRate = $grand['purchased'] > 0 ? round($grandCollected / $grand['purchased'] * 100, 1) : 0;
        @endphp
        <table style="margin-top: 10px;">
            <tbody>
                <tr class="grand-total-row">
                    <td style="width: 22%;">Grand total</td>
                    <td class="num">{{ number_format($grand['billed'], 2) }}</td>
                    <td class="num">{{ number_format($grand['cash'], 2) }}</td>
                    <td class="num">{{ number_format($grand['cheque'], 2) }}</td>
                    <td class="num">{{ number_format($grand['credit'], 2) }}</td>
                    <td class="num">{{ number_format($grand['cancelled'], 2) }}</td>
                    <td class="num">{{ number_format($grandCollected, 2) }} ({{ $grandRate }}%)</td>
                </tr>
            </tbody>
        </table>
    @endif

    <div class="footer">
        Generated {{ $generatedAt->format('Y-m-d H:i') }} · {{ config('kms.owner.name') }}<br>
        This is a system-generated report and does not require a signature.
    </div>
</body>
</html>
