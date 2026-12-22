/**
 * Quicksilver string ranking, ported from the club's old `quicksilver.js` (itself a port of the
 * Quicksilver app's ranking by Lachie Cox, MIT licence). The score is between 0 (no match) and 1
 * (exact): every letter typed must appear in the string in order, and matches at the start of
 * the string or of a word score higher. So `cv` ranks "Colin Viebrock" above "Calvin Dick".
 *
 * Both arguments are expected to be lower case already.
 */
export function score(string, abbreviation, offset = 0) {
    if (abbreviation.length === 0) {
        return 0.9;
    }

    if (abbreviation.length > string.length) {
        return 0.0;
    }

    for (let i = abbreviation.length; i > 0; i--) {
        const subAbbreviation = abbreviation.substring(0, i);
        const index = string.indexOf(subAbbreviation);

        if (index < 0) {
            continue;
        }

        if (index + abbreviation.length > string.length + offset) {
            continue;
        }

        const nextString = string.substring(index + subAbbreviation.length);
        const nextAbbreviation = i >= abbreviation.length ? '' : abbreviation.substring(i);
        const remainingScore = score(nextString, nextAbbreviation, offset + index);

        if (remainingScore > 0) {
            let result = string.length - nextString.length;

            if (index !== 0) {
                const previous = string.charCodeAt(index - 1);

                if (previous === 32 || previous === 9) {
                    for (let j = index - 2; j >= 0; j--) {
                        const code = string.charCodeAt(j);
                        result -= code === 32 || code === 9 ? 1 : 0.15;
                    }
                } else {
                    result -= index;
                }
            }

            result += remainingScore * nextString.length;

            return result / string.length;
        }
    }

    return 0.0;
}

/**
 * Whether the typed letters are the initials of the name's words, in order, starting with the
 * first word (middle names may be skipped): `ac` is Anne Cousins and Anne Barbara Cousins but not
 * Mary Ann Cole; `cv` is Colin Viebrock. Needs at least two letters, since one letter is just the
 * start of a name.
 */
export function matchesInitials(name, query) {
    const letters = query.replace(/\s+/g, '');

    if (letters.length < 2) {
        return false;
    }

    const initials = name.split(/\s+/).filter(Boolean).map((word) => word[0]);

    if (initials[0] !== letters[0]) {
        return false;
    }

    let next = 1;

    for (const initial of initials.slice(1)) {
        if (initial === letters[next]) {
            next++;
        }
    }

    return next === letters.length;
}

/**
 * The items whose `name` matches what was typed, best match first: names whose initials spell
 * the query, or that simply start with it, come first, then everything else; each group is ordered
 * by Quicksilver score (ties keep their original order).
 */
export function rank(items, query, limit = 0) {
    const needle = query.trim().toLowerCase();

    const matches = items
        .map((item) => {
            const name = item.name.toLowerCase();

            return { item, score: score(name, needle), initials: matchesInitials(name, needle) || name.startsWith(needle) };
        })
        .filter((match) => match.score > 0.1)
        .sort((a, b) => Number(b.initials) - Number(a.initials) || b.score - a.score)
        .map((match) => match.item);

    return limit > 0 ? matches.slice(0, limit) : matches;
}
