<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Tests\Concerns\CreaDatos;

abstract class TestCase extends BaseTestCase
{
    use CreaDatos;
}
