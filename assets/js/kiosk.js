(() => {
  const $ = (s) => document.querySelector(s);
  const peso = (n) => '₱' + Number(n).toFixed(2);
  const esc = (s) => String(s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const API = window.API || 'api/order.php';
  const SLIP = window.SLIP || 'slip.php';
  const normalize = (list) => list.map((a) => ({ ...a, price: Number(a.price) }));
  let MENU = window.MENU || [];
  let ADDONS = normalize(window.ADDONS || []);
  let cat = '';
  let cart = [];

  const pic = (p) => (p.image ? `<img src="${esc(p.image)}" alt="${esc(p.name)}">` : '<div class="cup-ph"></div>');

  function renderGrid() {
    $('#grid').innerHTML = MENU.filter((p) => !cat || p.category === cat).map((p) => `
      <div class="card ${p.available ? '' : 'out'}" data-id="${p.id}">
        <div class="pic">${pic(p)}</div>
        <h3>${esc(p.name)}</h3>
        <div class="from">${p.available ? (p.variants.length > 1 ? 'From ' : '') + peso(p.variants[0].price) : 'Unavailable'}</div>
      </div>`).join('');
  }

  function tilt(e) {
    const c = e.target.closest('.card');
    document.querySelectorAll('.card').forEach((x) => { if (x !== c) x.style.transform = ''; });
    if (!c || c.classList.contains('out')) return;
    const b = c.getBoundingClientRect();
    const x = (e.clientX - b.left) / b.width - 0.5;
    const y = (e.clientY - b.top) / b.height - 0.5;
    c.style.transform = `perspective(900px) rotateY(${x * 18}deg) rotateX(${-y * 18}deg) scale(1.03)`;
  }

  function openProduct(id) {
    const p = MENU.find((m) => m.id === id);
    $('#modal').innerHTML = `<form class="box" id="pf">
      <div class="pic" style="display:grid;place-items:center;height:130px">${pic(p)}</div>
      <h2 class="script" style="font-size:42px;text-align:center">${esc(p.name)}</h2>
      <strong>Size</strong><div class="choice">${p.variants.map((v, i) => `<label><input type="radio" name="v" value="${v.id}" ${i === 0 ? 'checked' : ''}>${esc(v.size)} ${peso(v.price)}</label>`).join('')}</div>
      <strong>Add-ons</strong><div class="choice">${ADDONS.map((a) => `<label><input type="checkbox" name="a" value="${a.id}">${esc(a.name)} +${peso(a.price)}</label>`).join('')}</div>
      <div class="inline" style="justify-content:space-between"><span class="qty"><button type="button" data-d="-1">−</button><b id="q">1</b><button type="button" data-d="1">+</button></span><button class="btn">Add to order</button></div>
      <p style="text-align:center"><a href="#" id="cl" style="color:var(--mute)">Cancel</a></p></form>`;
    $('#modal').classList.add('on');
    let q = 1;
    const f = $('#pf');
    f.addEventListener('click', (e) => {
      const d = e.target.dataset.d;
      if (d) { q = Math.min(20, Math.max(1, q + Number(d))); $('#q').textContent = q; }
    });
    $('#cl').onclick = (e) => { e.preventDefault(); closeModal(); };
    f.onsubmit = (e) => {
      e.preventDefault();
      const vid = Number(f.querySelector('[name=v]:checked').value);
      const v = p.variants.find((x) => x.id === vid);
      const ad = [...f.querySelectorAll('[name=a]:checked')].map((c) => ADDONS.find((a) => a.id === Number(c.value)));
      cart.push({ name: p.name, size: v.size, variant_id: vid, price: v.price + ad.reduce((s, a) => s + Number(a.price), 0), addons: ad, qty: q });
      closeModal(); renderCart();
    };
  }
  const closeModal = () => $('#modal').classList.remove('on');

  function renderCart() {
    const total = cart.reduce((s, i) => s + i.price * i.qty, 0);
    $('#cartCount').textContent = cart.reduce((s, i) => s + i.qty, 0);
    $('#drawer').innerHTML = `<h2 class="script">My Order</h2><div class="items">${cart.length ? cart.map((i, k) => `
      <div class="crow"><div><b>${esc(i.name)}</b> (${esc(i.size)})<small>${i.addons.map((a) => esc(a.name)).join(', ')}</small>
      <span class="qty"><button data-k="${k}" data-d="-1">−</button>${i.qty}<button data-k="${k}" data-d="1">+</button></span></div><div>${peso(i.price * i.qty)}</div></div>`).join('') : '<p>Your order is empty.</p>'}</div>
      <h3 class="inline" style="justify-content:space-between"><span>Total</span><span>${peso(total)}</span></h3>
      <p style="color:var(--mute);font-size:13px">Payment is cash only at the cashier.</p>
      <button class="btn" id="confirm" ${cart.length ? '' : 'disabled'}>Confirm order</button>
      <button class="btn ghost" id="close" style="margin-top:8px">Close</button>`;
  }

  async function confirmOrder() {
    const btn = $('#confirm');
    btn.disabled = true;
    try {
      const r = await fetch(API, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ items: cart.map((i) => ({ variant_id: i.variant_id, qty: i.qty, addons: i.addons.map((a) => a.id) })) }) });
      const d = await r.json();
      if (!r.ok) throw new Error(d.error || 'The order could not be placed.');
      location.href = `${SLIP}?id=${d.id}&print=1`;
    } catch (err) { alert(err.message); btn.disabled = false; }
  }

  $('#grid').addEventListener('click', (e) => {
    const c = e.target.closest('.card');
    if (c && !c.classList.contains('out')) openProduct(Number(c.dataset.id));
  });
  $('#grid').addEventListener('mousemove', tilt);
  $('#grid').addEventListener('mouseleave', () => document.querySelectorAll('.card').forEach((x) => (x.style.transform = '')));
  $('#tabs').addEventListener('click', (e) => {
    if (e.target.tagName !== 'BUTTON') return;
    cat = e.target.dataset.cat;
    document.querySelectorAll('#tabs button').forEach((b) => b.classList.toggle('on', b === e.target));
    renderGrid();
  });
  $('#cartBtn').onclick = () => $('#drawer').classList.toggle('on');
  $('#modal').addEventListener('click', (e) => { if (e.target.id === 'modal') closeModal(); });
  $('#drawer').addEventListener('click', (e) => {
    if (e.target.id === 'close') return $('#drawer').classList.remove('on');
    if (e.target.id === 'confirm') return confirmOrder();
    if (e.target.dataset.k !== undefined) {
      const i = cart[Number(e.target.dataset.k)];
      i.qty += Number(e.target.dataset.d);
      if (i.qty < 1) cart.splice(Number(e.target.dataset.k), 1);
      renderCart();
    }
  });
  function showHero(src) {
    if (!src) return;
    const img = $('#heroImg');
    img.src = src;
    img.hidden = false;
    $('#cupArt').hidden = true;
  }

  function buildTabs() {
    const categories = [...new Set(MENU.map((p) => p.category))];
    $('#tabs').innerHTML = ['', ...categories].map((c, i) =>
      `<button class="${i === 0 ? 'on' : ''}" data-cat="${esc(c)}">${c ? esc(c) : 'All'}</button>`).join('');
  }

  async function load() {
    if (!window.MENU) {
      try {
        const response = await fetch('api/menu.php', { cache: 'no-store' });
        if (!response.ok) throw new Error('Request failed');
        const data = await response.json();
        MENU = data.menu;
        ADDONS = normalize(data.addons);
        showHero(data.hero);
      } catch (error) {
        $('#grid').innerHTML = '<p>The menu could not be loaded. Please inform the staff.</p>';
        return;
      }
    }
    buildTabs();
    renderGrid();
  }

  renderCart();
  load();
})();
