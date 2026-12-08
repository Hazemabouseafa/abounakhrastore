# Reference Design Audit — Abou Nakhra Store (سنتر أبو نخرة)

- **Reference Source of Truth**: `https://abu-nakhra-center.shadybdo544.workers.dev/`
- **Inspected At**: 2026-12-08
- **Reference Implementation Stack**: React / Vite SPA, Bilingual Arabic (`dir="rtl"`, default) / English (`dir="ltr"`), single stylesheet `/assets/index-P7xeI_Y1.css` (85,154 chars: 27,959 chars `@font-face` + 57,195 chars layout/component CSS), 29 HTTP 200 requests, 0 console errors.
- **Reference Screenshots Captured**: Saved in `documentation/screenshots/reference/` covering 1440x900 (desktop), 1280x800 (laptop), 768x1024 (tablet), 390x844 (mobile), and 375x812 (mobile), plus Shop/Catalog, PDP, About, Contact, Cart, Checkout, Search Drawer, and Mobile Menu Drawer.

---

## 1. Original Page Structure & HTML Shell

- **Root Element**: `<html lang="ar" dir="rtl">` (switches to `lang="en" dir="ltr"` when toggled).
- **Theme Color Meta**: `<meta name="theme-color" content="#053566">`
- **Viewport Meta**: `<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">`
- **Landmark Shell (`#root`)**: Flex column (`min-height: 100dvh`), containing:
  1. Skip link (`.skip-link`)
  2. Sticky top `<header class="header">` (unpins on scroll down via `.is-unpinned`, shows shadow/border on scroll via `.is-scrolled`)
  3. `<main class="page">` (`flex: 1 0 auto`)
  4. `<footer class="footer">` (`--navy-900` `#04203f`)
  5. Mobile bottom navigation bar (`nav.bnav`, fixed bottom, visible `<= 899.98px`)
  6. Floating WhatsApp action button (`a.fab-wa`, fixed inline-end bottom, visible `>= 900px`)
  7. Global overlays (`.drawer--top.search`, `.drawer--end` Cart Drawer, `.drawer--start.mmenu` Mobile Navigation Drawer, `.toaster` toast notifications)

---

## 2. Exact Homepage Section Order

1. **Hero Section (`.hero`)**
   - Full-bleed dark navy canvas (`#071a3a`), `<picture>` with `/images/banners/hero-desktop.webp` (`>=768px`, mirrored horizontally via `.is-mirrored` `scaleX(-1)`) and `/images/banners/hero-mobile.webp` (`<=767.98px`), directional navy overlay `.hero__shade`.
   - Glassmorphic kicker pill (`.hero__kicker`) with `/images/brand/logo-mark.png` (`30px`) + store title.
   - `h1.hero__title`: `"كل اللي بيتك محتاجه"` + yellow `<span class="hero__accent">` `"في مكان واحد"` with tilted red CSS triangle pseudo-element (`:after`).
   - Subtitle paragraph (`.hero__text`): `"أواني طهي، أدوات مطبخ، منظفات وحلول تخزين مختارة بعناية، بأسعار تناسب كل بيت مصري."`
   - Primary CTA group (`.hero__ctas`): Red solid pill `"تسوّق الآن"` + Glassmorphic outline pill `"استكشف الأقسام"`.
   - Category quick-access chips (`.hero__chips`, hidden on `<=767.98px`): 5 outlined pill links.

2. **Shop by Category (`.section.section--cats#categories`)**
   - Header (`.section-head`): `"تسوّق حسب القسم"` (with `.spark` red triangle) + `"اختار القسم وابدأ التصفح"` + `"عرض الكل"` `.link-arrow`.
   - Desktop (`>=900px`): 5-column grid (`.rail--cats`); Mobile/Tablet: horizontal scroll rail (`--rail-item: 38%` / `26%`).
   - Signature Frying-Pan Category Card (`.ccard`): Circular `.ccard__plate` (`inset 0 0 0 3px var(--tone)`) with rotated pan handle `:after` (`rotate(-35deg)` in RTL), tones alternating navy (`--navy-800`), yellow (`--yellow-400`), red (`--red-600`), sky (`--sky-400`).

3. **Best Sellers (`.section`)**
   - Header: `"الأكثر طلبًا"` + `"منتجات بيحبها عملاؤنا"` + `"عرض الكل"`.
   - Desktop (`>=1024px`): 4-column grid (`.rail--grid-desktop`, 8 product cards); Tablet/Mobile: horizontal snap rail.

4. **Promo Carousel Banner (`.section.section--tight` -> `.promo`)**
   - Rounded container (`border-radius: 30px`, `min-height: 400px` desktop / `460px` mobile).
   - 4 auto-playing slides with distinct background tokens (`--navy-800`, `#b8121a`, `#d8ecfb`, `#fcd27f`), circular product cutout + secondary inset circle + dashed `.promo__ring`.
   - Bottom-start controls (`.promo__controls`): prev/next circular white buttons, animated pill progress dots (`.promo__dot.is-active` `38px`), pause/play toggle.

5. **Cleaning Spotlight (`.section.spotlight`)**
   - Desktop (`>=1024px`): 2-column grid (`330px 1fr`, `gap: 22px`).
   - Start panel (`.spotlight__panel`): Navy radial gradient card with yellow eyebrow `"المنظفات والعناية"`, title `"نظافة البيت"`, short description, light pill CTA `"عرض الكل"`, and overlapping stacked circular thumbnails (`.spotlight__stack`, hidden `<=559.98px`).
   - End rail (`.spotlight__rail`): 3 visible product cards on desktop with floating circular prev/next arrows.

6. **3-Up Category Promo Tiles (`.section.section--tight` -> `.rail--tiles`)**
   - 3 equal horizontal split cards on `>=768px` (`grid-template-columns: repeat(3, 1fr)`, `min-height: 190px`, `1fr 44%` text/image):
     1. `.tile` (`--sky-100`): `"التخزين"` — `"رتّب بيتك بذكاء"`
     2. `.tile--cream` (`--cream`): `"التقديم والديكور"` — `"سفرة تفرّح ضيوفك"`
     3. `.tile--dark` (`--navy-950`, white text): `"أواني الطهي"` — `"أطقم حلل تكمّل مطبخك"`

7. **New Arrivals Rail (`.section`)**
   - Header: `"وصل حديثًا"` + `"أحدث ما أضفناه للسنتر"` + `"عرض الكل"`.
   - 4-column desktop horizontal snap rail with prev/next circular buttons.

8. **Why Shop at Abou Nakhra (`.why`)**
   - Full-bleed `--navy-900` band (`padding-block: 80px` desktop, `56px` mobile) with decorative red & yellow CSS triangles (`:before`, `:after`).
   - Header (`.section-head--light`): `"ليه تتسوق من أبو نخرة؟"` + `"هدفنا إن تجربة شراء مستلزمات البيت تبقى أسهل وأوضح"`.
   - 1px-divider grid (`.why__list`, `2x2` mobile / `4` cols `>=1024px`, `gap: 1px`, `border-radius: 22px`) containing numbered items `01`–`04` with sky-blue icons (`--sky-400`), title, and muted white copy.

9. **WhatsApp CTA Band (`.section.cta-band`)**
   - Rounded `--cream` card (`border-radius: 30px`, `1px solid var(--line)`, warm yellow radial glow): `"محتاج مساعدة في اختيار منتج؟"` + `"تواصل معنا على واتساب وهنساعدك تختار الأنسب لبيتك."` + green `"راسلنا على واتساب"` pill button.

10. **Footer (`.footer`)**
    - Full-bleed `--navy-900` (`#04203f`) with `.footer__sparks` radial glow at top-end.
    - 4-column desktop grid (`1.4fr .8fr .9fr 1.1fr`): Brand white `.logo--badge` + description + social links, Quick Links (`روابط سريعة`), Categories (`الأقسام`), Contact details + green WhatsApp button (`تواصل`).
    - Note for WordPress production reconstruction: Footer contact data uses official store address (`سنتر أبو نخرة - أول شارع التلفزيون - بجوار بنك مصر الإسلامي`), hours (`10 صباحًا – 10 مساءً، الإجازة الأسبوعية: الجمعة`), WhatsApp (`+201030820303` / `+201060636979`), and Telegram (`https://t.me/abonakrh`), replacing the reference demo placeholders.

---

## 3. Color Palette & Design Tokens

| Token | Hex / Value | Role |
|---|---|---|
| `--navy-950` | `#021428` | Dark tile surface, deep modal shadow base |
| `--navy-900` | `#04203f` | Footer & Why-Us section background, toast bg |
| `--navy-800` | `#053566` | **Primary Brand Navy** — headings, active nav, cart button, price text, frying-pan tone |
| `--navy-700` | `#0a467f` | Cart button hover |
| `--royal-600` | `#03579c` | Category eyebrow labels, text links, active input focus border |
| `--sky-400` | `#55b4f9` | Keyboard focus rings (`3px solid`), icon highlights on dark bg |
| `--sky-100` | `#e4f2fe` | Active filter pills, mobile menu active link, sky promo tile |
| `--red-700` | `#c40f13` | **Primary CTA Red** — primary buttons, PDP price, card add-to-cart hover |
| `--red-600` | `#e71315` | Sale badge, active nav/bnav indicator, `.spark` triangles, cart badge |
| `--red-50` | `#fdecec` | Savings pill background, remove-item hover |
| `--yellow-400` | `#f9b93f` | Hero accent line, "New" badge, `01..04` step numbers, footer link hover |
| `--yellow-100` | `#fef3dc` | Count pill badge, notice banners |
| `--green-wa` | `#1faa59` | WhatsApp FAB & CTA buttons (`--green-wa-dark`: `#178a47`) |
| `--paper` | `#f8f5f0` | Global warm-paper page background & translucent header `#f8f5f0eb` |
| `--cream` | `#f1ebe1` | Page hero gradient top, CTA band background, cream promo tile |
| `--surface` | `#ffffff` | Product cards, filter sidebar, cart/checkout cards, drawers, form inputs |
| `--surface-2` | `#f4f1ec` | Product media frame placeholder background |
| `--ink` | `#0d1b2e` | Primary body copy |
| `--ink-2` | `#47546a` | Secondary copy, nav links, form labels |
| `--ink-3` | `#6b7689` | Muted captions, old prices, placeholders |
| `--line` | `#e6e0d6` | Card borders, list dividers, footer/header hairlines |
| `--line-2` | `#d6cfc3` | Input borders, button outline borders |

---

## 4. Typography

- **Display Font (`--font-display`)**: `"Alexandria", "IBM Plex Sans Arabic", system-ui, sans-serif` — weights `500`, `700`, `800` (self-hosted `.woff` subsets).
- **Body Font (`--font-body`)**: `"IBM Plex Sans Arabic", "Alexandria", system-ui, -apple-system, "Segoe UI", sans-serif` — weights `400`, `500`, `600`, `700` (self-hosted `.woff` subsets).
- **Scale & Line Heights**:
  - Body: `1rem` (`16px`), `line-height: 1.65` (AR), `1.6` (EN).
  - Hero H1: `clamp(2.1rem, 1.25rem + 3.6vw, 4rem)`, weight `800`, `line-height: 1.35` (AR).
  - Page H1 (`.page-title`): `clamp(1.7rem, 1.25rem + 1.8vw, 2.6rem)`, weight `700`.
  - Section H2 (`.section-title`): `clamp(1.35rem, 1.05rem + 1.2vw, 2rem)`, weight `700`.
  - PDP H1 (`.pdp__title`): `clamp(1.45rem, 1.15rem + 1.3vw, 2.2rem)`.
  - Product Card Title (`.pcard__title`): `0.95rem`, weight `600`, `line-height: 1.5`, 2-line clamp (`min-height: 3em`).
  - Prices: `font-variant-numeric: tabular-nums`, `.price--sm` `1.02rem`, `.price--md` `1.2rem`, `.price--lg` `clamp(1.6rem, 1.3rem + 1vw, 2.1rem)` in `--red-700`.

---

## 5. Layout Measurements & Breakpoints

- **Max Container**: `--container: 1240px` (`max-width: calc(1240px + var(--gutter) * 2)`).
- **Gutter (`--gutter`)**: `16px` (`<640px`), `24px` (`>=640px`), `32px` (`>=1200px`).
- **Header Height (`--header-h`)**: `60px` (`<=899.98px`), `64px` (`900px–1199.98px`), `74px` (`>=1200px`).
- **Mobile Bottom Nav (`--bnav-h`)**: `calc(62px + env(safe-area-inset-bottom, 0px))` (`<=899.98px`), `0px` (`>=900px`).
- **Radii**: `--r-xs: 8px`, `--r-sm: 12px`, `--r-md: 16px`, `--r-lg: 22px`, `--r-xl: 30px`, pills `999px`.
- **Shadows**:
  - `--shadow-xs`: `0 1px 2px #0535660f`
  - `--shadow-sm`: `0 1px 2px #0535660d, 0 4px 14px -6px #0535661f`
  - `--shadow-md`: `0 10px 30px -14px #05356647`
  - `--shadow-lg`: `0 24px 60px -24px #02142873`
- **Breakpoints**:
  - `<= 380px`: tighter `.pcard__body` padding (`10px 10px 12px`) and `.pcard__add-label` `0.8rem`.
  - `>= 480px`: PDP CTA row splits into `1.3fr 1fr`.
  - `>= 560px`: rail item width shifts from `66%` to `42%` (`--rail-item`).
  - `>= 640px`: `--gutter: 24px`, `.pgrid` 3 columns (`gap: 18px`), `.form-grid` 2 columns, `.values__grid` 2 columns, `.footer__grid` resets brand column span.
  - `<= 767.98px`: mobile hero aspect ratio `619/1100`, hides `.hero__chips`, vertical hero gradient.
  - `>= 768px`: 3-column `.rail--tiles`, 2-column `.promo__slide` (`1.1fr 1fr`), 3-column rail items, 2-column `.cta-band__inner`.
  - `<= 899.98px`: compact mobile header (hamburger + 40px logo + icon search + compact lang + 42px cart), fixed bottom nav `.bnav`, PDP sticky `.buybar` above `.bnav`.
  - `>= 900px`: 3-column desktop header (`1fr auto 1fr`), 5-column desktop category frying-pan grid, desktop `.fab-wa` WhatsApp button, hides `.bnav`.
  - `>= 960px`: 2-column `.cart-layout` (`1fr 380px`), `.contact__grid` (`380px 1fr`), `.about-hero__grid` (`1.25fr 0.75fr`).
  - `>= 1024px`: 4-column `.rail--grid-desktop`, sticky `260px` catalog sidebar `.catalog__side`, `.spotlight__grid` (`330px 1fr`), 4-column `.why__list`, 4-column `.footer__grid` (`1.4fr .8fr .9fr 1.1fr`).
  - `>= 1200px`: `--gutter: 32px`, `--header-h: 74px`, desktop logo `60px`.
  - `>= 1280px`: expanded search trigger pill (`width: 220px`), 4-column `.pgrid` catalog grid.

---

## 6. Component Inventory

1. **Header & Navigation**: `.header`, `.header__inner`, `.header__logo`, `.header__nav`, `.nav-link`, `.search-trigger`, `.lang-btn`, `.cart-btn`, `.cart-badge`.
2. **Drawers & Overlays**: `.drawer--top.search` (live search modal), `.drawer--end` (mini-cart slide-out drawer), `.drawer--start.mmenu` (mobile menu drawer), `.drawer--bottom.fsheet` (mobile filter sheet), `.toaster` / `.toast`.
3. **Hero & Banners**: `.hero`, `.hero__bg.is-mirrored`, `.hero__shade`, `.hero__kicker`, `.hero__accent`, `.hero__chips`, `.page-hero`, `.crumbs`.
4. **Cards & Rails**: `.ccard` (frying-pan category plate + handle), `.pcard` (square image, badges, swatches, gallery count pill, stretched link, `.pcard__add`), `.rail` / `.rail__track` / `.rail__btn`.
5. **Promotional Modules**: `.promo` carousel (`.promo__stage`, `.promo__ring`, `.promo__dots`, `.promo__arrow`), `.spotlight` (`.spotlight__panel`, `.spotlight__stack`, `.spotlight__rail`), `.tile` (`.tile--sky`, `.tile--cream`, `.tile--dark`), `.why` (`.why__list`, `.why__item`), `.cta-band`.
6. **Catalog / Shop**: `.catalog`, `.catalog__side`, `.filters` (radio + checkbox rows with count pills), `.chips-scroll`, `.toolbar__search`, `.select`, `.pgrid`.
7. **Product Detail (PDP)**: `.pdp__grid`, `.gallery` (sticky viewer, swipeable slides, hover zoom, thumbnails), `.pdp__info`, `.pdp__save`, `.swatches`, `.pdp__buy`, `.qty`, `.pdp__ask` (WhatsApp link), `.specs` (red triangle bullets), mobile `.buybar`.
8. **Cart & Checkout**: `.cart-layout`, `.cline` / `.cline--compact`, `.summary`, `.sum-row`, `.form-grid`, `.field`, `.pay__option`, `.mini-lines`.
9. **About & Contact**: `.about-hero`, `.typed`, `.about-logo`, `.values__grid`, `.contact__grid`, `.wa-card`, `.info-list`, `.socials`.

---

## 7. Responsive & Interaction Behavior

- **Header Smart Pinning**: Sticky at `top: 0`; adds `.is-scrolled` past initial scroll threshold and `.is-unpinned` when scrolling downward (unless scroll-locked by an open drawer).
- **Drawers & Scroll Lock**: Opening search, cart, mobile menu, or mobile filter drawers locks `html.scroll-locked` and exposes `Esc` / backdrop scrim dismissal and focus return.
- **Scroll Reveal**: `.reveal` transitions `opacity` and `translateY(18px)` to `.is-visible` when entering viewport (`prefers-reduced-motion` disables transitions cleanly).
- **Promo Carousel**: Auto-advances slides with animated dot progress (`animation: fill var(--dur)`), supports prev/next arrows, dot jumps, swipe (`touch-action: pan-y`), and pause/play toggle.
- **Product Gallery**: Snap-scrollable horizontal slides, synchronized thumbnail active border (`--red-700`), `1 / N` counter, prev/next arrows, and `1.7x` desktop hover zoom.
- **Add-to-Cart Feedback**: Button switches cleanly to `.is-added` (`--navy-800` + pop animation), updates header & bottom-nav `.cart-badge` with `.bump` animation, displays `.toast` notification, and syncs live mini-cart drawer.

---

## 8. Image & Font Assets

- **Brand Logo & Icons (Original Supplied Brand Assets)**:
  - `/images/brand/logo.webp` — Full Arabic wordmark + frying-pan mark ("سنتر أحمد أبو نخرة")
  - `/images/brand/logo-mark.png` — Compact circular pan emblem used in hero kicker pill
  - `/images/brand/icon-192.png` — Apple touch / app icon
  - `/favicon.png` — Browser favicon
- **Hero Banners**:
  - `/images/banners/hero-desktop.webp` (16:9 dark navy kitchenware scene)
  - `/images/banners/hero-mobile.webp` (619:1100 mobile vertical kitchenware scene)
- **Self-Hosted Web Fonts**:
  - `Alexandria` (`500`, `700`, `800`) — `.woff`
  - `IBM Plex Sans Arabic` (`400`, `500`, `600`, `700`) — `.woff`
- **Sample Product & Category Photography**:
  - 28 sample showcase items located at `/images/products/<slug>-1-sm.webp` (card thumbnails) and `/images/products/<slug>-1..N.webp` (full PDP gallery images).
