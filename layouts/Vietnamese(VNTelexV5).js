/**
 * @fileOverview Vietnamese(VNTelexV5.0) keyboard driver.
 * @author <a href="mailto:drachels@drachels.com">AL Rachels</a>
 * @version 5.0
 * @since 20241026
 */
/* exported handleLayoutComposition, keyResult, lastCompositionCommit, lastCompositionCommitMs, mistakes, mistakestring */
/* global $, compositionStartPos, continuousType, countMistakes, countMistypedSpaces, currentChar:writable,
    currentPos:writable, doStart, doTheEnd, ended, fullText, keyPressed, keyResult:writable,
    lastCompositionCommit:writable, lastCompositionCommitMs:writable, mistakeCounted:writable, mistakes:writable,
    mistakestring:writable, moveCursor, nextVisiblePos, showKeyboard, started */

/**
 * Check for combined character.
 * @param {string} chr The combined character.
 * @returns {boolean} Whether the character needs a Telex sequence.
 */
function isCombined(chr) {
    return /[ăâđêôơưáàảãạắằẳẵặấầẩẫậéèẻẽẹếềểễệíìỉĩịóòỏõọốồổỗộớờởỡợúùủũụứừửữựýỳỷỹỵ]/i.test(chr);
}

var telexProgress = 0;
var telexUppercase = false;
var telexComposing = false;
var telexSkipKeyup = false;

/**
 * Return Telex key sequence for a Vietnamese target character.
 * @param {string} chr The target character.
 * @returns {string} Telex sequence.
 */
function telexSequenceForChar(chr) {
    var c = (chr || "").toLowerCase();
    switch (c) {
        case 'á': return 'as';
        case 'à': return 'af';
        case 'ả': return 'ar';
        case 'ã': return 'ax';
        case 'ạ': return 'aj';
        case 'ă': return 'aw';
        case 'ắ': return 'aws';
        case 'ằ': return 'awf';
        case 'ẳ': return 'awr';
        case 'ẵ': return 'awx';
        case 'ặ': return 'awj';
        case 'â': return 'aa';
        case 'ấ': return 'aas';
        case 'ầ': return 'aaf';
        case 'ẩ': return 'aar';
        case 'ẫ': return 'aax';
        case 'ậ': return 'aaj';

        case 'é': return 'es';
        case 'è': return 'ef';
        case 'ẻ': return 'er';
        case 'ẽ': return 'ex';
        case 'ẹ': return 'ej';
        case 'ê': return 'ee';
        case 'ế': return 'ees';
        case 'ề': return 'eef';
        case 'ể': return 'eer';
        case 'ễ': return 'eex';
        case 'ệ': return 'eej';

        case 'í': return 'is';
        case 'ì': return 'if';
        case 'ỉ': return 'ir';
        case 'ĩ': return 'ix';
        case 'ị': return 'ij';

        case 'ó': return 'os';
        case 'ò': return 'of';
        case 'ỏ': return 'or';
        case 'õ': return 'ox';
        case 'ọ': return 'oj';
        case 'ô': return 'oo';
        case 'ố': return 'oos';
        case 'ồ': return 'oof';
        case 'ổ': return 'oor';
        case 'ỗ': return 'oox';
        case 'ộ': return 'ooj';
        case 'ơ': return 'ow';
        case 'ớ': return 'ows';
        case 'ờ': return 'owf';
        case 'ở': return 'owr';
        case 'ỡ': return 'owx';
        case 'ợ': return 'owj';

        case 'ú': return 'us';
        case 'ù': return 'uf';
        case 'ủ': return 'ur';
        case 'ũ': return 'ux';
        case 'ụ': return 'uj';
        case 'ư': return 'uw';
        case 'ứ': return 'uws';
        case 'ừ': return 'uwf';
        case 'ử': return 'uwr';
        case 'ữ': return 'uwx';
        case 'ự': return 'uwj';

        case 'ý': return 'ys';
        case 'ỳ': return 'yf';
        case 'ỷ': return 'yr';
        case 'ỹ': return 'yx';
        case 'ỵ': return 'yj';

        case 'đ': return 'dd';
        default: return c;
    }
}

/**
 * Normalize Vietnamese combined letters to their physical Telex base key.
 * @param {string} chr The current character.
 * @returns {string} Base key character.
 */
function normalizeVietnameseBaseChar(chr) {
    if (!chr || typeof chr !== 'string') {
        return chr;
    }
    var c = chr.toLowerCase();
    if (/[ăâáàảãạắằẳẵặấầẩẫậ]/.test(c)) {
        return 'a';
    }
    if (/[đ]/.test(c)) {
        return 'd';
    }
    if (/[êéèẻẽẹếềểễệ]/.test(c)) {
        return 'e';
    }
    if (/[íìỉĩị]/.test(c)) {
        return 'i';
    }
    if (/[ôơóòỏõọốồổỗộớờởỡợ]/.test(c)) {
        return 'o';
    }
    if (/[ưúùủũụứừửữự]/.test(c)) {
        return 'u';
    }
    if (/[ýỳỷỹỵ]/.test(c)) {
        return 'y';
    }
    return c;
}

/**
 * Score a combined letter (or a matching span committed by an IME).
 * @param {boolean} correct Whether the input matched.
 * @param {number} length Number of exercise positions to advance.
 * @returns {boolean} Whether the cursor advanced.
 */
function scoreTelexInput(correct, length) {
    telexProgress = 0;
    var input = $('#tb1');
    if (!correct) {
        if (countMistakes || !mistakeCounted) {
            mistakes++;
            mistakestring += currentChar;
            mistakeCounted = true;
        }
        $('#crka' + currentPos).removeClass('txtBlack txtGreen').addClass('txtRed');
        if (!continuousType) {
            input.val(fullText.substring(0, currentPos));
            return false;
        }
    }

    if (showKeyboard) {
        new keyboardElement(currentChar).turnOff();
    }
    keyResult = correct;
    var nextPos = nextVisiblePos(currentPos + length);
    moveCursor(nextPos);
    currentPos = nextPos;
    currentChar = fullText[currentPos];
    // Replace raw Telex keys with the accepted text so the next IME commit starts at the right position.
    var prefix = fullText.substring(0, currentPos);
    if (input.val() !== prefix) {
        input.val(prefix);
    }
    if (currentPos >= fullText.length) {
        doTheEnd();
        return true;
    }
    if (showKeyboard) {
        new keyboardElement(currentChar).turnOn();
    }
    if (!isCombined(currentChar)) {
        $('#form1').off('keyup', '#tb1', keyupFirst).off('keyup', '#tb1', keyupCombined)
            .off('keypress', '#tb1', keyPressed).on('keypress', '#tb1', keyPressed);
    }
    return true;
}

/**
 * Allow the next physical keystroke after a composition commit.
 */
function resetTelexKeyup() {
    telexSkipKeyup = false;
}

/**
 * Score committed IME output instead of its intermediate key events.
 * @param {CompositionEvent} event Composition event from the typing engine.
 * @returns {boolean} Whether this layout handled the event.
 */
function handleLayoutComposition(event) {
    if (event.type === 'compositionstart') {
        telexComposing = true;
        telexProgress = 0;
        return false;
    }
    telexComposing = false;
    // The keyup ending the composition is not another Telex keystroke.
    telexSkipKeyup = true;
    $('#tb1').off('keydown', resetTelexKeyup).one('keydown', resetTelexKeyup);
    if (!isCombined(currentChar)) {
        return false;
    }
    // Composition can advance from a plain letter without emitting the keyup that normally switches handlers.
    $('#form1').off('keyup', '#tb1', keyupFirst).off('keyup', '#tb1', keyupCombined)
        .on('keyup', '#tb1', keyupCombined);
    var committed = event.data.normalize('NFC');
    var accepted = fullText.substring(compositionStartPos, currentPos);
    if (committed.startsWith(accepted)) {
        committed = committed.substring(accepted.length);
    }
    if (committed) {
        var correct = fullText.startsWith(committed, currentPos);
        scoreTelexInput(correct, correct ? committed.length : 1);
        lastCompositionCommit = event.data;
        lastCompositionCommitMs = Date.now();
    }
    return true;
}

/**
 * Process a raw Telex keystroke or an IME character delivered without composition events.
 * @param {Event} event Keyup event.
 * @returns {boolean} Whether to allow the event.
 */
function keyupCombined(event) {
    if (ended || telexComposing || event.originalEvent?.isComposing) {
        return true;
    }
    if (telexSkipKeyup) {
        resetTelexKeyup();
        return true;
    }
    if (event.ctrlKey || event.metaKey || (event.altKey && !event.originalEvent?.getModifierState?.('AltGraph'))) {
        return true;
    }
    var rawKey = event.key === 'Enter' ? '\n' : event.key;
    if (!started) {
        if ((!rawKey || rawKey.length !== 1) && !$('#tb1').val()) {
            return true;
        }
        doStart();
    }
    var tail = $('#tb1').val().substring(currentPos).normalize('NFC');
    if (rawKey === currentChar || tail === currentChar) {
        return scoreTelexInput(true, 1);
    }
    if (!rawKey || rawKey.length !== 1) {
        if (rawKey === 'Backspace' && telexProgress > 0) {
            telexProgress--;
        }
        return true;
    }
    var expected = telexSequenceForChar(currentChar);
    if (rawKey.toLowerCase() === expected.charAt(telexProgress)) {
        if (telexProgress === 0) {
            telexUppercase = rawKey === rawKey.toUpperCase();
        }
        telexProgress++;
        if (telexProgress < expected.length) {
            return true;
        }
        return scoreTelexInput(telexUppercase === (currentChar === currentChar.toUpperCase()), 1);
    }
    if (rawKey === ' ' && !countMistypedSpaces) {
        $('#tb1').val($('#tb1').val().replace(/ $/, ''));
        return true;
    }
    return scoreTelexInput(false, 1);
}

/**
 * Process keyupFirst.
 * @returns {boolean} Whether to allow the event.
 */
function keyupFirst() {
    $('#form1').off('keyup', '#tb1', keyupFirst).on('keyup', '#tb1', keyupCombined);
    return true;
}

/**
 * Check for character typed so flags can be set.
 * @param {string} ltr The current letter.
 */
function keyboardElement(ltr) {
    this.chr = ltr.toLowerCase();
    this.shiftleft = false;
    this.shiftright = false;
    this.alt = false;
    this.requiresExactCharacter = true;
    var key = isCombined(ltr) && ltr === ltr.toUpperCase() ? normalizeVietnameseBaseChar(ltr).toUpperCase() : ltr;
    if (/[QWERTASDFGZXCVB~!@#$%]/.test(key)) {
        this.shiftright = true;
    } else if (/[YUIOPHJKLNM^&*()_+{}|:"<>?]/.test(key)) {
        this.shiftleft = true;
    }
    this.turnOn = function() {
        if (isLetter(this.chr)) {
            document.getElementById(getKeyID(this.chr)).className = "next" + thenFinger(this.chr.toLowerCase());
        } else if (this.chr === ' ') {
            document.getElementById(getKeyID(this.chr)).className = "nextSpace";
        } else {
            document.getElementById(getKeyID(this.chr)).className = "next" + thenFinger(this.chr.toLowerCase());
        }
        if (this.chr === '\n' || this.chr === '\r\n' || this.chr === '\n\r' || this.chr === '\r') {
            document.getElementById('jkeyenter').className = "next4";
        }
        if (this.shiftleft) {
            document.getElementById('jkeyshiftl').className = "next4";
        }
        if (this.shiftright) {
            document.getElementById('jkeyshiftr').className = "next4";
        }
        if (this.alt) {
            document.getElementById('jkeyaltgr').className = "nextSpace";
        }
    };
    this.turnOff = function() {
        if (isLetter(this.chr)) {
            // Phpcs:ignore
            if (normalizeVietnameseBaseChar(this.chr).match(/[asdfjkl;]/i)) {
                document.getElementById(getKeyID(this.chr)).className = "finger" + thenFinger(this.chr.toLowerCase());
            } else {
                document.getElementById(getKeyID(this.chr)).className = "normal";
            }
        } else {
            document.getElementById(getKeyID(this.chr)).className = "normal";
        }
        if (this.chr === '\n' || this.chr === '\r\n' || this.chr === '\n\r' || this.chr === '\r') {
            document.getElementById('jkeyenter').className = "normal";
        }
        if (this.shiftleft) {
            document.getElementById('jkeyshiftl').className = "normal";
        }
        if (this.shiftright) {
            document.getElementById('jkeyshiftr').className = "normal";
        }
        if (this.alt) {
            document.getElementById('jkeyaltgr').className = "normal";
        }
    };
}

/**
 * Set color flag based on current character.
 * @param {string} tCrka The current character.
 * @returns {number}.
 */
function thenFinger(tCrka) {
    tCrka = normalizeVietnameseBaseChar(tCrka);
    if (tCrka === ' ') {
        return 5; // Highlight the spacebar.
        // phpcs:ignore
    } else if (tCrka.match(/[`~1!'"qa;:0)zp\[{/?\-_\]}₫=+\\|]/i)) {
        return 4; // Highlight the correct key above in red.
        // phpcs:ignore
    } else if (tCrka.match(/[2@slwx.>oq9(]/i)) {
        return 3; // Highlight the correct key above in green.
        // phpcs:ignore
    } else if (tCrka.match(/[3#,<edik8*c]/i)) {
        return 2; // Highlight the correct key above in yellow.
        // phpcs:ignore
    } else if (tCrka.match(/[4$vrjnuk5%y6^fb7&tghm]/i)) {
        return 1; // Highlight the correct key above in blue.
    } else {
        return 6; // Do not change any highlight.
    }
}

/**
 * Get ID of key to highlight based on current character.
 * @param {string} tCrka The current character.
 * @returns {string}.
 */
function getKeyID(tCrka) {
    tCrka = normalizeVietnameseBaseChar(tCrka);
    if (tCrka === ' ') {
        return "jkeyspace";
    } else if (tCrka === ',') {
        return "jkeycomma";
    } else if (tCrka === '\n') {
        return "jkeyenter";
    } else if (tCrka === '.') {
        return "jkeyperiod";
    } else if (tCrka === '-' || tCrka === '_') {
        return "jkeyminus";
    } else if (tCrka === '`') {
        return "jkeybackquote";
    } else if (tCrka === '!') {
        return "jkey1";
    } else if (tCrka === '@') {
        return "jkey2";
    } else if (tCrka === '#') {
        return "jkey3";
    } else if (tCrka === '$') {
        return "jkey4";
    } else if (tCrka === '%') {
        return "jkey5";
    } else if (tCrka === '^') {
        return "jkey6";
    } else if (tCrka === '&') {
        return "jkey7";
    } else if (tCrka === '*') {
        return "jkey8";
    } else if (tCrka === '(') {
        return "jkey9";
    } else if (tCrka === ')' || tCrka === 'đ') {
        return "jkey0";
    } else if (tCrka === '[' || tCrka === '{') {
        return "jkeybracketl";
    } else if (tCrka === ']' || tCrka === '}') {
        return "jkeybracketr";
    } else if (tCrka === ';' || tCrka === ':') {
        return "jkeysemicolon";
    } else if (tCrka === "'" || tCrka === '"') {
        return "jkeycrtica";
    } else if (tCrka === "\\" || tCrka === '|') {
        return "jkeybackslash";
    } else if (tCrka === ',' || tCrka === '<') {
        return "jkeycomma";
    } else if (tCrka === '.' || tCrka === '>') {
        return "jkeyperiod";
    } else if (tCrka === '=' || tCrka === '+' || tCrka === '₫') {
        return "jkeyequals";
    } else if (tCrka === '?' || tCrka === '/') {
        return "jkeyslash";
    } else if (tCrka === '~' || tCrka === '`') {
        return "jkeybackquote";
    } else {
        return "jkey" + tCrka;
    }
}

/**
 * Is the typed letter part of the current alphabet.
 * @param {string} str The current letter.
 * @returns {(number|Array)}.
 */
function isLetter(str) {
    return str.length === 1 && str.match(/[!-ﻼ]/i);
}
