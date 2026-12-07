(function () {
	function registerPaytm() {
		if ( ! window.wc || ! window.wc.wcBlocksRegistry || ! window.wp || ! window.wp.element || typeof window.wp.element.createElement !== 'function' ) {
			return false;
		}
		var createElement = window.wp.element.createElement;
		window.wc.wcBlocksRegistry.registerPaymentMethod( {
			name: 'paytm',
			label: 'Paytm Payment Gateway',
			content: createElement( 'div', null, '' ),
			edit: createElement( 'div', null, '' ),
			canMakePayment: function () {
				return true;
			},
			ariaLabel: 'Paytm Payment Gateway',
			supports: {
				features: [ 'products' ]
			}
		} );
		return true;
	}

	if ( ! registerPaytm() ) {
		document.addEventListener( 'DOMContentLoaded', registerPaytm );
	}
})();
