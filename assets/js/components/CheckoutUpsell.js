import { UpsellSlider } from './UpsellSlider.js';

/**
 * CheckoutUpsell
 *
 * The towel strip under the checkout form (Theme\Upsell), added to over AJAX.
 *
 * Each tile is an add-to-cart link back to the checkout. Followed, it reloads
 * the page, and WooCommerce keeps the address it has already saved to the
 * session but not the name, e-mail or phone typed above — so a buyer who
 * scrolled past a filled-in form to add a towel came back to an emptier one.
 * Here the click posts to WooCommerce's own add_to_cart endpoint and then asks
 * the checkout to refresh, which redraws the order review, the gift ladder and
 * this strip (all three are order-review fragments) and leaves the form alone.
 *
 * Anything that goes wrong falls back to the link, which still works.
 */
export class CheckoutUpsell {
	constructor() {
		this.$ = window.jQuery;
		this.params = window.wc_checkout_params;
		this.busy = false;

		this._onClick = this._onClick.bind(this);
		this._mount = this._mount.bind(this);

		document.addEventListener('click', this._onClick);

		// The refresh replaces the slot node itself, so the arrows are wired
		// again on whatever strip came back.
		if (this.$) this.$(document.body).on('updated_checkout', this._mount);

		this._mount();
	}

	_mount() {
		document.querySelectorAll('[data-upsell-panel] [data-upsell-slider]').forEach((slider) => {
			// A refresh that came back without this fragment leaves the old
			// strip in place; its arrows are already wired.
			if (slider.dataset.upsellMounted) return;
			slider.dataset.upsellMounted = '1';
			new UpsellSlider(slider);
		});
	}

	/**
	 * @param {MouseEvent} event
	 */
	async _onClick(event) {
		const pick = event.target.closest('[data-upsell-panel] .cosypaw-upsell__pick');

		// A new tab or window is the visitor's choice; let the link have it.
		if (!pick || event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
			return;
		}

		// The penguin's link names a colour. WooCommerce's AJAX add takes a
		// variation's own id and works out the parent and colour from it; the
		// bare parent it refuses.
		const query = new URL(pick.href, window.location.href).searchParams;
		const id = query.get('variation_id') || query.get('add-to-cart');

		if (!id || !this.$ || !this.params || !this.params.wc_ajax_url) return;

		event.preventDefault();

		if (this.busy) return;
		this.busy = true;
		pick.classList.add('is-busy');
		pick.setAttribute('aria-busy', 'true');

		try {
			const body = new URLSearchParams({ product_id: id, quantity: '1' });
			const response = await fetch(this.params.wc_ajax_url.toString().replace('%%endpoint%%', 'add_to_cart'), {
				method: 'POST',
				credentials: 'same-origin',
				headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
				body,
			});
			const json = await response.json();

			// WooCommerce answers a refused add (sold out, say) with an error
			// and the product's URL; the link's reload shows the notice.
			if (!response.ok || !json || json.error) throw new Error('add_to_cart');

			// The header's cart count listens for this. No button is passed, so
			// WooCommerce's add-to-cart script adds no "view cart" link here.
			this.$(document.body).trigger('added_to_cart', [json.fragments, json.cart_hash]);
			this.$(document.body).trigger('update_checkout');
		} catch {
			window.location.href = pick.href;
		} finally {
			this.busy = false;
			pick.classList.remove('is-busy');
			pick.removeAttribute('aria-busy');
		}
	}
}
