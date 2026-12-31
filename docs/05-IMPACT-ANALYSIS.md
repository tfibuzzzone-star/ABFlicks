# 05 Impact analysis

## What depends on what

| If this stops | Visitors see | Admin effect | How bad |
|---|---|---|---|
| `abflicks-home` | The older homepage and film pages | – | Medium |
| `tfbz-film-universe` | No films or people at all | Records hidden, not deleted | **Critical** |
| `tfbz-catalog-foundation` | No year, actor or director pages | – | High |
| `tfbz-central-catalog` | No streaming, ratings or cinemas from the catalogue; empty rows hide | No TMDB sync | **Critical** |
| `tfbz-reporting-records` | No reviews or box office | Records hidden | High |
| `tfbz-film-credits`, `tfbz-film-reporting` | Film pages lose cast or box office | – | Medium |
| `tbz-tmdb-artwork` | Old films keep posters; new ones may have none | OTT stops updating | Medium |
| `tfbz-official-news` | Old stories stay | No automatic news from WordPress | Medium |
| `tfbz-hourly-source-sync` | Box office charts and review headlines go | – | Medium |
| Jetpack or its image service | Pictures missing or slow | No statistics | High |
| TMDB | Nothing at first; new data stops | Imports fail and try again | Low at first |
| WP-Cron | Everything grows old | Tasks overdue | High |
| The theme | Older pages lose their look; home and film pages keep theirs | – | High |

## If you change…

| Change | Also check | Go back by |
|---|---|---|
| Homepage styles | Film page (shares colours), 7 widths, iPhone app is not affected | Reinstall the earlier plugin |
| Shape of saved home rows | Raise `ABFLICKS_HOME_ROWS` or `ABFLICKS_NEXT_SHAPE`, or old rows break the page | Same |
| Shape of saved film details | Raise `ABFLICKS_FILM_SHAPE` | Same |
| App feed | The iPhone app and widgets. Add fields; never rename or remove | Same |
| Words or classes in the older film page | `inc/film.php` **reads** that page to find reviews, services and money. A renamed heading can silently empty a section | Restore the older plugin |
| A film's web address | Fixed lists in `inc/data.php` and `inc/next.php`; page links; search engines | Change it back |
| A page's number | Templates, `tfbz-linked-critics` (page 859), box office pages 11 and 119 | Restore the database |
| Domain | News timer, Claude prompts, app address, Jetpack | DNS back to the old host |
| PHP version | All plugins | Choose the old version |
| Theme folder name | Saved templates belong to that exact name | Rename back |

## Known risks

| Risk | Effect | Advice |
|---|---|---|
| Two sets of tasks publish news | Repeated stories | Keep one |
| The cinemas task edits the older homepage | New homepage can be out of date | Update Settings > ABFlicks Home |
| Most films have thin data. On 22 December 124 of 2,424 had a running time and 594 had cast | Short film pages | Run the TMDB sync in order of popularity |
| Film pages hide TMDB's name and links (`inc/clean.php`) | TMDB's terms ask sites using its data to credit it | **Owner should add a credit**, for example on the About page, and read TMDB's current terms, including for commercial use. Streaming data also needs JustWatch named |
| Posters and stills belong to studios | Take-down requests | Keep the copyright page working |
| Several published pages have "draft" or "preview" in the address | Look unfinished; can appear in Google | Make them private after a check |
| No uptime alarm on 22 December | Nobody is told if the site is down | Turn on Jetpack Monitor |
| Dates and lists written into code (heroes, essential films, some release dates) | Grow old | Review every three months |

## Before any release

1. Back up the database and uploads.
2. Try it on the test copy; run `bash rebuild/check.sh`.
3. Look on a phone and a computer.
4. Release at a quiet hour; one person only.
5. Run `bash rebuild/check.sh https://abflicks.com`.
6. Keep the previous plugin zip for a month.
