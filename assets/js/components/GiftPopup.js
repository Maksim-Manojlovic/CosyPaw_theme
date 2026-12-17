/**
 * GiftPopup — the New Year gift popup (Theme\BlackFriday::popup()).
 *
 * A native <dialog>: it brings its own focus trap, Esc to close and a
 * backdrop. Anything carrying [data-gift-open] opens it — the launcher pill,
 * the strip above the shop. It never opens by itself: over the front page its
 * "×" was the most tapped thing there, between the ad visitor and the
 * packages.
 *
 * Where the markup offers a pick ([data-gift-pick], only while the offer has
 * a step to choose at), the pick is posted to a wc-ajax endpoint that stores
 * it in the WooCommerce session, and remembered in the browser so the chosen
 * card can be marked on cached pages.
 */
const CHOICE_KEY = 'cosypaw-gift-choice';

const store = {
	get(key) {
		try {
			return window.localStorage.getItem(key);
		} catch {
			return null;
		}
	},
	set(key, value) {
		try {
			window.localStorage.setItem(key, value);
		} catch {
			// Private mode or blocked storage: the popup still works, it only
			// forgets.
		}
	},
};

export class GiftPopup {
	/**
	 * @param {HTMLDialogElement} dialog The [data-gift-popup] element.
	 */
	constructor(dialog) {
		this.dialog = dialog;
		this.promo = dialog.dataset.giftPromo || '';
		this.endpoint = dialog.dataset.giftEndpoint || '';
		this.status = dialog.querySelector('[data-gift-status]');
		this.fab = document.querySelector('[data-gift-fab]');
		this.busy = false;

		document.addEventListener('click', (event) => this.onDocumentClick(event));
		dialog.addEventListener('click', (event) => this.onDialogClick(event));
		dialog.addEventListener('change', (event) => this.onChange(event));
		dialog.addEventListener('close', () => this.onClose());

		this.restore();
		this.tuckBesideHero();
	}

	/**
	 * The phone hero (.bf-hero) carries its own "Izaberite poklon", and the
	 * launcher pill sat on top of its buy button on a short phone. The pill
	 * steps aside while that hero is on screen and comes back once it scrolls
	 * away. On a desktop the hero is display:none, never intersects, and the
	 * pill stays.
	 *
	 * The footer too: the dark pill over the dark footer lost its edge and
	 * sat on the footer's links.
	 */
	tuckBesideHero() {
		// The shop's own strip (.shop-promo) opens the same picker, so the
		// pill steps aside beside it too. And beside the builder's "Dodaj u
		// korpu": on a phone the pill sat on top of it.
		// On a phone also beside the two package cards: at 320px they fill
		// the screen and the pill sat on the first card's courier total.
		const phone = window.matchMedia && window.matchMedia('(max-width: 560px)').matches;
		const targets = document.querySelectorAll(
			'.bf-hero, .shop-promo, .site-footer, [data-add-bundle]' + (phone ? ', .pkg-grid--two' : '')
		);
		if (!targets.length || !this.fab || !('IntersectionObserver' in window)) return;

		const showing = new Set();
		const observer = new IntersectionObserver((entries) => {
			entries.forEach((entry) => {
				if (entry.isIntersecting) showing.add(entry.target);
				else showing.delete(entry.target);
			});
			this.fab.classList.toggle('is-tucked', showing.size > 0);
		});
		targets.forEach((target) => observer.observe(target));
	}

	open() {
		if (this.dialog.open) return;

		if (typeof this.dialog.showModal === 'function') {
			this.dialog.showModal();
		} else {
			this.dialog.setAttribute('open', '');
		}

		document.documentElement.classList.add('has-gift-popup');
		if (this.fab) this.fab.hidden = true;
	}

	close() {
		if (typeof this.dialog.close === 'function') {
			this.dialog.close();
		} else {
			this.dialog.removeAttribute('open');
			this.onClose();
		}
	}

	onClose() {
		document.documentElement.classList.remove('has-gift-popup');
		if (this.fab) this.fab.hidden = false;
	}

	/**
	 * @param {MouseEvent} event
	 */
	onDocumentClick(event) {
		if (!(event.target instanceof Element)) return;

		const opener = event.target.closest('[data-gift-open]');
		if (!opener) return;

		event.preventDefault();
		this.open();
	}

	/**
	 * A pick button, or a click on the backdrop (the dialog itself has no
	 * padding, so only the backdrop reports the dialog as its target).
	 *
	 * @param {MouseEvent} event
	 */
	onDialogClick(event) {
		if (event.target === this.dialog) {
			this.close();
			return;
		}

		if (!(event.target instanceof Element)) return;

		const buy = event.target.closest('[data-gift-buy]');
		if (buy) {
			this.toBuilder(event);
			return;
		}

		const button = event.target.closest('[data-gift-pick]');
		if (button) this.choose(button.dataset.giftPick || '');
	}

	/**
	 * A colour dot: the photograph follows it.
	 *
	 * @param {Event} event
	 */
	onChange(event) {
		const input = event.target;
		if (!(input instanceof HTMLInputElement) || input.name !== 'gift-colour') return;

		const card = input.closest('[data-gift-card]');
		const image = card ? card.querySelector('[data-gift-image]') : null;
		if (image && input.dataset.image) {
			image.src = input.dataset.image;
			image.alt = input.dataset.alt || '';
		}
	}

	/**
	 * @param {string} pick "towel" or "cloths".
	 */
	async choose(pick) {
		if (this.busy || !this.endpoint) return;
		this.busy = true;

		const colourInput = this.dialog.querySelector('input[name="gift-colour"]:checked');
		const body = new FormData();
		body.append('pick', pick);
		if (colourInput) body.append('colour', colourInput.value);

		this.say('');

		try {
			const response = await fetch(this.endpoint, {
				method: 'POST',
				body,
				credentials: 'same-origin',
			});
			const json = await response.json();

			if (!response.ok || !json || !json.success) {
				throw new Error('rejected');
			}

			const choice = { pick: json.data.pick, colour: json.data.colour };
			store.set(CHOICE_KEY, JSON.stringify({ promo: this.promo, ...choice }));
			this.mark(choice);
			this.say(json.data.message || '');
			this.showNext(true);
			document.dispatchEvent(new CustomEvent('cosypaw:gift-chosen', { detail: choice }));
			this.refreshTill();
		} catch {
			this.say(this.dialog.dataset.giftError || '');
		} finally {
			this.busy = false;
		}
	}

	/**
	 * The cart and the checkout show the gift as a line: bring them up to date.
	 */
	refreshTill() {
		const body = document.body;

		if (body.classList.contains('woocommerce-cart')) {
			window.setTimeout(() => window.location.reload(), 900);
			return;
		}

		if (body.classList.contains('woocommerce-checkout') && window.jQuery) {
			window.jQuery(document.body).trigger('update_checkout');
		}
	}

	/**
	 * Mark the chosen card, and set the colour dots to the chosen colour.
	 *
	 * @param {{pick: string, colour: string}} choice
	 */
	mark(choice) {
		const chosenLabel = this.dialog.dataset.giftChosen || '';
		this.showNext(false);

		this.dialog.querySelectorAll('[data-gift-card]').forEach((card) => {
			const chosen = card.dataset.giftCard === choice.pick;
			card.classList.toggle('is-chosen', chosen);

			const button = card.querySelector('[data-gift-pick]');
			if (button) {
				button.textContent = chosen && chosenLabel ? chosenLabel : button.dataset.label || '';
				button.setAttribute('aria-pressed', chosen ? 'true' : 'false');
			}
		});

		if (choice.pick === 'towel' && choice.colour) {
			const input = this.dialog.querySelector(`input[name="gift-colour"][value="${CSS.escape(choice.colour)}"]`);
			if (input && !input.disabled && !input.checked) {
				input.checked = true;
				input.dispatchEvent(new Event('change', { bubbles: true }));
			}
		}
	}

	/**
	 * Show the next step (the buy button) once a gift is picked.
	 *
	 * @param {boolean} reveal Scroll it into view: true right after a pick,
	 *                         when it appears under the visitor's thumb.
	 */
	showNext(reveal) {
		const next = this.dialog.querySelector('[data-gift-next]');
		if (!next) return;

		next.hidden = false;
		if (reveal) {
			const smooth = !window.matchMedia('(prefers-reduced-motion: reduce)').matches;
			next.scrollIntoView({ block: 'nearest', behavior: smooth ? 'smooth' : 'auto' });
		}
	}

	/**
	 * The buy button: on a page that has the package builder, close the popup
	 * and scroll to it rather than reload the front page.
	 *
	 * @param {MouseEvent} event
	 */
	toBuilder(event) {
		const builder = document.getElementById('napravi-paket');
		if (!builder) return;

		event.preventDefault();
		// The popup may sit over the mini cart; both make way for the builder.
		document.querySelectorAll('dialog[open]').forEach((open) => {
			if (open !== this.dialog && typeof open.close === 'function') open.close();
		});
		document.documentElement.classList.remove('has-mini-cart');
		this.close();
		// The page lock goes now, not when the close event comes round.
		this.onClose();
		builder.scrollIntoView({ block: 'start' });
		if (window.history && window.history.replaceState) {
			window.history.replaceState(null, '', '#napravi-paket');
		}
	}

	/**
	 * Mark what this browser picked earlier in this promotion.
	 */
	restore() {
		const raw = store.get(CHOICE_KEY);
		if (!raw) return;

		try {
			const saved = JSON.parse(raw);
			if (saved && saved.promo === this.promo) this.mark(saved);
		} catch {
			// A value from some older script: ignore it.
		}
	}

	/**
	 * @param {string} message
	 */
	say(message) {
		if (this.status) this.status.textContent = message;
	}
}
