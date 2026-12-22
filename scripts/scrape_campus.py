"""
Template scraper portal tugas kampus untuk rois-os.

Digunakan di GitHub Actions sebelum `mode=morning` dijalankan.
Sesuaikan selector HTML (`LOGIN_URL`, `TASKS_URL`, dan parsing DOM)
dengan struktur portal akademik / LMS kampus Anda.

Dependensi ringan:
    pip install requests beautifulsoup4

Opsi jika portal kampus membutuhkan login JavaScript / SSO (Playwright):
    pip install playwright && playwright install chromium
    # Lalu ganti fungsi `scrape_with_requests()` dengan `scrape_with_playwright()` di bawah.
"""

from __future__ import annotations

import hashlib
import os
import sys
from datetime import datetime, timedelta
from typing import Any

import requests
from bs4 import BeautifulSoup


def scrape_with_requests(portal_url: str, username: str, password: str) -> list[dict[str, Any]]:
    """Contoh scraping berbasis requests + BeautifulSoup (untuk portal server-rendered)."""
    session = requests.Session()
    session.headers.update({
        "User-Agent": "Mozilla/5.0 (compatible; rois-os-campus-sync/1.0)",
    })

    login_url = f"{portal_url.rstrip('/')}/login"
    tasks_url = f"{portal_url.rstrip('/')}/assignments"

    # 1. Ambil halaman login (untuk mengekstrak CSRF token jika ada)
    login_page = session.get(login_url, timeout=20)
    login_page.raise_for_status()
    soup = BeautifulSoup(login_page.text, "html.parser")

    csrf_input = soup.select_one('input[name="_token"], input[name="csrf_token"], input[name="logintoken"]')
    payload: dict[str, str] = {
        "username": username,
        "password": password,
    }
    if csrf_input and csrf_input.get("name") and csrf_input.get("value"):
        payload[str(csrf_input["name"])] = str(csrf_input["value"])

    # 2. Submit form login
    auth_resp = session.post(login_url, data=payload, timeout=20, allow_redirects=True)
    auth_resp.raise_for_status()

    # 3. Ambil halaman daftar tugas aktif
    tasks_resp = session.get(tasks_url, timeout=20)
    tasks_resp.raise_for_status()
    tasks_soup = BeautifulSoup(tasks_resp.text, "html.parser")

    tasks: list[dict[str, Any]] = []
    # Sesuaikan CSS selector `.assignment-item` dengan HTML portal kampus Anda
    for card in tasks_soup.select(".assignment-item"):
        title_el = card.select_one(".assignment-title, h3, a")
        deadline_el = card.select_one(".assignment-deadline, time")
        link_el = card.select_one("a[href]")

        if not title_el:
            continue

        title = title_el.get_text(strip=True)
        raw_deadline = deadline_el.get("datetime", "") if deadline_el else ""
        if not raw_deadline and deadline_el:
            raw_deadline = deadline_el.get_text(strip=True)

        deadline = normalize_deadline(str(raw_deadline))
        link = str(link_el["href"]) if link_el and link_el.get("href") else None
        if link and link.startswith("/"):
            link = f"{portal_url.rstrip('/')}{link}"

        raw_id = card.get("data-id") or link or f"{title}:{deadline}"
        uid_hash = hashlib.sha1(str(raw_id).encode("utf-8")).hexdigest()[:16]

        tasks.append({
            "external_uid": f"campus_{uid_hash}",
            "title": title[:255],
            "deadline": deadline,
            "link": link,
        })

    return tasks


# --- OPSI PLAYWRIGHT (jika portal kampus menggunakan SPA / SSO berbasis JS) ---
# def scrape_with_playwright(portal_url: str, username: str, password: str) -> list[dict[str, Any]]:
#     from playwright.sync_api import sync_playwright
#
#     tasks: list[dict[str, Any]] = []
#     with sync_playwright() as p:
#         browser = p.chromium.launch(headless=True)
#         page = browser.new_page()
#         page.goto(f"{portal_url.rstrip('/')}/login", wait_until="networkidle")
#         page.fill('input[name="username"]', username)
#         page.fill('input[name="password"]', password)
#         page.click('button[type="submit"]')
#         page.wait_for_load_state("networkidle")
#         page.goto(f"{portal_url.rstrip('/')}/assignments", wait_until="networkidle")
#         for card in page.locator(".assignment-item").all():
#             title = card.locator(".assignment-title").inner_text().strip()
#             raw_deadline = card.locator(".assignment-deadline").inner_text().strip()
#             link = card.locator("a").first.get_attribute("href")
#             uid_hash = hashlib.sha1(f"{title}:{raw_deadline}".encode()).hexdigest()[:16]
#             tasks.append({
#                 "external_uid": f"campus_{uid_hash}",
#                 "title": title[:255],
#                 "deadline": normalize_deadline(raw_deadline),
#                 "link": link,
#             })
#         browser.close()
#     return tasks


def normalize_deadline(raw_value: str) -> str:
    """Konversi string tanggal ke format `YYYY-MM-DD HH:MM` WIB."""
    cleaned = raw_value.strip()
    for fmt in ("%Y-%m-%d %H:%M", "%Y-%m-%dT%H:%M", "%Y-%m-%dT%H:%M:%S", "%d-%m-%Y %H:%M", "%d/%m/%Y %H:%M", "%Y-%m-%d"):
        try:
            dt = datetime.strptime(cleaned[:19], fmt)
            if fmt == "%Y-%m-%d":
                dt = dt.replace(hour=23, minute=59)
            return dt.strftime("%Y-%m-%d %H:%M")
        except ValueError:
            continue

    fallback = (datetime.now() + timedelta(days=1)).replace(hour=23, minute=59)
    return fallback.strftime("%Y-%m-%d %H:%M")


def push_to_rois_os(tasks: list[dict[str, Any]], app_url: str, cron_secret: str) -> None:
    endpoint = f"{app_url.rstrip('/')}/api/tasks/sync"
    resp = requests.post(
        endpoint,
        json=tasks,
        headers={
            "X-Cron-Secret": cron_secret,
            "Content-Type": "application/json",
            "Accept": "application/json",
        },
        timeout=15,
    )
    resp.raise_for_status()
    print(f"Synced {len(tasks)} campus task(s): {resp.text}")


def main() -> int:
    portal_url = os.environ.get("CAMPUS_PORTAL_URL", "").strip()
    username = os.environ.get("CAMPUS_USERNAME", "").strip()
    password = os.environ.get("CAMPUS_PASSWORD", "").strip()
    app_url = os.environ.get("APP_URL", "").strip()
    cron_secret = os.environ.get("CRON_SECRET", "").strip()

    if not username or not password:
        print("CAMPUS_USERNAME / CAMPUS_PASSWORD tidak diisi, skip scraping kampus.")
        return 0

    if not portal_url:
        print("CAMPUS_PORTAL_URL belum diatur di GitHub Secrets/Variables, skip scraping kampus.")
        return 0

    if not app_url or not cron_secret:
        print("Error: APP_URL dan CRON_SECRET wajib tersedia.", file=sys.stderr)
        return 1

    tasks = scrape_with_requests(portal_url, username, password)
    push_to_rois_os(tasks, app_url, cron_secret)
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
