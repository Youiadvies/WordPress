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
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('contact_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('invoice_id')->nullable()->constrained()->nullOnDelete();
            $table->enum('type', ['inkomst', 'uitgave']);
            $table->string('omschrijving');
            $table->string('categorie')->nullable();
            $table->decimal('bedrag', 10, 2);
            $table->enum('btw_tarief', ['0', '9', '21'])->default('21');
            $table->decimal('btw_bedrag', 10, 2)->default(0);
            $table->date('datum');
            $table->string('referentie')->nullable();
            $table->text('notities')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
