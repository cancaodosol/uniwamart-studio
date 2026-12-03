<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 公開先は 1 つ（媒体と任意の URL）にする。複数あった場合は先頭の 1 件を残す。
        Schema::table('studio_resources', function (Blueprint $table) {
            $table->string('publication_medium', 32)->nullable()->after('published_on');
            $table->longText('publication_url')->nullable()->after('publication_medium');
        });

        $first = DB::table('studio_resource_destinations')->orderBy('resource_id')->orderBy('position')->get()
            ->unique('resource_id');
        foreach ($first as $destination) {
            DB::table('studio_resources')->where('id', $destination->resource_id)
                ->update(['publication_medium' => $destination->medium, 'publication_url' => $destination->url]);
        }

        Schema::dropIfExists('studio_resource_destinations');

        // 論理削除したコメントも deleted_at を付けて残す。
        Schema::create('studio_resource_comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('resource_id')->constrained('studio_resources');
            $table->uuid('comment_id')->unique();
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('body');
            $table->timestamp('created_at');
            $table->timestamp('edited_at')->nullable();
            $table->foreignId('edited_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('deleted_at')->nullable();
            $table->foreignId('deleted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->index(['resource_id', 'deleted_at', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('studio_resource_comments');

        Schema::create('studio_resource_destinations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('resource_id')->constrained('studio_resources');
            $table->string('medium', 32);
            $table->longText('url')->nullable();
            $table->unsignedSmallInteger('position');
            $table->unique(['resource_id', 'medium']);
        });

        foreach (DB::table('studio_resources')->whereNotNull('publication_medium')->get() as $resource) {
            DB::table('studio_resource_destinations')->insert([
                'resource_id' => $resource->id, 'medium' => $resource->publication_medium,
                'url' => $resource->publication_url, 'position' => 0,
            ]);
        }

        Schema::table('studio_resources', function (Blueprint $table) {
            $table->dropColumn(['publication_medium', 'publication_url']);
        });
    }
};
