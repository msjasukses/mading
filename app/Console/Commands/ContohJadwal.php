<?php

namespace App\Console\Commands;

use App\Models\Setting;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Mengisi data CONTOH jadwal mengajar (Senin–Jumat, jam 1–8) ke database
 * aplikasi Kurikulum supaya slide Rekap Jadwal Mengajar bisa dicoba.
 *
 *   php artisan mading:contoh-jadwal          isi contoh
 *   php artisan mading:contoh-jadwal --hapus  hapus lagi semua data contoh
 *
 * Id baris yang dibuat dicatat di pengaturan mading, jadi --hapus hanya
 * menghapus data contoh, bukan jadwal asli yang diisi lewat aplikasi Kurikulum.
 */
class ContohJadwal extends Command
{
    protected $signature = 'mading:contoh-jadwal {--hapus : Hapus data contoh yang pernah dibuat}';

    protected $description = 'Isi / hapus data contoh jadwal mengajar di database Kurikulum';

    /** Jam pelajaran yang dipakai contoh (jam yang belum ada akan dibuat). */
    private const JAM = [
        1 => ['07:00', '07:45'], 2 => ['07:45', '08:30'], 3 => ['08:30', '09:15'], 4 => ['09:15', '10:00'],
        5 => ['10:15', '11:00'], 6 => ['11:00', '11:45'], 7 => ['12:30', '13:15'], 8 => ['13:15', '14:00'],
    ];

    private const HARI = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat'];

    public function handle(): int
    {
        $k = DB::connection('kurikulum');

        if ($this->option('hapus')) {
            $jadwal = json_decode(Setting::ambil('contoh_jadwal_ids', '[]'), true) ?: [];
            $jam = json_decode(Setting::ambil('contoh_jam_ids', '[]'), true) ?: [];
            $k->table('jadwal_mengajar')->whereIn('id', $jadwal)->delete();
            $k->table('jam_mengajar')->whereIn('id', $jam)->delete();
            Setting::simpan(['contoh_jadwal_ids' => '[]', 'contoh_jam_ids' => '[]']);
            $this->info('Dihapus: '.count($jadwal).' baris jadwal contoh, '.count($jam).' jam pelajaran contoh.');

            return self::SUCCESS;
        }

        if (json_decode(Setting::ambil('contoh_jadwal_ids', '[]'), true)) {
            $this->warn('Data contoh sudah ada. Jalankan dengan --hapus dulu bila ingin membuat ulang.');

            return self::FAILURE;
        }

        $dc = DB::connection('datacenter');
        $ta = $dc->table('tahun_ajaran')->where('is_aktif', 1)->first();
        if (! $ta) {
            $this->error('Tahun ajaran aktif tidak ditemukan di Data Center.');

            return self::FAILURE;
        }

        $kelas = $dc->table('rombongan_belajar')->where('tahun_ajaran_id', $ta->id)->orderBy('tingkat')->orderBy('nama_rombel')->get();
        $mapel = $dc->table('mata_pelajaran')->where('is_aktif', 1)->orderBy('id')->get();
        $guruAktif = $dc->table('guru')->where('is_aktif', 1)->orderBy('id')->pluck('id')->all();
        $penugasan = $dc->table('guru_mapel')->where('tahun_ajaran_id', $ta->id)->get()
            ->mapWithKeys(fn ($g) => [$g->rombongan_belajar_id.'|'.$g->mata_pelajaran_id => $g->guru_id]);

        if ($kelas->isEmpty() || $mapel->isEmpty() || ! $guruAktif) {
            $this->error('Data rombel / mapel / guru di Data Center masih kosong.');

            return self::FAILURE;
        }

        // 1) Pastikan jam pelajaran 1–8 ada.
        $jamIdBaru = [];
        $jamId = [];
        foreach (self::JAM as $ke => [$mulai, $selesai]) {
            $ada = $k->table('jam_mengajar')->where('jam_ke', $ke)->whereNull('hari')->whereNull('tingkat_kelas_id')->first();
            if ($ada) {
                $jamId[$ke] = $ada->id;
                continue;
            }
            $jamId[$ke] = $jamIdBaru[] = $k->table('jam_mengajar')->insertGetId([
                'jam_ke' => $ke, 'nama' => 'Jam ke-'.$ke, 'jam_mulai' => $mulai, 'jam_selesai' => $selesai,
                'keterangan' => 'contoh mading', 'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        // 2) Susun jadwal: tiap hari 4 blok × 2 jam. Mapel digilir per kelas dengan
        //    jarak 3 supaya pada jam yang sama tiap kelas mendapat mapel berbeda;
        //    bila gurunya tetap bentrok, dicari mapel lain.
        $ruangKhusus = ['Pendidikan Jasmani' => 'Lapangan', 'Informatika' => 'Lab Komputer', 'Ilmu Pengetahuan Alam' => 'Lab IPA'];
        $guruUntuk = function ($kelasId, $mapelId, $idx) use ($penugasan, $guruAktif) {
            return $penugasan[$kelasId.'|'.$mapelId] ?? $guruAktif[$idx % count($guruAktif)];
        };

        $idJadwal = [];
        $n = $mapel->count();
        $k->transaction(function () use ($k, $kelas, $mapel, $n, $jamId, $guruUntuk, $ruangKhusus, $ta, &$idJadwal) {
            foreach (self::HARI as $d => $hari) {
                foreach ([[1, 2], [3, 4], [5, 6], [7, 8]] as $b => $jamBlok) {
                    $guruTerpakai = [];
                    foreach ($kelas as $i => $kl) {
                        for ($coba = 0; $coba < $n; $coba++) {
                            $idx = ($d * 4 + $b + $i * 3 + $coba) % $n;
                            $m = $mapel[$idx];
                            $guru = $guruUntuk($kl->id, $m->id, $idx);
                            if (! in_array($guru, $guruTerpakai)) {
                                break;
                            }
                        }
                        $guruTerpakai[] = $guru;

                        $ruang = 'R. '.$kl->nama_rombel;
                        foreach ($ruangKhusus as $kata => $r) {
                            if (str_contains($m->nama_mapel, $kata)) {
                                $ruang = $r;
                            }
                        }

                        foreach ($jamBlok as $ke) {
                            $idJadwal[] = $k->table('jadwal_mengajar')->insertGetId([
                                'mata_pelajaran_id' => $m->id, 'kelas_id' => $kl->id, 'hari' => $hari,
                                'guru_id' => $guru, 'jam_mengajar_id' => $jamId[$ke], 'ruangan' => $ruang,
                                'tahun_ajaran' => $ta->nama_tahun_ajaran, 'created_at' => now(), 'updated_at' => now(),
                            ]);
                        }
                    }
                }
            }
        });

        Setting::simpan(['contoh_jadwal_ids' => json_encode($idJadwal), 'contoh_jam_ids' => json_encode($jamIdBaru)]);

        $this->info('Dibuat '.count($idJadwal).' baris jadwal contoh untuk '.$kelas->count().' rombel (Senin–Jumat, jam 1–8)'
            .($jamIdBaru ? ' dan '.count($jamIdBaru).' jam pelajaran baru.' : '.'));
        $this->line('Hapus lagi dengan: php artisan mading:contoh-jadwal --hapus');

        return self::SUCCESS;
    }
}
