<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // ビルド済みのフロントエンド資産がない環境（CI など）でも画面を描画できるようにする。
        $this->withoutVite();
    }
}
