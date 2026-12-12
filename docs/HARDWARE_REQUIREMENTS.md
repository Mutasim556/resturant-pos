# Hardware & Peripheral Requirements

**Task:** R003 | **Rule:** Do not assume browser printing supports silent thermal printing or cash drawer kick.

- **POS & Displays:** Touchscreen terminals/tablets, barcode scanners, customer-facing displays (CFD), KDS screens.
- **Printing & Cash:** 58mm/80mm thermal receipt printers, kitchen printers (fallback), RJ11/12 cash drawers, card payment terminals (provider-certified).
- **Infrastructure:** Local branch server, LAN router/switch, UPS, backup internet (4G/5G failover).
- **Software Bridge:** Local print/drawer agent or ESC/POS bridge required for silent printing, print queues, reprint permissions, and connection monitoring.
