<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\File;

class LogController extends Controller
{
    private function ensureSuperAdmin(Request $request): void
    {
        abort_unless($request->user()?->role === 'administrator', 403, 'Only administrators can access server logs.');
    }

    /**
     * Mask sensitive tokens, secrets, and passwords before rendering or downloading logs.
     */
    private function redactSecrets(string $text): string
    {
        $patterns = [
            '/\b(Bearer\s+)[A-Za-z0-9\-._~+\/]+=*/i' => '$1[REDACTED]',
            '/\b(Authorization\s*:\s*(?:Bearer|Basic|Token)\s+)[^\s"\'\r\n]+/i' => '$1[REDACTED]',
            '/(["\']?(?:password|client_secret|api_secret|api_key|secret_key|access_token|refresh_token|webhook_secret|razorpay_secret|stripe_secret|app_key)["\']?\s*(?:=>|:|=)\s*["\']?)([^"\'\s,\r\n}]+)/i' => '$1[REDACTED]',
            '/\b(sk_(?:live|test)_[A-Za-z0-9]{10,}|rzp_(?:live|test)_[A-Za-z0-9]{8,}|base64:[A-Za-z0-9+\/=]{16,})\b/' => '[REDACTED]',
        ];

        return (string) preg_replace(array_keys($patterns), array_values($patterns), $text);
    }

    /**
     * Resolve a safe log file path inside storage/logs, preventing path traversal.
     */
    private function resolveLogPath(?string $filename): ?string
    {
        if (! $filename) {
            return null;
        }

        $safeName = basename($filename);
        if (! str_ends_with($safeName, '.log')) {
            return null;
        }

        $fullPath = storage_path('logs/' . $safeName);

        return File::exists($fullPath) ? $fullPath : null;
    }

    private function formatBytes(int $bytes): string
    {
        if ($bytes < 1024) {
            return $bytes . ' B';
        }
        if ($bytes < 1048576) {
            return round($bytes / 1024, 1) . ' KB';
        }

        return round($bytes / 1048576, 2) . ' MB';
    }

    public function index(Request $request)
    {
        $this->ensureSuperAdmin($request);

        $logDir = storage_path('logs');
        $rawFiles = File::glob($logDir . '/*.log') ?: [];

        $fileMeta = [];
        foreach ($rawFiles as $path) {
            $name = basename($path);
            $fileMeta[$name] = [
                'name' => $name,
                'size' => File::size($path),
                'size_human' => $this->formatBytes(File::size($path)),
                'modified_at' => Carbon::createFromTimestamp(File::lastModified($path)),
            ];
        }

        $files = array_keys($fileMeta);
        rsort($files);

        $selectedFile = $request->input('file', 'laravel.log');
        if (! in_array($selectedFile, $files, true)) {
            $selectedFile = count($files) > 0 ? $files[0] : null;
        }

        $search = trim((string) $request->input('q', ''));
        $filterLevel = strtoupper((string) $request->input('level', 'ALL'));
        $filterDate = trim((string) $request->input('date', ''));
        $perPage = in_array((int) $request->input('per_page', 50), [25, 50, 100, 200], true)
            ? (int) $request->input('per_page', 50)
            : 50;

        $logs = [];
        $levels = [];
        $levelCounts = [
            'ERROR' => 0,
            'WARNING' => 0,
            'INFO' => 0,
            'DEBUG' => 0,
        ];
        $totalParsed = 0;
        $isTruncated = false;

        if ($selectedFile && ($filePath = $this->resolveLogPath($selectedFile))) {
            $fileSize = File::size($filePath);

            // To prevent memory issues with massive logs, read the last 5MB if > 10MB
            if ($fileSize > 10 * 1024 * 1024) {
                $isTruncated = true;
                $fp = fopen($filePath, 'r');
                fseek($fp, -5 * 1024 * 1024, SEEK_END);
                $content = fread($fp, 5 * 1024 * 1024);
                fclose($fp);
            } else {
                $content = File::get($filePath);
            }

            if ($content) {
                $pattern = '/^\[(\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2})\] (.*?)\.([A-Z]+): (.*?)(?=\n\[\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}\]|\z)/ms';
                preg_match_all($pattern, $content, $matches, PREG_SET_ORDER);

                foreach ($matches as $match) {
                    $totalParsed++;
                    $level = strtoupper($match[3]);

                    if (! in_array($level, $levels, true)) {
                        $levels[] = $level;
                    }

                    if (in_array($level, ['ERROR', 'CRITICAL', 'EMERGENCY', 'ALERT'], true)) {
                        $levelCounts['ERROR']++;
                    } elseif ($level === 'WARNING') {
                        $levelCounts['WARNING']++;
                    } elseif (in_array($level, ['INFO', 'NOTICE'], true)) {
                        $levelCounts['INFO']++;
                    } elseif ($level === 'DEBUG') {
                        $levelCounts['DEBUG']++;
                    }

                    if ($filterLevel !== 'ALL' && $filterLevel !== $level) {
                        continue;
                    }

                    if ($filterDate !== '' && ! str_starts_with($match[1], $filterDate)) {
                        continue;
                    }

                    $messageParts = explode("\n", trim($match[4]), 2);
                    $summary = $this->redactSecrets($messageParts[0]);
                    $stack = $this->redactSecrets($messageParts[1] ?? '');

                    if ($search !== '') {
                        $haystack = $summary . "\n" . $stack;
                        if (stripos($haystack, $search) === false) {
                            continue;
                        }
                    }

                    $logs[] = [
                        'date' => $match[1],
                        'env' => $match[2],
                        'level' => $level,
                        'summary' => $summary,
                        'stack' => $stack,
                    ];
                }
            }
        }

        // Reverse to show newest first
        $logs = array_reverse($logs);

        $page = max(1, (int) $request->input('page', 1));
        $offset = ($page - 1) * $perPage;

        $paginatedLogs = new LengthAwarePaginator(
            array_slice($logs, $offset, $perPage),
            count($logs),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        $selectedMeta = $selectedFile ? ($fileMeta[$selectedFile] ?? null) : null;

        return view('admin.settings.logs', compact(
            'paginatedLogs',
            'files',
            'fileMeta',
            'selectedFile',
            'selectedMeta',
            'levels',
            'levelCounts',
            'totalParsed',
            'isTruncated',
            'perPage'
        ));
    }

    public function download(Request $request)
    {
        $this->ensureSuperAdmin($request);

        $selectedFile = $request->input('file', 'laravel.log');
        $filePath = $this->resolveLogPath($selectedFile);

        if (! $filePath) {
            return redirect()->back()->with('error', 'Log file not found.');
        }

        $safeFileName = basename($filePath);

        return response()->streamDownload(function () use ($filePath) {
            $handle = fopen($filePath, 'r');
            if (! $handle) {
                return;
            }
            while (! feof($handle)) {
                $chunk = fgets($handle);
                if ($chunk !== false) {
                    echo $this->redactSecrets($chunk);
                }
            }
            fclose($handle);
        }, $safeFileName, [
            'Content-Type' => 'text/plain; charset=UTF-8',
        ]);
    }

    public function clear(Request $request)
    {
        $this->ensureSuperAdmin($request);

        $selectedFile = $request->input('file', 'laravel.log');
        $filePath = $this->resolveLogPath($selectedFile);

        if ($filePath) {
            File::put($filePath, '');

            return redirect()->back()->with('success', "Log file {$selectedFile} has been cleared.");
        }

        return redirect()->back()->with('error', 'Log file not found.');
    }

    public function destroy(Request $request)
    {
        $this->ensureSuperAdmin($request);

        $selectedFile = $request->input('file');
        $filePath = $this->resolveLogPath($selectedFile);

        if (! $filePath) {
            return redirect()->back()->with('error', 'Log file not found.');
        }

        File::delete($filePath);

        return redirect()
            ->route('admin.settings.logs')
            ->with('success', "Log file {$selectedFile} has been deleted.");
    }
}
