<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Admin panel URL for the configured ADMIN_PATH (see
     * config/admin.php; phpunit.xml sets a fixed test slug).
     * The panel never lives at /admin — tests must use this.
     */
    protected function adminUrl(string $path = ''): string
    {
        return '/'.config('admin.path').$path;
    }
}
