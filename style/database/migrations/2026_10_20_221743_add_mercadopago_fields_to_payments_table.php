<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->string('provider', 30)->nullable()->after('transaction_code');
            $table->string('external_reference', 100)->nullable()->after('provider');
            $table->string('preference_id', 100)->nullable()->after('external_reference');
            $table->string('provider_payment_id', 100)->nullable()->unique()->after('preference_id');
            $table->string('status_detail', 100)->nullable()->after('payment_status');
            $table->json('raw_payload')->nullable()->after('status_detail');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropUnique(['provider_payment_id']);
            $table->dropColumn([
                'provider',
                'external_reference',
                'preference_id',
                'provider_payment_id',
                'status_detail',
                'raw_payload',
            ]);
        });
    }
};
