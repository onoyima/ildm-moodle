<?php
namespace local_ildm;

defined('MOODLE_INTERNAL') || die();

/**
 * Shared modern layout for ILDM admin pages.
 *
 * Renders the fixed left rail and a content area with a consistent hero header.
 */
class ui {
    /**
     * Navigation groups used by the ILDM sidebar.
     *
     * Each item is [file, language string key, capability, feature gate].
     *
     * @return array
     */
    public static function groups(): array {
        return [
            'navoverview' => [
                ['scope.php', 'scopemap', 'local/ildm:view', null],
                ['dashboard.php', 'dashboard', 'local/ildm:view', 'dashboard'],
                ['index.php', 'controlcenter', 'local/ildm:view', null],
            ],
            'navdelivery' => [
                ['nominations.php', 'nominations', 'local/ildm:view', 'nominations'],
                ['sessions.php', 'sessions', 'local/ildm:manage', null],
                ['venues.php', 'venues', 'local/ildm:manage', 'checkin'],
                ['checkin.php', 'checkin', 'local/ildm:view', 'checkin'],
                ['face.php', 'faceenrolment', 'local/ildm:view', null],
            ],
            'navadministration' => [
                ['branding.php', 'branding', 'local/ildm:manage', null],
                ['features.php', 'features', 'local/ildm:manage', null],
                ['proctoring.php', 'proctoring', 'local/ildm:manage', null],
                ['plugins.php', 'plugins', 'local/ildm:manage', null],
                ['costs.php', 'costs', 'local/ildm:manage', 'costs'],
                ['reports.php', 'reports', 'local/ildm:manage', null],
                ['content.php', 'contentrepositorypage', 'local/ildm:manage', null],
                ['migration.php', 'migration', 'local/ildm:manage', null],
                ['integrations.php', 'integrations', 'local/ildm:manage', null],
                ['rollout.php', 'rollout', 'local/ildm:manage', null],
            ],
        ];
    }

    /**
     * Current page filename, used to highlight the active sidebar link.
     *
     * @return string
     */
    protected static function current_file(): string {
        global $PAGE;
        $path = parse_url($PAGE->url->out(false), PHP_URL_PATH);
        $file = $path ? basename($path) : '';
        if (in_array($file, ['nomination_view.php', 'nomination_edit.php'], true)) {
            return 'nominations.php';
        }
        if ($file === 'settings.php') {
            return 'index.php';
        }
        if (in_array($file, ['login_face.php', 'quiz_gate.php'], true)) {
            return 'proctoring.php';
        }
        return $file;
    }

    /**
     * Print the Moodle header followed by the ILDM shell.
     *
     * @return void
     */
    public static function header(): void {
        global $OUTPUT, $PAGE;

        $PAGE->set_heading('');
        echo $OUTPUT->header();

        $current = self::current_file();
        $tagline = branding::tagline();

        echo '<div class="ildm-shell">';
        echo '<aside class="ildm-sidebar" aria-label="' . s(get_string('pluginname', 'local_ildm')) . '">';
        echo '<button type="button" class="ildm-sidebar-toggle" aria-expanded="true" ' .
            'title="' . s(get_string('ildmtogglesidebar', 'local_ildm')) . '" ' .
            'aria-label="' . s(get_string('ildmtogglesidebar', 'local_ildm')) . '">' .
            '<span aria-hidden="true">&#9776;</span></button>';
        echo '<a class="ildm-brand" href="' . s((new \moodle_url('/local/ildm/index.php'))->out()) . '">';
        echo '<span class="ildm-brand-mark">IL</span>';
        echo '<span class="ildm-brand-text"><strong>' . s(get_string('pluginname', 'local_ildm')) . '</strong>';
        echo '<small>' . s(get_string('controlcenter', 'local_ildm')) . '</small></span>';
        echo '</a>';

        echo '<nav class="ildm-nav">';
        foreach (self::groups() as $group => $items) {
            $links = [];
            foreach ($items as $item) {
                [$file, $stringkey, $capability, $feature] = $item;
                if (!has_capability($capability, \context_system::instance())) {
                    continue;
                }
                if ($feature !== null && !helper::enabled($feature)) {
                    continue;
                }
                $active = $current === $file ? ' active' : '';
                $url = (new \moodle_url('/local/ildm/' . $file))->out(false);
                $label = s(get_string($stringkey, 'local_ildm'));
                $links[] = '<a class="ildm-nav-link' . $active . '" href="' . s($url) . '" ' .
                    'title="' . $label . '" aria-label="' . $label . '"' .
                    ($active !== '' ? ' aria-current="page"' : '') . '>' .
                    '<span class="ildm-nav-dot" aria-hidden="true"></span>' .
                    '<span class="ildm-nav-text">' . $label . '</span></a>';
            }
            if ($links) {
                echo '<div class="ildm-nav-group">';
                echo '<div class="ildm-nav-label">' . s(get_string($group, 'local_ildm')) . '</div>';
                echo implode('', $links);
                echo '</div>';
            }
        }
        echo '</nav>';

        echo '<div class="ildm-sidebar-foot">';
        echo '<span class="ildm-demo-dot" aria-hidden="true"></span>';
        echo s(get_string('navdemodata', 'local_ildm'));
        echo '<a href="' . s((new \moodle_url('/local/ildm/dashboard.php'))->out()) . '">' .
            s(get_string('dashboard', 'local_ildm')) . ' &rarr;</a>';
        echo '</div>';
        echo '</aside>';

        echo '<main class="ildm-main">';
        echo '<header class="ildm-hero">';
        echo '<div class="ildm-hero-eyebrow">' . s(get_string('pluginname', 'local_ildm')) . '</div>';
        echo '<h1>' . s($PAGE->title) . '</h1>';
        if ($tagline !== '') {
            echo '<p>' . s($tagline) . '</p>';
        }
        echo '</header>';
        echo '<div class="ildm-content">';
    }

    /**
     * Close the ILDM shell and print the Moodle footer.
     *
     * @return void
     */
    public static function footer(): void {
        global $OUTPUT;
        echo '</div>';
        echo '</main>';
        echo '</div>';

        echo <<<'JS'
<script>
(function() {
    var body = document.body;
    var button = document.querySelector('.ildm-sidebar-toggle');
    var stored = null;

    try {
        stored = window.localStorage.getItem('ildmSidebarCollapsedV2');
    } catch (error) {
        stored = null;
    }

    function apply(collapsed, remember) {
        body.classList.toggle('ildm-sidebar-collapsed', collapsed);
        if (button) {
            button.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
        }
        if (remember) {
            try {
                window.localStorage.setItem('ildmSidebarCollapsedV2', collapsed ? '1' : '0');
            } catch (error) {
                // Private browsing can block storage; the layout still works.
            }
        }
    }

    apply(stored === '1', false);

    if (button) {
        button.addEventListener('click', function() {
            apply(!body.classList.contains('ildm-sidebar-collapsed'), true);
        });
    }

    var content = document.querySelector('.ildm-content');
    if (content) {
        Array.prototype.forEach.call(content.querySelectorAll('form.mform'), function(form) {
            form.classList.add('full-width-labels');
        });
        Array.prototype.forEach.call(content.querySelectorAll('table.table'), function(table) {
            if (table.parentNode && table.parentNode.classList.contains('ildm-table-scroll')) {
                return;
            }
            var wrapper = document.createElement('div');
            wrapper.className = 'ildm-table-scroll';
            table.parentNode.insertBefore(wrapper, table);
            wrapper.appendChild(table);
        });
    }
})();
</script>
JS;

        echo $OUTPUT->footer();
    }
}
