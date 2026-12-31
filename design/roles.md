# ABFlicks design rules (roles.md)

This is the base. Nothing gets built or changed on the site unless a rule here says so. If a rule is wrong, change the rule first, then the page.

**Size of this file:** 1,318 design decisions, each worked out for 12 screen widths (320 to 1280) = **15,816 rules**. Many decisions have the same value on every screen; those count once per screen because each screen is checked separately. The computer-readable copy is `rules.json`.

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
| 320 | 16px | 10px | 81.3px × 122px | 194.7px × 139.1px | 288px × 384px |
| 344 | 16px | 10px | 88.4px × 132.6px | 210.6px × 150.4px | 312px × 416px |
| 360 | 20px | 12px | 90.2px × 135.3px | 217.2px × 155.2px | 320px × 426.7px |
| 375 | 20px | 12px | 94.7px × 142px | 227.2px × 162.3px | 335px × 446.7px |
| 390 | 20px | 12px | 99.1px × 148.7px | 237.1px × 169.3px | 350px × 466.7px |
| 393 | 20px | 12px | 100px × 150px | 239.1px × 170.8px | 353px × 470.7px |
| 402 | 20px | 12px | 102.7px × 154px | 245px × 175px | 362px × 482.7px |
| 412 | 20px | 12px | 105.6px × 158.5px | 251.7px × 179.8px | 372px × 496px |
| 430 | 20px | 12px | 111px × 166.5px | 263.6px × 188.3px | 390px × 520px |
| 440 | 20px | 12px | 113.9px × 170.9px | 270.2px × 193px | 400px × 533.3px |
| 820 | 32px | 16px | 131.8px × 197.8px | 301.2px × 215.1px | 343.6px × 458.2px |
| 1280 | 40px | 20px | 149.3px × 223.9px | 350.1px × 250.1px | 520px × 693.3px |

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
| page | `#0b0b0d` | 1.0:1 | Almost black. Pure black smears when you scroll on phone screens |
| raised | `#17171b` | 1.1:1 | Cards without a picture; one step lighter |
| sheet | `#131316` | 1.1:1 | Search and My List |
| ink | `#f6f4f1` | 17.9:1 | Main text. Slightly warm; pure white glares on black |
| ink-2 | `#b9b5b0` | 9.6:1 | Second text |
| ink-3 | `#8f8b87` | 5.8:1 | Small print only |
| brand red | `#ff4258` | 5.8:1 | Logo and score bars only, never text blocks |
| on-light | `#111111` | 1.0:1 | Text on the white button |

- Text on the white button: 18.9:1.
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

### Type (160 decisions, 1,920 rules)

| No. | Part | What | Value | Why | How it is tested |
|---|---|---|---|---|---|
| R0001 | hero title | font size | 320: **48px** · 344: **51.6px** · 360: **54px** · 375: **56.2px** · 390: **58.5px** · 393: **58.9px** · 402: **60.3px** · 412: **61.8px** · 430: **64.5px** · 440: **66px** · 820–1280: **96px** | From the type scale; no other sizes allowed | measured in browser |
| R0002 | hero title | line height | **1.0** | Big text needs less, small text needs more | measured in browser |
| R0003 | hero title | weight | **800** | Weight, not colour, carries importance | measured in browser |
| R0004 | hero title | tracking | **-0.035em** | Large letters look loose, so tighten them | measured in browser |
| R0005 | hero title | colour | **ink** | From the colour list only | measured in browser |
| R0006 | hero title | max lines | **2** | Longer text breaks the row height | measured in browser |
| R0007 | hero title | min contrast | **3:1** | WCAG 2 reading contrast | contrast formula |
| R0008 | hero title | wrap | **balanced** | Avoids one lonely word on the last line | measured in browser |
| R0009 | hero title | case | **as written** | Capitals are slower to read | measured in browser |
| R0010 | hero title | align | **centre on phone, left on desktop** | One reading edge per section | measured in browser |
| R0011 | film title | font size | 320: **40px** · 344: **43px** · 360: **45px** · 375: **46.9px** · 390: **48.8px** · 393: **49.1px** · 402: **50.2px** · 412: **51.5px** · 430: **53.8px** · 440: **55px** · 820–1280: **88px** | From the type scale; no other sizes allowed | measured in browser |
| R0012 | film title | line height | **1.0** | Big text needs less, small text needs more | measured in browser |
| R0013 | film title | weight | **800** | Weight, not colour, carries importance | measured in browser |
| R0014 | film title | tracking | **-0.035em** | Large letters look loose, so tighten them | measured in browser |
| R0015 | film title | colour | **ink** | From the colour list only | measured in browser |
| R0016 | film title | max lines | **2** | Longer text breaks the row height | measured in browser |
| R0017 | film title | min contrast | **3:1** | WCAG 2 reading contrast | contrast formula |
| R0018 | film title | wrap | **balanced** | Avoids one lonely word on the last line | measured in browser |
| R0019 | film title | case | **as written** | Capitals are slower to read | measured in browser |
| R0020 | film title | align | **centre on phone, left on desktop** | One reading edge per section | measured in browser |
| R0021 | section heading | font size | 320–440: **19px** · 820: **22px** · 1280: **24px** | From the type scale; no other sizes allowed | measured in browser |
| R0022 | section heading | line height | **1.2** | Big text needs less, small text needs more | measured in browser |
| R0023 | section heading | weight | **700** | Weight, not colour, carries importance | measured in browser |
| R0024 | section heading | tracking | **-0.015em** | Large letters look loose, so tighten them | measured in browser |
| R0025 | section heading | colour | **ink** | From the colour list only | measured in browser |
| R0026 | section heading | max lines | **1** | Longer text breaks the row height | measured in browser |
| R0027 | section heading | min contrast | **7:1** | WCAG 2 reading contrast | contrast formula |
| R0028 | section heading | wrap | **normal** | Avoids one lonely word on the last line | measured in browser |
| R0029 | section heading | case | **as written** | Capitals are slower to read | measured in browser |
| R0030 | section heading | align | **left** | One reading edge per section | measured in browser |
| R0031 | feature title | font size | 320–440: **26px** · 820–1280: **32px** | From the type scale; no other sizes allowed | measured in browser |
| R0032 | feature title | line height | **1.1** | Big text needs less, small text needs more | measured in browser |
| R0033 | feature title | weight | **700** | Weight, not colour, carries importance | measured in browser |
| R0034 | feature title | tracking | **-0.02em** | Large letters look loose, so tighten them | measured in browser |
| R0035 | feature title | colour | **ink** | From the colour list only | measured in browser |
| R0036 | feature title | max lines | **2** | Longer text breaks the row height | measured in browser |
| R0037 | feature title | min contrast | **4.5:1** | WCAG 2 reading contrast | contrast formula |
| R0038 | feature title | wrap | **balanced** | Avoids one lonely word on the last line | measured in browser |
| R0039 | feature title | case | **as written** | Capitals are slower to read | measured in browser |
| R0040 | feature title | align | **left** | One reading edge per section | measured in browser |
| R0041 | story headline | font size | 320–440: **17px** · 820–1280: **19px** | From the type scale; no other sizes allowed | measured in browser |
| R0042 | story headline | line height | **1.25** | Big text needs less, small text needs more | measured in browser |
| R0043 | story headline | weight | **600** | Weight, not colour, carries importance | measured in browser |
| R0044 | story headline | tracking | **-0.01em** | Large letters look loose, so tighten them | measured in browser |
| R0045 | story headline | colour | **ink** | From the colour list only | measured in browser |
| R0046 | story headline | max lines | **2** | Longer text breaks the row height | measured in browser |
| R0047 | story headline | min contrast | **7:1** | WCAG 2 reading contrast | contrast formula |
| R0048 | story headline | wrap | **balanced** | Avoids one lonely word on the last line | measured in browser |
| R0049 | story headline | case | **as written** | Capitals are slower to read | measured in browser |
| R0050 | story headline | align | **left** | One reading edge per section | measured in browser |
| R0051 | card label | font size | **12px** | From the type scale; no other sizes allowed | measured in browser |
| R0052 | card label | line height | **1.25** | Big text needs less, small text needs more | measured in browser |
| R0053 | card label | weight | **500** | Weight, not colour, carries importance | measured in browser |
| R0054 | card label | tracking | **0em** | Large letters look loose, so tighten them | measured in browser |
| R0055 | card label | colour | **ink-2** | From the colour list only | measured in browser |
| R0056 | card label | max lines | **1** | Longer text breaks the row height | measured in browser |
| R0057 | card label | min contrast | **4.5:1** | WCAG 2 reading contrast | contrast formula |
| R0058 | card label | wrap | **normal** | Avoids one lonely word on the last line | measured in browser |
| R0059 | card label | case | **as written** | Capitals are slower to read | measured in browser |
| R0060 | card label | align | **left** | One reading edge per section | measured in browser |
| R0061 | card title | font size | 320–440: **14px** · 820–1280: **15px** | From the type scale; no other sizes allowed | measured in browser |
| R0062 | card title | line height | **1.25** | Big text needs less, small text needs more | measured in browser |
| R0063 | card title | weight | **600** | Weight, not colour, carries importance | measured in browser |
| R0064 | card title | tracking | **-0.005em** | Large letters look loose, so tighten them | measured in browser |
| R0065 | card title | colour | **ink** | From the colour list only | measured in browser |
| R0066 | card title | max lines | **1** | Longer text breaks the row height | measured in browser |
| R0067 | card title | min contrast | **7:1** | WCAG 2 reading contrast | contrast formula |
| R0068 | card title | wrap | **normal** | Avoids one lonely word on the last line | measured in browser |
| R0069 | card title | case | **as written** | Capitals are slower to read | measured in browser |
| R0070 | card title | align | **left** | One reading edge per section | measured in browser |
| R0071 | body | font size | 320–440: **16px** · 820–1280: **18px** | From the type scale; no other sizes allowed | measured in browser |
| R0072 | body | line height | **1.5** | Big text needs less, small text needs more | measured in browser |
| R0073 | body | weight | **400** | Weight, not colour, carries importance | measured in browser |
| R0074 | body | tracking | **0em** | Large letters look loose, so tighten them | measured in browser |
| R0075 | body | colour | **ink** | From the colour list only | measured in browser |
| R0076 | body | max lines | **no limit** | Longer text breaks the row height | measured in browser |
| R0077 | body | min contrast | **7:1** | WCAG 2 reading contrast | contrast formula |
| R0078 | body | wrap | **normal** | Avoids one lonely word on the last line | measured in browser |
| R0079 | body | case | **as written** | Capitals are slower to read | measured in browser |
| R0080 | body | align | **left** | One reading edge per section | measured in browser |
| R0081 | meta line | font size | 320–440: **15px** · 820–1280: **17px** | From the type scale; no other sizes allowed | measured in browser |
| R0082 | meta line | line height | **1.35** | Big text needs less, small text needs more | measured in browser |
| R0083 | meta line | weight | **500** | Weight, not colour, carries importance | measured in browser |
| R0084 | meta line | tracking | **0em** | Large letters look loose, so tighten them | measured in browser |
| R0085 | meta line | colour | **ink-2** | From the colour list only | measured in browser |
| R0086 | meta line | max lines | **1** | Longer text breaks the row height | measured in browser |
| R0087 | meta line | min contrast | **4.5:1** | WCAG 2 reading contrast | contrast formula |
| R0088 | meta line | wrap | **normal** | Avoids one lonely word on the last line | measured in browser |
| R0089 | meta line | case | **as written** | Capitals are slower to read | measured in browser |
| R0090 | meta line | align | **left** | One reading edge per section | measured in browser |
| R0091 | button text | font size | **17px** | From the type scale; no other sizes allowed | measured in browser |
| R0092 | button text | line height | **1.2** | Big text needs less, small text needs more | measured in browser |
| R0093 | button text | weight | **650** | Weight, not colour, carries importance | measured in browser |
| R0094 | button text | tracking | **-0.01em** | Large letters look loose, so tighten them | measured in browser |
| R0095 | button text | colour | **on-light** | From the colour list only | measured in browser |
| R0096 | button text | max lines | **1** | Longer text breaks the row height | measured in browser |
| R0097 | button text | min contrast | **7:1** | WCAG 2 reading contrast | contrast formula |
| R0098 | button text | wrap | **normal** | Avoids one lonely word on the last line | measured in browser |
| R0099 | button text | case | **as written** | Capitals are slower to read | measured in browser |
| R0100 | button text | align | **left** | One reading edge per section | measured in browser |
| R0101 | tab label | font size | **11px** | From the type scale; no other sizes allowed | measured in browser |
| R0102 | tab label | line height | **1.2** | Big text needs less, small text needs more | measured in browser |
| R0103 | tab label | weight | **600** | Weight, not colour, carries importance | measured in browser |
| R0104 | tab label | tracking | **0em** | Large letters look loose, so tighten them | measured in browser |
| R0105 | tab label | colour | **ink** | From the colour list only | measured in browser |
| R0106 | tab label | max lines | **1** | Longer text breaks the row height | measured in browser |
| R0107 | tab label | min contrast | **4.5:1** | WCAG 2 reading contrast | contrast formula |
| R0108 | tab label | wrap | **normal** | Avoids one lonely word on the last line | measured in browser |
| R0109 | tab label | case | **as written** | Capitals are slower to read | measured in browser |
| R0110 | tab label | align | **left** | One reading edge per section | measured in browser |
| R0111 | rank number | font size | 320: **19.5px** · 344: **21.2px** · 360: **21.6px** · 375: **22.7px** · 390: **23.8px** · 393: **24px** · 402: **24.6px** · 412: **25.4px** · 430: **26.6px** · 440: **27.3px** · 820: **31.6px** · 1280: **35.8px** | From the type scale; no other sizes allowed | measured in browser |
| R0112 | rank number | line height | **1.0** | Big text needs less, small text needs more | measured in browser |
| R0113 | rank number | weight | **800** | Weight, not colour, carries importance | measured in browser |
| R0114 | rank number | tracking | **-0.04em** | Large letters look loose, so tighten them | measured in browser |
| R0115 | rank number | colour | **ink fading to clear** | From the colour list only | measured in browser |
| R0116 | rank number | max lines | **1** | Longer text breaks the row height | measured in browser |
| R0117 | rank number | min contrast | **3:1** | WCAG 2 reading contrast | contrast formula |
| R0118 | rank number | wrap | **normal** | Avoids one lonely word on the last line | measured in browser |
| R0119 | rank number | case | **as written** | Capitals are slower to read | measured in browser |
| R0120 | rank number | align | **left** | One reading edge per section | measured in browser |
| R0121 | countdown number | font size | 320–440: **52px** · 820–1280: **64px** | From the type scale; no other sizes allowed | measured in browser |
| R0122 | countdown number | line height | **0.9** | Big text needs less, small text needs more | measured in browser |
| R0123 | countdown number | weight | **800** | Weight, not colour, carries importance | measured in browser |
| R0124 | countdown number | tracking | **-0.045em** | Large letters look loose, so tighten them | measured in browser |
| R0125 | countdown number | colour | **ink** | From the colour list only | measured in browser |
| R0126 | countdown number | max lines | **1** | Longer text breaks the row height | measured in browser |
| R0127 | countdown number | min contrast | **4.5:1** | WCAG 2 reading contrast | contrast formula |
| R0128 | countdown number | wrap | **normal** | Avoids one lonely word on the last line | measured in browser |
| R0129 | countdown number | case | **as written** | Capitals are slower to read | measured in browser |
| R0130 | countdown number | align | **left** | One reading edge per section | measured in browser |
| R0131 | score number | font size | 320–440: **44px** · 820–1280: **52px** | From the type scale; no other sizes allowed | measured in browser |
| R0132 | score number | line height | **0.95** | Big text needs less, small text needs more | measured in browser |
| R0133 | score number | weight | **800** | Weight, not colour, carries importance | measured in browser |
| R0134 | score number | tracking | **-0.04em** | Large letters look loose, so tighten them | measured in browser |
| R0135 | score number | colour | **ink** | From the colour list only | measured in browser |
| R0136 | score number | max lines | **1** | Longer text breaks the row height | measured in browser |
| R0137 | score number | min contrast | **7:1** | WCAG 2 reading contrast | contrast formula |
| R0138 | score number | wrap | **normal** | Avoids one lonely word on the last line | measured in browser |
| R0139 | score number | case | **as written** | Capitals are slower to read | measured in browser |
| R0140 | score number | align | **left** | One reading edge per section | measured in browser |
| R0141 | link | font size | **15px** | From the type scale; no other sizes allowed | measured in browser |
| R0142 | link | line height | **1.3** | Big text needs less, small text needs more | measured in browser |
| R0143 | link | weight | **600** | Weight, not colour, carries importance | measured in browser |
| R0144 | link | tracking | **0em** | Large letters look loose, so tighten them | measured in browser |
| R0145 | link | colour | **ink-2** | From the colour list only | measured in browser |
| R0146 | link | max lines | **1** | Longer text breaks the row height | measured in browser |
| R0147 | link | min contrast | **4.5:1** | WCAG 2 reading contrast | contrast formula |
| R0148 | link | wrap | **normal** | Avoids one lonely word on the last line | measured in browser |
| R0149 | link | case | **as written** | Capitals are slower to read | measured in browser |
| R0150 | link | align | **left** | One reading edge per section | measured in browser |
| R0151 | small print | font size | **13px** | From the type scale; no other sizes allowed | measured in browser |
| R0152 | small print | line height | **1.5** | Big text needs less, small text needs more | measured in browser |
| R0153 | small print | weight | **400** | Weight, not colour, carries importance | measured in browser |
| R0154 | small print | tracking | **0em** | Large letters look loose, so tighten them | measured in browser |
| R0155 | small print | colour | **ink-3** | From the colour list only | measured in browser |
| R0156 | small print | max lines | **no limit** | Longer text breaks the row height | measured in browser |
| R0157 | small print | min contrast | **4.5:1** | WCAG 2 reading contrast | contrast formula |
| R0158 | small print | wrap | **normal** | Avoids one lonely word on the last line | measured in browser |
| R0159 | small print | case | **as written** | Capitals are slower to read | measured in browser |
| R0160 | small print | align | **left** | One reading edge per section | measured in browser |

### Cards (368 decisions, 4,416 rules)

| No. | Part | What | Value | Why | How it is tested |
|---|---|---|---|---|---|
| R0161 | small poster | width | 320: **81.3px** · 344: **88.4px** · 360: **90.2px** · 375: **94.7px** · 390: **99.1px** · 393: **100px** · 402: **102.7px** · 412: **105.6px** · 430: **111px** · 440: **113.9px** · 820: **131.8px** · 1280: **149.3px** | Set by how many cards must be seen, plus a cut-off card that says "swipe" | measured in browser |
| R0162 | small poster | height | 320: **122px** · 344: **132.6px** · 360: **135.3px** · 375: **142px** · 390: **148.7px** · 393: **150px** · 402: **154px** · 412: **158.5px** · 430: **166.5px** · 440: **170.9px** · 820: **197.8px** · 1280: **223.9px** | Follows from width and shape, never set by hand | measured in browser |
| R0163 | small poster | ratio | **2:3** | One shape per row makes the row read as one line | measured in browser |
| R0164 | small poster | radius | 320–440: **12px** · 820–1280: **15px** | Bigger objects need bigger corners to look equally round | measured in browser |
| R0165 | small poster | gap | 320–344: **10px** · 360–440: **12px** · 820: **16px** · 1280: **20px** | Closer than the side margin, so cards read as one group | measured in browser |
| R0166 | small poster | fit | **whole picture shown** | No part of a poster may be cut by accident | measured in browser |
| R0167 | small poster | focal point | **50% 20%** | Faces sit in the upper third of film art | faces visible by eye |
| R0168 | small poster | edge line | **1px inside, white 8%** | Stops dark posters melting into a dark page | measured in browser |
| R0169 | small poster | shadow | **none** | A dark page cannot show a dark shadow; it only blurs | measured in browser |
| R0170 | small poster | glow | **none** | Glow around every card is noise; light belongs to the hero | measured in browser |
| R0171 | small poster | rest scale | **1** | Nothing is distorted at rest | measured in browser |
| R0172 | small poster | pressed scale | **0.96** | The finger needs an answer within a tenth of a second | measured in browser |
| R0173 | small poster | press time | **90ms in, 220ms out** | Under 0.1 s feels instant | measured in browser |
| R0174 | small poster | request width | 320–360: **280px** · 375–412: **320px** · 430–440: **360px** · 820: **280px** · 1280: **320px** | Exact pixels for a 3x screen: sharp, no waste | picture address |
| R0175 | small poster | quality | **75** | Highest saving before damage shows | picture address |
| R0176 | small poster | loading | **first 2 rows at once, rest right after** | First screen first; the rest before you reach it | measured in browser |
| R0177 | small poster | placeholder | **poster's own dark colour** | A dark tint is calmer than an empty hole | measured in browser |
| R0178 | small poster | fade in | **180ms** | Hides the moment the picture arrives | measured in browser |
| R0179 | small poster | caption place | **on picture, one line** | Text on the picture keeps the row one clean shape | measured in browser |
| R0180 | small poster | caption gap | **10px from bottom edge** | Belongs to its card, not to the next row | measured in browser |
| R0181 | small poster | tap area | **at least 44x44px** | Smaller than 44px is missed by thumbs | measured in browser |
| R0182 | small poster | hover scale | **1.03, mouse only** | Mouse only; phones must not get stuck hovers | measured in browser |
| R0183 | small poster | focus ring | **3px white, 3px away** | Keyboard users must see where they are | measured in browser |
| R0184 | ranked poster | width | 320: **81.3px** · 344: **88.4px** · 360: **90.2px** · 375: **94.7px** · 390: **99.1px** · 393: **100px** · 402: **102.7px** · 412: **105.6px** · 430: **111px** · 440: **113.9px** · 820: **131.8px** · 1280: **149.3px** | Set by how many cards must be seen, plus a cut-off card that says "swipe" | measured in browser |
| R0185 | ranked poster | height | 320: **122px** · 344: **132.6px** · 360: **135.3px** · 375: **142px** · 390: **148.7px** · 393: **150px** · 402: **154px** · 412: **158.5px** · 430: **166.5px** · 440: **170.9px** · 820: **197.8px** · 1280: **223.9px** | Follows from width and shape, never set by hand | measured in browser |
| R0186 | ranked poster | ratio | **2:3** | One shape per row makes the row read as one line | measured in browser |
| R0187 | ranked poster | radius | 320–440: **12px** · 820–1280: **15px** | Bigger objects need bigger corners to look equally round | measured in browser |
| R0188 | ranked poster | gap | 320–344: **10px** · 360–440: **12px** · 820: **16px** · 1280: **20px** | Closer than the side margin, so cards read as one group | measured in browser |
| R0189 | ranked poster | fit | **whole picture shown** | No part of a poster may be cut by accident | measured in browser |
| R0190 | ranked poster | focal point | **50% 20%** | Faces sit in the upper third of film art | faces visible by eye |
| R0191 | ranked poster | edge line | **1px inside, white 8%** | Stops dark posters melting into a dark page | measured in browser |
| R0192 | ranked poster | shadow | **none** | A dark page cannot show a dark shadow; it only blurs | measured in browser |
| R0193 | ranked poster | glow | **none** | Glow around every card is noise; light belongs to the hero | measured in browser |
| R0194 | ranked poster | rest scale | **1** | Nothing is distorted at rest | measured in browser |
| R0195 | ranked poster | pressed scale | **0.96** | The finger needs an answer within a tenth of a second | measured in browser |
| R0196 | ranked poster | press time | **90ms in, 220ms out** | Under 0.1 s feels instant | measured in browser |
| R0197 | ranked poster | request width | 320–360: **280px** · 375–412: **320px** · 430–440: **360px** · 820: **280px** · 1280: **320px** | Exact pixels for a 3x screen: sharp, no waste | picture address |
| R0198 | ranked poster | quality | **75** | Highest saving before damage shows | picture address |
| R0199 | ranked poster | loading | **first 2 rows at once, rest right after** | First screen first; the rest before you reach it | measured in browser |
| R0200 | ranked poster | placeholder | **poster's own dark colour** | A dark tint is calmer than an empty hole | measured in browser |
| R0201 | ranked poster | fade in | **180ms** | Hides the moment the picture arrives | measured in browser |
| R0202 | ranked poster | caption place | **number top-left; score on picture** | Text on the picture keeps the row one clean shape | measured in browser |
| R0203 | ranked poster | caption gap | **10px from bottom edge** | Belongs to its card, not to the next row | measured in browser |
| R0204 | ranked poster | tap area | **at least 44x44px** | Smaller than 44px is missed by thumbs | measured in browser |
| R0205 | ranked poster | hover scale | **1.03, mouse only** | Mouse only; phones must not get stuck hovers | measured in browser |
| R0206 | ranked poster | focus ring | **3px white, 3px away** | Keyboard users must see where they are | measured in browser |
| R0207 | streaming poster | width | 320: **81.3px** · 344: **88.4px** · 360: **90.2px** · 375: **94.7px** · 390: **99.1px** · 393: **100px** · 402: **102.7px** · 412: **105.6px** · 430: **111px** · 440: **113.9px** · 820: **131.8px** · 1280: **149.3px** | Set by how many cards must be seen, plus a cut-off card that says "swipe" | measured in browser |
| R0208 | streaming poster | height | 320: **122px** · 344: **132.6px** · 360: **135.3px** · 375: **142px** · 390: **148.7px** · 393: **150px** · 402: **154px** · 412: **158.5px** · 430: **166.5px** · 440: **170.9px** · 820: **197.8px** · 1280: **223.9px** | Follows from width and shape, never set by hand | measured in browser |
| R0209 | streaming poster | ratio | **2:3** | One shape per row makes the row read as one line | measured in browser |
| R0210 | streaming poster | radius | 320–440: **12px** · 820–1280: **15px** | Bigger objects need bigger corners to look equally round | measured in browser |
| R0211 | streaming poster | gap | 320–344: **10px** · 360–440: **12px** · 820: **16px** · 1280: **20px** | Closer than the side margin, so cards read as one group | measured in browser |
| R0212 | streaming poster | fit | **whole picture shown** | No part of a poster may be cut by accident | measured in browser |
| R0213 | streaming poster | focal point | **50% 20%** | Faces sit in the upper third of film art | faces visible by eye |
| R0214 | streaming poster | edge line | **1px inside, white 8%** | Stops dark posters melting into a dark page | measured in browser |
| R0215 | streaming poster | shadow | **none** | A dark page cannot show a dark shadow; it only blurs | measured in browser |
| R0216 | streaming poster | glow | **none** | Glow around every card is noise; light belongs to the hero | measured in browser |
| R0217 | streaming poster | rest scale | **1** | Nothing is distorted at rest | measured in browser |
| R0218 | streaming poster | pressed scale | **0.96** | The finger needs an answer within a tenth of a second | measured in browser |
| R0219 | streaming poster | press time | **90ms in, 220ms out** | Under 0.1 s feels instant | measured in browser |
| R0220 | streaming poster | request width | 320–360: **280px** · 375–412: **320px** · 430–440: **360px** · 820: **280px** · 1280: **320px** | Exact pixels for a 3x screen: sharp, no waste | picture address |
| R0221 | streaming poster | quality | **75** | Highest saving before damage shows | picture address |
| R0222 | streaming poster | loading | **first 2 rows at once, rest right after** | First screen first; the rest before you reach it | measured in browser |
| R0223 | streaming poster | placeholder | **poster's own dark colour** | A dark tint is calmer than an empty hole | measured in browser |
| R0224 | streaming poster | fade in | **180ms** | Hides the moment the picture arrives | measured in browser |
| R0225 | streaming poster | caption place | **on picture: service name only** | Text on the picture keeps the row one clean shape | measured in browser |
| R0226 | streaming poster | caption gap | **10px from bottom edge** | Belongs to its card, not to the next row | measured in browser |
| R0227 | streaming poster | tap area | **at least 44x44px** | Smaller than 44px is missed by thumbs | measured in browser |
| R0228 | streaming poster | hover scale | **1.03, mouse only** | Mouse only; phones must not get stuck hovers | measured in browser |
| R0229 | streaming poster | focus ring | **3px white, 3px away** | Keyboard users must see where they are | measured in browser |
| R0230 | cinema poster | width | 320: **81.3px** · 344: **88.4px** · 360: **90.2px** · 375: **94.7px** · 390: **99.1px** · 393: **100px** · 402: **102.7px** · 412: **105.6px** · 430: **111px** · 440: **113.9px** · 820: **131.8px** · 1280: **149.3px** | Set by how many cards must be seen, plus a cut-off card that says "swipe" | measured in browser |
| R0231 | cinema poster | height | 320: **122px** · 344: **132.6px** · 360: **135.3px** · 375: **142px** · 390: **148.7px** · 393: **150px** · 402: **154px** · 412: **158.5px** · 430: **166.5px** · 440: **170.9px** · 820: **197.8px** · 1280: **223.9px** | Follows from width and shape, never set by hand | measured in browser |
| R0232 | cinema poster | ratio | **2:3** | One shape per row makes the row read as one line | measured in browser |
| R0233 | cinema poster | radius | 320–440: **12px** · 820–1280: **15px** | Bigger objects need bigger corners to look equally round | measured in browser |
| R0234 | cinema poster | gap | 320–344: **10px** · 360–440: **12px** · 820: **16px** · 1280: **20px** | Closer than the side margin, so cards read as one group | measured in browser |
| R0235 | cinema poster | fit | **whole picture shown** | No part of a poster may be cut by accident | measured in browser |
| R0236 | cinema poster | focal point | **50% 20%** | Faces sit in the upper third of film art | faces visible by eye |
| R0237 | cinema poster | edge line | **1px inside, white 8%** | Stops dark posters melting into a dark page | measured in browser |
| R0238 | cinema poster | shadow | **none** | A dark page cannot show a dark shadow; it only blurs | measured in browser |
| R0239 | cinema poster | glow | **none** | Glow around every card is noise; light belongs to the hero | measured in browser |
| R0240 | cinema poster | rest scale | **1** | Nothing is distorted at rest | measured in browser |
| R0241 | cinema poster | pressed scale | **0.96** | The finger needs an answer within a tenth of a second | measured in browser |
| R0242 | cinema poster | press time | **90ms in, 220ms out** | Under 0.1 s feels instant | measured in browser |
| R0243 | cinema poster | request width | 320–360: **280px** · 375–412: **320px** · 430–440: **360px** · 820: **280px** · 1280: **320px** | Exact pixels for a 3x screen: sharp, no waste | picture address |
| R0244 | cinema poster | quality | **75** | Highest saving before damage shows | picture address |
| R0245 | cinema poster | loading | **first 2 rows at once, rest right after** | First screen first; the rest before you reach it | measured in browser |
| R0246 | cinema poster | placeholder | **poster's own dark colour** | A dark tint is calmer than an empty hole | measured in browser |
| R0247 | cinema poster | fade in | **180ms** | Hides the moment the picture arrives | measured in browser |
| R0248 | cinema poster | caption place | **on picture: "Since 18 Dec"** | Text on the picture keeps the row one clean shape | measured in browser |
| R0249 | cinema poster | caption gap | **10px from bottom edge** | Belongs to its card, not to the next row | measured in browser |
| R0250 | cinema poster | tap area | **at least 44x44px** | Smaller than 44px is missed by thumbs | measured in browser |
| R0251 | cinema poster | hover scale | **1.03, mouse only** | Mouse only; phones must not get stuck hovers | measured in browser |
| R0252 | cinema poster | focus ring | **3px white, 3px away** | Keyboard users must see where they are | measured in browser |
| R0253 | related film poster | width | 320: **81.3px** · 344: **88.4px** · 360: **90.2px** · 375: **94.7px** · 390: **99.1px** · 393: **100px** · 402: **102.7px** · 412: **105.6px** · 430: **111px** · 440: **113.9px** · 820: **131.8px** · 1280: **149.3px** | Set by how many cards must be seen, plus a cut-off card that says "swipe" | measured in browser |
| R0254 | related film poster | height | 320: **122px** · 344: **132.6px** · 360: **135.3px** · 375: **142px** · 390: **148.7px** · 393: **150px** · 402: **154px** · 412: **158.5px** · 430: **166.5px** · 440: **170.9px** · 820: **197.8px** · 1280: **223.9px** | Follows from width and shape, never set by hand | measured in browser |
| R0255 | related film poster | ratio | **2:3** | One shape per row makes the row read as one line | measured in browser |
| R0256 | related film poster | radius | 320–440: **12px** · 820–1280: **15px** | Bigger objects need bigger corners to look equally round | measured in browser |
| R0257 | related film poster | gap | 320–344: **10px** · 360–440: **12px** · 820: **16px** · 1280: **20px** | Closer than the side margin, so cards read as one group | measured in browser |
| R0258 | related film poster | fit | **whole picture shown** | No part of a poster may be cut by accident | measured in browser |
| R0259 | related film poster | focal point | **50% 20%** | Faces sit in the upper third of film art | faces visible by eye |
| R0260 | related film poster | edge line | **1px inside, white 8%** | Stops dark posters melting into a dark page | measured in browser |
| R0261 | related film poster | shadow | **none** | A dark page cannot show a dark shadow; it only blurs | measured in browser |
| R0262 | related film poster | glow | **none** | Glow around every card is noise; light belongs to the hero | measured in browser |
| R0263 | related film poster | rest scale | **1** | Nothing is distorted at rest | measured in browser |
| R0264 | related film poster | pressed scale | **0.96** | The finger needs an answer within a tenth of a second | measured in browser |
| R0265 | related film poster | press time | **90ms in, 220ms out** | Under 0.1 s feels instant | measured in browser |
| R0266 | related film poster | request width | 320–360: **280px** · 375–412: **320px** · 430–440: **360px** · 820: **280px** · 1280: **320px** | Exact pixels for a 3x screen: sharp, no waste | picture address |
| R0267 | related film poster | quality | **75** | Highest saving before damage shows | picture address |
| R0268 | related film poster | loading | **first 2 rows at once, rest right after** | First screen first; the rest before you reach it | measured in browser |
| R0269 | related film poster | placeholder | **poster's own dark colour** | A dark tint is calmer than an empty hole | measured in browser |
| R0270 | related film poster | fade in | **180ms** | Hides the moment the picture arrives | measured in browser |
| R0271 | related film poster | caption place | **none** | Text on the picture keeps the row one clean shape | measured in browser |
| R0272 | related film poster | caption gap | **10px from bottom edge** | Belongs to its card, not to the next row | measured in browser |
| R0273 | related film poster | tap area | **at least 44x44px** | Smaller than 44px is missed by thumbs | measured in browser |
| R0274 | related film poster | hover scale | **1.03, mouse only** | Mouse only; phones must not get stuck hovers | measured in browser |
| R0275 | related film poster | focus ring | **3px white, 3px away** | Keyboard users must see where they are | measured in browser |
| R0276 | My List poster | width | 320: **81.3px** · 344: **88.4px** · 360: **90.2px** · 375: **94.7px** · 390: **99.1px** · 393: **100px** · 402: **102.7px** · 412: **105.6px** · 430: **111px** · 440: **113.9px** · 820: **131.8px** · 1280: **149.3px** | Set by how many cards must be seen, plus a cut-off card that says "swipe" | measured in browser |
| R0277 | My List poster | height | 320: **122px** · 344: **132.6px** · 360: **135.3px** · 375: **142px** · 390: **148.7px** · 393: **150px** · 402: **154px** · 412: **158.5px** · 430: **166.5px** · 440: **170.9px** · 820: **197.8px** · 1280: **223.9px** | Follows from width and shape, never set by hand | measured in browser |
| R0278 | My List poster | ratio | **2:3** | One shape per row makes the row read as one line | measured in browser |
| R0279 | My List poster | radius | 320–440: **12px** · 820–1280: **15px** | Bigger objects need bigger corners to look equally round | measured in browser |
| R0280 | My List poster | gap | 320–344: **10px** · 360–440: **12px** · 820: **16px** · 1280: **20px** | Closer than the side margin, so cards read as one group | measured in browser |
| R0281 | My List poster | fit | **whole picture shown** | No part of a poster may be cut by accident | measured in browser |
| R0282 | My List poster | focal point | **50% 20%** | Faces sit in the upper third of film art | faces visible by eye |
| R0283 | My List poster | edge line | **1px inside, white 8%** | Stops dark posters melting into a dark page | measured in browser |
| R0284 | My List poster | shadow | **none** | A dark page cannot show a dark shadow; it only blurs | measured in browser |
| R0285 | My List poster | glow | **none** | Glow around every card is noise; light belongs to the hero | measured in browser |
| R0286 | My List poster | rest scale | **1** | Nothing is distorted at rest | measured in browser |
| R0287 | My List poster | pressed scale | **0.96** | The finger needs an answer within a tenth of a second | measured in browser |
| R0288 | My List poster | press time | **90ms in, 220ms out** | Under 0.1 s feels instant | measured in browser |
| R0289 | My List poster | request width | 320–360: **280px** · 375–412: **320px** · 430–440: **360px** · 820: **280px** · 1280: **320px** | Exact pixels for a 3x screen: sharp, no waste | picture address |
| R0290 | My List poster | quality | **75** | Highest saving before damage shows | picture address |
| R0291 | My List poster | loading | **first 2 rows at once, rest right after** | First screen first; the rest before you reach it | measured in browser |
| R0292 | My List poster | placeholder | **poster's own dark colour** | A dark tint is calmer than an empty hole | measured in browser |
| R0293 | My List poster | fade in | **180ms** | Hides the moment the picture arrives | measured in browser |
| R0294 | My List poster | caption place | **none** | Text on the picture keeps the row one clean shape | measured in browser |
| R0295 | My List poster | caption gap | **10px from bottom edge** | Belongs to its card, not to the next row | measured in browser |
| R0296 | My List poster | tap area | **at least 44x44px** | Smaller than 44px is missed by thumbs | measured in browser |
| R0297 | My List poster | hover scale | **1.03, mouse only** | Mouse only; phones must not get stuck hovers | measured in browser |
| R0298 | My List poster | focus ring | **3px white, 3px away** | Keyboard users must see where they are | measured in browser |
| R0299 | wide story | width | 320: **194.7px** · 344: **210.6px** · 360: **217.2px** · 375: **227.2px** · 390: **237.1px** · 393: **239.1px** · 402: **245px** · 412: **251.7px** · 430: **263.6px** · 440: **270.2px** · 820: **301.2px** · 1280: **350.1px** | Set by how many cards must be seen, plus a cut-off card that says "swipe" | measured in browser |
| R0300 | wide story | height | 320: **139.1px** · 344: **150.4px** · 360: **155.2px** · 375: **162.3px** · 390: **169.3px** · 393: **170.8px** · 402: **175px** · 412: **179.8px** · 430: **188.3px** · 440: **193px** · 820: **215.1px** · 1280: **250.1px** | Follows from width and shape, never set by hand | measured in browser |
| R0301 | wide story | ratio | **7:5** | One shape per row makes the row read as one line | measured in browser |
| R0302 | wide story | radius | 320–440: **14px** · 820–1280: **17.5px** | Bigger objects need bigger corners to look equally round | measured in browser |
| R0303 | wide story | gap | 320–344: **10px** · 360–440: **12px** · 820: **16px** · 1280: **20px** | Closer than the side margin, so cards read as one group | measured in browser |
| R0304 | wide story | fit | **photo fills, face kept** | No part of a poster may be cut by accident | measured in browser |
| R0305 | wide story | focal point | **50% 20%** | Faces sit in the upper third of film art | faces visible by eye |
| R0306 | wide story | edge line | **1px inside, white 8%** | Stops dark posters melting into a dark page | measured in browser |
| R0307 | wide story | shadow | **none** | A dark page cannot show a dark shadow; it only blurs | measured in browser |
| R0308 | wide story | glow | **none** | Glow around every card is noise; light belongs to the hero | measured in browser |
| R0309 | wide story | rest scale | **1** | Nothing is distorted at rest | measured in browser |
| R0310 | wide story | pressed scale | **0.96** | The finger needs an answer within a tenth of a second | measured in browser |
| R0311 | wide story | press time | **90ms in, 220ms out** | Under 0.1 s feels instant | measured in browser |
| R0312 | wide story | request width | 320: **600px** · 344: **640px** · 360: **680px** · 375–393: **720px** · 402–412: **760px** · 430: **800px** · 440: **840px** · 820: **640px** · 1280: **720px** | Exact pixels for a 3x screen: sharp, no waste | picture address |
| R0313 | wide story | quality | **75** | Highest saving before damage shows | picture address |
| R0314 | wide story | loading | **first 2 rows at once, rest right after** | First screen first; the rest before you reach it | measured in browser |
| R0315 | wide story | placeholder | **poster's own dark colour** | A dark tint is calmer than an empty hole | measured in browser |
| R0316 | wide story | fade in | **180ms** | Hides the moment the picture arrives | measured in browser |
| R0317 | wide story | caption place | **below: headline, 2 lines** | Text on the picture keeps the row one clean shape | measured in browser |
| R0318 | wide story | caption gap | **8px** | Belongs to its card, not to the next row | measured in browser |
| R0319 | wide story | tap area | **at least 44x44px** | Smaller than 44px is missed by thumbs | measured in browser |
| R0320 | wide story | hover scale | **1.03, mouse only** | Mouse only; phones must not get stuck hovers | measured in browser |
| R0321 | wide story | focus ring | **3px white, 3px away** | Keyboard users must see where they are | measured in browser |
| R0322 | wide film | width | 320: **194.7px** · 344: **210.6px** · 360: **217.2px** · 375: **227.2px** · 390: **237.1px** · 393: **239.1px** · 402: **245px** · 412: **251.7px** · 430: **263.6px** · 440: **270.2px** · 820: **301.2px** · 1280: **350.1px** | Set by how many cards must be seen, plus a cut-off card that says "swipe" | measured in browser |
| R0323 | wide film | height | 320: **139.1px** · 344: **150.4px** · 360: **155.2px** · 375: **162.3px** · 390: **169.3px** · 393: **170.8px** · 402: **175px** · 412: **179.8px** · 430: **188.3px** · 440: **193px** · 820: **215.1px** · 1280: **250.1px** | Follows from width and shape, never set by hand | measured in browser |
| R0324 | wide film | ratio | **7:5** | One shape per row makes the row read as one line | measured in browser |
| R0325 | wide film | radius | 320–440: **14px** · 820–1280: **17.5px** | Bigger objects need bigger corners to look equally round | measured in browser |
| R0326 | wide film | gap | 320–344: **10px** · 360–440: **12px** · 820: **16px** · 1280: **20px** | Closer than the side margin, so cards read as one group | measured in browser |
| R0327 | wide film | fit | **photo fills, face kept** | No part of a poster may be cut by accident | measured in browser |
| R0328 | wide film | focal point | **50% 20%** | Faces sit in the upper third of film art | faces visible by eye |
| R0329 | wide film | edge line | **1px inside, white 8%** | Stops dark posters melting into a dark page | measured in browser |
| R0330 | wide film | shadow | **none** | A dark page cannot show a dark shadow; it only blurs | measured in browser |
| R0331 | wide film | glow | **none** | Glow around every card is noise; light belongs to the hero | measured in browser |
| R0332 | wide film | rest scale | **1** | Nothing is distorted at rest | measured in browser |
| R0333 | wide film | pressed scale | **0.96** | The finger needs an answer within a tenth of a second | measured in browser |
| R0334 | wide film | press time | **90ms in, 220ms out** | Under 0.1 s feels instant | measured in browser |
| R0335 | wide film | request width | 320: **600px** · 344: **640px** · 360: **680px** · 375–393: **720px** · 402–412: **760px** · 430: **800px** · 440: **840px** · 820: **640px** · 1280: **720px** | Exact pixels for a 3x screen: sharp, no waste | picture address |
| R0336 | wide film | quality | **75** | Highest saving before damage shows | picture address |
| R0337 | wide film | loading | **first 2 rows at once, rest right after** | First screen first; the rest before you reach it | measured in browser |
| R0338 | wide film | placeholder | **poster's own dark colour** | A dark tint is calmer than an empty hole | measured in browser |
| R0339 | wide film | fade in | **180ms** | Hides the moment the picture arrives | measured in browser |
| R0340 | wide film | caption place | **on picture, bottom-left** | Text on the picture keeps the row one clean shape | measured in browser |
| R0341 | wide film | caption gap | **10px from bottom edge** | Belongs to its card, not to the next row | measured in browser |
| R0342 | wide film | tap area | **at least 44x44px** | Smaller than 44px is missed by thumbs | measured in browser |
| R0343 | wide film | hover scale | **1.03, mouse only** | Mouse only; phones must not get stuck hovers | measured in browser |
| R0344 | wide film | focus ring | **3px white, 3px away** | Keyboard users must see where they are | measured in browser |
| R0345 | trailer still | width | 320: **194.7px** · 344: **210.6px** · 360: **217.2px** · 375: **227.2px** · 390: **237.1px** · 393: **239.1px** · 402: **245px** · 412: **251.7px** · 430: **263.6px** · 440: **270.2px** · 820: **301.2px** · 1280: **350.1px** | Set by how many cards must be seen, plus a cut-off card that says "swipe" | measured in browser |
| R0346 | trailer still | height | 320: **109.5px** · 344: **118.5px** · 360: **122.2px** · 375: **127.8px** · 390: **133.4px** · 393: **134.5px** · 402: **137.8px** · 412: **141.6px** · 430: **148.3px** · 440: **152px** · 820: **169.4px** · 1280: **197px** | Follows from width and shape, never set by hand | measured in browser |
| R0347 | trailer still | ratio | **16:9** | One shape per row makes the row read as one line | measured in browser |
| R0348 | trailer still | radius | 320–440: **14px** · 820–1280: **17.5px** | Bigger objects need bigger corners to look equally round | measured in browser |
| R0349 | trailer still | gap | 320–344: **10px** · 360–440: **12px** · 820: **16px** · 1280: **20px** | Closer than the side margin, so cards read as one group | measured in browser |
| R0350 | trailer still | fit | **photo fills, face kept** | No part of a poster may be cut by accident | measured in browser |
| R0351 | trailer still | focal point | **50% 20%** | Faces sit in the upper third of film art | faces visible by eye |
| R0352 | trailer still | edge line | **1px inside, white 8%** | Stops dark posters melting into a dark page | measured in browser |
| R0353 | trailer still | shadow | **none** | A dark page cannot show a dark shadow; it only blurs | measured in browser |
| R0354 | trailer still | glow | **none** | Glow around every card is noise; light belongs to the hero | measured in browser |
| R0355 | trailer still | rest scale | **1** | Nothing is distorted at rest | measured in browser |
| R0356 | trailer still | pressed scale | **0.96** | The finger needs an answer within a tenth of a second | measured in browser |
| R0357 | trailer still | press time | **90ms in, 220ms out** | Under 0.1 s feels instant | measured in browser |
| R0358 | trailer still | request width | 320: **600px** · 344: **640px** · 360: **680px** · 375–393: **720px** · 402–412: **760px** · 430: **800px** · 440: **840px** · 820: **640px** · 1280: **720px** | Exact pixels for a 3x screen: sharp, no waste | picture address |
| R0359 | trailer still | quality | **75** | Highest saving before damage shows | picture address |
| R0360 | trailer still | loading | **first 2 rows at once, rest right after** | First screen first; the rest before you reach it | measured in browser |
| R0361 | trailer still | placeholder | **poster's own dark colour** | A dark tint is calmer than an empty hole | measured in browser |
| R0362 | trailer still | fade in | **180ms** | Hides the moment the picture arrives | measured in browser |
| R0363 | trailer still | caption place | **on picture: Trailer and length** | Text on the picture keeps the row one clean shape | measured in browser |
| R0364 | trailer still | caption gap | **10px from bottom edge** | Belongs to its card, not to the next row | measured in browser |
| R0365 | trailer still | tap area | **at least 44x44px** | Smaller than 44px is missed by thumbs | measured in browser |
| R0366 | trailer still | hover scale | **1.03, mouse only** | Mouse only; phones must not get stuck hovers | measured in browser |
| R0367 | trailer still | focus ring | **3px white, 3px away** | Keyboard users must see where they are | measured in browser |
| R0368 | feature | width | 320: **288px** · 344: **312px** · 360: **320px** · 375: **335px** · 390: **350px** · 393: **353px** · 402: **362px** · 412: **372px** · 430: **390px** · 440: **400px** · 820: **343.6px** · 1280: **520px** | Set by how many cards must be seen, plus a cut-off card that says "swipe" | measured in browser |
| R0369 | feature | height | 320: **384px** · 344: **416px** · 360: **426.7px** · 375: **446.7px** · 390: **466.7px** · 393: **470.7px** · 402: **482.7px** · 412: **496px** · 430: **520px** · 440: **533.3px** · 820: **458.2px** · 1280: **693.3px** | Follows from width and shape, never set by hand | measured in browser |
| R0370 | feature | ratio | **3:4** | One shape per row makes the row read as one line | measured in browser |
| R0371 | feature | radius | 320–440: **18px** · 820–1280: **22.5px** | Bigger objects need bigger corners to look equally round | measured in browser |
| R0372 | feature | gap | 320–344: **10px** · 360–440: **12px** · 820: **16px** · 1280: **20px** | Closer than the side margin, so cards read as one group | measured in browser |
| R0373 | feature | fit | **full width kept; only the credits strip at the foot goes, under the caption** | No part of a poster may be cut by accident | measured in browser |
| R0374 | feature | focal point | **50% 20%** | Faces sit in the upper third of film art | faces visible by eye |
| R0375 | feature | edge line | **1px inside, white 8%** | Stops dark posters melting into a dark page | measured in browser |
| R0376 | feature | shadow | **none** | A dark page cannot show a dark shadow; it only blurs | measured in browser |
| R0377 | feature | glow | **none** | Glow around every card is noise; light belongs to the hero | measured in browser |
| R0378 | feature | rest scale | **1** | Nothing is distorted at rest | measured in browser |
| R0379 | feature | pressed scale | **0.98** | The finger needs an answer within a tenth of a second | measured in browser |
| R0380 | feature | press time | **90ms in, 220ms out** | Under 0.1 s feels instant | measured in browser |
| R0381 | feature | request width | 320: **880px** · 344–360: **960px** · 375: **1040px** · 390–393: **1080px** · 402–412: **1120px** · 430–440: **1200px** · 820: **720px** · 1280: **1040px** | Exact pixels for a 3x screen: sharp, no waste | picture address |
| R0382 | feature | quality | **80** | Highest saving before damage shows | picture address |
| R0383 | feature | loading | **first 2 rows at once, rest right after** | First screen first; the rest before you reach it | measured in browser |
| R0384 | feature | placeholder | **poster's own dark colour** | A dark tint is calmer than an empty hole | measured in browser |
| R0385 | feature | fade in | **180ms** | Hides the moment the picture arrives | measured in browser |
| R0386 | feature | caption place | **on picture: title and date** | Text on the picture keeps the row one clean shape | measured in browser |
| R0387 | feature | caption gap | **10px from bottom edge** | Belongs to its card, not to the next row | measured in browser |
| R0388 | feature | tap area | **at least 44x44px** | Smaller than 44px is missed by thumbs | measured in browser |
| R0389 | feature | hover scale | **1.03, mouse only** | Mouse only; phones must not get stuck hovers | measured in browser |
| R0390 | feature | focus ring | **3px white, 3px away** | Keyboard users must see where they are | measured in browser |
| R0391 | countdown feature | width | 320: **288px** · 344: **312px** · 360: **320px** · 375: **335px** · 390: **350px** · 393: **353px** · 402: **362px** · 412: **372px** · 430: **390px** · 440: **400px** · 820: **343.6px** · 1280: **520px** | Set by how many cards must be seen, plus a cut-off card that says "swipe" | measured in browser |
| R0392 | countdown feature | height | 320: **384px** · 344: **416px** · 360: **426.7px** · 375: **446.7px** · 390: **466.7px** · 393: **470.7px** · 402: **482.7px** · 412: **496px** · 430: **520px** · 440: **533.3px** · 820: **458.2px** · 1280: **693.3px** | Follows from width and shape, never set by hand | measured in browser |
| R0393 | countdown feature | ratio | **3:4** | One shape per row makes the row read as one line | measured in browser |
| R0394 | countdown feature | radius | 320–440: **18px** · 820–1280: **22.5px** | Bigger objects need bigger corners to look equally round | measured in browser |
| R0395 | countdown feature | gap | 320–344: **10px** · 360–440: **12px** · 820: **16px** · 1280: **20px** | Closer than the side margin, so cards read as one group | measured in browser |
| R0396 | countdown feature | fit | **full width kept; only the credits strip at the foot goes, under the caption** | No part of a poster may be cut by accident | measured in browser |
| R0397 | countdown feature | focal point | **50% 20%** | Faces sit in the upper third of film art | faces visible by eye |
| R0398 | countdown feature | edge line | **1px inside, white 8%** | Stops dark posters melting into a dark page | measured in browser |
| R0399 | countdown feature | shadow | **none** | A dark page cannot show a dark shadow; it only blurs | measured in browser |
| R0400 | countdown feature | glow | **none** | Glow around every card is noise; light belongs to the hero | measured in browser |
| R0401 | countdown feature | rest scale | **1** | Nothing is distorted at rest | measured in browser |
| R0402 | countdown feature | pressed scale | **0.98** | The finger needs an answer within a tenth of a second | measured in browser |
| R0403 | countdown feature | press time | **90ms in, 220ms out** | Under 0.1 s feels instant | measured in browser |
| R0404 | countdown feature | request width | 320: **880px** · 344–360: **960px** · 375: **1040px** · 390–393: **1080px** · 402–412: **1120px** · 430–440: **1200px** · 820: **720px** · 1280: **1040px** | Exact pixels for a 3x screen: sharp, no waste | picture address |
| R0405 | countdown feature | quality | **80** | Highest saving before damage shows | picture address |
| R0406 | countdown feature | loading | **first 2 rows at once, rest right after** | First screen first; the rest before you reach it | measured in browser |
| R0407 | countdown feature | placeholder | **poster's own dark colour** | A dark tint is calmer than an empty hole | measured in browser |
| R0408 | countdown feature | fade in | **180ms** | Hides the moment the picture arrives | measured in browser |
| R0409 | countdown feature | caption place | **on picture: title, date, big number** | Text on the picture keeps the row one clean shape | measured in browser |
| R0410 | countdown feature | caption gap | **10px from bottom edge** | Belongs to its card, not to the next row | measured in browser |
| R0411 | countdown feature | tap area | **at least 44x44px** | Smaller than 44px is missed by thumbs | measured in browser |
| R0412 | countdown feature | hover scale | **1.03, mouse only** | Mouse only; phones must not get stuck hovers | measured in browser |
| R0413 | countdown feature | focus ring | **3px white, 3px away** | Keyboard users must see where they are | measured in browser |
| R0414 | critic card | width | 320: **260px** · 344: **284px** · 360: **292px** · 375: **307px** · 390: **322px** · 393: **325px** · 402: **334px** · 412: **344px** · 430: **362px** · 440: **372px** · 820–1280: **340px** | Set by how many cards must be seen, plus a cut-off card that says "swipe" | measured in browser |
| R0415 | critic card | height | 320: **108.3px** · 344: **118.3px** · 360: **121.7px** · 375: **127.9px** · 390: **134.2px** · 393: **135.4px** · 402: **139.2px** · 412: **143.3px** · 430: **150.8px** · 440: **155px** · 820–1280: **141.7px** | Follows from width and shape, never set by hand | measured in browser |
| R0416 | critic card | ratio | **2.4** | One shape per row makes the row read as one line | measured in browser |
| R0417 | critic card | radius | 320–440: **18px** · 820–1280: **22.5px** | Bigger objects need bigger corners to look equally round | measured in browser |
| R0418 | critic card | gap | 320–344: **10px** · 360–440: **12px** · 820: **16px** · 1280: **20px** | Closer than the side margin, so cards read as one group | measured in browser |
| R0419 | critic card | fit | **whole picture shown** | No part of a poster may be cut by accident | measured in browser |
| R0420 | critic card | focal point | **50% 20%** | Faces sit in the upper third of film art | faces visible by eye |
| R0421 | critic card | edge line | **1px inside, white 8%** | Stops dark posters melting into a dark page | measured in browser |
| R0422 | critic card | shadow | **none** | A dark page cannot show a dark shadow; it only blurs | measured in browser |
| R0423 | critic card | glow | **none** | Glow around every card is noise; light belongs to the hero | measured in browser |
| R0424 | critic card | rest scale | **1** | Nothing is distorted at rest | measured in browser |
| R0425 | critic card | pressed scale | **0.98** | The finger needs an answer within a tenth of a second | measured in browser |
| R0426 | critic card | press time | **90ms in, 220ms out** | Under 0.1 s feels instant | measured in browser |
| R0427 | critic card | request width | 320: **800px** · 344–360: **880px** · 375: **960px** · 390–393: **1000px** · 402–412: **1040px** · 430–440: **1120px** · 820–1280: **680px** | Exact pixels for a 3x screen: sharp, no waste | picture address |
| R0428 | critic card | quality | **75** | Highest saving before damage shows | picture address |
| R0429 | critic card | loading | **first 2 rows at once, rest right after** | First screen first; the rest before you reach it | measured in browser |
| R0430 | critic card | placeholder | **poster's own dark colour** | A dark tint is calmer than an empty hole | measured in browser |
| R0431 | critic card | fade in | **180ms** | Hides the moment the picture arrives | measured in browser |
| R0432 | critic card | caption place | **beside poster: score, bar, name** | Text on the picture keeps the row one clean shape | measured in browser |
| R0433 | critic card | caption gap | **10px from bottom edge** | Belongs to its card, not to the next row | measured in browser |
| R0434 | critic card | tap area | **at least 44x44px** | Smaller than 44px is missed by thumbs | measured in browser |
| R0435 | critic card | hover scale | **1.03, mouse only** | Mouse only; phones must not get stuck hovers | measured in browser |
| R0436 | critic card | focus ring | **3px white, 3px away** | Keyboard users must see where they are | measured in browser |
| R0437 | person | width | 320: **76.1px** · 344: **82.8px** · 360: **84.4px** · 375: **88.6px** · 390: **92.8px** · 393: **93.6px** · 402: **96.1px** · 412: **98.9px** · 430: **103.9px** · 440: **106.7px** · 820: **108.1px** · 1280: **120px** | Set by how many cards must be seen, plus a cut-off card that says "swipe" | measured in browser |
| R0438 | person | height | 320: **76.1px** · 344: **82.8px** · 360: **84.4px** · 375: **88.6px** · 390: **92.8px** · 393: **93.6px** · 402: **96.1px** · 412: **98.9px** · 430: **103.9px** · 440: **106.7px** · 820: **108.1px** · 1280: **120px** | Follows from width and shape, never set by hand | measured in browser |
| R0439 | person | ratio | **1:1** | One shape per row makes the row read as one line | measured in browser |
| R0440 | person | radius | **50%** | Bigger objects need bigger corners to look equally round | measured in browser |
| R0441 | person | gap | 320–344: **10px** · 360–440: **12px** · 820: **16px** · 1280: **20px** | Closer than the side margin, so cards read as one group | measured in browser |
| R0442 | person | fit | **face fills circle** | No part of a poster may be cut by accident | measured in browser |
| R0443 | person | focal point | **50% 20%** | Faces sit in the upper third of film art | faces visible by eye |
| R0444 | person | edge line | **none** | Stops dark posters melting into a dark page | measured in browser |
| R0445 | person | shadow | **none** | A dark page cannot show a dark shadow; it only blurs | measured in browser |
| R0446 | person | glow | **none** | Glow around every card is noise; light belongs to the hero | measured in browser |
| R0447 | person | rest scale | **1** | Nothing is distorted at rest | measured in browser |
| R0448 | person | pressed scale | **0.96** | The finger needs an answer within a tenth of a second | measured in browser |
| R0449 | person | press time | **90ms in, 220ms out** | Under 0.1 s feels instant | measured in browser |
| R0450 | person | request width | 320: **240px** · 344–390: **280px** · 393–440: **320px** · 820–1280: **240px** | Exact pixels for a 3x screen: sharp, no waste | picture address |
| R0451 | person | quality | **75** | Highest saving before damage shows | picture address |
| R0452 | person | loading | **first 2 rows at once, rest right after** | First screen first; the rest before you reach it | measured in browser |
| R0453 | person | placeholder | **poster's own dark colour** | A dark tint is calmer than an empty hole | measured in browser |
| R0454 | person | fade in | **180ms** | Hides the moment the picture arrives | measured in browser |
| R0455 | person | caption place | **below: name, then role** | Text on the picture keeps the row one clean shape | measured in browser |
| R0456 | person | caption gap | **8px** | Belongs to its card, not to the next row | measured in browser |
| R0457 | person | tap area | **at least 44x44px** | Smaller than 44px is missed by thumbs | measured in browser |
| R0458 | person | hover scale | **1.03, mouse only** | Mouse only; phones must not get stuck hovers | measured in browser |
| R0459 | person | focus ring | **3px white, 3px away** | Keyboard users must see where they are | measured in browser |
| R0460 | genre tile | width | 320: **81.3px** · 344: **88.4px** · 360: **90.2px** · 375: **94.7px** · 390: **99.1px** · 393: **100px** · 402: **102.7px** · 412: **105.6px** · 430: **111px** · 440: **113.9px** · 820: **131.8px** · 1280: **149.3px** | Set by how many cards must be seen, plus a cut-off card that says "swipe" | measured in browser |
| R0461 | genre tile | height | 320: **122px** · 344: **132.6px** · 360: **135.3px** · 375: **142px** · 390: **148.7px** · 393: **150px** · 402: **154px** · 412: **158.5px** · 430: **166.5px** · 440: **170.9px** · 820: **197.8px** · 1280: **223.9px** | Follows from width and shape, never set by hand | measured in browser |
| R0462 | genre tile | ratio | **2:3** | One shape per row makes the row read as one line | measured in browser |
| R0463 | genre tile | radius | 320–440: **12px** · 820–1280: **15px** | Bigger objects need bigger corners to look equally round | measured in browser |
| R0464 | genre tile | gap | 320–344: **10px** · 360–440: **12px** · 820: **16px** · 1280: **20px** | Closer than the side margin, so cards read as one group | measured in browser |
| R0465 | genre tile | fit | **whole picture shown** | No part of a poster may be cut by accident | measured in browser |
| R0466 | genre tile | focal point | **50% 20%** | Faces sit in the upper third of film art | faces visible by eye |
| R0467 | genre tile | edge line | **1px inside, white 8%** | Stops dark posters melting into a dark page | measured in browser |
| R0468 | genre tile | shadow | **none** | A dark page cannot show a dark shadow; it only blurs | measured in browser |
| R0469 | genre tile | glow | **none** | Glow around every card is noise; light belongs to the hero | measured in browser |
| R0470 | genre tile | rest scale | **1** | Nothing is distorted at rest | measured in browser |
| R0471 | genre tile | pressed scale | **0.96** | The finger needs an answer within a tenth of a second | measured in browser |
| R0472 | genre tile | press time | **90ms in, 220ms out** | Under 0.1 s feels instant | measured in browser |
| R0473 | genre tile | request width | 320–360: **280px** · 375–412: **320px** · 430–440: **360px** · 820: **280px** · 1280: **320px** | Exact pixels for a 3x screen: sharp, no waste | picture address |
| R0474 | genre tile | quality | **75** | Highest saving before damage shows | picture address |
| R0475 | genre tile | loading | **first 2 rows at once, rest right after** | First screen first; the rest before you reach it | measured in browser |
| R0476 | genre tile | placeholder | **poster's own dark colour** | A dark tint is calmer than an empty hole | measured in browser |
| R0477 | genre tile | fade in | **180ms** | Hides the moment the picture arrives | measured in browser |
| R0478 | genre tile | caption place | **on picture, bottom-left** | Text on the picture keeps the row one clean shape | measured in browser |
| R0479 | genre tile | caption gap | **10px from bottom edge** | Belongs to its card, not to the next row | measured in browser |
| R0480 | genre tile | tap area | **at least 44x44px** | Smaller than 44px is missed by thumbs | measured in browser |
| R0481 | genre tile | hover scale | **1.03, mouse only** | Mouse only; phones must not get stuck hovers | measured in browser |
| R0482 | genre tile | focus ring | **3px white, 3px away** | Keyboard users must see where they are | measured in browser |
| R0483 | streaming service | width | 320: **139px** · 344: **151px** · 360: **154px** · 375: **161.5px** · 390: **169px** · 393: **170.5px** · 402: **175px** · 412: **180px** · 430: **189px** · 440: **194px** · 820–1280: **240px** | Set by how many cards must be seen, plus a cut-off card that says "swipe" | measured in browser |
| R0484 | streaming service | height | 320: **53.5px** · 344: **58.1px** · 360: **59.2px** · 375: **62.1px** · 390: **65px** · 393: **65.6px** · 402: **67.3px** · 412: **69.2px** · 430: **72.7px** · 440: **74.6px** · 820–1280: **92.3px** | Follows from width and shape, never set by hand | measured in browser |
| R0485 | streaming service | ratio | **2.6** | One shape per row makes the row read as one line | measured in browser |
| R0486 | streaming service | radius | 320–440: **16px** · 820–1280: **20px** | Bigger objects need bigger corners to look equally round | measured in browser |
| R0487 | streaming service | gap | 320–344: **10px** · 360–440: **12px** · 820: **16px** · 1280: **20px** | Closer than the side margin, so cards read as one group | measured in browser |
| R0488 | streaming service | fit | **no picture** | No part of a poster may be cut by accident | measured in browser |
| R0489 | streaming service | focal point | **50% 20%** | Faces sit in the upper third of film art | faces visible by eye |
| R0490 | streaming service | edge line | **1px inside, white 8%** | Stops dark posters melting into a dark page | measured in browser |
| R0491 | streaming service | shadow | **none** | A dark page cannot show a dark shadow; it only blurs | measured in browser |
| R0492 | streaming service | glow | **none** | Glow around every card is noise; light belongs to the hero | measured in browser |
| R0493 | streaming service | rest scale | **1** | Nothing is distorted at rest | measured in browser |
| R0494 | streaming service | pressed scale | **0.96** | The finger needs an answer within a tenth of a second | measured in browser |
| R0495 | streaming service | press time | **90ms in, 220ms out** | Under 0.1 s feels instant | measured in browser |
| R0496 | streaming service | request width | 320: **440px** · 344–360: **480px** · 375–393: **520px** · 402–412: **560px** · 430–440: **600px** · 820–1280: **480px** | Exact pixels for a 3x screen: sharp, no waste | picture address |
| R0497 | streaming service | quality | **75** | Highest saving before damage shows | picture address |
| R0498 | streaming service | loading | **first 2 rows at once, rest right after** | First screen first; the rest before you reach it | measured in browser |
| R0499 | streaming service | placeholder | **poster's own dark colour** | A dark tint is calmer than an empty hole | measured in browser |
| R0500 | streaming service | fade in | **180ms** | Hides the moment the picture arrives | measured in browser |
| R0501 | streaming service | caption place | **name, then "Watch" or "See availability"** | Text on the picture keeps the row one clean shape | measured in browser |
| R0502 | streaming service | caption gap | **10px from bottom edge** | Belongs to its card, not to the next row | measured in browser |
| R0503 | streaming service | tap area | **at least 44x44px** | Smaller than 44px is missed by thumbs | measured in browser |
| R0504 | streaming service | hover scale | **1.03, mouse only** | Mouse only; phones must not get stuck hovers | measured in browser |
| R0505 | streaming service | focus ring | **3px white, 3px away** | Keyboard users must see where they are | measured in browser |
| R0506 | review | width | 320–440: **168px** · 820–1280: **200px** | Set by how many cards must be seen, plus a cut-off card that says "swipe" | measured in browser |
| R0507 | review | height | 320–440: **134.4px** · 820–1280: **160px** | Follows from width and shape, never set by hand | measured in browser |
| R0508 | review | ratio | **1.2** | One shape per row makes the row read as one line | measured in browser |
| R0509 | review | radius | 320–440: **16px** · 820–1280: **20px** | Bigger objects need bigger corners to look equally round | measured in browser |
| R0510 | review | gap | 320–344: **10px** · 360–440: **12px** · 820: **16px** · 1280: **20px** | Closer than the side margin, so cards read as one group | measured in browser |
| R0511 | review | fit | **no picture** | No part of a poster may be cut by accident | measured in browser |
| R0512 | review | focal point | **50% 20%** | Faces sit in the upper third of film art | faces visible by eye |
| R0513 | review | edge line | **1px inside, white 8%** | Stops dark posters melting into a dark page | measured in browser |
| R0514 | review | shadow | **none** | A dark page cannot show a dark shadow; it only blurs | measured in browser |
| R0515 | review | glow | **none** | Glow around every card is noise; light belongs to the hero | measured in browser |
| R0516 | review | rest scale | **1** | Nothing is distorted at rest | measured in browser |
| R0517 | review | pressed scale | **0.96** | The finger needs an answer within a tenth of a second | measured in browser |
| R0518 | review | press time | **90ms in, 220ms out** | Under 0.1 s feels instant | measured in browser |
| R0519 | review | request width | 320–440: **520px** · 820–1280: **400px** | Exact pixels for a 3x screen: sharp, no waste | picture address |
| R0520 | review | quality | **75** | Highest saving before damage shows | picture address |
| R0521 | review | loading | **first 2 rows at once, rest right after** | First screen first; the rest before you reach it | measured in browser |
| R0522 | review | placeholder | **poster's own dark colour** | A dark tint is calmer than an empty hole | measured in browser |
| R0523 | review | fade in | **180ms** | Hides the moment the picture arrives | measured in browser |
| R0524 | review | caption place | **score, bar, publication, writer** | Text on the picture keeps the row one clean shape | measured in browser |
| R0525 | review | caption gap | **10px from bottom edge** | Belongs to its card, not to the next row | measured in browser |
| R0526 | review | tap area | **at least 44x44px** | Smaller than 44px is missed by thumbs | measured in browser |
| R0527 | review | hover scale | **1.03, mouse only** | Mouse only; phones must not get stuck hovers | measured in browser |
| R0528 | review | focus ring | **3px white, 3px away** | Keyboard users must see where they are | measured in browser |

### Home sections (156 decisions, 1,872 rules)

| No. | Part | What | Value | Why | How it is tested |
|---|---|---|---|---|---|
| R0529 | 01 Hero | order | **1** | One film at a time; the biggest thing you see | section list |
| R0530 | 01 Hero | card type | **full-width picture** | Neighbouring sections never share a size | measured in browser |
| R0531 | 01 Hero | top space | **0px** | About 3x the gap inside a section, so sections separate without lines | measured in browser |
| R0532 | 01 Hero | heading to cards | **no heading** | Closer to its cards than to the section above | measured in browser |
| R0533 | 01 Hero | side margin | 320–344: **16px** · 360–440: **20px** · 820: **32px** · 1280: **40px** | One edge down the whole page | measured in browser |
| R0534 | 01 Hero | end margin | 320–344: **16px** · 360–440: **20px** · 820: **32px** · 1280: **40px** | Last card stops on the same margin | measured in browser |
| R0535 | 01 Hero | min items | **3** | A row with holes looks broken | measured in browser |
| R0536 | 01 Hero | max items | **5** | Past this nobody swipes | measured in browser |
| R0537 | 01 Hero | if too few | **show 1, no dots** | Hide rather than show a gap | page with items removed |
| R0538 | 01 Hero | snap | **each card, to the margin** | Cards stop on the margin, never half way | measured in browser |
| R0539 | 01 Hero | bleed | **off the right edge** | Cards run off the right edge to show there is more | measured in browser |
| R0540 | 01 Hero | background | **poster colour, melting into page** | The page colour is quiet so posters can be loud | measured in browser |
| R0541 | 01 Hero | see all | **yes, whole heading taps** | Every row leads somewhere | link opens |
| R0542 | 02 In cinemas, Hyderabad | order | **2** | Most useful first; small cards after a huge one | section list |
| R0543 | 02 In cinemas, Hyderabad | card type | **small poster** | Neighbouring sections never share a size | measured in browser |
| R0544 | 02 In cinemas, Hyderabad | top space | 320–440: **20px** · 820: **52px** · 1280: **60px** | About 3x the gap inside a section, so sections separate without lines | measured in browser |
| R0545 | 02 In cinemas, Hyderabad | heading to cards | 320–440: **19px** · 820–1280: **22px** | Closer to its cards than to the section above | measured in browser |
| R0546 | 02 In cinemas, Hyderabad | side margin | 320–344: **16px** · 360–440: **20px** · 820: **32px** · 1280: **40px** | One edge down the whole page | measured in browser |
| R0547 | 02 In cinemas, Hyderabad | end margin | 320–344: **16px** · 360–440: **20px** · 820: **32px** · 1280: **40px** | Last card stops on the same margin | measured in browser |
| R0548 | 02 In cinemas, Hyderabad | min items | **4** | A row with holes looks broken | measured in browser |
| R0549 | 02 In cinemas, Hyderabad | max items | **12** | Past this nobody swipes | measured in browser |
| R0550 | 02 In cinemas, Hyderabad | if too few | **hide row** | Hide rather than show a gap | page with items removed |
| R0551 | 02 In cinemas, Hyderabad | snap | **each card, to the margin** | Cards stop on the margin, never half way | measured in browser |
| R0552 | 02 In cinemas, Hyderabad | bleed | **off the right edge** | Cards run off the right edge to show there is more | measured in browser |
| R0553 | 02 In cinemas, Hyderabad | background | **page** | The page colour is quiet so posters can be loud | measured in browser |
| R0554 | 02 In cinemas, Hyderabad | see all | **yes, whole heading taps** | Every row leads somewhere | link opens |
| R0555 | 03 Latest news | order | **3** | Second size: wide, to break the poster rhythm | section list |
| R0556 | 03 Latest news | card type | **wide story** | Neighbouring sections never share a size | measured in browser |
| R0557 | 03 Latest news | top space | 320–440: **37px** · 820: **52px** · 1280: **60px** | About 3x the gap inside a section, so sections separate without lines | measured in browser |
| R0558 | 03 Latest news | heading to cards | 320–440: **19px** · 820–1280: **22px** | Closer to its cards than to the section above | measured in browser |
| R0559 | 03 Latest news | side margin | 320–344: **16px** · 360–440: **20px** · 820: **32px** · 1280: **40px** | One edge down the whole page | measured in browser |
| R0560 | 03 Latest news | end margin | 320–344: **16px** · 360–440: **20px** · 820: **32px** · 1280: **40px** | Last card stops on the same margin | measured in browser |
| R0561 | 03 Latest news | min items | **2** | A row with holes looks broken | measured in browser |
| R0562 | 03 Latest news | max items | **8** | Past this nobody swipes | measured in browser |
| R0563 | 03 Latest news | if too few | **show 1 as feature** | Hide rather than show a gap | page with items removed |
| R0564 | 03 Latest news | snap | **each card, to the margin** | Cards stop on the margin, never half way | measured in browser |
| R0565 | 03 Latest news | bleed | **off the right edge** | Cards run off the right edge to show there is more | measured in browser |
| R0566 | 03 Latest news | background | **page** | The page colour is quiet so posters can be loud | measured in browser |
| R0567 | 03 Latest news | see all | **yes, whole heading taps** | Every row leads somewhere | link opens |
| R0568 | 04 Top rated by critics | order | **4** | Small again, but numbers make it different. Only films scoring 2.5 or more from at least 3 critics | section list |
| R0569 | 04 Top rated by critics | card type | **ranked poster** | Neighbouring sections never share a size | measured in browser |
| R0570 | 04 Top rated by critics | top space | 320–440: **37px** · 820: **52px** · 1280: **60px** | About 3x the gap inside a section, so sections separate without lines | measured in browser |
| R0571 | 04 Top rated by critics | heading to cards | 320–440: **19px** · 820–1280: **22px** | Closer to its cards than to the section above | measured in browser |
| R0572 | 04 Top rated by critics | side margin | 320–344: **16px** · 360–440: **20px** · 820: **32px** · 1280: **40px** | One edge down the whole page | measured in browser |
| R0573 | 04 Top rated by critics | end margin | 320–344: **16px** · 360–440: **20px** · 820: **32px** · 1280: **40px** | Last card stops on the same margin | measured in browser |
| R0574 | 04 Top rated by critics | min items | **5** | A row with holes looks broken | measured in browser |
| R0575 | 04 Top rated by critics | max items | **10** | Past this nobody swipes | measured in browser |
| R0576 | 04 Top rated by critics | if too few | **hide row** | Hide rather than show a gap | page with items removed |
| R0577 | 04 Top rated by critics | snap | **each card, to the margin** | Cards stop on the margin, never half way | measured in browser |
| R0578 | 04 Top rated by critics | bleed | **off the right edge** | Cards run off the right edge to show there is more | measured in browser |
| R0579 | 04 Top rated by critics | background | **page** | The page colour is quiet so posters can be loud | measured in browser |
| R0580 | 04 Top rated by critics | see all | **yes, whole heading taps** | Every row leads somewhere | link opens |
| R0581 | 05 Counting down | order | **5** | Third size: huge, one thing to look forward to | section list |
| R0582 | 05 Counting down | card type | **countdown feature** | Neighbouring sections never share a size | measured in browser |
| R0583 | 05 Counting down | top space | 320–440: **37px** · 820: **52px** · 1280: **60px** | About 3x the gap inside a section, so sections separate without lines | measured in browser |
| R0584 | 05 Counting down | heading to cards | 320–440: **19px** · 820–1280: **22px** | Closer to its cards than to the section above | measured in browser |
| R0585 | 05 Counting down | side margin | 320–344: **16px** · 360–440: **20px** · 820: **32px** · 1280: **40px** | One edge down the whole page | measured in browser |
| R0586 | 05 Counting down | end margin | 320–344: **16px** · 360–440: **20px** · 820: **32px** · 1280: **40px** | Last card stops on the same margin | measured in browser |
| R0587 | 05 Counting down | min items | **1** | A row with holes looks broken | measured in browser |
| R0588 | 05 Counting down | max items | **6** | Past this nobody swipes | measured in browser |
| R0589 | 05 Counting down | if too few | **hide row** | Hide rather than show a gap | page with items removed |
| R0590 | 05 Counting down | snap | **each card, to the margin** | Cards stop on the margin, never half way | measured in browser |
| R0591 | 05 Counting down | bleed | **off the right edge** | Cards run off the right edge to show there is more | measured in browser |
| R0592 | 05 Counting down | background | **page** | The page colour is quiet so posters can be loud | measured in browser |
| R0593 | 05 Counting down | see all | **yes, whole heading taps** | Every row leads somewhere | link opens |
| R0594 | 06 New on streaming | order | **6** | Back to small after huge | section list |
| R0595 | 06 New on streaming | card type | **streaming poster** | Neighbouring sections never share a size | measured in browser |
| R0596 | 06 New on streaming | top space | 320–440: **37px** · 820: **52px** · 1280: **60px** | About 3x the gap inside a section, so sections separate without lines | measured in browser |
| R0597 | 06 New on streaming | heading to cards | 320–440: **19px** · 820–1280: **22px** | Closer to its cards than to the section above | measured in browser |
| R0598 | 06 New on streaming | side margin | 320–344: **16px** · 360–440: **20px** · 820: **32px** · 1280: **40px** | One edge down the whole page | measured in browser |
| R0599 | 06 New on streaming | end margin | 320–344: **16px** · 360–440: **20px** · 820: **32px** · 1280: **40px** | Last card stops on the same margin | measured in browser |
| R0600 | 06 New on streaming | min items | **4** | A row with holes looks broken | measured in browser |
| R0601 | 06 New on streaming | max items | **12** | Past this nobody swipes | measured in browser |
| R0602 | 06 New on streaming | if too few | **hide row** | Hide rather than show a gap | page with items removed |
| R0603 | 06 New on streaming | snap | **each card, to the margin** | Cards stop on the margin, never half way | measured in browser |
| R0604 | 06 New on streaming | bleed | **off the right edge** | Cards run off the right edge to show there is more | measured in browser |
| R0605 | 06 New on streaming | background | **page** | The page colour is quiet so posters can be loud | measured in browser |
| R0606 | 06 New on streaming | see all | **yes, whole heading taps** | Every row leads somewhere | link opens |
| R0607 | 07 Stars | order | **7** | Circles reset the eye after rectangles | section list |
| R0608 | 07 Stars | card type | **person** | Neighbouring sections never share a size | measured in browser |
| R0609 | 07 Stars | top space | 320–440: **37px** · 820: **52px** · 1280: **60px** | About 3x the gap inside a section, so sections separate without lines | measured in browser |
| R0610 | 07 Stars | heading to cards | 320–440: **19px** · 820–1280: **22px** | Closer to its cards than to the section above | measured in browser |
| R0611 | 07 Stars | side margin | 320–344: **16px** · 360–440: **20px** · 820: **32px** · 1280: **40px** | One edge down the whole page | measured in browser |
| R0612 | 07 Stars | end margin | 320–344: **16px** · 360–440: **20px** · 820: **32px** · 1280: **40px** | Last card stops on the same margin | measured in browser |
| R0613 | 07 Stars | min items | **4** | A row with holes looks broken | measured in browser |
| R0614 | 07 Stars | max items | **14** | Past this nobody swipes | measured in browser |
| R0615 | 07 Stars | if too few | **hide row** | Hide rather than show a gap | page with items removed |
| R0616 | 07 Stars | snap | **each card, to the margin** | Cards stop on the margin, never half way | measured in browser |
| R0617 | 07 Stars | bleed | **off the right edge** | Cards run off the right edge to show there is more | measured in browser |
| R0618 | 07 Stars | background | **page** | The page colour is quiet so posters can be loud | measured in browser |
| R0619 | 07 Stars | see all | **yes, whole heading taps** | Every row leads somewhere | link opens |
| R0620 | 08 Director in focus | order | **8** | A second hero half way down | section list |
| R0621 | 08 Director in focus | card type | **full-width picture** | Neighbouring sections never share a size | measured in browser |
| R0622 | 08 Director in focus | top space | 320–440: **37px** · 820: **52px** · 1280: **60px** | About 3x the gap inside a section, so sections separate without lines | measured in browser |
| R0623 | 08 Director in focus | heading to cards | 320–440: **19px** · 820–1280: **22px** | Closer to its cards than to the section above | measured in browser |
| R0624 | 08 Director in focus | side margin | 320–344: **16px** · 360–440: **20px** · 820: **32px** · 1280: **40px** | One edge down the whole page | measured in browser |
| R0625 | 08 Director in focus | end margin | 320–344: **16px** · 360–440: **20px** · 820: **32px** · 1280: **40px** | Last card stops on the same margin | measured in browser |
| R0626 | 08 Director in focus | min items | **1** | A row with holes looks broken | measured in browser |
| R0627 | 08 Director in focus | max items | **1** | Past this nobody swipes | measured in browser |
| R0628 | 08 Director in focus | if too few | **hide section** | Hide rather than show a gap | page with items removed |
| R0629 | 08 Director in focus | snap | **each card, to the margin** | Cards stop on the margin, never half way | measured in browser |
| R0630 | 08 Director in focus | bleed | **no** | Cards run off the right edge to show there is more | measured in browser |
| R0631 | 08 Director in focus | background | **page** | The page colour is quiet so posters can be loud | measured in browser |
| R0632 | 08 Director in focus | see all | **no** | Every row leads somewhere | link opens |
| R0633 | 09 Essential Telugu films | order | **9** | Browsing row for people still scrolling | section list |
| R0634 | 09 Essential Telugu films | card type | **small poster** | Neighbouring sections never share a size | measured in browser |
| R0635 | 09 Essential Telugu films | top space | 320–440: **37px** · 820: **52px** · 1280: **60px** | About 3x the gap inside a section, so sections separate without lines | measured in browser |
| R0636 | 09 Essential Telugu films | heading to cards | 320–440: **19px** · 820–1280: **22px** | Closer to its cards than to the section above | measured in browser |
| R0637 | 09 Essential Telugu films | side margin | 320–344: **16px** · 360–440: **20px** · 820: **32px** · 1280: **40px** | One edge down the whole page | measured in browser |
| R0638 | 09 Essential Telugu films | end margin | 320–344: **16px** · 360–440: **20px** · 820: **32px** · 1280: **40px** | Last card stops on the same margin | measured in browser |
| R0639 | 09 Essential Telugu films | min items | **4** | A row with holes looks broken | measured in browser |
| R0640 | 09 Essential Telugu films | max items | **14** | Past this nobody swipes | measured in browser |
| R0641 | 09 Essential Telugu films | if too few | **hide row** | Hide rather than show a gap | page with items removed |
| R0642 | 09 Essential Telugu films | snap | **each card, to the margin** | Cards stop on the margin, never half way | measured in browser |
| R0643 | 09 Essential Telugu films | bleed | **off the right edge** | Cards run off the right edge to show there is more | measured in browser |
| R0644 | 09 Essential Telugu films | background | **page** | The page colour is quiet so posters can be loud | measured in browser |
| R0645 | 09 Essential Telugu films | see all | **yes, whole heading taps** | Every row leads somewhere | link opens |
| R0646 | 10 Trailers | order | **10** | Wide, to break the rhythm again | section list |
| R0647 | 10 Trailers | card type | **trailer still** | Neighbouring sections never share a size | measured in browser |
| R0648 | 10 Trailers | top space | 320–440: **37px** · 820: **52px** · 1280: **60px** | About 3x the gap inside a section, so sections separate without lines | measured in browser |
| R0649 | 10 Trailers | heading to cards | 320–440: **19px** · 820–1280: **22px** | Closer to its cards than to the section above | measured in browser |
| R0650 | 10 Trailers | side margin | 320–344: **16px** · 360–440: **20px** · 820: **32px** · 1280: **40px** | One edge down the whole page | measured in browser |
| R0651 | 10 Trailers | end margin | 320–344: **16px** · 360–440: **20px** · 820: **32px** · 1280: **40px** | Last card stops on the same margin | measured in browser |
| R0652 | 10 Trailers | min items | **2** | A row with holes looks broken | measured in browser |
| R0653 | 10 Trailers | max items | **8** | Past this nobody swipes | measured in browser |
| R0654 | 10 Trailers | if too few | **hide row** | Hide rather than show a gap | page with items removed |
| R0655 | 10 Trailers | snap | **each card, to the margin** | Cards stop on the margin, never half way | measured in browser |
| R0656 | 10 Trailers | bleed | **off the right edge** | Cards run off the right edge to show there is more | measured in browser |
| R0657 | 10 Trailers | background | **page** | The page colour is quiet so posters can be loud | measured in browser |
| R0658 | 10 Trailers | see all | **yes, whole heading taps** | Every row leads somewhere | link opens |
| R0659 | 11 Browse by genre | order | **11** | A way out when nothing above fits | section list |
| R0660 | 11 Browse by genre | card type | **genre tile** | Neighbouring sections never share a size | measured in browser |
| R0661 | 11 Browse by genre | top space | 320–440: **37px** · 820: **52px** · 1280: **60px** | About 3x the gap inside a section, so sections separate without lines | measured in browser |
| R0662 | 11 Browse by genre | heading to cards | 320–440: **19px** · 820–1280: **22px** | Closer to its cards than to the section above | measured in browser |
| R0663 | 11 Browse by genre | side margin | 320–344: **16px** · 360–440: **20px** · 820: **32px** · 1280: **40px** | One edge down the whole page | measured in browser |
| R0664 | 11 Browse by genre | end margin | 320–344: **16px** · 360–440: **20px** · 820: **32px** · 1280: **40px** | Last card stops on the same margin | measured in browser |
| R0665 | 11 Browse by genre | min items | **4** | A row with holes looks broken | measured in browser |
| R0666 | 11 Browse by genre | max items | **8** | Past this nobody swipes | measured in browser |
| R0667 | 11 Browse by genre | if too few | **hide row** | Hide rather than show a gap | page with items removed |
| R0668 | 11 Browse by genre | snap | **each card, to the margin** | Cards stop on the margin, never half way | measured in browser |
| R0669 | 11 Browse by genre | bleed | **off the right edge** | Cards run off the right edge to show there is more | measured in browser |
| R0670 | 11 Browse by genre | background | **page** | The page colour is quiet so posters can be loud | measured in browser |
| R0671 | 11 Browse by genre | see all | **yes, whole heading taps** | Every row leads somewhere | link opens |
| R0672 | 12 Browse by year | order | **12** | Last and quietest | section list |
| R0673 | 12 Browse by year | card type | **text buttons** | Neighbouring sections never share a size | measured in browser |
| R0674 | 12 Browse by year | top space | 320–440: **37px** · 820: **52px** · 1280: **60px** | About 3x the gap inside a section, so sections separate without lines | measured in browser |
| R0675 | 12 Browse by year | heading to cards | 320–440: **19px** · 820–1280: **22px** | Closer to its cards than to the section above | measured in browser |
| R0676 | 12 Browse by year | side margin | 320–344: **16px** · 360–440: **20px** · 820: **32px** · 1280: **40px** | One edge down the whole page | measured in browser |
| R0677 | 12 Browse by year | end margin | 320–344: **16px** · 360–440: **20px** · 820: **32px** · 1280: **40px** | Last card stops on the same margin | measured in browser |
| R0678 | 12 Browse by year | min items | **4** | A row with holes looks broken | measured in browser |
| R0679 | 12 Browse by year | max items | **13** | Past this nobody swipes | measured in browser |
| R0680 | 12 Browse by year | if too few | **hide row** | Hide rather than show a gap | page with items removed |
| R0681 | 12 Browse by year | snap | **each card, to the margin** | Cards stop on the margin, never half way | measured in browser |
| R0682 | 12 Browse by year | bleed | **off the right edge** | Cards run off the right edge to show there is more | measured in browser |
| R0683 | 12 Browse by year | background | **page** | The page colour is quiet so posters can be loud | measured in browser |
| R0684 | 12 Browse by year | see all | **yes, whole heading taps** | Every row leads somewhere | link opens |

### Film sections (143 decisions, 1,716 rules)

| No. | Part | What | Value | Why | How it is tested |
|---|---|---|---|---|---|
| R0685 | 01 Poster hero | order | **1** | Poster grows into place from the tapped card | section list |
| R0686 | 01 Poster hero | card type | **full-width picture** | Neighbouring sections never share a size | measured in browser |
| R0687 | 01 Poster hero | top space | **0px** | About 3x the gap inside a section, so sections separate without lines | measured in browser |
| R0688 | 01 Poster hero | heading to cards | **no heading** | Closer to its cards than to the section above | measured in browser |
| R0689 | 01 Poster hero | side margin | 320–344: **16px** · 360–440: **20px** · 820: **32px** · 1280: **40px** | One edge down the whole page | measured in browser |
| R0690 | 01 Poster hero | end margin | 320–344: **16px** · 360–440: **20px** · 820: **32px** · 1280: **40px** | Last card stops on the same margin | measured in browser |
| R0691 | 01 Poster hero | min items | **1** | A row with holes looks broken | measured in browser |
| R0692 | 01 Poster hero | max items | **1** | Past this nobody swipes | measured in browser |
| R0693 | 01 Poster hero | if too few | **title on plain colour** | Hide rather than show a gap | page with items removed |
| R0694 | 01 Poster hero | snap | **each card, to the margin** | Cards stop on the margin, never half way | measured in browser |
| R0695 | 01 Poster hero | bleed | **no** | Cards run off the right edge to show there is more | measured in browser |
| R0696 | 01 Poster hero | background | **poster colour, melting into page** | The page colour is quiet so posters can be loud | measured in browser |
| R0697 | 01 Poster hero | see all | **no** | Every row leads somewhere | link opens |
| R0698 | 02 Story | order | **2** | Must be seen without scrolling | section list |
| R0699 | 02 Story | card type | **two lines and More** | Neighbouring sections never share a size | measured in browser |
| R0700 | 02 Story | top space | 320–440: **37px** · 820: **52px** · 1280: **60px** | About 3x the gap inside a section, so sections separate without lines | measured in browser |
| R0701 | 02 Story | heading to cards | 320–440: **19px** · 820–1280: **22px** | Closer to its cards than to the section above | measured in browser |
| R0702 | 02 Story | side margin | 320–344: **16px** · 360–440: **20px** · 820: **32px** · 1280: **40px** | One edge down the whole page | measured in browser |
| R0703 | 02 Story | end margin | 320–344: **16px** · 360–440: **20px** · 820: **32px** · 1280: **40px** | Last card stops on the same margin | measured in browser |
| R0704 | 02 Story | min items | **1** | A row with holes looks broken | measured in browser |
| R0705 | 02 Story | max items | **1** | Past this nobody swipes | measured in browser |
| R0706 | 02 Story | if too few | **hide section** | Hide rather than show a gap | page with items removed |
| R0707 | 02 Story | snap | **each card, to the margin** | Cards stop on the margin, never half way | measured in browser |
| R0708 | 02 Story | bleed | **no** | Cards run off the right edge to show there is more | measured in browser |
| R0709 | 02 Story | background | **page** | The page colour is quiet so posters can be loud | measured in browser |
| R0710 | 02 Story | see all | **no** | Every row leads somewhere | link opens |
| R0711 | 03 Scores | order | **3** | The quick answer: is it good? | section list |
| R0712 | 03 Scores | card type | **number strip** | Neighbouring sections never share a size | measured in browser |
| R0713 | 03 Scores | top space | 320–440: **37px** · 820: **52px** · 1280: **60px** | About 3x the gap inside a section, so sections separate without lines | measured in browser |
| R0714 | 03 Scores | heading to cards | 320–440: **19px** · 820–1280: **22px** | Closer to its cards than to the section above | measured in browser |
| R0715 | 03 Scores | side margin | 320–344: **16px** · 360–440: **20px** · 820: **32px** · 1280: **40px** | One edge down the whole page | measured in browser |
| R0716 | 03 Scores | end margin | 320–344: **16px** · 360–440: **20px** · 820: **32px** · 1280: **40px** | Last card stops on the same margin | measured in browser |
| R0717 | 03 Scores | min items | **1** | A row with holes looks broken | measured in browser |
| R0718 | 03 Scores | max items | **3** | Past this nobody swipes | measured in browser |
| R0719 | 03 Scores | if too few | **hide section** | Hide rather than show a gap | page with items removed |
| R0720 | 03 Scores | snap | **each card, to the margin** | Cards stop on the margin, never half way | measured in browser |
| R0721 | 03 Scores | bleed | **off the right edge** | Cards run off the right edge to show there is more | measured in browser |
| R0722 | 03 Scores | background | **page** | The page colour is quiet so posters can be loud | measured in browser |
| R0723 | 03 Scores | see all | **no** | Every row leads somewhere | link opens |
| R0724 | 04 Trailer | order | **4** | People want to see it move | section list |
| R0725 | 04 Trailer | card type | **trailer still** | Neighbouring sections never share a size | measured in browser |
| R0726 | 04 Trailer | top space | 320–440: **37px** · 820: **52px** · 1280: **60px** | About 3x the gap inside a section, so sections separate without lines | measured in browser |
| R0727 | 04 Trailer | heading to cards | 320–440: **19px** · 820–1280: **22px** | Closer to its cards than to the section above | measured in browser |
| R0728 | 04 Trailer | side margin | 320–344: **16px** · 360–440: **20px** · 820: **32px** · 1280: **40px** | One edge down the whole page | measured in browser |
| R0729 | 04 Trailer | end margin | 320–344: **16px** · 360–440: **20px** · 820: **32px** · 1280: **40px** | Last card stops on the same margin | measured in browser |
| R0730 | 04 Trailer | min items | **1** | A row with holes looks broken | measured in browser |
| R0731 | 04 Trailer | max items | **3** | Past this nobody swipes | measured in browser |
| R0732 | 04 Trailer | if too few | **hide row** | Hide rather than show a gap | page with items removed |
| R0733 | 04 Trailer | snap | **each card, to the margin** | Cards stop on the margin, never half way | measured in browser |
| R0734 | 04 Trailer | bleed | **off the right edge** | Cards run off the right edge to show there is more | measured in browser |
| R0735 | 04 Trailer | background | **page** | The page colour is quiet so posters can be loud | measured in browser |
| R0736 | 04 Trailer | see all | **no** | Every row leads somewhere | link opens |
| R0737 | 05 Where to watch | order | **5** | The main job after "is it good?" | section list |
| R0738 | 05 Where to watch | card type | **streaming service** | Neighbouring sections never share a size | measured in browser |
| R0739 | 05 Where to watch | top space | 320–440: **37px** · 820: **52px** · 1280: **60px** | About 3x the gap inside a section, so sections separate without lines | measured in browser |
| R0740 | 05 Where to watch | heading to cards | 320–440: **19px** · 820–1280: **22px** | Closer to its cards than to the section above | measured in browser |
| R0741 | 05 Where to watch | side margin | 320–344: **16px** · 360–440: **20px** · 820: **32px** · 1280: **40px** | One edge down the whole page | measured in browser |
| R0742 | 05 Where to watch | end margin | 320–344: **16px** · 360–440: **20px** · 820: **32px** · 1280: **40px** | Last card stops on the same margin | measured in browser |
| R0743 | 05 Where to watch | min items | **1** | A row with holes looks broken | measured in browser |
| R0744 | 05 Where to watch | max items | **4** | Past this nobody swipes | measured in browser |
| R0745 | 05 Where to watch | if too few | **say "not listed yet"** | Hide rather than show a gap | page with items removed |
| R0746 | 05 Where to watch | snap | **each card, to the margin** | Cards stop on the margin, never half way | measured in browser |
| R0747 | 05 Where to watch | bleed | **off the right edge** | Cards run off the right edge to show there is more | measured in browser |
| R0748 | 05 Where to watch | background | **page** | The page colour is quiet so posters can be loud | measured in browser |
| R0749 | 05 Where to watch | see all | **yes, whole heading taps** | Every row leads somewhere | link opens |
| R0750 | 06 What critics say | order | **6** | Proof behind the score | section list |
| R0751 | 06 What critics say | card type | **review** | Neighbouring sections never share a size | measured in browser |
| R0752 | 06 What critics say | top space | 320–440: **37px** · 820: **52px** · 1280: **60px** | About 3x the gap inside a section, so sections separate without lines | measured in browser |
| R0753 | 06 What critics say | heading to cards | 320–440: **19px** · 820–1280: **22px** | Closer to its cards than to the section above | measured in browser |
| R0754 | 06 What critics say | side margin | 320–344: **16px** · 360–440: **20px** · 820: **32px** · 1280: **40px** | One edge down the whole page | measured in browser |
| R0755 | 06 What critics say | end margin | 320–344: **16px** · 360–440: **20px** · 820: **32px** · 1280: **40px** | Last card stops on the same margin | measured in browser |
| R0756 | 06 What critics say | min items | **1** | A row with holes looks broken | measured in browser |
| R0757 | 06 What critics say | max items | **40** | Past this nobody swipes | measured in browser |
| R0758 | 06 What critics say | if too few | **hide row** | Hide rather than show a gap | page with items removed |
| R0759 | 06 What critics say | snap | **each card, to the margin** | Cards stop on the margin, never half way | measured in browser |
| R0760 | 06 What critics say | bleed | **off the right edge** | Cards run off the right edge to show there is more | measured in browser |
| R0761 | 06 What critics say | background | **page** | The page colour is quiet so posters can be loud | measured in browser |
| R0762 | 06 What critics say | see all | **yes, whole heading taps** | Every row leads somewhere | link opens |
| R0763 | 07 Cast and crew | order | **7** | Circles break up rectangles | section list |
| R0764 | 07 Cast and crew | card type | **person** | Neighbouring sections never share a size | measured in browser |
| R0765 | 07 Cast and crew | top space | 320–440: **37px** · 820: **52px** · 1280: **60px** | About 3x the gap inside a section, so sections separate without lines | measured in browser |
| R0766 | 07 Cast and crew | heading to cards | 320–440: **19px** · 820–1280: **22px** | Closer to its cards than to the section above | measured in browser |
| R0767 | 07 Cast and crew | side margin | 320–344: **16px** · 360–440: **20px** · 820: **32px** · 1280: **40px** | One edge down the whole page | measured in browser |
| R0768 | 07 Cast and crew | end margin | 320–344: **16px** · 360–440: **20px** · 820: **32px** · 1280: **40px** | Last card stops on the same margin | measured in browser |
| R0769 | 07 Cast and crew | min items | **1** | A row with holes looks broken | measured in browser |
| R0770 | 07 Cast and crew | max items | **20** | Past this nobody swipes | measured in browser |
| R0771 | 07 Cast and crew | if too few | **hide row** | Hide rather than show a gap | page with items removed |
| R0772 | 07 Cast and crew | snap | **each card, to the margin** | Cards stop on the margin, never half way | measured in browser |
| R0773 | 07 Cast and crew | bleed | **off the right edge** | Cards run off the right edge to show there is more | measured in browser |
| R0774 | 07 Cast and crew | background | **page** | The page colour is quiet so posters can be loud | measured in browser |
| R0775 | 07 Cast and crew | see all | **yes, whole heading taps** | Every row leads somewhere | link opens |
| R0776 | 08 Box office | order | **8** | Only when a source is named | section list |
| R0777 | 08 Box office | card type | **number strip** | Neighbouring sections never share a size | measured in browser |
| R0778 | 08 Box office | top space | 320–440: **37px** · 820: **52px** · 1280: **60px** | About 3x the gap inside a section, so sections separate without lines | measured in browser |
| R0779 | 08 Box office | heading to cards | 320–440: **19px** · 820–1280: **22px** | Closer to its cards than to the section above | measured in browser |
| R0780 | 08 Box office | side margin | 320–344: **16px** · 360–440: **20px** · 820: **32px** · 1280: **40px** | One edge down the whole page | measured in browser |
| R0781 | 08 Box office | end margin | 320–344: **16px** · 360–440: **20px** · 820: **32px** · 1280: **40px** | Last card stops on the same margin | measured in browser |
| R0782 | 08 Box office | min items | **1** | A row with holes looks broken | measured in browser |
| R0783 | 08 Box office | max items | **4** | Past this nobody swipes | measured in browser |
| R0784 | 08 Box office | if too few | **hide section** | Hide rather than show a gap | page with items removed |
| R0785 | 08 Box office | snap | **each card, to the margin** | Cards stop on the margin, never half way | measured in browser |
| R0786 | 08 Box office | bleed | **off the right edge** | Cards run off the right edge to show there is more | measured in browser |
| R0787 | 08 Box office | background | **page** | The page colour is quiet so posters can be loud | measured in browser |
| R0788 | 08 Box office | see all | **yes, whole heading taps** | Every row leads somewhere | link opens |
| R0789 | 09 More from this director | order | **9** | Next film, closest match | section list |
| R0790 | 09 More from this director | card type | **related film poster** | Neighbouring sections never share a size | measured in browser |
| R0791 | 09 More from this director | top space | 320–440: **37px** · 820: **52px** · 1280: **60px** | About 3x the gap inside a section, so sections separate without lines | measured in browser |
| R0792 | 09 More from this director | heading to cards | 320–440: **19px** · 820–1280: **22px** | Closer to its cards than to the section above | measured in browser |
| R0793 | 09 More from this director | side margin | 320–344: **16px** · 360–440: **20px** · 820: **32px** · 1280: **40px** | One edge down the whole page | measured in browser |
| R0794 | 09 More from this director | end margin | 320–344: **16px** · 360–440: **20px** · 820: **32px** · 1280: **40px** | Last card stops on the same margin | measured in browser |
| R0795 | 09 More from this director | min items | **2** | A row with holes looks broken | measured in browser |
| R0796 | 09 More from this director | max items | **12** | Past this nobody swipes | measured in browser |
| R0797 | 09 More from this director | if too few | **join with next row** | Hide rather than show a gap | page with items removed |
| R0798 | 09 More from this director | snap | **each card, to the margin** | Cards stop on the margin, never half way | measured in browser |
| R0799 | 09 More from this director | bleed | **off the right edge** | Cards run off the right edge to show there is more | measured in browser |
| R0800 | 09 More from this director | background | **page** | The page colour is quiet so posters can be loud | measured in browser |
| R0801 | 09 More from this director | see all | **yes, whole heading taps** | Every row leads somewhere | link opens |
| R0802 | 10 Details | order | **10** | Facts, and a break between two poster rows | section list |
| R0803 | 10 Details | card type | **two-column list** | Neighbouring sections never share a size | measured in browser |
| R0804 | 10 Details | top space | 320–440: **37px** · 820: **52px** · 1280: **60px** | About 3x the gap inside a section, so sections separate without lines | measured in browser |
| R0805 | 10 Details | heading to cards | 320–440: **19px** · 820–1280: **22px** | Closer to its cards than to the section above | measured in browser |
| R0806 | 10 Details | side margin | 320–344: **16px** · 360–440: **20px** · 820: **32px** · 1280: **40px** | One edge down the whole page | measured in browser |
| R0807 | 10 Details | end margin | 320–344: **16px** · 360–440: **20px** · 820: **32px** · 1280: **40px** | Last card stops on the same margin | measured in browser |
| R0808 | 10 Details | min items | **2** | A row with holes looks broken | measured in browser |
| R0809 | 10 Details | max items | **12** | Past this nobody swipes | measured in browser |
| R0810 | 10 Details | if too few | **hide section** | Hide rather than show a gap | page with items removed |
| R0811 | 10 Details | snap | **each card, to the margin** | Cards stop on the margin, never half way | measured in browser |
| R0812 | 10 Details | bleed | **off the right edge** | Cards run off the right edge to show there is more | measured in browser |
| R0813 | 10 Details | background | **page** | The page colour is quiet so posters can be loud | measured in browser |
| R0814 | 10 Details | see all | **yes, whole heading taps** | Every row leads somewhere | link opens |
| R0815 | 11 You might also like | order | **11** | End on a next film, never a dead end | section list |
| R0816 | 11 You might also like | card type | **related film poster** | Neighbouring sections never share a size | measured in browser |
| R0817 | 11 You might also like | top space | 320–440: **37px** · 820: **52px** · 1280: **60px** | About 3x the gap inside a section, so sections separate without lines | measured in browser |
| R0818 | 11 You might also like | heading to cards | 320–440: **19px** · 820–1280: **22px** | Closer to its cards than to the section above | measured in browser |
| R0819 | 11 You might also like | side margin | 320–344: **16px** · 360–440: **20px** · 820: **32px** · 1280: **40px** | One edge down the whole page | measured in browser |
| R0820 | 11 You might also like | end margin | 320–344: **16px** · 360–440: **20px** · 820: **32px** · 1280: **40px** | Last card stops on the same margin | measured in browser |
| R0821 | 11 You might also like | min items | **4** | A row with holes looks broken | measured in browser |
| R0822 | 11 You might also like | max items | **12** | Past this nobody swipes | measured in browser |
| R0823 | 11 You might also like | if too few | **hide row** | Hide rather than show a gap | page with items removed |
| R0824 | 11 You might also like | snap | **each card, to the margin** | Cards stop on the margin, never half way | measured in browser |
| R0825 | 11 You might also like | bleed | **off the right edge** | Cards run off the right edge to show there is more | measured in browser |
| R0826 | 11 You might also like | background | **page** | The page colour is quiet so posters can be loud | measured in browser |
| R0827 | 11 You might also like | see all | **yes, whole heading taps** | Every row leads somewhere | link opens |

### Materials (121 decisions, 1,452 rules)

| No. | Part | What | Value | Why | How it is tested |
|---|---|---|---|---|---|
| R0828 | bottom bar glass | fill | **#28262a** | From the material list | measured in browser |
| R0829 | bottom bar glass | opacity | **50%** | Lets the picture through while text stays readable | measured in browser |
| R0830 | bottom bar glass | blur | **18px** | Enough to lose shapes, not colour | measured in browser |
| R0831 | bottom bar glass | saturation | **190%** | Blur greys colours; this puts them back | measured in browser |
| R0832 | bottom bar glass | top highlight | **white 28%** | A thin line of light makes glass look like glass | measured in browser |
| R0833 | bottom bar glass | edge line | **white 13%** | Stops dark posters melting into a dark page | measured in browser |
| R0834 | bottom bar glass | radius | **pill** | Bigger objects need bigger corners to look equally round | measured in browser |
| R0835 | bottom bar glass | fallback | **#28262a at 96%** | Phones that cannot blur get a solid colour | blur switched off |
| R0836 | bottom bar glass | shadow | **0 10px 30px black 40%** | A dark page cannot show a dark shadow; it only blurs | measured in browser |
| R0837 | bottom bar glass | glow | **none** | Glow around every card is noise; light belongs to the hero | measured in browser |
| R0838 | bottom bar glass | text contrast | **4.5:1 or more** | Checked on the brightest poster behind it | contrast formula on brightest frame |
| R0839 | active tab | fill | **#ffffff** | From the material list | measured in browser |
| R0840 | active tab | opacity | **20%** | Lets the picture through while text stays readable | measured in browser |
| R0841 | active tab | blur | **0** | Enough to lose shapes, not colour | measured in browser |
| R0842 | active tab | saturation | **100%** | Blur greys colours; this puts them back | measured in browser |
| R0843 | active tab | top highlight | **none** | A thin line of light makes glass look like glass | measured in browser |
| R0844 | active tab | edge line | **none** | Stops dark posters melting into a dark page | measured in browser |
| R0845 | active tab | radius | **pill** | Bigger objects need bigger corners to look equally round | measured in browser |
| R0846 | active tab | fallback | **#5a585c** | Phones that cannot blur get a solid colour | blur switched off |
| R0847 | active tab | shadow | **none** | A dark page cannot show a dark shadow; it only blurs | measured in browser |
| R0848 | active tab | glow | **none** | Glow around every card is noise; light belongs to the hero | measured in browser |
| R0849 | active tab | text contrast | **4.5:1 or more** | Checked on the brightest poster behind it | contrast formula on brightest frame |
| R0850 | search button glass | fill | **#28262a** | From the material list | measured in browser |
| R0851 | search button glass | opacity | **50%** | Lets the picture through while text stays readable | measured in browser |
| R0852 | search button glass | blur | **18px** | Enough to lose shapes, not colour | measured in browser |
| R0853 | search button glass | saturation | **190%** | Blur greys colours; this puts them back | measured in browser |
| R0854 | search button glass | top highlight | **white 28%** | A thin line of light makes glass look like glass | measured in browser |
| R0855 | search button glass | edge line | **white 13%** | Stops dark posters melting into a dark page | measured in browser |
| R0856 | search button glass | radius | **circle** | Bigger objects need bigger corners to look equally round | measured in browser |
| R0857 | search button glass | fallback | **#28262a at 96%** | Phones that cannot blur get a solid colour | blur switched off |
| R0858 | search button glass | shadow | **0 10px 30px black 40%** | A dark page cannot show a dark shadow; it only blurs | measured in browser |
| R0859 | search button glass | glow | **none** | Glow around every card is noise; light belongs to the hero | measured in browser |
| R0860 | search button glass | text contrast | **4.5:1 or more** | Checked on the brightest poster behind it | contrast formula on brightest frame |
| R0861 | back and share glass | fill | **#141216** | From the material list | measured in browser |
| R0862 | back and share glass | opacity | **45%** | Lets the picture through while text stays readable | measured in browser |
| R0863 | back and share glass | blur | **14px** | Enough to lose shapes, not colour | measured in browser |
| R0864 | back and share glass | saturation | **160%** | Blur greys colours; this puts them back | measured in browser |
| R0865 | back and share glass | top highlight | **white 18%** | A thin line of light makes glass look like glass | measured in browser |
| R0866 | back and share glass | edge line | **white 10%** | Stops dark posters melting into a dark page | measured in browser |
| R0867 | back and share glass | radius | **circle** | Bigger objects need bigger corners to look equally round | measured in browser |
| R0868 | back and share glass | fallback | **#141216 at 92%** | Phones that cannot blur get a solid colour | blur switched off |
| R0869 | back and share glass | shadow | **none** | A dark page cannot show a dark shadow; it only blurs | measured in browser |
| R0870 | back and share glass | glow | **none** | Glow around every card is noise; light belongs to the hero | measured in browser |
| R0871 | back and share glass | text contrast | **4.5:1 or more** | Checked on the brightest poster behind it | contrast formula on brightest frame |
| R0872 | top bar after scroll | fill | **#0b0b0d** | From the material list | measured in browser |
| R0873 | top bar after scroll | opacity | **72%** | Lets the picture through while text stays readable | measured in browser |
| R0874 | top bar after scroll | blur | **20px** | Enough to lose shapes, not colour | measured in browser |
| R0875 | top bar after scroll | saturation | **180%** | Blur greys colours; this puts them back | measured in browser |
| R0876 | top bar after scroll | top highlight | **none** | A thin line of light makes glass look like glass | measured in browser |
| R0877 | top bar after scroll | edge line | **white 8% below** | Stops dark posters melting into a dark page | measured in browser |
| R0878 | top bar after scroll | radius | **square** | Bigger objects need bigger corners to look equally round | measured in browser |
| R0879 | top bar after scroll | fallback | **#0b0b0d at 96%** | Phones that cannot blur get a solid colour | blur switched off |
| R0880 | top bar after scroll | shadow | **none** | A dark page cannot show a dark shadow; it only blurs | measured in browser |
| R0881 | top bar after scroll | glow | **none** | Glow around every card is noise; light belongs to the hero | measured in browser |
| R0882 | top bar after scroll | text contrast | **4.5:1 or more** | Checked on the brightest poster behind it | contrast formula on brightest frame |
| R0883 | poster melt | fill | **poster dark colour** | From the material list | measured in browser |
| R0884 | poster melt | opacity | **0% to 88%** | Lets the picture through while text stays readable | measured in browser |
| R0885 | poster melt | blur | **6px at the foot** | Enough to lose shapes, not colour | measured in browser |
| R0886 | poster melt | saturation | **120%** | Blur greys colours; this puts them back | measured in browser |
| R0887 | poster melt | top highlight | **none** | A thin line of light makes glass look like glass | measured in browser |
| R0888 | poster melt | edge line | **none** | Stops dark posters melting into a dark page | measured in browser |
| R0889 | poster melt | radius | **follows card** | Bigger objects need bigger corners to look equally round | measured in browser |
| R0890 | poster melt | fallback | **colour fade only** | Phones that cannot blur get a solid colour | blur switched off |
| R0891 | poster melt | shadow | **none** | A dark page cannot show a dark shadow; it only blurs | measured in browser |
| R0892 | poster melt | glow | **none** | Glow around every card is noise; light belongs to the hero | measured in browser |
| R0893 | poster melt | text contrast | **4.5:1 or more** | Checked on the brightest poster behind it | contrast formula on brightest frame |
| R0894 | hero melt | fill | **poster dark colour** | From the material list | measured in browser |
| R0895 | hero melt | opacity | **0% to 100%** | Lets the picture through while text stays readable | measured in browser |
| R0896 | hero melt | blur | **0** | Enough to lose shapes, not colour | measured in browser |
| R0897 | hero melt | saturation | **100%** | Blur greys colours; this puts them back | measured in browser |
| R0898 | hero melt | top highlight | **none** | A thin line of light makes glass look like glass | measured in browser |
| R0899 | hero melt | edge line | **none** | Stops dark posters melting into a dark page | measured in browser |
| R0900 | hero melt | radius | **square** | Bigger objects need bigger corners to look equally round | measured in browser |
| R0901 | hero melt | fallback | **same** | Phones that cannot blur get a solid colour | blur switched off |
| R0902 | hero melt | shadow | **none** | A dark page cannot show a dark shadow; it only blurs | measured in browser |
| R0903 | hero melt | glow | **none** | Glow around every card is noise; light belongs to the hero | measured in browser |
| R0904 | hero melt | text contrast | **4.5:1 or more** | Checked on the brightest poster behind it | contrast formula on brightest frame |
| R0905 | raised card | fill | **#17171b** | From the material list | measured in browser |
| R0906 | raised card | opacity | **100%** | Lets the picture through while text stays readable | measured in browser |
| R0907 | raised card | blur | **0** | Enough to lose shapes, not colour | measured in browser |
| R0908 | raised card | saturation | **100%** | Blur greys colours; this puts them back | measured in browser |
| R0909 | raised card | top highlight | **white 9%** | A thin line of light makes glass look like glass | measured in browser |
| R0910 | raised card | edge line | **white 9%** | Stops dark posters melting into a dark page | measured in browser |
| R0911 | raised card | radius | **16px** | Bigger objects need bigger corners to look equally round | measured in browser |
| R0912 | raised card | fallback | **same** | Phones that cannot blur get a solid colour | blur switched off |
| R0913 | raised card | shadow | **none** | A dark page cannot show a dark shadow; it only blurs | measured in browser |
| R0914 | raised card | glow | **none** | Glow around every card is noise; light belongs to the hero | measured in browser |
| R0915 | raised card | text contrast | **4.5:1 or more** | Checked on the brightest poster behind it | contrast formula on brightest frame |
| R0916 | number strip | fill | **none** | From the material list | measured in browser |
| R0917 | number strip | opacity | **0%** | Lets the picture through while text stays readable | measured in browser |
| R0918 | number strip | blur | **0** | Enough to lose shapes, not colour | measured in browser |
| R0919 | number strip | saturation | **100%** | Blur greys colours; this puts them back | measured in browser |
| R0920 | number strip | top highlight | **none** | A thin line of light makes glass look like glass | measured in browser |
| R0921 | number strip | edge line | **white 14% lines** | Stops dark posters melting into a dark page | measured in browser |
| R0922 | number strip | radius | **none** | Bigger objects need bigger corners to look equally round | measured in browser |
| R0923 | number strip | fallback | **same** | Phones that cannot blur get a solid colour | blur switched off |
| R0924 | number strip | shadow | **none** | A dark page cannot show a dark shadow; it only blurs | measured in browser |
| R0925 | number strip | glow | **none** | Glow around every card is noise; light belongs to the hero | measured in browser |
| R0926 | number strip | text contrast | **4.5:1 or more** | Checked on the brightest poster behind it | contrast formula on brightest frame |
| R0927 | sheet (search, list) | fill | **#131316** | From the material list | measured in browser |
| R0928 | sheet (search, list) | opacity | **100%** | Lets the picture through while text stays readable | measured in browser |
| R0929 | sheet (search, list) | blur | **0** | Enough to lose shapes, not colour | measured in browser |
| R0930 | sheet (search, list) | saturation | **100%** | Blur greys colours; this puts them back | measured in browser |
| R0931 | sheet (search, list) | top highlight | **none** | A thin line of light makes glass look like glass | measured in browser |
| R0932 | sheet (search, list) | edge line | **none** | Stops dark posters melting into a dark page | measured in browser |
| R0933 | sheet (search, list) | radius | **24px on desktop** | Bigger objects need bigger corners to look equally round | measured in browser |
| R0934 | sheet (search, list) | fallback | **same** | Phones that cannot blur get a solid colour | blur switched off |
| R0935 | sheet (search, list) | shadow | **none** | A dark page cannot show a dark shadow; it only blurs | measured in browser |
| R0936 | sheet (search, list) | glow | **none** | Glow around every card is noise; light belongs to the hero | measured in browser |
| R0937 | sheet (search, list) | text contrast | **4.5:1 or more** | Checked on the brightest poster behind it | contrast formula on brightest frame |
| R0938 | behind trailer | fill | **#000000** | From the material list | measured in browser |
| R0939 | behind trailer | opacity | **92%** | Lets the picture through while text stays readable | measured in browser |
| R0940 | behind trailer | blur | **0** | Enough to lose shapes, not colour | measured in browser |
| R0941 | behind trailer | saturation | **100%** | Blur greys colours; this puts them back | measured in browser |
| R0942 | behind trailer | top highlight | **none** | A thin line of light makes glass look like glass | measured in browser |
| R0943 | behind trailer | edge line | **none** | Stops dark posters melting into a dark page | measured in browser |
| R0944 | behind trailer | radius | **none** | Bigger objects need bigger corners to look equally round | measured in browser |
| R0945 | behind trailer | fallback | **same** | Phones that cannot blur get a solid colour | blur switched off |
| R0946 | behind trailer | shadow | **none** | A dark page cannot show a dark shadow; it only blurs | measured in browser |
| R0947 | behind trailer | glow | **none** | Glow around every card is noise; light belongs to the hero | measured in browser |
| R0948 | behind trailer | text contrast | **4.5:1 or more** | Checked on the brightest poster behind it | contrast formula on brightest frame |

### Motion (98 decisions, 1,176 rules)

| No. | Part | What | Value | Why | How it is tested |
|---|---|---|---|---|---|
| R0949 | press a card | duration | **90ms** | Bigger movement, longer time, never over half a second | frame count |
| R0950 | press a card | easing | **ease-out** | Fast start, soft landing, like a real object | measured in browser |
| R0951 | press a card | moves | **scale only** | Only these can be animated without stutter | measured in browser |
| R0952 | press a card | distance | **to 0.96** | Short travel is calm | measured in browser |
| R0953 | press a card | delay | **0ms** | Waiting is never decoration | measured in browser |
| R0954 | press a card | reduced motion | **cross-fade 120ms** | Some people get dizzy | setting switched on |
| R0955 | press a card | interruptible | **yes** | The finger always wins | touch during movement |
| R0956 | release a card | duration | **220ms** | Bigger movement, longer time, never over half a second | frame count |
| R0957 | release a card | easing | **spring, no bounce** | Fast start, soft landing, like a real object | measured in browser |
| R0958 | release a card | moves | **scale only** | Only these can be animated without stutter | measured in browser |
| R0959 | release a card | distance | **to 1** | Short travel is calm | measured in browser |
| R0960 | release a card | delay | **0ms** | Waiting is never decoration | measured in browser |
| R0961 | release a card | reduced motion | **cross-fade 120ms** | Some people get dizzy | setting switched on |
| R0962 | release a card | interruptible | **yes** | The finger always wins | touch during movement |
| R0963 | card opens film | duration | **380ms** | Bigger movement, longer time, never over half a second | frame count |
| R0964 | card opens film | easing | **cubic (.2,.8,.2,1)** | Fast start, soft landing, like a real object | measured in browser |
| R0965 | card opens film | moves | **position and scale only** | Only these can be animated without stutter | measured in browser |
| R0966 | card opens film | distance | **card to full width** | Short travel is calm | measured in browser |
| R0967 | card opens film | delay | **0ms** | Waiting is never decoration | measured in browser |
| R0968 | card opens film | reduced motion | **cross-fade 120ms** | Some people get dizzy | setting switched on |
| R0969 | card opens film | interruptible | **yes** | The finger always wins | touch during movement |
| R0970 | back to list | duration | **300ms** | Bigger movement, longer time, never over half a second | frame count |
| R0971 | back to list | easing | **cubic (.2,.8,.2,1)** | Fast start, soft landing, like a real object | measured in browser |
| R0972 | back to list | moves | **position and scale only** | Only these can be animated without stutter | measured in browser |
| R0973 | back to list | distance | **full width to card** | Short travel is calm | measured in browser |
| R0974 | back to list | delay | **0ms** | Waiting is never decoration | measured in browser |
| R0975 | back to list | reduced motion | **cross-fade 120ms** | Some people get dizzy | setting switched on |
| R0976 | back to list | interruptible | **yes** | The finger always wins | touch during movement |
| R0977 | hero swipe | duration | **follows finger** | Bigger movement, longer time, never over half a second | frame count |
| R0978 | hero swipe | easing | **1:1 with finger** | Fast start, soft landing, like a real object | measured in browser |
| R0979 | hero swipe | moves | **position only** | Only these can be animated without stutter | measured in browser |
| R0980 | hero swipe | distance | **one screen** | Short travel is calm | measured in browser |
| R0981 | hero swipe | delay | **0ms** | Waiting is never decoration | measured in browser |
| R0982 | hero swipe | reduced motion | **cross-fade 120ms** | Some people get dizzy | setting switched on |
| R0983 | hero swipe | interruptible | **yes** | The finger always wins | touch during movement |
| R0984 | hero colour change | duration | **follows finger** | Bigger movement, longer time, never over half a second | frame count |
| R0985 | hero colour change | easing | **1:1 with finger** | Fast start, soft landing, like a real object | measured in browser |
| R0986 | hero colour change | moves | **opacity only** | Only these can be animated without stutter | measured in browser |
| R0987 | hero colour change | distance | **two colours mix** | Short travel is calm | measured in browser |
| R0988 | hero colour change | delay | **0ms** | Waiting is never decoration | measured in browser |
| R0989 | hero colour change | reduced motion | **cross-fade 120ms** | Some people get dizzy | setting switched on |
| R0990 | hero colour change | interruptible | **yes** | The finger always wins | touch during movement |
| R0991 | hero dot grows | duration | **300ms** | Bigger movement, longer time, never over half a second | frame count |
| R0992 | hero dot grows | easing | **ease-out** | Fast start, soft landing, like a real object | measured in browser |
| R0993 | hero dot grows | moves | **scale only** | Only these can be animated without stutter | measured in browser |
| R0994 | hero dot grows | distance | **7 to 24px** | Short travel is calm | measured in browser |
| R0995 | hero dot grows | delay | **0ms** | Waiting is never decoration | measured in browser |
| R0996 | hero dot grows | reduced motion | **cross-fade 120ms** | Some people get dizzy | setting switched on |
| R0997 | hero dot grows | interruptible | **yes** | The finger always wins | touch during movement |
| R0998 | picture arrives | duration | **180ms** | Bigger movement, longer time, never over half a second | frame count |
| R0999 | picture arrives | easing | **ease-out** | Fast start, soft landing, like a real object | measured in browser |
| R1000 | picture arrives | moves | **opacity only** | Only these can be animated without stutter | measured in browser |
| R1001 | picture arrives | distance | **0 to 1** | Short travel is calm | measured in browser |
| R1002 | picture arrives | delay | **0ms** | Waiting is never decoration | measured in browser |
| R1003 | picture arrives | reduced motion | **cross-fade 120ms** | Some people get dizzy | setting switched on |
| R1004 | picture arrives | interruptible | **yes** | The finger always wins | touch during movement |
| R1005 | top bar appears | duration | **200ms** | Bigger movement, longer time, never over half a second | frame count |
| R1006 | top bar appears | easing | **ease-out** | Fast start, soft landing, like a real object | measured in browser |
| R1007 | top bar appears | moves | **opacity only** | Only these can be animated without stutter | measured in browser |
| R1008 | top bar appears | distance | **0 to 1** | Short travel is calm | measured in browser |
| R1009 | top bar appears | delay | **0ms** | Waiting is never decoration | measured in browser |
| R1010 | top bar appears | reduced motion | **cross-fade 120ms** | Some people get dizzy | setting switched on |
| R1011 | top bar appears | interruptible | **yes** | The finger always wins | touch during movement |
| R1012 | sheet opens | duration | **320ms** | Bigger movement, longer time, never over half a second | frame count |
| R1013 | sheet opens | easing | **cubic (.2,.8,.2,1)** | Fast start, soft landing, like a real object | measured in browser |
| R1014 | sheet opens | moves | **position only** | Only these can be animated without stutter | measured in browser |
| R1015 | sheet opens | distance | **from bottom** | Short travel is calm | measured in browser |
| R1016 | sheet opens | delay | **0ms** | Waiting is never decoration | measured in browser |
| R1017 | sheet opens | reduced motion | **cross-fade 120ms** | Some people get dizzy | setting switched on |
| R1018 | sheet opens | interruptible | **yes** | The finger always wins | touch during movement |
| R1019 | sheet closes | duration | **240ms** | Bigger movement, longer time, never over half a second | frame count |
| R1020 | sheet closes | easing | **ease-in** | Fast start, soft landing, like a real object | measured in browser |
| R1021 | sheet closes | moves | **position only** | Only these can be animated without stutter | measured in browser |
| R1022 | sheet closes | distance | **to bottom** | Short travel is calm | measured in browser |
| R1023 | sheet closes | delay | **0ms** | Waiting is never decoration | measured in browser |
| R1024 | sheet closes | reduced motion | **cross-fade 120ms** | Some people get dizzy | setting switched on |
| R1025 | sheet closes | interruptible | **yes** | The finger always wins | touch during movement |
| R1026 | saved tick | duration | **200ms** | Bigger movement, longer time, never over half a second | frame count |
| R1027 | saved tick | easing | **ease-out** | Fast start, soft landing, like a real object | measured in browser |
| R1028 | saved tick | moves | **scale and opacity only** | Only these can be animated without stutter | measured in browser |
| R1029 | saved tick | distance | **plus to tick** | Short travel is calm | measured in browser |
| R1030 | saved tick | delay | **0ms** | Waiting is never decoration | measured in browser |
| R1031 | saved tick | reduced motion | **cross-fade 120ms** | Some people get dizzy | setting switched on |
| R1032 | saved tick | interruptible | **yes** | The finger always wins | touch during movement |
| R1033 | More opens story | duration | **240ms** | Bigger movement, longer time, never over half a second | frame count |
| R1034 | More opens story | easing | **ease-out** | Fast start, soft landing, like a real object | measured in browser |
| R1035 | More opens story | moves | **opacity only** | Only these can be animated without stutter | measured in browser |
| R1036 | More opens story | distance | **text fades in** | Short travel is calm | measured in browser |
| R1037 | More opens story | delay | **0ms** | Waiting is never decoration | measured in browser |
| R1038 | More opens story | reduced motion | **cross-fade 120ms** | Some people get dizzy | setting switched on |
| R1039 | More opens story | interruptible | **yes** | The finger always wins | touch during movement |
| R1040 | loading ring | duration | **800ms a turn** | Bigger movement, longer time, never over half a second | frame count |
| R1041 | loading ring | easing | **even speed** | Fast start, soft landing, like a real object | measured in browser |
| R1042 | loading ring | moves | **rotation only** | Only these can be animated without stutter | measured in browser |
| R1043 | loading ring | distance | **starts after 400ms** | Short travel is calm | measured in browser |
| R1044 | loading ring | delay | **400ms** | Waiting is never decoration | measured in browser |
| R1045 | loading ring | reduced motion | **cross-fade 120ms** | Some people get dizzy | setting switched on |
| R1046 | loading ring | interruptible | **yes** | The finger always wins | touch during movement |

### Pictures (100 decisions, 1,200 rules)

| No. | Part | What | Value | Why | How it is tested |
|---|---|---|---|---|---|
| R1047 | hero on phone | request width | 320: **960px** · 344: **1040px** · 360: **1080px** · 375: **1160px** · 390–393: **1200px** · 402–412: **1240px** · 430–440: **1320px** · 820: **1600px** · 1280: **1200px** | Exact pixels for a 3x screen: sharp, no waste | picture address |
| R1048 | hero on phone | ratio | **2:3** | One shape per row makes the row read as one line | measured in browser |
| R1049 | hero on phone | quality | **85** | Highest saving before damage shows | picture address |
| R1050 | hero on phone | max weight | **180 KB** | Keeps the first screen under budget | bytes received |
| R1051 | hero on phone | source min | **1100px wide** | Below this it looks soft on a 3x screen | original file size |
| R1052 | hero on phone | format | **WebP or AVIF, JPEG if not supported** | Same look, half the weight | reply header |
| R1053 | hero on phone | if too small | **use at a smaller size, never stretch** | Never stretch a small picture | measured in browser |
| R1054 | hero on phone | if missing | **title on its own dark colour** | Never show an empty box | page with picture removed |
| R1055 | hero on phone | if wrong shape | **show all of it, melt the rest** | Show the whole picture and melt the rest | compare picture edges |
| R1056 | hero on phone | focal point | **50% 20%** | Faces sit in the upper third of film art | faces visible by eye |
| R1057 | hero on desktop | request width | 320: **960px** · 344: **1040px** · 360: **1080px** · 375: **1160px** · 390–393: **1200px** · 402–412: **1240px** · 430–440: **1320px** · 820: **1200px** · 1280: **1600px** | Exact pixels for a 3x screen: sharp, no waste | picture address |
| R1058 | hero on desktop | ratio | **16:9** | One shape per row makes the row read as one line | measured in browser |
| R1059 | hero on desktop | quality | **80** | Highest saving before damage shows | picture address |
| R1060 | hero on desktop | max weight | **260 KB** | Keeps the first screen under budget | bytes received |
| R1061 | hero on desktop | source min | **1600px wide** | Below this it looks soft on a 3x screen | original file size |
| R1062 | hero on desktop | format | **WebP or AVIF, JPEG if not supported** | Same look, half the weight | reply header |
| R1063 | hero on desktop | if too small | **use at a smaller size, never stretch** | Never stretch a small picture | measured in browser |
| R1064 | hero on desktop | if missing | **title on its own dark colour** | Never show an empty box | page with picture removed |
| R1065 | hero on desktop | if wrong shape | **show all of it, melt the rest** | Show the whole picture and melt the rest | compare picture edges |
| R1066 | hero on desktop | focal point | **50% 20%** | Faces sit in the upper third of film art | faces visible by eye |
| R1067 | small poster | request width | 320–360: **280px** · 375–412: **320px** · 430–440: **360px** · 820: **280px** · 1280: **320px** | Exact pixels for a 3x screen: sharp, no waste | picture address |
| R1068 | small poster | ratio | **2:3** | One shape per row makes the row read as one line | measured in browser |
| R1069 | small poster | quality | **75** | Highest saving before damage shows | picture address |
| R1070 | small poster | max weight | **28 KB** | Keeps the first screen under budget | bytes received |
| R1071 | small poster | source min | **340px wide** | Below this it looks soft on a 3x screen | original file size |
| R1072 | small poster | format | **WebP or AVIF, JPEG if not supported** | Same look, half the weight | reply header |
| R1073 | small poster | if too small | **use at a smaller size, never stretch** | Never stretch a small picture | measured in browser |
| R1074 | small poster | if missing | **title on its own dark colour** | Never show an empty box | page with picture removed |
| R1075 | small poster | if wrong shape | **show all of it, melt the rest** | Show the whole picture and melt the rest | compare picture edges |
| R1076 | small poster | focal point | **50% 20%** | Faces sit in the upper third of film art | faces visible by eye |
| R1077 | ranked poster | request width | 320–360: **280px** · 375–412: **320px** · 430–440: **360px** · 820: **280px** · 1280: **320px** | Exact pixels for a 3x screen: sharp, no waste | picture address |
| R1078 | ranked poster | ratio | **2:3** | One shape per row makes the row read as one line | measured in browser |
| R1079 | ranked poster | quality | **75** | Highest saving before damage shows | picture address |
| R1080 | ranked poster | max weight | **28 KB** | Keeps the first screen under budget | bytes received |
| R1081 | ranked poster | source min | **340px wide** | Below this it looks soft on a 3x screen | original file size |
| R1082 | ranked poster | format | **WebP or AVIF, JPEG if not supported** | Same look, half the weight | reply header |
| R1083 | ranked poster | if too small | **use at a smaller size, never stretch** | Never stretch a small picture | measured in browser |
| R1084 | ranked poster | if missing | **title on its own dark colour** | Never show an empty box | page with picture removed |
| R1085 | ranked poster | if wrong shape | **show all of it, melt the rest** | Show the whole picture and melt the rest | compare picture edges |
| R1086 | ranked poster | focal point | **50% 20%** | Faces sit in the upper third of film art | faces visible by eye |
| R1087 | feature | request width | 320: **880px** · 344–360: **960px** · 375: **1040px** · 390–393: **1080px** · 402–412: **1120px** · 430–440: **1200px** · 820: **720px** · 1280: **1040px** | Exact pixels for a 3x screen: sharp, no waste | picture address |
| R1088 | feature | ratio | **3:4** | One shape per row makes the row read as one line | measured in browser |
| R1089 | feature | quality | **80** | Highest saving before damage shows | picture address |
| R1090 | feature | max weight | **120 KB** | Keeps the first screen under budget | bytes received |
| R1091 | feature | source min | **1000px wide** | Below this it looks soft on a 3x screen | original file size |
| R1092 | feature | format | **WebP or AVIF, JPEG if not supported** | Same look, half the weight | reply header |
| R1093 | feature | if too small | **use at a smaller size, never stretch** | Never stretch a small picture | measured in browser |
| R1094 | feature | if missing | **title on its own dark colour** | Never show an empty box | page with picture removed |
| R1095 | feature | if wrong shape | **show all of it, melt the rest** | Show the whole picture and melt the rest | compare picture edges |
| R1096 | feature | focal point | **50% 20%** | Faces sit in the upper third of film art | faces visible by eye |
| R1097 | story photo | request width | 320: **600px** · 344: **640px** · 360: **680px** · 375–393: **720px** · 402–412: **760px** · 430: **800px** · 440: **840px** · 820: **640px** · 1280: **720px** | Exact pixels for a 3x screen: sharp, no waste | picture address |
| R1098 | story photo | ratio | **7:5** | One shape per row makes the row read as one line | measured in browser |
| R1099 | story photo | quality | **75** | Highest saving before damage shows | picture address |
| R1100 | story photo | max weight | **60 KB** | Keeps the first screen under budget | bytes received |
| R1101 | story photo | source min | **700px wide** | Below this it looks soft on a 3x screen | original file size |
| R1102 | story photo | format | **WebP or AVIF, JPEG if not supported** | Same look, half the weight | reply header |
| R1103 | story photo | if too small | **use at a smaller size, never stretch** | Never stretch a small picture | measured in browser |
| R1104 | story photo | if missing | **title on its own dark colour** | Never show an empty box | page with picture removed |
| R1105 | story photo | if wrong shape | **show all of it, melt the rest** | Show the whole picture and melt the rest | compare picture edges |
| R1106 | story photo | focal point | **50% 20%** | Faces sit in the upper third of film art | faces visible by eye |
| R1107 | trailer still | request width | 320: **600px** · 344: **640px** · 360: **680px** · 375–393: **720px** · 402–412: **760px** · 430: **800px** · 440: **840px** · 820: **640px** · 1280: **720px** | Exact pixels for a 3x screen: sharp, no waste | picture address |
| R1108 | trailer still | ratio | **16:9** | One shape per row makes the row read as one line | measured in browser |
| R1109 | trailer still | quality | **75** | Highest saving before damage shows | picture address |
| R1110 | trailer still | max weight | **55 KB** | Keeps the first screen under budget | bytes received |
| R1111 | trailer still | source min | **700px wide** | Below this it looks soft on a 3x screen | original file size |
| R1112 | trailer still | format | **WebP or AVIF, JPEG if not supported** | Same look, half the weight | reply header |
| R1113 | trailer still | if too small | **use at a smaller size, never stretch** | Never stretch a small picture | measured in browser |
| R1114 | trailer still | if missing | **title on its own dark colour** | Never show an empty box | page with picture removed |
| R1115 | trailer still | if wrong shape | **show all of it, melt the rest** | Show the whole picture and melt the rest | compare picture edges |
| R1116 | trailer still | focal point | **50% 20%** | Faces sit in the upper third of film art | faces visible by eye |
| R1117 | person photo | request width | 320: **240px** · 344–390: **280px** · 393–440: **320px** · 820–1280: **240px** | Exact pixels for a 3x screen: sharp, no waste | picture address |
| R1118 | person photo | ratio | **1:1** | One shape per row makes the row read as one line | measured in browser |
| R1119 | person photo | quality | **75** | Highest saving before damage shows | picture address |
| R1120 | person photo | max weight | **16 KB** | Keeps the first screen under budget | bytes received |
| R1121 | person photo | source min | **300px wide** | Below this it looks soft on a 3x screen | original file size |
| R1122 | person photo | format | **WebP or AVIF, JPEG if not supported** | Same look, half the weight | reply header |
| R1123 | person photo | if too small | **use at a smaller size, never stretch** | Never stretch a small picture | measured in browser |
| R1124 | person photo | if missing | **title on its own dark colour** | Never show an empty box | page with picture removed |
| R1125 | person photo | if wrong shape | **show all of it, melt the rest** | Show the whole picture and melt the rest | compare picture edges |
| R1126 | person photo | focal point | **50% 20%** | Faces sit in the upper third of film art | faces visible by eye |
| R1127 | critic poster | request width | 320–440: **360px** · 820–1280: **240px** | Exact pixels for a 3x screen: sharp, no waste | picture address |
| R1128 | critic poster | ratio | **2:3** | One shape per row makes the row read as one line | measured in browser |
| R1129 | critic poster | quality | **75** | Highest saving before damage shows | picture address |
| R1130 | critic poster | max weight | **30 KB** | Keeps the first screen under budget | bytes received |
| R1131 | critic poster | source min | **340px wide** | Below this it looks soft on a 3x screen | original file size |
| R1132 | critic poster | format | **WebP or AVIF, JPEG if not supported** | Same look, half the weight | reply header |
| R1133 | critic poster | if too small | **use at a smaller size, never stretch** | Never stretch a small picture | measured in browser |
| R1134 | critic poster | if missing | **title on its own dark colour** | Never show an empty box | page with picture removed |
| R1135 | critic poster | if wrong shape | **show all of it, melt the rest** | Show the whole picture and melt the rest | compare picture edges |
| R1136 | critic poster | focal point | **50% 20%** | Faces sit in the upper third of film art | faces visible by eye |
| R1137 | share picture | request width | **1200px** | Exact pixels for a 3x screen: sharp, no waste | picture address |
| R1138 | share picture | ratio | **1.91:1** | One shape per row makes the row read as one line | measured in browser |
| R1139 | share picture | quality | **80** | Highest saving before damage shows | picture address |
| R1140 | share picture | max weight | **200 KB** | Keeps the first screen under budget | bytes received |
| R1141 | share picture | source min | **1200px wide** | Below this it looks soft on a 3x screen | original file size |
| R1142 | share picture | format | **WebP or AVIF, JPEG if not supported** | Same look, half the weight | reply header |
| R1143 | share picture | if too small | **use at a smaller size, never stretch** | Never stretch a small picture | measured in browser |
| R1144 | share picture | if missing | **title on its own dark colour** | Never show an empty box | page with picture removed |
| R1145 | share picture | if wrong shape | **show all of it, melt the rest** | Show the whole picture and melt the rest | compare picture edges |
| R1146 | share picture | focal point | **50% 20%** | Faces sit in the upper third of film art | faces visible by eye |

### Controls (144 decisions, 1,728 rules)

| No. | Part | What | Value | Why | How it is tested |
|---|---|---|---|---|---|
| R1147 | main button | height | **48px** | Follows from width and shape, never set by hand | measured in browser |
| R1148 | main button | width | **160px or more** | Set by how many cards must be seen, plus a cut-off card that says "swipe" | measured in browser |
| R1149 | main button | radius | **full** | Bigger objects need bigger corners to look equally round | measured in browser |
| R1150 | main button | fill | **white** | From the material list | measured in browser |
| R1151 | main button | text | **#111** | From the type list | measured in browser |
| R1152 | main button | icon size | **16px** | Matches the weight of the text beside it | measured in browser |
| R1153 | main button | inner gap | **9px** | Icon and word read as one | measured in browser |
| R1154 | main button | pressed scale | **0.96** | The finger needs an answer within a tenth of a second | measured in browser |
| R1155 | main button | press time | **90ms in, 220ms out** | Under 0.1 s feels instant | measured in browser |
| R1156 | main button | tap area | **at least 44x44px, even if drawn smaller** | Smaller than 44px is missed by thumbs | measured in browser |
| R1157 | main button | focus ring | **3px white, 3px away** | Keyboard users must see where they are | measured in browser |
| R1158 | main button | glow | **none** | Glow around every card is noise; light belongs to the hero | measured in browser |
| R1159 | second button | height | **48px** | Follows from width and shape, never set by hand | measured in browser |
| R1160 | second button | width | **110px or more** | Set by how many cards must be seen, plus a cut-off card that says "swipe" | measured in browser |
| R1161 | second button | radius | **full** | Bigger objects need bigger corners to look equally round | measured in browser |
| R1162 | second button | fill | **white 17%** | From the material list | measured in browser |
| R1163 | second button | text | **ink** | From the type list | measured in browser |
| R1164 | second button | icon size | **16px** | Matches the weight of the text beside it | measured in browser |
| R1165 | second button | inner gap | **9px** | Icon and word read as one | measured in browser |
| R1166 | second button | pressed scale | **0.96** | The finger needs an answer within a tenth of a second | measured in browser |
| R1167 | second button | press time | **90ms in, 220ms out** | Under 0.1 s feels instant | measured in browser |
| R1168 | second button | tap area | **at least 44x44px, even if drawn smaller** | Smaller than 44px is missed by thumbs | measured in browser |
| R1169 | second button | focus ring | **3px white, 3px away** | Keyboard users must see where they are | measured in browser |
| R1170 | second button | glow | **none** | Glow around every card is noise; light belongs to the hero | measured in browser |
| R1171 | save button | height | **48px** | Follows from width and shape, never set by hand | measured in browser |
| R1172 | save button | width | **48px or more** | Set by how many cards must be seen, plus a cut-off card that says "swipe" | measured in browser |
| R1173 | save button | radius | **full** | Bigger objects need bigger corners to look equally round | measured in browser |
| R1174 | save button | fill | **white 17%** | From the material list | measured in browser |
| R1175 | save button | text | **ink** | From the type list | measured in browser |
| R1176 | save button | icon size | **22px** | Matches the weight of the text beside it | measured in browser |
| R1177 | save button | inner gap | **0px** | Icon and word read as one | measured in browser |
| R1178 | save button | pressed scale | **0.96** | The finger needs an answer within a tenth of a second | measured in browser |
| R1179 | save button | press time | **90ms in, 220ms out** | Under 0.1 s feels instant | measured in browser |
| R1180 | save button | tap area | **at least 44x44px, even if drawn smaller** | Smaller than 44px is missed by thumbs | measured in browser |
| R1181 | save button | focus ring | **3px white, 3px away** | Keyboard users must see where they are | measured in browser |
| R1182 | save button | glow | **none** | Glow around every card is noise; light belongs to the hero | measured in browser |
| R1183 | back button | height | **44px** | Follows from width and shape, never set by hand | measured in browser |
| R1184 | back button | width | **44px or more** | Set by how many cards must be seen, plus a cut-off card that says "swipe" | measured in browser |
| R1185 | back button | radius | **full** | Bigger objects need bigger corners to look equally round | measured in browser |
| R1186 | back button | fill | **back glass** | From the material list | measured in browser |
| R1187 | back button | text | **ink** | From the type list | measured in browser |
| R1188 | back button | icon size | **22px** | Matches the weight of the text beside it | measured in browser |
| R1189 | back button | inner gap | **0px** | Icon and word read as one | measured in browser |
| R1190 | back button | pressed scale | **0.96** | The finger needs an answer within a tenth of a second | measured in browser |
| R1191 | back button | press time | **90ms in, 220ms out** | Under 0.1 s feels instant | measured in browser |
| R1192 | back button | tap area | **at least 44x44px, even if drawn smaller** | Smaller than 44px is missed by thumbs | measured in browser |
| R1193 | back button | focus ring | **3px white, 3px away** | Keyboard users must see where they are | measured in browser |
| R1194 | back button | glow | **none** | Glow around every card is noise; light belongs to the hero | measured in browser |
| R1195 | share button | height | **44px** | Follows from width and shape, never set by hand | measured in browser |
| R1196 | share button | width | **44px or more** | Set by how many cards must be seen, plus a cut-off card that says "swipe" | measured in browser |
| R1197 | share button | radius | **full** | Bigger objects need bigger corners to look equally round | measured in browser |
| R1198 | share button | fill | **back glass** | From the material list | measured in browser |
| R1199 | share button | text | **ink** | From the type list | measured in browser |
| R1200 | share button | icon size | **22px** | Matches the weight of the text beside it | measured in browser |
| R1201 | share button | inner gap | **0px** | Icon and word read as one | measured in browser |
| R1202 | share button | pressed scale | **0.96** | The finger needs an answer within a tenth of a second | measured in browser |
| R1203 | share button | press time | **90ms in, 220ms out** | Under 0.1 s feels instant | measured in browser |
| R1204 | share button | tap area | **at least 44x44px, even if drawn smaller** | Smaller than 44px is missed by thumbs | measured in browser |
| R1205 | share button | focus ring | **3px white, 3px away** | Keyboard users must see where they are | measured in browser |
| R1206 | share button | glow | **none** | Glow around every card is noise; light belongs to the hero | measured in browser |
| R1207 | search button | height | **62px** | Follows from width and shape, never set by hand | measured in browser |
| R1208 | search button | width | **62px or more** | Set by how many cards must be seen, plus a cut-off card that says "swipe" | measured in browser |
| R1209 | search button | radius | **full** | Bigger objects need bigger corners to look equally round | measured in browser |
| R1210 | search button | fill | **bar glass** | From the material list | measured in browser |
| R1211 | search button | text | **ink** | From the type list | measured in browser |
| R1212 | search button | icon size | **25px** | Matches the weight of the text beside it | measured in browser |
| R1213 | search button | inner gap | **0px** | Icon and word read as one | measured in browser |
| R1214 | search button | pressed scale | **0.96** | The finger needs an answer within a tenth of a second | measured in browser |
| R1215 | search button | press time | **90ms in, 220ms out** | Under 0.1 s feels instant | measured in browser |
| R1216 | search button | tap area | **at least 44x44px, even if drawn smaller** | Smaller than 44px is missed by thumbs | measured in browser |
| R1217 | search button | focus ring | **3px white, 3px away** | Keyboard users must see where they are | measured in browser |
| R1218 | search button | glow | **none** | Glow around every card is noise; light belongs to the hero | measured in browser |
| R1219 | tab | height | **52px** | Follows from width and shape, never set by hand | measured in browser |
| R1220 | tab | width | 320: **70px or more** · 344: **78px or more** · 360: **83.3px or more** · 375: **88.3px or more** · 390: **93.3px or more** · 393: **94.3px or more** · 402: **97.3px or more** · 412: **100.7px or more** · 430–1280: **106px or more** | Set by how many cards must be seen, plus a cut-off card that says "swipe" | measured in browser |
| R1221 | tab | radius | **full** | Bigger objects need bigger corners to look equally round | measured in browser |
| R1222 | tab | fill | **none, active: white 20%** | From the material list | measured in browser |
| R1223 | tab | text | **ink** | From the type list | measured in browser |
| R1224 | tab | icon size | **22px** | Matches the weight of the text beside it | measured in browser |
| R1225 | tab | inner gap | **3px** | Icon and word read as one | measured in browser |
| R1226 | tab | pressed scale | **0.96** | The finger needs an answer within a tenth of a second | measured in browser |
| R1227 | tab | press time | **90ms in, 220ms out** | Under 0.1 s feels instant | measured in browser |
| R1228 | tab | tap area | **at least 44x44px, even if drawn smaller** | Smaller than 44px is missed by thumbs | measured in browser |
| R1229 | tab | focus ring | **3px white, 3px away** | Keyboard users must see where they are | measured in browser |
| R1230 | tab | glow | **none** | Glow around every card is noise; light belongs to the hero | measured in browser |
| R1231 | hero dot | height | **7px** | Follows from width and shape, never set by hand | measured in browser |
| R1232 | hero dot | width | **7px or more** | Set by how many cards must be seen, plus a cut-off card that says "swipe" | measured in browser |
| R1233 | hero dot | radius | **full** | Bigger objects need bigger corners to look equally round | measured in browser |
| R1234 | hero dot | fill | **white 40%, active: white** | From the material list | measured in browser |
| R1235 | hero dot | text | **none** | From the type list | measured in browser |
| R1236 | hero dot | icon size | **no icon** | Matches the weight of the text beside it | measured in browser |
| R1237 | hero dot | inner gap | **8px** | Icon and word read as one | measured in browser |
| R1238 | hero dot | pressed scale | **0.96** | The finger needs an answer within a tenth of a second | measured in browser |
| R1239 | hero dot | press time | **90ms in, 220ms out** | Under 0.1 s feels instant | measured in browser |
| R1240 | hero dot | tap area | **at least 44x44px, even if drawn smaller** | Smaller than 44px is missed by thumbs | measured in browser |
| R1241 | hero dot | focus ring | **3px white, 3px away** | Keyboard users must see where they are | measured in browser |
| R1242 | hero dot | glow | **none** | Glow around every card is noise; light belongs to the hero | measured in browser |
| R1243 | year button | height | **44px** | Follows from width and shape, never set by hand | measured in browser |
| R1244 | year button | width | **64px or more** | Set by how many cards must be seen, plus a cut-off card that says "swipe" | measured in browser |
| R1245 | year button | radius | **full** | Bigger objects need bigger corners to look equally round | measured in browser |
| R1246 | year button | fill | **raised card** | From the material list | measured in browser |
| R1247 | year button | text | **ink** | From the type list | measured in browser |
| R1248 | year button | icon size | **no icon** | Matches the weight of the text beside it | measured in browser |
| R1249 | year button | inner gap | **0px** | Icon and word read as one | measured in browser |
| R1250 | year button | pressed scale | **0.96** | The finger needs an answer within a tenth of a second | measured in browser |
| R1251 | year button | press time | **90ms in, 220ms out** | Under 0.1 s feels instant | measured in browser |
| R1252 | year button | tap area | **at least 44x44px, even if drawn smaller** | Smaller than 44px is missed by thumbs | measured in browser |
| R1253 | year button | focus ring | **3px white, 3px away** | Keyboard users must see where they are | measured in browser |
| R1254 | year button | glow | **none** | Glow around every card is noise; light belongs to the hero | measured in browser |
| R1255 | More button | height | **28px** | Follows from width and shape, never set by hand | measured in browser |
| R1256 | More button | width | **58px or more** | Set by how many cards must be seen, plus a cut-off card that says "swipe" | measured in browser |
| R1257 | More button | radius | **full** | Bigger objects need bigger corners to look equally round | measured in browser |
| R1258 | More button | fill | **white 14%** | From the material list | measured in browser |
| R1259 | More button | text | **ink** | From the type list | measured in browser |
| R1260 | More button | icon size | **no icon** | Matches the weight of the text beside it | measured in browser |
| R1261 | More button | inner gap | **0px** | Icon and word read as one | measured in browser |
| R1262 | More button | pressed scale | **0.96** | The finger needs an answer within a tenth of a second | measured in browser |
| R1263 | More button | press time | **90ms in, 220ms out** | Under 0.1 s feels instant | measured in browser |
| R1264 | More button | tap area | **at least 44x44px, even if drawn smaller** | Smaller than 44px is missed by thumbs | measured in browser |
| R1265 | More button | focus ring | **3px white, 3px away** | Keyboard users must see where they are | measured in browser |
| R1266 | More button | glow | **none** | Glow around every card is noise; light belongs to the hero | measured in browser |
| R1267 | arrow (desktop) | height | **50px** | Follows from width and shape, never set by hand | measured in browser |
| R1268 | arrow (desktop) | width | 320–440: **hidden** · 820–1280: **50px or more** | Set by how many cards must be seen, plus a cut-off card that says "swipe" | measured in browser |
| R1269 | arrow (desktop) | radius | **full** | Bigger objects need bigger corners to look equally round | measured in browser |
| R1270 | arrow (desktop) | fill | **white 17%** | From the material list | measured in browser |
| R1271 | arrow (desktop) | text | **ink** | From the type list | measured in browser |
| R1272 | arrow (desktop) | icon size | **22px** | Matches the weight of the text beside it | measured in browser |
| R1273 | arrow (desktop) | inner gap | **0px** | Icon and word read as one | measured in browser |
| R1274 | arrow (desktop) | pressed scale | **0.96** | The finger needs an answer within a tenth of a second | measured in browser |
| R1275 | arrow (desktop) | press time | **90ms in, 220ms out** | Under 0.1 s feels instant | measured in browser |
| R1276 | arrow (desktop) | tap area | **at least 44x44px, even if drawn smaller** | Smaller than 44px is missed by thumbs | measured in browser |
| R1277 | arrow (desktop) | focus ring | **3px white, 3px away** | Keyboard users must see where they are | measured in browser |
| R1278 | arrow (desktop) | glow | **none** | Glow around every card is noise; light belongs to the hero | measured in browser |
| R1279 | close button | height | **44px** | Follows from width and shape, never set by hand | measured in browser |
| R1280 | close button | width | **44px or more** | Set by how many cards must be seen, plus a cut-off card that says "swipe" | measured in browser |
| R1281 | close button | radius | **full** | Bigger objects need bigger corners to look equally round | measured in browser |
| R1282 | close button | fill | **white 17%** | From the material list | measured in browser |
| R1283 | close button | text | **ink** | From the type list | measured in browser |
| R1284 | close button | icon size | **22px** | Matches the weight of the text beside it | measured in browser |
| R1285 | close button | inner gap | **0px** | Icon and word read as one | measured in browser |
| R1286 | close button | pressed scale | **0.96** | The finger needs an answer within a tenth of a second | measured in browser |
| R1287 | close button | press time | **90ms in, 220ms out** | Under 0.1 s feels instant | measured in browser |
| R1288 | close button | tap area | **at least 44x44px, even if drawn smaller** | Smaller than 44px is missed by thumbs | measured in browser |
| R1289 | close button | focus ring | **3px white, 3px away** | Keyboard users must see where they are | measured in browser |
| R1290 | close button | glow | **none** | Glow around every card is noise; light belongs to the hero | measured in browser |

### Budgets (28 decisions, 336 rules)

| No. | Part | What | Value | Why | How it is tested |
|---|---|---|---|---|---|
| R1291 | first screen seen | limit | **1.5 s or less on 4G** | A slick page is a fast, unbroken page | speed and page test |
| R1292 | biggest picture seen | limit | **2.0 s or less on 4G** | A slick page is a fast, unbroken page | speed and page test |
| R1293 | layout jump | limit | **0.02 or less** | A slick page is a fast, unbroken page | speed and page test |
| R1294 | reply to a tap | limit | **100 ms or less** | A slick page is a fast, unbroken page | speed and page test |
| R1295 | film opens after tap | limit | **1.0 s or less** | A slick page is a fast, unbroken page | speed and page test |
| R1296 | page weight, first screen | limit | **600 KB or less** | A slick page is a fast, unbroken page | speed and page test |
| R1297 | page weight, all | limit | **2,000 KB or less** | A slick page is a fast, unbroken page | speed and page test |
| R1298 | page code | limit | **60 KB or less** | A slick page is a fast, unbroken page | speed and page test |
| R1299 | script | limit | **12 KB or less** | A slick page is a fast, unbroken page | speed and page test |
| R1300 | style sheet | limit | **20 KB or less** | A slick page is a fast, unbroken page | speed and page test |
| R1301 | font files | limit | **1 family, 60 KB or less** | A slick page is a fast, unbroken page | speed and page test |
| R1302 | slow frames while scrolling | limit | **0 longer than 50 ms** | A slick page is a fast, unbroken page | speed and page test |
| R1303 | blank posters while scrolling | limit | **0** | A slick page is a fast, unbroken page | speed and page test |
| R1304 | pictures cut by accident | limit | **0** | A slick page is a fast, unbroken page | speed and page test |
| R1305 | pictures stretched | limit | **0** | A slick page is a fast, unbroken page | speed and page test |
| R1306 | rows with holes | limit | **0** | A slick page is a fast, unbroken page | speed and page test |
| R1307 | same card size in neighbouring rows | limit | **0** | A slick page is a fast, unbroken page | speed and page test |
| R1308 | sideways page scroll | limit | **0 px** | A slick page is a fast, unbroken page | speed and page test |
| R1309 | script errors | limit | **0** | A slick page is a fast, unbroken page | speed and page test |
| R1310 | dead links | limit | **0** | A slick page is a fast, unbroken page | speed and page test |
| R1311 | text under 11px | limit | **0** | A slick page is a fast, unbroken page | speed and page test |
| R1312 | colours not in the list | limit | **0** | A slick page is a fast, unbroken page | speed and page test |
| R1313 | sizes not in the scale | limit | **0** | A slick page is a fast, unbroken page | speed and page test |
| R1314 | headings missing for screen readers | limit | **0** | A slick page is a fast, unbroken page | speed and page test |
| R1315 | pictures without description or hidden mark | limit | **0** | A slick page is a fast, unbroken page | speed and page test |
| R1316 | works with blur off | limit | **yes** | A slick page is a fast, unbroken page | speed and page test |
| R1317 | works with script off | limit | **content readable** | A slick page is a fast, unbroken page | speed and page test |
| R1318 | works at 200% text | limit | **yes, nothing hidden** | A slick page is a fast, unbroken page | speed and page test |
