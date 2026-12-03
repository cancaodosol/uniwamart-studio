<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('studio_projects', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('name');
            $table->longText('summary')->nullable();
            $table->timestamps();
        });

        // 論理削除したコメントも deleted_at を付けて残す。
        Schema::create('studio_project_comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('studio_projects');
            $table->uuid('comment_id')->unique();
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('body');
            $table->timestamp('created_at');
            $table->timestamp('edited_at')->nullable();
            $table->foreignId('edited_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('deleted_at')->nullable();
            $table->foreignId('deleted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->index(['project_id', 'deleted_at', 'id']);
        });

        // 既存の Resource は所属なし（null）のまま。
        // プロジェクトの Read Model だけを作り直す（再生する）ときも Resource の行を残せるよう、外部キー制約は付けない。
        // 再生しても studio_projects の id は作成順に同じ値が振り直されるため、参照は Projector が保つ。
        Schema::table('studio_resources', function (Blueprint $table) {
            $table->unsignedBigInteger('project_id')->nullable()->after('kind')->index();
        });
    }

    public function down(): void
    {
        Schema::table('studio_resources', function (Blueprint $table) {
            $table->dropIndex(['project_id']);
            $table->dropColumn('project_id');
        });
        Schema::dropIfExists('studio_project_comments');
        Schema::dropIfExists('studio_projects');
    }
};
