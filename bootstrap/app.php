<?php

use App\Database\RetryingMySqlConnector;
use App\Http\Middleware\AdminNoStore;
use App\Http\Middleware\ApplySecuritySettings;
use App\Http\Middleware\AuthenticatePanel;
use App\Http\Middleware\CheckMaintenanceMode;
use App\Http\Middleware\EnsureAdminPermission;
use App\Http\Middleware\MergeGuestCart;
use App\Http\Middleware\RedirectIfPanelAuthenticated;
use App\Http\Middleware\RefreshDeploymentCache;
use App\Http\Middleware\ResolvePanel;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use InstaShop\Installer\Http\Middleware\HandleInstallerAccess;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Resolve the current panel (and its isolated session config)
        // BEFORE StartSession / EncryptCookies run.
        $middleware->prepend(ResolvePanel::class);

        // Installer guard must run BEFORE ResolvePanel: pre-install there is
        // no DB (no panel session tables), and every non-wizard route has to
        // funnel into /install. Registered by the instashop/installer package.
        $middleware->prepend(HandleInstallerAccess::class);

        // The installer-session cookie is read by HandleInstallerAccess in
        // the GLOBAL stack — one full layer BEFORE the web group's
        // EncryptCookies would decrypt it. It must therefore travel RAW
        // (never value-encrypted), or the token comparison on every installer
        // POST would compare ciphertext against the plain token and reject
        // every legitimate install (v0.21.1 regression fix).
        $middleware->encryptCookies(except: [HandleInstallerAccess::SESSION_COOKIE]);

        // Panel-scoped auth middleware (each panel guards with its own guard)
        $middleware->alias([
            'panel.auth' => AuthenticatePanel::class,
            'panel.guest' => RedirectIfPanelAuthenticated::class,
            'admin.permission' => EnsureAdminPermission::class,
            'admin.no-store' => AdminNoStore::class,
        ]);

        // Optional maintenance mode (developer settings) — appended to the
        // web GROUP (not the global stack) so the session is already loaded:
        // the ?secret= bypass must persist in the session.
        // ApplySecuritySettings runs right after it: force-HTTPS redirect,
        // admin-panel IP allow-list and security response headers.
        // MergeGuestCart runs last in the group: hands the guest cart (shared
        // cookie) over to the customer as soon as they are logged in.
        // RefreshDeploymentCache must stay FIRST: right after a git pull on
        // the shared host it clears stale Laravel caches + OPcache before
        // anything else reads them (self-healing deploy — see its docblock).
        $middleware->appendToGroup('web', [
            RefreshDeploymentCache::class,
            CheckMaintenanceMode::class,
            ApplySecuritySettings::class,
            MergeGuestCart::class,
        ]);

        // Payment gateway callbacks post/redirect from OUTSIDE the app
        // (local test gateway form, bank gateways) — no CSRF token.
        $middleware->validateCsrfTokens(except: [
            'shop/payment/callback',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        /*
         * MySQL saturation — the connector (App\Database\RetryingMySqlConnector)
         * already absorbed the short spikes with backoff retries; when even
         * that budget is spent the request dies with 1040/1203/1226 — usually
         * at the panel session read, so the visitor would see a raw 500.
         * Render the DB-FREE busy page instead: every stock error shell
         * (errors.partials.error-shell, maintenance503) reads
         * Theme::resolve()/Branding — i.e. the settings table — and would
         * 500 the very same way exactly when this page must render.
         * dev_mode (app.debug) still shows the real exception for debugging.
         */
        $exceptions->render(function (QueryException $e, Request $request) {
            if (config('app.debug') || ! RetryingMySqlConnector::isTooManyConnections($e)) {
                return null;
            }

            return response()->view('errors.busy', status: 503);
        });
    })->create();
