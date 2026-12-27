<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProductRequest;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use App\Services\BarcodeService;
use App\Services\ImageStorage;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProductController extends Controller
{
    public function __construct(private ImageStorage $images, private BarcodeService $barcodes) {}

    public function index(): AnonymousResourceCollection
    {
        return ProductResource::collection(Product::query()->withStockTotals()->orderBy('name')->get());
    }

    public function lowStock(): AnonymousResourceCollection
    {
        $products = Product::query()->lowStock()->withStockTotals()->orderBy('available')->orderBy('name')->get();

        return ProductResource::collection($products)->additional([
            'threshold' => config('supermarket.low_stock_threshold'),
        ]);
    }

    /** Resolves a scanned barcode. */
    public function lookup(Request $request): ProductResource
    {
        $code = $request->validate(['barcode' => ['required', 'string', 'max:20']])['barcode'];
        // A UPC-A label scans as EAN-13 with a leading zero on many readers.
        $candidates = array_unique([$code, ltrim($code, '0') === $code ? "0{$code}" : substr($code, 1)]);

        $product = Product::query()->withStockTotals()->whereIn('barcode', $candidates)->first();
        abort_if(! $product, 404, "No product has the barcode {$code}.");

        return ProductResource::make($product);
    }

    public function show(Product $product): ProductResource
    {
        $product = Product::query()->withStockTotals()
            ->with(['stockBatches' => fn ($q) => $q->latest('id')])
            ->findOrFail($product->id);

        return ProductResource::make($product);
    }

    public function barcode(Product $product): Response
    {
        abort_unless((bool) $product->barcode, 404);

        return response($this->barcodes->svg($product->barcode), 200, ['Content-Type' => 'image/svg+xml']);
    }

    public function store(ProductRequest $request): ProductResource
    {
        $product = DB::transaction(function () use ($request) {
            $product = Product::create([
                ...$request->safe()->only(['name', 'description', 'sale_price', 'barcode']),
                'image_path' => $this->images->replace(null, $request->file('image'), 'Products'),
            ]);

            return $this->barcodes->ensure($product);
        });

        return ProductResource::make($product);
    }

    public function update(ProductRequest $request, Product $product): ProductResource
    {
        $product->update([
            ...$request->safe()->only(['name', 'description', 'sale_price']),
            'barcode' => $request->validated('barcode') ?: $product->barcode,
            'image_path' => $this->images->replace($product->image_path, $request->file('image'), 'Products'),
        ]);

        return ProductResource::make($this->barcodes->ensure($product));
    }

    /** Soft delete, so past receipts keep their product names. */
    public function destroy(Product $product): Response
    {
        $this->authorize('delete', $product);

        if ($product->sales()->exists() || $product->loans()->exists()
            || $product->stockBatches()->where('available_quantity', '>', 0)->exists()) {
            throw ValidationException::withMessages([
                'product' => 'This product has sales, loans or stock and cannot be deleted.',
            ]);
        }

        $product->delete();

        return response()->noContent();
    }
}
