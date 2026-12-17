<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Organisation scolaire : cycles (préscolaire → supérieur, formation pro),
 * classes de chaque cycle et années scolaires.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cycles', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('short', 40)->nullable();
            $table->string('ages', 40)->nullable();
            $table->string('color', 7)->default('#8FC7AE');
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();
        });

        Schema::create('grades', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cycle_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('slug')->unique();
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();
        });

        Schema::create('academic_years', function (Blueprint $table) {
            $table->id();
            $table->string('name', 20)->unique();
            $table->date('starts_on');
            $table->date('ends_on');
            $table->boolean('is_current')->default(false);
            $table->timestamps();
        });

        Schema::table('courses', function (Blueprint $table) {
            $table->foreignId('cycle_id')->nullable()->after('category_id')->constrained()->nullOnDelete();
            $table->foreignId('grade_id')->nullable()->after('cycle_id')->constrained()->nullOnDelete();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('grade_id')->nullable()->after('role')->constrained()->nullOnDelete();
            $table->date('birth_date')->nullable()->after('phone');
        });

        Schema::table('enrollments', function (Blueprint $table) {
            $table->foreignId('academic_year_id')->nullable()->after('course_id')->constrained()->nullOnDelete();
        });

        // Parents ↔ enfants (un parent peut suivre plusieurs enfants et inversement).
        Schema::create('guardianships', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $table->string('relationship', 40)->nullable();
            $table->timestamps();
            $table->unique(['parent_id', 'student_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('guardianships');
        Schema::table('enrollments', fn (Blueprint $t) => $t->dropConstrainedForeignId('academic_year_id'));
        Schema::table('users', function (Blueprint $t) {
            $t->dropConstrainedForeignId('grade_id');
            $t->dropColumn('birth_date');
        });
        Schema::table('courses', function (Blueprint $t) {
            $t->dropConstrainedForeignId('grade_id');
            $t->dropConstrainedForeignId('cycle_id');
        });
        Schema::dropIfExists('academic_years');
        Schema::dropIfExists('grades');
        Schema::dropIfExists('cycles');
    }
};
