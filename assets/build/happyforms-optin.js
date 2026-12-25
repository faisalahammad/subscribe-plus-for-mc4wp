/* global jQuery, _, happyForms, _happyFormsSettings, spmc4wpHappyForms */
( function ( $, _, settings, config ) {
	happyForms.classes.models.parts.mailchimp_optin = happyForms.classes.models.Part.extend( {
		defaults: function () {
			return _.extend(
				{},
				settings.formParts.mailchimp_optin.defaults,
				{ spmc4wp_list: config.defaultList },
				_.result( happyForms.classes.models.Part.prototype, 'defaults' )
			);
		},
	} );

	happyForms.classes.views.parts.mailchimp_optin = happyForms.classes.views.Part.extend( {
		template: '#customize-happyforms-mailchimp-optin-template',

		initialize: function () {
			happyForms.classes.views.Part.prototype.initialize.apply( this, arguments );

			this.listenTo( this.model, 'change:label change:spmc4wp_precheck', _.debounce( this.refreshPart, 300 ) );
		},
	} );
} )( jQuery, _, _happyFormsSettings, spmc4wpHappyForms );
