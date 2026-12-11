<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Services\BeritaWebsite;
use App\Services\MadingData;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

/** Halaman pengaturan sederhana: running text, video, logo, durasi slide. */
class AdminController extends Controller
{
    public function loginForm(): View|RedirectResponse
    {
        return session('mading_admin') ? redirect()->route('admin') : view('admin.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $request->validate(['password' => 'required|string']);

        if (! hash_equals((string) config('mading.admin_password'), (string) $request->input('password'))) {
            return back()->withErrors(['password' => 'Password salah.']);
        }

        $request->session()->regenerate();
        $request->session()->put('mading_admin', true);

        return redirect()->route('admin');
    }

    public function logout(Request $request): RedirectResponse
    {
        $request->session()->invalidate();

        return redirect()->route('admin.login');
    }

    public function index(): View
    {
        return view('admin.index', [
            's' => Setting::semua(),
            'videoFiles' => json_decode(Setting::ambil('video_files') ?: '[]', true) ?: [],
            'videoLinks' => array_map([self::class, 'infoVideo'], $this->barisVideo(Setting::ambil('video_list'))),
            'pratinjauBerita' => session('pratinjau_berita'),
            'pratinjauRunning' => session('pratinjau_running'),
        ]);
    }

    /** Kenali jenis link video: video/playlist YouTube atau berkas video biasa. */
    public static function infoVideo(string $url): array
    {
        $id = preg_match('~(?:youtu\.be/|[?&]v=|embed/|shorts/|live/)([\w-]{11})~', $url, $m) ? $m[1] : null;
        $list = preg_match('~youtu\.?be~', $url) && preg_match('~[?&]list=([\w-]+)~', $url, $m) ? $m[1] : null;

        return [
            'url' => $url,
            'youtube' => (bool) ($id || $list),
            'jenis' => match (true) {
                (bool) $list => 'Playlist YouTube',
                (bool) $id => 'Video YouTube',
                default => 'Berkas video',
            },
            'thumb' => $id ? "https://i.ytimg.com/vi/{$id}/mqdefault.jpg" : null,
        ];
    }

    private function barisVideo(?string $teks): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) $teks))));
    }

    public function simpan(Request $request, BeritaWebsite $beritaWebsite): RedirectResponse
    {
        $data = $request->validate([
            'judul' => 'nullable|string|max:100',
            'nama_sekolah' => 'nullable|string|max:150',
            'running_text' => 'nullable|string|max:5000',
            'running_berita' => 'nullable|boolean',
            'running_links' => 'nullable|string|max:5000',
            'berita_links' => 'nullable|string|max:5000',
            'video_list' => 'nullable|string|max:5000',
            'durasi_slide' => 'required|integer|min:5|max:300',
            'durasi_berita' => 'required|integer|min:4|max:120',
            'kecepatan_running' => 'required|integer|min:20|max:300',
            'jumlah_berita' => 'required|integer|min:1|max:30',
            'tema' => 'required|in:'.implode(',', array_keys(config('mading.tema'))),
            'logo_file' => 'nullable|image|max:2048',
            'hapus_logo' => 'nullable|boolean',
            'video_file' => 'nullable|file|mimetypes:video/mp4,video/webm,video/ogg|max:512000',
        ]);

        // Setiap baris video harus link http(s); link youtube.com harus berisi id video atau playlist.
        foreach ($this->barisVideo($data['video_list'] ?? '') as $baris) {
            $info = self::infoVideo($baris);
            if (! preg_match('~^https?://~i', $baris) || (! $info['youtube'] && preg_match('~youtu\.?be~i', $baris))) {
                return back()->withInput()->withErrors(['video_list' => "Link video tidak dikenali: {$baris}"]);
            }
        }

        foreach (['berita_links', 'running_links'] as $kolom) {
            foreach ($this->barisVideo($data[$kolom] ?? '') as $baris) {
                if (! filter_var($baris, FILTER_VALIDATE_URL) || ! preg_match('~^https?://~i', $baris)) {
                    return back()->withInput()->withErrors([$kolom => "Link website tidak valid (harus diawali http:// atau https://): {$baris}"]);
                }
            }
        }

        $simpan = collect($data)->except(['logo_file', 'hapus_logo', 'video_file'])->map(fn ($v) => $v ?? '')->all();
        $simpan['running_berita'] = $request->boolean('running_berita') ? '1' : '0';

        if ($request->boolean('hapus_logo') && Setting::ambil('logo')) {
            Storage::disk('public')->delete(Setting::ambil('logo'));
            $simpan['logo'] = '';
        }
        if ($request->hasFile('logo_file')) {
            $simpan['logo'] = $request->file('logo_file')->store('logo', 'public');
        }

        if ($request->hasFile('video_file')) {
            $files = json_decode(Setting::ambil('video_files') ?: '[]', true) ?: [];
            $files[] = $request->file('video_file')->store('video', 'public');
            $simpan['video_files'] = json_encode($files);
        }

        Setting::simpan($simpan);

        if ($request->boolean('cek_berita')) {
            $berita = $beritaWebsite->segarkan($this->barisVideo($simpan['berita_links']), (int) $simpan['jumlah_berita']);

            return back()->with('ok', 'Pengaturan disimpan dan berita diambil ulang.')->with('pratinjau_berita', $berita);
        }

        if ($request->boolean('cek_running')) {
            $judul = array_column($beritaWebsite->segarkan($this->barisVideo($simpan['running_links']), MadingData::JUMLAH_RUNNING_LINK), 'judul');

            return back()->with('ok', 'Pengaturan disimpan dan running text dari website diambil ulang.')->with('pratinjau_running', $judul);
        }

        return back()->with('ok', 'Pengaturan disimpan. Layar mading akan memperbarui otomatis.');
    }

    public function hapusVideo(Request $request): RedirectResponse
    {
        $files = json_decode(Setting::ambil('video_files') ?: '[]', true) ?: [];
        $hapus = (string) $request->input('file');

        if (in_array($hapus, $files, true)) {
            Storage::disk('public')->delete($hapus);
            Setting::simpan(['video_files' => json_encode(array_values(array_diff($files, [$hapus])))]);
        }

        return back()->with('ok', 'Video dihapus.');
    }
}
