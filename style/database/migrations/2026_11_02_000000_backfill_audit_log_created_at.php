<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $logs = DB::table('audit_logs')
            ->whereNull('created_at')
            ->orderBy('id')
            ->get(['id', 'action', 'table_name', 'record_id']);

        foreach ($logs as $log) {
            $timestamp = null;

            if (Schema::hasTable($log->table_name)) {
                $columns = Schema::getColumnListing($log->table_name);
                $record = DB::table($log->table_name)->where('id', $log->record_id)->first();

                if ($record) {
                    if ($log->action !== 'CREATE' && in_array('updated_at', $columns, true)) {
                        $timestamp = $record->updated_at ?? null;
                    }

                    if (! $timestamp && in_array('created_at', $columns, true)) {
                        $timestamp = $record->created_at ?? null;
                    }
                }
            }

            DB::table('audit_logs')
                ->where('id', $log->id)
                ->update(['created_at' => $timestamp ?? now()]);
        }
    }

    public function down(): void {}
};
