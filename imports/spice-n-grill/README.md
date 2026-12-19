# Spice N Grill menu import package

Contains the original two-page PDF and a reviewed, structured candidate JSON prepared from its printed content. The JSON is an interchange format, NOT the live application's import schema or an SQL dump.

Use Antigravity to inspect the current R044 importer, map the candidates to existing domain services, and apply only to a non-operational draft. Adapt to the actual schema; preserve existing records and evidence. Use external candidate keys and source hash for idempotency. Never overwrite existing prices silently.

Mapping decisions: seventeen flat candidate categories (reuse actual hierarchy); kebab Large variants; Shish variants for meat choices; grouped drinks/dips as variants; a separate two-flavour shake candidate with derived total 599p. These are proposed mappings and may be adapted to existing catalogue identities. Combo candidates are included in the product count.

All prices are printed-source values or explicitly derived (combo shake). Missing taco prices remain null. Unspecified modifier charges, requiredness, repeatability, exact combo portions, meal upgrade eligibility and component identities must be reviewed. No real SKU/barcodes, recipes, verified allergens, nutrition, tax approvals or inventory values supplied. Do not infer them. Do not publish or activate.

After importing, verify the real application in Antigravity browser, run duplicate import and missing-price regression tests, update docs/CHATGPT_HANDOVER.md and retain original task numbering.

Counts: {
  "categories": 17,
  "product_candidates": 65,
  "variant_candidates": 49,
  "modifier_group_candidates": 14,
  "modifier_option_candidates": 72,
  "combo_candidates_included_in_product_count": 7,
  "meal_upgrade_candidates": 1,
  "missing_product_prices": 4
}
