@extends('admin.layout')
@section('isi')
<div class="top">
  <h1>Pengaturan Mading Digital</h1>
  <a class="btn ghost" href="{{ route('display') }}" target="_blank">Buka layar ↗</a>
  <form method="post" action="{{ route('admin.logout') }}">@csrf<button class="btn ghost" type="submit">Keluar</button></form>
</div>

@if (session('ok'))<div class="alert ok">{{ session('ok') }}</div>@endif
@if ($errors->any())<div class="alert err">{{ $errors->first() }}</div>@endif

<form method="post" action="{{ route('admin.simpan') }}" enctype="multipart/form-data">
  @csrf
  <div class="card">
    <h2>Identitas</h2>
    <div class="row">
      <div><label for="judul">Judul kecil di atas nama</label><input type="text" id="judul" name="judul" value="{{ old('judul', $s['judul']) }}"></div>
      <div><label for="nama_sekolah">Nama sekolah <span class="hint">(kosong = dari Data Center)</span></label><input type="text" id="nama_sekolah" name="nama_sekolah" value="{{ old('nama_sekolah', $s['nama_sekolah']) }}"></div>
    </div>
    <label for="logo_file">Logo <span class="hint">(kosong = logo dari Data Center)</span></label>
    @if ($s['logo'])<p><img src="{{ asset('storage/'.$s['logo']) }}" alt="" style="height:60px"></p>
      <label class="check"><input type="checkbox" name="hapus_logo" value="1"> Hapus logo ini, kembali ke logo Data Center</label>@endif
    <input type="file" id="logo_file" name="logo_file" accept="image/*">
  </div>

  <div class="card">
    <h2>Running Text</h2>
    <label for="running_text">Teks berjalan <span class="hint">(satu kalimat per baris)</span></label>
    <textarea id="running_text" name="running_text">{{ old('running_text', $s['running_text']) }}</textarea>
    <label for="running_links">Ambil dari link website <span class="hint">(opsional, satu link per baris; judul {{ \App\Services\MadingData::JUMLAH_RUNNING_LINK }} berita/pengumuman terbaru ikut berjalan setelah teks di atas)</span></label>
    <textarea id="running_links" name="running_links" placeholder="https://www.sekolahku.sch.id/pengumuman&#10;https://www.dinas-pendidikan.go.id/feed">{{ old('running_links', $s['running_links']) }}</textarea>
    <p class="hint">Bisa halaman pengumuman/berita, feed RSS, atau website WordPress. Diperbarui otomatis tiap 10 menit.</p>
    @if ($pratinjauRunning !== null)
      @if ($pratinjauRunning)
        <p class="hint" style="color:var(--ok)">Ditemukan {{ count($pratinjauRunning) }} judul:</p>
        <ul>
          @foreach ($pratinjauRunning as $judul)
            <li>{{ $judul }}</li>
          @endforeach
        </ul>
      @else
        <p class="alert err">Belum ada judul yang bisa diambil dari link tersebut. Periksa alamatnya, atau coba link halaman daftar berita / feed RSS-nya.</p>
      @endif
    @endif
    <p><button class="btn ghost" type="submit" name="cek_running" value="1">Simpan &amp; cek running text sekarang</button></p>
    <label class="check"><input type="checkbox" name="running_berita" value="1" @checked($s['running_berita'] === '1')> Tambahkan judul berita terbaru dari website ke running text</label>
  </div>

  <div class="card">
    <h2>Berita Website</h2>
    <label for="berita_links">Link website sumber berita <span class="hint">(satu link per baris; berita dari semua link digabung, terbaru dulu)</span></label>
    <textarea id="berita_links" name="berita_links" placeholder="https://www.sekolahku.sch.id/berita&#10;https://www.sekolahku.sch.id/feed">{{ old('berita_links', $s['berita_links']) }}</textarea>
    <p class="hint">Isi alamat halaman daftar berita atau beranda website sekolah. Bisa juga alamat feed RSS, atau website WordPress. Mading akan mencari judul, foto, ringkasan, dan tanggal berita secara otomatis, lalu memperbaruinya tiap 10 menit.</p>
    @if ($pratinjauBerita !== null)
      @if ($pratinjauBerita)
        <p class="hint" style="color:var(--ok)">Ditemukan {{ count($pratinjauBerita) }} berita:</p>
        <ul class="yt-list">
          @foreach ($pratinjauBerita as $b)
            <li>
              @if ($b['gambar'])<img src="{{ $b['gambar'] }}" alt="" loading="lazy">@endif
              <span><b>{{ $b['judul'] }}</b><br>{{ $b['tanggal'] ?? 'tanpa tanggal' }} · {{ $b['sumber'] }}</span>
            </li>
          @endforeach
        </ul>
      @else
        <p class="alert err">Belum ada berita yang bisa diambil dari link tersebut. Periksa alamatnya, atau coba link halaman daftar berita / feed RSS-nya.</p>
      @endif
    @endif
    <p><button class="btn ghost" type="submit" name="cek_berita" value="1">Simpan &amp; cek berita sekarang</button></p>
  </div>

  <div class="card">
    <h2>Video</h2>
    <label for="video_list">Link YouTube / video online <span class="hint">(satu link per baris, diputar berurutan lalu diulang)</span></label>
    <textarea id="video_list" name="video_list" placeholder="https://www.youtube.com/watch?v=xxxxxxxxxxx&#10;https://youtu.be/xxxxxxxxxxx&#10;https://www.youtube.com/playlist?list=PLxxxxxxxx">{{ old('video_list', $s['video_list']) }}</textarea>
    <p class="hint">Bisa: video YouTube biasa, youtu.be, Shorts, siaran Live, atau <b>playlist</b> YouTube (seluruh isi playlist diputar). Juga bisa alamat berkas .mp4 online. Video YouTube butuh internet; video yang pemiliknya melarang diputar di situs lain otomatis dilewati.</p>
    @if ($videoLinks)
      <ul class="yt-list">
        @foreach ($videoLinks as $v)
          <li>
            @if ($v['thumb'])<img src="{{ $v['thumb'] }}" alt="">@endif
            <span><b>{{ $v['jenis'] }}</b><br>{{ $v['url'] }}</span>
          </li>
        @endforeach
      </ul>
    @endif
    <label for="video_file">Unggah berkas video <span class="hint">(mp4/webm, maks 500 MB — bisa tanpa internet)</span></label>
    <input type="file" id="video_file" name="video_file" accept="video/mp4,video/webm,video/ogg">
    @if ($videoFiles)
      <ul class="files">
        @foreach ($videoFiles as $f)
          <li><span>{{ basename($f) }}</span><button class="btn danger" type="submit" form="hapus-{{ $loop->index }}">Hapus</button></li>
        @endforeach
      </ul>
    @endif
  </div>

  <div class="card">
    <h2>Tema Warna Layar</h2>
    <div class="tema-grid">
      @foreach (config('mading.tema') as $kode => $t)
        @php $w = $t['warna']; @endphp
        <label class="tema">
          <input type="radio" name="tema" value="{{ $kode }}" @checked(old('tema', $s['tema']) === $kode)>
          <span class="contoh" style="background:{{ $w['bg'] }}">
            <span style="background:linear-gradient(90deg,{{ $w['head-1'] }},{{ $w['head-2'] }});border-bottom:3px solid {{ $w['accent'] }};height:22%"></span>
            <span style="display:flex;gap:4px;padding:5px;flex:1">
              <span style="flex:62;background:{{ $w['panel'] }};border:1px solid {{ $w['line'] }};border-radius:4px;padding:4px">
                <i style="background:{{ $w['accent'] }};width:60%"></i><i style="background:{{ $w['muted'] }};width:80%"></i><i style="background:{{ $w['muted'] }};width:45%"></i>
              </span>
              <span style="flex:38;background:{{ $w['panel'] }};border:1px solid {{ $w['line'] }};border-radius:4px"></span>
            </span>
            <span style="background:{{ $w['run-bg'] }};height:14%;border-left:14px solid {{ $w['run-lbl'] }}"></span>
          </span>
          <b>{{ $t['nama'] }}</b>
        </label>
      @endforeach
    </div>
  </div>

  <div class="card">
    <h2>Tampilan</h2>
    <div class="row">
      <div><label for="durasi_slide">Durasi slide kiri (detik)</label><input type="number" id="durasi_slide" name="durasi_slide" min="5" max="300" value="{{ old('durasi_slide', $s['durasi_slide']) }}"></div>
      <div><label for="durasi_berita">Durasi per berita (detik)</label><input type="number" id="durasi_berita" name="durasi_berita" min="4" max="120" value="{{ old('durasi_berita', $s['durasi_berita']) }}"></div>
      <div><label for="kecepatan_running">Kecepatan running text (px/detik)</label><input type="number" id="kecepatan_running" name="kecepatan_running" min="20" max="300" value="{{ old('kecepatan_running', $s['kecepatan_running']) }}"></div>
      <div><label for="jumlah_berita">Jumlah berita</label><input type="number" id="jumlah_berita" name="jumlah_berita" min="1" max="30" value="{{ old('jumlah_berita', $s['jumlah_berita']) }}"></div>
    </div>
    <p class="hint">Slide yang isinya panjang (mis. rekap banyak kelas) otomatis digulir ke atas sampai habis sebelum berganti.</p>
  </div>

  <button class="btn" type="submit">Simpan Pengaturan</button>
</form>

@foreach ($videoFiles as $f)
  <form id="hapus-{{ $loop->index }}" method="post" action="{{ route('admin.video.hapus') }}" onsubmit="return confirm('Hapus video ini?')">@csrf<input type="hidden" name="file" value="{{ $f }}"></form>
@endforeach
@endsection
