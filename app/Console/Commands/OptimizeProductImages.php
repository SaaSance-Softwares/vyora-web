<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Intervention\Image\Laravel\Facades\Image;

class OptimizeProductImages extends Command
{
    protected $signature = 'images:optimize-products
                            {--width=900 : Maximum image width in pixels}
                            {--quality=80 : WebP encoding quality (1-100)}
                            {--dry-run : Report images that would be resized without modifying files}';

    protected $description = 'Resize existing product images in public/uploads/products to max width and re-encode as WebP.';

    public function handle(): int
    {
        $baseDir = public_path('uploads/products');
        if (! File::isDirectory($baseDir)) {
            $this->warn("Directory not found: {$baseDir}");

            return self::SUCCESS;
        }

        $maxWidth = max(100, (int) $this->option('width'));
        $quality = max(1, min(100, (int) $this->option('quality')));
        $dryRun = (bool) $this->option('dry-run');

        $files = File::allFiles($baseDir);
        $scanned = 0;
        $optimized = 0;
        $skipped = 0;
        $failed = 0;
        $bytesSaved = 0;

        foreach ($files as $file) {
            $ext = strtolower($file->getExtension());
            if (! in_array($ext, ['webp', 'jpg', 'jpeg', 'png'], true)) {
                continue;
            }

            $scanned++;
            $path = $file->getRealPath();
            $beforeBytes = $file->getSize();

            try {
                $img = Image::read($path);
                $width = $img->width();

                if ($width <= $maxWidth && $ext === 'webp') {
                    $skipped++;
                    continue;
                }

                if ($dryRun) {
                    $this->line("[DRY RUN] Would resize {$file->getRelativePathname()} ({$width}px -> <= {$maxWidth}px)");
                    $optimized++;
                    continue;
                }

                $img->scaleDown(width: $maxWidth);
                $encoded = $img->toWebp($quality);
                $encoded->save($path);

                clearstatcache(true, $path);
                $afterBytes = filesize($path) ?: $beforeBytes;
                $diff = max(0, $beforeBytes - $afterBytes);
                $bytesSaved += $diff;
                $optimized++;
            } catch (\Throwable $e) {
                $failed++;
                $this->error("Failed {$file->getRelativePathname()}: {$e->getMessage()}");
            }
        }

        $savedKb = round($bytesSaved / 1024, 1);
        $mode = $dryRun ? ' (DRY RUN)' : '';
        $this->info("Done{$mode}: scanned={$scanned}, optimized={$optimized}, skipped={$skipped}, failed={$failed}, saved={$savedKb} KB");

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }
}
