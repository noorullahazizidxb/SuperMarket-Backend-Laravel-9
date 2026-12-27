<?php

namespace App\Services;

use App\Models\AppSetting;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Mpdf\Mpdf;
use Mpdf\Output\Destination;

/** Renders Blade views to PDF in the store's theme. mPDF is used because it shapes Persian/Pashto text. */
class PdfService
{
    public const A4 = 'A4';

    public const RECEIPT = [80, 200];

    public function download(string $view, array $data, string $filename, string|array $format = self::A4): Response
    {
        $settings = AppSetting::current();
        $temp = storage_path('framework/cache/mpdf');
        File::ensureDirectoryExists($temp);

        $margin = $format === self::RECEIPT ? 4 : 12;
        $pdf = new Mpdf([
            'format' => $format,
            'tempDir' => $temp,
            'margin_left' => $margin,
            'margin_right' => $margin,
            'margin_top' => $margin,
            'margin_bottom' => $margin,
            'autoScriptToLang' => true,
            'autoLangToFont' => true,
        ]);

        $pdf->WriteHTML(view($view, [
            ...$data,
            'color' => $settings->preset()['primary'],
            'logo' => $this->logoPath($settings),
            'store' => config('supermarket.store_name'),
            'currency' => config('supermarket.currency'),
        ])->render());

        return response($pdf->Output($filename, Destination::STRING_RETURN), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "inline; filename=\"{$filename}\"",
        ]);
    }

    private function logoPath(AppSetting $settings): ?string
    {
        $disk = Storage::disk('uploads');

        return $settings->logo_path && $disk->exists($settings->logo_path) ? $disk->path($settings->logo_path) : null;
    }
}
