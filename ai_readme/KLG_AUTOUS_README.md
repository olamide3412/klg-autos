# KLG AUTOS — Website Conversion Guide (Agent Instructions)

> **Audience:** an AI coding agent (or developer) who has just cloned an existing company-site repository and must convert it into the **KLG Autos** website.
> **Rule #1:** Reuse the existing project's architecture, tooling, auth, admin, and deployment setup. Re-skin and extend it. Do **not** rewrite from scratch and do **not** switch frameworks.
> **Rule #2:** Anything a client might want to change later (contact info, emails, socials, hero slides, CEO profile, etc.) must be **editable from an admin Settings page**, never hard-coded. See §4.3.

---

## 1. Business Context

| Item | Value |
|---|---|
| Company | **KLG Autos** |
| Live domain | **klgautos.com** |
| Parent / sibling brand | KLG Limited (King Leo's Grandeur Limited) |
| Industry | Automobile sales: multiple makes, models, and variants |
| Inventory condition | **All:** new, foreign used, and Nigerian used |
| Region | Nigeria (default currency **NGN ₦**, phone format `+234`) |
| Primary goal | Showcase cars, let customers browse and request specific cars, generate sales leads |
| Wow factor | Interactive **3D car viewer** on car detail pages and the homepage |

### Scope decisions (confirmed by the client)
- **In scope:** car sales (all conditions), car showcase, car requests, contact, admin management.
- **Out of scope (do NOT build or advertise):** car sourcing/importing, financing, trade-ins, delivery. Do not link to KLG Finance Firm or include loan content.
- **Real inventory** will be supplied. Build for importing and managing real cars (see §5). Don't invest in fake demo content.

### Contact & company details → settings-driven
All of the following must be stored in the admin Settings and read from there everywhere (header, footer, contact page, emails, WhatsApp button, SEO/JSON-LD):

- Phone and WhatsApp number(s)
- Public contact email
- **Request-notification emails: multiple recipients** (see §4.2)
- Address, map link/embed, opening hours
- Social links (Facebook, Instagram, X, TikTok, YouTube, etc.; hide any left empty)
- CEO/MD profile on the About page (name, title, photo, bio)
- Logo, favicon, hero slides, testimonials, footer text

**Use placeholders at first** (client will update later in Settings):

| Setting | Placeholder |
|---|---|
| Phone / WhatsApp | `+234 800 000 0000` |
| Email | `info@klgautos.com` |
| Notification emails | `sales@klgautos.com` |
| Address | `Your showroom address here` |
| Hours | `Mon–Sat: 8:00 AM – 6:00 PM` |
| CEO block | "Name Surname, CEO/MD" with a placeholder photo |
| Socials | empty (not rendered until filled) |

---

## 2. Brand & Design System

### Colors: Blue + Gold (verify from the local site)
The cloned KLG project is already running locally at **http://127.0.0.1:8004/**. Use it as the source of truth for the palette:

1. Open `http://127.0.0.1:8004/` in a browser and inspect it with DevTools: **header/navbar, buttons, links, footer, section backgrounds**.
2. Or read the compiled/source CSS directly (e.g. `resources/css`, `tailwind.config.js`, `public/build/assets/*.css`, SCSS variables) and extract exact hex values.
3. Sample the logo files (`klg-logo`, `klg-logo-white`) and the banner image if needed.
4. Replace the default tokens below with the real values and **report the final values** in your summary.

If the local server is unreachable, fall back to the defaults below and flag it.

**Default tokens (use only until verified):**

```css
:root {
  --klg-blue-900: #0a1f44;   /* deep navy: footer, hero overlay */
  --klg-blue-700: #0b3a8f;   /* primary blue: nav, headings */
  --klg-blue-500: #1d5fd1;   /* interactive blue: links, hover */
  --klg-gold-500: #d4a017;   /* primary gold: CTAs, accents */
  --klg-gold-300: #f0c75e;   /* light gold: highlights, badges */
  --klg-white:    #ffffff;
  --klg-gray-100: #f5f7fa;   /* section backgrounds */
  --klg-gray-700: #374151;   /* body text */
}
```

Wire these into whatever the repo uses (Tailwind `theme.extend.colors`, SCSS variables, CSS variables, etc.). **Never hard-code hex values in components.**

### Style direction
- Premium, trustworthy, modern automotive look. Dark navy hero sections with gold CTAs.
- Gold = action (buttons, price, badges). Blue = structure (nav, headers, links).
- Large photography, generous whitespace, rounded cards, subtle hover lift.
- Fully responsive (mobile-first; most Nigerian traffic is mobile).
- Accessible contrast: check gold-on-white text (use navy text on gold buttons).
- **Logo:** the client confirmed they have the brand assets. Ask the owner for the KLG Autos logo file. Until then, use a text wordmark ("KLG **AUTOS**", with AUTOS in gold) as a placeholder, replaceable from Settings.

---

## 3. Step 0: Discover the Repo (do this BEFORE changing anything)

Report back a short summary of each item. **If anything is unclear, ask the owner. Do not guess.**

- [ ] Framework and version (Laravel/Blade/Inertia, Next.js, React/Vite, Vue, etc.)
- [ ] Package managers and scripts (`composer.json`, `package.json`)
- [ ] Routing, layout, and component structure
- [ ] Styling system (Tailwind, Bootstrap, SCSS, etc.)
- [ ] Database, ORM, migrations, seeders
- [ ] Authentication and roles (existing `/login` and admin dashboard?)
- [ ] Contact/message form handling and mail config
- [ ] Image/file storage approach (local disk, S3, Cloudinary)
- [ ] Existing settings mechanism (settings table, config, `.env`)? Extend it rather than inventing a second one
- [ ] Existing content tied to the old company (names, emails, phones, logos, SEO meta)
- [ ] `.env.example` keys and third-party services
- [ ] Deployment target (VPS, shared hosting, Docker, etc.) for `klgautos.com`
- [ ] Tests and linting setup

> **Hint:** the sibling site's asset paths (`/build/assets/...`) and CSRF meta tag suggest **Laravel + Vite**. Confirm against the real repo; don't assume.

---

## 4. Required Features

### 4.1 Public site

| Page | Requirements |
|---|---|
| **Home** | Hero slider/banner with featured cars and CTAs ("Browse Cars", "Request a Car"); featured/new arrivals; brands strip; why-choose-us; testimonials; 3D showcase teaser; contact strip |
| **Inventory / Showroom** | Grid of cars with image, name, price, year, mileage, condition. **Filters:** make, model, body type, year, price range, fuel, transmission, condition (new / foreign used / Nigerian used). **Search, sort, pagination.** |
| **Car Detail** | Photo gallery, **3D viewer** (see §6), full specs, features list, price, availability status, "Request this car" and WhatsApp CTAs, related cars |
| **Request a Car** | Form for customers asking for a particular car (see §4.2) |
| **About** | Company story, mission, CEO/MD block (from Settings), stats |
| **Services** | Only what's in scope: car sales (new, foreign used, Nigerian used), car showcase/viewing, customer support. No financing/sourcing/trade-in/delivery content |
| **Contact** | Form, phone, email, address, hours, embedded map, WhatsApp button (all from Settings) |
| **FAQ** | Buying process, payment methods, inspections, warranty. Editable (admin or content file) |
| **Legal** | Privacy Policy, Terms |

Global elements: sticky navbar with logo, footer with socials and quick links, floating WhatsApp button, SEO meta + Open Graph per page, 404 page, favicon. All driven by Settings where applicable.

### 4.2 Car Request flow (core feature)

Public form fields:
- Full name*, email, phone/WhatsApp*
- Make*, model*, year range, preferred color(s)
- Condition (new / foreign used / Nigerian used / any)
- Budget range (NGN)
- Transmission, fuel type (optional)
- Timeline ("ASAP", "within 1 month", "flexible")
- Additional notes
- Optional link to a listed car (pre-filled when submitted from a detail page)

Behavior:
- Server-side validation + spam protection (honeypot and/or rate limit; optionally reCAPTCHA/Turnstile).
- Save to DB with status: `new → contacted → in_progress → closed_won / closed_lost`.
- **Notification emails go to ALL recipients configured in Settings** (a multi-value list: add/remove emails in the admin UI, validate each address). If the list is empty, fall back to the public contact email, then log a warning.
- Same recipient list applies to contact-form messages (or provide a separate list if easy).
- Confirmation email to the customer (if email provided).
- Success screen with a prefilled "Chat on WhatsApp" link using the WhatsApp number from Settings.

### 4.3 Admin dashboard (extend the existing one if it exists)

- **Cars CRUD:** make, model, variant/trim, year, price, mileage, condition, body type, fuel, transmission, engine, color options, VIN (optional), description, features, status (`available / reserved / sold`), featured flag, multiple images (drag-to-reorder, primary image), optional `.glb` 3D model upload.
- **Bulk import:** CSV/Excel import for the real inventory (column template provided, validation report for bad rows, images attached afterward or by URL/zip).
- **Makes & Models** management.
- **Car Requests** inbox: list, filter by status, view, update status, internal notes, export CSV.
- **Contact messages** inbox.
- **Settings page (required, grouped in tabs):**
  - *General:* company name, tagline, logo, favicon, currency
  - *Contact:* phone(s), WhatsApp, public email, address, map embed/link, opening hours
  - *Notifications:* **multiple recipient emails** for car requests and contact messages
  - *Social media:* all platform URLs (render only those filled)
  - *About / CEO:* CEO name, title, photo, bio
  - *Homepage:* hero slides, featured sections, testimonials
  - *SEO:* default title, description, OG image
- Role-based access (admin, sales staff). Only admins can edit Settings.
- Settings should be cached, with the cache cleared on save.

### 4.4 Nice-to-haves (after the core is done)
- Compare up to 3 cars side by side
- Saved/wishlist cars (local storage or account)
- Blog / news
- Multi-currency display (NGN primary, USD optional)

> Do **not** add finance calculators, trade-in forms, import/sourcing, or delivery features (client said no).

---

## 5. Data Model (adapt to repo's ORM)

```
makes            id, name, slug, logo, created_at
car_models       id, make_id, name, slug
cars             id, make_id, car_model_id, title, slug, variant, year, price,
                 mileage, condition(new|foreign_used|nigerian_used), body_type,
                 fuel_type, transmission, engine, drivetrain, exterior_color,
                 interior_color, vin, description, features(json), status,
                 is_featured, model_3d_path (nullable), created_at, updated_at
car_images       id, car_id, path, alt, sort_order, is_primary
car_requests     id, name, email, phone, make, model, year_from, year_to,
                 color, condition, budget_min, budget_max, transmission,
                 fuel_type, timeline, notes, car_id (nullable),
                 status, internal_notes, created_at
contact_messages id, name, email, phone, message, is_read, created_at
settings         key (unique), value (json/text), group, updated_at
                 e.g. contact.phone, contact.whatsapp, contact.email,
                 notifications.request_emails (json array),
                 social.facebook, social.instagram, about.ceo_name, ...
testimonials     id, name, role, message, avatar, is_active, sort_order
hero_slides      id, title, subtitle, image, cta_label, cta_url, sort_order, is_active
```

**Inventory:** the client will provide real cars. Build the CSV import and admin forms first so real data can be loaded. For development only, a small seeder (3–4 clearly marked "SAMPLE" cars) is fine. Make it easy to delete and never run it in production.

---

## 6. 3D Car Viewer (headline feature)

### Recommended approach
Use **`<model-viewer>`** (Google web component) or **Three.js / React Three Fiber** (if the repo is React). `<model-viewer>` is the lowest-risk default: framework-agnostic with orbit controls, AR, and lazy loading.

```html
<script type="module"
  src="https://ajax.googleapis.com/ajax/libs/model-viewer/4.0.0/model-viewer.min.js"></script>

<model-viewer
  src="/models/car.glb"
  poster="/images/car-poster.jpg"
  alt="3D model of the car"
  camera-controls auto-rotate shadow-intensity="1"
  environment-image="neutral" exposure="1"
  loading="lazy" ar>
</model-viewer>
```

(Prefer installing via npm and bundling instead of the CDN if the repo has a build pipeline.)

### Requirements
- Format: **`.glb`** (compressed with Draco/Meshopt; target under 10 MB per model).
- **Lazy-load** the viewer; show the `poster` image first and load the model on click/scroll to protect mobile performance.
- Controls: rotate, zoom, pan; auto-rotate on idle; "Reset view" button.
- **Color switcher** if the model supports material variants.
- **Fallback:** a car with no 3D model shows the photo gallery only. The 3D tab must never appear empty or broken.
- Optional: hotspots (headlights, wheels, interior); a 360° image-spin fallback.
- Home page: a large 3D showroom section featuring one hero model (selectable in Settings → Homepage).
- Admin: upload a `.glb` per car (validate type and size).

### Assets
No 3D models are supplied. The agent should:
1. Wire up the viewer with 1–2 **royalty-free sample `.glb` car models** (check licenses: Sketchfab CC0/CC-BY, Poly Pizza, Khronos samples) under `public/models/`.
2. Document where to add real models and how to optimize them (`gltf-transform optimize in.glb out.glb`).
3. Record the license and attribution for every downloaded model.

---

## 7. Rebranding Checklist (search and replace)

Run a repo-wide, case-insensitive search for old-company strings and replace or remove them:

- [ ] Old company name, tagline, and all "Finance Firm"/loan/microfinance wording
- [ ] Old logos, favicons, banner images (`public/`, `resources/`, `src/assets/`)
- [ ] `<title>`, meta description, keywords, Open Graph/Twitter tags, canonical URL → `https://klgautos.com`
- [ ] Hard-coded emails, phones, addresses, social links, WhatsApp link → move into Settings
- [ ] `APP_NAME`, `APP_URL` (`https://klgautos.com` for production) in `.env.example`, `package.json`, `composer.json`, README
- [ ] Mail "from" name/address and mail templates
- [ ] Footer copyright → `© {current year} KLG AUTOS. All rights reserved`
- [ ] Remove loan/finance-specific pages, models, routes, seeders, and images
- [ ] `sitemap.xml` and `robots.txt` pointing at `klgautos.com`
- [ ] Developer credit in the footer: leave as-is only if the client confirms; make it configurable

**Suggested SEO copy (editable in Settings → SEO):**
- Title: `KLG Autos | Quality New & Used Cars for Sale in Nigeria`
- Description: `Browse new, foreign used and Nigerian used cars at KLG Autos. View cars in 3D and request your preferred car today.`
- Keywords: `cars for sale Nigeria, buy cars, used cars, foreign used cars, Nigerian used cars, new cars, car dealer, Toyota, Lexus, Mercedes`

---

## 8. Implementation Plan (follow in order, commit per phase)

1. **Discovery:** complete §3 and report findings. Ask the owner for anything missing.
2. **Branch:** `git checkout -b feat/klg-autos-rebrand`
3. **Theme and branding:** extract colors from `http://127.0.0.1:8004/`, set design tokens, logo placeholder, navbar/footer, global layout.
4. **Settings system:** table/model, admin UI (all tabs in §4.3), cached helper (e.g. `setting('contact.phone')`), seeded placeholder values from §1.
5. **Data layer:** migrations, models (§5), CSV import.
6. **Public pages:** Home, Inventory with filters, Car Detail (gallery only), About, Services, Contact, FAQ. All contact info reads from Settings.
7. **Car Request flow:** form, validation, DB, multi-recipient emails, admin inbox.
8. **Admin:** Cars CRUD, image upload, requests/messages management.
9. **3D viewer:** integrate per §6, then the home showcase.
10. **Cleanup:** remove old-company code/content (§7).
11. **Quality:** responsive checks, accessibility, performance, SEO, tests.
12. **Docs:** update this repo's README with setup, env vars, how to add cars/3D models, and how to change Settings.

---

## 9. Quality Bar (Definition of Done)

- [ ] App installs and runs from a clean clone using documented commands
- [ ] No references to the old company or finance content remain
- [ ] Blue/gold theme applied consistently via tokens taken from the real site
- [ ] **Settings page controls** all contact details, social links, CEO profile, and notification emails. Changing a value updates the live site with no code edits
- [ ] A car request or contact message emails **every** configured recipient (test with 2+ addresses)
- [ ] Customers can browse, filter, view a car, and submit a car request end to end
- [ ] Admin can import cars via CSV, add a car with images and a 3D model, and manage requests
- [ ] 3D viewer works on desktop and mobile, with a fallback when no model exists
- [ ] Lighthouse targets: Performance ≥ 80 (mobile), Accessibility ≥ 90, SEO ≥ 90
- [ ] Forms validated server-side, with CSRF and rate limiting
- [ ] Images optimized (WebP, lazy-loaded, explicit dimensions)
- [ ] No secrets committed; `.env.example` is up to date
- [ ] Existing tests pass; new tests cover car request submission (multi-recipient), settings, and inventory filters

---

## 10. Agent Working Rules

- **Ask, don't assume.** Missing real data → use the placeholders in §1 and list everything pending in a "Needs client input" section at the end of your report.
- Follow the repo's existing code style, folder conventions, and linters.
- Make small, reviewable commits with clear messages.
- Never delete data or run destructive DB commands without confirmation.
- Don't add heavy dependencies when the existing stack can do the job. Justify any new package.
- Nothing business-specific is hard-coded; it all goes through Settings.
- Finish with a summary: what changed, how to run it, final color values, what's still placeholder, and recommended next steps.

---

## 11. Client Decisions (resolved)

| # | Question | Decision |
|---|---|---|
| 1 | Brand logo and exact colors | Available. Take colors from the local site at `http://127.0.0.1:8004/`; request the logo file from the owner |
| 2 | Contact details | Placeholders first; **editable in Settings** |
| 3 | Inventory | **Real inventory** will be provided. Build CSV import and admin tools |
| 4 | Car conditions | **All:** new, foreign used, Nigerian used |
| 5 | Sourcing/importing, financing, trade-ins, delivery | **None.** Do not build or mention |
| 6 | Request notification emails | **Multiple recipients, managed in Settings** |
| 7 | Domain | **klgautos.com** |
| 8 | Social media | **Editable in Settings** |
| 9 | CEO/MD on About page | **Yes, editable in Settings** |
| 10 | 3D models | Placeholder sample models for now; real ones uploaded later via admin |

### Still needed from the client (not blocking)
- Official KLG Autos logo file
- Real inventory spreadsheet and photos
- Final phone/WhatsApp, address, hours, emails, and social links, which they can enter in Settings once built
- Hosting details for `klgautos.com` and a sending mail provider (SMTP/Mailgun/etc.) for notification emails
