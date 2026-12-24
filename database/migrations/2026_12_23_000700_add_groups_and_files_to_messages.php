<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Messagerie façon WhatsApp : groupe de classe (le maître et ses élèves),
     * pièces jointes (photo, PDF, document, audio), et « vu » dans les groupes.
     */
    public function up(): void
    {
        Schema::table('messages', function (Blueprint $table) {
            $table->foreignId('recipient_id')->nullable()->change();
            $table->boolean('is_group')->default(false)->after('course_id');
            $table->text('body')->nullable()->change();
            $table->string('attachment_path')->nullable();
            $table->string('attachment_name')->nullable();
            $table->string('attachment_mime', 100)->nullable();
            $table->unsignedInteger('attachment_size')->nullable();
            $table->index(['course_id', 'is_group']);
        });

        Schema::create('group_reads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('last_read_id')->default(0);
            $table->timestamps();
            $table->unique(['user_id', 'course_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('group_reads');
        Schema::table('messages', function (Blueprint $table) {
            $table->dropIndex(['course_id', 'is_group']);
            $table->dropColumn(['is_group', 'attachment_path', 'attachment_name', 'attachment_mime', 'attachment_size']);
        });
    }
};
