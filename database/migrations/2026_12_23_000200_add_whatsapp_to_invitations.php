<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Une invitation peut viser un numéro WhatsApp au lieu d'une adresse e-mail. */
    public function up(): void
    {
        Schema::table('course_invitations', function (Blueprint $table) {
            $table->string('email')->nullable()->change();
            $table->string('phone', 20)->nullable()->after('email');
            $table->unique(['course_id', 'phone']);
        });
    }

    public function down(): void
    {
        Schema::table('course_invitations', function (Blueprint $table) {
            $table->dropUnique(['course_id', 'phone']);
            $table->dropColumn('phone');
        });
    }
};
