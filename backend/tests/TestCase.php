<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Een test die een brand toevoegt, laat de listener WriteFeeds de feeds schrijven. Zonder dit
        // zouden de echte feeds in storage/app/feeds overschreven worden met testdata.
        config(['wildfire.feed_path' => storage_path('framework/testing/feeds')]);
    }
}
