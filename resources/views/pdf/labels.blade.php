@extends('pdf.layout')
@section('font', '8pt')
@section('content')
<table style="width:100%;border-collapse:collapse">
    @foreach ($labels->chunk(3) as $row)
        <tr>
            @foreach ($row as $product)
                <td class="center" style="width:33.3%;padding:8px 4px;border:1px dashed #d1d5db">
                    <div>{{ \Illuminate\Support\Str::limit($product->name, 30) }}</div>
                    <barcode code="{{ $product->barcode }}" type="{{ strlen($product->barcode) === 13 ? 'EAN13' : 'C128B' }}" size="0.85" height="0.8" @if (strlen($product->barcode) !== 13) text="1" @endif />
                    @if (strlen($product->barcode) !== 13)<div>{{ $product->barcode }}</div>@endif
                    <div><b>{{ number_format($product->sale_price ?? 0, 2) }} {{ $currency }}</b></div>
                </td>
            @endforeach
            @for ($i = $row->count(); $i < 3; $i++)<td style="width:33.3%"></td>@endfor
        </tr>
    @endforeach
</table>
@endsection
