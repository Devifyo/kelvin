<div class="ahp-root" x-data="ahpPage()">
    @php $editorCss = asset('css/admin/editor-content.css') . '?v=' . @filemtime(public_path('css/admin/editor-content.css')); @endphp
    <script>
        window.ahpPage = window.ahpPage || function () {
            return {
                tab: 'header',
                dirty: false,
                editor: null,
                editorStarted: false,
                editorReady: false,

                init() {
                    window.addEventListener('beforeunload', (e) => {
                        if (!this.dirty) return;
                        e.preventDefault();
                        e.returnValue = '';
                    });
                    document.addEventListener('click', (e) => this.guardLink(e), true);

                    this.$wire.on('ahp-saved', (event) => {
                        const body = (event && event.body !== undefined) ? event.body : (event?.[0]?.body ?? '');
                        if (this.editor && this.editor.getContent() !== body) {
                            this.editorReady = false;
                            this.editor.setContent(body || '');
                            this.editorReady = true;
                        }
                        this.dirty = false;
                    });
                },

                // ── SEO tab: what the page falls back to when a field is empty ──
                defaultSeoTitle() {
                    const title = this.pageTitle() || 'Agile Hardware Development';
                    const brand = @js(\App\Models\AgileHardwarePageContent::SEO_TITLE_BRAND);
                    return (title + brand).length <= 60 ? title + brand : title;
                },
                seoTitle() { return (this.$wire.meta_title || '').trim() || this.defaultSeoTitle(); },
                seoDescription() { return (this.$wire.meta_description || '').trim() || @js(\App\Models\AgileHardwarePageContent::DEFAULT_SEO_DESCRIPTION); },
                clip(text, max) { return text.length > max ? text.slice(0, max - 1).trimEnd() + '…' : text; },

                confirmRemoveShareImage() {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Remove the share image?',
                        text: 'The page will use the site\'s standard picture when its link is shared.',
                        showCancelButton: true,
                        confirmButtonText: 'Remove',
                        confirmButtonColor: '#ef4444',
                    }).then((r) => { if (r.isConfirmed) this.$wire.removeShareImage(); });
                },

                pageTitle() {
                    return ((this.$wire.hero_title || '') + ' ' + (this.$wire.hero_title_em || '')).trim();
                },

                startEditor(el) {
                    if (this.editorStarted) return;
                    this.editorStarted = true;
                    const self = this;

                    // Import from Word: tell the server which header texts to drop
                    // if the document repeats them at the top.
                    const button = el.closest('[data-word-import-scope]').querySelector('[data-word-import]');
                    if (button) button._wordImportExtra = () => ({ repeats: [self.pageTitle(), self.$wire.hero_subtitle || ''] });

                    this.$nextTick(() => {
                        if (typeof tinymce === 'undefined') { console.error('TinyMCE failed to load.'); return; }
                        tinymce.init({
                            ...KevinEditor.images(@js(route('admin.tinymce.upload')), @js(csrf_token())),
                            ...KevinEditor.links(@js(route('admin.link-list'))),
                            target: el,
                            menubar: true,
                            promotion: false,
                            height: 640,
                            content_css: @js($editorCss),
                            plugins: 'lists link image table code wordcount searchreplace',
                            // H1 is the page title; the text starts at Heading 2.
                            block_formats: 'Paragraph=p; Heading 2=h2; Heading 3=h3; Heading 4=h4',
                            toolbar: 'undo redo | blocks | bold italic | bullist numlist outdent indent | link image table | removeformat | code',
                            relative_urls: false,
                            remove_script_host: true,
                            paste_merge_formats: true,
                            paste_webkit_styles: 'none',
                            paste_remove_styles_if_webkit: true,
                            invalid_elements: 'script,style,meta,link,h1',
                            setup(editor) {
                                self.editor = editor;
                                KevinEditor.setup(editor);
                                editor.on('init', () => {
                                    editor.setContent(self.$wire.body || '');
                                    self.editorReady = true;
                                });
                                editor.on('input change undo redo', () => { if (self.editorReady) self.dirty = true; });
                                editor.on('blur change', () => { if (self.editorReady) self.$wire.set('body', editor.getContent(), false); });
                            },
                        });
                    });
                },

                save() {
                    if (this.editor && this.editorReady) this.$wire.set('body', this.editor.getContent(), false);
                    this.$wire.save().then(() => this.$nextTick(() => {
                        // Jump to the tab that has a validation message.
                        const err = this.$root.querySelector('.ahp-error');
                        if (err) this.tab = err.closest('[data-tab]')?.dataset.tab || this.tab;
                    }));
                },

                guardLink(e) {
                    if (!this.dirty) return;
                    const a = e.target.closest('a[href]');
                    if (!a || a.target === '_blank' || a.getAttribute('href').startsWith('#') || a.hasAttribute('download')) return;
                    e.preventDefault();
                    e.stopPropagation();
                    Swal.fire({
                        icon: 'warning',
                        title: 'Leave without saving?',
                        text: 'You have unsaved changes on this page. They will be lost if you leave now.',
                        showCancelButton: true,
                        confirmButtonText: 'Leave without saving',
                        cancelButtonText: 'Stay on this page',
                        confirmButtonColor: '#ef4444',
                    }).then((r) => {
                        if (!r.isConfirmed) return;
                        this.dirty = false;
                        window.location.href = a.href;
                    });
                },

                confirmPublish(publish) {
                    Swal.fire(publish ? {
                        icon: 'question',
                        title: 'Publish this page?',
                        html: 'It will be live at <strong>{{ route('agile-hardware', [], false) }}</strong> and appear in the site menu just before Client List.'
                            + (this.dirty ? '<br><br><strong>You have unsaved changes</strong> — they are not included until you click Save.' : ''),
                        showCancelButton: true,
                        confirmButtonText: 'Publish',
                        confirmButtonColor: '#b5722a',
                    } : {
                        icon: 'warning',
                        title: 'Unpublish this page?',
                        text: 'Visitors will get "page not found" and the menu link will be hidden. You can publish it again at any time.',
                        showCancelButton: true,
                        confirmButtonText: 'Unpublish',
                        confirmButtonColor: '#ef4444',
                    }).then((r) => { if (r.isConfirmed) this.$wire.setPublished(publish); });
                },

                confirmResetHeader() {
                    Swal.fire({
                        icon: 'question',
                        title: 'Restore the original header?',
                        text: 'The label, title and subtitle go back to their original wording. Click Save to keep it.',
                        showCancelButton: true,
                        confirmButtonText: 'Restore',
                        confirmButtonColor: '#b5722a',
                    }).then((r) => {
                        if (!r.isConfirmed) return;
                        this.$wire.resetHeader();
                        this.dirty = true;
                    });
                },
            };
        };
    </script>

    <style>
        .ahp-root { max-width: 1100px; margin: 0 auto; }

        /* Status bar */
        .ahp-status {
            display: flex; align-items: center; gap: 1rem; flex-wrap: wrap;
            background: var(--white); border: 1px solid var(--ivory3); border-radius: 16px;
            padding: 1rem 1.25rem; margin-bottom: 1.25rem;
            box-shadow: 0 4px 24px -8px rgba(26,35,50,.1);
        }
        .ahp-status-main { flex: 1; min-width: 240px; }
        .ahp-status-title { font-weight: 700; color: var(--slate); font-size: .95rem; display: flex; align-items: center; gap: .6rem; flex-wrap: wrap; }
        .ahp-status-url { font-size: .78rem; color: var(--muted); margin-top: .2rem; word-break: break-all; }
        .ahp-status-url a { color: var(--copper); text-decoration: none; }
        .ahp-status-url a:hover { text-decoration: underline; }
        .ahp-pill { display: inline-flex; align-items: center; gap: .35rem; font-size: .66rem; font-weight: 800; letter-spacing: .1em; text-transform: uppercase; padding: .25rem .6rem; border-radius: 999px; }
        .ahp-pill::before { content: ''; width: 7px; height: 7px; border-radius: 50%; background: currentColor; }
        .ahp-pill.live  { color: #047857; background: rgba(16,185,129,.12); }
        .ahp-pill.draft { color: #92400e; background: rgba(245,158,11,.15); }
        .ahp-status-actions { display: flex; gap: .6rem; flex-wrap: wrap; }
        .ahp-btn {
            display: inline-flex; align-items: center; gap: .45rem; padding: .6rem 1rem; border-radius: 9px;
            font-size: .75rem; font-weight: 700; letter-spacing: .05em; text-transform: uppercase; cursor: pointer;
            border: 1.5px solid var(--ivory3); background: var(--white); color: var(--slate); text-decoration: none;
            transition: border-color .2s, color .2s, background .2s;
        }
        .ahp-btn svg { width: 14px; height: 14px; }
        .ahp-btn:hover { border-color: var(--copper); color: var(--copper); }
        .ahp-btn.primary { background: var(--copper); border-color: var(--copper); color: #fff; }
        .ahp-btn.primary:hover { background: var(--slate); border-color: var(--slate); color: #fff; }
        .ahp-btn.danger:hover { border-color: #ef4444; color: #ef4444; }

        /* Panel + tabs */
        .ahp-panel { background: var(--white); border: 1px solid var(--ivory3); border-radius: 16px; overflow: hidden; box-shadow: 0 4px 24px -8px rgba(26,35,50,.1); }
        .ahp-tabs { display: flex; border-bottom: 1px solid var(--ivory3); background: var(--ivory); }
        .ahp-tab {
            display: flex; align-items: center; gap: .5rem; padding: 1rem 1.4rem; background: transparent; border: 0;
            border-bottom: 2.5px solid transparent; color: var(--muted); font-size: .72rem; font-weight: 700;
            text-transform: uppercase; letter-spacing: .08em; cursor: pointer;
        }
        .ahp-tab svg { width: 15px; height: 15px; }
        .ahp-tab:hover { color: var(--slate); }
        .ahp-tab.active { color: var(--copper); border-bottom-color: var(--copper); background: var(--white); }
        .ahp-tab-error { width: 7px; height: 7px; border-radius: 50%; background: #ef4444; }

        .ahp-body { padding: 1.75rem; }
        .ahp-intro { font-size: .85rem; color: var(--charcoal, #2d3748); line-height: 1.6; background: var(--ivory); border-left: 3px solid var(--copper); padding: .85rem 1rem; border-radius: 0 8px 8px 0; margin-bottom: 1.5rem; }
        .ahp-field { margin-bottom: 1.2rem; }
        .ahp-label { display: block; font-size: .7rem; font-weight: 700; text-transform: uppercase; letter-spacing: .07em; color: var(--charcoal, #2d3748); margin-bottom: .4rem; }
        .ahp-label .req { color: #ef4444; }
        .ahp-label .opt { text-transform: none; letter-spacing: 0; font-weight: 500; color: var(--muted); }
        .ahp-input {
            width: 100%; padding: .75rem .9rem; background: var(--ivory); border: 1.5px solid var(--ivory3); border-radius: 8px;
            font-size: .9rem; color: var(--charcoal, #2d3748); line-height: 1.5; font-family: inherit;
        }
        .ahp-input:focus { outline: none; border-color: var(--copper); background: var(--white); box-shadow: 0 0 0 3px rgba(181,114,42,.1); }
        .ahp-input.has-error { border-color: #ef4444; }
        textarea.ahp-input { min-height: 80px; resize: vertical; }
        .ahp-grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: .9rem; }
        .ahp-hint { font-size: .72rem; color: var(--muted); margin-top: .35rem; line-height: 1.45; }
        .ahp-error { font-size: .75rem; color: #ef4444; margin-top: .35rem; font-weight: 600; }

        /* Live preview of the hero */
        .ahp-preview { background: #1a2332; border-radius: 12px; padding: 2.25rem 1.5rem; text-align: center; margin: .5rem 0 1.25rem; }
        .ahp-preview-tag { font-size: .62rem; font-weight: 700; letter-spacing: .14em; text-transform: uppercase; color: rgba(250,247,242,.45); margin-bottom: 1rem; }
        .ahp-preview-kicker { font-size: .6rem; font-weight: 700; letter-spacing: .3em; text-transform: uppercase; color: #d4924e; margin-bottom: .7rem; }
        .ahp-preview-title { font-family: 'Cormorant Garamond', serif; font-size: 2.3rem; font-weight: 300; color: #fff; line-height: 1.1; }
        .ahp-preview-title em { color: #edb97a; }
        .ahp-preview-sub { font-size: .9rem; color: rgba(250,247,242,.8); margin-top: .8rem; line-height: 1.6; }
        /* SEO tab */
        .ahp-count { float: right; font-size: .7rem; font-weight: 600; color: var(--muted); letter-spacing: 0; text-transform: none; }
        .ahp-count.over { color: #c2410c; }
        .ahp-serp { border: 1px solid var(--ivory3); border-radius: 10px; background: #fff; padding: 1.1rem 1.25rem 1.2rem; margin-bottom: 1.5rem; font-family: Arial, sans-serif; }
        .ahp-serp-tag { font-family: inherit; font-size: .62rem; font-weight: 700; letter-spacing: .14em; text-transform: uppercase; color: var(--muted); margin-bottom: .8rem; }
        .ahp-serp-site { display: flex; align-items: center; gap: .6rem; margin-bottom: .35rem; }
        .ahp-serp-icon { width: 26px; height: 26px; border-radius: 50%; background: var(--slate); color: var(--copper3); font-size: .6rem; font-weight: 700; display: flex; align-items: center; justify-content: center; flex: none; }
        .ahp-serp-name { font-size: .82rem; color: #202124; line-height: 1.25; }
        .ahp-serp-url { font-size: .72rem; color: #4d5156; line-height: 1.25; word-break: break-all; }
        .ahp-serp-title { font-size: 1.22rem; line-height: 1.3; color: #1a0dab; margin-bottom: .25rem; word-break: break-word; }
        .ahp-serp-desc { font-size: .85rem; line-height: 1.55; color: #4d5156; word-break: break-word; }
        .ahp-serp-note { font-size: .72rem; color: var(--muted); margin-top: .8rem; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; }
        .ahp-share { display: flex; gap: 1.1rem; align-items: flex-start; flex-wrap: wrap; }
        .ahp-share-thumb { width: 240px; aspect-ratio: 1200 / 630; border: 1px solid var(--ivory3); border-radius: 8px; background: var(--ivory) center / cover no-repeat; display: flex; align-items: center; justify-content: center; text-align: center; font-size: .72rem; color: var(--muted); padding: .5rem; flex: none; overflow: hidden; }
        .ahp-share-thumb img { width: 100%; height: 100%; object-fit: cover; }
        .ahp-share-side { flex: 1; min-width: 220px; }
        .ahp-file-btn { display: inline-flex; align-items: center; gap: .45rem; border: 1px solid var(--copper); color: var(--copper); background: #fff; border-radius: 8px; padding: .55rem .95rem; font-size: .78rem; font-weight: 700; cursor: pointer; }
        .ahp-file-btn:hover { background: var(--ivory); }
        .ahp-file-btn input { display: none; }
        .ahp-file-btn svg { width: 14px; height: 14px; }
        .ahp-danger-link { background: none; border: 0; color: #ef4444; font-size: .78rem; font-weight: 700; cursor: pointer; padding: 0; margin-left: .9rem; }
        .ahp-danger-link:hover { text-decoration: underline; }

        .ahp-link-btn { background: none; border: 0; color: var(--copper); font-size: .78rem; font-weight: 700; cursor: pointer; padding: 0; }
        .ahp-link-btn:hover { text-decoration: underline; }

        .ahp-editor-wrap .tox-tinymce { border-radius: 10px; border-color: var(--ivory3); }

        /* Save bar */
        .ahp-save-bar { position: sticky; bottom: 0; z-index: 5; display: flex; align-items: center; gap: 1rem; padding: 1rem 1.5rem; border-top: 1px solid var(--ivory3); background: var(--white); }
        .ahp-dirty { display: flex; align-items: center; gap: .45rem; font-size: .78rem; font-weight: 600; color: #92400e; }
        .ahp-dirty::before { content: ''; width: 8px; height: 8px; border-radius: 50%; background: #f59e0b; }
        .ahp-saved-at { font-size: .75rem; color: var(--muted); }
        .ahp-save-btn {
            margin-left: auto; display: inline-flex; align-items: center; gap: .5rem; padding: .85rem 2rem; background: var(--slate); color: #fff;
            border: 0; border-radius: 10px; font-size: .82rem; font-weight: 700; text-transform: uppercase; letter-spacing: .07em; cursor: pointer;
        }
        .ahp-save-btn:hover { background: var(--copper); }
        .ahp-save-btn:disabled { opacity: .6; cursor: wait; }
        .ahp-save-btn svg { width: 16px; height: 16px; }

        @media (max-width: 700px) {
            .ahp-grid-2 { grid-template-columns: 1fr; }
            .ahp-body { padding: 1.25rem; }
            .ahp-tab { padding: .9rem 1rem; }
        }
    </style>

    {{-- ── Status: published or draft ─────────────────────────────────── --}}
    <div class="ahp-status">
        <div class="ahp-status-main">
            <div class="ahp-status-title">
                Agile Hardware Development page
                @if($is_published)
                    <span class="ahp-pill live">Live</span>
                @else
                    <span class="ahp-pill draft">Draft — hidden from visitors</span>
                @endif
            </div>
            <div class="ahp-status-url">
                <a href="{{ route('agile-hardware') }}" target="_blank" rel="noopener">{{ route('agile-hardware') }}</a>
                @if($updated_at) &middot; Last saved {{ $updated_at }} @endif
            </div>
        </div>
        <div class="ahp-status-actions">
            <a href="{{ route('agile-hardware') }}" target="_blank" rel="noopener" class="ahp-btn">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
                {{ $is_published ? 'View live page' : 'Preview draft' }}
            </a>
            @if($is_published)
                <button type="button" class="ahp-btn danger" @click="confirmPublish(false)">Unpublish</button>
            @else
                <button type="button" class="ahp-btn primary" @click="confirmPublish(true)">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                    Publish page
                </button>
            @endif
        </div>
    </div>

    <form class="ahp-panel" @submit.prevent="save()" @input="dirty = true">
        <div class="ahp-tabs" role="tablist">
            <button type="button" role="tab" class="ahp-tab" :class="{ active: tab === 'header' }" @click="tab = 'header'">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 7V4h16v3"/><path d="M9 20h6"/><path d="M12 4v16"/></svg>
                Page Header
                @if($errors->hasAny(['hero_kicker','hero_title','hero_title_em','hero_subtitle']))<span class="ahp-tab-error" title="Needs attention"></span>@endif
            </button>
            <button type="button" role="tab" class="ahp-tab" :class="{ active: tab === 'text' }" @click="tab = 'text'">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
                Page Text
                @error('body')<span class="ahp-tab-error" title="Needs attention"></span>@enderror
            </button>
            <button type="button" role="tab" class="ahp-tab" :class="{ active: tab === 'seo' }" @click="tab = 'seo'">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                SEO
                @if($errors->hasAny(['meta_title','meta_description','og_upload']))<span class="ahp-tab-error" title="Needs attention"></span>@endif
            </button>
        </div>

        <div class="ahp-body">

            {{-- ══════════ PAGE HEADER ══════════ --}}
            <div x-show="tab === 'header'" data-tab="header">
                <p class="ahp-intro">The dark banner at the top of the page. The <strong>title</strong> is the page's main heading (its H1) — search engines read it first.</p>

                <div class="ahp-preview" aria-hidden="true">
                    <div class="ahp-preview-tag">Preview</div>
                    <div class="ahp-preview-kicker" x-show="$wire.hero_kicker" x-text="$wire.hero_kicker"></div>
                    <div class="ahp-preview-title"><span x-text="$wire.hero_title"></span> <em x-text="$wire.hero_title_em"></em></div>
                    <div class="ahp-preview-sub" x-show="$wire.hero_subtitle" x-text="$wire.hero_subtitle"></div>
                </div>

                <div class="ahp-field">
                    <label class="ahp-label" for="ahp-kicker">Label above the title <span class="opt">(optional)</span></label>
                    <input id="ahp-kicker" type="text" wire:model="hero_kicker" class="ahp-input" maxlength="120" placeholder="e.g. My Consulting Approach">
                    @error('hero_kicker')<div class="ahp-error">{{ $message }}</div>@enderror
                </div>

                <div class="ahp-grid-2">
                    <div class="ahp-field">
                        <label class="ahp-label" for="ahp-title">Title <span class="req">*</span></label>
                        <input id="ahp-title" type="text" wire:model="hero_title" class="ahp-input @error('hero_title') has-error @enderror" maxlength="120" placeholder="Agile Hardware">
                        @error('hero_title')<div class="ahp-error">{{ $message }}</div>@enderror
                    </div>
                    <div class="ahp-field">
                        <label class="ahp-label" for="ahp-title-em">Title, italic part <span class="opt">(optional)</span></label>
                        <input id="ahp-title-em" type="text" wire:model="hero_title_em" class="ahp-input" maxlength="120" placeholder="Development">
                        <div class="ahp-hint">Shown in copper italics after the title.</div>
                        @error('hero_title_em')<div class="ahp-error">{{ $message }}</div>@enderror
                    </div>
                </div>

                <div class="ahp-field">
                    <label class="ahp-label" for="ahp-subtitle">Subtitle <span class="opt">(optional)</span></label>
                    <textarea id="ahp-subtitle" wire:model="hero_subtitle" class="ahp-input" maxlength="500" placeholder="Applying Agile Principles and Scrum to the Realities of Hardware Engineering"></textarea>
                    @error('hero_subtitle')<div class="ahp-error">{{ $message }}</div>@enderror
                </div>

                <button type="button" class="ahp-link-btn" @click="confirmResetHeader()">Restore the original header wording</button>
            </div>

            {{-- ══════════ PAGE TEXT ══════════ --}}
            <div x-show="tab === 'text'" x-cloak data-tab="text">
                <p class="ahp-intro">
                    Click <strong>Import from Word</strong> to bring in your document — text, headings, lists, tables and pictures — or paste it into the editor.
                    The page title above is added automatically, so if your document starts with the title or subtitle, those lines are left out.
                    Your Word headings become <strong>Heading 2</strong> for sections and <strong>Heading 3</strong> for subsections.
                </p>

                <div class="ahp-field ahp-editor-wrap" data-word-import-scope>
                    @include('livewire.admin.partials.word-import-button', ['importExtra' => ['normalize_headings' => 1, 'link_notes' => 1]])
                    <div wire:ignore>
                        <textarea x-effect="if (tab === 'text') startEditor($el)"></textarea>
                    </div>
                    @error('body')<div class="ahp-error">{{ $message }}</div>@enderror
                    <div class="ahp-hint">
                        Headings: use <strong>Heading 2</strong> for main sections and <strong>Heading 3</strong> for subsections — the page lists every Heading 2 under "On this page".
                        Word formatting clutter is removed when you save.
                        <br><strong>Pictures and diagrams:</strong> use the picture button to upload a PNG, JPG, GIF, WebP or SVG file. Click a picture to align it
                        (left, centre, right, full width), add a caption, or set its alt text and size. Drag a corner to resize. Pictures outlined in red still need alt text.
                        <br><strong>Links:</strong> select the words, click the link button, and choose the page from <strong>Link list</strong> (site pages, Resource Library items and their full-text versions, blog posts).
                        To make a link a button, such as "Schedule a Consultation", set <strong>Class</strong> to Button.
                    </div>
                </div>
            </div>

            {{-- ══════════ SEO ══════════ --}}
            <div x-show="tab === 'seo'" x-cloak data-tab="seo">
                <p class="ahp-intro">
                    How this page appears in Google and when its link is shared. All three fields are optional:
                    left empty, the page uses its title, a ready-made description and the site's standard picture.
                </p>

                <div class="ahp-serp" aria-hidden="true">
                    <div class="ahp-serp-tag">Google preview</div>
                    <div class="ahp-serp-site">
                        <div class="ahp-serp-icon">KT</div>
                        <div>
                            <div class="ahp-serp-name">{{ config('app.name') }}</div>
                            <div class="ahp-serp-url">{{ request()->getSchemeAndHttpHost() }} › {{ ltrim(route('agile-hardware', [], false), '/') }}</div>
                        </div>
                    </div>
                    <div class="ahp-serp-title" x-text="clip(seoTitle(), 60)"></div>
                    <div class="ahp-serp-desc" x-text="clip(seoDescription(), 160)"></div>
                    <div class="ahp-serp-note">An approximation — Google may shorten or rewrite what it shows.</div>
                </div>

                <div class="ahp-field">
                    <label class="ahp-label" for="ahp-meta-title">
                        SEO title <span class="opt">(optional)</span>
                        <span class="ahp-count" :class="{ over: ($wire.meta_title || '').length > 60 }" x-text="($wire.meta_title || '').length + ' / 60'"></span>
                    </label>
                    <input id="ahp-meta-title" type="text" wire:model="meta_title" class="ahp-input @error('meta_title') has-error @enderror" maxlength="120" :placeholder="defaultSeoTitle()">
                    <div class="ahp-hint">The blue headline in Google and the text on the browser tab. Best kept under 60 characters — longer titles are cut off. Empty = the page title followed by your name.</div>
                    @error('meta_title')<div class="ahp-error">{{ $message }}</div>@enderror
                </div>

                <div class="ahp-field">
                    <label class="ahp-label" for="ahp-meta-desc">
                        Meta description <span class="opt">(optional)</span>
                        <span class="ahp-count" :class="{ over: ($wire.meta_description || '').length > 160 }" x-text="($wire.meta_description || '').length + ' / 160'"></span>
                    </label>
                    <textarea id="ahp-meta-desc" wire:model="meta_description" class="ahp-input @error('meta_description') has-error @enderror" maxlength="320" style="min-height: 96px;" placeholder="{{ \App\Models\AgileHardwarePageContent::DEFAULT_SEO_DESCRIPTION }}"></textarea>
                    <div class="ahp-hint">The grey text under the headline in Google. One or two sentences saying what the page offers; aim for 120–160 characters.</div>
                    @error('meta_description')<div class="ahp-error">{{ $message }}</div>@enderror
                </div>

                <div class="ahp-field" style="margin-bottom: 0;">
                    <label class="ahp-label">Share image <span class="opt">(optional)</span></label>
                    <div class="ahp-share">
                        <div class="ahp-share-thumb">
                            @if($og_upload && ! $errors->has('og_upload'))
                                <img src="{{ $og_upload->temporaryUrl() }}" alt="">
                            @elseif($og_image)
                                <img src="{{ \Illuminate\Support\Facades\Storage::url($og_image) }}" alt="">
                            @else
                                No image chosen — the site's standard picture is used.
                            @endif
                        </div>
                        <div class="ahp-share-side">
                            <label class="ahp-file-btn">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                                <span>{{ ($og_image || $og_upload) ? 'Choose another picture' : 'Choose a picture' }}</span>
                                <input type="file" wire:model="og_upload" accept="image/jpeg,image/png,image/webp" @change="dirty = true">
                            </label>
                            @if($og_image || $og_upload)
                                <button type="button" class="ahp-danger-link" @click="confirmRemoveShareImage()">Remove</button>
                            @endif
                            <div class="ahp-hint" wire:loading wire:target="og_upload">Uploading…</div>
                            @if($og_upload && ! $errors->has('og_upload'))
                                <div class="ahp-hint"><strong>New picture chosen</strong> — click Save changes to use it.</div>
                            @endif
                            <div class="ahp-hint">The picture shown when the page link is shared on LinkedIn, Facebook, X or in a message. JPG, PNG or WebP, up to 4 MB. A wide picture works best: 1200 × 630 pixels.</div>
                            @error('og_upload')<div class="ahp-error">{{ $message }}</div>@enderror
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="ahp-save-bar">
            <span class="ahp-dirty" x-show="dirty" x-cloak>Unsaved changes</span>
            <span class="ahp-saved-at" x-show="!dirty">@if($updated_at) All changes saved @endif</span>
            <button type="submit" class="ahp-save-btn" wire:loading.attr="disabled" wire:target="save">
                <svg wire:loading.remove wire:target="save" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
                <span wire:loading.remove wire:target="save">Save changes</span>
                <span wire:loading wire:target="save">Saving…</span>
            </button>
        </div>
    </form>
</div>
