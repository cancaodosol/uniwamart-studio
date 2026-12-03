<?php

namespace App\Studio\Events;

use Spatie\EventSourcing\StoredEvents\ShouldBeStored;

/**
 * Resource を廃止した。廃止後は一覧・詳細・素材の紐付けから外れ、以降の変更も受け付けない。
 * これまでのイベントは履歴として残る。
 */
final class ResourceRetired extends ShouldBeStored {}
