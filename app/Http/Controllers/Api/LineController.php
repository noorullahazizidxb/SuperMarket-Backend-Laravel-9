<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CheckoutRequest;
use App\Http\Requests\DateRangeRequest;
use App\Http\Requests\LineUpdateRequest;
use App\Http\Resources\LineResource;
use App\Models\TransactionLine;
use App\Services\BillingService;
use App\Services\PdfService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

/** Everything sales and loans have in common. */
abstract class LineController extends Controller
{
    public function __construct(protected BillingService $billing) {}

    /** @return class-string<TransactionLine> */
    abstract protected function type(): string;

    public function index(DateRangeRequest $request): AnonymousResourceCollection
    {
        $lines = $this->type()::query()
            ->with(['product', 'customer'])
            ->between($request->validated('from'), $request->validated('to'))
            ->matching($request->validated('search'))
            ->when($request->validated('customer_id'), fn ($q, $id) => $q->where('customer_id', $id))
            ->latest('id')
            ->paginate(min(max($request->integer('per_page', 25), 1), 100));

        return LineResource::collection($lines);
    }

    public function store(CheckoutRequest $request): JsonResponse
    {
        $lines = $this->billing->checkout(
            $this->type(),
            (int) $request->validated('customer_id'),
            $request->validated('items'),
            $request->user()->id,
        );
        $first = $lines->first();

        return response()->json([
            'line_id' => $first->id,
            'bill_number' => $first->bill_number,
            'total' => round($lines->sum('total_price'), 2),
        ], 201);
    }

    protected function updateLine(LineUpdateRequest $request, TransactionLine $line): LineResource
    {
        return LineResource::make($this->billing->updateLine($line, $request->validated())->load(['product', 'customer']));
    }

    protected function receiptFor(TransactionLine $line, PdfService $pdf): Response
    {
        $lines = $line->billLines();
        $kind = $line->isPaid() ? 'receipt' : 'loan-slip';

        return $pdf->download('pdf.receipt', [
            'lines' => $lines,
            'first' => $lines->first(),
            'title' => $line->isPaid() ? 'Sales Receipt' : 'Loan Slip',
            'paid' => $line->isPaid(),
        ], "{$kind}-{$line->bill_number}.pdf", PdfService::RECEIPT);
    }
}
