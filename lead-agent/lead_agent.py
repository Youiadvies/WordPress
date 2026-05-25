#!/usr/bin/env python3
"""
Youi Lead Agent — los script dat B2B-leads zoekt via de Google Places API.

Wat het doet:
  - Leest je instellingen uit config.json (zoektermen, locaties, API-sleutel,
    en het sjabloon voor de concept-mail).
  - Zoekt bedrijven via Google Places (bijv. "accountantskantoor in Utrecht").
  - Stelt per gevonden bedrijf alvast een concept-acquisitiemail op.
  - Schrijft alles naar een CSV-bestand dat je in Excel kunt openen.
  - Onthoudt eerder gevonden bedrijven (seen.json), zodat een nieuwe run
    alleen nieuwe leads toevoegt.

Het script verstuurt zelf NIETS. Je krijgt concepten die je zelf reviewt
en verstuurt — zo blijf je AVG-proof.

Gebruik:
  1. Vul config.json in (API-sleutel, zoektermen, locaties).
  2. Draai:  python3 lead_agent.py
  3. Open het CSV-bestand dat in de map 'output' verschijnt.

Automatisch laten draaien (optioneel): plan dit commando in via cron
(Mac/Linux) of Taakplanner (Windows).
"""

import csv
import json
import os
import sys
import time
import urllib.error
import urllib.parse
import urllib.request
from datetime import datetime

BASE_DIR = os.path.dirname(os.path.abspath(__file__))
CONFIG_PATH = os.path.join(BASE_DIR, "config.json")
SEEN_PATH = os.path.join(BASE_DIR, "seen.json")
OUTPUT_DIR = os.path.join(BASE_DIR, "output")
PLACES_BASE = "https://maps.googleapis.com/maps/api/place"

CSV_HEADERS = [
    "Bedrijf",
    "Adres",
    "Telefoon",
    "Website",
    "Branche",
    "Zoekterm",
    "Locatie",
    "Concept onderwerp",
    "Concept e-mail",
]


def load_config():
    if not os.path.exists(CONFIG_PATH):
        sys.exit(f"Geen config.json gevonden naast het script ({CONFIG_PATH}).")
    with open(CONFIG_PATH, encoding="utf-8") as fh:
        cfg = json.load(fh)

    # API-sleutel mag ook via een omgevingsvariabele.
    cfg["google_api_key"] = os.environ.get("GOOGLE_API_KEY", cfg.get("google_api_key", "")).strip()

    if not cfg["google_api_key"] or cfg["google_api_key"].startswith("VUL-HIER"):
        sys.exit("Geen geldige Google API-sleutel ingesteld in config.json (of via GOOGLE_API_KEY).")

    cfg["zoektermen"] = [t.strip() for t in cfg.get("zoektermen", []) if t.strip()]
    cfg["locaties"] = [l.strip() for l in cfg.get("locaties", []) if l.strip()]
    if not cfg["zoektermen"] or not cfg["locaties"]:
        sys.exit("Vul minimaal één zoekterm en één locatie in config.json in.")

    cfg["max_per_zoekopdracht"] = max(1, min(60, int(cfg.get("max_per_zoekopdracht", 20))))
    return cfg


def load_seen():
    if os.path.exists(SEEN_PATH):
        try:
            with open(SEEN_PATH, encoding="utf-8") as fh:
                return set(json.load(fh))
        except (ValueError, OSError):
            return set()
    return set()


def save_seen(seen):
    with open(SEEN_PATH, "w", encoding="utf-8") as fh:
        json.dump(sorted(seen), fh, ensure_ascii=False, indent=2)


def api_get(endpoint, params):
    url = f"{PLACES_BASE}/{endpoint}?" + urllib.parse.urlencode(params)
    req = urllib.request.Request(url, headers={"User-Agent": "YouiLeadAgent/1.0"})
    with urllib.request.urlopen(req, timeout=20) as resp:
        return json.loads(resp.read().decode("utf-8"))


def text_search(api_key, query, max_results):
    params = {"query": query, "language": "nl", "region": "nl", "key": api_key}
    data = api_get("textsearch/json", params)
    status = data.get("status", "UNKNOWN")
    if status == "ZERO_RESULTS":
        return []
    if status != "OK":
        raise RuntimeError(data.get("error_message", status))
    return data.get("results", [])[:max_results]


def place_details(api_key, place_id):
    params = {
        "place_id": place_id,
        "language": "nl",
        "fields": "name,formatted_address,formatted_phone_number,international_phone_number,website,types",
        "key": api_key,
    }
    data = api_get("details/json", params)
    return data.get("result", {}) if data.get("status") == "OK" else {}


def fill_template(template, lead, cfg):
    company = lead["name"] or "het bedrijf"
    replacements = {
        "{company}": company,
        "{location}": lead["location"] or lead["address"],
        "{website}": lead["website"],
        "{my_company}": cfg.get("mijn_bedrijf", ""),
        "{sender_name}": cfg.get("afzender_naam", ""),
    }
    for key, value in replacements.items():
        template = template.replace(key, value)
    return template


def build_lead(api_key, result, term, location, cfg):
    place_id = result.get("place_id", "")
    details = {}
    try:
        details = place_details(api_key, place_id)
    except (urllib.error.URLError, ValueError, RuntimeError):
        details = {}

    types = result.get("types", [])
    lead = {
        "place_id": place_id,
        "name": details.get("name") or result.get("name", ""),
        "address": details.get("formatted_address") or result.get("formatted_address", ""),
        "phone": details.get("formatted_phone_number") or details.get("international_phone_number", ""),
        "website": details.get("website", ""),
        "branche": ", ".join(types) if isinstance(types, list) else "",
        "location": location,
        "term": term,
    }
    lead["draft_subject"] = fill_template(cfg.get("mail_onderwerp", ""), lead, cfg)
    lead["draft_body"] = fill_template(cfg.get("mail_tekst", ""), lead, cfg)
    return lead


def write_csv(leads):
    os.makedirs(OUTPUT_DIR, exist_ok=True)
    stamp = datetime.now().strftime("%Y-%m-%d_%H%M")
    path = os.path.join(OUTPUT_DIR, f"leads_{stamp}.csv")
    # utf-8-sig zodat Excel de accenten goed toont.
    with open(path, "w", encoding="utf-8-sig", newline="") as fh:
        writer = csv.writer(fh, delimiter=";")
        writer.writerow(CSV_HEADERS)
        for lead in leads:
            writer.writerow([
                lead["name"],
                lead["address"],
                lead["phone"],
                lead["website"],
                lead["branche"],
                lead["term"],
                lead["location"],
                lead["draft_subject"],
                lead["draft_body"],
            ])
    return path


def main():
    cfg = load_config()
    seen = load_seen()
    api_key = cfg["google_api_key"]

    new_leads = []
    checked = 0

    for term in cfg["zoektermen"]:
        for location in cfg["locaties"]:
            query = f"{term} in {location}"
            print(f"Zoeken: {query} ...")
            try:
                results = text_search(api_key, query, cfg["max_per_zoekopdracht"])
            except (urllib.error.URLError, ValueError, RuntimeError) as err:
                print(f"  ! Fout bij '{query}': {err}")
                continue

            for result in results:
                checked += 1
                place_id = result.get("place_id", "")
                if not place_id or place_id in seen:
                    continue
                seen.add(place_id)
                lead = build_lead(api_key, result, term, location, cfg)
                new_leads.append(lead)
                print(f"  + Nieuwe lead: {lead['name']}")
            time.sleep(0.2)

    save_seen(seen)

    print(f"\n{checked} resultaten bekeken, {len(new_leads)} nieuwe leads.")
    if new_leads:
        path = write_csv(new_leads)
        print(f"Opgeslagen in: {path}")
    else:
        print("Geen nieuwe leads deze ronde (eerder gevondene worden overgeslagen).")


if __name__ == "__main__":
    main()
