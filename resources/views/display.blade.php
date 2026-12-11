<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $data['sekolah']['judul'] ?: 'Mading Digital' }} — {{ $data['sekolah']['nama'] }}</title>
@if ($data['sekolah']['logo'])<link rel="icon" href="{{ $data['sekolah']['logo'] }}">@endif
<style>
/* Tema warna: definisi di config/mading.php, dipilih di /admin. */
@foreach (config("mading.tema") as $kode => $t)
body[data-tema="{{ $kode }}"]{@foreach ($t["warna"] as $v => $w)--{{ $v }}:{{ $w }};@endforeach}
@endforeach
:root{
  --hadir:#22c55e; --terlambat:#f59e0b; --sakit:#3b82f6; --izin:#a855f7;
  --alpha:#ef4444; --belum:#64748b; --dinas:#14b8a6; --cuti:#ec4899;
}
*{box-sizing:border-box;margin:0;padding:0}
/* 1rem = 16px pada layar 1920px; semua ukuran ikut lebar layar. */
html{font-size:calc(100vw / 120)}
body{background:var(--bg);color:var(--text);transition:background .6s,color .6s;font-family:"Segoe UI",system-ui,-apple-system,Roboto,Arial,sans-serif;
  height:100vh;overflow:hidden;display:grid;grid-template-rows:auto 1fr auto;cursor:default}
.tab{font-variant-numeric:tabular-nums}

/* ---------- Header ---------- */
header{display:flex;align-items:center;gap:1.25rem;padding:.9rem 1.5rem;
  background:linear-gradient(90deg,var(--head-1),var(--head-2) 60%,var(--head-1));border-bottom:.2rem solid var(--accent)}
.logo{width:4.6rem;height:4.6rem;border-radius:50%;background:#fff;flex:none;display:grid;place-items:center;overflow:hidden;
  box-shadow:0 0 0 .2rem rgba(255,255,255,.15)}
.logo img{width:100%;height:100%;object-fit:contain}
.logo span{color:#0b1220;font-weight:800;font-size:1.1rem}
.sep{width:.15rem;align-self:stretch;background:var(--line);margin:.2rem 0}
.identitas{flex:1;min-width:0}
.identitas .label{font-size:.95rem;letter-spacing:.25em;text-transform:uppercase;color:var(--accent);font-weight:700}
.identitas h1{font-size:2.3rem;line-height:1.15;font-weight:800;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.identitas .alamat{font-size:.95rem;color:var(--muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.waktu{text-align:right;flex:none;padding-left:1.5rem;border-left:.15rem solid var(--line)}
.waktu .tgl{font-size:1.2rem;color:var(--muted);font-weight:600}
.waktu .jam{font-size:3rem;font-weight:800;line-height:1;color:var(--text);letter-spacing:.03em}
.waktu .jam small{font-size:1.6rem;color:var(--accent-2)}

/* ---------- Main ---------- */
main{display:grid;grid-template-columns:70fr 30fr;gap:1rem;padding:1rem 1.5rem;min-height:0}
.panel{background:var(--panel);border:1px solid var(--line);border-radius:1rem;overflow:hidden;display:flex;flex-direction:column;min-height:0}
.panel-head{display:flex;align-items:center;gap:.75rem;padding:.8rem 1.2rem;background:var(--panel-2);border-bottom:1px solid var(--line)}
.panel-head h2{font-size:1.35rem;font-weight:700;flex:1;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.panel-head .ikon{width:2.2rem;height:2.2rem;border-radius:.6rem;display:grid;place-items:center;background:color-mix(in srgb,var(--accent) 15%,transparent);color:var(--accent);font-size:1.2rem}
.dots{display:flex;gap:.4rem}
.dots i{width:.6rem;height:.6rem;border-radius:50%;background:var(--line);transition:.3s}
.dots i.on{background:var(--accent);width:1.6rem;border-radius:.3rem}

/* Panel kiri: slide berganti ke atas */
#kiri .viewport{position:relative;flex:1;overflow:hidden}
.slide{position:absolute;inset:0;overflow:hidden;transform:translateY(100%);opacity:0;
  transition:transform .9s cubic-bezier(.7,0,.3,1),opacity .9s}
.slide.aktif{transform:translateY(0);opacity:1}
.slide.keluar{transform:translateY(-100%);opacity:0}
.gulir{padding:1rem 1.2rem 1.5rem;will-change:transform}
.progress{height:.25rem;background:var(--line)}
.progress div{height:100%;background:var(--accent);width:0}

/* Kartu statistik */
.stats{display:grid;grid-template-columns:repeat(6,1fr);gap:.7rem;margin-bottom:1rem}
.stat{background:var(--panel-2);border-radius:.8rem;padding:.7rem .8rem;border-top:.25rem solid var(--c,var(--accent))}
.stat .n{font-size:2.4rem;font-weight:800;line-height:1.1;color:var(--c)}
.stat .l{font-size:.9rem;color:var(--muted);font-weight:600;text-transform:uppercase;letter-spacing:.05em}
.ringkas{display:flex;align-items:center;gap:1.2rem;margin-bottom:1rem}
.cincin{--p:0;width:6.5rem;height:6.5rem;border-radius:50%;flex:none;display:grid;place-items:center;
  background:conic-gradient(var(--hadir) calc(var(--p)*1%),var(--line) 0)}
.cincin div{width:5.1rem;height:5.1rem;border-radius:50%;background:var(--panel);display:grid;place-items:center;text-align:center}
.cincin b{font-size:1.5rem;line-height:1}
.cincin small{font-size:.7rem;color:var(--muted);display:block}
.ringkas .info{font-size:1.05rem;color:var(--muted);line-height:1.5}
.ringkas .info b{color:var(--text)}

/* Tabel */
table{width:100%;border-collapse:collapse;font-size:1.1rem}
th{text-align:left;font-size:.85rem;text-transform:uppercase;letter-spacing:.06em;color:var(--muted);font-weight:700;
  padding:.5rem .6rem;border-bottom:2px solid var(--line);background:var(--panel)}
td{padding:.6rem .6rem;border-bottom:1px solid var(--line);vertical-align:middle}
tr.berlangsung td{background:rgba(34,197,94,.12)}
tr.berlangsung td:first-child{box-shadow:inset .3rem 0 0 var(--hadir)}
td.num,th.num{text-align:center}
.bar{height:.55rem;background:var(--line);border-radius:.3rem;overflow:hidden;min-width:6rem;display:flex}
.bar span{display:block;height:100%}
.chip{display:inline-block;padding:.15rem .6rem;border-radius:1rem;font-size:.85rem;font-weight:700;white-space:nowrap;
  background:color-mix(in srgb,var(--c) 20%,transparent);color:var(--c)}
.k-hadir{--c:var(--hadir)}.k-terlambat{--c:var(--terlambat)}.k-sakit{--c:var(--sakit)}.k-izin{--c:var(--izin)}
.k-alpha{--c:var(--alpha)}.k-belum{--c:var(--belum)}.k-dinas,.k-dispen{--c:var(--dinas)}.k-cuti{--c:var(--cuti)}
.k-berlangsung{--c:var(--hadir)}.k-berikutnya{--c:var(--accent)}
.sub{font-size:1.05rem;font-weight:700;margin:1rem 0 .6rem;color:var(--accent)}

/* Daftar guru */
.grid-guru{display:grid;grid-template-columns:repeat(2,1fr);gap:.5rem .8rem}
.guru{display:flex;align-items:center;gap:.7rem;background:var(--panel-2);border-radius:.6rem;padding:.55rem .8rem;border-left:.3rem solid var(--c)}
.guru .nm{flex:1;min-width:0;font-size:1.05rem;font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.guru .nm small{display:block;font-size:.8rem;color:var(--muted);font-weight:400}
.guru .jm{font-size:.95rem;color:var(--muted);text-align:right}


.kosong{display:grid;place-items:center;text-align:center;color:var(--muted);padding:4rem 1rem;font-size:1.3rem;gap:.5rem}
.kosong .ik{font-size:3.5rem;opacity:.5}
.banner-libur{background:color-mix(in srgb,var(--accent-2) 15%,transparent);border:1px solid var(--accent-2);color:var(--accent-2);border-radius:.8rem;padding:.8rem 1rem;font-size:1.2rem;font-weight:700;margin-bottom:1rem}

/* Rekap jadwal */
.jadwal-info{display:grid;grid-template-columns:repeat(3,1fr);gap:.7rem;margin-bottom:1rem}
.jadwal-info .kotak{background:var(--panel-2);border-radius:.8rem;padding:.7rem 1rem;border-top:.25rem solid var(--c,var(--accent))}
.jadwal-info small{display:block;font-size:.85rem;color:var(--muted);font-weight:600;text-transform:uppercase;letter-spacing:.05em}
.jadwal-info b{font-size:2.2rem;font-weight:800;line-height:1.15}
.jadwal-info em{font-style:normal;font-size:1rem;color:var(--muted);margin-left:.6rem}

/* Panel kanan */
#kanan{display:grid;grid-template-rows:minmax(0,1fr) auto;gap:1rem;min-height:0}
.kartu{background:var(--panel);border:1px solid var(--line);border-radius:1rem;overflow:hidden;position:relative;min-height:0;
  box-shadow:0 .6rem 1.6rem -1rem rgba(0,0,0,.6)}
.pita{display:inline-flex;align-items:center;gap:.4rem;font-size:.75rem;font-weight:800;letter-spacing:.14em;text-transform:uppercase;
  padding:.3rem .7rem;border-radius:2rem;background:var(--accent);color:var(--bg)}
.pita i{width:.45rem;height:.45rem;border-radius:50%;background:currentColor;animation:kedip 1.6s infinite}
@keyframes kedip{50%{opacity:.25}}

/* Berita: foto penuh, teks di atas gradasi */
#berita{display:flex}
#berita-isi{position:relative;flex:1}
.berita{position:absolute;inset:0;opacity:0;transition:opacity .9s}
.berita.aktif{opacity:1}
.berita img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover;transform:scale(1.02);animation:kenburns 14s ease-out forwards}
@keyframes kenburns{to{transform:scale(1.1)}}
.berita .tanpa-foto{position:absolute;inset:0;background:linear-gradient(135deg,var(--head-1),var(--accent))}
.berita .teks{position:absolute;left:0;right:0;bottom:0;padding:3.5rem 1.1rem 1rem;color:#fff;
  background:linear-gradient(to top,rgba(0,0,0,.9) 0%,rgba(0,0,0,.65) 55%,transparent)}
.berita .tgl{font-size:.8rem;font-weight:600;opacity:.85}
.berita h3{font-size:1.25rem;line-height:1.25;margin:.25rem 0 .3rem;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;text-shadow:0 1px 3px rgba(0,0,0,.5)}
.berita p{font-size:.88rem;line-height:1.4;opacity:.85;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}
.berita-atas{position:absolute;left:0;right:0;top:0;z-index:2;padding:.8rem .9rem;display:flex;flex-direction:column;gap:.6rem;
  background:linear-gradient(to bottom,rgba(0,0,0,.55),transparent)}
.cerita{display:flex;gap:.25rem}
.cerita span{flex:1;height:.22rem;border-radius:.2rem;background:rgba(255,255,255,.35);overflow:hidden}
.cerita span b{display:block;height:100%;width:0;background:#fff}
.cerita span.lewat b{width:100%}
.berita-bar{display:flex;align-items:center;gap:.5rem}
.berita-bar .no{margin-left:auto;color:#fff;font-size:.8rem;font-weight:700;opacity:.9}
.nav{background:rgba(255,255,255,.18);border:0;color:#fff;width:1.9rem;height:1.9rem;border-radius:50%;font-size:1rem;cursor:pointer;backdrop-filter:blur(4px)}
.nav:hover{background:rgba(255,255,255,.35)}

/* Video */
#video{padding:.7rem}
.video-head{display:flex;align-items:center;gap:.6rem;margin:0 .1rem .6rem}
.video-head h2{flex:1;min-width:0;font-size:.95rem;font-weight:600;color:var(--muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
#video .isi{aspect-ratio:16/9;background:#000;position:relative;border-radius:.7rem;overflow:hidden}
#video video,#video iframe,#video #yt{position:absolute;inset:0;width:100%;height:100%;border:0;object-fit:contain}
#video .kosong{position:absolute;inset:0;padding:1rem;font-size:1rem;background:var(--panel-2)}
.suara{position:absolute;right:.5rem;bottom:.5rem;z-index:2;background:rgba(0,0,0,.6);color:#fff;border:0;border-radius:1rem;padding:.25rem .7rem;font-size:.75rem;cursor:pointer}

/* ---------- Running text ---------- */
footer{display:flex;align-items:stretch;background:var(--run-bg);color:var(--run-text);height:3.6rem;overflow:hidden}
footer .lbl{background:var(--run-lbl);color:#fff;font-weight:800;font-size:1.2rem;display:flex;align-items:center;padding:0 1.4rem;letter-spacing:.08em;flex:none;
  clip-path:polygon(0 0,100% 0,calc(100% - 1rem) 100%,0 100%);padding-right:2.2rem}
.marquee{flex:1;overflow:hidden;position:relative;display:flex;align-items:center}
.marquee .track{display:inline-flex;white-space:nowrap;font-size:1.6rem;font-weight:700;will-change:transform;animation:jalan linear infinite}
.marquee .track span{padding-right:3rem}
.marquee .track span::before{content:"◆";margin-right:1.2rem;color:var(--run-lbl);font-size:1rem;vertical-align:middle}
@keyframes jalan{from{transform:translateX(0)}to{transform:translateX(-50%)}}
.offline{position:fixed;left:50%;bottom:4.4rem;transform:translateX(-50%);box-shadow:0 .3rem 1rem rgba(0,0,0,.4);background:var(--alpha);color:#fff;padding:.3rem .8rem;border-radius:1rem;font-size:.85rem;display:none;z-index:9}

/* ---------- Logo 3D di header: sesekali berputar & berkilau ---------- */
header{perspective:40rem}
.logo{position:relative;animation:logo-putar 14s ease-in-out 8s infinite}
.logo::after{content:"";position:absolute;inset:0;border-radius:50%;pointer-events:none;
  background:linear-gradient(110deg,transparent 35%,rgba(255,255,255,.95) 50%,transparent 65%) no-repeat;background-size:300% 100%;
  background-position:150% 0;animation:logo-kilau 14s ease-in-out 8s infinite}
@keyframes logo-putar{0%{transform:rotateY(0)}8%{transform:rotateY(360deg) scale(1.12)}11%,100%{transform:rotateY(360deg) scale(1)}}
@keyframes logo-kilau{0%,9%{background-position:150% 0}16%,100%{background-position:-50% 0}}
.logo.pop{animation:logo-pop .9s cubic-bezier(.3,1.6,.5,1)}
@keyframes logo-pop{0%{transform:scale(.2) rotateY(-180deg);opacity:0}100%{transform:none;opacity:1}}

/* ---------- Intro logo 3D layar penuh ---------- */
.intro{position:fixed;inset:0;z-index:20;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:2.4rem;overflow:hidden;
  background:radial-gradient(circle at 50% 38%,color-mix(in srgb,var(--accent) 45%,#0b1220),#0b1220 50%,#020409 85%);
  opacity:0;visibility:hidden;transition:opacity .9s,visibility .9s}
.intro.tampil{opacity:1;visibility:visible}
.intro .sinar{position:absolute;left:50%;top:38%;width:180vmax;height:180vmax;margin:-90vmax 0 0 -90vmax;opacity:0;
  background:repeating-conic-gradient(rgba(255,255,255,.08) 0 5deg,transparent 5deg 15deg);
  -webkit-mask-image:radial-gradient(circle,#000,transparent 55%);mask-image:radial-gradient(circle,#000,transparent 55%)}
.intro.main .sinar{opacity:1;transition:opacity 2s 1s;animation:sinar-putar 40s linear infinite}
@keyframes sinar-putar{to{transform:rotate(360deg)}}
.panggung{position:relative;perspective:70rem;width:24rem;height:24rem}
.koin{position:absolute;inset:0;transform-style:preserve-3d}
.koin>div{position:absolute;inset:0;border-radius:50%}
.koin .tebal{background:linear-gradient(135deg,#fff,#94a3b8 35%,#e2e8f0 55%,#475569)}
.koin .muka{display:grid;place-items:center;overflow:hidden;border:1rem solid transparent;
  background:linear-gradient(#fff,#fff) padding-box,
    conic-gradient(from 30deg,#f8fafc,#94a3b8,#ffffff,#64748b,#e2e8f0,#94a3b8,#f8fafc) border-box;
  box-shadow:inset 0 0 1.6rem rgba(0,0,0,.3)}
.koin .muka img{width:100%;height:100%;object-fit:contain;padding:.8rem}
.koin .muka span{font-size:6.5rem;font-weight:900;color:#0b1220;letter-spacing:-.03em}
.koin .muka::after{content:"";position:absolute;inset:0;
  background:linear-gradient(115deg,transparent 35%,rgba(255,255,255,.9) 48%,rgba(255,255,255,.2) 55%,transparent 65%) no-repeat;
  background-size:300% 100%;background-position:150% 0}
.intro.main .koin{animation:koin-masuk 2.2s cubic-bezier(.25,.8,.35,1) both,koin-ayun 5s ease-in-out 2.2s infinite}
.intro.main .koin .muka::after{animation:koin-kilau 1.4s ease-in-out 1.9s both}
@keyframes koin-masuk{
  0%{transform:translateY(-75vh) rotateY(-1080deg) rotateX(25deg) scale(.35)}
  55%{transform:translateY(0) rotateY(-60deg) rotateX(0) scale(1.06)}
  70%{transform:translateY(-3.5rem) rotateY(20deg) scale(1)}
  84%{transform:translateY(0) rotateY(-8deg)}
  92%{transform:translateY(-.8rem) rotateY(3deg)}
  100%{transform:translateY(0) rotateY(0)}}
@keyframes koin-ayun{0%,100%{transform:rotateY(0) translateY(0)}50%{transform:rotateY(22deg) translateY(-.8rem)}}
@keyframes koin-kilau{from{background-position:150% 0}to{background-position:-50% 0}}
.panggung .bayang{position:absolute;left:10%;right:10%;bottom:-3.5rem;height:2.4rem;border-radius:50%;
  background:radial-gradient(rgba(0,0,0,.55),transparent 70%);opacity:0}
.intro.main .bayang{animation:bayang 2.2s cubic-bezier(.25,.8,.35,1) both}
@keyframes bayang{0%{transform:scale(.2);opacity:0}55%{transform:scale(1.05);opacity:1}70%{transform:scale(.75);opacity:.6}84%,100%{transform:scale(1);opacity:1}}
.panggung .cahaya{position:absolute;inset:-2rem;border-radius:50%;border:.35rem solid var(--accent);opacity:0;
  box-shadow:0 0 3rem var(--accent),inset 0 0 3rem var(--accent)}
.intro.main .cahaya{animation:cahaya 1.6s ease-out 1.25s both}
@keyframes cahaya{0%{transform:scale(.8);opacity:.9}100%{transform:scale(1.9);opacity:0}}
.bintang{position:absolute;width:1.6rem;height:1.6rem;opacity:0;background:#fff;
  clip-path:polygon(50% 0,61% 39%,100% 50%,61% 61%,50% 100%,39% 61%,0 50%,39% 39%);filter:drop-shadow(0 0 .4rem #fff)}
.intro.main .bintang{animation:kelip 1.8s ease-in-out infinite}
@keyframes kelip{0%,100%{transform:scale(0) rotate(0);opacity:0}50%{transform:scale(1) rotate(90deg);opacity:1}}
.intro-teks{position:relative;text-align:center;max-width:92vw}
.intro-teks .lbl{font-size:1.5rem;font-weight:800;text-transform:uppercase;color:var(--accent);letter-spacing:.35em;opacity:0}
.intro.main .intro-teks .lbl{animation:lbl-masuk 1s ease-out 2.4s both}
@keyframes lbl-masuk{from{letter-spacing:1.2em;opacity:0}to{letter-spacing:.35em;opacity:1}}
.intro-teks h2{font-size:4.2rem;font-weight:900;line-height:1.1;margin:.4rem 0;filter:drop-shadow(0 .3rem .6rem rgba(0,0,0,.5))}
.intro-teks h2 .kt{display:inline-block;white-space:nowrap;margin:0 .45rem}
.intro-teks h2 .hr{display:inline-block;opacity:0;
  background:linear-gradient(180deg,#ffffff 20%,#cbd5e1 50%,#94a3b8 52%,#f1f5f9 85%);-webkit-background-clip:text;background-clip:text;color:transparent}
.intro.main .intro-teks h2 .hr{animation:huruf .7s cubic-bezier(.3,1.5,.5,1) both;animation-delay:calc(2.7s + var(--i) * .045s)}
@keyframes huruf{from{opacity:0;transform:translateY(2.5rem) rotateX(90deg) scale(.6)}to{opacity:1;transform:none}}
.intro-teks .almt{font-size:1.4rem;color:var(--muted);font-weight:600;opacity:0}
.intro.main .intro-teks .almt{animation:naik .8s ease-out 3.6s both}
@keyframes naik{from{opacity:0;transform:translateY(1rem)}to{opacity:1;transform:none}}
@media (prefers-reduced-motion: reduce){.logo,.logo::after{animation:none}}
</style>
</head>
<body data-tema="{{ $pengaturan["tema"] }}">

<header>
  <div class="logo" id="logo"></div>
  <div class="sep"></div>
  <div class="identitas">
    <div class="label" id="judul"></div>
    <h1 id="nama-sekolah"></h1>
    <div class="alamat" id="alamat"></div>
  </div>
  <div class="waktu">
    <div class="tgl" id="tanggal"></div>
    <div class="jam tab" id="jam"></div>
  </div>
</header>

<main>
  <section class="panel" id="kiri">
    <div class="panel-head">
      <div class="ikon" id="kiri-ikon">✓</div>
      <h2 id="kiri-judul"></h2>
      <div class="dots" id="kiri-dots"></div>
    </div>
    <div class="viewport" id="kiri-viewport"></div>
    <div class="progress"><div id="kiri-progress"></div></div>
  </section>

  <div id="kanan">
    <section class="kartu" id="berita">
      <div class="berita-atas">
        <div class="cerita" id="berita-cerita"></div>
        <div class="berita-bar">
          <span class="pita"><i></i>Berita Sekolah</span>
          <span class="no tab" id="berita-no"></span>
          <button class="nav" id="berita-prev" aria-label="Berita sebelumnya">‹</button>
          <button class="nav" id="berita-next" aria-label="Berita berikutnya">›</button>
        </div>
      </div>
      <div id="berita-isi"></div>
    </section>

    <section class="kartu" id="video">
      <div class="video-head">
        <span class="pita"><i></i>Video</span>
        <h2 id="video-judul"></h2>
      </div>
      <div class="isi" id="video-isi"></div>
    </section>
  </div>
</main>

<footer>
  <div class="lbl">INFO</div>
  <div class="marquee"><div class="track" id="running"></div></div>
</footer>
<div class="offline" id="offline">Koneksi terputus — menampilkan data terakhir</div>

<div class="intro" id="intro" aria-hidden="true">
  <div class="sinar"></div>
  <div class="panggung">
    <div class="bayang"></div>
    <div class="cahaya"></div>
    <div class="koin" id="intro-koin"></div>
    <i class="bintang" style="left:-12%;top:12%;animation-delay:2.2s"></i>
    <i class="bintang" style="right:-10%;top:4%;animation-delay:2.6s"></i>
    <i class="bintang" style="right:-16%;bottom:22%;animation-delay:3.1s"></i>
    <i class="bintang" style="left:-6%;bottom:6%;animation-delay:3.5s"></i>
  </div>
  <div class="intro-teks">
    <div class="lbl" id="intro-judul"></div>
    <h2 id="intro-nama"></h2>
    <div class="almt" id="intro-alamat"></div>
  </div>
</div>

<script>
window.MADING = @json(array_merge($data, ['pengaturan' => $pengaturan]));
window.MADING_URL = @json(route('display.data'));
</script>
<script>
(() => {
  'use strict';
  let D = window.MADING;
  const $ = id => document.getElementById(id);
  const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
  const LABEL = {hadir:'Hadir',terlambat:'Terlambat',sakit:'Sakit',izin:'Izin',alpha:'Alpha',belum:'Belum Absen',
    dinas:'Dinas Luar',dispen:'Dispensasi',cuti:'Cuti',berlangsung:'Berlangsung',berikutnya:'Berikutnya'};
  const HARI = ['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'];
  const BULAN = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];

  // ================= Header & jam =================
  // Jam mengikuti waktu server (selisih dihitung sekali saat data diterima).
  let selisih = new Date(D.waktu) - new Date();
  function renderHeader() {
    const s = D.sekolah;
    $('judul').textContent = s.judul || 'Mading Digital';
    $('nama-sekolah').textContent = s.nama;
    $('alamat').textContent = [s.alamat, s.tahun_ajaran ? 'Tahun Ajaran ' + s.tahun_ajaran : ''].filter(Boolean).join('  •  ');
    $('logo').innerHTML = isiLogo();
  }
  function isiLogo() {
    const s = D.sekolah;
    return s.logo ? `<img src="${esc(s.logo)}" alt="">`
      : `<span>${esc((s.nama || 'S').split(' ').map(w => w[0]).join('').slice(0, 3))}</span>`;
  }

  // ================= Intro logo 3D =================
  // Logo sekolah berbentuk koin 3D jatuh sambil berputar, memantul, berkilau,
  // lalu nama sekolah muncul per huruf. Tampil saat layar dibuka & diulang berkala.
  const INTRO_ULANG_MENIT = 15;
  const INTRO_DURASI_MS = 8000;
  function putarIntro() {
    if (matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    const s = D.sekolah, el = $('intro');
    const tebal = 1.6, lapis = 14;
    let koin = '';
    for (let i = 1; i < lapis; i++) {
      koin += `<div class="tebal" style="transform:translateZ(-${(tebal * i / lapis).toFixed(3)}rem)"></div>`;
    }
    koin += `<div class="muka" style="transform:translateZ(-${tebal}rem) rotateY(180deg)">${isiLogo()}</div>`;
    koin += `<div class="muka">${isiLogo()}</div>`;
    $('intro-koin').innerHTML = koin;
    $('intro-judul').textContent = s.judul || 'Mading Digital';
    let i = 0;
    $('intro-nama').innerHTML = String(s.nama || '').split(/\s+/).filter(Boolean).map(kata =>
      `<span class="kt">${[...kata].map(h => `<span class="hr" style="--i:${i++}">${esc(h)}</span>`).join('')}</span>`).join(' ');
    $('intro-alamat').textContent = s.alamat || '';

    el.classList.remove('main');
    void el.offsetWidth; // mulai ulang animasi CSS
    el.classList.add('tampil', 'main');
    setTimeout(() => {
      el.classList.remove('tampil');
      $('logo').classList.add('pop');
      setTimeout(() => { el.classList.remove('main'); $('logo').classList.remove('pop'); }, 1000);
    }, INTRO_DURASI_MS);
  }
  let jamTeks = '';
  function tick() {
    // Waktu ditampilkan dalam WIB (zona server, Asia/Jakarta).
    const n = new Date(Date.now() + selisih);
    const w = new Date(n.toLocaleString('en-US', {timeZone: 'Asia/Jakarta'}));
    const p = x => String(x).padStart(2, '0');
    $('tanggal').textContent = `${HARI[w.getDay()]}, ${w.getDate()} ${BULAN[w.getMonth()]} ${w.getFullYear()}`;
    jamTeks = `${p(w.getHours())}:${p(w.getMinutes())}`;
    document.querySelectorAll('.jam-live').forEach(e => { e.textContent = jamTeks; });
    $('jam').innerHTML = `${p(w.getHours())}:${p(w.getMinutes())}<small>:${p(w.getSeconds())}</small>`;
  }

  // ================= Panel kiri: slide bergantian =================
  const pct = (n, t) => t ? Math.round(n / t * 100) : 0;
  const stat = (k, n, l) => `<div class="stat k-${k}"><div class="n tab">${n}</div><div class="l">${l || LABEL[k]}</div></div>`;
  const kosong = (ik, teks) => `<div class="kosong"><div class="ik">${ik}</div><div>${teks}</div></div>`;
  const libur = () => D.libur ? `<div class="banner-libur">Hari ini libur: ${esc(D.libur)}</div>` : '';

  function slideSiswa() {
    const a = D.absensi_siswa, t = a.total;
    if (!t.total) return kosong('👥', 'Data siswa belum tersedia dari aplikasi Presensi / Data Center.');
    const sudah = t.total - t.belum;
    let h = libur() + `
      <div class="ringkas">
        <div class="cincin" style="--p:${t.persen}"><div><b class="tab">${Math.round(t.persen)}%</b><small>hadir</small></div></div>
        <div class="info">Total siswa <b>${t.total}</b> · sudah tercatat <b>${sudah}</b> · belum absen <b>${t.belum}</b><br>
          Jam masuk <b>${(a.jam_masuk || '-').slice(0,5)}</b> · batas terlambat <b>${(a.batas_terlambat || '-').slice(0,5)}</b></div>
      </div>
      <div class="stats">${stat('hadir', t.hadir)}${stat('terlambat', t.terlambat)}${stat('sakit', t.sakit)}${stat('izin', t.izin + t.dispen, 'Izin/Dispen')}${stat('alpha', t.alpha)}${stat('belum', t.belum, 'Belum')}</div>
      <table><thead><tr><th>Kelas</th><th class="num">Siswa</th><th class="num">Hadir</th><th class="num">Telat</th><th class="num">S</th><th class="num">I</th><th class="num">A</th><th class="num">Belum</th><th style="width:22%">Kehadiran</th></tr></thead><tbody>`;
    for (const k of a.kelas) {
      const seg = (v, c) => v ? `<span style="width:${pct(v, k.total)}%;background:var(--${c})"></span>` : '';
      h += `<tr><td><b>${esc(k.kelas)}</b></td><td class="num tab">${k.total}</td><td class="num tab">${k.hadir}</td><td class="num tab">${k.terlambat}</td>
        <td class="num tab">${k.sakit}</td><td class="num tab">${k.izin + k.dispen}</td><td class="num tab">${k.alpha}</td><td class="num tab">${k.belum}</td>
        <td><div style="display:flex;align-items:center;gap:.5rem"><div class="bar" style="flex:1">${seg(k.hadir - k.terlambat,'hadir')}${seg(k.terlambat,'terlambat')}${seg(k.sakit,'sakit')}${seg(k.izin + k.dispen,'izin')}${seg(k.alpha,'alpha')}</div><b class="tab" style="width:3rem;text-align:right">${k.persen}%</b></div></td></tr>`;
    }
    h += '</tbody></table>';
    if (a.terlambat.length) {
      h += `<div class="sub">Siswa terlambat hari ini (${a.terlambat.length})</div><div class="grid-guru">` +
        a.terlambat.map(s => `<div class="guru k-terlambat"><div class="nm">${esc(s.nama)}<small>${esc(s.kelas)}</small></div><div class="jm tab">${esc(s.jam)}</div></div>`).join('') + '</div>';
    }
    return h;
  }

  function slideJadwal() {
    const j = D.jadwal;
    if (D.libur) return libur();
    if (!j.total_kelas) return kosong('🗓️', `Tidak ada jadwal mengajar untuk hari ${esc(j.hari)}.`);
    if (!j.daftar.length) return kosong('✅', `Kegiatan belajar mengajar hari ${esc(j.hari)} telah selesai.`);
    const jalan = j.daftar.filter(r => r.status === 'berlangsung').length;
    let h = `
      <div class="jadwal-info">
        <div class="kotak"><small>Jam sekarang</small><b class="tab jam-live">${jamTeks}</b></div>
        <div class="kotak"><small>Jam pelajaran</small><b class="tab">${j.jam_ke ? 'Ke-' + esc(j.jam_ke.jam_ke) : '—'}</b>${j.jam_ke ? `<em class="tab">${esc(j.jam_ke.waktu)}</em>` : '<em>di luar jam pelajaran</em>'}</div>
        <div class="kotak k-berlangsung"><small>Kelas belajar</small><b class="tab" style="color:var(--c)">${jalan}</b><em>dari ${j.total_kelas} rombel</em></div>
      </div>
      <table><thead><tr><th>Kelas / Rombel</th><th class="num">Jam Ke</th><th>Waktu</th><th>Mata Pelajaran</th><th>Guru</th><th>Status</th></tr></thead><tbody>`;
    for (const r of j.daftar) {
      h += `<tr class="${r.status}"><td><b>${esc(r.kelas)}</b></td><td class="num tab"><b>${esc(r.jam_ke)}</b></td><td class="tab">${esc(r.waktu)}</td>
        <td>${esc(r.mapel)}</td><td>${esc(r.guru)}</td><td><span class="chip k-${r.status}">${LABEL[r.status]}</span></td></tr>`;
    }
    return h + '</tbody></table>';
  }

  const SLIDES = [
    {ikon: '✓', judul: () => 'Rekap Kehadiran Siswa Hari Ini', render: slideSiswa},
    {ikon: '🗓', judul: () => `Rekap Jadwal Mengajar · ${esc(D.jadwal.hari)}, <span class="jam-live tab">${jamTeks}</span>`, render: slideJadwal},
  ];
  let idx = -1, slideTimer = null, gulirAnim = null;

  $('kiri-dots').innerHTML = SLIDES.map(() => '<i></i>').join('');

  function nextSlide() {
    clearTimeout(slideTimer); if (gulirAnim) gulirAnim.cancel();
    const vp = $('kiri-viewport');
    idx = (idx + 1) % SLIDES.length;
    const s = SLIDES[idx];

    const el = document.createElement('div');
    el.className = 'slide';
    el.innerHTML = `<div class="gulir">${s.render()}</div>`;
    vp.appendChild(el);
    $('kiri-judul').innerHTML = s.judul();
    $('kiri-ikon').textContent = s.ikon;
    [...$('kiri-dots').children].forEach((d, i) => d.classList.toggle('on', i === idx));

    // Semua slide lain (bukan hanya satu "yang lama") langsung dikeluarkan. Dulu
    // memakai requestAnimationFrame yang ditunda browser saat tab/layar tidak aktif;
    // saat aktif lagi beberapa slide bisa ikut tampil bersamaan dan bertumpuk.
    vp.querySelectorAll('.slide').forEach(lain => {
      if (lain === el) return;
      lain.classList.remove('aktif');
      lain.classList.add('keluar');
      setTimeout(() => lain.remove(), 1000);
    });
    el.offsetHeight; // paksa posisi awal tercatat supaya transisi masuk tetap jalan
    el.classList.add('aktif');

    // Bila isi lebih panjang dari layar: tahan sebentar, gulir pelan ke atas, tahan, lalu ganti slide.
    const minimal = D.pengaturan.durasi_slide * 1000;
    setTimeout(() => {
      const isi = el.firstElementChild;
      const lebih = isi.scrollHeight - el.clientHeight;
      let total = minimal;
      if (lebih > 10) {
        const tahan = 3000, lama_gulir = lebih / 40 * 1000; // 40px per detik
        total = Math.max(minimal, tahan * 2 + lama_gulir + 1000);
        gulirAnim = isi.animate([
          {transform: 'translateY(0)', offset: 0},
          {transform: 'translateY(0)', offset: tahan / total},
          {transform: `translateY(-${lebih}px)`, offset: (tahan + lama_gulir) / total},
          {transform: `translateY(-${lebih}px)`, offset: 1},
        ], {duration: total - 1000, fill: 'forwards', easing: 'linear'});
      }
      const bar = $('kiri-progress');
      bar.animate([{width: '0%'}, {width: '100%'}], {duration: total - 1000, fill: 'forwards'});
      slideTimer = setTimeout(nextSlide, total - 1000);
    }, 1000);
  }

  // ================= Berita =================
  let beritaIdx = 0, beritaTimer = null, beritaKunci = '';
  function renderBerita() {
    const kunci = JSON.stringify(D.berita);
    if (kunci === beritaKunci) return;
    beritaKunci = kunci; beritaIdx = 0;
    const isi = $('berita-isi');
    if (!D.berita.length) { $('berita-cerita').innerHTML = ''; $('berita-no').textContent = ''; isi.innerHTML = kosong('📰', 'Belum ada berita. Isi link website sumber berita di halaman pengaturan (/admin).'); return; }
    $('berita-cerita').innerHTML = D.berita.map(() => '<span><b></b></span>').join('');
    isi.innerHTML = D.berita.map(b => `
      <article class="berita">
        <div class="tanpa-foto"></div>${b.gambar ? `<img src="${esc(b.gambar)}" alt="" onerror="this.remove()">` : ''}
        <div class="teks"><div class="tgl">${[b.tanggal ? '📅 ' + esc(b.tanggal) : '', b.sumber ? '🌐 ' + esc(b.sumber) : ''].filter(Boolean).join(' &nbsp;·&nbsp; ')}</div><h3>${esc(b.judul)}</h3><p>${esc(b.ringkasan)}</p></div>
      </article>`).join('');
    tampilBerita(0);
  }
  function tampilBerita(i) {
    const list = $('berita-isi').querySelectorAll('.berita');
    if (!list.length) return;
    beritaIdx = (i + list.length) % list.length;
    list.forEach((el, n) => {
      el.classList.toggle('aktif', n === beritaIdx);
      const img = el.querySelector('img');
      if (img && n === beritaIdx) { img.style.animation = 'none'; img.offsetHeight; img.style.animation = ''; }
    });
    const durasi = D.pengaturan.durasi_berita * 1000;
    $('berita-no').textContent = `${beritaIdx + 1}/${list.length}`;
    [...$('berita-cerita').children].forEach((s, n) => {
      s.className = n < beritaIdx ? 'lewat' : '';
      const b = s.firstElementChild; b.getAnimations().forEach(a => a.cancel());
      if (n === beritaIdx) b.animate([{width: '0%'}, {width: '100%'}], {duration: durasi, fill: 'forwards'});
    });
    clearTimeout(beritaTimer);
    beritaTimer = setTimeout(() => tampilBerita(beritaIdx + 1), D.pengaturan.durasi_berita * 1000);
  }
  $('berita-prev').onclick = () => tampilBerita(beritaIdx - 1);
  $('berita-next').onclick = () => tampilBerita(beritaIdx + 1);

  // ================= Video =================
  // Daftar diputar berurutan lalu berulang. Mendukung berkas .mp4/.webm dan tautan YouTube.
  let videoKunci = '', videoIdx = 0, ytPlayer = null, ytSiap = null, bersuara = false;
  // Mendukung: youtube.com/watch?v=, youtu.be/, /shorts/, /live/, /embed/, dan playlist (?list=).
  const ytId = u => (u.match(/(?:youtu\.be\/|[?&]v=|embed\/|shorts\/|live\/)([\w-]{11})/) || [])[1];
  const ytList = u => /youtu\.?be/.test(u) ? (u.match(/[?&]list=([\w-]+)/) || [])[1] : undefined;
  const judulVideo = t => { $('video-judul').textContent = t || ''; };
  function muatYT() {
    if (!ytSiap) ytSiap = new Promise((ok, gagal) => {
      window.onYouTubeIframeAPIReady = ok;
      const s = document.createElement('script');
      s.src = 'https://www.youtube.com/iframe_api'; s.onerror = gagal;
      document.head.appendChild(s);
    });
    return ytSiap;
  }
  function renderVideo() {
    const list = D.pengaturan.video;
    const kunci = JSON.stringify(list);
    if (kunci === videoKunci) return;
    videoKunci = kunci; videoIdx = 0;
    if (!list.length) { $('video-isi').innerHTML = kosong('🎬', 'Belum ada video. Tambahkan di halaman pengaturan (/admin).'); return; }
    putar();
  }
  function lanjut() { videoIdx = (videoIdx + 1) % D.pengaturan.video.length; putar(); }
  function putar() {
    const url = D.pengaturan.video[videoIdx], box = $('video-isi'), id = ytId(url), list = ytList(url);
    if (ytPlayer) { try { ytPlayer.destroy(); } catch (e) {} ytPlayer = null; }
    judulVideo('');
    const tombol = `<button class="suara" id="suara">${bersuara ? '🔊 Suara' : '🔇 Klik untuk suara'}</button>`;
    const satuSaja = D.pengaturan.video.length === 1;
    if (id || list) {
      box.innerHTML = '<div id="yt"></div>' + tombol;
      muatYT().then(() => {
        const vars = {autoplay: 1, mute: 1, controls: 0, rel: 0, playsinline: 1, modestbranding: 1, iv_load_policy: 3, origin: location.origin};
        if (list) Object.assign(vars, {listType: 'playlist', list, loop: satuSaja ? 1 : 0});
        ytPlayer = new YT.Player('yt', {videoId: id || undefined, playerVars: vars,
          events: {
            onReady: e => { bersuara ? e.target.unMute() : e.target.mute(); e.target.playVideo(); },
            onStateChange: e => {
              const p = e.target;
              if (e.data === YT.PlayerState.PLAYING) judulVideo((p.getVideoData() || {}).title);
              if (e.data !== YT.PlayerState.ENDED) return;
              const daftar = list ? (p.getPlaylist() || []) : [];
              const akhirPlaylist = !list || p.getPlaylistIndex() >= daftar.length - 1;
              if (!akhirPlaylist) return;                       // playlist lanjut sendiri
              if (satuSaja) list ? p.playVideoAt(0) : p.playVideo(); // ulangi
              else lanjut();
            },
            // 100/101/150: video dihapus / tidak boleh di-embed → lewati.
            onError: () => setTimeout(() => satuSaja && list ? ytPlayer.nextVideo() : lanjut(), 3000),
          }});
      }).catch(() => { box.innerHTML = kosong('📡', 'Video YouTube butuh koneksi internet.'); setTimeout(lanjut, 10000); });
    } else {
      box.innerHTML = `<video src="${esc(url)}" autoplay playsinline ${bersuara ? '' : 'muted'} ${D.pengaturan.video.length > 1 ? '' : 'loop'}></video>` + tombol;
      const v = box.querySelector('video');
      v.onended = lanjut; v.onerror = () => setTimeout(lanjut, 3000);
    }
    $('suara').onclick = () => {
      bersuara = !bersuara;
      const v = box.querySelector('video');
      if (v) v.muted = !bersuara;
      if (ytPlayer && ytPlayer.mute) bersuara ? ytPlayer.unMute() : ytPlayer.mute();
      $('suara').textContent = bersuara ? '🔊 Suara' : '🔇 Klik untuk suara';
    };
  }

  // ================= Running text =================
  let runKunci = '';
  function renderRunning() {
    const teks = D.running_text.length ? D.running_text : [D.sekolah.nama];
    const kunci = JSON.stringify(teks) + D.pengaturan.kecepatan_running;
    if (kunci === runKunci) return;
    runKunci = kunci;
    const tr = $('running');
    const satu = teks.map(t => `<span>${esc(t)}</span>`).join('');
    tr.innerHTML = satu;
    // Ulangi isi sampai lebih lebar dari layar, lalu gandakan agar putaran mulus.
    const lebarLayar = tr.parentElement.clientWidth;
    let isi = satu;
    while (tr.scrollWidth < lebarLayar && isi.length < 50000) { isi += satu; tr.innerHTML = isi; }
    tr.innerHTML = isi + isi;
    tr.style.animationDuration = (tr.scrollWidth / 2 / D.pengaturan.kecepatan_running) + 's';
  }

  // ================= Muat ulang data berkala =================
  let gagalBerturut = 0;
  async function segarkan() {
    try {
      const r = await fetch(window.MADING_URL, {cache: 'no-store', signal: AbortSignal.timeout(20000)});
      if (!r.ok) throw new Error(r.status);
      D = await r.json();
      selisih = new Date(D.waktu) - new Date();
      gagalBerturut = 0;
      $('offline').style.display = 'none';
      document.body.dataset.tema = D.pengaturan.tema;
      renderHeader(); renderBerita(); renderVideo(); renderRunning();
      // Slide kiri memakai data baru pada pergantian berikutnya.
    } catch (e) {
      // Satu kali gagal (server sibuk sebentar) tidak perlu ditampilkan; coba lagi 10 detik
      // kemudian. Banner baru muncul bila gagal 3 kali berturut-turut.
      if (++gagalBerturut >= 3) $('offline').style.display = 'block';
      setTimeout(segarkan, 10000);
    }
  }

  renderHeader(); tick(); setInterval(tick, 1000);
  putarIntro(); setInterval(putarIntro, INTRO_ULANG_MENIT * 60 * 1000);
  nextSlide(); renderBerita(); renderVideo(); renderRunning();
  setInterval(segarkan, D.pengaturan.refresh * 1000);
  // Penjaga video: layar mading tidak ada operatornya, jadi bila video berhenti
  // sendiri (jeda/buffer macet/tab sempat tersembunyi), putar lagi.
  setInterval(() => {
    const v = $('video-isi').querySelector('video');
    if (v && v.paused && !v.ended) v.play().catch(() => {});
    if (ytPlayer && ytPlayer.getPlayerState) {
      const s = ytPlayer.getPlayerState();
      if (s === YT.PlayerState.PAUSED || s === YT.PlayerState.CUED || s === -1) ytPlayer.playVideo();
    }
  }, 8000);
  // Muat ulang penuh tiap pergantian hari agar halaman selalu segar.
  setTimeout(() => location.reload(), (24 * 3600 - (new Date().getHours() * 3600 + new Date().getMinutes() * 60)) * 1000 + 60000);
  window.addEventListener('resize', () => { runKunci = ''; renderRunning(); });
})();
</script>
</body>
</html>
