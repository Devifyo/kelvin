"""Builds the client guide PDF from the screenshots in shots/ (made by capture.py).

    python build.py            ->  Agile-Hardware-Development-Page-Guide.pdf

Written for the client (Dr. Kevin Thompson): plain language, no technical terms.
Each numbered step refers to the red number on the screenshot above it.
"""
import base64, html, io
from pathlib import Path
from PIL import Image
from playwright.sync_api import sync_playwright

HERE = Path(__file__).parent
OUT = HERE / "Agile-Hardware-Development-Page-Guide.pdf"

def img(name):
    im = Image.open(HERE / "shots" / f"{name}.png").convert("RGB")
    buf = io.BytesIO(); im.save(buf, "JPEG", quality=86, optimize=True)
    return f'<img src="data:image/jpeg;base64,{base64.b64encode(buf.getvalue()).decode()}" alt="">'

def steps(items):
    return '<ol class="steps">' + "".join(f'<li><span class="n">{i}</span><div>{t}</div></li>' for i, t in enumerate(items, 1)) + "</ol>"

def section(num, title, intro, shot=None, items=None, after="", cls=""):
    return (f'<section class="topic {cls}"><h2><span class="num">{num}</span>{title}</h2><p class="intro">{intro}</p>'
            + (f'<figure>{img(shot)}</figure>' if shot else "") + (steps(items) if items else "") + after + "</section>")

def note(title, body): return f'<div class="note"><strong>{title}</strong> {body}</div>'
def part(label, title, text): return f'<section class="part"><div class="part-label">{label}</div><h1>{title}</h1><p>{text}</p></section>'

T = []
T.append(part("Part 1", "What your visitors see", "Four things are new on the public website."))
T.append(section(1, "The new page and its menu link",
    "Your site has a new page, <b>Agile Hardware Development</b>. Visitors reach it from the main menu.",
    "01-page-top", ["The menu link sits just before <b>Client List</b>. On a phone it is in the menu that opens from the three lines at the top right, and it is also in the footer of every page."],
    note("Hidden until published.", "The page, the menu link and the footer link all appear together when the page is published, and disappear together if you unpublish it (see section 12).")))
T.append(section(2, "The “On this page” list",
    "Beside the text, visitors see a list of the page's main sections and can jump to any of them.",
    "02-page-toc", ["This list is made for you. Every main section title in your text appears here automatically — you never edit the list itself (see section 7). On a phone it appears at the top of the text as a list that opens when tapped."]))
T.append(section(3, "Links and the consultation button",
    "The page links to your publications, the Resource Library and the Consulting &amp; Training page, and ends with a button.",
    "03-page-button", ["<b>Schedule a Consultation</b> opens your Contact page. Any link in the text can be shown as a button like this one (see section 10)."]))
T.append(section(4, "The new section on your home page",
    "Your home page has a new section, <b>Agile Hardware Development: An Adapted Approach</b>, placed just above the client logos.",
    "04-home-section", ["The section heading.", "<b>Resource Library</b> opens the Resource Library.", "<b>My consulting approach</b> opens the new Agile Hardware Development page."],
    note("To change it:", "see section 13.")))

T.append(part("Part 2", "Changing the Agile Hardware Development page", "Everything about the page is edited on one screen in your admin area. Log in to the admin as usual."))
T.append(section(5, "Opening the page editor",
    "In the admin menu on the left, click <b>Agile Hardware Page</b>.",
    "05-admin-open", ["<b>Agile Hardware Page</b> in the left menu.", "Three tabs: <b>Page Header</b> (the banner at the top), <b>Page Text</b> (everything below it) and <b>SEO</b> (how the page looks in Google).",
     "<b>View Live Page</b> opens the page in a new tab. <b>Unpublish</b> / <b>Publish</b> hides or shows the page on your site."],
    note("Saving.", "Changes on any tab are kept only when you click <b>Save Changes</b> at the bottom. If you try to leave with unsaved changes, you are asked first.")))
T.append(section(6, "The banner at the top of the page (Page Header tab)",
    "The dark banner holds the page's title. You see a preview as you type.",
    "06-header-tab", ["A preview of the banner.", "<b>Label above the title</b> — the small line in capitals. Optional.", "<b>Title</b> — the page's main heading. It is required; the page cannot be saved without one.",
     "<b>Title, italic part</b> — shown in copper italics after the title. Optional.", "<b>Subtitle</b> — the line under the title. Optional.", "<b>Save Changes</b>."],
    "<p class=\"tail\">The link <b>Restore the original header wording</b> under the subtitle puts back the wording the page started with.</p>"))
T.append(section(7, "The page text (Page Text tab)",
    "This is where you change the text of the page: add, remove or rewrite sections, and add pictures and links.",
    "07-text-tab", ["<b>Import from Word</b> — bring in a Word document in one step (see the box below).", "The style of the line you are on: <b>Paragraph</b>, <b>Heading 2</b>, <b>Heading 3</b> or <b>Heading 4</b>.",
     "The <b>link</b> button (section 10).", "The <b>picture</b> button (section 8).", "<b>Save Changes</b>. Nothing changes on your website until you click it."],
    note("Importing from Word.", "Choose your .docx file and the editor fills with its text, headings, lists, tables and pictures. Your Word heading styles become the page's sections. "
         "If the document starts with the page title or subtitle, those lines are left out, because the banner already shows them. "
         "A note such as <i>Schedule a Consultation [Hyperlink button for scheduling a consultation]</i> is turned into a working link or button for you. "
         "Importing replaces the text in the editor, so check it and then click Save Changes.")))
T.append(section("7a", "Adding, removing and renaming sections",
    "Sections are made with heading styles. Click on a line, then pick its style from the list.",
    "08-headings-menu", ["<b>Heading 2</b> is a main section. It appears in the “On this page” list. <b>Heading 3</b> is a subsection inside it. <b>Paragraph</b> is ordinary text."],
    "<ul class=\"plain\"><li><b>To add a section:</b> type its title on a new line, choose <b>Heading 2</b>, press Enter and write the text under it.</li>"
    "<li><b>To remove a section:</b> select its heading and its text, and delete them.</li>"
    "<li><b>To rename a section:</b> click in the heading and retype it. The “On this page” list follows.</li></ul>"
    + note("One main heading per page.", "The page title in the banner is the page's only top-level heading, which is what search engines expect. The editor therefore starts at Heading 2 and will not let a second top-level heading in.")))
T.append(section(8, "Adding a picture or diagram",
    "Click where the picture should go, then click the picture button in the toolbar and open the <b>Upload</b> tab.",
    "09-picture-dialog", ["Drop the file here, or click <b>Browse for an image</b>. PNG, JPG, GIF, WebP and SVG files are accepted. You can also paste a picture or drag it straight into the text."]))
T.append(section("8a", "Describing the picture",
    "After the upload, the <b>General</b> tab asks for a few details.",
    "10-picture-details", ["<b>Alternative description</b> — a few words saying what the picture shows. Search engines and screen readers use it. A picture without one is outlined in red in the editor as a reminder.",
     "<b>Width</b> and <b>Height</b> — change one and the other follows. You can also drag a corner of the picture in the editor.", "<b>Show caption</b> — adds a line of text under the picture."],
    "<p class=\"tail\">Click <b>Save</b> in this box to place the picture, then type the caption under it.</p>"))
T.append(section(9, "Positioning a picture",
    "Click a picture in the editor and a small toolbar appears above it.",
    "11-picture-toolbar", ["From left to right: <b>left</b> (text wraps around the picture), <b>centred</b>, <b>right</b> (text wraps), <b>Full width</b>, <b>Caption</b> (add or remove the caption) and <b>Alt text &amp; size</b> (reopen the details box).",
     "The picture with its caption. Click in the caption to change its text."],
    note("On phones", "pictures are always shown one under another at full width, so the text stays readable.")))
T.append(section(10, "Adding a link or a button",
    "Select the words that should become the link, then click the link button in the toolbar.",
    "12-link-dialog", ["<b>Link list</b> — pick a page of your own site instead of typing its address.", "<b>Class</b> — leave it on <b>Text link</b> for an ordinary link, or choose <b>Button</b> to show the link as a copper button, like “Schedule a Consultation”."],
    "<p class=\"tail\">For a page on another website, type or paste its address in <b>URL</b> instead. Click <b>Save</b> in the box to make the link.</p>"))
T.append(section("10a", "Choosing a page from the Link list",
    "The list is grouped, and always shows what is currently on your site.",
    "12b-link-list", ["The groups: <b>Site pages</b>, <b>Resource Library</b>, <b>Blog posts</b> and <b>Training classes</b>.",
     "Every item in the group. In the Resource Library, an item marked <b>— full text</b> opens the web version of that paper; the item without it opens the paper's summary page."]))
T.append(section(11, "How the page looks in Google (SEO tab)",
    "All three fields are optional. Left empty, the page uses its title, a ready-made description and your site's standard picture.",
    "13-seo-tab", ["<b>Google preview</b> — roughly how the page will appear in search results. It updates as you type.", "<b>SEO title</b> — the blue headline in Google and the text on the browser tab. Best under 60 characters; the counter shows where you are.",
     "<b>Meta description</b> — the grey text under the headline. One or two sentences; aim for 120–160 characters.", "<b>Share image</b> — the picture shown when someone shares the page on LinkedIn, Facebook or in a message. A wide picture, 1200 × 630 pixels, works best."],
    "<p class=\"tail\">Click <b>Save Changes</b> to keep them.</p>"))
T.append(section(12, "Publishing and unpublishing",
    "The two buttons at the top right of the editor (marked 3 in section 5) control whether visitors can see the page.",
    None, None,
    "<ul class=\"plain\"><li><b>Publish</b> makes the page live and adds its link to the menu and footer. The page needs saved text before it can be published.</li>"
    "<li><b>Unpublish</b> hides the page from visitors and removes the menu and footer links. Your text is kept, and you can publish again at any time.</li>"
    "<li>While the page is unpublished, <b>you</b> can still open it when logged in, to check it. A banner at the top reminds you that visitors cannot see it.</li>"
    "<li>Search engines are told about the page only while it is published.</li></ul>", "compact"))

T.append(part("Part 3", "Changing the home page section", "The section on the home page has its own tab in the Welcome Page editor."))
T.append(section(13, "The “Agile Hardware” tab of the Welcome Page",
    "In the admin menu, click <b>Welcome Page</b>, then the <b>Agile Hardware</b> tab.",
    "14-welcome-tab", ["<b>Welcome Page</b> in the left menu.", "The <b>Agile Hardware</b> tab.", "<b>Show this section on the homepage</b> — untick it to hide the section, tick it to show it again.",
     "The heading, in two parts: the regular part and the italic part.", "The text. Use the toolbar for bold, italic, lists and links; the link button offers the same Link list as in section 10a.",
     "<b>Save Changes</b>.", "A live preview of the section as you type."],
    note("Good to know.", "There is also an optional small label above the heading (<b>Kicker / Eyebrow</b>); it is empty to begin with. If you clear the text completely and save, the original wording comes back — to hide the section, use the tick box instead."), "short"))

T.append(part("Part 4", "The same tools elsewhere", "The picture and link tools described above also work in two other editors."))
T.append(section(14, "Resource Library and Blog",
    "In <b>Resource Library</b>, open a resource and go to its <b>Full Text (HTML)</b> tab. In <b>Blog Posts</b>, open a post.",
    "16-resource-library", ["The <b>Full Text (HTML)</b> tab of a resource.", "The <b>link</b> button, with the same Link list and Button choice (sections 10 and 10a).", "The <b>picture</b> button, with the same upload, caption and positioning tools (sections 8 and 9)."]))

T.append("""<section class="topic compact"><h2><span class="num">✓</span>Quick reference</h2>
<table class="ref"><thead><tr><th>I want to…</th><th>Where</th></tr></thead><tbody>
<tr><td>Change the page title, label or subtitle</td><td>Agile Hardware Page → Page Header</td></tr>
<tr><td>Change the text, or add / remove a section</td><td>Agile Hardware Page → Page Text</td></tr>
<tr><td>Replace the text with a new Word document</td><td>Agile Hardware Page → Page Text → Import from Word</td></tr>
<tr><td>Add a picture or diagram</td><td>Page Text → picture button</td></tr>
<tr><td>Move a picture, add a caption, change its size</td><td>Click the picture → small toolbar</td></tr>
<tr><td>Link to another page of the site</td><td>Select words → link button → Link list</td></tr>
<tr><td>Turn a link into a button</td><td>Link box → Class → Button</td></tr>
<tr><td>Change the Google title, description or share image</td><td>Agile Hardware Page → SEO</td></tr>
<tr><td>Hide or show the whole page</td><td>Agile Hardware Page → Unpublish / Publish</td></tr>
<tr><td>Change or hide the home page section</td><td>Welcome Page → Agile Hardware</td></tr>
</tbody></table></section>""")

CSS = """
@page { size: Letter; margin: 16mm 15mm 17mm; }
* { box-sizing: border-box; }
body { font-family: 'Helvetica Neue', Helvetica, Arial, 'DejaVu Sans', sans-serif; color: #1f2937; font-size: 10.6pt; line-height: 1.5; margin: 0; }
.cover { height: 232mm; display: flex; flex-direction: column; justify-content: center; page-break-after: always; border-left: 5px solid #b5722a; padding-left: 12mm; }
.cover .k { font-size: 9pt; letter-spacing: .22em; text-transform: uppercase; color: #b5722a; font-weight: 700; margin-bottom: 7mm; }
.cover h1 { font-family: Georgia, 'DejaVu Serif', serif; font-size: 33pt; line-height: 1.12; color: #1a2332; margin: 0 0 6mm; font-weight: 400; }
.cover h1 em { color: #b5722a; }
.cover p { font-size: 12.5pt; color: #4b5563; max-width: 135mm; margin: 0 0 4mm; }
.cover .meta { margin-top: 16mm; font-size: 9.5pt; color: #6b7280; }
.how { page-break-after: always; }
.how h1, .part h1 { font-family: Georgia, 'DejaVu Serif', serif; font-weight: 400; color: #1a2332; font-size: 21pt; margin: 0 0 3mm; }
.key { display: flex; gap: 4mm; align-items: center; background: #faf7f2; border: 1px solid #eadfce; border-radius: 6px; padding: 4mm 5mm; margin: 5mm 0 7mm; }
.badge, .steps .n { flex: none; width: 6.4mm; height: 6.4mm; border-radius: 50%; background: #e11d48; color: #fff; font-weight: 700; font-size: 9pt; display: inline-flex; align-items: center; justify-content: center; }
.toc { columns: 2; column-gap: 10mm; padding: 0; margin: 0; list-style: none; font-size: 10pt; }
.toc li { break-inside: avoid; padding: 1.1mm 0; border-bottom: 1px dotted #d6cbb9; }
.toc li.h { font-weight: 700; color: #b5722a; text-transform: uppercase; letter-spacing: .1em; font-size: 8pt; border: 0; padding-top: 4mm; }
.toc b { display: inline-block; min-width: 8mm; color: #1a2332; }
.part { page-break-before: always; break-after: avoid; break-inside: avoid; border-bottom: 2px solid #b5722a; padding-bottom: 3mm; margin-bottom: 6mm; }
.part-label { font-size: 8.5pt; letter-spacing: .22em; text-transform: uppercase; color: #b5722a; font-weight: 700; margin-bottom: 1.5mm; }
.part p { margin: 0; color: #4b5563; }
.topic { break-inside: avoid; margin-bottom: 9mm; }
.topic + .topic { page-break-before: always; }
.topic.compact, .topic.compact + .topic { page-break-before: auto; }
h2 { font-size: 14.5pt; color: #1a2332; margin: 0 0 2mm; display: flex; align-items: center; gap: 3mm; font-weight: 700; }
h2 .num { flex: none; min-width: 8.5mm; height: 8.5mm; padding: 0 2mm; border-radius: 4.3mm; background: #1a2332; color: #edb97a; font-size: 10pt; display: inline-flex; align-items: center; justify-content: center; }
.intro { margin: 0 0 3.5mm; color: #374151; }
figure { margin: 0 0 4mm; border: 1px solid #d9d2c5; border-radius: 6px; overflow: hidden; background: #fff; text-align: center; }
figure img { display: block; max-width: 100%; max-height: 128mm; margin: 0 auto; }
.short figure img { max-height: 78mm; }
.part + .topic { page-break-before: avoid; }
.steps { list-style: none; margin: 0 0 3mm; padding: 0; }
.steps li { display: flex; gap: 3mm; align-items: flex-start; margin-bottom: 2.1mm; break-inside: avoid; }
.steps .n { margin-top: .2mm; }
.note { background: #faf7f2; border-left: 3px solid #b5722a; border-radius: 0 6px 6px 0; padding: 3mm 4mm; font-size: 9.9pt; margin-top: 3mm; break-inside: avoid; }
.tail { margin: 2mm 0 0; }
ul.plain { margin: 2mm 0 0; padding-left: 5mm; } ul.plain li { margin-bottom: 1.8mm; }
table.ref { width: 100%; border-collapse: collapse; font-size: 10pt; margin-top: 2mm; }
table.ref th { text-align: left; background: #1a2332; color: #fff; padding: 2.4mm 3mm; font-weight: 600; }
table.ref td { padding: 2.3mm 3mm; border-bottom: 1px solid #e5ddd0; vertical-align: top; }
table.ref td:first-child { width: 52%; }
"""
import re
toc = []
for t in T:
    m = re.match(r'<section class="part"><div class="part-label">(.*?)</div><h1>(.*?)</h1>', t)
    if m: toc.append(f'<li class="h">{m.group(1)} — {m.group(2)}</li>'); continue
    m = re.match(r'<section class="topic[^"]*"><h2><span class="num">(.*?)</span>(.*?)</h2>', t)
    if m: toc.append(f'<li><b>{m.group(1)}</b>{m.group(2)}</li>')

DOC = f"""<!doctype html><html lang="en"><head><meta charset="utf-8"><title>Agile Hardware Development page — guide</title><style>{CSS}</style></head><body>
<div class="cover"><div class="k">Website guide</div>
<h1>Your new <em>Agile Hardware Development</em> page</h1>
<p>Where each new feature is on your website, and how to change it yourself.</p>
<div class="meta">Prepared for Dr. Kevin Thompson, Ph.D. · December 2026</div></div>
<div class="how"><h1>How to use this guide</h1>
<p>Each topic has a picture of the screen, with red numbers on the things to look at or click. The numbered notes under the picture explain each one.</p>
<div class="key"><span class="badge">1</span><div>A red number on a picture matches the note with the same number below it.</div></div>
<p>The pictures were taken on the preview copy of your site, so the web address shown in a few of them differs from your live site. Everything else is the same.</p>
<h1 style="margin-top:9mm">Contents</h1><ul class="toc">{''.join(toc)}</ul></div>
{''.join(T)}
</body></html>"""

(HERE / "guide.html").write_text(DOC, encoding="utf-8")
with sync_playwright() as p:
    br = p.chromium.launch(); pg = br.new_page(); pg.goto((HERE / "guide.html").as_uri()); pg.wait_for_load_state("networkidle")
    pg.pdf(path=str(OUT), format="Letter", print_background=True, display_header_footer=True, header_template="<span></span>",
           footer_template='<div style="font-size:7.5pt;color:#8b8b8b;width:100%;padding:0 15mm;display:flex;justify-content:space-between;font-family:Arial,sans-serif"><span>Agile Hardware Development page — guide</span><span><span class="pageNumber"></span> / <span class="totalPages"></span></span></div>',
           margin={"top": "16mm", "bottom": "17mm", "left": "15mm", "right": "15mm"})
    br.close()
(HERE / "guide.html").unlink()
print(OUT.name, round(OUT.stat().st_size / 1e6, 2), "MB")
