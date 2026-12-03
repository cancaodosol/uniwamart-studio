<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

/** 登録済みのユーザーに Studio の進捗管理者権限を付与・剥奪する。画面からは変更できない。 */
class GrantStudioManager extends Command
{
    protected $signature = 'studio:grant-manager {email : 対象ユーザーのメールアドレス} {--revoke : 権限を剥奪する}';

    protected $description = 'Studio の進捗管理者権限を付与（--revoke で剥奪）する';

    public function handle(): int
    {
        $user = User::query()->where('email', $this->argument('email'))->first();

        if ($user === null) {
            $this->error('指定したメールアドレスのユーザーが見つかりません。先に /register で登録してください。');

            return self::FAILURE;
        }

        $user->forceFill(['is_studio_manager' => ! $this->option('revoke')])->save();

        $this->info($user->email.' の進捗管理者権限を'.($this->option('revoke') ? '剥奪' : '付与').'しました。');

        return self::SUCCESS;
    }
}
