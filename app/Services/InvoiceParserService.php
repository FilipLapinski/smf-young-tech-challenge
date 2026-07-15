<?php

namespace App\Services;

use App\Models\Contractor;
use App\Models\Invoice;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class InvoiceParserService
{
    public function __construct(
        private readonly OcrService $ocrService,
        private readonly AiExtractionService $aiService,
    ) {}

    public function process(UploadedFile $file): Invoice
    {
        $path = $file->storeAs('invoices', $file->hashName());

        try {
            $fullPath = Storage::disk('local')->path($path);
            $rawText = $this->ocrService->extract($fullPath);
            $data = $this->aiService->extractStructuredData($rawText);

            return DB::transaction(function () use ($file, $data, $rawText) {
                $contractor = $this->findOrCreateContractor($data['contractor'] ?? []);

                $invoice = Invoice::create([
                    'contractor_id' => $contractor?->id,
                    'invoice_number' => $data['invoice_number'] ?? null,
                    'issue_date' => $this->normalizeDate($data['issue_date'] ?? null),
                    'sale_date' => $this->normalizeDate($data['sale_date'] ?? null),
                    'total_amount' => $this->calculateTotal($data['items'] ?? [], $data['payments'] ?? []),
                    'currency' => $data['payments'][0]['currency'] ?? 'PLN',
                    'payment_method' => $data['payments'][0]['method'] ?? null,
                    'original_filename' => $file->getClientOriginalName(),
                    'raw_ocr_text' => $rawText,
                ]);

                foreach ($data['items'] ?? [] as $item) {
                    $invoice->items()->create([
                        'name' => $item['name'] ?? '',
                        'quantity' => (int) ($item['quantity'] ?? 1),
                        'unit_price' => (float) ($item['unit_price'] ?? 0),
                        'total_price' => (float) ($item['total_price'] ?? 0),
                    ]);
                }

                foreach ($data['payments'] ?? [] as $payment) {
                    $invoice->payments()->create([
                        'amount' => (float) ($payment['amount'] ?? 0),
                        'currency' => $payment['currency'] ?? 'PLN',
                        'method' => $payment['method'] ?? null,
                        'payment_date' => $this->normalizeDate($payment['payment_date'] ?? null),
                    ]);
                }

                Log::info('Invoice processed successfully', [
                    'invoice_id' => $invoice->id,
                    'filename' => $file->getClientOriginalName(),
                ]);

                return $invoice;
            });
        } catch (\Throwable $e) {
            Log::error('Invoice processing failed', [
                'error' => $e->getMessage(),
                'file' => $file->getClientOriginalName(),
            ]);
            throw $e;
        }
    }

    private function findOrCreateContractor(array $data): ?Contractor
    {
        if (empty($data['name']) && empty($data['nip'])) {
            return null;
        }

        $normalizedNip = $this->normalizeNip($data['nip'] ?? '');

        if (!empty($normalizedNip)) {
            $existing = Contractor::where('nip', $normalizedNip)->first();
            if ($existing) {
                return $existing;
            }
        }

        return Contractor::create([
            'name' => $data['name'] ?? null,
            'address' => $data['address'] ?? null,
            'nip' => $normalizedNip ?: null,
        ]);
    }

    private function calculateTotal(array $items, array $payments): float
    {
        if (empty($items)) {
            return array_reduce($payments, fn(float $sum, array $p): float => $sum + (float) ($p['amount'] ?? 0), 0.0);
        }

        return array_reduce($items, fn(float $sum, array $item): float => $sum + (float) ($item['total_price'] ?? 0), 0.0);
    }

    private function normalizeDate(?string $date): ?string
    {
        if (empty($date)) {
            return null;
        }

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return $date;
        }

        if (preg_match('/^(\d{1,2})\.(\d{1,2})\.(\d{4})$/', $date, $m)) {
            return sprintf('%04d-%02d-%02d', $m[3], $m[2], $m[1]);
        }

        try {
            return \Carbon\Carbon::parse($date)->format('Y-m-d');
        } catch (\Throwable) {
            return null;
        }
    }

    private function normalizeNip(string $nip): string
    {
        return preg_replace('/[-\s]/', '', $nip);
    }
}
