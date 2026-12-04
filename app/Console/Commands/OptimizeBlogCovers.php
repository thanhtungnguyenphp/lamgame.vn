<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * T-111: blog cover images uploaded as large PNG/JPG (2-3.5 MB) made /blog slow (LCP). This writes a resized
 * WebP next to the original and points blogs.src to it. The original file is kept, so links inside articles
 * keep working and the change can be reverted (the old src is printed and logged).
 *
 *   php artisan images:optimize-blog-covers --dry-run
 *   php artisan images:optimize-blog-covers --max-width=1600 --quality=82 --min-kb=300
 */
class OptimizeBlogCovers extends Command
{
    protected $signature = 'images:optimize-blog-covers
        {--max-width=1600} {--quality=82} {--min-kb=300 : Only covers larger than this} {--dry-run}';

    protected $description = 'Convert large blog cover images to resized WebP (T-111)';

    public function handle(): int
    {
        if (! function_exists('imagewebp')) {
            $this->error('GD WebP support is missing.');

            return self::FAILURE;
        }

        $maxWidth = max(320, (int) $this->option('max-width'));
        $quality = min(95, max(50, (int) $this->option('quality')));
        $minBytes = max(0, (int) $this->option('min-kb')) * 1024;
        $rows = [];
        $saved = 0;

        foreach (DB::table('blogs')->whereNull('deleted_at')->whereNotNull('src')->orderBy('id')->get(['id', 'src']) as $blog) {
            $rel = ltrim((string) $blog->src, '/');
            if (str_starts_with($rel, 'storage/')) {
                $rel = substr($rel, 8);
            }
            $file = storage_path('app/public/'.$rel);
            $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
            if (! is_file($file) || $ext === 'webp' || ! in_array($ext, ['png', 'jpg', 'jpeg'], true) || filesize($file) <= $minBytes) {
                continue;
            }

            $before = filesize($file);
            $targetRel = preg_replace('/\.(png|jpe?g)$/i', '.webp', $rel);
            $target = storage_path('app/public/'.$targetRel);

            if ($this->option('dry-run')) {
                $rows[] = [$blog->id, $rel, round($before / 1024).' KB', '(dry-run)', ''];
                continue;
            }

            $img = $ext === 'png' ? @imagecreatefrompng($file) : @imagecreatefromjpeg($file);
            if (! $img) {
                $rows[] = [$blog->id, $rel, round($before / 1024).' KB', 'cannot read', ''];
                continue;
            }

            [$w, $h] = [imagesx($img), imagesy($img)];
            if ($w > $maxWidth) {
                $resized = imagescale($img, $maxWidth, (int) round($h * $maxWidth / $w), IMG_BICUBIC);
                imagedestroy($img);
                $img = $resized;
            }
            imagepalettetotruecolor($img);
            imagealphablending($img, true);
            imagesavealpha($img, true);

            if (! imagewebp($img, $target, $quality)) {
                imagedestroy($img);
                $rows[] = [$blog->id, $rel, round($before / 1024).' KB', 'write failed', ''];
                continue;
            }
            imagedestroy($img);
            @chmod($target, 0664);

            $after = filesize($target);
            DB::table('blogs')->where('id', $blog->id)->update(['src' => $targetRel]);
            $saved += $before - $after;
            $rows[] = [$blog->id, $rel, round($before / 1024).' KB', $targetRel, round($after / 1024).' KB'];
            \Illuminate\Support\Facades\Log::info('blog cover optimized', ['blog' => $blog->id, 'old_src' => $blog->src, 'new_src' => $targetRel, 'bytes' => [$before, $after]]);
        }

        $this->table(['blog', 'ảnh gốc (giữ lại)', 'trước', 'webp mới', 'sau'], $rows);
        $this->info(count($rows).' cover(s); saved '.round($saved / 1048576, 1).' MB.');

        return self::SUCCESS;
    }
}
