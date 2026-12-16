<?php

use App\Http\Controllers\Admin\AnnouncementController as AdminAnnouncementController;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\BudgetController as AdminBudgetController;
use App\Http\Controllers\Admin\ComplaintManagementController;
use App\Http\Controllers\Admin\ContactMessageController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DevelopmentWorkController;
use App\Http\Controllers\Admin\DocumentController as AdminDocumentController;
use App\Http\Controllers\Admin\EventController as AdminEventController;
use App\Http\Controllers\Admin\GalleryController as AdminGalleryController;
use App\Http\Controllers\Admin\ImportController;
use App\Http\Controllers\Admin\LetterManagementController;
use App\Http\Controllers\Admin\NewsCategoryController;
use App\Http\Controllers\Admin\NewsController as AdminNewsController;
use App\Http\Controllers\Admin\OfficialController;
use App\Http\Controllers\Admin\PotentialController as AdminPotentialController;
use App\Http\Controllers\Admin\PpidController;
use App\Http\Controllers\Admin\ProfileManagementController;
use App\Http\Controllers\Admin\RegionController;
use App\Http\Controllers\Admin\RoleManagementController;
use App\Http\Controllers\Admin\ServiceGuideController;
use App\Http\Controllers\Admin\SettingAndAuditController;
use App\Http\Controllers\Admin\StatisticsController as AdminStatisticsController;
use App\Http\Controllers\Admin\UmkmController;
use App\Http\Controllers\Admin\UserManagementController;
use App\Http\Controllers\Admin\VideoController as AdminVideoController;
use App\Http\Controllers\Public\AnnouncementController;
use App\Http\Controllers\Public\BudgetTransparencyController;
use App\Http\Controllers\Public\ComplaintController;
use App\Http\Controllers\Public\ContactController;
use App\Http\Controllers\Public\DevelopmentController;
use App\Http\Controllers\Public\DocumentController;
use App\Http\Controllers\Public\EventController;
use App\Http\Controllers\Public\GalleryController;
use App\Http\Controllers\Public\HomeController;
use App\Http\Controllers\Public\LetterApplicationController;
use App\Http\Controllers\Public\NewsController;
use App\Http\Controllers\Public\PotentialController;
use App\Http\Controllers\Public\ProfileController;
use App\Http\Controllers\Public\SearchController;
use App\Http\Controllers\Public\SeoController;
use App\Http\Controllers\Public\ServiceAndPpidController;
use App\Http\Controllers\Public\StatisticsController;
use App\Http\Middleware\RememberAdminListUrl;
use Illuminate\Support\Facades\Route;

Route::middleware('public.headers')->group(function (): void {
    Route::get('/', HomeController::class)->name('home');

    Route::prefix('profil')->name('profil.')->group(function (): void {
        Route::get('/', fn () => redirect()->route('profil.sejarah'));
        Route::get('/sejarah', [ProfileController::class, 'sejarah'])->name('sejarah');
        Route::get('/geografis-demografis', [ProfileController::class, 'geografisDemografis'])->name('geografis');
        Route::get('/visi-misi', [ProfileController::class, 'visiMisi'])->name('visi-misi');
        Route::get('/pemerintahan', [ProfileController::class, 'pemerintahan'])->name('pemerintahan');
        Route::get('/wilayah', [ProfileController::class, 'wilayah'])->name('wilayah');
        Route::get('/peta', [ProfileController::class, 'peta'])->name('peta');
    });

    Route::prefix('informasi')->name('informasi.')->group(function (): void {
        Route::get('/', fn () => redirect()->route('informasi.berita.index'));
        Route::get('/berita', [NewsController::class, 'index'])->name('berita.index');
        Route::get('/berita/{slug}', [NewsController::class, 'show'])->name('berita.show');
        Route::get('/pengumuman', [AnnouncementController::class, 'index'])->name('pengumuman.index');
        Route::get('/pengumuman/{slug}', [AnnouncementController::class, 'show'])->name('pengumuman.show');
        Route::get('/agenda', [EventController::class, 'index'])->name('agenda.index');
        Route::get('/agenda/{slug}', [EventController::class, 'show'])->name('agenda.show');
    });

    Route::get('/kontak', [ContactController::class, 'show'])->name('kontak');
    Route::post('/kontak', [ContactController::class, 'store'])
        ->middleware('throttle:public-contact')
        ->name('kontak.store');
    Route::get('/kebijakan-privasi', [ContactController::class, 'privacyPolicy'])->name('kebijakan-privasi');

    // Panduan Persyaratan Layanan Surat & Portal PPID Desa (Tanpa Meminta/Menyimpan NIK)
    Route::get('/layanan-warga', [ServiceAndPpidController::class, 'guides'])->name('layanan.index');
    Route::get('/layanan-warga/{slug}', [ServiceAndPpidController::class, 'showGuide'])->name('layanan.show');
    Route::get('/ppid', [ServiceAndPpidController::class, 'ppid'])->name('ppid.index');

    // Pelayanan Masyarakat: Pengajuan Surat Online (12 Jenis Surat Desa) - Tanpa Pelacakan Publik
    Route::prefix('pelayanan')->name('pelayanan.surat.')->group(function (): void {
        Route::get('/pengajuan-surat', [LetterApplicationController::class, 'index'])
            ->name('index');
        Route::get('/pengajuan-surat/{slug}', [LetterApplicationController::class, 'create'])
            ->name('create');
        Route::post('/pengajuan-surat/{slug}', [LetterApplicationController::class, 'store'])
            ->middleware('throttle:letter-submit')
            ->name('store');
        Route::get('/verifikasi/{verificationCode}', [LetterApplicationController::class, 'verify'])
            ->name('verify');
    });

    // Pelayanan Masyarakat: Pengaduan & Aspirasi Warga (Tanpa Pelacakan Publik)
    Route::prefix('pelayanan/pengaduan')->name('pelayanan.pengaduan.')->group(function (): void {
        Route::get('/', [ComplaintController::class, 'index'])
            ->name('index');
        Route::post('/', [ComplaintController::class, 'store'])
            ->middleware('throttle:complaint-submit')
            ->name('store');
    });

    Route::get('/pencarian', [SearchController::class, 'index'])
        ->middleware('throttle:public-search')
        ->name('pencarian');

    Route::get('/statistik', [StatisticsController::class, 'index'])->name('statistik.index');
    Route::get('/pembangunan-desa', DevelopmentController::class)->name('pembangunan.index');
    Route::get('/pembangunan-desa/realisasi', [DevelopmentController::class, 'realisasi'])->name('pembangunan.realisasi');
    Route::get('/pembangunan-desa/realisasi/{slug}', [DevelopmentController::class, 'showWork'])->name('pembangunan.realisasi.show');
    Route::get('/pembangunan-desa/anggaran', [BudgetTransparencyController::class, 'index'])->name('pembangunan.anggaran');

    Route::get('/potensi', [PotentialController::class, 'index'])->name('potensi.index');
    Route::get('/potensi/umkm', [PotentialController::class, 'umkmIndex'])->name('potensi.umkm.index');
    Route::get('/potensi/umkm/{slug}', [PotentialController::class, 'umkmShow'])->name('potensi.umkm.show');
    Route::get('/potensi/produk/{slug}', [PotentialController::class, 'productShow'])->name('potensi.produk.show');

    // Galeri Foto & Video Desa (/galeri/video wajib sebelum /galeri/{slug})
    Route::get('/galeri', [GalleryController::class, 'index'])->name('galeri.index');
    Route::get('/galeri/video', [GalleryController::class, 'videos'])->name('galeri.video');
    Route::get('/galeri/{slug}', [GalleryController::class, 'show'])->name('galeri.show');

    // Dokumen Publik (file berada pada disk private, dilayani Controller tervalidasi)
    Route::get('/dokumen-publik', [DocumentController::class, 'index'])->name('dokumen.index');
    Route::get('/dokumen-publik/{slug}', [DocumentController::class, 'show'])->name('dokumen.show');
    Route::get('/dokumen-publik/{slug}/unduh', [DocumentController::class, 'download'])
        ->middleware('throttle:public-download')
        ->name('dokumen.unduh');

    Route::get('/robots.txt', [SeoController::class, 'robots'])->name('seo.robots');
    Route::get('/sitemap', [SeoController::class, 'sitemapPage'])->name('seo.sitemap.page');
    Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('seo.sitemap');
});

Route::prefix('admin')->name('admin.')->middleware('admin.headers')->group(function (): void {
    Route::middleware('guest:admin')->group(function (): void {
        Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
        Route::post('/login', [AuthController::class, 'login'])
            ->middleware('throttle:admin-login')
            ->name('login.attempt');
        Route::get('/forgot-password', [AuthController::class, 'showForgotPasswordForm'])->name('password.request');
        Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])
            ->middleware('throttle:admin-login')
            ->name('password.email');
        Route::get('/reset-password/{token}', [AuthController::class, 'showResetPasswordForm'])->name('password.reset');
        Route::post('/reset-password', [AuthController::class, 'resetPassword'])
            ->middleware('throttle:admin-login')
            ->name('password.update');
    });

    Route::middleware(['auth:admin', 'admin.active', RememberAdminListUrl::class])->group(function (): void {
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
        Route::get('/', DashboardController::class)->name('dashboard');

        // Subfase 1.2: Profil, Sambutan, Sejarah, Visi-Misi
        Route::middleware('permission:village_profile.manage')->group(function (): void {
            Route::get('/profil', [ProfileManagementController::class, 'editProfile'])->name('profil.edit');
            Route::put('/profil', [ProfileManagementController::class, 'updateProfile'])->name('profil.update');

            Route::get('/sejarah', [ProfileManagementController::class, 'editHistory'])->name('sejarah.edit');
            Route::put('/sejarah', [ProfileManagementController::class, 'updateHistory'])->name('sejarah.update');
            Route::post('/sejarah/tonggak', [ProfileManagementController::class, 'storeMilestone'])->name('sejarah.milestones.store');
            Route::delete('/sejarah/tonggak/{milestone}', [ProfileManagementController::class, 'destroyMilestone'])->name('sejarah.milestones.destroy');

            Route::get('/visi-misi', [ProfileManagementController::class, 'visionsIndex'])->name('visi-misi.index');
            Route::post('/visi-misi', [ProfileManagementController::class, 'storeVision'])->name('visi-misi.store');
            Route::put('/visi-misi/{vision}', [ProfileManagementController::class, 'updateVision'])->name('visi-misi.update');
        });

        // Sambutan Kepala Desa
        Route::prefix('sambutan')->name('sambutan.')->group(function (): void {
            Route::get('/', [ProfileManagementController::class, 'greetingsIndex'])
                ->middleware('permission:greetings.manage|greetings.publish')
                ->name('index');
            Route::get('/buat', [ProfileManagementController::class, 'createGreeting'])
                ->middleware('permission:greetings.manage')
                ->name('create');
            Route::post('/', [ProfileManagementController::class, 'storeGreeting'])
                ->middleware('permission:greetings.manage')
                ->name('store');
            Route::get('/{greeting}/edit', [ProfileManagementController::class, 'editGreeting'])
                ->middleware('permission:greetings.manage')
                ->name('edit');
            Route::put('/{greeting}', [ProfileManagementController::class, 'updateGreeting'])
                ->middleware('permission:greetings.manage')
                ->name('update');
            Route::post('/{greeting}/review', [ProfileManagementController::class, 'reviewGreeting'])
                ->middleware('permission:greetings.publish')
                ->name('review');
        });

        // Perangkat Desa & Jabatan
        Route::prefix('perangkat')->name('perangkat.')->middleware('permission:officials.manage')->group(function (): void {
            Route::get('/', [OfficialController::class, 'index'])->name('index');
            Route::post('/jabatan', [OfficialController::class, 'storePosition'])->name('positions.store');
            Route::post('/', [OfficialController::class, 'storeOfficial'])->name('store');
            Route::put('/{official}', [OfficialController::class, 'updateOfficial'])->name('update');
            Route::delete('/{official}', [OfficialController::class, 'destroyOfficial'])->name('destroy');
        });

        // Wilayah & Batas Desa
        Route::prefix('wilayah')->name('wilayah.')->middleware('permission:regions.manage')->group(function (): void {
            Route::get('/', [RegionController::class, 'index'])->name('index');
            Route::post('/unit', [RegionController::class, 'storeUnit'])->name('units.store');
            Route::put('/unit/{unit}', [RegionController::class, 'updateUnit'])->name('units.update');
            Route::put('/batas', [RegionController::class, 'updateBoundaries'])->name('boundaries.update');
        });

        // Pesan Kontak Opsional
        Route::prefix('kontak')->name('kontak.')->group(function (): void {
            Route::get('/', [ContactMessageController::class, 'index'])
                ->middleware('permission:contact_messages.view|contact_messages.manage')
                ->name('index');
            Route::patch('/{contactMessage}/status', [ContactMessageController::class, 'updateStatus'])
                ->middleware('permission:contact_messages.manage')
                ->name('status');
        });

        // Subfase 1.3: Berita & Kategori
        Route::prefix('berita')->name('berita.')->group(function (): void {
            Route::get('/', [AdminNewsController::class, 'index'])
                ->middleware('permission:news.view|news.create|news.update|news.review|news.publish')
                ->name('index');
            Route::get('/buat', [AdminNewsController::class, 'create'])
                ->middleware('permission:news.create')
                ->name('create');
            Route::post('/', [AdminNewsController::class, 'store'])
                ->middleware('permission:news.create')
                ->name('store');
            Route::get('/{news}/edit', [AdminNewsController::class, 'edit'])
                ->middleware('permission:news.update|news.publish')
                ->name('edit');
            Route::put('/{news}', [AdminNewsController::class, 'update'])
                ->middleware('permission:news.update|news.publish')
                ->name('update');
            Route::get('/{news}/preview', [NewsController::class, 'preview'])
                ->middleware('permission:news.view|news.create|news.update|news.review|news.publish')
                ->name('preview');
            Route::post('/{news}/review', [AdminNewsController::class, 'review'])
                ->middleware('permission:news.review|news.publish|news.archive')
                ->name('review');
            Route::delete('/{news}', [AdminNewsController::class, 'destroy'])
                ->middleware('permission:news.archive|news.publish')
                ->name('destroy');

            Route::prefix('kategori')->name('kategori.')
                ->middleware('permission:news.create|news.update|news.publish')
                ->group(function (): void {
                    Route::get('/', [NewsCategoryController::class, 'index'])->name('index');
                    Route::post('/', [NewsCategoryController::class, 'store'])->name('store');
                    Route::put('/{category}', [NewsCategoryController::class, 'update'])->name('update');
                    Route::delete('/{category}', [NewsCategoryController::class, 'destroy'])->name('destroy');
                });
        });

        // Subfase 1.3: Pengumuman Resmi
        Route::prefix('pengumuman')->name('pengumuman.')->group(function (): void {
            Route::get('/', [AdminAnnouncementController::class, 'index'])
                ->middleware('permission:announcements.manage|announcements.publish')
                ->name('index');
            Route::get('/buat', [AdminAnnouncementController::class, 'create'])
                ->middleware('permission:announcements.manage')
                ->name('create');
            Route::post('/', [AdminAnnouncementController::class, 'store'])
                ->middleware('permission:announcements.manage')
                ->name('store');
            Route::get('/{announcement}/edit', [AdminAnnouncementController::class, 'edit'])
                ->middleware('permission:announcements.manage|announcements.publish')
                ->name('edit');
            Route::put('/{announcement}', [AdminAnnouncementController::class, 'update'])
                ->middleware('permission:announcements.manage|announcements.publish')
                ->name('update');
            Route::post('/{announcement}/review', [AdminAnnouncementController::class, 'review'])
                ->middleware('permission:announcements.publish')
                ->name('review');
            Route::delete('/{announcement}', [AdminAnnouncementController::class, 'destroy'])
                ->middleware('permission:announcements.publish')
                ->name('destroy');
        });

        // Subfase 1.3: Agenda Kegiatan
        Route::prefix('agenda')->name('agenda.')->middleware('permission:events.manage')->group(function (): void {
            Route::get('/', [AdminEventController::class, 'index'])->name('index');
            Route::get('/buat', [AdminEventController::class, 'create'])->name('create');
            Route::post('/', [AdminEventController::class, 'store'])->name('store');
            Route::get('/{event}/edit', [AdminEventController::class, 'edit'])->name('edit');
            Route::put('/{event}', [AdminEventController::class, 'update'])->name('update');
            Route::delete('/{event}', [AdminEventController::class, 'destroy'])->name('destroy');
        });

        // Subfase 1.4: Statistik Agregat
        Route::prefix('statistik')->name('statistik.')->group(function (): void {
            Route::get('/', [AdminStatisticsController::class, 'index'])
                ->middleware('permission:statistics.view|statistics.create|statistics.update|statistics.review|statistics.publish')
                ->name('index');
            Route::get('/buat', [AdminStatisticsController::class, 'create'])
                ->middleware('permission:statistics.create')
                ->name('create');
            Route::post('/', [AdminStatisticsController::class, 'store'])
                ->middleware('permission:statistics.create')
                ->name('store');
            Route::get('/{snapshot}/edit', [AdminStatisticsController::class, 'edit'])
                ->middleware('permission:statistics.update|statistics.publish')
                ->name('edit');
            Route::put('/{snapshot}', [AdminStatisticsController::class, 'update'])
                ->middleware('permission:statistics.update|statistics.publish')
                ->name('update');
            Route::post('/{snapshot}/review', [AdminStatisticsController::class, 'review'])
                ->middleware('permission:statistics.review|statistics.publish')
                ->name('review');
            Route::post('/{snapshot}/rincian', [AdminStatisticsController::class, 'storeBreakdown'])
                ->middleware('permission:statistics.create|statistics.update|statistics.publish')
                ->name('breakdowns.store');
            Route::put('/{snapshot}/rincian/{breakdown}', [AdminStatisticsController::class, 'updateBreakdown'])
                ->middleware('permission:statistics.update|statistics.publish')
                ->name('breakdowns.update');
            Route::delete('/{snapshot}/rincian/{breakdown}', [AdminStatisticsController::class, 'destroyBreakdown'])
                ->middleware('permission:statistics.update|statistics.publish')
                ->name('breakdowns.destroy');
        });

        // Penggunaan Anggaran & Transparansi APBDes
        Route::prefix('anggaran')->name('anggaran.')->group(function (): void {
            Route::get('/', [AdminBudgetController::class, 'index'])
                ->middleware('permission:budgets.view|budgets.create|budgets.update|budgets.review|budgets.publish')
                ->name('index');
            Route::get('/buat', [AdminBudgetController::class, 'create'])
                ->middleware('permission:budgets.create|budgets.publish')
                ->name('create');
            Route::post('/', [AdminBudgetController::class, 'store'])
                ->middleware('permission:budgets.create|budgets.publish')
                ->name('store');
            Route::get('/{budget}/edit', [AdminBudgetController::class, 'edit'])
                ->middleware('permission:budgets.view|budgets.update|budgets.review|budgets.publish')
                ->name('edit');
            Route::put('/{budget}', [AdminBudgetController::class, 'update'])
                ->middleware('permission:budgets.update|budgets.publish')
                ->name('update');
            Route::post('/{budget}/review', [AdminBudgetController::class, 'review'])
                ->middleware('permission:budgets.review|budgets.publish')
                ->name('review');
            Route::post('/{budget}/pos', [AdminBudgetController::class, 'storeEntry'])
                ->middleware('permission:budgets.create|budgets.update|budgets.publish')
                ->name('entries.store');
            Route::put('/{budget}/pos/{entry}', [AdminBudgetController::class, 'updateEntry'])
                ->middleware('permission:budgets.update|budgets.publish')
                ->name('entries.update');
            Route::delete('/{budget}/pos/{entry}', [AdminBudgetController::class, 'destroyEntry'])
                ->middleware('permission:budgets.update|budgets.publish')
                ->name('entries.destroy');
        });

        // Monitoring Realisasi Pembangunan (Modul Lanjutan Opsional)
        Route::prefix('proyek-pembangunan')->name('pembangunan.')->group(function (): void {
            Route::get('/', [DevelopmentWorkController::class, 'index'])
                ->middleware('permission:works.view|works.create|works.update|works.review|works.publish')
                ->name('index');
            Route::get('/buat', [DevelopmentWorkController::class, 'create'])
                ->middleware('permission:works.create|works.publish')
                ->name('create');
            Route::post('/', [DevelopmentWorkController::class, 'store'])
                ->middleware('permission:works.create|works.publish')
                ->name('store');
            Route::get('/{work}/edit', [DevelopmentWorkController::class, 'edit'])
                ->middleware('permission:works.view|works.update|works.review|works.publish')
                ->name('edit');
            Route::put('/{work}', [DevelopmentWorkController::class, 'update'])
                ->middleware('permission:works.update|works.publish')
                ->name('update');
            Route::post('/{work}/review', [DevelopmentWorkController::class, 'review'])
                ->middleware('permission:works.review|works.publish')
                ->name('review');
            Route::post('/{work}/progres', [DevelopmentWorkController::class, 'storeUpdate'])
                ->middleware('permission:works.create|works.update|works.publish')
                ->name('updates.store');
            Route::delete('/{work}/progres/{update}', [DevelopmentWorkController::class, 'destroyUpdate'])
                ->middleware('permission:works.update|works.publish')
                ->name('updates.destroy');
        });

        // Panduan Layanan Administrasi Warga & Portal PPID Desa
        Route::prefix('layanan-warga')->name('layanan.')->group(function (): void {
            Route::get('/', [ServiceGuideController::class, 'index'])
                ->middleware('permission:services.view|services.manage|services.publish')
                ->name('index');
            Route::get('/buat', [ServiceGuideController::class, 'create'])
                ->middleware('permission:services.manage|services.publish')
                ->name('create');
            Route::post('/', [ServiceGuideController::class, 'store'])
                ->middleware('permission:services.manage|services.publish')
                ->name('store');
            Route::get('/{guide}/edit', [ServiceGuideController::class, 'edit'])
                ->middleware('permission:services.view|services.manage|services.publish')
                ->name('edit');
            Route::put('/{guide}', [ServiceGuideController::class, 'update'])
                ->middleware('permission:services.manage|services.publish')
                ->name('update');
            Route::delete('/{guide}', [ServiceGuideController::class, 'destroy'])
                ->middleware('permission:services.manage|services.publish')
                ->name('destroy');
        });

        Route::prefix('ppid')->name('ppid.')->group(function (): void {
            Route::get('/', [PpidController::class, 'index'])
                ->middleware('permission:services.view|services.manage|services.publish')
                ->name('index');
            Route::get('/buat', [PpidController::class, 'create'])
                ->middleware('permission:services.manage|services.publish')
                ->name('create');
            Route::post('/', [PpidController::class, 'store'])
                ->middleware('permission:services.manage|services.publish')
                ->name('store');
            Route::get('/{ppid}/edit', [PpidController::class, 'edit'])
                ->middleware('permission:services.view|services.manage|services.publish')
                ->name('edit');
            Route::put('/{ppid}', [PpidController::class, 'update'])
                ->middleware('permission:services.manage|services.publish')
                ->name('update');
            Route::delete('/{ppid}', [PpidController::class, 'destroy'])
                ->middleware('permission:services.manage|services.publish')
                ->name('destroy');
        });

        // Subfase 1.4: Potensi Desa
        Route::prefix('potensi')->name('potensi.')->middleware('permission:potential.manage')->group(function (): void {
            Route::get('/', [AdminPotentialController::class, 'index'])->name('index');
            Route::get('/buat', [AdminPotentialController::class, 'create'])->name('create');
            Route::post('/', [AdminPotentialController::class, 'store'])->name('store');
            Route::get('/{potential}/edit', [AdminPotentialController::class, 'edit'])->name('edit');
            Route::put('/{potential}', [AdminPotentialController::class, 'update'])->name('update');
            Route::delete('/{potential}', [AdminPotentialController::class, 'destroy'])->name('destroy');
        });

        // Subfase 1.4: Direktori UMKM & Produk Lokal
        Route::prefix('umkm')->name('umkm.')->group(function (): void {
            Route::get('/', [UmkmController::class, 'index'])
                ->middleware('permission:umkm.manage|umkm.publish')
                ->name('index');
            Route::get('/buat', [UmkmController::class, 'create'])
                ->middleware('permission:umkm.manage')
                ->name('create');
            Route::post('/', [UmkmController::class, 'store'])
                ->middleware('permission:umkm.manage')
                ->name('store');
            Route::get('/{umkm}/edit', [UmkmController::class, 'edit'])
                ->middleware('permission:umkm.manage|umkm.publish')
                ->name('edit');
            Route::put('/{umkm}', [UmkmController::class, 'update'])
                ->middleware('permission:umkm.manage|umkm.publish')
                ->name('update');
            Route::post('/{umkm}/review', [UmkmController::class, 'review'])
                ->middleware('permission:umkm.publish')
                ->name('review');
            Route::post('/{umkm}/produk', [UmkmController::class, 'storeProduct'])
                ->middleware('permission:umkm.manage|umkm.publish')
                ->name('produk.store');
            Route::delete('/{umkm}/produk/{product}', [UmkmController::class, 'destroyProduct'])
                ->middleware('permission:umkm.manage|umkm.publish')
                ->name('produk.destroy');
        });

        // Subfase 1.4: Modul Impor Excel/CSV
        Route::prefix('impor')->name('impor.')->group(function (): void {
            Route::get('/', [ImportController::class, 'index'])
                ->middleware('permission:imports.view|imports.create')
                ->name('index');
            Route::get('/template/{datasetKey}', [ImportController::class, 'downloadTemplate'])
                ->middleware('permission:imports.view|imports.create')
                ->name('template');
            Route::post('/unggah', [ImportController::class, 'upload'])
                ->middleware('permission:imports.create')
                ->name('upload');
            Route::get('/{batch}/mapping', [ImportController::class, 'mapping'])
                ->middleware('permission:imports.preview')
                ->name('mapping');
            Route::post('/{batch}/validasi', [ImportController::class, 'validateAndPreview'])
                ->middleware('permission:imports.preview')
                ->name('validate');
            Route::get('/{batch}/preview', [ImportController::class, 'preview'])
                ->middleware('permission:imports.view|imports.preview')
                ->name('preview');
            Route::get('/{batch}/galat-csv', [ImportController::class, 'downloadErrors'])
                ->middleware('permission:imports.view|imports.preview')
                ->name('errors');
            Route::post('/{batch}/commit', [ImportController::class, 'commit'])
                ->middleware('permission:imports.commit')
                ->name('commit');
            Route::post('/{batch}/rollback', [ImportController::class, 'rollback'])
                ->middleware('permission:imports.rollback')
                ->name('rollback');
            Route::post('/{batch}/batal', [ImportController::class, 'cancel'])
                ->middleware('permission:imports.create|imports.preview')
                ->name('cancel');
        });

        // Subfase 1.5: Galeri Foto & Album
        Route::prefix('galeri')->name('galeri.')->middleware('permission:gallery.manage')->group(function (): void {
            Route::get('/', [AdminGalleryController::class, 'index'])->name('index');
            Route::get('/buat', [AdminGalleryController::class, 'create'])->name('create');
            Route::post('/', [AdminGalleryController::class, 'store'])->name('store');
            Route::get('/{album}/edit', [AdminGalleryController::class, 'edit'])->name('edit');
            Route::put('/{album}', [AdminGalleryController::class, 'update'])->name('update');
            Route::delete('/{album}', [AdminGalleryController::class, 'destroy'])->name('destroy');
            Route::post('/{album}/foto', [AdminGalleryController::class, 'storeItem'])->name('items.store');
            Route::delete('/{album}/foto/{item}', [AdminGalleryController::class, 'destroyItem'])->name('items.destroy');
        });

        // Subfase 1.5: Video Desa
        Route::prefix('video')->name('video.')->middleware('permission:videos.manage')->group(function (): void {
            Route::get('/', [AdminVideoController::class, 'index'])->name('index');
            Route::get('/buat', [AdminVideoController::class, 'create'])->name('create');
            Route::post('/', [AdminVideoController::class, 'store'])->name('store');
            Route::get('/{video}/edit', [AdminVideoController::class, 'edit'])->name('edit');
            Route::put('/{video}', [AdminVideoController::class, 'update'])->name('update');
            Route::delete('/{video}', [AdminVideoController::class, 'destroy'])->name('destroy');
        });

        // Subfase 1.5: Dokumen Publik (Private Storage)
        Route::prefix('dokumen')->name('dokumen.')->group(function (): void {
            Route::get('/', [AdminDocumentController::class, 'index'])
                ->middleware('permission:documents.view|documents.upload|documents.review|documents.publish')
                ->name('index');
            Route::get('/buat', [AdminDocumentController::class, 'create'])
                ->middleware('permission:documents.upload')
                ->name('create');
            Route::post('/', [AdminDocumentController::class, 'store'])
                ->middleware('permission:documents.upload')
                ->name('store');
            Route::get('/{document}/edit', [AdminDocumentController::class, 'edit'])
                ->middleware('permission:documents.upload|documents.publish')
                ->name('edit');
            Route::put('/{document}', [AdminDocumentController::class, 'update'])
                ->middleware('permission:documents.upload|documents.publish')
                ->name('update');
            Route::post('/{document}/review', [AdminDocumentController::class, 'review'])
                ->middleware('permission:documents.review|documents.publish|documents.archive')
                ->name('review');
            Route::get('/{document}/unduh', [AdminDocumentController::class, 'downloadInternal'])
                ->middleware('permission:documents.view|documents.upload|documents.review|documents.publish')
                ->name('unduh');
        });

        // Pelayanan Surat Online: Verifikasi, Penerbitan, Notifikasi WA, & Template 12 Surat
        Route::prefix('surat')->name('surat.')->group(function (): void {
            Route::get('/', [LetterManagementController::class, 'index'])
                ->middleware('permission:letters.view|letters.verify|letters.approve')
                ->name('index');
            Route::get('/template', [LetterManagementController::class, 'templatesIndex'])
                ->middleware('permission:letters.templates')
                ->name('templates.index');
            Route::get('/template/{letterType}/edit', [LetterManagementController::class, 'editTemplate'])
                ->middleware('permission:letters.templates')
                ->name('templates.edit');
            Route::put('/template/{letterType}', [LetterManagementController::class, 'updateTemplate'])
                ->middleware('permission:letters.templates')
                ->name('templates.update');
            Route::get('/{application}', [LetterManagementController::class, 'show'])
                ->middleware('permission:letters.view|letters.verify|letters.approve')
                ->name('show');
            Route::get('/{application}/dokumen/{document}/lihat', [LetterManagementController::class, 'previewDocument'])
                ->middleware('permission:letters.view|letters.verify|letters.approve')
                ->name('dokumen.preview');
            Route::get('/{application}/dokumen/{document}/unduh', [LetterManagementController::class, 'downloadDocument'])
                ->middleware('permission:letters.view|letters.verify|letters.approve')
                ->name('dokumen.download');
            Route::post('/{application}/dokumen/{document}/verifikasi', [LetterManagementController::class, 'verifyDocument'])
                ->middleware('permission:letters.verify|letters.approve')
                ->name('dokumen.verify');
            Route::post('/{application}/proses', [LetterManagementController::class, 'process'])
                ->middleware('permission:letters.verify|letters.approve')
                ->name('process');
            Route::get('/{application}/cetak', [LetterManagementController::class, 'printLetter'])
                ->middleware('permission:letters.view|letters.approve')
                ->name('cetak');
            Route::post('/{application}/kirim-wa', [LetterManagementController::class, 'notifyWhatsapp'])
                ->middleware('permission:letters.verify|letters.approve')
                ->name('notify-wa');
        });

        // Pengaduan & Aspirasi Masyarakat
        Route::prefix('pengaduan')->name('pengaduan.')->group(function (): void {
            Route::get('/', [ComplaintManagementController::class, 'index'])
                ->middleware('permission:complaints.view|complaints.manage|complaints.publish')
                ->name('index');
            Route::get('/{complaint}', [ComplaintManagementController::class, 'show'])
                ->middleware('permission:complaints.view|complaints.manage|complaints.publish')
                ->name('show');
            Route::put('/{complaint}', [ComplaintManagementController::class, 'update'])
                ->middleware('permission:complaints.manage')
                ->name('update');
            Route::get('/{complaint}/lampiran/{kind}/lihat', [ComplaintManagementController::class, 'previewAttachment'])
                ->whereIn('kind', ['lampiran', 'tindak-lanjut'])
                ->middleware('permission:complaints.view|complaints.manage|complaints.publish')
                ->name('dokumen.preview');
            Route::get('/{complaint}/lampiran/{kind}', [ComplaintManagementController::class, 'downloadAttachment'])
                ->whereIn('kind', ['lampiran', 'tindak-lanjut'])
                ->middleware('permission:complaints.view|complaints.manage|complaints.publish')
                ->name('dokumen.download');
        });

        // Administrasi Sistem: Pengguna Admin, Pengaturan Situs, & Audit Log
        Route::prefix('pengguna')->name('pengguna.')->middleware('permission:users.manage')->group(function (): void {
            Route::get('/', [UserManagementController::class, 'index'])->name('index');
            Route::post('/', [UserManagementController::class, 'store'])->name('store');
            Route::get('/{adminUser}/edit', [UserManagementController::class, 'edit'])->name('edit');
            Route::put('/{adminUser}', [UserManagementController::class, 'update'])->name('update');
        });

        Route::prefix('peran')->name('peran.')->group(function (): void {
            Route::get('/', [RoleManagementController::class, 'index'])
                ->middleware('permission:roles.manage|permissions.manage')
                ->name('index');
            Route::post('/', [RoleManagementController::class, 'store'])
                ->middleware('permission:roles.manage')
                ->name('store');
            Route::put('/{role}', [RoleManagementController::class, 'update'])
                ->middleware('permission:roles.manage')
                ->name('update');
            Route::put('/{role}/permissions', [RoleManagementController::class, 'syncPermissions'])
                ->middleware('permission:permissions.manage')
                ->name('permissions.update');
            Route::delete('/{role}', [RoleManagementController::class, 'destroy'])
                ->middleware('permission:roles.manage')
                ->name('destroy');
        });

        Route::get('/pengaturan', [SettingAndAuditController::class, 'editSettings'])
            ->middleware('permission:settings.manage')
            ->name('pengaturan.edit');
        Route::put('/pengaturan', [SettingAndAuditController::class, 'updateSettings'])
            ->middleware('permission:settings.manage')
            ->name('pengaturan.update');

        Route::get('/audit-log', [SettingAndAuditController::class, 'auditLogs'])
            ->middleware('permission:audit_logs.view')
            ->name('audit-log.index');
    });
});
