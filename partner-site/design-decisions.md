# Partner Site Redesign — Design Decisions Log

1. **Palette Alignment:** Replaced lead page's `#1B3A8C` / `#EB8138` / `#5B3FD0` (off-brand purple) with Kartiora's exact `#133984` Navy, `#F97B27` Orange, `#F5F7F9` Neutral, and `#E3E8EE` hairlines.
2. **Eliminated AI Tells:** Removed all hexagon CSS patterns, glassmorphic containers, floating corner chips, emoji squares, 28px bubbly cards, and centered-everything monotony.
3. **Varied Editorial Section Rhythm (no two consecutive sections share a layout):**
   - Hero: Asymmetric 60/40 split on crisp white/light-navy editorial canvas with left-aligned headline + structured district hierarchy ledger on the right.
   - About Platform (`#about`): Two-column editorial intro + 3-column ruled specification columns (no icon-on-top cards) + compact 2-column capability index.
   - Opportunity (`#opportunity`): Full-bleed deep navy band (`#0A1636`) with left sticky heading column + right vertical numbered list (01–05).
   - Business Structure (`#structure`): Horizontal 4-stage architectural ledger table/rail.
   - District Responsibilities: Asymmetric 2-column numbered index (`01`–`09`) on neutral `#F5F7F9`.
   - Business Associate Opportunity: Split checklist (left) + stacked bold typographic KPI callouts `15` and `180` (right).
   - District Sales Target: Structured horizontal metrics ledger (6 data cells separated by hairlines) + 2-column calculation formula strip.
   - Revenue Sharing (`#revenue`): Bold editorial split `15%` (Navy) vs `25%` (Warm Surface with Navy rule) + highlighted operational principle + clean flow bar.
   - Subscription Plans (`#plans`): 3-column clean comparison table with Essential highlighted via `#F97B27` top rule (no purple!).
   - Ways to Grow & 90-Day Plan: 6-item compact hairline grid + 3-column timeline (`Days 1–30`, `Days 31–45`, `Days 46–90`) + `1,125` milestone callout.
   - Growth Opportunity & Who Can Apply: Alternating 2-column ruled list and compact tag-ledger.
   - 5 Steps & Application Form (`#apply`): Clean 5-step horizontal strip flowing into an asymmetric split form section (left context/contact, right crisp form card).
   - FAQ (`#faq`): Left heading + right accordion list with hairline dividers.
4. **Form Endpoint:** Preserved exact `<form id="f">` field names (`name`, `org`, `mobile`, `wa`, `email`, `district`, `state`, `prof`, `exp`, `intro`) and client confirmation behavior; documented in the report that a server-side lead-capture endpoint should be connected later (per strict rule: do not invent a new backend).
5. **Auth Separation:** Added `Partner Login` (`https://partner.kartiora.com/login`) to the partner header/footer while removing ALL partner mentions from `kartiora.com/login` and seller auth flows.
