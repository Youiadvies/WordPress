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
        Schema::create('btw_periods', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->integer('jaar');
            $table->integer('kwartaal');
            $table->decimal('btw_te_betalen', 10, 2)->default(0);
            $table->decimal('btw_te_vorderen', 10, 2)->default(0);
            $table->decimal('saldo', 10, 2)->default(0);
            $table->boolean('ingediend')->default(false);
            $table->date('ingediend_op')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'jaar', 'kwartaal']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('btw_periods');
    }
};
