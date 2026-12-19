<div class="engine">
    <img src="/img/frontend/engine.webp" alt="Concept model of a three-stage axial compressor" width="1400" height="1050" fetchpriority="high">
    <div class="engine-key" hidden aria-live="polite">
        <span class="rotor-key">Rotor · turning</span>
        <span>Stator · fixed</span>
    </div>
    <div class="engine-tools">
        <span class="model-caption">Fig. 01 / Axial compressor</span>
        <div class="engine-controls" role="group" aria-label="Compressor controls" hidden>
            <button type="button" data-action="spin" aria-label="Pause rotor">
                <svg viewBox="0 0 20 20" aria-hidden="true" fill="currentColor" stroke="none">
                    <path class="pause-icon" d="M5 3h3v14H5zM12 3h3v14h-3z"/>
                    <path class="play-icon" d="M5 2l12 8-12 8z"/>
                </svg>
            </button>
            <button type="button" data-action="split">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m2 7 10-5 10 5-10 5zM2 12l10 5 10-5M2 17l10 5 10-5"/></svg>
                <span>Explode</span>
            </button>
            <button type="button" data-action="cut" aria-pressed="false">
                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 3v18M12 8l4-4M12 13l7-7M12 18l9-9M15 20l6-6"/></svg>
                Cutaway
            </button>
            <button type="button" data-action="reset" title="Reset view" aria-label="Reset view">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 4v6h6M4 10a8 8 0 1 1 2 8"/></svg>
            </button>
        </div>
    </div>
</div>
