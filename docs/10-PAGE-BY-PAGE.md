# 10 Page by page

For the full list with blocks, shortcodes and saved files see [reference/pages.md](reference/pages.md).

**How a page is found.** WordPress matches the address to a page or record, picks a template from `website/design/templates/`, and fills it. `abflicks-home` steps in first for `/` and `/movies/NAME/`.

## Main pages

| Address | What it is | Code | Data | If wrong, look at |
|---|---|---|---|---|
| `/` | Homepage | `abflicks-home`: `inc/data.php`, `inc/next.php`, `inc/next-template.php`, `assets/next.css` | Saved rows | Settings > ABFlicks Home; document 13 |
| `/movies/NAME/` | Film | `inc/film.php`, `inc/film-template.php`, `assets/film.css` | Film record, reviews, reports | The film in wp-admin |
| `/movies/` | Catalogue, page 135 | `[tfbz_movie_catalog]`, `[tfbz_movie_years]` in `tfbz-catalog-foundation`; hub in `tfbz-central-catalog/discovery.*` | Film records | Is the film published? |
| `/people/` | People, page 136 | `[tfbz_people]` in `tfbz-film-universe` | People records | Same |
| `/people/NAME/` | Person | Template `single-tfbz_person` | Person, film credits | `tfbz_credits` on the film |
| `/film-year/2026/`, `/film-actor/…`, `/film-director/…`, `/movie-genre/…`, `/movie-language/…` | Lists | Templates `taxonomy-tfbz_film_*`; 30 a page from `tfbz-movie-grid-standard` | Groupings | Save permalinks once |
| `/in-cinemas/` | In cinemas, 5190 | Shared part and script in the page | Catalogue feed | Status rule F5 |
| `/coming-soon/` | Coming soon, 5192 | Same | Same | Release date |
| `/streaming-now/` | New on streaming, 5191 | Same | `ott-catalog` feed | Streaming fields |
| `/upcoming-releases/` | Calendar, 938 | Page script | Catalogue feed | Release date |
| `/box-office/` | Box office, 11 | `[tfbz_live_collections]` in `tfbz-live-records`; daily chart from `tfbz-hourly-source-sync` | Box office reports; BoxOfficeWala | Record and its source |
| `/telugu/telugu-box-office/` | Telugu box office, 119 | Same | Same | Same |
| `/box-office-this-week/` | This week, 1070 | `[tfbz_live_collections]` | Reports | Same |
| `/reviews/` | Reviews, 13 | Page parts and shared parts | Critic reviews | Status `verified`? |
| `/blog/` | Newsroom, 15 | Template `home` | Stories; 12 a page | Document 13, News |
| `/news-wire/` | Headlines from other outlets, 25812 | WordPress RSS blocks in the page; 5 headlines each, no code of ours | 20 outside feeds | Is that outlet's feed address still working? |
| `/YEAR/MONTH/DAY/NAME/` | Story | Template `single`, breadcrumbs, theme patterns | Story | Permalinks |
| `/search-films-and-people/` | Search, 1071 | Page script | Site search | Browser console |
| `/compare-films/` | Compare, 1079 | Page script | Film feed | Browser console |
| `/ott/` | OTT app | `tbz-ott` takes over this address and its sub-pages | Vault table, sample film | Save permalinks once |
| `/tbz-app/` | Booking demo | `tbz-booking` | Its own tables | Save permalinks once |
| `/games/`, `/games/framebreak/` | Games, 160, 164 | `[tfbz_cinema_arcade]`, `[tfbz_framebreak]` | In the plugin | – |
| `/tools/` | Scanner, 22390 | `[tbz_scanner]` | In the browser | `eng.traineddata.gz` present? |
| `/telugu/`, `/bollywood/`, `/hollywood/`, `/analysis/` | News by subject: 8, 9, 10, 14 | Story lists in the page | Categories | The story's category |
| `/varanasi/` | Film special, 568 | Plain page | Typed text | Edit the page |

## Text pages

About 1, Editorial Standards 297, Privacy 298, Terms 924, Cookies 925, Copyright 926, Advertising 927, Contact 928. Edit them in wp-admin.

## Pages that look like leftovers

These are published but are tests or older versions. Check, then make them private:
`/home-v2/`, `/homepage-design-preview/`, `/homepage-soft-glass-study-draft/`, `/homepage-staging-draft-apple-tv-2x/`, `/homepage-ux-draft/`, `/homepage-ux-improvements-draft/`, `/kalki-2898-ad-movie-detail-draft/`, `/tfibuzzzone-desktop-homepage/`.

**Do not delete page 22267.** It is set as the front page and is the fallback homepage.

## Common jobs

| Job | Do this |
|---|---|
| Correct a film | wp-admin > Movies > film > change the field > Update. The page refreshes at once, home rows within minutes |
| Change the cinemas row | Settings > ABFlicks Home > In cinemas > Save |
| Add a streaming date | Film > `ott_release_date` and `ott_platforms` |
| Change a slide | `abflicks_home_hero()` in `inc/data.php`, and a new picture in `assets/img/` |
| Change Essential films | The list of film addresses in `abflicks_home_build()` in `inc/data.php` |
