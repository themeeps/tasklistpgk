<?php

namespace Tests;

use App\Models\CategoryCode;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /** Id of a category code (made on first use), for creating projects: code NET gives project NET1. */
    protected function categoryId(string $code): int
    {
        return CategoryCode::firstOrCreate(['code' => $code], ['full_code' => "Kategori {$code}"])->id;
    }
}
