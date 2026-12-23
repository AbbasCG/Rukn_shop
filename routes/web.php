<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\Admin\AdminProductController;
use App\Http\Controllers\Admin\AdminCategoryController;
use App\Http\Controllers\Admin\AdminOrderController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\PagesController;
use App\Http\Controllers\SeoController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\GuestOrderController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\Admin\ContactMessageController as AdminContactMessageController;
use App\Models\Product;
use Illuminate\Support\Facades\Route;

// Mollie calls this when a payment changes (no locale, no CSRF: see bootstrap/app.php).
Route::post('/payments/mollie/webhook', [PaymentController::class, 'webhook'])
    ->middleware('throttle:60,1')->name('payments.webhook');

// Search engines: sitemap with every page in every language, and robots rules.
Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [SeoController::class, 'robots'])->name('robots');

// Visiting '/' must redirect to default locale (NL)
Route::get('/', function () {
    return redirect('/nl');
})->name('root');

// Localized routes: prefix /{locale}, allowed nl, ar, en
Route::prefix('{locale}')
    ->where(['locale' => 'nl|en|ar'])
    ->middleware([\App\Http\Middleware\SetLocale::class])
    ->group(function () {

        // Home page
        Route::get('/', function () {
            $newArrivals = Product::where('is_active', true)
                ->with(['category', 'images', 'variants'])
                ->latest()
                ->take(4)
                ->get();

            // Real bestsellers (most units ordered), never repeating new arrivals.
            // The section is hidden until there are enough sales to fill a row.
            $bestsellers = Product::where('is_active', true)
                ->whereNotIn('id', $newArrivals->pluck('id'))
                ->whereHas('orderItems.order', fn ($order) => $order->where('status', '!=', 'cancelled'))
                ->with(['category', 'images', 'variants'])
                ->orderByUnitsSold()
                ->take(4)
                ->get();

            return view('home', compact('newArrivals', 'bestsellers'));
        })->name('home');

        // Auth-protected routes
        Route::middleware('auth')->group(function () {
            Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
            Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
            Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

            // Two-step verification for admins (code by email).
            Route::post('/profile/two-factor', [\App\Http\Controllers\TwoFactorSettingsController::class, 'start'])->middleware('throttle:5,1')->name('two-factor.start');
            Route::post('/profile/two-factor/confirm', [\App\Http\Controllers\TwoFactorSettingsController::class, 'confirm'])->middleware('throttle:10,1')->name('two-factor.confirm');
            Route::post('/profile/two-factor/cancel', [\App\Http\Controllers\TwoFactorSettingsController::class, 'cancel'])->name('two-factor.cancel');
            Route::delete('/profile/two-factor', [\App\Http\Controllers\TwoFactorSettingsController::class, 'destroy'])->middleware('throttle:5,1')->name('two-factor.disable');

            // Customer Orders
            Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
            Route::get('/orders/{order}', [OrderController::class, 'show'])->whereNumber('order')->name('orders.show');


            // Checkout routes

            // Order confirmation
            Route::get('/orders/confirmation/{order}', [CheckoutController::class, 'confirmation'])->name('orders.confirmation');
        });

        // Checkout: logged-in customers and guests.
        Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout.index');
        Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');

        // Online payment: back from Mollie, and trying again after a failed payment.
        Route::get('/payment/return/{order}/{token}', [PaymentController::class, 'return'])
            ->whereNumber('order')->where('token', '[A-Za-z0-9]{40}')->name('payments.return');
        Route::post('/payment/retry/{order}/{token}', [PaymentController::class, 'retry'])
            ->whereNumber('order')->where('token', '[A-Za-z0-9]{40}')->middleware('throttle:10,1')->name('payments.retry');

        // Orders without an account: private link + "find my order".
        Route::get('/orders/view/{order}/{token}', [GuestOrderController::class, 'show'])
            ->whereNumber('order')->where('token', '[A-Za-z0-9]{40}')->name('orders.view');
        Route::get('/orders/placed/{order}/{token}', [GuestOrderController::class, 'confirmation'])
            ->whereNumber('order')->where('token', '[A-Za-z0-9]{40}')->name('orders.placed');
        Route::get('/orders/lookup', [GuestOrderController::class, 'lookupForm'])->name('orders.lookup');

        // Invoice PDF, from the private order link.
        Route::get('/orders/invoice/{order}/{token}', [\App\Http\Controllers\InvoiceController::class, 'show'])
            ->whereNumber('order')->where('token', '[A-Za-z0-9]{40}')->middleware('throttle:30,1')->name('invoices.show');
        Route::get('/orders/credit-note/{order}/{token}/{return}', [\App\Http\Controllers\CreditNoteController::class, 'show'])
            ->whereNumber('order')->whereNumber('return')->where('token', '[A-Za-z0-9]{40}')->middleware('throttle:30,1')->name('credit-notes.show');

        // Reviews by buyers, from the private order link.
        Route::get('/orders/review/{order}/{token}', [\App\Http\Controllers\ReviewController::class, 'create'])
            ->whereNumber('order')->where('token', '[A-Za-z0-9]{40}')->name('reviews.create');
        Route::post('/orders/review/{order}/{token}', [\App\Http\Controllers\ReviewController::class, 'store'])
            ->whereNumber('order')->where('token', '[A-Za-z0-9]{40}')->middleware('throttle:10,1')->name('reviews.store');
        Route::post('/orders/lookup', [GuestOrderController::class, 'lookup'])
            ->middleware('throttle:5,1')->name('orders.lookup.submit');

        // Cart: for guests (session) and logged-in customers (saved). A line is
        // a saved cart id, or for guests "<productId>" / "<productId>:<variantId>".
        Route::post('/cart', [CartController::class, 'store'])->name('cart.store');
        Route::patch('/cart/{line}', [CartController::class, 'update'])->where('line', '[0-9]+(:[0-9]+)?')->name('cart.update');
        Route::delete('/cart/{line}', [CartController::class, 'destroy'])->where('line', '[0-9]+(:[0-9]+)?')->name('cart.destroy');
        Route::delete('/cart', [CartController::class, 'clear'])->name('cart.clear');
        Route::post('/cart/coupon', [\App\Http\Controllers\CouponController::class, 'store'])->middleware('throttle:10,1')->name('cart.coupon.store');
        Route::delete('/cart/coupon', [\App\Http\Controllers\CouponController::class, 'destroy'])->name('cart.coupon.destroy');
        Route::get('/cart', [CartController::class, 'index'])->name('cart.index');

        // Public Product routes (browse and view)
        Route::get('/products', [ProductController::class, 'index'])->name('products.index');
        // Product feed for Google Merchant Center / Meta (Instagram) catalogue.
        Route::get('/feeds/products.xml', [\App\Http\Controllers\FeedController::class, 'products'])
            ->middleware('throttle:30,1')->name('feeds.products');
        Route::get('/search/suggest', [ProductController::class, 'suggest'])->middleware('throttle:60,1')->name('search.suggest');
        Route::get('/products/{product}', [ProductController::class, 'show'])->name('products.show');
        // Shopping assistant (AI chat), when switched on in admin → AI.
        Route::post('/assistant', [\App\Http\Controllers\AssistantController::class, 'reply'])->middleware('throttle:12,1')->name('assistant.reply');
        // Newsletter: sign-up (footer), confirmation, unsubscribe.
        Route::post('/newsletter', [\App\Http\Controllers\NewsletterController::class, 'subscribe'])->middleware('throttle:5,1')->name('newsletter.subscribe');
        Route::get('/newsletter/confirm/{token}', [\App\Http\Controllers\NewsletterController::class, 'confirm'])
            ->where('token', '[A-Za-z0-9]{40}')->middleware('throttle:20,1')->name('newsletter.confirm');
        Route::get('/newsletter/unsubscribe/{token}', [\App\Http\Controllers\NewsletterController::class, 'showUnsubscribe'])
            ->where('token', '[A-Za-z0-9]{40}')->name('newsletter.unsubscribe');
        Route::post('/newsletter/unsubscribe/{token}', [\App\Http\Controllers\NewsletterController::class, 'unsubscribe'])
            ->where('token', '[A-Za-z0-9]{40}')->middleware('throttle:20,1');

        // Stop cart reminder emails (signed link from the email, no login).
        Route::get('/cart-reminders/unsubscribe/{user}', [\App\Http\Controllers\CartReminderController::class, 'show'])
            ->whereNumber('user')->middleware('signed')->name('cart-reminders.unsubscribe');
        Route::post('/cart-reminders/unsubscribe/{user}', [\App\Http\Controllers\CartReminderController::class, 'unsubscribe'])
            ->whereNumber('user')->middleware(['signed', 'throttle:10,1']);

        // Favourites (guests: a cookie; customers: their account).
        Route::get('/wishlist', [\App\Http\Controllers\WishlistController::class, 'index'])->name('wishlist.index');
        Route::post('/wishlist/{product}', [\App\Http\Controllers\WishlistController::class, 'toggle'])
            ->middleware('throttle:60,1')->name('wishlist.toggle');
        Route::post('/products/{product}/notify', [\App\Http\Controllers\StockNotificationController::class, 'store'])
            ->middleware('throttle:5,1')->name('products.notify');
        Route::get('/categories/{category:slug}', [CategoryController::class, 'publicShow'])->name('categories.show');

        // Admin panel: the owner and staff. Each group is one section that
        // staff can be given (User::PERMISSIONS); "owner" is the owner only.
        Route::middleware(['auth', 'isAdmin'])->prefix('admin')->name('admin.')->group(function () {
            Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

            Route::middleware('adminSection:products')->group(function () {
                // Products in Excel: download, edit, upload, check, apply.
                Route::get('/products-excel', [\App\Http\Controllers\Admin\ProductSpreadsheetController::class, 'index'])->name('products-excel.index');
                Route::get('/products-excel/download', [\App\Http\Controllers\Admin\ProductSpreadsheetController::class, 'export'])->name('products-excel.export');
                Route::post('/products-excel', [\App\Http\Controllers\Admin\ProductSpreadsheetController::class, 'upload'])->middleware('throttle:10,1')->name('products-excel.upload');
                Route::get('/products-excel/preview', [\App\Http\Controllers\Admin\ProductSpreadsheetController::class, 'preview'])->name('products-excel.preview');
                Route::post('/products-excel/apply', [\App\Http\Controllers\Admin\ProductSpreadsheetController::class, 'apply'])->name('products-excel.apply');
                Route::post('/products-excel/cancel', [\App\Http\Controllers\Admin\ProductSpreadsheetController::class, 'cancel'])->name('products-excel.cancel');

                // AI: write the product texts from notes and photos (fills the form only).
                Route::post('/products/ai-write', [\App\Http\Controllers\Admin\ProductWriterController::class, 'store'])
                    ->middleware('throttle:10,1')->name('products.ai-write');

                // AI on a saved product: SEO texts + photo descriptions (saved), social posts (shown only).
                Route::post('/products/{product}/ai-seo', [\App\Http\Controllers\Admin\AiProductController::class, 'seo'])
                    ->middleware('throttle:10,1')->name('products.ai-seo');
                Route::post('/products/{product}/ai-social', [\App\Http\Controllers\Admin\AiProductController::class, 'social'])
                    ->middleware('throttle:10,1')->name('products.ai-social');

                Route::resource('products', AdminProductController::class);
                Route::resource('categories', AdminCategoryController::class);

                // Abaya size guide (shown on product pages).
                Route::get('/size-guide', [\App\Http\Controllers\Admin\SizeGuideController::class, 'edit'])->name('size-guide.edit');
                Route::put('/size-guide', [\App\Http\Controllers\Admin\SizeGuideController::class, 'update'])->name('size-guide.update');

                // Where to find the product feeds and how to connect them.
                Route::view('/feeds', 'admin.feeds.index')->name('feeds.index');
            });

            Route::middleware('adminSection:orders')->group(function () {
                Route::get('/orders/export', [\App\Http\Controllers\Admin\OrderExportController::class, 'download'])->name('orders.export');
                Route::resource('orders', AdminOrderController::class)->only(['index', 'show', 'update']);
                Route::get('/orders/{order}/invoice', [\App\Http\Controllers\InvoiceController::class, 'admin'])->whereNumber('order')->name('orders.invoice');
            });

            // Returns and credit notes (shown on the order page).
            Route::middleware(['adminSection:orders', 'adminSection:returns'])->group(function () {
                Route::post('/orders/{order}/returns', [\App\Http\Controllers\Admin\OrderReturnController::class, 'store'])->whereNumber('order')->name('orders.returns.store');
                Route::post('/returns/{return}/refunded', [\App\Http\Controllers\Admin\OrderReturnController::class, 'refunded'])->whereNumber('return')->name('returns.refunded');
                Route::get('/returns/{return}/credit-note', [\App\Http\Controllers\Admin\OrderReturnController::class, 'pdf'])->whereNumber('return')->name('returns.credit-note');
            });

            // Contact form messages
            Route::resource('messages', AdminContactMessageController::class)->only(['index', 'update', 'destroy'])->middleware('adminSection:messages');
            // AI: draft a reply to one message (the team edits and sends it themselves).
            Route::post('/messages/{message}/ai-reply', [\App\Http\Controllers\Admin\ContactReplyController::class, 'store'])
                ->middleware(['adminSection:messages', 'throttle:10,1'])->name('messages.ai-reply');
            // AI: reply drafts for WhatsApp messages pasted in by the team.
            Route::get('/ai/whatsapp', [\App\Http\Controllers\Admin\AiToolsController::class, 'whatsappPage'])->middleware('adminSection:messages')->name('ai.whatsapp');
            Route::post('/ai/whatsapp', [\App\Http\Controllers\Admin\AiToolsController::class, 'whatsapp'])->middleware(['adminSection:messages', 'throttle:10,1'])->name('ai.whatsapp.draft');
            // AI: questions about the shop's numbers (totals only, no customer data).
            Route::get('/ai/ask', [\App\Http\Controllers\Admin\AiToolsController::class, 'askPage'])->middleware('adminSection:reports')->name('ai.ask');
            Route::post('/ai/ask', [\App\Http\Controllers\Admin\AiToolsController::class, 'ask'])->middleware(['adminSection:reports', 'throttle:10,1'])->name('ai.ask.answer');

            // Discount codes
            Route::resource('coupons', \App\Http\Controllers\Admin\CouponController::class)->except(['show', 'create'])->middleware('adminSection:coupons');

            // Review moderation
            Route::resource('reviews', \App\Http\Controllers\Admin\ReviewController::class)->only(['index', 'update', 'destroy'])->middleware('adminSection:reviews');

            // Newsletter.
            Route::middleware('adminSection:newsletter')->group(function () {
                Route::get('/newsletters/subscribers.csv', [\App\Http\Controllers\Admin\NewsletterController::class, 'export'])->name('newsletters.export');
                Route::post('/newsletters/{newsletter}/test', [\App\Http\Controllers\Admin\NewsletterController::class, 'test'])->whereNumber('newsletter')->middleware('throttle:10,1')->name('newsletters.test');
                Route::post('/newsletters/{newsletter}/send', [\App\Http\Controllers\Admin\NewsletterController::class, 'send'])->whereNumber('newsletter')->name('newsletters.send');
                // Blog (marketing): articles in three languages, with an AI writer.
                Route::post('/posts/ai-write', [\App\Http\Controllers\Admin\PostController::class, 'write'])->middleware('throttle:5,1')->name('posts.ai-write');
                Route::resource('posts', \App\Http\Controllers\Admin\PostController::class)->except(['show']);
                Route::post('/newsletters/ai-write',[\App\Http\Controllers\Admin\AiToolsController::class, 'newsletter'])->middleware('throttle:10,1')->name('newsletters.ai-write');
                Route::resource('newsletters', \App\Http\Controllers\Admin\NewsletterController::class)->except(['show']);
            });

            // Sales reports.
            Route::get('/reports', [\App\Http\Controllers\Admin\ReportController::class, 'index'])->middleware('adminSection:reports')->name('reports.index');
            Route::get('/visitors', [\App\Http\Controllers\Admin\VisitorController::class, 'index'])->middleware('adminSection:reports')->name('visitors.index');

            // The owner only.
            Route::middleware('adminSection:owner')->group(function () {
                Route::resource('users', AdminUserController::class);

                // Business details, shipping, contact and social links + setup checklist.
                Route::get('/settings', [\App\Http\Controllers\Admin\SettingsController::class, 'edit'])->name('settings.edit');
                Route::put('/settings', [\App\Http\Controllers\Admin\SettingsController::class, 'update'])->name('settings.update');

                // Emails that failed in the background
                Route::post('/mail-queue/retry', [\App\Http\Controllers\Admin\MailQueueController::class, 'retry'])->name('mail-queue.retry');
                Route::post('/mail-queue/discard', [\App\Http\Controllers\Admin\MailQueueController::class, 'discard'])->name('mail-queue.discard');

                // Who changed what.
                Route::get('/activity', [\App\Http\Controllers\Admin\ActivityController::class, 'index'])->name('activity.index');

                // AI: switches per feature, today's usage and the tools.
                Route::get('/ai', [\App\Http\Controllers\Admin\AiController::class, 'index'])->name('ai.index');
                Route::put('/ai', [\App\Http\Controllers\Admin\AiController::class, 'update'])->name('ai.update');
                Route::get('/ai/seasons', [\App\Http\Controllers\Admin\AiToolsController::class, 'seasonsPage'])->name('ai.seasons');
                Route::post('/ai/seasons', [\App\Http\Controllers\Admin\AiToolsController::class, 'seasons'])->middleware('throttle:5,1')->name('ai.seasons.plan');

                // How the Monday summary email looks, with last week's numbers (?ai=1 adds the AI summary).
                Route::get('/weekly-digest/preview', function (\Illuminate\Http\Request $request) {
                    $facts = \App\Support\WeeklyDigest::lastWeek()->build();
                    $ai = null;
                    if ($request->boolean('ai') && \App\Support\Ai\ProductWriter::enabled() && \App\Support\Ai\AiUsage::consume()) {
                        $ai = rescue(fn () => app(\App\Support\Ai\DigestWriter::class)->write($facts, (string) (config('shop.order_notifications.locale') ?: config('app.locale'))), null, false);
                    }

                    return new \App\Mail\WeeklyDigestMail($facts, $ai);
                })->name('weekly-digest.preview');

                // Reported problems (screenshot + description) and who sees the button.
                Route::put('/issue-reports/settings', [\App\Http\Controllers\Admin\IssueReportController::class, 'settings'])->name('issue-reports.settings');
                Route::get('/issue-reports/{report}/screenshot', [\App\Http\Controllers\Admin\IssueReportController::class, 'screenshot'])->whereNumber('report')->name('issue-reports.screenshot');
                Route::resource('issue-reports', \App\Http\Controllers\Admin\IssueReportController::class)->only(['index', 'update', 'destroy'])->parameters(['issue-reports' => 'report']);
            });
        });

        // Static pages
        Route::get('/about', [PagesController::class, 'about'])->name('about');
        Route::get('/contact', [PagesController::class, 'contact'])->name('contact');
        // At most 5 messages per minute per visitor (spam protection, with the honeypot).
        Route::post('/contact', [ContactController::class, 'store'])->middleware('throttle:5,1')->name('contact.store');
        // "Report a problem" button (screenshot + description); who may use it is checked in the controller.
        Route::post('/issue-reports', [\App\Http\Controllers\IssueReportController::class, 'store'])->middleware('throttle:5,1')->name('issue-reports.store');
        Route::get('/faq', function () {
            return view('faq');
        })->name('faq');

        // Blog
        Route::get('/blog', [\App\Http\Controllers\BlogController::class, 'index'])->name('blog.index');
        Route::get('/blog/{post:slug}', [\App\Http\Controllers\BlogController::class, 'show'])->name('blog.show');

        // Storefront information pages
        Route::view('/shipping-returns', 'pages.shipping-returns')->name('shipping-returns');
        Route::get('/size-guide', function () {
            return view('pages.size-guide', ['rows' => \App\Models\SizeGuideRow::ordered()]);
        })->name('size-guide');
        Route::get('/collections', function () {
            $categories = \App\Models\Category::query()
                ->where('is_active', true)
                ->withCount(['products' => fn ($query) => $query->where('is_active', true)])
                ->orderBy('name')
                ->get();

            return view('pages.collections', compact('categories'));
        })->name('collections');
        Route::view('/bakhoor-guide', 'pages.bakhoor-guide')->name('bakhoor-guide');
        // Mabkhara landing page (the home page tile opens it).
        Route::get('/mabkharas', [\App\Http\Controllers\MabkharaPageController::class, 'show'])->name('mabkharas');

        // Legal pages
        Route::get('/privacy-policy', function () {
            return view('legal.privacy-policy');
        })->name('privacy-policy');
        Route::get('/terms-of-service', function () {
            return view('legal.terms-of-service');
        })->name('terms-of-service');
        Route::view('/cookies', 'legal.cookies')->name('cookies');
        Route::view('/withdrawal-form', 'legal.withdrawal')->name('withdrawal-form');

        require __DIR__ . '/auth.php';
    });
