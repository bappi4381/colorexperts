# Cursor Prompts: Color Experts front-end redesign

**Kivabe use korben:** Prompt gulo order e, ek ek kore Cursor e paste korun. Protita shesh hole browser e dekhe `design-demo.html` er sathe milan, tarpor porer prompt. Prompt 0 (rules) sob somoy age din.

- Design reference: `design-demo.html` (browser e open korun, eta Image Editing home page)
- Task list ar decisions: `TASKS.md`
- Ei file shudhu **front-end design** er jonno (Phase 1 + 2 + home page). Quote er prompt = Prompt 10 (design shesh hole). Payment / Orders er prompt alada, `TASKS.md` Phase 4 dekhe pore.

Decisions (fixed): `/` = Image Editing home. Nav: **Image Editing**, **Video Production**, **IT Services**. Accent: Image `#2563EB`, Video `#6D28D9`, IT `#0F766E`. **IT Services has no Quote, Payment or Upload**: its primary CTA is "Contact Us".

---

## Prompt 0: Rules and context (sob somoy age paste korun)

```
You are working in a Laravel 13 + Filament 3 project (Tailwind v4, Spatie media library, block-based page builder). Read AGENTS.md / CLAUDE.md and follow it: match existing conventions, keep the current directory structure (no new base folders), do not add or change dependencies without asking, do not create documentation files, run `vendor/bin/pint --dirty --format agent` after changing PHP, and run the narrowest relevant tests.

Goal: a professional, clean office website for Color Experts International with three divisions: Image Editing (url `/`), Video Production (`/video`), IT Services (`/it`).

The visual reference is `design-demo.html` in the repo root. Open it and match its layout, spacing, type scale, colours and motion exactly. It is a static demo; the real implementation must use Blade, Tailwind tokens and the existing blocks/models.

Existing structure to reuse (do not rewrite from scratch):
- Front layout: resources/views/front/layout.blade.php, front/page.blade.php, front/partials/menu*.blade.php
- Blocks: app/Blocks/Types/*, views in resources/views/blocks/*
- Divisions: app/Models/Division.php (name, slug, url_prefix, accent_color, media 'logo' and 'sticky_logo'), database/seeders/DivisionSeeder.php
- Styles: resources/css/app.css (Tailwind v4 @theme tokens)

Design rules that apply everywhere:
- Colours only from tokens: ink #0f172a, ink-soft #475569, line #e2e8f0, paper #f6f8fa, white, and the division accent via CSS variable --ce-accent. No other hex in Blade files.
- One font: Inter (400/500/600/700). Headings 600-700, normal line height. Scale: H1 48/1.1, H2 34/1.2, H3 18-20.
- Container max-w 1200px (px 32). Section spacing py-20 (80px). Alternate white and #f6f8fa sections.
- Cards: 1px border `line`, radius 8px, white. Buttons 44-48px high, radius 6px: one primary (accent filled) per section, secondary is outline.
- Icons: Lucide-style inline SVG, stroke 1.8. No emoji.
- Motion is subtle only (see Prompt 6). Respect prefers-reduced-motion.
Confirm you understood, then wait for the next prompt.
```

---

## Prompt 1: Design tokens, font, shared classes

```
Update the design system in resources/css/app.css and the front layout head, matching design-demo.html.

1. @theme: replace the Syne/Manrope fonts with Inter. Set tokens: --color-ink #0f172a, --color-ink-soft #475569, --color-line #e2e8f0, --color-paper #f6f8fa, --color-surface #ffffff. Remove the loud rose default accent; default --ce-accent should be #2563EB (the division accent is still injected per page by the layout).
2. Load Inter in resources/views/front/layout.blade.php <head> with a Google Fonts <link> (preconnect + display=swap). I could not find any font <link> in the front layout, so Syne/Manrope are probably not loading today: verify and fix.
3. Update body: bg white, text ink, 16px/1.6.
4. Utility classes (in @layer utilities): `.ce-container` (max-w 1200px, px-8), `.ce-section` (py-20), `.ce-section-alt` (bg paper + border-y line), `.ce-eyebrow` (13px, 600, uppercase, tracking 0.14em, accent colour), `.ce-h2`, `.ce-card` (border, radius 8px, white, hover lift: translateY(-4px), shadow 0 14px 28px rgba(15,23,42,.09), 220ms), `.ce-btn-primary` (accent bg, white text, h-12, radius 6px, 600), `.ce-btn-outline` (1px #cbd5e1 border, white bg, ink text), `.ce-btn-on-dark` (white outline on dark backgrounds).
5. Keep existing class names that blocks already use (ce-btn-primary, ce-btn-ghost, ce-btn-ink, ce-eyebrow, ce-container) working, but restyle them to the new tokens. Delete unused old classes only after grepping that nothing uses them (ce-rise, ce-hero-media-animate are replaced in Prompt 4/6).

Do not touch blocks yet. Run `npm run build` and confirm it compiles.
```

---

## Prompt 2: Division names, accents, dynamic navigation data

```
1. DivisionSeeder: set display names Image => "Image Editing", Video => "Video Production", IT => "IT Services". Keep slug and url_prefix unchanged (image: null, video: 'video', it: 'it'). Accent colours: Image #2563EB, Video #6D28D9, IT #0F766E. Make sure the seeder can be re-run (updateOrCreate is already used).
2. Remove every hardcoded Image/Video/IT label or URL from the front layout and the footer. Add a small helper (a view composer or a method on Division, e.g. `Division::navigation()`) that returns active divisions ordered by sort_order, and use it everywhere. Active state is decided by url_prefix. Label is always $division->name.
3. Reuse app/Livewire/DivisionSwitcher.php if it fits; otherwise do not use it.
4. Add a migration to `divisions`: `has_quote` and `has_payment` (boolean, default true), `cta_label` and `cta_url` (nullable strings), add them to the model fillable/casts and to the Division Filament resource form. Seed Image and Video with has_quote/has_payment = true and the default CTA "Get a Quote"; seed IT with has_quote = false, has_payment = false, cta_label "Contact Us", cta_url its contact page. Add helpers such as `$division->primaryCtaLabel()` / `primaryCtaUrl()` so views never hardcode the CTA.

Add a feature test: `/`, `/video` and `/it` return 200 and each page contains all three division names in the navigation, and the correct one is marked active.
```

---

## Prompt 3: Header and footer

```
Rebuild the header and footer in resources/views/front/layout.blade.php (split into partials in resources/views/front/partials/ if it gets long), matching design-demo.html.

Header:
- Top utility bar (dark ink bg, 13px): phone and email on the left; Blog on the right, plus Upload Files and Payment only when the current division has_payment (hide both on IT Services). Read phone/email from SettingsService (add keys to SettingsSeeder / manage-settings if they do not exist). Links point to routes or URLs that will exist later; use `#` placeholders only where a route does not exist yet.
- Main header: white, 1px bottom border, NOT absolute-positioned and NOT overlaid on the hero (remove the `ce-has-hero` / hasHeroFirst overlay logic). Logo on the left from the division `logo` media collection with a text fallback ("Color Experts / International, Inc."). Centre nav: the three divisions (from Prompt 2), then the division's own menu (MenuService tree: Pricing, Portfolio, About...). Right: one primary CTA button using the division CTA helper ("Get a Quote" on Image/Video, "Contact Us" on IT). Active division link uses the accent colour with a 2px underline.
- Sticky on scroll with a subtle shadow. Mobile (<768px): a menu button opening a panel; the three-division switcher is shown first inside the panel.
Footer:
- Dark ink bg, 4 columns: brand + short description; Services (the 3 divisions + Pricing); Company (About, Portfolio, Blog, Career, Contact); Contact (phone, email, address from settings). Bottom bar: copyright, Terms, Privacy Policy.

Keep the skip link and aria-labels. Check at 390px and 1280px.
```

---

## Prompt 4: Hero block (image or video background)

```
Rewrite resources/views/blocks/hero.blade.php (and adjust app/Blocks/Types/HeroBlock.php only if needed) to match the hero in design-demo.html.

- Keep the existing fields: heading, subheading, buttons repeater, background_type (image|video), background_image, background_video, poster_image, overlay, overlay_opacity. The hero background is an image OR a video chosen in the admin. There is NO before/after in the hero.
- Layout: section min-height 480-560px (not 100svh), position relative, background media absolutely fills it (object-cover). Video: autoplay muted loop playsinline with poster. When no media is set, show a neutral dark gradient fallback (not the old accent radial gradients).
- Overlay: left-to-right dark gradient (rgba(15,23,42,.84) -> .36) in addition to the existing overlay toggle/opacity.
- Content: left aligned, max-w 640px, white text. Eyebrow = division name, H1 48px, subheading 18px #e2e8f0, buttons (first = ce-btn-primary, rest = ce-btn-on-dark), optional stats row. If stats are not in the block, add an optional `stats` repeater (value, label) and render it as in the demo (30+ years, 250+ designers, 24/7 support).
- Remove the pan animation (ce-hero-media-animate) and the `ce-rise` classes; use the fade-up from Prompt 6.
- Text must stay readable on any image: contrast at least 4.5:1 over the overlay.
Update/add a small test that a page with a hero block renders the heading and, for background_type video, a <video> element.
```

---

## Prompt 5: Section blocks restyle (services, steps, testimonials, clients, CTA, FAQ, stats)

```
Restyle these block views to the design system and to match design-demo.html: services-grid, steps, testimonials, clients-logos, cta-banner, faq, stats, feature-list, image-text, rich-text, latest-posts.

For every block:
- Wrapper uses `.ce-section` (or `.ce-section-alt` when the block has a background option). If HasSectionSettings already provides a background choice, map it to white / paper / accent; otherwise add a `background` select (white, grey, accent) via the existing concern, without breaking saved data.
- Section header pattern: eyebrow (optional) -> H2 -> one line intro, max-w 640px.
- services-grid: 3-column responsive grid of `.ce-card` links: 44px icon tile (accent at 10% tint, Lucide-style icon or icon_image), title 18px/600, 15px description, optional "From $X per image" in accent. Keep the existing cards repeater fields; add `description` and `price_from` fields if missing.
- steps: 3 columns, numbered circle in accent with icon, title + text.
- testimonials: two-up cards with quote, name, role, company. Keep the carousel behaviour (resources/js/testimonial-carousel.js) but restyle.
- clients-logos: centered row, grayscale logos, label "Trusted by ...".
- cta-banner: full-width accent background band, white text, two buttons (white filled + white outline).
- footer-adjacent spacing: no block adds its own huge margins; spacing comes only from `.ce-section`.
No new colours or fonts outside the tokens. Do not change block data schemas in a way that breaks existing saved pages.
```

---

## Prompt 6: Motion

```
Add the subtle motion used in design-demo.html, in resources/css/app.css (no new JS libraries):

- Hero copy: each direct child fades up (opacity 0 -> 1, translateY 16px -> 0, 700ms, cubic-bezier(.22,1,.36,1)) with 80ms stagger.
- Sections: fade-up on scroll using CSS `animation-timeline: view()` inside `@supports (animation-timeline: view())`, `animation-range: entry 0% entry 30%`. Browsers without support just show the content.
- Cards (`.ce-card`): hover lift as in Prompt 1.
- Nav links: 180ms colour transition.
- Before/after sweep (used by Prompt 7): keyframes that move the divider and the clip of the "after" layer between 22% and 78% over 7s, ease-in-out, infinite, paused on hover/focus.
- `@media (prefers-reduced-motion: reduce)`: disable all of the above (animation: none, transitions off).
Do not add bounce, parallax, pan/zoom or auto-playing carousels.
```

---

## Prompt 7: Before / after samples and pricing preview

```
1. New block `before_after_grid` (app/Blocks/Types/BeforeAfterGridBlock.php + resources/views/blocks/before-after-grid.blade.php), registered in BlockRegistry, following the existing block conventions (look at BeforeAfterBlock for the file upload fields). Fields: section_title, intro_text, items repeater (title, before_image, after_image, link/page, caption). Render a 3-column grid of `.ce-card`: each card shows the before and after image side by side (equal halves, 4:3, object-cover) with BEFORE / AFTER labels and a 2px white divider, and the title + "View service ->" link under it, exactly like the "E-commerce product photo editing" section in design-demo.html. Images must have alt text (title + before/after), loading="lazy". Optional (nice to have): a draggable slider variant using a native <input type="range"> overlay with a small vanilla JS file in resources/js; keep the side-by-side layout as the default.
2. Restyle the existing single BeforeAfterBlock to the same card style.
3. pricing-cards block: keep PricingCardsBlock data and PricingCategory/PricingItem models. For `display: list` render each category as a `.ce-card`: title, "Starts from $X per image" (starts_from_price + unit_label), then the PricingItem rows (label left, price right, 1px dividers), then two buttons according to button_mode (Free Trial = outline, Get a Quote = primary). Use before_image / after_image media of the category as a small before/after strip at the top when present. Extract the markup into a Blade component `<x-price-list :category="$category" />` so the pricing page can reuse it.
(The Video "tier" pricing style is a separate task, see TASKS.md 3.6-3.12.)
Add a test that the block renders items and prices for a seeded category.
```

---

## Prompt 8: Seed the three home pages to match the demo

```
Update database/seeders/PageSeeder.php (and MenuSeeder.php, and a PricingSeeder if needed) so a fresh `php artisan migrate:fresh --seed` gives home pages that look like design-demo.html, instead of `'blocks' => []`.

Image Editing home blocks in order: hero (background image placeholder, heading, 2 buttons, stats), clients_logos, services_grid (Clipping Path, Image Masking, Photo Retouching, Ghost Mannequin, Shadow Creation, Color Correction with "From" prices), before_after_grid (Shoe, Clothing Clipping Path, Cosmetics), pricing_cards (Clipping Path, Photoshop Shadow, Ghost Mannequin Effect, using the real list prices from the reference site), steps (Get a quote / Upload files / Download edited files), testimonials, a short "Need video or IT work too?" two-card section linking to /video and /it, cta_banner.
Video Production and IT Services home (IT: CTA band and hero buttons say "Contact Us", and there are no Quote, Payment, Upload or Free Trial links anywhere on IT pages): same pattern with their own hero, service cards and CTA, using clearly marked placeholder copy (e.g. "[Replace in admin]") where real content is unknown. Do not invent client names, testimonials or statistics: use placeholders.
Menus: per division main menu with Pricing, Portfolio, About; footer menu with About, Blog, Career, Contact.
Images are uploaded by the admin later; seed with no images and make the views render clean placeholders when an image is missing (no broken <img>).
```

---

## Prompt 9: QA pass

```
Review the whole front end against design-demo.html and fix differences:
1. Load `/`, `/video`, `/it` and one inner page at 390px, 768px and 1280px: no horizontal scroll, header/menu usable, cards stack, tables scroll inside their own box.
2. Check each division switches the accent colour everywhere (buttons, links, eyebrows, active nav) and that no raw hex colours remain in resources/views/front and resources/views/blocks (grep).
3. Check heading hierarchy (one H1 per page), alt text on images, focus states on links and buttons, and contrast of white text on hero overlays and on accent buttons for all three accents.
4. Run `vendor/bin/pint --dirty --format agent`, `php artisan test --compact`, and `npm run build`. Fix failures.
Report what differs from the demo and what you changed. Do not add features beyond the demo.
```

---

## Prompt 10: Quote system (Image Editing and Video Production only)

```
Build the Quote system. Quote is available ONLY for divisions with has_quote = true (Image Editing and Video Production). IT Services has no quote: its routes return 404 and the quote block renders nothing there.

Data
- Migration + model `QuoteRequest` (HasMedia, media collection 'attachments'): division_id (FK), name, email, phone nullable, website nullable, service nullable (Image single select), instructions text, status (enum QuoteStatus: New, Quoted, Accepted, InProgress, Delivered, Paid, Rejected; default New), job_id nullable unique, details json nullable (division-specific answers: Image "Return file type", Video "services" array), ip, user_agent, timestamps. Add factory and seeder per project rules.
- config/quote.php keyed by division slug: steps, fields (name, label, type, required, options), max_files (image 10, video 5), max_file_mb 500, allowed extensions (jpg, jpeg, png, tif, tiff, psd, ai, eps, pdf, mp4, mov, zip), notification email from env QUOTE_NOTIFICATION_EMAIL (add to .env.example).

Form (Livewire component `QuoteForm`, prop: Division) using the shared form-card styles from design-demo.html
- Image Editing: ONE step: Upload Your Files*, Full Name*, Phone, Website, Return file type, Services (select), Email*, Your Instructions*, Submit.
- Video Production: a 2-step wizard with a step indicator and Previous / Next. Step 1 = Upload Your Files (Previous disabled). Step 2 (Next disabled, Previous enabled, Submit button): Full Name*, Email*, Phone, Website, "I'm Looking For"* as a two-column checkbox group (at least one required), Your Instructions*, Submit. The "I'm Looking For" options (config-driven in config/quote.php): Video Background removal, Rotoscoping Service, Music Video Editing, Video Masking, Story Boarding, Animation, Audio Enhancement, Noise reduction, Video Color Grading, Others. Store the selected values in details.services (array).
- Each Next validates only its own step. Show inline errors, a success state after submit, and a note under the upload: "If you have raw footage or sample files, send a download link in the Instruction box or use the Upload page."
- Image Editing "Services" select options come from the division's active PricingCategory titles (not hardcoded). Video Production uses the checkbox list above from config.
- Below the form: "By submitting Quote you are automatically agreeing with our Terms and Conditions and Privacy Policy" (links to pages). The "We usually reply within X minutes" line comes from a setting (SettingsService), not hardcoded.
- Honeypot field + rate limit (throttle) on submit.

Chunked upload (decided: option A)
- Files up to 500MB cannot go through Livewire temporary uploads or a single PHP request. Implement chunked/resumable upload: a JS uploader sends 5MB chunks to a throttled endpoint that appends to a temp file under storage/app/quote-uploads/{uuid}; on submit the finished files are attached to the QuoteRequest via media library.
- Validate server-side: extension allowlist, per-file size, max file count, total size. Never trust client MIME.
- This needs a small JS uploader library. Evaluate options (Uppy with XHR chunking, Resumable.js, Dropzone chunking), choose the lightest one, and TELL ME THE PACKAGE NAME AND VERSION BEFORE running npm install (AGENTS.md: no dependency changes without approval).
- Add a scheduled command that deletes orphaned temp uploads older than 24 hours.

Routes and placement
- GET /get-a-quote (Image Editing) and /video/get-a-quote (Video Production): a page with the form and a "Useful instructions" FAQ (existing FAQ block). Return 404 when the division has has_quote = false.
- A block `quote_form` that can be placed on any Image/Video page (e.g. the home page, as in the reference Video home); hidden on IT Services.

Admin and notifications
- Filament `QuoteRequestResource`: table (date, division, name, email, service, status, files count), filters (division, status), view page with attachment downloads and a status change. Respect the existing division scoping (DivisionContext / BelongsToDivision).
- On submit: email the address from QUOTE_NOTIFICATION_EMAIL and send an auto-reply to the client. Queue the mails.

Tests: Image single-step submit creates a record and sends the mail; Video step 1 validation blocks Next, and step 2 requires at least one "I'm Looking For" option; IT /it/get-a-quote returns 404; disallowed extension is rejected; honeypot submit is rejected; chunk assembly produces the full file.
```

---

## Prompt 11: Page templates and shared components

```
Make every page follow one of five fixed templates so pages stop having different designs. Reference: design-demo.html for look; TASKS.md Phase 3 for the table.

1. app/Enums/PageTemplate.php: add `Form` and `Content` cases (keep Home, Service, Pricing, Standard, Contact; map Standard to Content if they overlap, without breaking saved pages).
2. resources/views/front/page.blade.php currently ignores $page->template. Route rendering by template to resources/views/front/templates/{home,service,pricing,form,content}.blade.php, all extending the same layout. Unknown template falls back to content.
3. Blade components (resources/views/components): `<x-page-header>` (breadcrumb, eyebrow = division name, H1, excerpt; same height on every page), `<x-form-card>` (narrow centred card: label above input, 44px inputs, inline errors, accent focus ring, primary submit, success banner slot), `<x-section>` (wrapper with `.ce-section`/alt background and optional header).
4. Template layouts: Home = free block stack; Service = page-header or hero-lite, intro with before/after, price list (x-price-list for the service's pricing category), steps, FAQ, CTA band; Pricing = one section per active PricingCategory using the right display (Prompt 12); Form = page-header + form-card + optional FAQ ("Useful instructions"); Content = prose width (max-w-3xl, typography plugin).
5. Filament Page form: restrict which block types are offered per template (a map in PageTemplate, e.g. allowedBlocks()), so editors cannot build a Service page with arbitrary blocks. Existing saved blocks keep rendering.
6. IT Services pages never show Quote/Payment/Upload/Pricing blocks: hide those block types in the Filament builder for IT pages and skip them when rendering.
Add feature tests: each template renders 200 with its page-header; unknown template falls back; an IT page does not render a quote_form block.
```

---

## Prompt 12: Pricing (list, tiers, matrix)

```
Implement the two pricing styles described in TASKS.md "Pricing: duto display style". Image Editing uses `list` (PricingItem rows); Video Production uses `tiers`. IT Services has NO pricing page or pricing blocks.

Data
- Migration: `pricing_categories` add `display_style` (string, default 'list'), `factors` (json nullable), `factors_note` (string nullable). New table `pricing_tiers`: pricing_category_id (FK cascade), name (Basic / Medium / Advanced), price (string, e.g. "15"), unit (e.g. "/hour"), is_featured (boolean), sort_order. Model, factory, relation `PricingCategory::tiers()`. Add an enum PricingDisplayStyle (List, Tiers).
- Filament PricingCategoryResource: show a `display_style` select; for `list` show the existing items repeater and before/after media; for `tiers` show a tiers repeater (name, price, unit, featured) and a factors repeater with a note field. Hide both unrelated sections.

Display (reuse the card tokens from Prompt 1)
- `<x-price-list>` (already from Prompt 7).
- `<x-price-tiers :category>`: category heading, then three tier cards (name header, big price + unit, the featured tier dark/accent-filled), then "Pricing varies based on the following factors:" with the factors list, then a Get a Quote button. To avoid repeating the same three prices under every category, the pricing page may show the tier cards once per category only when prices differ; otherwise show a compact matrix.
- `<x-price-matrix :categories>`: compact "How we quote" table: rows = categories, columns = Basic / Medium / Advanced, cell = price per hour. Used on the Video home, followed by "View all pricing", an editable bulk-discount note (a field on the block, e.g. "20% Off on Bulk Video Editing Services") and a Get a Quote button.
- Update PricingCardsBlock/PricingTableBlock to pick the component by display_style; add a `matrix` layout option for the Video home.
- Pricing page (template Pricing): Image Editing page lists categories with x-price-list; Video Production page uses x-price-tiers.

Seed (Video, per hour; CONFIRM with me: the reference home matrix and its pricing page disagree for Audio Editing, $10/$15/$20 vs $15/$20/$25; seed the home matrix values and mark Audio as "to confirm")
- Video Editing 15/20/25: factors Duration of the Video, Visual Graphics, Video Transitions, Color Grading, Turn Around Time, Seamless loop, Character Design.
- Audio Editing 10/15/20: Duration of the Audio, Number of Vocals, Audio Mixing, Audio Grading.
- Story Boarding 15/20/25: Type of Script, Number of frames, Characters, Background Details.
- 2D Animation 15/20/25: Length of the Animation, Character Rigging, Details Movements, Number of Characters.
- 3D Animation 15/20/25: Length of the Animation, Character Animation, Rigging, Detailed Movement.
- factors_note: "Pricing varies based on the following factors:". Medium is the featured tier.
Image Editing seed: use the list prices already in design-demo.html (Clipping Path, Photoshop Shadow, Ghost Mannequin Effect); the reference pages show some conflicting values (e.g. Complex Clipping Path), so seed the demo values and flag them to me as "to confirm".
Tests: tiers render in order with the featured one marked; matrix renders one row per category; IT division shows no pricing block.
```

---

## Prompt 13: Payment and orders (PayPal)

```
Build invoice-based payment with PayPal, for Image Editing and Video Production only (divisions with has_payment = true; IT Services returns 404). Follow TASKS.md "Orders and Payments (PayPal)" 4.7-4.18. Do NOT add the PayPal SDK or any new dependency: use Laravel's Http client against the PayPal REST API (Orders v2).

Flow: client gets a Job ID from us, opens the Payment page, enters the Job ID; the AMOUNT AND CURRENCY ARE LOADED FROM THE SERVER and cannot be edited by the customer; they pay with PayPal; we confirm via capture and a verified webhook.

Data
- `orders`: job_id (unique, e.g. CE-2026-00001, generated), quote_request_id nullable, division_id, client_name, client_email, amount (decimal 10,2), currency (default USD), status (enum: Quoted, Accepted, InProgress, Delivered, Paid, Cancelled), timestamps.
- `payments`: order_id, paypal_order_id (unique), paypal_capture_id nullable, amount, currency, status (Pending, Paid, Failed, Refunded), payload json, paid_at. Webhook events table or a unique `paypal_event_id` for idempotency.
- Config/env: PAYPAL_MODE (sandbox|live), PAYPAL_CLIENT_ID, PAYPAL_SECRET, PAYPAL_WEBHOOK_ID. Never log secrets; keep them out of git.

Pages (form template, x-form-card)
- GET /payment: fields Pay To (read-only, from settings: "Color Experts International, Inc"), Job ID. Lookup returns the amount read-only and a PayPal button. Wrong Job ID shows one generic error (no enumeration) and is rate limited.
- Server endpoints: create PayPal order from the order's own amount (ignore any client-sent amount), capture on approval, mark payment Paid and order Paid only after capture status COMPLETED and the captured amount/currency equal the order's.
- Webhook POST /webhooks/paypal (CSRF-exempt): verify the signature with PayPal's verify-webhook-signature API using PAYPAL_WEBHOOK_ID; reject on failure; process each event id once (idempotent); handle PAYMENT.CAPTURE.COMPLETED, DENIED, REFUNDED.
- Success, cancelled and failed pages with clear messages. A paid order cannot be paid twice.
- Emails (queued): receipt to the client; notification to the admin address from env.

Admin (Filament)
- OrderResource: create/edit an order from a QuoteRequest (action "Create quote/invoice": sets job_id and amount, moves the quote to Quoted), status filter, search by Job ID. PaymentResource (read-mostly): status, PayPal ids, payload view. Respect division scoping.

Security checklist to implement and test: server-side amount only, webhook signature verification, idempotency, rate limit on Job ID lookup, no secrets in logs, HTTPS-only redirects in production.
Tests with Http::fake: happy path capture marks Paid; amount mismatch does not mark Paid; invalid webhook signature is rejected with 400; duplicate webhook event is processed once; IT /payment returns 404; second payment attempt on a paid order is blocked.
```

---

## Prompt 14: Upload Files page and Contact form

```
1. Upload Files page (Image Editing and Video Production only, form template): an info box ("Clicking Upload via WeTransfer opens a new window ... It's safe to proceed"), a primary "WeTransfer Upload" button whose URL comes from settings (SettingsService), the "File Upload Information" text (editable in the page content), and three actions: View FTP Tutorial (link to a page), Request for FTP Account (form), Download FTP Software (link from settings). Match the layout of the reference upload page; use x-form-card styles.
2. FTP account request form: name*, email*, company, Job ID optional, message. Stored as a `ContactMessage` (type = ftp_request) and emailed to the admin address from env.
3. Contact form for ALL divisions (it is the primary CTA of IT Services): model `ContactMessage` (division_id, type: contact|ftp_request, name, email, phone, subject, message, status, ip), division pre-selected from the current division, honeypot + throttle, success banner, admin email from env (CONTACT_NOTIFICATION_EMAIL, add to .env.example), Filament ContactMessageResource (division filter, status).
4. IT Services: Contact Us page and header CTA point here; there is no Upload, Quote or Payment link on IT.
Tests: contact submit creates a record and sends mail; honeypot rejected; /it/upload-files returns 404; FTP request stored with type ftp_request.
```

---

## Prompt 15: Blog and Portfolio

```
Use the existing Post / PostCategory models and the latest_posts block.
1. Blog: GET /blog (list, 9 per page, category filter, card = image, date, category, title) and /blog/{slug} (article: title, date, category, featured image, prose content, related posts, CTA band). Division aware: a post belongs to a division (or is shared); the division blog shows its own posts. SEO fields (title, meta description, OG image) from the model if present.
2. Portfolio page: a grid using the before_after_grid block pattern with a filter (Image Editing | Video Production | IT Services) via query string; Video items can show a poster that opens a video embed. Reuse existing models (MediaItem) if they fit, otherwise add a small `PortfolioItem` model with Filament resource (title, division, category, before_image/after_image or video_url, sort_order, is_active).
3. Add Blog and Portfolio to each division menu in MenuSeeder.
Tests: blog list and article render 200; a post from another division does not appear in this division's list; portfolio filter returns only the chosen division's items.
```

---

## Prompt 16: Launch checklist (cPanel or Docker)

```
Prepare the app for production. Do not change infrastructure or dependencies without asking; output what is missing.
1. Verify .env.example documents every key used: APP_*, DB_*, MAIL_*, QUOTE_NOTIFICATION_EMAIL, CONTACT_NOTIFICATION_EMAIL, PAYPAL_MODE/CLIENT_ID/SECRET/WEBHOOK_ID, queue and filesystem settings.
2. Scheduler: list the scheduled commands (e.g. orphan quote upload cleanup, quote attachment retention) and show the cron line; queue: confirm mail and uploads run on a queue worker and give the worker/supervisor command.
3. Run `php artisan optimize`, `php artisan storage:link`, `npm run build`; confirm media conversions work and public disk URLs resolve.
4. Production hardening: APP_DEBUG=false, HTTPS redirect, secure cookies, rate limits on all public forms, Filament admin only for authorised roles, custom 404/500 pages in the site style, robots.txt and sitemap.xml (divisions, pages, posts), canonical and OG tags.
5. PHP limits for chunked quote uploads (upload_max_filesize/post_max_size must exceed the 5MB chunk size; check max_execution_time) and the disk space/retention plan for attachments.
6. PayPal: confirm sandbox tests passed, then list exactly what to switch for live (credentials, webhook URL and ID).
7. Run `vendor/bin/pint --format agent`, `php artisan test --compact`, a Lighthouse pass on `/` (mobile) and report scores.
Return a short go-live checklist with anything still open.
```

---

## Prompt 17: Review fixes (upload, private files, Job ID, refunds)

```
Fix these review findings. Follow the rules in AGENTS.md and add tests for each.
1. Quote chunk upload: routes/web.php throttles both quote upload routes at 20/min, so files over ~100MB fail with 429. Give `init` its own low limit (e.g. 10/min) and the `chunk` route a named limiter high enough for 10 files x 500MB at 5MB chunks (e.g. 600/min per IP). Make resources/js/quote-uploader.js retry a failed chunk up to 3 times with backoff and honour Retry-After on 429.
2. QuoteUploadService/QuoteChunkUploadController: validate total_chunks == ceil(size / chunk_size_mb) using the size from init (store chunk size in meta), reject chunks larger than chunk_size_mb + a small margin, track received bytes and reject when they exceed the declared size, and use a file lock around the meta read-modify-write.
3. Quote attachments must be private: set the 'attachments' collection to a private local disk (add a `private` disk in config/filesystems.php if needed, not under public/), and serve downloads only through an authenticated, division-scoped admin route/Filament action using temporary or streamed responses. Also check that no other collection of QuoteRequest is on the public disk. Add a test that an attachment URL is not publicly reachable. (Verify first with: php artisan tinker --execute 'echo config("media-library.disk_name");')
4. Order::generateJobId: stop using a guessable sequence. Use a prefix + year + random unguessable suffix (e.g. CE-2026-7K3F9Q, from an unambiguous alphabet, unique-checked). Keep existing orders working. In PaymentForm, do not show the client name after lookup (show the amount only, or a masked name like "A*** K***").
5. OrderPaymentService::handleCaptureRefunded: find the capture id from the link with rel 'up' in resource.links (the first link is the refund itself), also fall back to supplementary_data.related_ids.capture_id when present. When a refund is processed also set the Order to a Refunded status (add OrderStatus::Refunded if missing) and update the QuoteRequest status accordingly. Add tests using a realistic PAYMENT.CAPTURE.REFUNDED payload.
Run pint, the narrow tests, then php artisan test --compact.
```

---

## Prompt 18: Navbar cleanup (one menu type, 3 levels, mobile, price badge)

```
Read AGENTS.md first. Clean up the navbar v2 work. Do not add dependencies. Keep it simple.
1. MenuItemType is the single source of truth: page, link, label, mega, group. Add a migration that backfills type from is_mega (label + is_mega=true -> mega, direct child of a mega -> group) and then drops `is_mega`. Remove legacyValue(), the 'nav_type' key and all dual-read code from MenuItem, MenuService, MenuBuilder, MenuSeeder and tests. MenuService returns one `type` string.
2. Menu Builder: replace the guess logic in persistPayload with an explicit type picker (Page, Link, Label, Mega, Group). Validation: mega only at level 1 and needs at least one group/link child; group only under mega.
3. Front: one recursive partial `front/partials/menu-items.blade.php` used by desktop and mobile (the separate `menu.blade.php` goes away). Render mega > group > link (3 levels, nothing dropped). Desktop: open on hover, click and keyboard (Tab, Esc closes), `aria-expanded` on triggers. Mobile: accordion, no hover. Respect prefers-reduced-motion.
4. Active state: compare Page id / path, not the title 'Home' (use is_home). When a child is active, highlight its parent as well.
5. Render the from-price badge ("From $0.49") when `show_from_price_badge` is on. Make the Pricing observers (plan, item, tier, node) also call MenuService::forgetAll(), so the menu cache never shows an old price.
6. Header cleanup: remove the hardcoded "International, Inc." (use the company_name setting), add a `has_upload` flag on Division (migration, default = has_payment) and use it for the Upload Files button, and make price-matrix's "View all pricing" link use Division::pricingPageUrl() instead of guessing url_prefix.'-pricing'.
7. Extract the duplicated tree code of MenuBuilder and PricingBuilder (moveUp, moveDown, indent, outdent, reorderFromSortable, reindexSortOrders, collectDescendantKeys) into a shared trait `App\Filament\Pages\Concerns\HandlesNestedTree`. Behaviour must not change.
Tests: tree with 3 levels, mobile and desktop markup, active parent, price badge shown/hidden, cache cleared after a PricingItem price change, migration backfill. Run pint, the narrow tests, then php artisan test --compact.
```

---

## Prompt 19: Pricing structure and before/after galleries

```
Read AGENTS.md first. Fix the pricing structure. Do not add dependencies.
1. One source of truth: the PricingNode tree (group > plan) per division. PricingCardsBlock and PricingTableBlock must read from PricingService (tree or byIds), not from their own data. Remove every leftover "category" name (`$category` props, `pricing_categories` migration leftovers, comments) after checking nothing uses them.
2. Before/after galleries: today a PricingPlan has only one before/after pair (singleFile collections). Add a `pricing_samples` table (pricing_plan_id nullable, pricing_node_id nullable for group-level samples, caption, sort_order) with Spatie media collections `before` and `after` (singleFile each) on a PricingSample model (factory + observer that clears the pricing cache). Migrate the existing plan before/after media into one sample each. In Filament add a Repeater/relation manager "Before / After samples" on the plan and on the group (reorderable, caption, two image uploads). Keep the old before/after upload working until the migration is done, then remove it.
3. Front: <x-price-list> shows a sample gallery: 0 samples = hidden, 1 = a single before/after, many = a slider/carousel with arrows and dots (subtle, reduced-motion safe, keyboard accessible, lazy images with width/height). A group heading can show its own samples above its plans.
4. Pricing page: move the flattenPlans logic out of the Blade into `PricingService::pageViewModel(Division)`. Render strictly in tree order (group > plan), tier and list plans can be mixed, and tier plans inside a group are no longer lost. The IT message stays.
5. Merge `image_service` and `image_sub_service` into one partial (the sub-service adds breadcrumb + siblings). Show the plan card with its sample gallery beside it, not a narrow max-w-xl box. The "Free Trial" button must link to the Quote page with `?service=<page slug>` (prefill the 'I'm Looking For' field) or be hidden, never `#`.
6. Have one starts-from rollup (PricingService), PricingNode::startsFromRollup() calls it.
Tests: sample gallery 0/1/many, group-level sample, tree order with mixed tier/list plans, cache cleared after a sample change, Free Trial link, migration of existing before/after. Run pint, the narrow tests, then php artisan test --compact.
```

---

## Prompt 20: Navbar redesign and menu page seeder

```
Read AGENTS.md first. Open nav-demo.html in a browser; it is the approved design. Do not add dependencies.
0. There is no division switcher anywhere (the Preview buttons in nav-demo.html exist only for the demo, do not build them). `/` is the main page and uses the Image Editing header and menu. In that menu, clicking `Video Production` goes to `/video` (Video division header with its own menu) and `IT Services` goes to `/it` (IT header with its own menu). Each division header shows only its own menu; the logo always links to `/`. Remove the old DivisionSwitcher/division pills from the header and the mobile drawer; the drawer shows an "Open Video Production home" link inside the Video Production accordion.
A. Header (resources/views/front/partials/site-header.blade.php, utility-bar.blade.php, menu-items.blade.php): match nav-demo.html.
 - Top strip with a gradient from the division accent: left USA phone, UAE phone and email (from Settings: add contact_phone_usa, contact_phone_uae, contact_email if missing); right the secondary links Portfolio, Blog, Glossary, About Us, Contact Us, FAQ (MenuLocation::Topbar, one menu per division, edited in Menu Builder; IT shows only Blog and FAQ).
 - Main row on a dark navy background (token --nav): logo, UPPERCASE bold 13.5px menu, active item with a yellow (#fbbf24) underline, Upload Files in yellow, one pill CTA (Get a Quote, or Contact Us when the division has no quote). The logo must never overlap the menu: logo flex:none, menu `justify-content: safe flex-end`, below 1240px show the hamburger drawer.
 - Mega menu (full width, white, blue column headings, plain links) for 3-level items; a normal dropdown (white, bordered rows) for 2-level items. Hover, click and keyboard (Tab, Esc) all work. Mobile drawer: accordion, fixed bottom CTA.
B. Menus per division (MenuSeeder), every item points to a real page:
 - Image: Home, Image Editing (mega), Video Production (mega, links to the video division pages), IT Services, Price, Payment, Offers (dropdown), Upload Files.
   Image Editing columns: "Remove Background From Images" (Clipping Path Service, Ghost Mannequin Effect, Photoshop Image Masking, Photoshop Shadow Service); "Professional Photo Retouching" (Photo Restoration Service, Photoshop Color Correction, High End Photo Retouching, Image Blending Service); "Photography Post Production" (Product Photo Editing, Fashion Photo Retouching, Wedding Photo Retouching, Real Estate Photo Editing); "Creative Editing Services" (Creative Photo Manipulation, 3D Modeling Services, Desktop Publishing, Video Editing and Post Production Services); "Vector Illustration & Conversion" (Raster to Vector Conversion, Vector Line Drawing & Artwork).
   Video Production columns: "Video Editing Services" (E-Commerce Video Editing, Video Background Removal, Video Object Removal, Rotoscoping, Subtitling, Video Ad Creation, Vlog Editing, Video Masking); "Video Post Production Services" (Video Color Grading, Drone Video Editing, Wedding Video Editing, Music Video Editing, Corporate Video Editing, Explanatory Video); "Audio Editing" (Audio Enhancement, Audio Mixing, Audio Noise Reduction, Dialogue Editing, Artificial Voice Over Editing, Podcast Audio Editing, Voice Over Editing).
   Offers: First Order Free, Comeback Campaign, Get Up to 40% Off, Christmas Photo Editing.
 - Video division menu: Home, Video Editing (dropdown), Post Production (dropdown), Audio Editing (dropdown), Price, Payment, Upload Files.
 - IT: Home, Services (dropdown: Web Development, Mobile Apps, Cloud and Hosting, IT Support), Portfolio, About Us, Contact Us. No Upload, Quote, Price or Payment.
 - Topbar menu (MenuLocation::Topbar, do not add a new "utility" location): Portfolio, Blog, Glossary, About Us, Contact Us, FAQ.
C. Page seeder: create a `MenuPagesSeeder` (called from DatabaseSeeder before MenuSeeder). It uses updateOrCreate by slug and must create every page used above (about 70): the services (template image_service / image_sub_service with the right parent_id, so breadcrumb and siblings work), video services, audio services, the 4 offers pages, Price (division pricing page), Payment, Upload Files, Get a Quote, Portfolio, Blog, Glossary, About Us, Contact Us, FAQ, and the IT pages. Each page: status published, division_id, unique slug (reuse the existing slugs: clipping-path-service, photoshop-masking-services, ghost-mannequin-effects-photoshop, photoshop-shadow-creation, photo-retouching-service, photoshop-color-correction, video-editing, audio-editing, ...), excerpt, SEO title, and placeholder blocks (hero + intro + steps + faq + cta_banner) marked "[Replace in admin]" so nothing is blank. Add a PricingPlan stub for pages that need a price list. MenuSeeder looks pages up by slug and fails the seed loudly (exception with the missing slug) when a page does not exist, so no dead links.
D. Admin must control everything without code: Menu Builder lists the location "Top strip" (Topbar) next to Main/Footer; Division form has has_upload, has_quote, has_payment, cta_label, cta_url and the logo; Settings has the USA/UAE phones and email used by the strip; the Menu Builder "Add pages" multi-select adds many pages at once and shows a clear warning for unpublished pages. Changing any of these in admin clears the menu cache and shows on the front immediately.
Tests: seeding twice makes no duplicates, every active menu item resolves to a published page or a valid route, mega menu renders 5 and 3 columns, IT has no Upload/Quote link, the logo and the first menu item do not share a flex overflow (assert the classes). Run pint, the narrow tests, then php artisan test --compact.
```

---

## Prompt 21: Fix review gaps after Prompts 17-20

```
Read AGENTS.md first. Run php artisan test --compact before and after. Fix these gaps from the review, with tests:
1. MenuSeeder::run() must call PageSeeder, PricingSeeder and MenuPagesSeeder itself (all idempotent) so tests that seed [DivisionSeeder, MenuSeeder] work. Keep the exception for a missing slug. Update RedirectTest and ServicesGridStartsFromTest so they use updateOrCreate or other slugs instead of the seeded 'clipping-path-service' etc., and make the "hides the price when no plan is linked" test use a page that really has no plan.
2. FrontQaTest forbids hex colors in front/block blades. Move #fbbf24, #0b2a4a, #1565c0 and any other hex from site-header, menu-items, utility-bar and layout into CSS tokens (--ce-gold, --ce-nav, --ce-link) and use utility classes. Test must pass without loosening it.
3. Menu Builder: allow a top-level Group as a normal dropdown (used by the Video menu, Offers and IT Services), allow Mega and Group to have an optional link (url or page) so `Video Production` keeps going to /video after an admin saves, and stop persistPayload wiping that url. Group under Mega stays valid. Update validateTree and the edit form; test: seed, load the Menu Builder, save without changes, and the seeded tree must be identical (including the Video Production link).
4. Topbar and footer items for Blog, Portfolio and Contact must be Link items with route() URLs (front.blog / front.division.blog, front.portfolio / front.division.portfolio, front.contact / front.division.contact), not Page items. Delete the placeholder pages that nothing links to or that shadow routes: blog, portfolio, contact (keep a Contact page only if the Contact template is still used), payment, upload-files, video-payment, video-upload-files, video-blog, video-portfolio, it-blog, it-portfolio, it-upload-files, it-payment. Add a migration or seeder step that removes them if they exist and has no menu items. IT main menu Portfolio and Contact Us use the route URLs too.
5. MenuPagesSeeder: do not create stub price plans with "From $0.49 per image". Create no plan for video, audio and IT pages; for image pages create none either, or a plan with no items and is_active=false. The mega menu "From $..." badge shows only when a real plan with a price exists. Keep the Offers pages as normal content pages.
6. Video and IT service pages: stop using PageTemplate::Service (legacy). Add video_service (and it_service if needed) or reuse the image_service partial so they get a breadcrumb, sibling links, plan/sample section and CTA like the image pages. Group headings in the Image Editing mega menu (Remove Background From Images, Professional Photo Retouching, ...) must link to their hub pages created by MenuPagesSeeder (use the optional link from step 3).
7. Placeholder content: pages whose text contains "[Replace in admin]" get meta robots noindex and are left out of sitemap.xml. Add `php artisan content:placeholders` that lists them per division (slug, title, edit URL) and exits with code 1 when any exist (so the launch checklist can use it).
8. Remove the leftover DivisionSwitcher Livewire component and its CSS and the division pills in the footer if nothing uses them; collapse the identical if/else CTA branch in site-header.blade.php.
9. Menu Builder UI cleanup (resources/views/filament/pages/menu-builder*, MenuBuilder.php): (a) "Add items" gets two more tabs/buttons: Mega and Group (name + optional link), next to Pages, Custom link and Label; (b) the pages list defaults to the selected division only, with a "Show all divisions" toggle; (c) show one type badge per row (Page, Link, Label, Mega, Group), remove the duplicate text label; (d) each row keeps the drag handle, Active toggle, Edit and Delete visible, and moves Up, Down, Indent and Outdent into a "..." row menu; (e) groups and mega items can be collapsed/expanded (default expanded, state kept while editing); (f) hide the global "All divisions" scope chip on this page, the Division select is the only scope here. No behaviour change to save/validate.
10. Header must match nav-demo.html exactly: Upload Files appears ONLY as the yellow menu item (has_upload controls whether that item is shown), no separate outlined Upload button anywhere in the header or drawer; exactly one CTA, a white pill (hover yellow) labelled in UPPERCASE; the logo mark is an outlined box with white text, not a yellow filled box; the active underline (3px yellow) sits at the bottom edge inside the dark bar, with no gap or overflow below it. Remove the unused .ce-btn-nav-upload and .ce-btn-nav-quote CSS. Add a test that the header HTML contains the text "Upload Files" once on desktop.
Run pint, the narrow tests, then php artisan test --compact: everything must be green.
```

---

## Prompt 22: Service price cards block (home + Price page)

```
Read AGENTS.md first. Goal: the home page shows service cards like the reference site (colorexpertsbd.com home carousel): a coloured title bar, a before/after drag slider image, "Starts From $0.49 per image", the price rows, and two buttons (Free Trial, Get a Quote). The admin only SELECTS which services to show; all card data comes from each service page. Do not add dependencies.
Business: every service (Clipping Path, Photoshop Shadow, Ghost Mannequin Effect, ...) is a Page. The price rows and before/after samples are entered on that service page, not on the home page and not twice.
1. Block `service_price_cards` (App\Blocks\Types\ServicePriceCardsBlock + resources/views/blocks/service-price-cards.blade.php, register like the other blocks): fields eyebrow, section_title, intro_text, `pages` (multi-select, searchable, reorderable; options = published pages of the current division with template image_service, image_sub_service or video_service), layout (carousel | grid), max_rows (default 4, "View all prices" link to the service page when more), show_samples (bool). Selected pages render in the chosen order. Eager-load plan, items, tiers and samples for all selected pages in one query set (no N+1) and cache per block with the existing pricing cache keys; clear it when a plan, item, tier, sample or page changes.
2. Component `<x-service-price-card :page="$page">` (resources/views/components) used by the block, by the Price page and by any "related services" list. Design: white card with border, title bar in the card accent colour (tokens --ce-card-1, --ce-card-2, --ce-card-3 cycling, defined in CSS, no hex in Blade), before/after image area (4:3, drag handle + keyboard arrows + aria-label, "Before"/"After" corner labels, lazy image with width/height, reuse the existing pricing-sample-gallery slider; when a service has several samples show the first one here and the full gallery on the service page), "Starts From" small label + big price + unit label (per image / per hour), up to max_rows price rows (label left, price right), then two buttons: Free Trial and Get a Quote, both to the Quote page with ?service=<page slug> (prefill "I'm Looking For"). Whole title bar links to the service page. Missing sample: hide the image area. Missing price/plan: hide the price block and rows and show only Get a Quote. Tier plans (Video): show Basic / Medium / Advanced rows with the per-hour price instead of list rows.
3. Carousel: native scroll-snap (no library), 3 cards per view on desktop, 2 on tablet, 1 on phone, dots and arrow buttons, keyboard accessible, subtle motion only and respect prefers-reduced-motion.
4. Service page admin (PageResource): for pages with a service template add a "Pricing" section (or relation manager) that edits the page's PricingPlan directly: unit label, price rows repeater (label, price, sort), before/after samples repeater (reuse PricingSample), and an optional card accent override. Saving updates cards everywhere. Creating a service page can create its empty plan automatically. The Pricing Builder stays for ordering groups only.
5. Price page (the pricing template): render every service of the division with <x-service-price-card> in group order (same card as the home), instead of the plain white price cards.
6. Seed 6 demo services with the reference prices (Clipping Path $0.49/$0.99/$6.90/$7.99; Photoshop Shadow $0.25/$0.99/$0.49/$0.49; Ghost Mannequin $1.49/$1.49/$1.75/$2.49; Image Masking, Photo Retouching, Color Correction with sensible rows) and one placeholder before/after sample each, and a home-page block that selects them. Mark the demo prices in a code comment as "confirm with client".
Tests: block renders selected pages in order, data comes from the page plan, no query count growth with 6 pages, missing sample/plan states, tier plan rows, Price page uses the same card, changing a price on the service page updates the home card after cache clear, Free Trial link has ?service=. Run pint, the narrow tests, then php artisan test --compact.
```

---

## Prompt 23: Image home redesign (colourful, dynamic services slider, animation)

```
Read AGENTS.md first. Prompt 22 must already be in the code (service_price_cards block and <x-service-price-card>); if it is not, stop and tell me. Do not add dependencies. Do not commit or push. Run pint, then php artisan test --compact, and fix failures.

Goal: redesign the Image Editing home page (`/`) so it is colourful and lively but still clean and professional, and the services come from the service pages (dynamic) in a slider.

1. Home section order (all blocks editable in admin, seeded for the image division): hero (dark, image or video background, headline, Get a Quote + Get a Free Trial) -> clients logos -> services slider (block service_price_cards, carousel, pages selected in admin, section title "Our Image Editing Services") -> why choose us (stats + feature list) -> before/after grid -> how it works (steps) -> testimonials -> quote CTA banner. The services slider is the main section: no hard-coded service names or prices anywhere on the page, everything comes from the selected service pages.
2. Colourful cards: the service card title bars cycle through 5 accents (green, blue, yellow, purple, orange) defined as CSS tokens (--ce-card-1 ... --ce-card-5, with matching soft tints for hover backgrounds). No hex colours in Blade. Other cards on the page (features, steps, stats) get a small coloured icon tile using the same tokens, not a plain grey box. Keep text contrast AA (dark text on yellow, white on others).
3. Buttons: primary buttons use a blue to teal gradient (token based), with a hover lift (translateY -2px), soft coloured shadow, and a one-time light shine sweep on hover. Secondary buttons: outline that fills on hover. Focus ring visible. The main hero CTA has a very slow gentle pulse ring (stops on hover and when prefers-reduced-motion is set).
4. Card animation: cards lift 4px with a stronger shadow on hover; the before/after handle and the "Starts From" price animate subtly (price counts or fades in once when the card first enters the viewport). Sections fade up when scrolled into view (IntersectionObserver, once, 400ms, 12px). Slider: auto-advance every 6s, pauses on hover/focus/touch, arrows + dots, swipe on phones, loops. Everything respects prefers-reduced-motion (no auto-advance, no pulse, no counting).
5. Hero: add subtle floating accent shapes or a gradient mesh behind the headline (CSS only, no image), max one moving element.
6. Mobile: slider shows 1 card with a peek of the next, sticky Get a Quote is already in the drawer; check 375px has no horizontal scroll.
7. Seed the new section order and settings for the image home in PageSeeder (keep the existing slugs); do not touch video and IT homes except for shared CSS tokens.
Tests: home renders the sections in order, the slider contains exactly the selected pages and their prices from the plan, no hard-coded price text in the block view, reduced-motion CSS class present, no hex colours in Blade (FrontQaTest stays green). Reply with a short report: changes per step, test count, anything you could not do.
```

---

## Build order

0. Prompt 0 (always first), then 1 to 9 (design system, header/footer, hero, blocks, motion, samples, seed, QA).
1. Prompt 11 (templates), then 12 (pricing), then 10 (Quote), 14 (Upload and Contact), 13 (Payment).
2. Prompt 18 (navbar cleanup), then 20 (navbar redesign + menu page seeder, uses nav-demo.html), then 19 (pricing structure and before/after galleries). Do these before 15, because Blog/Portfolio and the real content depend on them.
3. Prompt 21 is done. Next: 22 (service price cards: home block + Price page), then 23 (Image home redesign: colourful, slider, animation), then 15 (Blog and Portfolio), then 16 (launch).
Between prompts: open the page in a browser, compare with `design-demo.html`, then continue. Real content (images, prices, testimonials, client logos) is added from the Filament admin.
