# Jhosz Rice Mill (ITE243) — Document Revision Prompts & System Sync Guide

> **Purpose:** This document is a complete audit comparing the original 7-page academic proposal (`Multimedia_Doc.pdf` by **Estrella, John Senen H.** & **Madis, Renee Benedikt S.**, Course **ITE243**) against the actual built **Jhosz Rice Mill** PHP/JS/WebGL web platform. Use the section-by-section prompts below—or the **Master One-Shot Prompt** at the end—to revise your Word/Google Doc so every section, table, flowchart, and mockup matches the live system 100%.

---

## 1. Executive Audit: Original PDF vs. Live Built System

Before revising the paper, review every verified discrepancy between the draft PDF and the finished codebase:

| Document Area | What the Original PDF Says | What the Live System Actually Has | Action Taken / Needed |
|---|---|---|---|
| **Mill Name & Spelling** (Pages 1, 3, 4, 6–7) | Spells brand as **`Jhoscz Rice Mill`** on Pages 1 & 4; leaves literal **`[Mill Name]`** placeholder in Section 2.3 General Objective and Pages 6–7 wireframes. | Uses **`Jhosz Rice Mill`** consistently across all pages, headers, footer, checkout receipts, and AI assistant. | **Revise Doc:** Standardize on **`Jhosz Rice Mill`** everywhere and remove all `[Mill Name]` placeholders *(confirm preferred spelling if `Jhoscz` was intentional)*. |
| **Mill Address** (Page 1) | `Balagtas, Bulacan` | **`San Juan, Balagtas, Bulacan`** | **Revise Doc:** Update to `San Juan, Balagtas, Bulacan`. |
| **Unreplaced Draft Brackets** (Page 1) | Leaves raw brackets: `[Jasmine, Premium White, Brown, Red, Black, and Malagkit]` and `[in-person sales, calls, and messages]`. | Real mill catalog + full digital ordering/transactions workflow. | **Revise Doc:** Remove all square brackets and insert the real catalog & sales channels. |
| **Rice Varieties** (Pages 1, 4, 6–7) | Placeholder varieties: *Jasmine, Premium White, Brown, Red, Black, and Malagkit*. | **6 real Jhosz Rice Mill varieties:**<br>1. `Trishia Super Sinandomeng` (Sinangag)<br>2. `Trishia Arroz Pandan` (Arroz Caldo)<br>3. `Trishia Buko Pandan` (Biko)<br>4. `Alliah Jade Well Milled` (Veggie Rice Bowl)<br>5. `Trishia Premium Rice` (Garlic Herb Pilaf)<br>6. `Jasmine Denorado` (Champorado) | **Revise Doc:** Replace all old placeholder varieties across Background, Scope, and Wireframes. |
| **Sack Sizes & Pricing** (Pages 4, 7) | `1, 5, 10, and 25 kg sacks`. | Strictly **`25 kg` standard sacks** and **`50 kg` full cavans (10% bulk discount)** only (enforced in both UI and PHP `config.php` / `api/cart.php`). | **Revise Doc:** Update Scope, Table 2.1, Objectives, and Wireframes to **`25 kg` and `50 kg` sacks (10% bulk cavan discount)**. |
| **Live Stock Status in Catalog** (Pages 1–2) | Promises *"Online catalog with sack sizes, prices, and **stock status**"*. | **Now synced in System:** `shop.php` and `product.php` display live `In Stock`, `Low Stock (< 20)`, and `Out of Stock` pills pulled from `data/store.json` (disabling Add to Cart when `0`). | **Synced** — already matches the PDF! |
| **Customer Login, Checkout, Stock Check & Transactions** (Pages 2, 4, 5) | Flowchart Fig. 1 specifies: `Logged in? -> Log in or register -> Place order -> Stock available? (No -> Show out-of-stock message) -> Confirm order -> Show confirmation & dish clip -> Track order status`. Delimitation #2: **No online payment (Cash on Pickup or Delivery only)**. | **Now synced in System:** Full Customer Sign In / Register / Guest Checkout (`api/auth.php`), Cash on Pickup & Cash on Delivery (COD) checkout modal (`api/checkout.php`), strict live stock check returning out-of-stock shortage alerts (`HTTP 409`), automatic inventory deduction, itemized transaction receipts (`ORD-XXXXX` + `TXN-YYYYMMDD-XX`), Order Reference Lookup (`api/orders.php`), and live 4-stage Order Tracker (`confirmation.php`). | **Synced + Revise Doc:** Mention customer account/guest checkout, `ORD` & `TXN` receipt references, and live status lookup. |
| **Administrator Module** (Pages 2, 3, 4) | Promises **5 Admin features:** *inventory (with low-stock alerts), order management, product management, sales dashboard (with charts), and media library*. | **Now synced in System:** `admin.php` + `api/admin.php` now implement all **5 PHP-persisted tabs**:<br>1. **Sales Dashboard** (KPI cards, low-stock alert banner, Revenue-by-Variety bar chart, Fulfillment Pipeline & 25 kg/50 kg Sack Mix breakdown charts, Recent Transactions)<br>2. **Inventory** (`< 20` low-stock & `0` out-of-stock monitoring + instant `-5/-1/+5/+20` restock synced to Shop/Checkout)<br>3. **Orders & Transactions** (search/filter, `Pending`/`Paid` cash settlement toggle, 4-stage fulfillment dropdown)<br>4. **Products** (live catalog editor for price/kg, paired dish, water ratio, cook time, description, and Miller's Tip)<br>5. **Media Library** (direct slot uploader + production checklist). | **Synced + Revise Doc:** Update Admin descriptions and add Admin Portal screenshots to Section 4.0. |
| **Rice Cooking Guide & 3D Pot** (Pages 2, 3, 6) | Describes an *"animated water tool"* (Wireframe shows a basic 2D pot with `Start Cooking (6s Sim)` & `Reset`). | Upgraded to an interactive **3D WebGL Cutaway Cooking Pot (`pot3d.js`)** with **sculpted real-size 3D instanced rice grains**, etched cup ruler (`2c–10c`), zoom (`−`/`+`/pinch/double-tap), **180 ml Filipino Takal / 240 ml US Cup** unit toggle, Firm/Fluffy/Soft textures, and realistic **water-absorption + rice-plumping simulation** with Web Audio simmering sound. | **Revise Doc:** Highlight the 3D WebGL pot, Takal/US Cup toggle, real-size 3D grains, and absorption physics in Sections 2.1, 2.3, 2.4, and 4.0. |
| **Cook with this Rice & Dish Pairing** (Pages 3, 7) | Describes a *"Cook with this Rice clip"* (Wireframe shows flat SVG dish drawings). | Upgraded to real high-resolution Filipino dish photography + **embedded YouTube recipe tutorials** (real YouTube thumbnails + click-to-play full-audio embeds) on Rice Kitchen, Product Detail, and Order Confirmation, plus a **Raw vs. Cooked Macro Drag Comparison Slider** on Product Detail. | **Revise Doc:** Update Section 2.3, 2.4, Delimitation #5, and Section 4.0. |
| **Ask Butil AI Guide** *(New Built Feature)* | Not mentioned in the original PDF. | Built-in **Ask Butil** floating mascot chatbot (`api/chat.php` + `assets/js/chat.js`) powered by **Google Gemini API + Google Search grounding** (with catalog-aware PHP fallback) answering rice variety, pricing, live stock, water ratio, Filipino/Asian recipe, and YouTube tutorial questions while declining off-topic queries. Integrated with quick bridges on Rice Kitchen and Product pages. | **Revise Doc:** Add Ask Butil to Background, Table 2.1, Specific Objectives, Scope, and Section 4.0 screenshots! |
| **UI/UX, Motion & Mobile Optimization** (Pages 4, 6–7) | Outdated wireframes show flat boxed layout, `Admin` exposed in top customer nav, Shop grain videos on every card, and floating bottom `Sound / Vol / Media Notes` dock. | Redesigned warm organic editorial aesthetic (`#FAF8F5`, `#1F4E3D`, `#C89B3C`, `Lora` + `Plus Jakarta Sans`), clean customer header (Admin moved to subtle Footer link), shared-element **View Transitions** (Shop sack morphs into Product Hero), gliding pill motion system, branded empty states, and **compact swipe-to-dismiss mobile bottom-sheet cart** (`<= 640px`). | **Revise Doc:** Replace all outdated screenshots on Pages 6–7 and document mobile-responsive enhancements. |

---

## 2. Authoritative Live Catalog Reference (Include in Prompts)

Use these exact verified numbers whenever updating tables, examples, or screenshots:

| Rice Variety | Best Paired Dish | Base Rate | 25 kg Standard Sack | 50 kg Full Cavan (10% Off) | Base Water Ratio | Est. Cook Time |
|---|---|---:|---:|---:|---:|---:|
| **Trishia Super Sinandomeng** | Sinangag | ₱58/kg | ₱1,450 | ₱2,610 | `1 : 1.25` | 18 mins |
| **Trishia Arroz Pandan** | Arroz Caldo | ₱62/kg | ₱1,550 | ₱2,790 | `1 : 1.35` | 18 mins |
| **Trishia Buko Pandan** | Biko | ₱64/kg | ₱1,600 | ₱2,880 | `1 : 1.20` | 20 mins |
| **Alliah Jade Well Milled** | Veggie Rice Bowl | ₱54/kg | ₱1,350 | ₱2,430 | `1 : 1.50` | 20 mins |
| **Trishia Premium Rice** | Garlic Herb Pilaf | ₱60/kg | ₱1,500 | ₱2,700 | `1 : 1.30` | 18 mins |
| **Jasmine Denorado** | Champorado | ₱66/kg | ₱1,650 | ₱2,970 | `1 : 1.25` | 18 mins |

---

## 3. Section-by-Section Copy-Paste Revision Prompts

### Prompt 1 — Header, `1.0 Background of the Study` & `1.1 Pain Points` (Page 1)

```text
Revise Section 1.0 (Background of the Study) and Section 1.1 (Pain Points) of our ITE243 academic project document for Jhosz Rice Mill. Keep the clear, concise academic tone and structure of the original document, while applying these exact factual corrections and system updates:

1. Fix brand spelling and remove ALL bracketed draft placeholders:
   - Replace "Jhoscz Rice Mill" with "Jhosz Rice Mill" (located in San Juan, Balagtas, Bulacan).
   - Replace "[Jasmine, Premium White, Brown, Red, Black, and Malagkit]" with the mill's actual six local varieties: Trishia Super Sinandomeng, Trishia Arroz Pandan, Trishia Buko Pandan, Alliah Jade Well Milled, Trishia Premium Rice, and Jasmine Denorado—sold in 25 kg standard sacks and 50 kg full cavans (with a 10% bulk discount).
   - Replace "[in-person sales, calls, and messages]" with natural prose ("walk-in purchases, phone calls, and chat messages") without brackets.
2. Update the closing sentence of Section 1.0 so it accurately summarizes the completed platform:
   - An interactive multimedia web platform that presents the 8-stage Journey of a Grain milling process, guides buyers in choosing and cooking rice through a 3D interactive Rice Kitchen water-ratio simulator and an AI mill assistant ("Ask Butil"), supports online sack ordering with live stock checks and Cash on Pickup / Cash on Delivery (COD) transaction tracking, and equips the mill with an administrator portal for sales analytics, inventory alerts, order/transaction management, product pricing, and media management.
3. Keep the 4 concise bullet points in Section 1.1 (Pain Points), lightly tightening wording so Pain Point #4 aligns with 25 kg and 50 kg sack pricing and live stock availability.
```

---

### Prompt 2 — `2.1 User Needs and Proposed Solutions` Table (Page 2)

```text
Revise Section 2.1 (User Needs and Proposed Solutions) of our ITE243 document for Jhosz Rice Mill. Keep the exact 3-column table format ("Pain point" | "User need" | "Proposed solution") so the defense panel can trace every pain point directly to a built feature, and update the rows to match the finished system:

1. Row 1 (Varieties / dish confusion): Update Proposed Solution to "Rice Kitchen dish-and-grain pairing with embedded YouTube recipe tutorials and Ask Butil AI guide for custom Filipino/Asian dish recommendations."
2. Row 2 (Guessed water ratios): Update Proposed Solution to "Interactive Rice Cooking Guide with a 3D cutaway pot simulator, real-size 3D rice grains, 180 ml Takal / 240 ml US Cup toggle, zoom controls, and realistic water-absorption simulation."
3. Row 3 (No visibility into origin or milling): Update Proposed Solution to "Scroll-driven 8-stage Journey of a Grain theater (Field to Cooked Bowl) with synced video clips, audio, and draggable palay-grain timeline scrubber."
4. Row 4 (Prices, sizes, and stock only known by asking): Update Proposed Solution to "Online Shop & Product Detail catalog showing live 25 kg and 50 kg (10% bulk discount) pricing, Raw vs. Cooked macro grain comparison, and real-time In Stock / Low Stock / Out of Stock status."
5. Row 5 (Orders by call or chat are easy to miss): Update Proposed Solution to "Session-backed sack cart, customer sign-in/registration or guest checkout (Cash on Pickup / Cash on Delivery), automatic stock validation, itemized transaction receipts (ORD/TXN references), and live 4-stage Order Tracker with reference lookup."
6. Row 6 (Stock tracked manually): Update Proposed Solution to "Admin Inventory Monitor with automatic checkout stock deduction, low-stock alert banners (< 20 sacks), and one-click restocking synced immediately with the Shop."
7. Row 7 (No channel to showcase the mill / update catalog): Update Proposed Solution to "Multimedia landing page, clickable product showcase with View Transitions, plus Admin Product Management and Media Library for updating prices, ratios, and site media."
8. Row 8 (Sales summaries take effort): Update Proposed Solution to "Admin Sales Dashboard with live KPI cards (revenue, collected vs. pending COD/pickup, sacks and kg sold), Revenue-by-Variety bar chart, fulfillment pipeline, 25 kg vs. 50 kg sack mix chart, and transaction ledger."

Keep each cell concise (1–2 crisp phrases) so the table stays clean and fits neatly on a single page.
```

---

### Prompt 3 — `2.2 Statement of the Problem` & `2.3 Objectives` (Pages 2–3)

```text
Revise Section 2.2 (Statement of the Problem) and Section 2.3 (Objectives) of our ITE243 document for Jhosz Rice Mill. Preserve the clean academic formatting (General + numbered Specific items) while applying these updates:

1. In Section 2.2 (Statement of the Problem):
   - Keep the General Problem and the 5 Specific Problems crisp and parallel with the Objectives.
   - Refine Specific Problem #4 to explicitly mention viewing live prices, 25 kg / 50 kg sack options, and stock availability, and placing/tracking pickup or COD orders online.
   - Refine Specific Problem #5 to cover monitoring stock, managing orders/transactions and product pricing, and viewing sales summaries efficiently.

2. In Section 2.3 (Objectives):
   - CRITICAL FIX: Replace "[Mill Name]" in the General Objective with "Jhosz Rice Mill" (San Juan, Balagtas, Bulacan).
   - Update the 5 Specific Objectives to accurately reflect the finished system:
     1. To present the 8-stage milling process through a scroll-driven and scrubber-controlled Journey of a Grain theater combining video clips, animation, audio, and stage narration.
     2. To provide an interactive Rice Cooking Guide featuring a 3D WebGL cutaway pot, real-size 3D rice grains, 180 ml Filipino Takal and 240 ml US Cup selection, texture controls, realistic water-absorption physics, and an AI mill assistant ("Ask Butil") for recipe and cooking inquiries.
     3. To feature curated YouTube "Cook with this Rice" recipe tutorials, paired Filipino dishes, and an interactive Raw vs. Cooked macro grain comparison on each product page.
     4. To provide a mobile-responsive online catalog and ordering workflow supporting 25 kg and 50 kg bulk-discounted sacks, live stock availability badges, customer accounts/guest checkout (Cash on Pickup and Cash on Delivery), automatic stock checks, itemized transaction receipts, and live order status tracking.
     5. To provide a five-module Administrator Portal for sales analytics with charts, low-stock inventory monitoring, order and cash-payment transaction management, live product catalog/ratio editing, and multimedia slot management.
```

---

### Prompt 4 — `2.4 Scope and Delimitations` (Pages 3–4)

```text
Revise Section 2.4 (Scope and Delimitations) of our ITE243 document for Jhosz Rice Mill so it aligns 100% with the built application:

Scope (bulleted list):
- Platform: A responsive PHP- and JavaScript-based multimedia web platform for Jhosz Rice Mill (San Juan, Balagtas, Bulacan), optimized for both desktop and mobile browsers (including a compact swipe-to-dismiss mobile bottom-sheet cart).
- Rice Catalog & Sack Packaging: Six actual Jhosz Rice Mill varieties—Trishia Super Sinandomeng, Trishia Arroz Pandan, Trishia Buko Pandan, Alliah Jade Well Milled, Trishia Premium Rice, and Jasmine Denorado—sold strictly in 25 kg standard sacks and 50 kg full cavans (with a 10% bulk discount).
- Customer Features: Multimedia landing page, 8-stage Journey of a Grain theater, Rice Kitchen (3D interactive cooking pot with zoom, 180 ml Takal / 240 ml Cup toggle, texture presets, and dish pairing), clickable Product Detail pages (Sack Photo / Mill Clip switcher, YouTube recipe tutorial, Raw vs. Cooked drag comparison, Mini Water Tool), Ask Butil AI guide (Gemini API with Google Search grounding and off-topic guard), customer Sign In / Register / My Orders, live-stock-validated Cart & Checkout (Cash on Pickup / Cash on Delivery), itemized Transaction Receipt, and live Order Tracker with reference lookup.
- Administrator Features (all 5 modules):
  1. Sales Dashboard (live KPI cards, low-stock alert banner, Revenue-by-Variety bar chart, Fulfillment Pipeline & 25 kg/50 kg Sack Mix breakdown charts, recent transactions ledger);
  2. Inventory Management (real-time sack counts, < 20 low-stock alerts, instant restocking synced to Shop & Checkout);
  3. Orders & Transactions Management (search/status filter, Cash on Pickup / COD payment settlement toggle Pending <-> Paid, and 4-stage fulfillment status updates);
  4. Product Management (live editing of per-kg price, paired dish, water ratio, cook time, description, and Miller's Tip persisted in JSON);
  5. Media Library (direct image/video upload into site media slots and production checklist).
- Multimedia Content: H.264/AAC MP4 Journey clips, WebP posters, real sack and macro grain photography, high-resolution Filipino dish photos, embedded YouTube recipe videos, WebGL 3D rendering, Web Audio sound effects, and interactive CSS/View Transition animations.

Delimitations (keep numbered 1–7, refining wording accurately):
1. Single mill coverage: Covers Jhosz Rice Mill in San Juan, Balagtas, Bulacan and its six listed varieties in 25 kg and 50 kg sacks only (retail 1–10 kg repacks are excluded).
2. No online payment gateway: Online payment processing (cards/e-wallets) is excluded; all transactions are settled in cash on mill pickup or Cash on Delivery (COD), with payment settlement tracked manually by the administrator.
3. No third-party courier/GPS tracking: Courier APIs and live map routing are not included; the order tracker displays four mill-managed fulfillment stages (Order placed, Milled and packed, Out for delivery, Delivered).
4. Prototype data persistence: Developed at the functional prototype level using PHP session storage and file-backed JSON persistence (`data/store.json`) rather than a full production relational database cluster.
5. Supplemental multimedia assets: Real studio sack photos, warehouse visuals, dish photos, and YouTube tutorials are integrated, while certain Journey video clips and the optional Miller Interview slot serve as prototype/AI-generated visuals until on-site mill documentary footage is captured.
6. Estimated cooking ratios: Water-to-rice ratios (180 ml takal and 240 ml cup) and cooking durations are calibrated culinary estimates subject to final validation with the mill.
7. Limited evaluation sample: Usability and multimedia evaluation is limited to a small sample group of target household buyers and mill staff.
```

---

### Prompt 5 — `3.0 Flowchart (Figure 1)` + Updated Mermaid Source (Page 5)

```text
Revise Section 3.0 (Flowchart) of our ITE243 document for Jhosz Rice Mill so Figure 1 accurately matches the finished Customer Ordering & Multimedia Flow, and optionally include Figure 2 for the 5-Module Administrator Flow.

Key updates to reflect in Figure 1 (Customer System Flowchart):
- After "Open landing page", visitors view the Six Signature Varieties gallery and scroll/scrub through the 8-stage "Journey of a Grain" theater, with "Ask Butil AI Guide" available from any page.
- Branch to either "Rice Kitchen" (select variety, dry rice cups, 180 ml Takal / 240 ml Cup, and texture -> view 3D animated pot & water-absorption simulation + dish pairing/YouTube clip) OR "Shop" (view product catalog with live stock badges & 25/50 kg prices -> click sack to open Product Detail with View Transition).
- On Product Page: inspect Sack Photo / Mill Clip, YouTube "Cook with this Rice" tutorial, Mini Water Tool, and Raw vs. Cooked slider -> select 25 kg or 50 kg sack -> check stock & Add to Cart -> open Cart Drawer (floating bottom sheet on mobile) -> Proceed to Checkout.
- "Logged in?" decision:
  - No -> Sign In, Register Account, or Continue as Guest.
  - Yes -> Fill Checkout & Fulfillment Details (Customer Name, Phone, Cash on Pickup or Cash on Delivery + Address).
- "Stock available?" decision (validated live against `data/store.json`):
  - No -> Display Out-of-Stock / Insufficient Stock alert -> Return to Cart / Checkout to adjust quantities.
  - Yes -> Deduct inventory, record Transaction (`ORD-XXXXX` + `TXN-...`), show Order Confirmation Receipt & signature YouTube dish tutorial -> Track live order status (or look up any Order Reference ID) -> End.
```

#### Ready-to-Render Updated Flowchart (Paste into Mermaid Live Editor / Lucidchart / Draw.io for Figure 1)

```mermaid
flowchart TD
    Start(["Start"]) --> Home["Open Jhosz Rice Mill Landing Page"]
    Home --> Gallery["View Six Signature Varieties Gallery"]
    Gallery --> Journey["Scroll / Scrub 8-Stage Journey of a Grain"]
    Journey --> Branch{"Go to Rice Kitchen or Shop?"}

    Branch -->|"Rice Kitchen"| RK1["Select Variety, Cups, Takal/US Cup & Texture"]
    RK1 --> RK2["View 3D Live Pot Simulation, Dish Pairing & Ask Butil"]
    RK2 --> SelectVar["Select a Rice Variety"]

    Branch -->|"Shop"| Shop1["View Shop Catalog (25/50 kg Prices & Live Stock Status)"]
    Shop1 --> SelectVar

    SelectVar --> Product["View Product Page (Photo/Clip, YouTube Recipe, Mini Pot & Raw/Cooked Slider)"]
    Product --> SackSize["Select 25 kg or 50 kg (10% Off) Sack"]
    SackSize --> AddCart["Add to Sack Cart (Live Stock Check)"]
    AddCart --> Checkout["Open Cart & Proceed to Checkout"]

    Checkout --> LoggedIn{"Logged in?"}
    LoggedIn -->|"No"| Auth["Sign In, Register Account, or Continue as Guest"]
    Auth --> Details["Enter Contact & Fulfillment (Cash on Pickup / Cash on Delivery)"]
    LoggedIn -->|"Yes"| Details

    Details --> PlaceOrder["Submit Order Transaction"]
    PlaceOrder --> StockCheck{"Stock available?"}
    StockCheck -->|"No"| OutStock["Show Out-of-Stock / Shortage Alert"]
    OutStock --> Checkout

    StockCheck -->|"Yes"| Confirm["Deduct Inventory & Save Transaction (ORD + TXN Ref)"]
    Confirm --> Receipt["Show Confirmation Receipt, Live Status & YouTube Dish Tutorial"]
    Receipt --> Track["Track Order Status / Reference Lookup"]
    Track --> EndNode(["End"])
```

#### Optional Figure 2 — Administrator Portal Workflow (5 Modules)

```mermaid
flowchart TD
    AdminStart(["Admin Opens Admin Portal"]) --> Dash["Sales Dashboard (KPIs, Low-Stock Alerts & Interactive Charts)"]
    Dash --> Mod{"Select Admin Module"}
    Mod -->|"Inventory"| Inv["Monitor < 20 Low-Stock Alerts & Adjust Sack Stock (Syncs Live to Shop)"]
    Mod -->|"Orders & Transactions"| Ord["Search/Filter Orders, Toggle Cash Paid/Pending & Update Fulfillment Stage"]
    Mod -->|"Products"| Prod["Edit Base Price/kg, Paired Dish, Water Ratio & Cook Time (Syncs Site-Wide)"]
    Mod -->|"Media Library"| Med["Upload Photo/Video to Media Slot & Update Production Checklist"]
    Inv --> Persist["Save Changes to data/store.json"]
    Ord --> Persist
    Prod --> Persist
    Med --> Persist
    Persist --> Dash
```

---

### Prompt 6 — `4.0 Wireframes/Mockups` Text & Screenshot Replacement Guide (Pages 6–7)

```text
Revise Section 4.0 (Wireframes/Mockups — or rename to "4.0 System User Interface & Mockups") of our ITE243 document for Jhosz Rice Mill.

Replace the old caption ("Initial UI/UX Design for the user/customer side of the system.") with concise academic figure captions covering BOTH the Customer Interface (Desktop & Mobile) and the Administrator Portal, reflecting the actual implemented warm-organic design system (off-white #FAF8F5 canvas, deep paddy green #1F4E3D accents, palay gold #C89B3C highlights, Lora serif + Plus Jakarta Sans typography, no "[Mill Name]" placeholders, and no "Admin" button in the customer top bar).

Write crisp 1–2 sentence captions for each figure below so we can drop fresh screenshots directly into the document:
- Figure 2: Landing Page Hero & Six Signature Varieties Gallery (index.php)
- Figure 3: 8-Stage Journey of a Grain Dark Forest Theater with Draggable Palay Timeline (index.php)
- Figure 4: Rice Kitchen — 3D WebGL Cutaway Cooking Pot with Real-Size Grains, Zoom, 180 ml Takal/240 ml Cup Toggle & Dish Pairing (kitchen.php)
- Figure 5: Shop Catalog (25 kg & 50 kg Pricing, Live Stock Status Pills) & Product Detail Page (YouTube Recipe Tutorial, Ask Butil Bridge, Raw vs. Cooked Slider) (shop.php, product.php)
- Figure 6: Customer Checkout Modal (Sign In/Register Gate, Cash on Pickup / COD Form), Order Confirmation Transaction Receipt & Live 4-Stage Tracker (confirmation.php)
- Figure 7: Mobile Responsive Views — Compact Floating Bottom-Sheet Cart & Ask Butil AI Mascot Chat (390×844 viewport)
- Figure 8: Five-Module Administrator Portal — Sales Dashboard with Charts, Inventory Alerts, Orders & Transactions Ledger, Product Catalog Editor, and Media Library (admin.php)
```

#### Checklist of Outdated Wireframe Elements to Delete from Pages 6–7
Make sure NONE of the old prototype screenshots remain:
- ❌ `[Mill Name]` in top-left header
- ❌ `Admin` button inside the customer top navigation bar (it is now cleanly in the Footer)
- ❌ Flat pale-green Journey box & floating bottom `Sound: Off / Vol / Media Notes` dock
- ❌ Old 2D line-art pot with `Start Cooking (6s Sim)` & `Reset`
- ❌ Old placeholder varieties (`Jasmine`, `Premium White`, `Brown`, `Red`, `Black`, `Malagkit`)
- ❌ Old `1 kg / 5 kg / 10 kg / 25 kg` buttons & flat SVG dish bowls
- ❌ Identical grain video strips on every Shop card

---

## 4. Master One-Shot Prompt (Revise the Entire 7-Page Document at Once)

If you want to upload your original `Multimedia_Doc.docx` / `Multimedia_Doc.pdf` and revise every section in a single pass, paste this complete prompt:

```text
You are revising our ITE243 academic project document ("Jhosz Rice Mill" by Estrella, John Senen H. and Madis, Renee Benedikt S.) so that every section, table, flowchart description, and mockup caption matches our finished live web system 100%.

Keep the clean, concise academic structure and heading numbers (1.0 Background of the Study, 1.1 Pain Points, 2.1 User Needs and Proposed Solutions, 2.2 Statement of the Problem, 2.3 Objectives, 2.4 Scope and Delimitations, 3.0 Flowchart, 4.0 System User Interface / Wireframes), and apply ALL of the following verified updates:

1. Brand & Placeholders:
   - Standardize brand name as "Jhosz Rice Mill" (fix "Jhoscz Rice Mill" and replace every "[Mill Name]" placeholder).
   - Specify full mill address: San Juan, Balagtas, Bulacan.
   - Remove all square-bracket draft placeholders (`[Jasmine, Premium White...]`, `[in-person sales, calls, and messages]`).

2. Real Rice Catalog & Packaging (25 kg & 50 kg Only):
   - Replace placeholder varieties and 1/5/10/25 kg weights with Jhosz Rice Mill's actual six varieties sold strictly in 25 kg standard sacks and 50 kg full cavans (10% bulk discount):
     1) Trishia Super Sinandomeng — Sinangag (₱1,450 / ₱2,610; ratio 1:1.25; 18 mins)
     2) Trishia Arroz Pandan — Arroz Caldo (₱1,550 / ₱2,790; ratio 1:1.35; 18 mins)
     3) Trishia Buko Pandan — Biko (₱1,600 / ₱2,880; ratio 1:1.20; 20 mins)
     4) Alliah Jade Well Milled — Veggie Rice Bowl (₱1,350 / ₱2,430; ratio 1:1.50; 20 mins)
     5) Trishia Premium Rice — Garlic Herb Pilaf (₱1,500 / ₱2,700; ratio 1:1.30; 18 mins)
     6) Jasmine Denorado — Champorado (₱1,650 / ₱2,970; ratio 1:1.25; 18 mins)

3. Customer Features Implemented:
   - Landing Page: Full-bleed hero, trust strip, Six Signature Varieties gallery, and scroll-/scrubber-driven 8-stage Journey of a Grain Dark Forest Theater (Field, Harvest, Drying, Pre-cleaning, Hulling, Milling and Polishing, Packaging, Cooked Bowl) with synced MP4 clips and audio.
   - Rice Kitchen: Interactive 3D WebGL cutaway cooking pot with sculpted real-size 3D instanced grains, etched cup ruler, zoom controls, 180 ml Filipino Takal / 240 ml US Cup toggle, Firm/Fluffy/Soft texture controls, realistic water-absorption and rice-plumping simulation, Dish & Grain Pairing cards, and embedded YouTube recipe tutorials.
   - Shop & Product Detail: Clickable sack cards with View Transitions, 25 kg / 50 kg pricing toggles, live stock status pills (In Stock / Low Stock / Out of Stock), Sack Photo / Mill Process Clip switcher, YouTube "Cook with this Rice" tutorial, Mini Water Tool, and Raw vs. Cooked macro drag comparison slider.
   - Ask Butil AI Assistant: Floating mascot chatbot powered by Google Gemini API with Google Search grounding (and live catalog fallback) answering rice variety, pricing, live stock, water ratio, and Filipino/Asian recipe/YouTube questions while declining unrelated off-topic requests.
   - Ordering, Transactions & Tracker: Session sack cart (desktop side drawer + compact swipe-to-dismiss mobile bottom sheet with branded empty state), Customer Sign In / Register / Guest Checkout modal, Cash on Pickup and Cash on Delivery (COD) checkout form (no online payment gateway, per Delimitation #2), strict live stock check with out-of-stock alerts, automatic inventory deduction, itemized transaction receipts (`ORD-XXXXX` + `TXN-YYYYMMDD-XX`), live 4-stage Order Status Tracker, and Order Reference Lookup.

4. Administrator Portal (All 5 Modules Implemented in `admin.php`):
   - Sales Dashboard: Live KPI cards (total revenue, paid vs. pending COD/pickup, transactions, sacks & kg sold, low-stock count), low-stock alert banner, Revenue-by-Variety bar chart, Order Fulfillment Pipeline & 25 kg/50 kg Sack Mix charts, and recent transactions ledger.
   - Inventory Management: Low-stock highlighting (< 20 sacks), Out of Stock detection, and instant stock adjustments synced live to Shop and Checkout.
   - Orders & Transactions: Search/status filter, customer & pickup/delivery details, Cash Paid/Pending settlement toggle, and 4-stage fulfillment status updates.
   - Product Management: Live editing of base price/kg, paired dish, water ratio, cook time, description, and Miller's Tip persisted in `data/store.json`.
   - Media Library: Direct slot image/video upload and multimedia production checklist.

5. Delimitations & Flowchart:
   - Keep all 7 delimitations aligned (single mill & 25/50 kg sacks only, Cash on Pickup/COD with no online payment gateway, status-only tracker without courier GPS, PHP + JSON prototype persistence, real studio/dish/YouTube media with remaining temporary documentary slots noted, estimated ratios to verify with the mill, and small evaluation group).
   - Update Section 3.0 Flowchart text/diagram to match the synced Customer flow (including Auth Gate, Cash on Pickup/COD Checkout, Live Stock Validation, Transaction Confirmation + Dish Tutorial, and Order Tracker) and add a brief Figure 2 caption for the Admin Portal.
   - Update Section 4.0 figure titles and captions to list fresh Desktop, Mobile, Checkout/Tracker, and Admin screenshots (removing all old wireframe references).

Output the complete revised document cleanly formatted with Markdown headings and tables ready to paste directly into Microsoft Word or Google Docs.
```
