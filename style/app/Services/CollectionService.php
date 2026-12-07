<?php

namespace App\Services;

use App\Models\Collection;
use Illuminate\Support\Str;

class CollectionService
{
    public function generateUniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $slug = Str::slug($name);
        $baseSlug = $slug;
        $counter = 1;

        $query = Collection::withTrashed()->where('slug', $slug);
        if ($ignoreId) {
            $query->where('id', '!=', $ignoreId);
        }
        while ($query->exists()) {
            $slug = $baseSlug . '-' . $counter++;
            $query = Collection::withTrashed()->where('slug', $slug);
            if ($ignoreId) {
                $query->where('id', '!=', $ignoreId);
            }
        }

        return $slug;
    }

    public function createCollection(array $data): Collection
    {
        $trashed = Collection::onlyTrashed()->where('name', $data['name'])->first();
        if ($trashed) {
            $trashed->restore();
            $trashed->update([
                'status' => $data['status'] ?? $trashed->status,
                'slug' => $this->generateUniqueSlug($data['name'], $trashed->id),
            ]);
            return $trashed->fresh();
        }

        $data['slug'] = $this->generateUniqueSlug($data['name']);

        return Collection::create($data);
    }

    public function updateCollection(int $id, array $data): Collection
    {
        $collection = Collection::withTrashed()->findOrFail($id);

        $data['slug'] = $this->generateUniqueSlug($data['name'], $id);
        $collection->update($data);

        return $collection;
    }

    public function deleteCollection(int $id): bool
    {
        $collection = Collection::findOrFail($id);

        return $collection->delete();
    }

    public function getAllNames()
    {
        return Collection::select('id', 'name')->get();
    }
}
