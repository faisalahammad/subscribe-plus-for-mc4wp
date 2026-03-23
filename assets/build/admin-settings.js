( function ( window, document ) {
	'use strict';

	var config = window.spmc4wpAdminSettings;

	if ( ! config ) {
		return;
	}

	var element = window.wp.element;
	var components = window.wp.components;
	var i18n = window.wp.i18n;

	if ( ! element || ! components || ! i18n ) {
		return;
	}

	var createElement = element.createElement;
	var Fragment = element.Fragment;
	var useState = element.useState;
	var Panel = components.Panel;
	var PanelBody = components.PanelBody;
	var ToggleControl = components.ToggleControl;
	var Notice = components.Notice;
	var __ = i18n.__;

	var integrations = config.integrations || {};
	var integrationKeys = Object.keys( integrations );

	function HiddenFields( props ) {
		return createElement(
			Fragment,
			null,
			integrationKeys.map( function ( slug ) {
				return createElement( 'input', {
					key: slug,
					type: 'hidden',
					name: config.optionName + '[' + slug + ']',
					value: props.values[ slug ] ? '1' : '0',
				} );
			} )
		);
	}

	function IntegrationToggleList() {
		var initialValues = config.values || {};
		var useStateResult = useState( initialValues );
		var values = useStateResult[ 0 ];
		var setValues = useStateResult[ 1 ];

		return createElement(
			Fragment,
			null,
			createElement(
				Notice,
				{
					status: 'info',
					isDismissible: false,
				},
				createElement( 'strong', null, config.strings.title ),
				createElement( 'p', null, config.strings.description )
			),
			createElement(
				Panel,
				null,
				integrationKeys.map( function ( slug ) {
					var integration = integrations[ slug ];

					return createElement(
						PanelBody,
						{
							key: slug,
							title: integration.label,
							initialOpen: true,
						},
						createElement( 'p', { className: 'spmc4wp-settings-description' }, integration.description ),
						createElement( ToggleControl, {
							label: values[ slug ] ? config.strings.enabled : config.strings.disabled,
							checked: !! values[ slug ],
							onChange: function ( isChecked ) {
								setValues(
									Object.assign( {}, values, ( function () {
										var nextValues = {};
										nextValues[ slug ] = isChecked;
										return nextValues;
									}() ) )
								);
							},
						} )
					);
				} )
			),
			createElement( HiddenFields, { values: values } )
		);
	}

	function mount() {
		var root = document.getElementById( 'spmc4wp-settings-root' );

		if ( ! root ) {
			return;
		}

		element.render(
			createElement( IntegrationToggleList ),
			root
		);
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', mount );
	} else {
		mount();
	}
}( window, document ) );
