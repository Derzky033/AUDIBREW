(() => {
    const $ = (sel) => document.querySelector(sel);
    const peso = (n) => '₱' + Number(n).toFixed(2);
    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
    }[c]));

    const MENU_URL = 'api/menu.php';
    const MEDIA_URL = 'api/landing.php';
    const ORDER_URL = 'api/order.php';
    const SLIP_URL = 'slip.php';
    const IDLE_MS = 30000;
    const WARN_MS = 10000;
    const IMAGE_MS = 6000;

    const landing = $('#landing');
    const kiosk = $('#kioskScreen');
    const cartBtn = $('#cartBtn');
    const drawer = $('#drawer');
    const modal = $('#modal');
    const grid = $('#grid');
    const tabs = $('#tabs');
    const idleBar = $('#idleBar');
    const idleProgress = $('#idleProgress');
    const slideshow = $('#slideshow');

    let search = $('#menuSearch');
    if (!search) {
        search = document.createElement('input');
        search.id = 'menuSearch';
        search.className = 'menu-search';
        search.type = 'search';
        search.placeholder = 'Search drinks and snacks';
        search.autocomplete = 'off';
        tabs.parentNode.insertBefore(search, tabs);
    }

    let MENU = [];
    let ADDONS = [];
    let cat = '';
    let query = '';
    let cart = [];
    let idleStart = 0;
    let idleTimer = null;

    let slides = [];
    let slideIdx = 0;
    let slideTimer = null;
    let landingActive = true;
    let soundOn = false;

    function buildLanding(items) {
        if (!items.length) return;
        slideshow.innerHTML = '';
        slides = items.map((m) => {
            const fig = document.createElement('figure');
            fig.className = 'slide';
            const el = document.createElement(m.type === 'video' ? 'video' : 'img');
            el.src = m.src;
            if (m.type === 'video') {
                el.playsInline = true;
                el.preload = 'auto';
                el.muted = true;
                el.addEventListener('ended', () => {
                    if (slides[slideIdx] && slides[slideIdx].el === el) nextSlide();
                });
            } else {
                el.alt = '';
            }
            el.addEventListener('error', () => {
                if (slides[slideIdx] && slides[slideIdx].el === el) {
                    clearTimeout(slideTimer);
                    slideTimer = setTimeout(nextSlide, 800);
                }
            });
            fig.appendChild(el);
            slideshow.appendChild(fig);
            return { fig, el, video: m.type === 'video' };
        });

        if (slides.length > 1) {
            const dots = document.createElement('div');
            dots.className = 'dots';
            slides.forEach(() => dots.appendChild(document.createElement('i')));
            slideshow.appendChild(dots);
        }
        showSlide(0);
    }

    function showSlide(i) {
        clearTimeout(slideTimer);
        slideIdx = i;
        slides.forEach((s, k) => {
            s.fig.classList.toggle('on', k === i);
            if (s.video && k !== i) {
                s.el.pause();
                s.el.currentTime = 0;
            }
        });
        document.querySelectorAll('#slideshow .dots i').forEach((d, k) => d.classList.toggle('on', k === i));

        if (!landingActive || !slides.length) return;
        const cur = slides[i];
        if (cur.video) {
            cur.el.currentTime = 0;
            cur.el.muted = !soundOn;
            const p = cur.el.play();
            if (p) p.catch(() => {});
        } else {
            slideTimer = setTimeout(nextSlide, IMAGE_MS);
        }
    }

    function nextSlide() {
        if (!slides.length) return;
        showSlide((slideIdx + 1) % slides.length);
    }

    function unlockSound() {
        soundOn = true;
        const cur = slides[slideIdx];
        if (cur && cur.video) {
            cur.el.muted = false;
            const p = cur.el.play();
            if (p) p.catch(() => {});
        }
    }

    function pauseLanding() {
        landingActive = false;
        clearTimeout(slideTimer);
        slides.forEach((s) => { if (s.video) s.el.pause(); });
    }

    function resumeLanding() {
        landingActive = true;
        if (slides.length) showSlide(slideIdx);
    }

    async function loadLanding() {
        try {
            const res = await fetch(MEDIA_URL, { cache: 'no-store' });
            if (!res.ok) return;
            const data = await res.json();
            buildLanding(data.items || []);
        } catch {
        }
    }

    function showKiosk() {
        pauseLanding();
        landing.classList.add('is-hidden');
        kiosk.classList.add('active');
        cartBtn.classList.add('visible');
        resetIdle();
    }

    function showLanding() {
        stopIdle();
        cart = [];
        renderCart();
        drawer.classList.remove('on');
        closeModal();
        idleBar.classList.remove('active');
        kiosk.classList.remove('active');
        cartBtn.classList.remove('visible');
        landing.classList.remove('is-hidden');
        cat = '';
        query = '';
        search.value = '';
        buildTabs();
        renderGrid();
        resumeLanding();
    }

    function resetIdle() {
        if (!kiosk.classList.contains('active')) return;
        idleStart = Date.now();
        idleBar.classList.remove('active');
        idleProgress.style.transform = 'scaleX(1)';
        if (!idleTimer) idleTimer = setInterval(tickIdle, 200);
    }

    function tickIdle() {
        const remaining = IDLE_MS - (Date.now() - idleStart);
        if (remaining <= 0) {
            showLanding();
            return;
        }
        if (remaining <= WARN_MS) {
            idleBar.classList.add('active');
            idleProgress.style.transform = `scaleX(${remaining / WARN_MS})`;
        }
    }

    function stopIdle() {
        clearInterval(idleTimer);
        idleTimer = null;
    }

    ['mousemove', 'mousedown', 'touchstart', 'touchmove', 'keydown', 'scroll', 'click']
        .forEach((evt) => document.addEventListener(evt, resetIdle, { passive: true }));

    $('#orderNowBtn').addEventListener('click', (e) => {
        e.stopPropagation();
        unlockSound();
        showKiosk();
    });
    landing.addEventListener('click', () => {
        unlockSound();
        showKiosk();
    });

    const pic = (p) => (p.image
        ? `<img src="${esc(p.image)}" alt="${esc(p.name)}">`
        : '<div class="cup-ph"></div>');

    function buildTabs() {
        const categories = [...new Set(MENU.map((p) => p.category))];
        tabs.innerHTML = ['', ...categories].map((c) =>
            `<button type="button" class="${c === cat ? 'on' : ''}" data-cat="${esc(c)}">${c ? esc(c) : 'All'}</button>`
        ).join('');
    }

    function renderGrid() {
        const term = query.trim().toLowerCase();
        const list = MENU.filter((p) =>
            (!cat || p.category === cat) && (!term || p.name.toLowerCase().includes(term))
        );
        grid.innerHTML = list.length
            ? list.map((p) => {
                const first = p.variants && p.variants[0];
                const multi = p.variants && p.variants.length > 1;
                const price = p.available && first ? (multi ? 'From ' : '') + peso(first.price) : 'Unavailable';
                return `
                    <article class="card${p.available ? '' : ' out'}" data-id="${p.id}">
                        <div class="pic">${pic(p)}</div>
                        <h3>${esc(p.name)}</h3>
                        <div class="from">${price}</div>
                    </article>`;
            }).join('')
            : '<p class="empty">No items match your search.</p>';
    }

    function openProduct(id) {
        const p = MENU.find((m) => m.id === id);
        if (!p) return;

        modal.innerHTML = `
            <form class="box" id="productForm">
                <div class="pic">${pic(p)}</div>
                <h2>${esc(p.name)}</h2>
                <h4>Size</h4>
                <div class="choice">${p.variants.map((v, i) => `
                    <label>
                        <input type="radio" name="variant" value="${v.id}" ${i === 0 ? 'checked' : ''}>
                        ${esc(v.size)} <span>${peso(v.price)}</span>
                    </label>`).join('')}
                </div>
                <h4>Add-ons</h4>
                <div class="choice">${ADDONS.length ? ADDONS.map((a) => `
                    <label>
                        <input type="checkbox" name="addon" value="${a.id}">
                        ${esc(a.name)} <span>+${peso(a.price)}</span>
                    </label>`).join('') : '<p class="note">No add-ons available.</p>'}
                </div>
                <div class="add-row">
                    <div class="qty">
                        <button type="button" data-step="-1">−</button>
                        <b id="qtyVal">1</b>
                        <button type="button" data-step="1">+</button>
                    </div>
                    <button class="btn" type="submit">Add to order</button>
                </div>
                <button class="cancel" type="button" id="cancelProduct">Cancel</button>
            </form>`;
        modal.classList.add('on');

        let qty = 1;
        const form = $('#productForm');

        form.addEventListener('click', (e) => {
            const step = e.target.dataset.step;
            if (!step) return;
            qty = Math.min(20, Math.max(1, qty + Number(step)));
            $('#qtyVal').textContent = qty;
        });

        $('#cancelProduct').addEventListener('click', closeModal);

        form.addEventListener('submit', (e) => {
            e.preventDefault();
            const variantId = Number(form.querySelector('[name=variant]:checked').value);
            const variant = p.variants.find((v) => v.id === variantId);
            const addons = [...form.querySelectorAll('[name=addon]:checked')]
                .map((c) => ADDONS.find((a) => a.id === Number(c.value)))
                .filter(Boolean);
            const unit = variant.price + addons.reduce((sum, a) => sum + a.price, 0);

            cart.push({
                name: p.name,
                size: variant.size,
                variant_id: variantId,
                price: unit,
                addons,
                qty,
            });
            closeModal();
            renderCart();
            resetIdle();
        });
    }

    function closeModal() {
        modal.classList.remove('on');
    }

    modal.addEventListener('click', (e) => {
        if (e.target === modal && !modal.querySelector('.receipt')) closeModal();
    });

    function renderCart() {
        const total = cart.reduce((sum, i) => sum + i.price * i.qty, 0);
        const count = cart.reduce((sum, i) => sum + i.qty, 0);
        $('#cartCount').textContent = count;

        const rows = cart.map((i, k) => `
            <div class="crow">
                <div>
                    <b>${esc(i.name)}</b> (${esc(i.size)})
                    ${i.addons.length ? `<small>${i.addons.map((a) => esc(a.name)).join(', ')}</small>` : ''}
                    <div class="qty">
                        <button type="button" data-k="${k}" data-d="-1">−</button>
                        <b>${i.qty}</b>
                        <button type="button" data-k="${k}" data-d="1">+</button>
                    </div>
                </div>
                <div>${peso(i.price * i.qty)}</div>
            </div>`).join('');

        drawer.innerHTML = `
            <h2>My Order</h2>
            <div class="items">${rows || '<p class="note">Your order is empty.</p>'}</div>
            <div class="total"><span>Total</span><span>${peso(total)}</span></div>
            <p class="note">Payment is cash only at the cashier.</p>
            <button class="btn btn-block" id="confirmOrder" type="button" ${cart.length ? '' : 'disabled'}>Confirm order</button>
            <button class="btn btn-ghost btn-block" id="closeDrawer" type="button">Close</button>`;
    }

    drawer.addEventListener('click', (e) => {
        const t = e.target;
        if (t.id === 'closeDrawer') {
            drawer.classList.remove('on');
            return;
        }
        if (t.id === 'confirmOrder') {
            openReceipt();
            return;
        }
        if (t.dataset.k !== undefined) {
            const k = Number(t.dataset.k);
            cart[k].qty += Number(t.dataset.d);
            if (cart[k].qty < 1) cart.splice(k, 1);
            renderCart();
        }
    });

    cartBtn.addEventListener('click', () => drawer.classList.toggle('on'));

    function openReceipt() {
        if (!cart.length) return;
        const total = cart.reduce((sum, i) => sum + i.price * i.qty, 0);
        const rows = cart.map((i) => `
            <div class="crow">
                <div>
                    <b>${esc(i.name)}</b> (${esc(i.size)})
                    ${i.addons.length ? `<small>+ ${i.addons.map((a) => esc(a.name)).join(', ')}</small>` : ''}
                    <small>${i.qty} x ${peso(i.price)}</small>
                </div>
                <div>${peso(i.price * i.qty)}</div>
            </div>`).join('');

        modal.innerHTML = `
            <div class="box">
                <h2>Confirm Order</h2>
                <h4>Your order</h4>
                <div>${rows}</div>
                <div class="total"><span>Total</span><span>${peso(total)}</span></div>
                <div class="choice">
                    <label>
                        <input type="checkbox" id="agreeCash">
                        I understand that I will pay in cash at the cashier.
                    </label>
                </div>
                <p class="note">Show your slip to the cashier after placing the order.</p>
                <div class="add-row">
                    <button class="btn btn-ghost" type="button" id="backReceipt">Back</button>
                    <button class="btn" type="button" id="placeOrder" disabled>Place order</button>
                </div>
            </div>`;
        modal.classList.add('on');

        const agree = $('#agreeCash');
        const place = $('#placeOrder');
        agree.addEventListener('change', () => {
            place.disabled = !agree.checked;
        });
        $('#backReceipt').addEventListener('click', closeModal);
        place.addEventListener('click', () => placeOrder(place));
    }

    async function placeOrder(btn) {
        btn.disabled = true;
        try {
            const res = await fetch(ORDER_URL, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    items: cart.map((i) => ({
                        variant_id: i.variant_id,
                        qty: i.qty,
                        addons: i.addons.map((a) => a.id),
                    })),
                }),
            });
            const data = await res.json();
            if (!res.ok) throw new Error(data.error || 'The order could not be placed.');
            showSlip(data);
        } catch (err) {
            alert(err.message);
            btn.disabled = false;
        }
    }

    function showSlip(data) {
        const rows = cart.map((i) => `
            <div class="crow">
                <div>
                    <b>${esc(i.name)}</b> (${esc(i.size)})
                    ${i.addons.length ? `<small>+ ${i.addons.map((a) => esc(a.name)).join(', ')}</small>` : ''}
                    <small>${i.qty} x ${peso(i.price)}</small>
                </div>
                <div>${peso(i.price * i.qty)}</div>
            </div>`).join('');
        const when = new Date().toLocaleString('en-PH', { dateStyle: 'medium', timeStyle: 'short' });

        modal.innerHTML = `
            <div class="box receipt">
                <h2>Audibrew Café</h2>
                <p class="note center">San Antonio, San Pedro, Laguna</p>
                <h4>Order number</h4>
                <div class="order-no">${esc(data.order_no)}</div>
                <p class="note center">${esc(when)}</p>
                <h4>Your order</h4>
                <div>${rows}</div>
                <div class="total"><span>Total</span><span>${peso(data.total)}</span></div>
                <p class="eta">Estimated waiting time: <b>${Number(data.eta)} minutes</b></p>
                <p class="note center">Please pay in cash at the cashier.</p>
                <div class="add-row no-print">
                    <button class="btn btn-ghost" type="button" id="printSlip">Print slip</button>
                    <button class="btn" type="button" id="newOrder">New order</button>
                </div>
            </div>`;
        modal.classList.add('on');

        $('#printSlip').addEventListener('click', () => window.print());
        $('#newOrder').addEventListener('click', resetOrder);
        setTimeout(() => window.print(), 300);
    }

    function resetOrder() {
        cart = [];
        renderCart();
        closeModal();
        drawer.classList.remove('on');
        resetIdle();
    }

    grid.addEventListener('click', (e) => {
        const card = e.target.closest('.card');
        if (card && !card.classList.contains('out')) openProduct(Number(card.dataset.id));
    });

    tabs.addEventListener('click', (e) => {
        const btn = e.target.closest('button[data-cat]');
        if (!btn) return;
        cat = btn.dataset.cat;
        buildTabs();
        renderGrid();
    });

    search.addEventListener('input', (e) => {
        query = e.target.value;
        renderGrid();
    });

    async function loadMenu() {
        try {
            const res = await fetch(MENU_URL, { cache: 'no-store' });
            if (!res.ok) throw new Error('Request failed');
            const data = await res.json();

            MENU = data.menu || [];
            MENU.forEach((p) => (p.variants || []).forEach((v) => { v.price = Number(v.price); }));
            ADDONS = (data.addons || []).map((a) => ({ ...a, price: Number(a.price) }));

            buildTabs();
            renderGrid();
        } catch (err) {
            grid.innerHTML = '<p class="empty">The menu could not be loaded. Please inform the staff.</p>';
        }
    }

    renderCart();
    loadMenu();
    loadLanding();
})();