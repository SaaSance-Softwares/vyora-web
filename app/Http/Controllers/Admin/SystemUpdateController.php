<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;

class SystemUpdateController extends Controller
{
    private $backendRepo = 'SaaSance-Softwares/vyora-web';

    private $githubToken = null;

    private function getLatestRelease($repo)
    {
        try {
            $headers = ['Accept' => 'application/vnd.github.v3+json'];
            if ($this->githubToken) {
                $headers['Authorization'] = 'token '.$this->githubToken;
            }

            $response = Http::withHeaders($headers)
                ->get("https://api.github.com/repos/{$repo}/releases?per_page=1");

            if ($response->successful() && !empty($response->json())) {
                $release = $response->json()[0];
                $version = str_replace('v', '', $release['tag_name'] ?? '1.0.0');
                $notes = $release['body'] ?? 'No release notes provided.';

                $downloadUrl = null;
                if (! empty($release['assets'])) {
                    $downloadUrl = $release['assets'][0]['browser_download_url'];
                } else {
                    $downloadUrl = $release['zipball_url'] ?? null;
                }

                return [
                    'version' => $version,
                    'notes' => $notes,
                    'download_url' => $downloadUrl,
                    'is_prerelease' => $release['prerelease'] ?? false,
                ];
            }
        } catch (\Exception $e) {
            Log::error("GitHub Update Check Failed for {$repo}: ".$e->getMessage());
        }

        return null;
    }

    private function ensureSuperAdmin(Request $request): void
    {
        abort_unless($request->user()?->role === 'administrator', 403, 'Only administrators can perform system updates.');
    }

    private function validateDownloadUrl(string $downloadUrl): void
    {
        $parsed = parse_url($downloadUrl);
        if (! is_array($parsed)) {
            throw new \Exception('Invalid update URL.');
        }

        if (($parsed['scheme'] ?? '') !== 'https') {
            throw new \Exception('Invalid update source scheme. Only HTTPS release URLs are allowed.');
        }

        if (isset($parsed['user']) || isset($parsed['pass'])) {
            throw new \Exception('Update URL must not contain credentials.');
        }

        if (isset($parsed['port']) && (int) $parsed['port'] !== 443) {
            throw new \Exception('Invalid update source port.');
        }

        $host = strtolower((string) ($parsed['host'] ?? ''));
        $allowedHosts = ['github.com', 'api.github.com', 'objects.githubusercontent.com', 'codeload.github.com'];
        if (! in_array($host, $allowedHosts, true)) {
            throw new \Exception('Invalid update source host. Only official GitHub HTTPS release URLs are allowed.');
        }

        // Scope repo-bearing GitHub hosts to the official backend repository
        if (in_array($host, ['github.com', 'api.github.com', 'codeload.github.com'], true)) {
            $path = strtolower((string) ($parsed['path'] ?? ''));
            if (! str_contains($path, strtolower($this->backendRepo))) {
                throw new \Exception('Invalid update repository. Only official Vyora release packages are allowed.');
            }
        }
    }

    public function index(Request $request)
    {
        $this->ensureSuperAdmin($request);

        $backendCurrent = config('app.version', '1.0.0');

        $backendRelease = $this->getLatestRelease($this->backendRepo);
        $maintenanceMode = file_exists(storage_path('framework/down'));

        return view('admin.system.update', compact(
            'backendCurrent',
            'backendRelease',
            'maintenanceMode'
        ));
    }

    public function update(Request $request)
    {
        $this->ensureSuperAdmin($request);

        $request->strictValidate([
            'download_url' => 'required|string|url|max:2048',
            'type' => 'required|string|max:255|in:backend',
        ]);

        try {
            $type = $request->type;
            $downloadUrl = $request->download_url;

            $this->validateDownloadUrl($downloadUrl);

            $tempZipPath = storage_path('app/temp_update_'.$type.'.zip');

            // 1. Download the Zip File
            $headers = [];
            if ($this->githubToken) {
                $headers['Authorization'] = 'token '.$this->githubToken;
                $headers['Accept'] = 'application/octet-stream';
            }

            $response = Http::withHeaders($headers)
                ->timeout(60)
                ->withOptions([
                    'sink' => $tempZipPath,
                    'allow_redirects' => [
                        'max' => 5,
                        'strict' => true,
                        'on_redirect' => function ($req, $res, $uri) {
                            $this->validateDownloadUrl((string) $uri);
                        },
                    ],
                ])
                ->get($downloadUrl);

            if (! $response->successful()) {
                throw new \Exception('Failed to download the update package from GitHub.');
            }

            // 2. Extract the Zip File
            $zip = new \ZipArchive;
            if ($zip->open($tempZipPath) === true) {
                for ($i = 0; $i < $zip->numFiles; $i++) {
                    $entryName = (string) $zip->getNameIndex($i);
                    if (str_contains($entryName, '..') || str_starts_with($entryName, '/') || str_starts_with($entryName, '\\')) {
                        $zip->close();
                        File::delete($tempZipPath);
                        throw new \Exception('Unsafe archive entry detected.');
                    }
                }

                $tempExtractDir = storage_path('app/temp_extract_'.time());
                $zip->extractTo($tempExtractDir);
                $zip->close();

                // Find the actual contents (Handle GitHub's wrapper folder)
                $directories = File::directories($tempExtractDir);
                $sourceDir = $tempExtractDir;

                if (count($directories) === 1 && count(File::files($tempExtractDir)) === 0) {
                    // It's a GitHub zipball with a wrapper folder
                    $sourceDir = $directories[0];
                }

                // Move contents of $sourceDir to base_path()
                File::copyDirectory($sourceDir, base_path());

                // Cleanup
                File::deleteDirectory($tempExtractDir);

                // 1. Clear old cache so new configs/classes are recognized
                Artisan::call('optimize:clear');

                // 2. Clear PHP OPcache if active so newly extracted files are immediately compiled by PHP-FPM
                if (function_exists('opcache_reset')) {
                    @opcache_reset();
                }

                // 3. Clear PHP stat cache
                clearstatcache(true);
                
                // 4. Run database migrations safely
                Artisan::call('migrate', ['--force' => true]);
                
                // Note: We intentionally avoid calling 'optimize' here because Artisan::call('route:cache')
                // would cache the in-memory route collection loaded before files were extracted.
                // Keeping cache cleared ensures the next request loads newly extracted routes.
                
                $message = 'System updated successfully. Cache cleared and migrations run!';

                File::delete($tempZipPath);

                $updateUrl = Route::has('admin.settings.update.index') 
                    ? route('admin.settings.update.index') 
                    : url('/' . config('app.admin_path', 'admin') . '/settings/update');

                return redirect($updateUrl)->with('success', $message);
            } else {
                throw new \Exception('Could not extract the update package.');
            }

        } catch (\Exception $e) {
            Log::error('Update Application Failed: '.$e->getMessage());

            return redirect()->back()->with('error', 'Update failed: '.$e->getMessage());
        }
    }

    public function toggleMaintenance(Request $request)
    {
        $this->ensureSuperAdmin($request);

        try {
            if (file_exists(storage_path('framework/down'))) {
                Artisan::call('up');

                return redirect()->back()->with('success', 'Maintenance mode disabled. The application is now live.');
            } else {
                Artisan::call('down', [
                    '--secret' => 'vyora-update',
                ]);

                return redirect()->back()->with('success', 'Maintenance mode enabled. Only users with the bypass token can access the site.');
            }
        } catch (\Exception $e) {
            Log::error('Maintenance Toggle Failed: '.$e->getMessage());

            return redirect()->back()->with('error', 'Failed to toggle maintenance mode: '.$e->getMessage());
        }
    }
}
