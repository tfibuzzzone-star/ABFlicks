# 03 Business requirements

Worked out from the plans, the owner's written rules in the task prompts, and what the site does today.

## Goal

One trusted place for Telugu cinema: what to watch now, what is coming, where to stream it, what critics think, what it earned, and the news.

## Who it is for

| Person | Needs |
|---|---|
| Film fan in India, mostly on a phone | What is in cinemas, dates, trailers, OTT |
| Telugu viewers abroad | Streaming service, worldwide box office |
| Trade reader | Box office with a named source |
| Editor | Quick, safe ways to correct data |
| Owner | Low cost, no legal trouble, can move hosts |

## Requirements

| No. | The site must | Priority | Today |
|---|---|---|---|
| BR-01 | Show films in cinemas in Hyderabad with a ticket link | Must | Done; the list is kept by an editor |
| BR-02 | Show upcoming Telugu films with a countdown | Must | Done |
| BR-03 | Show new streaming films and the service | Must | Done, for 8 Indian services |
| BR-04 | Give each film one page: story, trailer, cast, reviews, streaming, box office, news | Must | Done; many older films have little data (below) |
| BR-05 | Show critic scores only from named, linked reviews | Must | Done |
| BR-06 | Show box office only with a source; never guess or add sources together | Must | Done; few records |
| BR-07 | Publish checked Telugu film news every day | Must | Done, through AI tasks |
| BR-08 | Find new releases and date changes automatically | Must | Partly: found daily, saved as a draft for approval |
| BR-09 | Give every film its own poster, never another film's | Must | Partly: some still have none |
| BR-10 | Work well on phones first, then larger screens | Must | Done for home and film pages |
| BR-11 | Search films and people | Must | Done |
| BR-12 | Save films to My List without signing in | Should | Done; kept on that device |
| BR-13 | Offer an iPhone app with the same data | Should | Built and tested in the simulator; not in the App Store |
| BR-14 | Reader ratings | Should | Built; needs 10 votes before a fan score shows |
| BR-15 | Seat booking | Could | Demo only. No real tickets or payments |
| BR-16 | Be rebuilt or moved by people without AI | Must | This repository and documents 11 to 13 |
| BR-17 | Keep passwords and keys out of the code | Must | Done |

## Editorial rules set by the owner

- A story needs two reliable outlets, or an official announcement reported by one.
- Only fresh stories, 48 hours old or less. No gossip, no old-film songs, no unproven claims.
- Headlines say "reportedly" when the claim is only reported.
- The picture must match the story.
- Never invent a date, figure, quote, link or showtime.

## How to tell it is working

| Measure | Check |
|---|---|
| Fresh news | A new story each day at `/blog/` |
| In cinemas is right | Compare the row with a ticket site every Friday |
| Dates are right | Coming soon has no past dates |
| Automatic tasks run | `wp cron event list` shows none long overdue |
| Rebuild works | `bash rebuild/rebuild.sh` then `bash rebuild/check.sh` says ALL GOOD |

## Not included

Selling tickets, taking payments, hosting pirated films, or claiming to list every review in the world.
