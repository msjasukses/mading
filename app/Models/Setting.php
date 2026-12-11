<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/**
 * Pengaturan milik mading sendiri (running text, video, durasi slide, dsb).
 * Disimpan di database SQLite lokal mading.
 */
class Setting extends Model
{
    protected $fillable = ['key', 'value'];

    public const DEFAULTS = [
        'judul' => 'Mading Digital',
        'nama_sekolah' => '',          // kosong = ambil dari Data Center
        'logo' => '',                  // kosong = ambil dari Data Center
        'running_text' => "Selamat datang di Mading Digital sekolah kami\nBudayakan datang tepat waktu dan disiplin",
        'running_links' => '',         // link website yang judul beritanya ikut berjalan di running text
        'berita_links' => '',          // link website sumber berita, satu per baris
        'running_berita' => '1',       // tambahkan judul berita terbaru ke running text
        'video_list' => '',            // satu URL per baris (YouTube atau file .mp4)
        'video_files' => '[]',         // JSON berkas video yang diunggah
        'durasi_slide' => '15',        // detik per slide panel kiri (minimal)
        'durasi_berita' => '10',       // detik per berita
        'kecepatan_running' => '60',   // piksel per detik
        'jumlah_berita' => '8',
        'tema' => 'biru',              // kunci tema di config/mading.php
    ];

    public static function semua(): array
    {
        // Yang di-cache hanya nilai tersimpan; bawaan digabung setiap kali supaya
        // pengaturan baru langsung punya nilai walau cache masih lama.
        $tersimpan = Cache::remember('mading.settings.tersimpan', 300, function () {
            try {
                return static::query()->pluck('value', 'key')->all();
            } catch (\Throwable) {
                return [];
            }
        });

        return array_merge(static::DEFAULTS, $tersimpan);
    }

    public static function ambil(string $key, $default = null)
    {
        return static::semua()[$key] ?? $default;
    }

    public static function simpan(array $data): void
    {
        foreach ($data as $key => $value) {
            static::updateOrCreate(['key' => $key], ['value' => $value]);
        }
        Cache::forget('mading.settings.tersimpan');
    }
}
