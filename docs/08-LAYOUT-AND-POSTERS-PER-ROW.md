# 08 Layout and posters per row

## The one formula (homepage)

Rows slide sideways. The number of cards seen is chosen first, and the card width follows from it:

```
card width = (screen width − left margin − whole cards × gap) ÷ cards seen
```

**Why 3.37 and not 3?** The extra 0.37 is a cut-off card at the edge. It tells people the row slides. Only the left margin is taken off, because the last card runs off the right edge.

Example, iPhone 393 px wide: (393 − 20 − 3 × 12) ÷ 3.37 = **100 px wide**. Posters are 2:3, so 150 px high.

Code: `website/plugins/abflicks-home/assets/next.css`, lines 3 to 9. `--m` margin, `--g` gap, `--sm` small, `--wi` wide, `--fe` feature, `--pe` people.

## Cards seen at each width

| Screen width | Margin | Gap | Small posters | Wide cards | Countdown card | Stars |
|---|---|---|---|---|---|---|
| under 360 | 16 | 10 | 3.37 | 1.51 | 1, full width | 3.6 |
| 360 to 599 | 20 | 12 | 3.37 | 1.51 | 1, full width | 3.6 |
| 600 to 1099 | 32 | 16 | 5.37 | 2.51 | 2.2 | 6.4 |
| 1100 to 1499 | 40, or enough to centre 1240 px | 20 | 7.37 | 3.37 | fixed 520 px | 120 px at most |
| 1500 and more | centres 1240 px | 20 | fixed 150 px | fixed 352 px | fixed 520 px | 120 px at most |

Stars never go over 120 px. From 1500 px cards stop growing, so a wider screen shows more of them.

## Worked sizes for a small poster

| Device width | Sum | Poster (width × height) |
|---|---|---|
| 320 | (320 − 16 − 30) ÷ 3.37 | 81 × 122 |
| 375 | (375 − 20 − 36) ÷ 3.37 | 95 × 142 |
| 393 | (393 − 20 − 36) ÷ 3.37 | 100 × 150 |
| 430 | (430 − 20 − 36) ÷ 3.37 | 111 × 166 |
| 768 | (768 − 32 − 80) ÷ 5.37 | 122 × 183 |
| 1024 | (1024 − 32 − 80) ÷ 5.37 | 170 × 255 |
| 1280 | (1280 − 40 − 140) ÷ 7.37 | 149 × 224 |
| 1440 | (1440 − 100 − 140) ÷ 7.37 | 163 × 244 |
| 1920 | fixed | 150 × 225 |

## Which row uses which card, and how many films

If fewer than the minimum are found, the whole row is hidden.

| Row | Card | Fewest | Most | Order |
|---|---|---|---|---|
| In cinemas, Hyderabad | small | 4 | 12 | Editor's list, newest first day first; then films the catalogue marks in cinemas |
| Latest news | wide | 2 | 8 | Newest story with a picture |
| Top rated by critics | small, numbered | 5 | 10 | Highest critic average, then most critics |
| Counting down | countdown | 1 | 6 | Nearest date |
| New on streaming | small | 4 | 12 | Newest streaming date |
| Stars | circle | 4 | 14 | Four fixed, then actors with most films and an approved photo |
| Essential Telugu films | small | 4 | 14 | Fixed list, 12 films |
| Trailers | wide, 16:9 | 2 | 8 | Newest film with a trailer and a real wide picture |
| Browse by genre | small | 4 | 8 | Genres with most films |
| Browse by year | buttons | – | – | Next year back to 2015 |

Numbers are in the `$n_row(...)` lines of `inc/next-template.php`.

## Grid pages (posters stay in rows, page scrolls down)

| Page | Rule | Posters per row | Code |
|---|---|---|---|
| Catalogue hub | Fixed steps | 2; from 600 px 3; from 840 px 4; from 1100 px 6 | `tfbz-central-catalog/discovery.css` |
| Film catalogue shortcode | At least 210 px each, as many as fit; 2 up to 560 px | whole part of (space + gap) ÷ (210 + gap) | `tfbz-catalog-foundation/catalog.css` |
| OTT app library | At least 160 px (or 43% of the space if smaller) | as many as fit, never under 2 | `tbz-ott/assets/app.css` |
| Film archives, search, year, actor, director pages | 30 films on each page, then page numbers | the theme's template | `tfbz-movie-grid-standard` |

Every other column rule on the site is in [reference/column-rules.md](reference/column-rules.md).

## Older homepage

Used only if the new one is switched off: 2.35 cards on phones, then 4.25, 5.35 and 6.35 as the screen grows (`tfbz-homepage/home.css`, adjusted in `refinement.css`). On desktops `tfibuzzzone-spatial-cinema` shows 8 posters or 4 cinema cards.

## To change the number of posters

Example: four and a bit on phones instead of three and a bit.

1. In `next.css` line 4 change `3*var(--g))/3.37` to `4*var(--g))/4.37` in `--sm`. **The two numbers go together:** whole cards, then whole cards plus 0.37.
2. Raise the version in `abflicks-home.php` in both places.
3. Look at 320, 375, 393, 430, 768, 1024 and 1440 px.
4. Posters under about 80 px wide are hard to read.

## Pictures

Pictures are asked for at the size needed through Jetpack's image service: `https://i0.wp.com/<address>?w=320&quality=75&ssl=1` (`abflicks_home_img()` in `inc/data.php`). Small posters 320 px, wide cards 720, countdown 1080. Twice the shown size keeps them sharp on phones.
