"""Check the published demo packs without printing fixture records."""
import json
import re
from pathlib import Path

SEEDS = Path("wordpress/carmilla-bridge/seeds")
LABEL = "نمونهٔ آزمایشی"
DIGITS = str.maketrans("۰۱۲۳۴۵۶۷۸۹٠١٢٣٤٥٦٧٨٩", "01234567890123456789")
CONTACT = re.compile(r"@[\w.-]+\.[a-z]{2,}|(?<!\d)\d{9,}(?!\d)|https?://", re.I)
SCHEMAS = {
    "clinic_specialists": {"seed_id", "name", "specialty", "bio", "qualifications",
                           "photo_url", "is_active", "display_order", "note"},
    "clinic_services": {"seed_id", "name", "description", "duration_minutes",
                        "price", "category", "is_active", "note"},
    "clinic_specialist_services": {"seed_id", "specialist_id", "service_id"},
    "clinic_time_slots": {"seed_id", "specialist_id", "day_of_week", "start_time",
                          "end_time", "is_recurring", "status"},
    "wp_posts": {"seed_id", "title", "type", "content"},
    "psych_assessments": {"seed_id", "title", "description", "disclaimer",
                          "questions", "scoring_rules"},
}
PACKS = {
    "clinic-public-fa-v1": {"clinic_specialists", "clinic_services",
                            "clinic_specialist_services", "clinic_time_slots"},
    "psych-synthetic-fa-v1": {"wp_posts", "psych_assessments"},
}


def check_pack(pack_id, raw):
    pack = json.loads(raw)
    if CONTACT.search(raw.translate(DIGITS)):
        raise ValueError("Contact fields or external addresses are forbidden")
    if pack["pack_id"] != pack_id:
        raise ValueError("Unexpected pack identifier")
    schemas = [chunk["schema"] for chunk in pack["chunks"]]
    if len(schemas) != len(PACKS[pack_id]) or set(schemas) != PACKS[pack_id]:
        raise ValueError("Unexpected or duplicated data categories")
    for chunk in pack["chunks"]:
        schema = chunk["schema"]
        for row in chunk["data"]:
            if set(row) - SCHEMAS[schema]:
                raise ValueError("Unexpected row fields")
            for field in ("name", "title"):
                if field in row and not row[field].startswith(LABEL):
                    raise ValueError("Public title missing the synthetic marker")
            if schema == "clinic_specialists":
                if not re.fullmatch(r"نمونهٔ آزمایشی متخصص \d+", row["name"]):
                    raise ValueError("Specialist must use a numbered alias")
                if row["photo_url"] is not None or row["qualifications"]:
                    raise ValueError("Synthetic specialist must not claim credentials or use a photo")
            for question in row.get("questions", []):
                if set(question) != {"id", "text", "type", "options"}:
                    raise ValueError("Unexpected questionnaire data")
                if any(set(option) != {"value", "label"} for option in question["options"]):
                    raise ValueError("Unexpected questionnaire option data")
            if any(set(rule) != {"min", "max", "result"} for rule in row.get("scoring_rules", [])):
                raise ValueError("Unexpected scoring rule data")
    return sum(len(chunk["data"]) for chunk in pack["chunks"])


for pack_id in PACKS:
    raw = (SEEDS / f"{pack_id}.json").read_text(encoding="utf-8")
    print(f"{pack_id}: {check_pack(pack_id, raw)} synthetic records")
    for injected in (raw.replace('"seed_id"', '"patient_response"', 1),
                     raw.replace('"seed_id": "', '"seed_id": "۰۹۱۲۰۰۰۰۰۰۰-', 1)):
        try:
            check_pack(pack_id, injected)
        except ValueError:
            continue
        raise AssertionError("Scanner accepted an injected forbidden field or contact")
    print(f"{pack_id}: both negative controls rejected")
