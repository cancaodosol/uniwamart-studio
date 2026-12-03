<?php

namespace App\Studio;

/**
 * Resource の制作進捗。どの値が選べるかは種類ごとに ResourceKind::progressOptions() が決める。
 * 公開予約済み・公開済みは、公開先で確定した予約・実施した公開を Studio に記録したことを表す。
 */
enum ResourceProgress: string
{
    case RecordingPlanned = 'recording_planned';
    case Recorded = 'recorded';
    case Draft = 'draft';
    case Editing = 'editing';
    case InReview = 'in_review';
    case ReviewOk = 'review_ok';
    case MaterialComplete = 'material_complete';
    case Scheduled = 'scheduled';
    case Published = 'published';

    public function label(): string
    {
        return match ($this) {
            self::RecordingPlanned => '収録予定',
            self::Recorded => '収録済み',
            self::Draft => '下書き',
            self::Editing => '編集中',
            self::InReview => 'レビュー中',
            self::ReviewOk => 'レビューOK',
            self::MaterialComplete => '素材として完了',
            self::Scheduled => '公開予約済み',
            self::Published => '公開済み',
        };
    }
}
