# Invoice OCR API

Prosta aplikacja Laravel do przetwarzania faktur i paragonów — upload pliku, OCR, ekstrakcja danych przez AI, zapis do bazy SQLite, REST API z dokumentacją Swagger.

## Wymagania systemowe

- **PHP 8.4** + rozszerzenia: `sqlite3`, `mbstring`
- **Composer**
- **pdftotext** (z pakietu `poppler-utils`)
- **Tesseract OCR** (`tesseract-ocr`)
- **Ollama** + model `llama3.2` (opcjonalnie — aplikacja działa też na regex fallback)

### Instalacja zależności

```bash
# Rozszerzenia PHP
sudo apt install php8.4-sqlite3 php8.4-mbstring

# Narzędzia systemowe
sudo apt install tesseract-ocr poppler-utils

# Ollama + model AI (opcjonalnie)
curl -fsSL https://ollama.com/install.sh | sh
ollama pull llama3.2
```

## Uruchomienie

```bash
# 1. Instalacja zależności PHP
composer install

# 2. Przygotowanie bazy danych
touch database/database.sqlite
php artisan migrate

# 3. Generowanie dokumentacji Swagger
php artisan l5-swagger:generate

# 4. Uruchomienie serwera
php artisan serve

# 5. Testy
php artisan test
```

Aplikacja dostępna pod `http://localhost:8000`, dokumentacja API pod `/api/documentation`.

## Architektura

### Schemat bazy danych

| Tabela | Kluczowe kolumny |
|--------|-----------------|
| `contractors` | name, address, nip |
| `invoices` | contractor_id (FK), invoice_number, issue_date, sale_date, total_amount, currency, payment_method, original_filename, raw_ocr_text |
| `invoice_items` | invoice_id (FK cascade), name, quantity, unit_price, total_price |
| `payments` | invoice_id (FK cascade), amount, currency, method, payment_date |

### Flow przetwarzania

```
Upload pliku (PDF/JPG/PNG)
  → zapis na storage/app/invoices/
  → OcrService::extract() — pdftotext (PDF) lub tesseract (obrazy)
  → AiExtractionService::extractStructuredData()
      → Ollama API (llama3.2) — ekstrakcja strukturalna
      → regex fallback — gdy Ollama niedostępna
      → merge — łączenie wyników AI z regexem
  → InvoiceParserService::process()
      → Contractor (znajdź lub utwórz)
      → Invoice + Items + Payments → zapis w transakcji DB
  → JSON response
```

### Serwisy

| Serwis | Odpowiedzialność |
|--------|------------------|
| `OcrService` | Ekstrakcja tekstu: PDF przez `pdftotext`, obrazy przez `tesseract` |
| `AiExtractionService` | Parsowanie surowego tekstu → struktura JSON (Ollama + regex fallback + merge) |
| `InvoiceParserService` | Orkiestracja: OCR → AI → zapis do DB w transakcji |

### API Endpoints

| Metoda | Ścieżka | Opis |
|--------|---------|------|
| POST | `/api/faktury/upload` | Upload i przetworzenie pliku faktury |
| GET | `/api/faktury` | Lista faktur (paginacja) |
| GET | `/api/faktury/{id}` | Szczegóły faktury (z kontrahentem, pozycjami, płatnościami) |
| PUT | `/api/faktury/{id}` | Edycja faktury |
| DELETE | `/api/faktury/{id}` | Usunięcie faktury (cascade) |
| GET | `/api/kontrahenci` | Lista kontrahentów (paginacja) |
| POST | `/api/kontrahenci` | Dodanie kontrahenta |
| GET | `/api/kontrahenci/{id}` | Szczegóły kontrahenta |
| PUT | `/api/kontrahenci/{id}` | Edycja kontrahenta |
| DELETE | `/api/kontrahenci/{id}` | Usunięcie kontrahenta |

### Oczekiwana struktura JSON z AI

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

## Przykładowa faktura testowa

Plik `storage/examples/test-invoice.pdf` zawiera przykładową fakturę do testów.

Test przez Swagger UI: `http://localhost:8000/api/documentation` → `POST /api/faktury/upload`

Lub przez curl:

```bash
curl -X POST http://localhost:8000/api/faktury/upload \
  -F "file=@storage/examples/test-invoice.pdf"
```

## Stack technologiczny

- **Framework**: Laravel 11
- **PHP**: 8.4
- **DB**: SQLite
- **PDF OCR**: `spatie/pdf-to-text` (pdftotext)
- **Image OCR**: `thiagoalessio/tesseract_ocr` (Tesseract)
- **AI Agent**: Ollama (`llama3.2`) przez HTTP API + regex fallback
- **API Docs**: `darkaonline/l5-swagger` (Swagger/OpenAPI)

## Konwencje

- Język komunikacji: polski
- Kod, nazwy klas, zmiennych: angielski (Laravel convention)
- Komentarze w kodzie: angielski
