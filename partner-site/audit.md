# Partner Landing Page Audit

**Source:** Lead-provided single-file HTML (`Become a Kartiora Channel Partner`)  
**Target Domain:** `https://partner.kartiora.com/`

## 1. AI Tells Identified
1. **Hexagon pattern + dark navy gradient blocks (`.hex`)** repeated across 5 sections, creating a templated AI look.
2. **Glassmorphic hero container (`.glass`)** with translucent white borders and floating pill chip (`.chip`) overflowing the bottom edge.
3. **Emoji icons inside gradient square tiles (`.tile`)** (`🎨`, `🌐`, `🤝`, `📈`, `👥`, `🏪`, `💰`, `🖥️`, `🏢`, `🧑‍💼`, `🏬`, `💸`, `🗓️`, `📦`, `💬`, `📱`, `🔁`, `🏛️`, `🎪`, `🔄`, `🧱`, `➕`, `🎧`, `🎓`, `📣`, `🔍`, `🚀`, `💼`, `🧭`, `🎯`, `🕸️`, `🏁`).
4. **Uniform 28px rounded cards with identical drop-shadows and identical padding** repeated across nearly every section.
5. **Everything centered** (`h2`, `.lab`, `.lead`, `.badge`, `.cta`), giving a flat, repetitive rhythm with no focal point.
6. **Three-identical-cards rows** with icon-on-top (`.g3`) repeated across sections.
7. **Gradient orange pill buttons & gradient banner strip (`.offer`, `.mile`)** and off-brand purple accent (`#5B3FD0` on Ultimate plan) that is NOT in Kartiora's palette.
8. **Off-brand fonts & colors:** Uses `Inter` + `#1B3A8C` / `#EB8138` instead of Kartiora's real `Outfit` + `DM Sans` and `#133984` / `#F97B27`.
9. **Form has no backend endpoint:** `<form id="f">` only intercepts `submit` in client-side JS and fabricates a local reference number (`KCP-...`) without sending data to a server (flagged in final report; preserved as-is per rules).

## 2. Content & Functional Inventory (Preserved Word-for-Word)
- **Title & Meta:** `Become a Kartiora Channel Partner`, description preserved verbatim.
- **Navigation links:** Opportunity (`#opportunity`), Structure (`#structure`), Revenue (`#revenue`), Plans (`#plans`), FAQ (`#faq`), Apply (`#apply`), plus `Partner Login` (`https://partner.kartiora.com/login`).
- **14 Sections in exact order:** Hero, The platform (`#about`), The opportunity (`#opportunity`), Business structure (`#structure`), Your role (9 responsibilities), Business Associate opportunity (checklist + 15/180), District sales target & breakdown (dashboard + 375/4,500 calc), Transparent revenue-sharing structure (`#revenue`: 15% & 25% + operational principle + flow), Kartiora subscription plans (`#plans`: Explorer ₹999, Essential ₹1,499, Ultimate ₹2,999 + annual offer), Multiple ways to grow + 90-day plan (1,125 milestone), A business growth opportunity (8 points), Who can apply (8 profiles), 5 simple steps, Partner application form (`#apply`, 10 fields: `name`, `org`, `mobile`, `wa`, `email`, `district`, `state`, `prof`, `exp`, `intro`), FAQ (`#faq`, 8 items), Final CTA (`949 754 1474`, `partner@kartiora.com`), Footer (`Medowa Global Ventures Pvt Ltd`, `www.kartiora.com`, WhatsApp link).
