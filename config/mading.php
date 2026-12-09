<?php

return [
    // Password halaman pengaturan (/admin). WAJIB diganti di .env.
    'admin_password' => env('MADING_ADMIN_PASSWORD', 'admin123'),

    // Folder storage publik aplikasi lain (boleh beberapa, pisahkan dengan ;), untuk menampilkan logo & foto berita
    // lewat mading sendiri (tidak bergantung virtual host aplikasi tersebut).
    'datacenter_storage' => env('DATACENTER_STORAGE', 'C:/laragon/www/datacenter-msja/storage/app/public;C:/laragon/www/datacenter-msja/public/storage'),
    'website_storage' => env('WEBSITE_STORAGE', 'C:/laragon/www/website/public/storage;C:/laragon/www/website/storage/app/public'),

    // Alamat website sekolah (untuk teks "baca di ..." pada berita).
    'website_url' => env('WEBSITE_URL', ''),

    // Seberapa sering layar mengambil data baru (detik).
    'refresh_seconds' => (int) env('MADING_REFRESH_SECONDS', 60),

    // Pilihan tema warna layar (dipilih di /admin). Tambah tema baru cukup
    // dengan menyalin satu blok dan mengganti warnanya.
    'tema' => [
        'biru' => ['nama' => 'Biru Malam', 'warna' => [
            'bg' => '#0b1220', 'panel' => '#111b2e', 'panel-2' => '#16233b', 'line' => '#22324f',
            'text' => '#e8eef8', 'muted' => '#8fa3c2', 'accent' => '#38bdf8', 'accent-2' => '#fbbf24',
            'head-1' => '#0f2a4a', 'head-2' => '#0b1a33', 'run-bg' => '#fbbf24', 'run-text' => '#1a1300', 'run-lbl' => '#b45309',
        ]],
        'hijau' => ['nama' => 'Hijau Zamrud', 'warna' => [
            'bg' => '#061a14', 'panel' => '#0b2620', 'panel-2' => '#10332a', 'line' => '#1d4a3e',
            'text' => '#e7f6f0', 'muted' => '#8dbcab', 'accent' => '#34d399', 'accent-2' => '#facc15',
            'head-1' => '#0d3b2e', 'head-2' => '#072519', 'run-bg' => '#facc15', 'run-text' => '#1a1600', 'run-lbl' => '#047857',
        ]],
        'merah' => ['nama' => 'Merah Marun', 'warna' => [
            'bg' => '#1a0a0d', 'panel' => '#261014', 'panel-2' => '#33161b', 'line' => '#4d2229',
            'text' => '#fbecee', 'muted' => '#c9969d', 'accent' => '#fb7185', 'accent-2' => '#fcd34d',
            'head-1' => '#4c0d18', 'head-2' => '#2a0910', 'run-bg' => '#fcd34d', 'run-text' => '#2a1600', 'run-lbl' => '#9f1239',
        ]],
        'ungu' => ['nama' => 'Ungu Lavender', 'warna' => [
            'bg' => '#120c22', 'panel' => '#1b1433', 'panel-2' => '#241b42', 'line' => '#372a5e',
            'text' => '#f0ebfc', 'muted' => '#a89cc8', 'accent' => '#a78bfa', 'accent-2' => '#f9a8d4',
            'head-1' => '#2e1a5e', 'head-2' => '#170e33', 'run-bg' => '#a78bfa', 'run-text' => '#160b33', 'run-lbl' => '#5b21b6',
        ]],
        'cokelat' => ['nama' => 'Cokelat Emas', 'warna' => [
            'bg' => '#17110a', 'panel' => '#221a10', 'panel-2' => '#2e2316', 'line' => '#463623',
            'text' => '#f7efe3', 'muted' => '#c4ab8a', 'accent' => '#f59e0b', 'accent-2' => '#fde68a',
            'head-1' => '#3d2a12', 'head-2' => '#21170b', 'run-bg' => '#f59e0b', 'run-text' => '#1f1200', 'run-lbl' => '#78350f',
        ]],
        'abu' => ['nama' => 'Abu Grafit', 'warna' => [
            'bg' => '#101214', 'panel' => '#181b1f', 'panel-2' => '#202429', 'line' => '#30363d',
            'text' => '#eceff3', 'muted' => '#9aa4b0', 'accent' => '#22d3ee', 'accent-2' => '#f97316',
            'head-1' => '#1f242b', 'head-2' => '#14171b', 'run-bg' => '#22d3ee', 'run-text' => '#03181c', 'run-lbl' => '#0e7490',
        ]],
        'terang' => ['nama' => 'Putih Terang', 'warna' => [
            'bg' => '#eef2f7', 'panel' => '#ffffff', 'panel-2' => '#f3f6fa', 'line' => '#d9e1ea',
            'text' => '#0f172a', 'muted' => '#5b6b80', 'accent' => '#0369a1', 'accent-2' => '#b45309',
            'head-1' => '#ffffff', 'head-2' => '#e6eef7', 'run-bg' => '#0369a1', 'run-text' => '#ffffff', 'run-lbl' => '#0c4a6e',
        ]],
    ],
];
