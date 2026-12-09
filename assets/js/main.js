/**
 * MDHL Store theme script (no jQuery).
 * Dialogs, AJAX cart + drawer, Buy now, wishlist, quick view, live search, filters,
 * quantity buttons, photo reviews, sticky add-to-cart, hide-on-scroll header.
 */
(() => {
	'use strict';

	const M = window.MDHL || {};
	const t = M.i18n || {};
	const $ = (sel, root = document) => root.querySelector(sel);
	const $$ = (sel, root = document) => Array.from(root.querySelectorAll(sel));
	const endpoint = (name) => (M.ajax || '').replace('%%endpoint%%', name);

	/* ---------- Toast ---------- */
	const toastEl = $('[data-toast]');
	let toastTimer;
	function toast(message, isError = false) {
		if (!toastEl || !message) return;
		toastEl.textContent = message;
		toastEl.classList.toggle('is-error', isError);
		toastEl.hidden = false;
		clearTimeout(toastTimer);
		toastTimer = setTimeout(() => { toastEl.hidden = true; }, 3200);
	}

	/* ---------- Dialogs (drawers, modals) ---------- */
	function openDialog(id) {
		const dlg = document.getElementById(id);
		if (!dlg || typeof dlg.showModal !== 'function') return false;
		$$('dialog[open]').forEach((d) => d !== dlg && d.close());
		if (!dlg.open) dlg.showModal();
		document.body.classList.add('has-dialog');
		dlg.dispatchEvent(new CustomEvent('mdhl:open'));
		return true;
	}
	$$('dialog').forEach((dlg) => {
		dlg.addEventListener('close', () => {
			if (!$('dialog[open]')) document.body.classList.remove('has-dialog');
		});
		// Click on the backdrop (the dialog element itself) closes it.
		dlg.addEventListener('click', (e) => { if (e.target === dlg) dlg.close(); });
	});
	document.addEventListener('click', (e) => {
		const opener = e.target.closest('[data-open]');
		if (opener && openDialog(opener.dataset.open)) {
			e.preventDefault();
			return;
		}
		const closer = e.target.closest('[data-close]');
		if (closer) closer.closest('dialog')?.close();
	});

	/* ---------- Header: hide on scroll down, show on scroll up ---------- */
	const header = $('[data-header]');
	if (header) {
		// Lakri-style pill: slides away while scrolling down, comes back on any scroll up.
		let lastY = window.scrollY;
		let ticking = false;
		const onScroll = () => {
			const y = window.scrollY;
			if (y < 120 || y < lastY - 4) header.classList.remove('is-hidden');
			else if (y > lastY + 4 && !document.body.classList.contains('has-dialog') && !header.contains(document.activeElement)) header.classList.add('is-hidden');
			lastY = y;
			ticking = false;
		};
		window.addEventListener('scroll', () => {
			if (!ticking) { ticking = true; requestAnimationFrame(onScroll); }
		}, { passive: true });
		header.addEventListener('focusin', () => header.classList.remove('is-hidden'));
	}

	/* ---------- Cart ---------- */
	const cartBody = $('[data-cart-body]');
	let cartNonce = '';

	function renderCart(data) {
		if (!data) return;
		cartNonce = data.nonce || cartNonce;
		$$('[data-cart-count]').forEach((el) => {
			el.textContent = data.count;
			el.hidden = !data.count;
		});
		if (cartBody && typeof data.html === 'string') cartBody.innerHTML = data.html;
	}

	async function request(name, { method = 'GET', body = null, params = null } = {}) {
		let url = endpoint(name);
		if (params) url += (url.includes('?') ? '&' : '?') + new URLSearchParams(params);
		const res = await fetch(url, { method, body, credentials: 'same-origin', headers: { Accept: 'application/json' } });
		const json = await res.json().catch(() => null);
		if (!json) throw new Error(t.error);
		return json;
	}

	async function loadCart() {
		if (!M.ajax) return;
		try {
			const json = await request('mdhl_cart');
			if (json.success) renderCart(json.data);
		} catch (err) { /* keep the server-rendered count */ }
	}

	// Load the drawer when it opens; refresh counts on load only if WooCommerce says the cart has items
	// (keeps cached pages correct without a request for every visitor).
	$('#cart-drawer')?.addEventListener('mdhl:open', loadCart);
	if (/(^|;\s*)woocommerce_items_in_cart=1/.test(document.cookie)) loadCart();
	window.addEventListener('pageshow', (e) => { if (e.persisted) loadCart(); });

	async function addToCart(formData, trigger) {
		trigger?.classList.add('is-loading');
		try {
			const json = await request('mdhl_add_to_cart', { method: 'POST', body: formData });
			if (!json.success) {
				toast(json.data?.message || t.error, true);
				return false;
			}
			renderCart(json.data);
			if (M.redirect === 'yes' && M.cartUrl) {
				window.location.href = M.cartUrl;
				return true;
			}
			if (trigger) {
				trigger.classList.add('is-added');
				setTimeout(() => trigger.classList.remove('is-added'), 1600);
			}
			$('#quick-view')?.open && $('#quick-view').close();
			if (!openDialog('cart-drawer')) toast(t.added);
			return true;
		} catch (err) {
			toast(t.error, true);
			return false;
		} finally {
			trigger?.classList.remove('is-loading');
		}
	}

	// Card "Add to cart" links (simple products).
	document.addEventListener('click', (e) => {
		const link = e.target.closest('[data-add-to-cart]');
		if (!link || !M.ajax) return;
		e.preventDefault();
		const fd = new FormData();
		fd.append('product_id', link.dataset.addToCart);
		fd.append('quantity', '1');
		addToCart(fd, link);
	});

	// Product-page and quick-view forms. "Buy now" submits normally and the server redirects to checkout.
	document.addEventListener('submit', (e) => {
		const form = e.target;
		const isProductForm = form.matches('.single-product div.product form.cart, form[data-ajax-cart]');
		if (!isProductForm || !M.ajax || form.closest('.product-type-grouped, .product-type-external')) return;
		const submitter = e.submitter;
		const isVariable = form.classList.contains('variations_form');
		const variationField = form.querySelector('input[name="variation_id"]');
		if (isVariable && (!variationField || !variationField.value || variationField.value === '0')) {
			e.preventDefault();
			toast(t.chooseOptions, true);
			return;
		}
		if (submitter && submitter.name === 'mdhl-buy-now') return; // native submit → checkout
		e.preventDefault();
		const fd = new FormData(form, submitter || undefined);
		if (!fd.get('product_id')) fd.set('product_id', fd.get('add-to-cart') || submitter?.value || '');
		addToCart(fd, submitter || form.querySelector('[type="submit"]'));
	});

	// Drawer quantity / remove.
	cartBody?.addEventListener('click', async (e) => {
		const btn = e.target.closest('[data-cart-qty]');
		if (!btn) return;
		const item = btn.closest('[data-key]');
		if (!item) return;
		item.classList.add('is-busy');
		const fd = new FormData();
		fd.append('key', item.dataset.key);
		fd.append('qty', btn.dataset.cartQty);
		fd.append('nonce', cartNonce);
		try {
			const json = await request('mdhl_cart_set', { method: 'POST', body: fd });
			if (json.success) renderCart(json.data);
			else { toast(json.data?.message || t.error, true); loadCart(); }
		} catch (err) {
			toast(t.error, true);
			loadCart();
		}
	});

	/* ---------- Quantity − / + ---------- */
	document.addEventListener('click', (e) => {
		const btn = e.target.closest('.quantity .qty-btn');
		if (!btn) return;
		const input = btn.parentElement.querySelector('input.qty');
		if (!input || input.readOnly || input.type === 'hidden') return;
		const step = parseFloat(input.step) || 1;
		const min = input.min !== '' ? parseFloat(input.min) : 0;
		const max = input.max !== '' ? parseFloat(input.max) : Infinity;
		const next = Math.min(max, Math.max(min, (parseFloat(input.value) || 0) + step * Number(btn.dataset.qty)));
		input.value = next;
		input.dispatchEvent(new Event('change', { bubbles: true }));
		input.dispatchEvent(new Event('input', { bubbles: true }));
		// Cart page: let WooCommerce's "Update cart" button know something changed.
		const update = document.querySelector('button[name="update_cart"]');
		if (update) update.disabled = false;
	});

	/* ---------- Wishlist (cookie mdhl_wl = "12.45.78") ---------- */
	const WL = 'mdhl_wl';
	const readWl = () => {
		const m = document.cookie.match(/(?:^|;\s*)mdhl_wl=([\d.]*)/);
		return m && m[1] ? m[1].split('.').filter(Boolean) : [];
	};
	const writeWl = (ids) => {
		document.cookie = `${WL}=${ids.slice(-60).join('.')}; path=/; max-age=${ids.length ? 31536000 : 0}; SameSite=Lax`;
	};
	function paintWl() {
		const ids = readWl();
		$$('[data-wishlist]').forEach((btn) => {
			const on = ids.includes(btn.dataset.wishlist);
			btn.setAttribute('aria-pressed', on ? 'true' : 'false');
			const label = on ? t.wlRemove : t.wlAdd;
			const text = btn.querySelector('[data-wl-label]');
			if (text) text.textContent = label;
			else btn.setAttribute('aria-label', label);
		});
		$$('[data-wl-count]').forEach((el) => {
			el.textContent = ids.length;
			el.hidden = !ids.length;
		});
	}
	document.addEventListener('click', (e) => {
		const btn = e.target.closest('[data-wishlist]');
		if (!btn) return;
		const id = btn.dataset.wishlist;
		let ids = readWl();
		ids = ids.includes(id) ? ids.filter((x) => x !== id) : [...ids, id];
		writeWl(ids);
		paintWl();
		if (btn.closest('[data-wishlist-page]') && !ids.includes(id)) btn.closest('li.product')?.remove();
	});
	paintWl();

	const wlPage = $('[data-wishlist-page]');
	if (wlPage) {
		const ids = readWl();
		if (!ids.length || !M.ajax) {
			wlPage.innerHTML = `<p class="drawer-empty">${t.wlEmpty}</p>`;
		} else {
			request('mdhl_wishlist', { params: { ids: ids.join('.') } })
				.then((json) => {
					wlPage.innerHTML = json.success && json.data.html ? json.data.html : `<p class="drawer-empty">${t.wlEmpty}</p>`;
					// Drop IDs of products that no longer exist.
					if (json.success && Array.isArray(json.data.valid)) {
						writeWl(ids.filter((id) => json.data.valid.map(String).includes(id)));
					}
					paintWl();
				})
				.catch(() => { wlPage.innerHTML = `<p class="drawer-empty">${t.error}</p>`; });
		}
	}

	/* ---------- Quick view ---------- */
	const qvBody = $('[data-qv-body]');
	document.addEventListener('click', async (e) => {
		const btn = e.target.closest('[data-quick-view]');
		if (!btn || !qvBody || !M.ajax) return;
		e.preventDefault();
		qvBody.innerHTML = `<p class="drawer-loading">${t.loading}</p>`;
		openDialog('quick-view');
		try {
			const json = await request('mdhl_quick_view', { params: { id: btn.dataset.quickView } });
			qvBody.innerHTML = json.success ? json.data.html : `<p class="drawer-loading">${json.data?.message || t.error}</p>`;
			paintWl();
		} catch (err) {
			qvBody.innerHTML = `<p class="drawer-loading">${t.error}</p>`;
		}
	});

	/* ---------- Live search ---------- */
	$$('[data-live-search]').forEach((form) => {
		const input = form.querySelector('input[type="search"]');
		const cat = form.querySelector('select[name="product_cat"]');
		const out = form.querySelector('[data-live-results]');
		if (!input || !out || !M.ajax) return;
		let timer;
		let controller;
		const run = () => {
			const q = input.value.trim();
			if (q.length < 2) { out.innerHTML = ''; return; }
			controller?.abort();
			controller = new AbortController();
			const params = new URLSearchParams({ q, cat: cat ? cat.value : '' });
			fetch(`${endpoint('mdhl_search')}${endpoint('mdhl_search').includes('?') ? '&' : '?'}${params}`, { signal: controller.signal, credentials: 'same-origin' })
				.then((r) => r.json())
				.then((json) => { if (json.success) out.innerHTML = json.data.html; })
				.catch(() => {});
		};
		input.addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(run, 250); });
		cat?.addEventListener('change', run);
	});
	$('#search-dialog')?.addEventListener('mdhl:open', () => setTimeout(() => $('#search-dialog input[type="search"]')?.focus(), 30));

	/* ---------- Sort select + filter form ---------- */
	$$('.woocommerce-ordering select').forEach((sel) => sel.addEventListener('change', () => sel.form.submit()));

	$$('[data-filter-form]').forEach((form) => {
		form.addEventListener('submit', (e) => {
			// Build clean URLs: filter_color=red,blue instead of mdhl_f_color[]=red&mdhl_f_color[]=blue.
			e.preventDefault();
			const params = new URLSearchParams();
			const attrs = {};
			for (const [key, value] of new FormData(form)) {
				if (value === '') continue;
				const m = key.match(/^mdhl_f_(.+)\[\]$/);
				if (m) (attrs[m[1]] = attrs[m[1]] || []).push(value);
				else params.append(key, value);
			}
			Object.entries(attrs).forEach(([attr, values]) => {
				params.set(`filter_${attr}`, values.join(','));
				params.set(`query_type_${attr}`, 'or');
			});
			const url = new URL(form.action, window.location.href);
			params.forEach((v, k) => url.searchParams.set(k, v));
			window.location.href = url.toString();
		});
	});

	/* ---------- Review photos ---------- */
	const photoInput = $('#mdhl-review-photos');
	if (photoInput) {
		const form = photoInput.closest('form');
		if (form) form.enctype = 'multipart/form-data';
		photoInput.addEventListener('change', () => {
			const max = Number(photoInput.dataset.max) || 4;
			if (photoInput.files.length > max) {
				toast(t.maxPhotos.replace('%d', max), true);
				photoInput.value = '';
			}
		});
	}

	/* ---------- Sticky add to cart (phones) ---------- */
	const sticky = $('[data-sticky-atc]');
	const mainButton = $('.single-product div.product form.cart .single_add_to_cart_button');
	if (sticky && mainButton && 'IntersectionObserver' in window) {
		const io = new IntersectionObserver(([entry]) => {
			sticky.hidden = entry.isIntersecting || entry.boundingClientRect.top > 0;
		});
		io.observe(mainButton);
		sticky.querySelector('[data-sticky-submit]')?.addEventListener('click', () => {
			const form = mainButton.form;
			if (form && !form.classList.contains('variations_form')) {
				form.requestSubmit(mainButton);
			} else {
				form?.scrollIntoView({ behavior: 'smooth', block: 'center' });
			}
		});
	}
})();

/* ---------- Logo: living logo + charge & launch ----------
 * After lakri.pk (charge, pop, sheen, letters in turn) and bilalafridi.com (idle fidgets, pointer lean, scroll jelly).
 *   idle     every 12-20s: a glint, one letter revs and darts, or a lean ripple runs through the word
 *   pointer  the word leans toward the cursor (header logo, mouse only)
 *   scroll   leans back with scroll speed, speed streaks grow, springs back like jelly
 *   hover 1.5s (mouse) / long-press (touch): charge -> flash, streaks, letters dash, grinder sparks, sheen
 * CSS: "MDHL logo" + "Living logo" in main.css. Off with prefers-reduced-motion.
 */
(() => {
	'use strict';
	if (matchMedia('(prefers-reduced-motion: reduce)').matches) return;
	const fine = matchMedia('(hover: hover) and (pointer: fine)').matches;
	const clamp = (v, a, b) => Math.max(a, Math.min(b, v));
	const rand = (a, b) => a + Math.random() * (b - a);

	document.querySelectorAll('.site-brand').forEach((brand) => {
		const wrap = brand.querySelector('.logo-wrap');
		const svg = brand.querySelector('.mdhl-logo-svg');
		if (!wrap || !svg) return;
		const isHeader = !!brand.closest('.site-header');
		const paths = Array.from(svg.querySelectorAll('path'));
		// Letter groups in logo.svg: M = paths 5,2,6; D = 3; H = 1; L = 4 (1-based).
		const letters = [[4, 1, 5], [2], [0], [3]].map((g) => g.map((i) => paths[i]).filter(Boolean));
		const streaks = wrap.querySelector('.logo-streaks');
		let busy = false;
		let timer = 0;

		const flash = (cls, ms) => { brand.classList.add(cls); setTimeout(() => brand.classList.remove(cls), ms); };

		// Grinder sparks: thin glowing streaks thrown back and down, with gravity.
		const sparks = (x, y, n, spread) => {
			if (typeof Element.prototype.animate !== 'function') return;
			for (let i = 0; i < n; i++) {
				const s = document.createElement('span');
				s.className = 'logo-spark';
				wrap.append(s);
				const ang = rand(160, 215) * Math.PI / 180;           // mostly backwards (left)
				const dist = rand(spread * 0.5, spread);
				const dx = Math.cos(ang) * dist, dy = Math.sin(ang) * dist * 0.6;
				const fall = rand(14, 34), rot = (ang * 180 / Math.PI);
				s.animate([
					{ transform: `translate(${x}px,${y}px) rotate(${rot}deg) scaleX(.4)`, opacity: 1 },
					{ transform: `translate(${x + dx * 0.6}px,${y + dy * 0.6}px) rotate(${rot + 8}deg) scaleX(1.2)`, opacity: 1, offset: 0.45 },
					{ transform: `translate(${x + dx}px,${y + dy + fall}px) rotate(${rot + 25}deg) scaleX(.6)`, opacity: 0 },
				], { duration: rand(450, 750), delay: rand(0, 90), easing: 'cubic-bezier(.2,.7,.4,1)' }).onfinish = () => s.remove();
			}
		};

		// Charge & launch
		const launch = () => {
			brand.classList.remove('is-charging');
			brand.classList.add('is-launch');
			const r = wrap.getBoundingClientRect();
			letters.forEach((g, i) => setTimeout(() => {
				const b = g[0].getBoundingClientRect();
				sparks(b.left - r.left + 2, b.bottom - r.top - 3, 5, 38);
			}, 80 + i * 70));
			setTimeout(() => sparks(4, r.height * 0.55, 10, 70), 60);
			setTimeout(() => { brand.classList.remove('is-launch'); busy = false; }, 1400);
		};
		const charge = () => {
			if (busy) return;
			busy = true;
			brand.classList.add('is-charging');
			timer = setTimeout(launch, 1500);
		};
		const cancel = () => {
			if (!brand.classList.contains('is-charging')) return;
			clearTimeout(timer);
			brand.classList.remove('is-charging');
			busy = false;
		};
		if (fine) {
			brand.addEventListener('mouseenter', charge);
			brand.addEventListener('mouseleave', cancel);
		} else {
			// Touch: press and hold the logo (a normal tap still goes home).
			let held = false;
			brand.addEventListener('touchstart', () => { held = false; charge(); setTimeout(() => { held = true; }, 400); }, { passive: true });
			brand.addEventListener('touchend', (e) => { if (brand.classList.contains('is-charging') && !held) cancel(); else if (held) e.preventDefault(); });
			brand.addEventListener('contextmenu', (e) => e.preventDefault());
		}

		if (!isHeader) return;   // idle life, pointer lean and scroll physics: header logo only

		// Idle fidgets
		const fidget = () => {
			setTimeout(() => {
				if (!busy && !document.hidden && brand.getBoundingClientRect().bottom > 0) {
					const pick = Math.random();
					if (pick < 0.35) flash('lg-glint', 950);
					else if (pick < 0.7) {
						const g = letters[1 + Math.floor(Math.random() * (letters.length - 1))];
						g.forEach((p) => p.classList.add('lg-rev'));
						const r = wrap.getBoundingClientRect(), b = g[0].getBoundingClientRect();
						setTimeout(() => sparks(b.left - r.left, b.bottom - r.top - 3, 4, 30), 420);
						setTimeout(() => g.forEach((p) => p.classList.remove('lg-rev')), 780);
					} else flash('lg-ripple', 1300);
				}
				fidget();
			}, rand(12000, 20000));
		};
		fidget();

		// Pointer lean + scroll speed with spring physics, in one rAF loop.
		let px = -1e4, lean = 0, jel = 0, jelV = 0, speed = 0, lastY = window.scrollY, last = '';
		if (fine) document.addEventListener('pointermove', (e) => { px = e.clientX; }, { passive: true });
		window.addEventListener('scroll', () => {
			const v = window.scrollY - lastY;
			lastY = window.scrollY;
			jelV = clamp(jelV + clamp(v / 300, -0.4, 0.4), -0.8, 0.8);
			speed = clamp(speed + Math.abs(v) / 400, 0, 1);
		}, { passive: true });
		streaks?.classList.add('is-speed');
		const tick = () => {
			if (!busy) {
				const r = svg.getBoundingClientRect();
				const dx = px - (r.left + r.width / 2);
				const near = fine && Math.abs(dx) < 900;
				const leanT = near ? -clamp(dx / 600, -1, 1) * 6 : 0;   // lean toward the pointer
				lean += (leanT - lean) * 0.08;
				jelV += (-160 * jel - 9 * jelV) / 60;
				jel += jelV / 60;
				speed *= 0.92;
				const t = `skewX(${(lean + jel * 14).toFixed(2)}deg) scale(${(1 + Math.abs(jel) * 0.12).toFixed(4)}, ${(1 - Math.abs(jel) * 0.1).toFixed(4)})`;
				if (t !== last) { svg.style.transform = t; last = t; }
				if (streaks) wrap.style.setProperty('--speed', speed > 0.02 ? speed.toFixed(3) : '0');
			}
			requestAnimationFrame(tick);
		};
		requestAnimationFrame(tick);
	});
})();
