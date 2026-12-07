<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('addresses', function (Blueprint $table) {
            $table->bigInteger('id', true);
            $table->unsignedBigInteger('customer_id');
            $table->string('alias', 50);
            $table->string('recipient_name', 150);
            $table->string('phone', 20);
            $table->string('district', 100);
            $table->string('address_line', 255);
            $table->string('reference', 255)->nullable();
            $table->boolean('is_default')->default(false);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->timestamp('deleted_at')->nullable();

            $table->index('customer_id', 'idx_addresses_customer');
            $table->index('district', 'idx_addresses_district');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('addresses');
    }
};
