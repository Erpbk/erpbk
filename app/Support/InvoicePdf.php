<?php

namespace App\Support;

use App\Services\Agreements\AgreementPdfBranding;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as DomPdfWrapper;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class InvoicePdf
{
    /**
     * @param  array<string, mixed>  $data
     */
    public static function make(string $view, array $data): DomPdfWrapper
    {
        $data['isPdf'] = true;
        $data['pdfFillSpacerMm'] = (float) ($data['pdfFillSpacerMm'] ?? 0);

        if (empty($data['brand'])) {
            $data['brand'] = app(AgreementPdfBranding::class)->forCompany(CompanyContext::id());
        }

        $fitToSinglePage = array_key_exists('pdfFitToSinglePage', $data)
            ? (bool) $data['pdfFitToSinglePage']
            : true;

        // Natural multi-page: same readable sizing as browser print (no shrink / fill spacer).
        if (! $fitToSinglePage) {
            $data['pdfFitScale'] = 1.0;
            $data['pdfFillSpacerMm'] = 0;

            return self::renderAttempt($view, $data);
        }

        // Pass 1: shrink until the invoice fits on one A4 page.
        $scale = 1.0;
        $pdf = null;
        $minScale = 0.40;
        $pageCount = 1;

        for ($attempt = 0; $attempt < 10; $attempt++) {
            $data['pdfFitScale'] = $scale;
            $data['pdfFillSpacerMm'] = 0;

            $pdf = self::renderAttempt($view, $data);
            $pageCount = self::pageCount($pdf);

            if ($pageCount <= 1 || $scale <= $minScale) {
                break;
            }

            $scale = max($minScale, round($scale * 0.88, 3));
        }

        // Pass 2: short invoices — push footer down with a spacer so the PDF fills the page.
        // Try largest spacer that still stays on 1 page.
        if ($pageCount <= 1 && $scale >= 0.99) {
            $bestSpacer = 0.0;
            $bestPdf = $pdf;

            foreach ([75, 60, 45, 35, 25, 15, 8] as $spacerMm) {
                $data['pdfFitScale'] = $scale;
                $data['pdfFillSpacerMm'] = (float) $spacerMm;

                $tryPdf = self::renderAttempt($view, $data);
                $tryPages = self::pageCount($tryPdf);

                if ($tryPages <= 1) {
                    $bestSpacer = (float) $spacerMm;
                    $bestPdf = $tryPdf;
                    break;
                }
            }

            $data['pdfFillSpacerMm'] = $bestSpacer;
            $pdf = $bestPdf;
        }

        return $pdf;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected static function renderAttempt(string $view, array $data): DomPdfWrapper
    {
        $pdf = Pdf::loadView($view, $data)
            ->setPaper('a4', 'portrait')
            ->setOptions([
                'isRemoteEnabled' => true,
                'isHtml5ParserEnabled' => true,
                'isFontSubsettingEnabled' => true,
                'defaultFont' => 'DejaVu Sans',
                'dpi' => 96,
            ], true);

        $pdf->getDomPDF()->render();

        return $pdf;
    }

    protected static function pageCount(DomPdfWrapper $pdf): int
    {
        $canvas = $pdf->getDomPDF()->getCanvas();
        if ($canvas && method_exists($canvas, 'get_page_count')) {
            return max(1, (int) $canvas->get_page_count());
        }

        return 1;
    }

    /**
     * Render an invoice Blade view to a downloadable A4 PDF with DomPDF-safe options.
     *
     * @param  array<string, mixed>  $data
     */
    public static function download(string $view, array $data, string $filename): Response|StreamedResponse
    {
        return self::make($view, $data)->download($filename);
    }
}
