<?php

use Tests\TestCase;

// Elke Pest-test in tests/Feature draait op de Laravel-TestCase, zodat getJson() en zo werken.
pest()->extend(TestCase::class)->in('Feature');
