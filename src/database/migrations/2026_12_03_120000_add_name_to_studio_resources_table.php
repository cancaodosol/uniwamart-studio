<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('studio_resources', function (Blueprint $table) {
            // 名前の導入前に登録した Resource は null。
            $table->string('name')->nullable()->after('kind');
        });
    }

    public function down(): void
    {
        Schema::table('studio_resources', function (Blueprint $table) {
            $table->dropColumn('name');
        });
    }
};
