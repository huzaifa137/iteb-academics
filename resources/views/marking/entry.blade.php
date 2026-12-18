@extends('layouts-side-bar.master')

@section('css')
    @include('marking._styles')
    <style>
        .mk-wrap { --deep: #0a5233; --deep2: #138050; --gold: #c9a227; --mint: #eef8f2; --soft: #f5f8f6; overflow-x: clip; }
        .mk-wrap *, .mk-wrap *::before, .mk-wrap *::after { box-sizing: border-box; }

        /* ---------- page title ---------- */
        .en-title { display: flex; align-items: center; gap: 14px; margin: 2px 0 16px; flex-wrap: wrap; }
        .en-title h1 { margin: 0; font-size: 26px; font-weight: 800; letter-spacing: -.01em; color: #0f1f3d; }
        .en-title p { margin: 2px 0 0; color: var(--mute); font-weight: 600; font-size: 14px; }
        .en-title .ti { width: 48px; height: 48px; border-radius: 15px; background: linear-gradient(135deg, var(--deep2), var(--deep)); color: #fff; display: flex; align-items: center; justify-content: center; font-size: 20px; box-shadow: 0 10px 22px rgba(10, 82, 51, .3); }

        /* ---------- stepper ---------- */
        /* z-index must stay ABOVE .pn-top (30) so the dropdown lists open over the student search bar */
        .en-steps { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 0; background: #fff; border: 1px solid var(--line); border-radius: 22px; padding: 14px; box-shadow: 0 10px 28px rgba(15, 31, 61, .07); position: relative; z-index: 40; }
        .mk-step { position: relative; display: flex; align-items: center; gap: 12px; padding: 6px 26px 6px 10px; min-width: 0; }
        .mk-step:not(:last-child)::after { content: ""; position: absolute; right: 2px; top: 50%; width: 22px; height: 2px; background: linear-gradient(90deg, var(--g), #9ad3ae); transform: translateY(-50%); }
        .mk-step:not(:last-child)::before { content: ""; position: absolute; right: 2px; top: 50%; border: 5px solid transparent; border-left: 7px solid #9ad3ae; transform: translate(6px, -50%); }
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

        /* ---------- workspace ---------- */
        .mk-work { display: grid; grid-template-columns: 370px minmax(0, 1fr); gap: 18px; margin-top: 18px; align-items: start; }
        .mk-work > * { min-width: 0; }
        .en-card { background: #fff; border: 1px solid var(--line); border-radius: 22px; box-shadow: 0 10px 28px rgba(15, 31, 61, .07); overflow: hidden; max-width: 100%; }

        /* students */
        .mk-list { position: sticky; top: 84px; max-height: calc(100vh - 110px); display: flex; flex-direction: column; }
        .lp-head { padding: 18px 18px 12px; }
        .lp-head h3 { margin: 0; font-size: 17px; font-weight: 800; display: flex; align-items: center; gap: 10px; color: #0f1f3d; }
        .lp-head h3 i { color: #2563eb; font-size: 20px; }
        .lp-head h3 small { font-size: 13px; font-weight: 700; color: var(--deep2); }
        .lp-search { display: flex; align-items: center; gap: 10px; margin: 12px 0 0; border: 1.5px solid #dbe5ee; border-radius: 14px; padding: 0 8px 0 14px; background: #fff; transition: .15s; }
        .lp-search:focus-within { border-color: var(--g); box-shadow: 0 0 0 3px rgba(40, 124, 68, .14); }
        .lp-search i { color: #64748b; }
        .lp-search input { flex: 1; min-width: 0; border: 0; outline: 0; height: 44px; font-size: 14.5px; background: transparent; }
        .lp-total { flex: none; display: inline-flex; align-items: center; gap: 6px; padding: 6px 11px; border-radius: 99px; background: #e2f6ea; color: var(--deep); font-weight: 800; font-size: 12.5px; white-space: nowrap; }
        .lp-prog { margin-top: 12px; }
        .lp-prog .row { display: flex; justify-content: space-between; font-size: 12.5px; font-weight: 700; color: #475569; margin-bottom: 6px; }
        .mk-chips { display: flex; gap: 6px; margin-top: 12px; }
        .mk-chip { flex: 1; text-align: center; padding: 8px 6px; border-radius: 11px; border: 1.5px solid var(--line); background: #fff; font-size: 12.5px; font-weight: 800; cursor: pointer; color: var(--mute); transition: .15s; }
        .mk-chip:hover { border-color: var(--g); }
        .mk-chip.on { background: var(--deep); border-color: var(--deep); color: #fff; }
        .mk-list-body { overflow-y: auto; flex: 1; min-height: 120px; padding: 4px 10px 12px; scrollbar-width: thin; scrollbar-color: #cbd5d0 transparent; }
        .mk-stu { display: flex; align-items: center; gap: 11px; padding: 10px 12px; border-radius: 14px; border: 1.5px solid transparent; cursor: pointer; margin-bottom: 4px; transition: .12s; }
        .mk-stu:hover { background: var(--soft); }
        .mk-stu.on { background: linear-gradient(90deg, #e6f6ec, #f1fbf5); border-color: #9ad3ae; box-shadow: 0 4px 12px rgba(40, 124, 68, .12); }
        .mk-stu .cb { flex: none; width: 22px; height: 22px; border-radius: 7px; border: 2px solid #c3cfc8; display: flex; align-items: center; justify-content: center; font-size: 11px; color: #fff; background: #fff; transition: .15s; position: static; }
        .mk-stu.done .cb { background: var(--g); border-color: var(--g); }
        .mk-stu.part .cb { border-color: #f59e0b; background: #fff7e6; color: #f59e0b; }
        .mk-stu .no { flex: none; width: 26px; font-weight: 800; color: #475569; font-size: 13px; }
        .mk-stu .nm { flex: 1; min-width: 0; font-weight: 700; font-size: 13.5px; color: #0f1f3d; word-break: break-all; line-height: 1.25; }
        .mk-stu .st { flex: none; }
        .mk-stu.cheat .nm { color: var(--red); }

        /* panel */
        .mk-panel { display: flex; flex-direction: column; overflow: visible; }
        .pn-top { position: relative; z-index: 30; padding: 14px 18px; background: linear-gradient(#fff, #f8fbf9); border-bottom: 1px solid var(--line); border-radius: 22px 22px 0 0; }
        .jump { position: relative; display: flex; align-items: center; gap: 10px; border: 2px solid #cfe0d5; border-radius: 16px; background: #fff; padding: 0 12px 0 14px; transition: .15s; box-shadow: 0 4px 12px rgba(15, 31, 61, .05); }
        .jump:focus-within { border-color: var(--g); box-shadow: 0 0 0 4px rgba(40, 124, 68, .14); }
        .jump > i { color: var(--deep2); font-size: 17px; }
        .jump input { flex: 1; min-width: 0; height: 50px; border: 0; outline: 0; background: transparent; font-size: 16px; font-weight: 700; color: #0f1f3d; }
        .jump input::placeholder { color: #8a988f; font-weight: 600; font-size: 14.5px; }
        .jump kbd { flex: none; border: 1px solid var(--line); border-bottom-width: 2px; border-radius: 6px; padding: 1px 8px; font-size: 12px; font-weight: 800; background: #f6f8f7; color: #64748b; font-family: inherit; }
        .jump-pop { display: none; position: absolute; left: 0; right: 0; top: calc(100% + 8px); max-height: 340px; overflow-y: auto; background: #fff; border: 1px solid #cfe0d5; border-radius: 16px; box-shadow: 0 20px 44px rgba(15, 31, 61, .25); padding: 6px; z-index: 95; overscroll-behavior: contain; }
        .jump.open .jump-pop { display: block; }
        .j-row { display: flex; align-items: center; gap: 12px; padding: 10px 12px; border-radius: 12px; cursor: pointer; }
        .j-row.hi, .j-row:hover { background: #e8f6ee; }
        .j-row .sr { flex: none; min-width: 52px; text-align: center; padding: 6px 8px; border-radius: 10px; background: #e2f6ea; color: var(--deep); font-weight: 800; font-size: 17px; font-variant-numeric: tabular-nums; }
        .j-row .id { flex: 1; min-width: 0; font-weight: 700; font-size: 13.5px; color: #0f1f3d; overflow-wrap: anywhere; }
        .j-row .id small { display: block; color: var(--mute); font-weight: 600; font-size: 11.5px; }
        .j-row .st { flex: none; }
        .j-none { padding: 18px 10px; text-align: center; color: var(--mute); font-size: 13.5px; }
        .j-none i { display: block; font-size: 24px; margin-bottom: 6px; color: #c0cdc5; }
        .j-hint { margin: 8px 4px 0; font-size: 12px; color: var(--mute); }
        .j-hint b { color: #334155; }

        .pn-head { display: flex; align-items: center; gap: 16px; padding: 18px 22px; background: linear-gradient(120deg, #0a5233, #138050 70%, #1a9a5f); color: #fff; position: relative; overflow: hidden; }
        .pn-head::after { content: ""; position: absolute; right: -40px; top: -60px; width: 220px; height: 220px; border-radius: 50%; background: radial-gradient(circle, rgba(255, 255, 255, .16), transparent 70%); pointer-events: none; }
        .pn-head .hi { flex: none; font-size: 30px; opacity: .95; position: relative; }
        .pn-head .tx { flex: 1; min-width: 0; position: relative; }
        .pn-head h2 { margin: 0; font-size: 21px; font-weight: 800; color: #fff; }
        .pn-head p { margin: 2px 0 0; font-size: 13px; opacity: .92; font-weight: 500; }
        .pn-auto { position: relative; display: inline-flex; align-items: center; gap: 8px; padding: 8px 14px; border-radius: 99px; background: #e9f9ef; color: #0a5233; font-weight: 800; font-size: 12.5px; white-space: nowrap; }
        .pn-auto i { color: #16a34a; }
        .mk-back { display: none; }

        .pn-who { display: flex; align-items: center; gap: 18px; flex-wrap: wrap; padding: 14px 20px; margin: 16px 20px 0; border: 1px solid var(--line); border-radius: 18px; background: #fff; box-shadow: 0 4px 14px rgba(15, 31, 61, .05); }
        .pn-av { flex: none; width: 58px; height: 58px; border-radius: 50%; background: linear-gradient(135deg, #e6f6ec, #cdeedb); border: 3px solid #fff; box-shadow: 0 0 0 2px var(--gold), 0 8px 18px rgba(10, 82, 51, .18); display: flex; align-items: center; justify-content: center; color: var(--deep); font-weight: 800; font-size: 20px; font-variant-numeric: tabular-nums; }
        .pn-id { flex: 1; min-width: 200px; }
        .pn-id small { display: block; font-size: 11px; font-weight: 800; letter-spacing: .06em; text-transform: uppercase; color: var(--mute); }
        .pn-id b { display: block; font-size: 20px; font-weight: 800; color: #0f1f3d; line-height: 1.2; word-break: break-all; }
        .pn-id .pos { display: inline-block; margin-top: 4px; padding: 2px 10px; border-radius: 99px; background: #e8efff; color: #1d4ed8; font-size: 12px; font-weight: 800; }
        .pn-meta { display: flex; gap: 22px; flex-wrap: wrap; }
        .pn-meta .it { display: flex; align-items: center; gap: 11px; padding-left: 20px; border-left: 1px solid var(--line); min-width: 0; }
        .pn-meta .it i { font-size: 24px; color: var(--deep2); }
        .pn-meta .it small { display: block; font-size: 11.5px; color: var(--mute); font-weight: 700; }
        .pn-meta .it b { display: block; font-size: 15px; font-weight: 800; color: #0f1f3d; line-height: 1.3; }
        .pn-meta .it b .ar { display: block; font-size: 19px; font-family: 'Noto Naskh Arabic', 'Amiri', 'Segoe UI', Tahoma, serif; direction: rtl; text-align: left; }
        .pn-meta .it b .en { display: block; font-size: 12px; color: var(--mute); font-weight: 700; }

        /* ---------- sticky summary strip ---------- */
        .sb { position: sticky; top: 80px; z-index: 6; display: flex; align-items: center; gap: 22px; flex-wrap: wrap; margin: 16px 20px 0; padding: 14px 20px; border-radius: 20px; background: linear-gradient(135deg, #ffffff, #f2faf5); border: 1px solid #cfe7d8; box-shadow: 0 14px 30px rgba(10, 82, 51, .14); }
        .sb .ring { width: 86px; height: 86px; }
        .sb .ring b { font-size: 19px; }
        .sb-tot { min-width: 150px; }
        .sb-tot small { display: block; font-weight: 800; color: #475569; font-size: 12px; letter-spacing: .06em; text-transform: uppercase; }
        .sb-tot strong { display: block; font-size: 38px; line-height: 1.05; font-weight: 800; letter-spacing: -.02em; font-variant-numeric: tabular-nums; color: #0f1f3d; }
        .sb-tot strong .mx { font-size: 21px; color: var(--mute); font-weight: 700; }
        .sb-ar { display: block; margin-top: 2px; color: var(--deep2); font-weight: 800; font-size: 22px; line-height: 1.2; font-family: 'Noto Naskh Arabic', 'Amiri', 'Segoe UI', Tahoma, serif; }
        .sb-ar .mk-arabic-value { font-size: 22px; display: inline; min-width: 0; background: none; padding: 0; height: auto; }
        .sb-att { padding-left: 22px; border-left: 1px solid #d9e8df; }
        .sb-att small { display: block; font-weight: 800; color: #475569; font-size: 12px; letter-spacing: .06em; text-transform: uppercase; }
        .sb-att b { display: block; font-size: 30px; line-height: 1.1; font-weight: 800; font-variant-numeric: tabular-nums; color: #0f1f3d; }
        .sb-att b.done { color: var(--deep2); }
        .sb-st { flex: 1; min-width: 220px; }
        .pips { display: flex; gap: 4px; margin: 0 0 10px; }
        .pips i { flex: 1; height: 7px; border-radius: 99px; background: #dfe8e3; transition: .25s; }
        .pips i.on { background: linear-gradient(90deg, #16a34a, #4ade80); } .pips i.cur { background: #f59e0b; transform: scaleY(1.5); }
        .ring { position: relative; flex: none; }
        .ring svg { width: 100%; height: 100%; transform: rotate(-90deg); }
        .ring circle { fill: none; stroke-width: 11; } .ring .tr { stroke: #e3ece7; } .ring .pg { stroke: #16a34a; stroke-linecap: round; transition: stroke-dashoffset .5s, stroke .3s; }
        .ring.low .pg { stroke: #f59e0b; } .ring.bad .pg { stroke: #dc2626; }
        .ring b { position: absolute; inset: 0; display: flex; align-items: center; justify-content: center; font-weight: 800; color: #0f1f3d; }
        .sv { display: flex; align-items: center; gap: 12px; padding: 10px 14px; border-radius: 14px; background: #e6f6ec; border: 1px solid #c9ead6; color: #0a5233; transition: .2s; }
        .sv .si { flex: none; width: 34px; height: 34px; border-radius: 50%; background: #16a34a; color: #fff; display: flex; align-items: center; justify-content: center; font-size: 15px; }
        .sv b { display: block; font-size: 13.5px; font-weight: 800; line-height: 1.25; } .sv small { display: block; font-size: 12px; font-weight: 600; opacity: .8; }
        .sv.wait { background: #fff4e0; border-color: #f7dcae; color: #8a4b08; } .sv.wait .si { background: #f59e0b; }
        .sv.bad { background: var(--red-l); border-color: #f5c2bd; color: #912018; } .sv.bad .si { background: var(--red); }
        .sv.idle { background: #f1f5f9; border-color: #e2e8f0; color: #475569; } .sv.idle .si { background: #94a3b8; }

        /* ---------- question cards ---------- */
        .qwrap { padding: 18px 20px 4px; }
        .qhead { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 12px; flex-wrap: wrap; }
        .qhead h4 { margin: 0; font-size: 16px; font-weight: 800; color: #0f1f3d; display: flex; align-items: center; gap: 9px; }
        .qhead h4 i { color: var(--deep2); }
        .hf { display: inline-flex; align-items: center; gap: 9px; font-size: 13px; font-weight: 700; color: #334155; cursor: pointer; margin: 0; user-select: none; }
        .hf input { display: none; }
        .hf i { width: 38px; height: 22px; border-radius: 99px; background: #cbd5e1; position: relative; transition: .2s; flex: none; }
        .hf i::after { content: ""; position: absolute; left: 3px; top: 3px; width: 16px; height: 16px; border-radius: 50%; background: #fff; transition: .2s; box-shadow: 0 1px 3px rgba(0, 0, 0, .3); }
        .hf input:checked + i { background: var(--g); } .hf input:checked + i::after { left: 19px; }
        #qgrid { display: grid; grid-template-columns: repeat(auto-fill, minmax(min(250px, 100%), 1fr)); gap: 14px; }
        .mk-section-heading { grid-column: 1 / -1; display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 12px 15px; border: 1px solid #cfe7d8; border-radius: 15px; background: #f0faf4; color: #0a5233; }
        .mk-section-heading b { font-size: 15px; font-weight: 800; } .mk-section-heading span { font-size: 13px; font-weight: 700; color: #475569; }
        .mk-q { position: relative; min-width: 0; background: #fff; border: 2px solid #e3e9ef; border-radius: 20px; padding: 14px 16px 16px; transition: border-color .15s, box-shadow .15s, transform .15s, background .15s; }
        .mk-q .qh { display: flex; align-items: center; gap: 10px; margin-bottom: 12px; }
        .mk-q .qb { flex: none; min-width: 42px; height: 30px; padding: 0 11px; border-radius: 99px; background: #eef2f6; color: #334155; font-weight: 800; font-size: 14px; display: inline-flex; align-items: center; justify-content: center; transition: .15s; }
        .mk-q .qmax { flex: 1; min-width: 0; font-size: 13px; font-weight: 700; color: var(--mute); }
        .mk-q .qmax .mk-arabic-max { direction: rtl; unicode-bidi: isolate; color: var(--deep2); font-size: 16px; font-weight: 800; font-family: 'Noto Naskh Arabic', 'Amiri', 'Segoe UI', Tahoma, serif; }
        .mk-q .qs { flex: none; font-size: 22px; line-height: 1; }
        .mk-q .qs i { display: none; }
        .mk-q .qs .id { display: inline-block; color: #d3dbd7; }
        .mk-q.saved .qs .id, .mk-q.saving .qs .id, .mk-q.err .qs .id, .mk-q.bad .qs .id { display: none; }
        .mk-q.saved .qs .ok { display: inline-block; color: #16a34a; }
        .mk-q.saving .qs .sp { display: inline-block; color: #f59e0b; animation: mkspin .8s linear infinite; }
        .mk-q.err .qs .er, .mk-q.bad .qs .er { display: inline-block; color: var(--red); }
        @keyframes mkspin { to { transform: rotate(360deg); } }
        .mk-q-entry { display: flex; align-items: stretch; gap: 10px; min-width: 0; }
        .mk-q input { flex: 1; min-width: 0; width: 100%; height: 68px; border: 2px solid #cfd9e6; border-radius: 16px; background: #fbfcfe; text-align: center; font-size: 38px; font-weight: 800; font-variant-numeric: tabular-nums; color: #0f1f3d; transition: .12s; padding: 0; outline: 0; }
        .mk-q input::placeholder { color: #d3dbe5; font-weight: 700; }
        .mk-arabic-value { direction: rtl; unicode-bidi: isolate; display: flex; align-items: center; justify-content: center; flex: none; min-width: 76px; height: 68px; padding: 0 12px; border-radius: 16px; background: #e8f6ee; color: var(--deep); font-size: 40px; font-weight: 800; line-height: 1; font-family: 'Noto Naskh Arabic', 'Amiri', 'Segoe UI', Tahoma, serif; transition: .15s; }
        .mk-arabic-value:empty { background: #f3f6f9; }
        .mk-arabic-value:empty::before { content: "٠"; color: #d3dbe5; }
        .mk-q.focus { border-color: var(--g); box-shadow: 0 0 0 5px rgba(40, 124, 68, .15), 0 14px 26px rgba(10, 82, 51, .12); transform: translateY(-2px); background: #fbfefc; }
        .mk-q.focus .qb { background: var(--deep2); color: #fff; }
        .mk-q.focus input { border-color: var(--g); background: #fff; }
        .mk-q.saved { border-color: #a8dbbb; background: #f8fdfa; }
        .mk-q.saved .qb { background: #d6f0e0; color: var(--deep); }
        .mk-q.saved input { border-color: #a8dbbb; background: #fff; }
        .mk-q.bad, .mk-q.err { background: var(--red-l); border-color: var(--red); animation: mkshake .25s; }
        .mk-q.bad input, .mk-q.err input { border-color: var(--red); color: var(--red); }
        .mk-q.bad .mk-arabic-value, .mk-q.err .mk-arabic-value { background: #fbd5d1; color: var(--red); }
        @keyframes mkshake { 25% { transform: translateX(-4px); } 75% { transform: translateX(4px); } }

        .mk-banner { background: var(--red-l); color: var(--red); border: 1px solid #f5c2bd; border-radius: 14px; padding: 10px 14px; font-weight: 700; font-size: 13.5px; margin: 14px 20px 0; }

        /* bottom actions */
        .pn-foot { display: grid; grid-template-columns: auto 1fr 1fr; gap: 14px; padding: 14px 20px 20px; align-items: center; }
        .pn-foot .mk-btn { height: 52px; border-radius: 16px; font-size: 15px; font-weight: 800; border-width: 1.5px; }
        .pn-foot .out { background: #f3f7fe; border-color: #c9d8f3; color: #1e3a8a; }
        .pn-foot .out:hover { background: #e6efff; border-color: #2563eb; color: #1d4ed8; }
        .pn-foot .go { background: linear-gradient(120deg, #0a5233, #138050); border-color: #0a5233; color: #fff; box-shadow: 0 10px 22px rgba(10, 82, 51, .3); }
        .pn-foot .go:hover { filter: brightness(1.08); color: #fff; }
        .pn-hint { margin: 0; padding: 0 22px 20px; color: var(--mute); font-size: 12.5px; }
        .mk-kbd { border: 1px solid var(--line); border-bottom-width: 2px; border-radius: 6px; padding: 1px 6px; font-size: 11.5px; background: #fff; font-weight: 700; }
        .pn-empty { padding: 70px 20px; text-align: center; color: var(--mute); }
        .pn-empty i { font-size: 54px; color: #cfdad3; display: block; margin-bottom: 14px; }
        .pn-empty b { display: block; color: #1e293b; font-size: 17px; margin-bottom: 4px; }
        .mk-mobbar { display: none; }

        @media (max-width: 1100px) { .en-steps { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px 0; } .mk-step:nth-child(2)::after, .mk-step:nth-child(2)::before { display: none; } }
        @media (max-width: 991px) {
            .mk-work { grid-template-columns: minmax(0, 1fr); }
            .mk-list { position: static; max-height: none; }
            .mk-list-body { max-height: 60vh; }
            .mk-work:not(.open) .mk-panel { display: none; }
            .mk-work.open .mk-list { display: none; }
            .mk-back { display: inline-flex; }
            .mk-mobbar { display: flex; gap: 10px; position: fixed; left: 0; right: 0; bottom: 0; padding: 10px 76px calc(10px + env(safe-area-inset-bottom)) 12px; background: #fff; border-top: 1px solid var(--line); z-index: 50; }
            .mk-mobbar .mk-btn { flex: 1; height: 48px; }
            .mk-wrap { padding-bottom: 100px; }
            .pn-meta .it { padding-left: 0; border-left: 0; }
        }
        @media (max-width: 640px) {
            .en-steps { grid-template-columns: minmax(0, 1fr); padding: 6px 12px; border-radius: 18px; } .mk-step::after, .mk-step::before { display: none !important; } .mk-step { padding: 8px 0; gap: 10px; }
            .mk-step .no { width: 32px; height: 32px; font-size: 14px; } .mk-step .ic { display: none; }
            .cb-pop { width: 100%; max-width: none; }
            .en-title h1 { font-size: 21px; } .en-title .ti { width: 42px; height: 42px; font-size: 17px; }
            .pn-top { padding: 10px 12px; }
            .jump input { height: 46px; font-size: 15px; } .jump kbd { display: none; }
            .pn-head { padding: 12px 14px; gap: 10px; flex-wrap: wrap; } .pn-head h2 { font-size: 17px; } .pn-head p { display: none; } .pn-head .hi { display: none; }
            .pn-head .tx { flex: 1 1 auto; } .pn-auto { padding: 6px 10px; font-size: 11.5px; } .mk-back { padding: 0 10px; }
            .pn-who { margin: 12px 12px 0; padding: 12px; gap: 12px; } .pn-av { width: 48px; height: 48px; font-size: 17px; } .pn-id { min-width: 0; flex: 1 1 0; } .pn-id b { font-size: 16px; }
            .pn-meta { width: 100%; display: grid; grid-template-columns: 1fr 1fr; gap: 10px; } .pn-meta .it { gap: 9px; } .pn-meta .it i { font-size: 20px; } .pn-meta .it b { font-size: 14px; } .pn-meta .it b .ar { font-size: 17px; }
            .sb { margin: 10px 12px 0; padding: 10px 12px; gap: 10px 14px; top: 72px; display: grid; grid-template-columns: auto minmax(0, 1fr) auto; align-items: center; border-radius: 16px; }
            .sb .ring { width: 60px; height: 60px; } .sb .ring b { font-size: 14px; } .ring circle { stroke-width: 12; }
            .sb-tot { min-width: 0; } .sb-tot strong { font-size: 26px; } .sb-tot strong .mx { font-size: 15px; } .sb-tot small { font-size: 10.5px; } .sb-ar { display: none; }
            .sb-att { padding-left: 12px; } .sb-att b { font-size: 20px; } .sb-att small { font-size: 10.5px; }
            .sb-st { grid-column: 1 / -1; min-width: 0; } .pips { margin-bottom: 8px; } .sv { padding: 8px 10px; gap: 10px; } .sv .si { width: 30px; height: 30px; font-size: 13px; } .sv b { font-size: 13px; }
            .qwrap { padding: 14px 12px 4px; } .qhead { gap: 8px; } .hf { font-size: 12.5px; }
            #qgrid { grid-template-columns: minmax(0, 1fr); gap: 12px; }
            .mk-q { padding: 12px 12px 14px; border-radius: 18px; } .mk-q .qh { margin-bottom: 10px; }
            .mk-q-entry { gap: 8px; } .mk-q input { height: 60px; font-size: 32px; border-radius: 14px; } .mk-arabic-value { height: 60px; min-width: 62px; font-size: 32px; padding: 0 8px; border-radius: 14px; }
            .pn-foot { grid-template-columns: minmax(0, 1fr); padding: 12px 12px 16px; gap: 10px; } .pn-foot .mk-btn { height: 50px; }
            .mk-banner { margin: 12px 12px 0; } .pn-hint { padding: 0 14px 16px; font-size: 12px; }
        }
    </style>
@endsection

@section('content')
    <div class="side-app">
        <div class="mk-wrap" id="mk">
            @include('marking._nav', ['active' => 'entry'])

            <div class="en-title">
                <div class="ti"><i class="fa-solid fa-pen-to-square"></i></div>
                <div><h1>Marks Entry</h1><p>Fast &bull; Accurate &bull; Reliable</p></div>
            </div>

            <div id="mk-empty" class="en-card" style="display:none">
                <div class="pn-empty">
                    <i class="fa-solid fa-clipboard-question"></i>
                    <b>No papers are ready for you yet</b>
                    <p class="mk-muted mb-0">The administrator must set up the paper (number of questions) and assign it to you under
                        @if ($isAdmin) <a href="{{ route('marking.setup') }}">Paper set-up</a>@else Paper set-up @endif.</p>
                </div>
            </div>

            <section id="mk-selector">
                <div class="en-steps">
                    <div class="mk-step" id="st-year"><span class="no">1</span><i class="ic fa-regular fa-calendar-days"></i>
                        <div class="bd"><label for="in-year">Select year</label>
                            <div class="cb" data-for="f-year"><input class="cb-in" id="in-year" autocomplete="off" aria-label="Select year"><i class="fa-solid fa-chevron-down cb-ar"></i><div class="cb-pop"></div></div>
                            <select id="f-year" class="cb-src"></select></div></div>
                    <div class="mk-step off" id="st-school"><span class="no">2</span><i class="ic fa-solid fa-school"></i>
                        <div class="bd"><label for="in-school">Select school</label>
                            <div class="cb" data-for="f-school"><input class="cb-in" id="in-school" autocomplete="off" aria-label="Select school"><i class="fa-solid fa-chevron-down cb-ar"></i><div class="cb-pop"></div></div>
                            <select id="f-school" class="cb-src" disabled></select></div></div>
                    <div class="mk-step off" id="st-level"><span class="no">3</span><i class="ic fa-solid fa-layer-group"></i>
                        <div class="bd"><label for="in-level">Select level</label>
                            <div class="cb" data-for="f-level"><input class="cb-in" id="in-level" autocomplete="off" aria-label="Select level"><i class="fa-solid fa-chevron-down cb-ar"></i><div class="cb-pop"></div></div>
                            <select id="f-level" class="cb-src" disabled></select></div></div>
                    <div class="mk-step off" id="st-subject"><span class="no">4</span><i class="ic fa-solid fa-book-open"></i>
                        <div class="bd"><label for="in-subject">Select subject</label>
                            <div class="cb" data-for="f-subject"><input class="cb-in" id="in-subject" autocomplete="off" dir="auto" aria-label="Select subject"><i class="fa-solid fa-chevron-down cb-ar"></i><div class="cb-pop"></div></div>
                            <select id="f-subject" class="cb-src" dir="auto" disabled></select></div></div>
                </div>
            </section>

            <section class="mk-work" id="work" style="display:none">
                {{-- ===== students ===== --}}
                <aside class="en-card mk-list">
                    <div class="lp-head">
                        <h3><i class="fa-solid fa-users"></i><span>Students <small id="lp-school" dir="auto"></small></span></h3>
                        <div class="lp-search">
                            <i class="fa-solid fa-magnifying-glass"></i>
                            <input id="f-search" type="search" placeholder="Search registration number" autocomplete="off">
                            <span class="lp-total"><i class="fa-solid fa-circle-check"></i><span id="lp-total">0</span> students</span>
                        </div>
                        <div class="lp-prog">
                            <div class="row"><span id="lp-title" dir="auto">Progress</span><span id="lp-count"></span></div>
                            <div class="mk-bar"><i id="lp-bar" style="width:0%"></i></div>
                        </div>
                        <div class="mk-chips" id="chips">
                            <button type="button" class="mk-chip on" data-f="all">All <span id="c-all"></span></button>
                            <button type="button" class="mk-chip" data-f="pending">Pending <span id="c-pending"></span></button>
                            <button type="button" class="mk-chip" data-f="done">Done <span id="c-done"></span></button>
                        </div>
                    </div>
                    <div class="mk-list-body" id="list"></div>
                </aside>

                {{-- ===== entry panel ===== --}}
                <main class="en-card mk-panel" id="panel">
                    <div class="pn-top">
                        <div class="jump" id="jump">
                            <i class="fa-solid fa-magnifying-glass"></i>
                            <input id="j-in" type="search" inputmode="search" enterkeyhint="go" autocomplete="off" placeholder="Find student — type the last 3 digits (e.g. 042)" aria-label="Find a student by registration number">
                            <kbd title="Press / to search">/</kbd>
                            <div class="jump-pop" id="j-pop"></div>
                        </div>
                    </div>

                    <div id="panel-empty" class="pn-empty">
                        <i class="fa-solid fa-hand-pointer"></i><b>Pick a student to start</b>Search above by the last 3 digits of the registration number, or choose from the list.
                    </div>

                    <div id="panel-body" style="display:none">
                        <div class="pn-head">
                            <button type="button" class="mk-btn sm mk-back" id="b-back"><i class="fa-solid fa-arrow-left"></i> Students</button>
                            <i class="fa-solid fa-book-open hi"></i>
                            <div class="tx"><h2>Marks Entry</h2><p>Enter marks per question. The total is calculated automatically.</p></div>
                            <span class="pn-auto"><i class="fa-solid fa-circle-check"></i> Auto-Save Enabled</span>
                        </div>

                        <div class="mk-banner" id="p-cheat" style="display:none"><i class="fa-solid fa-triangle-exclamation"></i>
                            This student has a malpractice case. Marks entered here are cancelled in the results.</div>

                        <div class="pn-who">
                            <div class="pn-av" id="p-av">1</div>
                            <div class="pn-id"><small>Registration number</small><b id="p-name">—</b><span class="pos" id="p-pos"></span></div>
                            <div class="pn-meta">
                                <div class="it"><i class="fa-solid fa-layer-group"></i><div><small>Level</small><b id="p-level">—</b></div></div>
                                <div class="it"><i class="fa-solid fa-book-open"></i><div><small>Subject</small><b id="p-subject">—</b></div></div>
                            </div>
                        </div>

                        <div class="sb" id="sumbar">
                            <div class="ring" id="ring">
                                <svg viewBox="0 0 100 100"><circle class="tr" cx="50" cy="50" r="42"/><circle class="pg" id="ring-pg" cx="50" cy="50" r="42" stroke-dasharray="263.9" stroke-dashoffset="263.9"/></svg>
                                <b id="ring-t">0%</b>
                            </div>
                            <div class="sb-tot" id="s-total">
                                <small>Total score</small>
                                <strong><span id="n-total">0</span> <span class="mx">/ <span id="n-max">100</span></span></strong>
                                <span class="sb-ar" lang="ar"><span id="n-total-ar" class="mk-arabic-value"></span> / <span id="n-max-ar" class="mk-arabic-value">١٠٠</span></span>
                            </div>
                            <div class="sb-att" id="s-entered"><small>Attempted</small><b><span id="n-entered">0</span> / <span id="n-count">0</span></b></div>
                            <div class="sb-st">
                                <div class="pips" id="pips"></div>
                                <div class="sv idle" id="sv-box"><div class="si"><i class="fa-solid fa-pen"></i></div><div><b id="n-status">Ready for marks</b><small id="sv-sub">Type a mark to begin</small></div></div>
                            </div>
                        </div>

                        <div class="qwrap">
                            <div class="qhead">
                                <h4><i class="fa-solid fa-list-check"></i> Questions</h4>
                                <span class="hf">Decimal marks such as 7.5 are supported.</span>
                            </div>
                            <div id="qgrid"></div>
                        </div>

                        <div class="pn-foot">
                            <button type="button" class="mk-btn out" id="b-zero"><i class="fa-solid fa-0"></i> Fill blanks with 0</button>
                            <button type="button" class="mk-btn out" id="b-prev" title="Previous student (Alt + ←)"><i class="fa-solid fa-arrow-left"></i> Previous Student</button>
                            <button type="button" class="mk-btn go" id="b-save-next"><i class="fa-solid fa-users"></i> Next Student <i class="fa-solid fa-arrow-right"></i></button>
                        </div>
                        <div style="padding:0 20px 14px;display:none" id="b-retry-wrap"><button type="button" class="mk-btn sm" id="b-retry"><i class="fa-solid fa-rotate"></i> Retry unsaved (<span id="n-failed">0</span>)</button></div>
                        <p class="pn-hint">Choose any question box to enter its mark. Marks save automatically when you leave a box. Press <span class="mk-kbd">Enter</span> or <span class="mk-kbd">Arrow Down</span> to move manually to the next available question &middot; <span class="mk-kbd">/</span> find a student &middot; <span class="mk-kbd">Alt</span>+<span class="mk-kbd">&larr;</span>/<span class="mk-kbd">&rarr;</span> previous / next student. Leave a question empty if it has not been marked yet; type 0 if the student scored nothing.</p>
                    </div>
                </main>
            </section>

            <div class="mk-mobbar" id="mobbar" style="display:none">
                <button type="button" class="mk-btn" id="m-prev"><i class="fa-solid fa-chevron-left"></i> Prev</button>
                <button type="button" class="mk-btn pri" id="m-next">Next <i class="fa-solid fa-chevron-right"></i></button>
            </div>
        </div>
    </div>
    <div class="mk-toast" id="toast"></div>
@endsection

@section('js')
    <script>
        (function () {
            const CFG = {
                papers: @json($papers),
                schools: @json($schools),
                isAdmin: @json($isAdmin),
                url: {
                    students: @json(route('marks.entry.students')),
                    save: @json(route('marks.entry.save')),
                    fill: @json(route('marks.entry.fillzero'))
                },
                csrf: @json(csrf_token())
            };

            const $ = (s) => document.querySelector(s);
            const E = {
                year: $('#f-year'), school: $('#f-school'), level: $('#f-level'), subject: $('#f-subject'),
                work: $('#work'), list: $('#list'), search: $('#f-search'), grid: $('#qgrid'),
                panelBody: $('#panel-body'), panelEmpty: $('#panel-empty'), toast: $('#toast')
            };
            const S = { sel: {}, setting: null, students: [], cur: -1, filter: 'all', term: '', failed: new Map(), pending: 0, chain: Promise.resolve(), savedAt: null };
            const entryLink = new URLSearchParams(window.location.search);
            let requestedStudentId = entryLink.get('student_id');

            /* ---------- helpers ---------- */
            const fmt = (n) => { n = Math.round((+n || 0) * 100) / 100; return Number.isInteger(n) ? String(n) : n.toFixed(2).replace(/0+$/, '').replace(/\.$/, ''); };
            const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
            let toastT;
            function toast(msg, type) {
                E.toast.textContent = msg; E.toast.className = 'mk-toast show ' + (type || '');
                clearTimeout(toastT); toastT = setTimeout(() => E.toast.classList.remove('show'), type === 'err' ? 4200 : 1800);
            }
            async function api(url, opts) {
                const o = Object.assign({ headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': CFG.csrf, 'X-Requested-With': 'XMLHttpRequest' } }, opts || {});
                if (o.body && typeof o.body !== 'string') { o.headers['Content-Type'] = 'application/json'; o.body = JSON.stringify(o.body); }
                const r = await fetch(url, o);
                let j = {}; try { j = await r.json(); } catch (e) { }
                if (!r.ok) { const msg = j.message || (r.status === 419 ? 'Your session expired. Refresh the page and sign in again.' : 'Request failed (' + r.status + ')'); throw Object.assign(new Error(msg), { status: r.status }); }
                return j;
            }
            const cur = () => S.students[S.cur];
            const levelName = (l) => l === 'TH' ? 'Thanawi' : 'Idaad';
            const paperName = (p) => p.name_ar ? p.name_ar + ' (' + p.name + ')' : p.name;
            const paperLabel = (p) => paperName(p) + (p.code ? ' — ' + p.code : '');
            const arabicDigits = (value) => String(value ?? '').replace(/[0-9]/g, (digit) => '٠١٢٣٤٥٦٧٨٩'[Number(digit)]);
            const remember = () => { try { localStorage.setItem('mk:last', JSON.stringify(S.sel)); } catch (e) { } };
            const clock = () => new Date().toLocaleTimeString([], { hour: 'numeric', minute: '2-digit' });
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
            makeCombo(E.year, false); makeCombo(E.school, true); makeCombo(E.level, false); makeCombo(E.subject, true);

            /* ---------- step 1-4 selectors ---------- */
            function fill(sel, items, placeholder) {
                sel.innerHTML = '<option value="">' + placeholder + '</option>' + items.map(i => '<option value="' + esc(i.v) + '">' + esc(i.t) + '</option>').join('');
                syncCombos();
            }
            function stepState(id, on) { $(id).classList.toggle('off', !on); }

            function initSelectors() {
                if (!CFG.papers.length) { $('#mk-empty').style.display = ''; $('#mk-selector').style.display = 'none'; return; }
                const years = [...new Set(CFG.papers.map(p => p.year))].sort((a, b) => b - a);
                fill(E.year, years.map(y => ({ v: y, t: y })), 'Select year');
                fill(E.school, CFG.schools.map(s => ({ v: s.number, t: s.number + ' — ' + (s.name || '') })), 'Select school');

                const linkedYear = entryLink.get('year');
                const linkedSchool = entryLink.get('school');
                const linkedLevel = entryLink.get('level');
                const linkedSubject = entryLink.get('subject_id');
                const linkedPaperAvailable = CFG.papers.some(p => String(p.year) === linkedYear
                    && p.level === linkedLevel && String(p.subject_id) === linkedSubject);
                const linkedSchoolAvailable = [...E.school.options].some(o => o.value === linkedSchool);
                if (linkedYear && years.includes(+linkedYear) && linkedSchoolAvailable
                    && ['TH', 'ID'].includes(linkedLevel) && linkedPaperAvailable) {
                    E.year.value = linkedYear; onYear();
                    E.school.value = linkedSchool; onSchool();
                    E.level.value = linkedLevel; onLevel();
                    E.subject.value = linkedSubject; onSubject();
                    syncCombos();
                    return;
                }

                let last = {}; try { last = JSON.parse(localStorage.getItem('mk:last') || '{}'); } catch (e) { }
                if (last.year && years.includes(+last.year)) { E.year.value = last.year; onYear(); }
                else if (years.length === 1) { E.year.value = String(years[0]); onYear(); }
                if (last.school && E.school.querySelector('option[value="' + CSS.escape(last.school) + '"]')) { E.school.value = last.school; onSchool(); }
                if (last.level && [...E.level.options].some(o => o.value === last.level)) { E.level.value = last.level; onLevel(); }
                if (last.subject && [...E.subject.options].some(o => o.value === String(last.subject))) { E.subject.value = last.subject; onSubject(); }
                syncCombos();
            }
            function onYear() {
                S.sel = { year: E.year.value || '' };
                E.school.disabled = !E.year.value; stepState('#st-school', !!E.year.value);
                E.school.value = ''; resetFrom('level');
                syncCombos();
            }
            function onSchool() {
                S.sel.school = E.school.value || ''; delete S.sel.level; delete S.sel.subject;
                E.level.disabled = !E.school.value; stepState('#st-level', !!E.school.value);
                if (E.school.value) {
                    const lv = ['TH', 'ID'];
                    fill(E.level, lv.map(l => ({ v: l, t: levelName(l) })), 'Select level');
                } else { fill(E.level, [], 'Select level'); }
                resetFrom('subject');
                syncCombos();
            }
            function onLevel() {
                S.sel.level = E.level.value || ''; delete S.sel.subject;
                stepState('#st-subject', !!E.level.value);
                if (E.level.value) {
                    const ps = CFG.papers.filter(p => p.year == S.sel.year && p.level === S.sel.level);
                    E.subject.disabled = !ps.length;
                    fill(E.subject, ps.map(p => ({ v: p.subject_id, t: paperLabel(p) })), ps.length ? 'Select subject / paper' : 'No papers set up or assigned');
                } else { E.subject.disabled = true; fill(E.subject, [], 'Select subject / paper'); }
                hideWork();
                syncCombos();
            }
            function onSubject() {
                S.sel.subject = E.subject.value || '';
                if (S.sel.subject) { remember(); loadStudents(); } else { hideWork(); }
                syncCombos();
            }
            function resetFrom(from) {
                if (from === 'level') { E.level.value = ''; E.level.disabled = true; stepState('#st-level', false); fill(E.level, [], 'Select level'); }
                E.subject.value = ''; E.subject.disabled = true; stepState('#st-subject', false); fill(E.subject, [], 'Select subject / paper');
                hideWork();
            }
            function hideWork() { E.work.style.display = 'none'; $('#mobbar').style.display = 'none'; S.students = []; S.cur = -1; jumpReset(); }

            E.year.addEventListener('change', onYear);
            E.school.addEventListener('change', onSchool);
            E.level.addEventListener('change', onLevel);
            E.subject.addEventListener('change', onSubject);

            /* ---------- load students ---------- */
            async function loadStudents() {
                E.work.style.display = ''; E.work.classList.remove('open');
                E.list.innerHTML = '<div class="mk-empty"><i class="fa-solid fa-spinner fa-spin"></i>Loading students…</div>';
                E.panelBody.style.display = 'none'; E.panelEmpty.style.display = '';
                const qs = new URLSearchParams({ year: S.sel.year, school: S.sel.school, level: S.sel.level, subject_id: S.sel.subject });
                try {
                    const j = await api(CFG.url.students + '?' + qs.toString());
                    S.setting = j.setting; S.students = j.students; S.cur = -1;
                    S.students.forEach(s => { s.marks = s.marks || {}; });
                    const sch = CFG.schools.find(s => s.number === S.sel.school);
                    $('#lp-school').textContent = '(' + S.sel.school + (sch && sch.name ? ' – ' + sch.name : '') + ')';
                    renderList(); jumpReset();
                    $('#mobbar').style.display = 'none';
                    if (requestedStudentId) {
                        const requestedIndex = S.students.findIndex(student => student.id === requestedStudentId);
                        if (requestedIndex >= 0) openStudent(requestedIndex);
                        else toast('The requested student is not available for this paper.', 'err');
                        requestedStudentId = null;
                        const cleanUrl = new URL(window.location.href);
                        cleanUrl.searchParams.delete('student_id');
                        window.history.replaceState({}, '', cleanUrl);
                    }
                    if (!S.students.length) toast('No students found for this school and level', 'err');
                } catch (e) { E.list.innerHTML = '<div class="mk-empty"><i class="fa-solid fa-circle-exclamation"></i>' + esc(e.message) + '</div>'; }
            }

            /* ---------- student list ---------- */
            function pill(s) {
                if (s.cheated) return '<span class="mk-pill r">Cheated</span>';
                if (s.complete) return '<span class="mk-pill g">' + fmt(s.total) + '</span>';
                if (s.entered > 0) return '<span class="mk-pill a">' + s.entered + '/' + S.setting.expected_count + '</span>';
                return '<span class="mk-pill">—</span>';
            }
            function itemHtml(s, i) {
                const cls = s.complete ? ' done' : (s.entered > 0 ? ' part' : '');
                const mark = s.complete ? '<i class="fa-solid fa-check"></i>' : (s.entered > 0 ? '<i class="fa-solid fa-ellipsis"></i>' : '');
                return '<div class="mk-stu' + cls + (i === S.cur ? ' on' : '') + (s.cheated ? ' cheat' : '') + '" data-i="' + i + '" id="stu-' + i + '"><span class="cb">' + mark + '</span><span class="no">' + (i + 1) + '.</span><span class="nm">' + esc(s.id) + '</span><span class="st">' + pill(s) + '</span></div>';
            }
            function renderList() {
                const t = S.term.toLowerCase(); let html = '';
                S.students.forEach((s, i) => {
                    if (S.filter === 'pending' && s.complete) return;
                    if (S.filter === 'done' && !s.complete) return;
                    if (t && !s.id.toLowerCase().includes(t)) return;
                    html += itemHtml(s, i);
                });
                E.list.innerHTML = html || '<div class="mk-empty"><i class="fa-solid fa-user-slash"></i>No students match.</div>';
                updateProgress();
            }
            function refreshItem(i) {
                const el = $('#stu-' + i); if (!el) return;
                const tmp = document.createElement('div'); tmp.innerHTML = itemHtml(S.students[i], i);
                el.replaceWith(tmp.firstChild); updateProgress();
            }
            function updateProgress() {
                const total = S.students.length, done = S.students.filter(s => s.complete).length;
                $('#lp-count').textContent = done + ' / ' + total + ' complete';
                $('#lp-total').textContent = total;
                $('#lp-bar').style.width = (total ? done / total * 100 : 0) + '%';
                $('#c-all').textContent = total; $('#c-done').textContent = done; $('#c-pending').textContent = total - done;
            }
            E.list.addEventListener('click', (e) => { const el = e.target.closest('.mk-stu'); if (el) openStudent(+el.dataset.i); });
            E.search.addEventListener('input', () => { S.term = E.search.value; renderList(); });
            $('#chips').addEventListener('click', (e) => {
                const b = e.target.closest('.mk-chip'); if (!b) return;
                S.filter = b.dataset.f; document.querySelectorAll('.mk-chip').forEach(c => c.classList.toggle('on', c === b)); renderList();
            });

            /* ---------- quick "find student" search (last 3 digits of the registration number) ---------- */
            const J = { box: $('#jump'), input: $('#j-in'), pop: $('#j-pop'), rows: [], hi: 0 };
            const serialOf = (id) => { const p = String(id).split('-'); return p.length >= 5 ? p[p.length - 2] : ''; };
            function jumpScore(id, term) {
                const t = term.replace(/\s+/g, '').toLowerCase(); if (!t) return 9;
                const ser = serialOf(id).toLowerCase();
                if (/^\d+$/.test(t)) {
                    if (ser && ser === t.padStart(ser.length, '0')) return 0;
                    if (ser && ser.endsWith(t)) return 1;
                    if (ser && ser.includes(t)) return 2;
                }
                return String(id).toLowerCase().includes(t) ? 3 : -1;
            }
            function jumpDraw() {
                const term = J.input.value.trim();
                if (!S.students.length) { J.pop.innerHTML = '<div class="j-none"><i class="fa-solid fa-user-slash"></i>Choose a subject first to load the students.</div>'; return; }
                if (!term) {
                    const pend = S.students.map((s, i) => ({ s, i })).filter((x) => !x.s.complete).slice(0, 6);
                    J.rows = pend; J.hi = 0;
                    J.pop.innerHTML = pend.length
                        ? '<div class="cb-cnt">Next pending students</div>' + pend.map((x, k) => jrow(x, k)).join('')
                        : '<div class="j-none"><i class="fa-solid fa-circle-check"></i>All students in this list are complete.</div>';
                    return;
                }
                const found = S.students.map((s, i) => ({ s, i, r: jumpScore(s.id, term) })).filter((x) => x.r >= 0).sort((a, b) => a.r - b.r || a.i - b.i);
                J.rows = found.slice(0, 8); J.hi = 0;
                J.pop.innerHTML = found.length
                    ? '<div class="cb-cnt">' + found.length + ' match' + (found.length === 1 ? '' : 'es') + (found.length > 8 ? ' · showing 8, type more digits' : '') + '</div>' + J.rows.map((x, k) => jrow(x, k)).join('')
                    : '<div class="j-none"><i class="fa-solid fa-magnifying-glass"></i>No student matches “' + esc(term) + '”.</div>';
            }
            function jrow(x, k) {
                const ser = serialOf(x.s.id) || String(x.i + 1);
                return '<div class="j-row' + (k === J.hi ? ' hi' : '') + '" data-k="' + k + '"><span class="sr">' + esc(ser) + '</span><span class="id">' + esc(x.s.id) + '<small>Student ' + (x.i + 1) + ' of ' + S.students.length + '</small></span><span class="st">' + pill(x.s) + '</span></div>';
            }
            function jumpOpen() { if (!S.students.length && !J.box.classList.contains('open')) { J.box.classList.add('open'); jumpDraw(); return; } J.box.classList.add('open'); jumpDraw(); }
            function jumpClose() { J.box.classList.remove('open'); }
            function jumpReset() { J.input.value = ''; jumpClose(); }
            function jumpPick(k) {
                const x = J.rows[k]; if (!x) return;
                J.input.value = ''; jumpClose(); J.input.blur();
                openStudent(x.i);
            }
            J.input.addEventListener('focus', jumpOpen);
            J.input.addEventListener('input', () => { J.box.classList.add('open'); jumpDraw(); });
            J.input.addEventListener('keydown', (e) => {
                if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
                    e.preventDefault(); if (!J.rows.length) return;
                    J.hi = Math.max(0, Math.min(J.rows.length - 1, J.hi + (e.key === 'ArrowDown' ? 1 : -1)));
                    J.pop.querySelectorAll('.j-row').forEach((el, i) => el.classList.toggle('hi', i === J.hi));
                    const h = J.pop.querySelector('.j-row.hi'); if (h) h.scrollIntoView({ block: 'nearest' });
                } else if (e.key === 'Enter') { e.preventDefault(); jumpPick(J.hi); }
                else if (e.key === 'Escape') { jumpClose(); J.input.blur(); }
            });
            J.pop.addEventListener('mousedown', (e) => e.preventDefault());
            J.pop.addEventListener('click', (e) => { const el = e.target.closest('.j-row'); if (el) jumpPick(+el.dataset.k); });
            document.addEventListener('pointerdown', (e) => { if (J.box.classList.contains('open') && !J.box.contains(e.target)) jumpClose(); });
            document.addEventListener('keydown', (e) => {
                if (e.key !== '/' || e.ctrlKey || e.metaKey || e.altKey) return;
                const t = e.target; if (t && (t.tagName === 'INPUT' || t.tagName === 'TEXTAREA' || t.tagName === 'SELECT' || t.isContentEditable)) return;
                if (E.work.style.display === 'none') return;
                e.preventDefault(); if (isMobile() || window.innerWidth <= 991) E.work.classList.add('open'); J.input.focus();
            });

            /* ---------- entry panel ---------- */
            function openStudent(i, focusLast) {
                if (i < 0 || i >= S.students.length) return;
                const prev = $('#stu-' + S.cur); if (prev) prev.classList.remove('on');
                S.cur = i; const s = cur();
                const el = $('#stu-' + i); if (el) { el.classList.add('on'); el.scrollIntoView({ block: 'nearest' }); }
                E.panelEmpty.style.display = 'none'; E.panelBody.style.display = '';
                $('#p-name').textContent = s.id; $('#p-av').textContent = serialOf(s.id) ? String(+serialOf(s.id) || serialOf(s.id)) : (i + 1);
                $('#p-pos').textContent = 'Student ' + (i + 1) + ' of ' + S.students.length;
                const paper = CFG.papers.find(p => p.subject_id == S.sel.subject);
                $('#p-level').textContent = levelName(S.sel.level);
                $('#p-subject').innerHTML = paper ? (paper.name_ar ? '<span class="ar" lang="ar">' + esc(paper.name_ar) + '</span><span class="en">' + esc(paper.name) + '</span>' : esc(paper.name)) : '';
                $('#p-cheat').style.display = (CFG.isAdmin && s.cheated) ? '' : 'none';
                $('#n-count').textContent = S.setting.expected_count; $('#n-max').textContent = fmt(S.setting.paper_total);
                $('#n-max-ar').textContent = arabicDigits(fmt(S.setting.paper_total));
                S.savedAt = null;
                let html = '';
                let activeSection = -1;
                for (let q = 1; q <= S.setting.question_count; q++) {
                    const sectionIndex = S.setting.sections.findIndex(section => q >= section.start_question && q <= section.end_question);
                    const section = S.setting.sections[sectionIndex];
                    if (sectionIndex !== activeSection) {
                        activeSection = sectionIndex;
                        html += '<div class="mk-section-heading" data-section-heading="' + sectionIndex + '"><b>' + esc(section.name) + '</b><span data-section-progress="' + sectionIndex + '">0 / ' + section.answer_count + ' required · ' + section.question_count + ' available</span></div>';
                    }
                    const v = s.marks[q]; const has = v !== undefined && v !== null;
                    html += '<div class="mk-q' + (has ? ' saved' : '') + '" data-q="' + q + '" data-sent="' + (has ? String(Number(v)) : '') + '">' +
                        '<div class="qh"><span class="qb">Q' + q + '</span><label class="qmax" for="q' + q + '" style="margin:0">out of ' + fmt(S.setting.max[q - 1]) + ' <span class="mk-arabic-max" lang="ar" dir="rtl">(' + arabicDigits(fmt(S.setting.max[q - 1])) + ')</span></label>' +
                        '<span class="qs"><i class="fa-regular fa-circle id"></i><i class="fa-solid fa-circle-check ok"></i><i class="fa-solid fa-spinner sp"></i><i class="fa-solid fa-circle-exclamation er"></i></span></div>' +
                        '<div class="mk-q-entry"><input id="q' + q + '" type="text" inputmode="decimal" enterkeyhint="next" autocomplete="off" autocapitalize="off" spellcheck="false" placeholder="—" value="' + (has ? fmt(v) : '') + '"><span class="mk-arabic-value" lang="ar" aria-live="polite"></span></div></div>';
                }
                E.grid.innerHTML = html;
                E.work.classList.add('open'); $('#mobbar').style.display = window.innerWidth <= 991 ? 'flex' : 'none';
                live();
                const target = focusLast ? q(S.setting.question_count) : (firstEmpty() || q(1));
                if (target) { target.focus(); }
                window.scrollTo({ top: 0, behavior: 'smooth' });
            }
            const q = (n) => E.grid.querySelector('#q' + n);
            const inputs = () => [...E.grid.querySelectorAll('input')];
            const firstEmpty = () => inputs().find(i => !i.disabled && i.value.trim() === '');
            const sectionAt = (questionNo) => S.setting.sections.find((section) =>
                questionNo >= section.start_question && questionNo <= section.end_question
            );
            function updateSectionProgress() {
                S.setting.sections.forEach((section, index) => {
                    const boxes = inputs().filter((input) => {
                        const questionNo = +input.closest('.mk-q').dataset.q;
                        return questionNo >= section.start_question && questionNo <= section.end_question;
                    });
                    const entered = boxes.filter((input) => input.value.trim() !== '').length;
                    const label = E.grid.querySelector('[data-section-progress="' + index + '"]');
                    if (label) label.textContent = entered + ' / ' + section.answer_count + ' required · ' + section.question_count + ' available';
                    boxes.forEach((input) => {
                        const number = +input.closest('.mk-q').dataset.q;
                        const saved = cur() && cur().marks[number] !== undefined;
                        input.disabled = !saved && input.value.trim() === '' && entered >= section.answer_count;
                    });
                });
            }
            function focusNext(n, direction) {
                const all = inputs();
                const start = all.findIndex((input) => +input.closest('.mk-q').dataset.q === n);
                for (let i = start + direction; i >= 0 && i < all.length; i += direction) {
                    if (!all[i].disabled) { all[i].focus(); return; }
                }
                if (direction > 0) finishStudent();
            }

            function setSv(kind, icon, title, sub) {
                const b = $('#sv-box'); b.className = 'sv ' + kind;
                b.querySelector('.si i').className = 'fa-solid ' + icon;
                $('#n-status').textContent = title; $('#sv-sub').textContent = sub;
            }

            /** Live numbers come straight from what is typed, so the total never lags. */
            function live() {
                let entered = 0, total = 0, bad = false;
                inputs().forEach((inp, idx) => {
                    const v = inp.value.trim();
                    const arabicValue = inp.closest('.mk-q').querySelector('.mk-arabic-value');
                    arabicValue.textContent = v ? arabicDigits(v) : '';
                    if (v === '') return;
                    const n = Number(v); const max = S.setting.max[idx];
                    if (isNaN(n) || n < 0 || n > max) { bad = true; return; }
                    entered++; total += n;
                });
                updateSectionProgress();
                const n = S.setting.expected_count, pt = S.setting.paper_total || 100;
                $('#n-entered').textContent = entered; $('#n-total').textContent = fmt(total);
                $('#n-total-ar').textContent = arabicDigits(fmt(total));
                $('#s-entered b').classList.toggle('done', entered >= n && !bad);
                const pipEl = $('#pips'); if (pipEl.children.length !== S.setting.question_count) pipEl.innerHTML = '<i></i>'.repeat(S.setting.question_count);
                const act = document.activeElement && document.activeElement.closest ? document.activeElement.closest('.mk-q') : null;
                inputs().forEach((inp, idx) => { const pv = inp.value.trim(); const ok = pv !== '' && !isNaN(Number(pv)) && Number(pv) <= S.setting.max[idx]; const pe = pipEl.children[idx]; if (pe) { pe.classList.toggle('on', ok); pe.classList.toggle('cur', !!act && +act.dataset.q === idx + 1 && !ok); } });
                const pct = pt ? Math.min(100, Math.round(total / pt * 100)) : 0;
                $('#ring-t').textContent = pct + '%';
                $('#ring-pg').style.strokeDashoffset = (263.9 * (1 - pct / 100)).toFixed(1);
                $('#ring').className = 'ring' + (pct < 50 ? ' low' : '') + (bad ? ' bad' : '');

                if (bad) setSv('bad', 'fa-triangle-exclamation', 'Check the marks', 'A mark is above its maximum');
                else if (S.pending > 0) setSv('wait', 'fa-spinner fa-spin', 'Saving…', 'Please wait a moment');
                else if (S.failed.size) setSv('bad', 'fa-circle-exclamation', 'Not saved', 'Use “Retry unsaved” below');
                else if (S.savedAt && entered >= n) setSv('', 'fa-check', 'Marks saved successfully!', 'Required section answers complete · at ' + S.savedAt);
                else if (S.savedAt) setSv('', 'fa-check', 'Marks saved', Math.max(0, n - entered) + ' required answer(s) left · at ' + S.savedAt);
                else if (entered >= n) setSv('', 'fa-check', 'Complete', 'Required section answers are entered');
                else if (entered === 0) setSv('idle', 'fa-pen', 'Ready for marks', 'Type a mark to begin');
                else setSv('wait', 'fa-pen', Math.max(0, n - entered) + ' required answer(s) left', 'Keep going — each mark saves automatically');
                $('#b-retry-wrap').style.display = S.failed.size ? '' : 'none'; $('#n-failed').textContent = S.failed.size;
            }

            E.grid.addEventListener('input', (e) => {
                const inp = e.target; if (inp.tagName !== 'INPUT') return;
                let v = inp.value.replace(',', '.').replace(/[^0-9.]/g, '');
                const p = v.indexOf('.'); if (p !== -1) v = v.slice(0, p + 1) + v.slice(p + 1).replace(/\./g, '').slice(0, 2);
                if (v !== inp.value) inp.value = v;
                const box = inp.closest('.mk-q'); const n = +box.dataset.q; const max = S.setting.max[n - 1];
                const bad = v !== '' && (isNaN(Number(v)) || Number(v) > max);
                box.classList.toggle('bad', bad); box.classList.remove('saved', 'err');
                live();
            });
            E.grid.addEventListener('focusin', (e) => { if (e.target.tagName === 'INPUT') { e.target.closest('.mk-q').classList.add('focus'); e.target.select(); if (window.innerWidth <= 991) e.target.scrollIntoView({ block: 'center', behavior: 'smooth' }); } });
            E.grid.addEventListener('focusout', (e) => { if (e.target.tagName === 'INPUT') { e.target.closest('.mk-q').classList.remove('focus'); commit(+e.target.closest('.mk-q').dataset.q); } });
            E.grid.addEventListener('keydown', (e) => {
                if (e.target.tagName !== 'INPUT') return;
                const n = +e.target.closest('.mk-q').dataset.q;
                if (e.key === 'Enter' || (e.key === 'ArrowDown')) {
                    e.preventDefault();
                    if (!commit(n)) return;
                    focusNext(n, 1);
                } else if (e.key === 'ArrowUp') { e.preventDefault(); focusNext(n, -1); }
            });

            /** Validate and queue a save for one question. Returns false when the value is not acceptable. */
            function commit(n) {
                const s = cur(); if (!s) return true;
                const inp = q(n); if (!inp) return true;
                const box = inp.closest('.mk-q'); const raw = inp.value.trim();
                const max = S.setting.max[n - 1]; const val = raw === '' ? null : Number(raw);
                if (raw !== '' && (isNaN(val) || val < 0 || val > max)) { box.classList.add('bad'); toast('Q' + n + ' is out of ' + fmt(max), 'err'); return false; }
                const section = sectionAt(n);
                const hasSavedMark = s.marks[n] !== undefined;
                if (val !== null && !hasSavedMark && section) {
                    const enteredInSection = inputs().filter((input) => {
                        const questionNo = +input.closest('.mk-q').dataset.q;
                        return questionNo !== n && questionNo >= section.start_question && questionNo <= section.end_question && input.value.trim() !== '';
                    }).length;
                    if (enteredInSection >= section.answer_count) {
                        box.classList.add('bad');
                        toast('Only ' + section.answer_count + ' question(s) may be marked in ' + section.name, 'err');
                        return false;
                    }
                }
                const norm = val === null ? '' : String(val);
                if (box.dataset.sent === norm) { box.classList.toggle('saved', val !== null); return true; }
                box.dataset.sent = norm;
                send(s, n, val, box);
                return true;
            }
            function send(s, n, val, box) {
                const key = s.id + '|' + n; S.pending++; box.classList.add('saving'); live();
                S.chain = S.chain.then(() => api(CFG.url.save, { method: 'POST', keepalive: true, body: { student_id: s.id, subject_id: S.sel.subject, question_no: n, value: val } }))
                    .then((res) => {
                        S.failed.delete(key); S.savedAt = clock(); applySummary(s, res.summary);
                        if (cur() === s) { box.classList.remove('saving', 'err'); box.classList.toggle('saved', val !== null); }
                    })
                    .catch((err) => {
                        S.failed.set(key, { s, n, val, box }); box.dataset.sent = '!'; box.classList.remove('saving'); box.classList.add('err');
                        toast(err.message || 'Could not save', 'err');
                    })
                    .finally(() => { S.pending--; if (cur()) live(); });
            }
            function applySummary(s, sum) {
                s.marks = sum.marks || {}; s.entered = sum.entered; s.total = sum.total; s.complete = sum.complete;
                const i = S.students.indexOf(s); if (i > -1) refreshItem(i);
            }
            $('#b-retry').addEventListener('click', () => { const items = [...S.failed.values()]; S.failed.clear(); items.forEach(f => { f.box.dataset.sent = f.val === null ? '' : String(f.val); send(f.s, f.n, f.val, f.box); }); });

            /** After the last question: wait for saves, then jump on. */
            async function finishStudent() {
                await S.chain; const s = cur(); if (!s) return;
                if (!s.complete) { const e = firstEmpty(); if (e) { e.focus(); toast((S.setting.expected_count - s.entered) + ' required answer(s) still missing', 'err'); return; } }
                toast('Saved · ' + fmt(s.total) + ' / ' + fmt(S.setting.paper_total), 'ok');
                const nxt = nextPending(S.cur);
                if (nxt === -1) { toast('All students in this list are done 🎉', 'ok'); return; }
                setTimeout(() => openStudent(nxt), 250);
            }
            function nextPending(from) {
                for (let k = 1; k <= S.students.length; k++) { const i = (from + k) % S.students.length; if (!S.students[i].complete && i !== from) return i; }
                return -1;
            }
            async function go(delta) {
                const inp = document.activeElement; if (inp && inp.tagName === 'INPUT') inp.blur();
                const ok = inputs().every(i => !i.closest('.mk-q').classList.contains('bad')); if (!ok) { toast('Fix the highlighted mark first', 'err'); return; }
                await S.chain; openStudent(S.cur + delta);
            }
            $('#b-prev').addEventListener('click', () => go(-1));
            $('#m-prev').addEventListener('click', () => go(-1)); $('#m-next').addEventListener('click', () => go(1));
            $('#b-back').addEventListener('click', () => { E.work.classList.remove('open'); $('#mobbar').style.display = 'none'; });
            $('#b-save-next').addEventListener('click', async () => { const inp = document.activeElement; if (inp && inp.tagName === 'INPUT') inp.blur(); if (inputs().some(i => i.closest('.mk-q').classList.contains('bad'))) return; finishStudent(); });
            $('#b-zero').addEventListener('click', async () => {
                const s = cur(); if (!s) return; await S.chain;
                try {
                    const res = await api(CFG.url.fill, { method: 'POST', body: { student_id: s.id, subject_id: S.sel.subject } });
                    S.savedAt = clock(); applySummary(s, res.summary); openStudent(S.cur); toast('Blank questions set to 0', 'ok');
                } catch (e) { toast(e.message, 'err'); }
            });
            document.addEventListener('keydown', (e) => {
                if (!e.altKey || !cur()) return;
                if (e.key === 'ArrowRight') { e.preventDefault(); go(1); } else if (e.key === 'ArrowLeft') { e.preventDefault(); go(-1); }
            });

            /** True when any box on screen differs from what was last sent to the server (e.g. a mark deleted a moment ago). */
            function hasUnsent() {
                if (!cur() || !S.setting) return false;
                return inputs().some((i) => {
                    const box = i.closest('.mk-q'); const raw = i.value.trim(); const num = Number(raw);
                    if (raw !== '' && isNaN(num)) return false;
                    return (raw === '' ? '' : String(num)) !== box.dataset.sent && box.dataset.sent !== '!';
                });
            }
            /** Send anything still waiting, e.g. when the tab is hidden, refreshed or closed. */
            function flushAll() {
                if (!cur() || !S.setting) return;
                inputs().forEach((i) => commit(+i.closest('.mk-q').dataset.q));
            }
            document.addEventListener('visibilitychange', () => { if (document.visibilityState === 'hidden') flushAll(); });
            window.addEventListener('pagehide', flushAll);
            window.addEventListener('beforeunload', (e) => {
                flushAll();
                if (S.pending > 0 || S.failed.size || hasUnsent()) { e.preventDefault(); e.returnValue = ''; }
            });
            window.addEventListener('resize', () => { if (window.innerWidth > 991) $('#mobbar').style.display = 'none'; });

            initSelectors();
        })();
    </script>
@endsection