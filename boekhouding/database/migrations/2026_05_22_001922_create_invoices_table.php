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
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('contact_id')->constrained()->cascadeOnDelete();
            $table->string('factuurnummer')->unique();
            $table->enum('status', ['concept', 'verzonden', 'betaald', 'verlopen', 'geannuleerd'])->default('concept');
            $table->date('factuurdatum');
            $table->date('vervaldatum');
            $table->decimal('subtotaal', 10, 2)->default(0);
            $table->decimal('btw_bedrag', 10, 2)->default(0);
            $table->decimal('totaal', 10, 2)->default(0);
            $table->string('valuta')->default('EUR');
            $table->text('notities')->nullable();
            $table->text('voettekst')->nullable();
            $table->date('betaaldatum')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('invoices');
    }
};
