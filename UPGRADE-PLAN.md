# Upgrade Plan: Laravel 3 (`master`) → Laravel 13 (`main`)

This document is the working plan for porting the Scrabble Club site from the
Laravel 3 application on `master` to the Laravel 13 application on `main`.
It is written so it can be executed phase by phase (one commit series per phase, all on `main`).

> Status: **approved, execution not started.** Done so far: CI files ([section 12](#12-ci-pipeline)), Larastan and ECharts installed, indexes added to the migrations, Gregg added to `import.sql`. No application code has been written yet. Remaining decisions are listed under "Open" in section 0. Section 13 covers the repeatable MySQL → Postgres import used at cutover.

---

## Progress and next steps

*Last updated 2026-11-30. Read this first when resuming.*

**Done (committed unless noted)**
- CI: `.github/workflows/ci.yml`, `phpstan.neon` (level 6); Larastan and ECharts installed.
- Migrations edited in place: indexes on `games`/`bingos`/`ratings`/`words`; `word_lists.effective_date` (nullable date); `news.date` and `ratings.date` are plain `date`. Any existing DB needs `migrate:fresh`.
- `import.sql` (local, gitignored) now also creates Gregg Bigourdin as user 73.
- `mysql-legacy` service in `compose.yaml` (profile `legacy`, `mysql:5.7`, `linux/amd64`); the dump lives at `database/legacy/legacy.sql` (gitignored; re-imported on every container start); `LEGACY_DB_*` vars in `.env.example` (not yet in `.env`). Verified: loads 134 players, 29,752 games, 26,667 bingos, 163,734 validwords.
- Nothing else: no models, controllers or views yet. The `legacy` DB connection in `config/database.php` is not added yet (phase 2).

**Phases 0 to 8 are built; only the cutover remains** (paused here, on `main`, 2026-12-22; Pint, PHPStan and 245 tests pass; `pint --dirty` does not work in the Sail container because it has no git, run plain `pint`). Phase 1 built: the ten models + factories + dev seeders, nav/flash/page-header components, error pages, `Page` + `pages.show`, About/Privacy via `PageSeeder`. **Deliberately left for later phases:** computing `Bingo.is_valid` on save (the `Bingo::determineValidity()` helper exists; it is used by the admin bingo edit and by game entry, so factories and the importer are not forced to have dated word lists); the `year-picker`, `confirm-delete`, `form/*`, `stat-table`, `game-table` components (built in the phase that first uses each). **Gotchas:** the nav hides any menu item whose route does not exist yet (`Route::has`), so each phase lights up its own entries; Pint's `phpdoc_types` lower-cases an unqualified `Resource` in docblocks, so `App\Models\Resource` is written fully qualified there; `DatabaseSeeder` must not use `WithoutModelEvents` (models rely on `saving`/`saved` hooks); in production run `php artisan db:seed --class=PageSeeder` once (it only creates missing pages) to get `about` and `privacy`.  **Phase 2 built:** `legacy` connection, `app/Support/LegacyImport/*` (source, transformer, importer, report), `app:import-legacy` and `app:import-words`. Verified against `legacy.sql`: 134 players, 29,752 games (2 repairs: game 25950 spread, game 20430 re-paired), 26,667 bingos (2,094 invalid, same as MySQL), 57 news, 7,900 ratings (1 expected skip, player 146), 20 uploads copied, 579,346 words; the dev DB was rebuilt with `migrate:fresh` + this import. `app:import-legacy --dry-run` is safe to run any time.  **Phase 3 built:** login/logout (throttled, 5 tries/min), forgot/reset password, account page, `app:create-admin`, `auth` middleware group with `/admin` (redirects to the first admin section that exists), `Password::min(10)` default, `form/input|checkbox|button` components; the dev seeder creates `admin@example.com` / `password` only in the local environment. The five imported admins have unusable passwords: set one with `sail artisan app:create-admin <email>`.  **Phase 4 built:** home page + 3 latest news, news archive (5/page; no author; summary = up to two leading plain paragraphs, empty if the body opens with a heading/list; author only on the item page) and item (canonical-slug 301, inactive only for admins), resources page (private groups never listed, inactive items hidden) and downloads (private-group files stay public by address), word lists index + stem pages (`?list=` to pick a list), old-URL 301s for `/about/resources`, `/download/...` and `/logout` (more in phase 8). **Phase 5 built:** `/players` (sortable table, top-5 rank badges, minimum-games filter; defaults to the current year), `/players/{id}` with rating chart, bingos, best/worst games and an Alpine head-to-head picker (fetches the `players.versus` fragment), `/players/{id}/games|bingos|ratings`, `/club` (attendance sparkline, records), `/club/summary/{date}`, `/bingo` (common bingos, alphagrams, stems, letter-frequency chart, endings sunburst) and the home-page "Last Week's Statistics" sidebar. Queries live in `app/Queries`, the pure bingo analysis in `app/Support/BingoAnalysis`, charts are tree-shaken ECharts modules in `resources/js/charts` loaded only on pages with a `<x-chart>`. **Differences from the old site:** Club Rating on `/players` is the rating at the end of the selected year; "rarest bingo" and NASPA details are gone (no playability); stem subsets are de-duplicated (the old code double-counted repeated letters); the year is validated by `StatisticsRequest`. **Phase 6 built:** admin CRUD under `/admin` (all behind `auth`; one Form Request per resource in `app/Http/Requests/Admin`): Players (list with game/bingo counts; a player with games, bingos or ratings cannot be deleted), News (author select from users, date, Markdown body with a live preview via the `markdown-editor` Livewire component, published checkbox; `fb_album` is left untouched), Resource groups and resources on one page (`admin.resource-groups.index`: every group with its resources, private and hidden ones included; up/down moves via `HasSortOrder`, which renumbers siblings so gaps and ties in old data cannot break it; a group must be empty before it can be deleted; resources are a link or an uploaded file, a scheme-less link becomes https, replacing or deleting a resource removes the old file; resources can move between groups), Bingos (`bingo-search` Livewire component, minimum three letters, 25 results; edit and delete only, creation comes with game entry in phase 7; saving re-checks validity against the word list effective on the bingo's date, and leaves it alone with a notice if no word list exists). New components: `confirm-delete`, `move-buttons`, `form/select|textarea|player-select` (the player picker is an input with a `<datalist>`). `admin.dashboard` now redirects to Players until the Games section exists. **Decision (player pickers):** a native `<datalist>` was tried first but cannot match initials (`cv` found nothing) and its behaviour is browser-controlled, so phase 7 replaced it with a custom Alpine combobox (`resources/js/player-picker.js`, `resources/js/player-match.js`, Blade `x-player-picker`, wrapped with label/errors by `x-form.player-select`). It reproduces the old site's QuickSelect behaviour using the same scoring library the old site loaded, `string_score` (Joshaven Potter, MIT; npm package `string_score`, version 0.1.22 gives the same results as the old 0.1.10): names must contain every typed letter in order and score above 0.1, with a bonus for word-initial and consecutive letters. On top of that, names whose word initials spell what was typed (first letter = first word's initial, middle names skippable) rank first (`ac` puts Anne Cousins and Arthur Charach first; `an` puts Alan Nelson above Anne Cousins), then names that start with it, then the rest, each group ordered by the string_score score; options `minChars` 1, `delay` 10 ms, `autoSelectFirst` true, and `limit` (default 0 = no limit, set with `:limit` on the component). The list opens under the input; Enter, Tab or a click chooses; Down opens/moves, Escape closes. Used for game entry and edit, bingo edit, and the player page head-to-head (which listens for the bubbling `player-selected` event). **Phase 7 built:** Games admin under `/admin/games` (nav item 'Games'): nights list (players, complete and unmatched games, whether the night's ratings are up to date, with an Update Ratings button), a night view (matched games once per pair as winner/loser, unmatched games with Edit / Create Match / Delete, and that night's bingos), entry form (`GamesRequest`; player + date + 8 rows + bingo textarea; blank rows are skipped, the date is remembered in the session and otherwise defaults to the most recent Thursday; saves go through `RecordGames` in a transaction and `MatchGame` pairs each game with a waiting mirror row: same date, players swapped, scores swapped, not yet matched), edit (a matched game is changed on both rows and stays matched; an unmatched one is changed alone, then matched if it now fits), delete (a matched game is deleted for both players, a game with no match only itself; the plan's 'optionally remove that player's bingos' was dropped, bingos are edited from Bingos), and `POST games/{game}/match` (creates the missing mirror row; replaces the planned `Game::swapPlayers`). Bingo lines are parsed by `ParseBingoList` (`word`, `word 72`, `word-72`, comma or newline separated); each is checked against the word list in effect on the night (bingos cannot be entered while no word list exists). **Ratings:** `RatingCalculator` (pure Elo maths, K-factor, PHP `round()`), `UpdateRatingsForDate` (rebuilds the date **and every later night** in order, in one transaction, from each player's latest earlier ending rating; only complete games count), `ratings:recalculate {--from=}`, `Player::kFactorOn`, and a ratings page per night (`admin/games/date/{date}/ratings`) with a Recalculate Ratings button. **Verified:** the calculation reproduces all 7,881 imported rating rows exactly (every night from 2012 to 2026), and a golden test (`tests/Fixtures/historical_ratings.json`, four real nights, ids and numbers only) asserts it. **Decision (initial rating):** the imported history shows new players did not all start on the same rating (89 on 1200 until May 2022, 2 on 500, 15 on 800, and a handful on 1500 to 1656), and a night cannot be recalculated without knowing it. So `players.initial_rating` is a required per-player field ('Initial rating' on the player form, defaulting to `config('scrabble.initial_rating')` = 1000 for new players); the importer sets it from each player's first rated night and the club default for players who were never rated. Changing it only takes effect at the next recalculation from that player's first night. The old site also stored each new player's initial rating as a placeholder rating dated 1970-01-01 (19 rows, all equal to the player's first-night starting rating); the importer skips these as expected skips and uses their value as `initial_rating`, and new players no longer get one. **Phase 8, part 1 built (Housekeeping, `/admin/housekeeping`):** (1) CSV export of bingos, all time or one year (`date,player,bingo,phoney,score`, oldest first, phonies marked `x`; the old `player naspa` column is gone because NASPA ids are not stored), streamed. (2) Page editors for Home, About and Privacy (`admin/pages/{uri}/edit`; title + Markdown with live preview, raw HTML allowed as for any page); the home page's title and text are editable and the site appends the "Find out more …" link to the About page itself (the importer and `PageSeeder` no longer put that link in the body). (3) Word lists (`admin/word-lists`): `scrabble.current_word_list` config removed; admins upload a complete .txt dictionary (one word per line, letters only, up to 16, any case/line endings; any bad line rejects the file and names the first few), give it a name (e.g. `wow28`) and an effective date, and see a summary before anything is saved (total words, new words added and old words removed, compared with the list being replaced or, for a new name, the list in effect just before its date; a warning if bingos on or after the date already exist, since they keep their stored validity); confirming loads it in one transaction (about 5 s for 195,000 words). Uploading to an existing name replaces that list. A list can be deleted (with its words) only while it has not taken effect yet, or is the list in effect and started less than a month ago; replaced or older lists are kept because they may have judged bingos. Names are shown lower case, as stored. `app:import-words` now shares the same `WordListFile` reader and `ImportWordList` action. **Phase 8, part 2 built (old-URL redirects):** 301s (query strings kept) from the old Laravel 3 automatic addresses: `/players/details|games|bingos|ratings/{id}`, `/news/item/{id}/{slug?}`, `/home`, `/home/index`, `/home/login`, and the `/index` form of players, club (straight to `/club/{year}`), bingo, news, wordlists and about; tested in `LegacyRedirectsTest`. Not redirected on purpose: `/players/slug/...` (an unfinished debug page), `/ajax/...` (internal) and the old admin addresses. **Status when paused:** all build work is done and committed. **Resume with the cutover (section 13.6):** (1) rehearse the import against the current dump, twice (`--dry-run`, then real) and spot-check; (2) turn the runbook into a concrete checklist; (3) the user supplies a fresh legacy dump or live MySQL access, and the production mailer setting for password resets; (4) copy the old `storage/uploads/`; (5) final import, word lists, `app:create-admin` for each admin, smoke test; (6) deploy with the Laravel Cloud skill, the user switches DNS; (7) keep the old site read-only for a week, then archive `master`. Open question from phase 7 review: none outstanding.

**Still needed from the user**
- ~~Word lists~~ **Received (2026-12-21):** files in `upgrade-data/` (gitignored: `nwl2018.txt` 192,111 words, `nwl2020.txt` 191,852, `wow24.txt` 195,382; wow24 has CRLF line endings and uppercase, the nwl files are lowercase LF; the importer normalises both). Effective dates: `nwl2018` 2019-03-01, `nwl2020` 2021-01-06, `wow24` 2024-01-01. `wow24.txt` is a superset of the legacy `wow24` rows (163,701 legacy + 31,682 new).
- For the cutover: the real migration is a script (`app:import-legacy`, section 13) run against a live MySQL container holding the latest data; `database/legacy/legacy.sql` is for development and tests only. Container host/port/credentials are needed only at that point.
- ~~Old uploads~~ **Received:** `upgrade-data/uploads/` (20 files, gitignored); pass it as `--uploads=upgrade-data/uploads`.
- ~~Privacy policy, meeting time, contacts~~ **Decided (2026-12-21):** privacy page is a placeholder for now; meeting time is **6:15 – 10:00**; About contacts are **Julie Kading** (204-257-4742, jkading@shaw.ca) and **Blair Rutter** (204-298-6961, blairrutter@shaw.ca). Use these in the `home`/`about` page rows.
- Nothing for hosting/DNS: the plan only documents the deploy (13.6 and phase 8); the user performs it. The production mailer is just an `.env` setting to name in the runbook.

**Working agreements**
- Run everything through Sail (`vendor/bin/sail ...`, Docker must be running); follow `CLAUDE.md` and the skills in `.claude/skills`; run Pint (`vendor/bin/sail bin pint --dirty --format agent`), narrow tests and PHPStan before finishing a phase.
- The user prefers questions over assumptions. Ask before adding dependencies beyond Larastan and ECharts. Approved already: new `app/Actions`, `app/Support`, `app/Queries`; minimal base-layout/navigation edits (section 3).
- Do not rebuild the base layout; pages inherit it. Only the `users` table authenticates (admins); `players` holds player info only.
- Local-only files that must stay as they are: `import.sql`, `scrabbleclub-20261128-data-only.sql` (project root), `database/legacy/legacy.sql`.

---

## 0. Decisions

### Made (by you)

- **Initial rating = 1000** (`config/scrabble.php` already defaults to this; no change). Note the imported history starts at 1200, so only *new* players start at 1000, and a full recalculation from scratch would not reproduce the historical numbers. The golden test (5.5) therefore recalculates only from a date onward, seeded with the imported prior ratings.
- **Admin accounts at cutover:** the four news authors plus **Gregg Bigourdin (player 73)**. `import.sql` now creates him as user 73 and `app:import-legacy` (section 13) includes 73 in its default `--admins` with a random unusable password. Donna Carruthers (player 6) is **not** created. Every admin sets a password via the reset flow or `app:create-admin`.
- **Indexes added to the existing migrations** (no new migration), see 2.3.
- **Approved:** new `app/Actions/`, `app/Support/` and `app/Queries/` directories; minimal edits to the base layout/navigation (section 3); Larastan (installed); ECharts (installed).
- **Web DB backup dropped.** The old Housekeeping "Backup Entire Database" (`mysqldump` via `shell_exec`) is not ported; rely on host-level Postgres backups. CSV bingo export and the home page editor are kept.

| Topic | Decision |
|---|---|
| Admin UI | Controllers + Blade + Form Requests. Livewire only where genuinely interactive (see 6). |
| Admin login | Hand-rolled: login/logout, rate limiting, password reset via the built-in broker, `app:create-admin` artisan command. No registration. No new dependency. |
| Facebook | Keep `news.fb_album` data; drop all Facebook SDK/API/Like-button code. |
| Charts | **Apache ECharts** (installed; tree-shaken imports). Chart.js considered, d3 rejected (see [0.1](#01-charting-library-comparison)). |
| Auth tables | `users` = admins only. `players` = player info only (no password, no login). |
| Schema | New migrations are the source of truth; models/controllers follow them, not the old schema. |

### 0.1 Charting library comparison

Charts needed: player rating history (line), club attendance (sparkline), letter frequency (bar), bingo word-tails (3-ring sunburst/nested pie), plus possible future ones. Both are free and npm-installable; both need `pnpm add` approval.

| | **Apache ECharts** | **Chart.js** |
|---|---|---|
| Licence | Apache-2.0 | MIT |
| Sunburst (bingo tails) | **Native `sunburst` series**, near 1:1 port of the old Highcharts data | No sunburst. Nested doughnuts (one dataset per ring) or a table/bar list; labels/hierarchy are clumsy |
| Line / bar / sparkline | Yes, including tiny sparklines with axes hidden | Yes, very simple API |
| Bundle size | Large if imported whole; **tree-shakeable** (import only line/bar/sunburst + canvas renderer), typically ~300-400 kB min before gzip | Smaller by default (~60-70 kB gzip with tree-shaking) |
| Learning curve / config | Verbose, option-object heavy; powerful once learned | Simpler, more familiar, lots of examples |
| Tooltips, zoom, dataZoom, legends | Rich and built in (e.g. zoomable rating history) | Good basics; zoom/pan needs a plugin |
| Theming / dark mode | Built-in themes, runtime `setOption` | CSS/colour config per chart |
| Accessibility | Has `aria` option that auto-generates descriptions | Canvas only; add text alternatives manually |
| Rendering | Canvas or SVG (SVG is crisper for print/stat pages) | Canvas only |
| Blade/Alpine integration | Small `<x-chart>` wrapper, `echarts.init` + `setOption(JSON)` | Same, `new Chart(ctx, config)` |
| Fit for this site | Best if we keep the sunburst and want zoomable history | Best if we want the lightest bundle and accept a simplified tails chart |

**Recommendation: ECharts**, because the sunburst ports directly and the extra weight is bounded by tree-shaking. Choose Chart.js if bundle size matters more than keeping the tails visual. The `<x-chart>` component takes a plain options array from the server, so switching later only touches that one component and `resources/js/charts/*`.

### Open: defaults I will use unless you object

1. **Resource uploads keep the `file://<token>/<original name>` convention** in `resources.url` (no schema change), stored on the private `local` disk. See 5.7.
2. **Old URLs redirect** (301) where they change. See 4.

---

## 1. Current state

**`main`** (new): Laravel 13.44, PHP 8.5, Livewire 4, Tailwind 4 via Vite, PHPUnit 13, Pint, Boost. Postgres 18 + Redis in Sail. Contains: the new migrations, a base layout (`resources/views/components/layouts/app.blade.php`, `navigation`, `nav/dropdown`), a placeholder home page and test, `config/scrabble.php`, `SqlFileSeeder` (loads gitignored `import.sql`, to be superseded by `app:import-legacy`). No models other than `User`, no controllers, no auth routes, no `.github`.

**`master`** (old): Laravel 3, MySQL/MyISAM, Bootstrap 2 + jQuery plugins (tablesorter, quickselect, Highcharts, fancybox), Facebook SDK, no tests. Fat controllers, raw MySQL SQL, `Player` doubles as the auth user.

**Data:** `import.sql` (gitignored, Postgres, one transaction, ids preserved, sequences reset) holds ~134 players, ~30k games, ~27k bingos, ratings, news, pages, resources, 3 word lists and ~164k words. Use `scrabbleclub-20261128*.sql` (MySQL dumps) as the source for rehearsals; see section 13 for the repeatable importer.

---

## 2. Schema → model implications

### 2.1 Column changes that affect code

| Old | New | Impact |
|---|---|---|
| `players.password/naspa_id/naspa_rating` | removed | Drop the NASPA block on the player page and NASPA fields on the admin form; drop password UI. |
| `games.matching_game` (0 = none) | `matching_game_id` nullable self-FK | Unmatched = `NULL`. FK is enforced: deleting a game must first null its partner's `matching_game_id`. |
| `bingos.valid` | `is_valid` boolean NOT NULL | Compute on save. |
| `news.active` | `is_active` | |
| `news.author_id` → players | → **users** | Author = `User` (`name`). Admin form's author select lists users. |
| `pages.url` | `uri` (+ timestamps) | Home page = `pages.uri = 'home'`. |
| `ratings.kfactor` | `k_factor` | |
| `ratings.total_opp_ratings` | `total_opponents_ratings` (unsigned smallint) | See risk below. |
| `resourcegroups.title/private` | `resource_groups.name/is_private` | Table renamed. |
| `resources.resourcegroup_id/active` | `resource_group_id/is_active` | |
| `validwords` | `word_lists` (string PK, **`effective_date` date, nullable until the dates are known**) + `words` | Which list applies is decided by date: a bingo is checked against the list in effect on `bingos.date`; new code does **not** use `config('scrabble.current_word_list')`. `bingos.is_valid` stays NOT NULL boolean. See 2.4. |

### 2.2 Models (one `artisan make:model -f -s` each; migrations already exist)

`Player`, `Game`, `Bingo`, `Rating`, `News` (table `news`; set `$table` if inflection misbehaves), `Page`, `ResourceGroup`, `Resource`, `WordList` (non-incrementing string key), `Word`, plus the existing `User` (add `news()` relation).

Conventions: Laravel 13 attribute style as in `User` (`#[Fillable]`, `#[Hidden]`), `casts()` method (`date` for all `date` columns, `boolean`, `decimal:2`), typed relations with generics docblocks, factories with useful states, seeders for dev data.

Key members:

- **Player**: `games()`, `bingos()`, `ratings()` (ordered by date), `fullName` accessor, `currentRating()` / `ratingBefore(date)` (default the player's `initial_rating`), `kFactorOn(date)`. Scopes for complete games (`whereNotNull('matching_game_id')`), wins/ties/losses by `spread`.
- **Game**: `player()`, `opponent()`, `matchingGame()`; `saving` hook sets `spread = player_score - opponent_score`; `scopeInYear`, `scopeComplete`. Helpers: `swapPlayers()`.
- **Bingo**: `player()`, `word` stored lowercase / shown uppercase (Attribute), `is_valid` set on save by checking `words` against the list in effect on the bingo's `date` (2.4), `wordAndScore()`.
- **Rating**: `player()`, `delta` accessor; Elo math lives in an Action (5.5), not the model.
- **News**: `author()` → `User`; `scopeActive`; `slug`; `summary` (first 2 paragraphs) and `body` rendered with `Str::markdown(..., ['html_input' => 'strip'])`. Note: existing news bodies contain raw HTML (`<strong>`); verify the sanitising mode against real data and decide `allow` vs `strip` (bodies are admin-authored, so `allow` is acceptable).
- **Page**: `Page::home()`, cache `page.home` invalidated on `saved`.
- **ResourceGroup / Resource**: ordered `resources()`, `scopePublic()`; `Resource::isFile()`, `filePath()`, `fileName()`; deleting a file resource deletes the stored file.
- **Word / WordList**: `WordList::effectiveOn(date)` (among lists that have an `effective_date`, the one with the greatest date `<= date`; if the date precedes every dated list, the earliest dated list; if no list has a date, throw an exception saying to set `effective_date`), `WordList::current()` = `effectiveOn(today)`, `Word::scopeInList()`, `Word::scopeStem()`. Nothing references `scrabble.current_word_list`; delete that config key in phase 8 cleanup.

### 2.3 Indexes (done in the existing migrations)

Postgres does not auto-index foreign keys, so these were added directly to the existing migrations:

- `games`: `(date)`, `(player_id, date)`, `(opponent_id)`, `(matching_game_id)`
- `bingos`: `(player_id)`
- `ratings`: `(player_id, date)`
- `words`: `(word_list_id, alphagram)` (stem pages; the old schema indexed `alphagram`)

Because the migrations were edited in place, any database that already ran them needs `migrate:fresh`.

`ratings.total_opponents_ratings` is `unsignedSmallInteger` (max 65 535); the largest imported value is 10 100, so it is safe for now.
- `games` has no `unique` guard against duplicate entry of the same game; consider after reviewing data (not required).

---

### 2.4 Word lists and bingo validity

- `word_lists.effective_date` says from which date a list is in force. `bingos.is_valid` is computed when a bingo is saved (and re-computed if its `word` or `date` is edited): valid iff the word exists in the list in effect on `bingos.date`.
- The **stems page** uses `WordList::current()` by default (optionally `?list=`).
- **Playability is dropped** (decision 2026-12-21: no data source for the new lists and nobody knows how the old numbers were generated). Remove the `words.playability` column (done in the migration), the Playability column from the bingo listings (bingos index, club index/summary, player pages, `partials/bingo_listing`), and the "order by playability" sorts on the player bingo pages (sort by date/word instead). The legacy importer ignores `validwords.playability`.
- **Decision: each list is a complete dictionary, duplicated per list.** Words are added and removed between editions, so layering lists would need complicated rules; instead every `word_list` holds its full set of words in `words` (about 164k rows per list). No layering code anywhere.
- The old `validwords` table only holds the base list (`wow24`, 163,701 words) plus 11 (`nwl2018`) and 22 (`nwl2020`) leftover words. The full `nwl2018` and `nwl2020` dictionaries are **loaded from word-list files** with a new `app:import-words {list} {file}` command (one word per line, any case, CRLF or LF; upserts on `(word_list_id, word)`, lower-cases, computes `alphagram`, creates the `word_lists` row if missing, `--effective=YYYY-MM-DD` sets/updates the date). The legacy importer imports only `wow24` from `validwords` (`--words`), not the two stub lists, which the full files supersede; the `wow24.txt` file then tops it up.
- **Supplied (2026-12-21):** the word files are in `upgrade-data/` and the dates are `nwl2018` = 2019-03-01, `nwl2020` = 2021-01-06, `wow24` = 2024-01-01 (set via `app:import-words --effective=`, or a seeder). The column stays nullable (a list with no date is simply ignored).

## 3. Base layout & navigation

Do **not** rebuild the layout. Every page is `<x-layouts.app :title="...">…</x-layouts.app>`. Minimal edits only:

1. `layouts/app.blade.php`: replace the dummy `$menus` array with real structure (`label => [[label, route], …]`), add `<x-flash />` above `{{ $slot }}`, and point the footer "Privacy Policy" link at the `pages.show` route.
2. `navigation.blade.php` / `nav/dropdown.blade.php`: items become `['label' => …, 'href' => route(...)]` instead of `#`; "Log in" becomes: guest → `route('login')`; authenticated → an **Administration** dropdown plus an account menu with Account and a Log out `<form method="POST">`.
3. New small components: `components/flash.blade.php` (success/error/info/warning from session), `components/year-picker.blade.php`, `components/confirm-delete.blade.php` (Alpine dialog), `components/form/*` (input, select, textarea, checkbox with error display), `components/stat-table`, `components/game-table`, `components/page-header`. Reuse before adding.

Menu (from the old header, adapted):

- **About**: About the Club (`about`), News Archive (`news.index`)
- **Statistics**: Club Statistics (`club`), Players (`players.index`), Bingos (`bingos.index`)
- **Resources**: Resources & Links (`resources.index`), Word Lists (`word-lists.index`)
- **Administration** (auth only): Players, Games, News, Bingos, Resources, Housekeeping

Update `HomePageTest` (it asserts the lorem ipsum and dummy "Find a Game" items).

Title prop: the layout already takes `title` and appends `config('scrabble.club_name')`. Note it uses `config('scrabble.club_name')` while the test asserts `config('app.name')`; make these agree (`APP_NAME` is "Scrabble Club" in `.env.example`).

---

## 4. Route map

All routes named; use `route()` everywhere. Public URLs are kept identical where possible.

### Public

| Old | New | Controller |
|---|---|---|
| `/` | `GET /` `home` | `HomeController` (invokable) |
| `/about` | `GET /about` `about` | `Route::view` (static Blade copy; see 5.9) |
| `/about/resources` | `GET /resources` `resources.index` (+301 from old) | `ResourceController@index` |
| `/download/{id}/{token}/{name}` | `GET /resources/{resource}/download` `resources.download` (+301/compat) | `ResourceDownloadController` |
| `/news` | `GET /news` `news.index` | `NewsController@index` (paginate 5) |
| `/news/{id}/{slug?}` | `GET /news/{news}/{slug?}` `news.show` | `NewsController@show` (canonical-slug redirect; inactive → 404 unless authenticated) |
| `/players` | `GET /players` `players.index` | `PlayerController@index` |
| `/players/details/{id}` | `GET /players/{player}` `players.show` (+301) | `PlayerController@show` |
| `/players/games/{id}` | `GET /players/{player}/games` `players.games` | `PlayerGameController` |
| `/players/bingos/{id}` | `GET /players/{player}/bingos` `players.bingos` | `PlayerBingoController` |
| `/players/ratings/{id}` | `GET /players/{player}/ratings` `players.ratings` | `PlayerRatingController` |
| `/ajax/games/{p}/{o}/{year?}` | `GET /players/{player}/versus/{opponent}` `players.versus` (HTML fragment) | `PlayerVersusController` |
| `/ajax/players` | folded into the player picker (5.6) | |
| `/club` | `GET /club` `club` | `ClubStatisticsController` |
| `/club/summary/{date}` | `GET /club/summary/{date}` `club.summary` (date constrained `Y-m-d`) | `GameNightController@show` |
| `/bingo` | `GET /bingo` `bingos.index` | `BingoStatisticsController` |
| `/wordlists` | `GET /wordlists` `word-lists.index` | `WordListController@index` |
| `/wordlists/stem/{stem}` | `GET /wordlists/stem/{stem}` `word-lists.stem` (`[A-Za-z]{5,7}`) | `WordListController@stem` |
| `/sitemap.xml` | `GET /sitemap.xml` `sitemap` | `SitemapController` (invokable; URLs from `Queries\SitemapUrls`; built XML cached for a day) |
| (none) | `GET /{page:uri}` `pages.show`, last, constrained | `PageController` (privacy etc.) |

### Auth

`GET/POST /login` (`login`), `POST /logout` (`logout`), `GET/POST /forgot-password`, `GET/POST /reset-password/{token}`, `GET/PUT /account` (change name/email/password). Throttle login with `RateLimiter` (per email+IP). Old `GET /logout` redirects home.

### Admin (`prefix('admin')`, `name('admin.')`, `middleware('auth')`)

| Area | Routes |
|---|---|
| Players | `Route::resource('players', …)->except('show')` |
| Games | `GET games` (list of nights), `GET games/date/{date}` (that night), `resource games` create/store/edit/update/destroy, `POST games/{game}/match` (create missing mirror game) |
| Ratings | `GET games/date/{date}/ratings`, `POST games/date/{date}/ratings` (recalculate) |
| Bingos | `resource bingos` index/edit/update/destroy (no create: created via game entry) |
| News | `resource news` except show |
| Resources | `resource resource-groups` except show; `resource resources` except show/index; `PATCH …/move/{direction}`; index page shows groups with nested resources |
| Housekeeping | `GET housekeeping`, `GET housekeeping/bingos.csv/{year?}` (`streamDownload`), `GET/PUT housekeeping/home-page` (edits `Page` `home`) |

Dedicated "delete confirmation" pages are dropped: `DELETE` plus the `<x-confirm-delete>` Alpine dialog. The old "confirm" checkbox POSTs disappear with them.

Old URL redirects live in a small block at the end of `routes/web.php` (`Route::permanentRedirect` / closure with route parameters) and are covered by one test.

---

## 5. Feature-by-feature port notes

### 5.1 Home (`HomeController`)
Cached `Page::home()` rendered with `Str::markdown`; 3 latest active news; sidebar for the most recent game date: players, games, average score, top-5 bingos, top-5 scores, top-5 rating gains. Hand-written queries move to `app/Queries/GameNightSummary` (reused by `club.summary`).

### 5.2 Players
Index: per-year table (default current year) with games, W/T/L, averages, best score/spread, rating, phoniness; `min_games` default `floor(total_games / players)`. Show: stats table, rating chart (ECharts), bingo stats, head-to-head picker, year picker. Sub-pages: games, bingos, ratings. All filtered by `?year=` (validated `integer|between:first_year,current_year`).

### 5.3 Club & Bingo statistics
Port `ClubController@get_index` and `BingoController@get_index`. Replace per-year duplicated query branches with one query using `->when($year, fn ($q) => $q->whereYear('date', $year))`. Bingo analysis (letter frequency, word tails, alphagrams, sub-words) is computed in PHP from `select word, score` (≈27k rows, cursor/lazy) rather than MySQL-specific SQL; extract to `app/Queries/BingoAnalysis` with unit tests (pure, easy to test). Tails sunburst → ECharts `sunburst`; attendance sparkline and letter frequency → ECharts line/bar.

### 5.4 Games admin
- **Entry form** (`GET create`, `POST store`): player + date + N rows (score / opponent / opponent score) + bingo list textarea (`word score` per line or comma separated). Built as controller + `StoreGamesRequest` (array validation `games.*.opponent_id` `exists:players,id|different:player_id`, scores integer, `date` `date_format:Y-m-d`); parsing the bingo list in `ParseBingoList` (Action/Support class, unit-tested). Player pickers use a searchable select (5.6). Remember last date in session; default = most recent Thursday.
- **Store** in a DB transaction: create games, call `MatchGame` for each (find reverse game with same date, mirrored scores, unmatched → set both `matching_game_id`), create bingos.
- **Edit/update**: same matching attempt after save.
- **Destroy**: transaction; null partner's `matching_game_id`; optionally remove that player's bingos for the date (old TODO).
- **Create mirror**: `POST games/{game}/match`.
- Night view: matched games listed once per pair; unmatched listed separately with a "create match" action.

### 5.5 Ratings (`UpdateRatingsForDate` action + `RatingCalculator`)
Port `post_update_ratings`/`Rating::calculate_elo`/`Player::kfactor` faithfully:

- Delete ratings with `date >= $date`; per player/night aggregate games played, games won (tie = 0.5), `total_opponents_ratings`, plus/minus.
- K-factor from complete games played before the date and pre-date rating (<50 games: 30/24/15 below 1800/2000/above; ≥50: 20/16/10).
- `expected_wins = games / (1 + 10^((avgOpp - start)/400))`, `ending = start + k*(won - expected)`, `performance = avgOpp + 400*plusMinus/games`.
- **Round in PHP** before saving; Postgres will reject `'1215.5'` for a smallint, where MySQL silently rounded.
- Improvement: recalculating a date must also recalculate **all later dates in order** (the old code deleted later ratings but only rebuilt one night). Add `ratings:recalculate {--from=}` artisan command and use it from the admin button.
- **Golden test:** seed a handful of historical nights from `import.sql` data into the test DB and assert recomputed ratings equal the imported ones.

### 5.6 Interactive pieces (the only Livewire)
- `PlayerSelect` Livewire/Alpine searchable select (replaces jQuery quickselect + string_score + `/ajax/players`).
- `Admin\BingoSearch` (debounced search, replaces `ajax/bingo_search`).
- `MarkdownPreview` for news/home-page editors (replaces `ajax/markdown`).
- Head-to-head on player page (replaces `ajax/games`).
- Table sorting: client-side Alpine `x-sort`-style small helper or plain server-side `?sort=` links; no tablesorter. Pagination via Laravel paginator (Tailwind views already `@source`d).

### 5.7 Resources
Groups and resources with `sort_order` and up/down moves (swap `sort_order` in a transaction). Optional later enhancement: Livewire `wire:sort`. Uploads: `Storage::disk('local')->putFileAs('resources', $file, $token)`; `url = "file://{$token}/{$originalName}"`; link resources store `https://…` (normalise scheme). Validation: `url` OR file (custom `UrlOrFile` rule/`required_without`). Download: `Storage::download` with the original name; a private group is only hidden from the public page; its files stay downloadable by anyone with the link. Cutover step: copy the old `storage/uploads/*` token files into `storage/app/private/resources/`.

### 5.8 News
Public list/show; admin CRUD with Markdown preview. `fb_album` is read nowhere (kept as data). Date format `d-M-Y` helper becomes `$date->format(...)` / a `Carbon` macro; delete `format_date`.

### 5.9 Pages / About
`pages` already stores Markdown (`home`). Move the hard-coded About copy into a `pages` row (`about`), editable from Housekeeping, so the meeting time/contact list is not code. (Meeting time is settled: 6:15 – 10:00; contacts Julie Kading and Blair Rutter, see Progress section.) Privacy policy: new `pages` row `privacy`.

### 5.10 Word lists
Stem pages: for each letter A-Z, `Word::where('word_list_id', WordList::current()->id)->where('alphagram', alphagram($stem.$letter))`. Single query with `whereIn('alphagram', …)` grouped in PHP. `Word::alphagram()` helper (sorted letters) replaces `alphabetize_word`. Add `app:words:import` later if lists need refreshing (old `alphagram` task is obsolete: alphagrams are imported).

### 5.11 Housekeeping
Bingo CSV via `response()->streamDownload` + `fputcsv` (fixes the old broken filename when no bingos). Home page editor. No SQL backup (see 0).

### 5.12 Things deliberately not ported
Bootstrap 2/LESS, jQuery plugins, Highcharts, fancybox, Facebook SDK/Like button/album fetch, Laravel 3 `docs` bundle, language packs, `Gameform` pseudo-model, `BaseModel` validation, `helpers.php` (replaced by model methods, Blade components and Carbon), `make_color` (ECharts palettes), `rwords`, `paragraphs` (Str helpers), Makefile asset pipeline, Travis config.

---

## 6. Validation, authorization, errors
- Every write has a Form Request; `authorize()` returns true (all authenticated users are admins, enforced by `auth` middleware). If roles ever appear, add Policies then.
- Custom rules via `artisan make:rule`: `UrlOrFile`, `BingoList`.
- Custom 404/500 views: `resources/views/errors/404.blade.php` and `500.blade.php` inheriting the layout.
- Use `abort_unless`/route-model binding instead of `find()`+null checks.
- Dates in query/path validated; never trust `?year=`.

## 7. Auth implementation
`LoginController` (create/store/destroy), `PasswordResetController`s (or one controller each for link/request and reset) using `Password::sendResetLink/reset`, `AccountController`. `app:create-admin {email?}` using Laravel Prompts (create or reset password). `DatabaseSeeder` creates a local dev admin only when `app()->isLocal()`. Remove default "Test User" seeding of fake data from production path. Feature tests: login success/failure/throttle, logout, guests redirected from `/admin/*`, reset flow with `Notification::fake()`.

## 8. Postgres porting checklist (raw SQL in old code)
`YEAR(date)` → `whereYear`; `IF(a,b,c)` → `CASE` or `COUNT(*) FILTER (WHERE …)`; `CONCAT` ok in PG; `RAND()` → `inRandomOrder()`; `SIGN()`, `LENGTH/REPLACE/REVERSE/RIGHT` exist but tails/letters move to PHP; backtick quoting → none; integer division (`COUNT/2`) → `/ 2.0`; strict `GROUP BY`; `AVG()` returns numeric strings → cast/round; boolean literals `true/false`; `DISTINCT date` ordering; HAVING on aliases not allowed (use subquery/`whereRaw`). Prefer the query builder; keep any raw fragment in `app/Queries` with tests.

## 9. Performance
Eager load (`with('player','opponent')`), `Model::preventLazyLoading(! app()->isProduction())` in `AppServiceProvider`, cache expensive stats pages per year (`Cache::remember`, flush on game/bingo/rating writes via model events or an observer), `Model::shouldBeStrict()` in non-production.

## 10. Testing (pragmatic)
Test the parts with logic and risk; skip trivial CRUD:
- Unit: `ParseBingoList`, `RatingCalculator`, `BingoAnalysis`, `Word::alphagram`, k-factor.
- Feature: game entry + auto-matching + spread, delete game nulls partner, rating recalculation (golden data), auth + route protection, news visibility (inactive/guest), resources download (files in private groups stay public), each public page returns 200 with factory data, old-URL redirects.
- Factories with states: `Game::matched()`, `Bingo::phoney()`, `News::inactive()`, `Resource::file()/link()`, `ResourceGroup::private()`.
- Tests run on Postgres (same as Sail/CI) via `RefreshDatabase`.

## 11. Phases (all committed straight to `main`)

0. **Tooling** (done): CI, Larastan, `phpstan.neon`, ECharts, indexes, strict models in `AppServiceProvider`.
1. **Foundation** (done): models/factories/seeders, nav + flash + shared components (section 3), error pages, `Page` + `pages.show`, About/Privacy pages.
2. **Legacy import** (done, section 13): `legacy` connection, importer classes, `app:import-legacy` and `app:import-words` commands, optional `mysql-legacy` compose service, fixtures + tests. Built early so every later phase develops against real data and the cutover can be rehearsed repeatedly.
3. **Auth** (done): login/logout/reset/account, `app:create-admin`, admin route group + empty admin dashboard redirect, tests.
4. **Public read-only** (done): Home, News, Resources + downloads, Word lists, About.
5. **Statistics**: Players (index/show/sub-pages/versus), Club, Game-night summary, Bingo statistics, ECharts setup (`resources/js/charts/*`, one Blade `<x-chart>` component), year picker.
6. **Admin CRUD**: Players, News (+ preview), Resources/Groups (+ upload + ordering), Bingos (+ search).
7. **Games & ratings**: entry form, matching, edit/delete, night view, rating recalculation + artisan command, golden test.
8. **Housekeeping & cutover**: CSV export, home page editor, old-URL redirects, then the cutover runbook in 13.6 (final import, uploads, admins, smoke test, DNS/deploy via the Laravel Cloud skill), then archive `master`.

Each phase: run `vendor/bin/sail bin pint --dirty --format agent`, `vendor/bin/sail artisan test --compact` (narrow), and PHPStan before opening the PR.

## 12. CI pipeline

Added now (no app code needed):

- `.github/workflows/ci.yml` runs on every PR to `main` and on pushes to `main`:
  - **Code style**: `vendor/bin/pint --test` (Laravel Pint, default Laravel preset).
  - **Static analysis**: `vendor/bin/phpstan analyse` (Larastan, level 6 to start; raise toward 8 as code lands).
  - **Dependencies**: `composer validate --strict`, `composer audit`.
  - **Frontend**: `pnpm install --frozen-lockfile` + `pnpm run build` (catches Vite/Tailwind errors and broken Blade-referenced assets).
  - **Blade/template compile check**: `php artisan view:cache` (fails on Blade syntax errors).
  - **Tests**: PHPUnit against a **Postgres 18** service container (matches Sail), via `php artisan test --compact`.
  - Concurrency group cancels superseded runs; Composer and pnpm caches enabled.
- `phpstan.neon`: Larastan extension, `app/`, `database/`, `routes/`, level 6.

Consider adding branch protection requiring the three jobs (`style`, `static-analysis`, `tests`).

---

## 13. Legacy data migration (MySQL → Postgres)

Needed at cutover to pick up everything entered since the last dump, and rehearsable any number of times before that. The source is either **an SQL dump file** or **a live MySQL Docker instance**; both feed one code path.

The existing `import.sql` is a one-off, hand-converted Postgres script: it cannot be re-run against fresh data. The new command replaces it for cutover; `import.sql` stays (gitignored) as a **reference** to compare against.

### 13.1 Design

- Always **read from a MySQL connection named `legacy`** (`config/database.php`, env `LEGACY_DB_HOST/PORT/DATABASE/USERNAME/PASSWORD`; unset in production after cutover). Charset `utf8mb4`: the old tables are `latin1` (really cp1252, so `®` and en dashes are present) and MySQL converts on read.
- **Live Docker instance**: point `LEGACY_DB_HOST` at it (e.g. `host.docker.internal` + its published port; `extra_hosts` is already in `compose.yaml`, or join its Docker network).
- **Dump file** (implemented): the `mysql-legacy` service in `compose.yaml` (profile `legacy`, `mysql:5.7` to match production's 5.7.42, forced to `linux/amd64` because 5.7 has no arm64 image) imports every `*.sql` in `database/legacy/` on boot. Put the dump at `database/legacy/legacy.sql` (gitignored, so it never gets committed). Data lives in tmpfs, so **each (re)start re-imports the dump**: replace the file and run `docker compose --profile legacy up -d --force-recreate mysql-legacy`. Reachable from Sail as host `mysql-legacy`, port 3306 (from the Mac on `localhost:53306`); credentials come from the `LEGACY_DB_*` variables in `.env.example`. Read the data with `--default-character-set=utf8mb4`, otherwise `®` shows as a replacement character in a terminal. `pdo_mysql` is present in the Sail image (verified).
- Why not parse the dump in PHP or convert it to Postgres SQL: MySQL dumps use MySQL-only syntax, escapes, and zero dates; letting a real MySQL read them is the least fragile route.
- Code layout (`app/Support/LegacyImport/`): `LegacySource` interface (returns iterables of row arrays per old table), `MySqlLegacySource`, one importer per target table, a `Transformer` per table (pure, unit-tested), and `ImportReport`. `app/Console/Commands/ImportLegacyData.php` wires them. Tests use an in-memory `LegacySource`, so CI needs no MySQL.

### 13.2 Command

`php artisan app:import-legacy`

| Option | Meaning |
|---|---|
| `--dry-run` | Do everything inside the transaction, print the report, roll back. |
| `--force` | Skip the "this will wipe players/games/bingos/ratings/news/pages/resources" prompt. |
| `--admins=20,29,39,73,88` | Old player ids to create as admin `users` (default from `config/scrabble.php`). News authors are always created (FK). |
| `--uploads=/path/to/old/storage/uploads` | Copy referenced upload files into `storage/app/private/resources/<token>`; fail if a `file://` resource has no file (checked in `--dry-run` too). |
| `--source=legacy` | Connection name (default `legacy`). |

Behaviour:
1. Pre-flight: target migrated, `legacy` reachable, expected old tables/columns present (fail with a clear message otherwise).
2. One Postgres transaction. Truncate the legacy-owned tables (`ratings, bingos, games, news, resources, resource_groups, pages, players`) with `RESTART IDENTITY CASCADE`. **Never truncate `users`**: insert missing admins only, never overwrite a password an admin has since set. Word lists/words are untouched unless `--words`.
3. Load in FK order, chunked (`DB::table()->insert` in batches of ~500, source read with `cursor()`): players → users → games → bingos → news → pages → ratings → resource groups → resources → (words). Original ids are preserved; sequences are reset afterwards with `setval`.
4. Print the report; exit non-zero if verification fails (13.4).

### 13.3 Transformations

| Old → new | Rule |
|---|---|
| `players` | Drop `password`, `naspa_id`, `naspa_rating`. `email ''` → `NULL`; trim names (old data has trailing spaces, e.g. `Debra `); case-insensitive duplicate emails → keep first, null the rest, report. Zero/NULL timestamps → fall back to now. |
| `users` (admins) | From players in `--admins` plus all `news.author_id`s. `name` = `firstname lastname`; `email` required and unique (fail loudly if a chosen admin has none); password = random, hashed, unusable. Existing user (same id or email) → skip. |
| `games` | `matching_game` `0` → `NULL`, column renamed `matching_game_id`. Recompute `spread = player_score - opponent_score`, report mismatches with the stored value. Skip rows whose player/opponent is missing (report). Insert with `matching_game_id` null, then a second pass sets partners; a dangling or non-reciprocal partner is re-paired by (date, swapped players, swapped scores) or set `NULL`; every repair is reported. |
| `bingos` | `valid` → `is_valid`; `NULL` (old column was nullable; the 2026-11-28 dump has none, the live data may) → recompute against `WordList::effectiveOn(bingos.date)`. `word` lowercased. Skip rows with a missing player. |
| `news` | `active` → `is_active`; `date` datetime → date (truncate the time); `fb_album` `''`/`'0'` → `NULL`; author must exist in `users`. |
| `pages` | `url` → `uri`; `/` or empty → `home`; add timestamps. |
| `ratings` | `kfactor` → `k_factor`, `total_opp_ratings` → `total_opponents_ratings`; `date` is already a date (zero date → `NULL`); skip rows whose player is missing (the known case: player 146). |
| `resourcegroups` → `resource_groups` | `title` → `name`, `private` → `is_private`. |
| `resources` | `resourcegroup_id` → `resource_group_id`, `active` → `is_active`, NULL description → `''`; `file://token/name` URLs kept as-is (5.7). |
| `validwords` → *(not imported)* | Superseded by `app:import-words` and the word files in `upgrade-data/` (they are supersets of the old `wow24` list, and playability is dropped). |

### 13.4 Verification and report

After loading, the command prints a table and fails on any unexplained difference:
- Source vs target row counts per table, with each skipped/repaired row listed and its reason (an allow-list for known cases, e.g. rating row for player 146).
- Checksums: `SUM(player_score)`, `SUM(spread)` and `COUNT(*)` per year on `games`; `COUNT(*)` and `SUM(is_valid::int)` on bingos; `SUM(ending_rating)` on ratings.
- Integrity: every game has a reciprocal partner or none; all FKs valid; no duplicate emails.
- Encoding spot check: counts rows containing `®`, `–` and accented characters on both sides.
- **Reference comparison** (development only): load `import.sql` into a scratch schema and diff per-table checksums against the command's output to prove the new importer reproduces the hand-converted data.

### 13.5 Tests

- Unit tests for each `Transformer` (zero dates, blank emails, `0` partners, NULL `valid`, `/` page url).
- Feature test: command against an in-memory `LegacySource` fixture with deliberately bad rows (dangling partner, missing player, duplicate email, missing upload) asserting the report, repairs, `--dry-run` rolling back, and idempotence (running twice gives identical data and keeps an admin's changed password).
- Not run in CI: a manual smoke test against a real dump (`--dry-run`) before each rehearsal.

### 13.6 Cutover runbook

1. Rehearse on staging with a fresh dump or the live instance (`--dry-run`, then real), at least twice, and spot-check the site.
2. Announce a freeze: no game entry on the old site (put it in maintenance mode, or just agree a window; it is a weekly club, so Friday-Wednesday is quiet).
3. Make the final source available: take a new dump into `mysql-legacy`, or point `LEGACY_DB_*` at the live MySQL.
4. Copy the old `storage/uploads/` directory somewhere readable.
5. On the target environment: `php artisan migrate --force` (empty DB), then `php artisan app:import-legacy --force --admins=20,29,39,73,88 --uploads=…`, then load the word lists: `app:import-words nwl2018 upgrade-data/nwl2018.txt --effective=2019-03-01`, likewise `nwl2020` (2021-01-06) and `wow24` (2024-01-01). Do the words **before** the import if any old bingo has a `NULL` validity.
6. Check the report is clean; `app:create-admin` (or the reset flow) to give each admin a password; review the home page copy.
7. Smoke test: home, players, a player page and chart, club stats, bingo stats, a news item, a resource download, login, enter and delete a test game (then remove it), recalculate the latest night's ratings.
8. Switch DNS; keep the old site read-only for a week; unset `LEGACY_DB_*`; archive `master`.

Rollback: before DNS switches nothing changes for users, so re-run the import. After switching, any new data lives only in Postgres; roll back by pointing DNS back to the old site and discarding the new data (accept that games entered in between would be lost, so keep the window short).

## 14. Risks & watch-outs
- Dual-row game model (each game stored from both players' perspectives): every "total games" figure divides by two; keep one tested place for this.
- Orphan/inconsistent legacy data now trips FKs (import already patches several; re-verify after any re-export).
- Postgres strictness will surface hidden type issues the old MySQL tolerated (zero dates, silent rounding).
- News bodies contain raw HTML + Markdown mixes; verify rendering on all 40+ items before switching `html_input` to `strip`.
- Highcharts → ECharts: visual parity is approximate for the sunburst; acceptable by decision.
- `scrabble.current_year` is evaluated at config-cache time; prefer `now()->year` in code.
