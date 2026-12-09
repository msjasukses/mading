<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Services\MadingData;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class DisplayController extends Controller
{
    /** Halaman layar mading (dibuka full-screen di TV/monitor). */
    public function index(MadingData $data): View
    {
        return view('display', [
            'data' => $data->semua(),
            'pengaturan' => $this->pengaturanLayar(),
        ]);
    }

    /** Data terbaru, diambil layar secara berkala tanpa memuat ulang halaman. */
    public function data(MadingData $data): JsonResponse
    {
        return response()->json($data->semua() + ['pengaturan' => $this->pengaturanLayar()])
            ->header('Cache-Control', 'no-store');
    }

    private function pengaturanLayar(): array
    {
        $s = Setting::semua();

        $video = collect(preg_split('/\r\n|\r|\n/', (string) $s['video_list']))->map(fn ($v) => trim($v))->filter();
        foreach (json_decode($s['video_files'] ?: '[]', true) ?: [] as $berkas) {
            $video->push(Storage::disk('public')->url($berkas));
        }

        return [
            'tema' => array_key_exists($s['tema'], config('mading.tema')) ? $s['tema'] : 'biru',
            'video' => $video->values()->all(),
            'durasi_slide' => max(5, (int) $s['durasi_slide']),
            'durasi_berita' => max(4, (int) $s['durasi_berita']),
            'kecepatan_running' => max(20, (int) $s['kecepatan_running']),
            'refresh' => max(15, (int) config('mading.refresh_seconds')),
        ];
    }
}
