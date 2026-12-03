<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('studio_resources', function (Blueprint $table) {
            $table->id();
            $table->string('kind', 16);
            $table->longText('url')->nullable();
            $table->longText('summary')->nullable();
            $table->timestamps();
        });

        Schema::create('studio_article_materials', function (Blueprint $table) {
            $table->foreignId('article_id')->constrained('studio_resources');
            $table->foreignId('material_id')->constrained('studio_resources');
            $table->primary(['article_id', 'material_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('studio_article_materials');
        Schema::dropIfExists('studio_resources');
    }
};
