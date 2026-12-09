<?php

namespace App\Services;

use App\Models\Setting;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Mengumpulkan semua informasi yang ditampilkan mading dari aplikasi lain:
 *  - Data Center  : identitas sekolah, guru, siswa, rombel, mapel, tahun ajaran
 *  - Presensi     : rekap kehadiran siswa & guru hari ini
 *  - Kurikulum    : jadwal mengajar (ruang & guru) dan agenda mengajar hari ini
 *  - Website      : berita & pengumuman
 *
 * Setiap sumber dibungkus try/catch: bila satu aplikasi mati, bagian lain
 * mading tetap tampil.
 */
class MadingData
{
    /** Kode status absensi aplikasi Presensi. */
    private const STATUS = [0 => 'masuk', 1 => 'pulang', 2 => 'sakit', 3 => 'izin', 4 => 'alpha', 5 => 'dinas', 6 => 'cuti'];

    private const HARI = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];

    private Carbon $now;

    private ?object $tahunAjaran = null;

    private bool $tahunAjaranDimuat = false;

    public function __construct()
    {
        $this->now = Carbon::now();
    }

    public function semua(): array
    {
        return [
            'waktu' => $this->now->toIso8601String(),
            'sekolah' => $this->sekolah(),
            'libur' => $this->hariLibur(),
            'absensi_siswa' => $this->absensiSiswa(),
            'jadwal' => $this->rekapJadwal(),
            'berita' => $this->berita(),
            'running_text' => $this->runningText(),
        ];
    }

    // ------------------------------------------------------------------
    //  Identitas sekolah
    // ------------------------------------------------------------------

    public function sekolah(): array
    {
        $nama = Setting::ambil('nama_sekolah');
        $logo = Setting::ambil('logo') ? asset('storage/'.Setting::ambil('logo')) : null;
        $alamat = null;

        $dc = $this->aman(fn () => DB::connection('datacenter')->table('sekolah')->first());
        if ($dc) {
            $nama = $nama ?: $dc->nama_sekolah;
            $alamat = trim(collect([$dc->alamat, $dc->kecamatan, $dc->kabupaten])->filter()->implode(', '));
            if (! $logo && $dc->logo) {
                $logo = route('media', ['sumber' => 'datacenter', 'path' => $dc->logo]);
            }
        }

        if (! $nama) {
            $k = $this->aman(fn () => DB::connection('kurikulum')->table('identitas_sekolah')->first());
            $nama = $k->nama_sekolah ?? 'Nama Sekolah';
            $alamat = $alamat ?: ($k->alamat ?? null);
        }

        return [
            'nama' => $nama,
            'alamat' => $alamat,
            'logo' => $logo,
            'judul' => Setting::ambil('judul'),
            'tahun_ajaran' => $this->tahunAjaran()->nama_tahun_ajaran ?? null,
        ];
    }

    // ------------------------------------------------------------------
    //  Presensi
    // ------------------------------------------------------------------

    public function hariLibur(): ?string
    {
        $tgl = $this->now->toDateString();

        $libur = $this->aman(fn () => DB::connection('absensi')->table('hari_libur')
            ->where('tanggal', '<=', $tgl)
            ->where(fn ($q) => $q->where('tanggal_selesai', '>=', $tgl)
                ->orWhere(fn ($q) => $q->whereNull('tanggal_selesai')->where('tanggal', $tgl)))
            ->value('keterangan'));

        return $libur ?: null;
    }

    /** Pengaturan jam masuk/batas terlambat hari ini dari aplikasi Presensi. */
    private function jadwalAbsensi(string $tipe): ?object
    {
        return $this->aman(fn () => DB::connection('absensi')->table('jadwal_absensi')
            ->where('tipe', $tipe)->where('hari', $this->now->dayOfWeekIso)->first());
    }

    /**
     * Rekap kehadiran siswa hari ini: total sekolah + rincian per kelas.
     * Logika sama dengan aplikasi Presensi: hadir/terlambat dihitung dari jam
     * masuk (kode 0) terhadap batas_terlambat; kode 2–6 = ketidakhadiran.
     */
    public function absensiSiswa(): array
    {
        $ta = $this->tahunAjaran();
        $jadwal = $this->jadwalAbsensi('siswa');
        $batas = $jadwal->batas_terlambat ?? null;

        $roster = $this->aman(fn () => DB::connection('datacenter')->table('siswa as s')
            ->join('siswa_rombel as sr', function ($j) use ($ta) {
                $j->on('sr.siswa_id', '=', 's.id')->where('sr.tahun_ajaran_id', $ta->id ?? 0);
            })
            ->join('rombongan_belajar as rb', 'rb.id', '=', 'sr.rombongan_belajar_id')
            ->where('s.is_aktif', 1)->where('s.status_siswa', 'Aktif')
            ->selectRaw("COALESCE(NULLIF(s.nis,''), s.nisn) as nis, s.nisn, s.nama_siswa as nama, rb.id as kelas_id, rb.nama_rombel as kelas, rb.tingkat")
            ->orderBy('rb.tingkat')->orderBy('rb.nama_rombel')
            ->get(), collect());

        $log = $this->logAbsensi('absensi_siswa', 'nis');

        $kosong = ['total' => 0, 'hadir' => 0, 'terlambat' => 0, 'sakit' => 0, 'izin' => 0, 'alpha' => 0, 'dispen' => 0, 'belum' => 0];
        $total = $kosong;
        $perKelas = [];
        $terlambatList = [];

        $tambah = function (array &$r, string $kategori) {
            $r['total']++;
            $r[$kategori]++;
            if ($kategori === 'terlambat') {
                $r['hadir']++; // terlambat tetap dihitung hadir
            }
        };

        foreach ($roster as $s) {
            $status = $this->statusHarian($log[$s->nis] ?? ($log[$s->nisn] ?? null), $batas);
            // Siswa tidak mengenal dinas luar/cuti: dinas → dispensasi, cuti → izin.
            $kategori = ['dinas' => 'dispen', 'cuti' => 'izin'][$status['kategori']] ?? $status['kategori'];
            $k = $s->kelas;
            $perKelas[$k] ??= ['kelas' => $k] + $kosong;

            $tambah($total, $kategori);
            $tambah($perKelas[$k], $kategori);

            if ($kategori === 'terlambat') {
                $terlambatList[] = ['nama' => $s->nama, 'kelas' => $k, 'jam' => $status['jam']];
            }
        }

        $total['persen'] = $total['total'] ? round($total['hadir'] / $total['total'] * 100, 1) : 0;
        foreach ($perKelas as &$r) {
            $r['persen'] = $r['total'] ? round($r['hadir'] / $r['total'] * 100) : 0;
        }
        unset($r);

        return [
            'total' => $total,
            'kelas' => array_values($perKelas),
            'terlambat' => $terlambatList,
            'jam_masuk' => $jadwal->jam_masuk ?? null,
            'batas_terlambat' => $batas,
            'hari_sekolah' => $jadwal ? ! $jadwal->libur : true,
        ];
    }

    /** @return array<string, array<int, object>> log absensi hari ini dikelompokkan per nomor induk */
    private function logAbsensi(string $tabel, string $kolom): array
    {
        return $this->aman(fn () => DB::connection('absensi')->table($tabel)
            ->where('tanggal', $this->now->toDateString())
            ->orderBy('jam')
            ->get([$kolom, 'jam', 'status'])
            ->groupBy($kolom)->map->all()->all(), []);
    }

    /** Ubah log satu orang hari ini menjadi satu kategori status. */
    private function statusHarian(?array $baris, ?string $batas): array
    {
        $hasil = ['kategori' => 'belum', 'jam' => null, 'pulang' => null];
        if (! $baris) {
            return $hasil;
        }

        foreach ($baris as $b) {
            $s = self::STATUS[$b->status] ?? null;
            if ($s === 'masuk' && ! $hasil['jam']) {
                $hasil['jam'] = substr((string) $b->jam, 0, 5);
                $hasil['kategori'] = ($batas && $b->jam > $batas) ? 'terlambat' : 'hadir';
            } elseif ($s === 'pulang') {
                $hasil['pulang'] = substr((string) $b->jam, 0, 5);
                if ($hasil['kategori'] === 'belum') {
                    $hasil['kategori'] = 'hadir';
                }
            } elseif ($s && $hasil['kategori'] === 'belum') {
                $hasil['kategori'] = $s; // sakit / izin / alpha / dinas / cuti
            }
        }

        return $hasil;
    }

    // ------------------------------------------------------------------
    //  Kurikulum
    // ------------------------------------------------------------------

    /**
     * Rekap jadwal mengajar hari berjalan, mengikuti jam sekarang.
     * Untuk tiap kelas (rombel) ditampilkan pelajaran yang sedang berlangsung;
     * bila kelas itu sedang tidak ada pelajaran, ditampilkan pelajaran berikutnya.
     * Jam pelajaran berurutan dengan guru & mapel sama digabung (mis. jam 1–3).
     */
    public function rekapJadwal(): array
    {
        $hari = self::HARI[$this->now->dayOfWeekIso];
        $jamSekarang = $this->now->format('H:i:s');
        $hasil = ['hari' => $hari, 'jam' => $this->now->format('H:i'), 'jam_ke' => null, 'total_kelas' => 0, 'daftar' => []];
        $ta = $this->tahunAjaran();

        $rows = $this->aman(fn () => DB::connection('kurikulum')->table('jadwal_mengajar as j')
            ->join('jam_mengajar as jm', 'jm.id', '=', 'j.jam_mengajar_id')
            ->where('j.hari', $hari)
            ->when($ta, fn ($q) => $q->where(fn ($q) => $q->whereNull('j.tahun_ajaran')
                ->orWhere('j.tahun_ajaran', '')
                ->orWhereIn('j.tahun_ajaran', [$ta->nama_tahun_ajaran, $ta->kode_tahun_ajaran, (string) $ta->id])))
            ->orderBy('j.kelas_id')->orderBy('jm.jam_mulai')
            ->get(['j.guru_id', 'j.kelas_id', 'j.mata_pelajaran_id', 'jm.jam_ke', 'jm.jam_mulai', 'jm.jam_selesai']), collect());

        if ($rows->isEmpty()) {
            return $hasil;
        }

        // Jam pelajaran ke berapa yang sedang berjalan sekarang.
        $aktif = $rows->first(fn ($r) => $r->jam_mulai <= $jamSekarang && $jamSekarang < $r->jam_selesai);
        if ($aktif) {
            $hasil['jam_ke'] = ['jam_ke' => $aktif->jam_ke, 'waktu' => substr($aktif->jam_mulai, 0, 5).'–'.substr($aktif->jam_selesai, 0, 5)];
        }

        // Gabungkan jam berurutan per kelas menjadi blok.
        $blok = [];
        foreach ($rows as $r) {
            $akhir = empty($blok[$r->kelas_id]) ? null : end($blok[$r->kelas_id]);
            if ($akhir && $akhir->guru_id == $r->guru_id && $akhir->mata_pelajaran_id == $r->mata_pelajaran_id
                && $akhir->jam_selesai === $r->jam_mulai) {
                $akhir->jam_selesai = $r->jam_selesai;
                $akhir->jam_ke_akhir = $r->jam_ke;
                continue;
            }
            $r->jam_ke_akhir = $r->jam_ke;
            $blok[$r->kelas_id][] = clone $r;
        }
        $hasil['total_kelas'] = count($blok);

        // Pilih per kelas: yang berlangsung, kalau tidak ada yang berikutnya.
        $pilih = [];
        foreach ($blok as $kelasId => $daftar) {
            $b = collect($daftar)->first(fn ($b) => $b->jam_mulai <= $jamSekarang && $jamSekarang < $b->jam_selesai);
            $status = 'berlangsung';
            if (! $b) {
                $b = collect($daftar)->first(fn ($b) => $b->jam_mulai > $jamSekarang);
                $status = 'berikutnya';
            }
            if ($b) {
                $b->status = $status;
                $pilih[] = $b;
            }
        }

        if (! $pilih) {
            return $hasil; // pelajaran hari ini sudah selesai semua
        }

        [$guru, $kelas, $mapel] = $this->namaMaster(collect($pilih));

        $hasil['daftar'] = collect($pilih)->map(fn ($b) => [
            'kelas' => $kelas[$b->kelas_id] ?? '-',
            'jam_ke' => $b->jam_ke == $b->jam_ke_akhir ? (string) $b->jam_ke : $b->jam_ke.'–'.$b->jam_ke_akhir,
            'waktu' => substr($b->jam_mulai, 0, 5).'–'.substr($b->jam_selesai, 0, 5),
            'mapel' => $mapel[$b->mata_pelajaran_id] ?? '-',
            'guru' => $guru[$b->guru_id] ?? '-',
            'status' => $b->status,
        ])->sort(fn ($a, $b) => strnatcasecmp($a['kelas'], $b['kelas']))->values()->all();

        return $hasil;
    }

    /** Peta id → nama untuk guru, kelas (rombel), dan mapel dari Data Center. */
    private function namaMaster($rows): array
    {
        $dc = fn ($tabel, $kolom, $ids) => $this->aman(fn () => DB::connection('datacenter')->table($tabel)
            ->whereIn('id', $rows->pluck($ids)->filter()->unique())->pluck($kolom, 'id')->all(), []);

        return [
            $dc('guru', 'nama_ptk', 'guru_id'),
            $dc('rombongan_belajar', 'nama_rombel', 'kelas_id'),
            $dc('mata_pelajaran', 'nama_mapel', 'mata_pelajaran_id'),
        ];
    }

    // ------------------------------------------------------------------
    //  Website
    // ------------------------------------------------------------------

    public function berita(): array
    {
        $jumlah = max(1, (int) Setting::ambil('jumlah_berita', 8));
        $web = rtrim((string) config('mading.website_url'), '/');

        return $this->aman(fn () => DB::connection('website')->table('posts')
            ->where('status', 'published')
            ->where(fn ($q) => $q->whereNull('published_at')->orWhere('published_at', '<=', $this->now))
            ->orderByDesc('published_at')
            ->limit($jumlah)
            ->get(['title', 'slug', 'excerpt', 'body', 'image', 'published_at'])
            ->map(fn ($p) => [
                'judul' => $p->title,
                'ringkasan' => Str::limit(trim(html_entity_decode(strip_tags($p->excerpt ?: $p->body))), 260),
                'gambar' => $p->image ? route('media', ['sumber' => 'website', 'path' => $p->image]) : null,
                'tanggal' => $p->published_at ? Carbon::parse($p->published_at)->translatedFormat('d F Y') : null,
                'url' => $web ? $web.'/berita/'.$p->slug : null,
            ])->all(), []);
    }

    public function runningText(): array
    {
        $teks = collect(preg_split('/\r\n|\r|\n/', (string) Setting::ambil('running_text')))
            ->map(fn ($t) => trim($t))->filter()->values();

        if (Setting::ambil('running_pengumuman') === '1') {
            $pengumuman = $this->aman(fn () => DB::connection('website')->table('announcements')
                ->where('status', 'published')
                ->where(fn ($q) => $q->whereNull('published_at')->orWhere('published_at', '<=', $this->now))
                ->orderByDesc('is_pinned')->orderByDesc('published_at')
                ->limit(5)->pluck('title'), collect());
            $teks = $teks->merge($pengumuman->map(fn ($t) => 'PENGUMUMAN: '.$t));
        }

        return $teks->all();
    }

    // ------------------------------------------------------------------
    //  Utilitas
    // ------------------------------------------------------------------

    private function tahunAjaran(): ?object
    {
        if (! $this->tahunAjaranDimuat) {
            $this->tahunAjaranDimuat = true;
            $this->tahunAjaran = $this->aman(fn () => DB::connection('datacenter')->table('tahun_ajaran')
                ->where('is_aktif', 1)->first());
        }

        return $this->tahunAjaran;
    }

    /** Jalankan query; bila sumber data gagal, catat di log dan kembalikan nilai cadangan. */
    private function aman(callable $fn, $cadangan = null)
    {
        try {
            return $fn();
        } catch (\Throwable $e) {
            Log::warning('Mading: sumber data gagal dibaca — '.$e->getMessage());

            return $cadangan;
        }
    }
}
