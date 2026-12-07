<?php

namespace Tests\Feature;

use App\Enums\ContentStatus;
use App\Models\AdminUser;
use App\Models\Announcement;
use App\Models\Event;
use App\Models\NewsCategory;
use App\Models\NewsPost;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class Subfase13InformationModuleTest extends TestCase
{
    use RefreshDatabase;

    private AdminUser $adminDesa;

    private AdminUser $editor;

    private NewsCategory $category;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);

        $this->adminDesa = AdminUser::query()->create([
            'name' => 'Admin Desa Penulis',
            'username' => 'admindesa',
            'email' => 'admindesa@desa.test',
            'password_hash' => Hash::make('Rahasia#12345'),
            'is_active' => true,
        ]);
        $this->adminDesa->assignRole('Admin Desa');

        $this->editor = AdminUser::query()->create([
            'name' => 'Editor Pemeriksa',
            'username' => 'editordesa',
            'email' => 'editor@desa.test',
            'password_hash' => Hash::make('Rahasia#12345'),
            'is_active' => true,
        ]);
        $this->editor->assignRole('Editor');

        $this->category = NewsCategory::query()->firstOrFail();
    }

    public function test_news_workflow_enforces_review_for_author_and_sanitizes_xss_on_write(): void
    {
        // Admin Desa tidak memiliki permission news.publish -> permintaan publish otomatis jadi pending_review
        $this->actingAs($this->adminDesa, 'admin')
            ->post('/admin/berita', [
                'category_id' => $this->category->id,
                'title' => 'Musyawarah Rencana Pembangunan Desa 2026',
                'body' => '<p>Hasil musyawarah desa.</p><script>window.evil=1;</script><p onclick="alert(1)">Aman</p>',
                'workflow_action' => 'publish',
            ])
            ->assertRedirect(route('admin.berita.index'));

        $post = NewsPost::query()->firstOrFail();
        $this->assertSame(ContentStatus::PendingReview, $post->status);
        $this->assertStringNotContainsString('<script>', $post->body);
        $this->assertStringNotContainsString('onclick', $post->body);
        $this->assertStringContainsString('Hasil musyawarah desa.', $post->body);

        // Berita berstatus pending_review TIDAK boleh tampil di publik & URL langsung harus 404
        $this->get('/informasi/berita')
            ->assertStatus(200)
            ->assertDontSee('Musyawarah Rencana Pembangunan Desa 2026');

        $this->get('/informasi/berita/'.$post->slug)->assertStatus(404);

        // Admin bisa membuka preview dengan header noindex
        $this->actingAs($this->adminDesa, 'admin')
            ->get(route('admin.berita.preview', $post))
            ->assertStatus(200)
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertSee('Musyawarah Rencana Pembangunan Desa 2026');

        // Editor menolak dengan catatan revisi
        $this->actingAs($this->editor, 'admin')
            ->post(route('admin.berita.review', $post), [
                'decision' => 'reject',
                'rejection_note' => 'Mohon lengkapi tanggal kegiatan pada paragraf pertama.',
            ])
            ->assertRedirect(route('admin.berita.index'));

        $post->refresh();
        $this->assertSame(ContentStatus::Rejected, $post->status);
        $this->assertSame('Mohon lengkapi tanggal kegiatan pada paragraf pertama.', $post->rejection_note);

        // Editor menyetujui terbit
        $this->actingAs($this->editor, 'admin')
            ->post(route('admin.berita.review', $post), [
                'decision' => 'approve',
            ])
            ->assertRedirect(route('admin.berita.index'));

        $post->refresh();
        $this->assertSame(ContentStatus::Published, $post->status);
        $this->assertNull($post->rejection_note);

        // Kini tampil di indeks berita, detail berita (meta SEO), dan Beranda
        $this->get('/informasi/berita')
            ->assertStatus(200)
            ->assertSee('Musyawarah Rencana Pembangunan Desa 2026');

        $this->get('/informasi/berita/'.$post->slug)
            ->assertStatus(200)
            ->assertSee('Hasil musyawarah desa.');

        $this->get('/')
            ->assertStatus(200)
            ->assertSee('Musyawarah Rencana Pembangunan Desa 2026');
    }

    public function test_expired_or_unpublished_announcements_do_not_appear_on_public_pages(): void
    {
        $active = Announcement::query()->create([
            'title' => 'Jadwal Posyandu Balita Dusun I',
            'slug' => 'jadwal-posyandu-balita-dusun-i',
            'content' => '<p>Dilaksanakan pukul 08.00 WIB.</p>',
            'priority' => 'penting',
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addDays(5),
            'status' => ContentStatus::Published->value,
            'created_by' => $this->editor->id,
        ]);

        $expired = Announcement::query()->create([
            'title' => 'Pengumuman Kedaluwarsa',
            'slug' => 'pengumuman-kedaluwarsa',
            'content' => '<p>Sudah lewat masa tayang.</p>',
            'priority' => 'info',
            'starts_at' => now()->subDays(10),
            'ends_at' => now()->subDay(),
            'status' => ContentStatus::Published->value,
            'created_by' => $this->editor->id,
        ]);

        $this->get('/informasi/pengumuman')
            ->assertStatus(200)
            ->assertSee($active->title)
            ->assertDontSee($expired->title);

        $this->get('/')
            ->assertSee($active->title)
            ->assertDontSee($expired->title);

        $this->get('/informasi/pengumuman/'.$active->slug)->assertStatus(200);
        $this->get('/informasi/pengumuman/'.$expired->slug)->assertStatus(404);
    }

    public function test_events_respect_publish_status_on_public_routes(): void
    {
        $publishedEvent = Event::query()->create([
            'title' => 'Kerja Bakti Lingkungan RW 02',
            'slug' => 'kerja-bakti-lingkungan-rw-02',
            'description' => '<p>Membersihkan saluran irigasi desa.</p>',
            'starts_at' => now()->addDays(3),
            'location' => 'Balai RW 02',
            'organizer_name' => 'Pemdes & Karang Taruna',
            'event_status' => 'upcoming',
            'publish_status' => ContentStatus::Published->value,
            'created_by' => $this->adminDesa->id,
        ]);

        $draftEvent = Event::query()->create([
            'title' => 'Agenda Rapat Internal Draft',
            'slug' => 'agenda-rapat-internal-draft',
            'description' => '<p>Belum dipublikasikan.</p>',
            'starts_at' => now()->addDays(4),
            'event_status' => 'upcoming',
            'publish_status' => ContentStatus::Draft->value,
            'created_by' => $this->adminDesa->id,
        ]);

        $this->get('/informasi/agenda')
            ->assertStatus(200)
            ->assertSee($publishedEvent->title)
            ->assertDontSee($draftEvent->title);

        $this->get('/informasi/agenda/'.$publishedEvent->slug)->assertStatus(200);
        $this->get('/informasi/agenda/'.$draftEvent->slug)->assertStatus(404);
    }

    public function test_category_cannot_be_deleted_when_used_by_news_post(): void
    {
        NewsPost::query()->create([
            'category_id' => $this->category->id,
            'author_id' => $this->adminDesa->id,
            'title' => 'Berita Uji Kategori',
            'slug' => 'berita-uji-kategori',
            'body' => '<p>Konten berita.</p>',
            'status' => ContentStatus::Draft->value,
        ]);

        $this->actingAs($this->adminDesa, 'admin')
            ->delete(route('admin.berita.kategori.destroy', $this->category))
            ->assertRedirect(route('admin.berita.kategori.index'))
            ->assertSessionHasErrors('category');

        $this->assertDatabaseHas('news_categories', ['id' => $this->category->id]);
    }
}
