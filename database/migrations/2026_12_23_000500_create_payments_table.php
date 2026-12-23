<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Paiements des cours payants. Un cours payant ne s'ouvre qu'une fois le paiement confirmé :
     * par l'administration (paiement reçu sur place) ou, plus tard, par le prestataire de paiement en ligne.
     */
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('amount'); // en FCFA
            $table->string('reference', 20)->unique();
            $table->string('status', 20)->default('pending')->index(); // pending, paid, cancelled
            $table->string('method', 30)->nullable(); // especes, wave, orange_money, virement, gratuit, en_ligne
            $table->string('provider_reference')->nullable();
            $table->string('note', 500)->nullable();
            $table->foreignId('confirmed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'course_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
