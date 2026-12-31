# ABFlicks

The complete source of **abflicks.com**, the iPhone app and the documents needed to rebuild it, move it and fix it without AI.

**New here? Read [Start here: ABFlicks in plain words](docs/00-START-HERE.md).** It explains where the code is, what it is built with, the sizes, the outside services, and how and when each automatic task runs.

| I want to | Go to |
|---|---|
| Understand everything in simple words | [Start here](docs/00-START-HERE.md) |
| See all documents | [docs/README.md](docs/README.md) |
| Build a full test copy with one command | [Rebuild from zero](docs/11-REBUILD-FROM-ZERO.md) |
| Move the live site | [Lift and shift](docs/12-LIFT-AND-SHIFT.md) |
| Fix a fault | [Debugging](docs/13-DEBUGGING.md) |
| Know how films, posters, OTT, box office and news update | [Automation](docs/09-AUTOMATION.md) |

## Folders

```
ABFlicks/
├── docs/         All guides. Start with 00-START-HERE.md
├── website/      The website: plugins, theme, pages, stories, film records, settings
│   └── plugins/abflicks-home/   The homepage and film pages
├── ios/          The iPhone app
├── apps/         OTT app, booking demo, site checker
├── automation/   Instructions and times of the scheduled tasks
├── design/       Design rules, icon, logo, and scripts that check them
├── rebuild/      Builds a full test copy of the website on your computer
├── tests/        Automatic checks for the homepage and film pages
├── tools/        Scripts that refresh the saved records and the reference lists
└── archive/      Old plans and the first homepage draft. Nothing uses them
```

## Where things stand

- The new homepage and film pages are public since 23 Dec 2026 (version 1.5.0), on the owner's word.
- This code is version 1.9.0 of the homepage plugin. The live site runs 1.8.5, without the picture effects.
- If the new homepage fails, `inc/template.php` (the first version) stands in. Unticking the box in Settings > ABFlicks Home brings back the older homepage and film pages.
- The private link still opens the same pages, hidden from search engines, for trying changes first.

## Changing the rules

Edit `design/tools/gen.py` (rules) or `design/tools/mkhead.py` (chapters), not `roles.md` itself:

    python3 design/tools/mkhead.py && python3 design/tools/gen.py
    node design/tools/skel.js     # redraw the skeleton
    node design/tools/audit.js    # check the saved homepage and the current plugin

`meas.py` needs frames from screen recordings, which are not kept here.

## Running the tests

They need a local WordPress in `.local/wp` with the SQLite plugin, `website/plugins/abflicks-home` linked into its plugins folder, `tests/stubs/*.php` linked into `mu-plugins`, and the preview key in `.local/key`. `.local/` is never committed. From the top folder. Run the `php` tests one at a time and never alongside the browser tests: they change the same test site.

    php -S 127.0.0.1:8090 -t .local/wp tests/router.php
    php tests/edge.php .local/wp
    php tests/filmedge.php
    node tests/browser/film.js
    node tests/browser/flow.js
    php tests/seednext.php && php tests/looks.php   # fills the new homepage with test data
    php tests/nextedge.php           # new homepage with missing or odd data
    node tests/browser/rules.js      # measures it against the rules
    node tests/browser/nextflow.js
    node tests/browser/filmfix.js   # the five film page fixes
    php tests/public.php             # what visitors and search engines get
    php tests/clean.php              # no film database name or links, streaming buttons, readable addresses
    php tests/name.php               # the earlier site name shows as ABFlicks; emails and links kept
    php tests/app.php                 # the feed for the iPhone app
    php tests/icon.php                # the app icon on every kind of page
    php tests/days.php                # countdown words
    node tests/browser/menu.js        # floating menu, top search, footer
    php tests/brand.php               # the new logo on older pages
    node tests/browser/welcome.js     # the new logo, and the welcome screen once for each new visitor
    node tests/browser/public.js     # taps through as an ordinary visitor
    php tests/colour.php             # film colours (add --write after changing a slide picture)

`tests/install.php` and `tests/browser/pubt.js` read the local password from `ABF_LOCAL_PASS`.

## Never commit

The private preview key, passwords, `.env` files, plugin zips or installed packages. The plugin holds only a one-way fingerprint of the preview key.
