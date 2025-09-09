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
        Schema::create('tax_retentions', function (Blueprint $table) {
             $table->id();
            $table->foreignId('company_id')->constrained()->onDelete('cascade');
            $table->foreignId('invoice_id')->nullable()->constrained()->onDelete('set null');
            $table->foreignId('transaction_id')->nullable()->constrained()->onDelete('set null');
            $table->enum('retention_type', ['iva', 'islr']);
            $table->string('retention_number');
            $table->date('retention_date');
            
            $table->string('entity_name');
            $table->string('entity_identification');
            $table->enum('entity_type', ['customer', 'supplier']);
            
            $table->decimal('base_amount', 15, 2);
            $table->decimal('retention_rate', 5, 2);
            $table->decimal('retention_amount', 15, 2);
            
            $table->string('concept')->nullable();
            
            $table->enum('status', ['pending', 'declared', 'paid'])->default('pending');
            $table->date('declaration_date')->nullable();
            $table->string('declaration_reference')->nullable();
            
            $table->timestamps();

            $table->unique(['company_id', 'retention_type', 'retention_number']);
            $table->index(['company_id', 'retention_type', 'status']);
            $table->index(['retention_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tax_retentions');
    }
};
