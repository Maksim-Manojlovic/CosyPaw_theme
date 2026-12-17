/**
 * BundleBuilder
 *
 * Interactive "Uzmi 3, plati 2" section: two cards (the package, and two of
 * it), each arriving already filled — the towel from the ad (?motif=) first,
 * the shop's bestsellers (data-bestsellers) after it — so "Dodaj u korpu"
 * works on the first tap. "Zameni" under a towel opens the whole range in a
 * dialog ([data-motif-picker]); a tap there swaps that one towel.
 *
 * Towels the builder put in itself are marked as such (this.auto): a towel the
 * visitor chooses anywhere on the page replaces the first of those rather
 * than growing the bundle past its card.
 *
 * The tier is where the bundle starts, not where it ends. Once its slots are
 * full the next one unlocks, so a fourth towel is a single on top of the
 * package and a sixth completes a second one. Whatever the count, the price
 * is plan() — the same cheapest-combination rule \Theme\BundlePricing bills
 * the cart with — so the total shown here is the total the cart will charge.
 *
 * Cart integration (single source of truth — no separate in-section cart):
 *   - WC mode  (selected tier carries data-product-id): AJAX-adds the largest
 *     package for every full set of its size, and each towel left over as the
 *     single, with the chosen motifs as `cosypaw_motifs` cart-item data. The
 *     cart's package pricing then prices them exactly as plan() did. Fires
 *     WooCommerce's `added_to_cart` (updates the nav badge + toast).
 *   - Demo mode (no mapped product): dispatches `cosypaw:add` to the cart drawer.
 *
 * Markup contract: see template-parts/packages.php.
 */

/**
 * Most towels one bundle takes. Only a guard against a slot row that grows
 * without end; four full packages is far past any real order.
 */
const MAX_TOWELS = 12;

export class BundleBuilder {
	/**
	 * @param {HTMLElement} root  The [data-bundle-builder] element.
	 * @param {object}      [opts] { cart, l10n }.
	 */
	constructor(root, opts = {}) {
		if (!(root instanceof HTMLElement)) {
			throw new TypeError('BundleBuilder requires its root element.');
		}
		this.root = root;
		this.cart = opts.cart || null;
		this.l10n = Object.assign(
			{
				slotLabel: 'Peškir %d',
				addToCartPrice: 'Dodaj u korpu • %s',
				chooseMore: 'Izaberi još %d',
				motifOne: 'peškir',
				motifMany: 'peškira',
				bundleMax: 'Najviše %d peškira odjednom. Dodaj ovaj paket u korpu, pa napravi sledeći',
				bundleAdded: 'Dodato u paket. Izaberi još %d',
				bundleReady: 'Paket je pun. Dodaj ga u korpu ili izaberi još',
				bundleExtra: 'Dodato. U paketu je %d peškira',
				slotNext: '+ %s',
				slotFree: 'Besplatno',
				unitShort: 'kom',
				shipFree: 'Besplatna dostava',
				shipMissing: 'Još %1$s do besplatne dostave (od %2$s)',
				notFull: 'Paket nije popunjen, izaberi još %d',
				removeMotif: 'Ukloni peškir',
				swapMotif: 'Zameni',
				swapMotifLabel: 'Zameni peškir %s',
				swapped: 'U paketu: %s',
				adding: 'Dodajem…',
				addFailed: 'Dodavanje nije uspelo, pokušaj ponovo',
				nudgeFree: 'Sledeći peškir je besplatan, izaberi ga',
				nudgeShip1: 'Još 1 peškir za %s i dostava je besplatna',
				nudgeShipN: 'Još %1$d peškira za %2$s i dostava je besplatna',
				nudgeBoth1: 'Još 1 peškir za %s: besplatna dostava i veći poklon',
				nudgeBothN: 'Još %1$d peškira za %2$s: besplatna dostava i veći poklon',
				nudgeGift1: 'Još 1 peškir za %s i biraš veći poklon',
				nudgeGiftN: 'Još %1$d peškira za %2$s i biraš veći poklon',
				nudgeWhy: [],
				currency: 'RSD',
				locale: 'de-DE',
			},
			opts.l10n || {}
		);

		this.tiers = Array.from(root.querySelectorAll('[data-tiers] [data-package]'));
		this.motifs = Array.from(root.querySelectorAll('[data-gallery] [data-motif-id]'));
		this.step2El = root.querySelector('[data-builder-step2]');
		// Slots, price and CTA share this row, so it is what every "look at
		// your bundle" scroll aims at — the button alone would put the towels
		// off the top of the screen on a phone, where the row stacks.
		this.summaryEl = root.querySelector('[data-builder-summary]');
		this.slotsEl = root.querySelector('[data-slots]');
		this.countEl = root.querySelector('[data-count]');
		this.qtyLabelEl = root.querySelector('[data-qty-label]');
		this.clearBtn = root.querySelector('[data-clear]');
		this.randomBtn = root.querySelector('[data-random]');
		this.ctaBtn = root.querySelector('[data-add-bundle]');
		this.ctaLabelEl = root.querySelector('[data-cta-label]');
		this.selPriceEl = root.querySelector('[data-sel-price]');
		this.selOldEl = root.querySelector('[data-sel-old]');
		this.selNameEl = root.querySelector('[data-sel-name]');
		this.selPerEl = root.querySelector('[data-sel-per]');
		this.shipEl = root.querySelector('[data-sel-ship]');
		// Free-delivery threshold, 0 while there is none.
		this.freeMin = parseInt(root.dataset.freeMin || '0', 10) || 0;
		// Black Friday gift steps (order values), only while it runs.
		this.giftSteps = (root.dataset.giftSteps || '')
			.split(',')
			.map((v) => parseInt(v, 10) || 0)
			.filter((v) => v > 0);
		this.nudgeEl = root.querySelector('[data-nudge]');
		this.nudgeTextEl = root.querySelector('[data-nudge-text]');
		this.nudgeWhyEl = root.querySelector('[data-nudge-why]');
		// One reason per page view, so the line does not change under the
		// visitor's eyes with every towel.
		const why = Array.isArray(this.l10n.nudgeWhy) ? this.l10n.nudgeWhy : [];
		this._why = why.length ? why[Math.floor(Math.random() * why.length)] : '';

		this.picks = [];
		// Parallel to picks: true where the builder chose the towel itself.
		this.auto = [];
		// The bestsellers that fill a package, as far as the gallery sells them.
		this.bestsellers = (root.dataset.bestsellers || '')
			.split(',')
			.map((id) => id.trim())
			.filter((id) => id && this._motifById(id));
		// The range behind "Zameni", and the slot it is swapping.
		this.pickerEl = root.querySelector('[data-motif-picker]');
		this.swapIndex = null;
		// The tray follows the visitor only once they have touched the
		// bundle: a package filled on arrival is not one they started. On a
		// small phone it shows earlier, while the packages are on screen.
		this.touched = false;
		// The markup ships one tier already pressed (see front-page.php). The
		// fallbacks cover markup that does not: prefer data-default-package,
		// then the first tier, so the builder is never a dead grid.
		this.selected =
			this.tiers.find((t) => t.getAttribute('aria-pressed') === 'true') ||
			this.tiers.find((t) => t.dataset.package === root.dataset.defaultPackage) ||
			this.tiers[0] ||
			null;
		if (this.selected) {
			this.tiers.forEach((t) =>
				t.setAttribute('aria-pressed', t === this.selected ? 'true' : 'false')
			);
		}
		// True while an add-to-cart request is in flight.
		this.busy = false;
		// Index of the first slot the next render fills for the first time —
		// those, and only those, get the "it landed" animation.
		this._freshFrom = Infinity;

		this._onClick = this._onClick.bind(this);
		root.addEventListener('click', this._onClick);

		this._initTray();
		this._initPicker();
		this._applyDeepLink();
		// A size named in the link is the ad's choice, not the visitor's.
		this.touched = false;
		this._prefill();
		this._render();
	}

	/**
	 * Fill the selected package up to its size: bestsellers first, then the
	 * rest of the range, never a towel twice while others are left.
	 * @private
	 */
	_prefill() {
		if (!this.selected) return;
		const qty = this._qty();
		const pool = this.bestsellers.concat(this.motifs.map((m) => m.dataset.motifId));

		this._syncAuto();
		for (const id of pool) {
			if (this.picks.length >= qty) break;
			if (this.picks.includes(id)) continue;
			this.picks.push(id);
			this.auto.push(true);
		}
	}

	/** Keep this.auto as long as this.picks; added towels are the visitor's. @private */
	_syncAuto() {
		while (this.auto.length < this.picks.length) this.auto.push(false);
		this.auto.length = this.picks.length;
	}

	/**
	 * Wire the "Zameni" dialog: a tap on the backdrop closes it, and focus
	 * goes back to the swap button of the slot it was opened for.
	 * @private
	 */
	_initPicker() {
		if (!this.pickerEl) return;

		this.pickerEl.addEventListener('click', (e) => {
			if (e.target === this.pickerEl) this._closePicker();
		});
		this.pickerEl.addEventListener('close', () => {
			const index = this.swapIndex;
			this.swapIndex = null;
			document.documentElement.classList.remove('has-motif-picker');
			const back = index === null || !this.slotsEl ? null : this.slotsEl.querySelector(`[data-slot-swap="${index}"]`);
			if (back) back.focus();
		});
	}

	/** @private */
	_openPicker(index) {
		if (!this.pickerEl) return;
		this.swapIndex = index;
		if (typeof this.pickerEl.showModal === 'function') {
			if (!this.pickerEl.open) this.pickerEl.showModal();
		} else {
			this.pickerEl.setAttribute('open', '');
		}
		document.documentElement.classList.add('has-motif-picker');
	}

	/** @private */
	_closePicker() {
		if (!this.pickerEl) return;
		if (typeof this.pickerEl.close === 'function') {
			this.pickerEl.close();
		} else {
			this.pickerEl.removeAttribute('open');
			this.pickerEl.dispatchEvent(new Event('close'));
		}
	}

	/**
	 * Put a towel in a slot, as the visitor's own choice.
	 * @private
	 */
	_swap(index, id) {
		if (index < 0 || index >= this._qty() || !this._motifById(id)) return;
		this._syncAuto();
		this.touched = true;
		this.picks[index] = id;
		this.auto[index] = false;

		// A towel the builder put in on its own does not stay as a second copy
		// of the one just chosen: it moves on to the next unused one.
		const pool = this.bestsellers.concat(this.motifs.map((m) => m.dataset.motifId));
		this.picks.forEach((pick, i) => {
			if (i === index || pick !== id || !this.auto[i]) return;
			const next = pool.find((p) => !this.picks.includes(p));
			if (next) this.picks[i] = next;
		});

		this._freshFrom = index;
		this._render();
	}

	/**
	 * Drop a motif carried in from a product page (?motif=id) into the bundle,
	 * on the size that page was arguing for (?package=duo) when it names one.
	 * A tier is already selected by then, so the towel just lands in slot 1.
	 */
	_applyDeepLink() {
		let wanted = '';
		let size = '';
		try {
			const params = new URLSearchParams(window.location.search);
			wanted = params.get('motif') || '';
			size = params.get('package') || '';
		} catch (e) {
			return;
		}

		if (size) {
			const tier = this.tiers.find((t) => t.dataset.package === size);
			if (tier) this.selectTier(tier);
		}

		if (!wanted || !this._motifById(wanted) || !this.selected) return;

		// First, and the visitor's own: the towel the ad showed them.
		this.picks = [wanted];
		this.auto = [false];
	}

	/* ---------- helpers ---------- */

	_qty() {
		return this.selected ? parseInt(this.selected.dataset.qty || '1', 10) : 1;
	}

	/**
	 * Towels the bundle is priced for: the chosen ones, or the selected
	 * package's size while it is still being filled.
	 */
	_count() {
		return Math.max(this._qty(), this.picks.length);
	}

	/** The tier buttons as plain data, largest package first. */
	_tierData() {
		return this.tiers
			.map((t) => ({
				el: t,
				id: t.dataset.package || '',
				name: t.dataset.name || '',
				qty: parseInt(t.dataset.qty || '0', 10) || 0,
				price: parseInt(t.dataset.price || '0', 10) || 0,
			}))
			.filter((t) => t.qty > 0 && t.price > 0)
			.sort((a, b) => b.qty - a.qty);
	}

	/** The one-towel tier, or null. */
	_single() {
		return this._tierData().find((t) => t.qty === 1) || null;
	}

	/**
	 * Cheapest way the shop sells this many towels.
	 *
	 * A line-for-line port of \Theme\BundlePricing::plan(), which is what the
	 * cart is billed with: exact over the tiers, a package may be bought
	 * part-filled (two towels already cost the 2+1 package, so the third is
	 * free), ties keep the plan found first. The two have to agree, or the
	 * builder quotes a total the cart then contradicts.
	 *
	 * @param {number} towels
	 * @returns {{total:number, lines:Object<string,number>}}
	 */
	_plan(towels) {
		const tiers = this._tierData();
		const empty = { total: 0, lines: {} };
		if (towels < 1 || !tiers.length) return empty;

		const best = new Array(towels + 1).fill(null);
		best[0] = empty;

		for (let n = 1; n <= towels; n++) {
			for (const tier of tiers) {
				const prev = best[n - Math.min(tier.qty, n)];
				if (!prev) continue;

				const total = prev.total + tier.price;
				if (best[n] && total >= best[n].total) continue;

				const lines = Object.assign({}, prev.lines);
				lines[tier.id] = (lines[tier.id] || 0) + 1;
				best[n] = { total, lines };
			}
		}

		return best[towels] || empty;
	}

	_motifById(id) {
		return this.motifs.find((m) => m.dataset.motifId === id) || null;
	}

	_motifName(id) {
		const el = this._motifById(id);
		return el ? el.dataset.name : '';
	}

	/* ---------- events ---------- */

	_onClick(e) {
		const tier = e.target.closest('[data-package]');
		if (tier && this.root.contains(tier)) {
			this.selectTier(tier);
			// Choosing a size is step 1 of 2: take the visitor straight on to
			// the towels, which sit below the cards — on a phone, a full screen
			// below. Also for the size already chosen, since the press still
			// says "I am ready for the next step".
			this._scrollTo(this.step2El);
			return;
		}

		const swap = e.target.closest('[data-slot-swap]');
		if (swap && this.root.contains(swap)) {
			e.preventDefault();
			this._openPicker(parseInt(swap.dataset.slotSwap, 10));
			return;
		}

		const motif = e.target.closest('[data-motif-id]');
		if (motif && this.root.contains(motif) && this.swapIndex !== null) {
			e.preventDefault();
			const index = this.swapIndex;
			this._swap(index, motif.dataset.motifId);
			this._toast(this.l10n.swapped.replace('%s', motif.dataset.name || ''));
			this._closePicker();
			return;
		}

		if (motif && this.root.contains(motif)) {
			e.preventDefault();
			const before = this.picks.length;
			this.addMotif(motif.dataset.motifId);
			// On a phone the gallery runs two screens below the slots, so a
			// towel added from its lower rows landed out of sight and the tap
			// read as a dead button. The tray is on screen instead: the towel
			// flies into it, and the visitor keeps their place in the gallery.
			if (this.picks.length > before) {
				this._flyToTray(motif.querySelector('img'), this.picks.length - 1);
			}
			return;
		}

		const remove = e.target.closest('[data-slot-remove]');
		if (remove) {
			e.preventDefault();
			this.removeSlot(parseInt(remove.dataset.slotRemove, 10));
			return;
		}

		if (e.target.closest('[data-random]')) {
			e.preventDefault();
			this.randomFill();
		} else if (e.target.closest('[data-clear]')) {
			e.preventDefault();
			this.clear();
		} else if (e.target.closest('[data-add-bundle]')) {
			e.preventDefault();
			this.addBundle();
		}
	}

	/* ---------- actions ---------- */

	selectTier(el) {
		// Pressing the size already chosen changes nothing — it used to cut a
		// bundle grown past that size back down to it.
		if (el === this.selected) return;

		this.selected = el;
		this.touched = true;
		this.tiers.forEach((t) => t.setAttribute('aria-pressed', t === el ? 'true' : 'false'));
		// Down to the size, or up to it: from three to six the three already
		// chosen stay first, and the next bestsellers join them.
		this._syncAuto();
		this.picks = this.picks.slice(0, this._qty());
		this.auto = this.auto.slice(0, this._qty());
		this._freshFrom = this.picks.length;
		this._prefill();
		this._render();
	}

	/**
	 * A towel the visitor chose. Into an empty slot; else in place of the
	 * first towel the builder chose itself; past the package only when every
	 * towel in it is the visitor's own.
	 *
	 * @param {string} id
	 * @returns {'added'|'replaced'|'kept'|null} What happened; null when nothing.
	 */
	addMotif(id) {
		this._syncAuto();
		this.touched = true;
		const qty = this._qty();

		if (this.picks.length >= qty) {
			// Already there as a filler: it is the visitor's now.
			const filler = this.picks.findIndex((p, i) => p === id && this.auto[i]);
			if (filler !== -1) {
				this.auto[filler] = false;
				this._render();
				return 'kept';
			}

			const first = this.auto.indexOf(true);
			if (first !== -1) {
				this.picks[first] = id;
				this.auto[first] = false;
				this._freshFrom = first;
				this._render();
				return 'replaced';
			}
		}

		if (this.picks.length >= MAX_TOWELS) {
			this._toast(this.l10n.bundleMax.replace('%d', String(MAX_TOWELS)), 'warn');
			return null;
		}
		this._freshFrom = this.picks.length;
		this.picks.push(id);
		this.auto.push(false);
		this._render();
		return 'added';
	}

	/**
	 * Add a motif picked outside the builder — the grid further up the page —
	 * and bring the builder into view.
	 *
	 * The grid is where enthusiasm peaks, but its buttons are nowhere near the
	 * slots, so a silent add reads as a dead button. Every path here ends in
	 * either a scroll or a toast, and usually both.
	 *
	 * @param {string} id Motif id, as printed on the grid button.
	 * @param {string} [pkg] Package id to switch to first, when the button was
	 *   the card's per-piece price and is therefore arguing for a size.
	 */
	addMotifFromGallery(id, pkg = '') {
		if (!this.selected || !this._motifById(id)) return;

		// Before the add: selectTier truncates picks to the new size, so
		// switching afterwards could drop the towel that was just added.
		if (pkg) {
			const tier = this.tiers.find((t) => t.dataset.package === pkg);
			if (tier && tier !== this.selected) this.selectTier(tier);
		}

		const result = this.addMotif(id);

		// Nothing landed: the bundle is at its limit, and addMotif has said so.
		if (!result) {
			this._scrollTo(this.step2El);
			return;
		}

		// In place of a towel the builder had chosen: the package stays whole.
		if (result !== 'added') {
			this._toast(this.l10n.swapped.replace('%s', this._motifName(id)));
			this._revealSummary();
			return;
		}

		const remaining = this._qty() - this.picks.length;
		if (remaining === 0) {
			// This click filled the package: show it with its price and button.
			this._toast(this.l10n.bundleReady);
			this._revealSummary();
			return;
		}

		if (remaining < 0) {
			// Past the package: a slot it unlocked.
			this._toast(this.l10n.bundleExtra.replace('%d', String(this.picks.length)));
			this._revealSummary();
			return;
		}

		this._toast(
			this.l10n.bundleAdded.replace('%d', String(remaining)) +
				' ' +
				(remaining === 1 ? this.l10n.motifOne : this.l10n.motifMany)
		);
		this._scrollTo(this.step2El);
	}

	removeSlot(index) {
		if (index < 0 || index >= this.picks.length) return;

		this._syncAuto();
		this.picks.splice(index, 1);
		this.auto.splice(index, 1);
		this._render();

		// _render rebuilds the slot row, destroying the button that was focused
		// and dropping focus to <body>. Put it back on the nearest remaining
		// remove button, or on the gallery if the row is now empty.
		const removes = this.slotsEl
			? Array.from(this.slotsEl.querySelectorAll('[data-slot-remove]'))
			: [];
		const next = removes[Math.min(index, removes.length - 1)];
		if (next) {
			next.focus();
		} else if (this.motifs.length) {
			this.motifs[0].focus();
		}
	}

	clear() {
		this.picks = [];
		this.auto = [];
		this._render();
	}

	/**
	 * Fill the remaining slots at random.
	 *
	 * Draws without replacement while distinct motifs remain, so "Iznenadi me"
	 * cannot hand back a package of three identical towels — the surprise is meant
	 * to be a variety pack. Falls back to repeats only if the catalogue is
	 * smaller than the package.
	 *
	 * Once the package is full it adds one more, into the slot that unlocked.
	 */
	randomFill() {
		const qty = Math.min(
			MAX_TOWELS,
			this.picks.length >= this._qty() ? this.picks.length + 1 : this._qty()
		);
		const pool = this.motifs
			.map((m) => m.dataset.motifId)
			.filter((id) => !this.picks.includes(id));
		this._freshFrom = this.picks.length;

		while (this.picks.length < qty && this.motifs.length) {
			if (pool.length) {
				const i = Math.floor(Math.random() * pool.length);
				this.picks.push(pool.splice(i, 1)[0]);
			} else {
				const m = this.motifs[Math.floor(Math.random() * this.motifs.length)];
				this.picks.push(m.dataset.motifId);
			}
		}

		this._render();
		this._revealSummary();
	}

	/**
	 * Smooth-scroll an element into view, clearing the sticky header (+ admin bar).
	 * Honors prefers-reduced-motion.
	 * @private
	 */
	_scrollTo(el) {
		if (!el) return;
		const reduce =
			window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
		requestAnimationFrame(() => {
			const top = el.getBoundingClientRect().top + window.pageYOffset - this._headerOffset() - 16;
			window.scrollTo({ top: Math.max(0, top), behavior: reduce ? 'auto' : 'smooth' });
		});
	}

	/**
	 * Height the sticky header (+ admin bar) covers at the top of the viewport.
	 * @private
	 */
	_headerOffset() {
		const header = document.querySelector('.site-top') || document.querySelector('.site-header');
		let offset = header ? header.getBoundingClientRect().height : 0;
		if (document.body.classList.contains('admin-bar')) offset += 32;
		return offset;
	}

	/**
	 * Bring the slots into view so a towel just added is seen landing — but
	 * only when they are off screen. On a desktop they usually sit right above
	 * the tile that was clicked, and scrolling there anyway would only jolt
	 * the page out from under the cursor.
	 *
	 * The new slot's animation is held back until the scroll lands: played
	 * while the row is still off screen, it would be over before it was seen.
	 * @private
	 */
	_revealSummary() {
		const target = this.summaryEl || this.ctaBtn;
		const row = this.slotsEl || target;
		if (!target || !row) return;

		const r = row.getBoundingClientRect();
		if (r.top >= this._headerOffset() && r.bottom <= window.innerHeight) return;

		const fresh = this.slotsEl ? Array.from(this.slotsEl.querySelectorAll('.is-new')) : [];
		fresh.forEach((s) => s.classList.remove('is-new'));

		let played = false;
		const play = () => {
			if (played) return;
			played = true;
			window.removeEventListener('scrollend', play);
			fresh.forEach((s) => s.classList.add('is-new'));
		};
		// scrollend is missing from older Safari; the timer is the fallback,
		// a little past the length of a smooth scroll up a phone page.
		window.addEventListener('scrollend', play);
		window.setTimeout(play, 700);

		this._scrollTo(target);
	}

	/* ---------- tray ---------- */

	/**
	 * Wire the bundle tray (template-parts/packages.php): the slots in
	 * miniature, floating where the cart pill sits, from the first towel
	 * picked until the bundle goes to the cart — anywhere on the page, except
	 * while the slots themselves are on screen.
	 *
	 * It is moved to <body> so that nothing the builder sits in can become the
	 * containing block of a position: fixed element.
	 * @private
	 */
	_initTray() {
		this.trayEl = this.root.querySelector('[data-bundle-tray]');
		if (!this.trayEl || typeof IntersectionObserver === 'undefined') {
			this.trayEl = null;
			return;
		}

		this.trayThumbsEl = this.trayEl.querySelector('[data-tray-thumbs]');
		this.trayCountEl = this.trayEl.querySelector('[data-tray-count]');
		this.trayAddEl = this.trayEl.querySelector('[data-tray-add]');
		this.trayAddLabelEl = this.trayEl.querySelector('[data-tray-add-label]');
		this.trayPriceEl = this.trayEl.querySelector('[data-tray-price]');
		this.trayNudgeEl = this.trayEl.querySelector('[data-tray-nudge]');
		// Printed by PHP in the visitor's language; restored after "Dodajem…".
		this._trayAddText = this.trayAddLabelEl ? this.trayAddLabelEl.textContent : '';

		document.body.appendChild(this.trayEl);

		this._onTrayClick = (e) => {
			if (e.target.closest('[data-tray-add]')) {
				this.addBundle();
			} else if (e.target.closest('[data-tray-nudge]')) {
				// The nudge asks for another towel: take the visitor to them.
				const gallery = this.root.querySelector('[data-gallery]');
				this._scrollTo(gallery || this.summaryEl);
			} else if (e.target.closest('[data-tray-jump]')) {
				this._scrollTo(this.summaryEl || this.ctaBtn);
			}
		};
		this.trayEl.addEventListener('click', this._onTrayClick);

		// A bundle that is started follows the visitor: it used to stop at the
		// end of the builder, and a visitor who scrolled on to the reviews or
		// the FAQ lost sight of a half-built package and its button. Only
		// with the slots in sight does it step aside — a second copy of them
		// would be noise.
		this._slotsInView = false;
		const slots = this.slotsEl || this.summaryEl;

		this._trayObserver = new IntersectionObserver(
			(entries) => {
				entries.forEach((entry) => {
					// Most of the row, not a sliver of it under the header.
					this._slotsInView = entry.intersectionRatio >= 0.6;
				});
				this._renderTray();
			},
			{
				rootMargin: `-${Math.round(this._headerOffset())}px 0px 0px 0px`,
				threshold: [0, 0.6, 1],
			}
		);
		if (slots) this._trayObserver.observe(slots);

		// On a small phone the visitor from an ad sees the cards and the
		// towels, and the filled bundle's button sits under the fold. There,
		// while the packages are on screen, the tray stands in for that
		// button whenever it is out of sight, touched or not.
		this._phone = window.matchMedia ? window.matchMedia('(max-width: 560px)') : null;
		this._packagesInView = false;
		this._ctaInView = false;
		const section = this.root.closest('.packages') || this.root;
		this._sectionObserver = new IntersectionObserver(
			(entries) => {
				entries.forEach((entry) => {
					if (entry.target === this.ctaBtn) {
						this._ctaInView = entry.intersectionRatio >= 0.9;
					} else {
						this._packagesInView = entry.isIntersecting;
					}
				});
				this._renderTray();
			},
			{ threshold: [0, 0.9, 1] }
		);
		this._sectionObserver.observe(section);
		if (this.ctaBtn) this._sectionObserver.observe(this.ctaBtn);
		if (this._phone && this._phone.addEventListener) {
			this._onPhoneChange = () => this._renderTray();
			this._phone.addEventListener('change', this._onPhoneChange);
		}
	}

	/**
	 * Fill the tray from the picks and decide whether it shows.
	 *
	 * Thumbnails run in the order the towels were picked, empty places after
	 * them. Past four, the oldest fold into a "+N" at the front, so the towel
	 * just added is always one of those in sight.
	 *
	 * @param {number} [qty]   Selected package size.
	 * @param {number} [total] Bundle total.
	 * @private
	 */
	_renderTray(qty = this._qty(), total = this._plan(this._count()).total) {
		if (!this.trayEl) return;

		const onPhone = !!(this._phone && this._phone.matches && this._packagesInView);
		const show =
			!!this.selected &&
			this.picks.length > 0 &&
			(onPhone ? !this._ctaInView : this.touched && !this._slotsInView);
		this.trayEl.hidden = !show;
		document.body.classList.toggle('has-bundle-tray', show);
		if (!show) return;

		const full = this.picks.length >= qty;
		const places = this._count();
		const MAX = 4;
		const from = places > MAX ? places - (MAX - 1) : 0;

		if (this.trayThumbsEl) {
			this.trayThumbsEl.textContent = '';

			if (from > 0) {
				const more = document.createElement('span');
				more.className = 'bundle-tray__thumb is-more';
				more.textContent = `+${from}`;
				this.trayThumbsEl.appendChild(more);
			}

			for (let i = from; i < places; i++) {
				const id = this.picks[i];
				const thumb = document.createElement('span');
				thumb.className = 'bundle-tray__thumb';
				thumb.dataset.trayIndex = String(i);

				const motif = id ? this._motifById(id) : null;
				if (motif && motif.dataset.image) {
					const img = document.createElement('img');
					img.src = motif.dataset.image;
					img.alt = '';
					img.width = 40;
					img.height = 40;
					thumb.appendChild(img);
				} else {
					thumb.classList.add('is-empty');
				}
				this.trayThumbsEl.appendChild(thumb);
			}
		}

		if (this.trayCountEl) {
			this.trayCountEl.textContent = `${this.picks.length} / ${places}`;
			this.trayCountEl.hidden = full;
		}

		this.trayEl.classList.toggle('is-full', full);
		if (this.trayAddEl) this.trayAddEl.hidden = !full;
		if (this.trayPriceEl) this.trayPriceEl.textContent = this._fmt(total);

		if (this.trayNudgeEl) {
			const copy = this._nudgeCopy || '';
			// Re-popped only when the offer changes, not on every scroll.
			if (copy !== this.trayNudgeEl.textContent) {
				this.trayNudgeEl.textContent = copy;
				this.trayNudgeEl.classList.remove('is-fresh');
				if (copy) {
					void this.trayNudgeEl.offsetWidth;
					this.trayNudgeEl.classList.add('is-fresh');
				}
			}
			this.trayNudgeEl.hidden = copy === '';
		}
	}

	/**
	 * Fly a copy of the tapped tile's picture into its place in the tray.
	 *
	 * The flight is what says "added": the badge on the tile is small, and
	 * the slots are two screens up. Skipped where motion is unwelcome, and
	 * whenever the tray is not showing (then the slots are, and their own
	 * animation says it).
	 *
	 * @param {HTMLImageElement|null} fromImg The tile's picture.
	 * @param {number}                index   Slot the towel went into.
	 * @private
	 */
	_flyToTray(fromImg, index) {
		if (!this.trayEl || this.trayEl.hidden) return;

		const target =
			(this.trayThumbsEl && this.trayThumbsEl.querySelector(`[data-tray-index="${index}"]`)) ||
			this.trayEl;
		const land = () => {
			target.classList.remove('is-incoming');
			target.classList.add('is-landed');
		};

		const reduce =
			window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
		if (reduce || !fromImg || typeof fromImg.animate !== 'function') {
			land();
			return;
		}

		const a = fromImg.getBoundingClientRect();
		const b = target.getBoundingClientRect();
		if (!a.width || !b.width) {
			land();
			return;
		}

		const ghost = fromImg.cloneNode(false);
		ghost.removeAttribute('loading');
		ghost.removeAttribute('srcset');
		ghost.removeAttribute('sizes');
		ghost.className = 'bundle-fly';
		ghost.setAttribute('aria-hidden', 'true');
		Object.assign(ghost.style, {
			left: `${a.left}px`,
			top: `${a.top}px`,
			width: `${a.width}px`,
			height: `${a.height}px`,
		});
		document.body.appendChild(ghost);
		target.classList.add('is-incoming');

		const dx = b.left + b.width / 2 - (a.left + a.width / 2);
		const dy = b.top + b.height / 2 - (a.top + a.height / 2);
		const scale = b.width / a.width;

		const flight = ghost.animate(
			[
				{ transform: 'translate(0, 0) scale(1)', borderRadius: '14px', opacity: 1 },
				{ transform: `translate(${dx * 0.35}px, ${dy * 0.15 - 40}px) scale(${0.6 + scale * 0.4})`, borderRadius: '30%', opacity: 1, offset: 0.4 },
				{ transform: `translate(${dx}px, ${dy}px) scale(${scale})`, borderRadius: '50%', opacity: 0.9 },
			],
			{ duration: 620, easing: 'cubic-bezier(0.45, 0, 0.55, 1)' }
		);
		const done = () => {
			ghost.remove();
			land();
		};
		flight.onfinish = done;
		flight.oncancel = done;
	}

	addBundle() {
		if (this.busy) return;

		const qty = this._qty();
		const remaining = qty - this.picks.length;
		if (remaining > 0) {
			this._toast(this.l10n.notFull.replace('%d', String(remaining)), 'warn');
			return;
		}

		const ids = this.picks.slice();

		if (this.selected.dataset.productId) {
			const lines = this._cartLines(ids);
			if (!lines) {
				this._toast(this.l10n.addFailed, 'warn');
				return;
			}
			// The picks are cleared by _wcAdd once the server confirms, so a
			// failed request leaves the user's selection intact to retry.
			this._wcAdd(lines);
			return;
		}

		// Demo cart: one line per bundle, motifs in the name.
		const names = ids.map((id) => this._motifName(id));
		const label = `${this._planName(ids.length)} (${names.join(', ')})`;
		this.root.dispatchEvent(
			new CustomEvent('cosypaw:add', {
				bubbles: true,
				detail: { name: label, price: this._plan(ids.length).total },
			})
		);

		this.picks = [];
		this._render();
	}

	/**
	 * Split the picks into the cart lines that carry them.
	 *
	 * Up to the selected size it is that package, as it always was. Past it,
	 * every full set of the largest package's size is one such package and
	 * each towel left over is the single — never a part-filled package, which
	 * would put a towel on the order that nobody chose. The cart's package
	 * pricing counts the towels across all the lines and bills plan() for
	 * them, so the split changes what the order lists, not what it costs.
	 *
	 * @param {string[]} ids Motif ids.
	 * @returns {Array<{productId:string, motifs:string[]}>|null} Null when a
	 *   towel has no product to travel on.
	 * @private
	 */
	_cartLines(ids) {
		// A card that is several packages (data-multi) is split like any
		// bundle past its size.
		if (ids.length <= this._qty() && !this.selected.dataset.multi) {
			return [{ productId: this.selected.dataset.productId, motifs: ids }];
		}

		const tiers = this._tierData();
		const pack = tiers.find((t) => t.qty > 1 && t.el.dataset.productId && !t.el.dataset.multi) || null;
		const single = tiers.find((t) => t.qty === 1 && t.el.dataset.productId) || null;
		const lines = [];
		let rest = ids.slice();

		while (pack && rest.length >= pack.qty) {
			lines.push({ productId: pack.el.dataset.productId, motifs: rest.slice(0, pack.qty) });
			rest = rest.slice(pack.qty);
		}

		for (const id of rest) {
			if (single) {
				lines.push({ productId: single.el.dataset.productId, motifs: [id] });
				continue;
			}
			// No single package: the motif's own product is the same towel.
			const motif = this._motifById(id);
			const own = motif ? motif.dataset.productId : '';
			if (!own) return null;
			lines.push({ productId: own, motifs: [] });
		}

		return lines;
	}

	/**
	 * Add the bundle's lines to the WooCommerce cart, one request each, in order.
	 * Sends motif IDs; the server resolves names + composite thumbnail.
	 *
	 * Should a request fail part-way, the lines already in the cart stay there
	 * and their towels leave the builder, so a retry adds only what is missing.
	 *
	 * @param {Array<{productId:string, motifs:string[]}>} lines
	 * @private
	 */
	_wcAdd(lines) {
		const params = window.wc_add_to_cart_params;
		const $ = window.jQuery;
		if (!params || !$) {
			this._toast(this.l10n.addFailed, 'warn');
			return;
		}

		const url = params.wc_ajax_url.toString().replace('%%endpoint%%', 'add_to_cart');
		let added = 0;
		let last = null;

		const post = (line) => {
			const body = new FormData();
			body.append('product_id', line.productId);
			body.append('quantity', '1');
			if (line.motifs.length) body.append('cosypaw_motifs', line.motifs.join(','));

			return fetch(url, { method: 'POST', body, credentials: 'same-origin' })
				.then((r) => {
					if (!r.ok) throw new Error(`HTTP ${r.status}`);
					return r.json();
				})
				.then((res) => {
					if (!res || res.error) {
						throw new Error('cart rejected the request');
					}
					last = res;
					added += Math.max(1, line.motifs.length);
				});
		};

		this._setBusy(true);

		const announce = () => {
			if (!last) return;
			// Let WooCommerce update fragments (badge) + our listener show the toast.
			$(document.body).trigger('added_to_cart', [last.fragments, last.cart_hash, $(this.ctaBtn)]);
		};

		lines
			.reduce((chain, line) => chain.then(() => post(line)), Promise.resolve())
			.then(() => {
				announce();
				// Ready for another, as it was on arrival.
				this.picks = [];
				this.auto = [];
				this.touched = false;
				this._prefill();
				this._setBusy(false);
				this._render();
			})
			.catch(() => {
				// Previously swallowed: a failed add left the button unchanged
				// and the user with no indication that nothing had happened.
				announce();
				this.picks = this.picks.slice(added);
				this.auto = this.auto.slice(added);
				this._setBusy(false);
				this._render();
				this._toast(this.l10n.addFailed, 'warn');
			});
	}

	/**
	 * Pending state for the CTA. Without it the button stayed idle for the whole
	 * round trip, inviting a second click that would add the bundle twice.
	 * @private
	 */
	_setBusy(busy) {
		this.busy = busy;

		if (this.trayAddEl) {
			this.trayAddEl.disabled = busy;
			this.trayAddEl.setAttribute('aria-busy', busy ? 'true' : 'false');
			if (this.trayAddLabelEl) {
				this.trayAddLabelEl.textContent = busy ? this.l10n.adding : this._trayAddText;
			}
		}

		if (!this.ctaBtn) return;

		this.ctaBtn.disabled = busy;
		this.ctaBtn.setAttribute('aria-busy', busy ? 'true' : 'false');
		if (busy && this.ctaLabelEl) {
			this.ctaLabelEl.textContent = this.l10n.adding;
		}
	}

	/* ---------- rendering ---------- */

	_fmt(amount) {
		return Number(amount).toLocaleString(this.l10n.locale) + ' ' + this.l10n.currency;
	}

	_render() {
		// Step 2 only hides in the degenerate case of a builder with no tiers.
		if (this.step2El) this.step2El.hidden = !this.selected;
		if (!this.selected) return;

		const qty = this._qty();
		this._syncAuto();

		this._renderSlots(this._count());
		// Consumed: a later render (a removal, a size change) rebuilds the row
		// without replaying the arrival of towels that were already there.
		this._freshFrom = Infinity;
		this._renderGalleryBadges();

		// The row carries the finished state, so the styling has one hook for it.
		if (this.summaryEl) {
			this.summaryEl.classList.toggle('is-full', this.picks.length >= qty);
		}

		if (this.countEl) this.countEl.textContent = String(this.picks.length);
		if (this.qtyLabelEl) this.qtyLabelEl.textContent = String(this._count());
		if (this.clearBtn) this.clearBtn.hidden = this.picks.length === 0;

		const total = this._plan(this._count()).total;
		this._renderSelection(total);
		this._renderShipping(total);
		this._renderCta(qty, total);
		this._nudgeCopy = this._nudge();
		this._renderNudge();
		this._renderTray(qty, total);
	}

	/**
	 * What one more towel (or two, or three) would earn, as a sentence — or ''.
	 *
	 * Only once the package is full: before that the button already asks for
	 * the towels the package is missing. The steps it looks for, nearest
	 * first, are the ones a shopper can feel: a towel that costs nothing, the
	 * free-delivery bar, and while Black Friday runs a bigger gift. Nothing
	 * within three towels, and it says nothing — past the second package it
	 * would only be asking for more for its own sake.
	 *
	 * The count is stretched over towels that come free with it: at four
	 * towels the fifth opens a second package, and the sixth then costs
	 * nothing, so "two more for 700" is the honest offer, not "one more".
	 *
	 * Measured on the bundle alone, as the delivery line is: what else is in
	 * the cart can only bring a step closer.
	 * @private
	 */
	_nudge() {
		const n = this.picks.length;
		if (!this.selected || n < this._qty() || n >= MAX_TOWELS) return '';

		const now = this._plan(n).total;

		if (this._plan(n + 1).total <= now) return this.l10n.nudgeFree;

		const crosses = (bar, total) => bar > 0 && now < bar && total >= bar;

		for (let k = 1; k <= 3 && n + k <= MAX_TOWELS; k++) {
			let total = this._plan(n + k).total;
			const ship = crosses(this.freeMin, total);
			const gift = this.giftSteps.some((step) => crosses(step, total));
			if (!ship && !gift) continue;

			let more = k;
			while (n + more < MAX_TOWELS && this._plan(n + more + 1).total === total) more++;
			total = this._plan(n + more).total;

			const kind = ship && gift ? 'Both' : ship ? 'Ship' : 'Gift';
			const price = this._fmt(total - now);

			return more === 1
				? this.l10n[`nudge${kind}1`].replace('%s', price)
				: this.l10n[`nudge${kind}N`].replace('%1$d', String(more)).replace('%2$s', price);
		}

		return '';
	}

	/** The nudge above the builder's button. @private */
	_renderNudge() {
		if (!this.nudgeEl) return;
		const copy = this._nudgeCopy || '';
		this.nudgeEl.hidden = copy === '';
		if (this.nudgeTextEl) this.nudgeTextEl.textContent = copy;
		if (this.nudgeWhyEl) {
			this.nudgeWhyEl.textContent = this._why;
			this.nudgeWhyEl.hidden = !this._why;
		}
	}

	/**
	 * What the plan for this many towels is called: the selected package's own
	 * name while the bundle is that package, otherwise its parts — "2+1 paket
	 * + Single", "2× 2+1 paket".
	 * @private
	 */
	_planName(count) {
		if (count <= this._qty() && this.selected) return this.selected.dataset.name || '';

		const names = {};
		this._tierData().forEach((t) => {
			names[t.id] = t.name;
		});
		const lines = this._plan(count).lines;

		return this._tierData()
			.filter((t) => lines[t.id])
			.map((t) => (lines[t.id] > 1 ? `${lines[t.id]}× ${names[t.id]}` : names[t.id]))
			.join(' + ');
	}

	_renderSlots(qty) {
		if (!this.slotsEl) return;
		this.slotsEl.textContent = '';

		for (let i = 0; i < qty; i++) {
			const id = this.picks[i];
			const slot = document.createElement('div');
			slot.className = 'builder-slot';

			if (id) {
				const name = this._motifName(id);
				const img = this._motifById(id) ? this._motifById(id).dataset.image : '';
				slot.classList.add('is-filled');
				if (i >= this._freshFrom) slot.classList.add('is-new');
				// Within the card: "Zameni". A towel beyond it (the visitor
				// added one more from the page) can be taken out again.
				const action =
					i < this._qty()
						? `<button type="button" class="builder-slot__swap" data-slot-swap="${i}" aria-label="${this._esc(this.l10n.swapMotifLabel.replace('%s', name))}">${this._esc(this.l10n.swapMotif)}</button>`
						: `<button type="button" class="builder-slot__remove" data-slot-remove="${i}" aria-label="${this._esc(this.l10n.removeMotif)}">` +
						  '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>' +
						  '</button>';
				slot.innerHTML =
					`<div class="builder-slot__img" role="img" aria-label="${this._esc(name)}" style="background-image:url('${this._esc(img)}')"></div>` +
					`<span class="builder-slot__name">${this._esc(name)}</span>` +
					action;
			} else {
				slot.classList.add('is-empty');
				slot.dataset.slotSwap = String(i);
				slot.innerHTML =
					'<div class="builder-slot__placeholder"><svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg></div>' +
					`<span class="builder-slot__name builder-slot__name--muted">${this._esc(this.l10n.slotLabel.replace('%d', String(i + 1)))}</span>`;
			}
			this.slotsEl.appendChild(slot);
		}
	}

	_renderGalleryBadges() {
		const counts = {};
		this.picks.forEach((id) => {
			counts[id] = (counts[id] || 0) + 1;
		});
		this.motifs.forEach((el) => {
			const badge = el.querySelector('[data-used]');
			if (!badge) return;
			const n = counts[el.dataset.motifId] || 0;
			badge.textContent = String(n);
			badge.hidden = n === 0;
		});
	}

	_renderSelection(total) {
		if (!this.selected) return;
		const d = this.selected.dataset;

		// The selected package as the server printed it, until the bundle
		// grows past it; then the plan's own numbers. (Also should the package
		// ever be priced above the singles, where the plan is not the package.)
		if (this.picks.length <= this._qty() && total === (parseInt(d.price || '0', 10) || 0)) {
			if (this.selNameEl) this.selNameEl.textContent = d.name || '';
			if (this.selPriceEl) this.selPriceEl.textContent = d.priceFmt || this._fmt(d.price || 0);
			if (this.selPerEl) this.selPerEl.textContent = d.perFmt || '';
			if (this.selOldEl) {
				this.selOldEl.textContent = d.oldFmt || '';
				this.selOldEl.hidden = !d.oldFmt;
			}
			return;
		}

		const count = this._count();
		const single = this._single();
		const old = single ? single.price * count : 0;

		if (this.selNameEl) this.selNameEl.textContent = this._planName(count);
		if (this.selPriceEl) this.selPriceEl.textContent = this._fmt(total);
		if (this.selPerEl) {
			this.selPerEl.textContent = `${this._fmt(Math.round(total / count))} / ${this.l10n.unitShort}`;
		}
		if (this.selOldEl) {
			// Struck through only while it is more than the total — the same
			// rule the package cards follow.
			this.selOldEl.textContent = old > total ? this._fmt(old) : '';
			this.selOldEl.hidden = !(old > total);
		}
	}

	/**
	 * How far this bundle is from free delivery, beside its price.
	 *
	 * Measured on the bundle alone: what is already in the cart may carry it
	 * over sooner, so this can only understate how close the shopper is, never
	 * promise delivery the cart would charge for.
	 * @private
	 */
	_renderShipping(total) {
		if (!this.shipEl) return;
		if (this.freeMin < 1) {
			this.shipEl.hidden = true;
			return;
		}

		const free = total >= this.freeMin;
		this.shipEl.hidden = false;
		this.shipEl.classList.toggle('is-free', free);

		const text = this.shipEl.querySelector('[data-ship-text]') || this.shipEl;
		text.textContent = free
			? this.l10n.shipFree
			: this.l10n.shipMissing
					.replace('%1$s', this._fmt(this.freeMin - total))
					.replace('%2$s', this._fmt(this.freeMin));
	}

	_renderCta(qty, total) {
		if (!this.ctaBtn || !this.ctaLabelEl) return;
		const remaining = qty - this.picks.length;
		const full = remaining <= 0;
		const priceFmt = this._fmt(total);

		// Stays clickable when incomplete so the click yields a "not full" toast.
		// Named for what it is rather than "disabled": it is an active control,
		// so it carries neither the disabled styling nor the contrast exemption.
		this.ctaBtn.classList.toggle('is-incomplete', !full);
		this.ctaLabelEl.textContent = full
			? this.l10n.addToCartPrice.replace('%s', priceFmt)
			: this.l10n.chooseMore.replace('%d', String(remaining)) +
			  ' ' +
			  (remaining === 1 ? this.l10n.motifOne : this.l10n.motifMany);
	}

	_toast(msg, kind) {
		if (this.cart && typeof this.cart.toast === 'function') {
			this.cart.toast(msg, kind);
		}
	}

	_esc(s) {
		return String(s).replace(/&/g, '&amp;').replace(/'/g, '&#39;').replace(/"/g, '&quot;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
	}

	destroy() {
		this.root.removeEventListener('click', this._onClick);
		if (this._trayObserver) this._trayObserver.disconnect();
		if (this._sectionObserver) this._sectionObserver.disconnect();
		if (this._phone && this._onPhoneChange) this._phone.removeEventListener('change', this._onPhoneChange);
		if (this.trayEl) {
			this.trayEl.removeEventListener('click', this._onTrayClick);
			this.trayEl.remove();
			document.body.classList.remove('has-bundle-tray');
		}
	}
}

export default BundleBuilder;
