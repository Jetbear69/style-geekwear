<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\StoreCollectionRequest;
use App\Http\Requests\UpdateCollectionRequest;
use App\Services\CollectionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CollectionController extends Controller
{
    public function __construct(
        private readonly CollectionService $collectionService
    ) {}

    public function index(): View
    {
        return view('collections.index');
    }

    public function json(): JsonResponse
    {
        return response()->json($this->collectionService->getAllNames());
    }

    public function store(StoreCollectionRequest $request): JsonResponse
    {
        $collection = $this->collectionService->createCollection($request->validated());

        return response()->json($collection);
    }

    public function update(UpdateCollectionRequest $request, $id): JsonResponse
    {
        $collection = $this->collectionService->updateCollection($id, $request->validated());

        return response()->json($collection);
    }

    public function destroy($id): JsonResponse
    {
        // No se permite eliminar una colección en uso.
        $hasProducts = DB::table('products')->where('collection_id', $id)->exists();

        if ($hasProducts) {
            return response()->json([
                'message' => 'No se puede eliminar la colección porque tiene productos asociados. Reasigna esos productos primero.',
            ], 422);
        }

        $this->collectionService->deleteCollection($id);

        return response()->json(['message' => 'Colección eliminada correctamente']);
    }
}
