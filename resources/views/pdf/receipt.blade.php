@extends('pdf.layout')
@section('font', '9pt')
@section('content')
<div class="center head">
    @if ($logo)<img src="{{ $logo }}" style="max-height:48px;max-width:120px"><br>@endif
    <h1>{{ $store }}</h1>
    <div>{{ $title }}</div>
</div>
<table class="plain">
    <tr><td>Bill no.</td><td class="right">{{ $first->bill_number ?: '—' }}</td></tr>
    <tr><td>Date</td><td class="right">{{ $first->created_at->format('Y-m-d H:i') }}</td></tr>
    <tr><td>Customer</td><td class="right">{{ $first->customer?->name }}</td></tr>
</table>
<table class="plain" style="margin-top:6px;border-top:1px dashed #111827">
    @foreach ($lines as $line)
        <tr><td colspan="2" style="padding-top:5px">{{ $line->product?->name }}</td></tr>
        <tr>
            <td class="muted">{{ $line->quantity }} × {{ number_format($line->unit_price, 2) }}</td>
            <td class="right">{{ number_format($line->total_price, 2) }}</td>
        </tr>
    @endforeach
</table>
<table class="plain" style="margin-top:6px;border-top:1px dashed #111827;font-size:12pt;font-weight:bold">
    <tr><td>{{ $paid ? 'TOTAL' : 'AMOUNT OWED' }}</td><td class="right">{{ number_format($lines->sum('total_price'), 2) }} {{ $currency }}</td></tr>
</table>
<p class="center muted">{{ $paid ? 'Thank you for shopping with us.' : 'Please keep this slip until the amount is paid.' }}</p>
@endsection
