# Mading Digital

Layar informasi sekolah (TV/monitor) berbasis Laravel. Semua data **dibaca langsung** dari aplikasi lain — tidak ada input ulang.

| Bagian layar | Sumber |
|---|---|
| Logo, nama & alamat sekolah, tahun ajaran | Data Center (`datacenter_v2.sekolah`, `tahun_ajaran`) |
| Rekap kehadiran siswa per kelas, siswa terlambat | Presensi (`absensi_sekolah.absensi_siswa`, `jadwal_absensi`, `hari_libur`) + roster Data Center |
| Rekap jadwal mengajar: per kelas/rombel pelajaran yang sedang berlangsung (atau berikutnya) sesuai jam sekarang — jam ke, mapel, guru | Kurikulum (`jadwal_mengajar`, `jam_mengajar`) + nama dari Data Center |
| Berita (slider) & judul berita di running text | Link website yang diisi di `/admin` (halaman berita, feed RSS/Atom, atau WordPress) |
| Running text | Teks yang diketik admin + judul terbaru dari link website khusus running text (diisi di `/admin`) |
| Video | Pengaturan mading sendiri (`/admin`) |

Panel kiri berganti otomatis (slide ke atas): Rekap Kehadiran Siswa → Rekap Jadwal Mengajar. Slide yang isinya panjang digulir pelan ke atas sampai habis. Data diperbarui tiap 60 detik tanpa memuat ulang halaman.

## Menjalankan

```
composer install
cp .env.example .env   # lalu php artisan key:generate
php artisan migrate
php artisan storage:link
```

Di Laragon cukup buka `http://mading.test` (setelah *Reload* Apache), atau `php artisan serve`.
Untuk TV: buka di Chrome mode kiosk, mis. `chrome --kiosk --autoplay-policy=no-user-gesture-required http://mading.test`.

## Pengaturan

- `/admin` — password dari `MADING_ADMIN_PASSWORD` di `.env` (**ganti dari bawaan `admin123`**).
- Database mading sendiri: MySQL `mading` (`DB_*` di `.env`). Buat sekali: `CREATE DATABASE mading CHARACTER SET utf8mb4;` lalu `php artisan migrate`.
- Koneksi database tiap aplikasi: blok `DATACENTER_*`, `ABSENSI_*`, `KURIKULUM_*` di `.env`.
- Berita: isi **Link website sumber berita** di `/admin` (satu per baris), tekan *Simpan & cek berita sekarang* untuk melihat hasilnya. Berita diperbarui tiap 10 menit; bila website sedang mati, berita terakhir tetap tampil.
- `DATACENTER_STORAGE`: folder gambar Data Center (boleh beberapa, pisahkan `;`). Gambar disajikan lewat `/media/...` sehingga tidak bergantung virtual host aplikasi lain.

## Data contoh jadwal mengajar

```
php artisan mading:contoh-jadwal          # isi contoh: 3 rombel, Senin–Jumat, jam 1–8, tanpa guru bentrok
php artisan mading:contoh-jadwal --hapus  # hapus lagi (hanya data contoh, jadwal asli aman)
```

Guru tiap mapel diambil dari penugasan `guru_mapel` Data Center. Jam pelajaran 4–8 yang belum ada dibuat dengan keterangan `contoh mading` dan ikut terhapus dengan `--hapus`.

## Tema & video

- **Tema warna**: 7 pilihan di `/admin` (Biru Malam, Hijau Zamrud, Merah Marun, Ungu Lavender, Cokelat Emas, Abu Grafit, Putih Terang). Layar berganti tema otomatis pada pembaruan data berikutnya. Tema baru bisa ditambah di `config/mading.php` → `tema`.
- **Video**: link YouTube (video, youtu.be, Shorts, Live, playlist) atau berkas mp4 — diputar berurutan dan diulang. Judul video YouTube tampil di kepala panel. Video yang tidak boleh di-embed otomatis dilewati.
