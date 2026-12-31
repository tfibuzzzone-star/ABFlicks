# 04 Functional specification (FSD)

What each feature does. "Today" always means the date in India.

## F1 Homepage

| No. | Rule |
|---|---|
| F1.1 | Slides: Varanasi, Kalki, Pushpa 2, Salaar. The list is `abflicks_home_hero()` in `inc/data.php`. It also holds Baahubali 2, which `inc/next-template.php` leaves out because its picture is too small; pictures in `assets/img/hero-*.webp` |
| F1.2 | In cinemas: a film shows from its first day to its last day, both included. Newest first |
| F1.3 | News: the 8 newest published stories that have a picture |
| F1.4 | Top rated: verified critic reviews only; 3 or more; average 2.5 of 5 or better; Telugu; best first; 10 films |
| F1.5 | Counting down: two chosen films (January 12 Vidudala, Kaaka) and the next dated Telugu films with a poster; past dates never show |
| F1.6 | New on streaming: Telugu, streaming date today or earlier, with a poster; newest first; 12 |
| F1.7 | Stars: four fixed (Prabhas, Naga Chaitanya, Nani, Shruti Haasan), then actors with most films whose photo was checked |
| F1.8 | Trailers: newest films with a YouTube trailer and a real wide picture; 8. Stretched posters are never used |
| F1.9 | Genres: the 8 biggest; each shows a different film |
| F1.10 | A row below its minimum is hidden. Minimums are in document 08 |
| F1.11 | If a data source fails, the last good row stays |
| F1.12 | A welcome screen shows once to each new visitor; can be switched off in Settings > ABFlicks Home |
| F1.13 | Picture effects (version 1.9.0): depth, light and film grain on the big picture, and each poster's colour behind its row. They never move the layout. Weak phones, data saver and Reduce Motion keep the plain picture. Can be switched off in Settings > ABFlicks Home. A new big picture `hero-NAME.webp` needs its `depth-NAME.jpg`, made with `tools/make_depth.swift` |

## F2 Film page

| No. | Rule |
|---|---|
| F2.1 | A section without data is hidden. "Where to watch" says no service is listed, when that is true |
| F2.2 | Critic score needs 5 verified reviews; single reviews show from the first |
| F2.3 | Audience score shows from 10 votes |
| F2.4 | Up to 5 related stories; up to 12 films by the director; up to 12 similar films (two shared genres first, then any) |
| F2.5 | Films that can be played on the site use the older page, which has the player |
| F2.6 | Trailers open in a panel; without scripts the link opens YouTube |

## F3 Poster shown for a film

First one found: poster given in the list → the film's own picture → the saved list in `inc/posters.php` → the poster address in the film record. YouTube stills are never used as posters.

## F4 Search and My List

Search opens from the top or bottom menu and uses WordPress search. My List is saved in the visitor's browser: no sign-in, and it does not move to another device. The app search returns Telugu films only: exact name, then names starting with the words, then newest.

## F5 Film status

| Status | Rule |
|---|---|
| Streaming | Has a service, and the streaming date has passed or is unknown |
| In cinemas | A film out within the last 29 days, or marked now playing and already released |
| Coming soon | Release date after today |

Some dates are corrected in code: `tfbz_release_listing_date()` in `tfbz-central-catalog/discovery.php`.

## F6 Ratings, box office, imports, news

All rules are in [document 09](09-AUTOMATION.md), sections 1 to 8.

## F7 Reader votes

One vote for each signed-in reader and film, kept in `tfbz_reader_votes`; a new vote replaces the old one. New sign-ups are switched off on the site today, so few people can vote.

## F8 Catalogue

Film archives show 30 films on a page. Films can be browsed by year, language, genre, actor and director. Pages for merged duplicates send visitors to the kept film.

## F9 OTT app at `/ott/`

React app served by `tbz-ott`: featured film, free films, languages, player, My List, and a "vault" of classics. The only bundled film is Big Buck Bunny.

## F10 Booking demo at `/tbz-app/`

Choose film, show and seats, with a 3D seat view. Seats are held for a short time, then freed. **It is a demo: no payment, no real ticket.**

## F11 Games and tools

`/games/` quiz and puzzles; `/games/framebreak/` browser game; `/tools/` a document scanner that works inside the visitor's browser (English text reading).

## F12 iPhone app

Home, Dates, Search, My List and film pages; widgets; a reminder on release day. It reads the app feed (document 07). My List stays on the phone. Details: `ios/README.md`.

## F13 Admin

| Screen | For |
|---|---|
| Settings > ABFlicks Home | Cinemas list, switch new pages on or off, welcome screen, picture effects, preview |
| Settings > TFIBuzzZone Newsroom | News on/off, sources, topics, writer, keys |
| Settings > TFIBuzzZone Central Catalog | Catalogue |
| Tools > TFIBuzzZone TMDB | Token, daily import on/off |
| Tools > TMDB Historical Backfill | Old films |
| Tools > TFIBuzzZone Source Sync | Box office feed |
| Tools > Movie Reconciliation | Matching films with TMDB |
| Tools > OTT Series Backfill | Streaming |
| Tools > TFIBuzzZone Critics | Critic coverage |
| Tools > TFIBuzzZone Data Health | Missing data |
| Tools > TFIBuzzZone Audit | Site audit |
| Movies, People, Critic Reviews, Box Office Reports | The records |
