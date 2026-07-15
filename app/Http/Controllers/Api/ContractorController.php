<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreContractorRequest;
use App\Http\Requests\UpdateContractorRequest;
use App\Models\Contractor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Resources\Json\JsonResource;
use OpenApi\Annotations as OA;

class ContractorController extends Controller
{
    /**
     * @OA\Get(
     *     path="/api/kontrahenci",
     *     summary="Lista wszystkich kontrahentów",
     *     tags={"Kontrahenci"},
     *     @OA\Response(response=200, description="Paginated list of contractors")
     * )
     */
    public function index(): AnonymousResourceCollection
    {
        $contractors = Contractor::orderBy('name')->paginate(20);

        return JsonResource::collection($contractors);
    }

    /**
     * @OA\Post(
     *     path="/api/kontrahenci",
     *     summary="Dodaj kontrahenta",
     *     tags={"Kontrahenci"},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"name"},
     *             @OA\Property(property="name", type="string"),
     *             @OA\Property(property="address", type="string"),
     *             @OA\Property(property="nip", type="string")
     *         )
     *     ),
     *     @OA\Response(response=201, description="Contractor created"),
     *     @OA\Response(response=422, description="Validation error")
     * )
     */
    public function store(StoreContractorRequest $request): JsonResponse
    {
        $contractor = Contractor::create($request->validated());

        return response()->json([
            'message' => 'Contractor created',
            'data' => new JsonResource($contractor),
        ], 201);
    }

    /**
     * @OA\Get(
     *     path="/api/kontrahenci/{id}",
     *     summary="Szczegóły kontrahenta",
     *     tags={"Kontrahenci"},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Contractor details"),
     *     @OA\Response(response=404, description="Not found")
     * )
     */
    public function show(Contractor $contractor): JsonResource
    {
        return new JsonResource($contractor);
    }

    /**
     * @OA\Put(
     *     path="/api/kontrahenci/{id}",
     *     summary="Edytuj kontrahenta",
     *     tags={"Kontrahenci"},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\RequestBody(
     *         @OA\JsonContent(
     *             @OA\Property(property="name", type="string"),
     *             @OA\Property(property="address", type="string"),
     *             @OA\Property(property="nip", type="string")
     *         )
     *     ),
     *     @OA\Response(response=200, description="Contractor updated"),
     *     @OA\Response(response=404, description="Not found")
     * )
     */
    public function update(UpdateContractorRequest $request, Contractor $contractor): JsonResource
    {
        $contractor->update($request->validated());

        return new JsonResource($contractor);
    }

    /**
     * @OA\Delete(
     *     path="/api/kontrahenci/{id}",
     *     summary="Usuń kontrahenta",
     *     tags={"Kontrahenci"},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Contractor deleted"),
     *     @OA\Response(response=404, description="Not found")
     * )
     */
    public function destroy(Contractor $contractor): JsonResponse
    {
        $contractor->delete();

        return response()->json(['message' => 'Contractor deleted']);
    }
}
