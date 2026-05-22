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
        Schema::create('contacts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->enum('type', ['klant', 'leverancier', 'beide'])->default('klant');
            $table->string('bedrijfsnaam')->nullable();
            $table->string('naam');
            $table->string('email')->nullable();
            $table->string('telefoon')->nullable();
            $table->string('straat')->nullable();
            $table->string('huisnummer')->nullable();
            $table->string('postcode')->nullable();
            $table->string('stad')->nullable();
            $table->string('land')->default('Nederland');
            $table->string('kvk_nummer')->nullable();
            $table->string('btw_nummer')->nullable();
            $table->string('iban')->nullable();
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
        Schema::dropIfExists('contacts');
    }
};
