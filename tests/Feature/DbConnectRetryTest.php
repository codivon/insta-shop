<?php

namespace Tests\Feature;

use App\Database\RetryingMySqlConnector;
use Illuminate\Database\Connectors\ConnectionFactory;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use PDO;
use PDOException;
use Tests\TestCase;

/**
 * v0.71.0 — «Too many connections» (SQLSTATE[HY000] [1040]) at the panel
 * session read → raw 500 pages under traffic bursts.
 *
 * Two layers of defense, both regression-tested here:
 *  1. RetryingMySqlConnector — the PDO open waits with jittered backoff and
 *     retries the transient connection-cap family (1040 / 1203 / 1226);
 *     non-transient failures (1045 credentials, 1049 unknown database …)
 *     still fail fast untouched. Bound for BOTH the mysql and mariadb
 *     drivers (the mariadb connector extends the mysql one).
 *  2. errors/busy — when even the retry budget is spent, the exception
 *     handler renders the deliberately DB-FREE busy page (503): every stock
 *     error shell reads Theme::resolve() — the settings table — and would
 *     500 the very same way exactly when this page must render.
 */
class DbConnectRetryTest extends TestCase
{
    use RefreshDatabase;

    public function test_both_mysql_and_mariadb_drivers_use_the_retrying_connector(): void
    {
        // The binding itself…
        $this->assertInstanceOf(RetryingMySqlConnector::class, app('db.connector.mysql'));
        $this->assertInstanceOf(RetryingMySqlConnector::class, app('db.connector.mariadb'));

        // …and the path the framework actually takes: ConnectionFactory
        // checks the `db.connector.<driver>` container binding first.
        $factory = app(ConnectionFactory::class);
        $this->assertInstanceOf(RetryingMySqlConnector::class, $factory->createConnector(['driver' => 'mysql']));
        $this->assertInstanceOf(RetryingMySqlConnector::class, $factory->createConnector(['driver' => 'mariadb']));
    }

    public function test_matcher_covers_the_connection_cap_family_and_nothing_else(): void
    {
        // Message-shaped — PDO connect failures carry the code only in the
        // message («SQLSTATE[HY000] [1040] …»); errorInfo is null there.
        $this->assertTrue(RetryingMySqlConnector::isTooManyConnections(
            new PDOException('SQLSTATE[HY000] [1040] Too many connections')
        ));
        $this->assertTrue(RetryingMySqlConnector::isTooManyConnections(
            new PDOException("SQLSTATE[HY000] [1203] User webtproi_mallona already has more than 'max_user_connections' active connections")
        ));
        $this->assertTrue(RetryingMySqlConnector::isTooManyConnections(
            new PDOException("SQLSTATE[HY000] [1226] User 'x' has exceeded the 'max_connections' resource (current value: 30)")
        ));

        // errorInfo-shaped — QueryException copies errorInfo from its
        // previous PDOException.
        $withInfo = new PDOException('connect failed');
        $withInfo->errorInfo = ['HY000', 1040, 'Too many connections'];
        $this->assertTrue(RetryingMySqlConnector::isTooManyConnections($withInfo));

        // NOT transient — must fail fast untouched.
        $this->assertFalse(RetryingMySqlConnector::isTooManyConnections(
            new PDOException("SQLSTATE[HY000] [1045] Access denied for user 'x'@'localhost' (using password: YES)")
        ));
        $this->assertFalse(RetryingMySqlConnector::isTooManyConnections(
            new PDOException('SQLSTATE[HY000] [2002] Connection refused')
        ));
        $this->assertFalse(RetryingMySqlConnector::isTooManyConnections(
            new PDOException('SQLSTATE[HY000] [1049] Unknown database')
        ));
    }

    public function test_transient_saturation_is_retried_with_backoff_and_succeeds(): void
    {
        config(['database.connect_retry' => ['attempts' => 3, 'sleep_ms' => 1]]);

        $connector = new RetryingMySqlConnector;
        $calls = 0;
        // a real in-memory PDO (not a mock): it is only a return sentinel for
        // the closure — a PHPUnit mock without expectations raises a notice
        $pdo = new PDO('sqlite::memory:');

        $result = $connector->retryingConnection(function () use (&$calls, $pdo) {
            if (++$calls < 3) {
                throw new PDOException('SQLSTATE[HY000] [1040] Too many connections');
            }

            return $pdo;
        });

        $this->assertSame(3, $calls);
        $this->assertSame($pdo, $result);
    }

    public function test_retry_budget_is_exhausted_then_the_original_error_bubbles_up(): void
    {
        config(['database.connect_retry' => ['attempts' => 2, 'sleep_ms' => 1]]);

        $connector = new RetryingMySqlConnector;
        $calls = 0;

        try {
            $connector->retryingConnection(function () use (&$calls) {
                $calls++;

                throw new PDOException('SQLSTATE[HY000] [1040] Too many connections');
            });
            $this->fail('The PDOException must surface once the budget is spent.');
        } catch (PDOException $e) {
            $this->assertSame(2, $calls);
            $this->assertStringContainsString('1040', $e->getMessage());
        }
    }

    public function test_non_transient_failures_never_retry(): void
    {
        config(['database.connect_retry' => ['attempts' => 4, 'sleep_ms' => 1]]);

        $connector = new RetryingMySqlConnector;
        $calls = 0;

        try {
            $connector->retryingConnection(function () use (&$calls) {
                $calls++;

                throw new PDOException('SQLSTATE[HY000] [1045] Access denied for user');
            });
            $this->fail('The PDOException must surface immediately.');
        } catch (PDOException $e) {
            $this->assertSame(1, $calls);
            $this->assertStringContainsString('1045', $e->getMessage());
        }
    }

    public function test_exhausted_connection_cap_renders_the_db_free_busy_page(): void
    {
        config(['app.debug' => false]);

        Route::get('/_test-busy', function () {
            throw new QueryException(
                'mysql',
                'select * from `customer_sessions` where `id` = ? limit 1',
                ['session-id'],
                new PDOException('SQLSTATE[HY000] [1040] Too many connections'),
            );
        });

        $this->get('/_test-busy')
            ->assertStatus(503)
            ->assertSee('سرور لحظه‌ای شلوغ است')
            // The inline CSS survived the blade compiler (the @@ escape) —
            // dark-mode media query and the pulse keyframes stay alive.
            ->assertSee('@media', false)
            ->assertSee('@keyframes', false);
    }

    public function test_other_query_exceptions_are_not_disguised_as_busy(): void
    {
        config(['app.debug' => false]);

        Route::get('/_test-other-db-error', function () {
            throw new QueryException(
                'sqlite',
                'select * from `missing_table` limit 1',
                [],
                new PDOException('SQLSTATE[HY000] [1] no such table: missing_table'),
            );
        });

        $this->get('/_test-other-db-error')->assertStatus(500);
    }
}
