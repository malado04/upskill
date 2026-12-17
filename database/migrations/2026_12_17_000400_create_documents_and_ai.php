<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Documents des leçons (PDF, vidéos, photos, liens), nature Cours / TD / TP,
 * résumé, et journal des générations par IA (suivi du coût).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lessons', function (Blueprint $table) {
            $table->string('kind', 10)->default('cours')->after('type');
            $table->text('summary')->nullable()->after('content');
        });

        Schema::create('lesson_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lesson_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->string('type', 10); // pdf, video, image, link, file
            $table->string('path')->nullable();
            $table->string('url', 500)->nullable();
            $table->unsignedInteger('size')->nullable();
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();
        });

        Schema::create('ai_generations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('mode', 20);
            $table->string('model', 60);
            $table->unsignedInteger('input_tokens')->default(0);
            $table->unsignedInteger('output_tokens')->default(0);
            $table->decimal('cost_usd', 10, 5)->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_generations');
        Schema::dropIfExists('lesson_documents');
        Schema::table('lessons', fn (Blueprint $t) => $t->dropColumn(['kind', 'summary']));
    }
};
