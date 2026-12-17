<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Allows viewing/use of a particular instance of mootyper.
 *
 * You can have a rather longer description of the file as well,
 * if you like, and it can span multiple lines.
 *
 * @package    mod_mootyper
 * @copyright  2012 Jaka Luthar (jaka.luthar@gmail.com)
 * @copyright  2016 onwards AL Rachels (drachels@drachels.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later.
 */

use mod_mootyper\event\course_module_viewed;
use mod_mootyper\local\keyboards;
use mod_mootyper\local\lessons;
use mod_mootyper\local\results;

// Changed to this newer format 03/01/2019.
require(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/lib.php');

global $mootyper, $USER, $CFG, $THEME;

$id = optional_param('id', 0, PARAM_INT); // Course_module ID.
$n = optional_param('n', 0, PARAM_INT); // Mootyper instance ID.
// Get the current "thisdirection" string from the langconfig.php file, so that
// the status bar and any dual keyboard layouts render correctly.
$directionality = get_string('thisdirection', 'langconfig');
$userpassword = optional_param('userpassword', '', PARAM_RAW);
$backtocourse = optional_param('backtocourse', false, PARAM_RAW);
/*
 Upon first time entry to the activity, $id is available and used while
 $n is not available and is set to 0. When returning to the activity
 after completing an exercise, $id is unavailable and gets set to 0,
 and $n is available from gcnext.php and is used instead.
*/
if ($id) {
    $cm = get_coursemodule_from_id('mootyper', $id, 0, false, MUST_EXIST);
    $course = $DB->get_record('course', ['id' => $cm->course], '*', MUST_EXIST);
    $mootyper = $DB->get_record('mootyper', ['id' => $cm->instance], '*', MUST_EXIST);
} else if ($n) {
    $mootyper = $DB->get_record('mootyper', ['id' => $n], '*', MUST_EXIST);
    $course = $DB->get_record('course', ['id' => $mootyper->course], '*', MUST_EXIST);
    $cm = get_coursemodule_from_instance('mootyper', $mootyper->id, $course->id, false, MUST_EXIST);
} else {
    throw new moodle_exception(get_string('mootypererror', 'mootyper'));
}

$mtmode = $mootyper->isexam;

require_login($course, true, $cm);

if ($backtocourse) {
    redirect(new moodle_url('/course/view.php', ['id' => $course->id]));
}

// Following two lines are for View, Automatic Completion marking. 20180630.
$completion = new completion_info($course);
$completion->set_module_viewed($cm);

// 20240221 Added to update completion state after a user deletes a grade.
$ci = new completion_info($course);
if ($cm->completion == COMPLETION_TRACKING_AUTOMATIC) {
    $ci->update_state($cm, COMPLETION_UNKNOWN, null);
}

// Moved set_title and set_heading to renderer.php.
$PAGE->set_url('/mod/mootyper/view.php', ['id' => $cm->id]);
// 20210722 Added this to replace former src URL link to googleapis.
$PAGE->requires->jquery();

$context = context_module::instance($cm->id);

$mootyperoutput = $PAGE->get_renderer('mod_mootyper');

// Output starts here. Calls renderer.php line 43.
echo $mootyperoutput->header($mootyper, $cm);

// Get the color and text alignment configuration settings and use them in the MooTyper activity.
$color1 = mootyper_clean_color((string)$mootyper->statsbgc);
$color7 = mootyper_clean_color((string)$mootyper->keytoptextc);
$color2 = mootyper_clean_color((string)$mootyper->keytopbgc);
$color3 = mootyper_clean_color((string)$mootyper->keybdbgc);
$color4 = mootyper_clean_color((string)$mootyper->cursorcolor);
$color5 = mootyper_clean_color((string)$mootyper->textbgc);
$color6 = mootyper_clean_color((string)$mootyper->texterrorcolor);
$mistakessetting = $mootyper->countmistakes;

$gettextalign = $mootyper->textalign;
$aligns = [
              get_string('defaulttextalign_left', 'mod_mootyper'),
              get_string('defaulttextalign_center', 'mod_mootyper'),
              get_string('defaulttextalign_right', 'mod_mootyper'),
          ];
foreach ($aligns as $akey => $aval) {
    if ($akey == $gettextalign) {
        $textalign = $aval;
    }
}
$textalign = s($textalign ?? 'left');
// Apply colors and text alignment to current MooTyper.
echo '<style>
    .keyboardback {
        background-color: ' . $color3 . ';
        box-shadow:
            0 1px 0 #aaa,
            0 4px 0 #bbb,
            0 5px 0px #ddd;
    }
    .keyboardpadback {
        background-color: ' . $color3 . ';
        box-shadow:
            0 1px 0 #aaa,
            0 4px 0 #bbb,
            0 5px 0px #ddd;
    }
    .keypadback {
        background-color: ' . $color3 . ';
        box-shadow:
            0 1px 0 #aaa,
            0 4px 0 #bbb,
            0 5px 0px #ddd;
    }
    .normal {
        color: ' . $color7 . ';
        background: ' . $color2 . ';
    }
    div#statsLDiv {
        background: ' . $color1 . '
    }
    div#statsMDiv {
        background: ' . $color1 . '
    }
    div#statsRDiv {
        background: ' . $color1 . '
    }
    #texttoenter {
        text-align: ' . $textalign . ';
        line-height: 1.2;
        background-color: ' . $color5 . ';
        padding:0px 10px 0px 10px;
        border: 1px solid black;
        box-shadow:
            0 1px 0 #aaa,
            0 4px 0 #bbb,
            0 5px 0px #ddd;
        border-top-left-radius: 8px ;
        border-bottom-left-radius: 8px ;
    }
    #texttoenterhint {
        text-align: ' . $textalign . ';
        background-color: ' . $color5 . ';
        padding: 8px 12px;
        margin-bottom: 8px;
        border: 1px solid black;
        box-shadow:
            0 1px 0 #aaa,
            0 4px 0 #bbb,
            0 5px 0px #ddd;
        border-top-left-radius: 8px;
        border-bottom-left-radius: 8px;
        border-top-right-radius: 8px;
        border-bottom-right-radius: 8px;
        font-size: 1.42em;
        line-height: 1.5;
        letter-spacing: 0.02em;
        word-break: keep-all;
        overflow-wrap: anywhere;
    }
    #texttoenterhint ruby {
        ruby-position: over;
        ruby-align: center;
        margin-right: 0.06em;
    }
    #texttoenterhint rt {
        font-size: 0.56em;
        line-height: 1.0;
        letter-spacing: 0;
        color: #303030;
        font-weight: 500;
    }
    #expectedcharhint {
        text-align: ' . $textalign . ';
        margin: 4px 0 8px 0;
        padding: 4px 8px;
        border-left: 4px solid #4d4d4d;
        background: rgba(255, 255, 255, 0.5);
        font-size: 1.0em;
    }
    .tb1 {
        text-align: ' . $textalign . '
    }
    .txtBlue {
        background-color: ' . $color4 . '
    }
    .txtRed {
        background-color: ' . $color6 . '
    }
    </style>';

if ($mootyper->lesson != null) {
    // Availability restrictions applied to students only.
    if ((!(results::is_available($mootyper))) && (!(has_capability('mod/mootyper:viewgrades', $context)))) {
        if ($mootyper->timeclose != 0 && time() > $mootyper->timeclose) {
            echo $mootyperoutput->mootyper_inaccessible(get_string('mootyperclosed', 'mootyper', userdate($mootyper->timeclose)));
        } else {
            echo $mootyperoutput->mootyper_inaccessible(get_string('mootyperopen', 'mootyper', userdate($mootyper->timeopen)));
        }
        echo $OUTPUT->footer();
        exit();
    } else if ($mootyper->usepassword && empty($USER->mootyperloggedin[$mootyper->id])) { // Password protected mootyper code.
        $correctpass = false;
        if (
            !empty($userpassword) && (($mootyper->password == md5(trim($userpassword))) ||
            ($mootyper->password == trim($userpassword)))
        ) {
            require_sesskey();
            // With or without md5 for backward compatibility (MDL-11090).
            $correctpass = true;
            $USER->mootyperloggedin[$mootyper->id] = true;
        } else if (isset($mootyper->extrapasswords)) {
            // Group overrides may have additional passwords.
            foreach ($mootyper->extrapasswords as $password) {
                if (strcmp($password, md5(trim($userpassword))) === 0 || strcmp($password, trim($userpassword)) === 0) {
                    require_sesskey();
                    $correctpass = true;
                    $USER->mootyperloggedin[$mootyper->id] = true;
                }
            }
        }
        if (!$correctpass) {
            echo $mootyperoutput->login_prompt($mootyper, $userpassword !== '');
            echo $mootyperoutput->footer();
            exit();
        }
    }

    $reqiredgoal = $mootyper->requiredgoal;
    $reqiredwpm = $mootyper->requiredwpm;
    $reqiredtimelimit = $mootyper->timelimit;
    // 5/20/2019 Get the lesson name.
    $lsnname = $DB->get_record('mootyper_lessons', ['id' => $mootyper->lesson], '*', MUST_EXIST);
    if ($mtmode === '1') {
        $exerciseid = $mootyper->exercise;
        $exercise = get_exercise_record($exerciseid);
        if ($exercise !== false) {
            $texttoenter = $exercise->texttotype;
        }
    } else {
        $exercise = get_exercise_from_mootyper($mootyper->id, $mootyper->lesson, $USER->id);
        if ($exercise != false) {
            $exerciseid = $exercise->id;
            $texttoenter = $exercise->texttotype;
        }
    }

    // Need to get count of exercises in the current lesson.
    $sqlc = "SELECT COUNT(mte.texttotype)
        FROM {mootyper_lessons} mtl
        LEFT JOIN {mootyper_exercises} mte
        ON mte.lesson =  mtl.id
        WHERE mtl.id = $mootyper->lesson";

    $count = $DB->count_records_sql($sqlc, $params = null);

    // If we have an exercise ready to type, create a grade entry link to use, later when the page is posted.
    if (isset($texttoenter)) {
        // 20191130 Modified to pass data required by exercise_, exam_, and lesson_completed events.
        $insertdir = (new moodle_url('/mod/mootyper/gcnext.php', [
            'cmid' => $cm->id,
            'lsnname' => $lsnname->id,
            'exercisename' => $exercise->exercisename,
            'mtmode' => $mtmode,
            'count' => $count,
        ]))->out();
    }

    if (exam_already_done($mootyper, $USER->id) && $mtmode === '1') {
        echo get_string('examdone', 'mootyper');
        echo '<span class="reportlink"><a href="index.php?id='
            . $course->id . '">'
            . get_string('viewallmootypers', 'mootyper')
            . '</a></span>';
        echo "<br>";
        if (has_capability('mod/mootyper:viewgrades', context_module::instance($cm->id))) {
            $jlnk4 = $CFG->wwwroot
                     . '/mod/mootyper/gview.php?id=' . $id
                     . '&n=' . $mootyper->id;
            echo '<a href="' . $jlnk4 . '">'
                          . get_string('viewgrades', 'mootyper')
                          . '</a><br /><br />';
        }

        if (has_capability('mod/mootyper:viewmygrades', context_module::instance($cm->id))) {
            $jlnk7 = $CFG->wwwroot
                     . "/mod/mootyper/owngrades.php?id=" . $id
                     . "&n=" . $mootyper->id;
            echo '<a href="' . $jlnk7
                            . '">' . get_string('viewmygrades', 'mootyper')
                            . '</a><br /><br />';
        }
    } else if ($exercise != false) {
        if ($mootyper->showkeyboard) {
            $displaynone = false;
        } else {
            $displaynone = true;
        }
        $keyboardjs = keyboards::get_instance_layout_js_file($mootyper->layout);
        $assetversion = (string)$CFG->version;
        $typercache = '20261129b';
        // 20260320 For Korean(KRV7) layout, append a dedicated cache-bust token so stale layout
        // scripts (which only had onset highlighting) are replaced immediately.
        $iskoreanv7layout = (strpos($keyboardjs, 'Korean(KRV7)') !== false)
            || (strpos($keyboardjs, 'Korean(KNV7)') !== false)
            || (strpos($keyboardjs, 'Korean(KNR7)') !== false);
        $ishindiv5layout = (strpos($keyboardjs, 'Hindi(HIV5)') !== false);
        $isjapanesev7layout = (strpos($keyboardjs, 'Japanese(JPV7)') !== false);
        $isazcv5layout = (strpos($keyboardjs, 'AzerbaijaniCyrillic(AZCV5)') !== false);
        $islatamspanishlayout = (strpos($keyboardjs, 'EspanolLatinAmerica(V5)') !== false)
            || (strpos($keyboardjs, 'EspanolLatinAmericaWKeypad(V6)') !== false);
        $isczechv5layout = (strpos($keyboardjs, 'Czech(V5)') !== false);
        $isuyghurltv5layout = (strpos($keyboardjs, 'Uyghur(UG_LTV5)') !== false);
        $isvietnamesevnilayout = (strpos($keyboardjs, 'Vietnamese(VNIV5)') !== false);
        $isvietnamesetelexlayout = (strpos($keyboardjs, 'Vietnamese(VNTelexV5)') !== false);
        $kbcache = $iskoreanv7layout ? '&knv7kb=20260320a' : '';
        $hindicache = $ishindiv5layout ? '&hiv5kb=20260423a' : '';
        $jpcache = $isjapanesev7layout ? '&jpv7kb=20260730c' : '';
        $azcv5cache = $isazcv5layout ? '&azcv5kb=20260927b' : '';
        $latamspanishcache = $islatamspanishlayout ? '&latamkb=20261129a' : '';
        $czechv5cache = $isczechv5layout ? '&czv5kb=20261129a' : '';
        $uyghurltv5cache = $isuyghurltv5layout ? '&ugltv5kb=20261129a' : '';
        $vietnamesevnicache = $isvietnamesevnilayout ? '&vniv5kb=20261129a' : '';
        $vietnamesetelexcache = $isvietnamesetelexlayout ? '&vntelexv5kb=20261129a' : '';
        $keyboardsrc = $keyboardjs . '?v=' . $assetversion
            . $kbcache . $hindicache . $jpcache . $azcv5cache . $latamspanishcache . $czechv5cache . $uyghurltv5cache
            . $vietnamesevnicache . $vietnamesetelexcache;
        echo '<script type="text/javascript" src="' . $keyboardsrc . '"></script>';
        // 20241118 If using Amharic(ETV7), Korean(KRV7), or Japanese(JPV7)
        // keyboard layouts, use dedicated typer JS files; otherwise use typer.js.
        $isamharickeyboard = (strpos($keyboardjs, 'Amharic(ETV7)') !== false);
        // Korean V7 layout files currently exist with multiple naming variants.
        // Use the KRV7 standalone typer for any of those variants.
        $iskoreankeyboard = $iskoreanv7layout;
        $isjapanesekeyboard = $isjapanesev7layout;
        if ($isamharickeyboard) {
            // 20241118 Using the Amharic(ETV7) keyboard layout so switch to typer(ETV7).js file.
            $scriptsrc = 'js/typer(ETV7).js?v=' . $assetversion . '&t=' . $typercache;
            echo '<script type="text/javascript" src="' . $scriptsrc . '"></script>';
        } else if ($iskoreankeyboard) {
            // 20260320 Korean(KRV7) standalone typer - complete replacement for typer.js.
            // Add a dedicated cache-bust token so browsers with stale KRV7 script cache refresh immediately.
            $scriptsrc = 'js/typer(KRV7).js?v=' . $assetversion . '&knv7=20260320b&t=' . $typercache;
            echo '<script type="text/javascript" src="' . $scriptsrc . '"></script>';
        } else if ($isjapanesekeyboard) {
            // 20260729 Japanese(JPV7) standalone typer for IME composition-based input.
            $scriptsrc = 'js/typer(JPV7).js?v=' . $assetversion . '&jpv7=20260730c&t=' . $typercache;
            echo '<script type="text/javascript" src="' . $scriptsrc . '"></script>';
        } else {
            $hinditypercache = $ishindiv5layout ? '&hiv5typer=20260423a' : '';
            $scriptsrc = 'js/typer.js?v=' . $assetversion . '&t=' . $typercache . $hinditypercache;
            echo '<script type="text/javascript" src="' . $scriptsrc . '"></script>';
        }
        ?>
<div id="mainDiv" align="left">
<form name='form1' id='form1' method='post' action='<?php echo $insertdir; // phpcs:ignore ?>'> 
<div id="keyboard" style="float: left; text-align:center; margin-left: auto; margin-right: auto;">
<h5>
        <?php // phpcs:ignore

        echo '<div id="infoDiv" align="left">';
        // Old MooTypers without the mode set need this initialized to empty.
        $tempstr = '';
        // Add label containing mode, lesson name, exercise x of x, required precision and WPM above the status bar.
        if ($mtmode === '0') {
            $tempstr = get_string('fmode', 'mootyper') . ' = '
                . get_string('flesson', 'mootyper');
        } else if ($mtmode === '1') {
            $tempstr = get_string('fmode', 'mootyper') . ' = '
                . get_string('isexamtext', 'mootyper');
        } else if ($mtmode === '2') {
            $tempstr = get_string('fmode', 'mootyper') . ' = '
                . get_string('practice', 'mootyper');
        }
        $tempstr = $tempstr . '&nbsp;&nbsp; '
            . get_string('lsnname', 'mootyper') . ' = ' . s($lsnname->lessonname)
            . '&nbsp;'
            . get_string('exercise', 'mootyper', s($exercise->exercisename)) . $count;
        $tempstr = $tempstr . '<br>'
            . get_string('timelimit', 'mootyper') . ' (' . $reqiredtimelimit . ':00)'
            . '&nbsp;'
            . get_string('requiredgoal', 'mootyper') . ' (' . $reqiredgoal . '%)'
            . '&nbsp;'
            . get_string('requiredwpm', 'mootyper') . ' (' . $reqiredwpm . ')';
        $tempstr = $tempstr . '<br>'
            . get_string('continuoustype', 'mootyper') . ' ' . $mootyper->continuoustype . ''
            . '&nbsp;'
            . get_string('countmistypedspaces', 'mootyper') . ' ' . $mootyper->countmistypedspaces . ''
            . '&nbsp;'
            . get_string('countmistakes', 'mootyper') . ' ' . $mootyper->countmistakes . '';
        $tempstr = $tempstr . ' <a href="index.php?id='
            . $course->id . '">'
            . get_string('viewallmootypers', 'mootyper')
            . '</a>';
        echo '<span class="settingsinfo">' . $tempstr . '</span>';

        // Display audio/media content for dictation exercises right after exercise details.
        if (!empty($exercise->dictationdata)) {
            $dictationformat = empty($exercise->dictationdataformat) ? FORMAT_HTML : (int)$exercise->dictationdataformat;
            $dictationcontent = file_rewrite_pluginfile_urls(
                $exercise->dictationdata,
                'pluginfile.php',
                $context->id,
                'mod_mootyper',
                'dictationdata',
                $exercise->id
            );
            echo '<br>';
            $dictationhtml = format_text(
                $dictationcontent,
                $dictationformat,
                ['context' => $context, 'filter' => true, 'para' => false]
            );
            echo $dictationhtml . '<br>';
            echo '<script>
                (function() {
                    var maxRetries = 6;
                    var retryDelayMs = 1200;

                    function addRetry(video) {
                        if (!video || video.dataset.mootyperRetryBound === "1") {
                            return;
                        }
                        video.dataset.mootyperRetryBound = "1";
                        var retries = 0;

                        function refreshSources() {
                            if (retries >= maxRetries) {
                                return;
                            }
                            retries++;

                            var sources = video.querySelectorAll("source[src]");
                            if (sources.length) {
                                sources.forEach(function(source) {
                                    var src = source.getAttribute("src") || "";
                                    var base = src.split("?")[0];
                                    source.setAttribute("src", base + "?mtretry=" + Date.now());
                                });
                            } else {
                                var videosrc = video.getAttribute("src") || "";
                                var videobase = videosrc.split("?")[0];
                                if (videobase) {
                                    video.setAttribute("src", videobase + "?mtretry=" + Date.now());
                                }
                            }

                            video.load();
                        }

                        video.addEventListener("error", function() {
                            setTimeout(refreshSources, retryDelayMs);
                        });

                        video.addEventListener("loadeddata", function() {
                            retries = maxRetries;
                        });
                    }

                    document.querySelectorAll("video").forEach(addRetry);
                })();
            </script>';
            echo '<style>
                #texttoenter.mootyper-dictation .txtBlack:not(.txtGreen):not(.txtRed),
                #texttoenter.mootyper-dictation .txtBlue:not(.txtGreen):not(.txtRed) {
                    color: transparent;
                    text-shadow: none;
                }
                #texttoenter.mootyper-dictation .txtRed {
                    background-color: ' . $color6 . ';
                }
            </style>';
        }

        ?>
</h5>

<div id="reportDiv" align="left">
<input name='rpCourseId' type='hidden' value='<?php // phpcs:ignore
        echo $course->id; ?>'>
<input name='rpCmid' type='hidden' value='<?php // phpcs:ignore
    echo $cm->id; ?>'>
<input name='sesskey' type='hidden' value='<?php // phpcs:ignore
    echo sesskey(); ?>'>
<input name='rpSityperId' type='hidden' value='<?php // phpcs:ignore
        echo $mootyper->id; ?>'>
<input name='rpUser' type='hidden' value='<?php // phpcs:ignore
        echo $USER->id; ?>'>
<input name='rpExercise' type='hidden' value='<?php // phpcs:ignore
        echo $exerciseid; ?>'>
<input name='rpAttId' type='hidden' value=''>
<input name='rpFullHits' type='hidden' value=''>
<input name='rpTimeLimit' type='hidden' value='
        <?php // phpcs:ignore
        if (isset($reqiredtimelimit)) {
            echo $reqiredtimelimit;
        }
        ?>
'>

<input name='rpGoal' type='hidden' value='
        <?php // phpcs:ignore
        if (isset($reqiredgoal)) {
            echo $reqiredgoal;
        }
        ?>
'>

<input name='rpWPM' type='hidden' value='
        <?php // phpcs:ignore
        if (isset($reqiredwpm)) {
            echo $reqiredwpm;
        }
        ?>
'>
    <input name='rpTimeInput' type='hidden'>
    <input name='rpMistakesInput' type='hidden'>
    <input name='rpAccInput' type='hidden'>
    <input name='rpSpeedInput' type='hidden'>
    <input name='rpWpmInput' type='hidden'>
    <input name='rpMistakeDetailsInput' type='hidden'>

        <?php // phpcs:ignore

        // Set the status bar CSS based on direction of language currently in use.
        if ($directionality == 'rtl' && ($CFG->branch > 31)) {
            $stats1 = "'statsRDiv'";
            $stats2 = "'statsLDiv'";
        } else {
            $stats1 = "'statsLDiv'";
            $stats2 = "'statsRDiv'";
        }

        // 20200428 Added round corners to buttons. This one is View all grades.
        if (has_capability('mod/mootyper:viewgrades', context_module::instance($cm->id))) {
            $jlnk4 = $CFG->wwwroot . '/mod/mootyper/gview.php?id=' . $id . '&n=' . $mootyper->id;
            echo '<a href="' . $jlnk4
                . '" class="btn btn-primary btn-sm"  style="border-radius: 8px">'
                . get_string('viewgrades', 'mootyper') . '</a>&nbsp;';
        }
        // This is the Settings button.
        // 20200628 Added check to hide button if the lesson is NOT editable by current user.
        if (
            (has_capability('mod/mootyper:aftersetup', context_module::instance($cm->id)))
            && (lessons::is_editable_by_me($USER->id, $cm->id, $lsnname->id))
        ) {
            $jlnk6 = $CFG->wwwroot . "/mod/mootyper/mod_setup.php?n=" . $mootyper->id . "&e=1";
            echo '<a href="' . $jlnk6
                . '" class="btn btn-primary btn-sm"  style="border-radius: 8px">'
                . get_string('fsettings', 'mootyper') . '</a>&nbsp;';
        }
        // This is the View my grades button. 20230924 Added name to the button.
        if (has_capability('mod/mootyper:viewmygrades', context_module::instance($cm->id))) {
            $jlnk7 = $CFG->wwwroot . "/mod/mootyper/owngrades.php?id=" . $id . "&n=" . $mootyper->id;
            echo '<a href="' . $jlnk7
                . '" class="btn btn-primary btn-sm"  style="border-radius: 8px" name="viewmygrades">'
                . get_string('viewmygrades', 'mootyper') . '</a>';
        }
        // Attempt recovery buttons are shown only in Practice mode.
        $canrecoverall = has_capability('mod/mootyper:viewgrades', context_module::instance($cm->id));
        $showrecovermine = ($mtmode === '2');
        $showrecoverall = ($mtmode === '2') && $canrecoverall;

        if ($showrecovermine) {
            $recovermine = new moodle_url('/mod/mootyper/attempt_recovery.php', [
                'id' => $cm->id,
                'scope' => 'mine',
                'sesskey' => sesskey(),
            ]);
            echo '&nbsp;<a href="' . $recovermine . '" class="btn btn-secondary btn-sm" style="border-radius: 8px">'
                . get_string('attemptrecovermine', 'mootyper') . '</a>';
        }

        if ($showrecoverall) {
            $recoverall = new moodle_url('/mod/mootyper/attempt_recovery.php', [
                'id' => $cm->id,
                'scope' => 'all',
                'sesskey' => sesskey(),
            ]);
            echo '&nbsp;<a href="' . $recoverall . '" class="btn btn-secondary btn-sm" style="border-radius: 8px">'
                . get_string('attemptrecoverall', 'mootyper') . '</a>';
        }
        // Next button is Continue. Hidden until exercise is complete.
        // It is followed by the Status bar and Mistake details.
        ?>
        <input class="btn btn-primary btn-sm" 
            style="border-radius: 8px; visibility: hidden;"
            id="btnContinue"
            name='btnContinue'
            onclick="return (typeof window.mootyperContinueClickHandler === 'function')
                ? window.mootyperContinueClickHandler(window.event || null) : true;"
            type="button"
            value=<?php // phpcs:ignore
            echo "'" . get_string('fcontinue', 'mootyper') . "'";?>>

    <div id='wrapStats'>
                    <div id=<?php echo $stats1; // phpcs:ignore ?> style='text-align: center; float: left; width:15%;'>
                        <div id="timerText" class="statsText">
                            <?php echo get_string('rtime', 'mootyper'); // phpcs:ignore ?></div>
                        <div id='timer'><span id="jsTime2">00:00</span></div>
                    </div>

                    <div id='statsMDiv' style='text-align: center; float: left; width:15%;'>
                        <div id='progressText' class="statsText">
                            <?php echo get_string('rprogress', 'mootyper'); // phpcs:ignore ?></div>
                        <div id='progressValue'><span id="jsProgress2">0/0</span></div>
                    </div>

                    <div id='statsMDiv' style='text-align: center; float: left; width:15%;'>
                        <div id='mistakesText' class="statsText">
                            <?php echo get_string('rmistakes', 'mootyper'); // phpcs:ignore ?></div>
                        <div id='mistakesValue'><span id="jsMistakes2">0</span></div>
                    </div>

                    <div id='statsMDiv' style='text-align: center; float: left; width:15%;'>
                        <div id='precisionText' class="statsText">
                            <?php echo get_string('rprecision', 'mootyper'); // phpcs:ignore ?></div>
                        <div id='precisionValue'><span id="jsAcc2">0</span><span> %</span></div>
                    </div>

                    <div id='statsMDiv' style='text-align: center; float: left; width:20%;'>
                        <div id='speedText' class="statsText">
                            <?php echo get_string('rhitspermin', 'mootyper'); // phpcs:ignore ?></div>
                        <div id='speedValue'><span id="jsSpeed2">0</span></div>
                    </div>

                    <div id=<?php echo $stats2; // phpcs:ignore ?> style='text-align: center; float: left; width:20%;'>
                        <div id='wpmText' class="statsText">
                            <?php echo get_string('wpm', 'mootyper'); // phpcs:ignore ?></div>
                        <div id='wpmValue'><span id="jsWpm2">0 | 0</span></div>
                    </div>
    </div>
</div>

<!-- Keep mistake details out of the floated typing panel's width calculation. -->
<div style="clear: both; contain: inline-size; overflow-wrap: anywhere; text-align: start;">
    <strong><?php echo get_string('mistakedetails', 'mootyper'); // phpcs:ignore ?></strong><span id="jsDetailMistake"></span>
</div>

<textarea name="tb1" wrap="off" id="tb1" class="tb1" onfocus="return focusSet(event)"  
    onpaste="return false" onselectstart="return false"
    onCopy="return false" onCut="return false" 
    onDrag="return false" onDrop="return false" autocomplete="off">
        <?php // phpcs:ignore moodle.Commenting.MissingDocblock.File
        echo get_string('chere', 'mootyper') . '...';
        ?>
</textarea>
        <?php // phpcs:ignore moodle.Commenting.MissingDocblock.File
        // JPV7 display helper: show furigana as ruby annotations above typing text.
        // Typing/scoring still uses base text only (rt/rp removed during normalization below).
        if (
            empty($exercise->dictationdata) && !empty($isjapanesekeyboard)
            && preg_match('/<\s*ruby\b|&lt;\s*ruby\b/i', $texttoenter)
        ) {
            $rubydisplay = str_replace('\\n', "\n", $texttoenter);
            $rubydisplay = html_entity_decode($rubydisplay, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $rubydisplay = str_replace(['<br>', '<br/>', '<br />'], "\n", $rubydisplay);
            $rubydisplay = str_ireplace(['</p>', '<p>', '<p/>'], ["\n", '', ''], $rubydisplay);
            $rubydisplay = strip_tags($rubydisplay, '<ruby><rt><rp><rb>');
            $rubydisplay = preg_replace('/<(ruby|rt|rp|rb)\b[^>]*>/iu', '<$1>', $rubydisplay);
            $rubydisplay = str_replace("\xc2\xa0", ' ', $rubydisplay);
            $rubydisplay = preg_replace('/\R/u', '<br>', $rubydisplay);
            if (trim(strip_tags($rubydisplay)) !== '') {
                echo '<div style="float: left; width: 100%;" id="texttoenterhint">' . $rubydisplay . '</div>';
            }
        }
        if (empty($exercise->dictationdata) && !empty($isjapanesekeyboard)) {
            echo '<div style="float: left; width: 100%;" id="expectedcharhint">Expected now: </div>';
        }
        $dictationclass = !empty($exercise->dictationdata) ? 'mootyper-dictation' : '';
        echo '<div style="float: left; padding-bottom: 10px;" id="texttoenter" class="' . $dictationclass . '"></div><br />';

        if ($mootyper->showkeyboard) {
            $displaynone = false;
        } else {
            $displaynone = true;
        }
        // 20200418 Moved function to ..classes/local/keyboards.php.
        $keyboard = keyboards::get_instance_layout_file($mootyper->layout);
        include($keyboard);
        ?>
</div>

</form>

</div>
        <?php // phpcs:ignore
        // Strip HTML tags and keep literal typing characters like < and > intact.
        $cleantext = str_replace(
            ['<p>', '</p>', '<br>', '<br/>', '<br />', '&nbsp;'],
            ['', '', "\n", "\n", "\n", ' '],
            $texttoenter
        );
        // Stored text uses JS-style escapes (\n, \\, ...) that json_encode would otherwise output literally.
        // phpcs:disable moodle.Commenting.FileExpectedTags.CopyrightTagMissing, moodle.Commenting.FileExpectedTags.LicenseTagMissing
        $cleantext = preg_replace_callback(
            '/\\\\(\\\\|n|r|"|\')/',
            function ($m) {
                $map = ['\\' => '\\', 'n' => "\n", 'r' => "\r", '"' => '"', "'" => "'"];
                return $map[$m[1]];
            },
            $cleantext
        );
        // phpcs:enable
        $cleantext = str_replace(["\r\n", "\n\r", "\r"], "\n", $cleantext);
        // Decode entities first so escaped ruby markup is normalized correctly.
        $cleantext = html_entity_decode($cleantext, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $cleantext = str_replace("\xc2\xa0", ' ', $cleantext);
        $typingclean = $cleantext;
        $displayclean = $cleantext;

        // For JPV7 ruby content, type furigana (rt) but display base text in the typing area.
        if (!empty($isjapanesekeyboard) && preg_match('/<\s*ruby\b/i', $cleantext)) {
            $rubytokens = [];
            $tokenindex = 0;
            // phpcs:disable moodle.Commenting.FileExpectedTags.CopyrightTagMissing, moodle.Commenting.FileExpectedTags.LicenseTagMissing
            $templated = preg_replace_callback(
                '/<ruby\b[^>]*>.*?<\/ruby>/isu',
                function ($matches) use (&$rubytokens, &$tokenindex) {
                    $ruby = $matches[0];
                    $rt = '';
                    if (preg_match('/<rt\b[^>]*>(.*?)<\/rt>/isu', $ruby, $rtmatch)) {
                        $rt = strip_tags($rtmatch[1]);
                    }

                    $base = preg_replace('/<rt\b[^>]*>.*?<\/rt>/isu', '', $ruby);
                    $base = preg_replace('/<rp\b[^>]*>.*?<\/rp>/isu', '', $base);
                    $base = strip_tags($base);

                    if ($rt === '') {
                        $rt = $base;
                    }
                    if ($base === '') {
                        $base = $rt;
                    }

                    $token = '__MT_RUBY_' . $tokenindex . '__';
                    $tokenindex++;
                    $rubytokens[$token] = ['typing' => $rt, 'display' => $base];
                    return $token;
                },
                $cleantext
            );
            // phpcs:enable

            $typingclean = $templated;
            $displayclean = $templated;

            foreach ($rubytokens as $token => $pair) {
                $typingpart = $pair['typing'];
                $displaypart = $pair['display'];
                $typinglen = core_text::strlen($typingpart);
                $displaylen = core_text::strlen($displaypart);

                if ($typinglen > $displaylen) {
                    // Internal JS marker used to create hidden display slots that keep
                    // scoring-length alignment for multi-keystroke ruby readings.
                    $displaypart .= str_repeat(core_text::code2utf8(0xE000), $typinglen - $displaylen);
                } else if ($typinglen < $displaylen) {
                    $displaypart = core_text::substr($displaypart, 0, $typinglen);
                }

                $typingclean = str_replace($token, $typingpart, $typingclean);
                $displayclean = str_replace($token, $displaypart, $displayclean);
            }
        }

        // Strip any remaining ruby wrappers/annotation tags in both paths.
        $typingclean = preg_replace('/<rt\b[^>]*>.*?<\/rt>/isu', '', $typingclean);
        $typingclean = preg_replace('/<rp\b[^>]*>.*?<\/rp>/isu', '', $typingclean);
        $typingclean = preg_replace('/<\/?ruby\b[^>]*>/iu', '', $typingclean);
        $displayclean = preg_replace('/<rt\b[^>]*>.*?<\/rt>/isu', '', $displayclean);
        $displayclean = preg_replace('/<rp\b[^>]*>.*?<\/rp>/isu', '', $displayclean);
        $displayclean = preg_replace('/<\/?ruby\b[^>]*>/iu', '', $displayclean);

        // Only strip tags when the exercise content appears to contain editor HTML wrappers.
        // This preserves plain-text sequences like <> that students are expected to type.
        if (preg_match('/<\/?\s*(p|div|span|br|h[1-6]|ul|ol|li|ruby|rt|rp|rb)\b/i', $typingclean)) {
            $typingclean = strip_tags($typingclean);
        }
        if (preg_match('/<\/?\s*(p|div|span|br|h[1-6]|ul|ol|li|ruby|rt|rp|rb)\b/i', $displayclean)) {
            $displayclean = strip_tags($displayclean);
        }

        $jsonflags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE;
        $texttoinit = json_encode($typingclean, $jsonflags);
        $displaytoinit = json_encode($displayclean, $jsonflags);
        $siteurl = json_encode($CFG->wwwroot, $jsonflags);

        // 20200418 Moved function to ..classes/local/results.php.
        $record = results::get_last_check($mootyper->id);
        if (is_null($record)) {
              echo '<script type="text/javascript">inittexttoenter(' . $texttoinit . ', 0, 0, 0, 0, 0, '
                  . $siteurl . ', ' . (int)$mootyper->showkeyboard
                  . ', ' . (int)$mootyper->continuoustype
                  . ', ' . (int)$mootyper->countmistypedspaces
                  . ', ' . (int)$mootyper->countmistakes
                  . ', ' . $displaytoinit . ');</script>';
        } else {
              echo '<script type="text/javascript">inittexttoenter(' . $texttoinit
                 . ', 1, ' . (int)$record->mistakes
                 . ', ' . (int)$record->hits
                 . ', ' . (int)$record->timetaken
                 . ', ' . (int)$record->attemptid
                  . ', ' . $siteurl
                  . ', ' . (int)$mootyper->showkeyboard
                  . ', ' . (int)$mootyper->continuoustype
                  . ', ' . (int)$mootyper->countmistypedspaces
                  . ', ' . (int)$mootyper->countmistakes
                  . ', ' . $displaytoinit . ');</script>';
        }
    } else {
        echo get_string('endlesson', 'mootyper');
        echo '<span class="reportlink"><a href="index.php?id='
            . $course->id . '">'
            . get_string('viewallmootypers', 'mootyper')
            . '</a></span>';
        echo "<br />";
        if (has_capability('mod/mootyper:viewgrades', context_module::instance($cm->id))) {
            $jlnk4 = $CFG->wwwroot
                     . '/mod/mootyper/gview.php?id=' . $id
                     . '&n=' . $mootyper->id;
            echo '<a href="' . $jlnk4 . '">'
                          . get_string('viewgrades', 'mootyper')
                          . '</a><br /><br />';
        }
        if (has_capability('mod/mootyper:viewmygrades', context_module::instance($cm->id))) {
            $jlnk7 = $CFG->wwwroot
                     . "/mod/mootyper/owngrades.php?id=" . $id
                     . "&n=" . $mootyper->id;
            echo '<a href="' . $jlnk7 . '">'
                          . get_string('viewmygrades', 'mootyper')
                          . '</a><br /><br />';
        }
    }
} else {
    if (has_capability('mod/mootyper:setup', context_module::instance($cm->id))) {
        $valnk = $CFG->wwwroot . "/mod/mootyper/mod_setup.php?n=" . $mootyper->id;
        echo '<a href="' . $valnk . '">'
                      . get_string('fsetup', 'mootyper')
                      . '</a>';
    } else {
        echo get_string('notreadyyet', 'mootyper');
    }
}

// Trigger module viewed event.
$params = [
    'objectid' => $mootyper->id,
    'context' => $context,
];
$event = course_module_viewed::create($params);
$event->add_record_snapshot('course', $course);
$event->add_record_snapshot('mootyper', $mootyper);
$event->trigger();

echo $mootyperoutput->footer();
