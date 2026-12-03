<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('studio_resources', function (Blueprint $table) {
            // 記事の原稿の URL。原稿という種類を廃止し、記事の項目として持つ。
            $table->longText('manuscript_url')->nullable()->after('url');
        });
    }

    public function down(): void
    {
        Schema::table('studio_resources', function (Blueprint $table) {
            $table->dropColumn('manuscript_url');
        });
    }
};
