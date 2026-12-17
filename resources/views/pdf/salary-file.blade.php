<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    @include('pdf.partials.styles')
</head>
<body>
    @include('pdf.partials.header', [
        'title' => 'Salary File',
        'subtitle' => $subtitleText,
    ])

    <table class="stat-table">
        <tr>
            <td>
                <div class="stat-label">Employees</div>
                <div class="stat-value">{{ $salaryFile->lines->count() }}</div>
            </td>
            <td>
                <div class="stat-label">Total wage</div>
                <div class="stat-value">{{ number_format($totals['wage'], 2) }}</div>
            </td>
            <td>
                <div class="stat-label">Net pay</div>
                <div class="stat-value">{{ number_format($totals['net'], 2) }}</div>
            </td>
            <td>
                <div class="stat-label">Report date</div>
                <div class="stat-value" style="font-size: 11px;">{{ $generatedAt->format('Y-m-d') }}</div>
            </td>
        </tr>
    </table>

    <div class="section-title">Employee salaries</div>
    <table>
        <thead>
            <tr>
                <th>Employee</th>
                <th>EID</th>
                <th>Type</th>
                <th class="num">Wage</th>
                <th class="num">Bonus</th>
                <th class="num">Loan</th>
                <th class="num">Net Pay</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($salaryFile->lines as $line)
                <tr>
                    <td>{{ $line->employee->name }}</td>
                    <td>{{ $line->employee->eid }}</td>
                    <td>{{ $line->employee->employee_type->label() }}</td>
                    <td class="num">{{ number_format($line->wage, 2) }}</td>
                    <td class="num">{{ number_format($line->bonus, 2) }}</td>
                    <td class="num">{{ number_format($line->loan_amount, 2) }}</td>
                    <td class="num">{{ number_format($line->net_pay, 2) }}</td>
                </tr>
            @empty
                <tr><td colspan="7" class="muted">No employees in this file.</td></tr>
            @endforelse
            <tr class="grand-total-row">
                <td colspan="3">Grand total</td>
                <td class="num">{{ number_format($totals['wage'], 2) }}</td>
                <td class="num">{{ number_format($totals['bonus'], 2) }}</td>
                <td class="num">{{ number_format($totals['loan'], 2) }}</td>
                <td class="num">{{ number_format($totals['net'], 2) }}</td>
            </tr>
        </tbody>
    </table>

    <div class="footer">
        Generated {{ $generatedAt->format('Y-m-d H:i') }} · {{ config('kms.owner.name') }}<br>
        This is a system-generated report and does not require a signature.
    </div>
</body>
</html>
