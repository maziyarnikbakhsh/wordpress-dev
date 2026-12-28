#!/usr/bin/env python3
"""Copy the settings and page field engine into a theme, with the theme's own prefix.

    python install_engine.py path/to/theme --prefix acme --domain acme-theme

Engine files are always replaced. The two config files are written only when missing, so a
later run updates the engine without touching the project's fields.
"""
import argparse
import pathlib
import re
import sys

SKILL = pathlib.Path(__file__).resolve().parent.parent
KEEP = {"config-settings.php", "config-pages.php"}


def main():
    ap = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    ap.add_argument("theme", type=pathlib.Path)
    ap.add_argument("--prefix", required=True, help="function and option prefix, 4+ letters or digits")
    ap.add_argument("--domain", required=True, help="text domain")
    a = ap.parse_args()
    if not re.fullmatch(r"[a-z][a-z0-9]{3,19}", a.prefix):
        sys.exit("The prefix needs 4 to 20 lowercase letters or digits, starting with a letter.")
    if not re.fullmatch(r"[a-z0-9]+(-[a-z0-9]+)*", a.domain):
        sys.exit("The text domain may hold lowercase letters, digits and hyphens.")
    if not (a.theme / "style.css").is_file():
        sys.exit(f"{a.theme} is not a theme: style.css is missing.")

    def rename(text):
        # Order matters: the domain contains the function prefix.
        for old, new in (("mytheme-domain", "\0"), ("mytheme", a.prefix), ("WPUI", a.prefix.upper() + "UI"), ("wpui", a.prefix + "ui"), ("\0", a.domain)):
            text = text.replace(old, new)
        return text

    jobs = [(p, a.theme / "inc/engine" / p.name) for p in sorted((SKILL / "assets/engine/inc").glob("*.php"))]
    panel = SKILL / "assets/settings-panel"
    # The stylesheets and scripts keep their names; handles and classes carry the prefix.
    jobs += [(panel / f"{n}.{e}", a.theme / "assets/admin" / f"{'kit' if n == 'wpui' else n}.{e}") for n in ("wpui", "settings") for e in ("css", "js")]
    for src, dst in jobs:
        if src.name in KEEP and dst.exists():
            print("kept   ", dst)
            continue
        dst.parent.mkdir(parents=True, exist_ok=True)
        dst.write_text(rename(src.read_text(encoding="utf-8")), encoding="utf-8", newline="\n")
        print("written", dst)
    print("\nAdd to functions.php:  require get_theme_file_path( 'inc/engine/engine.php' );")


if __name__ == "__main__":
    main()
