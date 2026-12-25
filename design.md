# Design System: CatchME (Saku Finanz Edition)

> **Visual World:** High-End Financial Terminal with Soft 3D Tactile Depth & Refined Typographic Hierarchy (Inspired by `refrensi.jpg`).

## 1. Core Principles
- **No Generic AI Look:** Avoid standard Bootstrap rounded pills with flat soft grey shadows. Instead, use crisp hairline borders (`1px solid #d1cbbd`), tactile soft 3D elevation (`box-shadow: 0 4px 12px rgba(28,25,23,0.06), 0 1px 3px rgba(28,25,23,0.04)`), and physical button press states (`transform: translateY(1px)`).
- **Professional yet Lively:** Clean modern grotesque sans-serif (`Plus Jakarta Sans` or `Inter`) for clean legibility, paired with monospace figures (`JetBrains Mono`) for financial figures and entry codes.
- **Color Palette:**
  - Background: Warm parchment / off-white (`#f7f5f0`)
  - Surface/Cards: Crisp white (`#ffffff`) with subtle inset highlights and hairline borders (`#e6e2d6`)
  - Primary Text: Deep charcoal (`#1c1917`)
  - Muted Text: Warm stone (`#78716c`)
  - Inflows / Positive: Rich Emerald (`#10b981` / `#059669`)
  - Outflows / Negative: Warm Terracotta / Coral (`#ef4444` / `#dc2626`)
  - Accent / Vault: Deep Cobalt & Slate (`#3b82f6` / `#1e293b`)

## 2. Typography
- **Headings & UI:** `Plus Jakarta Sans`, -apple-system, sans-serif; font-weight: 600/700; tracking: tight.
- **Numbers & Metadata:** `JetBrains Mono`, monospace; tracking: normal.

## 3. Layout & Components
- **Top Bar:** Sleek terminal header with live status indicator (`SYSTEM / ACTIVE`), quick actions, and user profile badge.
- **Stats Cards (01 / 01.1 / 01.2):** Structured numerical grids with crisp hairline column dividers, subtle soft 3D lift on hover.
- **Tables (Ledger style):** Clean tabular rows with monospace transaction codes (`IN-092`, `EX-411`), pill badges, and smooth action triggers.
- **Soft 3D Motion:** Gentle CSS transitions (`transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1)`) for card elevation and button tactile feedback.
