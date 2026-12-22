<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PageController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\CaptchaController;
use App\Http\Controllers\SeoController;
use App\Http\Controllers\VisaController;

/*
|--------------------------------------------------------------------------
| SEO Optimized Frontend Routes
|--------------------------------------------------------------------------
*/

Route::controller(PageController::class)->group(function () {
    // Home
    Route::get('/', 'home')->name('home');
    
    // About
    Route::get('/about-kevin-thompson', 'about')->name('about');
    
    // Services
    Route::get('/agile-consulting-services', 'services')->name('services.training');
    
    // Training landing removed — its content now lives on /agile-consulting-services.
    // 301 the old landing URL so any external links / crawl equity pass across.
    Route::redirect('/agile-training-classes', '/agile-consulting-services', 301);
    // Individual class detail pages remain (linked from the Services page).
    Route::get('/agile-training-classes/{slug}', 'training')->name('training');
    
    // Resource Library (index) + dedicated resource pages
    Route::get('/agile-hardware-papers-and-presentations', 'papers')->name('papers');
    Route::get('/agile-hardware-papers-and-presentations/{slug}', 'showPaper')->name('papers.show');
    // Full-text HTML version of a document resource (only when one has been written)
    Route::get('/agile-hardware-papers-and-presentations/{slug}/read', 'readPaper')->name('papers.read');

    // Agile Hardware Development (single editable page; 404 until published)
    Route::get('/agile-hardware-development', 'agileHardware')->name('agile-hardware');

    // Previous Clients showcase
    Route::get('/clients', 'clients')->name('clients');

    // FAQ
    Route::get('/faq', 'faq')->name('faq');

    Route::get('/agile-insights-blog', 'blog')->name('blog');
    Route::get('/agile-insights-blog/{slug}', 'showBlog')->name('blog.show');
    Route::get('/podcasts-webinars', 'podcastsWebinars')->name('podcasts-webinars');

    // Legal Pages
    Route::get('/privacy-policy', 'privacy')->name('privacy');
    Route::get('/terms-conditions', 'terms')->name('terms');
});

// Contact Logic (Unified)
Route::controller(ContactController::class)->group(function () {
    Route::get('/contact-us', 'show')->name('contact'); // Render the form
    Route::post('/contact-us', 'store')
        ->middleware('throttle:contact') // IP rate limiting — see AppServiceProvider
        ->name('contact.store'); // Process the form
    Route::get('/thank-you', 'thankYou')->name('contact.thankyou'); // Post-submit confirmation (conversion tracking)
});

// CAPTCHA — refresh endpoint for the reusable <x-captcha /> component.
Route::get('/captcha/refresh', [CaptchaController::class, 'refresh'])
    ->middleware('throttle:30,1')
    ->name('captcha.refresh');


// Route::get('/visa/eater-sunday', [VisaController::class, 'showEasterSunday'])->name('visa.eater-sunday');

// SEO files — no session/cookie middleware so crawlers get clean public responses
Route::withoutMiddleware([
    \Illuminate\Session\Middleware\StartSession::class,
    \Illuminate\View\Middleware\ShareErrorsFromSession::class,
    \Illuminate\Cookie\Middleware\EncryptCookies::class,
    \Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse::class,
    \Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class,
    \App\Http\Middleware\TrackVisitor::class,
])->group(function () {
    Route::get('/robots.txt', [SeoController::class, 'robots'])->name('seo.robots');
    Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('seo.sitemap');
    Route::get('/llms.txt',    [SeoController::class, 'llms'])->name('seo.llms');
});