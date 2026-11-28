<?php
namespace local_ildm;

defined('MOODLE_INTERNAL') || die();

/**
 * Responsive markup for the login and quiz identity-capture screens.
 *
 * These pages intentionally do not use moodleform: its row layout cannot
 * accommodate a live video preview, an ordered pose checklist and a thumbnail
 * strip without forcing awkward widths on small screens.
 */
class capture_ui {
    /**
     * @param \moodle_url $action Form action URL.
     * @param array $options Render options.
     * @return void
     */
    public static function render(\moodle_url $action, array $options): void {
        $steps = $options['steps'] ?? [];
        $faceenabled = !empty($options['faceenabled']);
        $geolocation = !empty($options['geolocation']);
        $maxaccuracy = (int)($options['maxaccuracy'] ?? 100);
        $submitlabel = (string)($options['submitlabel'] ?? helper::capture_string('verifyandstart'));
        $cancelurl = $options['cancelurl'] ?? new \moodle_url('/my/');
        $intro = (string)($options['intro'] ?? '');
        $status = (string)($options['status'] ?? '');
        $cmid = (int)($options['cmid'] ?? 0);
        $venue = $options['venue'] ?? null;

        echo '<form class="ildm-capture-form" method="post" action="' . s($action->out(false)) . '">';
        echo '<input type="hidden" name="sesskey" value="' . s(sesskey()) . '">';

        if ($cmid) {
            echo '<input type="hidden" name="cmid" value="' . $cmid . '">';
        }
        if ($geolocation) {
            foreach (['latitude', 'longitude', 'accuracy'] as $field) {
                echo '<input type="hidden" name="' . $field . '" id="ildm-' . $field . '" value="">';
            }
            if ($venue) {
                echo '<input type="hidden" name="venueid" value="' . (int)$venue->id . '">';
            }
        }
        foreach ($steps as $step) {
            echo '<input type="hidden" name="' . s($step['field']) . '" id="ildm-field-' .
                s($step['key']) . '" value="">';
        }

        if ($intro !== '') {
            echo '<p class="ildm-capture-intro">' . s($intro) . '</p>';
        }

        echo '<div class="ildm-capture-layout' . ($faceenabled ? '' : ' ildm-capture-location-only') . '">';

        if ($faceenabled) {
            echo '<section class="ildm-capture-card ildm-capture-instructions">';
            echo '<header class="ildm-capture-header">';
            echo '<span class="ildm-capture-kicker">' . s(helper::capture_string('facecaptureguide')) . '</span>';
            echo '<h2>' . s(get_string('facecaptureguidetitle', 'local_ildm', count($steps))) . '</h2>';
            echo '</header>';

            echo '<ol class="ildm-pose-list">';
            foreach ($steps as $index => $step) {
                echo '<li class="ildm-pose-item" data-pose="' . s($step['key']) . '">';
                echo '<span class="ildm-pose-number" aria-hidden="true">' . ($index + 1) . '</span>';
                echo '<span class="ildm-pose-copy">';
                echo '<strong>' . s($step['label']) . '</strong>';
                echo '<small>' . s($step['instruction']) . '</small>';
                echo '</span>';
                echo '<span class="ildm-pose-status" aria-hidden="true"></span>';
                echo '</li>';
            }
            echo '</ol>';

            echo '</section>';
        }

        echo '<section class="ildm-capture-card ildm-capture-stage">';
        echo '<header class="ildm-capture-header">';
        echo '<span class="ildm-capture-kicker">' .
            s($faceenabled ? helper::capture_string('facelivepreview') : helper::capture_string('venue')) . '</span>';
        echo '<h2>' . s(get_string($faceenabled ? 'capturestageface' : 'capturestagelocation', 'local_ildm')) . '</h2>';
        echo '</header>';

        if ($venue) {
            echo '<div class="ildm-venue-strip">';
            echo '<span class="ildm-venue-dot" aria-hidden="true"></span>';
            echo '<span><strong>' . s($venue->name) . '</strong> — ' .
                s(number_format((float)$venue->latitude, 6)) . ', ' .
                s(number_format((float)$venue->longitude, 6)) . ' — ' .
                s(get_string('venueradiusm', 'local_ildm', (int)$venue->radius)) . '</span>';
            echo '</div>';
        }

        if ($faceenabled) {
            echo '<div id="ildm-face-step" class="ildm-step-prompt" aria-live="polite">';
            echo '<span class="ildm-step-dot" aria-hidden="true"></span>';
            echo '<span>' . s(helper::capture_string('facecapturestartprompt')) . '</span>';
            echo '</div>';
        } else if ($geolocation) {
            echo '<div id="ildm-face-step" class="ildm-step-prompt" aria-live="polite">';
            echo '<span class="ildm-step-dot" aria-hidden="true"></span>';
            echo '<span>' . s(get_string('quizgatelocationprompt', 'local_ildm')) . '</span>';
            echo '</div>';
        }

        echo '<div class="ildm-stage-grid">';

        if ($faceenabled) {
            echo '<div class="ildm-video-wrap">';
            echo '<video id="ildm-face-video" autoplay muted playsinline hidden aria-label="' .
                s(helper::capture_string('facelivepreview')) . '"></video>';
            echo '<div id="ildm-video-placeholder" class="ildm-video-placeholder">';
            echo '<span class="ildm-camera-icon" aria-hidden="true">&#128247;</span>';
            echo '<strong>' . s(helper::capture_string('facelivepreview')) . '</strong>';
            echo '<span>' . s(get_string('facelivepreviewhint', 'local_ildm')) . '</span>';
            echo '</div>';
            echo '</div>';
        }

        echo '<div class="ildm-thumb-panel">';
        echo '<div class="ildm-thumb-heading"><span>' .
            s(get_string($faceenabled ? 'capturedposes' : 'capturedlocation', 'local_ildm')) . '</span>';
        if ($faceenabled) {
            echo '<span id="ildm-thumb-count">0 / ' . count($steps) . '</span>';
        }
        echo '</div>';
        echo '<div id="ildm-face-thumbs" class="ildm-face-thumbs">';
        echo '<p class="ildm-preview-empty">' .
            s($faceenabled ? helper::capture_string('facecapturethumbsempty') :
                get_string('locationnotcaptured', 'local_ildm')) .
            '</p>';
        echo '</div>';
        echo '</div>';
        echo '</div>';

        // The step prompt above already tells people what to do first, so the status box
        // stays hidden until there is a result or error to report.
        echo '<div id="ildm-face-status" class="ildm-capture-status is-info" role="status" aria-live="polite"' .
            ($status === '' ? ' hidden' : '') . '>' . s($status) . '</div>';

        echo '<div class="ildm-capture-actions">';
        echo '<button type="button" id="ildm-face-capture" class="btn btn-primary ildm-capture-button" ' .
            'data-geolocation="' . ($geolocation ? '1' : '0') . '" ' .
            'data-faceenabled="' . ($faceenabled ? '1' : '0') . '" ' .
            'data-maxaccuracy="' . $maxaccuracy . '" ' .
            'data-capture-prefix="' . s(helper::capture_string('capturepose')) . '" ' .
            'data-restart-label="' . s(helper::capture_string('restartfacecapture')) . '" ' .
            'data-thumbs-empty="' . s(helper::capture_string('facecapturethumbsempty')) . '" ' .
            'data-steps="' . s(json_encode($steps, JSON_UNESCAPED_UNICODE | JSON_HEX_APOS |
                JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP)) . '">' .
            s($faceenabled ? helper::capture_string('startfacecapture') : helper::capture_string('capturelocation')) .
            '</button>';
        echo '<button type="submit" class="btn btn-success ildm-submit-button">' . s($submitlabel) . '</button>';
        echo '<a class="btn btn-outline-secondary ildm-cancel-button" href="' .
            s(($cancelurl instanceof \moodle_url) ? $cancelurl->out(false) : (string)$cancelurl) . '">' .
            s(get_string('cancel')) . '</a>';
        echo '</div>';

        echo '</section>';
        echo '</div>';
        echo '</form>';
    }
}
