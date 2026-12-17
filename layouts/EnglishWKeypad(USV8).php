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
 * English US ANSI QWERTY keyboard layout with a numeric keypad.
 *
 * @package    mod_mootyper
 * @copyright  2026 onwards AL Rachels (drachels@drachels.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(dirname(__DIR__, 3) . '/config.php');
require_login($course, true, $cm);
// phpcs:disable moodle.Commenting.MissingDocblock.File

// Each key is [id, unshifted, shifted, unused, width, home-row finger].
// Each row lists the main keys, then the keypad keys to their right.
$usenglishpadrows = [
    [
        [
            // phpcs:ignore moodle.Strings.ForbiddenStrings.Found
            ['backquote', '`', '~'], ['1', '1', '!'], ['2', '2', '@'], ['3', '3', '#'],
            ['4', '4', '$'], ['5', '5', '%'], ['6', '6', '^'], ['7', '7', '&'],
            ['8', '8', '*'], ['9', '9', '('], ['0', '0', ')'], ['minus', '-', '_'],
            ['equals', '=', '+'], ['backspace', 'Backspace', '', '', 95],
        ],
        [['numlockp', 'Lock', 'Num'], ['slashp', '/'], ['asteriskp', '*'], ['minusp', '-']],
    ],
    [
        [
            ['tab', 'Tab', '', '', 60], ['q', 'Q'], ['w', 'W'], ['e', 'E'], ['r', 'R'],
            ['t', 'T'], ['y', 'Y'], ['u', 'U'], ['i', 'I'], ['o', 'O'], ['p', 'P'],
            ['bracketl', '[', '{'], ['bracketr', ']', '}'], ['backslash', '\\', '|', '', 75],
        ],
        [['7p', '7'], ['8p', '8'], ['9p', '9']],
    ],
    [
        [
            ['caps', 'Caps Lock', '', '', 80], ['a', 'A', '', '', 0, 4], ['s', 'S', '', '', 0, 3],
            ['d', 'D', '', '', 0, 2], ['f', 'F', '', '', 0, 1], ['g', 'G'], ['h', 'H'],
            ['j', 'J', '', '', 0, 1], ['k', 'K', '', '', 0, 2], ['l', 'L', '', '', 0, 3],
            ['semicolon', ';', ':', '', 0, 4], ['apostrophe', "'", '"'], ['enter', 'Enter', '', '', 95],
        ],
        [['4p', '4', '', '', 0, 1], ['5p', '5', '', '', 0, 2], ['6p', '6', '', '', 0, 3]],
    ],
    [
        [
            ['shiftl', 'Shift', '', '', 100], ['z', 'Z'], ['x', 'X'], ['c', 'C'], ['v', 'V'],
            ['b', 'B'], ['n', 'N'], ['m', 'M'], ['comma', ',', '<'], ['period', '.', '>'],
            ['slash', '/', '?'], ['shiftr', 'Shift', '', '', 115],
        ],
        [['1p', '1'], ['2p', '2'], ['3p', '3']],
    ],
    [
        [
            ['ctrll', 'Ctrl', '', '', 60], ['fnl', 'Fn', '', '', 50], ['altl', 'Alt', '', '', 50],
            ['space', 'Space', '', '', 295], ['altr', 'Alt', '', '', 50],
            ['fnr', 'Fn', '', '', 50], ['ctrlr', 'Ctrl', '', '', 60],
        ],
        [['0p', '0', '', '', 80], ['periodp', '.']],
    ],
];

// Tall keypad keys [id, label, top margin, class] float right beside the two rows they span.
$usenglishtallkeys = [
    0 => ['plusp', '+', 0, 'finger4'],
    2 => ['enterp', 'Enter', 5, 'normal'],
];
?>
<div id="innerKeyboard" style="margin: 0 auto; display: <?= empty($displaynone) ? 'inline-block' : 'none' ?>;">
    <div id="keyboard" class="keyboardpadback">EnglishWKeypad(USV8) Keyboard Layout<br>
        <section>
            <?php foreach ($usenglishpadrows as $rowindex => [$mainkeys, $padkeys]) { ?>
                <div class="mtrow" style="float: left; margin-left: 5px; font-size: 15px; line-height: 15px;">
                    <?php foreach (array_merge($mainkeys, [null], $padkeys) as $definition) {
                        if ($definition === null) { ?>
                            <div class="normalblank"></div>
                            <?php continue;
                        }
                        [$id, $base, $shift, , $width, $finger] = array_pad($definition, 6, null);
                        ?>
                        <div id="jkey<?= s($id) ?>" class="<?= $finger ? 'finger' . $finger : 'normal' ?>"
                             style="text-align: left;<?= $width ? ' width: ' . $width . 'px;' : '' ?>">
                            <?php if ($shift !== null && $shift !== '') { ?>
                                <?= s($shift) ?><br>
                            <?php } ?>
                            <?= s($base) ?>
                        </div>
                    <?php } ?>
                </div>
                <?php if (isset($usenglishtallkeys[$rowindex])) {
                    [$id, $label, $margintop, $class] = $usenglishtallkeys[$rowindex];
                    ?>
                    <div id="jkey<?= s($id) ?>" class="<?= $class ?>"
                         style="width: 41px; height: 85px; margin-top: <?= $margintop ?>px; margin-right: 5px; float: right;
                                font-size: 11px; text-align: left;"><?= s($label) ?></div>
                <?php } ?>
            <?php } ?>
        </section>
    </div>
</div>
