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

/* --------------------------------------------------------------------------
   Shared component language: text, cards, boxes and tiles.
   -------------------------------------------------------------------------- */
.ildm-content {
    min-width: 0;
    color: var(--ildm-ink);
    font-size: .92rem;
    line-height: 1.55;
}
.ildm-content > p,
.ildm-content .lead,
.ildm-content .description {
    max-width: 72ch;
    margin: 0 0 .9rem;
    color: var(--ildm-muted);
    font-size: .9rem;
    line-height: 1.6;
    overflow-wrap: anywhere;
}
.ildm-content h1,
.ildm-content h2,
.ildm-content h3,
.ildm-content h4,
.ildm-content h5,
.ildm-content h6 {
    margin: 1.15rem 0 .6rem;
    color: var(--ildm-ink);
    line-height: 1.25;
    overflow-wrap: anywhere;
}
.ildm-content h2,
.ildm-content h3 {
    font-size: 1.1rem;
    font-weight: 700;
}
.ildm-content h4,
.ildm-content h5,
.ildm-content h6 {
    font-size: .98rem;
    font-weight: 700;
}
.ildm-content small,
.ildm-content .text-muted,
.ildm-content .muted {
    color: var(--ildm-muted);
    overflow-wrap: anywhere;
}
.ildm-content .alert,
.ildm-content .ildm-box,
.ildm-content .card,
.ildm-content .ildm-card {
    min-width: 0;
    max-width: 100%;
    border: 1px solid var(--ildm-line);
    border-radius: 14px;
    background: #fff;
    box-shadow: 0 8px 20px rgba(18, 60, 77, .06);
    overflow-wrap: anywhere;
}
.ildm-content .alert {
    margin: 0 0 .9rem;
    padding: .85rem 1rem;
}
.ildm-content .card-body,
.ildm-content .ildm-box,
.ildm-content .ildm-card {
    padding: 1.15rem 1.25rem;
}
.ildm-content .card-title,
.ildm-content .card-text {
    margin-bottom: .5rem;
    overflow-wrap: anywhere;
}
.ildm-content .card-text:last-child,
.ildm-content .card-title:last-child { margin-bottom: 0; }

.ildm-tile-grid,
.ildm-card-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(min(100%, 18rem), 1fr));
    gap: var(--ildm-gutter);
    width: 100%;
    max-width: 100%;
}
.ildm-tile,
.ildm-content .ildm-card {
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
a.ildm-tile:hover {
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
    line-height: 1.3;
    overflow-wrap: anywhere;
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
.ildm-face-media-card {
    width: 100%;
    max-width: 34rem;
    min-width: 0;
    margin: 0 0 var(--ildm-gutter);
    padding: 1rem;
    border: 1px solid var(--ildm-line);
    border-radius: 14px;
    background: #fff;
    box-shadow: 0 8px 20px rgba(18, 60, 77, .06);
    overflow-wrap: anywhere;
}
.ildm-face-media-card .ildm-section-heading {
    margin: 0 0 .35rem;
}
.ildm-face-media-card p {
    margin: 0 0 .8rem;
    color: var(--ildm-muted);
    font-size: .85rem;
    line-height: 1.45;
    overflow-wrap: anywhere;
}
.ildm-passport-sample-img,
.ildm-upload-preview-img {
    display: block;
    width: 100%;
    max-width: 20rem;
    height: auto;
    aspect-ratio: 1 / 1;
    object-fit: cover;
    margin: 0 auto;
    border: 1px solid var(--ildm-line);
    border-radius: 12px;
    background: #f4f7f9;
}
.ildm-preview-empty {
    display: flex !important;
    align-items: center;
    justify-content: center;
    min-height: 11rem;
    padding: 1rem !important;
    border: 1px dashed var(--ildm-line);
    border-radius: 12px;
    background: var(--ildm-soft);
    color: var(--ildm-muted);
    text-align: center;
    font-size: .78rem;
    line-height: 1.4;
    overflow-wrap: anywhere;
}
.ildm-passport-sample-img[hidden],
.ildm-upload-preview-img[hidden],
.ildm-preview-empty[hidden],
#ildm-face-video[hidden],
.ildm-video-placeholder[hidden] {
    display: none !important;
}

/* Purpose-built identity capture layout. */
.ildm-capture-form {
    width: 100%;
    max-width: 100%;
    min-width: 0;
}
.ildm-capture-intro {
    max-width: 78ch;
    margin: 0 0 1.1rem;
    color: var(--ildm-muted);
    font-size: .9rem;
    line-height: 1.6;
    overflow-wrap: anywhere;
}
.ildm-capture-layout {
    display: grid;
    grid-template-columns: minmax(0, .9fr) minmax(0, 1.1fr);
    gap: clamp(1rem, 2vw, 1.5rem);
    align-items: start;
    width: 100%;
    max-width: 100%;
    min-width: 0;
}
.ildm-capture-location-only {
    grid-template-columns: minmax(0, 1fr);
    max-width: 52rem;
}
.ildm-capture-card {
    min-width: 0;
    max-width: 100%;
    border: 1px solid var(--ildm-line);
    border-radius: 18px;
    background: #fff;
    box-shadow: 0 10px 28px rgba(18, 60, 77, .08);
    overflow: hidden;
}
.ildm-capture-header {
    padding: 1.1rem 1.25rem .9rem;
    border-bottom: 1px solid var(--ildm-line);
    background: linear-gradient(135deg, rgba(11, 79, 108, .06), rgba(244, 162, 97, .05));
}
.ildm-capture-kicker {
    display: inline-flex;
    align-items: center;
    color: var(--ildm-primary);
    font-size: .68rem;
    font-weight: 800;
    letter-spacing: .08em;
    line-height: 1.2;
    text-transform: uppercase;
    overflow-wrap: anywhere;
}
.ildm-capture-header h2 {
    margin: .35rem 0 0;
    color: var(--ildm-ink);
    font-size: 1.02rem;
    font-weight: 700;
    line-height: 1.35;
    overflow-wrap: anywhere;
}
.ildm-pose-list {
    display: grid;
    gap: .45rem;
    margin: 0;
    padding: .6rem;
    list-style: none;
}
.ildm-pose-item {
    display: grid;
    grid-template-columns: 2rem minmax(0, 1fr) 1.25rem;
    gap: .65rem;
    align-items: center;
    min-width: 0;
    padding: .7rem .75rem;
    border: 1px solid transparent;
    border-radius: 12px;
    background: var(--ildm-soft);
    transition: background .16s ease, border-color .16s ease, box-shadow .16s ease;
}
.ildm-pose-item.is-active {
    border-color: var(--ildm-accent);
    background: #fff8ef;
    box-shadow: inset 3px 0 0 var(--ildm-accent);
}
.ildm-pose-item.is-captured {
    border-color: #b9e4cf;
    background: #f1fbf6;
}
.ildm-pose-number {
    display: grid;
    place-items: center;
    width: 2rem;
    height: 2rem;
    border: 1px solid var(--ildm-line);
    border-radius: 50%;
    background: #fff;
    color: var(--ildm-primary);
    font-size: .78rem;
    font-weight: 800;
}
.ildm-pose-item.is-active .ildm-pose-number {
    border-color: var(--ildm-primary);
    background: var(--ildm-primary);
    color: #fff;
}
.ildm-pose-item.is-captured .ildm-pose-number {
    border-color: #2e8b64;
    background: #2e8b64;
    color: #fff;
}
.ildm-pose-copy {
    display: block;
    min-width: 0;
}
.ildm-pose-copy strong {
    display: block;
    color: var(--ildm-ink);
    font-size: .88rem;
    line-height: 1.3;
    overflow-wrap: anywhere;
}
.ildm-pose-copy small {
    display: block;
    margin-top: .15rem;
    color: var(--ildm-muted);
    font-size: .76rem;
    line-height: 1.35;
    overflow-wrap: anywhere;
}
.ildm-pose-status {
    color: #2e8b64;
    font-weight: 800;
    text-align: center;
}
.ildm-capture-note {
    display: flex;
    gap: .7rem;
    margin: 0 .6rem .7rem;
    padding: .8rem;
    border: 1px solid #d6e9f4;
    border-radius: 12px;
    background: #eef6fb;
}
.ildm-note-icon {
    flex: 0 0 auto;
    font-size: 1.2rem;
    line-height: 1;
}
.ildm-capture-note strong {
    display: block;
    color: var(--ildm-ink);
    font-size: .8rem;
}
.ildm-capture-note p {
    margin: .2rem 0 0;
    color: var(--ildm-muted);
    font-size: .76rem;
    line-height: 1.4;
    overflow-wrap: anywhere;
}
.ildm-capture-stage {
    padding-bottom: .25rem;
}
.ildm-venue-strip {
    display: flex;
    gap: .55rem;
    align-items: center;
    margin: 1rem 1.25rem 0;
    padding: .7rem .8rem;
    border: 1px solid var(--ildm-line);
    border-radius: 10px;
    background: var(--ildm-soft);
    font-size: .8rem;
    line-height: 1.4;
    overflow-wrap: anywhere;
}
.ildm-venue-dot {
    flex: 0 0 auto;
    width: .6rem;
    height: .6rem;
    border-radius: 50%;
    background: #2e8b64;
    box-shadow: 0 0 0 3px rgba(46, 139, 100, .15);
}
.ildm-step-prompt {
    display: flex;
    gap: .6rem;
    align-items: flex-start;
    margin: 1rem 1.25rem .85rem;
    padding: .8rem .9rem;
    border: 1px solid #d6e9f4;
    border-radius: 11px;
    background: #eef6fb;
    color: var(--ildm-ink);
    font-size: .85rem;
    line-height: 1.45;
    overflow-wrap: anywhere;
}
.ildm-step-dot {
    flex: 0 0 auto;
    width: .55rem;
    height: .55rem;
    margin-top: .45rem;
    border-radius: 50%;
    background: var(--ildm-primary);
}
.ildm-stage-grid {
    display: grid;
    grid-template-columns: minmax(0, 1.25fr) minmax(0, .75fr);
    gap: 1rem;
    min-width: 0;
    padding: 0 1.25rem;
}
.ildm-video-wrap {
    position: relative;
    min-width: 0;
    border: 1px solid var(--ildm-line);
    border-radius: 14px;
    background: #0f1720;
    overflow: hidden;
}
#ildm-face-video {
    display: block;
    width: 100%;
    height: auto;
    aspect-ratio: 4 / 3;
    object-fit: cover;
}
.ildm-video-placeholder {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: .35rem;
    min-height: 16rem;
    padding: 1.25rem;
    background: radial-gradient(circle at 50% 35%, #1d3b4e, #0f1720 70%);
    color: #dbe8f0;
    text-align: center;
}
.ildm-camera-icon {
    font-size: 2rem;
    line-height: 1;
}
.ildm-video-placeholder strong {
    font-size: .9rem;
}
.ildm-video-placeholder span:last-child {
    max-width: 22ch;
    color: #a9bfcd;
    font-size: .76rem;
    line-height: 1.4;
}
.ildm-thumb-panel {
    min-width: 0;
}
.ildm-thumb-heading {
    display: flex;
    justify-content: space-between;
    gap: .5rem;
    align-items: center;
    margin-bottom: .5rem;
    color: var(--ildm-primary);
    font-size: .72rem;
    font-weight: 800;
    letter-spacing: .06em;
    text-transform: uppercase;
}
.ildm-face-thumbs {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: .5rem;
    align-content: start;
    min-width: 0;
}
.ildm-face-thumb {
    min-width: 0;
    margin: 0;
    padding: .3rem;
    border: 1px solid var(--ildm-line);
    border-radius: 10px;
    background: #fff;
    box-shadow: 0 4px 10px rgba(18, 60, 77, .05);
}
.ildm-face-thumb img {
    display: block;
    width: 100%;
    height: auto;
    aspect-ratio: 1 / 1;
    object-fit: cover;
    border-radius: 7px;
    background: #f4f7f9;
}
.ildm-face-thumb figcaption {
    margin-top: .25rem;
    color: #2e8b64;
    font-size: .68rem;
    font-weight: 800;
    line-height: 1.25;
    overflow-wrap: anywhere;
}
.ildm-capture-status {
    margin: 1rem 1.25rem .9rem;
    padding: .8rem .9rem;
    border: 1px solid var(--ildm-line);
    border-radius: 11px;
    font-size: .82rem;
    line-height: 1.45;
    overflow-wrap: anywhere;
}
.ildm-capture-status.is-info {
    border-color: #d6e9f4;
    background: #eef6fb;
    color: var(--ildm-ink);
}
.ildm-capture-status.is-success {
    border-color: #b9e4cf;
    background: #eefaf3;
    color: #1e6e4e;
}
.ildm-capture-status.is-error {
    border-color: #f5c6c2;
    background: #fff1f0;
    color: #a32920;
}
.ildm-capture-actions {
    display: flex;
    flex-wrap: wrap;
    gap: .6rem;
    padding: 0 1.25rem 1.15rem;
}
.ildm-capture-actions .btn {
    min-width: 0;
    max-width: 100%;
    margin: 0 !important;
    white-space: normal;
    overflow-wrap: anywhere;
}
.ildm-capture-button {
    flex: 1 1 15rem;
}
.ildm-submit-button {
    flex: 0 1 11rem;
}
.ildm-cancel-button {
    flex: 0 1 8rem;
}
@media (min-width: 1200px) {
    .ildm-stage-grid { grid-template-columns: minmax(0, 1.3fr) minmax(0, .7fr); }
}
@media (max-width: 1199.98px) {
    .ildm-capture-layout { grid-template-columns: minmax(0, .85fr) minmax(0, 1.15fr); }
    .ildm-stage-grid { grid-template-columns: minmax(0, 1fr) minmax(0, .8fr); }
}
@media (max-width: 991.98px) {
    .ildm-capture-layout,
    .ildm-capture-location-only {
        grid-template-columns: minmax(0, 1fr);
        max-width: 52rem;
    }
    .ildm-capture-instructions .ildm-pose-list {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}
@media (max-width: 767.98px) {
    .ildm-stage-grid { grid-template-columns: minmax(0, 1fr); }
    .ildm-face-thumbs { grid-template-columns: repeat(3, minmax(0, 1fr)); }
    .ildm-video-placeholder { min-height: 13rem; }
    .ildm-capture-actions .btn { flex: 1 1 100%; }
}
@media (max-width: 575.98px) {
    .ildm-capture-header,
    .ildm-venue-strip,
    .ildm-step-prompt,
    .ildm-capture-status {
        margin-left: .8rem;
        margin-right: .8rem;
    }
    .ildm-stage-grid,
    .ildm-capture-actions {
        padding-left: .8rem;
        padding-right: .8rem;
    }
    .ildm-pose-list { padding: .45rem; }
    .ildm-capture-instructions .ildm-pose-list { grid-template-columns: minmax(0, 1fr); }
    .ildm-pose-item {
        grid-template-columns: 1.8rem minmax(0, 1fr) 1rem;
        gap: .5rem;
        padding: .6rem;
    }
    .ildm-pose-number { width: 1.8rem; height: 1.8rem; }
    .ildm-face-thumbs { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .ildm-thumb-heading { font-size: .68rem; }
}
body.ildm-page .ildm-content > .row {
    margin-left: 0;
    margin-right: 0;
}
body.ildm-page .ildm-content > .row > [class*="col-"] {
    min-width: 0;
    padding-left: calc(var(--ildm-gutter) / 2);
    padding-right: calc(var(--ildm-gutter) / 2);
}

/* --------------------------------------------------------------------------
   Forms: one readable column, full-width controls, Moodle 5.3 DOM aware.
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

/* Moodle 5.3 renders .row.fitem with .col-md-3/.col-md-9 children. Neutralise
   the Bootstrap columns and stack label above control at every width. */
.ildm-content .mform .fitem.row,
.ildm-content .mform fieldset.fitem {
    display: grid !important;
    grid-template-columns: minmax(0, 1fr) !important;
    gap: .25rem !important;
    width: 100% !important;
    max-width: 100% !important;
    margin: 0 0 .85rem !important;
    padding: .75rem 0 !important;
    border: 0;
    border-bottom: 1px solid #eef3f6;
}
.ildm-content .mform .fitem.row > *,
.ildm-content .mform .fitem.row > .col-md-3,
.ildm-content .mform .fitem.row > .col-md-9,
.ildm-content .mform fieldset.fitem > * {
    grid-column: 1 / -1 !important;
    flex: 0 0 auto !important;
    width: 100% !important;
    max-width: 100% !important;
    min-width: 0 !important;
    margin: 0 !important;
    padding-left: 0 !important;
    padding-right: 0 !important;
}

/* Labels and descriptions. */
.ildm-content .mform .fitem .col-form-label,
.ildm-content .mform .fitem .fitemtitle,
.ildm-content .mform .fitem .fstaticlabel {
    display: block !important;
    width: 100% !important;
    max-width: 100% !important;
    min-width: 0 !important;
    margin: 0 0 .25rem !important;
    padding: 0 !important;
    color: var(--ildm-ink);
    font-size: .88rem;
    font-weight: 600;
    line-height: 1.35;
    overflow-wrap: anywhere;
}
.ildm-content .mform .fitem .col-form-label > label,
.ildm-content .mform .fitem .col-form-label > span,
.ildm-content .mform .fitem .col-form-label > p {
    display: inline !important;
    width: auto !important;
    max-width: 100% !important;
}
.ildm-content .mform .fitem .form-label-addon {
    display: inline-flex !important;
    margin-left: .25rem !important;
}

/* Control containers. */
.ildm-content .mform .felement,
.ildm-content .mform .fitem > [data-fieldtype] {
    display: block !important;
    position: static;
    width: 100% !important;
    max-width: 100% !important;
    min-width: 0 !important;
}

/* Text-like controls. */
.ildm-content .mform .fitem input.form-control:not([type="checkbox"]):not([type="radio"]):not([type="hidden"]):not([type="submit"]):not([type="button"]):not([type="file"]),
.ildm-content .mform .fitem textarea.form-control,
.ildm-content .mform .fitem select.form-select,
.ildm-content .mform .fitem select.form-control:not([size]):not([multiple]) {
    display: block !important;
    width: 100% !important;
    max-width: 100% !important;
    min-width: 0 !important;
    box-sizing: border-box;
    min-height: 42px;
    padding: .6rem .75rem;
    border: 1px solid #d5e1ea;
    border-radius: 10px;
    background: #fff;
    color: var(--ildm-ink);
    font-size: .9rem;
}
.ildm-content .mform .fitem textarea.form-control {
    min-height: 120px;
    line-height: 1.5;
    resize: vertical;
}

/* Composite widgets keep their natural sizing. */
.ildm-content .mform .fdate_selector,
.ildm-content .mform .fdate_time_selector {
    display: flex !important;
    flex-wrap: wrap;
    gap: .35rem;
}
.ildm-content .mform .fdate_selector .form-control,
.ildm-content .mform .fdate_selector .form-select,
.ildm-content .mform .fdate_time_selector .form-control,
.ildm-content .mform .fdate_time_selector .form-select,
.ildm-content .mform [data-fieldtype="autocomplete"] select,
.ildm-content .mform [data-fieldtype="tags"] select,
.ildm-content .mform .form-autocomplete-original-select,
.ildm-content .mform select[size],
.ildm-content .mform select[multiple],
.ildm-content .mform input.form-check-input,
.ildm-content .mform input[type="checkbox"],
.ildm-content .mform input[type="radio"],
.ildm-content .mform input[type="hidden"],
.ildm-content .mform input[type="submit"],
.ildm-content .mform input[type="button"],
.ildm-content .mform input[type="file"] {
    width: auto !important;
    max-width: 100% !important;
    min-height: 0 !important;
}

/* File pickers and managers. */
.ildm-content .mform [data-fieldtype="filepicker"] fieldset,
.ildm-content .mform [data-fieldtype="filemanager"] fieldset,
.ildm-content .mform [id^="filepicker-wrapper-"],
.ildm-content .mform [id^="filemanager-wrapper-"],
.ildm-content .mform .filepicker-filelist,
.ildm-content .mform .filepicker-container,
.ildm-content .mform .dndupload-target,
.ildm-content .mform .filedisplay,
.ildm-content .mform .draftfiles {
    display: block !important;
    width: 100% !important;
    max-width: 100% !important;
    min-width: 0 !important;
}
.ildm-content .mform .fp-btn-choose {
    max-width: 100%;
    white-space: normal;
}

/* Password unmask: the visible control is an anchor with .form-control. */
.ildm-content .mform [data-passwordunmask="wrapper"],
.ildm-content .mform [data-passwordunmask="wrapper"] > .d-flex {
    display: flex !important;
    flex-wrap: wrap !important;
    width: 100% !important;
    max-width: 100% !important;
    min-width: 0 !important;
}
.ildm-content .mform [data-passwordunmask="editor"],
.ildm-content .mform a.form-control[data-passwordunmask="edit"] {
    flex: 1 1 0 !important;
    width: auto !important;
    max-width: 100% !important;
    min-width: 0 !important;
    white-space: normal;
    overflow-wrap: anywhere;
}
.ildm-content .mform a.form-control[data-passwordunmask="edit"] {
    min-height: 42px;
    padding: .6rem .75rem;
    line-height: 1.5;
}
.ildm-content .mform a[data-passwordunmask="unmask"] { flex: 0 0 auto !important; }

/* Rich text editors. */
.ildm-content .mform [data-fieldtype="editor"] > div,
.ildm-content .mform .editor,
.ildm-content .mform .tox-tinymce {
    display: block !important;
    width: 100% !important;
    max-width: 100% !important;
    min-width: 0 !important;
}

/* Section headers: .ftoggler is a div and the visible text is h3. */
.ildm-content .mform .ftoggler {
    display: block !important;
    width: 100% !important;
    max-width: 100%;
    margin: 0 0 .5rem !important;
}
.ildm-content .mform .ftoggler h3 {
    margin: 0 !important;
    padding-bottom: .5rem;
    border-bottom: 1px solid var(--ildm-line);
    color: var(--ildm-ink);
    font-size: 1rem;
    font-weight: 700;
    line-height: 1.3;
    overflow-wrap: anywhere;
}

/* Help, errors and validation. */
.ildm-content .mform .fdescription,
.ildm-content .mform .help-block:not(.invalid-feedback),
.ildm-content .mform .form-text {
    margin-top: .35rem;
    color: var(--ildm-muted);
    font-size: .8rem;
    line-height: 1.4;
    overflow-wrap: anywhere;
}
.ildm-content .mform .fitem .form-control-feedback.invalid-feedback,
.ildm-content .mform .fitem .invalid-feedback,
.ildm-content .mform .fitem .error,
.ildm-content .mform .fitem .errorbox {
    width: 100%;
    max-width: 100%;
    margin: .35rem 0 0 !important;
    color: #b42318 !important;
    font-size: .82rem;
    line-height: 1.35;
    overflow-wrap: anywhere;
}
.ildm-content .mform .is-invalid,
.ildm-content .mform .is-invalid.form-control,
.ildm-content .mform .is-invalid.form-select {
    border-color: #dc3545 !important;
}

/* Action buttons: Moodle 5.3 uses the buttonar group. */
.ildm-content .mform .fitem[data-groupname^="buttonar"],
.ildm-content .mform .fitem.fitem_actionbuttons,
.ildm-content .mform .form-actions,
.ildm-content .mform .buttons {
    display: flex !important;
    flex-wrap: wrap !important;
    gap: .6rem;
    justify-content: flex-start !important;
    width: 100%;
    max-width: 100%;
    margin-top: 1rem !important;
    padding-top: 1rem !important;
    border-top: 1px solid var(--ildm-line);
}
.ildm-content .mform .fitem[data-groupname^="buttonar"] .d-flex.flex-wrap,
.ildm-content .mform .fitem.fitem_actionbuttons .felement {
    display: flex !important;
    flex-wrap: wrap !important;
    gap: .6rem;
    width: 100%;
}
.ildm-content .mform .btn {
    border-radius: 10px;
    padding: .55rem 1.1rem;
    font-weight: 600;
}
.ildm-content .mform .fitem[data-groupname^="buttonar"] input[type="submit"].btn,
.ildm-content .mform .fitem.fitem_actionbuttons .btn {
    width: auto !important;
    min-width: 8rem;
    margin: 0 !important;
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
.ildm-content table.table .ildm-nowrap,
.ildm-content table.table th.ildm-nowrap,
.ildm-content table.table td.ildm-nowrap {
    white-space: nowrap;
}
.ildm-content table.table tbody td {
    color: #3a5263;
    font-size: .86rem;
}
.ildm-content table.table tbody tr:hover { background: #f9fcfd; }

/* Status badges work on every Moodle/Bootstrap version. */
.ildm-content .badge,
.ildm-content .ildm-badge {
    display: inline-block;
    border: 1px solid transparent;
    border-radius: 999px;
    padding: .38rem .7rem;
    font-size: .75rem;
    font-weight: 600;
    line-height: 1.2;
    white-space: nowrap;
}
.ildm-content .ildm-badge-success {
    background: #e7f6ec;
    border-color: #b7e1c4;
    color: #176b3a;
}
.ildm-content .ildm-badge-warning {
    background: #fff4d6;
    border-color: #f5d77a;
    color: #7a5600;
}
.ildm-content .ildm-badge-danger {
    background: #fdeaea;
    border-color: #f3b5b5;
    color: #9b1c1c;
}
.ildm-content .ildm-badge-secondary {
    background: #eef3f6;
    border-color: #d5e1ea;
    color: #4b6272;
}

/* Scope test map cards and status legend. */
.ildm-scope-legend {
    display: flex;
    flex-wrap: wrap;
    gap: .6rem;
    margin: 0 0 1.1rem;
}
.ildm-scope-legend-item {
    display: inline-flex;
    align-items: center;
    gap: .4rem;
    padding: .35rem .7rem;
    border: 1px solid var(--ildm-line);
    border-radius: 999px;
    background: #fff;
    color: var(--ildm-ink);
    font-size: .8rem;
}
.ildm-scope-grid { width: 100%; max-width: 100%; }
.ildm-scope-card { min-height: 0; gap: .75rem; }
.ildm-scope-card-head {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: .75rem;
    flex-wrap: wrap;
}
.ildm-scope-card-title {
    margin: 0;
    color: var(--ildm-ink);
    font-size: .98rem;
    font-weight: 700;
    line-height: 1.3;
    overflow-wrap: anywhere;
}
.ildm-scope-card-link {
    color: var(--ildm-muted);
    font-size: .8rem;
    overflow-wrap: anywhere;
}
.ildm-scope-card-link a { font-weight: 600; }
.ildm-scope-card-meta {
    display: grid;
    grid-template-columns: auto minmax(0, 1fr);
    gap: .35rem .75rem;
    margin: 0;
}
.ildm-scope-card-meta dt {
    color: var(--ildm-primary);
    font-size: .72rem;
    font-weight: 700;
    letter-spacing: .03em;
    text-transform: uppercase;
}
.ildm-scope-card-meta dd {
    margin: 0;
    color: var(--ildm-ink);
    font-size: .85rem;
    line-height: 1.45;
    overflow-wrap: anywhere;
}
@media (max-width: 575.98px) {
    .ildm-scope-card-meta { grid-template-columns: minmax(0, 1fr); gap: .15rem; }
    .ildm-scope-card-meta dd { margin-bottom: .45rem; }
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
body.ildm-page a:not(.btn) { color: var(--ildm-primary); }

/* --------------------------------------------------------------------------
   Responsive behaviour aligned with Bootstrap breakpoints.
   -------------------------------------------------------------------------- */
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
    .ildm-tile-grid,
    .ildm-card-grid { grid-template-columns: minmax(0, 1fr); }
    .ildm-content .card-body,
    .ildm-content .ildm-box,
    .ildm-content .ildm-card { padding: 1rem; }
    .ildm-content > p,
    .ildm-content .lead,
    .ildm-content .description { max-width: none; }
    body.ildm-page .ildm-content > .row > [class*="col-"] { padding-left: 0; padding-right: 0; }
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
    .ildm-content .mform .fitem[data-groupname^="buttonar"] .btn,
    .ildm-content .mform .fitem.fitem_actionbuttons .btn,
    .ildm-content .mform .form-actions .btn,
    .ildm-content .mform .buttons .btn {
        width: 100% !important;
    }
}

/* --------------------------------------------------------------------------
   Design fixes (Nov 2026).
   -------------------------------------------------------------------------- */
/* Bootstrap checkboxes have no intrinsic width; "auto" collapsed them to a line. */
.ildm-content .mform input.form-check-input[type="checkbox"],
.ildm-content .mform input.form-check-input[type="radio"],
.ildm-content input.form-check-input[type="checkbox"],
.ildm-content input.form-check-input[type="radio"] {
    width: 1.15em !important;
    height: 1.15em !important;
    flex: 0 0 auto;
    margin-top: .2em;
}
/* Long money values must not dominate a tile. */
.ildm-tile-desc.display-6 {
    font-size: clamp(1.35rem, 2.1vw, 1.85rem);
    overflow-wrap: anywhere;
}
/* Empty thumbnail message spans the whole thumbnail panel. */
.ildm-face-thumbs > .ildm-preview-empty {
    grid-column: 1 / -1;
    min-height: 8rem;
}
.ildm-capture-status[hidden] { display: none !important; }
.ildm-capture-status { margin-bottom: 0; }
.ildm-capture-actions { padding-top: 1rem; }
/* Capture buttons: equal height, label centred. */
.ildm-capture-actions .btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-height: 2.9rem;
    text-align: center;
}
.ildm-capture-intro {
    max-width: 70ch;
    color: var(--ildm-muted);
}
/* Small screens: one horizontally scrolling strip of links instead of stacked columns. */
@media (max-width: 991.98px) {
    .ildm-sidebar-toggle { display: none; }
    .ildm-brand,
    body.ildm-sidebar-collapsed .ildm-brand { margin: 0 0 .6rem .2rem; }
    .ildm-nav,
    body.ildm-sidebar-collapsed .ildm-nav {
        flex-wrap: nowrap;
        -webkit-overflow-scrolling: touch;
        mask-image: linear-gradient(to right, #000 calc(100% - 2rem), transparent);
    }
    .ildm-nav-group,
    body.ildm-sidebar-collapsed .ildm-nav-group {
        display: flex;
        gap: .35rem;
    }
    .ildm-nav-link,
    body.ildm-sidebar-collapsed .ildm-nav-link {
        margin-bottom: 0;
        border: 1px solid var(--ildm-line);
        background: var(--ildm-soft);
    }
    .ildm-nav-link.active { border-color: var(--ildm-primary); }
    .ildm-nav-dot { display: none; }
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
