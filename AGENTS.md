# AGENTS.md

## Project

Aplikacja **Laravel** demonstrująca integrację backendu, OCR i agenta AI dla przetwarzania faktur/paragonów.
Repozytorium docelowe: `smf-young-tech-challenge` (publiczne GitHub).

## Stack

- **Framework**: Laravel 11
- **PHP**: 8.4 (interpreter `/bin/php`)
- **DB**: SQLite (`database/database.sqlite`)
- **PDF OCR**: `spatie/pdf-to-text` (wrapper na `/bin/pdftotext`)
- **Image OCR**: `thiagoalessio/tesseract-ocr-for-php` + systemowy `tesseract-ocr`
- **AI Agent**: Ollama (`llama3.2`) przez HTTP API + regex fallback
- **API Docs**: `darkaonline/l5-swagger` → dostępne pod `/api/documentation`

## Commands

```bash
# Instalacja zależności
composer install

# Migracje
php artisan migrate

# Uruchomienie dev servera
php artisan serve

# Generowanie dokumentacji Swagger
php artisan l5-swagger:generate

# Testy (gdy będą)
php artisan test
```

## Architecture

### Schemat DB (4 tabele)

```
contractors:    id, name, address, nip, timestamps
invoices:       id, contractor_id (FK), invoice_number, issue_date, sale_date,
                total_amount, currency, payment_method, original_filename,
                raw_ocr_text, timestamps
invoice_items:  id, invoice_id (FK cascade), name, quantity, unit_price,
                total_price, timestamps
payments:       id, invoice_id (FK cascade), amount, currency, method,
                payment_date, timestamps
```

### Flow przetwarzania

```
Upload pliku (PDF/JPG/PNG) → zapis na storage/app/invoices/
  → OcrService::extract() → surowy tekst
  → AiExtractionService::extractStructuredData() → tablica JSON
  → InvoiceParserService::process() → Contractor + Invoice + Items + Payments → DB
  → JSON response
```

### Kluczowe serwisy (`app/Services/`)

| Serwis | Odpowiedzialność |
|--------|------------------|
| `OcrService` | Ekstrakcja tekstu: PDF przez pdftotext, obrazy przez tesseract |
| `AiExtractionService` | Parsowanie surowego tekstu → struktura JSON (Ollama lub regex fallback) |
| `InvoiceParserService` | Orkiestracja: OCR → AI → zapis do DB w transakcji |

### API Endpoints

```
POST   /api/invoices/upload       # upload + OCR + AI
GET    /api/invoices               # lista faktur (paginacja)
GET    /api/invoices/{id}          # szczegóły z items i payments
PUT    /api/invoices/{id}          # edycja
DELETE /api/invoices/{id}          # usunięcie (cascade items, payments)
GET    /api/contractors            # CRUD kontrahentów
POST   /api/contractors
PUT    /api/contractors/{id}
DELETE /api/contractors/{id}
```

### Expectowana struktura JSON z AI agenta

```json
{
  "contractor": {"name": "...", "address": "...", "nip": "..."},
  "invoice_number": "...",
  "issue_date": "YYYY-MM-DD",
  "sale_date": "YYYY-MM-DD",
  "items": [{"name": "...", "quantity": 1, "unit_price": 0.00, "total_price": 0.00}],
  "payments": [{"amount": 0.00, "currency": "PLN", "method": "...", "payment_date": "YYYY-MM-DD"}]
}
```

## Environment requirements

- `/bin/pdftotext` – dostępny w systemie
- `tesseract-ocr` – wymagany do OCR obrazów: `sudo apt install tesseract-ocr`
- `ollama` – do AI agenta: `ollama serve` + `ollama pull llama3.2`

## Conventions

- Język komunikacji: polski
- Kod, nazwy klas, zmiennych: angielski (Laravel convention)
- Komentarze w kodzie: angielski
- Przykładowa faktura testowa w `storage/examples/`
