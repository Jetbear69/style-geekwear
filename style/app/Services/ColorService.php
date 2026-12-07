<?php

namespace App\Services;

use App\Models\Color;

class ColorService
{
    public function createColor(array $data): Color
    {
        $trashed = Color::onlyTrashed()->where('name', $data['name'])->first();
        if ($trashed) {
            $trashed->restore();
            $trashed->update([
                'status' => $data['status'] ?? $trashed->status,
            ]);
            return $trashed->fresh();
        }

        return Color::create($data);
    }

    public function updateColor(int $id, array $data): Color
    {
        $color = Color::withTrashed()->findOrFail($id);
        $color->update($data);

        return $color;
    }

    public function deleteColor(int $id): bool
    {
        $color = Color::findOrFail($id);

        return $color->delete();
    }

    public function getAllNames()
    {
        return Color::select('id', 'name', 'status', 'created_at')->get();
    }
}
