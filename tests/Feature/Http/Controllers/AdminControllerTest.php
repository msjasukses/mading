<?php

namespace Tests\Feature\Http\Controllers;

use App\Models\Setting;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AdminControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    /** @return array<string, string> */
    private function isianDasar(array $tambahan = []): array
    {
        return array_merge([
            'durasi_slide' => '15',
            'durasi_berita' => '10',
            'kecepatan_running' => '60',
            'jumlah_berita' => '5',
            'tema' => 'biru',
        ], $tambahan);
    }

    public function test_guest_saving_settings_redirects_to_login(): void
    {
        $this->post(route('admin.simpan'), $this->isianDasar(['berita_links' => 'https://sekolah.test/berita']))
            ->assertRedirect(route('admin.login'));

        $this->assertDatabaseMissing('settings', ['key' => 'berita_links']);
    }

    public function test_rejects_berita_link_without_http_scheme(): void
    {
        $this->withSession(['mading_admin' => true])
            ->from(route('admin'))
            ->post(route('admin.simpan'), $this->isianDasar(['berita_links' => "https://sekolah.test/berita\nsekolah.test/feed"]))
            ->assertRedirect(route('admin'))
            ->assertSessionHasErrors(['berita_links' => 'Link website tidak valid (harus diawali http:// atau https://): sekolah.test/feed']);

        $this->assertDatabaseMissing('settings', ['key' => 'berita_links']);
    }

    public function test_check_button_saves_links_and_shows_found_news(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'sekolah.test/feed' => Http::response(
                file_get_contents(base_path('tests/Fixtures/berita/feed.xml')), 200, ['Content-Type' => 'application/rss+xml'],
            ),
        ]);

        $this->withSession(['mading_admin' => true])
            ->from(route('admin'))
            ->followingRedirects()
            ->post(route('admin.simpan'), $this->isianDasar(['berita_links' => 'https://sekolah.test/feed', 'cek_berita' => '1']))
            ->assertOk()
            ->assertSee('Ditemukan 2 berita')
            ->assertSee('Lomba Kebersihan Kelas Dimulai');

        $this->assertSame('https://sekolah.test/feed', Setting::ambil('berita_links'));
    }

    public function test_rejects_running_text_link_without_http_scheme(): void
    {
        $this->withSession(['mading_admin' => true])
            ->from(route('admin'))
            ->post(route('admin.simpan'), $this->isianDasar(['running_links' => 'sekolah.test/pengumuman']))
            ->assertRedirect(route('admin'))
            ->assertSessionHasErrors(['running_links' => 'Link website tidak valid (harus diawali http:// atau https://): sekolah.test/pengumuman']);

        $this->assertDatabaseMissing('settings', ['key' => 'running_links']);
    }

    public function test_check_running_button_saves_links_and_shows_found_titles(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'sekolah.test/feed' => Http::response(
                file_get_contents(base_path('tests/Fixtures/berita/feed.xml')), 200, ['Content-Type' => 'application/rss+xml'],
            ),
        ]);

        $this->withSession(['mading_admin' => true])
            ->from(route('admin'))
            ->followingRedirects()
            ->post(route('admin.simpan'), $this->isianDasar([
                'running_text' => 'Selamat datang',
                'running_links' => 'https://sekolah.test/feed',
                'cek_running' => '1',
            ]))
            ->assertOk()
            ->assertSee('Ditemukan 2 judul')
            ->assertSee('Upacara Hari Guru Berlangsung Khidmat');

        $this->assertSame('https://sekolah.test/feed', Setting::ambil('running_links'));
        $this->assertSame('Selamat datang', Setting::ambil('running_text'));
    }
}
