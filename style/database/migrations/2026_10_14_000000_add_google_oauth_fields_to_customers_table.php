<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('customers', 'google_id')) {
            Schema::table('customers', function (Blueprint $table) {
                $table->string('google_id', 255)->nullable()->unique('uk_customers_google_id')->after('email');
            });
        }

        if (! Schema::hasColumn('customers', 'password_set_at')) {
            Schema::table('customers', function (Blueprint $table) {
                $table->timestamp('password_set_at')->nullable()->after('remember_token');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('customers', 'google_id')) {
            Schema::table('customers', function (Blueprint $table) {
                $table->dropUnique('uk_customers_google_id');
                $table->dropColumn('google_id');
            });
        }

        if (Schema::hasColumn('customers', 'password_set_at')) {
            Schema::table('customers', function (Blueprint $table) {
                $table->dropColumn('password_set_at');
            });
        }
    }
};
