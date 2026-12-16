<?php

namespace Tests\Feature;

use App\Enums\ContentStatus;
use App\Models\AdminUser;
use App\Models\Announcement;
use App\Models\DocumentCategory;
use App\Models\GalleryAlbum;
use App\Models\GalleryItem;
use App\Models\MediaAsset;
use App\Models\NewsCategory;
use App\Models\NewsPost;
use App\Models\PublicDocument;
use App\Models\VillageVideo;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Subfase15GalleryDocumentsSearchSeoTest extends TestCase
{
    use RefreshDatabase;

    private AdminUser $superAdmin;

    private AdminUser $adminDesa;

    private AdminUser $editor;

    private DocumentCategory $docCategory;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);

        $this->superAdmin = AdminUser::query()->where('username', 'superadmin')->firstOrFail();

        $this->adminDesa = AdminUser::query()->create([
            'name' => 'Admin Desa',
            'username' => 'admindesa',
            'email' => 'admindesa@desa.test',
            'password_hash' => Hash::make('Rahasia#12345'),
            'is_active' => true,
        ]);
        $this->adminDesa->assignRole('Admin Desa');

        $this->editor = AdminUser::query()->create([
            'name' => 'Editor Desa',
            'username' => 'editordesa',
            'email' => 'editor@desa.test',
            'password_hash' => Hash::make('Rahasia#12345'),
            'is_active' => true,
        ]);
        $this->editor->assignRole('Editor');

        $this->docCategory = DocumentCategory::query()->firstOrFail();
    }

    public function test_public_documents_stay_in_private_storage_and_enforce_realtime_visibility(): void
    {
        Storage::fake('private');
        Storage::fake('public');

        $pdfContent = "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF\n";
        $pdfFile = UploadedFile::fake()->createWithContent('perdes_2026.pdf', $pdfContent);

        // Admin Desa (tanpa documents.publish) mengunggah dengan permintaan publish -> dipaksa pending_review & private
        $this->actingAs($this->adminDesa, 'admin')
            ->post(route('admin.dokumen.store'), [
                'category_id' => $this->docCategory->id,
                'title' => 'Peraturan Desa Nomor 1 Tahun 2026',
                'document_number' => 'PERDES-01/2026',
                'document_year' => 2026,
                'visibility' => 'public',
                'is_featured' => '1',
                'workflow_action' => 'publish',
                'document_file' => $pdfFile,
            ])
            ->assertRedirect(route('admin.dokumen.index'));

        $doc = PublicDocument::query()->firstOrFail();
        $this->assertSame(ContentStatus::PendingReview, $doc->status);
        $this->assertSame('private', $doc->visibility);
        $this->assertSame('private', $doc->mediaAsset->storage_disk);
        Storage::disk('private')->assertExists($doc->mediaAsset->storage_path);
        Storage::disk('public')->assertMissing($doc->mediaAsset->storage_path);

        // Sebelum terbit, endpoint unduh mengembalikan 404 & tidak tampil di daftar
        $this->get('/dokumen-publik')
            ->assertStatus(200)
            ->assertDontSee($doc->title);

        $this->get(route('dokumen.unduh', $doc->slug))->assertStatus(404);

        // Editor menerbitkan dokumen
        $this->actingAs($this->editor, 'admin')
            ->post(route('admin.dokumen.review', $doc), ['decision' => 'approve'])
            ->assertRedirect(route('admin.dokumen.index'));

        $doc->refresh();
        $this->assertSame(ContentStatus::Published, $doc->status);
        $this->assertSame('public', $doc->visibility);

        // Sekarang tampil dan bisa diunduh lewat controller tervalidasi
        $this->get('/dokumen-publik')
            ->assertStatus(200)
            ->assertSee($doc->title);

        $download = $this->get(route('dokumen.unduh', $doc->slug));
        $download->assertStatus(200);
        $download->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertSame(1, $doc->fresh()->download_count);

        // Jika ditarik ke arsip -> unduhan langsung terputus (404)
        $this->actingAs($this->editor, 'admin')
            ->post(route('admin.dokumen.review', $doc), ['decision' => 'archive']);

        $this->get(route('dokumen.unduh', $doc->slug))->assertStatus(404);
    }

    public function test_gallery_albums_and_youtube_nocookie_videos_work_cleanly(): void
    {
        Storage::fake('public');

        $asset = MediaAsset::query()->create([
            'original_name' => 'foto1.jpg',
            'stored_name' => 'foto1.jpg',
            'storage_disk' => 'public',
            'storage_path' => 'uploads/foto1.jpg',
            'mime_type' => 'image/jpeg',
            'size_bytes' => 1024,
            'visibility' => 'public',
            'alt_text' => 'Kegiatan musyawarah desa',
        ]);

        $album = GalleryAlbum::query()->create([
            'title' => 'Musyawarah Desa Tahun 2026',
            'slug' => 'musyawarah-desa-2026',
            'category' => 'Pemerintahan',
            'event_date' => '2026-05-20',
            'cover_media_id' => $asset->id,
            'status' => ContentStatus::Published->value,
            'published_at' => now(),
        ]);

        GalleryItem::query()->create([
            'album_id' => $album->id,
            'media_asset_id' => $asset->id,
            'caption' => 'Pembukaan musyawarah desa',
            'alt_text' => 'Suasana pembukaan musyawarah desa',
            'photographer_credit' => 'Tim Publikasi Desa',
            'sort_order' => 1,
        ]);

        $draftAlbum = GalleryAlbum::query()->create([
            'title' => 'Album Internal Draft',
            'slug' => 'album-internal-draft',
            'status' => ContentStatus::Draft->value,
        ]);

        $this->get('/galeri')
            ->assertStatus(200)
            ->assertSee($album->title)
            ->assertDontSee($draftAlbum->title);

        $this->get(route('galeri.show', $album->slug))
            ->assertStatus(200)
            ->assertSee('Pembukaan musyawarah desa');

        $this->get(route('galeri.show', $draftAlbum->slug))->assertStatus(404);

        // Video YouTube parser & embed domain validation
        $this->assertSame('dQw4w9WgXcQ', VillageVideo::extractYoutubeId('https://www.youtube.com/watch?v=dQw4w9WgXcQ'));
        $this->assertSame('dQw4w9WgXcQ', VillageVideo::extractYoutubeId('https://youtu.be/dQw4w9WgXcQ'));
        $this->assertNull(VillageVideo::extractYoutubeId('https://evil.example.com/watch?v=dQw4w9WgXcQ'));

        $this->actingAs($this->adminDesa, 'admin')
            ->post(route('admin.video.store'), [
                'title' => 'Profil Desa Satriamekar 2026',
                'external_url' => 'https://youtu.be/dQw4w9WgXcQ',
                'duration_seconds' => 185,
                'is_featured' => '1',
                'workflow_action' => 'publish',
            ])
            ->assertRedirect(route('admin.video.index'));

        $this->get('/galeri/video')
            ->assertStatus(200)
            ->assertSee('https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ')
            ->assertSee('Putar video: Profil Desa Satriamekar 2026')
            ->assertSee('<template x-if="playing">', false);
    }

    public function test_cross_module_search_excludes_draft_expired_and_private_content(): void
    {
        $newsCategory = NewsCategory::query()->firstOrFail();

        NewsPost::query()->create([
            'category_id' => $newsCategory->id,
            'author_id' => $this->adminDesa->id,
            'title' => 'Program Ketahanan Pangan Satriamekar',
            'slug' => 'program-ketahanan-pangan-satria-mekar',
            'body' => '<p>Detail program pangan.</p>',
            'status' => ContentStatus::Published->value,
            'published_at' => now(),
        ]);

        NewsPost::query()->create([
            'category_id' => $newsCategory->id,
            'author_id' => $this->adminDesa->id,
            'title' => 'Program Ketahanan Pangan Rahasia Draft',
            'slug' => 'program-ketahanan-pangan-draft',
            'body' => '<p>Draft.</p>',
            'status' => ContentStatus::Draft->value,
        ]);

        Announcement::query()->create([
            'title' => 'Pengumuman Ketahanan Pangan Kedaluwarsa',
            'slug' => 'pengumuman-pangan-expired',
            'content' => '<p>Expired.</p>',
            'priority' => 'info',
            'ends_at' => now()->subDay(),
            'status' => ContentStatus::Published->value,
        ]);

        $this->get('/pencarian?q=Ketahanan+Pangan')
            ->assertStatus(200)
            ->assertSee('Program Ketahanan Pangan Satriamekar')
            ->assertDontSee('Program Ketahanan Pangan Rahasia Draft')
            ->assertDontSee('Pengumuman Ketahanan Pangan Kedaluwarsa');
    }

    public function test_seo_robots_sitemap_and_admin_system_management_work_with_rbac(): void
    {
        $this->get('/robots.txt')
            ->assertStatus(200);

        $this->get('/sitemap.xml')
            ->assertStatus(200)
            ->assertSee('<?xml version="1.0" encoding="UTF-8"?>', false)
            ->assertSee(route('home'), false);

        // Admin Desa tidak memiliki izin users.manage / settings.manage / audit_logs.view
        $this->actingAs($this->adminDesa, 'admin')
            ->get('/admin/pengguna')
            ->assertStatus(403);
        $this->actingAs($this->adminDesa, 'admin')
            ->get('/admin/pengaturan')
            ->assertStatus(403);
        $this->actingAs($this->adminDesa, 'admin')
            ->get('/admin/audit-log')
            ->assertStatus(403);

        // Super Admin mengakses pengaturan & audit log dengan sukses
        $this->actingAs($this->superAdmin, 'admin')
            ->get('/admin/pengguna')
            ->assertStatus(200);
        $this->actingAs($this->superAdmin, 'admin')
            ->get('/admin/pengaturan')
            ->assertStatus(200);
        $this->actingAs($this->superAdmin, 'admin')
            ->get('/admin/audit-log')
            ->assertStatus(200);
    }

    public function test_phase_1_final_schema_still_contains_zero_forbidden_sid_tables(): void
    {
        foreach ([
            'residents', 'citizens', 'resident_documents',
            'service_types', 'service_requests',
            'complaints', 'social_assistance_programs',
            'social_assistance_recipients', 'apbdes_budgets', 'development_projects',
        ] as $forbiddenTable) {
            $this->assertFalse(Schema::hasTable($forbiddenTable));
        }
    }
}
