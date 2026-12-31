# 02 Agents and roles

"Agents" were AI workers, each given one job. **They are not part of the running website.** The site works without them, and a person can do every role.

## How many

| Group | Number | Source |
|---|---|---|
| Core roles planned for the website | 19 | `archive/project-plans/docs/plan/04-formation-and-throughput.md` |
| Working at the same moment | 10 at most, plus the orchestrator session | same |
| Support roles | Archivist-30, Scribe-31, auditors A1 to A5 for the first review only | `archive/project-plans/docs/plan/02-ownership-map.md` |
| Short role cards | 12 | `archive/project-plans/agents/` |
| Booking app roles | 8 | `apps/tbz_booking/AGENTS.md` |

These are the **planned** roles. The files do not record how many really ran, for how long, or which agent wrote which line. Later work on the homepage, film pages and iPhone app was done in Claude Code sessions directed by the owner.

## The 19 core roles

| Role | Job | A person who can do it |
|---|---|---|
| Dev-01 | Homepage, header, footer, colours, fonts | Front-end developer |
| Dev-02 | Newsroom pages and stories | Editor with WordPress skill |
| Dev-03 | Article page, breadcrumbs, sharing | Front-end developer |
| Dev-04 | Film records and film page | WordPress developer |
| Dev-05 | Box office pages and records | WordPress developer and data editor |
| Dev-06 | Ratings and reviews | WordPress developer and data editor |
| Dev-07 | Film catalogue, search, filters | WordPress developer |
| Dev-08 | People pages | WordPress developer |
| Dev-09 | Upcoming releases | WordPress developer |
| Dev-10 | Telugu page, games, about and legal pages | Front-end developer |
| QA-11 | Tests links, buttons, forms, matching numbers | Tester |
| QA-12 | Tests look and accessibility at five widths | Tester |
| QA-13 | Tests nothing old broke, and speed | Tester |
| Rev-14 | Independent design review | Designer |
| Rev-15 | Independent function and data review | Senior developer |
| Orch-16 | Gives out work, tracks it, final report | Project manager |
| Rel-17 | Backups, failures, restarts | System administrator |
| Data-18 | Checks every fact against its source | Data editor |
| Int-19 | The only one who releases to the live site | Release manager |

The rule behind the plan: the person who builds a change does not approve it. Build → test → two reviews → release.

There were 11 team plans (`archive/project-plans/docs/teams/`) and 82 tasks: 15 most urgent, 36 high, 25 medium, 6 low.

## Smallest human team

| Person | Covers |
|---|---|
| WordPress/PHP developer | Dev-01 to Dev-10, Int-19 |
| Part-time tester | QA-11 to QA-13, Rev-14, Rev-15 |
| Editor | Dev-02 stories, Data-18, reviews, box office |
| Owner | Orch-16, decisions, passwords, approvals |

An iPhone developer is needed only to change the app.

## Work still done by AI today

| Work | Runs in | Without AI |
|---|---|---|
| Hourly news, 7:03 to 21:03 India time | Claude scheduled task | An editor writes stories, or use the built-in "100% Free Smart Template Mode" in Settings > TFIBuzzZone Newsroom |
| Daily news, 9:37 | Claude scheduled task | Same |
| In cinemas refresh, 7:43 | Claude scheduled task | An editor updates Settings > ABFlicks Home |

Status as saved on 22 December 2026. The full instructions given to each are in `automation/scheduled-tasks/`; a person can follow them as checklists.
