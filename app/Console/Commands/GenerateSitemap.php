<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Spatie\Sitemap\Sitemap;
use Spatie\Sitemap\SitemapIndex;
use Spatie\Sitemap\Tags\Url;
use App\Models\Blog;
use App\Models\LandingPage;
use App\Models\SourceGameSeller;
use Carbon\Carbon;

class GenerateSitemap extends Command
{
    protected $signature = 'sitemap:generate';
    protected $description = 'Generate XML sitemap index with separate sitemaps for jobs, blogs, forum, and pages';

    public function handle()
    {
        $this->info('🚀 Generating sitemaps...');

        try {
            $baseUrl = config('app.url');

            // Generate individual sitemaps
            $this->generatePagesSitemap();
            $this->generateJobsSitemap();
            $this->generateBlogsSitemap();
            $this->generateForumSitemap();
            $this->generateLandingPagesSitemap();
            $this->generateSourceGameSitemap();
            $this->generateSellerSitemap();

            // Create sitemap index
            $index = SitemapIndex::create()
                ->add($baseUrl . '/sitemap-pages.xml')
                ->add($baseUrl . '/sitemap-jobs.xml')
                ->add($baseUrl . '/sitemap-blogs.xml')
                ->add($baseUrl . '/sitemap-forum.xml')
                ->add($baseUrl . '/sitemap-landing.xml')
                ->add($baseUrl . '/sitemap-source-game.xml')
                ->add($baseUrl . '/sitemap-sellers.xml');

            $index->writeToFile(public_path('sitemap.xml'));

            $this->info("✅ Sitemap index generated at /sitemap.xml");
            return 0;

        } catch (\Exception $e) {
            $this->error('❌ Error: ' . $e->getMessage());
            return 1;
        }
    }

    private function generatePagesSitemap()
    {
        $sitemap = Sitemap::create();

        // Core pages
        $sitemap->add(Url::create('/')->setLastModificationDate(Carbon::now())->setChangeFrequency(Url::CHANGE_FREQUENCY_DAILY)->setPriority(1.0));
        $sitemap->add(Url::create('/viec-lam-game')->setLastModificationDate(Carbon::now())->setChangeFrequency(Url::CHANGE_FREQUENCY_HOURLY)->setPriority(0.9));
        $sitemap->add(Url::create('/blog')->setLastModificationDate(Carbon::now())->setChangeFrequency(Url::CHANGE_FREQUENCY_DAILY)->setPriority(0.9));
        $sitemap->add(Url::create('/forum')->setLastModificationDate(Carbon::now())->setChangeFrequency(Url::CHANGE_FREQUENCY_HOURLY)->setPriority(0.8));
        $sitemap->add(Url::create('/source-game')->setLastModificationDate(Carbon::now())->setChangeFrequency(Url::CHANGE_FREQUENCY_DAILY)->setPriority(0.8));
        $sitemap->add(Url::create('/lien-he')->setLastModificationDate(Carbon::now())->setChangeFrequency(Url::CHANGE_FREQUENCY_MONTHLY)->setPriority(0.5));

        // Legal pages — Lotto Live (Google Play requirement)
        $lottoPolicyDate = Carbon::parse('2026-11-20');
        $sitemap->add(Url::create('/page/chinh-sach-bao-mat-lotto-live')->setLastModificationDate($lottoPolicyDate)->setChangeFrequency(Url::CHANGE_FREQUENCY_YEARLY)->setPriority(0.4));

        // Legal pages — Domino Club (Google Play / App Store requirement)
        $dominoLegalDate = Carbon::parse('2026-11-27');
        $sitemap->add(Url::create('/privacy-policy-domino-club')->setLastModificationDate($dominoLegalDate)->setChangeFrequency(Url::CHANGE_FREQUENCY_YEARLY)->setPriority(0.4));
        $sitemap->add(Url::create('/terms-of-service-domino-club')->setLastModificationDate($dominoLegalDate)->setChangeFrequency(Url::CHANGE_FREQUENCY_YEARLY)->setPriority(0.4));
        $sitemap->add(Url::create('/page/chinh-sach-bao-mat-domino-club')->setLastModificationDate($dominoLegalDate)->setChangeFrequency(Url::CHANGE_FREQUENCY_YEARLY)->setPriority(0.4));
        $sitemap->add(Url::create('/page/dieu-khoan-su-dung-domino-club')->setLastModificationDate($dominoLegalDate)->setChangeFrequency(Url::CHANGE_FREQUENCY_YEARLY)->setPriority(0.4));

        $sitemap->writeToFile(public_path('sitemap-pages.xml'));
        $this->info("✅ Pages sitemap generated");
    }

    private function generateJobsSitemap()
    {
        $sitemap = Sitemap::create();

        // Main listing page
        $sitemap->add(
            Url::create('/viec-lam-game')
                ->setLastModificationDate(Carbon::now())
                ->setChangeFrequency(Url::CHANGE_FREQUENCY_DAILY)
                ->setPriority(0.9)
        );

        // Individual job postings from job_postings table (V2)
        $jobs = \DB::table('job_postings')
            ->where('status', 'active')
            ->whereNull('deleted_at')
            ->select('slug', 'updated_at')
            ->get();

        foreach ($jobs as $job) {
            if (!empty($job->slug)) {
                $sitemap->add(
                    Url::create('/viec-lam/' . rawurlencode($job->slug))
                        ->setLastModificationDate(Carbon::parse($job->updated_at))
                        ->setChangeFrequency(Url::CHANGE_FREQUENCY_WEEKLY)
                        ->setPriority(0.8)
                );
            }
        }

        $sitemap->writeToFile(public_path('sitemap-jobs.xml'));
        $this->info("✅ Jobs sitemap: " . ($jobs->count() + 1) . " URLs");
    }

    private function generateBlogsSitemap()
    {
        $sitemap = Sitemap::create();

        $blogs = Blog::published()->select('slug', 'updated_at')->get();

        foreach ($blogs as $blog) {
            $sitemap->add(
                Url::create('/blog/' . $blog->slug)
                    ->setLastModificationDate(Carbon::parse($blog->updated_at))
                    ->setChangeFrequency(Url::CHANGE_FREQUENCY_WEEKLY)
                    ->setPriority(0.7)
            );
        }

        $sitemap->writeToFile(public_path('sitemap-blogs.xml'));
        $this->info("✅ Blogs sitemap: {$blogs->count()} URLs");
    }

    private function generateForumSitemap()
    {
        $sitemap = Sitemap::create();

        $posts = \DB::table('forum_posts')
            ->where('status', 'published')
            ->select('id', 'slug', 'updated_at')
            ->get();

        foreach ($posts as $post) {
            $slug = $post->slug ?? $post->id;
            $sitemap->add(
                Url::create('/forum/posts/' . $slug)
                    ->setLastModificationDate(Carbon::parse($post->updated_at))
                    ->setChangeFrequency(Url::CHANGE_FREQUENCY_WEEKLY)
                    ->setPriority(0.6)
            );
        }

        $sitemap->writeToFile(public_path('sitemap-forum.xml'));
        $this->info("✅ Forum sitemap: {$posts->count()} URLs");
    }

    private function generateLandingPagesSitemap()
    {
        $sitemap = Sitemap::create();

        // Exclude lottery-related landing pages (SEO Phase 1 cleanup)
        // Keep game-related pages like M7/MLBB
        $excludeSlugs = ['lottolive', 'ung-dung-lotto-live'];

        $pages = LandingPage::where('status', 1)
            ->whereNotIn('slug', $excludeSlugs)
            ->select('slug', 'updated_at')
            ->get();

        foreach ($pages as $page) {
            $sitemap->add(
                Url::create('/p/' . $page->slug)
                    ->setLastModificationDate(Carbon::parse($page->updated_at))
                    ->setChangeFrequency(Url::CHANGE_FREQUENCY_DAILY)
                    ->setPriority(0.8)
            );
        }

        $sitemap->writeToFile(public_path('sitemap-landing.xml'));
        $this->info("✅ Landing pages sitemap: {$pages->count()} URLs (excluded lottery: " . implode(', ', $excludeSlugs) . ")");
    }

    private function generateSourceGameSitemap()
    {
        $sitemap = Sitemap::create();

        $products = \DB::table('products as p')
            ->join('product_flat as pf', function ($join) {
                $join->on('p.id', '=', 'pf.product_id')->where('pf.locale', '=', 'vi');
            })
            ->where('p.type', 'downloadable')
            ->where('pf.status', 1)
            ->where('pf.visible_individually', 1)
            ->select('pf.url_key', 'p.updated_at')
            ->get();

        foreach ($products as $product) {
            if (!empty($product->url_key)) {
                $sitemap->add(
                    Url::create('/source-game/' . rawurlencode($product->url_key))
                        ->setLastModificationDate(Carbon::parse($product->updated_at))
                        ->setChangeFrequency(Url::CHANGE_FREQUENCY_WEEKLY)
                        ->setPriority(0.8)
                );
            }
        }

        $sitemap->writeToFile(public_path('sitemap-source-game.xml'));
        $this->info("✅ Source game sitemap: {$products->count()} URLs");
    }

    private function generateSellerSitemap()
    {
        $sitemap = Sitemap::create();

        $sellers = SourceGameSeller::where('status', 'active')
            ->select('shop_slug', 'updated_at')
            ->get();

        foreach ($sellers as $seller) {
            if (!empty($seller->shop_slug)) {
                $sitemap->add(
                    Url::create('/seller/' . rawurlencode($seller->shop_slug))
                        ->setLastModificationDate(Carbon::parse($seller->updated_at))
                        ->setChangeFrequency(Url::CHANGE_FREQUENCY_WEEKLY)
                        ->setPriority(0.6)
                );
            }
        }

        $sitemap->writeToFile(public_path('sitemap-sellers.xml'));
        $this->info("✅ Sellers sitemap: {$sellers->count()} URLs");
    }
}
