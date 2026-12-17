<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    @include('pdf.partials.styles')
</head>
<body>
    @include('pdf.partials.header', [
        'title' => 'Company Claims',
        'subtitle' => $subtitleText,
    ])

    @php
        $grand = ['forms' => 0, 'amount' => 0, 'claimed' => 0, 'variance' => 0];
        foreach ($summary as $row) {
            $grand['forms'] += $row->form_count;
            $grand['amount'] += $row->total_amount;
            $grand['claimed'] += $row->total_claimed;
            $grand['variance'] += $row->total_variance;
        }
    @endphp

    <div class="section-title">Overview</div>
    <table>
        <thead>
            <tr>
                <th>Dealership</th>
                <th class="num">Claim files</th>
                <th class="num">Amount</th>
                <th class="num">Claimed</th>
                <th class="num">Variance</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($summary as $row)
                <tr>
                    <td>{{ $row->dealership?->name ?? 'Unknown' }}</td>
                    <td class="num">{{ $row->form_count }}</td>
                    <td class="num">{{ number_format($row->total_amount, 2) }}</td>
                    <td class="num">{{ number_format($row->total_claimed, 2) }}</td>
                    <td class="num">{{ number_format($row->total_variance, 2) }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="muted">No claim files in the selected range.</td></tr>
            @endforelse
        </tbody>
        @if ($summary->isNotEmpty())
            <tfoot>
                <tr class="grand-total-row">
                    <td>Grand total</td>
                    <td class="num">{{ $grand['forms'] }}</td>
                    <td class="num">{{ number_format($grand['amount'], 2) }}</td>
                    <td class="num">{{ number_format($grand['claimed'], 2) }}</td>
                    <td class="num">{{ number_format($grand['variance'], 2) }}</td>
                </tr>
            </tfoot>
        @endif
    </table>

    @if ($summary->isNotEmpty())
        <div class="page-break"></div>

        @include('pdf.partials.header', [
            'title' => 'Company Claims - By Claim File',
            'subtitle' => $subtitleText,
        ])

        @foreach ($summary as $row)
            <div class="section-title">{{ $row->dealership?->name ?? 'Unknown' }}</div>
            <table>
                <thead>
                    <tr>
                        <th>Period</th>
                        <th>Status</th>
                        <th class="num">Amount</th>
                        <th class="num">Claimed</th>
                        <th class="num">Variance</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($row->forms as $form)
                        <tr>
                            <td>{{ $form->date_from->format('Y-m-d') }} to {{ $form->date_to->format('Y-m-d') }}</td>
                            <td>{{ $form->status->label() }}</td>
                            <td class="num">{{ number_format($form->lines->sum('amount'), 2) }}</td>
                            <td class="num">{{ number_format($form->lines->sum('claimed_amount'), 2) }}</td>
                            <td class="num">{{ number_format($form->lines->sum('amount') - $form->lines->sum('claimed_amount'), 2) }}</td>
                        </tr>
                    @endforeach
                    <tr class="subtotal-row">
                        <td colspan="2">{{ $row->dealership?->name ?? 'Unknown' }} total ({{ $row->form_count }})</td>
                        <td class="num">{{ number_format($row->total_amount, 2) }}</td>
                        <td class="num">{{ number_format($row->total_claimed, 2) }}</td>
                        <td class="num">{{ number_format($row->total_variance, 2) }}</td>
                    </tr>
                </tbody>
            </table>

            <table style="margin-top: 4px;">
                <thead>
                    <tr>
                        <th>Claim type</th>
                        <th class="num">Amount</th>
                        <th class="num">Claimed</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($row->by_type as $t)
                        @if ($t->amount > 0 || $t->claimed_amount > 0)
                            <tr>
                                <td>{{ $t->claim_type->name }}</td>
                                <td class="num">{{ number_format($t->amount, 2) }}</td>
                                <td class="num">{{ number_format($t->claimed_amount, 2) }}</td>
                            </tr>
                        @endif
                    @endforeach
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
