# Color Experts: Task List

Stack: Laravel 13, Filament 3 (CMS), Tailwind v4, Spatie media library, block-based page builder.
Divisions: Image (`/`), Video (`/video`), IT (`/it`).
Goal: professional, clean office website. Sob page e ekoi design system.

---

## Decisions needed (blocker)

- [ ] `/` brand home (3 division card) hobe naki Image division default thakbe?
- [ ] Payment gateway kon ta? (PayPal / Stripe / SSLCommerz)
- [ ] Quote request notification kon email e jabe?

---

## Design spec (fixed, change kora jabe na)

### Look and feel
White background, boro whitespace, alternate section `#f6f8fa`, dark navy footer. Ekta accent colour per division. Gradient/animation overload nai.

| Item | Spec |
|---|---|
| Heading font | Inter ba Plus Jakarta Sans, weight 600-700, normal line-height |
| Body font | Inter, 16px |
| Page background | `#ffffff`, alternate section `#f6f8fa` |
| Ink | `#0f172a` |
| Accent | Image `#2563EB`, Video `#6D28D9`, IT `#0F766E` (button, link, small highlight only) |
| Hero | 560-640px height, left text + right image, light background, no animation |
| Header | White sticky, 72px, logo left, nav middle, "Get a Quote" right, upore utility bar (phone, email, Upload, Payment) |
| Cards | `border border-line bg-white`, radius 8px, shadow only on hover |
| Buttons | Primary (accent filled), Secondary (outline), 44px height, 1 primary per section |
| Motion | Hover transition 150-200ms only, no scroll animation |
| Footer | Dark navy, 4 column: company, services, resources, contact |

### Layout rules
- Container `max-w-6xl`, section `py-16 md:py-20`.
- Section order: heading, 1 line intro, content. Ekta section e ekta message, ekta CTA.
- Heading scale: H1 40/48, H2 30/36, H3 20.
- Icons: Lucide, ekoi stroke. Emoji bad.
- Images: ekoi aspect ratio (16:9 ba 4:3), ekoi radius. Real before/after, stock photo bad.
- Price table: zebra row, price right-aligned, mobile e horizontal scroll.
- Form: single column, label upore, 44px input, inline error, ekoi success banner.
- Trust elements: client logos, stats (30+ years), BBB/certification badge, testimonials, clear contact info, privacy/terms.

---

## Phase 1: Foundation

- [ ] 1.1 `front/layout.blade.php`: header/footer er hardcoded Image/Video/IT link remove, `Division::where('is_active')` loop
- [ ] 1.2 Header e division `logo` / `sticky_logo` media show kora
- [ ] 1.3 Sticky header (hero chara page e overlap bondho, scroll e solid background)
- [ ] 1.4 Footer full: about, service links, contact, social, newsletter
- [ ] 1.5 Mobile menu te division switcher alada
- [ ] 1.6 SEO: dynamic `<title>`, OG tags, canonical

## Phase 2: Design system lock

- [ ] 2.0a `resources/css/app.css` `@theme` replace: font (Inter), colours, radius, shadow tokens
- [ ] 2.0b `DivisionSeeder` accent colour update (Image blue, Video violet, IT teal)
- [ ] 2.0c `HeroBlock` rewrite: split layout, fixed height, `ce-hero-media-animate` / `ce-rise` animation delete
- [ ] 2.0d Header redesign: utility bar + white sticky nav + CTA
- [ ] 2.0e Footer redesign: dark navy 4 column
- [ ] 2.0f `resources/views/blocks/*` sob block er heading/spacing/button class standard e anano
- [ ] 2.1 Tokens finalize: spacing, radius, card style, button rule
- [ ] 2.2 `<x-page-header>` component (breadcrumb, eyebrow, H1, excerpt)
- [ ] 2.3 `<x-form-card>` component (input, label, error, submit, success)
- [ ] 2.4 `<x-price-table>` component (`PricingCategory` theke item | price table)
- [ ] 2.5 Block gulo theke hardcoded colour/spacing remove kore tokens e anano

## Phase 3: Page templates

Problem: `PageTemplate` enum ache kintu `front/page.blade.php` template use kore na, tai page onujayi design alada hoy.

- [ ] 3.1 `PageTemplate` enum e `Form` ar `Content` case add
- [ ] 3.2 `front/page.blade.php` ke `$page->template` onujayi `front/templates/*` e route kora
- [ ] 3.3 Template wise allowed blocks lock kora (Filament page form e)
- [ ] 3.4 Template blade banano: home, service, pricing, form, content
- [ ] 3.5 `PricingCardsBlock` e table mode add (`<x-price-table>` use kore)

| Template | Page | Fixed layout |
|---|---|---|
| Home | `/`, `/video`, `/it` | Hero, services grid, samples, pricing preview, steps, testimonials, CTA |
| Service | Clipping Path, Video Editing, Web Dev... | Hero-lite, intro + before/after, price table, steps, FAQ, CTA |
| Pricing | Price page | Division tab, each category = price table |
| Form | Quote, Payment, Upload, Contact, FTP Request | Narrow centered card |
| Content | About, Blog, Terms, Career | Prose width |

## Phase 4: Shared pages (Quote, Payment, Upload)

- [ ] 4.1 Quote: migration `quote_requests`, controller, form (division pre-select, service dropdown), admin email notification
- [ ] 4.2 Filament `QuoteRequestResource` (list + status)
- [ ] 4.3 Payment: form (Pay To, Amount, Invoice/Job ID) + gateway integration
- [ ] 4.4 Upload Files: WeTransfer link button + FTP Request form
- [ ] 4.5 Contact form
- [ ] 4.6 Spam protection (honeypot ba captcha) + rate limit sob form e

## Phase 5: Division content

- [ ] 5.1 Brand home `/` decision onujayi implement
- [ ] 5.2 Image division: hero (before/after), services, pricing, FAQ
- [ ] 5.3 Video division: showreel hero, service list, pricing
- [ ] 5.4 IT division: hero, service list, case study cards
- [ ] 5.5 `PageSeeder` e demo blocks seed (ekhon `blocks => []`, blank dekhay)
- [ ] 5.6 Pricing page: division tab + price table per category
- [ ] 5.7 `MenuSeeder`: division-wise menu seed

## Phase 6: Polish and launch

- [ ] 6.1 Mobile check (header, forms, price table scroll)
- [ ] 6.2 Image optimization (media library conversions, lazy load)
- [ ] 6.3 Feature tests: division route, template render, quote form submit
- [ ] 6.4 `vendor/bin/pint` + `php artisan test`
- [ ] 6.5 Deploy (cPanel/Docker), `npm run build`, `php artisan storage:link`, queue/mail config

---

Order: Phase 1, 2, 3, 4, 5, 6.
