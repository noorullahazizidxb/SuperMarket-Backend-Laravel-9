<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\LineUpdateRequest;
use App\Http\Resources\LineResource;
use App\Models\Loan;
use App\Services\PdfService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class LoanController extends LineController
{
    protected function type(): string
    {
        return Loan::class;
    }

    public function update(LineUpdateRequest $request, Loan $loan): LineResource
    {
        return $this->updateLine($request, $loan);
    }

    public function destroy(Loan $loan): Response
    {
        $this->billing->cancelLoan($loan);

        return response()->noContent();
    }

    public function pay(Request $request, Loan $loan): LineResource
    {
        return LineResource::make($this->billing->payLoan($loan, $request->user()->id)->load(['product', 'customer']));
    }

    public function receipt(Loan $loan, PdfService $pdf): Response
    {
        return $this->receiptFor($loan, $pdf);
    }
}
