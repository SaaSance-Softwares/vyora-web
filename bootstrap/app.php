<?php

if (! file_exists(__DIR__.'/../.env') && file_exists(__DIR__.'/../.env.example')) {
    copy(__DIR__.'/../.env.example', __DIR__.'/../.env');
    $key = 'base64:'.base64_encode(random_bytes(32));
    file_put_contents(__DIR__.'/../.env', preg_replace('/^APP_KEY=.*$/m', 'APP_KEY='.$key, file_get_contents(__DIR__.'/../.env')));
}

use App\Http\Middleware\AdminMiddleware;
use App\Http\Middleware\CheckInstalled;
use App\Http\Middleware\HandleInertiaRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Laravel\Sanctum\Http\Middleware\EnsureFrontendRequestsAreStateful;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function () {
            $posUrl = 'pos';
            try {
                $setting = \Illuminate\Support\Facades\DB::table('theme_settings')
                    ->where('group', 'pos_settings')
                    ->where('key', 'pos_url')
                    ->first();
                if ($setting && !empty($setting->value)) {
                    $posUrl = ltrim($setting->value, '/');
                }
            } catch (\Exception $e) {
                // DB not ready or missing table
            }

            \Illuminate\Support\Facades\Route::middleware(['web'])
                ->prefix($posUrl)
                ->name('pos.')
                ->group(base_path('routes/pos.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->trustProxies(at: '*');
        $middleware->encryptCookies(except: ['vyora_ref']);

        $middleware->validateCsrfTokens(except: [
            'logout',
            '*/logout',
            'api/mobile/*',
            'api/login',
            'api/login/*',
            'api/register',
            'api/register/*',
            'api/tracking/*',
        ]);

        $middleware->web(append: [
            CheckInstalled::class,
            HandleInertiaRequests::class,
            \App\Http\Middleware\EnsureConsentIsGiven::class,
            \App\Http\Middleware\SecurityHeaders::class,
        ]);

        $middleware->api(prepend: [
            EnsureFrontendRequestsAreStateful::class,
        ]);

        $adminPath = env('ADMIN_PATH', 'occ');
        $middleware->preventRequestsDuringMaintenance(
            except: [
                $adminPath,
                $adminPath.'/*',
                'api/maintenance-status',
                'api/settings',
            ]
        );

        $middleware->alias([
            'admin_access' => AdminMiddleware::class,
            'pos_access' => \App\Http\Middleware\PosMiddleware::class,
            'throttle.auth.backoff' => \App\Http\Middleware\ThrottleAuthWithBackoff::class,
            'throttle.otp.backoff' => \App\Http\Middleware\ThrottleOtpWithBackoff::class,
            'mobile.verify' => \App\Http\Middleware\VerifyMobileAppClient::class,
            'mobile.admin' => \App\Http\Middleware\EnsureMobileAdmin::class,
        ]);

        $middleware->redirectGuestsTo(function (Request $request) {
            $adminPath = config('app.admin_path', 'occ');
            // Check for admin paths
            if ($request->is($adminPath) || $request->is($adminPath.'/*')) {
                return route('admin.login');
            }
            // Check for POS paths — must use admin login, NOT customer login
            $posUrl = 'pos';
            try {
                $setting = \Illuminate\Support\Facades\DB::table('theme_settings')
                    ->where('group', 'pos_settings')->where('key', 'pos_url')->first();
                if ($setting && !empty($setting->value)) {
                    $posUrl = ltrim($setting->value, '/');
                }
            } catch (\Exception $e) {}
            if ($request->is($posUrl) || $request->is($posUrl.'/*')) {
                return route('admin.login');
            }
            return route('login');
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $parseIniBytes = static function (string $val): int {
            $val = trim($val);
            $last = strtolower($val !== '' ? $val[strlen($val) - 1] : '');
            $num = (int) $val;
            return match ($last) {
                'g' => $num * 1073741824,
                'm' => $num * 1048576,
                'k' => $num * 1024,
                default => $num,
            };
        };

        $serverLimitMb = static function () use ($parseIniBytes): string {
            $post = $parseIniBytes((string) ini_get('post_max_size'));
            $upload = $parseIniBytes((string) ini_get('upload_max_filesize'));
            $bytes = min(array_filter([$post, $upload]) ?: [8388608]);
            $mb = round($bytes / 1048576, 1);

            return rtrim(rtrim((string) $mb, '0'), '.');
        };

        $exceptions->render(function (\Illuminate\Http\Exceptions\PostTooLargeException $e, Request $request) use ($serverLimitMb) {
            $msg = 'Media should be less than '.$serverLimitMb().' MB.';
            if ($request->expectsJson() || $request->is('api/*') || $request->ajax()) {
                return response()->json(['message' => $msg, 'error' => $msg, 'errors' => ['file' => [$msg]]], 413);
            }

            return back()->withErrors(['file' => $msg])->with('error', $msg);
        });

        $exceptions->render(function (\Illuminate\Validation\ValidationException $e, Request $request) use ($serverLimitMb) {
            $rawErrors = $e->errors();
            $changed = false;
            $rewritten = [];

            foreach ($rawErrors as $field => $messages) {
                $rewritten[$field] = array_map(static function (string $msg) use (&$changed, $serverLimitMb): string {
                    if (preg_match('/must not be greater than (\d+)\s*kilobytes/i', $msg, $m)) {
                        $changed = true;
                        $mb = round(((int) $m[1]) / 1024, 1);
                        $mbFormatted = rtrim(rtrim((string) $mb, '0'), '.');

                        return "Media should be less than {$mbFormatted} MB.";
                    }
                    if (stripos($msg, 'failed to upload') !== false) {
                        $changed = true;

                        return 'Media should be less than '.$serverLimitMb().' MB.';
                    }

                    return $msg;
                }, $messages);
            }

            if (! $changed) {
                return null;
            }

            $first = collect($rewritten)->flatten()->first() ?? 'Validation failed.';
            if ($request->expectsJson() || $request->is('api/*') || $request->ajax()) {
                return response()->json(['message' => $first, 'error' => $first, 'errors' => $rewritten], 422);
            }

            return back()->withErrors($rewritten)->withInput($request->except(['password', 'password_confirmation', 'current_password']));
        });
    })->create();
