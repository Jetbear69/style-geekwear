<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\StoreCategoryRequest;
use App\Http\Requests\UpdateCategoryRequest;
use App\Services\CategoryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function __construct(
        private readonly CategoryService $categoryService
    ) {}

    public function index(): View
    {
        return view('categories.index');
    }

    public function json(): JsonResponse
    {
        return response()->json($this->categoryService->getAllNames());
    }

    public function store(StoreCategoryRequest $request): JsonResponse
    {
        $category = $this->categoryService->createCategory($request->validated());

        return response()->json($category);
    }

    public function update(UpdateCategoryRequest $request, $id): JsonResponse
    {
        $category = $this->categoryService->updateCategory($id, $request->validated());

        return response()->json($category);
    }

    public function destroy($id): JsonResponse
    {
        // No se permite eliminar una categoría en uso: los productos,
        // pedidos y reportes históricos quedarían sin clasificación.
        $hasProducts = DB::table('products')->where('category_id', $id)->exists();

        if ($hasProducts) {
            return response()->json([
                'message' => 'No se puede eliminar la categoría porque tiene productos asociados. Reasigna esos productos primero.',
            ], 422);
        }

        $this->categoryService->deleteCategory($id);

        return response()->json(['message' => 'Categoría eliminada correctamente']);
    }
}
