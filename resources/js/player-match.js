// Adds String.prototype.score(): Joshaven Potter's string_score (MIT), the same scoring the
// club's old site used for its player pickers.
import 'string_score';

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
 * The items whose `name` matches what was typed, best match first. Names whose initials spell the
 * query come first, then names that simply start with it, then everything else; each group is
 * ordered by string_score (ties keep their original order). As on the old site, a name matches
 * when it contains every typed letter in order and scores above 0.1.
 */
export function rank(items, query, limit = 0) {
    const needle = query.trim().toLowerCase();

    const matches = items
        .map((item) => {
            const name = item.name.toLowerCase();

            return {
                item,
                score: name.score(needle),
                tier: matchesInitials(name, needle) ? 2 : (name.startsWith(needle) ? 1 : 0),
            };
        })
        .filter((match) => match.score > 0.1)
        .sort((a, b) => b.tier - a.tier || b.score - a.score)
        .map((match) => match.item);

    return limit > 0 ? matches.slice(0, limit) : matches;
}
