{{--
  Shared <head>. Ships with the Tailwind Play CDN + inline palette so the app
  renders immediately (php artisan serve) before you run the Vite build.

  FOR PRODUCTION: delete the two <script> CDN lines below and uncomment @vite.
--}}
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>@yield('title', 'Nutrisia SPK') · Nutrisia SPK</title>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,500;0,600;1,400;1,500&family=Jost:wght@300;400;500;600&display=swap" rel="stylesheet">

{{-- ── DEV (no build step needed) ───────────────────────────── --}}
<script src="https://cdn.tailwindcss.com"></script>
<script>
  tailwind.config = {
    theme: { extend: {
      fontFamily: { serif: ["'Cormorant Garamond'", 'serif'], sans: ["'Jost'", 'sans-serif'] },
      colors: {
        cream:'#f7f3ec', card:'#fffdfa', cardalt:'#fbf9f5', line:'#ece5d6', linesoft:'#f3ede0',
        sidebar:'#2c4650', sidebardk:'#233840', sbtext:'#8fa4ad', sbbright:'#f2ede3',
        gold:'#c8a165', golddk:'#b8935a', goldtx:'#8a6a3f', ink:'#2f3a3f', inkdeep:'#233842',
        muted:'#8b8578', okbg:'#dcebdc', oktx:'#4e7a58', costbg:'#efe3cf', costtx:'#9a7b4f',
        benbg:'#dcebe0', bentx:'#4e7a58', maroon:'#a35e5b',
      },
      boxShadow: { soft:'0 10px 30px rgba(30,40,45,0.06)', pop:'0 16px 40px rgba(30,40,45,0.16)' },
    } },
  };
</script>
<style>
  body{background:#f7f3ec;font-family:'Jost',sans-serif;color:#2f3a3f;}
  ::-webkit-scrollbar{width:8px;height:8px}::-webkit-scrollbar-thumb{background:#d8cdb8;border-radius:4px}
  .eyebrow{font-family:'Cormorant Garamond',serif;font-style:italic;color:#8a6a3f}
  .nav-item{display:flex;align-items:center;gap:.75rem;padding:.7rem 1rem;border-radius:.6rem;font-size:13.5px;color:#8fa4ad;cursor:pointer;transition:all .15s;text-decoration:none}
  .nav-item:hover{background:rgba(255,255,255,.05);color:#f2ede3}
  .nav-item.is-active{background:#233840;color:#f2ede3;box-shadow:inset 3px 0 0 #c8a165}
  .nav-item.is-active svg{color:#c8a165}
  .sub-item{display:block;padding:.4rem .5rem;font-size:12.5px;color:#8fa4ad;border-radius:.4rem;cursor:pointer;text-decoration:none}
  .sub-item:hover{color:#f2ede3;background:rgba(255,255,255,.04)}
  .sub-item.is-active{color:#c8a165}
  .btn-gold{display:inline-flex;align-items:center;gap:.5rem;background:#c8a165;color:#2f2415;font-size:14px;font-weight:500;border-radius:999px;padding:.75rem 1.25rem;transition:.15s;cursor:pointer;border:none}
  .btn-gold:hover{background:#b8935a}
  .btn-ghost{display:inline-flex;align-items:center;gap:.5rem;border:1px solid #ece5d6;color:#8a6a3f;border-radius:999px;padding:.5rem 1rem;font-size:13px;font-weight:500;transition:.15s;cursor:pointer;background:transparent}
  .btn-ghost:hover{border-color:#c8a165}
  .btn-soft{display:inline-flex;align-items:center;gap:.5rem;background:#e3edf1;color:#4a6572;border-radius:999px;padding:.5rem 1rem;font-size:13px;font-weight:500;cursor:pointer;border:none}
  .field{width:100%;background:#fffdfa;border:1px solid #ece5d6;border-radius:.5rem;padding:.75rem 1rem;font-size:14px;outline:none;transition:.15s;font-family:'Jost',sans-serif;color:#2f3a3f}
  .field:focus{border-color:#c8a165}
  .label{display:block;font-size:11px;letter-spacing:.12em;color:#8b8578;text-transform:uppercase;margin-bottom:.5rem}
  .badge{display:inline-block;font-size:11px;font-weight:500;border-radius:999px;padding:.25rem .625rem}
  .badge-ok{color:#4e7a58;background:#dcebdc}
  .badge-cost{color:#9a7b4f;background:#efe3cf}
  .badge-ben{color:#4e7a58;background:#dcebe0}
</style>

{{-- ── PRODUCTION (uncomment, remove the CDN block above) ─────
@vite(['resources/css/app.css', 'resources/js/app.js'])
--}}

<script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
