<?php

namespace App\Services;

use App\Models\Category;
use Illuminate\Support\Str;

class CategoryService
{
    public function generateUniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $slug = Str::slug($name);
        $baseSlug = $slug;
        $counter = 1;

        $query = Category::withTrashed()->where('slug', $slug);
        if ($ignoreId) {
            $query->where('id', '!=', $ignoreId);
        }
        while ($query->exists()) {
            $slug = $baseSlug.'-'.$counter++;
            $query = Category::withTrashed()->where('slug', $slug);
            if ($ignoreId) {
                $query->where('id', '!=', $ignoreId);
            }
        }

        return $slug;
    }

    public function createCategory(array $data): Category
    {
        $trashed = Category::onlyTrashed()->where('name', $data['name'])->first();
        if ($trashed) {
            $trashed->restore();
            $trashed->update([
                'status' => $data['status'] ?? $trashed->status,
                'slug' => $this->generateUniqueSlug($data['name'], $trashed->id),
                'sku_prefix' => $trashed->sku_prefix ?: $this->prefixFromName($data['name']),
            ]);

            return $trashed->fresh();
        }

        $data['slug'] = $this->generateUniqueSlug($data['name']);
        $data['sku_prefix'] = $this->prefixFromName($data['name']);

        return Category::create($data);
    }

    public function updateCategory(int $id, array $data): Category
    {
        $category = Category::withTrashed()->findOrFail($id);

        $data['slug'] = $this->generateUniqueSlug($data['name'], $id);
        // El prefijo del SKU es inmutable: renombrar la categoría no debe
        // alterar los SKU de los productos existentes ni los futuros.
        $data['sku_prefix'] = $category->sku_prefix ?: $this->prefixFromName($data['name']);
        $category->update($data);

        return $category;
    }

    private function prefixFromName(string $name): string
    {
        $letters = strtoupper(preg_replace('/[^A-Za-z]/', '', Str::ascii($name)));

        return str_pad(substr($letters, 0, 2), 2, 'X');
    }

    public function deleteCategory(int $id): bool
    {
        $category = Category::findOrFail($id);

        return $category->delete();
    }

    public function getAllNames()
    {
        return Category::select('id', 'name')->get();
    }
}
