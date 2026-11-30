/**
 * Swiss French ISO QWERTZ keyboard driver.
 * @since 20261129
 */
/* exported isCombined, keyupCombined, keyupFirst, keyboardElement, getKeyID */

const swissFrenchKeys = new Map();
const swissFrenchHomeKeys = new Set(['a', 's', 'd', 'f', 'j', 'k', 'l', 'é']);
const swissFrenchDeadKeys = new Map([
    ['\u0300', '`'], ['\u0301', '´'], ['\u0302', '^'], ['\u0303', '~'], ['\u0308', '¨'],
]);

// Each group lists keys sharing a finger. Characters within a key are in
// unmodified, Shift, AltGr, and Shift+AltGr order.
[
    [4, 'shiftr', {section: '§°', 1: '1+¦', q: 'qQ', a: 'aA', iso: '<>\\', y: 'yY'}],
    [3, 'shiftr', {2: '2"@', w: 'wW', s: 'sS', x: 'xX'}],
    [2, 'shiftr', {3: '3*#', e: 'eE€', d: 'dD', c: 'cC'}],
    [1, 'shiftr', {4: '4ç', 5: '5%', r: 'rR', t: 'tT', f: 'fF', g: 'gG', v: 'vV', b: 'bB'}],
    [1, 'shiftl', {6: '6&¬', 7: '7/|', z: 'zZ', u: 'uU', h: 'hH', j: 'jJ', n: 'nN', m: 'mM'}],
    [2, 'shiftl', {8: '8(¢', i: 'iI', k: 'kK', comma: ',;'}],
    [3, 'shiftl', {9: '9)', o: 'oO', l: 'lL', period: '.:'}],
    [4, 'shiftl', {0: '0=', apostrophe: "'?´", pow: '^`~', p: 'pP', 'è': 'èü[',
        umlaut: '¨!]', 'é': 'éö', 'à': 'àä{', dollar: '$£}', minus: '-_'}],
    [4, null, {enter: '\n'}],
    ['Space', null, {space: ' '}],
].forEach(([finger, shift, keys]) => {
    Object.entries(keys).forEach(([id, characters]) => {
        Array.from(characters).forEach((character, level) => {
            swissFrenchKeys.set(character, {id, finger, shift: level % 2 ? shift : null, altgr: level >= 2});
        });
    });
});

/**
 * Resolve a character to its displayed key, optionally with a dead key.
 *
 * @param {string} character Target character.
 * @returns {Array} The key or keys needed to type it.
 */
function swissFrenchHints(character) {
    if (swissFrenchKeys.has(character)) {
        return [swissFrenchKeys.get(character)];
    }

    // Capitals such as É use a dead key followed by a shifted vowel. Lowercase
    // é, è and à (and shifted ä, ö and ü) use their dedicated keys above.
    const [base, accent, extra] = character.normalize('NFD');
    const deadKey = swissFrenchDeadKeys.get(accent);
    if (!extra && deadKey && swissFrenchKeys.has(base)) {
        return [swissFrenchKeys.get(deadKey), swissFrenchKeys.get(base)];
    }
    return [];
}

/**
 * Swiss French uses browser dead-key composition, not the legacy keyup sequence handler.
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
    const hints = swissFrenchHints(character);
    return hints.length ? 'jkey' + hints[hints.length - 1].id : '';
}

/**
 * Manage key and modifier hints for a target character.
 *
 * @param {string} character Target character.
 */
function keyboardElement(character) {
    const highlights = new Map();
    this.requiresExactCharacter = true;
    for (const {id, finger, shift, altgr} of swissFrenchHints(character)) {
        const restingClass = swissFrenchHomeKeys.has(id) ? 'finger' + finger : 'normal';
        highlights.set(id, ['next' + finger, restingClass]);
        if (shift) {
            highlights.set(shift, ['next4', 'normal']);
        }
        if (altgr) {
            highlights.set('altgr', ['next2', 'normal']);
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
