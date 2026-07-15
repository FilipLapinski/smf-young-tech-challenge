<?php

namespace Tests\Unit;

use App\Services\OcrService;
use Tests\TestCase;

class OcrServiceTest extends TestCase
{
    public function test_extract_rejects_unsupported_file_type(): void
    {
        $service = new OcrService;

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Unsupported file type: doc');

        $service->extract('/tmp/test.doc');
    }

    public function test_extract_accepts_pdf(): void
    {
        $service = new OcrService;

        // Without actual pdftotext binary, extractPdf will throw an exception
        // This test verifies that PDF extension is recognized as valid
        $tempFile = tempnam(sys_get_temp_dir(), 'test_') . '.pdf';
        touch($tempFile);

        try {
            $service->extract($tempFile);
        } catch (\InvalidArgumentException $e) {
            $this->fail('PDF should be recognized as valid extension');
        } catch (\Spatie\PdfToText\Exceptions\PdfNotFound $e) {
            // Expected - file is empty, pdftotext can't process
            $this->assertStringContainsString('Could not read', $e->getMessage());
        } catch (\Spatie\PdfToText\Exceptions\CouldNotExtractText $e) {
            // Expected - file is empty pdf, pdftotext can't extract text
            $this->assertTrue(true);
        } finally {
            @unlink($tempFile);
        }
    }

    public function test_extract_accepts_jpg(): void
    {
        $service = new OcrService;

        $tempFile = tempnam(sys_get_temp_dir(), 'test_') . '.jpg';
        touch($tempFile);

        try {
            $service->extract($tempFile);
        } catch (\InvalidArgumentException $e) {
            $this->fail('JPG should be recognized as valid extension');
        } catch (\Throwable $e) {
            // Expected - tesseract is not installed or file is empty
            $this->assertTrue(true);
        } finally {
            @unlink($tempFile);
        }
    }

    public function test_extract_accepts_png(): void
    {
        $service = new OcrService;

        $tempFile = tempnam(sys_get_temp_dir(), 'test_') . '.png';
        touch($tempFile);

        try {
            $service->extract($tempFile);
        } catch (\InvalidArgumentException $e) {
            $this->fail('PNG should be recognized as valid extension');
        } catch (\Throwable $e) {
            // Expected - tesseract is not installed or file is empty
            $this->assertTrue(true);
        } finally {
            @unlink($tempFile);
        }
    }
}
