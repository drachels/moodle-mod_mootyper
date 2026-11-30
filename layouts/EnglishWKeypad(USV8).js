/**
 * English US ANSI QWERTY keyboard driver with a numeric keypad.
 * @since 20261130
 */
/* exported isCombined, keyupCombined, keyupFirst, keyboardElement, getKeyID */

const usMainKeys = new Map();
const usNumpadKeys = new Map();
const usHomeKeys = new Set(['a', 's', 'd', 'f', 'j', 'k', 'l', 'semicolon', '4p', '5p', '6p', 'plusp']);

// Each group lists main keys sharing a finger, and the Shift key used by the other
// hand. Characters within a key are in unmodified, then Shift order.
[
    [4, 'shiftr', {backquote: '`~', '1': '1!', q: 'qQ', a: 'aA', z: 'zZ'}],
    [3, 'shiftr', {'2': '2@', w: 'wW', s: 'sS', x: 'xX'}],
    [2, 'shiftr', {'3': '3#', e: 'eE', d: 'dD', c: 'cC'}],
    [1, 'shiftr', {'4': '4$', '5': '5%', r: 'rR', t: 'tT', f: 'fF', g: 'gG', v: 'vV', b: 'bB'}],
    [1, 'shiftl', {'6': '6^', '7': '7&', y: 'yY', u: 'uU', h: 'hH', j: 'jJ', n: 'nN', m: 'mM'}],
    [2, 'shiftl', {'8': '8*', i: 'iI', k: 'kK', comma: ',<'}],
    [3, 'shiftl', {'9': '9(', o: 'oO', l: 'lL', period: '.>'}],
    [4, 'shiftl', {'0': '0)', minus: '-_', equals: '=+', p: 'pP', bracketl: '[{', bracketr: ']}',
        backslash: '\\|', semicolon: ';:', apostrophe: '\'"', slash: '/?'}],
    // Both line endings use Enter; with no Shift key given, \r needs no Shift.
    [4, null, {enter: '\n\r'}],
    ['Space', null, {space: ' '}],
].forEach(([finger, shift, keys]) => {
    Object.entries(keys).forEach(([id, characters]) => {
        Array.from(characters).forEach((character, level) => {
            usMainKeys.set(character, {id, finger, shift: level ? shift : null});
        });
    });
});

// Keypad keys, typed with the right hand and no Shift. Each character also has a
// main keyboard key, so both are highlighted and the student may use either.
[
    [1, {'7p': '7', '4p': '4', '1p': '1', '0p': '0'}],
    [2, {slashp: '/', '8p': '8', '5p': '5', '2p': '2'}],
    [3, {asteriskp: '*', '9p': '9', '6p': '6', '3p': '3', periodp: '.'}],
    [4, {minusp: '-', plusp: '+', enterp: '\n\r'}],
].forEach(([finger, keys]) => {
    Object.entries(keys).forEach(([id, characters]) => {
        Array.from(characters).forEach((character) => {
            usNumpadKeys.set(character, {id, finger});
        });
    });
});

/**
 * US English needs no combined-character handling.
 *
 * @returns {boolean} Always false.
 */
function isCombined() {
    return false;
}

/**
 * Legacy keyup handler stub used by the shared typer.
 *
 * @returns {boolean} Always false.
 */
function keyupCombined() {
    return false;
}

/**
 * Legacy initial keyup handler stub used by the shared typer.
 *
 * @returns {boolean} Always false.
 */
function keyupFirst() {
    return false;
}

/**
 * Return the main keyboard key ID for the target character.
 *
 * @param {string} character Target character.
 * @returns {string} DOM ID or an empty string if no key is available.
 */
function getKeyID(character) {
    const key = usMainKeys.get(character);
    return key ? 'jkey' + key.id : '';
}

/**
 * Manage main key, keypad key and Shift hints for a target character.
 *
 * @param {string} character Target character.
 */
function keyboardElement(character) {
    const highlights = new Map();
    const key = usMainKeys.get(character);
    const padKey = usNumpadKeys.get(character);
    this.requiresExactCharacter = true;
    for (const {id, finger} of [key, padKey].filter(Boolean)) {
        const restingClass = usHomeKeys.has(id) ? 'finger' + finger : 'normal';
        highlights.set(id, ['next' + finger, restingClass]);
    }
    if (key && key.shift) {
        highlights.set(key.shift, ['next4', 'normal']);
        this.shiftleft = key.shift === 'shiftl';
        this.shiftright = key.shift === 'shiftr';
    }
    this.turnOn = function() {
        highlights.forEach(([active], id) => {
            document.getElementById('jkey' + id).className = active;
        });
    };
    this.turnOff = function() {
        highlights.forEach(([, resting], id) => {
            document.getElementById('jkey' + id).className = resting;
        });
    };
}
