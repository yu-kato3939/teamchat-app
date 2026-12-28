<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    use CreatesApplication;

    protected function setUp(): void
    {
        parent::setUp();

        // public/build（npm run build の出力）がない環境でも、画面を描けるようにする。
        $this->withoutVite();
    }
}
