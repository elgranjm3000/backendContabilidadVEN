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
        Schema::create('suppliers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->onDelete('cascade');
            $table->string('name');
            $table->string('identification')->nullable();
            $table->enum('identification_type', ['rif', 'ci', 'passport'])->nullable();
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->text('address')->nullable();
            $table->string('city')->nullable();
            $table->string('state')->nullable();
            $table->string('postal_code')->nullable();
            $table->string('country')->default('Venezuela');
            $table->enum('supplier_type', ['goods', 'services', 'both'])->default('both');
            $table->boolean('is_retention_agent')->default(false);
            $table->boolean('is_active')->default(true);
            $table->json('additional_data')->nullable();
            $table->timestamps();

            $table->index(['company_id', 'is_active']);
            $table->index(['identification']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('suppliers');
    }
};
