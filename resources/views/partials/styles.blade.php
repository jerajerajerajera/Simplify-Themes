{{-- The Themes page. Colours come from Simplify's tokens, or Filament's own without Simplify; nothing here is themed by
     the theme being edited except the preview (.st-pv, --pv-*). --}}
<style>
    .st { --st-surface: var(--ps-surface, #fff); --st-raised: var(--ps-raised, #f4f4f5); --st-field: var(--ps-field, #fff); --st-ink: var(--ps-ink, #18181b);
        --st-muted: var(--ps-muted, #71717a); --st-line: var(--ps-line, #e4e4e7); --st-warn: var(--ps-warn, #d97706); --st-ok: var(--ps-ok, #16a34a);
        --st-primary: var(--primary-600, #2563eb); --st-r: var(--ps-radius, 8px);
        display: flex; flex-direction: column; min-height: 0; color: var(--st-ink); }
    .dark .st { --st-surface: var(--ps-surface, #18181b); --st-raised: var(--ps-raised, #27272a); --st-field: var(--ps-field, #18181b); --st-ink: var(--ps-ink, #fafafa);
        --st-muted: var(--ps-muted, #a1a1aa); --st-line: var(--ps-line, #ffffff1a); --st-warn: var(--ps-warn, #fbbf24); --st-ok: var(--ps-ok, #4ade80); --st-primary: var(--primary-500, #3b82f6); }
    [x-cloak] { display: none !important; }
    /* Text fits its box in every language (TH-B22), the same rule as Simplify's tokens.css so it also holds without
       Simplify: a word too long for its box breaks instead of sticking out, a row or grid may make a cell narrower than
       its longest word, and the label of a control or a heading breaks with a hyphen where the browser knows the
       language. Short words never get one. tests/panel/text-fit.cjs checks it with the longest translations. */
    :where(.st, .st-mine) { overflow-wrap: anywhere; }
    :where(.st, .st-mine) :where(button, [role="tab"], label, summary, h3, b, strong, .st-lbl, .st-field > span) { -webkit-hyphens: auto; hyphens: auto;
        hyphenate-limit-chars: 10 4 4; -webkit-hyphenate-limit-before: 4; -webkit-hyphenate-limit-after: 4; }
    :where(.st, .st-mine) :where(button, [role="tab"], label, summary) :where(small, p) { -webkit-hyphens: manual; hyphens: manual; }
    .st-i { width: 16px; height: 16px; flex: none; }
    .st-locked { display: flex; flex-wrap: wrap; align-items: center; gap: 8px 12px; margin: 4px 20px 12px 0; padding: 10px 12px; border: 1px solid color-mix(in srgb, var(--st-warn) 55%, transparent); border-radius: var(--st-r); background: color-mix(in srgb, var(--st-warn) 10%, transparent); font-size: 13px; }
    .st-locked > .st-i { color: var(--st-warn); }
    .st-locked span { flex: 1 1 220px; min-width: 0; }
    .st-core .st-locked { margin-left: 16px; }
    /* What cannot be changed looks that way: paler, and the pointer says no. */
    .st-edit:disabled > section { opacity: .55; }
    .st-edit:disabled :is(button, input, select, label) { cursor: not-allowed; }
    .st-namebar { display: flex; flex-wrap: wrap; align-items: center; gap: 8px 12px; padding: 4px 0 12px; }
    .st-doc-who { display: flex; flex-wrap: wrap; align-items: center; gap: 6px; min-width: 0; }
    .st-namebar > div { flex: 1; min-width: 0; max-width: 320px; }
    .st-namebar .st-input { width: 100%; }
    .st-core .st-namebar { padding-left: 16px; }
    .st-bar { display: flex; align-items: center; gap: 8px; border-bottom: 1px solid var(--st-line); }
    .st-tabs { display: flex; gap: 2px; overflow-x: auto; scrollbar-width: none; flex: 1; min-width: 0; }
    .st-tab { display: inline-flex; align-items: center; gap: 7px; padding: 8px 12px 10px; border: 0; border-bottom: 2px solid transparent; background: none; color: var(--st-muted); font-weight: 600; white-space: nowrap; cursor: pointer; }
    .st-tab[aria-selected="true"] { color: var(--st-ink); border-bottom-color: var(--st-primary); }
    .st-split { display: grid; grid-template-columns: minmax(0, 1fr) 360px; gap: 0; min-height: 0; }
    .st-edit { min-width: 0; padding-bottom: 80px; }
    .st-sec { padding: 16px 20px 8px 0; }
    .st-sec + .st-sec { border-top: 1px solid var(--st-line); }
    .st-sec h3 { margin: 0 0 2px; font-size: 15px; font-weight: 600; }
    .st-sec-head { display: flex; align-items: center; justify-content: space-between; gap: 8px; }
    .st-hint { margin: 0 0 10px; color: var(--st-muted); font-size: 13px; }
    .st-css { display: block; width: 100%; min-height: 280px; padding: 10px 12px; border: 1px solid var(--st-line); border-radius: var(--ps-radius, 10px); background: var(--st-field); color: var(--st-ink); font: 13px/1.55 var(--ps-mono, ui-monospace, SFMono-Regular, Menlo, Consolas, monospace); tab-size: 2; white-space: pre; resize: vertical; }
    .st-tab-hint { margin: 16px 20px 0 0; }
    .st-pelican .st-tab-hint { margin: 0 0 12px; }
    .st-empty { color: var(--st-muted); font-size: 13px; margin: 6px 0; }
    .st-error { color: var(--ps-danger, #dc2626); font-size: 12px; margin: 4px 0 0; }
    .st-colhead, .st-row { display: grid; grid-template-columns: 160px 1fr 1fr; gap: 10px; align-items: center; }
    .st-colhead { font-size: 12px; font-weight: 600; color: var(--st-muted); padding-bottom: 4px; }
    .st-row { padding: 7px 0; border-top: 1px solid var(--st-line); }
    .st-row-one { grid-template-columns: 160px minmax(0, 220px); }
    .st-lbl { font-weight: 500; }
    .st-lbl small, .st-field small { display: block; color: var(--st-muted); font-weight: 400; font-size: 12px; }
    .st-swatch { display: flex; align-items: center; gap: 8px; height: 36px; padding: 0 8px 0 4px; border: 1px solid var(--st-line); border-radius: var(--st-r); background: var(--st-field); }
    .st-swatch input[type=color] { width: 28px; height: 28px; padding: 0; border: 0; border-radius: 6px; background: none; cursor: pointer; }
    .st-swatch input[type=text] { width: 100%; min-width: 0; border: 0; background: none; font: 12px ui-monospace, Menlo, Consolas, monospace; color: inherit; }
    .st-pills, .st-actions { display: flex; flex-wrap: wrap; gap: 6px; }
    .st-actions { margin-top: 12px; }
    .st-helpers { margin: 0 0 12px; }
    .st-group { padding: 12px 0 5px; color: var(--st-muted); font-size: 11px; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; }
    .st-part { display: grid; grid-template-columns: 34px 116px minmax(0, 1fr); align-items: center; gap: 10px; padding: 8px 0; border-top: 1px solid var(--st-line); }
    .st-part .st-range { max-width: 380px; }
    .st-part.is-linked .st-range input { opacity: .5; }
    .st-chain { display: grid; place-items: center; width: 32px; height: 32px; padding: 0; border: 1px solid var(--st-line); border-radius: var(--st-r); background: var(--st-surface); color: var(--st-muted); cursor: pointer; }
    .st-chain span { display: grid; }
    .st-chain[aria-pressed="true"] { border-color: var(--st-primary); background: color-mix(in srgb, var(--st-primary) 10%, var(--st-surface)); color: var(--st-primary); }
    .st-chain:focus-visible { outline: 2px solid var(--st-primary); outline-offset: 2px; }
    .st-btn-colour { display: flex; flex-wrap: wrap; align-items: center; gap: 12px; }
    .st-btn-col { display: inline-flex; align-items: center; gap: 6px; color: var(--st-muted); font-size: 12px; }
    .st-pill { padding: 2px 9px; border-radius: 99px; font-size: 12px; font-weight: 600; }
    .st-pill.is-ok { color: var(--st-ok); background: color-mix(in srgb, var(--st-ok) 13%, transparent); }
    .st-pill.is-warn { color: var(--st-warn); background: color-mix(in srgb, var(--st-warn) 14%, transparent); }
    .st-btn { display: inline-flex; align-items: center; gap: 7px; height: 34px; padding: 0 12px; border: 1px solid var(--st-line); border-radius: var(--st-r); background: var(--st-surface); color: inherit; font-weight: 600; font-size: 13px; white-space: nowrap; cursor: pointer; }
    .st-btn:hover, .st-btn[aria-pressed="true"] { background: var(--st-raised); }
    .st-btn[aria-pressed="true"] { border-color: var(--st-primary); }
    .st-btn.is-primary { background: var(--st-primary); border-color: var(--st-primary); color: #fff; }
    .st-peek, .st-close { display: none; }
    .st-choices { display: grid; grid-template-columns: repeat(auto-fill, minmax(150px, 1fr)); gap: 8px; width: 100%; }
    .st-choice { display: flex; flex-direction: column; gap: 3px; padding: 10px 12px; border: 1px solid var(--st-line); border-radius: var(--st-r); background: var(--st-surface); color: inherit; text-align: left; cursor: pointer; }
    .st-choice[aria-pressed="true"] { border-color: var(--st-primary); box-shadow: 0 0 0 1px var(--st-primary); }
    .st-choice:disabled { opacity: .5; cursor: default; }
    .st-choice b { font-size: 13px; }
    .st-choice small { color: var(--st-muted); font-size: 12px; }
    .st-sample { font-size: 21px; line-height: 1.15; }
    /* The overview: a card per theme, its light and dark side by side, then who uses it. */
    .st-overview[hidden], .st-editor[hidden], .st-bar[hidden], .st-wizard[hidden], fieldset.st-edit[hidden] { display: none !important; }
    .st-editor { display: flex; flex-direction: column; min-height: 0; }
    fieldset.st-edit { margin: 0; border: 0; padding-top: 0; padding-right: 0; min-width: 0; }
    .st-core .st-overview { padding-left: 16px; }
    .st-cards { display: grid; grid-template-columns: repeat(auto-fill, minmax(min(100%, 210px), 1fr)); gap: 12px; }
    .st-card { position: relative; border: 1px solid var(--st-line); border-radius: var(--st-r); background: var(--st-surface); }
    .st-card.is-selected { border-color: var(--st-primary); box-shadow: 0 0 0 1px var(--st-primary); }
    .st-card-open { border-radius: var(--st-r); }
    .st-card-open:focus-visible, .st-slot:focus-visible, .st-new-card:focus-visible, .st-skip:focus-visible { outline: 2px solid var(--st-primary); outline-offset: 2px; }
    .st-card-open { display: grid; grid-template-columns: minmax(0, 1fr); width: 100%; padding: 0; border: 0; background: none; color: inherit; text-align: left; font: inherit; cursor: pointer; }
    .st-card-pv { display: grid; grid-template-columns: 1fr 1fr; height: 84px; overflow: hidden; border-radius: calc(var(--st-r) - 1px) calc(var(--st-r) - 1px) 0 0; }
    .st-card-half { display: grid; align-content: end; padding: 10px; }
    .st-card-half > span { display: grid; gap: 4px; width: 80%; padding: 7px; border: 1px solid; box-shadow: 0 2px 6px rgb(0 0 0 / .15); }
    .st-card-half i { display: block; height: 4px; width: 70%; border-radius: 2px; opacity: .75; }
    .st-card-half i + i { width: 45%; }
    .st-card-half b { display: block; width: 28px; height: 7px; margin-top: 2px; border-radius: 4px; }
    .st-card-info { display: grid; grid-template-columns: minmax(0, 1fr); gap: 5px; padding: 9px 12px 10px; border-top: 1px solid var(--st-line); }
    .st-card-top { display: flex; align-items: center; gap: 6px; min-height: 22px; }
    .st-card-top b { min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; font-size: 14px; }
    .st-card-meta { color: var(--st-muted); font-size: 12px; }
    .st-card-used { display: flex; flex-wrap: wrap; align-items: center; gap: 5px; min-height: 21px; }
    .st-card-lbl { color: var(--st-muted); font-size: 11px; font-weight: 700; letter-spacing: .05em; text-transform: uppercase; }
    .st-card-none { color: var(--st-muted); font-size: 12px; }
    .st-tag { display: inline-block; max-width: 100%; overflow: hidden; text-overflow: ellipsis; padding: 1px 7px; border: 1px solid var(--st-line); border-radius: 99px; color: var(--st-muted); font-size: 11px; font-weight: 700; white-space: nowrap; }
    .st-tag.is-everyone { background: var(--st-primary); border-color: var(--st-primary); color: #fff; }
    .st-tag.is-admins { color: #b45309; border-color: rgb(217 119 6 / .45); }
    .st-tag.is-you { color: #0369a1; border-color: rgb(14 165 233 / .45); }
    .st-tag.is-status { color: #15803d; border-color: rgb(22 163 74 / .45); }
    .dark .st-tag.is-admins { color: #fbbf24; } .dark .st-tag.is-you { color: #7dd3fc; } .dark .st-tag.is-status { color: #86efac; }
    .st-tag.is-draft { color: var(--st-warn); border-color: color-mix(in srgb, var(--st-warn) 55%, transparent); }
    .st-tag .st-i { display: inline-block; width: 11px; height: 11px; margin-right: 3px; vertical-align: -1px; }
    /* The home screen: what is in use now, then the panel's own themes and the built-in ones. */
    .st-sec-line { justify-content: flex-start; align-items: baseline; flex-wrap: wrap; gap: 4px 10px; margin-bottom: 8px; }
    .st-sec-line small { color: var(--st-muted); font-size: 13px; }
    .st-inuse { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); border-block: 1px solid var(--st-line); }
    .st-slot { display: grid; grid-template-columns: 44px minmax(0, 1fr); align-items: center; gap: 10px; padding: 10px 12px 10px 0; border: 0; background: none; color: inherit; font: inherit; text-align: left; cursor: pointer; }
    .st-slot + .st-slot { padding-left: 12px; border-left: 1px solid var(--st-line); }
    .st-slot > span:last-child { display: grid; min-width: 0; }
    .st-slot b { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; font-size: 14px; }
    .st-slot small { min-height: 18px; color: var(--st-muted); font-size: 12px; }
    .st-slot:hover b { text-decoration: underline; }
    .st-mini { display: grid; grid-template-columns: 1fr 1fr; width: 44px; height: 30px; flex: none; overflow: hidden; border: 1px solid var(--st-line); border-radius: 7px; }
    .st-mini i { display: grid; place-items: center; }
    .st-mini i::after { content: ""; width: 9px; height: 5px; border-radius: 3px; background: var(--a); }
    .st-new-card { display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 4px; min-height: 120px; padding: 10px; border: 1.5px dashed var(--st-line); border-radius: var(--st-r); background: none; color: var(--st-muted); font: inherit; font-size: 13px; font-weight: 600; cursor: pointer; }
    .st-new-card:hover { border-color: var(--st-muted); color: var(--st-ink); }
    /* The selected theme, above the live preview: its name, who uses it and what you can do with it. */
    .st-detail { display: grid; grid-template-columns: minmax(0, 1fr); gap: 5px; }
    .st-detail-top { display: flex; align-items: center; gap: 8px; min-width: 0; }
    .st-detail-top b { min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; font-size: 17px; }
    .st-detail-acts { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 6px; }
    .st-pop { position: relative; display: inline-flex; }
    .st-pop .st-menu { top: 38px; right: auto; left: 0; }
    .st-pop.is-end .st-menu { right: 0; left: auto; }
    .st-card-dots { width: 34px; padding: 0; justify-content: center; }
    /* New theme: the wizard takes the whole content box; its buttons stay in sight at the bottom. */
    .st-wizard { display: flex; flex-direction: column; min-width: 0; }
    .st-core .st-wizard { padding-left: 16px; }
    .st-wiz-head .st-sec-head { justify-content: flex-start; gap: 12px; }
    .st-wiz-steps { display: inline-flex; align-items: center; gap: 5px; margin-left: auto; color: var(--st-muted); font-size: 12px; font-weight: 600; font-variant-numeric: tabular-nums; }
    .st-wiz-steps i { width: 22px; height: 4px; border-radius: 2px; background: var(--st-line); }
    .st-wiz-steps i.is-on { background: var(--st-primary); }
    .st-wiz-steps span { margin-left: 4px; }
    .st-wiz-start { grid-template-columns: repeat(auto-fill, minmax(min(100%, 220px), 1fr)); margin-bottom: 6px; }
    .st-tpls { grid-template-columns: repeat(auto-fill, minmax(min(100%, 150px), 1fr)); }
    .st-tpls .st-card-pv { height: 60px; }
    .st-field-top { align-items: start; }
    .st-wiz-foot { position: sticky; bottom: 0; z-index: 8; display: flex; flex-wrap: wrap; align-items: center; gap: 8px; margin-top: 8px; padding: 12px 20px 12px 0; border-top: 1px solid var(--st-line); background: var(--st-band, var(--s-bg, var(--st-surface))); }
    .st-skip { margin-right: auto; padding: 4px 0; border: 0; background: none; color: var(--st-muted); font: inherit; font-size: 13px; text-decoration: underline; cursor: pointer; }
    .st-skip:hover { color: var(--st-ink); }
    .st[data-view="home"] .st-side { height: min(680px, calc(var(--s-fit, 100vh) - 60px)); }
    .st-menu { position: absolute; right: 0; top: 28px; z-index: 30; display: grid; gap: 1px; width: 220px; padding: 5px; border: 1px solid var(--st-line); border-radius: 10px; background: var(--st-surface); box-shadow: 0 12px 30px rgb(0 0 0 / .25); }
    .st-menu button { display: flex; align-items: flex-start; gap: 8px; padding: 7px 8px; border: 0; border-radius: 6px; background: none; color: inherit; font: inherit; font-size: 13px; text-align: left; cursor: pointer; }
    .st-menu button:hover:not(:disabled) { background: var(--st-raised); }
    .st-menu button:disabled { color: var(--st-muted); cursor: default; }
    .st-menu button.is-danger { color: var(--st-danger, #dc2626); }
    .st-menu small { display: block; font-size: 11.5px; }
    .st-menu hr { margin: 3px 0; border: 0; border-top: 1px solid var(--st-line); }
    .st-field { display: grid; grid-template-columns: 160px minmax(0, 1fr); align-items: center; gap: 10px; padding: 9px 0; }
    .st-field + .st-field { border-top: 1px solid var(--st-line); }
    .st-input { width: 100%; max-width: 360px; height: 36px; padding: 0 10px; border: 1px solid var(--st-line); border-radius: var(--st-r); background: var(--st-field); color: inherit; }
    .st-switch { display: inline-flex; align-items: center; gap: 10px; cursor: pointer; }
    .st-switch input { position: absolute; opacity: 0; }
    .st-switch i { position: relative; width: 40px; height: 22px; flex: none; border-radius: 99px; background: var(--st-line); transition: background .15s; }
    .st-switch i::after { content: ""; position: absolute; top: 3px; left: 3px; width: 16px; height: 16px; border-radius: 50%; background: #fff; transition: transform .15s; }
    .st-switch input:checked + i { background: var(--st-primary); }
    .st-switch input:checked + i::after { transform: translateX(18px); }
    .st-switch input:focus-visible + i { outline: 2px solid var(--st-primary); outline-offset: 2px; }
    .st-switch .st-hint { margin: 0; }
    .st-range { display: flex; align-items: center; gap: 10px; max-width: 420px; }
    .st-range input { flex: 1; min-width: 0; accent-color: var(--st-primary); }
    /* A value in words ("Round", "Στρογγυλό") takes the room it needs; a number keeps its 44 px. */
    .st-range output { flex: none; min-width: 44px; white-space: nowrap; text-align: right; color: var(--st-muted); font-size: 12px; font-variant-numeric: tabular-nums; }
    .st-seg { display: inline-flex; flex-wrap: wrap; gap: 2px; padding: 3px; border-radius: var(--st-r); background: var(--st-raised); justify-self: start; }
    .st-seg button { display: inline-flex; align-items: center; padding: 5px 11px; border: 0; border-radius: 6px; background: none; color: var(--st-muted); font-size: 13px; font-weight: 600; cursor: pointer; }
    .st-seg button[aria-pressed="true"] { background: var(--st-surface); color: var(--st-ink); box-shadow: 0 1px 2px rgb(0 0 0 / .12); }
    .st-bgmode { margin-bottom: 10px; }
    .st-bgmode button { gap: 6px; }
    .st-file-meta .st-pill { margin-left: 6px; vertical-align: 1px; }
    .st-file { display: flex; align-items: center; gap: 8px; padding: 8px 0; border-top: 1px solid var(--st-line); }
    .st-thumb { width: 44px; height: 32px; flex: none; border-radius: 6px; background: var(--st-raised) center / cover; }
    .st-aa { display: grid; place-items: center; font-size: 15px; font-weight: 700; }
    .st-file-meta { margin-right: auto; min-width: 0; overflow-wrap: anywhere; }
    .st-file-meta small { display: block; color: var(--st-muted); font-size: 12px; }
    .st-note { display: flex; gap: 8px; align-items: center; color: var(--st-muted); font-size: 13px; padding: 12px 0; }
    .st-side { position: sticky; top: 0; align-self: start; display: flex; flex-direction: column; gap: 10px; height: min(560px, calc(var(--s-fit, 100vh) - 60px)); padding: 14px 0 14px 16px; border-left: 1px solid var(--st-line); }
    .st-side-head { display: flex; align-items: center; justify-content: space-between; gap: 8px; }
    .st-scrim { display: none; }
    .st-unsaved { position: fixed; left: 50%; bottom: max(20px, env(safe-area-inset-bottom)); z-index: 40; display: flex; align-items: center; gap: 10px; padding: 8px 8px 8px 14px; transform: translateX(-50%);
        border: 1px solid color-mix(in srgb, var(--st-warn) 55%, transparent); border-radius: 14px; background: var(--st-surface); box-shadow: 0 14px 36px rgb(0 0 0 / .18); white-space: nowrap; }
    .st-unsaved > .st-i { color: var(--st-warn); }

    /* Preview */
    /* In a low window the example is longer than its box: it scrolls, nothing of it is cut off for good. */
    .st-pv { position: relative; flex: 1; min-height: 0; overflow: hidden auto; scrollbar-width: thin; border: 1px solid var(--st-line); border-radius: 12px; background: var(--pv-bg); color: var(--pv-ink); font-family: var(--pv-font); font-size: 13px; }
    .st-pv-bg { position: absolute; inset: -20px; background-position: center; pointer-events: none; }
    .st-pv-fx { position: absolute; inset: 0; width: 100%; height: 100%; pointer-events: none; display: block; }
    .st-pv-pel { position: relative; }
    .st-fxs { grid-template-columns: repeat(auto-fill, minmax(110px, 1fr)); }
    .st-fxs .st-choice { padding: 8px; gap: 6px; }
    .st-fx-thumb { display: block; width: 100%; height: 40px; border-radius: 6px; background: var(--st-raised, rgb(127 127 127 / .12)); }
    .st-dirbox { display: flex; align-items: center; gap: 14px; }
    .st-dirbox output { color: var(--st-muted); font-size: 12px; font-variant-numeric: tabular-nums; }
    .st-dial { width: 84px; height: 84px; flex: none; border-radius: 50%; cursor: grab; touch-action: none; }
    .st-dial:focus-visible { outline: 2px solid var(--st-primary); outline-offset: 3px; }
    .st-dial svg { display: block; width: 100%; height: 100%; }
    .st-dial-ring { fill: var(--st-raised, transparent); stroke: var(--st-line); stroke-width: 1.5; }
    .st-dial-ticks { fill: none; stroke: var(--st-muted); stroke-width: 1.5; }
    .st-dial-hand { transform-origin: 50px 50px; }
    .st-dial-hand path:first-child { fill: none; stroke: var(--st-primary); stroke-width: 3.5; stroke-linecap: round; }
    .st-dial-tip { fill: var(--st-primary); }
    .st-gpre { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 4px; }
    .st-gpre button { width: 44px; height: 28px; padding: 0; border: 1px solid var(--st-line); border-radius: 7px; cursor: pointer; }
    .st-gpre button:focus-visible { outline: 2px solid var(--st-primary); outline-offset: 2px; }
    .st-gwrap { position: relative; padding: 14px 9px 24px; user-select: none; touch-action: none; }
    .st-gbar { position: relative; height: 30px; border: 1px solid var(--st-line); border-radius: 8px; cursor: copy;
        background-image: var(--g), conic-gradient(#ccc 25%, #fff 0 50%, #ccc 0 75%, #fff 0); background-size: auto, 12px 12px; }
    .st-gstop { position: absolute; top: calc(100% + 4px); width: 18px; height: 18px; margin-left: -9px; border: 2px solid var(--st-surface); border-radius: 5px; box-shadow: 0 0 0 1px var(--st-muted); cursor: ew-resize; }
    .st-gstop.is-on { box-shadow: 0 0 0 2px var(--st-primary); }
    .st-gmid { position: absolute; bottom: calc(100% + 4px); width: 9px; height: 9px; margin-left: -4.5px; border-radius: 1px; background: var(--st-muted); transform: rotate(45deg); cursor: ew-resize; }
    .st-gmid:hover { background: var(--st-primary); }
    .st-gmid.is-seam { background: var(--st-warn); }
    .st-gsel { display: flex; align-items: center; gap: 10px; }
    .st-gsel input[type=color] { width: 40px; height: 32px; padding: 2px; border: 1px solid var(--st-line); border-radius: 8px; background: var(--st-surface); cursor: pointer; }
    .st-gsel .st-input { width: 100px; font-family: ui-monospace, monospace; }
    .st-gshape { grid-template-columns: repeat(3, minmax(0, 1fr)); }
    .st-gshape i { display: block; align-self: stretch; width: 100%; height: 28px; border: 1px solid var(--st-line); border-radius: 6px; }
    .st-fx-colour { display: flex; align-items: center; gap: 14px; flex-wrap: wrap; }
    .st-fx-colour input[type=color] { width: 40px; height: 30px; padding: 2px; border: 1px solid var(--st-line); border-radius: 8px; background: var(--st-surface); cursor: pointer; }
    .st-fx-colour input[type=color]:disabled { opacity: .4; cursor: default; }
    .st-pv-in { position: relative; display: flex; flex-direction: column; gap: calc(10px * var(--pv-d)); padding: calc(12px * var(--pv-d)); }
    .st-pv-top { display: flex; align-items: center; gap: 8px; }
    .st-pv-name { margin-right: auto; font-family: var(--pv-head); font-size: 17px; font-weight: 700; }
    .st-pv-icon { display: grid; place-items: center; width: 28px; height: 28px; border: 1px solid var(--pv-line); border-radius: var(--pv-r-btn, calc(var(--pv-r) * .6)); background: var(--pv-surface); }
    .st-pv-btn { padding: 6px 10px; border: 1px solid var(--pv-btn); border-radius: var(--pv-r-btn, calc(var(--pv-r) * .6)); background: var(--pv-btn); color: var(--pv-btn-on); font-size: 12px; font-weight: 600; }
    /* The main button's fill (Shapes › Buttons), in the preview's top bar and in the parts. */
    .st-pv[data-btn="soft"] :is(.st-pv-btn, .st-pv-b.is-main) { border-color: transparent; background: color-mix(in srgb, var(--pv-btn) 16%, var(--pv-surface)); color: var(--pv-btn); }
    .st-pv[data-btn="outline"] :is(.st-pv-btn, .st-pv-b.is-main) { background: transparent; color: var(--pv-btn); }
    .st-pv-chips { display: flex; gap: 6px; }
    .st-pv-chips span { padding: 3px 10px; border: 1px solid var(--pv-line); border-radius: var(--pv-r-badge, 99px); background: var(--pv-surface); color: var(--pv-muted); font-size: 11px; font-weight: 600; }
    .st-pv-chips .is-on { border-color: transparent; background: var(--pv-ink); color: var(--pv-surface); }
    .st-pv-card { padding: calc(11px * var(--pv-d)); border: 1px solid var(--pv-line); border-radius: var(--pv-r-card, var(--pv-r)); background: var(--pv-surface); box-shadow: var(--pv-shadow); }
    .st-pv-r { display: flex; align-items: center; gap: 8px; }
    .st-pv-r b { margin-right: auto; font-family: var(--pv-head); font-size: 14px; }
    .st-pv-ico { width: 28px; height: 28px; flex: none; border-radius: calc(var(--pv-r) * .5); background: linear-gradient(#5fa83a 0 38%, #8b5a2b 38%); }
    .st-pv-ico.is-grey { background: linear-gradient(#9aa4ad 0 40%, #5d6770 40%); }
    .st-pv-st { padding: 2px 7px; border-radius: var(--pv-r-badge, 99px); font-size: 10px; font-weight: 700; }
    .st-pv-st.is-ok { color: var(--pv-ok); background: color-mix(in srgb, var(--pv-ok) 14%, transparent); }
    .st-pv-st.is-warn { color: var(--pv-warn); background: color-mix(in srgb, var(--pv-warn) 16%, transparent); }
    .st-pv-st.is-no { color: var(--pv-danger); background: color-mix(in srgb, var(--pv-danger) 14%, transparent); }
    .st-pv-meters { display: grid; grid-template-columns: 1fr 1fr; gap: 6px; margin-top: 8px; }
    .st-pv-meters > span { padding: 6px 8px; border-radius: calc(var(--pv-r) * .5); background: var(--pv-raised); color: var(--pv-muted); font-size: 11px; }
    .st-pv-meters em { float: right; color: var(--pv-ok); font-family: var(--pv-mono); font-style: normal; font-weight: 600; }
    .st-pv-meters i { display: block; height: 4px; margin-top: 5px; overflow: hidden; border-radius: 4px; background: var(--pv-line); }
    .st-pv-meters i b { display: block; height: 100%; background: var(--pv-accent); }
    .st-pv-players { margin-top: 6px; color: var(--pv-ok); font-family: var(--pv-mono); font-size: 12px; font-weight: 600; }
    .st-pv-con { padding: 9px 10px; border: 1px solid var(--pv-con-line); border-radius: var(--pv-r); background: var(--pv-con-bg); color: var(--pv-con-ink); font: 11px/1.55 var(--pv-mono); }
    .st-pv-con .is-warn { color: #e5b450; }
    .st-pv-con .is-ok { color: #86cf9d; }
    /* The parts on Shapes: buttons, fields, badges, a card and a menu; the part of the row being pointed at gets a dashed edge. */
    .st-pv-parts { overflow-y: auto; max-height: 100%; }
    .st-pv-cap { color: var(--pv-muted); font-size: 10px; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; }
    .st-pv-row { display: flex; flex-wrap: wrap; align-items: center; gap: 6px; }
    .st-pv-acts { margin-top: 9px; }
    .st-pv-b { display: inline-flex; align-items: center; justify-content: center; height: var(--pv-bh); padding: 0 11px; border: 1px solid var(--pv-line); border-radius: var(--pv-r-btn); background: var(--pv-surface); font-size: 12px; font-weight: 600; white-space: nowrap; }
    .st-pv-b.is-main { border-color: var(--pv-btn); background: var(--pv-btn); color: var(--pv-btn-on); }
    .st-pv-b.is-danger { border-color: color-mix(in srgb, var(--pv-danger) 35%, var(--pv-line)); background: color-mix(in srgb, var(--pv-danger) 8%, var(--pv-surface)); color: var(--pv-danger); }
    .st-pv-b.is-icon { width: var(--pv-bh); padding: 0; }
    .st-pv-f { display: flex; flex: 1 1 110px; align-items: center; justify-content: space-between; min-width: 0; height: 30px; padding: 0 10px; border: 1px solid var(--pv-line); border-radius: var(--pv-r-field); background: var(--pv-surface); color: var(--pv-muted); font-size: 12px; }
    .st-pv-menu { display: grid; gap: 1px; align-self: flex-start; width: min(100%, 170px); padding: 4px; border: 1px solid var(--pv-line); border-radius: var(--pv-r-popup); background: var(--pv-surface); box-shadow: var(--pv-shadow); }
    .st-pv-menu span { padding: 5px 8px; border-radius: min(8px, calc(var(--pv-r-popup) * .5)); font-size: 12px; }
    .st-pv-menu .is-on { background: var(--pv-raised); }
    .st-pv [data-part] { outline: 2px dashed transparent; outline-offset: 2px; transition: outline-color .12s; }
    .st-pv[data-mark="card"] [data-part="card"], .st-pv[data-mark="btn"] [data-part="btn"], .st-pv[data-mark="field"] [data-part="field"], .st-pv[data-mark="badge"] [data-part="badge"], .st-pv[data-mark="popup"] [data-part="popup"] { outline-color: var(--pv-accent); }
    .st-pv-pel-top { position: relative; display: flex; align-items: center; gap: 7px; height: 34px; padding: 0 10px; border-bottom: 1px solid var(--pv-line); background: var(--pv-surface); font-weight: 700; font-size: 12px; }
    .st-pv-pel-top i { width: 13px; height: 13px; border-radius: 4px; background: var(--pv-accent); transform: rotate(45deg) scale(.8); }
    .st-pv-table { overflow: hidden; border: 1px solid var(--pv-line); border-radius: 10px; background: var(--pv-surface); font-size: 11px; }
    .st-pv-table > div { display: flex; justify-content: space-between; padding: 7px 9px; border-top: 1px solid var(--pv-line); }
    .st-pv-table > div:first-child { border-top: 0; background: var(--pv-raised); color: var(--pv-muted); font-weight: 600; }

    /* The ⋯ menu shows every item in full; a long one wraps instead of ending in "…" (TH-B18). */
    body:has(form.st) .fi-dropdown-panel { width: max-content !important; max-width: min(360px, calc(100vw - 24px)) !important; }
    body:has(form.st) .fi-dropdown-list-item-label { overflow: visible; white-space: normal; text-overflow: clip; }

    /* With Simplify the editor fills the page's card: it keeps the same inset from the card's edge as other pages (TH-B14). */
    .st-core .st-edit { padding-left: 16px; }
    .st-core .st-tabs { padding-left: 4px; }

    /* In Simplify's Admin page the page scrolls in its card under a title band of 52px: the tabs stay under the band and
       the preview beside them, in sight however far the editor scrolls. */
    @media (min-width: 601px) {
        html.ps-shell-menu:not(.ps-frame) .st-core .st-bar { position: sticky; top: var(--st-top, 52px); z-index: 9; background: var(--st-band, var(--s-bg, var(--st-surface))); }
    }
    @media (min-width: 901px) {
        html.ps-shell-menu:not(.ps-frame) .st-core .st-side { top: calc(var(--st-top, 52px) + 46px); height: min(560px, calc(100dvh - var(--st-top, 52px) - 310px)); }
        /* Home and the wizard have no tabs above the preview. */
        html.ps-shell-menu:not(.ps-frame) .st-core:not([data-view="editor"]) .st-side { top: var(--st-top, 52px); }
        html.ps-shell-menu:not(.ps-frame) .st-core[data-view="home"] .st-side { height: min(680px, calc(100dvh - var(--st-top, 52px) - 200px)); }
    }

    /* Without Simplify the page looks like Pelican's own: sections are cards on the grey page. */
    .st-pelican .st-bar { margin-bottom: 16px; }
    .st-pelican .st-edit { padding-right: 20px; }
    .st-pelican .st-sec { margin-bottom: 16px; padding: 16px 20px; border: 1px solid var(--st-line); border-radius: 12px; background: var(--st-surface); }
    .st-pelican .st-sec + .st-sec { border-top: 1px solid var(--st-line); }
    .st-pelican .st-side { padding: 14px; border: 1px solid var(--st-line); border-radius: 12px; background: var(--st-surface); }

    /* Phone and narrow windows: the preview is a sheet from below, opened with "Live preview". */
    @media (max-width: 900px) {
        .st-split { grid-template-columns: minmax(0, 1fr); }
        .st-sec { padding-right: 0; }
        /* With Simplify the page's box scrolls: the same room on the right as on the left keeps cards and fields in the
           middle, and out from under the scroll bar (TH-B20). */
        .st-core .st-sec, .st-core .st-namebar, .st-core .st-wiz-foot { padding-right: 16px; }
        /* On the home screen the selected theme and a short preview stand above the list; no sheet. */
        .st[data-view="home"] .st-side { position: static; order: -1; z-index: auto; height: auto; max-height: none; padding: 4px 0 14px; border-radius: 0; border-bottom: 1px solid var(--st-line); background: none; box-shadow: none; transform: none; visibility: visible; pointer-events: auto; transition: none; }
        .st-core[data-view="home"] .st-side { padding-inline: 16px; }
        .st[data-view="home"] .st-close, .st[data-view="home"] .st-pv-in > .st-pv-con, .st[data-view="home"] .st-pv-in > .st-pv-card + .st-pv-card, .st[data-view="home"] .st-pv-table > div:nth-child(n + 3) { display: none; }
        /* The buttons wrap here, so a menu hangs from the row of buttons, never off the side of the screen. */
        .st-detail-acts { position: relative; }
        .st-detail-acts .st-pop { position: static; }
        .st-detail-acts .st-pop .st-menu { top: calc(100% + 4px); right: auto; left: 0; max-width: 100%; }
        .st-inuse { grid-template-columns: minmax(0, 1fr); }
        .st-slot + .st-slot { padding-left: 0; border-top: 1px solid var(--st-line); border-left: 0; }
        .st-core .st-locked { margin-right: 16px; }
        .st-pelican .st-edit { padding-right: 0; }
        .st-peek { display: inline-flex; }
        .st-close { display: inline-flex; }
        .st-side { position: fixed; inset: auto 0 0 0; top: 90px; z-index: 40; height: auto; padding: 10px 14px 18px; border: 0; border-radius: 20px 20px 0 0; background: var(--st-surface); box-shadow: 0 -10px 40px rgb(0 0 0 / .25); transform: translateY(105%); visibility: hidden; pointer-events: none; transition: transform .2s, visibility 0s .2s; }
        .st-side.is-open { transform: none; visibility: visible; pointer-events: auto; transition: transform .2s; }
        /* The sheet is as high as its preview, so the preview takes its own height here. As a share of a sheet without
           a fixed height it is 0px in Safari: the sheet opened with only its title (TH-B19). */
        .st-side { max-height: calc(100vh - 100px); max-height: calc(100dvh - 100px); }
        .st-pv { flex: 0 1 auto; overflow-y: auto; }
        .st-scrim { position: fixed; inset: 0; z-index: 39; display: block; background: rgb(0 0 0 / .35); }
        .st-colhead, .st-row { grid-template-columns: 96px 1fr 1fr; gap: 6px; }
        .st-row-one { grid-template-columns: 110px minmax(0, 1fr); }
        .st-part { grid-template-columns: 34px minmax(0, 1fr); }
        .st-part .st-range { grid-column: 1 / -1; max-width: none; }
        .st-field { grid-template-columns: minmax(0, 1fr); gap: 6px; }
        .st-choices { grid-template-columns: 1fr 1fr; }
    }
    /* On a phone the tabs need the room: Live preview is its icon alone. */
    @media (max-width: 600px) {
        .st-peek { flex: none; width: 44px; min-width: 44px; padding: 0; justify-content: center; }
        .st-peek span { display: none; }
    }
    /* Easy · Advanced · Developer, in the strip of an open theme; Easy's one page; Developer's read-only CSS. */
    /* Never wider than the bar: with long words the levels wrap inside their own box. */
    .st-namebar > .st-levels { flex: none; max-width: 100%; }
    .st-levels .st-i { width: 15px; height: 15px; margin-inline-end: 5px; }
    .st-bar-what { flex: 1; min-width: 0; padding: 9px 4px; color: var(--st-muted); font-size: 13px; }
    .st-easy-more { flex-wrap: wrap; padding: 10px 12px; border: 1px solid var(--st-line); border-radius: var(--st-r); }
    .st-easy-more > span { flex: 1; min-width: 200px; }
    .st-looks { display: grid; grid-template-columns: repeat(auto-fill, minmax(132px, 1fr)); gap: 8px; }
    .st-look { display: grid; gap: 6px; min-width: 0; padding: 8px; border: 1px solid var(--st-line); border-radius: var(--st-r); background: var(--st-surface); color: var(--st-ink); font-size: 13px; text-align: start; cursor: pointer; }
    .st-look:hover { border-color: var(--st-primary); }
    .st-look .st-mini { width: 100%; }
    .st-dots { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; }
    .st-dot { width: 30px; height: 30px; padding: 0; border: 2px solid var(--st-surface); border-radius: 50%; cursor: pointer; box-shadow: 0 0 0 1px var(--st-line); }
    .st-dot[aria-pressed="true"] { box-shadow: 0 0 0 2px var(--st-primary); }
    .st-easy-upload { margin-top: 8px; }
    .st-easy-next { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; }
    .st-easy-next .st-hint { flex: 1; min-width: 180px; margin: 0; }
    .st-hooks-top { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; }
    .st-hooks-find { flex: 1; min-width: 160px; max-width: 280px; }
    .st-hooks-list { display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 10px; max-height: 340px; margin-top: 10px; overflow: auto; }
    .st-hook { display: grid; align-content: start; gap: 2px; min-width: 0; padding: 8px; border: 1px solid var(--st-line); border-radius: var(--st-r); }
    .st-hook-top { display: flex; flex-wrap: wrap; align-items: center; gap: 6px; padding: 0 4px 4px; font-size: 13px; }
    .st-hook-top small { color: var(--st-muted); }
    .st-hook-row { display: grid; gap: 1px; min-width: 0; padding: 4px; border: 0; border-radius: 5px; background: none; color: var(--st-muted); font-size: 12px; text-align: start; cursor: pointer; }
    .st-hook-row:hover { background: var(--st-raised); }
    .st-hook-row code { color: var(--st-primary); font: 12px/1.4 ui-monospace, SFMono-Regular, Menlo, monospace; overflow-wrap: anywhere; }
    .st-made h3 { display: flex; align-items: center; gap: 8px; }
    /* Developer's live example: the panel itself in a frame, as wide as the editor beside it. */
    /* Beside the editor only where the preview is a column; on a phone it stays the sheet from below. */
    @media (min-width: 901px) {
        .st-split.is-live { grid-template-columns: minmax(0, 1fr) minmax(360px, 48%); }
        .st-split.is-live .st-side { height: calc(var(--s-fit, 100vh) - 60px); }
    }
    .st-live { display: flex; flex: 1; flex-direction: column; gap: 8px; min-height: 0; }
    .st-live-top { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 8px; }
    .st-live-pick[aria-pressed="true"] { border-color: var(--st-primary); color: var(--st-primary); }
    .st-live-say { margin: 0; }
    .st-live-box { position: relative; flex: 1; min-height: 240px; overflow: hidden; border: 1px solid var(--st-line); border-radius: var(--st-r); background: var(--st-raised); }
    .st-live-box.is-pick { border-color: var(--st-primary); }
    .st-live-frame { display: block; border: 0; transform-origin: 0 0; }
    .st-made-css { max-height: 320px; margin-top: 10px; padding: 10px 12px; overflow: auto; border: 1px solid var(--st-line); border-radius: var(--st-r); background: var(--st-raised); font: 12px/1.5 ui-monospace, SFMono-Regular, Menlo, monospace; white-space: pre-wrap; overflow-wrap: anywhere; }
    /* Server cards › Card layout: a sample card the parts are dragged on, a list of parts and the picked part's settings. */
    .st-cl-edit { display: grid; gap: 4px; }
    .st-cl-starts { display: flex; flex-wrap: wrap; gap: 6px; }
    .st-cl-grid { display: grid; grid-template-columns: minmax(150px, 190px) minmax(280px, 340px) minmax(220px, 1fr); gap: 18px; align-items: start; padding-top: 10px; }
    .st-cl-parts { display: grid; gap: 2px; }
    .st-cl-row { display: flex; align-items: center; gap: 2px; border-radius: 7px; }
    .st-cl-row.is-sel { background: var(--st-raised); }
    .st-cl-row.is-off .st-cl-name { color: var(--st-muted); }
    .st-cl-eye { display: grid; place-items: center; flex: none; width: 30px; height: 30px; padding: 0; border: 0; border-radius: 7px; background: none; color: var(--st-muted); cursor: pointer; }
    .st-cl-eye:hover { color: var(--st-ink); background: var(--st-raised); }
    .st-cl-eye[aria-pressed="true"] { opacity: .6; }
    .st-cl-eye .st-i { width: 17px; height: 17px; }
    .st-cl-eye > span { display: grid; }
    .st-cl-name { display: flex; flex: 1; min-width: 0; align-items: baseline; gap: 6px; padding: 6px 6px; border: 0; background: none; color: var(--st-ink); font-size: 13px; font-weight: 600; text-align: start; cursor: pointer; overflow-wrap: anywhere; }
    .st-cl-name small { color: var(--st-muted); font-size: 11px; font-weight: 500; }
    .st-cl-board { display: grid; gap: 10px; min-width: 0; }
    .st-cl-top { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 8px; }
    .st-cl-snap { display: inline-flex; align-items: center; gap: 6px; color: var(--st-muted); font-size: 13px; }
    .st-cl-card { position: relative; width: 100%; max-width: 324px; height: 324px; overflow: hidden; border: 1px solid var(--pv-line); border-radius: var(--pv-r-card, var(--pv-r)); background: var(--pv-surface); color: var(--pv-ink); font-family: var(--pv-font); font-size: 13px; box-shadow: var(--pv-shadow); touch-action: none; user-select: none; -webkit-user-select: none; }
    .st-cl-card:focus-visible { outline: 2px solid var(--st-primary); outline-offset: 2px; }
    .st-cl-art, .st-cl-shade { position: absolute; inset: 0; pointer-events: none; }
    .st-cl-art { display: none; background: radial-gradient(circle at 72% 30%, #f6c453 0 9%, transparent 10%), linear-gradient(170deg, #3b82c4 0 46%, #4f9d4a 46% 70%, #7a5a33 70%); }
    .st-cl-card.is-picture .st-cl-art { display: block; }
    .st-cl-card.is-picture { color: #fff; }
    .st-cl-card.is-picture.is-offline:is(.is-grey, .is-drawing) .st-cl-art { filter: grayscale(1) brightness(.75); }
    .st-cl-card.is-picture.is-offline.is-dark .st-cl-art { filter: brightness(.4); }
    .st-cl-p { position: absolute; z-index: 1; max-width: 90%; box-sizing: border-box; white-space: nowrap; cursor: grab; border-radius: 6px; outline: 1px dashed transparent; outline-offset: 3px; --st-tone: var(--pv-ok); }
    /* Offline: the tone the core gives the status, unless the theme picked a colour for the Offline label (--st-cl-off). */
    .st-cl-card.is-offline .st-cl-p { --st-tone: var(--st-cl-off, var(--pv-danger)); }
    .st-cl-p:hover { outline-color: color-mix(in srgb, currentColor 45%, transparent); }
    .st-cl-p.is-sel { outline: 2px solid var(--st-primary); }
    .st-cl-p.is-drag { cursor: grabbing; z-index: 3; }
    .st-cl-p > * { pointer-events: none; }
    .st-cl-icon { display: grid; place-items: center; width: 52px; height: 52px; border-radius: calc(var(--pv-r) * .7); background: var(--pv-raised); color: var(--pv-muted); }
    .st-cl-card.is-picture .st-cl-icon { background: rgb(0 0 0 / .4); color: #fff; }
    .st-cl-icon .st-i { width: 26px; height: 26px; }
    .st-cl-egg { display: grid; place-items: center; width: 22px; height: 22px; color: var(--pv-muted); }
    .st-cl-card.is-picture .st-cl-egg { color: #fff; }
    .st-cl-title { font-family: var(--pv-head); font-size: 19px; font-weight: 700; line-height: 1.2; }
    .st-cl-title .st-cl-logo { display: none; padding: 4px 12px; border: 2px solid currentColor; border-radius: 6px; font-size: 15px; letter-spacing: .2em; }
    .st-cl-title.is-logo .st-cl-logo { display: inline-block; }
    .st-cl-title.is-logo .st-cl-name-text { display: none; }
    .st-cl-motd, .st-cl-extras { color: var(--pv-muted); font-size: 12px; }
    .st-cl-card.is-picture :is(.st-cl-motd, .st-cl-extras) { color: rgb(255 255 255 / .8); }
    .st-cl-extras { font-family: var(--pv-mono); }
    .st-cl-status { display: inline-flex; align-items: center; gap: 5px; padding: 3px 9px; border-radius: var(--pv-r-badge, 99px); background: color-mix(in srgb, var(--st-tone) 16%, transparent); color: var(--st-tone); font-size: 11px; font-weight: 700; }
    .st-cl-status i { display: none; width: 8px; height: 8px; border-radius: 50%; background: var(--st-tone); }
    .st-cl-status.is-neon { padding: 3px 12px; border: 2px solid var(--st-tone); border-radius: 8px; background: rgb(0 0 0 / .35); letter-spacing: .12em; text-transform: uppercase; text-shadow: 0 0 8px var(--st-tone); box-shadow: 0 0 12px color-mix(in srgb, var(--st-tone) 60%, transparent), inset 0 0 8px color-mix(in srgb, var(--st-tone) 40%, transparent); }
    .st-cl-status.is-text { padding: 0; background: none; }
    .st-cl-status.is-dot { padding: 0; background: none; }
    .st-cl-status.is-dot i { display: block; }
    .st-cl-status.is-dot span { display: none; }
    .st-cl-dot { width: 9px; height: 9px; border-radius: 50%; background: var(--st-tone); }
    .st-cl-game, .st-cl-badge, .st-cl-players.is-pill { padding: 3px 9px; border-radius: var(--pv-r-badge, 99px); background: var(--pv-raised); color: var(--pv-muted); font-size: 11px; font-weight: 600; }
    .st-cl-card.is-picture :is(.st-cl-game, .st-cl-badge, .st-cl-players.is-pill) { background: rgb(0 0 0 / .45); color: #fff; }
    .st-cl-game.is-text { padding: 0; background: none !important; }
    .st-cl-players { color: var(--pv-ok); font-family: var(--pv-mono); font-size: 12px; font-weight: 600; }
    .st-cl-card.is-offline .st-cl-players { color: var(--pv-muted); }
    .st-cl-cpu, .st-cl-ram { display: grid; gap: 4px; min-width: 70px; padding: 7px 9px; border-radius: calc(var(--pv-r) * .6); background: var(--pv-raised); font-size: 11px; text-align: start !important; }
    .st-cl-card.is-picture :is(.st-cl-cpu, .st-cl-ram) { background: rgb(0 0 0 / .45); }
    .st-cl-m { display: flex; justify-content: space-between; gap: 10px; color: var(--pv-muted); }
    .st-cl-card.is-picture .st-cl-m { color: rgb(255 255 255 / .8); }
    .st-cl-m strong { color: var(--pv-ink); font-family: var(--pv-mono); }
    .st-cl-card.is-picture .st-cl-m strong { color: #fff; }
    .st-cl-bars { display: flex; align-items: flex-end; gap: 3px; height: 22px; }
    .st-cl-bars i { flex: 1; border-radius: 2px 2px 0 0; background: var(--pv-accent); opacity: .75; }
    .st-cl-card.is-offline .st-cl-bars i { height: 2px !important; background: var(--pv-line); }
    :is(.st-cl-cpu, .st-cl-ram).is-text { padding: 0; background: none !important; }
    :is(.st-cl-cpu, .st-cl-ram).is-text .st-cl-bars { display: none; }
    .st-cl-open { display: grid; color: var(--pv-muted); }
    .st-cl-card.is-picture .st-cl-open { color: #fff; }
    .st-cl-guide { position: absolute; z-index: 4; background: var(--st-primary); pointer-events: none; }
    .st-cl-guide.is-v { top: 0; bottom: 0; width: 1px; }
    .st-cl-guide.is-h { left: 0; right: 0; height: 1px; }
    .st-cl-props { min-width: 0; padding: 12px 14px; border: 1px solid var(--st-line); border-radius: var(--st-r); }
    .st-cl-ph { display: flex; align-items: center; justify-content: space-between; gap: 8px; padding-bottom: 6px; font-size: 14px; }
    .st-cl-f { display: grid; gap: 5px; padding: 7px 0; font-size: 13px; }
    .st-cl-f > span { color: var(--st-muted); font-size: 12px; font-weight: 600; }
    .st-cl-anchor { display: grid; grid-template-columns: repeat(3, 26px); gap: 3px; flex: none; justify-self: start; padding: 4px; border-radius: var(--st-r); background: var(--st-raised); }
    .st-cl-anchor button { display: grid; place-items: center; width: 26px; height: 26px; padding: 0; border: 0; border-radius: 5px; background: none; cursor: pointer; }
    .st-cl-anchor button i { width: 6px; height: 6px; border-radius: 50%; background: var(--st-muted); opacity: .6; }
    .st-cl-anchor button:hover { background: var(--st-surface); }
    .st-cl-anchor button[aria-pressed="true"] { background: var(--st-surface); box-shadow: 0 1px 2px rgb(0 0 0 / .12); }
    .st-cl-anchor button[aria-pressed="true"] i { width: 10px; height: 10px; background: var(--st-primary); opacity: 1; }
    .st-cl-code { justify-self: start; padding: 3px 7px; border-radius: 5px; background: var(--st-raised); font-size: 12px; user-select: all; overflow-wrap: anywhere; }
    /* By the room the editor has, not the window's: the live preview stands beside it. */
    .st-cl { container-type: inline-size; }
    @container (max-width: 780px) {
        .st-cl-grid { grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); }
        .st-cl-board { grid-column: 1 / -1; grid-row: 1; justify-items: center; }
        .st-cl-board .st-cl-top { width: 100%; max-width: 324px; }
    }
    @container (max-width: 480px) {
        .st-cl-grid { grid-template-columns: minmax(0, 1fr); }
    }
    @media (prefers-reduced-motion: reduce) { .st-side, .st-switch i, .st-switch i::after { transition: none; } }
</style>
