/* CompuWorld theme behaviour: menus, search suggestions, product rows, laptop finder. */
(function () {
	'use strict';
	var $ = function (s, r) { return (r || document).querySelector(s); };
	var $$ = function (s, r) { return [].slice.call((r || document).querySelectorAll(s)); };

	/* Show a random handful from each homepage row, cheapest first (as on the live site). */
	$$('.cw-home .v4-row[data-pick]').forEach(function (row) {
		var n = +row.getAttribute('data-pick'), cards = [].slice.call(row.children);
		if (cards.length > n) {
			for (var i = cards.length - 1; i > 0; i--) {
				var j = Math.floor(Math.random() * (i + 1)), t = cards[i];
				cards[i] = cards[j]; cards[j] = t;
			}
			cards.slice(n).forEach(function (c) { c.remove(); });
			cards = cards.slice(0, n);
		}
		cards.sort(function (a, b) { return a.getAttribute('data-price') - b.getAttribute('data-price'); });
		cards.forEach(function (c) { row.appendChild(c); });
		row.classList.add('is-picked');
		row.scrollLeft = 0; // Moving cards around can leave the row part-scrolled.
		addRowButtons(row);
	});

	function addRowButtons(row) {
		var nav = document.createElement('div');
		nav.className = 'v4-rownav';
		nav.innerHTML = '<button type="button" class="v4-rownav__btn" aria-label="Previous products">‹</button><button type="button" class="v4-rownav__btn" aria-label="Next products">›</button>';
		var prev = nav.children[0], next = nav.children[1];
		function update() {
			var max = row.scrollWidth - row.clientWidth;
			nav.hidden = max < 8;
			prev.disabled = row.scrollLeft < 8;
			next.disabled = row.scrollLeft > max - 8;
		}
		function move(d) { row.scrollBy({ left: d * row.clientWidth * 0.8, behavior: 'smooth' }); }
		prev.addEventListener('click', function () { move(-1); });
		next.addEventListener('click', function () { move(1); });
		row.addEventListener('scroll', update, { passive: true });
		window.addEventListener('resize', update);
		row.after(nav);
		update();
	}

	/* Laptop finder. */
	var finder = $('.v4-finder[data-finder]');
	if (finder) {
		var data = JSON.parse(finder.getAttribute('data-finder'));
		var state = { use: 'laptops', tier: 'entry' };
		var cta = $('.v4-cta', finder), label = $('.v4-cta__label', finder);
		var refresh = function () {
			var n = data.counts[state.use][state.tier];
			var url = new URL(data.urls[state.use], location.href);
			url.searchParams.set(state.tier === 'entry' ? 'max_price' : 'min_price', state.tier === 'entry' ? '999' : '1000');
			cta.href = url;
			label.textContent = 'Show ' + n + (n === 1 ? ' laptop' : ' laptops');
		};
		$$('.v4-seg', finder).forEach(function (seg) {
			var buttons = $$('button', seg);
			var choose = function (i, focus) {
				buttons.forEach(function (b, k) {
					b.setAttribute('aria-checked', String(k === i));
					b.tabIndex = k === i ? 0 : -1;
				});
				$('.v4-seg__thumb', seg).style.transform = 'translateX(' + i * 100 + '%)';
				state[buttons[i].dataset.k] = buttons[i].dataset.v;
				if (focus) { buttons[i].focus(); }
				refresh();
			};
			buttons.forEach(function (b, i) {
				b.addEventListener('click', function () { choose(i); });
				b.addEventListener('keydown', function (e) {
					if (/^Arrow/.test(e.key)) { e.preventDefault(); choose(1 - i, true); }
				});
			});
			choose(0);
		});
	}

	/* Search suggestions, from WooCommerce's own public Store API. */
	function suggest(form) {
		var input = $('input[type="search"]', form);
		if (!input || !window.cwData) { return; }
		var box = document.createElement('div'), timer, seq = 0, active = -1;
		box.className = 'v4-suggest';
		box.hidden = true;
		form.appendChild(box);
		function text(tag, cls, value) {
			var e = document.createElement(tag);
			e.className = cls;
			e.textContent = value;
			return e;
		}
		function decode(s) {
			return new DOMParser().parseFromString(s, 'text/html').documentElement.textContent;
		}
		function show(items, q) {
			box.textContent = '';
			active = -1;
			items.forEach(function (p) {
				var a = document.createElement('a');
				a.href = p.permalink;
				if (p.images[0]) {
					var img = document.createElement('img');
					img.src = p.images[0].thumbnail;
					img.alt = '';
					a.appendChild(img);
				} else {
					a.appendChild(text('span', 'v4-suggest__ph', ''));
				}
				a.appendChild(text('span', 'v4-suggest__name', decode(p.name)));
				var unit = Math.pow(10, p.prices.currency_minor_unit);
				a.appendChild(text('span', 'v4-suggest__price', p.prices.currency_prefix + (p.prices.price / unit).toLocaleString('en-US', { minimumFractionDigits: 2 })));
				box.appendChild(a);
			});
			if (items.length) {
				var all = text('a', 'v4-suggest__all', 'See all results ›');
				all.href = cwData.search + '?s=' + encodeURIComponent(q) + '&post_type=product';
				box.appendChild(all);
			} else {
				box.appendChild(text('p', 'v4-suggest__none', 'No products found.'));
			}
			box.hidden = false;
		}
		input.addEventListener('input', function () {
			clearTimeout(timer);
			var q = input.value.trim(), id = ++seq;
			if (q.length < 2) { box.hidden = true; return; }
			timer = setTimeout(function () {
				var url = new URL(cwData.api);
				url.searchParams.set('search', q);
				url.searchParams.set('per_page', '6');
				fetch(url).then(function (r) { return r.ok ? r.json() : []; }).then(function (items) {
					if (id === seq) { show(items, q); }
				}).catch(function () { box.hidden = true; });
			}, 220);
		});
		input.addEventListener('keydown', function (e) {
			var links = $$('a', box);
			if (e.key === 'Escape') { box.hidden = true; }
			if (box.hidden || !links.length) { return; }
			if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
				e.preventDefault();
				active = (active + (e.key === 'ArrowDown' ? 1 : -1) + links.length) % links.length;
				links.forEach(function (a, i) { a.classList.toggle('is-active', i === active); });
				links[active].scrollIntoView({ block: 'nearest' });
			}
			if (e.key === 'Enter' && active > -1) { e.preventDefault(); location.href = links[active].href; }
		});
		document.addEventListener('click', function (e) { if (!form.contains(e.target)) { box.hidden = true; } });
	}
	$$('.v4-search').forEach(suggest);

	/* Header: departments, search bar, mobile menu. */
	var dep = $('[data-cw-departments]');
	if (dep) {
		dep.addEventListener('click', function (e) {
			e.stopPropagation();
			dep.setAttribute('aria-expanded', String(dep.parentNode.classList.toggle('is-open')));
		});
		var closeDep = function () { dep.parentNode.classList.remove('is-open'); dep.setAttribute('aria-expanded', 'false'); };
		document.addEventListener('click', closeDep);
		document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { closeDep(); } });
	}
	var sBtn = $('[data-cw-search]'), bar = $('.cw-searchbar');
	if (sBtn && bar) {
		sBtn.addEventListener('click', function () {
			var hero = $('.v4-hero .v4-search input[type="search"]');
			if (hero && hero.getBoundingClientRect().bottom > 0) { hero.focus(); return; }
			bar.hidden = !bar.hidden;
			sBtn.setAttribute('aria-expanded', String(!bar.hidden));
			if (!bar.hidden) { $('input[type="search"]', bar).focus(); }
		});
	}
	var drawer = $('#cw-drawer'), mBtn = $('[data-cw-menu]');
	if (drawer && mBtn) {
		var toggle = function (open) {
			drawer.hidden = !open;
			mBtn.setAttribute('aria-expanded', String(open));
			document.documentElement.style.overflow = open ? 'hidden' : '';
			(open ? $('[data-cw-close]') : mBtn).focus();
		};
		mBtn.addEventListener('click', function () { toggle(true); });
		$('[data-cw-close]').addEventListener('click', function () { toggle(false); });
		drawer.addEventListener('click', function (e) { if (e.target === drawer) { toggle(false); } });
		document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !drawer.hidden) { toggle(false); } });
	}

	/* Shop: grid or list view, category list on small screens. */
	var list = $('.cw-shop__main ul.products'), views = $$('.cw-bar__views button');
	function setView(v) {
		if (!list) { return; }
		list.classList.toggle('is-list', v === 'list');
		views.forEach(function (b) { b.setAttribute('aria-pressed', String(b.dataset.view === v)); });
		try { localStorage.setItem('cwView', v); } catch (e) { /* storage can be blocked */ }
	}
	if (views.length) {
		var saved = 'grid';
		try { saved = localStorage.getItem('cwView') || 'grid'; } catch (e) { /* storage can be blocked */ }
		setView(saved);
		views.forEach(function (b) { b.addEventListener('click', function () { setView(b.dataset.view); }); });
	}
	var fBtn = $('[data-cw-filters]'), side = $('#cw-side');
	if (fBtn && side) {
		fBtn.addEventListener('click', function () {
			side.classList.toggle('is-open');
			if (side.classList.contains('is-open')) { side.scrollIntoView({ behavior: 'smooth' }); }
		});
	}
}());
