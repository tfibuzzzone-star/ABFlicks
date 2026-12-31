# 06 Design

Applies to the homepage and film pages (`abflicks-home`). Full rule book: `design/roles.md`, 1,318 decisions at 12 screen widths. Machine-readable copy: `design/rules.json`. Older pages use the theme and the `tfbz-obsidian` styles.

## Ideas behind it

1. Pictures first. Film art carries the page; the interface stays quiet.
2. Dark, warm background. Each film page takes a tint from its own poster.
3. Phone first. A part of the next card always shows, so people know to swipe.
4. A row with too few films is left out, never shown half empty.
5. Only true data. An empty section is hidden, not filled with a guess.

## Colours

| Name | Value | Used for |
|---|---|---|
| `--bg` | `#0b0b0d` | Page |
| `--up` | `#17171b` | Cards |
| `--sheet` | `#131316` | Pop-up panels |
| `--ink` / `--ink2` / `--ink3` | `#f6f4f1` / `#b9b5b0` / `#8f8b87` | Text: main, second, quiet |
| `--red` | `#ff4258` | Accent, score bar |
| `--deep` | `rgb(42,29,19)` | Warm top of the homepage |
| `--tint` | from the poster | Film page glow |

Set at the top of `website/plugins/abflicks-home/assets/next.css`.

**Poster tint** (`inc/film.php`, `inc/colour.php`): the poster is shrunk, strong colours count more than grey, and the result is darkened so white text stays readable.

## Type

Figtree 400 to 800 for everything. Anton, Michroma, Rye and Yatra One draw the big film names in the homepage slides only. All come from Google Fonts. The theme uses Inter and Oswald, stored in the theme.

## Parts

| Part | Shape | Code |
|---|---|---|
| Small poster | 2:3 | `.po` |
| Wide card (news, trailer) | 7:5; trailers 16:9 | `.wd`, `.tl` |
| Countdown card | 3:4 | `.ft` |
| Star | Circle | `.st` |
| Critic card | 168px wide; 200px on large screens | `.rev` in `film.css` |
| Floating menu | Pill at the bottom | `.nav .pill` |
| Search, My List, trailer | Pop-up panels | `#dsearch`, `#dlist`, `#dplay` |

## Homepage order

Main slides → In cinemas, Hyderabad → Latest news → Top rated by critics → Counting down → New on streaming → Stars → Director in focus → Essential Telugu films → Trailers → Browse by genre → Browse by year.

## Film page order

Poster, name, facts, watch/trailer/save buttons, story → scores → Trailer → Where to watch → What critics say → Cast and crew → Box office → In the news → More from the director → You might also like → Details.

## Changing the design

1. Change the rule in `design/tools/gen.py` or `mkhead.py`.
2. Run `python3 design/tools/mkhead.py && python3 design/tools/gen.py`.
3. Change the style file.
4. Run `node design/tools/audit.js` and the tests in the main README.
5. Raise the plugin version in `abflicks-home.php` (two places), or visitors keep the old styles.
