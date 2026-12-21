<style>
    html.po-open { overflow:hidden }
    .po {
        --ink:#162d48; --muted:#586c83; --line:#dfe6ef; --accent:#1556b5;
        color:var(--ink);
        font-size:14px; line-height:1.55; font-variant-numeric:tabular-nums;
    }
    .po *, .po *::after, .po *::before { box-sizing:border-box }
    .po svg { width:17px; height:17px; stroke:currentColor; fill:none; stroke-width:1.9; stroke-linecap:round; stroke-linejoin:round; flex:none }
    .po p, .po small { color:var(--muted); margin:0 }
    .po small { display:block; font-size:12px; line-height:1.55 }
    .po h1, .po h2, .po h3 { margin:0; line-height:1.4; font-weight:700; color:var(--ink) }
    .po h1 { font-size:clamp(25px,2.3vw,32px) }
    .po h2 { font-size:20px }
    .po h3 { font-size:16px }
    .po a { text-decoration:none }
    .po button { cursor:pointer }
    .po :is(a,button,select,input,summary):focus-visible { outline:3px solid #80b6ff; outline-offset:2px }
    .po input[type="search"], .po select, .po-types summary {
        display:block; width:100%; min-width:0; min-height:41px; padding:8px 11px;
        color:var(--ink); background:white; border:1px solid #cad6e4; border-radius:8px;
        font:inherit; font-size:14px; font-weight:400;
    }
    .po input::placeholder { color:#78889a }
    .po .po-btn, .po-close, .po-actions, .po-state, .po-name, .po-reset {
        display:inline-flex; align-items:center; gap:7px;
    }
    .po .po-btn, .po-close {
        background:white; color:#284469; padding:9px 14px; border:1px solid #cfdbea; border-radius:9px;
        min-height:40px; font-weight:600; font-size:14px; white-space:nowrap; justify-content:center;
    }
    .po .po-btn:hover, .po-close:hover { background:#f0f6ff; border-color:#9fb9dc }
    .po .po-link { font-weight:600; color:var(--accent); white-space:nowrap }
    .po .po-link:hover, .po-title:hover { text-decoration:underline }
    .po-head, .po-strip, .po-between, .po-dialog header { display:flex; align-items:center; justify-content:space-between; gap:12px }
    .po-head { margin-bottom:21px }
    .po-actions { gap:10px }
    .po .po-error { background:#fff1f1; color:#9f2032; border:1px solid #fecaca; margin-bottom:14px; border-radius:10px; padding:12px 16px }
    .po-not-due { --tone:#5f6875; --tint:#f3f4f6 }
    .po-soon { --tone:#a25704; --tint:#fff3d9 }
    .po-incomplete { --tone:#7355a6; --tint:#f4effd }
    .po-active { --tone:#1d66a2; --tint:#eaf5ff }
    .po-planning { --tone:#066382; --tint:#def5fc }
    .po-review, .po-submitted { --tone:#6741a5; --tint:#f1ebff }
    .po-awaiting { --tone:#94530a; --tint:#fff1d9 }
    .po-unpublished { --tone:#9f3241; --tint:#ffedf0 }
    .po .po-more { color:#066382; font-weight:600 }
    .po-done { --tone:#047960; --tint:#e2f7ef }
    .po-cancelled { --tone:#63768b; --tint:#eff3f8 }
    .po-alert { --tone:#bd3242; --tint:#ffedf0 }
    .po-project-open { color:#145dab; background:#e3f0ff }
    .po-project-past { color:#a3500c; background:#fff1d9 }
    .po-project-undated { color:#475569; background:#e7edf5 }
    .po-project-top { display:flex; gap:7px 10px; flex-wrap:wrap; align-items:center; margin-bottom:4px }
    .po-phase-badge { display:inline-block; font-size:12px; padding:3px 8px; border-radius:6px; font-weight:600 }
    .po-panel { overflow:clip; background:white; border:1px solid var(--line); border-radius:16px; box-shadow:0 3px 10px #19385a06 }
    .po-types { position:relative; min-width:0 }
    .po-types summary { display:flex; align-items:center; justify-content:space-between; gap:6px; padding-block:2px; padding-right:5px; list-style:none; cursor:pointer }
    .po-types summary::-webkit-details-marker { display:none }
    .po-types summary svg { width:13px; height:13px; transform:rotate(90deg); stroke-width:2.6 }
    .po-types[open] summary svg { transform:rotate(-90deg) }
    #po-type-value { line-height:1.35; text-wrap:balance; overflow-wrap:anywhere }
    .po-options { position:absolute; z-index:20; top:calc(100% + 5px); left:0; min-width:100%; width:max-content; padding:5px; background:white; border:1px solid #cad6e4; border-radius:10px; box-shadow:0 8px 25px #132f5524 }
    .po-choice, .po-all { display:flex; align-items:center; gap:9px; width:100%; min-height:40px; padding:7px 10px; border-radius:6px; color:var(--ink); font-size:13px; font-weight:500; cursor:pointer }
    .po-choice input { width:16px; height:16px; flex:none; accent-color:var(--accent); cursor:pointer }
    .po-choice small { margin-left:auto; padding-left:8px; flex:none }
    .po-all svg { width:16px; height:16px; visibility:hidden }
    .po-all[aria-pressed="true"] svg { visibility:visible }
    .po-choice:hover, .po-all:hover { background:#f4f8fd }
    .po-choice:has(:checked), .po-all[aria-pressed="true"] { color:var(--accent); background:#eaf3ff }
    .po-filter-actions { position:relative; margin-top:8px; font-size:13px }
    .po-reset { position:absolute; right:0; top:5px }
    .po-reset svg { width:15px }
    .po select.po-selected, .po-types summary.po-selected, .po-types[open] summary { border-color:#94b9ea; background:#f4f9ff; color:#104d9f }
    .po-extra > small { padding-bottom:5px }
    .po { --po-offset:var(--po-nav-height, 0px) }
    #main-nav.nav-hidden ~ main .po { --po-offset:0px }
    .po-filters { padding:16px 20px 10px; border-bottom:1px solid var(--line) }
    .po-filter-grid { display:grid; grid-template-columns:1.2fr .92fr 1fr 1.05fr 1.1fr 1fr; gap:10px; align-items:start }
    .po-filter-grid > :is(label,.po-type-field) { display:grid; grid-template-columns:minmax(0,1fr); min-width:0; gap:5px; font-size:13px; font-weight:600; color:#455e7b }
    .po-filter-grid :is(select,input[type="search"],.po-types summary) { font-size:13px; min-height:40px }
    .po-filter-grid select { cursor:pointer; text-overflow:ellipsis }
    .po-extra summary { display:inline-flex; cursor:pointer; align-items:center; gap:5px; padding:5px 0; font-weight:600; color:var(--accent); list-style:none }
    .po-extra summary::-webkit-details-marker { display:none }
    .po-extra summary svg { width:14px }
    .po-extra[open] summary svg { transform:rotate(90deg) }
    .po-extra .po-filter-grid { grid-template-columns:.7fr .9fr 1fr 1fr 1.1fr 1.3fr; padding-top:6px; margin-bottom:7px }
    .po-feedback:not(.po-error) { position:absolute; height:1px; width:1px; overflow:hidden; clip-path:inset(50%) }
    #po-results { position:relative; scroll-margin-top:calc(var(--po-nav-height, 0px) + 8px) }
    #po-results:has(.po-pagination) { min-height:calc(100svh - var(--po-nav-height, 0px)) }
    #po-results[aria-busy=true]::before { content:""; position:absolute; top:0; left:0; width:100%; height:2px; background:var(--accent) }
    .po-feedback.po-error { margin:10px 15px }

    .po-search { position:relative; display:block }
    .po-search svg { position:absolute; left:12px; top:12px; color:var(--muted) }
    .po-search input[type="search"] { padding-left:37px }
    .po .po-scope { margin-bottom:10px }
    .po-strip { padding:10px 20px; min-height:52px; font-size:14px; flex-wrap:wrap }
    .po-strip [data-po-total] { display:flex; align-items:center; gap:4px 18px; flex-wrap:wrap }
    .po-published { display:inline-flex; gap:6px; align-items:center; font-size:13px; color:#11624f; font-weight:500 }
    .po-published svg { width:15px; height:15px }
    .po-none-published { color:var(--muted); font-weight:400 }
    .po-table { width:100%; table-layout:fixed; text-align:left; border-collapse:collapse }
    .po-table thead { position:sticky; top:var(--po-offset); z-index:12; background:#edf3fa; box-shadow:0 1px 0 #d7e1ec, 0 4px 8px #162d4808; transition:top .2s ease }
    .po-table :is(th,td) { border-top:1px solid #e7edf4; vertical-align:middle; padding:12px 14px; overflow-wrap:anywhere; text-align:left }
    .po-table thead th { background:#edf3fa; font-size:13px; color:#455e7b; padding-block:12px; font-weight:600 }
    .po-table thead th:first-child { width:33%; padding-left:20px }
    .po-table thead th:nth-child(2) { width:16% }
    .po-table thead th:last-child { width:17% }
    .po-table tbody + tbody tr:first-child > * { border-top:2px solid #d7e1ec }
    .po-table .po-project { padding:14px 20px; background:#f9fbfd; border-right:1px solid var(--line); vertical-align:top; font-weight:400 }
    .po-table tbody tr:hover > :not(.po-project) { background:#fafcff }
    .po-table .po-match > :not(.po-project) { background:#f3f8ff }
    .po-match .po-task { box-shadow:inset 3px 0 #4382dd }
    .po-code { color:var(--accent); font-size:12px; font-weight:700 }
    .po-title { text-align:left; font-size:15px; font-weight:600; margin:5px 0 6px; color:var(--ink); display:-webkit-box; -webkit-line-clamp:3; -webkit-box-orient:vertical; overflow:hidden; line-height:1.5 }
    .po-project-top .po-link { display:inline-flex; align-items:center; gap:2px; margin-left:auto; font-size:12px }
    .po-project-top .po-link svg { width:13px }
    .po-meta { display:flex; flex-wrap:wrap; gap:1px 12px }
    .po-project-tags { display:flex; flex-wrap:wrap; gap:5px; margin-top:9px }
    .po-project-tags span { display:inline-block; font-size:12px; font-weight:500; line-height:1.5; padding:3px 7px; border-radius:5px }
    .po-task { font-size:14px; font-weight:600 }
    .po-task small { margin-top:2px; font-weight:400; text-wrap:pretty }
    .po-person { display:grid; grid-template-columns:minmax(0,1.35fr) minmax(0,1fr); gap:12px; align-items:center }
    .po-people, .po-phase, .po-name { font-size:13px }
    .po-person + .po-person { margin-top:8px; border-top:1px dashed var(--line); padding-top:8px }
    .po-name { font-weight:500; overflow-wrap:anywhere }
    .po-name svg { color:#7085a1; width:15px; height:15px }
    .po-absent { color:#64748b; font-size:12px }
    .po-phase { color:var(--muted); font-weight:500 }
    .po-phase small { font-weight:400 }
    .po-current { color:#0a6599; font-weight:600 }
    .po-planned { color:#6257a2 }
    .po-unknown { color:#94521a }
    .po-state { font-size:13px; gap:5px; font-weight:600; color:var(--tone) }
    .po-state svg { width:15px; height:15px }
    .po-output .po-state, .po-activity-status .po-state { border-radius:7px; padding:3px 8px; background:var(--tint) }
    .po-output small { margin-top:4px; padding-left:5px }
    .po-alert .po-timing { color:var(--tone) }
    .po-pagination { border-top:1px solid var(--line); padding:18px 20px }
    .po-empty { text-align:center; padding:60px 12px; border-top:1px solid var(--line) }
    .po-empty svg { width:30px; height:30px; margin:auto; color:var(--muted) }
    .po-empty h2 { margin:14px auto; font-size:17px }

    .po-dialog {
        margin:auto; padding:0; color:var(--ink); border:0; width:min(890px,96vw); max-width:none;
        border-radius:18px; max-height:92vh; max-height:92dvh; background:white; box-shadow:0 18px 70px #0a1e3d4d;
    }
    .po-dialog[open] { display:flex; flex-direction:column; overflow:hidden }
    .po-dialog::backdrop { background:#0d223b88; backdrop-filter:blur(3px) }
    .po-dialog header { align-items:flex-start; padding:20px 24px; border-bottom:1px solid var(--line) }
    .po-dialog h2 { font-size:18px; margin-block:3px; overflow-wrap:anywhere; max-height:5.6em; overflow:auto }
    .po-dialog p { font-size:13px }
    .po-close { min-width:34px; min-height:34px; padding:6px }
    .po-content { padding:18px 24px; overflow-y:auto; overscroll-behavior:contain }
    .po-timeline { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); list-style:none; margin:16px 0 20px; padding:0; font-size:13px }
    .po-timeline li { position:relative; text-align:center }
    .po-timeline b { display:block; padding-inline:4px; text-wrap:balance; overflow-wrap:anywhere }
    .po-timeline li:not(:last-child)::after { content:""; height:2px; left:50%; width:100%; top:14px; position:absolute; background:#d9e3ee }
    .po-timeline i { display:grid; place-items:center; width:30px; height:30px; background:var(--tint); color:var(--tone); margin:0 auto 6px; border-radius:50%; font-style:normal; font-weight:700; box-shadow:0 0 0 5px white; position:relative; z-index:1 }
    .po-timeline strong { display:block; color:var(--tone); font-size:12px; font-weight:600 }
    .po .po-caption { margin:4px 0 15px }
    .po-detail { padding:13px 16px; font-size:13px; border:1px solid var(--line); border-radius:12px; overflow-wrap:anywhere }
    .po-detail + .po-detail { margin-top:12px }
    .po-detail h3 { font-size:15px; margin-bottom:6px }
    .po-activity + .po-activity { border-top:1px dashed var(--line); margin-top:9px; padding-top:10px }
    .po-activity-head, .po-activity-status { display:flex; align-items:center; flex-wrap:wrap; gap:4px 10px }
    .po-activity-head { justify-content:space-between; margin-bottom:4px }
    .po-activity-head h4 { font-size:14px; font-weight:600; margin:0 }
    .po-activity-status .po-state { font-size:12px }
    .po-assignment { display:grid; grid-template-columns:minmax(0,1fr) minmax(0,1.6fr); gap:10px; padding-block:5px }
    .po-assignment .po-name { align-self:start }
    .po-interval { display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; column-gap:8px; color:var(--muted) }
    .po-interval + .po-interval { margin-top:6px }
    .po-evidence { display:grid; grid-template-columns:auto minmax(0,1fr) auto; gap:8px; margin-top:8px; background:#f3f7fb; border-radius:8px; padding:10px; color:#254b76 }
    .po-evidence svg { margin-top:2px }
    .po-proof { text-align:right; color:var(--tone); font-weight:600 }
    .po-proof small { font-weight:400 }
    .po-missing { color:var(--muted); border:1px dashed var(--line); background:#f8fafc }
    .po-missing.po-alert { color:var(--tone); background:var(--tint); border-color:#f6c5cc }
    .po-guide { width:min(650px,96vw) }
    .po-guide ol { padding-left:22px; list-style:decimal }
    .po-guide ul { padding-left:22px; list-style:disc }
    .po-guide li { padding:6px 2px }
    .po-guide p { margin-top:10px; font-size:14px }
    .po-guide h3:not(:first-child) { margin-top:18px }
    @media(min-width:1280px) {
        .po-single thead th:first-child { width:37% }
        .po-single thead th:nth-child(2) { width:15% }
        .po-single thead th:last-child { width:16% }
        .po-single .po-project { padding-block:12px }
    }
    @media(max-width:1279px) {
        .po-filters { padding-inline:15px }
        .po-filter-grid, .po-extra .po-filter-grid { grid-template-columns:repeat(3,minmax(0,1fr)) }
        .po .po-filters :is(input,select) { font-size:13px }
        .po-table :is(th,td) { padding-inline:9px }
        .po-table .po-project { padding-inline:14px }
        .po-person { gap:8px; grid-template-columns:minmax(0,1.2fr) minmax(0,1fr) }
        .po-name { gap:4px }
    }
    @media(max-width:1023px) {
        .po-filter-grid, .po-extra .po-filter-grid { grid-template-columns:repeat(2,minmax(0,1fr)) }
        .po-options { left:auto; right:0 }
        .po-head { flex-wrap:wrap; gap:10px; margin-bottom:14px }
        .po-table, .po-table tbody { display:block }
        .po-table thead { display:block }
        .po-table thead tr { display:grid; grid-template-columns:27fr 48fr 25fr }
        .po-table thead th:first-child { display:none }
        .po-table thead th:nth-child(n) { width:auto; padding:9px 10px; border:0 }
        .po-table thead th:nth-child(2) { padding-left:16px }
        .po-table tbody { border-top:2px solid #d7e1ec }
        .po-table tbody tr { display:grid; grid-template-columns:27fr 48fr 25fr; align-items:center }
        .po-table tbody + tbody tr:first-child > *, .po-table tr > * { border:0 }
        .po-table .po-project { grid-column:1/-1; padding:14px 16px; border-right:0 }
        .po-table :is(.po-task,.po-people,.po-output) { border-top:1px solid var(--line); padding:13px 10px; height:100%; display:flex; justify-content:center; flex-direction:column; align-items:flex-start; min-width:0 }
        .po-table .po-task { padding-left:16px }
        .po-person { width:100% }
    }
    @media(min-width:1024px) and (max-width:1150px), (max-width:380px) {
        .po-project .po-phase-badge { order:1; margin-right:auto }
        .po-project-top { gap:4px 8px }
        .po-project .po-project-top { display:grid; grid-template-columns:1fr auto }
        .po-project .po-phase-badge { grid-column:1/-1 }
    }
    @media(max-width:767px) {
        .po-head h1 { font-size:21px }
        .po-head .po-btn { padding:6px 8px; font-size:12px; min-height:36px; gap:4px }
        .po-head .po-btn svg { width:14px }
        .po-filters { padding:14px 12px 6px }
        .po-reset { font-size:12px; gap:4px }
        .po-published, .po-absent { font-size:12px }
        .po-absent > :last-child { text-align:right }
        .po-project-tags span { font-size:11px }
        .po-phase-badge { font-size:11px; padding:3px 6px }
        .po-project-top { gap:5px 7px }
        .po-filter-grid { gap:9px 6px }
        .po-filter-grid > :is(label,.po-type-field) { font-size:12px }
        .po .po-btn { font-size:13px; padding:7px 10px }
        .po-strip { padding:8px 12px; font-size:12px; flex-wrap:wrap; gap:6px }
        .po-table tbody tr { grid-template-columns:minmax(0,1fr) auto }
        .po-table thead tr { display:flex; justify-content:space-between }
        .po-table thead th:nth-child(3) { display:none }
        .po-table thead th:nth-child(n) { font-size:12px; padding:9px 14px }
        .po-table .po-task { padding:12px 0 6px 14px }
        .po-table .po-output { align-items:flex-end; padding:12px 14px 6px 5px; text-align:right }
        .po-table .po-people { grid-column:1/-1; grid-row:2; border-top:0; padding:3px 14px 12px }
        .po-table tr:first-child .po-people { grid-row:3 }
        .po-match .po-people { box-shadow:inset 3px 0 #4382dd }
        .po-name { gap:6px }
        .po-person { grid-template-columns:minmax(0,1.2fr) minmax(0,1fr) }
        .po-person .po-phase { text-align:right }
        .po-person .po-phase small { font-size:11px }
        .po-task small, .po-output small { font-size:11px }
        .po-output .po-state { font-size:12px; padding:3px 6px; gap:4px }
        .po-state svg { width:14px; height:14px }
        .po-dialog header, .po-content { padding:14px }
        .po-dialog h2 { font-size:16px }
        .po-dialog h3 { font-size:14px }
        .po-content > .po-between { flex-wrap:wrap; gap:6px }
        .po-detail { padding:12px }
        .po-assignment { grid-template-columns:1fr; gap:3px }
        .po-interval, .po-interval .po-phase { font-size:12px }
        .po-evidence { grid-template-columns:auto minmax(0,1fr); gap:4px 8px }
        .po-evidence span:last-child { grid-column:2 }
        .po-proof { text-align:left }
    }
    @media(max-width:540px) {
        .po-extra .po-filter-grid { grid-template-columns:1fr }
        .po-filter-grid > :is(label:first-child,label:has(select[name="stage"])) { grid-column:1/-1 }
        .po-options { left:0; right:auto; max-width:calc(200% + 6px) }
        .po-timeline { font-size:12px; gap:3px }
        .po-timeline b span { display:block; font-size:0 }
        .po-timeline small, .po-timeline strong { font-size:11px }
        .po-filters select { padding-inline:5px }
    }
    @media(max-width:380px) {
        .po-output .po-state svg { display:none }
        .po-table .po-task { font-size:13px }
        .po .po-filters :is(input,select) { font-size:12px }
        .po-table .po-task, .po-table .po-people { padding-left:9px }
        .po-table .po-output, .po-table .po-people { padding-right:9px }
    }
</style>
