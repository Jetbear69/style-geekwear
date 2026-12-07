<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Prefijo estable para generar SKUs. Antes se calculaba desde el nombre
     * actual de la categoría, así que al renombrarla (Gaming → Videojuegos)
     * los nuevos productos cambiaban de prefijo. Ahora el prefijo se fija al
     * crear la categoría y no cambia aunque se renombre.
     */
    public function up(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->string('sku_prefix', 4)->nullable()->after('slug');
        });

        DB::table('categories')->orderBy('id')->each(function ($category) {
            DB::table('categories')
                ->where('id', $category->id)
                ->update(['sku_prefix' => $this->prefixFromName($category->name)]);
        });
    }

    public function down(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->dropColumn('sku_prefix');
        });
    }

    private function prefixFromName(string $name): string
    {
        $letters = strtoupper(preg_replace('/[^A-Za-z]/', '', Str::ascii($name)));

        return str_pad(substr($letters, 0, 2), 2, 'X');
    }
};
