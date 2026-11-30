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

## Not covered here (see TASKS.md)

- Page templates (Home / Service / Pricing / Form / Content) and shared components: Phase 3
- Video "tier" pricing (Basic / Medium / Advanced), `pricing_tiers` and the compact "How we quote" matrix on the Video home: tasks 3.6-3.13. IT Services has no pricing page
- Upload page, Contact form; Orders and PayPal payments: Phase 4 (the Quote form itself is Prompt 10)
- Blog, Portfolio, real content, performance, deploy: Phase 5 and 6
