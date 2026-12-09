<?php

namespace App\Http\Controllers;

use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Menyajikan gambar dari folder storage aplikasi lain (logo Data Center,
 * foto berita Website) supaya mading tidak bergantung virtual host-nya.
 * Hanya berkas gambar di dalam folder yang dikonfigurasi yang bisa dibuka.
 */
class MediaController extends Controller
{
    private const EKSTENSI = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg', 'bmp'];

    public function __invoke(string $sumber, string $path): BinaryFileResponse
    {
        $daftarAkar = match ($sumber) {
            'datacenter' => config('mading.datacenter_storage'),
            'website' => config('mading.website_storage'),
            default => abort(404),
        };

        // Boleh beberapa folder dipisah ";" — dicoba berurutan.
        foreach (explode(';', (string) $daftarAkar) as $akar) {
            $akar = realpath(trim($akar));
            $file = $akar ? realpath($akar.DIRECTORY_SEPARATOR.$path) : false;

            if ($file && is_file($file)
                && str_starts_with($file, $akar.DIRECTORY_SEPARATOR)
                && in_array(strtolower(pathinfo($file, PATHINFO_EXTENSION)), self::EKSTENSI, true)) {
                return response()->file($file, ['Cache-Control' => 'public, max-age=86400']);
            }
        }

        abort(404);
    }
}
