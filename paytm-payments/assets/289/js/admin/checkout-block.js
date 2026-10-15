const settings = window.wc.wcSettings.getSetting( 'paytm_data', {} );
const Content = () => {
	return window.wp.htmlEntities.decodeEntities( settings.description || '' );
};

const PaytmBlock_Gateway = {
	name: 'paytm',
	label: 'Pay With Paytm',
	content: Object( window.wp.element.createElement )( Content, null ),
	edit: Object( window.wp.element.createElement )( Content, null ),
	canMakePayment: () => true,
	ariaLabel: 'Pay With Paytm',
	supports: {
		features: settings.supports,
	},
};

window.wc.wcBlocksRegistry.registerPaymentMethod( PaytmBlock_Gateway );
