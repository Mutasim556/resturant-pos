# R002 — Verification Report: Menu Reference Audit and Product Requirements

**Status:** READY FOR REVIEW  
**Date:** 2026-12-12  
**Source:** `docs/references/spice-n-grill-menu-SOTON.pdf` (Pages 1–2)

---

## 1. Extracted Counts

- **Categories / Sections:** `19`
- **Products:** `64` (`60` with confirmed prices, `4` Tacos marked `REQUIRES_VERIFICATION`)
- **Modifier Groups:** `12`
- **Combos & Meal Upgrades:** `8`
- **Allergen Matrix Rows:** `6` (covering general notice, Lamb Donner*, Cheese Burger, Milkshakes across all 14 UK regulated allergens; no unverified `VERIFIED_ABSENCE` claims)

---

## 2. Verification Checks & Results

| Check | Command | Exit Code | Result |
| :--- | :--- | :---: | :--- |
| JSON syntax | `php -r "json_decode(file_get_contents('docs/menu/MENU_CATALOGUE.json'), false, 512, JSON_THROW_ON_ERROR); echo 'JSON_OK';"` | `0` | `JSON_OK` |
| Product CSV | `Import-Csv docs/menu/PRODUCT_CATALOGUE.csv` | `0` | `PRODUCT_ROWS=64` |
| Allergen CSV | `Import-Csv docs/menu/ALLERGEN_VERIFICATION_MATRIX.csv` | `0` | `ALLERGEN_ROWS=6` |

---

## 3. Deliverables Created

- `docs/menu/MENU_REFERENCE_AUDIT.md`
- `docs/menu/MENU_CATALOGUE.json`
- `docs/menu/PRODUCT_CATALOGUE.csv`
- `docs/menu/MODIFIER_REQUIREMENTS.md`
- `docs/menu/COMBO_MEAL_REQUIREMENTS.md`
- `docs/menu/ALLERGEN_VERIFICATION_MATRIX.csv`
- `docs/menu/KITCHEN_STATION_REQUIREMENTS.md`
- `docs/menu/MISSING_INFORMATION.md`
- `docs/menu/MENU_DATA_MODEL.md`
- `docs/tasks/R002_VERIFICATION_REPORT.md`
