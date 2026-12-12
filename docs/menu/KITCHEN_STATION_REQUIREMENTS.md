# Kitchen Station Requirements — Spice n Grill

**Task:** R002 | **Source:** `docs/references/spice-n-grill-menu-SOTON.pdf`

---

## 1. Proposed Configurable Kitchen Stations

| Station | Typical Items |
| :--- | :--- |
| **Grill** | Grilled Kebabs, Signature Kebabs, Special Shish, Lamb Chops, Grilled Wings (finish), SNG Grill Platter, Mexican Wrap meat |
| **Fryer** | Crispy Fried Chicken, Crispy Hot Wings, Fries, Sweet Potato Fries, Mozzarella Sticks, Chilli Cheese Bites, Goujons, Popcorn Chicken, Nuggets, Onion Rings |
| **Burger** | Beef Burgers, Smash Burgers, Chicken Fillet Burgers, Spicy Bean Burger |
| **Wrap & Taco** | Donner Wraps, Chicken Fillet Wrap, Mexican Wrap, Pulled Beef Naga Wrap, Tacos |
| **Bread** | Plain/Cheese/Chilli/Garlic Naan, Pitta Bread |
| **Drinks** | Cans, Bottles (1.25l), Still Water |
| **Milkshake** | Shakes & Combo Shakes |
| **Dessert** | Chocolate Fudge Cake, Tennessee Toffee Pie, Strawberry Cheesecake |
| **Packing** | Final order assembly, dips, condiments, meal deals, platters |

---

## 2. Multi-Station & Dependency Rules

- **Parallel Tasks:** e.g. `SNG Grill Platter` runs Grill (meats) + Bread (naan) + Fryer (chips) in parallel, converging at **Packing**.
- **Dependent Tasks:** e.g. `Grilled Wings` (fried first at **Fryer**, then coated/grilled with onions at **Grill**); `Make It a Meal` (main at **Burger/Wrap/Grill** + **Fryer/Grill** side + **Drinks** can → **Packing**).

---

## 3. Waiting-Time Engine Inputs Required from Restaurant Staff

Do **not** invent preparation times or capacities. Collect from merchant before enabling ETA:
- Product & variant preparation time (seconds/minutes)
- Batch capacity per station/equipment
- Equipment & staff availability per shift
- Preparation dependencies & packing time
- Peak-hour workload thresholds & scheduled collection lead times
