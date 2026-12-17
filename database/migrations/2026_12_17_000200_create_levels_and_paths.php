<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Niveaux (du préscolaire à l'université), profil d'objectif de l'élève,
 * parcours personnalisés et suivi parent-enfant.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('education_levels', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('ages', 40)->nullable();
            $table->string('color', 7)->default('#8FC7AE');
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();
        });

        Schema::table('courses', function (Blueprint $table) {
            $table->foreignId('education_level_id')->nullable()->after('category_id')->constrained()->nullOnDelete();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('education_level_id')->nullable()->after('role')->constrained()->nullOnDelete();
            $table->date('birth_date')->nullable()->after('phone');
            $table->string('goal_type', 20)->nullable()->after('education_level_id');
            $table->string('goal', 160)->nullable()->after('goal_type');
            $table->json('interests')->nullable()->after('goal');
        });

        Schema::create('guardianships', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $table->string('relationship', 40)->nullable();
            $table->timestamps();
            $table->unique(['parent_id', 'student_id']);
        });

        Schema::create('learning_paths', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('summary', 300);
            $table->text('description')->nullable();
            $table->string('goal_type', 20)->default('formation');
            $table->string('keywords')->nullable();
            $table->foreignId('education_level_id')->nullable()->constrained()->nullOnDelete();
            $table->string('color', 7)->default('#8FC7AE');
            $table->string('status', 20)->default('draft');
            $table->timestamps();
        });

        Schema::create('learning_path_steps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('learning_path_id')->constrained()->cascadeOnDelete();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('position')->default(0);
            $table->string('note', 200)->nullable();
            $table->timestamps();
        });

        Schema::create('learning_path_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('learning_path_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['learning_path_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('learning_path_user');
        Schema::dropIfExists('learning_path_steps');
        Schema::dropIfExists('learning_paths');
        Schema::dropIfExists('guardianships');
        Schema::table('users', function (Blueprint $t) {
            $t->dropConstrainedForeignId('education_level_id');
            $t->dropColumn(['birth_date', 'goal_type', 'goal', 'interests']);
        });
        Schema::table('courses', fn (Blueprint $t) => $t->dropConstrainedForeignId('education_level_id'));
        Schema::dropIfExists('education_levels');
    }
};
