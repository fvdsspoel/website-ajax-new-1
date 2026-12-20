<?php

use App\Http\Controllers\Admin\AuthController as AdminAuthController;
use App\Http\Controllers\Admin\HighlightController as AdminHighlightController;
use App\Http\Controllers\Admin\JoinController as AdminJoinController;
use App\Http\Controllers\Admin\PortfolioController as AdminPortfolioController;
use App\Http\Controllers\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Admin\ShowroomController as AdminShowroomController;
use App\Http\Controllers\Admin\TeamController as AdminTeamController;
use App\Http\Controllers\Admin\TextController as AdminTextController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\DesignController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\QuoteController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', [PageController::class, 'home'])->name('home');
Route::get('/what-we-make', [PageController::class, 'furniture'])->name('furniture');
Route::get('/projects', [PageController::class, 'portfolio'])->name('portfolio');
Route::get('/our-colours', [PageController::class, 'colours'])->name('colours');
Route::get('/our-factory', [PageController::class, 'factory'])->name('factory');
Route::get('/about-us', [PageController::class, 'about'])->name('about');
Route::get('/showroom', [PageController::class, 'showrooms'])->name('showrooms');
// (4 December 2026, CJ / Sir Ferdinand) The Privacy Policy and Terms of Service — also for TikTok and Meta (developer apps).
Route::view('/privacy-policy', 'pages.legal.privacy')->name('legal.privacy');
Route::view('/terms-of-service', 'pages.legal.terms')->name('legal.terms');

// Design selector + upload your plan → CRM inquiry (with files).
Route::get('/design-your-space', [DesignController::class, 'show'])->name('design');
Route::post('/design-your-space', [DesignController::class, 'submit'])->middleware('throttle:8,1')->name('design.submit');
// (20 December 2026) The visitor's design, the link in his design e-mail (opening it verifies his address).
Route::get('/design-preview', [DesignController::class, 'preview'])->middleware('throttle:120,1')->name('design.preview');
Route::get('/your-design/{token}', [DesignController::class, 'result'])->where('token', '[A-Za-z0-9]{40}')->name('design.result');

Route::get('/contact', [QuoteController::class, 'create'])->name('quote.create');
Route::post('/contact', [QuoteController::class, 'store'])->middleware('throttle:8,1')->name('quote.store');

// Live chat window → Maya in the CRM (see ChatController).
Route::post('/chat/send', [ChatController::class, 'send'])->middleware('throttle:20,1')->name('chat.send');
// (24 November 2026) The website counts itself: a step of the design page, a tap on Call / Messenger / Viber / WhatsApp.
Route::post('/t', function (Request $request) {
    $event = (string) $request->input('e');
    if (in_array($event, ['design_step', 'call_click', 'messenger_click', 'viber_click', 'whatsapp_click'], true)) {
        \App\Support\SiteStats::event($request, $event, is_string($request->input('d')) ? mb_substr($request->input('d'), 0, 60) : null);
    }

    return response()->noContent();
})->middleware('throttle:60,1')->name('track');
Route::get('/chat/poll', [ChatController::class, 'poll'])->middleware('throttle:60,1')->name('chat.poll');
// (26 November 2026) "Notify me of the answer": the visitor's phone or computer (Web Push), passed on to the CRM.
Route::post('/chat/notify', [ChatController::class, 'notify'])->middleware('throttle:10,1')->name('chat.notify');

// EN / TL toggle — stores the choice and returns the visitor to the same page.
Route::get('/lang/{locale}', function (Request $request, string $locale) {
    if (array_key_exists($locale, config('company.locales'))) {
        $request->session()->put('locale', $locale);
    }
    // Back to the same page, but with any old ?lang= removed: it would switch the language straight back.
    $back = url()->previous();
    $host = parse_url($back, PHP_URL_HOST);
    if (! $host || $host !== $request->getHost()) {
        return redirect()->route('home');
    }
    $parts = parse_url($back);
    parse_str($parts['query'] ?? '', $query);
    unset($query['lang']);
    $path = ($parts['path'] ?? '/').($query ? '?'.http_build_query($query) : '');

    return redirect($path);
})->name('lang.switch');

// Sitemap for Google: every page in English, Tagalog and Bisaya (21 November 2026).
Route::get('/sitemap.xml', function () {
    $names = ['home' => '1.0', 'furniture' => '0.9', 'portfolio' => '0.9', 'design' => '0.8', 'quote.create' => '0.8', 'colours' => '0.7', 'factory' => '0.7', 'showrooms' => '0.7', 'about' => '0.6'];
    $updated = \App\Models\PortfolioItem::max('updated_at');
    $lastmod = $updated ? \Illuminate\Support\Carbon::parse($updated)->toDateString() : now()->toDateString();

    return response()->view('sitemap', compact('names', 'lastmod'))->header('Content-Type', 'application/xml; charset=UTF-8');
})->name('sitemap');

// Old URLs (old live site and the September test build) → new pages (301),
// so Google rankings and links already shared on Facebook keep working.
Route::permanentRedirect('/privacy', '/privacy-policy');
Route::permanentRedirect('/privacy_policy', '/privacy-policy');
Route::permanentRedirect('/privacy-policies', '/privacy-policy');
Route::permanentRedirect('/terms', '/terms-of-service');
Route::permanentRedirect('/terms-and-conditions', '/terms-of-service');
Route::permanentRedirect('/terms-conditions', '/terms-of-service');
Route::permanentRedirect('/portfolios', '/projects');
Route::permanentRedirect('/portfolios/view/{any}/{name?}', '/projects');
Route::permanentRedirect('/portfolio', '/projects');
Route::permanentRedirect('/machines', '/our-factory');
Route::permanentRedirect('/show-rooms', '/showroom');
Route::permanentRedirect('/showrooms', '/showroom');
Route::permanentRedirect('/products', '/what-we-make');
Route::permanentRedirect('/products/list', '/what-we-make');
Route::permanentRedirect('/products/list/{any}', '/what-we-make');
Route::permanentRedirect('/accessories', '/what-we-make');
Route::permanentRedirect('/build-your-own', '/design-your-space');
Route::permanentRedirect('/inquiries', '/contact');
Route::permanentRedirect('/contact-us', '/contact');
Route::permanentRedirect('/get-a-quote', '/contact');
// More old addresses from the old www.ajaxtradingcorp.com (checked on the day of the switch, 21 November 2026).
Route::permanentRedirect('/highlights', '/projects');
Route::permanentRedirect('/highlights/view/{id}/{name?}', '/projects')->where('name', '.*');
Route::permanentRedirect('/portfolios/{any}', '/projects')->where('any', '.*');
Route::permanentRedirect('/machines/{any}', '/our-factory')->where('any', '.*');
Route::permanentRedirect('/products/{any}', '/what-we-make')->where('any', '.*');
Route::permanentRedirect('/assets/images/catalog/catalog.pdf', '/what-we-make');
Route::permanentRedirect('/catalog', '/what-we-make');
Route::redirect('/login', '/admin/login');
Route::redirect('/dashboard', '/admin');
Route::permanentRedirect('/about', '/about-us');

// Admin login intentionally lives off the public nav — no link to it
// anywhere in the site's visible UI.
Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/login', [AdminAuthController::class, 'showLogin'])->name('login')->middleware('guest');
    Route::post('/login', [AdminAuthController::class, 'login'])->middleware(['guest', 'throttle:8,1']);
    Route::post('/logout', [AdminAuthController::class, 'logout'])->name('logout')->middleware('auth');

    // A new person joins with the one-time code an owner gave them (21 November 2026).
    Route::get('/join', [AdminJoinController::class, 'show'])->name('join')->middleware('guest');
    Route::post('/join', [AdminJoinController::class, 'store'])->middleware(['guest', 'throttle:6,1']);

    Route::middleware('auth')->group(function () {
        Route::redirect('/', '/admin/texts');
        Route::get('/texts', [AdminTextController::class, 'index'])->name('texts.index');
        Route::post('/texts', [AdminTextController::class, 'update'])->name('texts.update');
        Route::middleware('can:owner')->prefix('team')->name('team.')->group(function () {
            Route::get('/', [AdminTeamController::class, 'index'])->name('index');
            Route::post('/invite', [AdminTeamController::class, 'invite'])->name('invite');
            Route::delete('/invite/{invite}', [AdminTeamController::class, 'cancel'])->name('cancel');
            Route::patch('/user/{user}', [AdminTeamController::class, 'role'])->name('role');
            Route::delete('/user/{user}', [AdminTeamController::class, 'remove'])->name('remove');
        });
        Route::get('/design-pictures', [\App\Http\Controllers\Admin\DesignPictureController::class, 'index'])->name('design.index');
        Route::post('/design-pictures', [\App\Http\Controllers\Admin\DesignPictureController::class, 'store'])->name('design.store');
        Route::delete('/design-pictures', [\App\Http\Controllers\Admin\DesignPictureController::class, 'destroy'])->name('design.destroy');
        Route::resource('portfolio', AdminPortfolioController::class)->except('show');
        Route::resource('products', AdminProductController::class)->except('show');
        Route::resource('showrooms', AdminShowroomController::class)->except('show');
        Route::resource('highlights', AdminHighlightController::class)->except('show');
    });
});
