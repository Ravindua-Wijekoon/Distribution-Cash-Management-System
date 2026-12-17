<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    @include('pdf.partials.styles')
</head>
<body>
    @include('pdf.partials.header', [
        'title' => 'Dealership-wise Purchasing',
        'subtitle' => $subtitleText,
    ])

    @php
        $grand = ['count' => 0, 'total' => 0, 'paid' => 0, 'outstanding' => 0, 'reversed' => 0];
        foreach ($summary as $d) {
            $grand['count'] += $d->purchase_count;
            $grand['total'] += $d->total;
            $grand['paid'] += $d->paid;
            $grand['outstanding'] += $d->outstanding;
            $grand['reversed'] += $d->reversed;
        }
    @endphp

    <div class="section-title">Overview</div>
    <table>
        <thead>
            <tr>
                <th>Dealership</th>
                <th class="num">Purchases</th>
                <th class="num">Total</th>
                <th class="num">Paid</th>
                <th class="num">Outstanding</th>
                <th class="num">Reversed</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($summary as $d)
                <tr>
                    <td>{{ $d->dealership?->name ?? 'Unassigned' }}</td>
                    <td class="num">{{ $d->purchase_count }}</td>
                    <td class="num">{{ number_format($d->total, 2) }}</td>
                    <td class="num">{{ number_format($d->paid, 2) }}</td>
                    <td class="num">{{ number_format($d->outstanding, 2) }}</td>
                    <td class="num">{{ number_format($d->reversed, 2) }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="muted">No purchases in the selected range.</td></tr>
            @endforelse
        </tbody>
        @if ($summary->isNotEmpty())
            <tfoot>
                <tr class="grand-total-row">
                    <td>Grand total</td>
                    <td class="num">{{ $grand['count'] }}</td>
                    <td class="num">{{ number_format($grand['total'], 2) }}</td>
                    <td class="num">{{ number_format($grand['paid'], 2) }}</td>
                    <td class="num">{{ number_format($grand['outstanding'], 2) }}</td>
                    <td class="num">{{ number_format($grand['reversed'], 2) }}</td>
                </tr>
            </tfoot>
        @endif
    </table>

    @if ($summary->isNotEmpty())
        <div class="page-break"></div>

        @include('pdf.partials.header', [
            'title' => 'Dealership-wise Purchasing - By Purchase',
            'subtitle' => $subtitleText,
        ])

        @foreach ($summary as $d)
            <div class="section-title">{{ $d->dealership?->name ?? 'Unassigned' }}</div>
            <table>
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Invoice</th>
                        <th>Method</th>
                        <th class="num">Amount</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($d->purchases as $p)
                        <tr>
                            <td>{{ $p->purchased_on->format('Y-m-d') }}</td>
                            <td>{{ $p->invoice_number ?? '-' }}</td>
                            <td>{{ ucfirst($p->method) }}</td>
                            <td class="num">{{ number_format($p->amount, 2) }}</td>
                            <td>
                                @if ($p->method === 'cash')
                                    @if ($p->payment?->reversed_at)
                                        Reversed {{ $p->payment->reversed_at->format('Y-m-d') }}
                                        by {{ $p->payment->reversedBy?->name ?? '-' }}: {{ $p->payment->reversal_reason }}
                                    @else
                                        Paid (cash)
                                    @endif
                                @elseif ($p->payment_status === 'unpaid')
                                    Unpaid
                                    @if ($p->payment?->reversed_at)
                                        - previously paid, reversed {{ $p->payment->reversed_at->format('Y-m-d') }}
                                        by {{ $p->payment->reversedBy?->name ?? '-' }}: {{ $p->payment->reversal_reason }}
                                    @endif
                                @elseif ($p->payment)
                                    Paid
                                    @if ($p->payment->method === 'cheque' && $p->payment->chequeDetail)
                                        - cheque {{ $p->payment->chequeDetail->cheque_number }}
                                        {{ $p->payment->chequeDetail->bank_name }}
                                        ({{ $p->payment->chequeDetail->status->label() }})
                                    @else
                                        - cash
                                    @endif
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    <tr class="subtotal-row">
                        <td colspan="3">{{ $d->dealership?->name ?? 'Unassigned' }} total ({{ $d->purchase_count }})</td>
                        <td class="num">{{ number_format($d->total, 2) }}</td>
                        <td></td>
                    </tr>
                </tbody>
            </table>
        @endforeach
    @endif

    <p class="muted" style="margin-top: 8px;">
        "Outstanding" is credit purchases, and cheque purchases whose cheque bounced, not yet paid off. "Reversed" is
        a cash purchase whose payment was later undone - the purchase itself still stands, but the cash no longer
        counts as having left the till.
    </p>

    <div class="footer">
        Generated {{ $generatedAt->format('Y-m-d H:i') }} · {{ config('kms.owner.name') }}<br>
        This is a system-generated report and does not require a signature.
    </div>
</body>
</html>
