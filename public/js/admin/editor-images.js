/* ─────────────────────────────────────────────────────────────────────────
   PICTURES AND DIAGRAMS in the admin TinyMCE editors
   Used by: Agile Hardware Development page, Resource Library → Full Text,
   Blog Posts → Main Body.

   What it adds to an editor:
     • upload of PNG, JPG, GIF, WebP and SVG (SVG is sanitized on the server,
       see App\Http\Controllers\Admin\EditorImageController)
     • captions (<figure class="image"><img><figcaption>)
     • alt text, width and height in the picture dialog
     • a small toolbar on the selected picture: left / centre / right /
       full width, caption on/off, and "Alt text & size"

   Alignment is a class on the <img>: img-left, img-right, img-full (none =
   centred). The same classes are styled in css/admin/editor-content.css (in
   the editor) and css/frontend/blog-view.css (public pages).

   Also: KevinEditor.links(listUrl) — pick a site page in the link dialog, and
   make a link a button.

   Usage inside tinymce.init:
       tinymce.init({
           ...KevinEditor.images(uploadUrl, csrfToken),
           ...KevinEditor.links(linkListUrl),
           …the editor's own options…,
           setup(editor) { KevinEditor.setup(editor); … }
       });
   ───────────────────────────────────────────────────────────────────────── */
(function () {
    'use strict';

    const ALIGN = { left: 'img-left', right: 'img-right', full: 'img-full' };
    const ALIGN_CLASSES = Object.values(ALIGN);

    function uploadHandler(url, csrf) {
        return (blobInfo, progress) => new Promise((resolve, reject) => {
            const xhr = new XMLHttpRequest();
            xhr.open('POST', url);
            xhr.setRequestHeader('X-CSRF-TOKEN', csrf);
            xhr.setRequestHeader('Accept', 'application/json');
            xhr.upload.onprogress = (e) => { if (e.lengthComputable) progress(e.loaded / e.total * 100); };
            xhr.onload = () => {
                let json = null;
                try { json = JSON.parse(xhr.responseText); } catch (e) { /* handled below */ }

                if (xhr.status >= 200 && xhr.status < 300 && json && typeof json.location === 'string') {
                    resolve(json.location);
                    return;
                }

                let message = (json && json.errors && json.errors.file && json.errors.file[0]) || (json && json.message) || '';
                if (xhr.status === 419) message = 'Your session has expired. Reload the page and try again.';
                if (xhr.status === 413) message = 'This picture is too large for the server to accept.';
                reject({ message: message || ('The picture could not be uploaded (HTTP ' + xhr.status + ').'), remove: true });
            };
            xhr.onerror = () => reject({ message: 'The picture could not be uploaded. Check your connection and try again.', remove: true });

            const form = new FormData();
            form.append('file', blobInfo.blob(), blobInfo.filename());
            xhr.send(form);
        });
    }

    /** Options to spread into tinymce.init (the editor still lists the "image" plugin itself). */
    function images(uploadUrl, csrf) {
        return {
            image_caption: true,          // "Show caption" in the picture dialog
            image_description: true,      // alt text field
            image_dimensions: true,       // width / height fields
            image_title: false,
            image_advtab: false,
            a11y_advanced_options: true,  // "Image is decorative" for pictures that need no alt text
            images_file_types: 'jpeg,jpg,png,gif,webp,svg',
            file_picker_types: 'image',
            automatic_uploads: true,
            paste_data_images: true,
            images_upload_handler: uploadHandler(uploadUrl, csrf),
            // Site-root paths (/storage/…), never ../storage/… or a hardcoded domain.
            relative_urls: false,
            remove_script_host: true,
        };
    }

    /**
     * Links: a "Link list" of the site's own pages in the link dialog (served by
     * App\Http\Controllers\Admin\LinkListController as site-root paths), and a
     * "Class" choice that turns a link into a button (a.content-button, styled in
     * css/frontend/blog-view.css). The editor lists the "link" plugin itself.
     */
    function links(listUrl) {
        return {
            link_list: (success) => {
                fetch(listUrl, { headers: { Accept: 'application/json' }, credentials: 'same-origin' })
                    .then((r) => (r.ok ? r.json() : []))
                    .then(success)
                    .catch(() => success([]));
            },
            link_class_list: [
                { title: 'Text link', value: '' },
                { title: 'Button', value: 'content-button' },
            ],
            link_title: false,
            link_default_protocol: 'https',
            link_context_toolbar: true,
            relative_urls: false,
            remove_script_host: true,
        };
    }

    /** The picture the toolbar acts on: a selected <img>, or the one inside a selected caption figure. */
    function currentImage(editor) {
        const node = editor.selection.getNode();
        if (!node) return null;
        if (node.nodeName === 'IMG') return node;
        const figure = editor.dom.getParent(node, 'figure.image');
        return figure ? figure.querySelector('img') : null;
    }

    function changed(editor) {
        editor.nodeChanged();
        (editor.dispatch || editor.fire).call(editor, 'change');
    }

    function setAlign(editor, key) {
        const img = currentImage(editor);
        if (!img) return;

        editor.undoManager.transact(() => {
            ALIGN_CLASSES.forEach((c) => editor.dom.removeClass(img, c));
            // Older alignment (inline float from the text-align buttons) would fight the class.
            editor.dom.setStyles(img, { float: '', 'margin-left': '', 'margin-right': '', display: '' });
            const figure = editor.dom.getParent(img, 'figure.image');
            if (figure) ['align-left', 'align-center', 'align-right'].forEach((c) => editor.dom.removeClass(figure, c));
            if (key) editor.dom.addClass(img, ALIGN[key]);
            // "Full width" means the page decides the size.
            if (key === 'full') { img.removeAttribute('width'); img.removeAttribute('height'); }
        });
        changed(editor);
    }

    function alignIs(editor, key) {
        const img = currentImage(editor);
        if (!img) return false;
        return key ? img.classList.contains(ALIGN[key]) : !ALIGN_CLASSES.some((c) => img.classList.contains(c));
    }

    function toggleCaption(editor) {
        const img = currentImage(editor);
        if (!img) return;

        const dom = editor.dom;
        const figure = dom.getParent(img, 'figure.image');

        // Built node by node, the way TinyMCE's own picture dialog does it: the
        // figure is one unit in the editor, only its caption is editable. (The
        // image plugin strips these contenteditable attributes when saving.)
        editor.undoManager.transact(() => {
            if (figure) {
                const p = dom.create('p');
                figure.parentNode.insertBefore(p, figure);
                p.appendChild(img);
                dom.remove(figure);
                editor.selection.select(img);
                return;
            }

            const caption = dom.create('figcaption', { contenteditable: 'true' }, 'Caption');
            const fig = dom.create('figure', { class: 'image', contenteditable: 'false' });
            const p = dom.getParent(img, 'p');
            const alone = p && p.querySelectorAll('img').length === 1 && p.textContent.trim() === '';

            img.parentNode.insertBefore(fig, img);
            fig.appendChild(img);
            fig.appendChild(caption);

            if (alone) {
                // A picture alone in its paragraph: the figure takes the paragraph's place.
                p.parentNode.insertBefore(fig, p);
                dom.remove(p);
            } else if (p) {
                // A picture inside a sentence: the paragraph is split around the figure.
                dom.split(p, fig);
            }

            // Cursor on the placeholder, so typing replaces it.
            editor.selection.select(caption, true);
        });
        changed(editor);
    }

    /** Keeps a toggle button's pressed state in step with the selection. */
    function track(editor, api, test) {
        const update = () => api.setActive(!!test());
        editor.on('NodeChange', update);
        update();
        return () => editor.off('NodeChange', update);
    }

    /** Call from the editor's setup(editor). */
    function setup(editor) {
        const reg = editor.ui.registry;

        reg.addToggleButton('keimgleft', {
            icon: 'align-left', tooltip: 'Left — text wraps around the picture',
            onAction: () => setAlign(editor, 'left'), onSetup: (api) => track(editor, api, () => alignIs(editor, 'left')),
        });
        reg.addToggleButton('keimgcenter', {
            icon: 'align-center', tooltip: 'Centred',
            onAction: () => setAlign(editor, null), onSetup: (api) => track(editor, api, () => alignIs(editor, null)),
        });
        reg.addToggleButton('keimgright', {
            icon: 'align-right', tooltip: 'Right — text wraps around the picture',
            onAction: () => setAlign(editor, 'right'), onSetup: (api) => track(editor, api, () => alignIs(editor, 'right')),
        });
        reg.addToggleButton('keimgfull', {
            text: 'Full width', tooltip: 'Stretch across the text column',
            onAction: () => setAlign(editor, alignIs(editor, 'full') ? null : 'full'), onSetup: (api) => track(editor, api, () => alignIs(editor, 'full')),
        });
        reg.addToggleButton('keimgcaption', {
            text: 'Caption', tooltip: 'Add or remove a caption under the picture',
            onAction: () => toggleCaption(editor),
            onSetup: (api) => track(editor, api, () => { const img = currentImage(editor); return img && editor.dom.getParent(img, 'figure.image'); }),
        });
        reg.addButton('keimgedit', {
            text: 'Alt text & size', tooltip: 'Describe the picture for search engines and screen readers; set its width and height',
            onAction: () => editor.execCommand('mceImage'),
        });

        reg.addContextToolbar('keimage', {
            predicate: (node) => (node.nodeName === 'IMG' && !node.hasAttribute('data-mce-object') && !node.hasAttribute('data-mce-placeholder'))
                || (node.nodeName === 'FIGURE' && node.classList.contains('image')),
            items: 'keimgleft keimgcenter keimgright keimgfull | keimgcaption | keimgedit',
            position: 'node',
            scope: 'node',
        });
    }

    /**
     * In a narrow window the link list's sub-menu has no room beside the dialog;
     * with a readable minimum width (layouts/admin.blade.php) the editor would
     * place it partly off-screen. Nudge any editor menu back inside the window.
     */
    function keepMenusOnScreen() {
        // The editor positions a menu in several steps, so the shift is a transform
        // on top of its own left/top and is re-worked whenever that position changes.
        const nudge = (menu) => requestAnimationFrame(() => {
            if (!menu.isConnected) return;
            const applied = parseFloat(menu.dataset.keShift || '0');
            const r = menu.getBoundingClientRect();
            const left = r.left - applied, right = r.right - applied;
            const shift = Math.round(left < 8 ? 8 - left : Math.min(0, window.innerWidth - 8 - right));
            if (shift === applied) return;
            menu.dataset.keShift = shift;
            menu.style.transform = shift ? 'translateX(' + shift + 'px)' : '';
        });
        new MutationObserver((changes) => {
            changes.forEach((c) => {
                if (c.type === 'attributes') {
                    if (c.target.matches('.tox-menu')) nudge(c.target);
                    return;
                }
                c.addedNodes.forEach((n) => {
                    if (n.nodeType !== 1) return;
                    if (n.matches('.tox-menu')) nudge(n);
                    n.querySelectorAll('.tox-menu').forEach(nudge);
                });
            });
        }).observe(document.body, { childList: true, subtree: true, attributes: true, attributeFilter: ['style'] });
    }
    if (document.body) keepMenusOnScreen(); else document.addEventListener('DOMContentLoaded', keepMenusOnScreen);

    window.KevinEditor = { images, links, setup };
})();
