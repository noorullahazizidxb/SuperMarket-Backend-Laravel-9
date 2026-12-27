@extends('pdf.layout')
@section('content')
@include('pdf.header', ['title' => "Sales Report: {$from} to {$to}"])
<table class="data">
    <thead>
        <tr><th>Date</th><th>Bill</th><th>Customer</th><th>Product</th><th class="right">Qty</th><th class="right">Price</th><th class="right">Total ({{ $currency }})</th></tr>
    </thead>
    <tbody>
        @forelse ($lines as $line)
            <tr>
                <td>{{ $line->created_at->format('Y-m-d') }}</td>
                <td>{{ $line->bill_number ?: '—' }}</td>
                <td>{{ $line->customer?->name }}</td>
                <td>{{ $line->product?->name }}</td>
                <td class="right">{{ $line->quantity }}</td>
                <td class="right">{{ number_format($line->unit_price, 2) }}</td>
                <td class="right">{{ number_format($line->total_price, 2) }}</td>
            </tr>
        @empty
            <tr><td colspan="7" class="center muted">No sales in this period.</td></tr>
        @endforelse
    </tbody>
    <tfoot>
        <tr><td colspan="4">Total</td><td class="right">{{ $lines->sum('quantity') }}</td><td></td><td class="right">{{ number_format($lines->sum('total_price'), 2) }}</td></tr>
    </tfoot>
</table>
@endsection
