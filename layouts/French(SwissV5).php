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
 * Swiss French ISO QWERTZ keyboard layout.
 *
 * @package    mod_mootyper
 * @copyright  2026 onwards AL Rachels (drachels@drachels.com)
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(dirname(__DIR__, 3) . '/config.php');
require_login($course, true, $cm);
// phpcs:disable moodle.Commenting.MissingDocblock.File

$swissfrenchrows = [
    [
        ['section', '§', '°'], ['1', '1', '+', '¦'], ['2', '2', '"', '@'],
        ['3', '3', '*', '#'], ['4', '4', 'ç'], ['5', '5', '%'],
        ['6', '6', '&', '¬'], ['7', '7', '/', '|'], ['8', '8', '(', '¢'],
        ['9', '9', ')'], ['0', '0', '='], ['apostrophe', "'", '?', '´'],
        // phpcs:ignore moodle.Strings.ForbiddenStrings.Found
        ['pow', '^', '`', '~'], ['backspace', 'Backspace', '', '', 95],
    ],
    [
        ['tab', 'Tab', '', '', 60], ['q', 'Q'], ['w', 'W'], ['e', 'E', '', '€'],
        ['r', 'R'], ['t', 'T'], ['z', 'Z'], ['u', 'U'], ['i', 'I'],
        ['o', 'O'], ['p', 'P'], ['è', 'è', 'ü', '['], ['umlaut', '¨', '!', ']'],
    ],
    [
        ['caps', 'Caps Lock', '', '', 80], ['a', 'A', '', '', 0, 4], ['s', 'S', '', '', 0, 3],
        ['d', 'D', '', '', 0, 2], ['f', 'F', '', '', 0, 1], ['g', 'G'], ['h', 'H'],
        ['j', 'J', '', '', 0, 1], ['k', 'K', '', '', 0, 2], ['l', 'L', '', '', 0, 3],
        ['é', 'é', 'ö', '', 0, 4], ['à', 'à', 'ä', '{'], ['dollar', '$', '£', '}'],
    ],
    [
        ['shiftl', 'Shift', '', '', 70], ['iso', '<', '>', '\\'],
        ['y', 'Y'], ['x', 'X'], ['c', 'C'], ['v', 'V'], ['b', 'B'], ['n', 'N'], ['m', 'M'],
        ['comma', ',', ';'], ['period', '.', ':'], ['minus', '-', '_'], ['shiftr', 'Shift', '', '', 105],
    ],
    [
        ['ctrll', 'Ctrl', '', '', 60], ['fnl', 'Fn', '', '', 50], ['alt', 'Alt', '', '', 50],
        ['space', 'Space', '', '', 240], ['altgr', 'Alt Gr', '', '', 55],
        ['fnr', 'Fn', '', '', 50], ['ctrlr', 'Ctrl', '', '', 60],
    ],
];
?>
<div id="innerKeyboard" style="margin: 0 auto; display: <?= empty($displaynone) ? 'inline-block' : 'none' ?>;">
    <div id="keyboard" class="keyboardback">French(SwissV5) Keyboard Layout<br>
        <section>
            <?php foreach ($swissfrenchrows as $rowindex => $row) { ?>
                <?php if ($rowindex === 1) { ?>
                    <div class="mtrow" style="float: right; margin-right: 5px;">
                        <div id="jkeyenter" class="normal" style="width: 50px; height: 85px;">Enter</div>
                    </div>
                <?php } ?>
                <div class="mtrow" style="float: left; margin-left: 5px; font-size: 15px; line-height: 15px;">
                    <?php foreach ($row as $definition) {
                        [$id, $base, $shift, $altgr, $width, $finger] = array_pad($definition, 6, null);
                        ?>
                        <div id="jkey<?= s($id) ?>" class="<?= $finger ? 'finger' . $finger : 'normal' ?>"
                             style="text-align: left;<?= $width ? ' width: ' . $width . 'px;' : '' ?>">
                            <?php if ($shift !== null && $shift !== '') { ?>
                                <?= s($shift) ?><br>
                            <?php } ?>
                            <?= s($base) ?>
                            <?php if (!empty($altgr)) { ?>
                                <span style="color: blue;"><?= s($altgr) ?></span>
                            <?php } ?>
                        </div>
                    <?php } ?>
                </div>
            <?php } ?>
        </section>
    </div>
</div>
