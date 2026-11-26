<?php
namespace local_ildm;

defined('MOODLE_INTERNAL') || die();

class branding {
    public static function colour(string $name, string $default): string {
        $value = trim((string)helper::config($name, $default));
        return preg_match('/^#[0-9a-fA-F]{6}$/', $value) ? $value : $default;
    }

    public static function pre_scss(): string {
        $primary = self::colour('primarycolour', '#0B4F6C');
        $secondary = self::colour('secondarycolour', '#123C4D');
        return '$primary: ' . $primary . ";\n\$secondary: " . $secondary . ";\n";
    }

    public static function extra_css(): string {
        $primary = self::colour('primarycolour', '#0B4F6C');
        $secondary = self::colour('secondarycolour', '#123C4D');
        $accent = self::colour('accentcolour', '#F4A261');

        $css = ':root{' .
            '--ildm-primary:' . $primary . ';' .
            '--ildm-secondary:' . $secondary . ';' .
            '--ildm-accent:' . $accent . ';' .
            '--ildm-ink:#20384b;' .
            '--ildm-muted:#718596;' .
            '--ildm-line:#dce7ee;' .
            '--ildm-soft:#f4f8fb;' .
            '--ildm-sidebar-width:280px;' .
            '--ildm-sidebar-rail:76px;' .
            '--ildm-gutter:clamp(1rem, 2vw, 1.75rem);' .
            '--ildm-content-max:1680px;' .
            '--ildm-table-min:46rem;' .
            '--ildm-offset:var(--ildm-sidebar-width);' .
            '}';

        $css .= <<<'CSS'

/* --------------------------------------------------------------------------
   ILDM workspace: one offset drives navbar, header, main content and footer.
   -------------------------------------------------------------------------- */
body.ildm-page {
    background: #f4f7fb !important;
}
body.ildm-page #page-wrapper {
    max-width: none !important;
    padding-left: 0;
    padding-right: 0;
}
body.ildm-page #page.drawers {
    margin-left: 0 !important;
    margin-right: 0 !important;
    padding-left: var(--ildm-offset) !important;
    padding-right: var(--ildm-gutter) !important;
}
body.ildm-page #page-wrapper .navbar {
    margin-left: var(--ildm-offset);
    margin-right: 0;
}
body.ildm-page #page.drawers .main-inner {
    max-width: none !important;
    width: 100%;
    margin: 0;
    padding: 0;
}
body.ildm-page #page.drawers #region-main[role="main"] {
    padding-left: 0;
    padding-right: 0;
}
body.ildm-page #page-header.header-maxwidth,
body.ildm-page #page.drawers .footer-popover {
    max-width: var(--ildm-content-max) !important;
    width: 100%;
    margin-left: 0;
    margin-right: 0;
    padding-left: 0;
    padding-right: 0;
}
body.ildm-page #page-header {
    display: none !important;
}

/* ILDM is the only navigation system on these pages. */
body.ildm-page #theme_boost-drawers-courseindex,
body.ildm-page #theme_boost-drawers-blocks,
body.ildm-page .drawer-toggles,
body.ildm-page .drawer-left-toggle,
body.ildm-page .drawer-right-toggle,
body.ildm-page .block-region {
    display: none !important;
}

body.ildm-page .ildm-shell {
    display: block;
    width: 100%;
    max-width: var(--ildm-content-max);
    margin: 0;
    padding: var(--ildm-gutter) 0 1rem;
}

/* --------------------------------------------------------------------------
   Fixed left rail.
   -------------------------------------------------------------------------- */
.ildm-sidebar {
    position: fixed;
    top: 0;
    left: 0;
    z-index: 1020;
    width: var(--ildm-offset);
    height: 100vh;
    overflow-x: hidden;
    overflow-y: auto;
    border: 1px solid var(--ildm-line);
    border-left: 0;
    border-radius: 0 16px 16px 0;
    padding: 1rem .85rem;
    background: #fff;
    box-shadow: 6px 0 30px rgba(18, 60, 77, .1);
}
.ildm-sidebar-toggle {
    position: absolute;
    top: .75rem;
    right: .75rem;
    z-index: 2;
    display: grid;
    place-items: center;
    width: 32px;
    height: 32px;
    border: 0;
    border-radius: 9px;
    background: rgba(11, 79, 108, .08);
    color: var(--ildm-primary);
    font-size: 1rem;
    line-height: 1;
    cursor: pointer;
}
.ildm-sidebar-toggle:hover,
.ildm-sidebar-toggle:focus {
    background: rgba(11, 79, 108, .16);
    color: var(--ildm-primary);
}
.ildm-brand {
    display: flex;
    align-items: center;
    gap: .7rem;
    margin: .15rem 2.5rem 1.1rem .25rem;
    color: var(--ildm-ink) !important;
    text-decoration: none !important;
}
.ildm-brand-mark {
    display: grid;
    place-items: center;
    width: 38px;
    height: 38px;
    flex: 0 0 38px;
    border-radius: 11px;
    background: linear-gradient(135deg, var(--ildm-primary), var(--ildm-secondary));
    color: #fff;
    font-weight: 800;
    font-size: .9rem;
    letter-spacing: -.04em;
    box-shadow: 0 6px 14px rgba(11, 79, 108, .22);
}
.ildm-brand-text {
    display: flex;
    flex-direction: column;
    min-width: 0;
    line-height: 1.2;
}
.ildm-brand-text strong {
    font-size: .98rem;
    color: var(--ildm-ink);
}
.ildm-brand-text small {
    color: var(--ildm-muted);
    font-size: .73rem;
}
.ildm-nav-group { margin-bottom: .7rem; }
.ildm-nav-group:last-child { margin-bottom: 0; }
.ildm-nav-label {
    margin: .75rem 0 .35rem .65rem;
    color: #91a2b1;
    font-size: .66rem;
    font-weight: 700;
    letter-spacing: .13em;
    text-transform: uppercase;
}
.ildm-nav-link {
    display: flex;
    align-items: center;
    gap: .7rem;
    padding: .58rem .7rem;
    margin-bottom: .15rem;
    border-radius: 10px;
    color: #3d5668 !important;
    font-size: .88rem;
    font-weight: 500;
    text-decoration: none !important;
    transition: background .16s ease, color .16s ease;
}
.ildm-nav-link:hover {
    background: var(--ildm-soft);
    color: var(--ildm-primary) !important;
}
.ildm-nav-link.active {
    background: var(--ildm-primary);
    color: #fff !important;
    box-shadow: 0 8px 18px rgba(11, 79, 108, .2);
}
.ildm-nav-dot {
    width: 6px;
    height: 6px;
    flex: 0 0 6px;
    border-radius: 50%;
    background: #c4d3de;
}
.ildm-nav-link.active .ildm-nav-dot { background: var(--ildm-accent); }
.ildm-sidebar-foot {
    display: grid;
    gap: .25rem;
    margin-top: 1rem;
    padding-top: .9rem;
    border-top: 1px solid var(--ildm-line);
    color: var(--ildm-muted);
    font-size: .76rem;
}
.ildm-sidebar-foot a {
    color: var(--ildm-primary) !important;
    font-weight: 600;
}
.ildm-demo-dot {
    display: inline-block;
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: #28b897;
    box-shadow: 0 0 0 4px rgba(40, 184, 151, .16);
}

body.ildm-sidebar-collapsed {
    --ildm-offset: var(--ildm-sidebar-rail);
}
body.ildm-sidebar-collapsed .ildm-sidebar { padding: .8rem .55rem; }
body.ildm-sidebar-collapsed .ildm-brand {
    justify-content: center;
    margin: 2.6rem 0 .8rem;
}
body.ildm-sidebar-collapsed .ildm-brand-text,
body.ildm-sidebar-collapsed .ildm-nav-label,
body.ildm-sidebar-collapsed .ildm-nav-text,
body.ildm-sidebar-collapsed .ildm-sidebar-foot {
    display: none;
}
body.ildm-sidebar-collapsed .ildm-nav-link {
    justify-content: center;
    padding: .65rem .2rem;
}
body.ildm-sidebar-collapsed .ildm-nav-dot {
    width: 10px;
    height: 10px;
    flex-basis: 10px;
}
body.ildm-sidebar-collapsed .ildm-sidebar-toggle {
    top: .55rem;
    right: .55rem;
}

/* --------------------------------------------------------------------------
   Main canvas.
   -------------------------------------------------------------------------- */
.ildm-main { min-width: 0; }
.ildm-hero {
    position: relative;
    overflow: hidden;
    border: 1px solid var(--ildm-line);
    border-left: 4px solid var(--ildm-primary);
    border-radius: 16px;
    padding: 1.2rem 1.5rem;
    margin-bottom: 1rem;
    background: #fff;
    box-shadow: 0 8px 24px rgba(18, 60, 77, .06);
}
.ildm-hero::after {
    content: "";
    position: absolute;
    width: 190px;
    height: 190px;
    right: -95px;
    top: -125px;
    border-radius: 50%;
    background: var(--ildm-accent);
    opacity: .1;
    pointer-events: none;
}
.ildm-hero-eyebrow {
    color: var(--ildm-primary);
    font-size: .68rem;
    font-weight: 700;
    letter-spacing: .16em;
    text-transform: uppercase;
}
.ildm-hero h1 {
    margin: .2rem 0 .25rem;
    color: var(--ildm-ink);
    font-size: 1.65rem;
    font-weight: 700;
}
.ildm-hero p {
    margin: 0;
    color: var(--ildm-muted);
    font-size: .9rem;
}
.ildm-content { min-width: 0; }
.ildm-section-heading {
    margin: 1.2rem 0 .75rem;
    display: flex;
    align-items: baseline;
    gap: .6rem;
    flex-wrap: wrap;
}
.ildm-section-heading h2 {
    margin: 0;
    font-size: 1.12rem;
    font-weight: 700;
    color: var(--ildm-ink);
}
.ildm-section-heading p {
    margin: 0;
    color: var(--ildm-muted);
    font-size: .85rem;
}

/* Cards, tiles and dashboard grids. */
.ildm-tile-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(min(100%, 16rem), 1fr));
    gap: var(--ildm-gutter);
}
.ildm-tile {
    display: flex;
    flex-direction: column;
    gap: .4rem;
    min-width: 0;
    min-height: 118px;
    padding: 1.1rem;
    border: 1px solid var(--ildm-line);
    border-top: 3px solid var(--ildm-accent);
    border-radius: 14px;
    background: #fff;
    color: var(--ildm-ink) !important;
    text-decoration: none !important;
    box-shadow: 0 8px 20px rgba(18, 60, 77, .06);
    transition: transform .16s ease, box-shadow .16s ease;
}
.ildm-tile:hover {
    transform: translateY(-2px);
    box-shadow: 0 14px 28px rgba(18, 60, 77, .12);
}
.ildm-tile-mark {
    align-self: flex-end;
    color: var(--ildm-primary);
    font-size: 1.05rem;
    font-weight: 700;
}
.ildm-tile-title {
    font-size: .94rem;
    font-weight: 700;
}
.ildm-tile p { margin: 0; }
.ildm-tile-desc {
    color: var(--ildm-muted);
    font-size: .82rem;
    line-height: 1.45;
    overflow-wrap: anywhere;
}
.ildm-tile-desc.display-6,
.ildm-content .card-text.display-6 {
    color: var(--ildm-ink);
    font-size: clamp(1.5rem, 4vw, 2rem);
    font-weight: 700;
    line-height: 1.1;
}
body.ildm-page .ildm-content > .row {
    margin-left: 0;
    margin-right: 0;
}
body.ildm-page .ildm-content > .row > [class*="col-"] {
    padding-left: calc(var(--ildm-gutter) / 2);
    padding-right: calc(var(--ildm-gutter) / 2);
}
.ildm-content .card,
.ildm-content .card-body {
    min-width: 0;
}
.ildm-content .card {
    border: 1px solid var(--ildm-line);
    border-radius: 14px;
    box-shadow: 0 8px 20px rgba(18, 60, 77, .06);
}
.ildm-content .card-body { padding: 1.25rem; }
.ildm-content .card-title,
.ildm-content .card-text {
    overflow-wrap: anywhere;
}

/* --------------------------------------------------------------------------
   Forms: stable grid without breaking Moodle composite widgets.
   -------------------------------------------------------------------------- */
.ildm-content form.mform {
    width: 100%;
    max-width: 100%;
    padding: var(--ildm-gutter);
    border: 1px solid var(--ildm-line);
    border-radius: 16px;
    background: #fff;
    box-shadow: 0 8px 20px rgba(18, 60, 77, .06);
}
.ildm-content .mform fieldset,
.ildm-content .mform .fieldset {
    border: 0;
    padding: 0;
    margin: 0;
}
.ildm-content .mform legend.ftoggler {
    width: 100%;
    padding: 0 0 .6rem;
    margin: 0 0 .5rem;
    border-bottom: 1px solid var(--ildm-line);
    color: var(--ildm-ink);
    font-size: 1rem;
    font-weight: 700;
}
.ildm-content .mform .fitem {
    display: grid;
    grid-template-columns: minmax(9rem, 14rem) minmax(0, 1fr);
    gap: 1rem;
    align-items: start;
    padding: .85rem 0;
    border-bottom: 1px solid #eef3f6;
}
.ildm-content .mform .fitem:last-child { border-bottom: 0; }
.ildm-content .mform .fitemtitle,
.ildm-content .mform .flabel {
    padding-top: .45rem;
    color: var(--ildm-ink);
    font-size: .88rem;
    font-weight: 600;
}
.ildm-content .mform .felement { min-width: 0; }
.ildm-content .mform .felement > input[type="text"],
.ildm-content .mform .felement > input[type="password"],
.ildm-content .mform .felement > input[type="email"],
.ildm-content .mform .felement > input[type="url"],
.ildm-content .mform .felement > input[type="number"],
.ildm-content .mform .felement > select,
.ildm-content .mform .felement > textarea,
.ildm-content .mform .felement > .form-control,
.ildm-content .mform .felement > .form-select,
.ildm-content .form-control,
.ildm-content .form-select {
    display: block;
    width: 100%;
    max-width: 100%;
    min-height: 42px;
    padding: .6rem .75rem;
    border: 1px solid #d5e1ea;
    border-radius: 10px;
    background: #fff;
    color: var(--ildm-ink);
    font-size: .9rem;
}
.ildm-content .mform .felement > textarea {
    min-height: 120px;
    line-height: 1.5;
    resize: vertical;
}
.ildm-content .mform .fdate_time_selector {
    display: flex;
    flex-wrap: wrap;
    gap: .35rem;
}
.ildm-content .mform .fdate_time_selector,
.ildm-content .mform .fdate_time_selector select,
.ildm-content .mform .fdate_time_selector .form-select,
.ildm-content .mform [data-fieldtype="autocomplete"] select,
.ildm-content .mform [data-fieldtype="tags"] select,
.ildm-content .mform .form-autocomplete-original-select,
.ildm-content .mform select[size],
.ildm-content .mform select[multiple],
.ildm-content .mform input[type="checkbox"],
.ildm-content .mform input[type="radio"],
.ildm-content .mform input[type="hidden"],
.ildm-content .mform input[type="submit"],
.ildm-content .mform input[type="button"] {
    width: auto !important;
    max-width: 100% !important;
    min-height: 0 !important;
}
.ildm-content .mform .input-group > .form-control {
    flex: 1 1 auto;
    width: auto;
}
.ildm-content .mform .input-group-append .btn {
    border-radius: 0 10px 10px 0;
}
.ildm-content .mform .filepicker-wrapper,
.ildm-content .mform .filemanager-wrapper,
.ildm-content .mform .filedisplay,
.ildm-content .mform .draftfiles {
    width: 100%;
    max-width: 100%;
}
.ildm-content .mform .fdescription,
.ildm-content .mform .help-block {
    margin-top: .35rem;
    color: var(--ildm-muted);
    font-size: .8rem;
}
.ildm-content .mform .error,
.ildm-content .mform .errorbox {
    color: #b42318;
    font-size: .82rem;
    margin-top: .35rem;
}
.ildm-content .mform .form-actions,
.ildm-content .mform .buttons {
    display: flex;
    flex-wrap: wrap;
    gap: .6rem;
    justify-content: flex-start;
    margin-top: 1rem;
    padding-top: 1rem;
    border-top: 1px solid var(--ildm-line);
}
.ildm-content .mform .btn {
    border-radius: 10px;
    padding: .55rem 1.1rem;
    font-weight: 600;
}
.ildm-content .alert,
.ildm-content #ildm-capture-status {
    border-radius: 12px;
}
.ildm-content #ildm-capture-status { margin: 0; }

/* --------------------------------------------------------------------------
   Tables: wrap first, scroll only when genuinely too wide.
   -------------------------------------------------------------------------- */
.ildm-table-scroll {
    width: 100%;
    max-width: 100%;
    overflow-x: auto;
    overscroll-behavior-inline: contain;
    border-radius: 14px;
    -webkit-overflow-scrolling: touch;
}
.ildm-content table.table,
.ildm-table-scroll > .table {
    width: 100%;
    min-width: max(100%, var(--ildm-table-min));
    margin-bottom: 0;
    table-layout: auto;
}
.ildm-table-scroll > .table.w-auto { width: 100% !important; }
.ildm-content table.table {
    border: 1px solid var(--ildm-line);
    border-radius: 14px;
    background: #fff;
    box-shadow: 0 8px 20px rgba(18, 60, 77, .06);
    overflow: hidden;
}
.ildm-content table.table th,
.ildm-content table.table td {
    padding: .75rem .85rem;
    vertical-align: middle;
    overflow-wrap: anywhere;
}
.ildm-content table.table thead th {
    background: #f7fafc;
    color: #5b7181;
    border-bottom: 1px solid var(--ildm-line);
    font-size: .74rem;
    letter-spacing: .03em;
    text-transform: uppercase;
    white-space: normal;
}
.ildm-content table.table th:last-child,
.ildm-content table.table td:last-child {
    white-space: nowrap;
}
.ildm-content table.table tbody td {
    color: #3a5263;
    font-size: .86rem;
}
.ildm-content table.table tbody tr:hover { background: #f9fcfd; }
.ildm-content .badge {
    border-radius: 999px;
    padding: .38rem .7rem;
    font-size: .75rem;
}
.ildm-content .progress {
    height: .7rem;
    border-radius: 999px;
    background: rgba(11, 79, 108, .1);
}

.ildm-accent {
    border-left: 4px solid var(--ildm-accent);
    padding-left: .8rem;
}
.ildm-footer {
    color: var(--ildm-secondary);
    font-size: .875rem;
    margin-top: 1rem;
}
.ildm-tagline {
    color: var(--ildm-secondary);
    font-weight: 600;
}
.btn-primary, .btn-primary:hover, .btn-primary:focus {
    background-color: var(--ildm-primary) !important;
    border-color: var(--ildm-primary) !important;
}
.navbar.bg-primary, .navbar.bg-dark {
    background-color: var(--ildm-primary) !important;
}
body.ildm-page a { color: var(--ildm-primary); }

/* --------------------------------------------------------------------------
   Responsive behaviour aligned with Bootstrap breakpoints.
   -------------------------------------------------------------------------- */
@media (min-width: 1200px) {
    .ildm-content .mform .fitem {
        grid-template-columns: minmax(10rem, 16rem) minmax(0, 1fr);
    }
    .ildm-content .mform .form-actions,
    .ildm-content .mform .buttons {
        justify-content: flex-end;
    }
}
@media (min-width: 992px) and (max-width: 1199.98px) {
    :root { --ildm-sidebar-width: 248px; }
}
@media (max-width: 991.98px) {
    body.ildm-page,
    body.ildm-page.ildm-sidebar-collapsed {
        --ildm-offset: 0px;
        --ildm-table-min: 40rem;
    }
    body.ildm-page #page.drawers {
        padding-left: var(--ildm-gutter);
        padding-right: var(--ildm-gutter);
    }
    body.ildm-page #page-wrapper .navbar {
        margin-left: 0;
    }
    body.ildm-page .ildm-shell,
    body.ildm-page.ildm-sidebar-collapsed .ildm-shell {
        padding: var(--ildm-gutter) 0 1rem;
    }
    .ildm-sidebar,
    body.ildm-sidebar-collapsed .ildm-sidebar {
        position: static;
        top: auto;
        left: auto;
        width: auto;
        height: auto;
        margin-bottom: 1rem;
        border-radius: 16px;
        padding: .75rem 1rem;
        box-shadow: 0 8px 20px rgba(18, 60, 77, .08);
    }
    .ildm-brand,
    body.ildm-sidebar-collapsed .ildm-brand {
        justify-content: flex-start;
        margin: 0 2.6rem .6rem .2rem;
    }
    body.ildm-sidebar-collapsed .ildm-brand-text,
    body.ildm-sidebar-collapsed .ildm-nav-text {
        display: inline;
    }
    .ildm-nav,
    body.ildm-sidebar-collapsed .ildm-nav {
        display: flex;
        overflow-x: auto;
        gap: .5rem;
        padding-bottom: .35rem;
        scrollbar-width: thin;
    }
    .ildm-nav-group,
    body.ildm-sidebar-collapsed .ildm-nav-group {
        min-width: max-content;
        margin-bottom: 0;
    }
    .ildm-nav-link,
    body.ildm-sidebar-collapsed .ildm-nav-link {
        justify-content: flex-start;
        white-space: nowrap;
        padding: .55rem .7rem;
    }
    .ildm-nav-label,
    body.ildm-sidebar-collapsed .ildm-nav-label,
    .ildm-sidebar-foot,
    body.ildm-sidebar-collapsed .ildm-sidebar-foot {
        display: none;
    }
    .ildm-hero { padding: 1.1rem 1.2rem; }
    .ildm-hero h1 { font-size: 1.45rem; }
    body.ildm-page .ildm-content > .row > [class*="col-"] {
        flex: 0 0 100%;
        max-width: 100%;
    }
}
@media (max-width: 767.98px) {
    .ildm-content .mform .fitem {
        grid-template-columns: 1fr;
        gap: .35rem;
        padding: .75rem 0;
    }
    .ildm-content .mform .fitemtitle,
    .ildm-content .mform .flabel { padding-top: 0; }
}
@media (max-width: 575.98px) {
    :root {
        --ildm-gutter: .75rem;
        --ildm-table-min: 32rem;
    }
    .ildm-hero { padding: 1rem; }
    .ildm-hero h1 { font-size: 1.35rem; }
    .ildm-section-heading {
        flex-direction: column;
        align-items: flex-start;
    }
    .ildm-content form.mform { padding: .75rem; }
    .ildm-content .mform .form-actions .btn,
    .ildm-content .mform .buttons .btn { width: 100%; }
}
CSS;

        return $css;
    }

    public static function tagline(): string {
        return trim((string)helper::config('tagline', ''));
    }

    public static function footer(): string {
        return trim((string)helper::config('footertext', ''));
    }
}
