<?php

namespace Tests\Unit;

use App\Services\AiExtractionService;
use Tests\TestCase;

class AiExtractionServiceTest extends TestCase
{
    public function test_regex_fallback_extracts_invoice_number(): void
    {
        $service = new AiExtractionService;

        $text = "Faktura VAT\nFV 123/2025\nData wystawienia: 2025-01-15\nNIP: 123-456-78-90";

        $reflection = new \ReflectionClass($service);
        $method = $reflection->getMethod('regexFallback');

        $result = $method->invoke($service, $text);

        $this->assertEquals('FV 123/2025', $result['invoice_number']);
    }

    public function test_regex_fallback_extracts_nip(): void
    {
        $service = new AiExtractionService;

        $text = "Sprzedawca: Jan Kowalski\nNIP: 123-456-78-90\nul. Testowa 1";

        $reflection = new \ReflectionClass($service);
        $method = $reflection->getMethod('regexFallback');

        $result = $method->invoke($service, $text);

        $this->assertEquals('123-456-78-90', $result['contractor']['nip']);
    }

    public function test_regex_fallback_extracts_date(): void
    {
        $service = new AiExtractionService;

        $text = "Data wystawienia: 15.01.2025\nData sprzedaży: 2025-01-15";

        $reflection = new \ReflectionClass($service);
        $method = $reflection->getMethod('regexFallback');

        $result = $method->invoke($service, $text);

        $this->assertEquals('2025-01-15', $result['issue_date']);
        $this->assertEquals('2025-01-15', $result['sale_date']);
    }

    public function test_regex_fallback_extracts_total_amount(): void
    {
        $service = new AiExtractionService;

        $text = "Razem do zapłaty: 1 234,56 zł\nMetoda płatności: przelew";

        $reflection = new \ReflectionClass($service);
        $method = $reflection->getMethod('regexFallback');

        $result = $method->invoke($service, $text);

        $this->assertEquals(1234.56, $result['payments'][0]['amount']);
    }

    public function test_regex_fallback_handles_empty_text(): void
    {
        $service = new AiExtractionService;

        $reflection = new \ReflectionClass($service);
        $method = $reflection->getMethod('regexFallback');

        $result = $method->invoke($service, '');

        $this->assertNull($result['invoice_number']);
        $this->assertNull($result['contractor']['nip']);
        $this->assertIsArray($result['items']);
    }

    public function test_parse_amount_handles_various_formats(): void
    {
        $service = new AiExtractionService;

        $reflection = new \ReflectionClass($service);
        $method = $reflection->getMethod('parseAmount');

        $this->assertEquals(1234.56, $method->invoke($service, '1 234,56 zł'));
        $this->assertEquals(100.00, $method->invoke($service, '100.00'));
        $this->assertEquals(99.90, $method->invoke($service, '99,90 PLN'));
        $this->assertNull($method->invoke($service, 'abc'));
    }

    public function test_extract_date_converts_formats(): void
    {
        $service = new AiExtractionService;

        $reflection = new \ReflectionClass($service);
        $method = $reflection->getMethod('extractDate');

        $this->assertEquals('2025-01-15', $method->invoke($service, '2025-01-15', '/.*/'));
        $this->assertEquals('2025-01-15', $method->invoke($service, '15.01.2025', '/.*/'));
        $this->assertNull($method->invoke($service, 'invalid', '/.*/'));
    }
}
