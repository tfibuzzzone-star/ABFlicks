#!/usr/bin/env python3
"""Lists every plugin, page, scheduled job, setting, address, shortcode, field and
outside service found in the website code, into docs/reference/.
Run from the top folder:  python3 tools/build_reference.py
Needs only Python 3. Run it again after any code change."""
import collections, json, pathlib, re

TOP = pathlib.Path(__file__).resolve().parent.parent
OUT = TOP / "docs" / "reference"
OUT.mkdir(parents=True, exist_ok=True)
ROOTS = [TOP / "website" / "plugins", TOP / "website" / "theme"]
NOTE = "Made by `tools/build_reference.py` from the code. Do not edit by hand; run the script again.\n\n"


def packages():
    for root in ROOTS:
        for p in sorted(root.iterdir()):
            if p.is_dir():
                yield p


def files(p, *ext):
    return sorted(f for f in p.rglob("*") if f.is_file() and f.suffix in ext and "vendor" not in f.parts)


def text(f):
    return f.read_text(encoding="utf-8", errors="replace")


def cell(s):
    return re.sub(r"\s+", " ", str(s)).replace("|", "\\|").strip()


def table(heads, rows):
    if not rows:
        return "None found.\n\n"
    out = "| " + " | ".join(heads) + " |\n|" + "---|" * len(heads) + "\n"
    return out + "".join("| " + " | ".join(cell(c) for c in r) + " |\n" for r in rows) + "\n"


def where(p, f, src, pos):
    return "`%s:%d`" % (f.relative_to(TOP), src.count("\n", 0, pos) + 1)


consts = {}
code = []
for p in packages():
    for f in files(p, ".php"):
        src = text(f)
        code.append((p, f, src))
        for m in re.finditer(r"const\s+([A-Z_0-9]+)\s*=\s*'([^']+)'", src):
            consts[m[1]] = m[2]
        for m in re.finditer(r"define\(\s*'([A-Z_0-9]+)'\s*,\s*'([^']+)'", src):
            consts[m[1]] = m[2]


def name(arg):
    arg = arg.strip()
    if arg[:1] in "'\"":
        return arg.strip("'\"")
    key = arg.split("::")[-1]
    return consts.get(key, arg)


ARG = r"('[^']*'|\"[^\"]*\"|(?:self::|static::|[A-Za-z_\\]+::)?[A-Z][A-Z_0-9]+)"

# 1. Plugins and theme
rows = []
for p in packages():
    head = ""
    for f in sorted(p.glob("*.php")) + sorted(p.glob("style.css")):
        t = text(f)[:4000]
        if re.search(r"(Plugin|Theme) Name:", t):
            head = t
            break
    get = lambda k: (re.search(r"%s:\s*(.+)" % k, head) or [None, ""])[1].replace("*/", "")
    php = files(p, ".php")
    rows.append((get("(?:Plugin|Theme) Name") if False else (re.search(r"(?:Plugin|Theme) Name:\s*(.+)", head) or [0, p.name])[1].replace("*/", ""),
                 "`%s`" % p.relative_to(TOP), get("Version"), get("Requires PHP"), len(php), sum(text(f).count("\n") + 1 for f in php), get("Description")))
(OUT / "plugins.md").write_text("# Own plugins and theme\n\n" + NOTE + table(["Name", "Folder", "Version", "PHP needed", "PHP files", "PHP lines", "What it says it does"], rows))
n_plugins = len(rows)

# 2. Scheduled jobs
rows = []
for p, f, src in code:
    for m in re.finditer(r"wp_schedule_event\(\s*(.+?),\s*([^,]+?),\s*" + ARG, src, re.S):
        rows.append((name(m[3]), "repeats: " + name(m[2]), p.name, where(p, f, src, m.start())))
    for m in re.finditer(r"wp_schedule_single_event\(\s*(.+?),\s*" + ARG, src, re.S):
        if len(m[1]) < 160:
            rows.append((name(m[2]), "once, at `%s`" % cell(m[1]), p.name, where(p, f, src, m.start())))
iv = []
for p, f, src in code:
    for m in re.finditer(r"'interval'\s*=>\s*([^,\n]+)", src):
        iv.append((p.name, "`%s` seconds" % cell(m[1]), where(p, f, src, m.start())))
(OUT / "scheduled-jobs.md").write_text("# Scheduled jobs in the code\n\n" + NOTE + "Plain explanations are in `docs/09-AUTOMATION.md`. To see what is really queued on a server run `wp cron event list`.\n\n" + table(["Job (hook)", "When", "Plugin", "Where"], sorted(set(rows))) + "## Custom repeat times\n\n" + table(["Plugin", "Every", "Where"], iv))
n_jobs = len({r[0] for r in rows})

# 3. Addresses (REST), shortcodes, admin screens
rest, short, admin, types = [], [], [], []
for p, f, src in code:
    for m in re.finditer(r"register_rest_route\(\s*([^,]+?),\s*('[^']*'(?:\s*\.[^,]+)?|[^,]+?),", src, re.S):
        rest.append(("`/wp-json/%s%s`" % (name(m[1]), name(m[2])), p.name, where(p, f, src, m.start())))
    for m in re.finditer(r"add_shortcode\(\s*" + ARG, src):
        short.append(("`[%s]`" % name(m[1]), p.name, where(p, f, src, m.start())))
    for m in re.finditer(r"add_(options|management|submenu|menu|theme)_page\(\s*([^;]{0,240})", src, re.S):
        s = re.findall(r"'([^']*)'", m[2])
        admin.append((m[1], s[0] if s else "", p.name, where(p, f, src, m.start())))
    for m in re.finditer(r"register_(post_type|taxonomy)\(\s*([^,]+),", src):
        types.append((m[1], name(m[2]), p.name, where(p, f, src, m.start())))
(OUT / "addresses-and-screens.md").write_text("# Data addresses, shortcodes, admin screens and content types\n\n" + NOTE + "## Data addresses (REST)\n\n" + table(["Address", "Plugin", "Where"], rest) + "## Shortcodes\n\n" + table(["Shortcode", "Plugin", "Where"], short) + "## Admin screens\n\n`options` is under Settings, `management` is under Tools.\n\n" + table(["Menu", "Title", "Plugin", "Where"], admin) + "## Content types and groupings\n\n" + table(["Kind", "Name", "Plugin", "Where"], types))

# 4. Settings and film fields
opts, meta, trans = collections.defaultdict(set), collections.defaultdict(set), collections.defaultdict(set)
for p, f, src in code:
    for m in re.finditer(r"\b(?:get|update|add|delete)_option\(\s*" + ARG, src):
        opts[name(m[1])].add(p.name)
    for m in re.finditer(r"\b(?:get|set|delete)_(?:site_)?transient\(\s*" + ARG, src):
        trans[name(m[1])].add(p.name)
    for m in re.finditer(r"\b(?:get|update|add|delete)_post_meta\(\s*[^,]+,\s*" + ARG, src):
        meta[name(m[1])].add(p.name)
    for m in re.finditer(r"register_post_meta\(\s*[^,]+,\s*" + ARG, src):
        meta[name(m[1])].add(p.name)
fmt = lambda d: [("`%s`" % k, ", ".join(sorted(v))) for k, v in sorted(d.items())]
(OUT / "settings-and-fields.md").write_text("# Saved settings and content fields\n\n" + NOTE + "Names only. Values such as keys live in the site database and are never in this repository. Names built while running are not listed.\n\n## Settings (options)\n\n" + table(["Name", "Used by"], fmt(opts)) + "## Content fields (post meta)\n\n" + table(["Name", "Used by"], fmt(meta)) + "## Short-lived saved data (transients)\n\n" + table(["Name", "Used by"], fmt(trans)))

# 5. Outside services
hosts = collections.defaultdict(set)
for p, f, src in code:
    for m in re.finditer(r"https?://([a-z0-9][a-z0-9.-]+\.[a-z]{2,})", src, re.I):
        hosts[m[1].lower()].add(p.name)
rows = [(h, ", ".join(sorted(v))) for h, v in sorted(hosts.items())]
(OUT / "outside-services.md").write_text("# Outside addresses named in the PHP code\n\n" + NOTE + "Includes links and photo credits as well as services the code calls.\n\n" + table(["Host", "Plugin"], rows))

# 6. Column rules
rows = []
for p in packages():
    for f in files(p, ".css", ".php"):
        src = text(f)
        media = [(m.start(), m[1]) for m in re.finditer(r"@(?:media|container)([^{]+)\{", src)]
        for m in re.finditer(r"([^{};]{1,160})\{[^{}]*?(grid-template-columns|grid-auto-columns)\s*:\s*([^;}]+)", src):
            near = ""
            for pos, q in media:
                if pos < m.start():
                    seg = src[pos:m.start()]
                    if seg.count("{") > seg.count("}"):
                        near = q
            rows.append((p.name, m[1][-110:], near or "all widths", "`%s: %s`" % (m[2], cell(m[3])), where(p, f, src, m.start())))
(OUT / "column-rules.md").write_text("# Every grid column rule in the styles\n\n" + NOTE + "How to read them is in `docs/08-LAYOUT-AND-POSTERS-PER-ROW.md`.\n\n" + table(["Package", "Applies to", "Screen", "Columns", "Where"], rows))

n_columns = len(rows)

# 7. Pages
idx = json.loads((TOP / "website/content/index.json").read_text())
rows = []
for x in sorted((x for x in idx if x["type"] == "page"), key=lambda x: x["link"]):
    f = TOP / "website/content" / x["file"]
    body = text(f) if f.exists() else ""
    sc = sorted(set(re.findall(r"\[((?:tfbz|tfibz|tbz|tfibuzzzone|contact)[a-z0-9_-]*)", body)))
    bl = collections.Counter(re.findall(r"<!-- wp:([a-z0-9/-]+)", body))
    rows.append((x["id"], "/" + x["link"].split("/", 3)[3], x["title"], x["status"], ", ".join("`[%s]`" % s for s in sc) or "none", ", ".join("%s ×%d" % b for b in bl.most_common(5)), "`website/content/%s`" % x["file"]))
(OUT / "pages.md").write_text("# Published pages\n\n" + NOTE + "Saved on 22 December 2026.\n\n" + table(["ID", "Address", "Title", "Status", "Shortcodes", "Main blocks", "Saved copy"], rows))
print("plugins+theme", n_plugins, "jobs", n_jobs, "rest", len(rest), "shortcodes", len(short), "options", len(opts), "fields", len(meta), "column rules", n_columns, "pages", len(rows))
