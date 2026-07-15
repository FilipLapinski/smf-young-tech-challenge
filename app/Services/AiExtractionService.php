<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AiExtractionService
{
    private const OLLAMA_URL = 'http://localhost:11434/api/generate';

    private const MODEL = 'llama3.2';

    public function extractStructuredData(string $rawText): array
    {
        $fallback = $this->regexFallback($rawText);

        try {
            $ollama = $this->callOllama($rawText);

            return $this->mergeWithFallback($ollama, $fallback);
        } catch (\Throwable $e) {
            Log::warning('Ollama AI extraction failed, falling back to regex', [
                'error' => $e->getMessage(),
            ]);

            return $fallback;
        }
    }

    private function callOllama(string $rawText): array
    {
        $prompt = <<<PROMPT
You are an invoice data extraction assistant. Extract structured data from the following OCR text.
Return ONLY a valid JSON object with no additional text, no markdown, no code fences.

The JSON must follow this exact schema:
{
  "contractor": {"name": "...", "address": "...", "nip": "..."},
  "invoice_number": "...",
  "issue_date": "YYYY-MM-DD",
  "sale_date": "YYYY-MM-DD",
  "items": [{"name": "...", "quantity": 1, "unit_price": 0.00, "total_price": 0.00}],
  "payments": [{"amount": 0.00, "currency": "PLN", "method": "...", "payment_date": "YYYY-MM-DD"}]
}

If a field cannot be found, set it to null. For numeric fields, use 0 or null.
Dates must be in YYYY-MM-DD format. For unknown dates, set to null.

OCR text:
{$rawText}
PROMPT;

        $response = Http::timeout(120)->post(self::OLLAMA_URL, [
            'model' => self::MODEL,
            'prompt' => $prompt,
            'stream' => false,
        ]);

        if (!$response->successful()) {
            throw new \RuntimeException('Ollama API error: ' . $response->body());
        }

        $result = $response->json();
        $jsonText = $result['response'] ?? '';

        $data = json_decode($jsonText, true);

        if (!is_array($data)) {
            throw new \RuntimeException('Failed to parse Ollama response as JSON');
        }

        return $data;
    }

    private function regexFallback(string $rawText): array
    {
        $invoiceNumber = $this->extractPattern($rawText, '/FV[-\s]?\d+[\/\-\d]*/i')
            ?? $this->extractPattern($rawText, '/INV[-\s]?\d+[\/\-\d]*/i')
            ?? $this->extractPattern($rawText, '/Nr\s*[:\s]*(\S+)/i');

        $nip = $this->extractPattern($rawText, '/NIP[:\s]*(\d{3}[-]?\d{3}[-]?\d{2}[-]?\d{2})/i')
            ?? $this->extractPattern($rawText, '/(\d{3}[-]\d{3}[-]\d{2}[-]\d{2})/');

        $issueDate = $this->extractDate($rawText, '/(?:data\s+wystawienia|issue\s+date|data\s+sprzeda[zż]y)[:\s]*(\d{4}-\d{2}-\d{2}|\d{2}\.\d{2}\.\d{4})/iu');

        $saleDate = $this->extractDate($rawText, '/data\s+sprzeda[zż]y[:\s]*(\d{4}-\d{2}-\d{2}|\d{2}\.\d{2}\.\d{4})/iu');

        $totalAmount = $this->extractPattern($rawText, '/Razem\s*(?:do\s*zap[łl]aty)?[:\s]*([\d\s,\.]+)/iu')
            ?? $this->extractPattern($rawText, '/total[:\s]*([\d\s,\.]+)/i');

        $amount = $totalAmount ? $this->parseAmount($totalAmount) : null;

        $name = $this->extractPattern($rawText, '/Sprzedawca[:\s]*(.+)/iu')
            ?? $this->extractPattern($rawText, '/Nabywca[:\s]*(.+)/iu');

        $address = $this->extractPattern($rawText, '/(?:ul\.|adres)[:\s]*(.+)/iu');

        return [
            'contractor' => [
                'name' => $name,
                'address' => $address,
                'nip' => $nip,
            ],
            'invoice_number' => $invoiceNumber,
            'issue_date' => $issueDate,
            'sale_date' => $saleDate,
            'items' => [],
            'payments' => [
                [
                    'amount' => $amount,
                    'currency' => 'PLN',
                    'method' => null,
                    'payment_date' => null,
                ],
            ],
        ];
    }

    private function extractPattern(string $text, string $pattern): ?string
    {
        if (preg_match($pattern, $text, $matches)) {
            return trim($matches[1] ?? $matches[0]);
        }

        return null;
    }

    private function parseAmount(string $value): ?float
    {
        $value = str_replace([' ', 'zł', 'PLN'], '', $value);
        $value = str_replace(',', '.', $value);

        if (is_numeric($value)) {
            return (float) $value;
        }

        return null;
    }

    private function extractDate(string $text, string $pattern): ?string
    {
        $value = $this->extractPattern($text, $pattern);

        if (!$value) {
            return null;
        }

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return $value;
        }

        if (preg_match('/^(\d{2})\.(\d{2})\.(\d{4})$/', $value, $m)) {
            return "{$m[3]}-{$m[2]}-{$m[1]}";
        }

        return null;
    }

    private function mergeWithFallback(array $ollama, array $fallback): array
    {
        $ollama['invoice_number'] = !empty($ollama['invoice_number']) ? $ollama['invoice_number'] : $fallback['invoice_number'];
        $ollama['issue_date'] = !empty($fallback['issue_date']) ? $fallback['issue_date'] : $ollama['issue_date'];
        $ollama['sale_date'] = !empty($fallback['sale_date']) ? $fallback['sale_date'] : $ollama['sale_date'];

        if (empty($ollama['items']) && !empty($fallback['items'])) {
            $ollama['items'] = $fallback['items'];
        }

        $ollama['contractor'] = array_merge(
            $fallback['contractor'] ?? [],
            $ollama['contractor'] ?? [],
        );

        if (!empty($fallback['payments'])) {
            $fp = $fallback['payments'][0];
            $op = $ollama['payments'][0] ?? [];

            $op['amount'] = !empty($op['amount']) ? $op['amount'] : $fp['amount'];
            $op['currency'] = $this->sanitizeCurrency($op['currency'] ?? null, $fp['currency'] ?? 'PLN');
            $op['method'] = !empty($op['method']) ? $op['method'] : ($fp['method'] ?? null);
            $op['payment_date'] = !empty($fp['payment_date']) ? $fp['payment_date'] : ($op['payment_date'] ?? null);

            $ollama['payments'] = [$op];
        }

        return $ollama;
    }

    private function sanitizeCurrency(?string $aiCurrency, string $fallback): string
    {
        $valid = ['PLN', 'EUR', 'USD', 'GBP', 'CHF', 'CZK'];

        $cleaned = strtoupper(trim((string) $aiCurrency));

        if (in_array($cleaned, $valid, true)) {
            return $cleaned;
        }

        return $fallback;
    }
}
