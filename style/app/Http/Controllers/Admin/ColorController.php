<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\StoreColorRequest;
use App\Http\Requests\UpdateColorRequest;
use App\Services\ColorService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ColorController extends Controller
{
    public function __construct(
        private readonly ColorService $colorService
    ) {}

    public function json(): JsonResponse
    {
        return response()->json($this->colorService->getAllNames());
    }

    public function store(StoreColorRequest $request): JsonResponse
    {
        $color = $this->colorService->createColor($request->validated());

        return response()->json($color, 201);
    }

    public function update(UpdateColorRequest $request, $id): JsonResponse
    {
        $color = $this->colorService->updateColor((int) $id, $request->validated());

        return response()->json($color);
    }

    public function destroy($id): JsonResponse
    {
        $hasProducts = DB::table('products')->where('color_id', $id)->exists();

        if ($hasProducts) {
            return response()->json([
                'message' => 'No se puede eliminar el color porque tiene productos asociados',
            ], 422);
        }

        $this->colorService->deleteColor((int) $id);

        return response()->json(['message' => 'Color eliminado correctamente']);
    }
}
