"""
Scraper respectueux pour www.ville-armentieres.fr
- Respecte le Crawl-Delay: 10 du robots.txt
- Ne scrape pas les chemins interdits par robots.txt
- Sauvegarde progressivement en JSON
- Reprend là où il s'est arrêté si interrompu
"""

import re
import json
import time
import os
import sys
from urllib.parse import urljoin, urlparse
from pathlib import Path

import requests
from bs4 import BeautifulSoup

BASE_URL = "https://www.ville-armentieres.fr"
CRAWL_DELAY = 10
OUTPUT_DIR = Path(__file__).parent.parent / "content" / "scraped"
PROGRESS_FILE = OUTPUT_DIR / "_progress.json"
SITEMAP_URL = f"{BASE_URL}/sitemap.xml"

HEADERS = {
    "User-Agent": "Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 "
                  "(KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36",
    "Accept": "text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8",
    "Accept-Language": "fr-FR,fr;q=0.9,en;q=0.5",
}

DISALLOWED_PREFIXES = [
    "/agenda", "/actualites", "/kiosque", "/phototheque",
    "/moteur-de-recherche", "/admin/", "/comment/reply/",
    "/filter/tips", "/node/add/", "/search/",
    "/user/register", "/user/password", "/user/login", "/user/logout",
    "/test-annuaire-sans-visuel", "/test-annuaire-avec-visuel",
    "/test-cartographie", "/test-lot-2-glossaire",
]


def is_allowed(url: str) -> bool:
    path = urlparse(url).path
    for prefix in DISALLOWED_PREFIXES:
        if path.startswith(prefix):
            return False
    if "keys=" in url or "text=" in url:
        return False
    return True


def get_sitemap_urls() -> list[str]:
    resp = requests.get(SITEMAP_URL, headers=HEADERS, timeout=30)
    resp.raise_for_status()
    urls = re.findall(r"<loc>(.*?)</loc>", resp.text)
    return [u for u in urls if is_allowed(u)]


def extract_page_content(html: str, url: str) -> dict:
    soup = BeautifulSoup(html, "html.parser")

    title_tag = soup.find("title")
    title = title_tag.get_text(strip=True) if title_tag else ""

    h1 = soup.find("h1")
    h1_text = h1.get_text(strip=True) if h1 else ""

    meta_desc = ""
    meta_tag = soup.find("meta", attrs={"name": "description"})
    if meta_tag:
        meta_desc = meta_tag.get("content", "")

    og_image = ""
    og_tag = soup.find("meta", attrs={"property": "og:image"})
    if og_tag:
        og_image = og_tag.get("content", "")

    body_html = ""
    body_text = ""

    content_area = (
        soup.find("article")
        or soup.find("main")
        or soup.find("div", class_=re.compile(r"field--name-body|content|node__content"))
        or soup.find("div", id="content")
    )

    if content_area:
        for tag in content_area.find_all(["script", "style", "nav", "footer", "header"]):
            tag.decompose()
        body_html = str(content_area)
        body_text = content_area.get_text(separator="\n", strip=True)

    images = []
    if content_area:
        for img in content_area.find_all("img"):
            src = img.get("src", "")
            if src:
                src = urljoin(url, src)
            alt = img.get("alt", "")
            images.append({"src": src, "alt": alt})

    links = []
    if content_area:
        for a in content_area.find_all("a", href=True):
            href = urljoin(url, a["href"])
            text = a.get_text(strip=True)
            links.append({"href": href, "text": text})

    breadcrumb = []
    bc = soup.find("nav", class_=re.compile(r"breadcrumb")) or soup.find("ol", class_=re.compile(r"breadcrumb"))
    if bc:
        for li in bc.find_all("li"):
            a = li.find("a")
            if a:
                breadcrumb.append({"text": a.get_text(strip=True), "href": urljoin(url, a.get("href", ""))})
            else:
                breadcrumb.append({"text": li.get_text(strip=True)})

    return {
        "url": url,
        "slug": urlparse(url).path.strip("/") or "homepage",
        "title": title,
        "h1": h1_text,
        "meta_description": meta_desc,
        "og_image": og_image,
        "breadcrumb": breadcrumb,
        "body_html": body_html,
        "body_text": body_text,
        "images": images,
        "internal_links": links,
        "scraped_at": time.strftime("%Y-%m-%dT%H:%M:%S"),
    }


def load_progress() -> set[str]:
    if PROGRESS_FILE.exists():
        with open(PROGRESS_FILE, "r", encoding="utf-8") as f:
            return set(json.load(f))
    return set()


def save_progress(done: set[str]):
    with open(PROGRESS_FILE, "w", encoding="utf-8") as f:
        json.dump(sorted(done), f)


def slug_to_filename(slug: str) -> str:
    safe = re.sub(r"[^a-zA-Z0-9_-]", "_", slug)
    if len(safe) > 200:
        safe = safe[:200]
    return safe + ".json"


def scrape_all():
    OUTPUT_DIR.mkdir(parents=True, exist_ok=True)

    print("Fetching sitemap...")
    urls = get_sitemap_urls()
    print(f"Found {len(urls)} allowed URLs")

    done = load_progress()
    remaining = [u for u in urls if u not in done]
    print(f"Already scraped: {len(done)}, remaining: {len(remaining)}")

    session = requests.Session()
    session.headers.update(HEADERS)

    errors = []

    for i, url in enumerate(remaining):
        slug = urlparse(url).path.strip("/") or "homepage"
        print(f"[{len(done) + 1}/{len(urls)}] {slug}...", end=" ", flush=True)

        try:
            resp = session.get(url, timeout=30)
            resp.raise_for_status()

            data = extract_page_content(resp.text, url)

            filename = slug_to_filename(slug)
            filepath = OUTPUT_DIR / filename
            with open(filepath, "w", encoding="utf-8") as f:
                json.dump(data, f, ensure_ascii=False, indent=2)

            done.add(url)
            print(f"OK ({len(data['body_text'])} chars)")

        except Exception as e:
            print(f"ERROR: {e}")
            errors.append({"url": url, "error": str(e)})

        if i < len(remaining) - 1:
            save_progress(done)
            time.sleep(CRAWL_DELAY)

    save_progress(done)

    summary = {
        "total_urls": len(urls),
        "scraped": len(done),
        "errors": errors,
        "completed_at": time.strftime("%Y-%m-%dT%H:%M:%S"),
    }
    with open(OUTPUT_DIR / "_summary.json", "w", encoding="utf-8") as f:
        json.dump(summary, f, ensure_ascii=False, indent=2)

    print(f"\nDone! Scraped {len(done)}/{len(urls)} pages. {len(errors)} errors.")
    if errors:
        print("Errors:")
        for e in errors:
            print(f"  {e['url']}: {e['error']}")


if __name__ == "__main__":
    scrape_all()
