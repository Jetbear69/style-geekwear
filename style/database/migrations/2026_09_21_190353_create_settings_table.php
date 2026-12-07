<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->bigInteger('id', true);
            $table->string('config_key', 100);
            $table->text('config_value')->nullable();
            $table->string('description', 255)->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();

            $table->unique('config_key', 'uk_settings_config_key');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
    }
};
