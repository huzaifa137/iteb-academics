@extends('layouts-side-bar.master')

@section('css')
    @include('marking._styles')
    <style>
        .sx, .su-modal { --sx-g1:#0b3d25; --sx-g2:#14683d; --sx-g3:#1f8a52; --sx-mint:#e8f6ee; --sx-ink:#14231b; --sx-mute:#5f6f66; --sx-line:#e3ece6; --sx-gold1:#e8b64c; --sx-gold2:#f6d684; }
        .sx *, .su-modal * { box-sizing: border-box; }
        .sx-nav-wrap { margin-bottom: 14px; }

        /* ---------- hero ---------- */
        /* overflow:hidden removed and z-index added so the dropdown popup is not clipped and sits above the KPI cards */
        .sx-hero { position: relative; z-index: 50; border-radius: 20px; padding: 22px 26px; display: flex; align-items: center; justify-content: space-between; gap: 20px; flex-wrap: wrap; color: #fff;
            background:
                url("data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 640 160' preserveAspectRatio='xMaxYMax slice'><g fill='white' fill-opacity='.13'><rect x='40' y='30' width='9' height='130'/><path d='M36 30 L44.5 8 L53 30 Z'/><rect x='34' y='60' width='21' height='5'/><path d='M120 160 V104 Q120 58 188 58 Q256 58 256 104 V160 Z'/><rect x='186' y='34' width='3' height='26'/><circle cx='187.5' cy='32' r='4'/><path d='M270 160 V120 Q270 92 310 92 Q350 92 350 120 V160 Z'/><rect x='420' y='50' width='9' height='110'/><path d='M416 50 L424.5 28 L433 50 Z'/><rect x='414' y='80' width='21' height='5'/><path d='M470 160 V112 Q470 70 535 70 Q600 70 600 112 V160 Z'/><rect x='533' y='46' width='3' height='24'/><circle cx='534.5' cy='44' r='4'/></g></svg>") right bottom / auto 100% no-repeat,
                radial-gradient(900px 260px at 85% -20%, rgba(246,214,132,.22), transparent 60%),
                linear-gradient(100deg, var(--sx-g1) 0%, var(--sx-g2) 62%, #1c7a4a 100%);
            box-shadow: 0 18px 40px rgba(11,61,37,.28); }
        .sx-hero-l { display: flex; align-items: center; gap: 18px; min-width: 0; }
        .sx-emblem { flex: none; width: 74px; height: 74px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 30px; color: var(--sx-gold2);
            background: rgba(255,255,255,.08); border: 2.5px solid var(--sx-gold1); box-shadow: 0 0 0 6px rgba(232,182,76,.14), inset 0 0 18px rgba(0,0,0,.25); }
        .sx-hero h1 { margin: 0; font-size: 28px; line-height: 1.15; font-weight: 800; letter-spacing: -.01em; color: #fff; }
        .sx-hero p { margin: 6px 0 0; font-size: 14.5px; color: rgba(255,255,255,.86); }
        .sx-hero-r { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; position: relative; z-index: 1; }
        .sx-sel { position: relative; display: flex; align-items: center; gap: 10px; background: rgba(255,255,255,.96); color: var(--sx-ink); border-radius: 14px; padding: 0 14px; height: 50px; min-width: 160px; box-shadow: 0 6px 16px rgba(0,0,0,.18); }
        .sx-sel > i { color: var(--sx-g2); font-size: 16px; }
        .sx-sel .cb { flex: 1; min-width: 0; }
        .sx-sel .cb-pop { width: max(100%, 200px); }
        .sx-gold { display: inline-flex; align-items: center; gap: 12px; height: 50px; padding: 0 18px; border: 0; border-radius: 14px; cursor: pointer; font-weight: 800; font-size: 13.5px; line-height: 1.15; text-align: left; color: #4a3200;
            background: linear-gradient(135deg, var(--sx-gold2), var(--sx-gold1)); box-shadow: 0 8px 18px rgba(0,0,0,.22), inset 0 1px 0 rgba(255,255,255,.5); transition: .15s; }
        .sx-gold:hover { transform: translateY(-1px); filter: brightness(1.04); }
        .sx-gold i { font-size: 20px; }

        /* ---------- compact searchable dropdown (same as malpractice page) ---------- */
        .cb-src { display: none !important; }
        .cb { position: relative; scroll-margin-top: 96px; }
        .cb-in { width: 100%; height: 36px; border: 0; border-bottom: 2px solid #dfe8e3; border-radius: 0; background: transparent; padding: 0 24px 0 0; font-weight: 700; font-size: 15px; color: #0f1f3d; text-overflow: ellipsis; cursor: pointer; transition: border-color .15s; }
        .cb-in:focus { outline: 0; border-bottom-color: var(--sx-g3); cursor: text; }
        .cb-in[readonly]:focus { cursor: pointer; }
        .cb-in:disabled { color: #9aa8a0; border-bottom-style: dashed; cursor: not-allowed; background: transparent; }
        .cb-in::placeholder { color: #6f7f76; font-weight: 700; opacity: 1; }
        .cb-ar { position: absolute; right: 2px; top: 50%; transform: translateY(-50%); pointer-events: none; color: #7b8a82; font-size: 12px; transition: transform .2s; }
        .cb.open .cb-ar { transform: translateY(-50%) rotate(180deg); }
        .cb-pop { display: none; position: absolute; left: 0; top: calc(100% + 8px); max-width: min(400px, calc(100vw - 28px)); max-height: 280px; overflow-y: auto; background: #fff; border: 1px solid #cfe0d5; border-radius: 14px; box-shadow: 0 18px 40px rgba(15,31,61,.24); padding: 6px; z-index: 90; overscroll-behavior: contain; -webkit-overflow-scrolling: touch; }
        .cb.open .cb-pop { display: block; }
        .cb.up .cb-pop { top: auto; bottom: calc(100% + 8px); }
        .cb.r .cb-pop { left: auto; right: 0; }
        .cb-opt { display: flex; align-items: center; gap: 10px; padding: 10px 12px; border-radius: 10px; font-size: 14px; font-weight: 600; cursor: pointer; line-height: 1.3; color: #0f1f3d; }
        .cb-opt.hi, .cb-opt:hover { background: #e8f6ee; }
        .cb-opt.sel { color: var(--sx-g1); font-weight: 800; }
        .cb-opt i { margin-left: auto; color: #16a34a; font-size: 12px; flex: none; }
        .cb-opt span { min-width: 0; overflow-wrap: anywhere; }
        .cb-none { padding: 16px 10px; text-align: center; color: var(--sx-mute); font-size: 13px; }
        .cb-cnt { padding: 3px 12px 6px; font-size: 11px; font-weight: 800; letter-spacing: .05em; text-transform: uppercase; color: #7b8a82; }
        @media (max-width: 640px) { .cb-pop { width: 100%; max-width: none; } }

        /* ---------- KPI cards ---------- */
        .sx-kpis { display: grid; grid-template-columns: repeat(4, 1fr); gap: 14px; margin: 16px 0; }
        .sx-kpi { position: relative; overflow: hidden; display: flex; align-items: center; gap: 16px; padding: 16px 18px; border-radius: 18px; border: 1px solid var(--sx-line); box-shadow: 0 6px 18px rgba(16,24,40,.06); background: #fff; }
        .sx-kpi::after { content: ""; position: absolute; right: -30px; bottom: -40px; width: 190px; height: 110px; border-radius: 50%; opacity: .55; filter: blur(2px); }
        .sx-kpi .ic { flex: none; width: 58px; height: 58px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 24px; color: #fff; z-index: 1; box-shadow: 0 8px 16px rgba(0,0,0,.18), inset 0 0 0 3px rgba(255,255,255,.25); }
        .sx-kpi b { display: block; font-size: 32px; line-height: 1; font-weight: 800; color: var(--sx-ink); font-variant-numeric: tabular-nums; z-index: 1; position: relative; }
        .sx-kpi span { display: block; margin-top: 4px; font-weight: 700; color: #33443a; font-size: 14px; position: relative; z-index: 1; }
        .sx-kpi.b { background: linear-gradient(135deg, #f3f7ff, #e6eeff); } .sx-kpi.b .ic { background: linear-gradient(135deg, #2563eb, #1741b8); } .sx-kpi.b::after { background: #bcd0ff; }
        .sx-kpi.g { background: linear-gradient(135deg, #f1fbf5, #e0f5e8); } .sx-kpi.g .ic { background: linear-gradient(135deg, #22a45d, #14783f); } .sx-kpi.g::after { background: #b6e6c9; }
        .sx-kpi.a { background: linear-gradient(135deg, #fff9ee, #fdeccd); } .sx-kpi.a .ic { background: linear-gradient(135deg, #f5a524, #c77a08); } .sx-kpi.a::after { background: #f9d99b; }
        .sx-kpi.p { background: linear-gradient(135deg, #f7f4ff, #ebe5ff); } .sx-kpi.p .ic { background: linear-gradient(135deg, #7c5ce6, #5436c4); } .sx-kpi.p::after { background: #d3c7fb; }

        /* ---------- toolbar ---------- */
        .sx-tools { display: flex; gap: 12px; align-items: center; flex-wrap: wrap; margin-bottom: 14px; }
        .sx-search { flex: 1 1 280px; position: relative; }
        .sx-search i { position: absolute; left: 16px; top: 50%; transform: translateY(-50%); color: var(--sx-g2); }
        .sx-search input { width: 100%; height: 50px; border-radius: 14px; border: 1.5px solid var(--sx-line); background: #fff; padding: 0 16px 0 44px; font-size: 15px; box-shadow: 0 3px 10px rgba(16,24,40,.04); }
        .sx-search input:focus { outline: 0; border-color: var(--sx-g3); box-shadow: 0 0 0 4px rgba(31,138,82,.14); }
        .sx-chips { display: flex; gap: 8px; flex-wrap: wrap; padding: 6px; border-radius: 16px; background: #fff; border: 1px solid var(--sx-line); box-shadow: 0 3px 10px rgba(16,24,40,.04); }
        .sx-chip { display: inline-flex; align-items: center; gap: 7px; height: 38px; padding: 0 14px; border-radius: 12px; border: 0; background: #f2f5f3; color: #2c3d33; font-weight: 700; font-size: 13.5px; cursor: pointer; transition: .15s; }
        .sx-chip:hover { background: #e6efe9; }
        .sx-chip.on { background: linear-gradient(135deg, var(--sx-g2), var(--sx-g1)); color: #fff; box-shadow: 0 6px 14px rgba(11,61,37,.28); }
        .sx-chip .n { font-size: 11.5px; padding: 1px 7px; border-radius: 99px; background: rgba(0,0,0,.08); }
        .sx-chip.on .n { background: rgba(255,255,255,.2); }
        .sx-bulk { position: relative; }
        .sx-bulk > button { display: inline-flex; align-items: center; gap: 9px; height: 50px; padding: 0 18px; border-radius: 14px; border: 1.5px solid #bfdcca; background: #fff; color: var(--sx-g2); font-weight: 800; font-size: 14.5px; cursor: pointer; box-shadow: 0 3px 10px rgba(16,24,40,.04); }
        .sx-bulk > button:hover { background: var(--sx-mint); }
        .sx-menu { position: absolute; left: 0; top: 56px; width: 310px; background: #fff; border: 1px solid var(--sx-line); border-radius: 16px; box-shadow: 0 20px 44px rgba(16,24,40,.18); padding: 8px; display: none; z-index: 40; }
        .sx-menu.on { display: block; }
        .sx-menu.r { left: auto; right: 0; }
        .sx-menu button { display: flex; gap: 12px; align-items: flex-start; width: 100%; text-align: left; border: 0; background: transparent; padding: 11px 12px; border-radius: 12px; cursor: pointer; color: var(--sx-ink); font-weight: 700; font-size: 14px; }
        .sx-menu button:hover { background: var(--sx-mint); }
        .sx-menu button i { width: 20px; text-align: center; margin-top: 2px; color: var(--sx-g2); }
        .sx-menu small { display: block; font-weight: 500; color: var(--sx-mute); font-size: 12px; margin-top: 2px; }

        /* ---------- paper accordion ---------- */
        .sx-paper { border-radius: 18px; background: #fff; border: 1px solid var(--sx-line); box-shadow: 0 5px 16px rgba(16,24,40,.05); margin-bottom: 12px; overflow: hidden; transition: box-shadow .2s; }
        .sx-paper.open { box-shadow: 0 14px 34px rgba(11,61,37,.16); border-color: #bcd9c8; }
        .sx-ph { display: flex; align-items: center; gap: 14px; padding: 14px 20px; cursor: pointer; user-select: none; transition: background .2s; }
        .sx-ph:hover { background: #f6faf7; }
        .sx-paper.open .sx-ph { background: linear-gradient(100deg, var(--sx-g1), var(--sx-g2)); color: #fff; }
        .sx-ph .bk { flex: none; font-size: 26px; color: var(--sx-g2); width: 38px; text-align: center; }
        .sx-paper.open .sx-ph .bk { color: #fff; }
        .sx-ph .tt { flex: 1; min-width: 0; }
        .sx-ph .tt h3 { margin: 0; font-size: 18px; font-weight: 800; display: flex; gap: 8px; align-items: baseline; flex-wrap: wrap; color: inherit; }
        .sx-ph .tt h3 .ar { direction: rtl; unicode-bidi: isolate; }
        .sx-ph .tt small { display: block; margin-top: 2px; font-size: 13px; opacity: .78; font-weight: 600; }
        .sx-pill { display: inline-flex; align-items: center; gap: 7px; height: 32px; padding: 0 14px; border-radius: 99px; font-weight: 800; font-size: 13px; white-space: nowrap; }
        .sx-pill.ok { background: #d9f3e3; color: #11693b; } .sx-pill.no { background: #fdebc8; color: #94590a; } .sx-pill.un { background: #e4e9ff; color: #3a47a8; }
        .sx-paper.open .sx-pill.ok { background: #fff; color: #11693b; } .sx-paper.open .sx-pill.no { background: #ffe7b0; } .sx-paper.open .sx-pill.un { background: #fff; color: #3a47a8; }
        .sx-div { width: 1px; height: 28px; background: currentColor; opacity: .18; }
        .sx-ent { display: inline-flex; align-items: center; gap: 8px; font-weight: 800; font-size: 13.5px; border: 0; background: transparent; color: inherit; cursor: pointer; padding: 6px 8px; border-radius: 10px; }
        .sx-ent:hover { background: rgba(127,127,127,.14); }
        .sx-chev { flex: none; font-size: 16px; transition: transform .25s; opacity: .8; }
        .sx-paper.open .sx-chev { transform: rotate(180deg); }

        .sx-body { padding: 18px 20px 20px; background: linear-gradient(#fff, #fbfdfc); }
        .sx-fields { display: flex; gap: 16px; flex-wrap: wrap; align-items: flex-end; }
        .sx-field { flex: 1 1 260px; max-width: 360px; background: #fff; border: 1px solid var(--sx-line); border-radius: 14px; padding: 10px 12px 12px; box-shadow: 0 3px 10px rgba(16,24,40,.04); }
        .sx-field label { display: flex; align-items: center; gap: 9px; font-weight: 800; font-size: 13.5px; color: #223329; margin-bottom: 8px; }
        .sx-field label i { color: var(--sx-g2); } .sx-field label i.star { color: #e3a008; }
        .sx-field select { width: 100%; height: 46px; border: 1.5px solid #d4e0d8; border-radius: 12px; background: #fff; padding: 0 12px; font-weight: 800; font-size: 16px; color: var(--sx-ink); cursor: pointer; }
        .sx-field select:focus { outline: 0; border-color: var(--sx-g3); box-shadow: 0 0 0 4px rgba(31,138,82,.14); }
        .sx-field input { width: 100%; height: 46px; border: 1.5px solid #d4e0d8; border-radius: 12px; background: #fff; padding: 0 12px; font-weight: 800; font-size: 16px; color: var(--sx-ink); }
        .sx-field input:focus { outline: 0; border-color: var(--sx-g3); box-shadow: 0 0 0 4px rgba(31,138,82,.14); }
        .sx-even { margin-left: auto; display: inline-flex; align-items: center; gap: 10px; height: 50px; padding: 0 20px; border-radius: 14px; border: 1.5px solid #b8dcc7; background: var(--sx-mint); color: #11693b; font-weight: 800; font-size: 14.5px; cursor: pointer; transition: .15s; }
        .sx-even:hover { background: #d7f0e2; transform: translateY(-1px); }
        .sx-alloc-t { display: flex; align-items: center; gap: 10px; margin: 20px 0 12px; font-weight: 800; font-size: 16px; color: var(--sx-ink); }
        .sx-alloc-t i { color: var(--sx-g2); }
        .sx-sections { display: grid; gap: 12px; }
        .sx-section { padding: 14px; border: 1px solid #dbe6df; border-radius: 16px; background: #f9fcfa; }
        .sx-section-title { display: flex; align-items: center; justify-content: space-between; gap: 10px; margin-bottom: 12px; color: var(--sx-ink); }
        .sx-section .sx-fields { align-items: stretch; }
        .sx-section .sx-field { flex-basis: 180px; }
        .sx-muted { display: block; margin-top: 10px; color: var(--sx-mute); font-weight: 700; }
        .sx-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(104px, 1fr)); gap: 12px; }
        .sx-q { border: 1.5px solid #dbe6df; border-radius: 14px; background: #fff; overflow: hidden; transition: .15s; }
        .sx-q:focus-within { border-color: var(--sx-g3); box-shadow: 0 0 0 4px rgba(31,138,82,.14); transform: translateY(-1px); }
        .sx-q span { display: block; text-align: center; padding: 7px 0 6px; font-size: 13px; font-weight: 800; color: #3b4d42; background: #f1f6f3; border-bottom: 1px solid #e3ece6; }
        .sx-q input { width: 100%; border: 0; outline: 0; text-align: center; height: 54px; font-size: 24px; font-weight: 800; color: var(--sx-ink); background: transparent; font-variant-numeric: tabular-nums; -moz-appearance: textfield; }
        .sx-q input::-webkit-outer-spin-button, .sx-q input::-webkit-inner-spin-button { -webkit-appearance: none; margin: 0; }
        .sx-foot { display: flex; align-items: center; gap: 14px; flex-wrap: wrap; margin-top: 18px; padding: 12px 14px; border-radius: 16px; border: 1px solid #c9e6d4; background: linear-gradient(100deg, #e9f8ef, #f4fbf7); }
        .sx-foot.bad { border-color: #f1c3be; background: linear-gradient(100deg, #fdeeed, #fff6f5); }
        .sx-foot .ck { flex: none; width: 40px; height: 40px; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: #fff; background: #1f9d5a; font-size: 17px; }
        .sx-foot.bad .ck { background: #d92d20; }
        .sx-foot .tot { font-size: 19px; font-weight: 800; color: #11693b; white-space: nowrap; }
        .sx-foot.bad .tot { color: #b42318; }
        .sx-foot .msg { flex: 1 1 200px; font-size: 13.5px; color: #3b5446; font-weight: 600; }
        .sx-foot.bad .msg { color: #8a2a22; }
        .sx-btn { display: inline-flex; align-items: center; gap: 9px; height: 44px; padding: 0 18px; border-radius: 12px; border: 1.5px solid #cfe0d5; background: #fff; color: #1b3a29; font-weight: 800; font-size: 14px; cursor: pointer; transition: .15s; }
        .sx-btn:hover { border-color: var(--sx-g3); color: var(--sx-g2); transform: translateY(-1px); }
        .sx-btn.pri { background: linear-gradient(135deg, var(--sx-g3), var(--sx-g1)); color: #fff; border-color: transparent; box-shadow: 0 8px 18px rgba(11,61,37,.28); }
        .sx-btn.pri:hover { color: #fff; filter: brightness(1.08); }
        .sx-btn:disabled { opacity: .55; cursor: not-allowed; transform: none; }
        .sx-empty { text-align: center; padding: 50px 16px; color: var(--sx-mute); background: #fff; border: 1px dashed #cddbd2; border-radius: 18px; }
        .sx-empty i { display: block; font-size: 36px; color: #b9c9bf; margin-bottom: 10px; }

        /* ---------- sticky bar ---------- */
        .sx-bar { position: sticky; bottom: 10px; z-index: 30; display: flex; align-items: center; gap: 12px; flex-wrap: wrap; margin-top: 16px; padding: 12px 14px; border-radius: 18px; background: rgba(255,255,255,.94); backdrop-filter: blur(8px); border: 1px solid var(--sx-line); box-shadow: 0 16px 40px rgba(16,24,40,.16); }
        .sx-bar .info { flex: 1 1 260px; display: flex; align-items: center; gap: 12px; padding: 11px 14px; border-radius: 12px; background: #e8f0fe; color: #1e3a8a; font-size: 14px; font-weight: 600; }
        .sx-bar .info i { color: #2563eb; font-size: 18px; }
        .sx-bar .info.dirty { background: #fff4de; color: #7a4a05; } .sx-bar .info.dirty i { color: #d98a0b; }

        /* ---------- entrants modal ---------- */
        .su-modal { position: fixed; inset: 0; background: rgba(8,28,18,.55); backdrop-filter: blur(3px); display: none; align-items: center; justify-content: center; z-index: 9990; padding: 16px; }
        .su-modal.on { display: flex; }
        .su-box { background: #fff; border-radius: 22px; width: 480px; max-width: 100%; max-height: 88vh; display: flex; flex-direction: column; overflow: hidden; box-shadow: 0 30px 70px rgba(0,0,0,.35); }
        .su-box .hd { padding: 18px 20px; display: flex; align-items: center; gap: 12px; color: #fff; background: linear-gradient(100deg, var(--sx-g1), var(--sx-g2)); }
        .su-box .hd b { flex: 1; font-size: 16px; }
        .su-box .hd button { border: 0; background: rgba(255,255,255,.16); color: #fff; width: 34px; height: 34px; border-radius: 10px; cursor: pointer; }
        .su-box .bd { padding: 16px 20px 6px; overflow: auto; flex: 1; }
        .su-box .bd input.s { width: 100%; height: 46px; border: 1.5px solid #d4e0d8; border-radius: 12px; padding: 0 14px; font-size: 15px; margin-bottom: 8px; }
        .su-box .bd input.s:focus { outline: 0; border-color: var(--sx-g3); box-shadow: 0 0 0 4px rgba(31,138,82,.14); }
        .su-hint { margin: 4px 0 10px; color: var(--sx-mute); font-size: 13px; line-height: 1.5; }
        .su-user { display: flex; align-items: center; gap: 12px; padding: 10px 8px; border-radius: 12px; cursor: pointer; font-size: 14.5px; font-weight: 600; }
        .su-user:hover { background: var(--sx-mint); }
        .su-user input { width: 19px; height: 19px; accent-color: var(--sx-g2); }
        .su-user .av { width: 34px; height: 34px; border-radius: 50%; background: linear-gradient(135deg, var(--sx-g3), var(--sx-g1)); color: #fff; display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 13px; }
        .su-ft { display: flex; align-items: center; gap: 12px; padding: 14px 20px; border-top: 1px solid var(--sx-line); }
        .su-ft .c { flex: 1; color: var(--sx-mute); font-weight: 700; font-size: 13.5px; }

        @media (max-width: 1100px) { .sx-kpis { grid-template-columns: repeat(2, 1fr); } }
        @media (max-width: 720px) {
            .sx-hero { padding: 18px; } .sx-hero h1 { font-size: 22px; } .sx-emblem { width: 56px; height: 56px; font-size: 22px; }
            .sx-kpis { grid-template-columns: 1fr 1fr; gap: 10px; } .sx-kpi { padding: 12px; gap: 10px; } .sx-kpi .ic { width: 44px; height: 44px; font-size: 18px; } .sx-kpi b { font-size: 24px; }
            .sx-ph { padding: 12px; gap: 10px; flex-wrap: wrap; } .sx-ph .tt { flex-basis: calc(100% - 100px); } .sx-div { display: none; }
            .sx-even { margin-left: 0; width: 100%; justify-content: center; } .sx-field { max-width: none; }
            .sx-grid { grid-template-columns: repeat(auto-fill, minmax(84px, 1fr)); gap: 9px; }
            .sx-foot .btns { width: 100%; display: flex; gap: 8px; } .sx-foot .btns .sx-btn { flex: 1; justify-content: center; }
            .sx-bar .btns { width: 100%; display: flex; gap: 8px; } .sx-bar .btns .sx-btn { flex: 1; justify-content: center; }
        }
    </style>
@endsection

@section('content')
    <div class="side-app">
        <div class="mk-wrap sx">
            <div class="sx-nav-wrap">@include('marking._nav', ['active' => 'setup'])</div>

            <section class="sx-hero">
                <div class="sx-hero-l">
                    <div class="sx-emblem"><i class="fa-solid fa-file-circle-check"></i></div>
                    <div>
                        <h1>Examination Paper Configuration</h1>
                        <p>Configure available questions, required answers, sections and maximum marks.</p>
                    </div>
                </div>
                <div class="sx-hero-r">
                    <div class="sx-sel"><i class="fa-regular fa-calendar"></i>
                        <div class="cb" data-for="f-year"><input class="cb-in" id="in-year" autocomplete="off" aria-label="Select year"><i class="fa-solid fa-chevron-down cb-ar"></i><div class="cb-pop"></div></div>
                        <select id="f-year" class="cb-src">
                            @foreach ($years as $y)<option value="{{ $y }}" @selected($y == $year)>{{ $y }}</option>@endforeach
                        </select></div>
                    <div class="sx-sel"><i class="fa-solid fa-layer-group"></i>
                        <div class="cb" data-for="f-level"><input class="cb-in" id="in-level" autocomplete="off" aria-label="Select level"><i class="fa-solid fa-chevron-down cb-ar"></i><div class="cb-pop"></div></div>
                        <select id="f-level" class="cb-src">
                            <option value="TH" @selected($level === 'TH')>Thanawi</option>
                            <option value="ID" @selected($level === 'ID')>Idaad</option>
                        </select></div>
                    <button class="sx-gold" id="b-copy" type="button"><i class="fa-regular fa-copy"></i><span>Copy Layout<br>from Another Year</span></button>
                </div>
            </section>

            <section class="sx-kpis">
                <div class="sx-kpi b"><div class="ic"><i class="fa-solid fa-book-open"></i></div><div><b id="k-total">0</b><span>Total Subjects</span></div></div>
                <div class="sx-kpi g"><div class="ic"><i class="fa-solid fa-check"></i></div><div><b id="k-conf">0</b><span>Configured Papers</span></div></div>
                <div class="sx-kpi a"><div class="ic"><i class="fa-solid fa-exclamation"></i></div><div><b id="k-pend">0</b><span>Pending Setup</span></div></div>
                <div class="sx-kpi p"><div class="ic"><i class="fa-solid fa-users"></i></div><div><b id="k-ent">0</b><span>Marks Entrants</span></div></div>
            </section>

            <section class="sx-tools">
                <div class="sx-search"><i class="fa-solid fa-magnifying-glass"></i><input id="f-search" type="search" placeholder="Search subjects by name, code…" autocomplete="off"></div>
                <div class="sx-chips" id="chips">
                    <button type="button" class="sx-chip on" data-f="all"><i class="fa-solid fa-list"></i> All Subjects <span class="n" id="c-all">0</span></button>
                    <button type="button" class="sx-chip" data-f="conf"><i class="fa-solid fa-check"></i> Configured <span class="n" id="c-conf">0</span></button>
                    <button type="button" class="sx-chip" data-f="need"><i class="fa-solid fa-triangle-exclamation"></i> Needs Setup <span class="n" id="c-need">0</span></button>
                    <button type="button" class="sx-chip" data-f="noent"><i class="fa-solid fa-user-slash"></i> No Marks Entrant <span class="n" id="c-noent">0</span></button>
                </div>
                <div class="sx-bulk">
                    <button type="button" id="b-bulk"><i class="fa-solid fa-gear"></i> Bulk Actions <i class="fa-solid fa-chevron-down" style="font-size:12px"></i></button>
                    <div class="sx-menu" id="bulk-menu">
                        <button type="button" data-a="applyall"><i class="fa-solid fa-clone"></i><span>Apply open paper to all subjects<small>Uses the layout of the paper you have expanded.</small></span></button>
                        <button type="button" data-a="fillpending"><i class="fa-solid fa-wand-magic-sparkles"></i><span>Prepare all pending papers<small>Fills every “Needs Setup” paper with an even split, ready to save.</small></span></button>
                        <button type="button" data-a="expand"><i class="fa-solid fa-angles-down"></i><span>Expand all</span></button>
                        <button type="button" data-a="collapse"><i class="fa-solid fa-angles-up"></i><span>Collapse all</span></button>
                    </div>
                </div>
            </section>

            <div id="papers"></div>

            <div class="sx-bar">
                <div class="info" id="bar-info"><i class="fa-solid fa-circle-info"></i><span id="bar-msg">Ensure all question marks add up to the paper maximum marks for each subject.</span></div>
                <div class="btns" style="display:flex;gap:10px">
                    <button class="sx-btn" id="b-reset" type="button"><i class="fa-solid fa-rotate-left"></i> Reset Changes</button>
                    <button class="sx-btn pri" id="b-saveall" type="button"><i class="fa-solid fa-floppy-disk"></i> Save All Changes</button>
                </div>
            </div>
        </div>
    </div>

    <div class="su-modal" id="modal">
        <div class="su-box">
            <div class="hd"><i class="fa-solid fa-user-pen"></i><b id="m-title" dir="auto">Marks entrants</b><button type="button" id="m-x"><i class="fa-solid fa-xmark"></i></button></div>
            <div class="bd">
                <input class="s" id="m-search" placeholder="Search staff…" autocomplete="off">
                <p class="su-hint">Tick the staff who may enter marks for this subject, year and level, then click <b>Assign staff</b>.</p>
                <div id="m-list"></div>
            </div>
            <div class="su-ft"><span class="c" id="m-count"></span><button class="sx-btn pri" type="button" id="m-save"><i class="fa-solid fa-user-check"></i> Assign staff</button></div>
        </div>
    </div>
@endsection

@section('js')
    <script>
        (function () {
            function ensureSwal(cb) {
                if (window.Swal) return cb();
                var s = document.createElement('script'); s.src = 'https://cdn.jsdelivr.net/npm/sweetalert2@11'; s.onload = cb; document.head.appendChild(s);
            }
            ensureSwal(init);

            function init() {
                const CFG = {
                    year: @json($year), level: @json($level), papers: @json($papers), users: @json($users), years: @json($years),
                    url: { save: @json(route('marking.setup.save')), applyAll: @json(route('marking.setup.apply-all')), assign: @json(route('marking.setup.assign')), copy: @json(route('marking.setup.copy')), page: @json(route('marking.setup')) },
                    csrf: @json(csrf_token())
                };
                const $ = (s) => document.querySelector(s);
                const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
                const r2 = (n) => Math.round((+n || 0) * 100) / 100;
                const fmt = (n) => { n = r2(n); return Number.isInteger(n) ? String(n) : String(n); };
                const GREEN = '#14683d';

                /* ---------- compact dropdowns (same as malpractice page) ---------- */
                const isMobile = () => window.innerWidth <= 640;
                const combos = [];
                const syncCombos = () => combos.forEach((c) => c.sync());
                function makeCombo(sel, searchable) {
                    const box = document.querySelector('.cb[data-for="' + sel.id + '"]');
                    const input = box.querySelector('.cb-in'), pop = box.querySelector('.cb-pop');
                    let hi = 0, rows = [];
                    input.readOnly = !searchable; if (!searchable) input.setAttribute('inputmode', 'none'); else { input.setAttribute('inputmode', 'search'); input.setAttribute('enterkeyhint', 'done'); }
                    const isOpen = () => box.classList.contains('open');
                    const opts = () => [...sel.options].filter((o) => o.value !== '').map((o) => ({ v: o.value, t: o.textContent }));
                    const label = () => { const o = sel.options[sel.selectedIndex]; return o && o.value !== '' ? o.textContent : ''; };
                    function sync() {
                        if (!isOpen()) input.value = label();
                        input.placeholder = (sel.options[0] && sel.options[0].value === '') ? sel.options[0].textContent : '';
                        input.disabled = sel.disabled;
                    }
                    const rank = (t, term) => { if (!term) return 0; const s = t.toLowerCase(); if (s.startsWith(term)) return 0; if ((' ' + s).indexOf(' ' + term) !== -1) return 1; return s.indexOf(term) !== -1 ? 2 : -1; };
                    function draw() {
                        const term = (searchable && input.dataset.typed === '1') ? input.value.trim().toLowerCase() : '';
                        rows = opts().map((o) => Object.assign(o, { r: rank(o.t, term) })).filter((o) => o.r >= 0).sort((a, b) => a.r - b.r);
                        const selIdx = rows.findIndex((o) => o.v === sel.value);
                        hi = term ? 0 : Math.max(0, selIdx);
                        pop.innerHTML = rows.length
                            ? (term ? '<div class="cb-cnt">' + rows.length + ' match' + (rows.length === 1 ? '' : 'es') + '</div>' : '') + rows.map((o, i) => '<div class="cb-opt' + (i === hi ? ' hi' : '') + (o.v === sel.value ? ' sel' : '') + '" data-i="' + i + '"><span>' + esc(o.t) + '</span>' + (o.v === sel.value ? '<i class="fa-solid fa-check"></i>' : '') + '</div>').join('')
                            : '<div class="cb-none">' + (term ? 'Nothing matches “' + esc(input.value.trim()) + '”' : 'Nothing to choose yet') + '</div>';
                        const h = pop.querySelector('.cb-opt.hi'); if (h) h.scrollIntoView({ block: 'nearest' });
                    }
                    function place() {
                        box.classList.remove('up', 'r');
                        const vv = window.visualViewport, vh = vv ? vv.height : window.innerHeight, top0 = vv ? vv.offsetTop : 0;
                        const rect = box.getBoundingClientRect(), below = vh - (rect.bottom - top0) - 16, above = (rect.top - top0) - 16;
                        const up = below < 200 && above > below;
                        box.classList.toggle('up', up);
                        pop.style.maxHeight = Math.max(140, Math.min(280, up ? above : below)) + 'px';
                        if (!isMobile() && rect.left + 220 > window.innerWidth - 12) box.classList.add('r');
                    }
                    function openPop() {
                        if (sel.disabled || isOpen()) return;
                        combos.forEach((c) => { if (c.box !== box) c.close(); });
                        box.classList.add('open'); input.dataset.typed = '0';
                        if (searchable) input.select();
                        draw(); place();
                    }
                    function closePop() { if (!isOpen()) return; box.classList.remove('open'); input.value = label(); }
                    function choose(i) {
                        const o = rows[i]; if (!o) return;
                        sel.value = o.v; closePop(); input.blur();
                        sel.dispatchEvent(new Event('change')); sync();
                    }
                    input.addEventListener('focus', openPop);
                    input.addEventListener('click', () => { if (!isOpen()) openPop(); });
                    input.addEventListener('input', () => { input.dataset.typed = '1'; if (!isOpen()) box.classList.add('open'); draw(); place(); });
                    input.addEventListener('keydown', (e) => {
                        if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
                            e.preventDefault(); if (!isOpen()) { openPop(); return; }
                            hi = Math.max(0, Math.min(rows.length - 1, hi + (e.key === 'ArrowDown' ? 1 : -1)));
                            pop.querySelectorAll('.cb-opt').forEach((el, i) => el.classList.toggle('hi', i === hi));
                            const h = pop.querySelector('.cb-opt.hi'); if (h) h.scrollIntoView({ block: 'nearest' });
                        } else if (e.key === 'Enter') { e.preventDefault(); if (isOpen()) choose(hi); else openPop(); }
                        else if (e.key === 'Escape') { closePop(); input.blur(); }
                        else if (e.key === 'Tab') { closePop(); }
                    });
                    pop.addEventListener('mousedown', (e) => e.preventDefault());
                    pop.addEventListener('click', (e) => { const el = e.target.closest('.cb-opt'); if (el) choose(+el.dataset.i); });
                    document.addEventListener('pointerdown', (e) => { if (isOpen() && !box.contains(e.target)) closePop(); });
                    input.addEventListener('blur', () => setTimeout(() => { if (document.activeElement !== input && isOpen() && !box.contains(document.activeElement)) closePop(); }, 120));
                    const api = { box, sync, close: closePop };
                    combos.push(api); return api;
                }
                makeCombo($('#f-year'), false);
                makeCombo($('#f-level'), false);
                syncCombos();
                window.addEventListener('pageshow', syncCombos);

                const Toast = Swal.mixin({ toast: true, position: 'top-end', showConfirmButton: false, timer: 2600, timerProgressBar: true });
                const toast = (m, icon) => Toast.fire({ icon: icon || 'success', title: m });
                const fail = (title, text) => Swal.fire({ icon: 'error', title: title, text: text, confirmButtonColor: GREEN });

                async function post(url, body) {
                    const r = await fetch(url, { method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CFG.csrf }, body: JSON.stringify(body) });
                    let j = {}; try { j = await r.json(); } catch (e) { }
                    if (!r.ok) throw new Error(j.message || (j.errors ? Object.values(j.errors)[0][0] : 'Request failed (' + r.status + ')'));
                    return j;
                }
                const clone = (d) => ({ total: d.total, sections: d.sections.map((s) => ({ name: s.name, n: s.n, answers: s.answers, mark: s.mark })) });
                const questions = (d) => d.sections.reduce((sum, s) => sum + (+s.n || 0), 0);
                const answers = (d) => d.sections.reduce((sum, s) => sum + (+s.answers || 0), 0);
                const sumOf = (d) => r2(d.sections.reduce((sum, s) => sum + (+s.answers || 0) * (+s.mark || 0), 0));
                const valid = (d) => d.sections.length > 0 && questions(d) <= 60 &&
                    d.sections.every((s) => s.name.trim() && s.n >= 1 && s.answers >= 1 && s.answers <= s.n && s.mark > 0) &&
                    Math.abs(sumOf(d) - d.total) < 0.005;
                const eq = (a, b) => a && b && Math.abs(a.total - b.total) < 0.005 && a.sections.length === b.sections.length &&
                    a.sections.every((s, i) => s.name === b.sections[i].name && s.n === b.sections[i].n &&
                        s.answers === b.sections[i].answers && Math.abs(s.mark - b.sections[i].mark) < 0.005);
                const payloadSections = (d) => d.sections.map((s) => ({
                    name: s.name.trim(), question_count: +s.n, answer_count: +s.answers, mark_per_question: +s.mark
                }));
                const sectionFrom = (s) => ({
                    name: s.name || 'Questions',
                    n: +s.question_count || 10,
                    answers: +s.answer_count || +s.question_count || 10,
                    mark: +s.mark_per_question || 0
                });
                const makeDefault = (total) => ({ total: +total || 100, sections: [{ name: 'Questions', n: 10, answers: 10, mark: (+total || 100) / 10 }] });
                const splitEvenly = (d) => {
                    const count = answers(d);
                    if (!count) return;
                    const active = d.sections.filter((s) => s.answers > 0);
                    const mark = r2(d.total / count);
                    active.forEach((s) => { s.mark = mark; });
                    const used = active.slice(0, -1).reduce((sum, s) => sum + s.answers * s.mark, 0);
                    const last = active[active.length - 1];
                    last.mark = r2((d.total - used) / last.answers);
                };
                const title = (p) => p.name_ar ? '<span class="ar" lang="ar" dir="rtl">' + esc(p.name_ar) + '</span><span>(' + esc(p.name) + ')</span>' : '<span>' + esc(p.name) + '</span>';
                const plain = (p) => p.name_ar ? p.name_ar + ' (' + p.name + ')' : p.name;

                /* ---------- model ---------- */
                const P = CFG.papers.map((p) => {
                    const conf = !!p.configured;
                    const saved = conf ? { total: +p.paper_total, sections: (p.sections || []).map(sectionFrom) } : null;
                    const def = makeDefault(+p.paper_total || 100);
                    return Object.assign({}, p, { configured: conf, users: (p.users || []).map(Number), saved: saved, draft: clone(saved || def), touched: false, open: false });
                });
                const firstNeed = P.find((p) => !p.configured) || P[0]; if (firstNeed) firstNeed.open = true;
                const state = { filter: 'all', term: '' };
                const dirty = (p) => (!p.configured && !p.touched) ? false : !p.saved || !eq(p.draft, p.saved);
                const anyDirty = () => P.some(dirty);

                /* ---------- rendering ---------- */
                const TOTALS = [20, 25, 30, 40, 50, 60, 70, 75, 80, 90, 100, 120, 150, 200];
                function selOpts(list, cur) { const l = list.slice(); if (l.indexOf(cur) === -1) { l.push(cur); l.sort((a, b) => a - b); } return l.map((v) => '<option value="' + v + '"' + (v === cur ? ' selected' : '') + '>' + v + '</option>').join(''); }
                const status = (p) => dirty(p) ? '<span class="sx-pill un"><i class="fa-solid fa-pen"></i> Unsaved</span>' : (p.configured ? '<span class="sx-pill ok"><i class="fa-solid fa-circle-check"></i> Configured</span>' : '<span class="sx-pill no"><i class="fa-solid fa-circle-exclamation"></i> Needs Setup</span>');
                const sub = (p) => esc(p.code || '') + ' &bull; ' + questions(p.draft) + ' available / ' + answers(p.draft) + ' expected &bull; ' + fmt(p.draft.total) + ' Marks' + (p.has_marks ? ' &bull; marks already entered' : '');

                function footHtml(p) {
                    const s = sumOf(p.draft), ok = valid(p.draft), diff = r2(p.draft.total - s);
                    const msg = ok ? 'Required answers and section marks match the paper maximum.' : (questions(p.draft) > 60 ? 'A paper cannot have more than 60 available questions.' : 'Required answers give ' + fmt(s) + ' of ' + fmt(p.draft.total) + ' marks; each section must be within its question count.');
                    return '<div class="sx-foot' + (ok ? '' : ' bad') + '"><div class="ck"><i class="fa-solid ' + (ok ? 'fa-check' : 'fa-xmark') + '"></i></div><div class="tot">Expected Total: ' + fmt(s) + ' / ' + fmt(p.draft.total) + '</div><div class="msg">' + msg + (diff ? ' (' + (diff > 0 ? fmt(diff) + ' unallocated' : fmt(-diff) + ' overallocated') + ')' : '') + '</div>' +
                        '<div class="btns" style="display:flex;gap:10px;flex-wrap:wrap"><button class="sx-btn" type="button" data-act="users"><i class="fa-solid fa-user-group"></i> Manage Marks Entrants</button><button class="sx-btn pri" type="button" data-act="save"' + (ok ? '' : ' disabled') + '><i class="fa-solid fa-floppy-disk"></i> Save Changes</button></div></div>';
                }
                function cardHtml(p) {
                    const d = p.draft;
                    let h = '<div class="sx-paper' + (p.open ? ' open' : '') + '" data-id="' + p.subject_id + '">' +
                        '<div class="sx-ph" data-act="toggle"><i class="fa-solid fa-book-open bk"></i><div class="tt"><h3 dir="auto">' + title(p) + '</h3><small data-sub>' + sub(p) + '</small></div>' +
                        '<span data-status>' + status(p) + '</span><span class="sx-div"></span>' +
                        '<button type="button" class="sx-ent" data-act="users"><i class="fa-solid fa-user-group"></i> Marks Entrants: <span data-uc>' + p.users.length + '</span></button><i class="fa-solid fa-chevron-down sx-chev"></i></div>';
                    if (p.open) {
                        h += '<div class="sx-body"><div class="sx-fields">' +
                            '<div class="sx-field"><label><i class="fa-solid fa-star star"></i> Paper Maximum Marks</label><select data-f="total">' + selOpts(TOTALS, d.total) + '</select></div>' +
                            '<button class="sx-even" type="button" data-act="even"><i class="fa-solid fa-shuffle"></i> Split Expected Marks Evenly</button>' +
                            '<button class="sx-even" type="button" data-act="add-section"><i class="fa-solid fa-plus"></i> Add Section</button></div>' +
                            '<div class="sx-alloc-t"><i class="fa-solid fa-list-ol"></i> Section Setup</div>' +
                            '<div class="sx-sections">' + d.sections.map((s, i) =>
                                '<div class="sx-section" data-section="' + i + '">' +
                                    '<div class="sx-section-title"><b>Section ' + (i + 1) + '</b><button type="button" class="sx-btn" data-act="remove-section"' + (d.sections.length === 1 ? ' disabled' : '') + '><i class="fa-solid fa-trash"></i> Remove</button></div>' +
                                    '<div class="sx-fields">' +
                                        '<div class="sx-field"><label>Section name</label><input type="text" maxlength="80" data-sf="name" value="' + esc(s.name) + '"></div>' +
                                        '<div class="sx-field"><label>Available questions</label><input type="number" min="1" max="60" step="1" data-sf="n" value="' + s.n + '"></div>' +
                                        '<div class="sx-field"><label>Questions required</label><input type="number" min="1" max="60" step="1" data-sf="answers" value="' + s.answers + '"></div>' +
                                        '<div class="sx-field"><label>Marks per required question</label><input type="number" min="0.01" max="1000" step="0.5" data-sf="mark" value="' + s.mark + '"></div>' +
                                    '</div><small class="sx-muted">' + s.answers + ' required &times; ' + fmt(s.mark) + ' marks = ' + fmt(s.answers * s.mark) + ' marks</small>' +
                                '</div>'
                            ).join('') + '</div>' +
                            '<div data-foot>' + footHtml(p) + '</div></div>';
                    }
                    return h + '</div>';
                }
                function visible(p) {
                    if (state.filter === 'conf' && !p.configured) return false;
                    if (state.filter === 'need' && p.configured) return false;
                    if (state.filter === 'noent' && p.users.length) return false;
                    const t = state.term; if (t && !((p.name || '').toLowerCase().includes(t) || (p.name_ar || '').includes(t) || (p.code || '').toLowerCase().includes(t))) return false;
                    return true;
                }
                function renderAll() {
                    const list = P.filter(visible);
                    $('#papers').innerHTML = list.length ? list.map(cardHtml).join('') : '<div class="sx-empty"><i class="fa-solid fa-folder-open"></i>No subjects match.</div>';
                    stats();
                }
                function renderOne(p) {
                    const el = $('#papers').querySelector('.sx-paper[data-id="' + p.subject_id + '"]'); if (!el) return renderAll();
                    const t = document.createElement('div'); t.innerHTML = cardHtml(p); el.replaceWith(t.firstChild); stats();
                }
                function patch(p) {
                    const el = $('#papers').querySelector('.sx-paper[data-id="' + p.subject_id + '"]'); if (!el) return;
                    el.querySelector('[data-sub]').innerHTML = sub(p); el.querySelector('[data-status]').innerHTML = status(p); el.querySelector('[data-uc]').textContent = p.users.length;
                    p.draft.sections.forEach((section, index) => {
                        const summary = el.querySelector('.sx-section[data-section="' + index + '"] .sx-muted');
                        if (summary) summary.textContent = section.answers + ' required × ' + fmt(section.mark) + ' marks = ' + fmt(section.answers * section.mark) + ' marks';
                    });
                    const f = el.querySelector('[data-foot]'); if (f) f.innerHTML = footHtml(p);
                    stats();
                }
                function stats() {
                    const conf = P.filter((p) => p.configured).length, ent = new Set([].concat.apply([], P.map((p) => p.users)));
                    $('#k-total').textContent = P.length; $('#k-conf').textContent = conf; $('#k-pend').textContent = P.length - conf; $('#k-ent').textContent = ent.size;
                    $('#c-all').textContent = P.length; $('#c-conf').textContent = conf; $('#c-need').textContent = P.length - conf; $('#c-noent').textContent = P.filter((p) => !p.users.length).length;
                    const nd = P.filter(dirty).length, bar = $('#bar-info');
                    bar.className = 'info' + (nd ? ' dirty' : '');
                    bar.querySelector('i').className = 'fa-solid ' + (nd ? 'fa-pen-to-square' : 'fa-circle-info');
                    $('#bar-msg').textContent = nd ? nd + ' paper(s) have unsaved changes.' : 'Each section’s required answers and marks must add up to the paper maximum.';
                    $('#b-saveall').disabled = !nd; $('#b-reset').disabled = !nd;
                }

                /* ---------- paper interactions ---------- */
                const root = $('#papers');
                const paperOf = (e) => { const el = e.target.closest('.sx-paper'); return el ? P.find((x) => x.subject_id == el.dataset.id) : null; };
                root.addEventListener('click', (e) => {
                    const p = paperOf(e); if (!p) return;
                    const act = e.target.closest('[data-act]'); if (!act) return;
                    const a = act.dataset.act;
                    if (a === 'users') { e.stopPropagation(); return openUsers(p); }
                    if (a === 'toggle') { p.open = !p.open; return renderOne(p); }
                    if (a === 'even') { splitEvenly(p.draft); p.touched = true; return renderOne(p); }
                    if (a === 'add-section') {
                        if (questions(p.draft) >= 60) return toast('A paper cannot have more than 60 available questions', 'error');
                        p.draft.sections.push({ name: 'New section', n: 1, answers: 1, mark: 1 });
                        p.touched = true; return renderOne(p);
                    }
                    if (a === 'remove-section') {
                        const idx = +act.closest('[data-section]').dataset.section;
                        if (p.draft.sections.length > 1) p.draft.sections.splice(idx, 1);
                        p.touched = true; return renderOne(p);
                    }
                    if (a === 'save') { return savePaper(p, act); }
                });
                root.addEventListener('input', (e) => {
                    const p = paperOf(e); if (!p || !e.target.dataset.sf) return;
                    const i = +e.target.closest('[data-section]').dataset.section;
                    const key = e.target.dataset.sf;
                    p.draft.sections[i][key] = key === 'name' ? e.target.value : (key === 'mark' ? r2(e.target.value) : (+e.target.value || 0));
                    p.touched = true; patch(p);
                });
                root.addEventListener('change', (e) => {
                    const p = paperOf(e); if (!p || !e.target.dataset.f) return;
                    p.draft.total = +e.target.value; p.touched = true; renderOne(p);
                });

                async function savePaper(p, btn) {
                    if (!valid(p.draft)) return fail('Section setup is incomplete', 'Check the section question counts and ensure required-answer marks add up to the paper total.');
                    if (btn) btn.disabled = true;
                    try {
                        await post(CFG.url.save, { year: CFG.year, level: CFG.level, subject_id: p.subject_id, paper_total: p.draft.total, sections: payloadSections(p.draft) });
                        p.configured = true; p.saved = clone(p.draft); p.touched = false; renderOne(p);
                        toast(plain(p) + ' saved');
                    } catch (err) { if (btn) btn.disabled = false; fail('Could not save paper', err.message); }
                }

                /* ---------- toolbar ---------- */
                $('#f-search').addEventListener('input', (e) => { state.term = e.target.value.trim().toLowerCase(); renderAll(); });
                $('#chips').addEventListener('click', (e) => { const b = e.target.closest('.sx-chip'); if (!b) return; state.filter = b.dataset.f; document.querySelectorAll('.sx-chip').forEach((c) => c.classList.toggle('on', c === b)); renderAll(); });
                $('#b-bulk').addEventListener('click', (e) => {
                    e.stopPropagation(); const m = $('#bulk-menu'); m.classList.toggle('on');
                    if (m.classList.contains('on')) { m.classList.remove('r'); const b = $('#b-bulk').getBoundingClientRect(); m.classList.toggle('r', b.left + 320 > window.innerWidth - 16); }
                });
                document.addEventListener('click', () => $('#bulk-menu').classList.remove('on'));
                $('#bulk-menu').addEventListener('click', async (e) => {
                    const b = e.target.closest('button[data-a]'); if (!b) return; $('#bulk-menu').classList.remove('on');
                    const a = b.dataset.a;
                    if (a === 'expand' || a === 'collapse') { P.forEach((p) => p.open = a === 'expand'); return renderAll(); }
                    if (a === 'fillpending') {
                        const pend = P.filter((p) => !p.configured); if (!pend.length) return toast('Every paper is already configured', 'info');
                        const r = await Swal.fire({ title: 'Prepare ' + pend.length + ' pending paper(s)', input: 'number', inputLabel: 'Available and required questions per paper', inputValue: 10, inputAttributes: { min: 1, max: 60 }, showCancelButton: true, confirmButtonText: 'Prepare', confirmButtonColor: GREEN });
                        if (!r.isConfirmed) return; const n = Math.max(1, Math.min(60, parseInt(r.value) || 10));
                        pend.forEach((p) => {
                            p.draft = { total: p.draft.total || 100, sections: [{ name: 'Questions', n: n, answers: n, mark: (p.draft.total || 100) / n }] };
                            splitEvenly(p.draft);
                            p.touched = true;
                        });
                        renderAll(); return toast(pend.length + ' paper(s) prepared. Review them, then press Save All Changes.');
                    }
                    if (a === 'applyall') return applyAll();
                });

                async function applyAll() {
                    const p = P.find((x) => x.open);
                    if (!p) return Swal.fire({ icon: 'info', title: 'Open a paper first', text: 'Expand the paper whose layout you want to copy to every subject.', confirmButtonColor: GREEN });
                    if (!valid(p.draft)) return fail('Section setup is incomplete', 'Check the section question counts and ensure required-answer marks add up to the paper total.');
                    const lvl = CFG.level === 'ID' ? 'Idaad' : 'Thanawi';
                    const c = await Swal.fire({ icon: 'warning', title: 'Apply this layout to every subject?', text: 'This replaces the question count and limits for every ' + lvl + ' subject in ' + CFG.year + '. Existing marks are checked before anything changes.', showCancelButton: true, confirmButtonText: 'Apply to all subjects', confirmButtonColor: GREEN });
                    if (!c.isConfirmed) return;
                    Swal.fire({ title: 'Applying layout…', allowOutsideClick: false, allowEscapeKey: false, didOpen: () => Swal.showLoading() });
                    try {
                        const res = await post(CFG.url.applyAll, { year: CFG.year, level: CFG.level, subject_id: p.subject_id, paper_total: p.draft.total, sections: payloadSections(p.draft) });
                        P.forEach((x) => { x.configured = true; x.saved = clone(p.draft); x.draft = clone(p.draft); x.touched = false; });
                        renderAll();
                        Swal.fire({ icon: 'success', title: 'Layout applied', text: 'The layout was applied to ' + res.count + ' subjects.', confirmButtonColor: GREEN });
                    } catch (err) { fail('Could not apply layout', err.message); }
                }

                $('#b-saveall').addEventListener('click', async () => {
                    const list = P.filter(dirty); if (!list.length) return;
                    const bad = list.filter((p) => !valid(p.draft));
                    if (bad.length) return Swal.fire({ icon: 'error', title: 'Some papers do not add up', html: '<div style="text-align:left">' + bad.map((p) => '&bull; ' + esc(plain(p))).join('<br>') + '</div>', confirmButtonColor: GREEN });
                    Swal.fire({ title: 'Saving ' + list.length + ' paper(s)…', allowOutsideClick: false, allowEscapeKey: false, didOpen: () => Swal.showLoading() });
                    const errors = []; let ok = 0;
                    for (const p of list) {
                        try { await post(CFG.url.save, { year: CFG.year, level: CFG.level, subject_id: p.subject_id, paper_total: p.draft.total, sections: payloadSections(p.draft) }); p.configured = true; p.saved = clone(p.draft); p.touched = false; ok++; }
                        catch (err) { errors.push(plain(p) + ': ' + err.message); }
                    }
                    renderAll();
                    if (errors.length) Swal.fire({ icon: 'warning', title: ok + ' saved, ' + errors.length + ' failed', html: '<div style="text-align:left;font-size:14px">' + errors.map((m) => '&bull; ' + esc(m)).join('<br>') + '</div>', confirmButtonColor: GREEN });
                    else Swal.fire({ icon: 'success', title: 'All changes saved', text: ok + ' paper(s) saved.', confirmButtonColor: GREEN });
                });
                $('#b-reset').addEventListener('click', async () => {
                    const c = await Swal.fire({ icon: 'question', title: 'Discard all unsaved changes?', showCancelButton: true, confirmButtonText: 'Discard changes', confirmButtonColor: '#d92d20' });
                    if (!c.isConfirmed) return;
                    P.forEach((p) => { const d = p.saved || makeDefault(p.draft.total); p.draft = clone(d); p.touched = false; });
                    renderAll(); toast('Changes discarded', 'info');
                });

                /* ---------- year / level / copy ---------- */
                async function go() {
                    if (anyDirty()) { const c = await Swal.fire({ icon: 'warning', title: 'Leave without saving?', text: 'You have unsaved changes on this page.', showCancelButton: true, confirmButtonText: 'Leave anyway', confirmButtonColor: '#d92d20' }); if (!c.isConfirmed) { $('#f-year').value = CFG.year; $('#f-level').value = CFG.level; syncCombos(); return; } }
                    window.onbeforeunload = null; location.href = CFG.url.page + '?year=' + $('#f-year').value + '&level=' + $('#f-level').value;
                }
                $('#f-year').addEventListener('change', go); $('#f-level').addEventListener('change', go);
                window.onbeforeunload = () => anyDirty() ? 'Unsaved changes' : undefined;

                $('#b-copy').addEventListener('click', async () => {
                    const others = CFG.years.filter((y) => y != CFG.year);
                    if (!others.length) return Swal.fire({ icon: 'info', title: 'Nothing to copy from', text: 'There is no other year available.', confirmButtonColor: GREEN });
                    const opts = {}; others.forEach((y) => opts[y] = String(y));
                    const r = await Swal.fire({ title: 'Copy layout from another year', text: 'Question layouts for ' + (CFG.level === 'ID' ? 'Idaad' : 'Thanawi') + ' will be copied into ' + CFG.year + '. Papers already set up are left untouched.', input: 'select', inputOptions: opts, inputValue: String(others[0]), showCancelButton: true, confirmButtonText: 'Copy layout', confirmButtonColor: GREEN });
                    if (!r.isConfirmed) return;
                    try { const j = await post(CFG.url.copy, { year: CFG.year, level: CFG.level, from_year: +r.value }); window.onbeforeunload = null; await Swal.fire({ icon: 'success', title: j.copied + ' paper(s) copied', confirmButtonColor: GREEN }); location.reload(); }
                    catch (err) { fail('Could not copy layout', err.message); }
                });

                /* ---------- marks entrants modal ---------- */
                let cur = null, chosen = new Set();
                function openUsers(p) { cur = p; chosen = new Set(p.users); $('#m-title').textContent = 'Marks entrants · ' + plain(p); $('#m-search').value = ''; drawUsers(); $('#modal').classList.add('on'); setTimeout(() => $('#m-search').focus(), 50); }
                const initials = (n) => String(n || '?').trim().split(/\s+/).slice(0, 2).map((w) => w[0]).join('').toUpperCase();
                function drawUsers() {
                    const t = $('#m-search').value.toLowerCase();
                    $('#m-list').innerHTML = CFG.users.filter((u) => !t || (u.name || '').toLowerCase().includes(t)).map((u) => '<label class="su-user"><input type="checkbox" value="' + u.id + '"' + (chosen.has(u.id) ? ' checked' : '') + '><span class="av">' + esc(initials(u.name)) + '</span><span>' + esc(u.name) + '</span></label>').join('') || '<div class="sx-empty" style="border:0">No staff found.</div>';
                    $('#m-count').textContent = chosen.size + ' selected';
                }
                $('#m-search').addEventListener('input', drawUsers);
                $('#m-list').addEventListener('change', (e) => { const id = +e.target.value; e.target.checked ? chosen.add(id) : chosen.delete(id); $('#m-count').textContent = chosen.size + ' selected'; });
                $('#m-x').addEventListener('click', () => $('#modal').classList.remove('on'));
                $('#modal').addEventListener('click', (e) => { if (e.target.id === 'modal') $('#modal').classList.remove('on'); });
                $('#m-save').addEventListener('click', async (e) => {
                    if (!cur) return; const btn = e.currentTarget; btn.disabled = true;
                    try {
                        await post(CFG.url.assign, { year: CFG.year, level: CFG.level, subject_id: cur.subject_id, user_ids: [...chosen] });
                        const name = plain(cur), count = chosen.size; cur.users = [...chosen]; $('#modal').classList.remove('on'); patch(cur);
                        Swal.fire({ icon: 'success', title: 'Staff assigned', text: count ? count + ' marks entrant(s) can now enter marks only for ' + name + '.' : 'All staff assignments were removed from ' + name + '.', confirmButtonColor: GREEN });
                    } catch (err) { fail('Could not save assignment', err.message); } finally { btn.disabled = false; }
                });

                renderAll();
            }
        })();
    </script>
@endsection