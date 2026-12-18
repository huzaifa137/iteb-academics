@extends('layouts-side-bar.master')

@section('css')
    @include('marking._styles')
    <style>
        .mp { --deep: #064e3b; --deep2: #0b7a52; --red2: #b42318; --soft: #f4f8f6; }

        /* SweetAlert must sit above the sidebar and header */
        .swal2-container { z-index: 10000; }

        /* ---------- title + nav pills ---------- */
        .mp-title { display: flex; align-items: center; gap: 14px; margin: 2px 0 16px; flex-wrap: wrap; }
        .mp-title .ti { width: 48px; height: 48px; border-radius: 15px; background: linear-gradient(135deg, #0b7a52, #064e3b); color: #fff; display: flex; align-items: center; justify-content: center; font-size: 20px; box-shadow: 0 10px 22px rgba(6, 78, 59, .3); }
        .mp-title h1 { margin: 0; font-size: 26px; font-weight: 800; letter-spacing: -.01em; color: #0f1f3d; }
        .mp-title p { margin: 2px 0 0; color: var(--mute); font-weight: 600; font-size: 14px; }
        .mp .mk-nav { background: rgba(255, 255, 255, .7); padding: 10px; border-radius: 99px; box-shadow: 0 8px 22px rgba(15, 31, 61, .07); width: fit-content; max-width: 100%; margin-bottom: 18px; }
        .mp .mk-nav a { padding: 8px 20px 8px 10px; font-size: 15px; font-weight: 800; border: 0; box-shadow: 0 3px 10px rgba(15, 31, 61, .08); }
        .mp .mk-nav a i { width: 30px; height: 30px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; background: #dff5e8; color: #16a34a; font-size: 14px; }
        .mp .mk-nav a.on { background: linear-gradient(120deg, #064e3b, #0b7a52); box-shadow: 0 10px 22px rgba(6, 78, 59, .35), 0 3px 0 #19e08a; }
        .mp .mk-nav a.on i { background: rgba(255, 255, 255, .2); color: #fff; }

        /* ---------- filter bar (same stepper + dropdowns as Marks Entry) ---------- */
        .mp *, .mp *::before, .mp *::after { box-sizing: border-box; }
        .en-steps { --deep: #0a5233; --deep2: #138050; display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)) auto; gap: 0; align-items: center; background: #fff; border: 1px solid var(--line); border-radius: 22px; padding: 14px; box-shadow: 0 10px 28px rgba(15, 31, 61, .07); position: relative; z-index: 40; }
        .mk-step { position: relative; display: flex; align-items: center; gap: 12px; padding: 6px 26px 6px 10px; min-width: 0; }
        .mk-step .no { flex: none; display: inline-flex; width: 38px; height: 38px; border-radius: 50%; background: linear-gradient(135deg, #1a9a5f, var(--deep)); color: #fff; font-size: 16px; font-weight: 800; align-items: center; justify-content: center; box-shadow: 0 6px 14px rgba(10, 82, 51, .3); transition: .2s; }
        .mk-step.off .no { background: #cfd8d3; box-shadow: none; }
        .mk-step .ic { flex: none; font-size: 22px; color: var(--deep2); width: 26px; text-align: center; }
        .mk-step.off .ic { color: #b6c2bb; }
        .mk-step .bd { min-width: 0; flex: 1; }
        .mk-step .bd > label { display: block; margin: 0 0 1px; font-size: 11px; font-weight: 800; letter-spacing: .05em; text-transform: uppercase; color: var(--mute); }
        .cb-src { display: none !important; }

        /* ---------- compact searchable dropdown ---------- */
        .cb { position: relative; scroll-margin-top: 96px; }
        .cb-in { width: 100%; height: 36px; border: 0; border-bottom: 2px solid #dfe8e3; border-radius: 0; background: transparent; padding: 0 24px 0 0; font-weight: 700; font-size: 14px; color: #0f1f3d; text-overflow: ellipsis; cursor: pointer; transition: border-color .15s; }
        .cb-in:focus { outline: 0; border-bottom-color: var(--g); cursor: text; }
        .cb-in[readonly]:focus { cursor: pointer; }
        .cb-in:disabled { color: #9aa8a0; border-bottom-style: dashed; cursor: not-allowed; background: transparent; }
        .cb-in::placeholder { color: #6f7f76; font-weight: 700; opacity: 1; }
        .cb-ar { position: absolute; right: 2px; top: 50%; transform: translateY(-50%); pointer-events: none; color: #7b8a82; font-size: 12px; transition: transform .2s; }
        .cb.open .cb-ar { transform: translateY(-50%) rotate(180deg); }
        .cb-pop { display: none; position: absolute; left: 0; top: calc(100% + 8px); width: max(100%, 330px); max-width: min(400px, calc(100vw - 28px)); max-height: 280px; overflow-y: auto; background: #fff; border: 1px solid #cfe0d5; border-radius: 14px; box-shadow: 0 18px 40px rgba(15, 31, 61, .24); padding: 6px; z-index: 90; overscroll-behavior: contain; -webkit-overflow-scrolling: touch; }
        .cb.open .cb-pop { display: block; }
        .cb.up .cb-pop { top: auto; bottom: calc(100% + 8px); }
        .cb.r .cb-pop { left: auto; right: 0; }
        .cb-opt { display: flex; align-items: center; gap: 10px; padding: 10px 12px; border-radius: 10px; font-size: 14px; font-weight: 600; cursor: pointer; line-height: 1.3; color: #0f1f3d; }
        .cb-opt.hi, .cb-opt:hover { background: #e8f6ee; }
        .cb-opt.sel { color: var(--deep); font-weight: 800; }
        .cb-opt i { margin-left: auto; color: #16a34a; font-size: 12px; flex: none; }
        .cb-opt span { min-width: 0; overflow-wrap: anywhere; }
        .cb-none { padding: 16px 10px; text-align: center; color: var(--mute); font-size: 13px; }
        .cb-cnt { padding: 3px 12px 6px; font-size: 11px; font-weight: 800; letter-spacing: .05em; text-transform: uppercase; color: #7b8a82; }
        .mk-step:nth-child(-n+2)::after { content: ""; position: absolute; right: 2px; top: 50%; width: 22px; height: 2px; background: linear-gradient(90deg, var(--g), #9ad3ae); transform: translateY(-50%); }
        .mk-step:nth-child(-n+2)::before { content: ""; position: absolute; right: 2px; top: 50%; border: 5px solid transparent; border-left: 7px solid #9ad3ae; transform: translate(6px, -50%); }
        .mp-load { display: inline-flex; align-items: center; justify-content: center; gap: 10px; padding: 0 24px; border: 0; border-radius: 16px; background: linear-gradient(120deg, #0b7a52, #064e3b); color: #fff; font-weight: 800; font-size: 16px; cursor: pointer; box-shadow: 0 12px 24px rgba(6, 78, 59, .32); transition: .15s; min-height: 52px; }
        .mp-load:hover { filter: brightness(1.08); transform: translateY(-1px); }

        /* ---------- two columns ---------- */
        .mp-grid { display: grid; grid-template-columns: minmax(0, 440px) minmax(0, 1fr); gap: 20px; margin-top: 20px; align-items: start; }
        .mp-card { background: #fff; border: 1px solid var(--line); border-radius: 22px; box-shadow: 0 10px 28px rgba(15, 31, 61, .07); overflow: hidden; }
        .mp-head { display: flex; align-items: center; gap: 14px; padding: 16px 20px; color: #fff; background: linear-gradient(120deg, #064e3b, #0b7a52 75%, #138a5f); position: relative; overflow: hidden; flex-wrap: wrap; }
        .mp-head::after { content: ""; position: absolute; right: -40px; top: -70px; width: 220px; height: 220px; border-radius: 50%; background: radial-gradient(circle, rgba(255, 255, 255, .15), transparent 70%); pointer-events: none; }
        .mp-head .hi { flex: none; font-size: 30px; position: relative; color: #fff; }
        .mp-head .hi.y { color: #fcd34d; }
        .mp-head .tx { flex: 1; min-width: 0; position: relative; }
        .mp-head h3 { margin: 0; font-size: 21px; font-weight: 800; color: #fff; }
        .mp-head p { margin: 2px 0 0; font-size: 13px; opacity: .92; font-weight: 500; }
        .mp-chip { position: relative; display: inline-flex; align-items: center; padding: 8px 16px; border-radius: 99px; background: #e4f7ec; color: #064e3b; font-weight: 800; font-size: 13.5px; white-space: nowrap; }

        /* students */
        .mp-flag { display: flex; align-items: center; gap: 12px; width: calc(100% - 32px); margin: 16px 16px 0; padding: 14px 18px; border: 0; border-radius: 16px; background: linear-gradient(120deg, #fde8e8, #fbd0d0); color: #8a1c14; font-weight: 800; font-size: 17px; cursor: not-allowed; opacity: .75; transition: .2s; text-align: left; }
        .mp-flag .sh { width: 38px; height: 38px; border-radius: 12px; background: #fff; display: flex; align-items: center; justify-content: center; color: #d92d20; font-size: 17px; box-shadow: 0 4px 10px rgba(217, 45, 32, .2); }
        .mp-flag .ch { margin-left: auto; }
        .mp-flag.on { cursor: pointer; opacity: 1; background: linear-gradient(120deg, #e5483b, #b42318); color: #fff; box-shadow: 0 12px 24px rgba(180, 35, 24, .35); }
        .mp-flag.on .sh { background: rgba(255, 255, 255, .2); color: #fff; box-shadow: none; }
        .mp-flag.on:hover { filter: brightness(1.07); }
        .mp-search { display: flex; align-items: center; gap: 10px; margin: 14px 16px 0; padding: 0 14px; border: 1.5px solid #dbe5ee; border-radius: 14px; background: var(--soft); transition: .15s; }
        .mp-search:focus-within { border-color: var(--g); background: #fff; box-shadow: 0 0 0 3px rgba(40, 124, 68, .14); }
        .mp-search i { color: #64748b; } .mp-search input { flex: 1; min-width: 0; border: 0; outline: 0; background: transparent; height: 46px; font-size: 15px; }
        .mp-bulk { display: flex; align-items: center; justify-content: space-between; gap: 10px; margin: 12px 16px 0; padding: 8px 12px; font-size: 13px; font-weight: 700; color: #475569; }
        .mp-bulk label { display: inline-flex; align-items: center; gap: 10px; margin: 0; cursor: pointer; }
        .mp-cb { width: 20px; height: 20px; accent-color: #d92d20; cursor: pointer; flex: none; }
        .mp-list { max-height: 440px; overflow-y: auto; padding: 0 10px 10px; scrollbar-width: thin; scrollbar-color: #cbd5d0 transparent; }
        .mp-tr { display: flex; align-items: center; gap: 14px; padding: 12px 12px; border-radius: 14px; border: 1.5px solid transparent; transition: .12s; cursor: pointer; }
        .mp-tr + .mp-tr { margin-top: 2px; }
        .mp-tr:hover { background: var(--soft); }
        .mp-tr .nm { flex: 1; min-width: 0; font-weight: 700; font-size: 15px; color: #0f1f3d; word-break: break-all; }
        .mp-tr .pl { flex: none; }
        .pill2 { display: inline-flex; align-items: center; gap: 6px; padding: 5px 14px; border-radius: 99px; font-size: 12.5px; font-weight: 800; white-space: nowrap; }
        .pill2.clear { background: #eef2f6; color: #334155; } .pill2.sel { background: #d4f4e0; color: #0a5233; display: none; } .pill2.bad { background: #fee2e2; color: #991b1b; }
        .mp-tr.sel { background: linear-gradient(90deg, #dff6e8, #eefaf2); border-color: #9ad3ae; }
        .mp-tr.sel .pill2.clear { display: none; } .mp-tr.sel .pill2.sel { display: inline-flex; }
        .mp-tr.cheat { background: #fff4f3; }
        .mp-tr.cheat .nm { color: #b42318; }
        .mp-foot { display: flex; align-items: center; gap: 12px; margin: 4px 16px 16px; padding: 14px 16px; border-radius: 14px; background: #e8f0fe; color: #1e3a8a; font-weight: 700; font-size: 14px; }
        .mp-foot i { color: #2563eb; font-size: 20px; }
        .mp-empty { text-align: center; padding: 46px 18px; color: var(--mute); }
        .mp-empty i { display: block; font-size: 48px; color: #cfdad3; margin-bottom: 12px; }
        .mp-empty b { display: block; color: #1e293b; font-size: 16px; margin-bottom: 3px; }

        /* cases */
        .mp-cases { padding: 16px; display: grid; gap: 14px; max-height: 520px; overflow-y: auto; scrollbar-width: thin; scrollbar-color: #cbd5d0 transparent; }
        .mp-case { position: relative; display: flex; align-items: center; gap: 18px; flex-wrap: wrap; padding: 18px 20px 18px 24px; border-radius: 18px; background: linear-gradient(120deg, #fff0ef, #fde3e1); border: 1px solid #f6c9c5; overflow: hidden; }
        .mp-case::before { content: ""; position: absolute; left: 0; top: 0; bottom: 0; width: 6px; background: linear-gradient(180deg, #e5483b, #b42318); }
        .mp-av { flex: none; width: 70px; height: 70px; border-radius: 50%; background: #fff; border: 3px solid #fff; box-shadow: 0 0 0 3px #e5483b, 0 10px 20px rgba(180, 35, 24, .2); display: flex; align-items: center; justify-content: center; color: #d92d20; font-size: 28px; }
        .mp-cb2 { flex: 1; min-width: 220px; }
        .mp-cb2 .top { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; }
        .mp-cb2 b.id { font-size: 21px; font-weight: 800; color: #0f1f3d; word-break: break-all; line-height: 1.2; }
        .badge-ch { display: inline-flex; align-items: center; gap: 8px; padding: 6px 14px; border-radius: 99px; background: #fff; color: #9a1b12; font-weight: 800; font-size: 13px; box-shadow: 0 4px 10px rgba(180, 35, 24, .15); }
        .badge-ch i { color: #d92d20; }
        .pens { display: flex; gap: 6px; flex-wrap: wrap; margin: 10px 0 0; }
        .pen { display: inline-flex; align-items: center; padding: 4px 12px; border-radius: 99px; background: rgba(255, 255, 255, .75); border: 1px solid #f3b8b2; color: #912018; font-size: 12.5px; font-weight: 800; }
        .rs { margin: 8px 0 0; color: #7a2a24; font-size: 13.5px; font-style: italic; font-weight: 600; }
        .mt { display: flex; align-items: center; gap: 9px; margin-top: 10px; padding-top: 10px; border-top: 1px solid rgba(180, 35, 24, .15); color: #475569; font-weight: 700; font-size: 13.5px; }
        .mt i { color: #64748b; }
        .mt.ok i { color: #16a34a; }
        .rv { flex: none; display: inline-flex; align-items: center; gap: 9px; height: 48px; padding: 0 22px; border-radius: 14px; border: 2px solid #2563eb; background: #fff; color: #1d4ed8; font-weight: 800; font-size: 15px; cursor: pointer; transition: .15s; }
        .rv:hover { background: #2563eb; color: #fff; }
        .mp-none { text-align: center; padding: 46px 18px; color: var(--mute); }
        .mp-none i { font-size: 52px; color: #bfe3cc; display: block; margin-bottom: 12px; }
        .mp-none b { display: block; color: #1e293b; font-size: 17px; margin-bottom: 3px; }

        /* banner */
        .mp-banner { position: relative; overflow: hidden; margin-top: 20px; border-radius: 22px; min-height: 190px; display: flex; align-items: center; padding: 24px 28px 24px 230px; background: linear-gradient(110deg, #d8f0ee 0%, #e7f6ef 55%, #cdeee0 100%); border: 1px solid #d3e9df; box-shadow: 0 10px 28px rgba(15, 31, 61, .07); }
        .mp-banner h4 { margin: 0 0 6px; font-size: 24px; font-weight: 800; color: #0f2a3d; }
        .mp-banner p { margin: 0; max-width: 360px; font-size: 15.5px; line-height: 1.5; color: #1e3a4a; font-weight: 500; }
        .mp-banner .art { position: absolute; left: 28px; bottom: 16px; width: 190px; height: 150px; }
        .mp-banner .sky { position: absolute; right: 0; bottom: 0; width: 46%; height: 100%; opacity: .95; }
        .mp-banner .wave { position: absolute; left: 0; right: 0; bottom: 0; height: 40px; }

        /* ---------- modal ---------- */
        .mp-modal { position: fixed; inset: 0; background: rgba(15, 23, 42, .6); backdrop-filter: blur(3px); display: none; align-items: center; justify-content: center; z-index: 9990; padding: 16px; }
        .mp-modal.on { display: flex; }
        .mp-box { background: #fff; border-radius: 24px; width: 560px; max-width: 100%; max-height: 92vh; overflow: hidden; display: flex; flex-direction: column; box-shadow: 0 30px 70px rgba(15, 23, 42, .4); }
        .mp-box .hd { display: flex; align-items: center; gap: 14px; padding: 18px 22px; background: linear-gradient(120deg, #b42318, #e5483b); color: #fff; }
        .mp-box .hd .si { width: 44px; height: 44px; border-radius: 14px; background: rgba(255, 255, 255, .2); display: flex; align-items: center; justify-content: center; font-size: 20px; }
        .mp-box .hd b { flex: 1; font-size: 19px; font-weight: 800; line-height: 1.25; }
        .mp-box .hd small { display: block; font-size: 12.5px; font-weight: 600; opacity: .9; }
        .mp-x { width: 36px; height: 36px; border-radius: 11px; border: 0; background: rgba(255, 255, 255, .2); color: #fff; cursor: pointer; }
        .mp-x:hover { background: rgba(255, 255, 255, .35); }
        .mp-box .bd { padding: 20px 22px; overflow-y: auto; }
        .mp-box .ft { padding: 16px 22px; border-top: 1px solid var(--line); display: flex; justify-content: flex-end; gap: 12px; background: #fafbfc; }
        .mp-opt { display: flex; gap: 14px; align-items: flex-start; padding: 14px 16px; border: 2px solid var(--line); border-radius: 16px; cursor: pointer; margin-bottom: 12px; transition: .15s; }
        .mp-opt:hover { border-color: #f0b3ae; }
        .mp-opt.on { border-color: #d92d20; background: #fff5f4; box-shadow: 0 6px 16px rgba(217, 45, 32, .12); }
        .mp-opt input { margin-top: 5px; accent-color: #d92d20; width: 18px; height: 18px; }
        .mp-opt .oi { flex: none; width: 40px; height: 40px; border-radius: 12px; background: #fee2e2; color: #d92d20; display: flex; align-items: center; justify-content: center; }
        .mp-opt b { display: block; font-size: 15.5px; color: #0f1f3d; } .mp-opt .mk-muted { display: block; margin-top: 2px; line-height: 1.4; }
        .mp-subjects { display: none; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 8px; max-height: 210px; overflow: auto; border: 1.5px dashed #f0b3ae; border-radius: 14px; padding: 12px; margin: -2px 0 14px; background: #fffafa; }
        .mp-subjects.on { display: grid; }
        .mp-subjects label { display: flex; align-items: center; gap: 10px; padding: 9px 12px; border-radius: 11px; background: #fff; border: 1.5px solid var(--line); font-size: 13.5px; font-weight: 700; cursor: pointer; margin: 0; transition: .12s; }
        .mp-subjects label:has(input:checked) { border-color: #d92d20; background: #fee9e7; color: #912018; }
        .mp-subjects input { accent-color: #d92d20; width: 17px; height: 17px; flex: none; }
        .mp-sw { display: flex; align-items: center; gap: 14px; margin-top: 16px; padding: 14px 16px; border-radius: 14px; background: var(--soft); cursor: pointer; }
        .mp-sw input { display: none; }
        .mp-sw i.tg { flex: none; width: 44px; height: 26px; border-radius: 99px; background: #cbd5e1; position: relative; transition: .2s; }
        .mp-sw i.tg::after { content: ""; position: absolute; left: 3px; top: 3px; width: 20px; height: 20px; border-radius: 50%; background: #fff; transition: .2s; box-shadow: 0 1px 3px rgba(0, 0, 0, .3); }
        .mp-sw input:checked + i.tg { background: #d92d20; } .mp-sw input:checked + i.tg::after { left: 21px; }
        .mp-sw b { display: block; font-size: 14.5px; } .mp-sw small { color: var(--mute); font-weight: 600; font-size: 12.5px; }
        .mp-btn { height: 48px; padding: 0 24px; border-radius: 14px; border: 1.5px solid var(--line); background: #fff; font-weight: 800; font-size: 15px; cursor: pointer; color: #334155; }
        .mp-btn:hover { border-color: #94a3b8; }
        .mp-btn.go { background: linear-gradient(120deg, #e5483b, #b42318); color: #fff; border-color: #b42318; display: inline-flex; align-items: center; gap: 9px; box-shadow: 0 10px 20px rgba(180, 35, 24, .3); }
        .mp-btn.go:disabled { opacity: .6; cursor: wait; }

        @media (max-width: 1100px) {
            .mp-grid { grid-template-columns: 1fr; }
            .en-steps { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px 0; }
            .mk-step:nth-child(2)::after, .mk-step:nth-child(2)::before { display: none; }
        }
        @media (max-width: 640px) {
            .en-steps { grid-template-columns: minmax(0, 1fr); gap: 0; padding: 6px 12px 12px; border-radius: 18px; }
            .mk-step::after, .mk-step::before { display: none !important; }
            .mk-step { padding: 8px 0; gap: 10px; }
            .mk-step .no { width: 32px; height: 32px; font-size: 14px; } .mk-step .ic { display: none; }
            .cb-pop { width: 100%; max-width: none; }
            .mp-load { margin-top: 8px; min-height: 50px; }
        }
        @media (max-width: 760px) {
            .mp .mk-nav { border-radius: 22px; } .mp .mk-nav a { padding: 8px 14px 8px 8px; font-size: 13.5px; }
            .mp-title h1 { font-size: 21px; }
            .mp-banner { padding: 22px 20px 100px; } .mp-banner .art { left: 50%; transform: translateX(-50%); bottom: 4px; width: 120px; height: 90px; } .mp-banner .sky { opacity: .4; width: 100%; }
            .mp-case { padding: 16px 14px 16px 20px; } .rv { width: 100%; justify-content: center; } .mp-cb2 b.id { font-size: 17px; }
        }
    </style>
@endsection

@section('content')
    <div class="side-app">
        <div class="mk-wrap mp">
            <div class="mp-title">
                <div class="ti"><i class="fa-solid fa-user-slash"></i></div>
                <div><h1>Marking Center</h1><p>Manage Marks, Handle Malpractice &amp; Ensure Integrity</p></div>
            </div>

            @include('marking._nav', ['active' => 'malpractice'])

            {{-- ===== filter bar ===== --}}
            <form class="en-steps" method="GET" action="{{ route('marking.malpractice') }}">
                <div class="mk-step"><span class="no">1</span><i class="ic fa-regular fa-calendar-days"></i>
                    <div class="bd"><label for="in-year">Select year</label>
                        <div class="cb" data-for="f-year"><input class="cb-in" id="in-year" autocomplete="off" aria-label="Select year"><i class="fa-solid fa-chevron-down cb-ar"></i><div class="cb-pop"></div></div>
                        <select id="f-year" class="cb-src" name="year">@foreach ($years as $y)<option value="{{ $y }}" @selected($y == $year)>{{ $y }}</option>@endforeach</select></div></div>
                <div class="mk-step"><span class="no">2</span><i class="ic fa-solid fa-school"></i>
                    <div class="bd"><label for="in-school">Select school</label>
                        <div class="cb" data-for="f-school"><input class="cb-in" id="in-school" autocomplete="off" aria-label="Select school"><i class="fa-solid fa-chevron-down cb-ar"></i><div class="cb-pop"></div></div>
                        <select id="f-school" class="cb-src" name="school">
                            <option value="">Select school</option>
                            @foreach ($schools as $s)<option value="{{ $s['number'] }}" @selected($s['number'] === $school)>{{ $s['number'] }} — {{ $s['name'] }}</option>@endforeach
                        </select></div></div>
                <div class="mk-step"><span class="no">3</span><i class="ic fa-solid fa-layer-group"></i>
                    <div class="bd"><label for="in-level">Select level</label>
                        <div class="cb" data-for="f-level"><input class="cb-in" id="in-level" autocomplete="off" aria-label="Select level"><i class="fa-solid fa-chevron-down cb-ar"></i><div class="cb-pop"></div></div>
                        <select id="f-level" class="cb-src" name="level"><option value="TH" @selected($level === 'TH')>Thanawi</option><option value="ID" @selected($level === 'ID')>Idaad</option></select></div></div>
                <button class="mp-load" type="submit"><i class="fa-solid fa-magnifying-glass"></i> Load Students</button>
            </form>

            <div class="mp-grid">
                {{-- ===== students ===== --}}
                <div class="mp-card">
                    <div class="mp-head">
                        <i class="fa-solid fa-users hi"></i>
                        <div class="tx"><h3>Students</h3><p>Tick the students who copied, then choose the penalty.</p></div>
                    </div>

                    <button class="mp-flag" type="button" id="b-flag" disabled>
                        <span class="sh"><i class="fa-solid fa-shield-halved"></i></span>
                        <span>Mark as cheated ( <span id="n-sel">0</span> )</span>
                        <i class="fa-solid fa-chevron-right ch"></i>
                    </button>

                    @if ($school === '')
                        <div class="mp-empty"><i class="fa-solid fa-school"></i><b>Choose a school</b>Pick a school above and press Load Students.</div>
                    @else
                        <div class="mp-search"><i class="fa-solid fa-magnifying-glass"></i><input id="f-search" type="search" placeholder="Search registration number..." autocomplete="off"></div>
                        <div class="mp-bulk"><label><input type="checkbox" class="mp-cb" id="all"> Select all shown</label><span id="shown">{{ count($students) }} shown</span></div>
                        <div class="mp-list" id="tbl">
                            @forelse ($students as $s)
                                <div class="mp-tr {{ $s['case'] ? 'cheat' : '' }}" data-s="{{ strtolower($s['id']) }}">
                                    <input type="checkbox" class="mp-cb row" value="{{ $s['id'] }}">
                                    <span class="nm">{{ $s['id'] }}</span>
                                    <span class="pl">
                                        @if ($s['case'] === 'all') <span class="pill2 bad"><i class="fa-solid fa-shield-halved"></i> Cheated · all</span>
                                        @elseif (is_array($s['case'])) <span class="pill2 bad"><i class="fa-solid fa-shield-halved"></i> Cheated · {{ count($s['case']) }} subject(s)</span>
                                        @else <span class="pill2 clear">Clear</span><span class="pill2 sel"><i class="fa-solid fa-circle-check"></i> Selected</span> @endif
                                    </span>
                                </div>
                            @empty
                                <div class="mp-empty"><i class="fa-solid fa-user-slash"></i><b>No students found</b>There are no students for this school and level.</div>
                            @endforelse
                        </div>
                        <div class="mp-foot"><i class="fa-solid fa-circle-info"></i> {{ count($students) }} student{{ count($students) === 1 ? '' : 's' }} loaded</div>
                    @endif
                </div>

                {{-- ===== active cases + banner ===== --}}
                <div>
                    <div class="mp-card">
                        <div class="mp-head">
                            <i class="fa-solid fa-triangle-exclamation hi y"></i>
                            <div class="tx"><h3>Active Cases</h3><p>Students marked for malpractice or other issues</p></div>
                            <span class="mp-chip">{{ $cases->count() }} student(s) &bull; {{ $year }} - {{ $level === 'TH' ? 'Thanawi' : 'Idaad' }}</span>
                        </div>
                        @if ($cases->isEmpty())
                            <div class="mp-none"><i class="fa-solid fa-shield-heart"></i><b>No malpractice cases recorded</b>Everything is clear for this year and level.</div>
                        @else
                            <div class="mp-cases">
                                @foreach ($cases as $c)
                                    <div class="mp-case" id="case-{{ $c['id'] }}">
                                        <div class="mp-av"><i class="fa-solid fa-user-shield"></i></div>
                                        <div class="mp-cb2">
                                            <div class="top"><b class="id">{{ $c['student_id'] }}</b><span class="badge-ch"><i class="fa-solid fa-shield-halved"></i> Marked as Cheated</span></div>
                                            <div class="pens">
                                                @if ($c['scope'] === 'all') <span class="pen">All subjects cancelled</span>
                                                @else @foreach ($c['subjects'] as $n)<span class="pen">{{ $n }}</span>@endforeach @endif
                                            </div>
                                            @if ($c['reason'])<p class="rs">“{{ $c['reason'] }}”</p>@endif
                                            <div class="mt {{ $c['withhold'] ? '' : 'ok' }}"><i class="fa-regular fa-clock"></i> {{ $c['withhold'] ? 'Passlip & Certificate withheld' : 'Documents still issued' }} &bull; {{ $c['when'] }}</div>
                                        </div>
                                        <button class="rv b-revoke" data-id="{{ $c['id'] }}" type="button"><i class="fa-solid fa-rotate-left"></i> Revoke</button>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    <div class="mp-banner">
                        <svg class="art" viewBox="0 0 190 150" aria-hidden="true">
                            <rect x="6" y="30" width="26" height="108" rx="5" fill="#0b6b47"/>
                            <rect x="30" y="14" width="104" height="124" rx="8" fill="#fff" stroke="#cfe3ee" stroke-width="2"/>
                            <rect x="44" y="32" width="56" height="8" rx="4" fill="#8db7e8"/><rect x="44" y="50" width="76" height="6" rx="3" fill="#cfe0f3"/><rect x="44" y="64" width="70" height="6" rx="3" fill="#cfe0f3"/><rect x="44" y="78" width="76" height="6" rx="3" fill="#cfe0f3"/><rect x="44" y="92" width="46" height="6" rx="3" fill="#cfe0f3"/>
                            <path d="M132 62 l32 12 v30 c0 20 -14 34 -32 42 c-18 -8 -32 -22 -32 -42 v-30 z" fill="#0b7a52" stroke="#fff" stroke-width="4"/>
                            <path d="M118 104 l11 11 l21 -24" fill="none" stroke="#fff" stroke-width="7" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                        <div style="position:relative;z-index:2"><h4>Ensure Fairness &amp; Integrity</h4><p>Handle malpractice cases with confidence and maintain the credibility of your results.</p></div>
                        <svg class="sky" viewBox="0 0 400 190" preserveAspectRatio="xMaxYMax meet" aria-hidden="true">
                            <g fill="#2f9a6d" opacity=".55">
                                <rect x="40" y="70" width="10" height="120"/><path d="M45 40 l7 30 h-14 z"/>
                                <path d="M110 190 v-70 a42 42 0 0 1 84 0 v70 z"/><rect x="148" y="52" width="4" height="26"/><circle cx="150" cy="48" r="5"/>
                                <rect x="210" y="96" width="70" height="94"/><path d="M215 96 a30 30 0 0 1 60 0 z"/>
                                <rect x="312" y="50" width="12" height="140"/><path d="M318 18 l9 32 h-18 z"/>
                                <path d="M340 190 v-50 a28 28 0 0 1 56 0 v50 z"/>
                            </g>
                            <g fill="#0b6b47"><path d="M0 190 v-30 q80 -30 170 -8 t230 -12 v50 z"/></g>
                        </svg>
                        <svg class="wave" viewBox="0 0 800 40" preserveAspectRatio="none" aria-hidden="true"><path d="M0 40 V26 Q200 4 420 24 T800 10 V40 Z" fill="#d9b44a" opacity=".85"/><path d="M0 40 V32 Q220 14 430 30 T800 20 V40 Z" fill="#0b6b47"/></svg>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- ===== penalty modal ===== --}}
    <div class="mp-modal" id="modal">
        <div class="mp-box">
            <div class="hd"><div class="si"><i class="fa-solid fa-gavel"></i></div><b>Penalty for <span id="m-n">0</span> student(s)<small>Choose how the marks are treated</small></b><button class="mp-x" type="button" id="m-x"><i class="fa-solid fa-xmark"></i></button></div>
            <div class="bd">
                <label class="mp-opt on" id="o-all"><input type="radio" name="scope" value="all" checked>
                    <span class="oi"><i class="fa-solid fa-ban"></i></span>
                    <span><b>Cancel all subjects</b><span class="mk-muted">Every paper scores 0 and shows in red. Results show “Cheated exam” in the school portal and the student is skipped when printing passlips and certificates.</span></span></label>
                <label class="mp-opt" id="o-sub"><input type="radio" name="scope" value="subjects">
                    <span class="oi"><i class="fa-solid fa-list-check"></i></span>
                    <span><b>Cancel selected subjects only</b><span class="mk-muted">Only the ticked papers score 0 and show in red.</span></span></label>
                <div class="mp-subjects" id="subjects">
                    @foreach ($papers as $p)<label><input type="checkbox" class="sub" value="{{ $p['id'] }}"><span dir="auto">{{ $p['code'] ? $p['code'] . ' — ' : '' }}{{ !empty($p['name_ar']) ? $p['name_ar'] . ' (' . $p['name'] . ')' : $p['name'] }}</span></label>@endforeach
                </div>
                <label class="mk-label">Reason (optional)</label>
                <input class="mk-input" id="reason" maxlength="500" placeholder="e.g. Same answers copied in Fiqh paper 1">
                <label class="mp-sw"><input type="checkbox" id="withhold" checked><i class="tg"></i><span><b>Withhold passlip and certificate</b><small>The student is skipped when documents are printed.</small></span></label>
            </div>
            <div class="ft"><button class="mp-btn" type="button" id="m-cancel">Cancel</button><button class="mp-btn go" type="button" id="m-go"><i class="fa-solid fa-gavel"></i> Apply penalty</button></div>
        </div>
    </div>
    <div class="mk-toast" id="toast"></div>
@endsection

@section('js')
    <script>
        (function () {
            const URL_FLAG = @json(route('marking.malpractice.flag'));
            const URL_REVOKE = @json(url('marking/malpractice'));
            const CSRF = @json(csrf_token());
            const $ = (s) => document.querySelector(s);
            const rows = () => [...document.querySelectorAll('.row')];
            let tt; function toast(m, t) { const e = $('#toast'); e.textContent = m; e.className = 'mk-toast show ' + (t || ''); clearTimeout(tt); tt = setTimeout(() => e.classList.remove('show'), 3500); }
            async function post(url, body) {
                const r = await fetch(url, { method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF }, body: JSON.stringify(body || {}) });
                let j = {}; try { j = await r.json(); } catch (e) { }
                if (!r.ok) throw new Error(j.message || (j.errors ? Object.values(j.errors)[0][0] : 'Request failed'));
                return j;
            }

            const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
            const isMobile = () => window.innerWidth <= 640;

            /* ---------- compact, typeable dropdowns (replace the full-screen native selects) ---------- */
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
                const rank = (t, term) => { if (!term) return 0; const s = t.toLowerCase(); if (s.startsWith(term)) return 0; if ((' ' + s).indexOf(' ' + term) !== -1 || s.indexOf('— ' + term) !== -1) return 1; return s.indexOf(term) !== -1 ? 2 : -1; };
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
                    if (!isMobile() && rect.left + 340 > window.innerWidth - 12) box.classList.add('r');
                }
                function openPop() {
                    if (sel.disabled || isOpen()) return;
                    combos.forEach((c) => { if (c.box !== box) c.close(); });
                    box.classList.add('open'); input.dataset.typed = '0';
                    if (searchable) input.select();
                    draw(); place();
                    if (isMobile() && searchable) setTimeout(() => { box.scrollIntoView({ block: 'start', behavior: 'smooth' }); setTimeout(place, 350); }, 60);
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
                const api2 = { box, sync, close: closePop };
                combos.push(api2); return api2;
            }
            ['year', 'school', 'level'].forEach((k) => makeCombo($('#f-' + k), k === 'school'));
            syncCombos();
            window.addEventListener('pageshow', syncCombos);

            // SweetAlert2: uses your layout's copy if present, otherwise loads it
            function loadSwal() {
                if (window.Swal) return Promise.resolve(window.Swal);
                return new Promise((resolve, reject) => {
                    const s = document.createElement('script');
                    s.src = 'https://cdn.jsdelivr.net/npm/sweetalert2@11.14.5/dist/sweetalert2.all.min.js';
                    s.onload = () => resolve(window.Swal);
                    s.onerror = reject;
                    document.head.appendChild(s);
                });
            }

            const selected = () => rows().filter(c => c.checked).map(c => c.value);
            function sync() {
                const n = selected().length; $('#n-sel').textContent = n;
                const b = $('#b-flag'); b.disabled = n === 0; b.classList.toggle('on', n > 0);
                rows().forEach(c => c.closest('.mp-tr').classList.toggle('sel', c.checked));
            }
            document.addEventListener('change', (e) => {
                if (e.target.id === 'all') { document.querySelectorAll('.mp-tr').forEach(tr => { if (tr.style.display !== 'none') tr.querySelector('.row').checked = e.target.checked; }); }
                if (e.target.classList.contains('row') || e.target.id === 'all') sync();
            });
            // clicking anywhere on a row toggles it
            document.addEventListener('click', (e) => {
                const tr = e.target.closest('.mp-tr'); if (!tr || e.target.classList.contains('row')) return;
                const cb = tr.querySelector('.row'); cb.checked = !cb.checked; sync();
            });
            const search = $('#f-search');
            if (search) search.addEventListener('input', () => {
                const t = search.value.toLowerCase().trim(); let shown = 0;
                document.querySelectorAll('.mp-tr').forEach(tr => { const ok = !t || tr.dataset.s.includes(t); tr.style.display = ok ? '' : 'none'; if (ok) shown++; });
                $('#shown').textContent = shown + ' shown';
            });

            $('#b-flag').onclick = () => { if (!selected().length) return; $('#m-n').textContent = selected().length; $('#modal').classList.add('on'); };
            const close = () => $('#modal').classList.remove('on');
            $('#m-x').onclick = $('#m-cancel').onclick = close;
            $('#modal').addEventListener('click', (e) => { if (e.target.id === 'modal') close(); });
            document.addEventListener('keydown', (e) => { if (e.key === 'Escape') close(); });
            document.querySelectorAll('input[name=scope]').forEach(r => r.addEventListener('change', () => {
                const sub = document.querySelector('input[name=scope]:checked').value === 'subjects';
                $('#subjects').classList.toggle('on', sub); $('#o-all').classList.toggle('on', !sub); $('#o-sub').classList.toggle('on', sub);
                $('#withhold').checked = true;
            }));
            $('#m-go').onclick = async () => {
                const scope = document.querySelector('input[name=scope]:checked').value;
                const subs = [...document.querySelectorAll('.sub:checked')].map(c => +c.value);
                if (scope === 'subjects' && !subs.length) { toast('Tick at least one subject', 'err'); return; }
                const btn = $('#m-go'); btn.disabled = true;
                try {
                    const j = await post(URL_FLAG, { student_ids: selected(), scope, subject_ids: subs, reason: $('#reason').value, withhold_documents: $('#withhold').checked });
                    toast(j.flagged + ' student(s) marked as cheated', 'ok'); setTimeout(() => location.reload(), 700);
                } catch (e) { toast(e.message, 'err'); btn.disabled = false; }
            };

            // Revoke a case, confirmed with SweetAlert2
            document.querySelectorAll('.b-revoke').forEach(b => b.onclick = async () => {
                const id = b.dataset.id;
                const student = b.closest('.mp-case').querySelector('.id').textContent.trim();
                const revoke = () => post(URL_REVOKE + '/' + id + '/revoke');

                let Swal = null;
                try { Swal = await loadSwal(); } catch (e) { }

                // fallback if SweetAlert can't load
                if (!Swal) {
                    if (!confirm('Revoke this case? Their marks will be restored.')) return;
                    try { await revoke(); toast('Case revoked', 'ok'); setTimeout(() => location.reload(), 600); } catch (e) { toast(e.message, 'err'); }
                    return;
                }

                const res = await Swal.fire({
                    icon: 'warning',
                    title: 'Revoke this case?',
                    text: student + ' will no longer be marked as cheated and their marks will be restored.',
                    showCancelButton: true,
                    confirmButtonText: 'Yes, revoke',
                    cancelButtonText: 'Keep case',
                    confirmButtonColor: '#b42318',
                    cancelButtonColor: '#64748b',
                    reverseButtons: true,
                    focusCancel: true,
                    showLoaderOnConfirm: true,
                    allowOutsideClick: () => !Swal.isLoading(),
                    preConfirm: async () => {
                        try { return await revoke(); }
                        catch (e) { Swal.showValidationMessage(e.message); return false; }
                    }
                });

                if (res.isConfirmed) {
                    await Swal.fire({ icon: 'success', title: 'Case revoked', text: 'The marks have been restored.', timer: 1500, showConfirmButton: false });
                    location.reload();
                }
            });
        })();
    </script>
@endsection