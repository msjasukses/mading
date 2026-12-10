<?php

namespace Tests\Feature\Services;

use App\Services\BeritaWebsite;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use Tests\TestCase;

class BeritaWebsiteTest extends TestCase
{
    private function fixture(string $nama): string
    {
        return file_get_contents(base_path("tests/Fixtures/berita/{$nama}"));
    }

    public function test_reads_rss_feed_newest_first_with_images(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'sekolah.test/feed' => Http::response($this->fixture('feed.xml'), 200, ['Content-Type' => 'application/rss+xml']),
        ]);

        $berita = app(BeritaWebsite::class)->ambil(['https://sekolah.test/feed'], 5);

        $this->assertSame(['Lomba Kebersihan Kelas Dimulai', 'Upacara Hari Guru Berlangsung Khidmat'], array_column($berita, 'judul'));
        $this->assertSame('https://sekolah.test/img/lomba.jpg', $berita[0]['gambar']);
        $this->assertSame('https://sekolah.test/img/hari-guru.jpg', $berita[1]['gambar']);
        $this->assertSame('Seluruh kelas mengikuti lomba kebersihan selama satu pekan.', $berita[0]['ringkasan']);
        $this->assertSame('07 Desember 2026', $berita[0]['tanggal']);
        $this->assertSame('sekolah.test', $berita[0]['sumber']);
    }

    public function test_reads_article_cards_from_news_page_and_resolves_relative_links(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'sekolah.test/berita' => Http::response($this->fixture('daftar-artikel.html'), 200, ['Content-Type' => 'text/html']),
        ]);

        $berita = app(BeritaWebsite::class)->ambil(['https://sekolah.test/berita'], 5);

        $this->assertSame([
            [
                'judul' => 'Pengurus OSIS Periode Baru Dilantik',
                'ringkasan' => 'Pelantikan pengurus OSIS dilaksanakan di aula sekolah bersama kepala sekolah.',
                'gambar' => 'https://cdn.sekolah.test/osis.jpg',
                'tanggal' => '05 Desember 2026',
                'url' => 'https://sekolah.test/berita/osis-baru',
                'sumber' => 'sekolah.test',
            ],
            [
                'judul' => 'Tim Basket Putra Juara 1 Kabupaten',
                'ringkasan' => 'Tim basket putra berhasil meraih gelar juara pertama kejuaraan pelajar.',
                'gambar' => 'https://sekolah.test/storage/berita/basket.jpg',
                'tanggal' => '01 Desember 2026',
                'url' => 'https://sekolah.test/berita/juara-basket',
                'sumber' => 'sekolah.test',
            ],
        ], $berita);
    }

    public function test_reads_date_written_as_plain_indonesian_text_in_article_card(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'sekolah.test/berita' => Http::response('<html><body><article>
                <img src="/foto/upacara.jpg"><span>20 Oktober 2026</span>
                <h3><a href="/berita/upacara">Upacara Hari Sumpah Pemuda Berlangsung Khidmat</a></h3>
                <p>Seluruh siswa mengikuti upacara di lapangan sekolah dengan tertib.</p>
            </article></body></html>'),
        ]);

        $berita = app(BeritaWebsite::class)->ambil(['https://sekolah.test/berita'], 5);

        $this->assertSame('20 Oktober 2026', $berita[0]['tanggal']);
    }

    public function test_follows_feed_announced_by_the_page(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'sekolah.test/rss.xml' => Http::response($this->fixture('feed.xml'), 200, ['Content-Type' => 'application/xml']),
            'sekolah.test' => Http::response('<html><head><link rel="alternate" type="application/rss+xml" href="/rss.xml"></head><body></body></html>'),
        ]);

        $berita = app(BeritaWebsite::class)->ambil(['https://sekolah.test'], 1);

        $this->assertSame(['Lomba Kebersihan Kelas Dimulai'], array_column($berita, 'judul'));
    }

    public function test_reads_open_graph_meta_of_linked_articles_when_page_has_no_cards(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'sekolah.test/kabar/pentas-seni' => Http::response('<html><head>
                <meta property="og:type" content="article">
                <meta property="og:title" content="Pentas Seni Akhir Tahun Meriah — Sekolah Kita">
                <meta property="og:description" content="Ratusan siswa tampil di pentas seni.">
                <meta property="og:image" content="/foto/pentas.jpg">
                <meta property="article:published_time" content="2026-12-03T08:00:00+07:00">
            </head></html>'),
            'sekolah.test/kabar' => Http::response('<html><body>
                <a href="/kabar/pentas-seni">Pentas Seni Akhir Tahun Berlangsung Meriah</a>
                <a href="/kategori/kegiatan-siswa-sekolah">Kategori kegiatan siswa sekolah</a>
                <a href="/">Beranda</a>
            </body></html>'),
        ]);

        $berita = app(BeritaWebsite::class)->ambil(['https://sekolah.test/kabar'], 5);

        $this->assertCount(1, $berita);
        $this->assertSame('Pentas Seni Akhir Tahun Meriah', $berita[0]['judul']);
        $this->assertSame('https://sekolah.test/foto/pentas.jpg', $berita[0]['gambar']);
        $this->assertSame('Ratusan siswa tampil di pentas seni.', $berita[0]['ringkasan']);
        $this->assertSame('03 Desember 2026', $berita[0]['tanggal']);
    }

    public function test_falls_back_to_last_successful_result_when_website_is_down(): void
    {
        Http::preventStrayRequests();
        Sleep::fake();
        $layanan = app(BeritaWebsite::class);

        Http::fake(['sekolah.test/feed' => Http::response($this->fixture('feed.xml'), 200, ['Content-Type' => 'application/rss+xml'])]);
        $layanan->segarkan(['https://sekolah.test/feed'], 5);

        Http::fake(['sekolah.test/feed' => Http::failedConnection()]);
        $berita = $layanan->segarkan(['https://sekolah.test/feed'], 5);

        $this->assertCount(2, $berita);
        $this->assertSame('Lomba Kebersihan Kelas Dimulai', $berita[0]['judul']);
    }

    public function test_returns_no_news_and_makes_no_request_without_links(): void
    {
        Http::preventStrayRequests();
        Http::fake();

        $this->assertSame([], app(BeritaWebsite::class)->ambil(['', '  '], 5));
        Http::assertNothingSent();
    }
}
