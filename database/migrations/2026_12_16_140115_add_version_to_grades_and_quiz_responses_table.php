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
        Schema::table('grades', function (Blueprint $table) {
            $table->unsignedInteger('version')->default(1)->after('approved_at');
        });

        Schema::table('quiz_responses', function (Blueprint $table) {
            $table->unsignedInteger('version')->default(1)->after('is_passed');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('grades', function (Blueprint $table) {
            $table->dropColumn('version');
        });

        Schema::table('quiz_responses', function (Blueprint $table) {
            $table->dropColumn('version');
        });
    }
};
