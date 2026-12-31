#!/usr/bin/env python3
"""Saves the site's public records into website/catalog/ : films, people, critic
reviews, box office records, stories, pages, groupings and picture addresses.
It only reads public addresses. It needs no password and changes nothing on the site.

    python3 tools/save_catalog.py                      # from https://abflicks.com
    python3 tools/save_catalog.py https://other.site

Not included, because they are not public: users, reader votes, drafts, private
batches, saved keys and the pictures themselves. Those are in the database and
uploads backup (docs/12-LIFT-AND-SHIFT.md)."""
import html, json, pathlib, re, subprocess, sys, time

SITE = (sys.argv[1] if len(sys.argv) > 1 else "https://abflicks.com").rstrip("/")
OUT = pathlib.Path(__file__).resolve().parent.parent / "website" / "catalog"
OUT.mkdir(parents=True, exist_ok=True)
TERMS = ["film_languages", "film_genres", "film_years", "film_actors", "film_directors", "categories", "tags"]


def get(path, api="wp/v2/"):
    """One page of records, read with curl (already on every Mac and Linux server).
    One request at a time with a pause. If the site says "too many requests" it waits."""
    for attempt in range(6):
        time.sleep(1.5)
        r = subprocess.run(["curl", "-sS", "--fail", "-m", "60", "-D", "-", SITE + "/wp-json/" + api + path], capture_output=True)
        if r.returncode == 0:
            head, body = r.stdout.decode("utf-8").replace("\r\n", "\n").split("\n\n", 1)
            num = lambda k: int((re.search(r"(?im)^%s:\s*(\d+)" % k, head) or [0, 0])[1])
            return json.loads(body), num("x-wp-totalpages") or 1, num("x-wp-total")
        time.sleep(30 * (attempt + 1))
    raise SystemExit("Could not read %s: %s" % (path, r.stderr.decode().strip()))


def everything(kind, fields, size=100):
    q = "%s?per_page=%d&orderby=id&order=asc&_fields=%s&page=" % (kind, size, fields)
    rows, pages, total = get(q + "1")
    for n in range(2, pages + 1):
        rows += get(q + str(n))[0]
    rows = list({r["id"]: r for r in rows}.values())
    print("%-20s %5d saved, site says %d" % (kind, len(rows), total), flush=True)
    return rows, total


# Extra fields the central catalog plugin adds to its records.
FILM = ["tmdb_id", "media_type", "ott_platform", "backdrop_attachment_id", "poster_attachment_id", "tmdb_rating", "tfi_critic_rating",
        "bo_india_net_cr", "bo_overseas_usd_m", "bo_worldwide_cr"]
PERSON = ["tmdb_person_id", "known_for_department", "profile_attachment_id"]
plain = lambda s: re.sub(r"\s+", " ", html.unescape(re.sub(r"<[^>]+>", " ", s or ""))).strip()
SKIP = re.compile(r"^(Cast|Crew|Director|Producer|Music|Box office|Critic|Selected cast|Editor|Score|Source|Data|Checked|At least|Pending|Current streaming|External platforms|Reader voting)", re.I)


def story(body):
    """The first real paragraph, the same idea as abflicks_film_story() in the plugin."""
    body = re.sub(r"(?is)<(script|style|svg|section)\b.*?</\1>", "", body or "")
    for p in re.findall(r"(?is)<p\b[^>]*>(.*?)</p>", body):
        t = plain(p)
        if len(t) >= 60 and not SKIP.match(t):
            return t
    return ""


def small(r):
    out = {"id": r["id"], "slug": r["slug"], "title": plain(r["title"]["rendered"])}
    for k in ("date", "parent", "template", "featured_media", "categories", "tags"):
        if r.get(k):
            out[k] = r[k]
    meta = {k: v for k, v in (r.get("meta") or {}).items() if v not in ("", 0, False, None, [], {}) and k.startswith("tfbz_")}
    if meta:
        out["meta"] = meta
    extra = {k: r[k] for k in FILM + PERSON if r.get(k)}
    if extra:
        out["extra"] = extra
    terms = {k: r[k] for k in TERMS[:5] if r.get(k)}
    if terms:
        out["terms"] = terms
    return out


def save(name, rows):
    body = "[\n" + ",\n".join(json.dumps(r, ensure_ascii=False, sort_keys=True) for r in rows) + "\n]\n"
    (OUT / (name + ".json")).write_text(body, encoding="utf-8")


counts = {}
base = "id,slug,title,date,template,featured_media,meta"
for name, kind, extra in (("movies", "tfbz-movies", ",content,excerpt," + ",".join(TERMS[:5] + FILM)), ("people", "tfbz-people", ",content,excerpt," + ",".join(PERSON)),
                          ("critic-reviews", "critic-reviews", ""), ("boxoffice-reports", "boxoffice-reports", "")):
    rows, total = everything(kind, base + extra)
    done = []
    for r in rows:
        s = small(r)
        text = plain((r.get("excerpt") or {}).get("rendered"))
        if len(text) < 40 or "Critic Meter" in text or SKIP.match(text):
            text = story((r.get("content") or {}).get("rendered"))
        if text:
            s["story"] = text
        done.append(s)
    save(name, done)
    counts[name] = {"saved": len(done), "site_total": total}

for name in ("posts", "pages"):
    rows, total = everything(name, "id,slug,title,date,parent,template,featured_media,excerpt,content,categories,tags", 50)
    done = []
    for r in rows:
        s = small(r)
        s["excerpt"] = plain(r["excerpt"]["rendered"])
        if name == "posts":
            s["content"] = r["content"]["rendered"]
        done.append(s)
    save(name, done)
    counts[name] = {"saved": len(done), "site_total": total}

terms = {}
for t in TERMS:
    rows, total = everything(t, "id,name,slug,parent,count")
    terms[t] = [dict(r, name=html.unescape(r["name"])) for r in rows]
    counts[t] = {"saved": len(rows), "site_total": total}
save("groupings", [dict(kind=k, **r) for k, v in terms.items() for r in v])

# Streaming services and dates. The site gives these in one feed, not on each film.
rows, n = [], 1
while True:
    more = get("ott-catalog?per_page=100&page=%d" % n, "tfbz-catalog/v1/")[0]
    rows += [{k: r[k] for k in ("id", "ott_platforms", "ott_release_date", "ott_original")} for r in more]
    if len(more) < 100:
        break
    n += 1
save("streaming", rows)
counts["streaming"] = {"saved": len(rows)}

rows, total = everything("media", "id,slug,mime_type,alt_text,source_url")
save("pictures", rows)
counts["pictures"] = {"saved": len(rows), "site_total": total}
(OUT / "saved.json").write_text(json.dumps({"site": SITE, "saved_at_utc": time.strftime("%Y-%m-%dT%H:%M:%SZ", time.gmtime()), "counts": counts}, indent=1) + "\n")
