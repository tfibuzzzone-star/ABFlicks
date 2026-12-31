# 00 Start here: ABFlicks in plain words

For anyone, no technical knowledge needed. Checked against the code on 31 December 2026. Every time is **India time**.

1. [What ABFlicks is](#1-what-abflicks-is)
2. [Where the code is](#2-where-the-code-is)
3. [What it is built with](#3-what-it-is-built-with)
4. [Sizes: posters, rows and pictures](#4-sizes-posters-rows-and-pictures)
5. [Outside services (APIs)](#5-outside-services-apis)
6. [How each automatic task works](#6-how-each-automatic-task-works)
7. [The daily timetable](#7-the-daily-timetable)
8. [What still needs a person](#8-what-still-needs-a-person)
9. [Known faults](#9-known-faults)
10. [What is not in this repository](#10-what-is-not-in-this-repository)
11. [Word list](#11-word-list)

---

## 1. What ABFlicks is

ABFlicks is a Telugu cinema website, **abflicks.com**. It shows films in cinemas, upcoming films, what is on streaming, reviews, box office and news.

| Part | What it is | State |
|---|---|---|
| Website | The main product | Live |
| iPhone app | Shows the same films and dates | Works on a simulator; not in the App Store |
| OTT app | A small streaming player with a free sample film | Live at `/ott` |
| Booking demo | Practice seat booking, no real tickets or money | Demo |

The idea in one line: **outside services give the facts → timers collect them → WordPress stores them → the website and the app show them.**

```
 TMDB, YouTube, news feeds          WordPress (abflicks.com)            People
 ─────────────────────────   ──►   ────────────────────────   ──►   ─────────────
   facts and pictures               stores films, stories            website
 Claude tasks, editors      ──►     timers keep it fresh     ──►     iPhone app
```

## 2. Where the code is

| I am looking for | Open this folder |
|---|---|
| Homepage and film pages | `website/plugins/abflicks-home/` |
| All other website features (37 plugins in total) | `website/plugins/` |
| Overall look of the older pages | `website/theme/` |
| Text of pages and stories | `website/content/` |
| Saved films, people, reviews, box office | `website/catalog/` |
| iPhone app | `ios/` |
| OTT app, booking demo, site checker | `apps/` |
| Instructions for the Claude news and cinema tasks | `automation/` |
| Design rules | `design/` |
| Build a test copy of the website | `rebuild/` |
| Automatic checks | `tests/` |
| Small helper scripts | `tools/` |
| Guides like this one | `docs/` |
| Old plans and the first homepage draft; nothing uses them | `archive/` |

Inside the homepage plugin, `website/plugins/abflicks-home/`:

| File | Job |
|---|---|
| `inc/data.php` | Chooses films for In cinemas, Counting down, New on streaming |
| `inc/next.php` | Chooses news, top rated, trailers, genres, stars |
| `inc/next-template.php` | Puts the homepage together |
| `inc/film.php`, `inc/film-template.php` | Film pages |
| `inc/app.php` | Sends the data to the iPhone app |
| `inc/settings.php` | The Settings > ABFlicks Home screen |
| `assets/next.css` | Sizes, colours and spacing |
| `assets/lit.js`, `assets/lit.css` | Picture effects: depth, light, film grain |

## 3. What it is built with

| Technology | What it does here |
|---|---|
| WordPress 7.2 | The system that runs the website and its admin screens |
| PHP 8.4 | The language of the website's own code |
| MariaDB 11.8 | The database: films, people, stories |
| HTML, CSS, JavaScript | What the visitor's browser shows |
| WebGL | Draws the picture effects |
| WordPress.com | The company that hosts the site |
| Swift and SwiftUI | The iPhone app (iOS 17 or newer) |
| WidgetKit | The countdown widget on the iPhone |
| Node.js, React, TypeScript | OTT app and booking demo |
| Docker | Runs a private test copy on a computer |
| Claude scheduled tasks | Write news and update the cinema list |

## 4. Sizes: posters, rows and pictures

### Posters seen at once

Part of the next poster always shows, so people know they can swipe.

| Screen width | Small posters seen | Wide cards seen | Side margin | Gap |
|---|---|---|---|---|
| Under 360 px, small phone | 3.37 | 1.51 | 16 | 10 |
| 360–599 px, phone | 3.37 | 1.51 | 20 | 12 |
| 600–1099 px, tablet | 5.37 | 2.51 | 32 | 16 |
| 1100–1499 px, laptop | 7.37 | 3.37 | 40 or more | 20 |
| 1500 px and wider | As many as fit; each 150 px | As many as fit; each 352 px | Centred | 20 |
| **iPhone app** | **3.25** | – | 20 | 12 |

**How a poster's width is worked out:**

`(screen width − left margin − whole posters × gap) ÷ posters seen`

Example, a 393 px phone: `(393 − 20 − 3 × 12) ÷ 3.37 = 100 px` wide, so 150 px tall. In the iPhone app it is about 104 × 156.

To change it: `assets/next.css`, lines 3 to 9, for the website; `ios/App/Parts.swift`, `PosterRow`, for the app.

### Shapes

| Item | Shape (width : height) |
|---|---|
| Film poster | 2 : 3 |
| News card | 7 : 5 |
| Trailer card | 16 : 9 |
| Countdown card | 3 : 4 |
| Star photo | Circle, 120 px at most |

### Films in each homepage row

If a row has fewer than its smallest number, **the whole row is hidden**.

| Row | Smallest | Largest |
|---|---|---|
| In cinemas | 4 | 12 |
| Latest news | 2 | 8 |
| Top rated by critics | 5 | 10 |
| Counting down (upcoming) | 1 | 6 |
| New on streaming | 4 | 12 |
| Stars | 4 | 14 |
| Essential Telugu films | 4 | 14 |
| Trailers | 2 | 8 |
| Browse by genre | 4 | 8 |

### Picture files

TMDB posters are saved 780 px wide and wide pictures 1280 px. Visitors get smaller copies that fit their screen.

## 5. Outside services (APIs)

An API is a way for one computer to ask another for information.

| Service | What we use it for | Key needed? |
|---|---|---|
| **TMDB** | Film details, release dates, posters, cast, and which streaming service has a film | Yes, free token |
| **YouTube** | Trailers, and new videos from official studio channels | No; an optional key helps find channels |
| **Google News** | Finding news topics and reviews | No |
| **Bing News** | Finding reviews | No |
| **Bollywood Hungama** | Review headlines | No |
| **123telugu** | Review drafts | No |
| **BoxOfficeWala** | Daily box office charts | No |
| **OpenAI, Gemini or Groq** | Optional: help the WordPress newsroom write | Yes, one of them; none in template mode |
| **Claude** | The scheduled news and cinema tasks | The owner's Claude account |
| **Jetpack** | Makes pictures the right size | Connected to WordPress.com |
| **Google Fonts** | Lettering | No |
| **GitHub** | Keeps this code; runs the site checker | Token for the checker |
| **Razorpay** | Booking demo, test mode only | Test key |

Our own site also has an address the iPhone app reads: `https://abflicks.com/?abflicks_app=home`.

Keys are typed into the website's admin screens and are **never** kept in this code. Where each one goes: [document 07](07-TECHNICAL-SPECIFICATION.md).

## 6. How each automatic task works

### Articles (news)

There are **two** newsrooms. They work separately.

**A. Claude writes stories.** Every hour from 07:03 to 21:03, and once more at 09:37.

1. Looks for stories from the last 48 hours (the 09:37 run: 24 hours).
2. Keeps a story only if the film's own team said it, or two large national or international outlets reported it.
3. Skips anything the site already covered.
4. Writes 300 to 500 words of its own, with links to the sources.
5. Adds a picture and the right category.
6. **Publishes it by itself.**

**B. The website writes short stories.** Every hour, if switched on in Settings > TFIBuzzZone Newsroom.

1. Checks official studio channels on YouTube, news topics and TMDB.
2. Keeps only new (under 48 hours) and official items. Refuses rumours, leaks and fan videos.
3. Refuses a story covered in the last 36 hours.
4. Writes it from a template, or with an AI service.
5. With a picture it is **published by itself**; without one it stays a draft.

A new story reaches the homepage about 30 seconds after it is published.

*Code: `automation/scheduled-tasks/` (A) and `website/plugins/tfbz-official-news/` (B).*

### OTT streaming

Every day from 03:15.

1. Goes through every film in the catalogue, 30 each minute, until all are done.
2. Asks TMDB which services have it in India. TMDB gets this from JustWatch.
3. Counts subscription, free and with-ads services. Ignores rent and buy.
4. Saves the service, and the digital date when TMDB has exactly one.
5. **Goes live by itself.** Anything an editor typed is never overwritten.

"New on streaming" shows the latest Telugu films whose streaming date has arrived, newest first.

*Code: `website/plugins/tbz-tmdb-artwork/tbz-tmdb-artwork.php`.*

### In cinemas

The homepage reads a list in **Settings > ABFlicks Home**, one film on each line:

`Title | first day | last day | ticket link | poster link`

1. A film appears on its first day and goes away after its last day, by itself.
2. If the last day is left empty, it shows for 28 days.
3. After the list come films the catalogue marks as now showing, or released in the last 29 days.
4. **An editor must keep the list up to date.** See [Known faults](#9-known-faults), number 1.

*Code: `website/plugins/abflicks-home/inc/data.php`.*

### Upcoming films

Every day at 06:00, if switched on in Tools > TFIBuzzZone TMDB.

1. Asks TMDB for Telugu films opening in Indian cinemas in the next 90 days.
2. Compares the dates with the last list.
3. Puts new films and changed dates into one **private draft**.
4. **Does not go live by itself.** An editor checks the draft and updates the film.

"Counting down" then shows dated Telugu films that have a poster, soonest first. The number of days is worked out at every visit.

*Code: `website/plugins/tfibuzzzone-tmdb/daily-import.php`.*

### Posters, box office and reviews

| Task | How it works | Goes live by itself? |
|---|---|---|
| Posters | When started, 10 films a minute get a poster from TMDB. Existing pictures are never replaced | Yes |
| Box office | Hourly: BoxOfficeWala charts, and an approved feed if one is set. Editors can also type figures | Yes, with the source's name |
| Review headlines | Every 5 minutes | Yes, as links |
| 123telugu reviews | Hourly | No, a draft |
| Finding critic reviews | Hourly | Only scores clearly marked in the page |

The exact rules are in [document 09](09-AUTOMATION.md).

## 7. The daily timetable

| Time | Task | Run by |
|---|---|---|
| **03:15** | OTT streaming check, until every film is done | Website |
| **06:00** | Upcoming films and dates | Website, if switched on |
| **07:03 to 21:03**, hourly | News stories | Claude |
| **07:43** | In cinemas update (older homepage only) | Claude |
| **09:37** | Daily news stories | Claude |
| Every hour | Website newsroom | Website, if switched on |
| Every hour | Box office, reviews | Website |
| Every 5 minutes | Review headlines | Website |
| When more than 5 minutes old | Homepage rows refresh | Website |
| Every 6 hours | Site checker, emails a report | Host timer, if set up |

**Two things to know**

- **Website timers need visitors.** WordPress looks for due tasks when somebody opens the site. With no visitors, a task waits for the next visit, so it can run late.
- **Claude tasks do not need visitors.** They run from the owner's Claude account, and stop if that account or its WordPress connection stops.

## 8. What still needs a person

| How often | Job |
|---|---|
| Every day | Check the upcoming-dates draft; read the new stories |
| Every Friday | Update the cinema list in Settings > ABFlicks Home |
| Every week | Add reviews and box office for new films |
| Every month | Make a backup, install updates, look for broken pages |

## 9. Known faults

1. **The 07:43 cinema task updates the older homepage, not the one visitors see.** Until it is changed, only an editor's list keeps "In cinemas" right. If fewer than 4 films are left, the row disappears.
2. **Three newsrooms can cover the same day** (Claude hourly, Claude daily, website). Each checks for repeats, but one Claude task would be simpler.
3. **The website newsroom can publish many near-identical event clips.** On 31 December, seven of the eight homepage stories were about one event.
4. **Nobody is told if the site goes down.** Jetpack's downtime alert was off on 22 December.
5. **The picture effects are not on the live site.** Live has version 1.8.5 of the homepage plugin; this code is 1.9.0.

## 10. What is not in this repository

| Missing | Why |
|---|---|
| Passwords and keys | Anyone who can open the code could use them |
| The database (users, votes, drafts) | It holds people's details |
| About 3,600 pictures | Too large; mostly owned by film studios |
| Plugins made by other companies | Their makers supply them; the list is in `website/config/plugins.json` |
| The sample film for the OTT app, 45 MB | Too large; free from blender.org |
| The original main file of the Smart Article plugin | The live site does not show it. A rewritten one is here; see its [README](../website/plugins/abflicks-smart-article/README.md) |

So this code rebuilds the site and its public content. An **exact** copy also needs a backup from the host: [document 12](12-LIFT-AND-SHIFT.md).

## 11. Word list

| Word | Meaning |
|---|---|
| Repository | The folder on GitHub that holds all the code |
| Plugin | A part added to WordPress that gives it one feature |
| Theme | The part of WordPress that decides the look |
| API | A way for one computer to ask another for information |
| Key or token | A secret password for an API |
| Cron, scheduled task | A job that starts by itself at a set time |
| Draft | Saved, but visitors cannot see it |
| Live | Visitors can see it |
| px | A pixel, one dot of the screen |
| OTT | Films watched over the internet, such as Netflix or Aha |

**Next:** to try the whole website on your own computer, follow [document 11](11-REBUILD-FROM-ZERO.md).
