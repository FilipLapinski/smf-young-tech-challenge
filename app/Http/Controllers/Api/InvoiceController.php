<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreInvoiceRequest;
use App\Http\Requests\UpdateInvoiceRequest;
use App\Models\Invoice;
use App\Services\InvoiceParserService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Resources\Json\JsonResource;
use OpenApi\Annotations as OA;

/**
 * @OA\Info(
 *     title="Invoice OCR API",
 *     version="1.0.0"
 * )
 */
class InvoiceController extends Controller
{
    /**
     * @OA\Get(
     *     path="/api/faktury",
     *     summary="Lista wszystkich faktur",
     *     tags={"Faktury"},
     *     @OA\Response(response=200, description="Paginated list of invoices")
     * )
     */
    public function index(): AnonymousResourceCollection
    {
        $invoices = Invoice::with(['contractor', 'items', 'payments'])
            ->orderByDesc('created_at')
            ->paginate(20);

        return JsonResource::collection($invoices);
    }

    /**
     * @OA\Post(
     *     path="/api/faktury/upload",
     *     summary="Prześlij i przetwórz fakturę",
     *     tags={"Faktury"},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\MediaType(
     *             mediaType="multipart/form-data",
     *             @OA\Schema(
     *                 required={"file"},
     *                 @OA\Property(property="file", type="file", description="PDF, JPG or PNG file")
     *             )
     *         )
     *     ),
     *     @OA\Response(response=201, description="Invoice processed successfully"),
     *     @OA\Response(response=422, description="Validation error")
     * )
     */
    public function store(StoreInvoiceRequest $request, InvoiceParserService $parser): JsonResponse
    {
        $invoice = $parser->process($request->file('file'));

        $invoice->load(['contractor', 'items', 'payments']);

        return response()->json([
            'message' => 'Invoice processed successfully',
            'data' => new JsonResource($invoice),
        ], 201);
    }

    /**
     * @OA\Get(
     *     path="/api/faktury/{id}",
     *     summary="Szczegóły faktury",
     *     tags={"Faktury"},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Invoice details"),
     *     @OA\Response(response=404, description="Not found")
     * )
     */
    public function show(Invoice $invoice): JsonResource
    {
        $invoice->load(['contractor', 'items', 'payments']);

        return new JsonResource($invoice);
    }

    /**
     * @OA\Put(
     *     path="/api/faktury/{id}",
     *     summary="Edytuj fakturę",
     *     tags={"Faktury"},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\RequestBody(
     *         @OA\JsonContent(
     *             @OA\Property(property="invoice_number", type="string"),
     *             @OA\Property(property="issue_date", type="string", format="date"),
     *             @OA\Property(property="sale_date", type="string", format="date"),
     *             @OA\Property(property="total_amount", type="number"),
     *             @OA\Property(property="currency", type="string"),
     *             @OA\Property(property="payment_method", type="string")
     *         )
     *     ),
     *     @OA\Response(response=200, description="Invoice updated"),
     *     @OA\Response(response=404, description="Not found")
     * )
     */
    public function update(UpdateInvoiceRequest $request, Invoice $invoice): JsonResource
    {
        $invoice->update($request->validated());

        return new JsonResource($invoice);
    }

    /**
     * @OA\Delete(
     *     path="/api/faktury/{id}",
     *     summary="Usuń fakturę",
     *     tags={"Faktury"},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Invoice deleted"),
     *     @OA\Response(response=404, description="Not found")
     * )
     */
    public function destroy(Invoice $invoice): JsonResponse
    {
        $invoice->delete();

        return response()->json(['message' => 'Invoice deleted']);
    }
}
