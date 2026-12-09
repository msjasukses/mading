<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Pengaturan Mading</title>
<style>
:root{--bg:#f1f5f9;--card:#fff;--text:#0f172a;--muted:#64748b;--line:#e2e8f0;--accent:#0284c7;--ok:#16a34a;--err:#dc2626}
@media (prefers-color-scheme:dark){:root{--bg:#0b1220;--card:#111b2e;--text:#e8eef8;--muted:#8fa3c2;--line:#22324f;--accent:#38bdf8}}
*{box-sizing:border-box}
body{margin:0;background:var(--bg);color:var(--text);font:15px/1.5 "Segoe UI",system-ui,sans-serif}
.wrap{max-width:860px;margin:0 auto;padding:24px 16px}
.top{display:flex;align-items:center;gap:12px;margin-bottom:20px}
.top h1{font-size:22px;margin:0;flex:1}
.card{background:var(--card);border:1px solid var(--line);border-radius:12px;padding:20px;margin-bottom:16px}
.card h2{font-size:16px;margin:0 0 14px}
label{display:block;font-weight:600;margin:12px 0 4px}
.hint{color:var(--muted);font-size:13px;font-weight:400}
input[type=text],input[type=number],input[type=password],textarea{width:100%;padding:9px 11px;border:1px solid var(--line);border-radius:8px;background:var(--bg);color:var(--text);font:inherit}
textarea{min-height:110px;resize:vertical}
.row{display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:12px}
.btn{display:inline-block;padding:9px 16px;border-radius:8px;border:1px solid var(--accent);background:var(--accent);color:#fff;font:inherit;font-weight:600;cursor:pointer;text-decoration:none}
.btn.ghost{background:transparent;color:var(--accent)}
.btn.danger{background:transparent;border-color:var(--err);color:var(--err);padding:4px 10px;font-size:13px}
.alert{padding:10px 14px;border-radius:8px;margin-bottom:16px}
.alert.ok{background:color-mix(in srgb,var(--ok) 15%,transparent);color:var(--ok)}
.alert.err{background:color-mix(in srgb,var(--err) 15%,transparent);color:var(--err)}
.check{display:flex;gap:8px;align-items:center;font-weight:400;margin-top:10px}
.tema-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(150px,1fr));gap:12px}
.tema{margin:0;cursor:pointer;font-weight:400}
.tema input{position:absolute;opacity:0}
.tema .contoh{display:flex;flex-direction:column;aspect-ratio:16/9;border-radius:8px;overflow:hidden;border:3px solid var(--line)}
.tema .contoh i{display:block;height:5px;border-radius:3px;margin-bottom:4px;opacity:.8}
.tema input:checked + .contoh{border-color:var(--accent);box-shadow:0 0 0 3px color-mix(in srgb,var(--accent) 30%,transparent)}
.tema input:focus-visible + .contoh{outline:2px solid var(--accent);outline-offset:2px}
.tema b{display:block;text-align:center;margin-top:6px;font-size:14px}
.yt-list{list-style:none;padding:0;margin:8px 0;display:grid;gap:8px}
.yt-list li{display:flex;gap:10px;align-items:center;font-size:13px;word-break:break-all}
.yt-list img{width:96px;aspect-ratio:16/9;object-fit:cover;border-radius:6px;flex:none;background:var(--line)}
ul.files{list-style:none;padding:0;margin:8px 0}
ul.files li{display:flex;justify-content:space-between;align-items:center;gap:8px;padding:6px 0;border-bottom:1px solid var(--line);word-break:break-all}
</style>
</head>
<body><div class="wrap">@yield('isi')</div></body>
</html>
