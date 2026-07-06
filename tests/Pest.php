<?php

/*
|--------------------------------------------------------------------------
| Pest Configuration
|--------------------------------------------------------------------------
| This file bootstraps Pest for the STAR System test suite.
| Uses RefreshDatabase so every test starts with a clean SQLite in-memory DB.
*/

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class)->in('Feature');
uses(TestCase::class)->in('Unit');
