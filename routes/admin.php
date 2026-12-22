<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\DashboardController;
use App\Livewire\Admin\ProfileSettings;
use App\Livewire\Admin\ContactInquiries;
use App\Livewire\Admin\ConsultingServices;
use App\Livewire\Admin\TrainingClasses;
use App\Livewire\Admin\BlogPosts;
use App\Livewire\Admin\ManagePapers;
use App\Livewire\Admin\ManagePodcastsWebinars;
use App\Livewire\Admin\Clients;
use App\Livewire\Admin\Faqs;
use App\Livewire\Admin\VisitorAnalytics;
use App\Livewire\Admin\WelcomePageSettings;
use App\Livewire\Admin\ServicesPageSettings;
use App\Livewire\Admin\ContactPageSettings;
use App\Livewire\Admin\ThankYouPageSettings;
use App\Livewire\Admin\AboutPageSettings;
use App\Livewire\Admin\AgileHardwarePage;
use App\Livewire\Admin\PrivacyPageSettings;
use App\Livewire\Admin\TermsPageSettings;
use App\Livewire\Admin\PageHeaders;
use App\Livewire\Admin\CookieConsentSettings;
use App\Livewire\Admin\AppSettings;
/*
|--------------------------------------------------------------------------
| Admin Routes
|--------------------------------------------------------------------------
| Loaded by bootstrap/app.php.
| Prefix: '/admin' | Name: 'admin.' | Middleware: 'web', 'auth'
*/

// Dashboard Route (URL: /admin, Name: admin.dashboard)
Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
Route::get('/profile', ProfileSettings::class)->name('profile');
Route::get('/app-settings', AppSettings::class)->name('app-settings');
Route::get('/welcome-page', WelcomePageSettings::class)->name('welcome-page');
Route::get('/services-page', ServicesPageSettings::class)->name('services-page');
Route::get('/contact-page', ContactPageSettings::class)->name('contact-page');
Route::get('/thank-you-page', ThankYouPageSettings::class)->name('thank-you-page');
Route::get('/about-page', AboutPageSettings::class)->name('about-page');
Route::get('/agile-hardware-page', AgileHardwarePage::class)->name('agile-hardware-page');
Route::get('/privacy-page', PrivacyPageSettings::class)->name('privacy-page');
Route::get('/terms-page', TermsPageSettings::class)->name('terms-page');
Route::get('/page-headers', PageHeaders::class)->name('page-headers');
Route::get('/cookie-banner', CookieConsentSettings::class)->name('cookie-banner');

Route::get('/inquiries', ContactInquiries::class)->name('inquiries');
Route::get('/consulting-services', ConsultingServices::class)->name('services.index');

Route::get('/training-classes', TrainingClasses::class)->name('training.index');

Route::get('/papers', ManagePapers::class)->name('papers.index');

Route::get('/blog-posts', BlogPosts::class)->name('blog.index');

Route::get('/podcasts-webinars', ManagePodcastsWebinars::class)->name('podcasts-webinars');

Route::get('/clients', Clients::class)->name('clients.index');

Route::get('/faqs', Faqs::class)->name('faqs.index');

Route::get('/visitors', VisitorAnalytics::class)->name('visitors');


// Import from Word: .docx → HTML (+ its pictures) for the admin editors.
Route::post('/word-import', \App\Http\Controllers\Admin\WordImportController::class)->name('word-import');

// "Link list" in the editors' link dialog: the site's own pages as site-root paths.
Route::get('/link-list', \App\Http\Controllers\Admin\LinkListController::class)->name('link-list');

// Editor pictures (inserted, pasted or dropped): PNG, JPG, GIF, WebP, and SVG (sanitized).
Route::post('/tinymce-upload', \App\Http\Controllers\Admin\EditorImageController::class)->name('tinymce.upload');