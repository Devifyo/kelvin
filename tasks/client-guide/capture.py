"""Takes the marked-up screenshots for the client guide (see build.py).

    GUIDE_URL=https://staging.example GUIDE_EMAIL=... GUIDE_PASSWORD=... python capture.py <sample-picture.svg>

Nothing is saved on the site: pictures and links are only placed in the editor for the
screenshot. The sample picture is uploaded to the editor's picture folder, though —
delete it afterwards.
"""
import os, sys
from pathlib import Path
from playwright.sync_api import sync_playwright

B = os.environ["GUIDE_URL"].rstrip("/"); EMAIL = os.environ["GUIDE_EMAIL"]; PASSWORD = os.environ["GUIDE_PASSWORD"]
SAMPLE = sys.argv[1]
OUT = Path(__file__).parent / "shots"; OUT.mkdir(exist_ok=True)
W, H = 1360, 860

MARK_JS = """(marks) => {
  document.querySelectorAll('.kg-mark').forEach(n => n.remove());
  for (const m of marks) {
    const pad = m.pad ?? 5;
    const box = document.createElement('div'); box.className = 'kg-mark';
    box.style.cssText = `position:fixed;z-index:2147483647;pointer-events:none;left:${m.x - pad}px;top:${m.y - pad}px;width:${m.w + pad * 2}px;height:${m.h + pad * 2}px;border:3px solid #e11d48;border-radius:8px;box-shadow:0 0 0 3px rgba(255,255,255,.85), 0 2px 10px rgba(225,29,72,.35);box-sizing:border-box;`;
    const n = document.createElement('div'); n.className = 'kg-mark'; n.textContent = m.n;
    const side = m.side || 'tl';
    const bx = side.includes('r') ? m.x + m.w + pad - 14 : m.x - pad - 14, by = side.includes('b') ? m.y + m.h + pad - 14 : m.y - pad - 14;
    n.style.cssText = `position:fixed;z-index:2147483647;pointer-events:none;left:${Math.max(2, bx)}px;top:${Math.max(2, by)}px;width:28px;height:28px;border-radius:50%;background:#e11d48;color:#fff;font:700 15px/28px -apple-system,Segoe UI,Arial,sans-serif;text-align:center;box-shadow:0 0 0 2px #fff, 0 2px 6px rgba(0,0,0,.3);`;
    document.body.append(box, n);
  }
}"""

def box(target, n, side="tl", pad=5, dx=0, dy=0):
    b = target if isinstance(target, dict) else target.bounding_box()
    if not b: raise RuntimeError(f"mark {n}: element not visible")
    return {"x": b["x"] + dx, "y": b["y"] + dy, "w": b["width"], "h": b["height"], "n": n, "side": side, "pad": pad}

def shot(pg, name, marks, clip=None):
    pg.evaluate(MARK_JS, marks); pg.wait_for_timeout(150)
    pg.screenshot(path=str(OUT / f"{name}.png"), clip=clip)
    pg.evaluate("document.querySelectorAll('.kg-mark').forEach(n => n.remove())")
    print("shot", name, flush=True)

def around(pg, selectors, pad=70, min_w=760):
    """A clip rectangle around the given elements, so a pop-up box fills the picture."""
    bs = [b for sel in selectors for b in [pg.locator(sel).first.bounding_box()] if b]
    vp = pg.viewport_size
    x0 = min(b["x"] for b in bs) - pad; y0 = min(b["y"] for b in bs) - pad
    x1 = max(b["x"] + b["width"] for b in bs) + pad; y1 = max(b["y"] + b["height"] for b in bs) + pad
    if x1 - x0 < min_w: c = (x0 + x1) / 2; x0, x1 = c - min_w / 2, c + min_w / 2
    x0 = max(0, x0); y0 = max(0, y0); x1 = min(vp["width"], x1); y1 = min(vp["height"], y1)
    return {"x": x0, "y": y0, "width": x1 - x0, "height": y1 - y0}

def no_banner(pg):
    pg.evaluate("document.querySelectorAll('[class*=cookie], [id*=cookie]').forEach(n => n.remove())")

with sync_playwright() as p:
    br = p.chromium.launch()
    ctx = br.new_context(viewport={"width": W, "height": H}, device_scale_factor=1.5)
    pg = ctx.new_page()

    # ── 1. the public page ──
    pg.goto(B + "/agile-hardware-development"); pg.wait_for_load_state("networkidle"); no_banner(pg)
    shot(pg, "01-page-top", [box(pg.locator("a[href$='/agile-hardware-development']:visible").first, 1, "bl")], clip={"x": 0, "y": 0, "width": W, "height": 520})
    pg.evaluate("window.scrollTo(0, document.querySelector('.ahd-section').offsetTop - 90)"); pg.wait_for_timeout(700)
    shot(pg, "02-page-toc", [box(pg.locator(".ahd-toc-side"), 1, "tr")], clip={"x": 0, "y": 60, "width": W, "height": 620})
    pg.evaluate("document.querySelector('.rich-content a.content-button').scrollIntoView({block: 'center'})"); pg.wait_for_timeout(700)
    b = pg.locator(".rich-content a.content-button").bounding_box()
    shot(pg, "03-page-button", [box(pg.locator(".rich-content a.content-button"), 1, "tr")], clip={"x": 0, "y": max(0, b["y"] - 250), "width": W, "height": 420})

    # ── 2. the home page section ──
    pg.goto(B + "/"); pg.wait_for_load_state("networkidle"); no_banner(pg)
    pg.evaluate("window.scrollTo(0, document.querySelector('#agile-hardware-intro').offsetTop - 70)"); pg.wait_for_timeout(1200)
    shot(pg, "04-home-section", [box(pg.locator("#agile-hardware-intro h2"), 1, "tl"), box(pg.locator("#agile-hardware-intro .ah-intro-body a").nth(0), 2, "tl", 3), box(pg.locator("#agile-hardware-intro .ah-intro-body a").nth(1), 3, "tr", 3)], clip={"x": 0, "y": 60, "width": W, "height": 760})

    # ── admin ──
    AH = 1040                                   # admin screens: taller window, so Save is in view
    pg.set_viewport_size({"width": W, "height": AH})
    pg.goto(B + "/login"); pg.fill('input[name="email"]', EMAIL); pg.fill('input[name="password"]', PASSWORD); pg.click('button[type="submit"]'); pg.wait_for_load_state("networkidle")
    pg.goto(B + "/admin/agile-hardware-page"); pg.wait_for_load_state("networkidle"); pg.wait_for_timeout(800)
    side = pg.locator(".admin-sidebar a[href$='/admin/agile-hardware-page']")
    top_btns = pg.locator(".ahp-status-actions, .ahp-actions").first
    shot(pg, "05-admin-open", [box(side, 1, "tr"), box(pg.locator(".ahp-tabs"), 2, "tr"), box(top_btns, 3, "bl")], clip={"x": 0, "y": 0, "width": W, "height": 640})
    shot(pg, "06-header-tab", [box(pg.locator(".ahp-preview"), 1, "tr"), box(pg.locator("#ahp-kicker"), 2, "tr"), box(pg.locator("#ahp-title"), 3, "tl"), box(pg.locator("#ahp-title-em"), 4, "tr"), box(pg.locator("#ahp-subtitle"), 5, "tr"), box(pg.locator(".ahp-save-btn"), 6, "tl")], clip={"x": 280, "y": 0, "width": W - 280, "height": AH})

    # Page Text tab
    pg.click(".ahp-tab:has-text('Page Text')"); pg.wait_for_timeout(5000)
    top = "window.scrollTo(0, window.scrollY + document.querySelector('[data-word-import]').getBoundingClientRect().top - 105)"
    pg.evaluate(top); pg.wait_for_timeout(500)
    tb = lambda label: pg.locator(f".tox-editor-header button[aria-label^='{label}']:visible").first
    shot(pg, "07-text-tab", [box(pg.locator("[data-word-import]"), 1, "tl"), box(pg.locator(".tox-editor-header .tox-tbtn--bespoke:visible").first, 2, "bl"), box(tb("Insert/edit link"), 3, "bl"), box(tb("Insert/edit image"), 4, "br"), box(pg.locator(".ahp-save-btn"), 5, "tl")], clip={"x": 280, "y": 0, "width": W - 280, "height": AH})

    # block-format menu open
    pg.locator(".tox-editor-header .tox-tbtn--bespoke:visible").first.click(); pg.wait_for_timeout(500)
    shot(pg, "08-headings-menu", [box(pg.locator(".tox-menu"), 1, "tr")], clip={"x": 280, "y": 0, "width": W - 280, "height": 560})
    pg.keyboard.press("Escape")

    # picture: place the sample in the editor (not saved)
    ed = "tinymce.get()[0]"
    pg.evaluate(f"() => {{ const e={ed}; const p=e.getBody().querySelectorAll('p')[1]; e.selection.select(p, true); e.selection.collapse(false); e.focus(); }}")
    tb("Insert/edit image").click(); pg.wait_for_timeout(700)
    pg.click(".tox-dialog .tox-tab:has-text('Upload')"); pg.wait_for_timeout(400)
    shot(pg, "09-picture-dialog", [box(pg.locator(".tox-dialog .tox-dropzone"), 1, "tl")], clip=around(pg, [".tox-dialog"]))
    with pg.expect_file_chooser() as fc: pg.click(".tox-dialog .tox-dropzone button")
    fc.value.set_files(SAMPLE); pg.wait_for_timeout(3500)
    print("uploaded sample:", pg.input_value(".tox-dialog input[type='url']"), flush=True)
    pg.fill(".tox-dialog input[type='text'] >> nth=0", "Plan, Build, Test, Learn cycle")
    pg.click(".tox-dialog label:has-text('Show caption')")
    shot(pg, "10-picture-details", [box(pg.locator(".tox-dialog .tox-form__group:has(label:has-text('Alternative description'))"), 1, "tr"), box(pg.locator(".tox-dialog .tox-form__group:has(label:has-text('Width'))").first, 2, "tr"), box(pg.locator(".tox-dialog label:has-text('Show caption')"), 3, "tr")], clip=around(pg, [".tox-dialog"]))
    pg.click(".tox-dialog button:has-text('Save')"); pg.wait_for_timeout(900)
    pg.evaluate(f"() => {{ const e={ed}; const c=e.getBody().querySelector('figcaption'); c.textContent='Figure 1: The hardware Sprint cycle'; const f=e.getBody().querySelector('figure.image'); f.scrollIntoView({{block:'center'}}); e.selection.select(f); e.nodeChanged(); }}"); pg.wait_for_timeout(1200)
    pg.evaluate(top); pg.wait_for_timeout(600)
    pg.evaluate(f"() => {{ const e={ed}; const f=e.getBody().querySelector('figure.image'); f.scrollIntoView({{block:'center'}}); e.selection.select(f); e.nodeChanged(); }}"); pg.wait_for_timeout(1200)
    frame = pg.locator(".tox-edit-area__iframe").bounding_box()
    fig = pg.evaluate(f"() => {{ const r={ed}.getBody().querySelector('figure.image').getBoundingClientRect(); return {{x:r.x,y:r.y,width:r.width,height:r.height}}; }}")
    fig = {"x": fig["x"] + frame["x"], "y": fig["y"] + frame["y"], "width": fig["width"], "height": fig["height"]}
    shot(pg, "11-picture-toolbar", [box(pg.locator(".tox-pop"), 1, "tr"), box(fig, 2, "br")], clip={"x": 280, "y": 0, "width": W - 280, "height": AH})

    # link dialog with the list open
    pg.evaluate(f"() => {{ const e={ed}; const p=e.getBody().querySelectorAll('p')[3]; p.scrollIntoView({{block:'center'}}); const t=p.firstChild; const r=e.dom.createRng(); r.setStart(t,0); r.setEnd(t,Math.min(24,t.length)); e.selection.setRng(r); e.focus(); e.execCommand('mceLink'); }}"); pg.wait_for_timeout(1000)
    grp = lambda label: pg.locator(f".tox-dialog .tox-form__group:has(label:has-text('{label}'))")
    half = {"x": 280, "y": 0, "width": W - 280, "height": 760}
    shot(pg, "12-link-dialog", [box(grp("Link list"), 1, "tr"), box(grp("Class"), 2, "tr")], clip=around(pg, [".tox-dialog"]))
    grp("Link list").locator("button").click(); pg.wait_for_timeout(400)
    pg.hover(".tox-menu .tox-collection__item:has-text('Resource Library')"); pg.wait_for_timeout(700)
    shot(pg, "12b-link-list", [box(pg.locator(".tox-menu").nth(0), 1, "bl"), box(pg.locator(".tox-menu").nth(1), 2, "tl")], clip=around(pg, [".tox-dialog", ".tox-menu >> nth=0", ".tox-menu >> nth=1"], pad=40))
    pg.keyboard.press("Escape"); pg.keyboard.press("Escape"); pg.wait_for_timeout(300)
    if pg.locator(".tox-dialog").is_visible(): pg.click(".tox-dialog button:has-text('Cancel')")

    # SEO tab
    pg.evaluate("window.scrollTo(0, 0)"); pg.click(".ahp-tab:has-text('SEO')"); pg.wait_for_timeout(700)
    pg.evaluate("document.querySelector('.ahp-serp').scrollIntoView({block: 'start'}); window.scrollBy(0, -150)"); pg.wait_for_timeout(500)
    shot(pg, "13-seo-tab", [box(pg.locator(".ahp-serp"), 1, "tr"), box(pg.locator("#ahp-meta-title"), 2, "tr"), box(pg.locator("#ahp-meta-desc"), 3, "tr"), box(pg.locator(".ahp-share"), 4, "tr")], clip={"x": 280, "y": 0, "width": W - 280, "height": AH})

    # leave without saving (the page asks first — this is a fresh page load, no prompt handling needed)
    pg2 = ctx.new_page(); pg2.set_viewport_size({"width": W, "height": AH})
    pg2.goto(B + "/admin/welcome-page"); pg2.wait_for_load_state("networkidle")
    pg2.click(".wps-tab:has-text('Agile Hardware')"); pg2.wait_for_timeout(4500)
    w = lambda sel: pg2.locator(sel)
    shot(pg2, "14-welcome-tab", [box(w(".admin-sidebar a[href$='/admin/welcome-page']"), 1, "tr"), box(w(".wps-tab:has-text('Agile Hardware')"), 2, "tr"),
        box(w("input[wire\\:model\\.live='ahd_enabled']").locator("xpath=.."), 3, "tr"), box(w(".wps-grid-2:has(input[wire\\:model\\.live\\.debounce\\.500ms='ahd_title'])"), 4, "tr"),
        box(w(".tox-tinymce"), 5, "tr"), box(w(".wps-save-btn"), 6, "tl"), box(w(".wps-preview-scroll section.ah-intro"), 7, "tl", 0)])

    # Resource Library: same picture and link buttons
    pg3 = ctx.new_page(); pg3.set_viewport_size({"width": W, "height": 900}); pg3.goto(B + "/admin/papers"); pg3.wait_for_load_state("networkidle")
    pg3.click("button.btn-create"); pg3.wait_for_timeout(1500)
    pg3.check('input[wire\\:model\\.live="resource_type"][value="document"]', force=True); pg3.wait_for_timeout(1500)
    pg3.click('button.rl-tab:has-text("Full Text (HTML)")'); pg3.wait_for_timeout(5000)
    t3 = lambda label: pg3.locator(f".tox-editor-header button[aria-label^='{label}']:visible").first
    shot(pg3, "16-resource-library", [box(pg3.locator('button.rl-tab:has-text("Full Text (HTML)")'), 1, "tr"), box(t3("Insert/edit link"), 2, "bl"), box(t3("Insert/edit image"), 3, "br")])
    br.close()
