const menuButton = document.querySelector('.menu-toggle');
const navigation = document.querySelector('#main-nav');
function closeMenu() {
    if (!menuButton || !navigation) return;
    menuButton.setAttribute('aria-expanded', 'false');
    navigation.classList.remove('is-open');
    document.body.classList.remove('menu-open');
    document.querySelectorAll('main, .site-footer').forEach(element => { element.inert = false; });
}
menuButton?.addEventListener('click', () => {
    const open = menuButton.getAttribute('aria-expanded') !== 'true';
    menuButton.setAttribute('aria-expanded', String(open));
    navigation?.classList.toggle('is-open', open);
    document.body.classList.toggle('menu-open', open);
    document.querySelectorAll('main, .site-footer').forEach(element => { element.inert = open; });
});
navigation?.querySelectorAll('a').forEach(link => link.addEventListener('click', closeMenu));
document.addEventListener('keydown', event => {
    if (event.key === 'Escape' && navigation?.classList.contains('is-open')) { closeMenu(); menuButton?.focus(); }
});
window.addEventListener('resize', () => { if (window.innerWidth > 900) closeMenu(); });
document.querySelectorAll('form[data-confirm]').forEach(form => form.addEventListener('submit', event => {
    if (!window.confirm(form.dataset.confirm)) event.preventDefault();
}));

const photoInput = document.querySelector('[data-photo-input]');
const photoPreview = document.querySelector('[data-photo-preview]');
let previewUrls = [];
photoInput?.addEventListener('change', () => {
    previewUrls.forEach(url => URL.revokeObjectURL(url));
    previewUrls = [];
    photoPreview.replaceChildren();
    const files = [...photoInput.files];
    const allowed = ['image/jpeg', 'image/png', 'image/webp'];
    const message = files.length > 5
        ? 'Egyszerre legfeljebb 5 képet válassz.'
        : files.some(file => !allowed.includes(file.type) || file.size > 5 * 1024 * 1024)
            ? 'JPG, PNG vagy WebP fotót válassz, képenként legfeljebb 5 MB méretben.'
            : '';
    photoInput.setCustomValidity(message);
    if (message) {
        photoInput.reportValidity();
        return;
    }
    files.forEach(file => {
        const url = URL.createObjectURL(file);
        previewUrls.push(url);
        const image = new Image();
        image.className = 'gallery-photo';
        image.alt = file.name + ' előnézete';
        image.src = url;
        photoPreview.append(image);
    });
});

const catalogSelect = document.querySelector('[data-catalog-car]');
if (catalogSelect) {
    const specs = JSON.parse(document.getElementById('catalog-specs').textContent);
    const form = catalogSelect.form;
    function fillCatalog(overwrite) {
        const spec = specs[catalogSelect.value];
        for (const field of Object.keys(Object.values(specs)[0] ?? {})) {
            const input = form.elements.namedItem(field);
            if (overwrite || !input.value) input.value = spec?.[field] ?? '';
        }
    }
    catalogSelect.addEventListener('change', () => fillCatalog(true));
    fillCatalog(false);
}

const workshop = document.querySelector('[data-workshop]');
if (workshop) {
    const quantities = [...workshop.querySelectorAll('[data-part-quantity]')];
    const levels = { stock: 0, street: 1, sport: 2, race: 3 };
    const number = new Intl.NumberFormat('hu-HU');
    const read = value => value == null || value === '' ? null : Number(value);
    const add = (total, change, count) => total === null || change === null ? null : total + change * count;
    function applyEffect(base, effect, category, gains) {
        if (base === null || effect === null) return null;
        gains.set(category, Math.max(gains.get(category) ?? 0, effect));
        return base + Math.min(0, effect);
    }
    function calculate() {
        const stockPower = read(workshop.dataset.basePower);
        const powerGains = new Map();
        const torqueGains = new Map();
        let power = stockPower;
        let weight = read(workshop.dataset.baseWeight);
        let cost = 0;
        let handling = 0;
        let torque = read(workshop.dataset.baseTorque);
        let style = 0;
        quantities.forEach(input => {
            const quantity = Math.min(10, Math.max(0, Math.trunc(Number(input.value) || 0)));
            if (quantity === 0) return;
            power = applyEffect(power, read(input.dataset.power), input.dataset.category, powerGains);
            torque = applyEffect(torque, read(input.dataset.torque), input.dataset.category, torqueGains);
            weight = add(weight, read(input.dataset.weight), quantity);
            cost = add(cost, read(input.dataset.price), quantity);
            style += Number(input.dataset.style);
            handling += Number(input.dataset.handling) || 0;
        });
        const sum = gains => [...gains.values()].reduce((total, gain) => total + gain, 0);
        power = power === null ? null : Math.max(1, power + sum(powerGains));
        torque = torque === null ? null : Math.max(0, torque + sum(torqueGains));
        weight = weight === null ? null : Math.max(300, weight);
        const hasPerformance = power !== null && weight !== null;
        const values = {
            power, torque, weight, cost,
            acceleration: hasPerformance ? Math.round(Math.max(2, 1.8 + 0.9 * weight / power) * 10) / 10 : null,
            style: Math.min(100, Math.max(0, style)),
            pi: hasPerformance ? Math.min(999, Math.max(100, Math.round(100 + (power / weight) * 1800 + Math.min(90, handling)))) : null,
        };
        Object.entries(values).forEach(([key, value]) => { const output = workshop.querySelector(`[data-estimate="${key}"]`); if (output) output.value = value === null ? '—' : number.format(value); });
        const maximum = Math.max(1, power, stockPower);
        const stockMeter = workshop.querySelector('[data-stock-meter]');
        const planMeter = workshop.querySelector('[data-power-meter]');
        stockMeter.hidden = stockPower === null;
        planMeter.hidden = power === null;
        stockMeter.max = maximum;
        stockMeter.value = stockPower ?? 0;
        planMeter.max = maximum;
        planMeter.value = power ?? 0;
    }
    quantities.forEach(input => input.addEventListener('input', calculate));
    workshop.querySelectorAll('[data-preset]').forEach(button => button.addEventListener('click', () => {
        const desired = levels[button.dataset.preset];
        const selected = new Map();
        quantities.forEach(input => {
            input.value = 0;
            const level = levels[input.dataset.level];
            const previous = selected.get(input.dataset.category);
            if (input.dataset.presetEligible === '1' && level > 0 && level <= desired && (!previous || level > levels[previous.dataset.level])) selected.set(input.dataset.category, input);
        });
        selected.forEach(input => { input.value = 1; });
        workshop.querySelector('[name="level"]').value = button.dataset.preset;
        calculate();
    }));
    const colorInput = workshop.querySelector('[data-color-input]');
    const swatch = workshop.querySelector('[data-color-swatch]');
    const showColor = () => { if (colorInput && swatch && /^#[0-9a-f]{6}$/i.test(colorInput.value)) swatch.style.backgroundColor = colorInput.value; };
    colorInput?.addEventListener('input', showColor);
    showColor();
    calculate();
}

function openAnchorSection(hash) {
    const section = document.getElementById(hash.slice(1));
    if (section?.tagName === 'DETAILS') section.open = true;
}
document.querySelectorAll('a[href^="#"]').forEach(link => link.addEventListener('click', () => {
    openAnchorSection(link.hash);
    if (link.closest('.section-nav')) {
        document.querySelectorAll('.section-nav a').forEach(item => item.removeAttribute('aria-current'));
        link.setAttribute('aria-current', 'location');
    }
}));
if (window.location.hash) openAnchorSection(window.location.hash);
