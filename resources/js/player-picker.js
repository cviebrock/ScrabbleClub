import { rank } from './player-match';

/**
 * A type-ahead player picker. Type any letters of a name (`cv` finds Colin Viebrock) and the best
 * matches are listed under the input; Enter, Tab or clicking chooses one. Used through the
 * `player-picker` Blade component, which fires a bubbling `player-selected` event
 * (`detail.id` is the player's id, or '' when the text no longer names a player).
 */
document.addEventListener('alpine:init', () => {
    window.Alpine.data('playerPicker', ({
        players,
        text = '',
        id = '',
        limit = 0,
        minChars = 1,
        delay = 10,
        autoSelectFirst = true,
    }) => ({
        text,
        id,
        open: false,
        active: -1,
        matches: [],
        timer: null,

        typed() {
            this.setId(players.find((player) => player.name.toLowerCase() === this.text.trim().toLowerCase())?.id ?? '');
            clearTimeout(this.timer);
            this.timer = setTimeout(() => this.search(), delay);
        },

        search() {
            this.timer = null;

            if (this.text.trim().length < minChars) {
                this.close();

                return;
            }

            this.matches = rank(players, this.text, limit);
            this.open = this.matches.length > 0;
            this.active = this.open && autoSelectFirst ? 0 : -1;
        },

        // A search still waiting for its delay is done now, so a fast typist pressing Enter or Tab gets the right match.
        flush() {
            if (this.timer !== null) {
                clearTimeout(this.timer);
                this.search();
            }
        },

        move(step) {
            this.flush();

            if (! this.open) {
                this.search();

                return;
            }

            this.active = Math.min(Math.max(this.active + step, 0), this.matches.length - 1);
            this.$nextTick(() => this.$refs.list?.querySelectorAll('[role=option]')[this.active]?.scrollIntoView({ block: 'nearest' }));
        },

        enter(event) {
            this.flush();

            if (this.open && this.active >= 0) {
                event.preventDefault();
                this.choose(this.matches[this.active]);
            }
        },

        escape(event) {
            if (this.open) {
                event.preventDefault();
                this.close();
            }
        },

        leave() {
            this.flush();

            if (this.open && this.active >= 0) {
                this.choose(this.matches[this.active]);
            }

            this.close();
        },

        choose(player) {
            this.text = player.name;
            this.setId(player.id);
            this.close();
        },

        close() {
            this.open = false;
            this.active = -1;
        },

        setId(id) {
            if (this.id === id) {
                return;
            }

            this.id = id;
            this.$dispatch('player-selected', { id });
        },
    }));
});
