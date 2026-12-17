<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('boards', function (Blueprint $table) {
            $table->date('start_date')->nullable()->after('color');
            $table->date('end_date')->nullable()->after('start_date');
            $table->string('status', 20)->default('active')->after('end_date');
        });

        Schema::table('board_lists', function (Blueprint $table) {
            $table->boolean('is_done_list')->default(false)->after('is_archived');
        });

        Schema::table('cards', function (Blueprint $table) {
            $table->dateTime('start_at')->nullable()->after('position');
            $table->dateTime('completed_at')->nullable()->after('is_done');
        });
    }

    public function down(): void
    {
        Schema::table('cards', function (Blueprint $table) {
            $table->dropColumn(['start_at', 'completed_at']);
        });

        Schema::table('board_lists', function (Blueprint $table) {
            $table->dropColumn('is_done_list');
        });

        Schema::table('boards', function (Blueprint $table) {
            $table->dropColumn(['start_date', 'end_date', 'status']);
        });
    }
};
