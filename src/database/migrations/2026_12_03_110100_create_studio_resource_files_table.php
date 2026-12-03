<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('studio_resource_files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('resource_id')->constrained('studio_resources');
            $table->uuid('file_id')->unique();
            $table->string('type', 16);
            $table->string('disk', 64);
            $table->string('path', 1024);
            $table->string('original_name');
            $table->string('mime_type', 128);
            $table->unsignedBigInteger('size');
            $table->timestamp('created_at');
            $table->index(['resource_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('studio_resource_files');
    }
};
