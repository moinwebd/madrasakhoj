<?php

use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\BackupController;
use App\Http\Controllers\Admin\PremiumPlanController;
use App\Http\Controllers\Admin\PremiumRequestController;
use App\Http\Controllers\Admin\CoverImageController;
use App\Http\Controllers\Admin\CoverRequestController;
use App\Http\Controllers\Admin\LogoImageController;
use App\Http\Controllers\Admin\DuplicatesController;
use App\Http\Controllers\Admin\ImportController;
use App\Http\Controllers\Admin\LinkCheckController;
use App\Http\Controllers\Admin\RepresentativeController;
use App\Http\Controllers\Admin\UpdateRequestController;
use App\Http\Controllers\Admin\VerificationController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\CityController;
use App\Http\Controllers\ClaimController;
use App\Http\Controllers\ContactClickController;
use App\Http\Controllers\FavoriteController;
use App\Http\Controllers\ComparisonController;
use App\Http\Controllers\JobController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\LocationController;
use App\Http\Controllers\MadrasahController;
use App\Http\Controllers\NoticeController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\Representative\AccountController as RepAccountController;
use App\Http\Controllers\Representative\CoverRequestController as RepCoverRequestController;
use App\Http\Controllers\Representative\DashboardController as RepDashboardController;
use App\Http\Controllers\Representative\MadrasahController as RepMadrasahController;
use App\Http\Controllers\Representative\PremiumRequestController as RepPremiumRequestController;
use App\Http\Controllers\Representative\RepJobController;
use App\Http\Controllers\Representative\RepNoticeController;
use App\Http\Controllers\Representative\UpdateRequestController as RepUpdateRequestController;
use App\Http\Controllers\Representative\VerificationRequestController as RepVerificationRequestController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\SubmissionController;
use App\Http\Controllers\UnionController;
use App\Http\Controllers\UpazilaController;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Http\Controllers\AuthenticatedSessionController;
use Laravel\Fortify\Http\Controllers\ConfirmablePasswordController;
use Laravel\Fortify\Http\Controllers\ConfirmedPasswordStatusController;
use Laravel\Fortify\Http\Controllers\NewPasswordController;
use Laravel\Fortify\Http\Controllers\PasswordResetLinkController;

Route::get('/', [MadrasahController::class, 'home'])->name('home');

// Fortify auth routes — registered here explicitly because
// Fortify::ignoreRoutes() is set in FortifyServiceProvider (see
// that file). This mirrors Fortify's defaults exactly, except the
// two reset POSTs carry a 5-per-minute throttle (Fortify ships
// none) and the reset views are auth/forgot-password +
// auth/reset-password. Login is representative-only (admins are
// rejected in FortifyServiceProvider); logout is shared.
Route::get('/login', [AuthenticatedSessionController::class, 'create'])
    ->middleware('guest:web')->name('login');
Route::post('/login', [AuthenticatedSessionController::class, 'store'])
    ->middleware(['guest:web', 'throttle:login'])->name('login.store');
Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])
    ->middleware('auth:web')->name('logout');
Route::get('/forgot-password', [PasswordResetLinkController::class, 'create'])
    ->middleware('guest:web')->name('password.request');
Route::post('/forgot-password', [PasswordResetLinkController::class, 'store'])
    ->middleware(['guest:web', 'throttle:password-reset'])->name('password.email');
Route::get('/reset-password/{token}', [NewPasswordController::class, 'create'])
    ->middleware('guest:web')->name('password.reset');
Route::post('/reset-password', [NewPasswordController::class, 'store'])
    ->middleware(['guest:web', 'throttle:password-reset'])->name('password.update');
// Password confirmation (unused by the app today, kept so the
// route exists exactly as Fortify would register it).
Route::get('/user/confirm-password', [ConfirmablePasswordController::class, 'show'])
    ->middleware('auth:web')->name('password.confirm');
Route::post('/user/confirm-password', [ConfirmablePasswordController::class, 'store'])
    ->middleware(['auth:web', 'throttle:6,1'])->name('password.confirm.store');
Route::get('/user/confirmed-password-status', [ConfirmedPasswordStatusController::class, 'show'])
    ->middleware('auth:web')->name('password.confirmation');

// Offline fallback page for the PWA service worker (no DB needed).
Route::view('/offline', 'offline')->name('offline');

// Language switcher (বাংলা / English). Session + cookie based —
// no locale URL prefix, so existing SEO URLs and canonicals stay
// unchanged. Only bn/en are accepted (validated in the controller).
Route::post('/locale', [LocaleController::class, 'switch'])->middleware('throttle:30,1')->name('locale.switch');
Route::get('/madrasahs', [MadrasahController::class, 'index'])->name('madrasahs.index');
Route::get('/madrasahs/{slug}', [MadrasahController::class, 'show'])->name('madrasahs.show');
Route::get('/jela/{slug}', [MadrasahController::class, 'district'])->name('districts.show');

// Comparison — side-by-side table for 2 or 3 madrasahs (/tulona?ids[]=1&ids[]=2).
Route::get('/tulona', [ComparisonController::class, 'show'])->name('madrasahs.compare');

// Favorites — guest bookmarks, no accounts. IDs live in an encrypted
// cookie on the visitor's own browser; no personal data is stored.
Route::get('/pochondo', [FavoriteController::class, 'index'])->name('favorites.index');
Route::post('/madrasahs/{slug}/pochondo', [FavoriteController::class, 'toggle'])
    ->middleware('throttle:30,1')->name('favorites.toggle');

// Upazila + city pages (SEO): all 503 upazilas, 12 city-corporation cities.
Route::get('/upazila/{slug}', [UpazilaController::class, 'show'])->name('upazilas.show');

// Union pages (SEO): /union/{upazila-slug}-{union-slug}.
Route::get('/union/{slug}', [UnionController::class, 'show'])->name('unions.show');

// On-demand cascade endpoints (Union / Village — too many rows to
// embed in page HTML). Throttled, cached, id/name/slug only.
Route::get('/locations/unions', [LocationController::class, 'unions'])
    ->middleware('throttle:60,1')->name('locations.unions');
Route::get('/locations/villages', [LocationController::class, 'villages'])
    ->middleware('throttle:60,1')->name('locations.villages');
Route::get('/mohila-madrasa', [\App\Http\Controllers\MohilaController::class, 'index'])->name('mohila.index');
Route::get('/ebtedayee', [\App\Http\Controllers\EbtedayeeController::class, 'index'])->name('ebtedayee.index');
Route::get('/ebtedayee/{slug}', [\App\Http\Controllers\EbtedayeeController::class, 'district'])->name('ebtedayee.district');
Route::get('/mohila-madrasa/{slug}', [\App\Http\Controllers\MohilaController::class, 'district'])->name('mohila.district');
Route::get('/board/{slug}', [\App\Http\Controllers\BoardController::class, 'show'])->name('boards.show');
Route::get('/shohor/{slug}', [CityController::class, 'show'])->name('cities.show');

// Sitemap for Google Search Console.
Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap');

// Static pages (Privacy Policy + About) — public, indexable.
Route::get('/privacy-policy', [PageController::class, 'privacy'])->name('privacy.show');
Route::get('/about', [PageController::class, 'about'])->name('about.show');
Route::get('/contact', [PageController::class, 'contact'])->name('contact.show');
Route::post('/contact', [PageController::class, 'contactStore'])->middleware('throttle:5,10')->name('contact.store');

// Jobs (চাকরি) — admin-approved vacancies only.
Route::get('/chakri', [JobController::class, 'index'])->name('jobs.index');
Route::get('/chakri/{id}', [JobController::class, 'show'])->name('jobs.show');
Route::post('/chakri/{id}/abedon', [JobController::class, 'apply'])
    ->middleware('throttle:10,1')->name('jobs.apply');
Route::redirect('/jobs', '/chakri', 301);

// New madrasah submission — public form, saves as pending (admin reviews).
// Rate-limited: 10 submissions per minute per IP.
Route::get('/joma', [SubmissionController::class, 'create'])->name('submissions.create');
Route::post('/joma', [SubmissionController::class, 'store'])
    ->middleware('throttle:10,1')->name('submissions.store');

// Madrasah registration — a representative creates an account AND
// submits their madrasah in one form. Nothing is published: the
// submission stays pending until an admin approves it.
Route::get('/nibondhon', [\App\Http\Controllers\RepRegistrationController::class, 'create'])->name('rep.register');
Route::post('/nibondhon', [\App\Http\Controllers\RepRegistrationController::class, 'store'])
    ->middleware('throttle:10,1')->name('rep.register.store');

// Claim a profile — "এই প্রোফাইলটি আমার". Creates a pending claim only;
// it never changes the profile.
Route::get('/madrasahs/{slug}/dabi', [ClaimController::class, 'create'])->name('claims.create');
Route::post('/madrasahs/{slug}/dabi', [ClaimController::class, 'store'])
    ->middleware('throttle:10,1')->name('claims.store');
Route::get('/dabi-grohon/{submission}', [ClaimController::class, 'accept'])->name('claims.accept');
Route::post('/dabi-grohon/{submission}', [ClaimController::class, 'acceptStore'])
    ->middleware('throttle:10,1')->name('claims.accept.store');

// Reviews — public form, saves as pending (admin approves in the admin panel).
Route::post('/madrasahs/{slug}/review', [ReviewController::class, 'store'])
    ->middleware('throttle:10,1')->name('reviews.store');

// "তথ্য ভুল আছে?" — public wrong-info report on a profile. Saved as
// pending only; it never changes the profile (admin reviews it).
Route::post('/madrasahs/{slug}/tottho-bhul', [\App\Http\Controllers\ReportController::class, 'store'])
    ->middleware('throttle:10,1')->name('reports.store');

// Admission notice board — published notices only.
Route::get('/notices', [NoticeController::class, 'index'])->name('notices.index');

// Blog — parent guides (SEO), admin-managed.
Route::get('/blog', [\App\Http\Controllers\BlogController::class, 'index'])->name('blog.index');
Route::get('/blog/{slug}', [\App\Http\Controllers\BlogController::class, 'show'])->name('blog.show');
Route::redirect('/biggopti', '/notices', 301);

// Contact-click tracking (Phase 2 analytics): counts the click, then
// sends the visitor on to the phone / email / website itself.
Route::get('/madrasahs/{slug}/jogajog/{channel}', [ContactClickController::class, 'track'])
    ->middleware('throttle:20,1')->name('madrasahs.contact');

// In-app notifications — any logged-in user (admin or rep) sees
// ONLY their own (see NotificationController). Clicking one marks
// it read and goes to the related item.
Route::middleware(['auth'])->group(function () {
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::delete('/notifications/{notification}', [NotificationController::class, 'destroy'])->name('notifications.destroy');
    Route::get('/notifications/{notification}', [NotificationController::class, 'show'])->name('notifications.show');
});

// Legacy slug: the representative portal moved from /protinihi to
// /protinidhi (Moin, 11 Dec 2026). Old bookmarks keep working via
// these 301s. They sit ABOVE the new /protinidhi routes, which they
// cannot shadow (different first segment), and there is deliberately
// no redirect for the admin representative routes — those are
// POST/DELETE and admin-internal via route() helpers.
// "Awaiting approval" page for registered reps whose madrasah is
// still pending (or was rejected). Guarded by 'auth' only — a
// pending rep has no approved link yet, so the 'rep' middleware
// below would 403 them.
Route::redirect('/protinihi', '/protinidhi', 301);
Route::redirect('/protinihi/{any}', '/protinidhi/{any}', 301)->where('any', '.*');
Route::middleware(['auth'])->get('/protinidhi/apekkha', [\App\Http\Controllers\Representative\PendingController::class, 'index'])->name('rep.pending');

// Representative portal (Phase 2, /protinidhi). Login via /login;
// accounts come from registration (/nibondhon) or the admin.
// A rep may only touch THEIR OWN madrasah (MadrasahPolicy).
Route::middleware(['auth', 'rep'])->prefix('/protinidhi')->group(function () {
    Route::get('/', [RepDashboardController::class, 'index'])->name('rep.dashboard');
    // Profile update requests — never a direct edit. The list
    // (/halnagad/itihas) shows every request with its decision and
    // the admin's rejection reason; the form stays at /halnagad.
    Route::get('/madrasahs/{madrasah}/halnagad/itihas', [RepUpdateRequestController::class, 'index'])->name('rep.update-requests.index');
    Route::get('/madrasahs/{madrasah}/halnagad', [RepUpdateRequestController::class, 'create'])->name('rep.update-requests.create');
    Route::post('/madrasahs/{madrasah}/halnagad', [RepUpdateRequestController::class, 'store'])
        ->middleware('throttle:10,1')->name('rep.update-requests.store');
    // Cover-photo requests — pending until the admin approves.
    Route::post('/madrasahs/{madrasah}/cover', [RepCoverRequestController::class, 'store'])
        ->middleware('throttle:10,1')->name('rep.cover-requests.store');
    Route::delete('/madrasahs/{madrasah}/cover', [RepCoverRequestController::class, 'destroy'])
        ->middleware('throttle:10,1')->name('rep.cover-requests.destroy');
    // Logo requests — same pending-approval flow as covers.
    Route::post('/madrasahs/{madrasah}/logo', [RepCoverRequestController::class, 'storeLogo'])
        ->middleware('throttle:10,1')->name('rep.logo-requests.store');
    Route::delete('/madrasahs/{madrasah}/logo', [RepCoverRequestController::class, 'destroyLogo'])
        ->middleware('throttle:10,1')->name('rep.logo-requests.destroy');
    // Jobs for their own madrasah — saved as pending, admin approves.
    // Editing an approved job sends it back to pending for re-approval.
    Route::get('/madrasahs/{madrasah}/chakri/notun', [RepJobController::class, 'create'])->name('rep.jobs.create');
    Route::post('/madrasahs/{madrasah}/chakri', [RepJobController::class, 'store'])
        ->middleware('throttle:10,1')->name('rep.jobs.store');
    Route::get('/madrasahs/{madrasah}/chakri/{job}/sampadana', [RepJobController::class, 'edit'])->name('rep.jobs.edit');
    Route::put('/madrasahs/{madrasah}/chakri/{job}', [RepJobController::class, 'update'])
        ->middleware('throttle:10,1')->name('rep.jobs.update');
    Route::delete('/madrasahs/{madrasah}/chakri/{job}', [RepJobController::class, 'destroy'])
        ->middleware('throttle:10,1')->name('rep.jobs.destroy');
    // Notices for their own madrasah — saved as draft, admin publishes.
    // Only DRAFT notices can be edited or deleted by the rep.
    Route::get('/madrasahs/{madrasah}/notices/notun', [RepNoticeController::class, 'create'])->name('rep.notices.create');
    Route::post('/madrasahs/{madrasah}/notices', [RepNoticeController::class, 'store'])
        ->middleware('throttle:10,1')->name('rep.notices.store');
    Route::get('/madrasahs/{madrasah}/notices/{notice}/sampadana', [RepNoticeController::class, 'edit'])->name('rep.notices.edit');
    Route::put('/madrasahs/{madrasah}/notices/{notice}', [RepNoticeController::class, 'update'])
        ->middleware('throttle:10,1')->name('rep.notices.update');
    Route::delete('/madrasahs/{madrasah}/notices/{notice}', [RepNoticeController::class, 'destroy'])
        ->middleware('throttle:10,1')->name('rep.notices.destroy');
    // Representative dashboard redesign: separate pages instead of
    // one long dashboard page. Each item is its own route + page.
    // Madrasah information (read-only) and branding (logo + cover).
    Route::get('/madrasahs/{madrasah}', [RepMadrasahController::class, 'show'])->name('rep.madrasah.show');
    Route::get('/madrasahs/{madrasah}/branding', [RepMadrasahController::class, 'branding'])->name('rep.madrasah.branding');
    // Notices list + detail (registered after 'notun' so the literal
    // segment still wins; the id is numeric in any case).
    Route::get('/madrasahs/{madrasah}/notices', [RepNoticeController::class, 'index'])->name('rep.notices.index');
    Route::get('/madrasahs/{madrasah}/notices/{notice}', [RepNoticeController::class, 'show'])->whereNumber('notice')->name('rep.notices.show');
    // Job circulars list.
    Route::get('/madrasahs/{madrasah}/chakri', [RepJobController::class, 'index'])->name('rep.jobs.index');
    // Account: own profile (name) + password change. No madrasah in
    // the URL — the sidebar links use the rep's first madrasah.
    Route::get('/account', [RepAccountController::class, 'edit'])->name('rep.account.edit');
    Route::put('/account', [RepAccountController::class, 'update'])
        ->middleware('throttle:10,1')->name('rep.account.update');
    Route::get('/account/password', [RepAccountController::class, 'password'])->name('rep.account.password');
    Route::put('/account/password', [RepAccountController::class, 'passwordUpdate'])
        ->middleware('throttle:10,1')->name('rep.account.password.update');
    // Ask the admin to verify their madrasah.
    Route::post('/madrasahs/{madrasah}/jachai', [RepVerificationRequestController::class, 'store'])
        ->middleware('throttle:10,1')->name('rep.verification-requests.store');
    // Premium listing requests (advertising) — pending until the admin
    // verifies the bKash/Nagad payment by hand and approves. The list
    // (/premium/itihas) shows every request with its decision and the
    // admin's rejection reason; the form stays at /premium.
    Route::get('/madrasahs/{madrasah}/premium/itihas', [RepPremiumRequestController::class, 'index'])->name('rep.premium-requests.index');
    Route::get('/madrasahs/{madrasah}/premium', [RepPremiumRequestController::class, 'create'])->name('rep.premium-requests.create');
    Route::post('/madrasahs/{madrasah}/premium', [RepPremiumRequestController::class, 'store'])
        ->middleware('throttle:10,1')->name('rep.premium-requests.store');
    // Chat with the admin — one thread per madrasah (see
    // Representative\ChatController). Pending reps never reach
    // this: the 'rep' middleware above redirects them to rep.pending.
    Route::get('/madrasahs/{madrasah}/barta', [\App\Http\Controllers\Representative\ChatController::class, 'show'])->name('rep.chat.show');
    Route::post('/madrasahs/{madrasah}/barta', [\App\Http\Controllers\Representative\ChatController::class, 'store'])
        ->middleware('throttle:10,1')->name('rep.chat.store');
});

// Admin — the panel lives at a random slug from config('admin.path')
// (ADMIN_PATH in .env), NOT at /admin.
//
// - The slug root (GET /{slug}) is the DEDICATED admin login page
//   (AdminAuthController) — it is NOT the dashboard and NOT the
//   public /login. The dashboard lives at GET /{slug}/dashboard.
// - Only the 'admin' middleware guards the panel routes: guests are
//   redirected to the admin login page (with the intended URL saved,
//   so an admin lands back here after logging in), logged-in
//   non-admins get a 404 (the panel stays hidden from
//   representatives), and logged-in admins pass. There is deliberately
//   NO 'auth' middleware here — the 'admin' middleware itself handles
//   the guest redirect, so the login flow stays in one place.
Route::prefix('/'.config('admin.path', 'admin'))->group(function () {
    Route::get('/', [\App\Http\Controllers\Admin\AdminAuthController::class, 'show'])->name('admin.login');
    Route::post('/login', [\App\Http\Controllers\Admin\AdminAuthController::class, 'login'])->name('admin.login.store');
});

Route::middleware(['admin'])->prefix('/'.config('admin.path', 'admin'))->group(function () {
    Route::get('/dashboard', [AdminController::class, 'dashboard'])->name('admin.dashboard');

    // Admin profile & account settings (User Management → Admin
    // Profile and Settings → Account Settings link to this one page).
    Route::get('/profile', [\App\Http\Controllers\Admin\ProfileController::class, 'edit'])->name('admin.profile.edit');
    Route::put('/profile', [\App\Http\Controllers\Admin\ProfileController::class, 'update'])->name('admin.profile.update');
    // Security — recent admin login attempts (Settings → Security).
    Route::get('/security', [\App\Http\Controllers\Admin\SecurityController::class, 'index'])->name('admin.security.index');

    // Madrasah Management — separate table pages (not one giant page).
    // NOTE: the static segments below MUST stay above the
    // /madrasahs/{madrasah} detail route, or Laravel would match
    // "pending" as a madrasah id.
    Route::get('/madrasahs/pending', [\App\Http\Controllers\Admin\MadrasahManagementController::class, 'pending'])->name('admin.madrasahs.pending');
    Route::post('/madrasahs/bulk', [\App\Http\Controllers\Admin\MadrasahManagementController::class, 'bulk'])->name('admin.madrasahs.bulk');
    Route::get('/madrasahs/approved', [\App\Http\Controllers\Admin\MadrasahManagementController::class, 'approved'])->name('admin.madrasahs.approved');
    Route::get('/madrasahs/rejected', [\App\Http\Controllers\Admin\MadrasahManagementController::class, 'rejected'])->name('admin.madrasahs.rejected');
    Route::get('/madrasahs/claims', [\App\Http\Controllers\Admin\MadrasahManagementController::class, 'claims'])->name('admin.madrasahs.claims');
    Route::delete('/madrasahs/claims/{submission}', [\App\Http\Controllers\Admin\MadrasahManagementController::class, 'destroyClaim'])->name('admin.madrasahs.claims.destroy');
    Route::get('/madrasahs/reports', [\App\Http\Controllers\Admin\MadrasahManagementController::class, 'reports'])->name('admin.madrasahs.reports');
    Route::post('/reports/{report}/resolve', [\App\Http\Controllers\Admin\MadrasahManagementController::class, 'resolveReport'])->name('admin.reports.resolve');
    Route::post('/reports/{report}/reject', [\App\Http\Controllers\Admin\MadrasahManagementController::class, 'rejectReport'])->name('admin.reports.reject');
    Route::get('/madrasahs/{madrasah}/sampadana', [\App\Http\Controllers\Admin\MadrasahManagementController::class, 'edit'])->name('admin.madrasahs.edit');
    Route::put('/madrasahs/{madrasah}', [\App\Http\Controllers\Admin\MadrasahManagementController::class, 'update'])->name('admin.madrasahs.update');
    Route::delete('/madrasahs/{madrasah}', [\App\Http\Controllers\Admin\MadrasahManagementController::class, 'destroy'])->name('admin.madrasahs.destroy');

    // Content Management — real index pages (not dashboard anchors).
    Route::get('/notices', [NoticeController::class, 'manage'])->name('admin.notices.index');
    Route::get('/chakri', [\App\Http\Controllers\Admin\JobAdminController::class, 'index'])->name('admin.jobs.index');
    // Blog posts (draft/published).
    Route::get('/blog', [\App\Http\Controllers\Admin\BlogAdminController::class, 'index'])->name('admin.blog.index');
    Route::get('/blog/create', [\App\Http\Controllers\Admin\BlogAdminController::class, 'create'])->name('admin.blog.create');
    Route::post('/blog', [\App\Http\Controllers\Admin\BlogAdminController::class, 'store'])->name('admin.blog.store');
    Route::get('/blog/{post}/sampadana', [\App\Http\Controllers\Admin\BlogAdminController::class, 'edit'])->name('admin.blog.edit');
    Route::put('/blog/{post}', [\App\Http\Controllers\Admin\BlogAdminController::class, 'update'])->name('admin.blog.update');
    Route::delete('/blog/{post}', [\App\Http\Controllers\Admin\BlogAdminController::class, 'destroy'])->name('admin.blog.destroy');
    // User Management — all representative links.
    Route::get('/protinidhi', [\App\Http\Controllers\Admin\RepresentativeController::class, 'index'])->name('admin.representatives.index');
    Route::post('/submissions/{submission}/approve', [AdminController::class, 'approveSubmission'])->name('admin.submissions.approve');
    Route::post('/submissions/{submission}/reject', [AdminController::class, 'rejectSubmission'])->name('admin.submissions.reject');
    Route::delete('/submissions/{submission}', [AdminController::class, 'destroySubmission'])->name('admin.submissions.destroy');
    Route::post('/madrasahs/{madrasah}/verify', [AdminController::class, 'verifyMadrasah'])->name('admin.madrasahs.verify');
    Route::post('/jobs/{job}/approve', [AdminController::class, 'approveJob'])->name('admin.jobs.approve');
    Route::post('/jobs/{job}/reject', [AdminController::class, 'rejectJob'])->name('admin.jobs.reject');
    Route::post('/applications/{application}/reviewed', [AdminController::class, 'markApplicationReviewed'])->name('admin.applications.reviewed');
    Route::post('/reviews/{review}/approve', [AdminController::class, 'approveReview'])->name('admin.reviews.approve');
    Route::post('/reviews/{review}/reject', [AdminController::class, 'rejectReview'])->name('admin.reviews.reject');
    Route::get('/notices/create', [NoticeController::class, 'create'])->name('admin.notices.create');
    Route::post('/notices', [NoticeController::class, 'store'])->name('admin.notices.store');
    // Publish / reject notices (representative notices arrive as drafts).
    Route::post('/notices/{notice}/publish', [NoticeController::class, 'publish'])->name('admin.notices.publish');
    Route::post('/notices/{notice}/reject', [NoticeController::class, 'reject'])->name('admin.notices.reject');

    // Phase 2 — Representative portal (admin side).
    // Link / unlink a representative (admin creates the account).
    Route::post('/madrasahs/{madrasah}/protinidhi', [RepresentativeController::class, 'store'])->name('admin.representatives.store');
    Route::delete('/madrasahs/{madrasah}/protinidhi/{representative}', [RepresentativeController::class, 'destroy'])->name('admin.representatives.destroy');
    // Chat with representatives — one thread per madrasah (see
    // Admin\ChatController). The inbox lists only madrasahs that
    // have messages; a madrasah with no chat yet has no row.
    Route::get('/barta', [\App\Http\Controllers\Admin\ChatController::class, 'index'])->name('admin.chat.index');
    Route::get('/barta/{madrasah}', [\App\Http\Controllers\Admin\ChatController::class, 'show'])->name('admin.chat.show');
    Route::post('/barta/{madrasah}', [\App\Http\Controllers\Admin\ChatController::class, 'store'])
        ->middleware('throttle:10,1')->name('admin.chat.store');
    // Review profile update requests.
    Route::get('/update-requests', [UpdateRequestController::class, 'index'])->name('admin.update-requests.index');
    Route::post('/update-requests/{updateRequest}/approve', [UpdateRequestController::class, 'approve'])->name('admin.update-requests.approve');
    Route::post('/update-requests/{updateRequest}/reject', [UpdateRequestController::class, 'reject'])->name('admin.update-requests.reject');
    // Review cover-photo requests.
    Route::get('/cover-requests', [CoverRequestController::class, 'index'])->name('admin.cover-requests.index');
    Route::post('/cover-requests/{coverRequest}/approve', [CoverRequestController::class, 'approve'])->name('admin.cover-requests.approve');
    Route::post('/cover-requests/{coverRequest}/reject', [CoverRequestController::class, 'reject'])->name('admin.cover-requests.reject');
    // Decline a verification request (approving happens by verifying
    // the madrasah — see AdminController::verifyMadrasah).
    Route::post('/verification-requests/{verificationRequest}/reject', [VerificationController::class, 'rejectVerificationRequest'])->name('admin.verification-requests.reject');

    // Phase 3 — Advanced Admin Management.
    // All madrasahs: searchable/filterable admin table (read-only list).
    Route::get('/madrasahs', [AdminController::class, 'madrasahs'])->name('admin.madrasahs.index');
    // Verification center: unverified + recently verified + history.
    Route::get('/jachai', [VerificationController::class, 'index'])->name('admin.verification.index');
    Route::get('/madrasahs/{madrasah}', [VerificationController::class, 'show'])->name('admin.madrasahs.show');
    Route::post('/madrasahs/{madrasah}/unverify', [VerificationController::class, 'unverify'])->name('admin.madrasahs.unverify');
    // Map coordinates (admin only — reps propose them via update requests).
    Route::post('/madrasahs/{madrasah}/coordinates', [VerificationController::class, 'updateCoordinates'])
        ->middleware('throttle:10,1')->name('admin.madrasahs.coordinates');
    // Cover image: ONE compressed photo per madrasah (admin-only).
    Route::post('/madrasahs/{madrasah}/cover', [CoverImageController::class, 'store'])
        ->middleware('throttle:10,1')->name('admin.madrasahs.cover.store');
    Route::delete('/madrasahs/{madrasah}/cover', [CoverImageController::class, 'destroy'])
        ->middleware('throttle:10,1')->name('admin.madrasahs.cover.destroy');
    // Madrasah logo: ONE logo per madrasah (admin-only).
    Route::post('/madrasahs/{madrasah}/logo', [LogoImageController::class, 'store'])
        ->middleware('throttle:10,1')->name('admin.madrasahs.logo.store');
    Route::delete('/madrasahs/{madrasah}/logo', [LogoImageController::class, 'destroy'])
        ->middleware('throttle:10,1')->name('admin.madrasahs.logo.destroy');
    // Duplicate report.
    Route::get('/duplicates', [DuplicatesController::class, 'index'])->name('admin.duplicates.index');
    // Admin activity log.
    Route::get('/karjokolap', [ActivityLogController::class, 'index'])->name('admin.activity.index');
    // Bulk CSV import / export.
    Route::get('/amdani', [ImportController::class, 'create'])->name('admin.import.create');
    Route::post('/amdani/preview', [ImportController::class, 'preview'])
        ->middleware('throttle:10,1')->name('admin.import.preview');
    Route::post('/amdani/confirm', [ImportController::class, 'confirm'])
        ->middleware('throttle:10,1')->name('admin.import.confirm');
    Route::get('/roptani', [ImportController::class, 'export'])->name('admin.export');
    // Premium listings (advertising): dashboard-controlled plans +
    // manual-payment requests. Prices live in the plans table.
    Route::get('/premium-plans', [PremiumPlanController::class, 'index'])->name('admin.premium-plans.index');
    Route::get('/premium-plans/notun', [PremiumPlanController::class, 'create'])->name('admin.premium-plans.create');
    Route::post('/premium-plans', [PremiumPlanController::class, 'store'])->name('admin.premium-plans.store');
    Route::get('/premium-plans/{premiumPlan}/sampadana', [PremiumPlanController::class, 'edit'])->name('admin.premium-plans.edit');
    Route::put('/premium-plans/{premiumPlan}', [PremiumPlanController::class, 'update'])->name('admin.premium-plans.update');
    Route::post('/premium-plans/{premiumPlan}/toggle', [PremiumPlanController::class, 'toggle'])->name('admin.premium-plans.toggle');
    Route::get('/premium-requests', [PremiumRequestController::class, 'index'])->name('admin.premium-requests.index');
    Route::get('/premium-requests/notun', [PremiumRequestController::class, 'create'])->name('admin.premium-requests.create');
    Route::post('/premium-requests', [PremiumRequestController::class, 'store'])->name('admin.premium-requests.store');
    Route::post('/premium-requests/{premiumRequest}/approve', [PremiumRequestController::class, 'approve'])->name('admin.premium-requests.approve');
    Route::post('/premium-requests/{premiumRequest}/reject', [PremiumRequestController::class, 'reject'])->name('admin.premium-requests.reject');
    // Broken-link report (results come from the check-links command only).
    Route::get('/link', [LinkCheckController::class, 'index'])->name('admin.links.index');
    // Backup & restore.
    Route::get('/backup', [BackupController::class, 'index'])->name('admin.backups.index');
    Route::post('/backup', [BackupController::class, 'create'])->name('admin.backups.create');
    Route::get('/backup/{name}/download', [BackupController::class, 'download'])->name('admin.backups.download');
    Route::post('/backup/restore', [BackupController::class, 'restoreUpload'])
        ->middleware('throttle:5,1')->name('admin.backups.restore');
});
