/**
 * LoopSwatches — the colour dots on a shop card that stands for a whole design
 * (Theme\ShopLoop::swatches_html()).
 *
 * Each dot is a link to its colour's page, which is where it leads without
 * script. Here a click instead turns the card into that colour: its
 * photograph, the links to its page and the add-to-cart button, which then
 * adds that colour. A sold-out colour can still be picked and looked at; the
 * button says "Rasprodato" and leads to its page instead of adding it.
 */
export class LoopSwatches {
	/**
	 * @param {HTMLElement} row The [data-loop-swatches] element.
	 */
	constructor(row) {
		this.row = row;
		this.card = row.closest('li.product');
		if (!this.card) return;

		this.img = this.card.querySelector('.loop-media img:not(.loop-media__alt)');
		this.links = this.card.querySelectorAll('a.woocommerce-LoopProduct-link');
		this.buy = this.card.querySelector('a.button[data-product_id]');
		this.buyLabel = this.buy ? this.buy.textContent : '';
		this.buyClasses = this.buy ? ['add_to_cart_button', 'ajax_add_to_cart'].filter((c) => this.buy.classList.contains(c)) : [];

		row.addEventListener('click', (event) => this.onClick(event));
	}

	/**
	 * @param {MouseEvent} event
	 */
	onClick(event) {
		const dot = event.target instanceof Element ? event.target.closest('.loop-swatch') : null;
		if (!dot || !this.row.contains(dot)) return;
		// A modified click still opens the colour's page, in a new tab.
		if (event.metaKey || event.ctrlKey || event.shiftKey || event.button !== 0) return;

		event.preventDefault();
		this.select(dot);
	}

	/**
	 * @param {HTMLAnchorElement} dot
	 */
	select(dot) {
		const d = dot.dataset;

		this.row.querySelectorAll('.loop-swatch').forEach((other) => {
			if (other === dot) {
				other.setAttribute('aria-current', 'true');
			} else {
				other.removeAttribute('aria-current');
			}
		});

		if (this.img && d.image) {
			this.img.src = d.image;
			if (d.srcset) {
				this.img.srcset = d.srcset;
			} else {
				this.img.removeAttribute('srcset');
			}
			if (d.alt) this.img.alt = d.alt;
		}

		this.links.forEach((link) => link.setAttribute('href', dot.href));

		const soldOut = d.soldOut === '1';
		this.card.classList.toggle('is-sold-out', soldOut);
		this.badge(soldOut);

		if (!this.buy) return;

		// The button's state from a previous add must not carry over.
		this.buy.classList.remove('added', 'loading', 'is-added');
		this.card.querySelector('.added_to_cart')?.remove();

		if (soldOut) {
			this.buy.classList.remove(...this.buyClasses);
			this.buy.classList.add('is-sold-out');
			this.buy.setAttribute('href', dot.href);
			this.buy.setAttribute('aria-disabled', 'true');
			this.buy.textContent = this.row.dataset.soldOutLabel || this.buyLabel;
			this.buy.removeAttribute('aria-label');
			return;
		}

		this.buy.classList.add(...this.buyClasses);
		this.buy.classList.remove('is-sold-out');
		this.buy.removeAttribute('aria-disabled');
		this.buy.textContent = this.buyLabel;
		this.buy.setAttribute('href', d.cart || dot.href);
		this.buy.dataset.product_id = d.id;
		if (window.jQuery) window.jQuery(this.buy).data('product_id', d.id);

		const label = this.row.dataset.addLabel;
		if (label && d.name) this.buy.setAttribute('aria-label', label.replace('%s', d.name));
	}

	/**
	 * The "Rasprodato" badge over the photograph, as Theme\Stock prints it.
	 *
	 * @param {boolean} show
	 */
	badge(show) {
		const media = this.card.querySelector('.loop-media');
		if (!media) return;

		let badge = media.querySelector('.sold-out-badge');
		if (show && !badge) {
			badge = document.createElement('span');
			badge.className = 'sold-out-badge';
			badge.textContent = this.row.dataset.soldOutLabel || '';
			media.prepend(badge);
		}
		if (badge) badge.hidden = !show;
	}
}
