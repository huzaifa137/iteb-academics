<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<style>
    .mk-wrap { --g:#287c44; --g-d:#1e5f33; --g-l:#eaf5ee; --ink:#1f2a37; --mute:#6b7280; --line:#e5e7eb; --red:#d92d20; --red-l:#fdecea; --amb:#b54708; --amb-l:#fff4e5; --blue:#1d4ed8; --blue-l:#e8effe;
        color: var(--ink); padding: 18px 0 60px; }
    .mk-wrap * { box-sizing: border-box; }
    .mk-nav { display:flex; gap:8px; flex-wrap:wrap; margin-bottom:18px; }
    .mk-nav a { display:inline-flex; align-items:center; gap:8px; padding:10px 16px; border-radius:999px; background:#fff; border:1px solid var(--line);
        color:var(--ink); font-weight:600; font-size:14px; text-decoration:none; transition:.15s; }
    .mk-nav a:hover { border-color:var(--g); color:var(--g); }
    .mk-nav a.on { background:var(--g); color:#fff; border-color:var(--g); box-shadow:0 6px 16px rgba(40,124,68,.25); }
    .mk-card { background:#fff; border:1px solid var(--line); border-radius:16px; box-shadow:0 2px 10px rgba(16,24,40,.05); }
    .mk-card-h { padding:16px 20px; border-bottom:1px solid var(--line); display:flex; align-items:center; justify-content:space-between; gap:12px; flex-wrap:wrap; }
    .mk-card-h h3 { margin:0; font-size:16px; font-weight:700; }
    .mk-card-h p { margin:2px 0 0; color:var(--mute); font-size:13px; }
    .mk-card-b { padding:18px 20px; }
    .mk-grid { display:grid; gap:16px; }
    .mk-label { display:block; font-size:12px; font-weight:700; letter-spacing:.04em; text-transform:uppercase; color:var(--mute); margin-bottom:6px; }
    .mk-input, .mk-select { width:100%; height:46px; border:1.5px solid var(--line); border-radius:12px; padding:0 12px; font-size:15px; background:#fff; color:var(--ink); transition:.15s; }
    .mk-input:focus, .mk-select:focus { outline:none; border-color:var(--g); box-shadow:0 0 0 3px rgba(40,124,68,.15); }
    .mk-select:disabled { background:#f3f4f6; color:#9ca3af; }
    .mk-btn { display:inline-flex; align-items:center; justify-content:center; gap:8px; height:42px; padding:0 18px; border-radius:12px; border:1.5px solid var(--line); background:#fff; color:var(--ink);
        font-weight:600; font-size:14px; cursor:pointer; transition:.15s; text-decoration:none; }
    .mk-btn:hover { border-color:var(--g); color:var(--g); }
    .mk-btn.pri { background:var(--g); color:#fff; border-color:var(--g); }
    .mk-btn.pri:hover { background:var(--g-d); color:#fff; }
    .mk-btn.dng { background:var(--red); color:#fff; border-color:var(--red); }
    .mk-btn.dng:hover { background:#b42318; color:#fff; }
    .mk-btn.sm { height:34px; padding:0 12px; font-size:13px; border-radius:10px; }
    .mk-btn:disabled { opacity:.5; cursor:not-allowed; }
    .mk-pill { display:inline-flex; align-items:center; gap:6px; padding:3px 10px; border-radius:999px; font-size:12px; font-weight:700; background:#f3f4f6; color:#4b5563; white-space:nowrap; }
    .mk-pill.g { background:var(--g-l); color:var(--g-d); } .mk-pill.r { background:var(--red-l); color:var(--red); }
    .mk-pill.a { background:var(--amb-l); color:var(--amb); } .mk-pill.b { background:var(--blue-l); color:var(--blue); }
    .mk-table { width:100%; border-collapse:collapse; font-size:14px; }
    .mk-table th { text-align:left; font-size:12px; text-transform:uppercase; letter-spacing:.04em; color:var(--mute); padding:10px 12px; border-bottom:1px solid var(--line); white-space:nowrap; }
    .mk-table td { padding:12px; border-bottom:1px solid #f1f2f4; vertical-align:middle; }
    .mk-table tr:last-child td { border-bottom:0; }
    .mk-scroll { overflow-x:auto; }
    .mk-bar { height:8px; border-radius:999px; background:#eef0f2; overflow:hidden; }
    .mk-bar > i { display:block; height:100%; background:linear-gradient(90deg,#28a745,#34ce57); border-radius:999px; transition:width .4s; }
    .mk-toast { position:fixed; left:50%; bottom:24px; transform:translate(-50%,30px); background:#111827; color:#fff; padding:12px 18px; border-radius:12px; font-size:14px; font-weight:600;
        opacity:0; pointer-events:none; transition:.25s; z-index:9999; max-width:92vw; }
    .mk-toast.show { opacity:1; transform:translate(-50%,0); } .mk-toast.err { background:var(--red); } .mk-toast.ok { background:var(--g-d); }
    .mk-empty { text-align:center; color:var(--mute); padding:40px 16px; }
    .mk-empty i { font-size:34px; display:block; margin-bottom:10px; color:#c7ccd1; }
    .mk-muted { color:var(--mute); font-size:13px; }
    @media (max-width: 640px) { .mk-card-b { padding:14px; } .mk-card-h { padding:14px; } }
</style>
