# Color Experts: Task List

Stack: Laravel 13, Filament 3 (CMS), Tailwind v4, Spatie media library, block-based page builder.
Divisions: Image (`/`), Video (`/video`), IT (`/it`).
Goal: professional, clean office website. Sob page e ekoi design system.
Design reference: `design-demo.html` (browser e open kore dekhun). Build prompts: `CURSOR_PROMPTS.md` (ek ek kore Cursor e din).

---

## Decisions needed (blocker)

- [x] `/` = **Image division default** (decided). Top nav e 3ta division: **Image Editing**, **Video Production**, **IT Services**
- [x] **IT Services te Quote ar Payment thakbe na** (decided). Quote, Payment, Upload sudhu Image + Video te. IT er primary CTA = **Contact Us**
- [x] **IT te Pricing page nai** (decided). IT menu/footer e Pricing link, price block kichu thakbe na
- [x] Quote file upload = **A: chunked/resumable upload** (decided, 500MB/file; Image 10 files, Video 5 files). Notun JS library lagbe, install korar age library er naam bole approval nite hobe
- [x] Payment gateway: **PayPal** (decided)
- [x] Payment amount: **Job ID theke server-side fixed amount**, customer change korte parbe na (decided, safe option)
- [x] Quote/order notification email: **`.env` theke set hobe** (decided). Code e hardcode kora jabe na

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
| Hero | Min 480-560px, full-width **background image or video** (admin theke select) + dark overlay, left-aligned white text. Hero te before/after nai |
| Header | White sticky, 72px, logo left, nav middle, primary CTA right ("Get a Quote" Image/Video, **"Contact Us" IT**), upore utility bar (phone, email, Upload, Payment; **IT te Upload/Payment nai**) |
| Cards | `border border-line bg-white`, radius 8px, shadow only on hover |
| Buttons | Primary (accent filled), Secondary (outline), 44px height, 1 primary per section |
| Motion | Subtle only: hero text fade-up, card hover lift, section fade-up on scroll, before/after sweep. Bounce/parallax/pan nai. `prefers-reduced-motion` e sob off |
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

- [ ] 1.0a Division flags: migration e `divisions` table e `has_quote`, `has_payment` (boolean; Image/Video true, IT false) + `cta_label`, `cta_url` (nullable; IT = Contact Us). Header CTA, utility bar (Upload/Payment), footer, hero/CTA band button sob ei flag diye. Flag off division e quote/payment route 404 (e.g. `/it/get-a-quote`)
- [ ] 1.0 Division display name: `DivisionSeeder` e `name` update: Image => **Image Editing**, Video => **Video Production**, IT => **IT Services** (slug/url_prefix same thakbe: `/`, `/video`, `/it`). Nav, footer, switcher sob jaygay `$division->name` use hobe
- [ ] 1.1 `front/layout.blade.php`: header/footer er hardcoded Image/Video/IT link remove, `Division::where('is_active')` loop (label = `$division->name`, active state `url_prefix` diye)
- [ ] 1.2 Header e division `logo` / `sticky_logo` media show kora
- [ ] 1.3 Sticky header (hero chara page e overlap bondho, scroll e solid background)
- [ ] 1.4 Footer full: about, service links, contact, social, newsletter
- [ ] 1.5 Mobile menu te division switcher alada
- [ ] 1.6 SEO: dynamic `<title>`, OG tags, canonical

## Phase 2: Design system lock

- [ ] 2.0a `resources/css/app.css` `@theme` replace: font (Inter), colours, radius, shadow tokens
- [ ] 2.0b `DivisionSeeder` accent colour update (Image blue, Video violet, IT teal)
- [ ] 2.0c `HeroBlock` rewrite: full-width image/video background (existing `background_type` fields) + overlay, min 480-560px (100svh na), left text, subtle fade-up. `ce-hero-media-animate` (pan) delete
- [ ] 2.0g Samples block: notun `before_after_grid` block (repeater: title, before_image, after_image, link). Existing `BeforeAfterBlock` shudhu 1 pair
- [ ] 2.0h Inter font load (front layout e kono font `<link>` nai, Syne/Manrope load hocche na)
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

### Pricing: duto display style (Image vs Video)

Reference site e pricing duto alada rokom:

| | Image | Video |
|---|---|---|
| Layout | Category card: before/after + price list | Category heading + 3 tier card (Basic / Medium / Advanced) |
| Price | Item wise (Basic Paths $0.49, Simple $0.99...) | Tier wise ($15 / $20 / $25 per hour) |
| Details | Item list | "Pricing varies based on the following factors" + factor list |
| CTA | Free Trial, Get a Quote, View Details | Get a Quote |

Ekhonkar repo: `PricingCategory` (ekta `starts_from_price`) + `PricingItem` (label + price). Image style hoy, **Video style hoy na** (tier concept nai, factors nai).

Fix: ekta `PricingCategory`, duto `display_style`:
- `list`: Image style (`PricingItem` label + price, media shoho)
- `tiers`: Video style (`pricing_tiers` + `factors` + `factors_note`)

Duto Blade component, kintu ekoi design token: `<x-price-list>` ar `<x-price-tiers>`.
Video te ekoi tier ($15/$20/$25) ekbar upore dekhano, category wise shudhu factors ar quote button (reference er moto repeat na kora).

- [ ] 3.6 Migration: `pricing_categories` e `display_style` (`list` / `tiers`), `factors` (json), `factors_note`
- [ ] 3.7 Migration + model: `pricing_tiers` (pricing_category_id, name, price, unit, is_featured, sort_order)
- [ ] 3.8 `PricingCategoryResource` (Filament): display_style onujayi items ba tiers repeater show kora
- [ ] 3.9 `<x-price-list>` ar `<x-price-tiers>` component
- [ ] 3.10 `PricingCardsBlock` / `PricingTableBlock` e duto style render
- [ ] 3.11 Seeder: Video (Video Editing, Audio Editing, Storyboarding, 2D, 3D) ar Image pricing data
- [x] 3.12 IT te pricing page nai (decided)
- [ ] 3.13 Video home e compact **"How we quote" matrix** (`<x-price-matrix>`): row = service (Video Editing, Audio Editing, Story Boarding, 2D, 3D), column = Basic / Medium / Advanced ($15/h, $20/h, $25/h), tarpor "View all pricing" link, editable bulk-discount note (jemon "20% Off on Bulk Video Editing Services"), Get a Quote button. Data `pricing_tiers` theke, pricing page e tier card, home e matrix (ekoi data, duto display)

## Phase 4: Shared pages (Quote, Payment, Upload)

- [ ] 4.1 Quote (**Image + Video only, IT te nai**): migration `quote_requests`, controller, form (division pre-select, service dropdown), admin email notification (recipient `.env` / `config` theke, e.g. `QUOTE_NOTIFICATION_EMAIL`, optional division wise alada email; `.env.example` e key add kora)
- [ ] 4.2 Filament `QuoteRequestResource` (list + status)
- [ ] 4.2a Quote form **block** (`quote_form`): `/get-a-quote` page chara Image/Video er jekono page e (home, service page) embed kora jay, jemon reference er Video home. IT te dekhabe na
- [ ] 4.2b Form variant: Image = 1 step (Upload, Full Name*, Phone, Website, Return file type, Services, Email*, Instructions*, Submit). Video = 2-step wizard: **Step 1 = Upload**, **Step 2 = Full Name*, Email*, Phone, Website, "I'm Looking For"* (checkbox: Video Background removal, Rotoscoping, Music Video Editing, Video Masking, Story Boarding, Animation, Audio Enhancement, Noise reduction, Video Color Grading, Others), Instructions*, Submit** (confirmed from reference)
- [ ] 4.2c Chunked upload (option A): chunk endpoint + temp storage + cleanup command, extension allowlist, rate limit, library approval
- [ ] 4.2d Disk/retention: 10 x 500MB = 5GB per request hote pare. Hosting disk quota check, closed quote er attachment N din pore auto-delete
- [ ] 4.2e "We usually reply within X minutes" text admin settings theke edit (reference e Image page e 30 min, Video e 10 min, mismatch; real SLA onujayi)
- [ ] 4.3 Payment page (**Image + Video only, IT te nai**): form (Pay To fixed, Job ID, Amount **read-only, Job ID dile server theke auto-fill**) + PayPal button
- [ ] 4.4 Upload Files (**Image + Video only, IT te nai**): WeTransfer link button + FTP Request form
- [ ] 4.5 Contact form (**IT Services er primary CTA**, division pre-select; Image/Video o use korbe)
- [ ] 4.6 Spam protection (honeypot ba captcha) + rate limit sob form e

### Orders and Payments (PayPal)

Flow: Quote request, admin quote/invoice dey + Job ID, client file upload, kaj, client Payment page e Job ID dey, amount auto-fill, PayPal pay, webhook confirm, receipt, admin notification.

- [ ] 4.7 `orders` (ba `jobs`) table: job_id (unique), quote_request_id, client name/email, division, amount, currency, status
- [ ] 4.8 Status flow: new, quoted, accepted, in_progress, delivered, paid
- [ ] 4.9 Admin e quote request theke Job ID + amount set kora (Filament action "Create quote/invoice")
- [ ] 4.10 `payments` table: order_id, paypal_order_id, amount, currency, status (pending / paid / failed / refunded), raw payload
- [ ] 4.11 Payment page: Job ID lookup, amount ar currency server theke, customer change korte parbe na
- [ ] 4.12 PayPal Orders API: create order (server-side amount), capture after approval
- [ ] 4.13 PayPal webhook endpoint + signature verify (fake "paid" ruke), idempotency (same event duplicate process na kora)
- [ ] 4.14 Payment success, failed, cancelled page ar message
- [ ] 4.15 Receipt email to client, notification email to admin
- [ ] 4.16 Filament `OrderResource` + `PaymentResource` (Job ID diye search, status filter)
- [ ] 4.17 Refund / failed payment kivabe handle hobe (manual refund PayPal dashboard theke, status admin e update)
- [ ] 4.18 PayPal sandbox e full test (success, cancel, failed, duplicate webhook), tarpor live credentials (`.env`, config)

## Phase 5: Division content

- [x] 5.1 `/` = Image Editing home (ekhonkar `DivisionHomeController` already eta kore, kono change lagbe na). Video Production `/video`, IT Services `/it`
- [ ] 5.1a Image home e Video/IT er jonno choto "Our other services" strip (visitor ra 3 division chine)
- [ ] 5.2 Image division: hero (before/after), services, pricing, FAQ
- [ ] 5.3 Video division home (reference: Color Grading page): hero (image/video bg) + Get a Quote, "Services we offer" (3 icon item), "How we quote" matrix (3.13), bulk discount note, embedded quote form (4.2a), testimonials, blog
- [ ] 5.4 IT division: hero, service list, case study cards. CTA = Contact Us. Quote, Payment, Upload link kothao dekhabe na
- [ ] 5.5 `PageSeeder` e demo blocks seed (ekhon `blocks => []`, blank dekhay)
- [ ] 5.6 Pricing page: division tab + price table per category
- [ ] 5.7 `MenuSeeder`: division-wise menu seed
- [ ] 5.8 Blog: list + single post page (`Post` model ache, front page/template nai)
- [ ] 5.9 Portfolio / samples page (filter: Image | Video | IT)
- [ ] 5.10 Real content admin e dewa: price, service description, before/after image, testimonial, client logo
- [ ] 5.11 Old site (colorexpertsbd.com) theke content migrate korbo kina decide kora

## Phase 6: Polish and launch

- [ ] 6.1 Mobile check (header, forms, price table/tier card scroll), nijer phone e
- [ ] 6.2 Image optimization (media library conversions, lazy load)
- [ ] 6.3 Feature tests: division route, template render, quote form submit, pricing display styles
- [ ] 6.4 `vendor/bin/pint` + `php artisan test`
- [ ] 6.5 Deploy (cPanel/Docker), `npm run build`, `php artisan storage:link`, queue/mail config
- [ ] 6.6 Payment security review (amount tampering, server-side validation, webhook verify, PayPal secret `.env` e, log e secret na) before go-live
- [ ] 6.7 Email setup (`MAIL_*` + notification recipient `.env` e, test mail pathiye dekha), SSL, backup
- [ ] 6.8 Admin user permission per division (`user_divisions`) check
- [ ] 6.9 Page speed check (page choto rakha, lazy load, Lighthouse)

---

## Phase 4B: Navbar and Pricing cleanup (review of commit 6278893, 2026-12-01)

Navbar v2 ar Pricing Builder er por kothao kothao "hojorobolo" hoyeche. Code porhe ja pelam:

### Navbar problems
- Menu type 3 vabe ache: `type` (page/link/label/mega/group), `is_mega` flag, ar `legacyValue()` (mega/group ke `label` banay). `MenuService` `type`, `nav_type`, `is_mega` tinta-i pathay, Menu Builder ekhono label + is_mega edit kore ar save er somoy type guess kore (mega/group). Front partial `type === 'label'` dekhe, kintu group ke label bole.
- Mega menu er column er niche sudhu 1 level render hoy (`MenuItem::MAX_DEPTH = 3` kintu 3rd level mega te hariye jay).
- Dropdown/mega sudhu CSS `group-hover`; touch ar keyboard e kaj kore na (focus-within ache, kintu Esc/aria-expanded nai). Mobile e alada partial (`menu.blade.php`) ar `<details>`.
- Active state: Home chena hoy title `'Home'` string diye; parent active hoy na jodi child page e thaki.
- `show_from_price_badge` toggle Menu Builder e ache, `from_price` tree te ache, kintu **front partial kothao render kore na** (toggle kichu kore na).
- Pricing change korle menu cache clear hoy na (`from_price` menu tree er cache e bondi, 1 ghonta stale).
- Header e hardcoded: `International, Inc.`; Upload Files button `has_payment` flag diye (alada `has_upload` dorkar); price-matrix "View all pricing" link `url_prefix.'-pricing'` guess kore, `Division::pricingPageUrl()` (`pricing_page_id`) bebohar kore na.
- `MenuBuilder` (1134 line) ar `PricingBuilder` (1142 line) e ekoi code copy: moveUp/moveDown/indent/outdent/reorder/validate.

### Pricing and before/after problems
- Ekoi jinis tin jaygay: (1) `PricingPlan` (page-wise, `hasOne`) + items/tiers, (2) `PricingNode` tree (division-wise group/plan), (3) `PricingCardsBlock` / `PricingTableBlock`. Kon ta source of truth, clear na. Purono "category" naam ekhono ache (`$category` prop, `pricing_categories` migration).
- **Before/after: plan e shudhu 1 jora** (`before` + `after` singleFile). Reference site e ekta price group e onek before/after sample thake; model e eta hoy na. Group (`PricingNode` group) e kono media nai. Price item e media nai.
- `pricing.blade.php` e tier plan gulo age flat kore dekhay, tarpor group; tree order nosto. Tier plan group er bhitore thakle haray. View e logic (`flattenPlans`) ache.
- `image_service` ar `image_sub_service` template prai copy; plan sudhu `max-w-xl` ekta card e.
- `Free Trial` button er href `#` (kaj kore na).
- Starts-from rollup duita jaygay (`PricingService` ar `PricingNode::startsFromRollup`).

### Tasks
- [ ] 4B.1 Navbar: `MenuItemType` ke ekmatro source of truth banano (`page`, `link`, `label`, `mega`, `group`). Migration diye `is_mega` backfill + drop; `legacyValue()`, `nav_type`, dual-read soriye feli. Menu Builder e type picker (Page / Link / Label / Mega / Group) dewa, guess bondho.
- [ ] 4B.2 Navbar: ekta recursive partial (desktop + mobile), 3 level porjonto (mega > group > link). Mobile e accordion (`aria-expanded`), desktop e hover + click + keyboard (Esc, Tab), `prefers-reduced-motion` mene.
- [ ] 4B.3 Navbar: active state `Page` id / path diye (Home chena hobe `is_home`), child active hole parent o highlight.
- [ ] 4B.4 `show_from_price_badge` front e render ("From $0.49"), pricing change e menu cache forget (observer), test.
- [ ] 4B.5 Header cleanup: hardcoded text soriye `Setting` theke, `has_upload` flag, price-matrix link `Division::pricingPageUrl()`.
- [ ] 4B.6 Builder shared trait (`HandlesNestedTree`): MenuBuilder + PricingBuilder er ekoi code ek jaygay, tests jemon ache temon thakbe.
- [ ] 4B.7 Pricing: ekta source of truth thik kora: **page ke group/plan er sathe link** (`PricingNode` tree), page-level plan sudhu detail page e. Block gulo oi tree theke read kore. "category" naam sob jaygay soriye.
- [ ] 4B.8 **Before/after gallery per price group**: `pricing_plans` e multi-pair (new `pricing_samples` table ba `before_after_pairs`: plan_id, before, after, caption, sort_order, Spatie media), Filament repeater (plan edit), group-level sample o dewa jabe. Front e slider/carousel, 1ta thakle single pair, 0 hole hide.
- [ ] 4B.9 Pricing page view model: `PricingPageViewModel` / service method, Blade e kono flatten logic nai, tree order mene render (group > plan, tier ar list mixed thakle o order thik).
- [ ] 4B.10 `image_service` ar `image_sub_service` ek template + partial e merge, plan card er pashe sample gallery, Free Trial button real link (Quote page, `?service=` prefill) ba hide.
- [ ] 4B.11 Tests: navbar tree (3 level, mobile + desktop markup), active state, price badge, cache invalidation, pricing order, sample gallery count 0/1/many.

---

### Navbar design (confirmed 2026-12-01, demo: `nav-demo.html`) ar menu er page seeder

Design reference site er moto (colorexpertsbd.com): upore gradient contact strip, tarpor ek line dark main header.
- **Strip:** bame USA + UAE phone + email (Setting theke), dane `Portfolio, Blog, Glossary, About Us, Contact Us, FAQ` (IT te shudhu Blog, FAQ).
- **Main row:** logo, UPPERCASE menu (white, 13.5px bold), active = yellow underline, `Upload Files` yellow, ekta pill `GET A QUOTE` (IT te `Contact Us`). Dropdown arrow, hover + click + keyboard.
- **Image menu:** Home, Image Editing (5 column mega, blue heading), Video Production (3 column mega), IT Services, Price, Payment, Offers (small dropdown), Upload Files.
- **Video division menu:** Home, Video Editing (dropdown 8), Post Production (dropdown 6), Audio Editing (dropdown 7), Price, Payment, Upload Files.
- **IT menu:** Home, Services (dropdown), Portfolio, About Us, Contact Us. Upload/Quote/Price/Payment nai.
- Logo ar menu jeno na dhaka (demo te Home logo r vitore dhukto: logo `flex:none`, menu `justify-content: safe flex-end`, chhoto padding, 1240px er niche hamburger).
- Mobile: full-screen drawer, accordion, niche fixed Quote button.
- **Division switcher nai** (preview bar sudhu demo te chilo). `/` = main page = Image Editing er header. Menu te `Video Production` click korle `/video` e jabe ar Video header (Video er nijer menu) ashbe; `IT Services` click korle `/it` ar IT header. Image e phire asha: logo click -> `/`. Prottek division er header sudhu tar nijer menu dekhay.

- [ ] 4B.12 Header redesign upore er spec moto (`site-header`, `utility-bar`, `menu-items`), `nav-demo.html` er sathe milano
- [ ] 4B.14 Admin theke sob handle: Menu Builder e "Top strip" (Topbar) location, Division form e `has_upload` + CTA + logo, Settings e USA/UAE phone ar email; "Add pages" multi-select; change korle menu cache clear. Code e hat dite hobe na.
- [ ] 4B.13 **Menu er prottek link er page seeder**: ekhon ~20 ta page seeded, menu te ~70 ta. `PageSeeder` (ba notun `MenuPagesSeeder`) e sob page create (published, thik template, parent, slug, excerpt, placeholder blocks) ar `MenuSeeder` oi page id diye menu banabe (kono `#` ba broken link nai). Details Prompt 20 e.

---

### Review of Prompts 17-20 (2026-12-03): gaps found

Full suite chalaye: 181 test, 173 pass, 8 fail/error (age 64 error + 1 fail chilo). Baki gap:

- [ ] 4C.1 **Test suite red**: `MenuSeeder` ekhon missing page e exception dey, kintu ~20 ta test file `seed([DivisionSeeder, MenuSeeder])` diye alada seed kore (64 error). Fix: `MenuSeeder::run()` nijei `PageSeeder`, `PricingSeeder`, `MenuPagesSeeder` call korbe (idempotent). Tarpor baki 7 fail: `RedirectTest`, `ServicesGridStartsFromTest` fixed slug (`clipping-path-service`) diye page create kore, seeded page er sathe unique conflict; stub price er karone "price hide when no plan" test fail.
- [ ] 4C.2 `FrontQaTest` hex color rule fail: header/menu-items/utility-bar/layout te `#fbbf24`, `#0b2a4a`, `#1565c0` hardcoded. Token (`--ce-gold`, `--ce-nav`, `--ce-link`) CSS e, Blade e shudhu class.
- [ ] 4C.3 **Menu Builder vs seeded menu mismatch**: Builder validation bole "Group must be under Mega", kintu seeded Video menu, IT Services ar Offers top-level `group` (dropdown). Admin e ei menu save korle error. Aro: builder `url` null kore dey mega/group er, tai `Video Production` click -> `/video` save er por hariye jay. Fix: top-level group = dropdown allowed; mega/group e optional "Open link" (url ba page).
- [ ] 4C.4 **Video/IT Topbar link thik na**: Video/IT er Blog, Portfolio, Contact seeded Standard placeholder page ('/video-blog/', '/it-portfolio/') e jay, asol route '/video/blog/', '/video/portfolio/', '/video/contact/' e na. Footer ta route diye thik ache. Fix: Link item route() diye; orphan placeholder page (blog, portfolio, payment, upload-files, video-payment, video-upload-files, it-blog...) soriye dao.
- [ ] 4C.5 **Fake price**: `MenuPagesSeeder` prottek service page e stub plan "From $0.49 per image" dey. Video/audio page e "per image" bhul, ar mega menu te sob page e "From $0.49" dekhay. Fix: stub price nai (ba video page e tiers); badge tokhon-i dekhabe jokhon admin real price dey.
- [ ] 4C.6 Video/IT service page `Service (legacy)` template e. Image er moto breadcrumb + siblings + price/sample section er jonno proper template (`video_service`/`it_service`) ba shared partial. Image group heading (Remove Background From Images...) er hub page toiri hoyeche kintu menu te link nai; heading ke hub page e link koro.
- [ ] 4C.7 Placeholder content live: ~70 page "[Replace in admin]" shoho published + sitemap e. Fix: placeholder page `noindex`, sitemap theke bad, ar `php artisan content:placeholders` command jeta list dey kon page e ekhono placeholder ache (launch checklist e).
- [ ] 4C.8 Cleanup: `DivisionSwitcher` Livewire + CSS (ar footer er division nav) ekhono ache, header er duto `if/else` CTA branch hubohu ek, tai ekta kore.

- [ ] 4C.9 **Menu Builder UI (screenshot 2026-12-03)**: (a) "Add items" e sudhu Pages / Custom link / Label, Mega ar Group add korar option nai; (b) Page list sob division er page dekhay (2D Animation, About IT Services...), default current division only, "All divisions" toggle; (c) badge duplicate (`MEGA` + `Mega`, `GROUP` + `Group`); (d) prottek row te 7 ta button (Active, Edit, Up, Down, Indent, Outdent, Delete), lomba list: group collapse/expand, Up/Down/Indent/Outdent ke row menu (...) te ana, drag handle rakha; (e) top-left e lal "All divisions" chip Menu Builder e confusing.

- [ ] 4C.10 **Header on /upload-files (screenshot 2026-12-03)**: "Upload Files" duplicate (yellow menu item + outlined button), CTA yellow filled (approved: white pill, hover yellow), logo box yellow (approved: outlined box), active underline bhasche header er niche. Rule: header e Upload Files sudhu menu item, alada button nai; ekta CTA; active underline bar er bhitore.

---

## Phase 4D: Service price cards (home + Price page), 2026-12-04

Business flow (user er kotha): Admin e prottek service ekta **page** (Clipping Path, Photoshop Shadow, Ghost Mannequin...). Service page create korar somoi **price, before/after sample** oi page e-i dewa hoy. Home page e "Service price cards" block e admin shudhu **kon kon service dekhabe seta select** kore; card er sob data (naam, before/after slider, Starts From price, price row, button) oi service page theke automatic ashe, kono data dobar likhte hoy na. Price page o ekoi card design e. Design reference: colorexpertsbd.com home er service carousel (colored title bar, before/after slider, Starts From $0.49 per image, price rows, Free Trial + Get a Quote).

- [ ] 4D.1 Notun block `service_price_cards`: eyebrow/title/intro, **services multi-select** (current division er published service page, search + reorder), layout (carousel 3/2/1 per view + dots, ba grid), row limit.
- [ ] 4D.2 Ekta shared Blade component `<x-service-price-card :page>` (colored title bar, before/after drag slider, Starts From + unit, price rows, Free Trial + Get a Quote). Home block, Price page, service page er sidebar/related sob jaygay ei ekta component.
- [ ] 4D.3 Service page edit screen e **Pricing section**: unit label (per image / per hour), price rows repeater (label + price), before/after samples, card header color. Pricing Builder e jete hobe na. Save hole home/price card auto update (cache clear).
- [ ] 4D.4 Price page (/price) ke ei card design e ana (ekhon simple white card, before/after nai); division er sob service group kore.
- [ ] 4D.5 Seed: 6 ta demo card (Clipping Path, Image Masking, Photo Retouching, Ghost Mannequin, Photoshop Shadow, Color Correction) reference er price shoho ("confirm" marked), placeholder before/after. Tests: select order, missing sample, missing price, cache clear.

---

### Image home redesign (2026-12-04)
- [ ] 4D.6 Image home: services slider (dynamic from service pages, auto-advance, swipe), colourful 5-accent cards, gradient buttons with hover lift/shine, scroll fade-up, subtle hero motion, all reduced-motion safe. Prompt 23.

---

## Working note

Phase 1 + 2 age korun, browser e dekhe feedback niye tarpor Phase 3 theke baki. Ek ba duto page er design thik hoye gele baki page same system e ashe jabe. Cursor prompt dorkar hole Claude ke bolben.

---

Order: Phase 1, 2, 3, 4, 5, 6.
