<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tutoring_requests', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 20)->unique();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('tutor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('contact_name', 120);
            $table->string('phone', 30);
            $table->string('email', 190)->nullable();
            $table->string('child_name', 120);
            $table->string('school_class', 10);
            $table->string('school', 160)->nullable();
            $table->json('subjects');
            $table->string('offer', 20);
            $table->string('format', 20);
            $table->string('availability', 300)->nullable();
            $table->text('message')->nullable();
            $table->string('status', 20)->default('nouvelle');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tutoring_requests');
    }
};
