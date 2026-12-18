@extends('layouts-side-bar.master')

@section('css')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Cormorant+Garamond:ital,wght@1,600;1,700&display=swap" rel="stylesheet">
    <style>
        .bl {
            --g-950: #052b19;
            --g-900: #08391f;
            --g-800: #0d5a31;
            --g-700: #137a40;
            --g-600: #1a9150;
            --g-200: #cfe8d8;
            --g-100: #e6f3ec;
            --g-50: #f3f9f5;
            --gold-d: #b98a1f;
            --gold: #d9ac3c;
            --gold-l: #f6e0a0;
            --ink: #0f2a1b;
            --muted: #5f776a;
            --line: #dde9e1;
            --red: #d24639;
            --pattern: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='56' height='56' viewBox='0 0 56 56'%3E%3Cpath d='M28 4l6 13 13-6-6 13 13 6-13 6 6 13-13-6-6 13-6-13-13 6 6-13-13-6 13-6-6-13 13 6z' fill='none' stroke='%23ffffff' stroke-opacity='.07'/%3E%3C/svg%3E");
            font-family: 'Plus Jakarta Sans', 'Segoe UI', system-ui, sans-serif;
            color: var(--ink);
            padding: 6px 0 40px;
            container-type: inline-size;
            container-name: bl;
        }
        .bl *, .bl *::before, .bl *::after { box-sizing: border-box; }
        .bl h1, .bl h2, .bl h3, .bl p, .bl ul, .bl ol { margin: 0; padding: 0; }
        .bl ul, .bl ol { list-style: none; }
        .bl .ph-hide { display: none; }

        /* ===================== Banner ===================== */
        .bl-banner {
            position: relative; overflow: hidden; border-radius: 26px; margin-bottom: 20px;
            min-height: 156px; padding: 26px 34px; display: flex; align-items: center; gap: 22px; color: #fff;
            background:
                radial-gradient(520px 220px at 78% 0%, rgba(246, 224, 160, .22), transparent 70%),
                var(--pattern),
                linear-gradient(105deg, var(--g-950) 0%, var(--g-800) 55%, #2f8b55 100%);
            box-shadow: 0 18px 40px -18px rgba(5, 43, 25, .55), inset 0 0 0 1px rgba(255, 255, 255, .06);
        }
        .bl-banner::after {
            content: ""; position: absolute; left: 0; right: 0; bottom: 0; height: 3px;
            background: linear-gradient(90deg, transparent, var(--gold) 25%, var(--gold-l) 50%, var(--gold) 75%, transparent);
        }
        .bl-emblem { position: relative; z-index: 2; flex: 0 0 auto; width: 92px; height: 92px; }
        .bl-emblem svg { width: 100%; height: 100%; display: block; }
        .bl-banner-t { position: relative; z-index: 2; }
        .bl-banner-t h1 { font-size: 32px; font-weight: 800; letter-spacing: -.3px; line-height: 1.1; }
        .bl-banner-t p { margin-top: 7px; font-size: 14.5px; color: rgba(255, 255, 255, .86); max-width: 340px; line-height: 1.45; }
        .bl-skyline {
            position: absolute; right: 230px; bottom: 3px; height: 150px; width: auto; z-index: 1; pointer-events: none;
            -webkit-mask-image: linear-gradient(90deg, transparent 0, #000 32%); mask-image: linear-gradient(90deg, transparent 0, #000 32%);
        }
        .bl-quote {
            position: relative; z-index: 2; margin-left: auto; text-align: right; max-width: 210px;
            font-family: 'Cormorant Garamond', Georgia, serif; font-style: italic; font-weight: 700;
            font-size: 28px; line-height: 1.1; color: var(--gold-l); text-shadow: 0 2px 14px rgba(0, 0, 0, .35);
        }

        /* ===================== Stats ===================== */
        .bl-stats { display: grid; grid-template-columns: 1.25fr 1fr 1fr 1.25fr; gap: 16px; margin-bottom: 20px; }
        .bl-stat {
            background: #fff; border: 1px solid var(--line); border-radius: 22px; padding: 18px 20px;
            display: flex; align-items: center; gap: 16px; min-width: 0;
            box-shadow: 0 1px 0 rgba(255, 255, 255, .8) inset, 0 14px 30px -20px rgba(8, 57, 31, .35);
        }
        .bl-stat .k { font-size: 12.5px; color: var(--muted); font-weight: 600; }
        .bl-stat .v { font-size: 30px; font-weight: 800; letter-spacing: -.5px; line-height: 1.1; margin-top: 2px; }
        .bl-stat .v small { font-size: 15px; font-weight: 700; color: var(--muted); margin-left: 2px; }
        .bl-badge { flex: 0 0 auto; width: 46px; height: 46px; border-radius: 15px; display: grid; place-items: center; font-size: 19px; background: var(--g-100); color: var(--g-700); }
        .bl-badge.gold { background: #fbf0cf; color: var(--gold-d); }
        .bl-ring {
            flex: 0 0 auto; width: 74px; height: 74px; border-radius: 50%; display: grid; place-items: center;
            background: conic-gradient(var(--g-600) calc(var(--p) * 1%), var(--g-100) 0);
        }
        .bl-ring div { width: 56px; height: 56px; border-radius: 50%; background: #fff; display: grid; place-items: center; font-size: 24px; font-weight: 800; }
        .bl-safe { display: grid; gap: 7px; font-size: 12.5px; font-weight: 600; }
        .bl-safe li { display: flex; align-items: center; gap: 8px; white-space: nowrap; }
        .bl-safe i { color: var(--g-600); font-size: 14px; }

        /* ===================== Cards ===================== */
        .bl-card {
            background: #fff; border: 1px solid var(--line); border-radius: 24px; overflow: hidden; margin-bottom: 20px;
            box-shadow: 0 18px 40px -26px rgba(8, 57, 31, .45);
        }
        /* the create card lets the dropdown popup spill out of it and sit above the cards below */
        .bl-card.vis { overflow: visible; position: relative; z-index: 5; }
        .bl-card.vis .bl-head { border-radius: 23px 23px 0 0; }
        .bl-head {
            position: relative; overflow: hidden; display: flex; align-items: center; gap: 13px; min-height: 64px; padding: 12px 22px; color: #fff;
            background: var(--pattern), linear-gradient(98deg, var(--g-950), var(--g-800) 70%, var(--g-700));
        }
        .bl-head::after {
            content: ""; position: absolute; right: -30px; top: -58px; width: 360px; height: 100px; border-radius: 50%;
            border-bottom: 2px solid var(--gold); opacity: .8; transform: rotate(-5deg); pointer-events: none;
        }
        .bl-head h2 { font-size: 18px; font-weight: 700; letter-spacing: -.1px; }
        .bl-head .sp { flex: 1; }
        .bl-ico { flex: 0 0 auto; width: 36px; height: 36px; border-radius: 50%; background: #fff; color: var(--g-800); display: grid; place-items: center; font-size: 15px; box-shadow: 0 0 0 4px rgba(255, 255, 255, .14); }
        .bl-body { padding: 22px; }

        /* ===================== Form ===================== */
        .bl-form { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: 14px; }
        .bl-lab { display: flex; align-items: center; gap: 7px; font-size: 12.5px; font-weight: 700; margin-bottom: 8px; white-space: nowrap; }
        .bl-lab i { color: var(--g-700); font-size: 13px; }
        .bl-in {
            width: 100%; height: 50px; border: 1.5px solid var(--line); background: var(--g-50); border-radius: 15px; padding: 0 16px;
            font: 600 17px/1 'Plus Jakarta Sans', system-ui, sans-serif; color: var(--ink); outline: none; transition: border-color .15s, box-shadow .15s, background .15s;
            -moz-appearance: textfield;
        }
        .bl-in::-webkit-outer-spin-button, .bl-in::-webkit-inner-spin-button { -webkit-appearance: none; margin: 0; }
        .bl-in::placeholder { color: #9db2a6; font-weight: 500; }
        .bl-in:focus { border-color: var(--g-600); background-color: #fff; box-shadow: 0 0 0 4px rgba(26, 145, 80, .16); }

        /* ---------- compact searchable dropdown (same as malpractice page) ---------- */
        .bl .cb-src { display: none !important; }
        /* boxed wrapper so the dropdown matches the other fields in this form */
        .bl-sel { height: 50px; border: 1.5px solid var(--line); background: var(--g-50); border-radius: 15px; padding: 0 16px; display: flex; align-items: center; transition: border-color .15s, box-shadow .15s, background .15s; }
        .bl-sel:focus-within { border-color: var(--g-600); background: #fff; box-shadow: 0 0 0 4px rgba(26, 145, 80, .16); }
        .bl-sel .cb { flex: 1; min-width: 0; }
        .bl .cb { position: relative; scroll-margin-top: 96px; }
        .bl .cb-in { width: 100%; height: 36px; border: 0; border-radius: 0; background: transparent; padding: 0 24px 0 0; font: 600 17px/1 'Plus Jakarta Sans', system-ui, sans-serif; color: var(--ink); text-overflow: ellipsis; cursor: pointer; }
        .bl .cb-in:focus { outline: 0; cursor: text; }
        .bl .cb-in:focus-visible { outline: 0; }
        .bl .cb-in[readonly]:focus { cursor: pointer; }
        .bl .cb-in:disabled { color: #9aa8a0; cursor: not-allowed; background: transparent; }
        .bl .cb-in::placeholder { color: var(--muted); font-weight: 600; opacity: 1; }
        .bl .cb-ar { position: absolute; right: 2px; top: 50%; transform: translateY(-50%); pointer-events: none; color: var(--g-700); font-size: 12px; transition: transform .2s; }
        .bl .cb.open .cb-ar { transform: translateY(-50%) rotate(180deg); }
        .bl .cb-pop { display: none; position: absolute; left: 0; top: calc(100% + 14px); width: max(calc(100% + 32px), 200px); margin-left: -16px; max-width: min(400px, calc(100vw - 28px)); max-height: 280px; overflow-y: auto; background: #fff; border: 1px solid #cfe0d5; border-radius: 14px; box-shadow: 0 18px 40px rgba(15, 31, 61, .24); padding: 6px; z-index: 90; overscroll-behavior: contain; -webkit-overflow-scrolling: touch; }
        .bl .cb.open .cb-pop { display: block; }
        .bl .cb.up .cb-pop { top: auto; bottom: calc(100% + 14px); }
        .bl .cb.r .cb-pop { left: auto; right: 0; margin-left: 0; margin-right: -16px; }
        .bl .cb-opt { display: flex; align-items: center; gap: 10px; padding: 10px 12px; border-radius: 10px; font-size: 14px; font-weight: 600; cursor: pointer; line-height: 1.3; color: var(--ink); }
        .bl .cb-opt.hi, .bl .cb-opt:hover { background: #e8f6ee; }
        .bl .cb-opt.sel { color: var(--g-900); font-weight: 800; }
        .bl .cb-opt i { margin-left: auto; color: #16a34a; font-size: 12px; flex: none; }
        .bl .cb-opt span { min-width: 0; overflow-wrap: anywhere; }
        .bl .cb-none { padding: 16px 10px; text-align: center; color: var(--muted); font-size: 13px; }
        .bl .cb-cnt { padding: 3px 12px 6px; font-size: 11px; font-weight: 800; letter-spacing: .05em; text-transform: uppercase; color: #7b8a82; }
        @media (max-width: 640px) { .bl .cb-pop { max-width: none; } }

        /* live range visual */
        .bl-viz { position: relative; margin-top: 20px; border-radius: 18px; background: linear-gradient(180deg, var(--g-50), #fff); border: 1px dashed var(--g-200); padding: 14px 22px 10px; }
        .bl-viz-cap { display: flex; align-items: center; gap: 10px; font-size: 14px; font-weight: 600; }
        .bl-viz-cap i { color: var(--gold); font-size: 17px; }
        .bl-viz-cap b { font-weight: 800; }
        .bl-viz-stage { position: relative; height: 104px; margin: 4px 14px 0; }
        .bl-track { position: absolute; left: 0; right: 0; top: 52px; height: 4px; border-radius: 4px; background: var(--g-200); }
        .bl-band { position: absolute; top: 45px; height: 18px; min-width: 8px; border-radius: 9px; background: linear-gradient(180deg, var(--g-600), var(--g-800)); box-shadow: 0 6px 14px -4px rgba(13, 90, 49, .6); }
        .bl-band-l { position: absolute; top: 14px; transform: translateX(-50%); font-size: 12.5px; font-weight: 700; color: var(--g-800); white-space: nowrap; }
        .bl-lift { position: absolute; top: 53px; height: 0; border-top: 2px dashed var(--gold); }
        .bl-lift::after { content: ""; position: absolute; top: -6px; width: 9px; height: 9px; border-top: 2px solid var(--gold-d); border-right: 2px solid var(--gold-d); }
        .bl-lift.up::after { right: 2px; transform: rotate(45deg); }
        .bl-lift.dn::after { left: 2px; transform: rotate(-135deg); }
        .bl-pin { position: absolute; top: 43px; width: 22px; height: 22px; margin-left: -11px; border-radius: 50%; background: radial-gradient(circle at 35% 30%, var(--gold-l), var(--gold)); border: 3px solid #fff; box-shadow: 0 0 0 2px var(--gold-d), 0 8px 14px -4px rgba(0, 0, 0, .35); }
        .bl-pin-l { position: absolute; top: 72px; transform: translateX(-50%); font-size: 12.5px; font-weight: 800; color: var(--gold-d); white-space: nowrap; }
        .bl-tick { position: absolute; top: 88px; transform: translateX(-50%); font-size: 11px; color: var(--muted); font-weight: 600; }
        .bl-tick::before { content: ""; position: absolute; left: 50%; top: -9px; width: 1px; height: 5px; background: var(--g-200); }
        .bl-viz-empty { position: absolute; inset: 0; display: grid; place-items: center; color: var(--muted); font-size: 13.5px; }

        .bl-foot { display: flex; align-items: center; gap: 12px; margin-top: 20px; flex-wrap: wrap; }
        .bl-chips { display: flex; gap: 8px; flex-wrap: wrap; flex: 1 1 260px; }
        .bl-chip { display: inline-flex; align-items: center; gap: 7px; background: var(--g-100); color: var(--g-800); border-radius: 999px; padding: 7px 13px; font-size: 12.5px; font-weight: 700; white-space: nowrap; }
        .bl-chip i { color: var(--g-600); }
        .bl-btn {
            display: inline-flex; align-items: center; justify-content: center; gap: 9px; height: 50px; padding: 0 24px; border-radius: 15px; border: 0; cursor: pointer;
            font: 700 15px/1 'Plus Jakarta Sans', system-ui, sans-serif; transition: transform .08s, box-shadow .15s, filter .15s;
        }
        .bl-btn:active { transform: translateY(1px); }
        .bl-btn.ghost { background: #fff; color: var(--g-800); border: 1.5px solid var(--g-700); }
        .bl-btn.ghost:hover { background: var(--g-50); }
        .bl-btn.pri { color: #fff; background: linear-gradient(180deg, var(--g-700), var(--g-900)); box-shadow: 0 12px 22px -10px rgba(8, 57, 31, .8), inset 0 1px 0 rgba(255, 255, 255, .22); }
        .bl-btn.pri:hover { filter: brightness(1.08); }
        .bl :focus-visible { outline: 3px solid var(--gold); outline-offset: 2px; }
        .bl .cb-in:focus-visible { outline: 0; }
        .bl-edit {
            display: none; align-items: center; gap: 10px; margin-top: 16px; padding: 10px 14px; border-radius: 12px; font-size: 13.5px; font-weight: 600;
            background: #fff6dc; border: 1px solid #f0db98; color: #75560a;
        }
        .bl-edit.on { display: flex; }
        .bl-edit button { margin-left: auto; background: none; border: 0; color: var(--g-800); font-weight: 700; text-decoration: underline; cursor: pointer; }

        /* ===================== Tables ===================== */
        .bl-scroll { overflow-x: auto; }
        .bl-table { width: 100%; border-collapse: separate; border-spacing: 0; }
        .bl-table th {
            background: var(--g-100); color: var(--g-900); font-size: 12.5px; font-weight: 700; text-align: left; padding: 12px 14px; white-space: nowrap;
        }
        .bl-table th:first-child { border-radius: 12px 0 0 12px; padding-left: 18px; }
        .bl-table th:last-child { border-radius: 0 12px 12px 0; }
        .bl-table td { padding: 15px 14px; border-bottom: 1px solid var(--line); font-size: 14.5px; vertical-align: middle; white-space: nowrap; }
        .bl-table td:first-child { padding-left: 18px; color: var(--muted); font-weight: 700; }
        .bl-table tbody tr:last-child td { border-bottom: 0; }
        .bl-table tbody tr:hover td { background: var(--g-50); }
        .bl-table .r { text-align: right; }
        .bl-range { font-weight: 800; letter-spacing: -.2px; }
        .bl-range em { font-style: normal; color: var(--muted); font-weight: 600; margin: 0 4px; }
        .bl-pill { display: inline-flex; align-items: center; gap: 6px; border-radius: 999px; padding: 5px 14px; font-weight: 800; font-size: 13.5px; background: var(--g-100); color: var(--g-800); }
        .bl-pill.lvl-th { background: #e5eefc; color: #234e92; }
        .bl-pill.lvl-id { background: #fbf0cf; color: #7a560a; }
        .bl-pill.lvl-both { background: #eef0ee; color: #3d4f45; }
        .bl-pill.gold { background: #fbf0cf; color: #7a560a; font-size: 12.5px; }
        .bl-muted { color: var(--muted); font-size: 12.5px; font-weight: 500; }
        .bl-sw { display: inline-flex; align-items: center; gap: 10px; font-weight: 700; font-size: 13.5px; }
        .bl-switch { position: relative; width: 46px; height: 26px; border-radius: 999px; border: 0; padding: 0; background: #b7c5bc; cursor: pointer; transition: background .15s; }
        .bl-switch::after { content: ""; position: absolute; top: 3px; left: 3px; width: 20px; height: 20px; border-radius: 50%; background: #fff; box-shadow: 0 2px 5px rgba(0, 0, 0, .25); transition: transform .15s; }
        .bl-switch.on { background: var(--g-600); }
        .bl-switch.on::after { transform: translateX(20px); }
        .bl-mini { display: inline-flex; align-items: center; gap: 6px; height: 36px; padding: 0 14px; border-radius: 999px; border: 1.5px solid var(--line); background: #fff; font: 700 13px/1 'Plus Jakarta Sans', system-ui, sans-serif; color: var(--ink); cursor: pointer; transition: border-color .15s, background .15s; }
        .bl-mini:hover { border-color: var(--g-600); background: var(--g-50); }
        .bl-mini i { color: var(--g-700); }
        .bl-mini.del { width: 36px; padding: 0; justify-content: center; border-color: #f3c6c1; background: #fdeeed; }
        .bl-mini.del i { color: var(--red); }
        .bl-tf { display: flex; align-items: center; gap: 10px; padding: 14px 4px 0; color: var(--muted); font-size: 13.5px; font-weight: 600; }
        .bl-count { width: 24px; height: 24px; border-radius: 50%; background: var(--g-600); color: #fff; font-size: 12px; font-weight: 800; display: grid; place-items: center; }
        .bl-gold-btn {
            position: relative; z-index: 1; display: inline-flex; align-items: center; gap: 8px; height: 40px; padding: 0 18px; border: 0; border-radius: 999px; cursor: pointer;
            background: linear-gradient(180deg, #f9e19a, var(--gold)); color: #4a3200; font: 800 13.5px/1 'Plus Jakarta Sans', system-ui, sans-serif;
            box-shadow: 0 8px 16px -8px rgba(0, 0, 0, .5), inset 0 1px 0 rgba(255, 255, 255, .6);
        }
        .bl-white-btn { position: relative; z-index: 1; height: 34px; padding: 0 15px; border: 0; border-radius: 999px; background: #fff; color: var(--g-900); font: 800 13px/1 'Plus Jakarta Sans', system-ui, sans-serif; cursor: pointer; }
        .bl-adj td { background: #fffaee; }
        .bl-adj:nth-child(n+6) { display: none; }
        .bl-adj-all .bl-adj:nth-child(n+6) { display: table-row; }

        /* ===================== Mid row ===================== */
        .bl-mid { display: grid; grid-template-columns: 1fr; gap: 20px; }
        .bl-mid .bl-card { margin-bottom: 0; }
        .bl-how { position: relative; height: 100%; padding: 22px; background: radial-gradient(420px 260px at 100% 100%, var(--g-100), #fff 70%); }
        .bl-how h2 { display: flex; align-items: center; gap: 11px; font-size: 18px; font-weight: 800; margin-bottom: 18px; }
        .bl-how h2 i { color: var(--g-700); font-size: 22px; }
        .bl-steps { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 18px; position: relative; padding-right: 110px; }
        .bl-steps li { display: flex; gap: 12px; align-items: flex-start; }
        .bl-steps .n { flex: 0 0 auto; width: 32px; height: 32px; border-radius: 50%; display: grid; place-items: center; background: linear-gradient(180deg, var(--g-600), var(--g-800)); color: #fff; font-weight: 800; font-size: 14px; box-shadow: 0 6px 12px -6px rgba(13, 90, 49, .8); }
        .bl-steps b { display: block; font-size: 14.5px; font-weight: 800; }
        .bl-steps span { display: block; margin-top: 3px; font-size: 13px; line-height: 1.45; color: var(--muted); }
        .bl-scales { position: absolute; right: 24px; bottom: 18px; width: 92px; height: 92px; color: var(--gold); filter: drop-shadow(0 8px 10px rgba(185, 138, 31, .3)); }

        /* ===================== Empty / toast ===================== */
        .bl-empty { display: flex; align-items: center; justify-content: center; gap: 20px; padding: 30px 22px; }
        .bl-empty .orb { flex: 0 0 auto; width: 76px; height: 76px; border-radius: 50%; display: grid; place-items: center; font-size: 30px; color: var(--g-700); background: radial-gradient(circle at 30% 25%, #fff, var(--g-100)); box-shadow: 0 0 0 8px var(--g-50); }
        .bl-empty b { display: block; font-size: 16.5px; font-weight: 800; }
        .bl-empty span { display: block; margin-top: 3px; font-size: 13.5px; color: var(--muted); }
        .bl-empty.sm { padding: 22px; color: var(--muted); }
        .bl-toast { position: fixed; right: 24px; bottom: 24px; padding: 13px 20px; border-radius: 14px; background: var(--g-900); color: #fff; font-weight: 700; font-size: 14px; opacity: 0; transform: translateY(10px); transition: all .2s; pointer-events: none; z-index: 9999; box-shadow: 0 16px 30px -12px rgba(0, 0, 0, .5); }
        .bl-toast.show { opacity: 1; transform: none; }
        .bl-toast.ok { background: var(--g-700); }
        .bl-toast.err { background: var(--red); }

        /* ===================== Responsive (by container width) ===================== */
        @container bl (min-width: 1180px) {
            .bl-mid { grid-template-columns: minmax(0, 1.65fr) minmax(0, 1fr); }
            .bl-steps { grid-template-columns: 1fr; padding-right: 0; gap: 16px; }
            .bl-scales { width: 120px; height: 120px; }
        }
        @container bl (max-width: 900px) {
            .bl-stats { grid-template-columns: 1fr 1fr; }
            .bl-form { grid-template-columns: repeat(3, minmax(0, 1fr)); }
            .bl-skyline { display: none; }
            .bl-steps { grid-template-columns: 1fr; padding-right: 0; }
            .bl-scales { opacity: .35; }
        }
        @container bl (max-width: 560px) {
            .bl-form { grid-template-columns: 1fr 1fr; }
            .bl-banner { padding: 20px; flex-wrap: wrap; }
            .bl-quote { display: none; }
            .bl-stats { grid-template-columns: 1fr; }
        }
        @media (prefers-reduced-motion: reduce) { .bl * { transition: none !important; } }
    </style>
@endsection

@section('content')
    @php
        $n = fn ($v) => rtrim(rtrim(number_format((float) $v, 2), '0'), '.');
        $lvName = fn ($c) => $c ? ($c === 'TH' ? 'Thanawi' : 'Idaad') : 'Both levels';
        $lvCls = fn ($c) => $c ? ($c === 'TH' ? 'lvl-th' : 'lvl-id') : 'lvl-both';
        $total = $rules->count();
        $activeCount = $rules->where('is_active', true)->count();
        $adjCount = $adjusted->count();
        $avgLift = $adjCount ? $adjusted->avg(fn ($a) => $a['now'] - $a['original']) : 0;
    @endphp

    {{-- Shared drawing: scales of justice --}}
    <svg width="0" height="0" style="position:absolute" aria-hidden="true">
        <defs>
            <symbol id="bl-scales" viewBox="0 0 64 64">
                <g fill="currentColor" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="32" cy="8" r="3.2" stroke="none"/>
                    <rect x="30.4" y="10" width="3.2" height="40" rx="1.2" stroke="none"/>
                    <path d="M19 55h26l-4-5H23z" stroke="none"/>
                    <path d="M9 18Q32 11 55 18" fill="none" stroke-width="2.6"/>
                    <path d="M9 18L2 38M9 18L16 38M55 18L48 38M55 18L62 38" fill="none" stroke-width="1.4"/>
                    <path d="M0.5 38H17.5A8.5 8 0 0 1 0.5 38Z" stroke="none"/>
                    <path d="M46.5 38H63.5A8.5 8 0 0 1 46.5 38Z" stroke="none"/>
                </g>
            </symbol>
        </defs>
    </svg>

    <div class="side-app">
        <div class="bl">

            {{-- ============ Banner ============ --}}
            <header class="bl-banner">
                <div class="bl-emblem">
                    <svg viewBox="0 0 100 100" aria-hidden="true">
                        <defs>
                            <linearGradient id="blEmGold" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#f6e0a0"/><stop offset="1" stop-color="#c9992c"/></linearGradient>
                        </defs>
                        <g fill="rgba(255,255,255,.06)" stroke="url(#blEmGold)" stroke-width="1.8" stroke-linejoin="round">
                            <rect x="16" y="16" width="68" height="68" rx="3"/>
                            <rect x="16" y="16" width="68" height="68" rx="3" transform="rotate(45 50 50)"/>
                        </g>
                        <circle cx="50" cy="50" r="27" fill="rgba(5,43,25,.55)" stroke="url(#blEmGold)" stroke-width="1.4"/>
                        <use href="#bl-scales" x="26" y="26" width="48" height="48" style="color:#f0cd72"/>
                    </svg>
                </div>
                <div class="bl-banner-t">
                    <h1>Borderline Rules</h1>
                    <p>Ensure fairness in grading with smart borderline adjustments</p>
                </div>

                <svg class="bl-skyline" viewBox="0 0 520 150" aria-hidden="true">
                    <defs>
                        <linearGradient id="blSkyGold" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#f1d27c"/><stop offset="1" stop-color="#9d7620"/></linearGradient>
                        <radialGradient id="blSkyGlow" cx=".5" cy=".5" r=".5"><stop offset="0" stop-color="#f6e0a0" stop-opacity=".45"/><stop offset="1" stop-color="#f6e0a0" stop-opacity="0"/></radialGradient>
                    </defs>
                    <circle cx="260" cy="70" r="120" fill="url(#blSkyGlow)"/>
                    <g fill="url(#blSkyGold)">
                        <rect x="0" y="134" width="520" height="16"/>
                        {{-- minarets --}}
                        <rect x="52" y="42" width="10" height="92"/><rect x="48" y="62" width="18" height="5" rx="2"/><path d="M52 42h10l-5-18z"/><path d="M57 6a8 8 0 1 0 0 15a6.4 6.4 0 1 1 0-15z"/><rect x="56.4" y="18" width="1.6" height="8"/>
                        <rect x="458" y="42" width="10" height="92"/><rect x="454" y="62" width="18" height="5" rx="2"/><path d="M458 42h10l-5-18z"/><path d="M463 6a8 8 0 1 0 0 15a6.4 6.4 0 1 1 0-15z"/><rect x="462.4" y="18" width="1.6" height="8"/>
                        <rect x="92" y="70" width="7" height="64"/><path d="M92 70h7l-3.5-14z"/>
                        <rect x="421" y="70" width="7" height="64"/><path d="M421 70h7l-3.5-14z"/>
                        {{-- main hall --}}
                        <rect x="150" y="100" width="220" height="34"/>
                        {{-- side domes --}}
                        <path d="M112 108C112 80 130 70 146 70s34 10 34 38z"/><rect x="145" y="56" width="2" height="14"/>
                        <path d="M340 108c0-28 18-38 34-38s34 10 34 38z"/><rect x="373" y="56" width="2" height="14"/>
                        <rect x="104" y="106" width="84" height="28"/><rect x="332" y="106" width="84" height="28"/>
                        {{-- central dome --}}
                        <rect x="214" y="86" width="92" height="16"/>
                        <path d="M206 88C206 48 232 28 260 28s54 20 54 60z"/>
                        <rect x="259" y="6" width="2.4" height="24"/>
                        <path d="M263 -2a9 9 0 1 0 0 17a7.2 7.2 0 1 1 0-17z" transform="translate(0 6)"/>
                    </g>
                    <g fill="#08391f" opacity=".92">
                        <path d="M246 134v-22a14 14 0 0 1 28 0v22z"/>
                        <path d="M178 134v-14a8 8 0 0 1 16 0v14zM326 134v-14a8 8 0 0 1 16 0v14z"/>
                        <path d="M128 134v-12a7 7 0 0 1 14 0v12zM378 134v-12a7 7 0 0 1 14 0v12z"/>
                        <path d="M214 134v-12a7 7 0 0 1 14 0v12zM292 134v-12a7 7 0 0 1 14 0v12z"/>
                    </g>
                </svg>
                <div class="bl-quote">“Fair Assessment, Greater Trust”</div>
            </header>

            {{-- ============ Stats ============ --}}
            <section class="bl-stats" aria-label="Summary">
                <div class="bl-stat">
                    <div class="bl-ring" style="--p: {{ $total ? round($activeCount / $total * 100) : 0 }}"><div>{{ $activeCount }}</div></div>
                    <div><div class="k">Active {{ \Illuminate\Support\Str::plural('rule', $activeCount) }}</div><div class="v">{{ $activeCount }}<small>of {{ $total }}</small></div></div>
                </div>
                <div class="bl-stat">
                    <span class="bl-badge"><i class="fa-solid fa-user-check"></i></span>
                    <div><div class="k">Students lifted</div><div class="v">{{ $adjCount }}</div></div>
                </div>
                <div class="bl-stat">
                    <span class="bl-badge gold"><i class="fa-solid fa-arrow-trend-up"></i></span>
                    <div><div class="k">Average lift</div><div class="v">+{{ $n($avgLift) ?: '0' }}<small>%</small></div></div>
                </div>
                <div class="bl-stat">
                    <ul class="bl-safe">
                        <li><i class="fa-solid fa-circle-check"></i> Applied automatically</li>
                        <li><i class="fa-solid fa-circle-check"></i> Updates saved results</li>
                        <li><i class="fa-solid fa-circle-check"></i> Original marks kept</li>
                    </ul>
                </div>
            </section>

            {{-- ============ Create ============ --}}
            <section class="bl-card vis">
                <div class="bl-head"><span class="bl-ico"><i class="fa-solid fa-plus"></i></span><h2>Create New Borderline Rule</h2></div>
                <div class="bl-body">
                    <div class="bl-form">
                        <div><label class="bl-lab" for="in-year"><i class="fa-regular fa-calendar-days"></i> Academic Year</label>
                            <div class="bl-sel">
                                <div class="cb" data-for="r-year"><input class="cb-in" id="in-year" autocomplete="off" aria-label="Academic year"><i class="fa-solid fa-chevron-down cb-ar"></i><div class="cb-pop"></div></div>
                                <select id="r-year" class="cb-src">@foreach ($years as $y)<option value="{{ $y }}" @selected($y == $year)>{{ $y }}</option>@endforeach</select>
                            </div></div>
                        <div><label class="bl-lab" for="in-level"><i class="fa-solid fa-layer-group"></i> Level</label>
                            <div class="bl-sel">
                                <div class="cb" data-for="r-level"><input class="cb-in" id="in-level" autocomplete="off" aria-label="Level"><i class="fa-solid fa-chevron-down cb-ar"></i><div class="cb-pop"></div></div>
                                <select id="r-level" class="cb-src"><option value="">Both levels</option><option value="TH">Thanawi</option><option value="ID">Idaad</option></select>
                            </div></div>
                        <div><label class="bl-lab" for="r-from"><i class="fa-solid fa-percent"></i> Range From (%)</label>
                            <input class="bl-in" id="r-from" type="number" step="0.01" min="0" max="100" placeholder="48.50" inputmode="decimal"></div>
                        <div><label class="bl-lab" for="r-to"><i class="fa-solid fa-percent"></i> Range To (%)</label>
                            <input class="bl-in" id="r-to" type="number" step="0.01" min="0" max="100" placeholder="49.50" inputmode="decimal"></div>
                        <div><label class="bl-lab" for="r-target"><i class="fa-solid fa-bullseye"></i> Target (%)</label>
                            <input class="bl-in" id="r-target" type="number" step="0.01" min="0" max="100" value="50" inputmode="decimal"></div>
                    </div>

                    <div class="bl-viz" aria-live="polite">
                        <div class="bl-viz-cap"><i class="fa-regular fa-lightbulb"></i><span id="hint">Enter a range to see what this rule will do.</span></div>
                        <div class="bl-viz-stage" id="viz"></div>
                    </div>

                    <div class="bl-edit" id="edit-note"><i class="fa-solid fa-pen"></i> Editing a rule. Saving replaces the original. <button type="button" id="b-cancel-edit">Cancel edit</button></div>

                    <div class="bl-foot">
                        <div class="bl-chips">
                            <span class="bl-chip"><i class="fa-solid fa-bolt"></i> Auto applied</span>
                            <span class="bl-chip"><i class="fa-solid fa-lock"></i> Marks never change</span>
                        </div>
                        <button class="bl-btn ghost" type="button" id="b-preview"><i class="fa-solid fa-eye"></i> Preview</button>
                        <button class="bl-btn pri" type="button" id="b-save"><i class="fa-solid fa-floppy-disk"></i> <span id="b-save-t">Save Rule</span> <i class="fa-solid fa-arrow-right"></i></button>
                    </div>
                </div>
            </section>

            {{-- ============ Saved rules + How it works ============ --}}
            <div class="bl-mid" style="margin-bottom:20px">
                <section class="bl-card">
                    <div class="bl-head">
                        <span class="bl-ico"><i class="fa-regular fa-folder-open"></i></span><h2>Saved Rules for {{ $year }}</h2><span class="sp"></span>
                        <button class="bl-gold-btn" type="button" id="b-apply"><i class="fa-solid fa-bolt"></i> Apply to Saved Results</button>
                    </div>
                    <div class="bl-body">
                        @if ($rules->isEmpty())
                            <div class="bl-empty sm"><div class="orb" style="width:60px;height:60px;font-size:24px"><i class="fa-solid fa-scale-balanced"></i></div><div><b>No rules yet</b><span>Create your first rule above.</span></div></div>
                        @else
                            <div class="bl-scroll">
                                <table class="bl-table">
                                    <thead><tr><th>#</th><th>Level</th><th>Range</th><th>Target</th><th>Status</th><th class="r">Action</th></tr></thead>
                                    <tbody>
                                        @foreach ($rules as $r)
                                            <tr>
                                                <td>{{ $loop->iteration }}</td>
                                                <td><span class="bl-pill {{ $lvCls($r->category) }}">{{ $lvName($r->category) }}</span></td>
                                                <td class="bl-range">{{ $n($r->range_from) }}<em>–</em>{{ $n($r->range_to) }}%</td>
                                                <td><span class="bl-pill"><i class="fa-solid fa-arrow-up" style="font-size:11px"></i> {{ $n($r->target_percentage) }}%</span></td>
                                                <td>
                                                    <span class="bl-sw">
                                                        <button type="button" class="bl-switch b-toggle {{ $r->is_active ? 'on' : '' }}" data-id="{{ $r->id }}" role="switch" aria-checked="{{ $r->is_active ? 'true' : 'false' }}" aria-label="Toggle rule {{ $loop->iteration }}"></button>
                                                        {{ $r->is_active ? 'Active' : 'Off' }}
                                                    </span>
                                                </td>
                                                <td class="r">
                                                    <button class="bl-mini b-view" type="button" data-cat="{{ $r->category }}" data-from="{{ $r->range_from }}" data-to="{{ $r->range_to }}" data-target="{{ $r->target_percentage }}"><i class="fa-solid fa-eye"></i> View</button>
                                                    <button class="bl-mini b-edit" type="button" data-id="{{ $r->id }}" data-cat="{{ $r->category }}" data-from="{{ $r->range_from }}" data-to="{{ $r->range_to }}" data-target="{{ $r->target_percentage }}"><i class="fa-solid fa-pen"></i> Edit</button>
                                                    <button class="bl-mini del b-del" type="button" data-id="{{ $r->id }}" aria-label="Delete rule {{ $loop->iteration }}"><i class="fa-solid fa-trash"></i></button>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                            <div class="bl-tf"><span class="bl-count">{{ $total }}</span> Showing {{ $total }} {{ \Illuminate\Support\Str::plural('rule', $total) }}</div>
                        @endif
                    </div>
                </section>

                <section class="bl-card">
                    <div class="bl-how">
                        <h2><i class="fa-solid fa-book-open"></i> How It Works</h2>
                        <ol class="bl-steps">
                            <li><span class="n">1</span><div><b>Set the range of marks</b><span>Choose the percentage range to review.</span></div></li>
                            <li><span class="n">2</span><div><b>Define the target</b><span>Set the final percentage those students receive.</span></div></li>
                            <li><span class="n">3</span><div><b>Apply automatically</b><span>Results update when saved. Only the final percentage and grade change.</span></div></li>
                        </ol>
                        <svg class="bl-scales" aria-hidden="true"><use href="#bl-scales"/></svg>
                    </div>
                </section>
            </div>

            {{-- ============ Preview (shown on demand) ============ --}}
            <section class="bl-card" id="preview" style="display:none">
                <div class="bl-head"><span class="bl-ico"><i class="fa-solid fa-eye"></i></span><h2>Preview</h2><span class="sp"></span><span id="pv-sub" style="position:relative;z-index:1;font-size:13px;font-weight:600"></span></div>
                <div class="bl-body bl-scroll" style="max-height:360px;overflow:auto">
                    <table class="bl-table"><thead><tr><th>Student</th><th>Level</th><th>Current %</th></tr></thead><tbody id="pv-body"></tbody></table>
                </div>
            </section>

            {{-- ============ Students affected ============ --}}
            <section class="bl-card" id="adj-card">
                <div class="bl-head">
                    <span class="bl-ico"><i class="fa-solid fa-users"></i></span><h2>Students Affected by Borderline Rule</h2><span class="sp"></span>
                    @if ($adjCount > 5)
                        <button class="bl-white-btn" type="button" id="b-viewall"><span>View All</span> <i class="fa-solid fa-arrow-right"></i></button>
                    @endif
                </div>
                @if ($adjusted->isEmpty())
                    <div class="bl-empty"><div class="orb"><i class="fa-solid fa-users"></i></div><div><b>No students have been adjusted yet.</b><span>Adjusted students will appear here once the rule is applied.</span></div></div>
                @else
                    <div class="bl-body">
                        <p class="bl-muted" style="margin-bottom:12px">{{ $adjCount }} {{ \Illuminate\Support\Str::plural('student', $adjCount) }} passed with added marks in {{ $year }}</p>
                        <div class="bl-scroll">
                            <table class="bl-table">
                                <thead><tr><th>Student</th><th>Level</th><th>Original</th><th>Now</th><th>Grade</th><th>Flag</th></tr></thead>
                                <tbody>
                                    @foreach ($adjusted as $a)
                                        <tr class="bl-adj">
                                            <td style="color:var(--ink)"><b>{{ $a['name'] ?: '(no name)' }}</b><div class="bl-muted">{{ $a['id'] }}</div></td>
                                            <td><span class="bl-pill {{ $a['level'] === 'TH' ? 'lvl-th' : 'lvl-id' }}">{{ $a['level'] === 'TH' ? 'Thanawi' : 'Idaad' }}</span></td>
                                            <td>{{ $n($a['original']) }}%</td>
                                            <td><b>{{ $n($a['now']) }}%</b></td>
                                            <td>{{ $a['grade'] }}</td>
                                            <td><span class="bl-pill gold"><i class="fa-solid fa-plus" style="font-size:10px"></i> Passed · marks added</span></td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endif
            </section>
        </div>
    </div>
    <div class="bl-toast" id="toast"></div>
@endsection

@section('js')
    <script>
        (function () {
            const U = {
                preview: @json(route('marking.borderline.preview')), store: @json(route('marking.borderline.store')), apply: @json(route('marking.borderline.apply')),
                base: @json(url('marking/borderline'))
            };
            const CSRF = @json(csrf_token());
            const $ = (s) => document.querySelector(s);
            const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
            const fmt = (v) => String(parseFloat(v));
            let tt; function toast(m, t) { const e = $('#toast'); e.textContent = m; e.className = 'bl-toast show ' + (t || ''); clearTimeout(tt); tt = setTimeout(() => e.classList.remove('show'), 3500); }
            async function post(url, body) {
                const r = await fetch(url, { method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF }, body: JSON.stringify(body || {}) });
                let j = {}; try { j = await r.json(); } catch (e) { }
                if (!r.ok) throw new Error(j.message || (j.errors ? Object.values(j.errors)[0][0] : 'Request failed'));
                return j;
            }

            /* ---------- compact dropdowns (same as malpractice page) ---------- */
            const isMobile = () => window.innerWidth <= 640;
            const combos = [];
            const syncCombos = () => combos.forEach((c) => c.sync());
            // keepEmpty: lets an option with value "" (e.g. "Both levels") be shown and chosen
            function makeCombo(sel, searchable, keepEmpty) {
                const box = document.querySelector('.cb[data-for="' + sel.id + '"]');
                const input = box.querySelector('.cb-in'), pop = box.querySelector('.cb-pop');
                let hi = 0, rows = [];
                input.readOnly = !searchable; if (!searchable) input.setAttribute('inputmode', 'none'); else { input.setAttribute('inputmode', 'search'); input.setAttribute('enterkeyhint', 'done'); }
                const isOpen = () => box.classList.contains('open');
                const opts = () => [...sel.options].filter((o) => keepEmpty || o.value !== '').map((o) => ({ v: o.value, t: o.textContent }));
                const label = () => { const o = sel.options[sel.selectedIndex]; return o && (keepEmpty || o.value !== '') ? o.textContent : ''; };
                function sync() {
                    if (!isOpen()) input.value = label();
                    input.placeholder = (!keepEmpty && sel.options[0] && sel.options[0].value === '') ? sel.options[0].textContent : '';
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
            makeCombo($('#r-year'), false, false);
            makeCombo($('#r-level'), false, true);
            syncCombos();
            window.addEventListener('pageshow', syncCombos);

            const form = () => ({ year: +$('#r-year').value, level: $('#r-level').value || null, range_from: $('#r-from').value, range_to: $('#r-to').value, target_percentage: $('#r-target').value });
            const need = () => { const f = form(); if (f.range_from === '' || f.range_to === '' || f.target_percentage === '') { toast('Fill in the range and target', 'err'); return null; } return f; };

            /* ---------- live number-line visual ---------- */
            function draw() {
                const f = form(), viz = $('#viz'), hint = $('#hint');
                const a = parseFloat(f.range_from), b = parseFloat(f.range_to), t = parseFloat(f.target_percentage);
                if ([a, b, t].some(isNaN)) {
                    hint.textContent = 'Enter a range to see what this rule will do.';
                    viz.innerHTML = '<div class="bl-viz-empty">Your rule will be drawn here.</div>';
                    return;
                }
                const from = Math.min(a, b), to = Math.max(a, b);
                hint.innerHTML = 'This rule lifts students scoring <b>' + from + '% – ' + to + '%</b> to <b>' + t + '%</b>.';
                const lo0 = Math.min(from, t), hi0 = Math.max(to, t);
                const pad = Math.max(1.5, (hi0 - lo0) * 0.45);
                let lo = Math.max(0, Math.floor(lo0 - pad)), hi = Math.min(100, Math.ceil(hi0 + pad));
                if (hi - lo < 4) { hi = Math.min(100, lo + 4); lo = Math.max(0, hi - 4); }
                const pos = (v) => ((v - lo) / (hi - lo) * 100);
                const clampL = (v) => Math.min(94, Math.max(6, pos(v)));
                const step = Math.max(1, Math.ceil((hi - lo) / 9));
                let ticks = '';
                for (let v = lo; v <= hi; v += step) ticks += '<span class="bl-tick" style="left:' + pos(v) + '%">' + v + '</span>';
                let lift = '';
                if (t > to) lift = '<div class="bl-lift up" style="left:' + pos(to) + '%;width:' + (pos(t) - pos(to)) + '%"></div>';
                else if (t < from) lift = '<div class="bl-lift dn" style="left:' + pos(t) + '%;width:' + (pos(from) - pos(t)) + '%"></div>';
                viz.innerHTML =
                    '<div class="bl-track"></div>' + ticks + lift +
                    '<div class="bl-band" style="left:' + pos(from) + '%;width:' + Math.max(0, pos(to) - pos(from)) + '%"></div>' +
                    '<span class="bl-band-l" style="left:' + clampL((from + to) / 2) + '%">' + from + '% – ' + to + '%</span>' +
                    '<div class="bl-pin" style="left:' + pos(t) + '%"></div>' +
                    '<span class="bl-pin-l" style="left:' + clampL(t) + '%">Target ' + t + '%</span>';
            }
            ['#r-from', '#r-to', '#r-target'].forEach(s => $(s).addEventListener('input', draw));

            /* ---------- preview ---------- */
            async function runPreview(f) {
                try {
                    const j = await post(U.preview, f);
                    $('#preview').style.display = '';
                    $('#pv-sub').textContent = j.count + ' student(s) currently fall in ' + f.range_from + '–' + f.range_to + '%';
                    $('#pv-body').innerHTML = j.students.map(s => '<tr><td style="color:var(--ink)"><b>' + esc(s.name || '(no name)') + '</b><div class="bl-muted">' + esc(s.id) + '</div></td><td><span class="bl-pill ' + (s.level === 'TH' ? 'lvl-th' : 'lvl-id') + '">' + (s.level === 'TH' ? 'Thanawi' : 'Idaad') + '</span></td><td><b>' + esc(s.pct) + '%</b></td></tr>').join('') || '<tr><td colspan="3"><div class="bl-empty sm">Nobody falls in this range.</div></td></tr>';
                    $('#preview').scrollIntoView({ behavior: 'smooth' });
                } catch (e) { toast(e.message, 'err'); }
            }
            $('#b-preview').onclick = () => { const f = need(); if (f) runPreview(f); };

            /* ---------- edit mode: saves the new rule, then removes the old one ---------- */
            let editId = null;
            const setEdit = (id) => { editId = id; $('#edit-note').classList.toggle('on', !!id); $('#b-save-t').textContent = id ? 'Update Rule' : 'Save Rule'; };
            $('#b-cancel-edit').onclick = () => setEdit(null);
            document.querySelectorAll('.b-edit').forEach(b => b.onclick = () => {
                $('#r-level').value = b.dataset.cat || ''; syncCombos();
                $('#r-from').value = fmt(b.dataset.from); $('#r-to').value = fmt(b.dataset.to); $('#r-target').value = fmt(b.dataset.target);
                draw(); setEdit(b.dataset.id); window.scrollTo({ top: 0, behavior: 'smooth' });
            });
            document.querySelectorAll('.b-view').forEach(b => b.onclick = () => {
                $('#r-from').value = fmt(b.dataset.from); $('#r-to').value = fmt(b.dataset.to); $('#r-target').value = fmt(b.dataset.target); $('#r-level').value = b.dataset.cat || ''; syncCombos(); draw();
                runPreview({ year: +$('#r-year').value, level: b.dataset.cat || null, range_from: fmt(b.dataset.from), range_to: fmt(b.dataset.to), target_percentage: fmt(b.dataset.target) });
            });

            /* ---------- save / apply / toggle / delete ---------- */
            $('#b-save').onclick = async () => {
                const f = need(); if (!f) return;
                try {
                    await post(U.store, f);
                    if (editId) await post(U.base + '/' + editId + '/delete');
                    toast(editId ? 'Rule updated' : 'Rule saved', 'ok');
                    setTimeout(() => location.href = location.pathname + '?year=' + f.year, 600);
                } catch (e) { toast(e.message, 'err'); }
            };
            $('#b-apply').onclick = async () => {
                if (!confirm('Lift every saved result that falls inside an active rule?')) return;
                try { const j = await post(U.apply, { year: +$('#r-year').value }); toast(j.adjusted + ' student(s) adjusted', 'ok'); setTimeout(() => location.reload(), 900); } catch (e) { toast(e.message, 'err'); }
            };
            document.querySelectorAll('.b-toggle').forEach(b => b.onclick = async () => { try { await post(U.base + '/' + b.dataset.id + '/toggle'); location.reload(); } catch (e) { toast(e.message, 'err'); } });
            document.querySelectorAll('.b-del').forEach(b => b.onclick = async () => { if (!confirm('Delete this rule?')) return; try { await post(U.base + '/' + b.dataset.id + '/delete'); location.reload(); } catch (e) { toast(e.message, 'err'); } });

            const va = $('#b-viewall');
            if (va) va.onclick = () => { const c = $('#adj-card'); c.classList.toggle('bl-adj-all'); va.querySelector('span').textContent = c.classList.contains('bl-adj-all') ? 'Show less' : 'View All'; };

            draw();
        })();
    </script>
@endsection