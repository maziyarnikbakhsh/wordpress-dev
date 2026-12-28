#!/usr/bin/env python3
"""Find inline CSS or JS and hard-coded visible text in a theme or HTML prototype.

    python check_theme.py path/to/theme
    python check_theme.py path/to/prototype --inline-only

Every hit is either fixed or one of the exceptions in references/code-structure.md.
A line with the comment "inline-ok: reason" is skipped. Exit code 1 means there are hits.
"""
import argparse
import pathlib
import re
import sys

SKIP = {"node_modules", "vendor", ".git", "dist", "build"}
INLINE = [
    ("inline style", re.compile(r"""(?<![\w-])style\s*=\s*\\?["']""", re.I)),
    ("style block", re.compile(r"<style\b", re.I)),
    ("inline handler", re.compile(r"""<[a-z][^<>]*\son[a-z]+\s*=\s*\\?["']""", re.I)),
    ("inline script", re.compile(r"<script\b(?![^>]*(?:\bsrc\s*=|application/ld\+json))", re.I)),
]
ATTR = re.compile(r"""\b(alt|title|placeholder|aria-label)\s*=\s*"([^"]*\w{2}[^"]*)\"""", re.I)


def blank(match):
    """Remove a match but keep its line breaks, so line numbers stay right."""
    return "\0" + "\n" * match.group(0).count("\n")


def main():
    sys.stdout.reconfigure(encoding="utf-8")
    ap = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    ap.add_argument("folder", type=pathlib.Path)
    ap.add_argument("--inline-only", action="store_true")
    a = ap.parse_args()
    if not a.folder.is_dir():
        sys.exit(f"{a.folder} is not a folder")
    hits = 0
    for path in sorted(a.folder.rglob("*")):
        if path.suffix not in (".php", ".html") or SKIP.intersection(path.relative_to(a.folder).parts):
            continue
        raw = path.read_text(encoding="utf-8", errors="replace")
        lines = raw.split("\n")
        found = []
        # Comments may mention tags. "//" counts only at the start of a line, because of URLs.
        code = re.sub(r"/\*.*?\*/|<!--.*?-->|^\s*(?://|#)[^\n]*", blank, raw, flags=re.S | re.M)
        for label, rule in INLINE:
            found += [(code.count("\n", 0, m.start()) + 1, label, "") for m in rule.finditer(code)]
        if not a.inline_only and path.suffix == ".php":
            page = re.sub(r"<\?(?:php|=).*?(?:\?>|\Z)", blank, raw, flags=re.S)
            page = re.sub(r"<!--.*?-->|<(script|style|svg)\b.*?</\1>", blank, page, flags=re.S | re.I)
            for m in ATTR.finditer(page):
                if "\0" not in m.group(2):
                    found.append((page.count("\n", 0, m.start()) + 1, "hard-coded " + m.group(1).lower(), m.group(2)))
            text = re.sub(r"<[^>]*>", blank, page, flags=re.S)
            for m in re.finditer(r"[^\0\n]*[^\W\d_]{2}[^\0\n]*", text):
                found.append((text.count("\n", 0, m.start()) + 1, "hard-coded text", m.group(0).strip()))
        for line, label, detail in sorted(set(found)):
            if "inline-ok:" in lines[line - 1]:
                continue
            hits += 1
            print(f"{path.relative_to(a.folder).as_posix()}:{line}: {label}{': ' + detail[:80] if detail else ''}")
    print(f"{hits} hits")
    sys.exit(1 if hits else 0)


if __name__ == "__main__":
    main()
