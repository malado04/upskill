<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Bibliothèque de livres numériques (PDF) : manuels, livres du domaine public, guides.
     * Lecture en ligne réservée aux comptes ; un livre lié à un cours est réservé à ses inscrits.
     */
    public function up(): void
    {
        Schema::create('books', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('author')->nullable();
            $table->text('summary')->nullable();
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('education_level_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('course_id')->nullable()->constrained()->nullOnDelete();
            $table->string('cover_path')->nullable();
            $table->string('file_path')->nullable();
            $table->unsignedInteger('file_size')->nullable();
            $table->unsignedSmallInteger('pages')->nullable();
            $table->string('license', 120)->nullable(); // domaine public, licence libre, droits obtenus…
            $table->boolean('downloadable')->default(true);
            $table->boolean('is_published')->default(false)->index();
            $table->unsignedInteger('reads')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('books');
    }
};
