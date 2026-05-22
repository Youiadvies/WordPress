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
        Schema::create('invoice_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained()->cascadeOnDelete();
            $table->string('omschrijving');
            $table->decimal('aantal', 10, 2)->default(1);
            $table->decimal('eenheidsprijs', 10, 2);
            $table->enum('btw_tarief', ['0', '9', '21'])->default('21');
            $table->decimal('btw_bedrag', 10, 2)->default(0);
            $table->decimal('totaal', 10, 2)->default(0);
            $table->integer('volgorde')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('invoice_lines');
    }
};
