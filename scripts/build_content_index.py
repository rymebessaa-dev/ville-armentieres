"""
Génère un index JSON consolidé de tout le contenu scrapé.
Utile pour planifier l'import Drupal (types de contenu, structure, etc.)
"""

import json
import os
from pathlib import Path

SCRAPED_DIR = Path(__file__).parent.parent / "content" / "scraped"
OUTPUT = Path(__file__).parent.parent / "content" / "content_index.json"


def build_index():
    pages = []

    for f in sorted(SCRAPED_DIR.glob("*.json")):
        if f.name.startswith("_"):
            continue

        with open(f, "r", encoding="utf-8") as fh:
            data = json.load(fh)

        pages.append({
            "slug": data.get("slug", ""),
            "url": data.get("url", ""),
            "title": data.get("title", ""),
            "h1": data.get("h1", ""),
            "meta_description": data.get("meta_description", ""),
            "breadcrumb": data.get("breadcrumb", []),
            "has_body": bool(data.get("body_text", "").strip()),
            "body_length": len(data.get("body_text", "")),
            "image_count": len(data.get("images", [])),
            "link_count": len(data.get("internal_links", [])),
            "file": f.name,
        })

    sections = {}
    for p in pages:
        bc = p.get("breadcrumb", [])
        section = bc[1]["text"] if len(bc) > 1 else "racine"
        sections.setdefault(section, []).append(p["slug"])

    index = {
        "total_pages": len(pages),
        "sections": {k: {"count": len(v), "slugs": v} for k, v in sorted(sections.items())},
        "pages": pages,
    }

    with open(OUTPUT, "w", encoding="utf-8") as f:
        json.dump(index, f, ensure_ascii=False, indent=2)

    print(f"Index built: {len(pages)} pages in {len(sections)} sections")
    print(f"Saved to {OUTPUT}")

    for section, slugs in sorted(sections.items(), key=lambda x: -len(x[1])):
        print(f"  {section}: {len(slugs)} pages")


if __name__ == "__main__":
    build_index()
