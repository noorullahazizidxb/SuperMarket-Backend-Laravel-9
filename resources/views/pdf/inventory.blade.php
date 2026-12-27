@extends('pdf.layout')
@section('content')
@include('pdf.header')
<table class="data">
    <thead>
        <tr><th>Barcode</th><th>Product</th><th class="right">Price ({{ $currency }})</th><th class="right">In stock</th><th class="right">Sold</th><th class="right">On loan</th></tr>
    </thead>
    <tbody>
        @forelse ($products as $product)
            <tr>
                <td>{{ $product->barcode }}</td>
                <td>{{ $product->name }}</td>
                <td class="right">{{ number_format($product->sale_price ?? 0, 2) }}</td>
                <td class="right">{{ (int) $product->available }}</td>
                <td class="right">{{ (int) $product->sold }}</td>
                <td class="right">{{ (int) $product->loaned }}</td>
            </tr>
        @empty
            <tr><td colspan="6" class="center muted">Nothing to report.</td></tr>
        @endforelse
    </tbody>
</table>
<p class="muted">{{ $products->count() }} products</p>
@endsection
