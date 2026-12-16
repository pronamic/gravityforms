<?php

namespace Gravity_Forms\Gravity_Forms\Settings\Fields;

use GFCommon;
use Gravity_Forms\Gravity_Forms\Settings\Fields;

defined( 'ABSPATH' ) || die();

// Load base class.
require_once 'class-generic-map.php';

class Field_Map extends Generic_Map {

	/**
	 * Field type.
	 *
	 * @since 2.5
	 *
	 * @var string
	 */
	public $type = 'field_map';

	/**
	 * Initialize Field Map field.
	 *
	 * @since 2.5
	 *
	 * @param array                                $props    Field properties.
	 * @param \Gravity_Forms\Gravity_Forms\Settings\Settings $settings Settings instance.
	 */
	public function __construct( $props, $settings ) {

		// Define key field header, disable custom keys.
		$this->key_field['title']        = esc_html__( 'Field', 'gravityforms' );
		$this->key_field['allow_custom'] = false;
		$this->key_field['display_all']  = true;

		// Define value field header, disable custom values.
		$this->value_field['title']        = esc_html__( 'Form Field', 'gravityforms' );
		$this->value_field['allow_custom'] = false;

		// Prepare key field choices.
		$this->key_field['choices'] = rgar( $props, 'field_map' ) ? array_values( $props['field_map'] ) : array();
		foreach ( $this->key_field['choices'] as $i => $choice ) {

			$field_types = isset( $choice['field_types'] ) ? $choice['field_types'] : rgar( $choice, 'field_type', false );

			// Set required, excluded field types.
			$this->key_field['choices'][ $i ]['required_types'] = $field_types ? $field_types : rgar( $choice, 'required_types', array() );
			$this->key_field['choices'][ $i ]['excluded_types'] = rgar( $choice, 'exclude_field_types', false ) ? $choice['exclude_field_types'] : rgar( $choice, 'excluded_types', array() );

			// Remove legacy properties.
			unset( $this->key_field['choices'][ $i ]['field_type'], $this->key_field['choices'][ $i ]['exclude_field_types'] );

		}

		// Remove field map property.
		unset( $props['field_map'] );

		parent::__construct( $props, $settings );

	}





	// # HELPER METHODS ------------------------------------------------------------------------------------------------

	/**
	 * Prepare field value for Field Map.
	 *
	 * @since 2.5
	 * @since 3.3.0 Choices with an unmet dependency are omitted. Live dependencies are kept so the row can be toggled in the browser.
	 *
	 * @return array
	 */
	public function get_value() {

		// Get existing value.
		$existing_value = parent::get_value();

		// If existing value is array, use it.
		if ( is_array( $existing_value ) ) {
			return $this->filter_mapping_by_dependency( $existing_value );
		}

		// Initialize return array.
		$value = array();

		// Loop through choices, get keys and values from main settings.
		foreach ( $this->key_field['choices'] as $choice ) {

			// Add choice to return array.
			$value[] = array(
				'key'          => $choice['name'],
				'custom_key'   => '',
				'value'        => $this->settings->get_value( sprintf( '%s_%s', $this->name, $choice['name'] ) ),
				'custom_value' => '',
			);

		}

		return $this->filter_mapping_by_dependency( $value );

	}

	/**
	 * Live dependencies for choices inside this field map.
	 *
	 * Each choice row is targeted individually. The target field matches the value input id
	 * rendered for that choice: {prefix}_{field}_{choice}.
	 *
	 * @since 3.3.0
	 *
	 * @return array
	 */
	public function get_choice_live_dependencies() {

		$dependencies = array();
		$choices      = rgar( $this->key_field, 'choices', array() );

		if ( ! is_array( $choices ) ) {
			return $dependencies;
		}

		$this->collect_choice_live_dependencies( $dependencies, $choices );

		return $dependencies;

	}

	/**
	 * Add live dependencies for field map choices, including nested choices.
	 *
	 * @since 3.3.0
	 *
	 * @param array $dependencies Collected dependencies, keyed by target field.
	 * @param array $choices      Key field choices.
	 */
	protected function collect_choice_live_dependencies( &$dependencies, $choices ) {

		foreach ( $choices as $choice ) {

			if ( ! is_array( $choice ) ) {
				continue;
			}

			if ( rgar( $choice, 'choices' ) ) {
				$this->collect_choice_live_dependencies( $dependencies, $choice['choices'] );
			}

			if ( ! is_array( rgar( $choice, 'dependency' ) ) || empty( $choice['dependency']['live'] ) ) {
				continue;
			}

			$choice_name = rgar( $choice, 'name', rgar( $choice, 'value' ) );
			if ( rgblank( $choice_name ) || rgblank( $this->name ) ) {
				continue;
			}

			$dependency = $this->prepare_choice_live_dependency( $choice['dependency'], $choice_name );
			if ( ! $dependency ) {
				continue;
			}

			$dependencies[ $dependency['target']['field'] ] = $dependency;

		}

	}

	/**
	 * Build the browser payload for one field map choice dependency.
	 *
	 * Accepts the live dependency shape and the legacy field/values shape with live set to true.
	 *
	 * @since 3.3.0
	 *
	 * @param array  $dependency  Choice dependency configuration.
	 * @param string $choice_name Choice name.
	 *
	 * @return array|null
	 */
	protected function prepare_choice_live_dependency( $dependency, $choice_name ) {

		if ( ! is_array( $dependency ) ) {
			return null;
		}

		$fields = rgar( $dependency, 'fields' );
		if ( ! is_array( $fields ) || empty( $fields ) ) {
			$legacy_field = rgar( $dependency, 'field' );
			if ( ! $legacy_field ) {
				return null;
			}

			$values = rgar( $dependency, 'values', array( '_notempty_' ) );
			if ( ! is_array( $values ) ) {
				$values = array( $values );
			}

			$fields = array(
				array(
					'field'  => $legacy_field,
					'values' => $values,
				),
			);
		}

		$prepared = array(
			'prefix'   => $this->settings->get_input_name_prefix(),
			'operator' => rgar( $dependency, 'operator' ) ? strtoupper( $dependency['operator'] ) : 'ALL',
			'target'   => array(
				'type'  => 'field_map',
				'field' => $this->name . '_' . $choice_name,
			),
			'fields'   => $fields,
		);

		if ( rgars( $dependency, 'callback/js' ) ) {
			$prepared['callback'] = $dependency['callback']['js'];
		}

		foreach ( $prepared['fields'] as $f => $_field ) {

			if ( ! is_array( $_field ) || ! rgar( $_field, 'field' ) ) {
				continue;
			}

			$dependency_field                        = $this->settings->get_field( $_field['field'] );
			$prepared['fields'][ $f ]['field_type']  = $dependency_field ? rgobj( $dependency_field, 'type' ) : '';
			$prepared['fields'][ $f ]['data_format'] = $dependency_field ? rgobj( $dependency_field, 'data_format' ) : '';

			if ( $dependency_field && rgar( $dependency_field, 'type' ) === 'checkbox' ) {

				// If no values were provided or only provided value is "1", set to first choice name.
				if ( ! rgar( $_field, 'values' ) || ( is_array( rgar( $_field, 'values' ) ) && $_field['values'][0] == 1 ) ) {
					$checkbox_choices                   = array_values( rgar( $dependency_field, 'choices', array() ) );
					$prepared['fields'][ $f ]['values'] = array( rgars( $checkbox_choices, '0/name' ) );
				}

			}

		}

		return $prepared;

	}

	/**
	 * Modify field value for legacy setting.
	 *
	 * @since 2.5
	 *
	 * @param array             $field_values
	 * @param array|bool|string $field_value
	 *
	 * @return array
	 */
	public function save_field( $field_values, $field_value ) {

		// If field has a save callback, use parent method.
		if ( is_callable( $this->save_callback ) ) {
			return parent::save_field( $field_values, $field_value );
		}

		// Decode field value.
		$field_value = GFCommon::maybe_decode_json( $field_value );

		// Loop through map, save to field values.
		foreach ( $field_value as $mapping ) {
			$field_name                  = sprintf( '%s_%s', $this->name, $mapping['key'] );
			$field_values[ $field_name ] = $mapping['value'];
		}

		// Remove main mapping.
		unset( $field_values[ $this->name ] );

		return $field_values;

	}

}

Fields::register( 'field_map', '\Gravity_Forms\Gravity_Forms\Settings\Fields\Field_Map' );
