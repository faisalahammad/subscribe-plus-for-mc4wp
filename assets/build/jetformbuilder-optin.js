/* global wp, JetFBHooks, spmc4wpJetFormBuilder */
( function ( wp, config ) {
	const el = wp.element.createElement;
	const { __ } = wp.i18n;
	const { InspectorControls, useBlockProps } = wp.blockEditor;
	const { PanelBody, SelectControl, TextControl, ToggleControl } = wp.components;

	function Edit( { attributes, clientId, setAttributes } ) {
		const set = ( key ) => ( value ) => setAttributes( { [ key ]: value } );

		// Two fields with the same name would share one value, so a copied block gets a new name.
		JetFBHooks.useUniqueNameOnDuplicate();

		// Start a new block with a label, a list and a name. The name must be unique and differ from its default:
		// WordPress does not save default values, and JetFormBuilder skips saved fields without a name.
		wp.element.useEffect( () => {
			if ( 'field_name' === attributes.name ) {
				setAttributes( {
					name: 'mailchimp_optin_' + clientId.slice( 0, 6 ),
					label: config.label,
					spmc4wp_list: config.lists.length ? config.lists[ 0 ].value : '',
				} );
			}
		}, [] );

		return el(
			'div',
			useBlockProps(),
			el(
				InspectorControls,
				null,
				el(
					PanelBody,
					{ title: 'Mailchimp' },
					el( TextControl, {
						label: __( 'Checkbox label', 'subscribe-plus-for-mc4wp' ),
						value: attributes.label,
						onChange: set( 'label' ),
					} ),
					el( SelectControl, {
						label: __( 'Mailchimp list', 'subscribe-plus-for-mc4wp' ),
						value: attributes.spmc4wp_list,
						options: [
							{ value: '', label: __( 'Select a list', 'subscribe-plus-for-mc4wp' ) },
							...config.lists,
						],
						onChange: set( 'spmc4wp_list' ),
					} ),
					el( ToggleControl, {
						label: __( 'Double opt-in (recommended)', 'subscribe-plus-for-mc4wp' ),
						checked: attributes.spmc4wp_double_optin,
						onChange: set( 'spmc4wp_double_optin' ),
					} ),
					el( ToggleControl, {
						label: __( 'Pre-check the checkbox (not recommended)', 'subscribe-plus-for-mc4wp' ),
						checked: attributes.spmc4wp_precheck,
						onChange: set( 'spmc4wp_precheck' ),
					} ),
					el( ToggleControl, {
						label: __( 'Required', 'subscribe-plus-for-mc4wp' ),
						checked: attributes.required,
						onChange: set( 'required' ),
					} ),
					el( TextControl, {
						label: __( 'Field name', 'subscribe-plus-for-mc4wp' ),
						value: attributes.name,
						onChange: set( 'name' ),
					} ),
					el( TextControl, {
						label: __( 'Description', 'subscribe-plus-for-mc4wp' ),
						value: attributes.desc,
						onChange: set( 'desc' ),
					} )
				)
			),
			el(
				'label',
				null,
				el( 'input', { type: 'checkbox', checked: attributes.spmc4wp_precheck, disabled: true, readOnly: true } ),
				' ',
				attributes.label
			),
			attributes.desc && el( 'small', { style: { display: 'block' } }, attributes.desc )
		);
	}

	wp.blocks.registerBlockType( 'jet-forms/spmc4wp-optin', {
		edit: Edit,
		save: () => null,

		// JetFormBuilder calls this on every block to list the form fields.
		jfbResolveBlock() {
			const { name, label } = this.attributes;

			return {
				clientId: this.clientId,
				name: this.name,
				fields: name ? [ { name, value: name, label: label || name } ] : [],
			};
		},
	} );
} )( window.wp, window.spmc4wpJetFormBuilder );
