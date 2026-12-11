<?php

namespace Tests\Feature\Services;

use App\Models\Setting;
use App\Services\MadingData;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MadingDataTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_running_text_combines_admin_text_and_titles_from_website_links(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'sekolah.test/feed' => Http::response(
                file_get_contents(base_path('tests/Fixtures/berita/feed.xml')), 200, ['Content-Type' => 'application/rss+xml'],
            ),
        ]);

        Setting::simpan([
            'running_text' => "Selamat datang\n\nJaga kebersihan",
            'running_links' => 'https://sekolah.test/feed',
            'running_berita' => '0',
        ]);

        $this->assertSame([
            'Selamat datang',
            'Jaga kebersihan',
            'Lomba Kebersihan Kelas Dimulai',
            'Upacara Hari Guru Berlangsung Khidmat',
        ], app(MadingData::class)->runningText());
    }

    public function test_running_text_keeps_admin_text_when_website_link_fails(): void
    {
        Http::preventStrayRequests();
        Http::fake(['sekolah.test/*' => Http::response('', 500)]);

        Setting::simpan([
            'running_text' => 'Selamat datang',
            'running_links' => 'https://sekolah.test/pengumuman',
            'running_berita' => '0',
        ]);

        $this->assertSame(['Selamat datang'], app(MadingData::class)->runningText());
    }
}
