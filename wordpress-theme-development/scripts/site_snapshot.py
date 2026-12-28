#!/usr/bin/env python3
"""Record what visitors and search engines get, before and after, and compare. Reads public pages only.

    python site_snapshot.py take https://example.com/ -o before.json
    python site_snapshot.py take http://127.0.0.1:8881/ --paths before.json -o after.json
    python site_snapshot.py compare before.json after.json
    python site_snapshot.py coverage content.json after.json
    python site_snapshot.py check after.json

"take" reads the sitemap; --paths requests the pages of an earlier snapshot on another address.
"coverage" looks for every sentence of extract-content.php's file in the new pages.
"check" tests landmarks and headings of every page, and that page 2 of a listing is noindex, follow
with its number in the title. "take" follows the links to page 2, which no sitemap lists.
Exit code 1 means there are differences to look at.
"""
import argparse
import concurrent.futures
import gzip
import html
import html.parser
import json
import re
import sys
import urllib.error
import urllib.parse
import urllib.request
import xml.etree.ElementTree as ET

SKIP = {"script", "style", "noscript", "template", "svg"}
VOID = {"area", "base", "br", "col", "embed", "hr", "img", "input", "link", "meta", "source", "track", "wbr"}
FIELDS = ("status", "final", "title", "description", "canonical", "robots", "h1", "schema", "external")
PAGED = re.compile(r"/page/(\d+)/?(?=\?|$)|[?&]paged=(\d+)")


class Page(html.parser.HTMLParser):
    def __init__(self):
        super().__init__(convert_charrefs=True)
        self.r = {"title": "", "description": "", "canonical": "", "robots": "", "h1": [], "schema": [], "external": []}
        self.text, self.open, self.ld = [], [], None
        self.marks, self.links = {"lang": "", "header": 0, "main": 0, "footer": 0, "headings": []}, []

    def handle_starttag(self, tag, attrs):
        a = {k: v or "" for k, v in attrs}
        if tag == "html":
            self.marks["lang"] = a.get("lang", "")
        elif tag in ("header", "main", "footer"):
            self.marks[tag] += 1
        elif re.fullmatch(r"h[1-6]", tag):
            self.marks["headings"].append(int(tag[1]))
        elif tag == "a" and a.get("href"):
            self.links.append(a["href"])
        if tag == "meta" and a.get("name", "").lower() in ("description", "robots"):
            self.r[a["name"].lower()] = a.get("content", "").strip()
        elif tag == "link" and "canonical" in a.get("rel", "").lower().split():
            self.r["canonical"] = a.get("href", "")
        if tag in ("script", "iframe") and re.match(r"(https?:)?//", a.get("src", "")):
            self.r["external"].append(urllib.parse.urlsplit(a["src"]).netloc)
        if tag == "script" and a.get("type") == "application/ld+json":
            self.ld = ""
        if tag == "h1":
            self.r["h1"].append("")
        if tag not in VOID:
            self.open.append(tag)
        self.text.append(" ")

    def handle_endtag(self, tag):
        if tag == "script" and self.ld is not None:
            self.schema(self.ld)
            self.ld = None
        if tag in self.open:
            while self.open and self.open.pop() != tag:
                pass
        self.text.append(" ")

    def handle_data(self, data):
        if self.ld is not None:
            self.ld += data
        elif "title" in self.open and "svg" not in self.open:
            self.r["title"] += data
        elif not SKIP.intersection(self.open):
            if "h1" in self.open:
                self.r["h1"][-1] += data
            if "head" not in self.open:
                self.text.append(data)

    def schema(self, raw):
        def walk(node):
            if isinstance(node, dict):
                kind = node.get("@type", [])
                self.r["schema"] += [kind] if isinstance(kind, str) else [str(k) for k in kind]
                for v in node.values():
                    walk(v)
            elif isinstance(node, list):
                for v in node:
                    walk(v)
        try:
            walk(json.loads(raw))
        except ValueError:
            self.r["schema"].append("INVALID JSON")


def squash(text):
    return re.sub(r"\s+", " ", text).strip()


def get(url):
    req = urllib.request.Request(url, headers={"User-Agent": "Mozilla/5.0 (site snapshot)", "Accept-Encoding": "gzip"})
    try:
        with urllib.request.urlopen(req, timeout=30) as r:
            status, final, body, kind = r.status, r.url, r.read(20_000_000), r.headers.get("Content-Type", "")
            packed = r.headers.get("Content-Encoding") == "gzip"
    except urllib.error.HTTPError as e:
        status, final, body, kind = e.code, e.url, e.read(20_000_000), e.headers.get("Content-Type", "")
        packed = e.headers.get("Content-Encoding") == "gzip"
    if packed or body[:2] == b"\x1f\x8b":
        body = gzip.decompress(body)
    return status, final, body, kind


def path_of(url):
    p = urllib.parse.urlsplit(url)
    path = urllib.parse.quote(urllib.parse.unquote(p.path or "/"), safe="/")
    return path + ("?" + p.query if p.query else "")


def sitemap(base):
    pages, seen = [], set()
    todo = [urllib.parse.urljoin(base, n) for n in ("sitemap_index.xml", "wp-sitemap.xml", "sitemap.xml")]
    starts = set(todo)
    host = urllib.parse.urlsplit(base).netloc
    while todo:
        url = todo.pop(0)
        if url in seen or urllib.parse.urlsplit(url).netloc != host:
            continue
        seen.add(url)
        status, _, body, _ = get(url)
        if status != 200 or b"<!DOCTYPE" in body[:4000].upper() and b"<!ENTITY" in body.upper():
            continue
        try:
            root = ET.fromstring(body.strip())
        except ET.ParseError:
            continue
        # Only direct locations: image locations sit one level deeper in another namespace.
        locs = [squash(l.text or "") for e in root for l in e if l.tag.endswith("}loc") and "sitemap/0.9" in l.tag]
        if root.tag.endswith("sitemapindex"):
            todo += locs
        else:
            pages += locs
        if url in starts and locs:
            todo = [t for t in todo if t not in starts]
    return pages


def take(args):
    base = args.base if args.base.endswith("/") else args.base + "/"
    if args.paths:
        paths = list(json.load(open(args.paths, encoding="utf-8"))["pages"])
    else:
        paths = ["/"] + [path_of(u) for u in sitemap(base)]
        if len(paths) == 1:
            print("No sitemap found: only the home page is recorded.", file=sys.stderr)
    root = "{0.scheme}://{0.netloc}".format(urllib.parse.urlsplit(base))

    second = set()

    def one(path):
        try:
            status, final, body, kind = get(root + path)
        except OSError as e:
            return path, {"status": 0, "error": str(e)}
        row = {"status": status, "final": path_of(final)}
        if "html" in kind:
            p = Page()
            p.feed(body.decode("utf-8", "replace"))
            row.update({k: squash(v) if isinstance(v, str) else v for k, v in p.r.items()})
            row["h1"] = [squash(h) for h in p.r["h1"]]
            row["schema"] = sorted(set(p.r["schema"]))
            own = urllib.parse.urlsplit(final).netloc
            row["external"] = sorted(set(p.r["external"]) - {own})
            row["canonical"] = path_of(row["canonical"]) if row["canonical"] else ""
            row["text"] = squash("".join(p.text))
            row["marks"] = p.marks
            for href in p.links:
                url = urllib.parse.urljoin(final, href.split("#")[0])
                m = PAGED.search(url)
                if m and int(m[1] or m[2]) == 2 and urllib.parse.urlsplit(url).netloc == own:
                    second.add(path_of(url))
        return path, row

    with concurrent.futures.ThreadPoolExecutor(args.workers) as pool:
        pages = dict(pool.map(one, dict.fromkeys(paths)))
        pages.update(pool.map(one, sorted(second - pages.keys())))
    with open(args.output, "w", encoding="utf-8", newline="\n") as f:
        json.dump({"base": base, "pages": pages}, f, ensure_ascii=False, indent=1)
    bad = [p for p, r in pages.items() if r["status"] != 200]
    print(f"{len(pages)} pages recorded in {args.output}, {len(bad)} not 200")
    for p in bad:
        print(f"  {pages[p]['status']} {p}")
    return 0


def compare(args):
    old, new = (json.load(open(f, encoding="utf-8"))["pages"] for f in (args.before, args.after))
    count = 0
    for path, a in old.items():
        b = new.get(path)
        if b is None:
            print(f"\n{path}\n  missing in the second snapshot")
            count += 1
            continue
        lines = [f"  {k}: {a.get(k)!r}\n  {' ' * len(k)}  {b.get(k)!r}" for k in FIELDS
                 if k in a and a[k] != b.get(k)]
        if lines:
            count += 1
            print("\n" + path + "\n" + "\n".join(lines))
    extra = [p for p in new if p not in old]
    if extra:
        print("\nOnly in the second snapshot: " + ", ".join(extra))
    print(f"\n{len(old)} pages compared, {count} with differences")
    return 1 if count else 0


def problems(path, row):
    marks = row["marks"]
    if not marks["lang"]:
        yield "<html> has no lang"
    if marks["main"] != 1:
        yield f"{marks['main']} <main> elements, expected 1"
    for tag in ("header", "footer"):
        if not marks[tag]:
            yield f"no <{tag}>"
    if len(row["h1"]) != 1:
        yield f"{len(row['h1'])} <h1>, expected 1"
    levels = marks["headings"]
    for a, b in dict.fromkeys(zip(levels, levels[1:])):
        if b > a + 1:
            yield f"heading jumps from h{a} to h{b}"
    m = PAGED.search(path)
    number = int(m[1] or m[2]) if m else 1
    if number > 1:
        robots = set(re.findall(r"[a-z]+", row.get("robots", "").lower()))
        if "noindex" not in robots:
            yield "paged page is not noindex"
        if robots & {"nofollow", "none"}:
            yield "paged page is not follow"
        # int() also reads Persian digits.
        if number not in map(int, re.findall(r"\d+", row.get("title", ""))):
            yield f"title has no page number {number}: {row.get('title', '')!r}"


def check(args):
    pages = json.load(open(args.snapshot, encoding="utf-8"))["pages"]
    tested = bad = paged = 0
    for path, row in pages.items():
        if row["status"] != 200 or "marks" not in row:
            continue
        tested += 1
        paged += bool(PAGED.search(path))
        found = list(problems(path, row))
        if found:
            bad += 1
            print("\n" + path + "".join("\n  " + f for f in found))
    print(f"\n{tested} pages checked ({paged} paged), {bad} with problems")
    return 1 if bad or not tested else 0


def norm(text):
    text = html.unescape(re.sub(r"<[^>]+>", " ", text)).translate(str.maketrans("يك\u2019\u2018\u201c\u201d\u2013\u2014", "یک''\"\"--"))
    return " ".join(re.findall(r"\w+", text.casefold()))


def coverage(args):
    data = json.load(open(args.content, encoding="utf-8"))
    pages = json.load(open(args.snapshot, encoding="utf-8"))["pages"]
    everything = " ".join(f" {norm(r.get('text', ''))} " for r in pages.values())
    keys = {"heading", "html", "caption", "button", "text", "box", "title", "content", "field_label", "placeholder"}

    def texts(node, key=""):
        if isinstance(node, dict):
            for k, v in node.items():
                # Every text of an unknown widget counts, whatever its setting is called.
                yield from texts(v, "html" if key == "unknown" and isinstance(v, str) and not v.startswith(("http", "#")) else k)
        elif isinstance(node, list):
            for v in node:
                yield from texts(v, key)
        elif isinstance(node, str) and key in keys:
            yield node

    total = missing = 0
    for post in data["posts"]:
        if post["status"] != "publish":
            continue
        gone = []
        body = {k: post[k] for k in ("title", "items", "content") if k in post}
        for text in texts(body):
            for part in re.split(r"</(?:p|li|h\d|div|td)>|<br\s*/?>|<!--.*?-->|\n|(?<=[.!?؟])\s", text):
                n = norm(part)
                if len(n) < 3:
                    continue
                total += 1
                if f" {n} " not in everything:
                    gone.append(squash(html.unescape(re.sub(r"<[^>]+>", " ", part))))
        if gone:
            missing += len(gone)
            print(f"\n{post['type']} {post['slug']}")
            for g in dict.fromkeys(gone):
                print("  - " + g[:160])
    print(f"\n{total} sentences checked, {missing} not found")
    return 1 if missing else 0


def main():
    sys.stdout.reconfigure(encoding="utf-8")
    ap = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    sub = ap.add_subparsers(required=True)
    t = sub.add_parser("take")
    t.add_argument("base")
    t.add_argument("-o", "--output", required=True)
    t.add_argument("--paths")
    t.add_argument("--workers", type=int, default=4, help="requests at the same time; keep it low on a live site")
    t.set_defaults(run=take)
    c = sub.add_parser("compare")
    c.add_argument("before")
    c.add_argument("after")
    c.set_defaults(run=compare)
    v = sub.add_parser("coverage")
    v.add_argument("content")
    v.add_argument("snapshot")
    v.set_defaults(run=coverage)
    k = sub.add_parser("check")
    k.add_argument("snapshot")
    k.set_defaults(run=check)
    a = ap.parse_args()
    sys.exit(a.run(a))


if __name__ == "__main__":
    main()
