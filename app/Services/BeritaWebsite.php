<?php

namespace App\Services;

use Carbon\Carbon;
use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use SimpleXMLElement;
use Throwable;

/**
 * Mengambil berita dari link website yang diisi admin mading.
 *
 * Satu link bisa berupa halaman beranda/daftar berita, feed RSS/Atom, atau
 * situs WordPress. Urutan yang dicoba untuk tiap link:
 *  1. link itu sendiri adalah feed RSS/Atom;
 *  2. feed yang diumumkan halaman (<link rel="alternate" type="application/rss+xml">);
 *  3. REST API WordPress (<link rel="https://api.w.org/">);
 *  4. kartu <article> di halaman (judul, foto, ringkasan, tanggal);
 *  5. tautan artikel di halaman, lalu meta Open Graph tiap artikel.
 *
 * Hasil disimpan di cache supaya website tidak dipanggil tiap kali layar
 * memperbarui data, dan hasil terakhir yang berhasil dipakai bila website mati.
 */
class BeritaWebsite
{
    /** Detik hasil dianggap segar, lalu batas detik hasil lama masih boleh dipakai sambil diperbarui. */
    private const CACHE_DETIK = [600, 3600];

    /**
     * @param  list<string>  $links
     * @return list<array{judul: string, ringkasan: string, gambar: ?string, tanggal: ?string, url: string, sumber: string}>
     */
    public function ambil(array $links, int $jumlah): array
    {
        $links = array_values(array_filter(array_map('trim', $links)));
        if ($links === []) {
            return [];
        }

        $kunci = $this->kunciCache($links, $jumlah);

        return Cache::flexible($kunci, self::CACHE_DETIK, function () use ($links, $jumlah, $kunci) {
            $hasil = $this->kumpulkan($links, $jumlah);

            if ($hasil !== []) {
                Cache::forever($kunci.'.terakhir', $hasil);

                return $hasil;
            }

            return Cache::get($kunci.'.terakhir', []);
        });
    }

    /**
     * Buang cache lalu ambil ulang dari website (dipakai tombol "cek berita" di pengaturan).
     *
     * @param  list<string>  $links
     * @return list<array{judul: string, ringkasan: string, gambar: ?string, tanggal: ?string, url: string, sumber: string}>
     */
    public function segarkan(array $links, int $jumlah): array
    {
        Cache::forget($this->kunciCache(array_values(array_filter(array_map('trim', $links))), $jumlah));

        return $this->ambil($links, $jumlah);
    }

    /** @param  list<string>  $links */
    private function kunciCache(array $links, int $jumlah): string
    {
        return 'mading.berita.'.md5(implode('|', $links).'|'.$jumlah);
    }

    /**
     * Ambil berita dari semua link, gabungkan, urutkan terbaru dulu.
     *
     * @param  list<string>  $links
     * @return list<array{judul: string, ringkasan: string, gambar: ?string, tanggal: ?string, url: string, sumber: string}>
     */
    public function kumpulkan(array $links, int $jumlah): array
    {
        $semua = [];
        foreach ($links as $link) {
            try {
                $semua = array_merge($semua, $this->dariLink($link, $jumlah));
            } catch (Throwable $e) {
                Log::warning("Mading: berita dari {$link} gagal diambil — {$e->getMessage()}");
            }
        }

        return collect($semua)
            ->unique('url')
            ->sortByDesc(fn (array $b) => $b['waktu'] ?? 0)
            ->take($jumlah)
            ->map(fn (array $b) => [
                'judul' => $b['judul'],
                'ringkasan' => $b['ringkasan'],
                'gambar' => $b['gambar'],
                'tanggal' => $b['waktu'] ? Carbon::createFromTimestamp($b['waktu'], config('app.timezone'))->translatedFormat('d F Y') : null,
                'url' => $b['url'],
                'sumber' => (string) parse_url($b['url'], PHP_URL_HOST),
            ])
            ->values()
            ->all();
    }

    /**
     * @return list<array{judul: string, ringkasan: string, gambar: ?string, waktu: ?int, url: string}>
     */
    private function dariLink(string $url, int $jumlah): array
    {
        $respon = $this->http()->get($url);
        if (! $respon->successful()) {
            Log::warning("Mading: {$url} menjawab HTTP {$respon->status()}");

            return [];
        }

        if ($this->adalahFeed($respon)) {
            return $this->dariFeed($respon->body(), $url);
        }

        $xpath = $this->xpath($respon->body());

        foreach ($xpath->query('//link[@rel="alternate"][contains(@type,"rss") or contains(@type,"atom")]/@href') as $href) {
            $feed = $this->http()->get($this->absolut($href->nodeValue, $url));
            if ($feed->successful() && ($hasil = $this->dariFeed($feed->body(), $url))) {
                return $hasil;
            }
        }

        $api = $xpath->query('//link[@rel="https://api.w.org/"]/@href')->item(0)?->nodeValue;
        if ($api && ($hasil = $this->dariWordPress($this->absolut($api, $url), $jumlah))) {
            return $hasil;
        }

        $hasil = $this->dariKartuArtikel($xpath, $url);
        if ($hasil !== []) {
            return $this->lengkapiDariHalaman(array_slice($hasil, 0, $jumlah));
        }

        return $this->dariTautan($xpath, $url, $jumlah);
    }

    private function http(): PendingRequest
    {
        return Http::connectTimeout(4)
            ->timeout(10)
            ->retry(2, 300, fn (Throwable $e) => $e instanceof ConnectionException, throw: false)
            ->withUserAgent('MadingDigital/1.0 (+layar informasi sekolah)')
            ->accept('text/html,application/xhtml+xml,application/rss+xml,application/atom+xml,application/xml;q=0.9,*/*;q=0.8');
    }

    private function adalahFeed(Response $respon): bool
    {
        $jenis = strtolower((string) $respon->header('Content-Type'));
        $awal = ltrim(substr($respon->body(), 0, 300));

        return str_contains($jenis, 'rss') || str_contains($jenis, 'atom')
            || (str_contains($jenis, 'xml') && ! str_contains($jenis, 'html'))
            || preg_match('/^(<\?xml[^>]*>\s*)?<(rss|feed|rdf:RDF)[\s>]/i', $awal) === 1;
    }

    /**
     * @return list<array{judul: string, ringkasan: string, gambar: ?string, waktu: ?int, url: string}>
     */
    private function dariFeed(string $xml, string $dasar): array
    {
        $lama = libxml_use_internal_errors(true);
        $feed = simplexml_load_string($xml, SimpleXMLElement::class, LIBXML_NOCDATA);
        libxml_use_internal_errors($lama);
        if (! $feed) {
            return [];
        }

        $hasil = [];
        $item = $feed->channel->item ?? null;
        if ($item === null || count($item) === 0) {
            $item = $feed->item ?? null; // RSS 1.0 (RDF)
        }

        foreach ($item ?? [] as $i) {
            $isi = (string) ($i->children('content', true)->encoded ?? '') ?: (string) $i->description;
            $hasil[] = $this->butir(
                judul: (string) $i->title,
                url: $this->absolut((string) $i->link, $dasar),
                isi: $isi,
                gambar: $this->gambarFeed($i, $isi, $dasar),
                tanggal: (string) ($i->pubDate ?: $i->children('dc', true)->date),
            );
        }

        foreach ($feed->entry ?? [] as $e) { // Atom
            $tautan = '';
            foreach ($e->link as $l) {
                if (in_array((string) $l['rel'], ['', 'alternate'], true)) {
                    $tautan = (string) $l['href'];
                }
            }
            $isi = (string) ($e->summary ?: $e->content);
            $hasil[] = $this->butir(
                judul: (string) $e->title,
                url: $this->absolut($tautan, $dasar),
                isi: $isi,
                gambar: $this->gambarFeed($e, (string) $e->content ?: $isi, $dasar),
                tanggal: (string) ($e->published ?: $e->updated),
            );
        }

        return array_values(array_filter($hasil));
    }

    private function gambarFeed(SimpleXMLElement $i, string $isi, string $dasar): ?string
    {
        $media = $i->children('media', true);
        $kandidat = [
            (string) ($media->content ? $media->content->attributes()->url : ''),
            (string) ($media->thumbnail ? $media->thumbnail->attributes()->url : ''),
            (string) ($media->group->content ?? null ? $media->group->content->attributes()->url : ''),
        ];
        foreach ($i->enclosure ?? [] as $enc) {
            if (str_starts_with((string) $enc['type'], 'image')) {
                $kandidat[] = (string) $enc['url'];
            }
        }
        if (preg_match('/<img[^>]+src=["\']([^"\']+)/i', $isi, $m)) {
            $kandidat[] = html_entity_decode($m[1]);
        }

        $gambar = collect($kandidat)->first(fn ($k) => $k !== '');

        return $gambar ? $this->absolut($gambar, $dasar) : null;
    }

    /**
     * @return list<array{judul: string, ringkasan: string, gambar: ?string, waktu: ?int, url: string}>
     */
    private function dariWordPress(string $api, int $jumlah): array
    {
        $respon = $this->http()->get(rtrim($api, '/').'/wp/v2/posts', ['_embed' => 1, 'per_page' => $jumlah]);
        if (! $respon->successful() || ! is_array($respon->json())) {
            return [];
        }

        return array_values(array_filter(array_map(fn (array $p) => $this->butir(
            judul: html_entity_decode((string) data_get($p, 'title.rendered')),
            url: (string) data_get($p, 'link'),
            isi: (string) (data_get($p, 'excerpt.rendered') ?: data_get($p, 'content.rendered')),
            gambar: data_get($p, '_embedded.wp:featuredmedia.0.source_url'),
            tanggal: (string) data_get($p, 'date'),
        ), $respon->json())));
    }

    /**
     * Kartu berita berbentuk <article> pada halaman daftar berita/beranda.
     *
     * @return list<array{judul: string, ringkasan: string, gambar: ?string, waktu: ?int, url: string}>
     */
    private function dariKartuArtikel(DOMXPath $xpath, string $dasar): array
    {
        $hasil = [];
        foreach ($xpath->query('//article') as $artikel) {
            $judulEl = $xpath->query('.//h1|.//h2|.//h3|.//h4', $artikel)->item(0);
            $tautan = $judulEl ? $xpath->query('.//a[@href]', $judulEl)->item(0) : null;
            $tautan ??= $xpath->query('.//a[@href]', $artikel)->item(0);
            if (! $tautan instanceof DOMElement) {
                continue;
            }

            $ringkasan = '';
            foreach ($xpath->query('.//p', $artikel) as $p) {
                if (mb_strlen(trim($p->textContent)) > 30) {
                    $ringkasan = $p->textContent;
                    break;
                }
            }

            $img = $xpath->query('.//img', $artikel)->item(0);
            $waktu = $xpath->query('.//time', $artikel)->item(0);

            $hasil[] = $this->butir(
                judul: $judulEl?->textContent ?? $tautan->textContent,
                url: $this->absolut($tautan->getAttribute('href'), $dasar),
                isi: $ringkasan,
                gambar: $img instanceof DOMElement ? $this->srcGambar($img, $dasar) : null,
                tanggal: $waktu instanceof DOMElement
                    ? ($waktu->getAttribute('datetime') ?: $waktu->textContent)
                    : $this->tanggalDariTeks($artikel->textContent),
            );
        }

        return array_values(array_filter($hasil));
    }

    /**
     * Cadangan terakhir: tautan di halaman yang tampak seperti artikel, lalu baca meta tiap artikel.
     *
     * @return list<array{judul: string, ringkasan: string, gambar: ?string, waktu: ?int, url: string}>
     */
    private function dariTautan(DOMXPath $xpath, string $dasar, int $jumlah): array
    {
        $host = parse_url($dasar, PHP_URL_HOST);
        $abaikan = '~/(tag|tags|category|kategori|page|login|register|daftar|kontak|contact|author|search|cari|feed)(/|$)~i';

        $kandidat = [];
        foreach ($xpath->query('//a[@href]') as $a) {
            $url = strtok($this->absolut($a->getAttribute('href'), $dasar), '#');
            $path = trim((string) parse_url($url, PHP_URL_PATH), '/');
            if (parse_url($url, PHP_URL_HOST) !== $host || $path === '' || mb_strlen(trim($a->textContent)) < 20
                || preg_match($abaikan, '/'.$path) || preg_match('/\.(jpe?g|png|gif|pdf|docx?|zip)$/i', $path)) {
                continue;
            }
            $kandidat[$url] = ['judul' => trim($a->textContent), 'ringkasan' => '', 'gambar' => null, 'waktu' => null, 'url' => $url];
        }

        $hasil = $this->lengkapiDariHalaman(array_slice(array_values($kandidat), 0, $jumlah * 2), wajibArtikel: true);

        return array_slice($hasil, 0, $jumlah);
    }

    /**
     * Buka halaman tiap berita (paralel) untuk melengkapi foto, ringkasan, dan tanggal dari meta Open Graph.
     *
     * @param  list<array{judul: string, ringkasan: string, gambar: ?string, waktu: ?int, url: string}>  $butir
     * @return list<array{judul: string, ringkasan: string, gambar: ?string, waktu: ?int, url: string}>
     */
    private function lengkapiDariHalaman(array $butir, bool $wajibArtikel = false): array
    {
        $perlu = array_filter($butir, fn ($b) => $wajibArtikel || ! $b['gambar'] || ! $b['ringkasan'] || ! $b['waktu']);
        if ($perlu === []) {
            return $butir;
        }

        $respon = Http::pool(fn (Pool $pool) => array_map(
            fn ($i) => $pool->as((string) $i)->connectTimeout(4)->timeout(10)
                ->withUserAgent('MadingDigital/1.0 (+layar informasi sekolah)')->get($butir[$i]['url']),
            array_keys($perlu),
        ));

        foreach ($perlu as $i => $b) {
            $r = $respon[(string) $i] ?? null;
            if (! $r instanceof Response || ! $r->successful()) {
                if ($wajibArtikel) {
                    unset($butir[$i]);
                }

                continue;
            }

            $meta = $this->metaHalaman($this->xpath($r->body()));
            if ($wajibArtikel && ! $meta['artikel'] && ! $meta['gambar']) {
                unset($butir[$i]);

                continue;
            }

            $butir[$i]['judul'] = $wajibArtikel && $meta['judul'] ? $meta['judul'] : $b['judul'];
            $butir[$i]['gambar'] = $b['gambar'] ?: ($meta['gambar'] ? $this->absolut($meta['gambar'], $b['url']) : null);
            $butir[$i]['ringkasan'] = $b['ringkasan'] ?: Str::limit($meta['ringkasan'], 260);
            $butir[$i]['waktu'] = $b['waktu'] ?: $this->waktu($meta['tanggal']);
        }

        return array_values($butir);
    }

    /**
     * @return array{judul: string, ringkasan: string, gambar: string, tanggal: string, artikel: bool}
     */
    private function metaHalaman(DOMXPath $xpath): array
    {
        $meta = function (string ...$nama) use ($xpath): string {
            foreach ($nama as $n) {
                $nilai = $xpath->query("//meta[@property='{$n}' or @name='{$n}']/@content")->item(0)?->nodeValue;
                if ($nilai) {
                    return trim($nilai);
                }
            }

            return '';
        };

        $judul = $meta('og:title', 'twitter:title') ?: trim((string) $xpath->query('//title')->item(0)?->textContent);

        return [
            'judul' => trim(preg_replace('/\s+[|—–-]\s+[^|—–-]+$/u', '', $judul)), // buang " — Nama Situs"
            'ringkasan' => $meta('og:description', 'description', 'twitter:description'),
            'gambar' => $meta('og:image', 'og:image:url', 'twitter:image'),
            'tanggal' => $meta('article:published_time', 'datePublished')
                ?: (string) $xpath->query('//time/@datetime')->item(0)?->nodeValue,
            'artikel' => $meta('og:type') === 'article' || $xpath->query('//article')->length > 0,
        ];
    }

    /**
     * @return array{judul: string, ringkasan: string, gambar: ?string, waktu: ?int, url: string}|null
     */
    private function butir(string $judul, string $url, string $isi, ?string $gambar, string $tanggal): ?array
    {
        $judul = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($judul))));
        if (mb_strlen($judul) < 5 || ! preg_match('~^https?://~i', $url)) {
            return null;
        }

        return [
            'judul' => $judul,
            'ringkasan' => Str::limit(trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($isi)))), 260),
            'gambar' => $gambar ?: null,
            'waktu' => $this->waktu($tanggal),
            'url' => $url,
        ];
    }

    private function srcGambar(DOMElement $img, string $dasar): ?string
    {
        foreach (['data-src', 'data-lazy-src', 'data-original', 'src'] as $atribut) {
            $src = trim($img->getAttribute($atribut));
            if ($src !== '' && ! str_starts_with($src, 'data:')) {
                return $this->absolut($src, $dasar);
            }
        }
        $srcset = trim($img->getAttribute('srcset'));

        return $srcset !== '' ? $this->absolut(strtok($srcset, ' '), $dasar) : null;
    }

    /**
     * Cari tanggal tertulis biasa di teks kartu, mis. "20 Oktober 2026", "5 Des 2026", atau "Dec 5, 2026".
     * Hasilnya Y-m-d, atau string kosong bila tidak ada.
     */
    private function tanggalDariTeks(string $teks): string
    {
        $bulan = ['jan' => 1, 'feb' => 2, 'mar' => 3, 'apr' => 4, 'mei' => 5, 'may' => 5, 'jun' => 6, 'jul' => 7,
            'agu' => 8, 'agt' => 8, 'aug' => 8, 'sep' => 9, 'okt' => 10, 'oct' => 10, 'nov' => 11, 'des' => 12, 'dec' => 12];
        $pola = implode('|', array_keys($bulan));

        if (preg_match("/\b(\d{1,2})\s+({$pola})[a-z]*\.?\s+(\d{4})\b/iu", $teks, $m)) {
            [$hari, $namaBulan, $tahun] = [$m[1], $m[2], $m[3]];
        } elseif (preg_match("/\b({$pola})[a-z]*\.?\s+(\d{1,2}),?\s+(\d{4})\b/iu", $teks, $m)) {
            [$namaBulan, $hari, $tahun] = [$m[1], $m[2], $m[3]];
        } else {
            return '';
        }

        return sprintf('%04d-%02d-%02d', $tahun, $bulan[strtolower($namaBulan)], $hari);
    }

    private function waktu(string $tanggal): ?int
    {
        $tanggal = trim($tanggal);
        if ($tanggal === '') {
            return null;
        }

        try {
            return Carbon::parse($tanggal)->getTimestamp();
        } catch (Throwable) {
            return null;
        }
    }

    private function xpath(string $html): DOMXPath
    {
        $dom = new DOMDocument;
        $lama = libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="UTF-8">'.$html, LIBXML_NOWARNING | LIBXML_NOERROR);
        libxml_clear_errors();
        libxml_use_internal_errors($lama);

        return new DOMXPath($dom);
    }

    /** Ubah href relatif menjadi alamat lengkap berdasarkan halaman asalnya. */
    private function absolut(string $href, string $dasar): string
    {
        $href = trim(html_entity_decode($href));
        if ($href === '' || preg_match('~^[a-z][a-z0-9+.-]*:~i', $href)) {
            return $href;
        }

        $b = parse_url($dasar);
        $akar = ($b['scheme'] ?? 'https').'://'.($b['host'] ?? '').(isset($b['port']) ? ':'.$b['port'] : '');

        if (str_starts_with($href, '//')) {
            return ($b['scheme'] ?? 'https').':'.$href;
        }
        if (str_starts_with($href, '/')) {
            return $akar.$href;
        }

        $folder = preg_replace('~/[^/]*$~', '/', $b['path'] ?? '/');

        return $akar.($folder ?: '/').$href;
    }
}
