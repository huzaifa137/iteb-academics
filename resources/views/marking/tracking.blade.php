@extends('layouts-side-bar.master')

@section('css')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Amiri:wght@400;700&display=swap">
    <link rel="stylesheet" href="{{ URL::asset('assets/css/admin-dashboard.css') }}?v={{ @filemtime(public_path('assets/css/admin-dashboard.css')) }}">
    @include('marking._styles')
    <style>
        .tk { --ink:#0f1f3d; --mute:#64748b; --line:#e6ebf2; --gd:#0f6b3f; --gm:#16a34a; --bg:#f4f7fb; color: var(--ink); padding: 6px 0 50px; }
        .tk * { box-sizing: border-box; }
        .tk-load { height: 3px; background: linear-gradient(90deg,#16a34a,#38bdf8); position: fixed; top: 0; left: 0; width: 0; z-index: 9999; transition: width .6s; }

        /* ---------- title row ---------- */
        .tk-top { display: flex; align-items: center; gap: 16px; flex-wrap: wrap; margin: 6px 0 18px; }
        .tk-top h1 { margin: 0; font-size: 26px; font-weight: 800; letter-spacing: -.01em; color: #0f1f3d; }
        .tk-top p { margin: 2px 0 0; color: var(--mute); font-weight: 600; font-size: 14px; }
        .tk-live { margin-left: auto; display: flex; align-items: center; gap: 14px; flex-wrap: wrap; }
        .tk-upd { display: inline-flex; align-items: center; gap: 8px; padding: 8px 14px; border-radius: 99px; background: #fff; border: 1px solid var(--line); font-size: 13px; font-weight: 700; color: #334155; box-shadow: 0 2px 8px rgba(15,31,61,.05); }
        .tk-dot { width: 9px; height: 9px; border-radius: 50%; background: #cbd5e1; display: inline-block; flex: none; }
        .tk-dot.on { background: #22c55e; box-shadow: 0 0 0 0 rgba(34,197,94,.6); animation: tkpulse 1.8s infinite; }
        @keyframes tkpulse { 70% { box-shadow: 0 0 0 8px rgba(34,197,94,0); } 100% { box-shadow: 0 0 0 0 rgba(34,197,94,0); } }
        .tk-sw { display: inline-flex; align-items: center; gap: 9px; font-size: 13px; font-weight: 700; color: #334155; cursor: pointer; margin: 0; }
        .tk-sw input { display: none; }
        .tk-sw i { width: 38px; height: 22px; border-radius: 99px; background: #cbd5e1; position: relative; transition: .2s; }
        .tk-sw i::after { content: ""; position: absolute; left: 3px; top: 3px; width: 16px; height: 16px; border-radius: 50%; background: #fff; transition: .2s; box-shadow: 0 1px 3px rgba(0,0,0,.3); }
        .tk-sw input:checked + i { background: var(--gm); } .tk-sw input:checked + i::after { left: 19px; }

        /* ---------- hero KPI cards ---------- */
        .tk-kpis { display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; margin-bottom: 18px; }
        .tk-k { position: relative; overflow: hidden; display: flex; align-items: center; gap: 16px; padding: 20px 22px; border-radius: 20px; color: #fff; box-shadow: 0 14px 30px rgba(15,31,61,.18); min-height: 128px; transition: transform .2s; }
        .tk-k:hover { transform: translateY(-3px); }
        .tk-k::before { content: ""; position: absolute; inset: 0; background: radial-gradient(260px 120px at 100% 0%, rgba(255,255,255,.22), transparent 70%); pointer-events: none; }
        .tk-k .ic { flex: none; width: 58px; height: 58px; border-radius: 16px; background: rgba(255,255,255,.18); display: flex; align-items: center; justify-content: center; font-size: 26px; box-shadow: inset 0 0 0 1px rgba(255,255,255,.25); position: relative; }
        .tk-k .tx { position: relative; min-width: 0; }
        .tk-k .tx small { display: block; font-size: 15px; font-weight: 700; opacity: .95; }
        .tk-k .tx b { display: block; font-size: 40px; line-height: 1.1; font-weight: 800; font-variant-numeric: tabular-nums; letter-spacing: -.02em; margin: 2px 0; }
        .tk-k .tx span { display: block; font-size: 13px; opacity: .9; font-weight: 600; }
        .tk-k .gh { position: absolute; right: 18px; top: 50%; transform: translateY(-50%); font-size: 54px; opacity: .22; }
        .tk-k.b { background: linear-gradient(135deg, #2563eb, #0b2a8f); }
        .tk-k.g { background: linear-gradient(135deg, #16b364, #086245); }
        .tk-k.o { background: linear-gradient(135deg, #fb9a1c, #e0600c); }
        .tk-k.p { background: linear-gradient(135deg, #8b5cf6, #4527a8); }
        .tk-ring { position: absolute; right: 18px; top: 50%; transform: translateY(-50%); width: 62px; height: 62px; }
        .tk-ring circle { fill: none; stroke-width: 7; } .tk-ring .tr { stroke: rgba(255,255,255,.22); } .tk-ring .pg { stroke: #fff; stroke-linecap: round; transform: rotate(-90deg); transform-origin: 50% 50%; transition: stroke-dashoffset .8s; }

        /* ---------- cards ---------- */
        .tk-c { background: #fff; border: 1px solid var(--line); border-radius: 20px; box-shadow: 0 8px 24px rgba(15,31,61,.06); overflow: hidden; display: flex; flex-direction: column; }
        .tk-ch { display: flex; align-items: center; gap: 14px; flex-wrap: wrap; padding: 18px 22px 12px; }
        .tk-ch .tt { min-width: 0; }
        .tk-ch h3 { margin: 0; font-size: 18px; font-weight: 800; display: flex; align-items: center; gap: 10px; color: #0f1f3d; line-height: 1.2; }
        .tk-ch h3 .hi { width: 34px; height: 34px; border-radius: 11px; display: inline-flex; align-items: center; justify-content: center; font-size: 15px; background: #eaf1ff; color: #2563eb; flex: none; }
        .tk-ch h3 .hi.g { background: #e7f8ee; color: #16a34a; } .tk-ch h3 .hi.o { background: #fff1de; color: #ea580c; }
        .tk-ch h3 .hi.r { background: #fee8e8; color: #dc2626; } .tk-ch h3 .hi.p { background: #f0eaff; color: #7c3aed; } .tk-ch h3 .hi.y { background: #fef3c7; color: #d97706; }
        .tk-ch p { margin: 4px 0 0 44px; color: var(--mute); font-size: 12.5px; font-weight: 600; }
        .tk-cb { padding: 4px 22px 22px; }
        .tk-va { margin-left: auto; font-weight: 800; font-size: 13.5px; color: #1d4ed8; text-decoration: none; display: inline-flex; gap: 6px; align-items: center; }
        .tk-va:hover { text-decoration: underline; }
        .tk-main { display: grid; grid-template-columns: minmax(0, 1.75fr) minmax(0, 1fr); gap: 18px; margin-bottom: 18px; }
        .tk-col { display: grid; gap: 18px; align-content: start; }
        .tk-3 { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 18px; margin-bottom: 18px; align-items: stretch; }
        .tk-2 { display: grid; grid-template-columns: minmax(0, 1.4fr) minmax(0, 1fr); gap: 18px; margin-bottom: 18px; align-items: stretch; }
        .tk-2.even { grid-template-columns: repeat(2, minmax(0, 1fr)); }

        .tk-fil { margin-left: auto; display: flex; gap: 10px; flex-wrap: wrap; align-items: center; }
        .tk-fil select, .tk-search { height: 40px; border-radius: 12px; border: 1.5px solid var(--line); background: #fff; padding: 0 12px; font-weight: 700; font-size: 14px; color: #1e293b; }
        .tk-fil select { cursor: pointer; }
        .tk-search { width: 190px; font-weight: 600; padding-left: 36px; background: #fff url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' fill='none' stroke='%2394a3b8' stroke-width='2.2' stroke-linecap='round' viewBox='0 0 24 24'%3E%3Ccircle cx='11' cy='11' r='7'/%3E%3Cpath d='m20 20-3.5-3.5'/%3E%3C/svg%3E") no-repeat 12px center; }
        .tk-fil select:focus, .tk-search:focus { outline: 0; border-color: #16a34a; box-shadow: 0 0 0 3px rgba(22,163,74,.15); }
        .tk-rf { display: inline-flex; align-items: center; gap: 8px; height: 40px; padding: 0 16px; border-radius: 12px; border: 1.5px solid #a7e3c1; background: #ecfdf3; color: #0f6b3f; font-weight: 800; font-size: 14px; cursor: pointer; transition: .15s; }
        .tk-rf:hover { background: #d7f7e4; } .tk-rf.spin i { animation: tkspin .8s linear infinite; } @keyframes tkspin { to { transform: rotate(360deg); } }

        /* ---------- mini stat cards (aligned, stacked) ---------- */
        .tk-mini { display: grid; grid-template-columns: repeat(auto-fit, minmax(138px, 1fr)); gap: 12px; padding: 6px 22px 4px; }
        .tk-m { position: relative; display: flex; flex-direction: column; gap: 2px; padding: 14px 14px 13px; border-radius: 18px; border: 1px solid transparent; min-width: 0; transition: transform .18s, box-shadow .18s; overflow: hidden; }
        .tk-m:hover { transform: translateY(-2px); box-shadow: 0 10px 20px rgba(15,31,61,.08); }
        .tk-m .mi { width: 40px; height: 40px; border-radius: 13px; display: flex; align-items: center; justify-content: center; font-size: 17px; background: #fff; box-shadow: 0 4px 10px rgba(15,31,61,.08); margin-bottom: 10px; }
        .tk-m small { display: block; font-size: 12.5px; font-weight: 800; color: #475569; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; letter-spacing: .01em; }
        .tk-m b { display: block; font-size: 30px; line-height: 1.1; font-weight: 800; font-variant-numeric: tabular-nums; letter-spacing: -.02em; color: #0f1f3d; white-space: nowrap; }
        .tk-m span { display: block; font-size: 12px; color: var(--mute); font-weight: 600; line-height: 1.35; min-height: 32px; margin-top: 2px; }
        .tk-m.r { background: linear-gradient(160deg,#fff1f1,#fde4e4); border-color: #f8d4d4; } .tk-m.r .mi { color: #dc2626; }
        .tk-m.s { background: linear-gradient(160deg,#fffaeb,#fdf0cd); border-color: #f6e3b3; } .tk-m.s .mi { color: #d97706; }
        .tk-m.u { background: linear-gradient(160deg,#f0f5ff,#e1ebff); border-color: #d4e2ff; } .tk-m.u .mi { color: #2563eb; }
        .tk-m.m { background: linear-gradient(160deg,#effcf4,#dcf5e7); border-color: #cdeedb; } .tk-m.m .mi { color: #16a34a; }

        /* ---------- pipeline bar ---------- */
        .tk-pipe { margin: 16px 22px 4px; padding: 14px 16px; border: 1px solid var(--line); border-radius: 16px; background: #fbfcfe; }
        .tk-pipe .top { display: flex; justify-content: space-between; align-items: baseline; margin-bottom: 10px; font-size: 13px; font-weight: 700; color: #334155; }
        .tk-pipe .top b { font-size: 15px; color: #0f1f3d; }
        .tk-seg { display: flex; height: 14px; border-radius: 99px; overflow: hidden; background: #e8edf3; gap: 2px; }
        .tk-seg i { display: block; height: 100%; transition: width .7s; min-width: 0; }
        .tk-seg .d { background: linear-gradient(90deg,#16a34a,#4ade80); } .tk-seg .p { background: linear-gradient(90deg,#f59e0b,#fbbf24); }
        .tk-leg { display: flex; gap: 18px; flex-wrap: wrap; margin-top: 10px; font-size: 12.5px; font-weight: 700; color: #475569; }
        .tk-leg span { display: inline-flex; align-items: center; gap: 7px; }
        .tk-leg i { width: 10px; height: 10px; border-radius: 50%; display: inline-block; }
        .tk-chart { min-height: 280px; }

        /* ---------- promo ---------- */
        .tk-promo { position: relative; overflow: hidden; border-radius: 20px; padding: 26px 26px; color: #fff; min-height: 178px; background: radial-gradient(300px 200px at 90% 100%, rgba(56,189,248,.35), transparent 70%), linear-gradient(120deg, #064e3b, #0c8a4f 60%, #12b76a); box-shadow: 0 16px 34px rgba(6,78,59,.3); }
        .tk-promo h2 { margin: 0; font-size: 26px; line-height: 1.12; font-weight: 800; max-width: 230px; color: #fff; }
        .tk-promo p { margin: 8px 0 14px; font-style: italic; opacity: .92; font-weight: 600; }
        .tk-promo a { display: inline-flex; align-items: center; gap: 8px; height: 38px; padding: 0 18px; border-radius: 99px; background: #19e08a; color: #053b27; font-weight: 800; font-size: 14px; text-decoration: none; box-shadow: 0 6px 14px rgba(0,0,0,.25); }
        .tk-promo a:hover { filter: brightness(1.06); color: #053b27; }
        .tk-promo .art { position: absolute; right: 18px; bottom: 6px; font-size: 118px; color: #fcd34d; filter: drop-shadow(0 12px 18px rgba(0,0,0,.35)); opacity: .96; transform: rotate(-6deg); }
        .tk-promo .art2 { position: absolute; right: 100px; bottom: -6px; font-size: 64px; color: #bbf7d0; opacity: .45; }

        /* ---------- subject summary (name above bar, never truncated) ---------- */
        .tk-sub { display: flex; align-items: center; gap: 14px; padding: 10px 0; border-bottom: 1px dashed #edf1f6; }
        .tk-sub:last-child { border-bottom: 0; }
        .tk-sub .si { flex: none; width: 40px; height: 40px; border-radius: 13px; display: flex; align-items: center; justify-content: center; font-size: 16px; }
        .tk-sub .bd { flex: 1; min-width: 0; }
        .tk-sub .nm { font-weight: 700; font-size: 14px; line-height: 1.25; margin-bottom: 7px; color: #1e293b; overflow: hidden; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; }
        .tk-track { height: 8px; border-radius: 99px; background: #e8edf3; overflow: hidden; }
        .tk-track i { display: block; height: 100%; border-radius: 99px; transition: width .6s; }
        .tk-sub .pc { flex: none; min-width: 46px; text-align: right; font-weight: 800; font-size: 14.5px; font-variant-numeric: tabular-nums; }

        /* ---------- empty states ---------- */
        .tk-empty { text-align: center; padding: 30px 14px 34px; color: var(--mute); margin: auto; }
        .tk-empty i { font-size: 46px; color: #d3dbe6; display: block; margin-bottom: 12px; }
        .tk-empty b { display: block; color: #1e293b; font-size: 15px; margin-bottom: 3px; }
        .tk-empty span { font-size: 12.5px; }

        /* ---------- rich list rows (papers / schools / entrants / students) ---------- */
        .tk-list { overflow: auto; max-height: 440px; padding: 0 8px 10px; scrollbar-width: thin; scrollbar-color: #cbd5e1 transparent; }
        .tk-list::-webkit-scrollbar { width: 8px; } .tk-list::-webkit-scrollbar-thumb { background: #cfd8e3; border-radius: 99px; }
        .tk-row { display: flex; align-items: center; gap: 14px; padding: 12px 14px; border-radius: 14px; transition: background .15s; }
        .tk-row:hover { background: #f5f8fd; }
        .tk-row + .tk-row { border-top: 1px solid #f1f4f8; }
        .tk-ico { flex: none; width: 42px; height: 42px; border-radius: 13px; display: flex; align-items: center; justify-content: center; font-size: 16px; }
        .tk-rm { flex: 1; min-width: 0; }
        .tk-rt { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
        .tk-rt b { font-size: 14.5px; font-weight: 800; color: #0f1f3d; line-height: 1.25; }
        .tk-rs { font-size: 12px; color: var(--mute); font-weight: 600; margin: 3px 0 8px; }
        .tk-rb { display: flex; align-items: center; gap: 12px; }
        .tk-rb .tk-track { flex: 1; } .tk-rb em { flex: none; font-style: normal; font-size: 12px; font-weight: 700; color: #475569; font-variant-numeric: tabular-nums; min-width: 74px; text-align: right; }
        .tk-rp { flex: none; text-align: right; min-width: 64px; }
        .tk-rp b { display: block; font-size: 20px; font-weight: 800; line-height: 1.1; font-variant-numeric: tabular-nums; }
        .tk-rp small { display: block; font-size: 11px; color: var(--mute); font-weight: 700; margin-top: 2px; }
        .tk-chip { display: inline-flex; align-items: center; padding: 2px 9px; border-radius: 99px; font-size: 11px; font-weight: 800; letter-spacing: .02em; }
        .tk-chip.th { background: #e8efff; color: #1d4ed8; } .tk-chip.id { background: #dcfce7; color: #166534; } .tk-chip.am { background: #fef3c7; color: #92400e; }
        .tk-rank { flex: none; width: 32px; height: 32px; border-radius: 10px; background: #f1f5f9; color: #475569; font-weight: 800; font-size: 13px; display: flex; align-items: center; justify-content: center; }
        .tk-rank.t1 { background: #fef3c7; color: #92400e; } .tk-rank.t2 { background: #e5e7eb; color: #374151; } .tk-rank.t3 { background: #ffe4d3; color: #9a3412; }
        .tk-av { position: relative; flex: none; width: 44px; height: 44px; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: #fff; font-weight: 800; font-size: 15px; letter-spacing: .02em; }
        .tk-av .st { position: absolute; right: -1px; bottom: -1px; width: 13px; height: 13px; border-radius: 50%; background: #cbd5e1; border: 2.5px solid #fff; }
        .tk-av .st.on { background: #22c55e; }
        .tk-num { flex: none; text-align: right; min-width: 56px; } .tk-num b { display: block; font-size: 20px; font-weight: 800; line-height: 1.1; font-variant-numeric: tabular-nums; } .tk-num small { font-size: 11px; font-weight: 700; color: var(--mute); }
        .tk-pill { display: inline-flex; align-items: center; padding: 4px 12px; border-radius: 99px; font-weight: 800; font-size: 12.5px; white-space: nowrap; }
        .tk-pill.g { background: #dcfce7; color: #166534; } .tk-pill.r { background: #fee2e2; color: #991b1b; } .tk-pill.a { background: #fef3c7; color: #92400e; }

        /* ---------- timeline ---------- */
        .tk-feed { overflow: auto; max-height: 392px; padding: 2px 14px 14px; scrollbar-width: thin; scrollbar-color: #cbd5e1 transparent; }
        .tk-ev { display: flex; gap: 12px; padding: 11px 8px; border-radius: 12px; align-items: flex-start; }
        .tk-ev:hover { background: #f5f8fd; }
        .tk-ev + .tk-ev { border-top: 1px solid #f1f4f8; }
        .tk-ev .ei { flex: none; width: 34px; height: 34px; border-radius: 11px; display: flex; align-items: center; justify-content: center; font-size: 13px; background: #e7f8ee; color: #16a34a; }
        .tk-ev.b .ei { background: #e8efff; color: #2563eb; } .tk-ev.r .ei { background: #fee8e8; color: #dc2626; } .tk-ev.a .ei { background: #fff1de; color: #ea580c; }
        .tk-ev .tx { flex: 1; min-width: 0; font-size: 13px; line-height: 1.4; color: #334155; word-break: break-word; } .tk-ev .tx b { font-weight: 800; color: #0f1f3d; }
        .tk-ev .tm { display: block; font-size: 11.5px; color: #94a3b8; font-weight: 700; margin-top: 2px; }

        /* ---------- performance table ---------- */
        .tk-sc { overflow: auto; max-height: 420px; padding: 0 8px 10px; }
        .tk-tb { width: 100%; border-collapse: separate; border-spacing: 0; font-size: 14px; }
        .tk-tb thead th { text-align: left; font-size: 11.5px; letter-spacing: .06em; text-transform: uppercase; color: #64748b !important; background: #f6f8fc !important; padding: 11px 16px; white-space: nowrap; font-weight: 800; border: 0 !important; position: sticky; top: 0; z-index: 1; }
        .tk-tb thead th:first-child { border-radius: 10px 0 0 10px; } .tk-tb thead th:last-child { border-radius: 0 10px 10px 0; }
        .tk-tb td { padding: 13px 16px; border-bottom: 1px solid #f1f4f8; vertical-align: middle; color: #1e293b; }
        .tk-tb tr:last-child td { border-bottom: 0; } .tk-tb tbody tr:hover td { background: #f8fbff; }
        .tk-tb .sub { color: var(--mute); font-size: 12px; }
        .tk-tb td.n { font-variant-numeric: tabular-nums; font-weight: 700; }
        .tk-avg { display: flex; align-items: center; gap: 10px; min-width: 130px; } .tk-avg .tk-track { flex: 1; } .tk-avg b { width: 38px; text-align: right; font-size: 13px; }


        /* ---------- Students Missing Marks (premium) ---------- */
        .tk-miss { border: 0; box-shadow: 0 18px 40px rgba(127, 29, 29, .14); }
        .mh { position: relative; overflow: hidden; display: flex; align-items: center; gap: 18px; flex-wrap: wrap; padding: 22px 26px; color: #fff; background: radial-gradient(420px 220px at 100% 0%, rgba(255, 255, 255, .2), transparent 70%), linear-gradient(120deg, #7f1d1d, #b42318 55%, #e5483b); }
        .mh::after { content: "\f071"; font-family: "Font Awesome 6 Free"; font-weight: 900; position: absolute; right: 190px; bottom: -34px; font-size: 130px; color: rgba(255, 255, 255, .08); transform: rotate(-12deg); pointer-events: none; }
        .mh-ic { flex: none; width: 56px; height: 56px; border-radius: 17px; background: rgba(255, 255, 255, .18); box-shadow: inset 0 0 0 1px rgba(255, 255, 255, .3); display: flex; align-items: center; justify-content: center; font-size: 24px; position: relative; }
        .mh-tx { flex: 1; min-width: 220px; position: relative; }
        .mh-tx h3 { margin: 0; font-size: 22px; font-weight: 800; color: #fff; letter-spacing: -.01em; }
        .mh-tx p { margin: 4px 0 0; font-size: 13.5px; font-weight: 500; opacity: .92; max-width: 520px; }
        .mh-stat { position: relative; display: flex; align-items: center; gap: 12px; padding: 10px 18px; border-radius: 16px; background: rgba(255, 255, 255, .16); box-shadow: inset 0 0 0 1px rgba(255, 255, 255, .28); backdrop-filter: blur(4px); }
        .mh-stat b { font-size: 34px; line-height: 1; font-weight: 800; font-variant-numeric: tabular-nums; letter-spacing: -.02em; }
        .mh-stat small { display: block; font-size: 12px; font-weight: 700; line-height: 1.25; opacity: .95; max-width: 90px; }
        .mh-search { position: relative; display: flex; align-items: center; width: 260px; max-width: 100%; margin: 0; }
        .mh-search i { position: absolute; left: 14px; color: #94a3b8; font-size: 14px; }
        .mh-search input { width: 100%; height: 46px; border: 0; border-radius: 14px; padding: 0 14px 0 38px; background: #fff; font-weight: 600; font-size: 14px; color: #0f1f3d; box-shadow: 0 8px 18px rgba(0, 0, 0, .18); outline: 0; }
        .mh-search input:focus { box-shadow: 0 0 0 4px rgba(255, 255, 255, .35), 0 8px 18px rgba(0, 0, 0, .18); }
        .mcols, .mr { display: grid; grid-template-columns: 78px minmax(210px, 1.15fr) minmax(190px, 1fr) minmax(230px, 1.2fr) 150px; gap: 18px; align-items: center; padding: 0 26px; }
        .mcols { height: 44px; background: #fdf3f2; border-bottom: 1px solid #f6dedb; font-size: 11.5px; font-weight: 800; letter-spacing: .07em; text-transform: uppercase; color: #9a4b45; }
        .mlist { max-height: 560px; overflow: auto; scrollbar-width: thin; scrollbar-color: #e5b9b4 transparent; }
        .mr { position: relative; padding-top: 14px; padding-bottom: 14px; border-top: 1px solid #f3e9e8; transition: background .15s; }
        .mr:first-child { border-top: 0; }
        .mr::before { content: ""; position: absolute; left: 0; top: 10px; bottom: 10px; width: 4px; border-radius: 0 4px 4px 0; background: transparent; transition: .15s; }
        .mr:hover { background: linear-gradient(90deg, #fff6f5, #fff); }
        .mr:hover::before { background: #e5483b; }
        .mr-n { width: 66px; height: 66px; border-radius: 20px; display: flex; flex-direction: column; align-items: center; justify-content: center; line-height: 1; box-shadow: 0 8px 18px rgba(15, 31, 61, .08); }
        .mr-n b { font-size: 26px; font-weight: 800; font-variant-numeric: tabular-nums; }
        .mr-n small { margin-top: 4px; font-size: 10px; font-weight: 800; letter-spacing: .08em; text-transform: uppercase; opacity: .85; }
        .mr-n.r { background: linear-gradient(145deg, #fee4e2, #fcc9c4); color: #b42318; } .mr-n.a { background: linear-gradient(145deg, #fff1d6, #fde2a4); color: #a15c07; }
        .rid { display: flex; align-items: center; gap: 8px; }
        .rid b { font-size: 16px; font-weight: 800; color: #0f1f3d; letter-spacing: .01em; word-break: break-all; }
        .mr-copy { flex: none; width: 28px; height: 28px; border: 0; border-radius: 9px; background: #f1f5f9; color: #64748b; cursor: pointer; font-size: 12px; transition: .15s; }
        .mr-copy:hover { background: #e2e8f0; color: #0f1f3d; } .mr-copy.ok { background: #dcfce7; color: #16a34a; }
        .mr-st { display: inline-flex; align-items: center; gap: 6px; margin-top: 7px; padding: 3px 11px; border-radius: 99px; font-size: 11.5px; font-weight: 800; }
        .mr-st.r { background: #fee2e2; color: #991b1b; } .mr-st.a { background: #fef3c7; color: #92400e; }
        .mr-sch, .mr-sub { display: flex; align-items: center; gap: 12px; min-width: 0; }
        .mr-sch .ic, .mr-sub .ic { flex: none; width: 40px; height: 40px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 15px; background: #eaf1ff; color: #2563eb; }
        .mr-sch b { display: block; font-size: 14px; font-weight: 800; color: #0f1f3d; line-height: 1.3; } .mr-sch small { display: block; margin-top: 2px; font-size: 12px; font-weight: 700; color: var(--mute); }
        .mr-sub .bd { flex: 1; min-width: 0; } .mr-sub b { display: block; font-size: 14px; font-weight: 800; color: #0f1f3d; line-height: 1.3; }
        .mr-sub .row { display: flex; align-items: center; gap: 8px; margin-top: 5px; flex-wrap: wrap; }
        .mr-pg { font-size: 12px; font-weight: 700; color: #64748b; font-variant-numeric: tabular-nums; }
        .mr-sub .tk-track { margin-top: 8px; height: 7px; }
        .mr-act { text-align: right; }
        .mr-go { display: inline-flex; align-items: center; justify-content: center; gap: 9px; height: 42px; padding: 0 18px; border-radius: 13px; background: linear-gradient(120deg, #0b7a52, #064e3b); color: #fff !important; font-weight: 800; font-size: 13.5px; text-decoration: none; white-space: nowrap; box-shadow: 0 8px 18px rgba(6, 78, 59, .28); transition: .15s; }
        .mr-go:hover { transform: translateY(-1px); filter: brightness(1.1); } .mr-go i { transition: transform .15s; } .mr-go:hover i { transform: translateX(3px); }
        .mr.sk span { display: block; height: 16px; border-radius: 8px; background: linear-gradient(90deg, #f1f4f8 25%, #e4e9f0 50%, #f1f4f8 75%); background-size: 200% 100%; animation: mrsh 1.2s infinite; }
        .mr.sk span:first-child { width: 66px; height: 66px; border-radius: 20px; }
        @keyframes mrsh { to { background-position: -200% 0; } }
        .mr-empty { text-align: center; padding: 54px 20px 58px; }
        .mr-empty .ok { width: 84px; height: 84px; margin: 0 auto 16px; border-radius: 50%; background: radial-gradient(circle at 30% 25%, #4ade80, #15803d); color: #fff; display: flex; align-items: center; justify-content: center; font-size: 38px; box-shadow: 0 0 0 10px #e3f8ec, 0 18px 30px rgba(21, 128, 61, .3); }
        .mr-empty.bad .ok { background: radial-gradient(circle at 30% 25%, #f87171, #b42318); box-shadow: 0 0 0 10px #fde8e6, 0 18px 30px rgba(180, 35, 24, .3); }
        .mr-empty b { display: block; font-size: 19px; color: #0f1f3d; margin-bottom: 4px; } .mr-empty span { color: var(--mute); font-weight: 600; font-size: 14px; }
        .mfoot { display: flex; align-items: center; justify-content: space-between; gap: 14px; flex-wrap: wrap; padding: 14px 26px; background: #fafbfd; border-top: 1px solid #eef1f6; }
        .mfoot .info { font-size: 13px; font-weight: 700; color: #64748b; display: inline-flex; align-items: center; gap: 8px; }
        .mfoot .info i { color: #e5483b; }
        .mpg { display: inline-flex; align-items: center; gap: 10px; }
        .mpg .no { padding: 7px 14px; border-radius: 99px; background: #fee9e7; color: #912018; font-size: 12.5px; font-weight: 800; white-space: nowrap; }
        .mpg button { display: inline-flex; align-items: center; gap: 8px; height: 40px; padding: 0 16px; border: 1.5px solid #e3e8ef; border-radius: 12px; background: #fff; color: #0f1f3d; font-weight: 800; font-size: 13.5px; cursor: pointer; transition: .15s; }
        .mpg button:hover:not(:disabled) { border-color: #b42318; color: #b42318; background: #fff6f5; }
        .mpg button:disabled { opacity: .4; cursor: not-allowed; }
        @media (max-width: 1180px) {
            .mcols { display: none; }
            .mr { grid-template-columns: 70px minmax(0, 1fr); grid-template-areas: "n id" "n sch" "sub sub" "act act"; gap: 10px 14px; padding: 16px 18px; }
            .mr-n { grid-area: n; align-self: start; } .mr > .mr-id { grid-area: id; } .mr > .mr-sch { grid-area: sch; } .mr > .mr-sub { grid-area: sub; } .mr > .mr-act { grid-area: act; text-align: left; }
            .mr-go { width: 100%; }
            .mh { padding: 18px; } .mh-search { width: 100%; } .mfoot { padding: 14px 18px; }
        }
        /* Subject names: Arabic first, English in brackets */
        .sn-ar { font-family: 'Amiri', 'Scheherazade New', 'Noto Naskh Arabic', 'Traditional Arabic', serif; font-weight: 700; font-size: 1.32em; color: #0a5233; line-height: 1.7; letter-spacing: 0; }
        .sn-en { font-weight: 700; font-size: .86em; color: #64748b; }
        .tk-sub .nm { -webkit-line-clamp: 3; }
        .tk-warn { display: flex; align-items: center; gap: 12px; padding: 14px 18px; border-radius: 16px; background: #fff7e6; border: 1px solid #fbd9a0; color: #7a4a05; font-weight: 600; margin-bottom: 18px; }
        .tk-warn a { color: #92400e; font-weight: 800; }
        .tk-sec { margin: 28px 2px 14px; font-size: 13px; font-weight: 800; letter-spacing: .08em; text-transform: uppercase; color: var(--mute); display: flex; align-items: center; gap: 12px; }
        .tk-sec::after { content: ""; flex: 1; height: 1px; background: var(--line); }

        @media (max-width: 1280px) { .tk-2, .tk-2.even { grid-template-columns: 1fr; } }
        @media (max-width: 1180px) { .tk-kpis { grid-template-columns: repeat(2, 1fr); } .tk-main, .tk-3 { grid-template-columns: 1fr; } }
        @media (max-width: 640px) {
            .tk-kpis { grid-template-columns: 1fr; } .tk-mini { grid-template-columns: 1fr 1fr; padding: 6px 14px 0; } .tk-pipe { margin: 14px 14px 4px; }
            .tk-top h1 { font-size: 21px; } .tk-live { margin-left: 0; } .tk-fil { margin-left: 0; width: 100%; } .tk-search { width: 100%; }
            .tk-ch { padding: 16px 16px 10px; } .tk-cb { padding: 4px 16px 18px; } .tk-rp, .tk-num { min-width: 52px; }
        }
    </style>
@endsection

@section('content')
    <div class="side-app">
        <div class="tk" id="tk" data-url="{{ $dataUrl }}">
            <div class="tk-load" id="tk-load"></div>
            @include('marking._nav', ['active' => 'tracking'])

            <div class="tk-top">
                <div>
                    <h1>Marks Entry &amp; Tracking</h1>
                    <p>Monitor &bull; Manage &bull; Excel &nbsp;&mdash;&nbsp; welcome back, {{ $firstName }}</p>
                </div>
                <div class="tk-live">
                    <label class="tk-sw"><input type="checkbox" id="f-auto" checked><i></i> Auto-refresh (30s)</label>
                    <span class="tk-upd" id="upd"><span class="tk-dot on"></span>Live</span>
                </div>
            </div>

            <div id="alerts"></div>
            <section class="tk-kpis" id="kpis"></section>

            <div class="tk-main">
                <div class="tk-c">
                    <div class="tk-ch">
                        <div class="tt"><h3><span class="hi"><i class="fa-solid fa-chart-column"></i></span> Tracking Overview</h3></div>
                        <div class="tk-fil">
                            <select id="f-year">@foreach ($years as $y)<option value="{{ $y }}" @selected($y == $payload['filters']['year'])>{{ $y }}</option>@endforeach</select>
                            <select id="f-level">
                                <option value="all" @selected($payload['filters']['level'] === 'all')>All Levels</option>
                                <option value="ID" @selected($payload['filters']['level'] === 'ID')>Idaad</option>
                                <option value="TH" @selected($payload['filters']['level'] === 'TH')>Thanawi</option>
                            </select>
                            <button class="tk-rf" type="button" id="b-refresh"><i class="fa-solid fa-rotate"></i> Refresh</button>
                        </div>
                    </div>
                    <div class="tk-mini" id="mini"></div>
                    <div class="tk-pipe" id="pipe"></div>
                    <div class="tk-ch" style="padding-top:20px">
                        <div class="tt"><h3><span class="hi g"><i class="fa-solid fa-chart-line"></i></span> Entries Activity</h3><p>Question marks entered per hour</p></div>
                        <span style="margin-left:auto;font-size:12.5px;color:var(--mute);font-weight:700"><span class="tk-dot" style="background:#2563eb"></span> Last 24 hours</span>
                    </div>
                    <div class="tk-cb"><div id="ch-hours" class="tk-chart"></div></div>
                </div>

                <div class="tk-col">
                    <div class="tk-promo">
                        <h2>Track Student Performance Easily</h2>
                        <p>Accurate. Reliable. Efficient.</p>
                        <a href="#" id="l-reports">View Reports <i class="fa-solid fa-arrow-right"></i></a>
                        <i class="fa-solid fa-book-open art2"></i><i class="fa-solid fa-graduation-cap art"></i>
                    </div>
                    <div class="tk-c">
                        <div class="tk-ch"><div class="tt"><h3><span class="hi"><i class="fa-solid fa-book-open"></i></span> Subjects / Marks Summary</h3><p>Most advanced papers first</p></div><a class="tk-va" href="#papers-sec">View all <i class="fa-solid fa-arrow-right"></i></a></div>
                        <div class="tk-cb" id="subjects"></div>
                    </div>
                </div>
            </div>

            <div class="tk-3">
                <div class="tk-c"><div class="tk-ch"><div class="tt"><h3><span class="hi y"><i class="fa-solid fa-trophy"></i></span> Top Students</h3><p>Highest overall percentage</p></div></div><div class="tk-list" id="t-top"></div></div>
                <div class="tk-c"><div class="tk-ch"><div class="tt"><h3><span class="hi r"><i class="fa-solid fa-arrow-trend-down"></i></span> Lowest Students</h3><p>Need the most attention</p></div></div><div class="tk-list" id="t-bottom"></div></div>
                <div class="tk-c"><div class="tk-ch"><div class="tt"><h3><span class="hi g"><i class="fa-solid fa-clock-rotate-left"></i></span> Latest Activity</h3><p>Entries, edits and decisions</p></div></div><div class="tk-feed" id="t-feed"></div></div>
            </div>

            <div class="tk-sec" id="papers-sec">Detailed tracking</div>

            <div class="tk-c tk-miss" style="margin-bottom:18px">
                <div class="mh">
                    <div class="mh-ic"><i class="fa-solid fa-clipboard-question"></i></div>
                    <div class="mh-tx"><h3>Students Missing Marks</h3><p>Students with at least one question not yet entered for a configured subject. Open any row to finish it in Marks Entry.</p></div>
                    <div class="mh-stat"><b id="miss-total">&ndash;</b><small>students affected</small></div>
                    <label class="mh-search"><i class="fa-solid fa-magnifying-glass"></i><input id="miss-search" type="search" placeholder="Search students&hellip;" autocomplete="off"></label>
                </div>
                <div class="mcols"><span>Missing</span><span>Registration number</span><span>School</span><span>Subject &amp; progress</span><span style="text-align:right">Action</span></div>
                <div class="mlist" id="t-missing"></div>
                <div class="mfoot">
                    <span class="info"><i class="fa-solid fa-circle-info"></i><span id="missing-page-info">Loading&hellip;</span></span>
                    <div class="mpg">
                        <button type="button" id="missing-prev" disabled><i class="fa-solid fa-chevron-left"></i> Previous</button>
                        <span class="no" id="missing-page-no">Page 1</span>
                        <button type="button" id="missing-next" disabled>Next <i class="fa-solid fa-chevron-right"></i></button>
                    </div>
                </div>
            </div>

            <div class="tk-2">
                <div class="tk-c"><div class="tk-ch"><div class="tt"><h3><span class="hi"><i class="fa-solid fa-bars-progress"></i></span> Progress by paper</h3><p>Students whose paper is fully entered</p></div></div>
                    <div class="tk-list" id="t-papers"></div></div>
                <div class="tk-c"><div class="tk-ch"><div class="tt"><h3><span class="hi o"><i class="fa-solid fa-school"></i></span> Schools</h3><p>Completion by school</p></div>
                        <div class="tk-fil"><input class="tk-search" id="f-school" type="search" placeholder="Find a school" autocomplete="off"></div></div>
                    <div class="tk-list" id="t-schools"></div></div>
            </div>

            <div class="tk-2 even">
                <div class="tk-c"><div class="tk-ch"><div class="tt"><h3><span class="hi p"><i class="fa-solid fa-users"></i></span> Marks entrants</h3><p>Who is working right now</p></div></div>
                    <div class="tk-list" id="t-markers"></div></div>
                <div class="tk-c"><div class="tk-ch"><div class="tt"><h3><span class="hi g"><i class="fa-solid fa-chart-simple"></i></span> Score distribution</h3><p>Paper marks in 10-point bands &middot; red is below the pass mark</p></div></div><div class="tk-cb"><div id="ch-dist" class="tk-chart"></div></div></div>
            </div>

            <div class="tk-c" style="margin-bottom:18px"><div class="tk-ch"><div class="tt"><h3><span class="hi o"><i class="fa-solid fa-ranking-star"></i></span> Paper performance</h3><p>Average mark and pass rate per paper (cancelled marks excluded)</p></div></div>
                <div class="tk-sc"><table class="tk-tb"><thead><tr><th>Paper</th><th>Marked</th><th>Average</th><th>Highest</th><th>Lowest</th><th>Pass rate</th></tr></thead><tbody id="t-perf"></tbody></table></div></div>
        </div>
    </div>
    <script type="application/json" id="tk-initial">@json($payload)</script>
@endsection

@section('js')
    @php
        $__paperCodes = [config('constants.options.ThanawiPapers'), config('constants.options.IdaadPapers')];
        $__subjects = \Illuminate\Support\Facades\DB::table('master_datas')->whereIn('md_master_code_id', $__paperCodes)->get(['md_id', 'md_name', 'md_description'])
            ->filter(fn ($r) => trim((string) $r->md_description) !== '');
        $subjectArById = $__subjects->pluck('md_description', 'md_id');
        $subjectArByName = $__subjects->pluck('md_description', 'md_name');
    @endphp
    <script src="{{ URL::asset('assets/js/apexcharts.js') }}"></script>
    <script>
        (function () {
            const root = document.getElementById('tk'); const URL_DATA = root.dataset.url;
            const $ = (s) => document.querySelector(s);
            const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
            const num = (n) => Number(n || 0).toLocaleString();
            const links = { setup: @json(route('marking.setup')), entry: @json(route('marks.entry')), missing: @json(route('marking.tracking.missing-marks')), reports: @json(Route::has('iteb.analytics.dashboard') ? route('iteb.analytics.dashboard') : '#') };
            $('#l-reports').href = links.reports;
            let charts = {}, timer = null, LAST = null, missingPage = 1, missingRequest = 0;
            const AR_ID = @json($subjectArById), AR_NAME = @json($subjectArByName);
            const arOf = (name, id, given) => given || (id != null && AR_ID[id]) || AR_NAME[name] || '';
            /** Subject label: Arabic first, English in brackets. Falls back to English alone when no Arabic name exists. */
            const sn = (name, id, given) => { const ar = arOf(name, id, given); return ar ? '<bdi class="sn-ar" lang="ar" dir="rtl">' + esc(ar) + '</bdi> <span class="sn-en">(' + esc(name) + ')</span>' : esc(name); };

            /* ---------- helpers ---------- */
            function countUp(el) {
                const to = parseFloat(el.dataset.to); if (isNaN(to)) return; const suf = el.dataset.suf || '', dec = (String(to).split('.')[1] || '').length;
                const t0 = performance.now(), dur = 650;
                (function step(t) { const p = Math.min(1, (t - t0) / dur), v = to * (1 - Math.pow(1 - p, 3)); el.textContent = (dec ? v.toFixed(dec) : Math.round(v).toLocaleString()) + suf; if (p < 1) requestAnimationFrame(step); })(t0);
            }
            const cu = (v, suf) => '<b data-to="' + v + '" data-suf="' + (suf || '') + '">' + v + (suf || '') + '</b>';
            const ringSvg = (p) => { const c = 2 * Math.PI * 26, off = c * (1 - Math.min(100, p) / 100); return '<svg class="tk-ring" viewBox="0 0 64 64"><circle class="tr" cx="32" cy="32" r="26"/><circle class="pg" cx="32" cy="32" r="26" stroke-dasharray="' + c.toFixed(1) + '" stroke-dashoffset="' + off.toFixed(1) + '"/></svg>'; };
            const ago = (s) => {
                if (!s) return 'no entries yet'; const t = new Date(String(s).replace(' ', 'T')); if (isNaN(t)) return String(s);
                const m = Math.floor((Date.now() - t.getTime()) / 60000); if (m < 1) return 'just now'; if (m < 60) return m + ' min ago';
                const h = Math.floor(m / 60); if (h < 24) return h + ' hr ago'; return Math.floor(h / 24) + ' d ago';
            };
            const initials = (n) => (String(n || '?').trim().split(/\s+/).slice(0, 2).map((w) => w[0]).join('') || '?').toUpperCase();
            const AV = ['linear-gradient(135deg,#2563eb,#1e3a8a)', 'linear-gradient(135deg,#16a34a,#065f46)', 'linear-gradient(135deg,#f59e0b,#c2410c)', 'linear-gradient(135deg,#8b5cf6,#5b21b6)', 'linear-gradient(135deg,#06b6d4,#0e7490)', 'linear-gradient(135deg,#ec4899,#9d174d)'];
            const track = (p, bg) => '<div class="tk-track"><i style="width:' + Math.min(100, p) + '%;background:' + (bg || 'linear-gradient(90deg,#16a34a,#4ade80)') + '"></i></div>';
            const empty = (icon, t1, t2) => '<div class="tk-empty"><i class="fa-solid ' + icon + '"></i><b>' + t1 + '</b><span>' + t2 + '</span></div>';
            const heat = (p) => p >= 75 ? 'linear-gradient(90deg,#16a34a,#4ade80)' : p >= 40 ? 'linear-gradient(90deg,#f59e0b,#fbbf24)' : 'linear-gradient(90deg,#3b82f6,#60a5fa)';

            const EV = { entry: ['fa-pen', ''], edit: ['fa-pen-to-square', 'b'], clear: ['fa-eraser', 'a'], cheat_flag: ['fa-user-slash', 'r'], cheat_revoke: ['fa-rotate-left', 'a'], setup: ['fa-sliders', 'b'], assign: ['fa-user-plus', 'b'], borderline: ['fa-scale-balanced', 'a'], borderline_rule: ['fa-scale-balanced', 'a'] };
            const pp = (f, sep) => (f.paper ? sep + sn(f.paper, f.subject_id, f.paper_ar) : '');
            const evText = (f) => {
                const who = '<b>' + esc(f.user) + '</b>', stu = f.student ? esc(f.student_name || f.student) : '';
                switch (f.action) {
                    case 'entry': return who + ' entered Q' + f.q + ' = ' + (+f.new) + ' for ' + stu + pp(f, ' &middot; ');
                    case 'edit': return who + ' changed Q' + f.q + ' ' + (+f.old) + ' &rarr; ' + (+f.new) + ' for ' + stu + pp(f, ' &middot; ');
                    case 'clear': return who + ' cleared Q' + f.q + ' for ' + stu;
                    case 'cheat_flag': return who + ' marked ' + stu + ' as cheated' + (f.note ? ' (' + esc(f.note) + ')' : '');
                    case 'cheat_revoke': return who + ' revoked the cheating case of ' + stu;
                    case 'borderline': return stu + ' lifted from ' + (+f.old) + '% to ' + (+f.new) + '%';
                    default: return who + ' &middot; ' + esc((f.action || '').replace(/_/g, ' ')) + pp(f, ' &mdash; ') + (f.note ? ' <span style="color:#64748b">(' + esc(f.note) + ')</span>' : '');
                }
            };
            const SUBJ = [['#dbeafe', '#2563eb', 'fa-square-root-variable', '#3b82f6'], ['#dcfce7', '#16a34a', 'fa-mosque', '#4ade80'], ['#ede9fe', '#7c3aed', 'fa-book-open', '#a78bfa'], ['#ffedd5', '#ea580c', 'fa-pen', '#fdba74'], ['#e5e7eb', '#475569', 'fa-table-cells-large', '#9ca3af']];
            const PI = [['#e8efff', '#2563eb'], ['#dcfce7', '#16a34a'], ['#f0eaff', '#7c3aed'], ['#fff1de', '#ea580c'], ['#fee8e8', '#dc2626'], ['#e0f7fa', '#0e7490']];

            /* ---------- schools list (searchable, survives auto-refresh) ---------- */
            function drawSchools() {
                if (!LAST) return; const t = ($('#f-school').value || '').trim().toLowerCase();
                const rows = LAST.schools.filter((s) => !t || (s.name + ' ' + s.school).toLowerCase().includes(t));
                $('#t-schools').innerHTML = rows.map((s, i) => '<div class="tk-row"><div class="tk-rank ' + (i === 0 ? 't1' : i === 1 ? 't2' : i === 2 ? 't3' : '') + '">' + (i + 1) + '</div><div class="tk-rm"><div class="tk-rt"><b title="' + esc(s.name) + '">' + esc(s.name) + '</b></div><div class="tk-rs">' + esc(s.school) + ' &middot; ' + num(s.done) + ' of ' + num(s.expected) + ' student papers</div><div class="tk-rb">' + track(s.pct, 'linear-gradient(90deg,#2563eb,#60a5fa)') + '</div></div><div class="tk-rp"><b>' + s.pct + '%</b><small>complete</small></div></div>').join('')
                    || empty('fa-school', t ? 'No school matches' : 'Nothing to show yet', t ? 'Try a different name or code.' : 'Schools appear once papers are set up.');
            }
            $('#f-school').addEventListener('input', drawSchools);

            /* ---------- students missing marks ---------- */
            const MI = [['#e8efff', '#2563eb'], ['#dcfce7', '#16a34a'], ['#f0eaff', '#7c3aed'], ['#fff1de', '#ea580c'], ['#e0f7fa', '#0e7490'], ['#fce7f3', '#be185d']];
            function missSkeleton() { let h = ''; for (let i = 0; i < 5; i++) h += '<div class="mr sk"><span></span><span></span><span></span><span></span><span></span></div>'; $('#t-missing').innerHTML = h; }
            function missState(kind, title, text) { return '<div class="mr-empty ' + (kind === 'bad' ? 'bad' : '') + '"><div class="ok"><i class="fa-solid ' + (kind === 'bad' ? 'fa-triangle-exclamation' : 'fa-check') + '"></i></div><b>' + title + '</b><span>' + text + '</span></div>'; }
            function missRow(s) {
                const total = Number(s.question_count ?? s.questions ?? s.total_questions ?? 0), miss = Number(s.missing_questions || 0);
                const entered = total ? Math.max(0, total - miss) : null, none = total ? entered === 0 : true, sev = none ? 'r' : 'a';
                const col = MI[Math.abs(Number(s.subject_id) || 0) % MI.length];
                const ar = arOf(s.subject, s.subject_id, s.subject_ar || s.name_ar);
                const q = new URLSearchParams({ year: s.year, school: s.school_number, level: s.level, subject_id: s.subject_id, student_id: s.student_id });
                const hay = (s.student_id + ' ' + s.school_name + ' ' + s.school_number + ' ' + s.subject + ' ' + ar).toLowerCase();
                return '<div class="mr" data-q="' + esc(hay) + '">' +
                    '<div class="mr-n ' + sev + '"><b>' + num(miss) + '</b><small>missing</small></div>' +
                    '<div class="mr-id"><div class="rid"><b>' + esc(s.student_id) + '</b><button class="mr-copy" type="button" data-copy="' + esc(s.student_id) + '" title="Copy registration number"><i class="fa-regular fa-copy"></i></button></div>' +
                    '<span class="mr-st ' + sev + '"><i class="fa-solid ' + (none ? 'fa-circle-xmark' : 'fa-hourglass-half') + '"></i>' + (total ? (none ? 'Not started' : 'In progress') : 'Marks missing') + '</span></div>' +
                    '<div class="mr-sch"><div class="ic"><i class="fa-solid fa-school"></i></div><div><b>' + esc(s.school_name) + '</b><small>' + esc(s.school_number) + '</small></div></div>' +
                    '<div class="mr-sub"><div class="ic" style="background:' + col[0] + ';color:' + col[1] + '"><i class="fa-solid fa-book-open"></i></div><div class="bd"><b>' + sn(s.subject, s.subject_id, ar) + '</b>' +
                    '<div class="row"><span class="tk-chip ' + (s.level === 'TH' ? 'th' : 'id') + '">' + (s.level === 'TH' ? 'Thanawi' : 'Idaad') + '</span>' + (total ? '<span class="mr-pg">' + entered + ' / ' + total + ' entered</span>' : '') + '</div>' +
                    (total ? track(Math.round(entered / total * 100), 'linear-gradient(90deg,#f59e0b,#fbbf24)') : '') + '</div></div>' +
                    '<div class="mr-act"><a class="mr-go" href="' + links.entry + '?' + q + '">Enter marks <i class="fa-solid fa-arrow-right"></i></a></div></div>';
            }
            function applyMissSearch() {
                const t = ($('#miss-search').value || '').trim().toLowerCase(); const rows = document.querySelectorAll('#t-missing .mr[data-q]'); let shown = 0;
                rows.forEach((r) => { const ok = !t || r.dataset.q.includes(t); r.style.display = ok ? '' : 'none'; if (ok) shown++; });
                const old = $('#miss-none'); if (old) old.remove();
                if (rows.length && !shown) $('#t-missing').insertAdjacentHTML('beforeend', '<div id="miss-none">' + missState('ok', 'No match on this page', 'Try another registration number, school or subject.') + '</div>');
            }
            async function loadMissing(page, quiet) {
                missingPage = page; const requestId = ++missingRequest;
                if (!quiet) missSkeleton();
                const query = new URLSearchParams({ year: $('#f-year').value, level: $('#f-level').value, page: page });
                try {
                    const response = await fetch(links.missing + '?' + query, { headers: { 'Accept': 'application/json' } });
                    const result = await response.json();
                    if (!response.ok) throw new Error(result.message || 'Unable to load students with missing marks.');
                    if (requestId !== missingRequest) return;
                    const pg = result.pagination; missingPage = pg.page;
                    $('#t-missing').innerHTML = result.data.length ? result.data.map(missRow).join('')
                        : (pg.total ? missState('ok', 'Nothing on this page', 'Go back to the previous page.') : missState('ok', 'All marks are in', 'No student is missing a question for this selection.'));
                    $('#miss-total').textContent = num(pg.affected_students ?? pg.total);
                    $('#missing-page-info').textContent = pg.total ? 'Showing ' + ((pg.page - 1) * pg.per_page + 1) + '–' + Math.min(pg.page * pg.per_page, pg.total) + ' of ' + num(pg.total) + ' student paper(s)' : 'No students missing marks';
                    $('#missing-page-no').textContent = 'Page ' + pg.page + ' / ' + Math.max(1, pg.last_page);
                    $('#missing-prev').disabled = pg.page <= 1; $('#missing-next').disabled = pg.page >= pg.last_page;
                    applyMissSearch();
                } catch (error) {
                    if (requestId !== missingRequest) return;
                    $('#t-missing').innerHTML = missState('bad', 'Could not load missing marks', esc(error.message));
                    $('#miss-total').textContent = '–'; $('#missing-page-info').textContent = 'Unable to load';
                    $('#missing-prev').disabled = true; $('#missing-next').disabled = true;
                }
            }
            $('#missing-prev').addEventListener('click', () => { if (missingPage > 1) loadMissing(missingPage - 1); });
            $('#missing-next').addEventListener('click', () => loadMissing(missingPage + 1));
            $('#miss-search').addEventListener('input', applyMissSearch);
            $('#t-missing').addEventListener('click', (e) => {
                const b = e.target.closest('.mr-copy'); if (!b) return;
                const done = () => { b.classList.add('ok'); b.innerHTML = '<i class="fa-solid fa-check"></i>'; setTimeout(() => { b.classList.remove('ok'); b.innerHTML = '<i class="fa-regular fa-copy"></i>'; }, 1300); };
                if (navigator.clipboard) navigator.clipboard.writeText(b.dataset.copy).then(done, done); else done();
            });

            /* ---------- main render ---------- */
            function render(d) {
                LAST = d; const k = d.kpis;
                $('#alerts').innerHTML = k.papers_unconfigured > 0
                    ? '<div class="tk-warn"><i class="fa-solid fa-triangle-exclamation"></i><span>' + k.papers_unconfigured + ' paper(s) have no question set-up yet and cannot receive marks. <a href="' + links.setup + '">Open paper set-up &rarr;</a></span></div>' : '';

                $('#kpis').innerHTML =
                    '<div class="tk-k b"><div class="ic"><i class="fa-solid fa-file-lines"></i></div><div class="tx"><small>Overall Student Progress</small>' + cu(k.pct, '%') + '<span>' + num(k.done) + ' of ' + num(k.expected) + ' students fully marked</span></div>' + ringSvg(k.pct) + '</div>' +
                    '<div class="tk-k g"><div class="ic"><i class="fa-solid fa-circle-check"></i></div><div class="tx"><small>Students In Progress</small>' + cu(k.partial) + '<span>Started, not all papers complete &middot; ' + num(k.pending) + ' not started</span></div><i class="fa-solid fa-user-group gh"></i></div>' +
                    '<div class="tk-k o"><div class="ic"><i class="fa-solid fa-calendar-days"></i></div><div class="tx"><small>Entries Today</small>' + cu(k.entries_today) + '<span>' + num(k.entries_hour) + ' in the last hour</span></div><i class="fa-regular fa-clock gh"></i></div>' +
                    '<div class="tk-k p"><div class="ic"><i class="fa-solid fa-chart-simple"></i></div><div class="tx"><small>Markers Online</small><b>' + k.markers_online + ' / ' + k.markers_total + '</b><span>Active in the last 10 minutes</span></div><i class="fa-solid fa-users gh"></i></div>';
                document.querySelectorAll('#kpis [data-to]').forEach(countUp);

                // four equal, stacked mini cards (no wrapped labels)
                $('#mini').innerHTML =
                    '<div class="tk-m r"><div class="mi"><i class="fa-solid fa-shield-halved"></i></div><small>Cheating Cases</small><b>' + num(k.cheated) + '</b><span>' + num(k.cheated_all) + ' cancelled in all subjects</span></div>' +
                    '<div class="tk-m s"><div class="mi"><i class="fa-solid fa-circle-plus"></i></div><small>Marks Added</small><b>' + num(k.adjusted) + '</b><span>Passed after borderline rule &middot; ' + k.rules + ' active</span></div>' +
                    '<div class="tk-m u"><div class="mi"><i class="fa-solid fa-bolt"></i></div><small>Entries per Hour</small><b>' + num(k.entries_hour) + '</b><span>' + num(k.entries_today) + ' entries so far today</span></div>' +
                    '<div class="tk-m m"><div class="mi"><i class="fa-solid fa-layer-group"></i></div><small>Papers Set Up</small><b>' + num(k.papers_configured) + '</b><span>' + (k.papers_unconfigured > 0 ? num(k.papers_unconfigured) + ' still waiting for set-up' : 'All papers are ready') + '</span></div>';

                // pipeline
                const tot = Math.max(1, k.expected), pd = k.done / tot * 100, pp = k.partial / tot * 100;
                $('#pipe').innerHTML = '<div class="top"><span>Student marking progress</span><b>' + num(k.done) + ' / ' + num(k.expected) + ' students fully marked</b></div>' +
                    '<div class="tk-seg"><i class="d" style="width:' + pd + '%"></i><i class="p" style="width:' + pp + '%"></i></div>' +
                    '<div class="tk-leg"><span><i style="background:#22c55e"></i>Fully marked students ' + num(k.done) + '</span><span><i style="background:#f59e0b"></i>In-progress students ' + num(k.partial) + '</span><span><i style="background:#cbd5e1"></i>Not started ' + num(k.pending) + '</span></div>';

                // subjects summary
                const ps = d.papers.slice().sort((a, b) => b.pct - a.pct), top = ps.slice(0, 4), rest = ps.slice(4);
                const rows = top.map((p) => ({ name: p.name, id: p.subject_id, ar: p.name_ar, pct: p.pct }));
                if (rest.length) rows.push({ name: 'Other papers (' + rest.length + ')', pct: Math.round(rest.reduce((a, p) => a + p.pct, 0) / rest.length * 10) / 10 });
                $('#subjects').innerHTML = rows.map((r, i) => { const s = SUBJ[i % SUBJ.length]; return '<div class="tk-sub"><div class="si" style="background:' + s[0] + ';color:' + s[1] + '"><i class="fa-solid ' + s[2] + '"></i></div><div class="bd"><div class="nm" title="' + esc(r.name) + '">' + sn(r.name, r.id, r.ar) + '</div>' + track(r.pct, s[3]) + '</div><div class="pc">' + r.pct + '%</div></div>'; }).join('')
                    || empty('fa-book-open', 'No papers set up yet', 'Configure papers to see progress here.');

                // students
                const stu = (r, low) => r.length ? r.map((s, i) => '<div class="tk-row"><div class="tk-rank ' + (!low && i < 3 ? 't' + (i + 1) : '') + '">' + (i + 1) + '</div><div class="tk-av" style="width:38px;height:38px;font-size:13px;background:' + AV[(i + (low ? 3 : 0)) % AV.length] + '">' + esc(initials(s.name)) + '</div><div class="tk-rm"><div class="tk-rt"><b>' + esc(s.name || '(no name)') + '</b></div><div class="tk-rs" style="margin:3px 0 0">' + esc(s.id) + '</div></div><span class="tk-pill ' + (low ? 'r' : 'g') + '">' + s.pct + '%</span></div>').join('')
                    : empty(low ? 'fa-users' : 'fa-trophy', low ? 'No data available' : 'No completed results yet', low ? 'Lowest students appear once results are processed.' : 'Top students appear once a student has every paper marked.');
                $('#t-top').innerHTML = stu(d.top, false); $('#t-bottom').innerHTML = stu(d.bottom, true);

                // feed
                $('#t-feed').innerHTML = d.feed.map((f) => { const e = EV[f.action] || ['fa-circle', '']; return '<div class="tk-ev ' + e[1] + '"><div class="ei"><i class="fa-solid ' + e[0] + '"></i></div><div class="tx">' + evText(f) + '<span class="tm">' + esc(f.at) + '</span></div></div>'; }).join('')
                    || empty('fa-clock-rotate-left', 'No activity yet', 'Entries and decisions will show up here.');

                // papers
                $('#t-papers').innerHTML = d.papers.map((p, i) => { const c = PI[i % PI.length];
                    return '<div class="tk-row"><div class="tk-ico" style="background:' + c[0] + ';color:' + c[1] + '"><i class="fa-solid fa-file-pen"></i></div><div class="tk-rm"><div class="tk-rt"><b>' + sn(p.name, p.subject_id, p.name_ar) + '</b><span class="tk-chip ' + (p.level === 'TH' ? 'th' : 'id') + '">' + esc(p.level_name) + '</span></div><div class="tk-rs">' + p.questions + ' questions &middot; ' + p.markers_assigned + ' marker' + (p.markers_assigned === 1 ? '' : 's') + ' &middot; ' + esc(ago(p.last_at)) + '</div><div class="tk-rb">' + track(p.pct, heat(p.pct)) + '<em>' + num(p.done) + ' / ' + num(p.students) + '</em></div></div><div class="tk-rp"><b>' + p.pct + '%</b><small>' + (p.partial > 0 ? num(p.partial) + ' in progress' : 'complete') + '</small></div></div>'; }).join('')
                    || empty('fa-file-circle-question', 'No papers set up for this selection', 'Use Paper set-up to add questions to a paper.');

                // entrants
                const mx = Math.max(1, ...d.markers.map((m) => m.today));
                $('#t-markers').innerHTML = d.markers.map((m, i) => '<div class="tk-row"><div class="tk-av" style="background:' + AV[i % AV.length] + '">' + esc(initials(m.name)) + '<span class="st ' + (m.online ? 'on' : '') + '"></span></div><div class="tk-rm"><div class="tk-rt"><b>' + esc(m.name) + '</b>' + (m.online ? '<span class="tk-chip id">Online</span>' : '') + '</div><div class="tk-rs">' + m.papers + ' paper' + (m.papers === 1 ? '' : 's') + ' assigned &middot; ' + (m.last_human ? 'active ' + esc(m.last_human) : 'no activity yet') + '</div><div class="tk-rb">' + track(m.today / mx * 100, 'linear-gradient(90deg,#8b5cf6,#a78bfa)') + '</div></div><div class="tk-num"><b>' + num(m.today) + '</b><small>today</small></div><div class="tk-num"><b style="color:#64748b">' + num(m.total) + '</b><small>total</small></div></div>').join('')
                    || empty('fa-user-group', 'No marks entrants yet', 'Assign users to papers in Paper set-up.');

                // performance
                $('#t-perf').innerHTML = d.performance.map((p) => '<tr><td><b>' + sn(p.name, null, p.name_ar) + '</b></td><td class="n">' + num(p.n) + '</td><td><div class="tk-avg">' + track(p.avg, heat(p.avg)) + '<b>' + p.avg + '</b></div></td><td class="n">' + p.high + '</td><td class="n">' + p.low + '</td><td><span class="tk-pill ' + (p.pass_rate >= 50 ? 'g' : 'r') + '">' + p.pass_rate + '%</span></td></tr>').join('')
                    || '<tr><td colspan="6">' + empty('fa-chart-simple', 'No marks yet', 'Averages appear after the first papers are complete.') + '</td></tr>';

                drawSchools(); draw(d);
                $('#upd').innerHTML = '<span class="tk-dot on"></span>Updated ' + new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
            }

            function draw(d) {
                if (typeof ApexCharts === 'undefined') return;
                const put = (id, opts) => { if (charts[id]) charts[id].destroy(); charts[id] = new ApexCharts(document.getElementById(id), opts); charts[id].render(); };
                const labels = d.hours.map((h) => h.label);
                put('ch-hours', { chart: { type: 'area', height: 280, toolbar: { show: false }, fontFamily: 'inherit', animations: { speed: 600 } }, series: [{ name: 'Entries', data: d.hours.map((h) => h.n) }],
                    xaxis: { categories: labels, labels: { rotate: 0, style: { colors: '#64748b', fontWeight: 600 }, formatter: (v) => (labels.indexOf(v) % 3 === 0 ? v : '') }, axisBorder: { show: false }, axisTicks: { show: false }, tooltip: { enabled: false } },
                    yaxis: { min: 0, forceNiceScale: true, labels: { style: { colors: '#64748b', fontWeight: 600 }, formatter: (v) => Math.round(v) } },
                    stroke: { curve: 'smooth', width: 3 }, colors: ['#2563eb'], markers: { size: 0, hover: { size: 6 } }, dataLabels: { enabled: false },
                    fill: { type: 'gradient', gradient: { opacityFrom: .38, opacityTo: .02 } }, grid: { borderColor: '#eef1f6', strokeDashArray: 4 }, tooltip: { theme: 'light', x: { formatter: (v, o) => labels[o.dataPointIndex] + ':00' } } });
                const bandColors = d.distribution.map((_, i) => (i < 5 ? '#f87171' : '#22c55e'));
                put('ch-dist', { chart: { type: 'bar', height: 280, toolbar: { show: false }, fontFamily: 'inherit' }, series: [{ name: 'Papers', data: d.distribution }],
                    xaxis: { categories: ['0-9', '10-19', '20-29', '30-39', '40-49', '50-59', '60-69', '70-79', '80-89', '90-100'], labels: { style: { colors: '#64748b', fontWeight: 600 } }, axisBorder: { show: false }, axisTicks: { show: false } },
                    yaxis: { min: 0, forceNiceScale: true, labels: { style: { colors: '#64748b', fontWeight: 600 }, formatter: (v) => Math.round(v) } },
                    colors: bandColors, plotOptions: { bar: { borderRadius: 7, columnWidth: '58%', distributed: true } }, legend: { show: false }, dataLabels: { enabled: false }, grid: { borderColor: '#eef1f6', strokeDashArray: 4 } });
            }

            function start() { render(JSON.parse(document.getElementById('tk-initial').textContent)); loadMissing(1); }
            if (typeof ApexCharts === 'undefined') { const s = document.createElement('script'); s.src = 'https://cdn.jsdelivr.net/npm/apexcharts@3.49.1'; s.onload = start; s.onerror = start; document.head.appendChild(s); } else { start(); }

            async function refresh(fresh) {
                const bar = $('#tk-load'), btn = $('#b-refresh'); bar.style.width = '35%'; btn.classList.add('spin');
                const qs = new URLSearchParams({ year: $('#f-year').value, level: $('#f-level').value }); if (fresh) qs.set('fresh', 1);
                try {
                    const r = await fetch(URL_DATA + '?' + qs, { headers: { 'Accept': 'application/json' } });
                    if (!r.ok) throw new Error('failed'); render(await r.json()); loadMissing(missingPage, true);
                } catch (e) { $('#upd').innerHTML = '<span class="tk-dot"></span>Could not refresh'; }
                bar.style.width = '100%'; setTimeout(() => bar.style.width = '0', 500); btn.classList.remove('spin');
            }
            $('#f-year').onchange = $('#f-level').onchange = () => { history.replaceState(null, '', '?year=' + $('#f-year').value + '&level=' + $('#f-level').value); loadMissing(1); refresh(); };
            $('#b-refresh').onclick = () => refresh(true);
            function schedule() { clearInterval(timer); if ($('#f-auto').checked) timer = setInterval(() => { if (!document.hidden) refresh(); }, 30000); }
            $('#f-auto').onchange = schedule; schedule();
        })();
    </script>
@endsection