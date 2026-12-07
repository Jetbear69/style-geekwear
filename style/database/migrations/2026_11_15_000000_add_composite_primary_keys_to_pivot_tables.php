<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Repara las tablas pivote que se crearon por migración sin clave primaria.
 *
 * Los scripts de style_db/sql ya declaraban la PK compuesta, pero las
 * migraciones de Laravel no la definían, así que la base quedó sin ella.
 * La migración es idempotente: si la PK ya existe (por ejemplo en una
 * instalación nueva, donde la crean las migraciones originales), no hace nada.
 */
return new class extends Migration
{
    /**
     * @return array<string, list<string>>
     */
    private function pivotPrimaryKeys(): array
    {
        return [
            'user_roles' => ['user_id', 'role_id'],
            'role_permissions' => ['role_id', 'permission_id'],
            'notification_user' => ['notification_id', 'user_id'],
        ];
    }

    public function up(): void
    {
        foreach ($this->pivotPrimaryKeys() as $table => $columns) {
            if (! Schema::hasTable($table) || $this->hasPrimaryKey($table)) {
                continue;
            }

            DB::statement(sprintf(
                'ALTER TABLE `%s` ADD PRIMARY KEY (%s)',
                $table,
                implode(', ', array_map(static fn (string $column): string => "`{$column}`", $columns))
            ));
        }
    }

    public function down(): void
    {
        foreach ($this->pivotPrimaryKeys() as $table => $columns) {
            if (! Schema::hasTable($table) || ! $this->hasPrimaryKey($table)) {
                continue;
            }

            DB::statement(sprintf('ALTER TABLE `%s` DROP PRIMARY KEY', $table));
        }
    }

    private function hasPrimaryKey(string $table): bool
    {
        return DB::table('information_schema.TABLE_CONSTRAINTS')
            ->where('TABLE_SCHEMA', DB::connection()->getDatabaseName())
            ->where('TABLE_NAME', $table)
            ->where('CONSTRAINT_TYPE', 'PRIMARY KEY')
            ->exists();
    }
};
