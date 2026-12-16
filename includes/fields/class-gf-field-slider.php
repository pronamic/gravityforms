<?php

if ( ! class_exists( 'GFForms' ) ) {
	die();
}


class GF_Field_Slider extends GF_Field {

	public $type = 'slider';

	public $repeatable = true;

	/**
	 * Returns the field title shown in the form editor.
	 *
	 * @since 3.3.0
	 *
	 * @return string
	 */
	public function get_form_editor_field_title() {
		return esc_attr__( 'Slider', 'gravityforms' );
	}

	/**
	 * Returns the field's form editor description.
	 *
	 * @since 3.3.0
	 *
	 * @return string
	 */
	public function get_form_editor_field_description() {
		return esc_attr__( 'Allows users to select a value using a slider.', 'gravityforms' );
	}

	/**
	 * Returns the field's form editor icon.
	 *
	 * This could be an icon url or a gform-icon class.
	 *
	 * @since 3.3.0
	 *
	 * @return string
	 */
	public function get_form_editor_field_icon() {
		return 'gform-icon--slider';
	}

	/**
	 * Returns the field button configuration for the form editor sidebar.
	 *
	 * @since 3.3.0
	 *
	 * @return array
	 */
	public function get_form_editor_button() {
		return array(
			'group' => 'advanced_fields',
			'text'  => $this->get_form_editor_field_title(),
			'icon'  => $this->get_form_editor_field_icon(),
			'description' => $this->get_form_editor_field_description(),
		);
	}

	/**
	 * Returns the field settings shown in the form editor.
	 *
	 * @since 3.3.0
	 *
	 * @return array
	 */
	function get_form_editor_field_settings() {
		return array(
			'conditional_logic_field_setting',
			'label_setting',
			'slider_ends_setting',
			'label_placement_setting',
			'admin_label_setting',
			'number_format_setting',
			'range_setting',
			'visibility_setting',
			'duplicate_setting',
			'default_value_setting',
			'description_setting',
			'css_class_setting',
			'step_size_setting',
			'hide_slider_value_setting',
		);
	}

	/**
	 * Indicates if the field supports conditional logic.
	 *
	 * @since 3.3.0
	 *
	 * @return bool
	 */
	public function is_conditional_logic_supported() {
		return true;
	}

	/**
	 * Gets and sanitizes the submitted slider value.
	 *
	 * @since 3.3.0
	 *
	 * @param array $field_values              Dynamic population values.
	 * @param bool  $get_from_post_global_var  Whether to source submission values from $_POST.
	 *
	 * @return bool|float|string
	 */
	public function get_value_submission( $field_values, $get_from_post_global_var = true ) {

		$value = $this->get_input_value_submission( 'input_' . $this->id, $this->inputName, $field_values, $get_from_post_global_var );

		if ( is_array( $value ) ) {
			// account for nested arrays, from nested repeater fields
			$value = array_map( function( $v ) {
				if ( is_array( $v ) ) {
					return array_map( 'trim', $v );
				}
				return trim( $v );
			}, $value );
		} else {
			if ( is_string( $value ) ) {
				$value = trim( $value );
				$value = $this->clean_value( $value );
			}
		}

		return $value;
	}

	/**
	 * Ensures the POST value is in the correct number format.
	 *
	 * @since 3.3.0
	 *
	 * @param mixed $value
	 *
	 * @return mixed
	 */
	public function clean_value( $value ) {
		return $this->clean_range_input_number( $value );
	}

	/**
	 * Validates the submitted slider value.
	 *
	 * @since 3.3.0
	 *
	 * @param mixed $value The submitted value.
	 * @param array $form  The current form.
	 *
	 * @return void
	 */
	public function validate( $value, $form ) {
		$numeric_value = $this->get_slider_numeric_value( $value );

		// Confirm the numeric value is a numeric value.
		$numeric_value   = GFCommon::maybe_add_leading_zero( $numeric_value );
		$is_valid_number = $this->validate_range( $numeric_value ) && GFCommon::is_numeric( $numeric_value, 'decimal_dot' );

		if ( ! $is_valid_number ) {
			$this->failed_validation  = true;
			$this->validation_message = empty( $this->errorMessage ) ? '' : $this->errorMessage;
		}

	}

	/**
	 * Validates the range of the number according to the field settings.
	 *
	 * @since 3.3.0
	 *
	 * @param string $value A decimal_dot formatted string
	 *
	 * @return true|false True on valid or false on invalid
	 */
	private function validate_range( $value ) {

		if ( ! GFCommon::is_numeric( $value, 'decimal_dot' ) ) {
			return false;
		}

		$numeric_min = $this->clean_range_input_number( $this->rangeMin );
		$numeric_max = $this->clean_range_input_number( $this->rangeMax );

		if ( ( is_numeric( $numeric_min ) && $value < $numeric_min ) ||
		     ( is_numeric( $numeric_max ) && $value > $numeric_max )
		) {
			return false;
		} else {
			return true;
		}
	}

	/**
	 * Is the given value considered empty for this field.
	 *
	 * Adds a check to the parent method because a value of 0 returns a false positive.
	 *
	 * @since 3.3.0
	 *
	 * @param mixed $value
	 *
	 * @return bool
	 */
	public function is_value_empty( $value ) {
		$value = $this->get_slider_numeric_value( $value );
		$empty = parent::is_value_empty( $value );

		if ( $empty && ! rgblank( $value ) ) {
			return false;
		}

		return $empty;
	}

	/**
	 * Gets the CSS class list for the field wrapper.
	 *
	 * @since 3.3.0
	 *
	 * @return string
	 */
	public function get_field_css_class() {
		$class = parent::get_field_css_class();

		if ( ! $this->hideSliderValue ) {
			$class .= ' gfield_slider_show_value';
		}

		return $class;
	}

	/**
	 * Renders the slider input markup.
	 *
	 * @since 3.3.0
	 *
	 * @param array            $form  The current form.
	 * @param mixed            $value The field value.
	 * @param array|false|null $entry The current entry context.
	 *
	 * @return string
	 */
	public function get_field_input( $form, $value = '', $entry = null ) {
		$value = $this->get_slider_numeric_value( $value );

		$is_entry_detail = $this->is_entry_detail();
		$is_form_editor  = $this->is_form_editor();

		if ( $is_form_editor && rgblank( $value ) ) {
			$value = $this->get_form_editor_default_slider_value();
		}

		$form_id  = $form['id'];
		$id       = intval( $this->id );
		$field_id = $is_entry_detail || $is_form_editor || $form_id == 0 ? "input_$id" : 'input_' . $form_id . "_$id";

		$disabled_text   = $is_form_editor ? "disabled='disabled'" : '';

		$read_only   = '';

		$step = $this->clean_range_input_number( $this->stepSize );
		$step_attr = ( is_numeric( $step ) && (float) $step > 0 ) ? "step='" . esc_attr( $step ) . "'" : "step='1'";

		$min = $this->clean_range_input_number( $this->rangeMin );
		$max = $this->clean_range_input_number( $this->rangeMax );

		$min_attr = is_numeric( $min ) ? "min='" . esc_attr( $min ) . "'" : '';
		$max_attr = is_numeric( $max ) ? "max='" . esc_attr( $max ) . "'" : '';

		$normalized_value = $value;
		if ( $is_form_editor ) {
			$normalized_value = $this->normalize_slider_value_for_range_input( $value, $min, $max, $step );
		} elseif ( ! $is_entry_detail && rgblank( $value ) ) {
			// Match the native range default before first paint, rather than waiting for JS.
			$normalized_value = $this->get_range_input_default_value( $min, $max, $step );
		}

		$include_thousands_sep = apply_filters( 'gform_include_thousands_sep_pre_format_number', true, $this );
		$input_value_raw       = (string) $this->clean_range_input_number( $normalized_value );
		$display_value_raw     = GFCommon::format_number( $normalized_value, $this->numberFormat, rgar( $entry, 'currency' ), $include_thousands_sep );
		$input_value           = esc_attr( $input_value_raw );
		$display_value         = esc_attr( $display_value_raw );
		$invalid_attribute     = $this->failed_validation ? 'aria-invalid="true"' : 'aria-invalid="false"';

		$scale_text       = $this->get_slider_scale_instructions( $min, $max, $entry );
		$scale_id         = $scale_text ? $this->get_slider_scale_description_id() : '';
		$aria_describedby = $this->append_slider_describedby_id( $this->get_aria_describedby(), $scale_id );
		$aria_valuemin    = is_numeric( $min ) ? "aria-valuemin='" . esc_attr( $min ) . "'" : "aria-valuemin='0'";
		$aria_valuemax    = is_numeric( $max ) ? "aria-valuemax='" . esc_attr( $max ) . "'" : "aria-valuemax='100'";
		$spoken_value     = html_entity_decode( (string) $display_value_raw, ENT_QUOTES, 'UTF-8' );
		$aria_valuenow    = "aria-valuenow='" . esc_attr( $input_value_raw ) . "'";
		$value_text       = $this->get_slider_aria_value_text( $input_value_raw, $spoken_value, $min, $max );
		$aria_valuetext   = '' !== $value_text ? "aria-valuetext='" . esc_attr( $value_text ) . "'" : '';
		$label_data_attrs = $this->get_slider_text_label_data_attributes();
		$tabindex         = $this->get_tabindex();

		// Shared runtime state for track fill and value positioning in every form theme.
		$percent    = esc_attr( $this->get_slider_value_percent( $normalized_value ) );
		$style_attr = " style='--gf-field-slider-value-percent: {$percent}'";

		if ( ! $this->hideSliderValue ) {
			$slider_value = "<span class='gfield_slider_value' id='gfield_slider_value_{$id}'>{$display_value}</span>";
		} else {
			$slider_value = '';
		}

		// Range inputs always post a number. Leave an empty entry value unsubmitted until the admin changes it.
		$empty_entry_attrs = '';
		if ( $is_entry_detail && rgblank( $value ) ) {
			$empty_entry_attrs = "form='gf-slider-unsubmitted' data-gf-slider-omit-until-change='1'";
		}

		$end_labels = '';
		if ( $this->should_show_end_labels() ) {
			$start_label  = esc_html( $this->get_slider_end_label( 'start' ) );
			$end_label    = esc_html( $this->get_slider_end_label( 'end' ) );
			$start_hidden = $this->get_slider_end_label_aria_hidden( 'start' );
			$end_hidden   = $this->get_slider_end_label_aria_hidden( 'end' );
			$end_labels   = "<div class='gfield_slider_ends'><span class='gfield_slider_start_label gform-field-label gform-field-label--type-sub'{$start_hidden}>{$start_label}</span><span class='gfield_slider_end_label gform-field-label gform-field-label--type-sub'{$end_hidden}>{$end_label}</span></div>";
		}

		$scale_markup = '';
		if ( $scale_id ) {
			$scale_markup = "<span id='" . esc_attr( $scale_id ) . "' class='screen-reader-text'>{$scale_text}</span>";
		}

		return "<div class='ginput_container ginput_container_slider'{$style_attr}>
				<div class='gfield_slider_track'>
					{$slider_value}
					<input 
						name='input_{$id}' 
						{$empty_entry_attrs}
						id='{$field_id}' 
						type='range' 
						{$step_attr} 
						{$min_attr} 
						{$max_attr} 
						value='{$input_value}' 
						{$tabindex} 
						{$read_only} 
						{$disabled_text} 
						{$invalid_attribute} 
						{$aria_describedby} 
						{$aria_valuemin} 
						{$aria_valuemax} 
						{$aria_valuenow} 
						{$aria_valuetext}
						{$label_data_attrs}
					/>
				</div>
				{$scale_markup}
				{$end_labels}
			</div>";

	}

	/**
	 * Formats the slider value for entry list display.
	 *
	 * @since 3.3.0
	 *
	 * @param mixed        $value    The field value.
	 * @param array        $entry    The current entry.
	 * @param string       $field_id The field ID.
	 * @param array        $columns  Entry list columns.
	 * @param array        $form     The current form.
	 *
	 * @return string
	 */
	public function get_value_entry_list( $value, $entry, $field_id, $columns, $form ) {
		$value                 = $this->get_slider_numeric_value( $value );
		$include_thousands_sep = apply_filters( 'gform_include_thousands_sep_pre_format_number', true, $this );

		return GFCommon::format_number( $value, $this->numberFormat, rgar( $entry, 'currency' ), $include_thousands_sep );
	}

	/**
	 * Format the entry value for display on the entry detail page and for the {all_fields} merge tag.
	 *
	 * @since 3.3.0
	 *
	 * @param mixed        $value    The field value.
	 * @param array        $entry    The entry.
	 * @param bool|false   $use_text When processing choice based fields should the choice text be returned instead of the value.
	 * @param string       $format   The format requested for the location the merge is being used. Possible values: html, text or url.
	 * @param string       $media    The location where the value will be displayed. Possible values: screen or email.
	 *
	 * @return string
	 */
	public function get_value_entry_detail( $value, $entry = array(), $use_text = false, $format = 'html', $media = 'screen' ) {
		$value                 = $this->get_slider_numeric_value( $value );
		$include_thousands_sep = apply_filters( 'gform_include_thousands_sep_pre_format_number', $use_text, $this );

		return GFCommon::format_number( $value, $this->numberFormat, rgar( $entry, 'currency' ), $include_thousands_sep );
	}

	/**
	 * Gets merge tag values.
	 *
	 * @since 3.3.0
	 * @access public
	 *
	 * @uses GFCommon::format_number()
	 *
	 * @param mixed        $value      The value of the input.
	 * @param string       $input_id   The input ID to use.
	 * @param array        $entry      The Entry Object.
	 * @param array        $form       The Form Object
	 * @param string       $modifier   The modifier passed.
	 * @param mixed        $raw_value  The raw value of the input.
	 * @param bool         $url_encode If the result should be URL encoded.
	 * @param bool         $esc_html   If the HTML should be escaped.
	 * @param string       $format     The format that the value should be.
	 * @param bool         $nl2br      If the nl2br function should be used.
	 *
	 * @return string The processed merge tag.
	 */
	public function get_value_merge_tag( $value, $input_id, $entry, $form, $modifier, $raw_value, $url_encode, $esc_html, $format, $nl2br ) {
		$value                 = $this->get_slider_numeric_value( $value );
		$include_thousands_sep = ! in_array( 'value', $this->get_modifiers() );

		/**
		 * Filters if the thousands separator should be used when displaying the number field result.
		 *
		 * @since 1.9.5
		 *
		 * @param bool            $include_thousands_sep If the modifier passed in the merge tag is not 'value', false. Otherwise, true.
		 * @param GF_Field_Slider $field                 An instance of this class.
		 */
		$include_thousands_sep = apply_filters( 'gform_include_thousands_sep_pre_format_number', $include_thousands_sep, $this );

		$formatted_value = GFCommon::format_number( $value, $this->numberFormat, rgar( $entry, 'currency' ), $include_thousands_sep );

		return $url_encode ? urlencode( $formatted_value ) : $formatted_value;
	}

	/**
	 * Sanitize and format the value before it is saved to the Entry Object.
	 *
	 * @since 3.3.0
	 *
	 * @param mixed  $value          The value to be saved.
	 * @param array  $form           The Form object currently being processed.
	 * @param string $input_name     The input name used when accessing the $_POST.
	 * @param int    $entry_id        The ID of the entry currently being processed.
	 * @param array  $entry           The entry currently being processed.
	 * @param string $repeater_index The repeater index if the field is inside a repeater.
	 *
	 * @return string The sanitized and formatted input value to be saved.
	 */
	public function get_value_save_input( $value, $form, $input_name, $entry_id, $entry, $repeater_index = '' ) {
		$value = $this->clean_range_input_number( GFCommon::maybe_add_leading_zero( $value ) );

		if ( rgblank( $value ) ) {
			return '';
		}

		return $this->sanitize_entry_value( $value, $form['id'] );
	}

	/**
	 * Stores supplemental slider data as extra entry meta.
	 *
	 * The canonical sortable/filterable value is saved as the main field value.
	 *
	 * @since 3.3.0
	 *
	 * @param array $form  The form object being saved.
	 * @param array $entry The entry object being saved.
	 *
	 * @return array
	 */
	public function get_extra_entry_metadata( $form, $entry ) {
		// @todo - we don't actually have fields for the start and end labels yet, but this is here for when we add them in the future.
		$value = rgar( $entry, absint( $this->id ) );
		if ( rgblank( $value ) ) {
			return array();
		}

		$extra_meta = array();

		$meta_map = array(
			'start_label' => $this->startLabel,
			'end_label'   => $this->endLabel,
		);

		foreach ( $meta_map as $suffix => $meta_value ) {
			if ( rgblank( $meta_value ) ) {
				continue;
			}

			$meta_value = $this->clean_number( GFCommon::maybe_add_leading_zero( $meta_value ) );
			if ( rgblank( $meta_value ) ) {
				continue;
			}

			$extra_meta[ $this->get_extra_entry_meta_key( $suffix ) ] = $this->sanitize_entry_value( $meta_value, rgar( $form, 'id' ) );
		}

		return $extra_meta;
	}

	/**
	 * Gets the slider-specific entry meta key name.
	 *
	 * @since 3.3.0
	 *
	 * @param string $suffix The meta key suffix.
	 *
	 * @return string
	 */
	private function get_extra_entry_meta_key( $suffix ) {
		return sprintf( 'slider_%d_%s', absint( $this->id ), sanitize_key( $suffix ) );
	}

	/**
	 * Extracts the numeric slider value from the submitted/stored value.
	 *
	 * @since 3.3.0
	 *
	 * @param mixed $value The raw slider value.
	 *
	 * @return mixed
	 */
	private function get_slider_numeric_value( $value ) {
		return $value;
	}

	/**
	 * Whether the slider start and end labels should be rendered.
	 *
	 * Labels are omitted when both settings are empty.
	 *
	 * @since 3.3.0
	 *
	 * @return bool
	 */
	private function should_show_end_labels() {
		return ! rgblank( $this->startLabel ) || ! rgblank( $this->endLabel );
	}

	/**
	 * Gets the slider start or end label for display.
	 *
	 * @since 3.3.0
	 *
	 * @param string $which Either start or end.
	 *
	 * @return string
	 */
	private function get_slider_end_label( $which ) {
		$label_property = 'start' === $which ? 'startLabel' : 'endLabel';
		$label          = (string) $this->{$label_property};

		if ( 'currency' !== $this->numberFormat || rgblank( $label ) ) {
			return $label;
		}

		$formatted = GFCommon::format_number( $label, 'currency' );

		return html_entity_decode( (string) $formatted, ENT_QUOTES, 'UTF-8' );
	}

	/**
	 * Whether a slider end label is descriptive text rather than a number.
	 *
	 * Numeric labels repeat the range itself. A label is numeric only when the whole
	 * string is a number, or a currency amount that uses that currency's own symbols.
	 * Text such as "terrible" or "Level 1" needs a separate accessible name.
	 *
	 * @since 3.3.0
	 *
	 * @param string $which Either start or end.
	 *
	 * @return bool
	 */
	private function is_slider_text_label( $which ) {
		$label = 'start' === $which ? (string) $this->startLabel : (string) $this->endLabel;
		if ( rgblank( $label ) ) {
			return false;
		}

		return ! $this->is_slider_numeric_label( $label );
	}

	/**
	 * Whether a slider end label is entirely a number or currency amount.
	 *
	 * The whole label must match a decimal number, or that number plus only the active
	 * currency's symbols. Words around a digit stay part of the label.
	 *
	 * @since 3.3.0
	 *
	 * @param string $label End label.
	 *
	 * @return bool
	 */
	private function is_slider_numeric_label( $label ) {
		$label = trim( $label );
		if ( GFCommon::is_numeric( $label, 'decimal_dot' ) || GFCommon::is_numeric( $label, 'decimal_comma' ) || GFCommon::is_numeric( $label, 'currency' ) ) {
			return true;
		}

		return false;
	}

	/**
	 * Hides a visible end label from assistive tech when the scale text already speaks it.
	 *
	 * Empty labels are hidden too, so a blank end is not announced on its own.
	 *
	 * @since 3.3.0
	 *
	 * @param string $which Either start or end.
	 *
	 * @return string
	 */
	private function get_slider_end_label_aria_hidden( $which ) {
		$label = 'start' === $which ? (string) $this->startLabel : (string) $this->endLabel;
		if ( rgblank( $label ) || $this->is_slider_text_label( $which ) ) {
			return " aria-hidden='true'";
		}

		return '';
	}

	/**
	 * Data attributes that let the slider script rebuild aria-valuetext as the value changes.
	 *
	 * Only descriptive text labels are exposed. Numeric labels are already represented by
	 * aria-valuemin and aria-valuemax.
	 *
	 * @since 3.3.0
	 *
	 * @return string
	 */
	private function get_slider_text_label_data_attributes() {
		$attributes = '';

		if ( $this->is_slider_text_label( 'start' ) ) {
			$attributes .= " data-gf-slider-start-label='" . esc_attr( $this->get_slider_end_label( 'start' ) ) . "'";
		}

		if ( $this->is_slider_text_label( 'end' ) ) {
			$attributes .= " data-gf-slider-end-label='" . esc_attr( $this->get_slider_end_label( 'end' ) ) . "'";
		}

		return $attributes;
	}

	/**
	 * Screen-reader instructions for what the ends of the slider mean.
	 *
	 * Kept out of aria-valuetext so the explanation is still available when the user
	 * returns to the slider after the current value has replaced that attribute.
	 *
	 * @since 3.3.0
	 *
	 * @param mixed $min   Slider minimum value.
	 * @param mixed $max   Slider maximum value.
	 * @param mixed $entry Entry context used for currency formatting.
	 *
	 * @return string Escaped instruction text.
	 */
	private function get_slider_scale_instructions( $min, $max, $entry ) {
		$start_label = $this->is_slider_text_label( 'start' ) ? esc_html( $this->get_slider_end_label( 'start' ) ) : '';
		$end_label   = $this->is_slider_text_label( 'end' ) ? esc_html( $this->get_slider_end_label( 'end' ) ) : '';
		$min_display = esc_html( $this->format_slider_number_for_display( $this->get_slider_bound_number( $min, 0 ), $entry ) );
		$max_display = esc_html( $this->format_slider_number_for_display( $this->get_slider_bound_number( $max, 100 ), $entry ) );

		if ( $start_label && $end_label ) {
			return sprintf(
				/* translators: 1: minimum value. 2: maximum value. 3: slider start label. 4: slider end label. Screen reader instructions for a slider scale. */
				esc_html__( 'Select between %1$s and %2$s, where %1$s is %3$s and %2$s is %4$s.', 'gravityforms' ),
				$min_display,
				$max_display,
				$start_label,
				$end_label
			);
		}

		if ( $start_label ) {
			return sprintf(
				/* translators: 1: minimum value. 2: maximum value. 3: slider start label. Screen reader instructions for a slider scale. */
				esc_html__( 'Select between %1$s and %2$s, where %1$s is %3$s.', 'gravityforms' ),
				$min_display,
				$max_display,
				$start_label
			);
		}

		if ( $end_label ) {
			return sprintf(
				/* translators: 1: minimum value. 2: maximum value. 3: slider end label. Screen reader instructions for a slider scale. */
				esc_html__( 'Select between %1$s and %2$s, where %2$s is %3$s.', 'gravityforms' ),
				$min_display,
				$max_display,
				$end_label
			);
		}

		return sprintf(
			/* translators: 1: minimum value. 2: maximum value. Screen reader instructions for a slider scale. */
			esc_html__( 'Select between %1$s and %2$s.', 'gravityforms' ),
			$min_display,
			$max_display
		);
	}

	/**
	 * The id of the visually hidden slider scale instructions.
	 *
	 * @since 3.3.0
	 *
	 * @return string
	 */
	private function get_slider_scale_description_id() {
		$id         = 'gfield_slider_scale_' . absint( $this->formId ) . '_' . absint( $this->id );
		$item_index = $this->get_context_property( 'itemIndex' );

		if ( null === $item_index || '' === $item_index ) {
			return $id;
		}

		$index = preg_replace( '/[^A-Za-z0-9_-]/', '', (string) $item_index );
		if ( '' === $index ) {
			return $id;
		}

		return $id . '_' . $index;
	}

	/**
	 * Adds the scale instructions to an existing aria-describedby attribute.
	 *
	 * The field description and validation message stay in place. The scale id is appended
	 * so both are announced when the slider receives focus.
	 *
	 * @since 3.3.0
	 *
	 * @param string $attributes Existing aria attributes.
	 * @param string $id         Element id to append.
	 *
	 * @return string
	 */
	private function append_slider_describedby_id( $attributes, $id ) {
		if ( ! $id ) {
			return $attributes;
		}

		$id = esc_attr( $id );
		if ( preg_match( '/aria-describedby="([^"]*)"/', $attributes, $matches ) ) {
			$ids = trim( $matches[1] . ' ' . $id );

			return str_replace( $matches[0], 'aria-describedby="' . $ids . '"', $attributes );
		}

		$describedby = 'aria-describedby="' . $id . '"';
		if ( ! $attributes ) {
			return $describedby;
		}

		return trim( $attributes ) . ' ' . $describedby;
	}

	/**
	 * Spoken current value, including a text label when one describes this position.
	 *
	 * At the minimum the start label is used, and at the maximum the end label is used.
	 * Values in between are the number alone. The full scale sentence stays in the description
	 * so it is not wiped out the next time this attribute is updated.
	 *
	 * @since 3.3.0
	 *
	 * @param string $numeric_value Raw slider value.
	 * @param string $display_value Formatted slider value.
	 * @param mixed  $min           Slider minimum value.
	 * @param mixed  $max           Slider maximum value.
	 *
	 * @return string
	 */
	private function get_slider_aria_value_text( $numeric_value, $display_value, $min, $max ) {
		$labeled_value = $this->get_slider_labeled_end_text( $numeric_value, $display_value, $min, $max );
		if ( '' !== $labeled_value ) {
			return $labeled_value;
		}

		if ( (string) $display_value !== (string) $numeric_value ) {
			return (string) $display_value;
		}

		return '';
	}

	/**
	 * "Value, label" text for a slider sitting on a text-labeled end.
	 *
	 * @since 3.3.0
	 *
	 * @param string $numeric_value Raw slider value.
	 * @param string $display_value Formatted slider value.
	 * @param mixed  $min           Slider minimum value.
	 * @param mixed  $max           Slider maximum value.
	 *
	 * @return string Empty when the value is not on a text-labeled end.
	 */
	private function get_slider_labeled_end_text( $numeric_value, $display_value, $min, $max ) {
		$start_label = $this->is_slider_text_label( 'start' ) ? $this->get_slider_end_label( 'start' ) : '';
		$end_label   = $this->is_slider_text_label( 'end' ) ? $this->get_slider_end_label( 'end' ) : '';
		$value       = is_numeric( $numeric_value ) ? (float) $numeric_value : $this->get_slider_bound_number( $min, 0 );
		$at_min      = $this->slider_numbers_match( $value, $this->get_slider_bound_number( $min, 0 ) );
		$at_max      = $this->slider_numbers_match( $value, $this->get_slider_bound_number( $max, 100 ) );

		if ( $at_min && $start_label ) {
			return $this->format_slider_value_with_label( $display_value, $start_label );
		}

		if ( $at_max && $end_label ) {
			return $this->format_slider_value_with_label( $display_value, $end_label );
		}

		return '';
	}

	/**
	 * Formats the current value together with the label for the end it sits on.
	 *
	 * @since 3.3.0
	 *
	 * @param string $display_value Formatted slider value.
	 * @param string $label         Text label for that end of the slider.
	 *
	 * @return string
	 */
	private function format_slider_value_with_label( $display_value, $label ) {
		return sprintf( '%1$s, %2$s', $display_value, $label );
	}

	/**
	 * Formats a slider bound the same way the current value is shown.
	 *
	 * @since 3.3.0
	 *
	 * @param float $number Bound to format.
	 * @param mixed $entry  Entry context used for currency formatting.
	 *
	 * @return string
	 */
	private function format_slider_number_for_display( $number, $entry ) {
		$include_thousands_sep = apply_filters( 'gform_include_thousands_sep_pre_format_number', true, $this );
		$formatted             = GFCommon::format_number( $number, $this->numberFormat, rgar( $entry, 'currency' ), $include_thousands_sep );

		return html_entity_decode( (string) $formatted, ENT_QUOTES, 'UTF-8' );
	}

	/**
	 * Resolves a slider bound, using the native range default when the setting is empty.
	 *
	 * @since 3.3.0
	 *
	 * @param mixed $value    Configured bound.
	 * @param float $fallback Value used when the setting is not numeric.
	 *
	 * @return float
	 */
	private function get_slider_bound_number( $value, $fallback ) {
		$clean = $this->clean_range_input_number( $value );

		return is_numeric( $clean ) ? (float) $clean : (float) $fallback;
	}

	/**
	 * Whether two slider numbers are the same position on the range.
	 *
	 * @since 3.3.0
	 *
	 * @param float $left  First number.
	 * @param float $right Second number.
	 *
	 * @return bool
	 */
	private function slider_numbers_match( $left, $right ) {
		return abs( (float) $left - (float) $right ) < 0.0000001;
	}

	/**
	 * Get the slider value as a 0-100 percentage of its min/max range.
	 *
	 * Used to position the value label above the thumb via CSS.
	 *
	 * @since 3.3.0
	 *
	 * @param mixed $value The numeric slider value.
	 *
	 * @return float
	 */
	private function get_slider_value_percent( $value ) {
		$min   = $this->clean_range_input_number( $this->rangeMin );
		$max   = $this->clean_range_input_number( $this->rangeMax );
		$min   = is_numeric( $min ) ? (float) $min : 0.0;
		$max   = is_numeric( $max ) ? (float) $max : 100.0;
		$value = is_numeric( $value ) ? (float) $value : $min;
		$range = $max - $min;

		if ( $range <= 0 ) {
			return 0;
		}

		$percent = ( ( $value - $min ) / $range ) * 100;

		return round( max( 0, min( 100, $percent ) ), 4 );
	}

	/**
	 * Calculate a default slider value for form editor preview when no value exists.
	 *
	 * If min/max/step are all unset, use 50. Otherwise use the midpoint between
	 * min and max, snapped to the nearest step.
	 *
	 * @since 3.3.0
	 *
	 * @return float|int
	 */
	private function get_form_editor_default_slider_value() {
		$has_custom_settings = ! rgblank( $this->rangeMin ) || ! rgblank( $this->rangeMax ) || ! rgblank( $this->stepSize );

		if ( ! $has_custom_settings ) {
			return 50;
		}

		$min  = $this->get_slider_setting_number( $this->rangeMin, 0 );
		$max  = $this->get_slider_setting_number( $this->rangeMax, 100 );
		$step = $this->get_slider_setting_number( $this->stepSize, 0 );

		if ( $max < $min ) {
			$tmp = $min;
			$min = $max;
			$max = $tmp;
		}

		$midpoint = ( $min + $max ) / 2;

		if ( is_numeric( $step ) && $step > 0 ) {
			$steps    = round( ( $midpoint - $min ) / $step );
			$midpoint = $min + ( $steps * $step );
		}

		if ( $midpoint < $min ) {
			$midpoint = $min;
		} elseif ( $midpoint > $max ) {
			$midpoint = $max;
		}

		return $midpoint;
	}

	/**
	 * Calculate the native range default for an empty frontend input.
	 *
	 * Use the midpoint, rounded to the nearest valid step (ties round up).
	 *
	 * @since 3.3.0
	 *
	 * @param mixed $min  Slider minimum value.
	 * @param mixed $max  Slider maximum value.
	 * @param mixed $step Slider step value.
	 *
	 * @return float
	 */
	private function get_range_input_default_value( $min, $max, $step ) {
		$min  = is_numeric( $min ) ? (float) $min : 0.0;
		$max  = is_numeric( $max ) ? (float) $max : 100.0;
		$step = is_numeric( $step ) && (float) $step > 0 ? (float) $step : 1.0;

		if ( $max <= $min ) {
			return $min;
		}

		$steps = min( round( ( $max - $min ) / ( 2 * $step ) ), floor( ( $max - $min ) / $step ) );

		return $min + $steps * $step;
	}

	/**
	 * Normalize a slider value to the nearest valid range input step.
	 *
	 * @since 3.3.0
	 *
	 * @param mixed $value Slider value to normalize.
	 * @param mixed $min   Slider minimum value.
	 * @param mixed $max   Slider maximum value.
	 * @param mixed $step  Slider step value.
	 *
	 * @return mixed
	 */
	private function normalize_slider_value_for_range_input( $value, $min, $max, $step ) {
		$clean_value = $this->clean_range_input_number( $value );
		if ( ! is_numeric( $clean_value ) ) {
			return $value;
		}

		$safe_min = is_numeric( $min ) ? (float) $min : 0.0;
		$safe_max = is_numeric( $max ) ? (float) $max : 100.0;
		if ( $safe_max < $safe_min ) {
			$tmp      = $safe_min;
			$safe_min = $safe_max;
			$safe_max = $tmp;
		}

		$numeric_value = (float) $clean_value;
		if ( $numeric_value < $safe_min ) {
			$numeric_value = $safe_min;
		} elseif ( $numeric_value > $safe_max ) {
			$numeric_value = $safe_max;
		}

		if ( is_numeric( $step ) && (float) $step > 0 ) {
			$step_size = (float) $step;
			$steps     = round( ( $numeric_value - $safe_min ) / $step_size );
			$numeric_value = $safe_min + ( $steps * $step_size );

			$step_text = (string) $step;
			$precision = strpos( $step_text, '.' ) !== false ? strlen( substr( strrchr( $step_text, '.' ), 1 ) ) : 0;
			if ( $precision > 0 ) {
				$numeric_value = round( $numeric_value, min( $precision, 10 ) );
			}
		}

		if ( $numeric_value < $safe_min ) {
			$numeric_value = $safe_min;
		} elseif ( $numeric_value > $safe_max ) {
			$numeric_value = $safe_max;
		}

		return $numeric_value;
	}

	/**
	 * Convert a slider field setting value into a number.
	 *
	 * @since 3.3.0
	 *
	 * @param mixed     $setting Slider setting value.
	 * @param float|int $default Fallback value.
	 *
	 * @return float|int
	 */
	private function get_slider_setting_number( $setting, $default ) {
		if ( rgblank( $setting ) ) {
			return $default;
		}

		$clean = $this->clean_range_input_number( $setting );

		return is_numeric( $clean ) ? (float) $clean : $default;
	}

	/**
	 * Clean a slider range input value to the browser-safe decimal-dot format.
	 *
	 * Slider browser interactions always use canonical range input values, regardless
	 * of the field's display number format.
	 *
	 * @since 3.3.0
	 *
	 * @param string|float|int $value Value to clean.
	 *
	 * @return float|string
	 */
	private function clean_range_input_number( $value ) {
		if ( rgblank( $value ) ) {
			return $value;
		}

		if ( $this->numberFormat == 'currency' ) {
			return GFCommon::to_number( $value );
		}

		if ( is_int( $value ) || is_float( $value ) ) {
			return GFCommon::clean_number( $value, 'decimal_dot' );
		}

		$value = trim( (string) $value );

		$has_comma = strpos( $value, ',' ) !== false;
		$has_dot   = strpos( $value, '.' ) !== false;

		if ( $has_comma && $has_dot ) {
			return $this->clean_number( $value );
		}

		if ( $has_comma ) {
			return GFCommon::clean_number( $value, 'decimal_comma' );
		}

		return GFCommon::clean_number( $value, 'decimal_dot' );
	}

	/**
	 * Sanitizes slider field settings before saving.
	 *
	 * @since 3.3.0
	 *
	 * @return void
	 */
	public function sanitize_settings() {
		parent::sanitize_settings();

		if ( ! in_array( $this->numberFormat, array( 'currency', 'decimal_comma', 'decimal_dot' ) ) ) {
			$this->numberFormat = GFCommon::is_currency_decimal_dot() ? 'decimal_dot' : 'decimal_comma';
		}

		$this->rangeMin = $this->clean_range_input_number( $this->rangeMin );
		$this->rangeMax = $this->clean_range_input_number( $this->rangeMax );
		$this->stepSize = $this->clean_range_input_number( $this->stepSize );

		if ( $this->numberFormat == 'decimal_comma' ) {
			$this->rangeMin = GFCommon::format_number( $this->rangeMin, 'decimal_comma' );
			$this->rangeMax = GFCommon::format_number( $this->rangeMax, 'decimal_comma' );
			$this->stepSize = GFCommon::format_number( $this->stepSize, 'decimal_comma' );
		}
	}

	/**
	 * Cleans a number based on the configured number format.
	 *
	 * @since 3.3.0
	 *
	 * @param string|float|int $value Value to clean.
	 *
	 * @return float|string
	 */
	public function clean_number( $value ) {

		if ( $this->numberFormat == 'currency' ) {
			return GFCommon::to_number( $value );
		} else {
			return GFCommon::clean_number( $value, $this->numberFormat );
		}
	}
}

GF_Fields::register( new GF_Field_Slider() );
