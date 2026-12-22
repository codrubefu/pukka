<?php

use Tests\RefreshTestDatabase;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshTestDatabase::class)
    ->in('Feature');
