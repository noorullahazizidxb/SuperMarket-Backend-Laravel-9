<?php

namespace App\Services;

use App\Models\Product;
use Picqer\Barcode\Renderers\SvgRenderer;
use Picqer\Barcode\Types\TypeCode128;
use Picqer\Barcode\Types\TypeEan13;

/** EAN-13: in-store codes are prefix + product id + check digit; printed manufacturer codes are accepted as-is. */
class BarcodeService
{
    public static function checkDigit(string $digits): int
    {
        // GS1 weighting runs from the right, so the same rule covers EAN-8, UPC-A and EAN-13.
        $sum = 0;
        foreach (str_split(strrev($digits)) as $i => $digit) {
            $sum += (int) $digit * ($i % 2 === 0 ? 3 : 1);
        }

        return (10 - $sum % 10) % 10;
    }

    public static function isValid(string $code): bool
    {
        return preg_match('/^(\d{8}|\d{12,14})$/', $code) === 1
            && self::checkDigit(substr($code, 0, -1)) === (int) substr($code, -1);
    }

    public function forProductId(int $id): string
    {
        $prefix = config('supermarket.barcode_prefix');
        $body = $prefix.str_pad((string) $id, 12 - strlen($prefix), '0', STR_PAD_LEFT);

        return $body.self::checkDigit($body);
    }

    /** Gives the product its in-store code unless it already carries one. */
    public function ensure(Product $product): Product
    {
        if (! $product->barcode) {
            $product->update(['barcode' => $this->forProductId($product->id)]);
        }

        return $product;
    }

    public function svg(string $code, float $width = 260, float $height = 80): string
    {
        $type = strlen($code) === 13 ? new TypeEan13 : new TypeCode128;

        return (new SvgRenderer)->render($type->getBarcode($code), $width, $height);
    }
}
