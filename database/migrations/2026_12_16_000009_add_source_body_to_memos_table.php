<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('memos', function (Blueprint $table) {
            $table->string('source', 20)->default('uploaded')->after('category');
            $table->string('to', 255)->nullable()->after('description');
            $table->string('from', 255)->nullable()->after('to');
            $table->longText('body')->nullable()->after('from');
        });
    }

    public function down(): void
    {
        Schema::table('memos', function (Blueprint $table) {
            $table->dropColumn(['source', 'to', 'from', 'body']);
        });
    }
};
