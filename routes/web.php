<?php

use App\Http\Controllers\Admin\AiSettingsController as AdminAiSettingsController;
use App\Http\Controllers\Admin\CostController as AdminCostController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\QueueController as AdminQueueController;
use App\Http\Controllers\Admin\SiteController as AdminSiteController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\Author\ActivityController;
use App\Http\Controllers\Author\BillingController;
use App\Http\Controllers\Author\ConversationController;
use App\Http\Controllers\Author\ConversationTeachController;
use App\Http\Controllers\Author\DashboardController;
use App\Http\Controllers\Author\KnowledgeBaseController;
use App\Http\Controllers\Author\PlaygroundController;
use App\Http\Controllers\Author\SiteController;
use App\Http\Controllers\Author\SnippetController;
use App\Http\Controllers\HelpController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicSiteController;
use Illuminate\Support\Facades\Route;

// Lightweight Cloud Run / Load Balancer health probe
Route::get('/health', fn () => response()->json([
    'status' => 'ok',
    'app' => config('app.name', 'HelpKiwi'),
    'mode' => config('helpkiwi.app_mode', 'web'),
    'timestamp' => now()->toIso8601String(),
])->header('Cache-Control', 'no-store'))->name('health');

// Public SEO Blade Site
Route::get('/', [PublicSiteController::class, 'home'])->name('public.home');
Route::get('/pricing', [PublicSiteController::class, 'pricing'])->name('public.pricing');
Route::permanentRedirect('/plans', '/pricing');
Route::get('/chat-widget', [PublicSiteController::class, 'chatWidget'])->name('public.chat-widget');
Route::get('/wordpress', [PublicSiteController::class, 'wordpress'])->name('public.platforms.wordpress');
Route::get('/shopify', [PublicSiteController::class, 'shopify'])->name('public.platforms.shopify');
Route::get('/html', [PublicSiteController::class, 'html'])->name('public.platforms.html');
Route::get('/docs', [PublicSiteController::class, 'docs'])->name('public.docs');
Route::get('/help', [HelpController::class, 'index'])->name('public.help.index');
Route::get('/help/{slug}', [HelpController::class, 'show'])->name('public.help.show');
Route::get('/terms', [PublicSiteController::class, 'terms'])->name('public.terms');
Route::get('/privacy', [PublicSiteController::class, 'privacy'])->name('public.privacy');
Route::get('/contact', [PublicSiteController::class, 'contact'])->name('public.contact');
Route::get('/sitemap.xml', [PublicSiteController::class, 'sitemap'])->name('public.sitemap');
Route::get('/robots.txt', [PublicSiteController::class, 'robots'])->name('public.robots');

// Billing webhooks (Stripe / PayPal placeholders)
Route::post('/webhooks/stripe', [BillingController::class, 'stripeWebhook'])->name('webhooks.stripe');
Route::post('/webhooks/paypal', [BillingController::class, 'paypalWebhook'])->name('webhooks.paypal');

Route::get('/dashboard', function () {
    return redirect()->route('author.dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::prefix('author')->name('author.')->middleware(['auth'])->group(function () {
    Route::middleware(['verified'])->group(function () {
        Route::get('/dashboard', DashboardController::class)->name('dashboard');

        Route::get('/sites', [SiteController::class, 'index'])->name('sites.index');
        Route::post('/sites', [SiteController::class, 'store'])->name('sites.store');
        Route::get('/sites/{site}', [SiteController::class, 'show'])->name('sites.show');
        Route::patch('/sites/{site}', [SiteController::class, 'update'])->name('sites.update');
        Route::delete('/sites/{site}', [SiteController::class, 'destroy'])->name('sites.destroy');
        Route::post('/sites/{site}/regenerate-key', [SiteController::class, 'regenerateKey'])->name('sites.regenerate-key');
        Route::patch('/sites/{site}/widget-settings', [SiteController::class, 'updateWidgetSettings'])->name('sites.widget-settings');
        Route::patch('/sites/{site}/allowed-domains', [SiteController::class, 'updateAllowedDomains'])->name('sites.allowed-domains');
        Route::patch('/sites/{site}/business-hours', [SiteController::class, 'updateBusinessHours'])->name('sites.business-hours.update');

        Route::get('/sites/{site}/knowledge', [KnowledgeBaseController::class, 'index'])->name('sites.knowledge');
        Route::get('/sites/{site}/playground', [PlaygroundController::class, 'index'])->name('sites.playground');
        Route::post('/sites/{site}/playground/chat', [PlaygroundController::class, 'chat'])->middleware('throttle:20,1')->name('sites.playground.chat');
        Route::post('/sites/{site}/playground/teach', [PlaygroundController::class, 'teach'])->name('sites.playground.teach');
        Route::patch('/sites/{site}/schedule', [KnowledgeBaseController::class, 'updateSchedule'])->name('sites.schedule.update');
        Route::patch('/sites/{site}/exclusions', [KnowledgeBaseController::class, 'updateExclusions'])->name('sites.exclusions.update');
        Route::post('/sites/{site}/crawl', [KnowledgeBaseController::class, 'crawl'])->name('sites.crawl');
        Route::get('/sites/{site}/crawl-status', [KnowledgeBaseController::class, 'crawlStatus'])->name('sites.crawl-status');
        Route::post('/sites/{site}/pages/url', [KnowledgeBaseController::class, 'storeUrl'])->name('sites.pages.store-url');
        Route::post('/sites/{site}/pages/upload', [KnowledgeBaseController::class, 'upload'])->name('sites.pages.upload');
        Route::patch('/sites/{site}/pages/{page}', [KnowledgeBaseController::class, 'updatePage'])->name('sites.pages.update');
        Route::delete('/sites/{site}/pages/{page}', [KnowledgeBaseController::class, 'destroyPage'])->name('sites.pages.destroy');

        Route::post('/sites/{site}/snippets', [SnippetController::class, 'store'])->name('sites.snippets.store');
        Route::patch('/sites/{site}/snippets/{snippet}', [SnippetController::class, 'update'])->name('sites.snippets.update');
        Route::delete('/sites/{site}/snippets/{snippet}', [SnippetController::class, 'destroy'])->name('sites.snippets.destroy');

        Route::get('/sites/{site}/designer', [SiteController::class, 'designer'])->name('sites.designer');
        Route::post('/sites/{site}/designer/generate', [SiteController::class, 'generateWelcome'])
            ->middleware('throttle:5,1,designer')->name('sites.designer.generate');
        Route::get('/sites/{site}/conversations', [ConversationController::class, 'index'])->name('sites.conversations');
        Route::post('/sites/{site}/conversations/{conversation}/teach', [ConversationTeachController::class, 'teach'])->name('sites.conversations.teach');
        Route::get('/sites/{site}/embed', [SiteController::class, 'embed'])->name('sites.embed');
        Route::get('/sites/{site}/schedule', [SiteController::class, 'schedule'])->name('sites.schedule');
        Route::get('/sites/{site}/security', [SiteController::class, 'security'])->name('sites.security');
        Route::get('/sites/{site}/advanced', [SiteController::class, 'advanced'])->name('sites.advanced');

        Route::get('/conversations', [ConversationController::class, 'globalIndex'])->name('conversations.index');
        Route::get('/conversations/export', [ConversationController::class, 'export'])->name('conversations.export');
        Route::get('/conversations/{conversation}', [ConversationController::class, 'show'])->name('conversations.show');
        Route::patch('/conversations/{conversation}/resolve', [ConversationController::class, 'resolve'])->name('conversations.resolve');
        Route::delete('/conversations/{conversation}', [ConversationController::class, 'destroy'])->name('conversations.destroy');
        Route::post('/conversations/{conversation}/notes', [ConversationController::class, 'storeNote'])->name('conversations.notes.store');
        Route::patch('/conversations/{conversation}/notes/{note}', [ConversationController::class, 'updateNote'])->name('conversations.notes.update');
        Route::delete('/conversations/{conversation}/notes/{note}', [ConversationController::class, 'destroyNote'])->name('conversations.notes.destroy');

        Route::get('/activity', [ActivityController::class, 'index'])->name('activity.index');

        Route::get('/plans', [BillingController::class, 'index'])->name('plans.index');
        Route::post('/plans/checkout', [BillingController::class, 'checkout'])->name('plans.checkout');
        Route::post('/plans/simulate', [BillingController::class, 'simulate'])->name('plans.simulate');
    });

    Route::get('/settings', [ProfileController::class, 'edit'])->name('settings');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::prefix('admin')->name('admin.')->middleware(['auth', 'verified', 'can:access-admin'])->group(function () {
    Route::get('/', AdminDashboardController::class)->name('index');
    Route::get('/dashboard', AdminDashboardController::class)->name('dashboard');

    Route::get('/ai-settings', [AdminAiSettingsController::class, 'index'])->name('ai-settings.index');
    Route::patch('/ai-settings', [AdminAiSettingsController::class, 'update'])->name('ai-settings.update');
    Route::post('/ai-settings/test', [AdminAiSettingsController::class, 'test'])->name('ai-settings.test');

    Route::get('/costs', [AdminCostController::class, 'index'])->name('costs.index');

    Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
    Route::get('/users/{user}', [AdminUserController::class, 'show'])->name('users.show');
    Route::patch('/users/{user}', [AdminUserController::class, 'update'])->name('users.update');

    Route::get('/sites', [AdminSiteController::class, 'index'])->name('sites.index');
    Route::patch('/sites/{site}/status', [AdminSiteController::class, 'updateStatus'])->name('sites.status');
    Route::post('/sites/{site}/crawl', [AdminSiteController::class, 'crawl'])->name('sites.crawl');

    Route::get('/queues', [AdminQueueController::class, 'index'])->name('queues.index');
    Route::post('/queues/failed/{id}/retry', [AdminQueueController::class, 'retry'])->name('queues.failed.retry');
    Route::post('/queues/failed/retry-all', [AdminQueueController::class, 'retryAll'])->name('queues.failed.retry-all');
    Route::delete('/queues/failed/{id}', [AdminQueueController::class, 'destroy'])->name('queues.failed.destroy');
    Route::post('/queues/failed/flush', [AdminQueueController::class, 'flush'])->name('queues.failed.flush');
});

require __DIR__.'/auth.php';
