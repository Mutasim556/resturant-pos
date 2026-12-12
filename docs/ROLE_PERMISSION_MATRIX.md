# Role & Permission Matrix

**Task:** R003 | **Enforcement:** Server-side policies, deny by default; custom roles supported.

| Capability | Admin / Owner | Branch Mgr | Supervisor | Cashier | Waiter | Kitchen Mgr | Kitchen | Inventory | Accountant | Delivery | Customer |
| :--- | :---: | :---: | :---: | :---: | :---: | :---: | :---: | :---: | :---: | :---: | :---: |
| Create/view orders | — | Yes | Yes | Yes | Yes | Yes | View | View | — | View | Assigned | Own |
| Hold/resume/transfer carts | — | Yes | Yes | Yes | Yes | Yes | — | — | — | — | — | — |
| Price override / manual discount | — | Yes | Yes | Yes | Capped | — | — | — | — | — | — | — |
| Approve excessive discount | — | Yes | Yes | Yes | PIN req | — | — | — | — | — | — | — |
| Cancel order / void item / refund | — | Yes | Yes | Yes | — | — | — | — | — | — | — | — |
| Open cash drawer (no-sale) | — | Yes | Yes | Yes | Shift only | — | — | — | — | — | — | — |
| Manage shifts (open/close/Z) | — | Yes | Yes | Yes | Own | — | — | — | — | View | — | — |
| Manage products & allergens | — | Yes | Yes | — | — | — | — | — | — | — | — | — |
| Manage promotions | — | Yes | Yes | — | — | — | — | — | — | — | — | — |
| Manage inventory & POs | — | Yes | Yes | — | — | — | — | — | Yes | View | — | — |
| View financial reports | — | Yes | Branch | — | — | — | — | — | — | Yes | — | — |
| Export customer data | — | Yes | — | — | — | — | — | — | — | — | — | Own |
| Manage devices & sync conflicts | Yes | Branch | — | — | — | — | — | — | — | — | — | — |
