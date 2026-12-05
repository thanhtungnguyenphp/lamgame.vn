<?php

use App\Http\Controllers\HomeController;
use App\Http\Controllers\LamGamePageController;
use App\Http\Controllers\ForumController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\UserProfileController;
use Illuminate\Support\Facades\Route;

// Homepage route - using V2 design (shop.home.index alias needed by Bagisto)
Route::get('/', [HomeController::class, 'indexV2'])->name('shop.home.index');

// Language switcher: set locale vào session rồi redirect về trang trước (URL sạch, không cộng dồn ?locale=)
Route::get('lang/{code}', function (string $code) {
    $allowed = \Webkul\Core\Models\Channel::where('code', core()->getCurrentChannelCode())
        ->first()?->locales->pluck('code')->toArray() ?? ['vi', 'en', 'de'];

    if (in_array($code, $allowed, true)) {
        session()->put('locale', $code);
    }

    // Quay lại trang trước, loại bỏ ?locale= nếu có trong URL cũ
    $back = url()->previous();
    $back = preg_replace('/([?&])locale=[^&]*(&|$)/', '$1', $back);
    $back = rtrim(preg_replace('/[?&]$/', '', $back), '?&') ?: url('/');

    return redirect($back);
})->name('lamgame.set-locale')->where('code', '[a-z]{2}');

// Checkout routes (override Bagisto)
Route::get('checkout/cart', fn() => view('checkout.cart'))->name('shop.checkout.cart.index');
Route::get('checkout/onepage', fn() => view('checkout.onepage'))->name('shop.checkout.onepage.index');
Route::get('checkout/onepage/success', [\Webkul\Shop\Http\Controllers\OnepageController::class, 'success'])->name('shop.checkout.onepage.success');

// Source Game routes
Route::get('source-game', [LamGamePageController::class, 'sourceGame'])->name('lamgame.source-game');
Route::get('source-game/{slug}', [LamGamePageController::class, 'sourceGameDetail'])->name('lamgame.source-game.detail');
Route::get('source-game/{slug}/demo', [App\Http\Controllers\DemoController::class, 'show'])->name('source-game.demo');

// Source Game review submit (web session + CSRF, guard customer)
Route::post('source-game/{productId}/reviews', [App\Http\Controllers\Api\SourceGameReviewController::class, 'storeWeb'])
    ->name('lamgame.source-game.review.store')
    ->middleware('throttle:5,1')
    ->where('productId', '[0-9]+');

// Seller public profile
// Loại trừ các path reserved của khu vực seller (register, pending, dashboard, ...)
// để không "nuốt" mất các route đó (vd GET /seller/register bị match nhầm -> 404).
Route::get('seller/{slug}', [App\Http\Controllers\SellerProfileController::class, 'show'])
    ->where('slug', '^(?!register$|pending$|dashboard$|analytics$|products|orders|earnings|withdrawals).+')
    ->name('seller.profile');

// Collections
Route::middleware('customer')->prefix('collections')->name('collections.')->group(function () {
    Route::get('/', [App\Http\Controllers\CollectionController::class, 'index'])->name('index');
    Route::post('/', [App\Http\Controllers\CollectionController::class, 'store'])->name('store');
    Route::post('{id}/items', [App\Http\Controllers\CollectionController::class, 'addItem'])->name('add-item');
    Route::delete('{id}/items/{productId}', [App\Http\Controllers\CollectionController::class, 'removeItem'])->name('remove-item');
    Route::delete('{id}', [App\Http\Controllers\CollectionController::class, 'destroy'])->name('destroy');
});
Route::get('collection/{slug}', [App\Http\Controllers\CollectionController::class, 'show'])->name('collections.show');

// Contact routes
// AI Tools / Subscription
Route::get('ai-tools', [LamGamePageController::class, 'aiTools'])->name('lamgame.ai-tools');
Route::post('ai-tools/subscribe', [LamGamePageController::class, 'aiSubscribe'])->name('lamgame.ai-subscribe.store')->middleware('customer');
Route::get('ai-tools/dashboard', [LamGamePageController::class, 'aiToolsDashboard'])->name('lamgame.ai-tools-dashboard'); // T-017: 301 to /ai
Route::get('ai', [LamGamePageController::class, 'aiChat'])->name('lamgame.ai-chat');

Route::get('lien-he', [LamGamePageController::class, 'lienHe'])->name('lamgame.lien-he');
Route::post('lien-he', [LamGamePageController::class, 'submitContact'])->name('lamgame.lien-he.submit');
Route::get('thue-team-dev', [LamGamePageController::class, 'hireTeam'])->name('lamgame.thue-team-dev');

// English pages for international clients
Route::get('hire', [LamGamePageController::class, 'hire'])->name('lamgame.hire');
Route::get('portfolio', [LamGamePageController::class, 'portfolio'])->name('lamgame.portfolio');
Route::get('team', [LamGamePageController::class, 'team'])->name('lamgame.team');

// ============================================================================
// SPRINT 2 E-E-A-T Routes
// ============================================================================

// Author pages (E-E-A-T)
Route::get('tac-gia', [App\Http\Controllers\AuthorController::class, 'index'])->name('authors.index');
Route::get('tac-gia/{slug}', [App\Http\Controllers\AuthorController::class, 'show'])->name('authors.show');

// Policy pages (E-E-A-T)
Route::get('chinh-sach-bien-tap', fn() => view('lamgame.pages.chinh-sach-bien-tap'))->name('lamgame.chinh-sach-bien-tap');
Route::get('chinh-sach-chinh-sua', fn() => view('lamgame.pages.chinh-sach-chinh-sua'))->name('lamgame.chinh-sach-chinh-sua');

// Legal pages (Trust & Compliance)
Route::get('chinh-sach-bao-mat', fn() => view('lamgame.pages.legal.privacy'))->name('legal.privacy');
Route::get('dieu-khoan-su-dung', fn() => view('lamgame.pages.legal.terms'))->name('legal.terms');
Route::get('chinh-sach-hoan-tien', fn() => view('lamgame.pages.legal.refund'))->name('legal.refund');
Route::get('dieu-khoan-marketplace', fn() => view('lamgame.pages.legal.marketplace'))->name('legal.marketplace');
Route::get('dieu-khoan-ai', fn() => view('lamgame.pages.legal.ai-terms'))->name('legal.ai-terms');

// Lotto Live app — Privacy Policy & Account Deletion (Google Play requirement)
Route::get('page/chinh-sach-bao-mat-lotto-live', fn() => view('lamgame.pages.legal.lotto-privacy'))->name('legal.lotto-privacy');

// Domino Club app — Privacy Policy & Terms of Service (Google Play / App Store requirement)
Route::get('privacy-policy-domino-club', fn() => view('lamgame.pages.legal.domino-privacy'))->name('legal.domino-privacy');
Route::get('terms-of-service-domino-club', fn() => view('lamgame.pages.legal.domino-terms'))->name('legal.domino-terms');
// Alias paths for app store deep-link convenience
Route::get('page/chinh-sach-bao-mat-domino-club', fn() => view('lamgame.pages.legal.domino-privacy'))->name('legal.domino-privacy-vi');
Route::get('page/dieu-khoan-su-dung-domino-club', fn() => view('lamgame.pages.legal.domino-terms'))->name('legal.domino-terms-vi');

// ============================================================================
// PILLAR PAGES — Topic Clusters
// ============================================================================
Route::prefix('learn')->name('learn.')->group(function () {
    Route::get('/', fn() => view('lamgame.pages.learn.index'))->name('index');
    Route::get('unity', [App\Http\Controllers\PillarController::class, 'unity'])->name('unity');
    Route::get('godot', [App\Http\Controllers\PillarController::class, 'godot'])->name('godot');
    Route::get('ai-game-dev', [App\Http\Controllers\PillarController::class, 'aiGameDev'])->name('ai-game-dev');
    Route::get('career', [App\Http\Controllers\PillarController::class, 'career'])->name('career');
});

// ============================================================================
// PHASE 1 SEO CLEANUP — Sport/Lottery Web Routes DISABLED
// API routes vẫn hoạt động bình thường cho app khác
// Data trong database vẫn được giữ nguyên
// ============================================================================

// Sport Web Views — DISABLED (SEO cleanup, serve 410 Gone)
// Route::prefix('the-thao')->group(function () {
//     Route::get('/', [App\Http\Controllers\SportWebController::class, 'index'])->name('sport.index');
//     Route::get('lich-thi-dau', [App\Http\Controllers\SportWebController::class, 'fixtures'])->name('sport.fixtures');
//     Route::get('bang-xep-hang/{league}', [App\Http\Controllers\SportWebController::class, 'standings'])->name('sport.standings');
//     Route::get('tran-dau/{id}', [App\Http\Controllers\SportWebController::class, 'match'])->name('sport.match');
//     Route::get('doi-bong/{slug}', [App\Http\Controllers\SportWebController::class, 'team'])->name('sport.team');
//     Route::get('tin-tuc', [App\Http\Controllers\SportWebController::class, 'articles'])->name('sport.articles');
//     Route::get('tin-tuc/{id}', [App\Http\Controllers\SportWebController::class, 'article'])->name('sport.article');
// });

// 410 Gone for Sport URLs
Route::prefix('the-thao')->group(function () {
    Route::any('{any?}', fn() => abort(410, 'Nội dung đã được gỡ bỏ'))
        ->where('any', '.*')
        ->name('sport.gone');
});

// Lottery / Xổ số Web Views — DISABLED (SEO cleanup, serve 410 Gone)
// Route::prefix('xo-so')->group(function () {
//     Route::get('/', [App\Http\Controllers\LotteryWebController::class, 'index'])->name('lottery.index');
//     Route::get('mien-bac', [App\Http\Controllers\LotteryWebController::class, 'mienBac'])->name('lottery.mien-bac');
//     Route::get('mien-trung', [App\Http\Controllers\LotteryWebController::class, 'mienTrung'])->name('lottery.mien-trung');
//     Route::get('mien-nam', [App\Http\Controllers\LotteryWebController::class, 'mienNam'])->name('lottery.mien-nam');
//     Route::get('vietlott', [App\Http\Controllers\LotteryWebController::class, 'vietlott'])->name('lottery.vietlott');
//     Route::get('vietlott/keno', [App\Http\Controllers\LotteryWebController::class, 'kenoResult'])->name('lottery.keno');
//     Route::get('vietlott/power-655', [App\Http\Controllers\LotteryWebController::class, 'power655'])->name('lottery.power655');
//     Route::get('vietlott/mega-645', [App\Http\Controllers\LotteryWebController::class, 'mega645'])->name('lottery.mega645');
//     Route::get('thong-ke', [App\Http\Controllers\LotteryWebController::class, 'statistics'])->name('lottery.statistics');
//     Route::get('do-so', [App\Http\Controllers\LotteryWebController::class, 'check'])->name('lottery.check');
//     Route::get('lich-quay', [App\Http\Controllers\LotteryWebController::class, 'schedule'])->name('lottery.schedule');
//     Route::get('dai/{code}', [App\Http\Controllers\LotteryWebController::class, 'province'])->name('lottery.province');
// });

// 410 Gone for Lottery URLs  
Route::prefix('xo-so')->group(function () {
    Route::any('{any?}', fn() => abort(410, 'Nội dung đã được gỡ bỏ'))
        ->where('any', '.*')
        ->name('lottery.gone');
});

// Blog routes
Route::get('blog', [LamGamePageController::class, 'blog'])->name('lamgame.blog');
Route::get('blog/{slug}', [LamGamePageController::class, 'blogShow'])->name('blog.show');

// Landing Page routes
Route::get('p/{slug}', [\App\Http\Controllers\LandingPageController::class, 'show'])->name('landing-page.show');

// LottoLive — DISABLED (SEO cleanup)
// Route::get('lottolive', [\App\Http\Controllers\LandingPageController::class, 'show'])->defaults('slug', 'lottolive')->name('landing-page.lottolive');
Route::get('lottolive', fn() => abort(410, 'Nội dung đã được gỡ bỏ'))->name('landing-page.lottolive');

// World Cup 2026 — DISABLED (SEO cleanup - cần rewrite về game angle trước khi bật lại)
// Route::get('world-cup-2026', [\App\Http\Controllers\WorldCup2026Controller::class, 'show'])->name('world-cup-2026');
Route::get('world-cup-2026', fn() => abort(410, 'Nội dung đã được gỡ bỏ'))->name('world-cup-2026');

// Mini Games
Route::get('choi-game', [\App\Http\Controllers\MiniGameController::class, 'index'])->name('mini-game.index');
Route::get('choi-game/{slug}', [\App\Http\Controllers\MiniGameController::class, 'show'])->name('mini-game.show');

// M7 Mini Game
Route::post('m7/predict', [\App\Http\Controllers\M7PredictionController::class, 'store'])->name('m7.predict');
Route::get('m7/leaderboard', [\App\Http\Controllers\M7PredictionController::class, 'leaderboard'])->name('m7.leaderboard');

// Seller routes
Route::prefix('seller')->name('seller.')->middleware('theme')->group(function () {
    Route::get('register', [App\Http\Controllers\SellerController::class, 'showRegisterForm'])->name('register');
    Route::post('register', [App\Http\Controllers\SellerController::class, 'register'])->name('register.submit');
    Route::get('pending', [App\Http\Controllers\SellerController::class, 'pending'])->name('pending');
    
    Route::middleware('seller')->group(function () {
        Route::get('dashboard', [App\Http\Controllers\SellerController::class, 'dashboard'])->name('dashboard');
        Route::get('analytics', [App\Http\Controllers\SellerController::class, 'analytics'])->name('analytics');
        
        // Products
        Route::resource('products', App\Http\Controllers\SellerProductController::class);

        // Product Versions
        Route::get('products/{product}/versions', [App\Http\Controllers\SellerVersionController::class, 'index'])->name('products.versions');
        Route::post('products/{product}/versions', [App\Http\Controllers\SellerVersionController::class, 'store'])->name('products.versions.store');
        
        // Orders
        Route::get('orders', [App\Http\Controllers\SellerController::class, 'orders'])->name('orders.index');
        Route::get('orders/{id}', [App\Http\Controllers\SellerController::class, 'orderShow'])->name('orders.show');
        
        // Earnings
        Route::get('earnings', [App\Http\Controllers\SellerEarningController::class, 'index'])->name('earnings.index');
        
        // Withdrawals
        Route::get('withdrawals', [App\Http\Controllers\SellerWithdrawalController::class, 'index'])->name('withdrawals.index');
        Route::get('withdrawals/create', [App\Http\Controllers\SellerWithdrawalController::class, 'create'])->name('withdrawals.create');
    });
});

// Download version source — accessible to product owner (seller) OR buyer who purchased.
// Controller tự kiểm tra quyền; chỉ cần đăng nhập customer.
Route::middleware('theme')->group(function () {
    Route::get('seller/products/{product}/versions/{version}/download', [App\Http\Controllers\SellerVersionController::class, 'download'])
        ->name('seller.products.versions.download');
});

// Admin Seller Management routes
Route::prefix('admin')->middleware('admin')->name('admin.')->group(function () {
    Route::prefix('sellers')->name('sellers.')->group(function () {
        Route::get('/', [App\Http\Controllers\Admin\AdminSellerController::class, 'index'])->name('index');
        Route::get('pending', [App\Http\Controllers\Admin\AdminSellerController::class, 'pending'])->name('pending');
        Route::get('{id}', [App\Http\Controllers\Admin\AdminSellerController::class, 'show'])->name('show');
        Route::post('{id}/approve', [App\Http\Controllers\Admin\AdminSellerController::class, 'approve'])->name('approve');
        Route::post('{id}/reject', [App\Http\Controllers\Admin\AdminSellerController::class, 'reject'])->name('reject');
        Route::post('{id}/suspend', [App\Http\Controllers\Admin\AdminSellerController::class, 'suspend'])->name('suspend');
        Route::post('{id}/activate', [App\Http\Controllers\Admin\AdminSellerController::class, 'activate'])->name('activate');
    });

    Route::prefix('products')->name('products.')->group(function () {
        Route::get('sellers', [App\Http\Controllers\Admin\AdminProductController::class, 'sellers'])->name('sellers');
        Route::get('pending', [App\Http\Controllers\Admin\AdminProductController::class, 'pending'])->name('pending');
        Route::get('{id}/review', [App\Http\Controllers\Admin\AdminProductController::class, 'review'])->name('review');
        Route::post('{id}/approve', [App\Http\Controllers\Admin\AdminProductController::class, 'approve'])->name('approve');
        Route::post('{id}/reject', [App\Http\Controllers\Admin\AdminProductController::class, 'reject'])->name('reject');
    });

    Route::prefix('reviews')->name('reviews.')->group(function () {
        Route::get('/', [App\Http\Controllers\Admin\ReviewController::class, 'index'])->name('index');
        Route::post('{id}/status', [App\Http\Controllers\Admin\ReviewController::class, 'updateStatus'])->name('update-status');
        Route::post('bulk', [App\Http\Controllers\Admin\ReviewController::class, 'bulkAction'])->name('bulk');
    });

    Route::prefix('hire-requests')->name('hire-requests.')->group(function () {
        Route::get('/', [App\Http\Controllers\Admin\HireRequestController::class, 'index'])->name('index');
        Route::post('{id}/status', [App\Http\Controllers\Admin\HireRequestController::class, 'updateStatus'])->name('update-status');
    });
});


// Company logo route
Route::get('storage/company-logos/{filename}', [App\Http\Controllers\LogoController::class, 'show'])
    ->where('filename', '[A-Za-z0-9\-_\.]+')
    ->name('company.logo');

// Job routes
Route::get('viec-lam-game', [LamGamePageController::class, 'jobs'])->name('lamgame.viec-lam-game');
Route::get('viec-lam/{slug}', [LamGamePageController::class, 'jobDetail'])->name('lamgame.job.detail');
Route::get('my-applications', [LamGamePageController::class, 'myApplications'])->name('lamgame.my-applications')->middleware('customer');
Route::get('my-licenses', [App\Http\Controllers\MyLicenseController::class, 'index'])->name('lamgame.my-licenses')->middleware('customer');
Route::get('saved-jobs', [LamGamePageController::class, 'savedJobs'])->name('lamgame.saved-jobs')->middleware('customer');
Route::get('company/{slug}', [LamGamePageController::class, 'companyProfile'])->name('lamgame.company.profile');

// Job API (web, AJAX)
Route::middleware('customer')->prefix('job')->group(function () {
    Route::post('{id}/save', [LamGamePageController::class, 'toggleSaveJob'])->name('lamgame.job.save')->where('id', '[0-9]+');
    Route::post('alerts', [LamGamePageController::class, 'storeJobAlert'])->name('lamgame.job.alert.store');
    Route::delete('alerts/{id}', [LamGamePageController::class, 'deleteJobAlert'])->name('lamgame.job.alert.delete')->where('id', '[0-9]+');
});

// Employer Dashboard routes
Route::prefix('employer')->name('employer.')->middleware('customer')->group(function () {
    Route::get('register', [\App\Http\Controllers\EmployerController::class, 'showRegister'])->name('register');
    Route::post('register', [\App\Http\Controllers\EmployerController::class, 'register'])->name('register.submit');

    // Employer-only routes (must have is_employer=true)
    Route::middleware('employer')->group(function () {
        Route::get('dashboard', [\App\Http\Controllers\EmployerController::class, 'dashboard'])->name('dashboard');
        Route::get('jobs', [\App\Http\Controllers\EmployerController::class, 'jobs'])->name('jobs');
        Route::get('jobs/create', [\App\Http\Controllers\EmployerController::class, 'createJob'])->name('jobs.create');
        Route::post('jobs', [\App\Http\Controllers\EmployerController::class, 'storeJob'])->name('jobs.store');
        Route::get('jobs/{id}/edit', [\App\Http\Controllers\EmployerController::class, 'editJob'])->name('jobs.edit')->where('id', '[0-9]+');
        Route::put('jobs/{id}', [\App\Http\Controllers\EmployerController::class, 'updateJob'])->name('jobs.update')->where('id', '[0-9]+');
        Route::post('jobs/{id}/toggle-publish', [\App\Http\Controllers\EmployerController::class, 'togglePublish'])->name('jobs.toggle-publish')->where('id', '[0-9]+');
        Route::get('jobs/{id}/applications', [\App\Http\Controllers\EmployerController::class, 'applications'])->name('jobs.applications')->where('id', '[0-9]+');
        Route::patch('applications/{id}/status', [\App\Http\Controllers\EmployerController::class, 'updateApplicationStatus'])->name('applications.status')->where('id', '[0-9]+');

        // Messaging
        Route::post('applications/{id}/message', [\App\Http\Controllers\EmployerController::class, 'sendMessage'])->name('applications.message')->where('id', '[0-9]+');

        // Interview scheduling
        Route::post('applications/{id}/interview', [\App\Http\Controllers\EmployerController::class, 'scheduleInterview'])->name('applications.interview')->where('id', '[0-9]+');
        Route::get('interviews/{id}/ics', [\App\Http\Controllers\EmployerController::class, 'downloadIcs'])->name('interviews.ics')->where('id', '[0-9]+');
    });
});

// Forum routes
Route::prefix('forum')->name('forum.')->group(function () {
    // Main forum pages (public)
    Route::get('/', [ForumController::class, 'index'])->name('index');
    Route::get('/search', [ForumController::class, 'search'])->name('search');
    Route::get('/trending', [ForumController::class, 'trending'])->name('trending');
    Route::get('/leaderboard', [ForumController::class, 'leaderboard'])->name('leaderboard');
    Route::get('/posts/{post}', [ForumController::class, 'show'])->name('posts.show');

    // Categories and tags (public)
    Route::get('/category/{category}', [ForumController::class, 'category'])->name('category');
    Route::get('/tag/{tag}', [ForumController::class, 'tag'])->name('tag');

    // Reactions (public, rate limited by IP)
    Route::post('/react', [ForumController::class, 'react'])->name('react');

    // Protected routes with rate limiting & honeypot
    Route::middleware(['customer', 'forum.honeypot'])->group(function () {
        // Post management
        Route::get('/create', [ForumController::class, 'create'])->name('posts.create');
        Route::post('/posts', [ForumController::class, 'store'])->middleware('forum.rate:posts')->name('posts.store');
        Route::get('/posts/{post}/edit', [ForumController::class, 'edit'])->name('posts.edit');
        Route::put('/posts/{post}', [ForumController::class, 'update'])->middleware('forum.rate:posts')->name('posts.update');
        Route::delete('/posts/{post}', [ForumController::class, 'destroy'])->name('posts.destroy');

        // Comments
        Route::post('/posts/{post}/comments', [ForumController::class, 'storeComment'])->middleware('forum.rate:comments')->name('comments.store');

        // Bookmark
        Route::post('/posts/{post}/bookmark', [ForumController::class, 'bookmark'])->name('posts.bookmark');
        Route::get('/bookmarks', [ForumController::class, 'bookmarks'])->name('bookmarks');

        // Pin best answer
        Route::post('/posts/{post}/pin-answer', [ForumController::class, 'pinBestAnswer'])->name('posts.pin_answer');

        // Notifications
        Route::get('/notifications', [ForumController::class, 'notifications'])->name('notifications');
        Route::get('/notifications/count', [ForumController::class, 'notificationCount'])->name('notifications.count');
        Route::post('/notifications/read', [ForumController::class, 'markNotificationRead'])->name('notifications.read');
        Route::get('/messages', [ForumController::class, 'messages'])->name('messages');

        // Voting (AJAX)
        Route::post('/vote', [ForumController::class, 'vote'])->middleware('forum.rate:votes')->name('vote');

        // Reporting
        Route::post('/report', [ForumController::class, 'report'])->middleware('forum.rate:reports')->name('report');
    });
});

// Admin forum routes - handled by packages/Webkul/Admin/src/Routes/forum-routes.php

// User Profile routes
Route::prefix('profile')->name('forum.profile.')->group(function () {
    Route::get('/{user}', [UserProfileController::class, 'show'])->name('show');
    Route::get('/{user}/posts', [UserProfileController::class, 'posts'])->name('posts');
    Route::get('/{user}/comments', [UserProfileController::class, 'comments'])->name('comments');

    // Protected profile management routes
    Route::middleware('customer')->group(function () {
        Route::get('/edit', [UserProfileController::class, 'edit'])->name('edit');
        Route::put('/update', [UserProfileController::class, 'update'])->name('update');
    });
});





// AI Thumbnail Test Interface
Route::get('ai-thumbnail-test', function () {
    return view('ai.thumbnail-test');
})->name('ai.thumbnail-test');

// Secure route to serve product files from private storage
Route::get('storage/product/{productId}/{filename}', [App\Http\Controllers\ProductFileController::class, 'serve'])
    ->name('product.file')
    ->where(['productId' => '[0-9]+', 'filename' => '[A-Za-z0-9\-_\.]+']);

// AI Image serving route with proper security
Route::get('ai-images/{path}', function($path) {
    // Security: Only allow images from magic-ai directory
    if (!str_starts_with($path, 'magic-ai/')) {
        abort(404);
    }

    $fullPath = storage_path('app/public/' . $path);

    if (!file_exists($fullPath)) {
        abort(404, 'Image not found');
    }

    $mimeType = mime_content_type($fullPath);

    // Only serve image files
    if (!str_starts_with($mimeType, 'image/')) {
        abort(403, 'Only image files are allowed');
    }

    return response()->file($fullPath, [
        'Content-Type' => $mimeType,
        'Cache-Control' => 'public, max-age=86400', // Cache for 1 day
        'Expires' => gmdate('D, d M Y H:i:s', time() + 86400) . ' GMT',
    ]);
})->where('path', '.*')->name('ai.images');


Route::group(['middleware' => ['web', 'admin'], 'prefix' => config('app.admin_url')], function () {

    // Landing Pages Management
    Route::prefix('landing-pages')->name('admin.landing-pages.')->group(function () {
        Route::get('/', [\App\Http\Controllers\Admin\LandingPageController::class, 'index'])->name('index');
        Route::get('/create', [\App\Http\Controllers\Admin\LandingPageController::class, 'create'])->name('create');
        Route::post('/', [\App\Http\Controllers\Admin\LandingPageController::class, 'store'])->name('store');
        Route::get('/{id}/edit', [\App\Http\Controllers\Admin\LandingPageController::class, 'edit'])->name('edit');
        Route::put('/{id}', [\App\Http\Controllers\Admin\LandingPageController::class, 'update'])->name('update');
        Route::delete('/{id}', [\App\Http\Controllers\Admin\LandingPageController::class, 'destroy'])->name('destroy');
    });

    // Blog Edit Route Override - Intercept before package routes
    Route::get('blog/edit/{id}', [App\Http\Controllers\Admin\BlogController::class, 'edit'])
        ->defaults('_config', ['view' => 'blog::admin.blogs.edit'])
        ->name('admin.blog.edit');

    // Blog Update Route Override - Intercept before package routes
    Route::post('blog/update/{id}', [App\Http\Controllers\Admin\BlogController::class, 'update'])
        ->defaults('_config', ['redirect' => 'admin.blog.index'])
        ->name('admin.blog.update');

    // Also override store for consistency
    Route::post('blog/store', [App\Http\Controllers\Admin\BlogController::class, 'store'])
        ->defaults('_config', ['redirect' => 'admin.blog.index'])
        ->name('admin.blog.store');
});

// Customer Authentication Routes
Route::prefix('auth')->name('auth.')->group(function () {
    // Guest middleware - only accessible when not logged in
    Route::middleware('guest:customer')->group(function () {
        // Login routes
        Route::get('/login', [\App\Http\Controllers\Auth\CustomerAuthController::class, 'showLoginForm'])->name('login');
        Route::post('/login', [\App\Http\Controllers\Auth\CustomerAuthController::class, 'login'])->name('login.submit');
        
        // Register routes
        Route::get('/register', [\App\Http\Controllers\Auth\CustomerAuthController::class, 'showRegisterForm'])->name('register');
        Route::post('/register', [\App\Http\Controllers\Auth\CustomerAuthController::class, 'register'])->name('register.submit');
        
        // Email verification route
        Route::get('/verify/{id}/{hash}', [\App\Http\Controllers\Auth\CustomerAuthController::class, 'verifyEmail'])->name('verify');
        
        // Forgot password routes
        Route::get('/forgot-password', [\App\Http\Controllers\Auth\CustomerAuthController::class, 'showForgotPasswordForm'])->name('forgot-password');
        Route::post('/forgot-password', [\App\Http\Controllers\Auth\CustomerAuthController::class, 'sendPasswordResetLink'])->name('forgot-password.submit');
        
        // Password reset routes
        Route::get('/reset-password/{token}', [\App\Http\Controllers\Auth\CustomerAuthController::class, 'showPasswordResetForm'])->name('password.reset');
        Route::post('/reset-password', [\App\Http\Controllers\Auth\CustomerAuthController::class, 'resetPassword'])->name('password.update');
    });
    
    // Protected routes - only accessible when logged in
    Route::middleware('customer')->group(function () {
        // Logout route
        Route::post('/logout', [\App\Http\Controllers\Auth\CustomerAuthController::class, 'logout'])->name('logout');
        
        // Profile routes
        Route::get('/profile', [\App\Http\Controllers\Auth\CustomerAuthController::class, 'profile'])->name('profile');
        Route::put('/profile', [\App\Http\Controllers\Auth\CustomerAuthController::class, 'updateProfile'])->name('profile.update');
    });
});

// Login aliases for middleware compatibility
Route::get('/customer/login', [\App\Http\Controllers\Auth\CustomerAuthController::class, 'showLoginForm'])->name('shop.customer.session.index');
Route::get('/login', [\App\Http\Controllers\Auth\CustomerAuthController::class, 'showLoginForm'])->name('login');

// Admin Job Management Routes
require __DIR__.'/admin.php';

// Legacy Redirects
require __DIR__.'/redirects.php';
