# ABFlicks documents

Written 24 December 2026, updated 31 December 2026, from the code in this repository. No AI tool is needed to use them.

| Read this | To find out |
|---|---|
| [**00 Start here**](00-START-HERE.md) | Everything in plain words, for anyone |
| [01 Blueprint](01-BLUEPRINT.md) | The whole system on one page |
| [02 Agents and roles](02-AGENTS-AND-ROLES.md) | Which AI agents were planned, what each did, and which person can do it instead |
| [03 Business requirements](03-BUSINESS-REQUIREMENTS.md) | What the site must do and why |
| [04 Functional specification](04-FUNCTIONAL-SPECIFICATION.md) | How every feature behaves, with exact rules |
| [05 Impact analysis](05-IMPACT-ANALYSIS.md) | What breaks if you change something, and known risks |
| [06 Design](06-DESIGN.md) | Look, colours, type, components |
| [07 Technical specification](07-TECHNICAL-SPECIFICATION.md) | Software, versions, data, security |
| [08 Layout and posters per row](08-LAYOUT-AND-POSTERS-PER-ROW.md) | How many posters show and how it is calculated |
| [09 Automation](09-AUTOMATION.md) | Every automatic task: TMDB, dates, posters, OTT, box office, reviews, news |
| [10 Page by page](10-PAGE-BY-PAGE.md) | Every page: address, code, data, what to check |
| [11 Rebuild from zero](11-REBUILD-FROM-ZERO.md) | Build the site again from this repository alone |
| [12 Lift and shift](12-LIFT-AND-SHIFT.md) | Move the live site to another host |
| [13 Debugging](13-DEBUGGING.md) | Symptom, cause, fix |
| [reference/](reference/) | Lists made from the code: plugins, jobs, addresses, settings, columns, pages |

**New here?** Read 00, then do 11.

**After any code change** run `python3 tools/build_reference.py` and update the document that describes what you changed.
