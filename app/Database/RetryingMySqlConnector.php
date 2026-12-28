<?php

namespace App\Database;

use Exception;
use Illuminate\Database\Connectors\MySqlConnector;
use PDO;
use Throwable;

/**
 * MySQL connector with graceful retry on transient connection-cap saturation.
 *
 * Shared-hosting reality (cPanel / «webtproi» MySQL): the MySQL server is
 * shared between many tenants and the per-user cap (MAX_USER_CONNECTIONS)
 * is small. Under a traffic burst — an Instagram story link opening and
 * dozens of visitors × Livewire islands landing simultaneously — the PDO
 * open fails with:
 *
 *   SQLSTATE[HY000] [1040] Too many connections                  (server-wide cap)
 *   SQLSTATE[HY000] [1203] … more than 'max_user_connections' …  (per-user cap)
 *   SQLSTATE[HY000] [1226] User … has exceeded the … resource …
 *
 * …always at the FIRST query of the request (the panel session read, e.g.
 * `select * from customer_sessions where id = …`), so the visitor sees a
 * raw 500 while the saturation usually clears within a second as other
 * requests finish and release their connections.
 *
 * This connector waits with jittered exponential backoff (see
 * config('database.connect_retry')) and retries the PDO open instead of
 * throwing immediately. Only when the configured attempts are exhausted
 * does the original exception bubble up — rendered as the DB-free busy
 * page (errors/busy, 503) by the exception handler.
 *
 * Bound for BOTH the `mysql` and `mariadb` drivers in
 * AppServiceProvider::register() (MariaDbConnector extends MySqlConnector,
 * so one subclass serves both). Nothing else in the framework changes.
 */
class RetryingMySqlConnector extends MySqlConnector
{
    /**
     * Transient connection-cap error codes worth retrying:
     *  - 1040  ER_CON_COUNT_ERROR      — Too many connections (server-wide)
     *  - 1203  ER_USER_LIMIT_REACHED   — User already has more than
     *                                    'max_user_connections' active connections
     *  - 1226  ER_USER_LIMIT_REACHED_* — User has exceeded the
     *                                    'max_questions/max_updates/max_connections' resource
     */
    public const RETRYABLE_CODES = [1040, 1203, 1226];

    /**
     * Establish a PDO connection, retrying transient saturation.
     */
    public function createConnection($dsn, array $config, array $options): PDO
    {
        return $this->retryingConnection(
            fn () => parent::createConnection($dsn, $config, $options),
            $dsn,
        );
    }

    /**
     * Run the PDO open inside the retry loop. Public so tests can drive the
     * loop with a fake opener (no real MySQL server needed).
     */
    public function retryingConnection(callable $open, string $dsn = ''): PDO
    {
        $attempts = max(1, (int) config('database.connect_retry.attempts', 4));
        $baseMs = max(50, (int) config('database.connect_retry.sleep_ms', 200));

        for ($attempt = 1; ; $attempt++) {
            try {
                return $open();
            } catch (Exception $e) {
                // Attempt budget spent, or a non-transient failure
                // (bad credentials 1045, unknown database 1049 …) — the
                // original error bubbles up untouched, fail-fast as before.
                if ($attempt >= $attempts || ! static::isTooManyConnections($e)) {
                    throw $e;
                }

                // Exponential backoff (200ms → 320ms → 512ms …) with ±30%
                // jitter so a burst of waiting requests does not retry in
                // lockstep and re-saturate the cap at the same instant.
                $delayMs = (int) ($baseMs * (1.6 ** ($attempt - 1)) * (0.7 + (mt_rand() / mt_getrandmax()) * 0.6));
                usleep($delayMs * 1000);

                logger()->warning('db.connect_retry: MySQL connection cap hit — retrying', [
                    'attempt' => $attempt,
                    'attempts' => $attempts,
                    'delay_ms' => $delayMs,
                    'dsn' => preg_replace('/(password=)[^;]*/i', '$1***', $dsn),
                    'error' => $e->getMessage(),
                ]);
            }
        }
    }

    /**
     * Match the transient connection-cap family (1040 / 1203 / 1226).
     *
     * PDO connect failures usually carry the code only inside the message
     * («SQLSTATE[HY000] [1040] Too many connections») — errorInfo is often
     * null at this stage — while QueryException copies errorInfo from its
     * previous PDOException, so both shapes are matched.
     */
    public static function isTooManyConnections(Throwable $e): bool
    {
        if (in_array($e->errorInfo[1] ?? null, self::RETRYABLE_CODES, true)) {
            return true;
        }

        return (bool) preg_match(
            '/SQLSTATE\[HY000\]\s*\[(?:1040|1203|1226)\]|too many connections|max_user_connections|exceeded the .+ resource/i',
            $e->getMessage(),
        );
    }
}
