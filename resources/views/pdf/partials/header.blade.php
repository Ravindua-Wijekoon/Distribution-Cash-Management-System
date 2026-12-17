{{-- Shared report letterhead. Table-based layout for dompdf reliability. --}}
<table style="width: 100%; border-collapse: collapse; margin-bottom: 14px;">
    <tr>
        <td style="width: 56px; vertical-align: top; padding-right: 10px;">
            <img src="{{ public_path('images/kms-logo.png') }}" style="width: 50px; height: 50px;">
        </td>
        <td style="vertical-align: top;">
            <div style="font-size: 16.5px; font-weight: bold; color: #111827;">{{ config('kms.owner.name') }}</div>
            <div style="font-size: 9.5px; color: #4b5563; margin-top: 1px;">{{ config('kms.owner.address') }}</div>
            <div style="font-size: 9.5px; color: #4b5563;">
                {{ implode('  ·  ', config('kms.owner.phones')) }}  ·  {{ config('kms.owner.email') }}
            </div>
        </td>
    </tr>
</table>
<div style="border-top: 1.5px solid #111827; margin-bottom: 12px;"></div>

<div style="margin-bottom: 14px;">
    <div style="font-size: 14.5px; font-weight: bold; color: #111827;">{{ $title }}</div>
    @if (!empty($subtitle))
        <div style="font-size: 9.5px; color: #6b7280; margin-top: 2px;">{{ $subtitle }}</div>
    @endif
</div>
