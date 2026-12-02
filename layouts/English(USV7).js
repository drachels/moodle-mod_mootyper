/**
 * English US ANSI QWERTY keyboard driver.
 * @since 20261130
 */
/* exported isCombined, keyupCombined, keyupFirst, keyboardElement, getKeyID */

const usEnglishKeys = new Map();
const usEnglishHomeKeys = new Set(['a', 's', 'd', 'f', 'j', 'k', 'l', 'semicolon']);

// Each group lists keys sharing a finger, and the Shift key used by the other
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
            usEnglishKeys.set(character, {id, finger, shift: level ? shift : null});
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
 * Return the key ID for the target character.
 *
 * @param {string} character Target character.
 * @returns {string} DOM ID or an empty string if no key is available.
 */
function getKeyID(character) {
    const key = usEnglishKeys.get(character);
    return key ? 'jkey' + key.id : '';
}

/**
 * Manage key and Shift hints for a target character.
 *
 * @param {string} character Target character.
 */
function keyboardElement(character) {
    const highlights = new Map();
    const key = usEnglishKeys.get(character);
    this.requiresExactCharacter = true;
    if (key) {
        const restingClass = usEnglishHomeKeys.has(key.id) ? 'finger' + key.finger : 'normal';
        highlights.set(key.id, ['next' + key.finger, restingClass]);
        if (key.shift) {
            highlights.set(key.shift, ['next4', 'normal']);
            this.shiftleft = key.shift === 'shiftl';
            this.shiftright = key.shift === 'shiftr';
        }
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
