<?php

namespace Tests;

use App\Models\Setting;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Schema;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        /*
         * Setting::$memo is a per-PROCESS cache (60s) that survives BETWEEN
         * tests in the same phpunit run. RefreshDatabase rebuilds the tables
         * but cannot touch that static — a setting written by an earlier test
         * kept «true» for every later test until the memo expired (v0.84.0:
         * the identity-verification suite exposed it). One harmless forget()
         * wipes the memo; the deleted key never exists.
         *
         * DB-less tests (no RefreshDatabase → no settings table) skip it —
         * guarded by hasTable so the reset itself never throws.
         */
        try {
            if (Schema::hasTable('settings')) {
                Setting::forget('__memo_reset__.__memo_reset__');
            }
        } catch (\Throwable) {
            // schema not ready in this environment — nothing to reset
        }
    }
}
