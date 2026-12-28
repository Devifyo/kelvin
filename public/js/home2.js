(() => {
    function connectDialog(link, dialog) {
        link.addEventListener('click', event => {
            if (!dialog.showModal) return;
            event.preventDefault();
            dialog.showModal();
        });
        dialog.addEventListener('click', event => {
            if (event.target !== dialog) return;
            const rect = dialog.getBoundingClientRect();
            if (event.clientX < rect.left || event.clientX > rect.right ||
                event.clientY < rect.top || event.clientY > rect.bottom) dialog.close();
        });
    }

    const drawing = document.querySelector('.inspection');
    drawing.querySelector('div').append(document.querySelector('.plate img').cloneNode());
    drawing.addEventListener('toggle', () => {
        if (!drawing.open) return;
        const viewport = drawing.querySelector('div');
        viewport.scrollLeft = (viewport.scrollWidth - viewport.clientWidth) / 2;
        viewport.scrollTop = (viewport.scrollHeight - viewport.clientHeight) / 2;
    });
    connectDialog(document.querySelector('.plate a'), drawing);
    connectDialog(document.querySelector('.more'), document.querySelector('.partners dialog'));

    const options = [...document.querySelectorAll('.challenges button')];
    const examples = document.querySelectorAll('.example img');
    const help = document.querySelector('.help');
    const compact = matchMedia('(max-width:900px)');
    // Keep the contact link in reading order as the FAQ switches columns.
    const faqHead = document.querySelector('#faq .faq-head');
    const contact = document.querySelector('#faq .faq-cta');
    if (faqHead && contact) {
        const wrap = faqHead.parentElement;
        function positionContact() {
            const parent = compact.matches ? wrap : faqHead;
            if (contact.parentElement !== parent) parent.append(contact);
        }
        compact.addEventListener('change', positionContact);
        positionContact();
    }

    const panel = document.querySelector('#challenge-panel');
    const challenges = panel.parentElement;
    const counter = panel.querySelector('.current');
    panel.style.setProperty('--total', options.length);
    function positionExample() {
        const active = options.find(item => item.getAttribute('aria-pressed') === 'true');
        const parent = compact.matches ? active.parentElement : challenges;
        if (panel.parentElement !== parent) parent.append(panel);
    }
    compact.addEventListener('change', positionExample);
    positionExample();
    options.forEach((option, index) => {
        option.addEventListener('click', () => {
            const top = option.getBoundingClientRect().top;
            options.forEach((item, i) => {
                item.setAttribute('aria-pressed', i === index);
                examples[i].classList.toggle('selected', i === index);
            });
            help.href = option.dataset.contact;
            counter.textContent = String(index + 1).padStart(2, '0');
            panel.style.setProperty('--step', index + 1);
            if (compact.matches) {
                // Offset the moved illustration before paint so the tapped row stays put.
                if (panel.parentElement !== option.parentElement) {
                    positionExample();
                    const shift = option.getBoundingClientRect().top - top;
                    if (shift) window.scrollBy({top:shift, behavior:'instant'});
                }
                // Only reveal as much as needed. CSS handles the user's motion preference.
                option.parentElement.scrollIntoView({block:'nearest', behavior:'auto'});
            }
        });
    });
})();
