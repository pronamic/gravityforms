var GF_Settings_Dependencies = function ( args ) {

	var self = this;
	self.args = args;

	/**
	 * Bind change events for dependent fields.
	 *
	 * @since 2.5
	 */
	self.bindEvents = function () {

		for ( var i = 0; i < self.args.fields.length; i ++ ) {

			var rule = self.args.fields[ i ],
				inputName = self.args.prefix + '_' + rule.field;

			// Array-format checkboxes post every choice under one name.
			if ( rule.field_type === 'checkbox' && rule.data_format === 'array' ) {
				var arrayCheckboxes = document.querySelectorAll( '[name="' + inputName + '[]"]' );

				arrayCheckboxes.forEach( function( checkbox ) {
					checkbox.addEventListener( 'change', self.evaluateLogic );
				} );

				continue;
			}

			// Add event for each checkbox value.
			if ( rule.field_type === 'checkbox' ) {

				for ( var ii = 0; ii < rule.values.length; ii++ ) {

					var checkboxName = self.args.prefix + '_' + rule.values[ ii ],
						$checkboxes = document.querySelectorAll( '[name="' + checkboxName + '"]' );

					for ( var jj = 0; jj < $checkboxes.length; jj++ ) {
						$checkboxes[ jj ].addEventListener( 'change', self.evaluateLogic );
					}

				}

			} else {

				var $elements = document.querySelectorAll( '[name="' + inputName + '"]' );

				for ( var ii = 0; ii < $elements.length; ii++ ) {
					$elements[ ii ].addEventListener( 'change', self.evaluateLogic );
				}

			}

		}

	};

	/**
	 * Displays or hides the targeted field based on logic rules.
	 *
	 * @since 2.5
	 */
	self.evaluateLogic = function() {

		var evaluatedRules = 0,
			passedLogic = false;

		for ( var i = 0; i < self.args.fields.length; i++ ) {
			if ( self.evaluateRule( self.args.fields[ i ] ) ) {
				evaluatedRules++;
			}
		}

		if ( self.args.operator.toUpperCase() === 'ALL' && evaluatedRules === self.args.fields.length ) {
			passedLogic = true;
		} else if ( self.args.operator.toUpperCase() === 'ANY' && evaluatedRules > 0 ) {
			passedLogic = true;
		}

		// Field map rows are rendered after this script runs. Hide or show the row
		// with a stylesheet so the rule is in place when React draws the choice.
		if ( self.args.target && self.args.target.type === 'field_map' ) {
			self.toggleFieldMapChoice( passedLogic );
			self.watchFieldMapChoice( passedLogic );
		}

		if ( self.getTargetObject() == null ) {
			return;
		}

		self.getTargetObject().style.display = passedLogic ? '' : 'none';

	};

	/**
	 * Show or hide a field map choice row.
	 *
	 * The value input for a field map choice is rendered by React, so the row may not
	 * exist when dependencies are registered. A stylesheet hides the row as soon as
	 * that input is drawn, including after the field map re-renders.
	 *
	 * @since 3.3.0
	 *
	 * @param {boolean} passedLogic Whether the choice dependency is met.
	 */
	self.toggleFieldMapChoice = function( passedLogic ) {

		const styleId = 'gf-setting-dependency-' + String( self.args.target.field ).replace( /[^A-Za-z0-9_-]/g, '_' );
		let style = document.getElementById( styleId );

		if ( passedLogic ) {
			if ( style ) {
				style.disabled = true;
			}
			return;
		}

		if ( ! style ) {
			const inputId = CSS.escape( self.args.prefix + '_' + self.args.target.field );

			style = document.createElement( 'style' );
			style.id = styleId;
			style.textContent = 'tr:has(#' + inputId + '){display:none;}';
			document.head.appendChild( style );
		}

		style.disabled = false;

	};

	/**
	 * Apply the field map row visibility once React has rendered the choice.
	 *
	 * @since 3.3.0
	 *
	 * @param {boolean} passedLogic Whether the choice dependency is met.
	 */
	self.watchFieldMapChoice = function( passedLogic ) {

		if ( self.fieldMapObserver ) {
			self.fieldMapObserver.disconnect();
			self.fieldMapObserver = null;
		}

		if ( self.getTargetObject() || ! document.body ) {
			return;
		}

		self.fieldMapObserver = new MutationObserver( function() {

			const target = self.getTargetObject();
			if ( ! target ) {
				return;
			}

			self.fieldMapObserver.disconnect();
			self.fieldMapObserver = null;
			target.style.display = passedLogic ? '' : 'none';

		} );

		self.fieldMapObserver.observe( document.body, { childList: true, subtree: true } );

	};

	/**
	 * Determine if a value is found in the rule's defined values.
	 *
	 * @since 2.5
	 *
	 * @param {Object} rule Rule object (contains field name and values).
	 *
	 * @returns {boolean}
	 */
	self.evaluateRule = function ( rule ) {

		var value,
			inputName = self.args.prefix + '_' + rule.field;

		// If rule has a callback and it exists, return it.
		if ( self.args.callback && window[ self.args.callback ] ) {
			return window[ self.args.callback ].call( self, rule );
		}

		// If rule values are not an array, force array.
		if ( ! Array.isArray( rule.values ) ) {
			if ( rule.values === undefined ) {
				rule.values = new Array( '_notempty_' );
			} else {
				rule.values = new Array( rule.values );
			}
		}

		// Array-format checkboxes store the choice name on a shared input.
		if ( rule.field_type === 'checkbox' && rule.data_format === 'array' ) {
			const arrayCheckboxes = document.querySelectorAll( '[name="' + inputName + '[]"]' );

			for ( var c = 0; c < arrayCheckboxes.length; c++ ) {
				if ( ! arrayCheckboxes[ c ].checked ) {
					continue;
				}

				for ( var v = 0; v < rule.values.length; v++ ) {
					if ( '_notempty_' === rule.values[ v ] || rule.values[ v ] == arrayCheckboxes[ c ].value ) {
						return true;
					}
				}
			}

			return false;
		}

		// Handle checkbox field separately.
		if ( rule.field_type === 'checkbox' ) {

			// Loop through values. If choice is selected, return true.
			for ( var i = 0; i < rule.values.length; i++ ) {
				var checkboxInput = document.querySelector( '[name="' + self.args.prefix + '_' + rule.values[ i ] + '"]' );
				if ( checkboxInput.value == 1 ) {
					return true;
				}
			}

		} else {

			// Get field value.
			switch ( rule.field_type ) {

				case 'toggle':
					value = document.querySelector( '[name="' + inputName + '"]' ).checked;
					break;

				case 'radio':
					value = document.querySelector( '[name="' + inputName + '"]:checked' ).value;
					break;

				default:
					value = document.querySelector( '[name="' + inputName + '"]' ).value;
					break;

			}

			// Loop through rule values and test.
			for ( var i = 0; i < rule.values.length; i++ ) {
				if ( '_notempty_' === rule.values[ i ] && ( ( typeof value === 'string' && value.length > 0 ) || ( typeof value === 'boolean' && value === true ) ) ) {
					return true;
				} else if ( rule.values[ i ] === value ) {
					return true;
				}
			}

		}


		return false;

	};

	/**
	 * Returns target of dependency.
	 *
	 * @since 2.5
	 *
	 * @returns {HTMLElement}
	 */
	self.getTargetObject = function() {

		switch ( self.args.target.type ) {

			case 'save':
				return document.getElementById( 'gform-settings-save' );

			case 'section':
				return document.getElementById( self.args.target.field );

			case 'tab':
				return document.querySelector( '.gform-settings-tabs__navigation a[data-tab="' + self.args.target.field + '"]' );

			case 'field_map':
				const mappedInput = document.getElementById( self.args.prefix + '_' + self.args.target.field );
				return mappedInput ? mappedInput.closest( 'tr' ) : null;

			default:
				return document.getElementById( 'gform_setting_' + self.args.target.field );

		}

	};

	self.bindEvents();

	// Field map choices are not in the DOM yet. Evaluate now so the row is hidden
	// before React renders it when the dependency is not met.
	if ( self.args.target && self.args.target.type === 'field_map' ) {
		self.evaluateLogic();
	}

};
