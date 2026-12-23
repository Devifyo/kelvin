# Agile Hardware Development page — phases and tasks (2026-12-22)

Client: Kevin Thompson. Approved 2026-12-09. Estimate given: **12–14 working days**, including
development, testing, deployment and one round of revisions.

Brief: `AgileHardwareDevelopmentPages (1).docx` (project root).
Branch: **`pre-main`** (client work). `new-design` is a separate redesign and stays untouched.

## What Kevin asked for

| # | Client request |
|---|---|
| R1 | Home page intro "Agile Hardware Development: An Adapted Approach", just before the client logos |
| R2 | New Agile Hardware Development page with the full text of his document |
| R3 | Menu link to the new page, just before Client List |
| R4 | Edit the page in Admin by importing or pasting from Word |
| R5 | Images and diagrams in the editor, including SVG |
| R6 | Captions, alt text, image size and alignment |
| R7 | Easy links to papers, case studies and other site pages |
| R8 | One H1, then H2 and H3 headings |
| R9 | SEO title, meta description, canonical URL, structured data like the Blog pages |
| R10 | Page in the XML sitemap |
| R11 | Links from the document: 3 publications, Resource Library, Consulting & Training, Schedule a Consultation (→ Contact page) |
| R12 | Responsive design, testing, deployment, one round of revisions |

---

## Phase 1 — Setup (0.5 day)

- [x] Fix staging so Word import works (add PHP zip extension to the app container).
- [x] Fix staging admin login on kevin.devifyo.com (new cookie domain in the app container).
- [x] Confirm the full test suite passes on `pre-main` (150/150; `tests/TestCase.php` now pins APP_ENV=testing).
- [x] Copy the 3 publications from production to staging (2 entries imported 2026-12-22 from a
      production `papers` export; backup of the old staging rows in `/root/two-papers-import/`).

**Done when:** Admin login and Word import both work on staging.

## Phase 2 — New page and menu link (R2, R3, R8) — 2 days

- [x] Create the database table for the page: body, SEO fields, share image, published switch
      (`agile_hardware_page_contents`, single row, starts unpublished).
      The hero (kicker, H1 title, subtitle) is stored in `page_headers` under `agile-hardware`,
      like the Contact page, and will be edited from the page's own Admin screen (Phase 3).
- [x] Create the page at `/agile-hardware-development` (route `agile-hardware`). Visitors get a 404
      until it is published; signed-in admins see a draft preview marked noindex.
- [x] Design the page: hero, author line, body text, lists, tables, `content-button` style for
      buttons, author box, reading progress bar, and an "On this page" list built from the H2s
      (sticky sidebar on wide screens, collapsible box on tablets and phones).
- [x] Make it look right on desktop, tablet and mobile (checked at 390, 820, 1101–1920px; no
      horizontal scrolling).
- [x] Add "Agile Hardware Development" to the top menu just before Client List (only shown once
      the page is published).
- [x] Add the same link to the mobile menu and the footer.
- [x] Check the top menu still fits on one line: full label from 1300px, "Agile Hardware" from
      1161–1299px, burger menu at 1160px and below (was 1100px). `main.css` now has a version
      parameter so browsers pick up the change.
- [x] Make sure the page has exactly one H1 (the title). Any H1 inside the body becomes H2.
- [x] Tests: `tests/Feature/AgileHardwarePageTest.php` (18 tests). Full suite 168/168.

Notes for later phases:
- Phase 3: Word import shifts headings down one level (Word H1→H2, H2→H3). For this page Kevin's
  Word H2 sections must stay H2, so the page's editor needs to keep his levels.
- Phase 8: in Kevin's document the last five Consulting bullets are nested under "Agile
  transformation planning and implementation" (a missing line break in the Word file). Fix the
  content or confirm with Kevin.
- Staging has Kevin's text loaded and the page published, for review. Production starts
  unpublished.

**Done when:** the page opens from the menu and shows on all screen sizes.

## Phase 3 — Admin editing with Word (R4, R8) — 2.5 days

- [x] Add "Agile Hardware Page" to the Admin menu (Main Page Settings, after About Page).
      Route `admin.agile-hardware-page`, component `App\Livewire\Admin\AgileHardwarePage`.
- [x] Build the Admin screen: **Page Header** tab (label, title (required — the H1), italic part,
      subtitle, live preview, restore original wording) and **Page Text** tab (full-text editor).
- [x] Add the **Import from Word** button to the editor (same as Resource Library and Blog).
- [x] Keep headings, lists, tables, bold/italic and links when importing or pasting from Word.
- [x] Clean Word clutter automatically on save (`WordHtmlCleaner`).
- [x] Put headings in order (`App\Support\HeadingNormalizer`), on import and on save: opening
      headings that repeat the page title/subtitle are dropped, and levels shift so the highest is
      H2 (Kevin's Word Heading 2 sections → H2, Heading 3 → H3).
- [x] Limit the heading menu to H2, H3 and H4, so the title stays the only H1.
- [x] **Publish / Unpublish** button (immediate, SweetAlert confirm; cannot publish without text)
      and "View live page" / "Preview draft" link.
- [x] Warn before leaving with unsaved changes (SweetAlert for links; the browser's own prompt on
      reload/close, which no page can replace).
- [x] Tests: `tests/Feature/AgileHardwareAdminTest.php` (13), `tests/Unit/HeadingNormalizerTest.php`
      (10). Full suite 191/191. Browser run: login → edit → leave warning → required title →
      import → save → public page → unpublish (404, menu hidden) → publish.

**Resolved 2026-12-22 (staging):** new TinyMCE key applied; staging editors are editable.
Production still needs a key approved for `kevinthompsonphd.com` (the new key is not).

~~**Blocker found:**~~ staging's TinyMCE Cloud key is approved only for `kevin.devifyo.cloud`, so every
editor in staging Admin is **read-only** (you cannot type; Import from Word still fills it). The
same key is also read-only on `kevinthompsonphd.com`. Fix: add `kevin.devifyo.com` (and check
`kevinthompsonphd.com`) under Approved Domains at tiny.cloud, or check which key production uses.

## Phase 4 — Images and diagrams (R5, R6) — 2 days

- [x] Allow image upload in the editor: SVG, PNG, JPG, GIF, WebP
      (`App\Http\Controllers\Admin\EditorImageController`, route `admin.tinymce.upload`).
- [x] Clean SVG files on upload so they cannot carry harmful scripts (`enshrined/svg-sanitize`:
      scripts, event handlers, `javascript:` links, remote references and embedded HTML removed;
      files that are not valid SVG are refused). Bitmap pictures must really decode as
      PNG/JPG/GIF/WebP and are stored under the extension their content calls for.
- [x] Add **captions** under images (`<figure class="image"><img><figcaption>`): "Show caption" in
      the picture dialog, or the **Caption** button on a selected picture.
- [x] Add **alt text** for every image: field in the picture dialog ("Alt text & size" button);
      pictures without alt text are outlined in red in the editor.
- [x] Add **width and height** controls (picture dialog, proportions locked; or drag a corner).
- [x] Add **alignment**: left, centre, right, full width — toolbar on the selected picture; stored
      as a class on the `<img>` (`img-left`, `img-right`, `img-full`; none = centred).
- [x] Style images, diagrams and captions on the public page, including on mobile (wrapped
      pictures become full-width blocks under 640px). Styles live in `blog-view.css`, mirrored in
      `css/admin/editor-content.css` so the editor shows what the page shows.
- [x] Give the Resource Library and Blog editors the same image features (shared
      `public/js/admin/editor-images.js`: `KevinEditor.images()` + `KevinEditor.setup()`).
- [x] Tests: `tests/Feature/EditorImageUploadTest.php` (9). Full suite 200/200. Browser run on all
      three editors.

Notes:
- New composer package → production deploy needs `composer install`.
- Word import: Word stores an SVG picture with a PNG copy, and the importer uses the PNG. To get a
  sharp SVG diagram, upload the SVG with the picture button after importing.

## Phase 5 — Links (R7, R11) — 1 day

- [x] Add a **link picker** to the editor listing site pages, Resource Library items (summary and
      HTML versions) and blog posts.
- [x] Link the 3 publications to their HTML pages:
  - Agile Processes for Hardware Development
  - Eleven Lessons Learned about Agile Hardware Development
  - Common Pathologies in Hardware Product Development: And What to Do About Them
- [x] Link "Explore Papers, Case Studies, and Presentations" to the Resource Library.
- [x] Link "Explore Consulting and Training Services" and "Learn More About Consulting and Training"
      to the Consulting & Training page.
- [x] Make "Schedule a Consultation" a button that opens the Contact page.


**Done 2026-12-22.** Notes:
- Link dialog in all three editors has a **Link list** (Site pages, Resource Library incl. "— full
  text" entries, Blog posts, Training classes) served by `Admin\LinkListController`
  (`admin.link-list`), and **Class → Button** (`a.content-button`, styled in `blog-view.css`).
  Addresses are site-root paths, so text written on staging works unchanged on production.
- **Notes link themselves.** `App\Support\HyperlinkNoteLinker` turns "Link text [Hyperlink …]"
  paragraphs into links on Word import and on save of this page (publication notes are matched to
  the Resource Library by title: full-text page if it has one, else the summary page; a note that
  cannot be matched is left as it is). So importing Kevin's Word file on production gives the same
  7 links with no hand work — **provided the 3 publications exist and are active there first**.
- Kevin's notes say the 3 publications link to "its Resource Library page"; they point at the
  full-text (`/read`) pages as planned here. Switching to the summary pages is a pick from the
  same list — confirm with Kevin in Phase 8.
- **The page text ships with the code.** `database/content/agile-hardware-development.html` holds
  Kevin's text (with his notes); migration `2026_12_22_000002_fill_agile_hardware_page_text` puts
  it into the page **only when the page is empty**, linking the notes against that server's
  Resource Library. It never overwrites saved text and never publishes. So `migrate` on production
  fills the page — no Word import to remember. **Phase 8: after the final content fixes on staging,
  refresh this file from the staging text** (it is the copy production receives).
- A note whose publication is missing is never shown to visitors; the link appears by itself once
  the publication is added.
- In a narrow browser window the Link list sub-menu is kept readable and on screen
  (`layouts/admin.blade.php` + `editor-images.js`).
- Fixed in passing: a blog post with no excerpt and no meta description left a Blade section open
  (`blog-show.blade.php`); it now falls back to the layout's default description cleanly.

**Done when:** every `[Hyperlink …]` note in Kevin's document is a working link.

## Phase 6 — Home page intro (R1) — 1 day

- [x] Add the "Agile Hardware Development: An Adapted Approach" section just before the client logos.
- [x] Use an H2 heading (the home page already has its H1).
- [x] Link "Resource Library" to the Resource Library page.
- [x] Link "My consulting approach" to the new Agile Hardware Development page.
- [x] Add a new tab in Admin → Welcome Page to edit the section and switch it on or off.


**Done 2026-12-22.** Notes:
- Section partial `landing-pages/partials/agile-hardware-intro.blade.php`, included in
  `welcome.blade.php` right before `trusted-by` and reused by the admin live preview.
- Admin → Welcome Page → **Agile Hardware** tab: on/off, optional kicker (empty by default —
  Kevin's document has none), heading (regular + italic part), text in a small editor
  (bold, italic, lists, links with the site Link list). Headings are not allowed in the text.
- Fields `ahd_*` on `welcome_page_contents`; text columns stay NULL until edited and fall back to
  Kevin's wording in `WelcomePageContent` (so production shows the section right after `migrate`,
  nothing to enter). Clearing the text restores the original wording.
- While the Agile Hardware Development page is unpublished, "My consulting approach" is shown as
  plain words (no link to a 404); the link appears by itself when the page is published.

**Done when:** the section shows on the home page and Kevin can edit it in Admin.

## Phase 7 — SEO (R9, R10) — 1 day

- [x] Add an **SEO** tab in Admin: SEO title, meta description (with a Google preview), share image.
- [x] Page title and meta description in the page head.
- [x] Canonical URL.
- [x] Structured data like the Blog pages: author and publisher as Kevin, breadcrumbs, last updated date.
- [x] Add the page to the XML sitemap.
- [x] Add the page to llms.txt for AI search engines.
- [x] Update the project SEO notes (`seo.md`, `CLAUDE.md`).


**Done 2026-12-22.** Notes:
- Admin → Agile Hardware Page → **SEO** tab: SEO title and meta description with counters and a
  live Google preview, share image upload (JPG/PNG/WebP ≤ 4 MB, resized to 1200 px wide). All
  optional; empty = "Agile Hardware Development | Kevin Thompson, Ph.D." and a built-in description.
- `Article` + `BreadcrumbList` JSON-LD and `article:*` metas mirror the blog pages; `og:type`
  is `article`. Canonical comes from the layout.
- `sitemap.xml` and `llms.txt` list the page only while it is published; publishing, unpublishing
  or saving regenerates both.
- Not done here: Google's online Rich Results Test needs a public URL Google can fetch — run it on
  production after launch (in `manual-followups.md`). Locally the JSON-LD is checked by tests.
- Seen, not changed: `llms.txt` shows `&amp;nbsp;` inside one Resource Library description (old
  entity handling in `seo/llms.blade.php`).

**Done when:** the page passes the Google rich results test and appears in the sitemap.

## Phase 8 — Load content and test (R12) — 2 days

- [x] Import Kevin's document through the new Admin screen.
- [x] Check every heading level matches his document (H1, H2, H3).
- [x] Write automated tests: page loads, one H1, SEO tags, structured data, sitemap, menu order,
      home intro, Admin save, SVG cleaning, image upload.
- [x] Test in a browser: Word import with a PNG and an SVG diagram, captions, alignment, mobile.
- [x] Compare SEO before and after on the home page and existing pages (nothing else should change).
- [x] Run the full test suite and the CLAUDE.md pre-release checks.

- [x] Make the **client guide PDF** for Kevin (marked screenshots, see "Client guide" at the end of
      this file) and give it to Sunil to hand over.


**Done 2026-12-22.** Results:
- **Content:** a fresh import of Kevin's Word file through the admin gives exactly the live staging
  text — 5 sections (H2), 16 subsections (H3), all 114 paragraphs, 7 links, the consultation button,
  no `[Hyperlink …]` text left. The shipped copy in `database/content/` produces the same text, so
  nothing needed refreshing.
- **Nested Consulting bullets:** they are nested in Kevin's Word file itself (list level 2 under
  "Agile transformation planning and implementation") and read sensibly that way, so the page
  follows his document. Ask Kevin in Phase 9 whether that is what he meant.
- **Automated tests:** 228 passing; every item in the list above is covered (one H1, SEO tags,
  structured data, sitemap / llms.txt, menu order, home intro, admin save, SVG cleaning, uploads).
- **Browser:** Word import with a picture, table and link; SVG and PNG upload; caption, alignment,
  size, alt text; saved page checked on desktop and phone — all pass on the final code. Test
  pictures removed and Kevin's text restored afterwards.
- **SEO before / after:** 20 existing URLs rendered with the code from before this project and with
  the current code on the same data. Title, description, canonical, robots, Open Graph, JSON-LD
  and headings are identical everywhere; the only differences are the new menu / footer link and
  the new H2 section on the home page.
- **Pre-release checks:** one H1 on every main page, no hardcoded domains, committed sitemap valid.
- **Client guide:** `tasks/client-guide/Agile-Hardware-Development-Page-Guide.pdf` (20 pages, 16
  marked screenshots). Rebuild with `capture.py` (takes the screenshots from a running site) then
  `build.py`; run both again on production after launch if Kevin wants his own domain in the
  pictures.

**Done when:** all tests pass and the page is ready for Kevin.

## Phase 9 — Kevin's review, revisions and deploy (R12) — 2 days

- [ ] Send Kevin the staging link and a short how-to (Word import, diagrams, captions, links).
- [ ] Make one round of changes from his feedback.
- [x] Merge `pre-main` into `main`.
- [ ] On production (`srv1635870`, `/var/www/kelvin`, native PHP, no Docker):
  - [x] **PHP zip extension:** `php -m | grep -i zip`. If missing: `apt install php8.3-zip`
        (match `php -v`), then restart php-fpm. Import from Word does not work without it.
  - [x] `git pull` on `main`; **`composer install --no-dev -o`** (required: Phase 4 added
        `enshrined/svg-sanitize`).
  - [x] `php artisan migrate --force`
  - [x] `php artisan seo:generate`
  - [x] `php artisan optimize:clear`
  - [ ] TinyMCE account: `kevinthompsonphd.com` is in Approved Domains.
  - [ ] Admin login and Import from Word work on production.
  - [ ] Upload an SVG and a PNG in Admin → Agile Hardware Page; try the Caption button on and off.
  - [ ] The page starts unpublished on production: add the text, then click Publish.
- [ ] Tell Kevin: Word import brings in an SVG picture as its PNG copy; for a sharp SVG diagram,
      upload the SVG with the picture button after importing.
- [ ] If an old blog post's pictures look broken, check for `../storage` paths (the Blog editor
      now writes `/storage/...`; existing posts were not changed).
- [ ] Check the live page, the menu, the home intro and the sitemap on kevinthompsonphd.com.
- [ ] Ask Kevin to re-submit the sitemap in Google Search Console.

**Deployed 2026-12-23** (commit 0abd11c) at Sunil's request, before Kevin's review: code, composer,
migrations and SEO files are done on production and all checks passed (new page 404 while
unpublished, 14,431 chars, 7 links). Still open: TinyMCE domain check, publishing the page in the
admin, the upload / caption test, and Kevin's review.

**Done when:** everything is live on kevinthompsonphd.com.

---

## Schedule

| Phase | Work | Days |
|---|---|---|
| 1 | Setup | 0.5 |
| 2 | New page and menu link | 2 |
| 3 | Admin editing with Word | 2.5 |
| 4 | Images and diagrams | 2 |
| 5 | Links | 1 |
| 6 | Home page intro | 1 |
| 7 | SEO | 1 |
| 8 | Load content and test | 2 |
| 9 | Review, revisions and deploy | 2 |
| | **Total** | **14** |

## Open items

- TinyMCE Cloud: confirm production's key is approved for `kevinthompsonphd.com` (staging is fixed).

- ~~Approval to rebuild the staging app container (Phase 1).~~ Done 2026-12-22.
- Production content: Kevin imports the document in production Admin, or the staging copy ships as is.

---

## Client guide (PDF for Kevin, handed over when Phase 8 is completed)

Sunil asked on 2026-12-22 for a PDF that shows Kevin where every new feature is, **with
screenshots and a mark on each one** (box / arrow / number on the exact button, tab or field).
Plain language, no technical terms. **Timing (Sunil, 2026-12-22): build it as the last step of
Phase 8 and hand it to Kevin then**, with screenshots from staging. Keep this list current as phases finish — it is the
contents page of that PDF.

| # | Feature | Where Kevin finds it | Added in |
|---|---|---|---|
| 1 | The new page | Public site → menu **Agile Hardware Development** (before Client List), also in the footer | Phase 2 |
| 2 | "On this page" list of sections | New page, left side (top of the page on phones) | Phase 2 |
| 3 | Edit the page header (small label, title, subtitle) | Admin → **Agile Hardware Page** → **Page Header** tab | Phase 3 |
| 4 | Edit the page text; add, remove or change sections | Admin → Agile Hardware Page → **Page Text** tab (Heading 2 = section, Heading 3 = subsection) | Phase 3 |
| 5 | Bring in a Word document | Page Text tab → **Import from Word** button | Phase 3 |
| 6 | Publish / unpublish, and preview before publishing | Admin → Agile Hardware Page → **Publish / Unpublish** and **View Live Page** buttons at the top | Phase 3 |
| 7 | Add a picture or diagram (PNG, JPG, SVG) | Any editor → picture button in the toolbar, or paste / drag in | Phase 4 |
| 8 | Position a picture, set its size, add a caption and alt text | Click the picture → small toolbar: Left, Centred, Right, Full width, Caption, Edit | Phase 4 |
| 9 | Link to a page of the site | Any editor → select words → link button → **Link list** | Phase 5 |
| 10 | Make a link a button (e.g. Schedule a Consultation) | Link dialog → **Class** → Button | Phase 5 |
| 11 | "[Hyperlink …]" notes in a Word file become links by themselves | Happens on Import from Word and on Save of the Agile Hardware page | Phase 5 |
| 12 | Home page section "Agile Hardware Development: An Adapted Approach" | Public home page, just above the client logos | Phase 6 |
| 13 | Edit that home section or switch it off | Admin → **Welcome Page** → **Agile Hardware** tab | Phase 6 |
| 14 | How the page looks in Google: title and description, with a preview | Admin → Agile Hardware Page → **SEO** tab | Phase 7 |
| 15 | Picture shown when the page link is shared (LinkedIn, Facebook, messages) | Admin → Agile Hardware Page → SEO tab → **Share image** | Phase 7 |

Features 7–10 also work in Admin → Resource Library (Full Text tab) and Admin → Blog Posts.

