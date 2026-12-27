<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\DateRangeRequest;
use App\Http\Requests\LabelRequest;
use App\Models\Product;
use App\Models\Sale;
use App\Services\BarcodeService;
use App\Services\PdfService;
use Illuminate\Http\Response;

class ReportController extends Controller
{
    private const MAX_ROWS = 2000;

    public function __construct(private PdfService $pdf) {}

    public function sales(DateRangeRequest $request): Response
    {
        $from = $request->validated('from') ?? now()->startOfMonth()->toDateString();
        $to = $request->validated('to') ?? now()->toDateString();
        $query = Sale::query()->between($from, $to);
        $count = (clone $query)->count();

        abort_if($count > self::MAX_ROWS, 422, 'Too many rows for one PDF. Choose a shorter date range.');

        return $this->pdf->download('pdf.sales', [
            'lines' => $query->with(['product', 'customer'])->orderBy('created_at')->get(),
            'from' => $from,
            'to' => $to,
        ], "sales-{$from}-to-{$to}.pdf");
    }

    public function inventory(): Response
    {
        return $this->pdf->download('pdf.inventory', [
            'title' => 'Inventory Report',
            'products' => Product::query()->withStockTotals()->orderBy('name')->get(),
        ], 'inventory.pdf');
    }

    public function lowStock(): Response
    {
        $threshold = config('supermarket.low_stock_threshold');

        return $this->pdf->download('pdf.inventory', [
            'title' => "Low Stock Report (fewer than {$threshold} units)",
            'products' => Product::query()->lowStock()->withStockTotals()->orderBy('available')->get(),
        ], 'low-stock.pdf');
    }

    public function labels(LabelRequest $request, BarcodeService $barcodes): Response
    {
        $copies = (int) ($request->validated('copies') ?? 1);
        $labels = Product::query()->whereIn('id', $request->validated('ids'))->orderBy('name')->get()
            ->flatMap(fn (Product $p) => array_fill(0, $copies, $barcodes->ensure($p)));

        abort_if($labels->count() > 600, 422, 'Print at most 600 labels at a time.');

        return $this->pdf->download('pdf.labels', ['labels' => $labels], 'barcode-labels.pdf');
    }
}
