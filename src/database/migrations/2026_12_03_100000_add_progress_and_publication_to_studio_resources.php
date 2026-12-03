<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('studio_resources', function (Blueprint $table) {
            // 既存行はイベントを持たないため null。studio:import-legacy-resources で採番する。
            $table->uuid('uuid')->nullable()->unique()->after('id');
            $table->string('progress', 32)->nullable()->after('summary');
            $table->boolean('waiting_for_recording')->default(false)->after('progress');
            $table->date('planned_on')->nullable()->after('waiting_for_recording');
            $table->date('published_on')->nullable()->after('planned_on');
        });

        Schema::create('studio_resource_destinations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('resource_id')->constrained('studio_resources');
            $table->string('medium', 32);
            $table->longText('url')->nullable();
            $table->unsignedSmallInteger('position');
            $table->unique(['resource_id', 'medium']);
        });

        Schema::create('studio_resource_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('resource_id')->constrained('studio_resources');
            $table->string('stage', 32);
            $table->string('assignee');
            $table->unsignedSmallInteger('position');
            $table->index(['resource_id', 'stage']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('studio_resource_assignments');
        Schema::dropIfExists('studio_resource_destinations');

        Schema::table('studio_resources', function (Blueprint $table) {
            $table->dropUnique(['uuid']);
            $table->dropColumn(['uuid', 'progress', 'waiting_for_recording', 'planned_on', 'published_on']);
        });
    }
};
