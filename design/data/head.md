# ABFlicks design rules (roles.md)

This is the base. Nothing gets built or changed on the site unless a rule here says so. If a rule is wrong, change the rule first, then the page.

**Size of this file:** {{D}} design decisions, each worked out for 12 screen widths (320 to 1280) = **{{N}} rules**. Many decisions have the same value on every screen; those count once per screen because each screen is checked separately. The computer-readable copy is `rules.json`.

**Where the numbers come from**
- **Measured:** Apple TV sizes, from your own recordings at 375 points wide.
- **Measured:** your posters, from the original files on your site.
- **Calculated:** other screen sizes and text contrast.
- **Chosen by judgement:** glass strength, movement times, tint, glow and section order. These are starting values, to be confirmed on your phone.

---

## 1. The idea

1. **The film is the light, the page is the dark hall.** Colour comes from posters, never from decoration.
2. **One thing to look at per screen.**
3. **Rhythm: small, wide, huge, small.** Neighbouring rows never use the same card size.
4. **Cards say more with less.** If the poster shows the name, we do not repeat it.
5. **Every touch gets an answer within a tenth of a second.**
6. **Telugu cinema first.** Critic scores, countdowns, Hyderabad cinemas and Telugu news are what Apple does not have.

## 2. What Apple's app measures

| Part | Apple TV, 375-point phone | Your live homepage, 393-point phone |
|---|---|---|
| Side margin | 20 | 20 |
| Gap between cards | 12 | 14 |
| Small poster | 94.6 × 142 (2:3) | 141.5 × 188.6 (3:4) |
| Small posters seen | 3.3 | 2.4 |
| Wide card | 227 × 162 (7:5), about 1.5 seen | none |
| Huge card | 335 × 447 (3:4), 1 seen | 314 × 419, about 1.2 seen |
| Small card corner | about 12 | 14 |
| Section heading | about 19 | 23 |
| Heading to cards | 19 | 19 |
| Cards to next heading | 37 | 48 |
| Main button height | 47 | 50 |

## 3. How a poster size is created

Nobody types in a poster size. It is calculated:

`card width = (screen width − side margin − whole cards × gap) ÷ cards you want to see`

Example, a 393 screen showing 3.37 cards: (393 − 20 − 3 × 12) ÷ 3.37 = **100 wide**. Height = 100 × 1.5 = **150**. The .37 is deliberate: a cut-off card tells people to swipe.

| Screen | Margin | Gap | Small poster | Wide card | Huge card |
|---|---|---|---|---|---|
{{CARDS}}

## 4. How your posters fit

I measured the 34 different homepage posters whose files I could open. They come in four shapes, while the live page forces all of them into 3:4. That cuts about 11% off every standard 2:3 poster.

**New rule: the card is 2:3 and no poster is cut.** A wider poster sits at the top at full width and its last strip melts into its own dark colour, where the date goes. A taller poster is shown whole and its sides melt.

| Film | Original file | Shape | In the 2:3 card | Sharp enough for the hero? |
|---|---|---|---|---|
| Dada | 780 × 1170 | 0.67 | Fills the card exactly | no, cards only |
| Reality | 780 × 1170 | 0.67 | Fills the card exactly | no, cards only |
| Mysaa | 780 × 1170 | 0.67 | Fills the card exactly | no, cards only |
| January 12 Vidudala | 512 × 682 | 0.75 | Whole poster shown; bottom 11% of card melts into its colour | no, cards only |
| Kaaka | 512 × 682 | 0.75 | Whole poster shown; bottom 11% of card melts into its colour | no, cards only |
| Varanasi | 1080 × 1440 | 0.75 | Whole poster shown; bottom 11% of card melts into its colour | no, cards only |
| Chiranjeevi's Megaverse | 780 × 1170 | 0.67 | Fills the card exactly | no, cards only |
| ENE Repeat | 512 × 682 | 0.75 | Whole poster shown; bottom 11% of card melts into its colour | no, cards only |
| Dark Chocolate | 780 × 1170 | 0.67 | Fills the card exactly | no, cards only |
| Itllu Arjuna | 780 × 1171 | 0.67 | Fills the card exactly | no, cards only |
| DNK | 780 × 1170 | 0.67 | Fills the card exactly | no, cards only |
| Melbourne Mates | 780 × 1170 | 0.67 | Fills the card exactly | no, cards only |
| Aadarsha Kutumbam (House No: 47 - AK 47) | 512 × 682 | 0.75 | Whole poster shown; bottom 11% of card melts into its colour | no, cards only |
| 418 | 512 × 682 | 0.75 | Whole poster shown; bottom 11% of card melts into its colour | no, cards only |
| Kiku Chiranjeevi | 780 × 1170 | 0.67 | Fills the card exactly | no, cards only |
| Happy Journey | 780 × 1169 | 0.67 | Fills the card exactly | no, cards only |
| Baa Baa Black Sheep | 780 × 1170 | 0.67 | Fills the card exactly | no, cards only |
| Don't Trouble the Trouble | 780 × 1170 | 0.67 | Fills the card exactly | no, cards only |
| Idupu Kayitham | 780 × 1169 | 0.67 | Fills the card exactly | no, cards only |
| Vrushakarma | 780 × 1170 | 0.67 | Fills the card exactly | no, cards only |
| Alias Rukmini | 780 × 1170 | 0.67 | Fills the card exactly | no, cards only |
| Aakasamlo Oka Tara | 1000 × 1249 | 0.80 | Whole poster shown; bottom 17% of card melts into its colour | no, cards only |
| Mahanati | 1000 × 1566 | 0.64 | Whole poster shown; 4% of card width melts at the sides | no, cards only |
| Rangasthalam | 1000 × 1417 | 0.71 | Whole poster shown; bottom 6% of card melts into its colour | no, cards only |
| Sita Ramam | 797 × 1200 | 0.66 | Fills the card exactly | no, cards only |
| RRR | 1000 × 1333 | 0.75 | Whole poster shown; bottom 11% of card melts into its colour | no, cards only |
| Jersey | 1000 × 1399 | 0.71 | Whole poster shown; bottom 7% of card melts into its colour | no, cards only |
| Dasara | 1125 × 1745 | 0.65 | Whole poster shown; 3% of card width melts at the sides | yes |
| Hi Nanna | 1000 × 1253 | 0.80 | Whole poster shown; bottom 16% of card melts into its colour | no, cards only |
| Devara: Part 1 | 1000 × 1250 | 0.80 | Whole poster shown; bottom 17% of card melts into its colour | no, cards only |
| Lucky Baskhar | 1000 × 1563 | 0.64 | Whole poster shown; 4% of card width melts at the sides | no, cards only |
| Hanu-Man | 960 × 1200 | 0.80 | Whole poster shown; bottom 17% of card melts into its colour | no, cards only |
| Court: State vs a Nobody | 1080 × 1350 | 0.80 | Whole poster shown; bottom 17% of card melts into its colour | no, cards only |
| Ala Vaikunthapurramuloo | 1000 × 1416 | 0.71 | Whole poster shown; bottom 6% of card melts into its colour | no, cards only |

Not measured: Tholi Prema Katha, The Maze and Mohabbat (hosted on another site that my tools cannot open). Bhogi has no poster.

**Wide pictures:** only 5 of the 39 homepage films I looked up have one. Wide cards are therefore planned for news first, not films.

## 5. Colour

| Name | Colour | Contrast on page | Job |
|---|---|---|---|
{{COL}}

- Text on the white button: {{ONW}}:1.
- Body text needs at least 4.5:1 and large text 3:1 (the WCAG standard).
- About 90% of the page is dark and neutral, and brand red stays under 2%.
- **Film colour (chosen by the owner, 23 Dec 2026):** the strongest colour in the poster, not the average, which turns brown. Skin counts for less, golds lean warm, and black and white posters stay neutral. The glow behind the title is never more than half strength, and text on it keeps at least 4.5:1.
- Each hero takes one dark colour from its own poster, dark enough for white text.

## 6. Material, glow and light

- **Glass** is only for things that float: bottom bar, search, Back and Share. Never for cards.
- **Glass recipe:** dark tint 50%, blur 18px, colour boost 190%, and a thin line of light on the top edge.
- **Glow:** none on cards, buttons or text. The only light is the hero's own colour fading into the page.
- **Shadow:** only under the floating bar. Shadows cannot be seen on a dark page.
- **Edge line:** 1px of 8% white inside each poster, so dark posters do not vanish.

## 7. Skeleton

See `skeleton.png`, which is drawn from these rules.

**Homepage:** Hero → In cinemas (small) → News (wide) → Top rated by critics (small, numbered) → Counting down (huge) → New on streaming (small) → Stars (circles) → Director (full width) → Essential films (small) → Trailers (wide) → Genres → Years.

**Film page:** Poster → Story → Scores → Trailer → Where to watch → Critics → Cast → Box office → More from this director → Details → You might also like.

## 8. Plan A, B and C

| Situation | Plan A | Plan B | Plan C |
|---|---|---|---|
| Hero picture | Clean official art you have rights to | Sharpest poster already on the site, bottom melted | Film name on its own colour |
| Hero title | Official title logo | A display face that suits the film | Our heavy type |
| Small poster | 2:3 original | Other shape, melted, never cut | Name on its own colour |
| Wide film card | Film still | News photo row instead | Hide the row |
| Trailers row | Wide still from the site | Poster blurred behind, sharp in front | Hide the row |
| Top rated | Up to 10 films scoring 2.5 or more from 3 or more critics | At least 5 films | Hide the row |
| In cinemas | Current list | None: we never guess what is showing | Hide the row |
| Actor photo | Your own or licensed photo | Existing site photo | First letter on a quiet circle |
| Glass bar | Full glass | Less blur if scrolling stutters | Solid dark bar |
| Page opening | Poster grows into place | Quick fade | Normal page load |
| New version fails on the site | Go back to version 1.1.1 | Switch the plugin off, old homepage returns | WordPress.com support restores a backup |

## 9. Build order, with a gate after each step

1. **Rules.** You approve this file. *Gate: your yes.*
2. **Colours, type and spacing.** *Gate: nothing on the page uses a value outside this file.*
3. **Cards.** *Gate: no poster cut or stretched at any of the 12 widths.*
4. **Homepage, private preview.** *Gate: every automatic check passes.*
5. **Side by side with Apple TV at the same size.** *Gate: you score it.*
6. **Film page, private preview.** *Gate: same checks, then your score.*
7. **Publish.** *Gate: you say publish.*

Any failed gate goes back one step, not forward.

## 10. Where we can beat Apple, and how we will know

"10 times slicker" cannot be measured, so these are the targets instead:

| Target | Apple TV | ABFlicks now | Goal |
|---|---|---|---|
| Tap to film page (one tap timed each) | about 1.0–1.2 s | about 1.3 s | 1.0 s or less |
| Blank screen while opening | about 0.5 s of white | none | none |
| Critic reviews on the film page | not seen in your recording | yes | yes, higher up |
| Release countdowns on home | not seen in your recording | yes | yes, as the huge card |
| People who prefer ours, of 5 shown both without names | – | not tested | 3 or more |

**What rules cannot fix:** Apple owns clean art and a title logo for its films. Many of your posters carry dates and credits. Closing that gap needs artwork you have the right to use.

## 11. Today's homepage against these rules

I can automatically test 47 points per screen so far. The live homepage passes **8 of 47** on a 393 screen, and 120 of 563 across all 12 screens. It was built before these rules existed. The rest of the rules get their tests as each part is built.

| Failing now | Today | Rule |
|---|---|---|
| small poster · width | 141.5 | 100px |
| small poster · height | 188.6 | 150px |
| small poster · gap | 14 | 12px |
| streaming poster · width | 141.5 | 100px |
| streaming poster · height | 188.6 | 150px |
| streaming poster · gap | 14 | 12px |
| cinema poster · width | 141.5 | 100px |
| cinema poster · height | 188.6 | 150px |
| cinema poster · gap | 14 | 12px |
| countdown feature · width | 314.4 | 353px |
| countdown feature · height | 419.2 | 470.7px |
| countdown feature · gap | 14 | 12px |
| person · width | 104 | 93.6px |
| person · height | 104 | 93.6px |
| person · gap | 14 | 12px |
| small poster · radius | 14 | 12px |
| streaming poster · radius | 14 | 12px |
| cinema poster · radius | 14 | 12px |
| countdown feature · radius | 22 | 18px |
| critic card · radius | 22 | 18px |
| streaming poster · caption place | below | on picture: service and date |
| cinema poster · caption place | below | on picture: "Since 18 Dec" |
| small poster · nothing below picture | below | on picture |
| section heading · font size | 23 | 19px |
| tab label · font size | 13 | 11px |
| countdown number · font size | 46 | 52px |
| score number · font size | 54 | 44px |
| 06 New on streaming · top space | 48 | 37px |
| 02 In cinemas, Hyderabad · in its place | 5 | 2 |
| 03 Latest news · in its place | missing | 3 |
| 04 Top 10 by critics · in its place | missing | 4 |
| 05 Counting down · in its place | 3 | 5 |
| 06 New on streaming · in its place | 4 | 6 |
| 07 Stars · in its place | 8 | 7 |
| 08 Director in focus · in its place | missing | 8 |
| 09 Essential Telugu films · in its place | 7 | 9 |
| 10 Trailers · in its place | missing | 10 |
| 11 Browse by genre · in its place | 9 | 11 |
| 12 Browse by year · in its place | 9 | 12 |

---

## 12. All the rules

Sizes are in points (CSS px). "320–344: 10px · 360–440: 12px" means the value changes with screen width.
