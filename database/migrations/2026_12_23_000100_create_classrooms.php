<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Classes en ligne (sur le modèle de Google Classroom) :
 * le maître crée un cours privé, invite ses élèves, publie des travaux
 * avec une date limite, des annonces, et échange des messages avec eux.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            // public : visible dans le catalogue ; classe : réservé aux élèves invités
            $table->string('visibility', 20)->default('public')->index()->after('status');
            // cours, revision, rattrapage, vacances, fetes, examen, examen_blanc, concours
            $table->string('program', 20)->default('cours')->index()->after('visibility');
            $table->string('join_code', 12)->nullable()->unique()->after('program');
            $table->date('starts_on')->nullable()->after('join_code');
            $table->date('ends_on')->nullable()->after('starts_on');
        });

        Schema::table('lessons', function (Blueprint $table) {
            $table->timestamp('due_at')->nullable()->after('duration_minutes');
        });

        Schema::table('assignments', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('course_id')->constrained()->nullOnDelete();
            $table->string('kind', 20)->default('devoir')->after('title');
        });

        Schema::create('course_invitations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->string('email');
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('invited_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('token', 64)->unique();
            $table->string('status', 20)->default('pending')->index();
            $table->timestamp('responded_at')->nullable();
            $table->timestamps();
            $table->unique(['course_id', 'email']);
        });

        Schema::create('announcements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->text('body');
            $table->timestamps();
        });

        Schema::create('messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sender_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('recipient_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('course_id')->nullable()->constrained()->nullOnDelete();
            $table->text('body');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
            $table->index(['recipient_id', 'read_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('messages');
        Schema::dropIfExists('announcements');
        Schema::dropIfExists('course_invitations');
        Schema::table('assignments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
            $table->dropColumn('kind');
        });
        Schema::table('lessons', fn (Blueprint $table) => $table->dropColumn('due_at'));
        Schema::table('courses', function (Blueprint $table) {
            $table->dropUnique(['join_code']);
            $table->dropIndex(['visibility']);
            $table->dropIndex(['program']);
            $table->dropColumn(['visibility', 'program', 'join_code', 'starts_on', 'ends_on']);
        });
    }
};
