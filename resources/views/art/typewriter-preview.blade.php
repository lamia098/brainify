<!DOCTYPE html>
<html lang="ar" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex">
<title>Brainify typewriter preview</title>
<link href="https://fonts.googleapis.com/css2?family=Baloo+Bhaijaan+2:wght@800&family=IBM+Plex+Sans+Arabic:wght@400;700&family=Special+Elite&display=swap" rel="stylesheet">
<style>:root{--display:"Baloo Bhaijaan 2",sans-serif;--americano:#1E1D1D} body{margin:0;font-family:"IBM Plex Sans Arabic",sans-serif}
.btn{display:inline-flex;padding:14px 28px;border-radius:999px;text-decoration:none;font-weight:700}.boarding__cta{text-align:center}
/* ===== Welcome: a vintage typewriter types your name ===== */
.tw-body { background: radial-gradient(90% 70% at 50% 35%, #E3D9C8 0%, #C9BBA4 60%, #B3A48D 100%) !important; color: var(--americano); min-height: 100vh; overflow-x: hidden; }
.tw-bg { position: fixed; inset: 0; display: grid; align-content: center; gap: 0; pointer-events: none; overflow: hidden; }
.tw-bg span { font: 800 clamp(90px, 20vw, 220px)/.95 var(--display); color: #5A4D41; opacity: .22; white-space: nowrap; text-align: center; letter-spacing: -.03em; }
.tw-page { position: relative; z-index: 1; min-height: 100vh; display: grid; justify-items: center; align-content: center; gap: 26px; padding: 40px 16px; }
.tw { position: relative; width: min(480px, 94vw); }
.tw__paper { position: relative; z-index: 1; width: 64%; margin: 0 auto -38%; padding: 22px 20px 120px; background: #F4F0E8; color: #2B2724;
  box-shadow: 0 12px 30px -12px rgba(30,29,29,.45), inset 0 0 40px rgba(181,170,156,.25); text-align: center; display: grid; justify-items: center; gap: 6px;
  animation: twFeed 1.1s cubic-bezier(.2,.8,.2,1) both; }
@keyframes twFeed { from { transform: translateY(42%); } to { transform: none; } }
.tw__cat { width: 54px; height: auto; filter: none !important; }
.tw__hello { margin: 4px 0 0; font: 400 20px/1.3 "Special Elite", "Courier New", monospace; color: #3A3532; min-height: 1.3em; }
.tw__name { margin: 0; font: 700 30px/1.3 "Special Elite", "IBM Plex Sans Arabic", monospace; color: #1E1D1D; min-height: 1.3em; }
.tw__line { margin: 0; font: 400 13px/1.4 "Special Elite", monospace; color: #7E6957; letter-spacing: .12em; min-height: 1.4em; }
.tw__barcode { width: 70%; height: 34px; margin-top: 4px; fill: #2B2724; opacity: 0; transition: opacity .6s; }
.tw.is-done .tw__barcode { opacity: 1; }
[data-type].is-typing::after { content: "▍"; animation: twCaret .7s steps(1) infinite; margin-inline-start: 1px; color: #7E6957; }
@keyframes twCaret { 50% { opacity: 0; } }
.tw__machine { position: relative; z-index: 2; width: 100%; height: auto; display: block; filter: drop-shadow(0 30px 30px rgba(30,29,29,.45)); }
.tw__machine .tw-key text { font: 700 12px "Special Elite", monospace; fill: #2B2724; }
.tw.is-striking .tw__machine { animation: twShake .09s linear; }
@keyframes twShake { 50% { transform: translateY(1.2px); } }
.tw__badge { position: absolute; z-index: 3; inset-inline-start: -6px; bottom: 30%; width: 92px; height: 92px; border-radius: 50%; background: #F4F0E8; color: #1E1D1D;
  display: grid; place-content: center; text-align: center; box-shadow: 0 8px 18px -8px rgba(30,29,29,.5), inset 0 0 0 4px #F4F0E8, inset 0 0 0 5px #7E6957; rotate: -10deg; }
.tw__badge b { font: 800 30px/1 var(--display); }
.tw__badge small { font: 400 10px/1.2 "Special Elite", monospace; letter-spacing: .14em; color: #7E6957; }
.tw-page .btn { background: #1E1D1D; border-color: #1E1D1D; color: #EFE9E1; }
@media (prefers-reduced-motion: reduce) { .tw__paper { animation: none; } }
.locked .card__body { display: grid; justify-items: center; text-align: center; gap: 10px; padding: 44px 24px; }
.locked__icon { width: 64px; height: 64px; border-radius: 50%; display: grid; place-items: center; background: var(--surface-2); border: 1px solid var(--line-2); color: var(--foam); }
.locked__icon svg { width: 28px; height: 28px; }
.locked p { color: var(--ink-2); max-width: 46ch; margin: 0; }
.side-nav__lock { width: 15px !important; height: 15px !important; margin-inline-start: auto; color: var(--ink-3); }

</style></head>
<body class="tw-body"><div class="tw-bg" aria-hidden="true">@for($i = 0; $i < 6; $i++)<span>Brainify</span>@endfor</div>
<main class="tw-page"><div class="tw tw--photo">
<img class="tw__photo" src="{{ route('art.typewriter') }}" alt="" width="1024" height="1536">
<article class="tw__paper"><img class="tw__cat" src="{{ asset('img/cat.png') }}" alt="" width="533" height="409">
<p class="tw__hello" dir="ltr" data-type>Welcome to Brainify,</p><h1 class="tw__name" dir="auto" data-type>Lamia</h1><p class="tw__line" dir="ltr" data-type>member BR-000001</p></article>
<div class="tw__badge" aria-hidden="true"><small>member</small><b dir="ltr">1</b><small>Brainify</small></div></div>
<div class="boarding__cta"><a class="btn" href="#">ادخل إلى Brainify</a></div></main>
<script>(()=>{const tw=document.querySelector('.tw');const lines=[...tw.querySelectorAll('[data-type]')];const t=lines.map(e=>e.textContent.trim());lines.forEach(e=>e.textContent='');const s=m=>new Promise(r=>setTimeout(r,m));(async()=>{await s(1100);for(let i=0;i<lines.length;i++){const e=lines[i];e.classList.add('is-typing');for(const c of [...t[i]]){e.textContent+=c;tw.classList.remove('is-striking');void tw.offsetWidth;tw.classList.add('is-striking');await s(c===' '?40:55+Math.random()*60)}e.classList.remove('is-typing');await s(260)}tw.classList.add('is-done')})()})();</script>
</body></html>