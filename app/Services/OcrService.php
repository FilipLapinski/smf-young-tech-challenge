<?php

namespace App\Services;

use Spatie\PdfToText\Pdf;
use thiagoalessio\TesseractOCR\TesseractOCR;

class OcrService
{
    public function extract(string $filePath): string
    {
        $extension = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));

        if ($extension === 'pdf') {
            return $this->extractPdf($filePath);
        }

        if (in_array($extension, ['jpg', 'jpeg', 'png'])) {
            return $this->extractImage($filePath);
        }

        throw new \InvalidArgumentException("Unsupported file type: {$extension}");
    }

    private function extractPdf(string $filePath): string
    {
        return Pdf::getText($filePath, '/bin/pdftotext', ['layout']);
    }

    private function extractImage(string $filePath): string
    {
        return (new TesseractOCR($filePath))->run();
    }
}
