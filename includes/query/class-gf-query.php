<?php

if ( ! class_exists( 'GF_Query_Call' ) ) {
	require_once( 'class-gf-query-call.php' );
}

if ( ! class_exists( 'GF_Query_Column' ) ) {
	require_once( 'class-gf-query-column.php' );
}

if ( ! class_exists( 'GF_Query_Condition' ) ) {
	require_once( 'class-gf-query-condition.php' );
}

if ( ! class_exists( 'GF_Query_Literal' ) ) {
	require_once( 'class-gf-query-literal.php' );
}

if ( ! class_exists( 'GF_Query_JSON_Literal' ) ) {
	require_once( 'class-gf-query-json-literal.php' );
}

if ( ! class_exists( 'GF_Query_Series' ) ) {
	require_once( 'class-gf-query-series.php' );
}

/**
 * The Gravity Forms Query Builder class.
 *
 * @internal
 *
 * @since 2.3
 */
class GF_Query {


	/**
	 * @var null|int Holds the total number of entries found after calling get()
	 */
	public $total_found = null;

	/**
	 * @var array An array of Form IDs
	 */
	private $from;

	/**
	 * @var array Join clauses.
	 */
	private $joins = array();

	/**
	 * @var array All the where clauses.
	 */
	private $where = array();

	/**
	 * @var array All the order clauses.
	 */
	private $order = array();

	/**
	 * @var int The limit of entries returned.
	 */
	private $limit = 0;

	/**
	 * @var int The offset of entries returned.
	 */
	private $offset = 0;

	/**
	 * @var array The table aliases.
	 */
	private $aliases = array();

	/**
	 * @var string The queries executed against the database and their times.
	 */
	private $queries = array();

	/**
	 * @var float An internal timer. Used for instrumentation purposes.
	 */
	private $timer = 0.0;

	/**
	 * @const null Nothing.
	 */
	const NOOP = null;

	/**
	 * @const string (ORDER BY) ASC operator.
	 */
	const ASC = 'ASC';

	/**
	 * @const string (ORDER BY) DESC operator.
	 */
	const DESC = 'DESC';

	/**
	 * @const string SIGNED type.
	 */
	const TYPE_SIGNED = 'SIGNED';

	/**
	 * @const string UNSIGNED type.
	 */
	const TYPE_UNSIGNED = 'UNSIGNED';

	/**
	 * @const string DECIMAL type.
	 */
	const TYPE_DECIMAL = 'DECIMAL';

	/**
	 * GF_Query constructor.
	 *
	 * @param null|int|array $form_ids
	 * @param null|array     $search_criteria
	 * @param null|array     $sorting
	 * @param null|array     $paging
	 */
	public function __construct( $form_ids = null, $search_criteria = null, $sorting = null, $paging = null ) {
		if ( ! is_null( $search_criteria ) || ! is_null( $form_ids ) || ! empty( $sorting ) || ! empty( $paging ) ) {
			$this->parse( $form_ids, $search_criteria, $sorting, $paging );
		}
	}

	/**
	 * Parses the Search Criteria args.
	 *
	 * @param int|array $form_id
	 * @param array     $search_criteria
	 * @param null      $sorting
	 * @param null      $paging
	 */
	public function parse( $form_id, $search_criteria = array(), $sorting = null, $paging = null ) {

		$page_size = isset( $paging['page_size'] ) ? $paging['page_size'] : 20;
		$offset = isset( $paging['offset'] ) ? $paging['offset'] : 0;

		$sort_field = ! empty( $sorting['key'] ) ? $sorting['key'] : 'id';
		$sort_dir = isset( $sorting['direction'] ) ? strtoupper( $sorting['direction'] ) : 'DESC';

		switch ( $sort_dir ) {
			case 'DESC':
				$sort_dir_query = self::DESC;
				break;
			case 'RAND':
				$sort_dir_query = 'RAND';
				break;
			case 'ASC':
			default:
				$sort_dir_query = self::ASC;
				break;
		}

		$from = ! is_array( $form_id ) ? array( $form_id ) : $form_id;

		$from = array_map( 'absint', $from );

		$form_id = is_array( $form_id ) ? reset( $form_id ) : $form_id;

		$form_id = absint( $form_id );

		$order = new GF_Query_Column( $sort_field, $form_id );

		$force_order_numeric = false;
		if ( ! $order->is_entry_column() ) {
			if ( isset( $sorting['is_numeric'] ) ) {
				$force_order_numeric = $sorting['is_numeric'];
			} else {
				$field = GFAPI::get_field( $form_id, $sort_field );

				if ( $field instanceof GF_Field ) {
					$numeric_fields = array( 'number', 'total', 'calculation', 'price', 'quantity', 'shipping', 'singleshipping', 'product', 'singleproduct' );
					$force_order_numeric = in_array( $field->get_input_type(), $numeric_fields );
				} else {
					$entry_meta          = GFFormsModel::get_entry_meta( $form_id );
					$force_order_numeric = rgars( $entry_meta, $sort_field . '/is_numeric' );
				}
			}
		}

		if ( $force_order_numeric ) {
			$order = GF_Query_Call::CAST( $order, GF_Query::TYPE_DECIMAL );
		}

		$this->from( $from );

		if ( $sort_dir_query == 'RAND' ) {
			$this->order( GF_Query_Call::RAND() );
		} else {
			$this->order( $order, $sort_dir_query );
		}

		$this->limit( $page_size )
		     ->offset( $offset );

		$properties_condition = null;
		$filters_condition = null;
		$filters = array();

		if ( isset( $search_criteria['status'] ) ) {

			if ( is_array( $search_criteria['status'] ) ) {
				$statuses = array();
				foreach ( $search_criteria['status'] as $status ) {
					$statuses[] = new GF_Query_Literal( $status );
				}
				$condition_value    = new GF_Query_Series( $statuses );
				$condition_operator = GF_Query_Condition::IN;
			} else {
				$condition_value    = new GF_Query_Literal( $search_criteria['status'] );
				$condition_operator = GF_Query_Condition::EQ;
			}

			$property_conditions[] = new GF_Query_Condition(
				new GF_Query_Column( 'status' ),
				$condition_operator,
				$condition_value
			);
		}

		$start_date = rgar( $search_criteria, 'start_date' );
		$end_date = rgar( $search_criteria, 'end_date' );

		$column = count( $from ) > 1 ? new GF_Query_Column( 'date_created' ) : new GF_Query_Column( 'date_created', $form_id );

		if ( ! empty( $start_date ) ) {

			try {
				$start_date         = new DateTime( $search_criteria['start_date'] );
				$start_datetime_str = $start_date->format( 'Y-m-d H:i:s' );
				$start_date_str     = $start_date->format( 'Y-m-d' );
				if ( $start_datetime_str == $start_date_str . ' 00:00:00' ) {
					$start_date_str = $start_date_str . ' 00:00:00';
				} else {
					$start_date_str = $start_date->format( 'Y-m-d H:i:s' );
				}

				$start_date_str_utc = get_gmt_from_date( $start_date_str );

				$property_conditions[] = new GF_Query_Condition(
					$column,
					GF_Query_Condition::GTE,
					new GF_Query_Literal( $start_date_str_utc )
				);
			} catch ( Exception $e ) {
				GFAPI::log_error( __METHOD__ . '(): Invalid start_date; ' . $e->getMessage() );
			}

		}

		if ( ! empty( $end_date ) ) {

			try {
				$end_date         = new DateTime( $search_criteria['end_date'] );
				$end_datetime_str = $end_date->format( 'Y-m-d H:i:s' );
				$end_date_str     = $end_date->format( 'Y-m-d' );

				// extend end date till the end of the day unless a time was specified. 00:00:00 is ignored.
				if ( $end_datetime_str == $end_date_str . ' 00:00:00' ) {
					$end_date_str = $end_date->format( 'Y-m-d' ) . ' 23:59:59';
				} else {
					$end_date_str = $end_date->format( 'Y-m-d H:i:s' );
				}

				$end_date_str_utc = get_gmt_from_date( $end_date_str );

				if ( ! empty( $end_date ) ) {
					$property_conditions[] = new GF_Query_Condition(
						$column,
						GF_Query_Condition::LTE,
						new GF_Query_Literal( $end_date_str_utc )
					);
				}
			} catch ( Exception $e ) {
				GFAPI::log_error( __METHOD__ . '(): Invalid end_date; ' . $e->getMessage() );
			}

		}

		if ( ! empty( $property_conditions ) ) {
			if ( count( $property_conditions ) > 1 ) {
				$properties_condition = call_user_func_array( array( 'GF_Query_Condition', '_and' ), $property_conditions );
			} else {
				$properties_condition = $property_conditions[0];
			}
		}

		if ( ! empty( $search_criteria['field_filters'] ) ) {
			$field_filters = $search_criteria['field_filters'];
			$search_mode = isset( $field_filters['mode'] ) ? strtolower( $field_filters['mode'] ) : 'all';
			unset( $field_filters['mode'] );

			foreach ( $field_filters as $filter ) {
				$key = rgar( $filter, 'key' );

				if ( empty( $key ) ) {
					$global_condition = $this->get_global_condition( $filter, $form_id );
					$filters[] = $global_condition;
					continue;
				}

				$value = rgar( $filter, 'value' );

				$operator = isset( $filter['operator'] ) ? $filter['operator'] : GF_Query_Condition::EQ;
				$operator = strtoupper( $operator );

				switch ( $operator ) {
					case 'CONTAINS':
						$operator = GF_Query_Condition::LIKE;
						$value    = '%' . $value . '%';
						break;
					case 'IS NOT':
					case 'ISNOT':
					case '<>':
						$operator = GF_Query_Condition::NEQ;
						break;
					case 'IS':
					case '=':
						$operator = GF_Query_Condition::EQ;
						break;
					case 'LIKE':
						$operator = GF_Query_Condition::LIKE;
						break;
					case 'NOT IN':
					case 'NOTIN':
						$operator = GF_Query_Condition::NIN;
						break;
					case 'IN':
						$operator = GF_Query_Condition::IN;
				}

				$form = GFFormsModel::get_form_meta( $form_id );
				$field = GFFormsModel::get_field( $form, $key );
				$is_numeric_filter = ( $field && $field->get_input_type() == 'number' ) || rgar( $filter, 'is_numeric' );
				if ( $operator != GF_Query_Condition::LIKE && $is_numeric_filter ) {
					if ( ! is_numeric( $value ) ) {
						$value = floatval( $value );
					}
					$filters[] = new GF_Query_Condition(
						GF_Query_Call::CAST( new GF_Query_Column( $key, $form_id ), self::TYPE_DECIMAL ),
						$operator,
						new GF_Query_Literal( $value )
					);
					continue;
				}

				if ( is_array( $value ) ) {
					foreach ( $value as &$v ) {
						$v = $field && $field->storageType == 'json' ? new GF_Query_JSON_Literal( (string) $v ) : new GF_Query_Literal( $v );
					}
					$value = new GF_Query_Series( $value );

					$filters[] = new GF_Query_Condition(
						new GF_Query_Column( $key, $form_id ),
						$operator,
						$value
					);

					continue;
				}

				if ( $key == 'date_created' && $operator == GF_Query_Condition::EQ ) {
					if ( ! empty( $value ) ) {
						try {
							$search_date           = new DateTime( $value );
							$search_date_str       = $search_date->format( 'Y-m-d' );
							$date_created_start    = $search_date_str . ' 00:00:00';
							$date_create_start_utc = get_gmt_from_date( $date_created_start );
							$date_created_end      = $search_date_str . ' 23:59:59';
							$date_created_end_utc  = get_gmt_from_date( $date_created_end );

							$column = count( $from ) > 1 ? new GF_Query_Column( $key ) : new GF_Query_Column( $key, $form_id );

							$filters[] = new GF_Query_Condition(
								$column,
								GF_Query_Condition::BETWEEN,
								new GF_Query_Series( array(
									new GF_Query_Literal( $date_create_start_utc ),
									new GF_Query_Literal( $date_created_end_utc ),
								) )
							);
						} catch ( Exception $e ) {
							GFAPI::log_error( __METHOD__ . '(): Invalid date_created; ' . $e->getMessage() );
						}
					}

					continue;
				}

				$literal = $field && $field->storageType == 'json' ? new GF_Query_JSON_Literal( (string) $value ) : new GF_Query_Literal( (string) $value );

				// KSES-processed choice values may be stored with encoded ampersands. Match both
				// forms so searches find entries saved before and after that encoding.
				if (
					$field && in_array( $field->get_input_type(), array( 'radio', 'checkbox' ), true ) && is_string( $value ) && strpos( $value, '&' ) !== false &&
					in_array( $operator, array( GF_Query_Condition::EQ, GF_Query_Condition::NEQ, GF_Query_Condition::LIKE ), true )
				) {
					$search_values = $this->get_entity_compatible_search_values( $value );
					if ( count( $search_values ) > 1 ) {
						$column = new GF_Query_Column( $key, $form_id );
						if ( $operator == GF_Query_Condition::LIKE ) {
							$search_conditions = array();
							foreach ( $search_values as $search_value ) {
								$search_conditions[] = new GF_Query_Condition(
									$column,
									$operator,
									new GF_Query_Literal( $search_value )
								);
							}
							$filters[] = call_user_func_array( array( 'GF_Query_Condition', '_or' ), $search_conditions );
						} else {
							$operator = $operator == GF_Query_Condition::EQ ? GF_Query_Condition::IN : GF_Query_Condition::NIN;
							$value    = new GF_Query_Series( array_map( function ( $search_value ) {
								return new GF_Query_Literal( $search_value );
							}, $search_values ) );
							$filters[] = new GF_Query_Condition( $column, $operator, $value );
						}
						continue;
					}
				}

				$column = count( $from ) > 1 ? new GF_Query_Column( $key ) : new GF_Query_Column( $key, $form_id );
				$filters[] = new GF_Query_Condition(
					$column,
					$operator,
					$literal
				);

			}

			$condition_mode = strtolower( $search_mode ) == 'any' ? '_or' : '_and';
			if ( count( $filters ) > 1 ) {
				$filters_condition = call_user_func_array( array( 'GF_Query_Condition', $condition_mode ), $filters );
			} elseif ( $filters ) {
				$filters_condition = $filters[0];
			}
		}

		if ( ! empty( $properties_condition ) && ! empty( $filters_condition ) ) {
			$where = call_user_func_array( array( 'GF_Query_Condition', '_and' ), array( $properties_condition, $filters_condition ) );
		} else {
			$where = ! empty( $properties_condition ) ? $properties_condition : $filters_condition;
		}

		if ( ! empty( $where ) ) {
			$this->where( $where );
		}

	}

	/**
	 * @param array     $filter
	 * @param int|array $form_ids
	 *
	 * @return GF_Query_Condition|mixed
	 */
	private function get_global_condition( $filter, $form_ids ) {

		// include choice text
		$forms = array();
		if ( $form_ids == 0 ) {
			$forms = GFAPI::get_forms();
		} elseif ( is_array( $form_ids ) ) {
			foreach ( $form_ids as $id ) {
				$forms[] = GFAPI::get_form( $id );
			}
		} else {
			$forms[] = GFAPI::get_form( $form_ids );
		}

		$original_operator = strtoupper( rgar( $filter, 'operator' ) );

		switch ( $original_operator ) {
			case 'CONTAINS':
				$operator = GF_Query_Condition::LIKE;
				break;
			case 'IS NOT':
			case 'ISNOT':
			case '<>':
				$operator = GF_Query_Condition::NEQ;
				break;
			case 'IS':
			case '=':
				$operator = GF_Query_Condition::EQ;
				break;
			case 'LIKE':
				$operator = GF_Query_Condition::LIKE;
				break;
			case 'NOT IN':
			case 'NOTIN':
				$operator = GF_Query_Condition::NIN;
				break;
			case 'IN':
				$operator = GF_Query_Condition::IN;
				break;
			default:
				$operator = empty( $original_operator ) ? GF_Query_Condition::EQ : $original_operator;
		}

		$val           = $filter['value'];
		$search_values = is_string( $val ) ? $this->get_entity_compatible_search_values( $val ) : array( $val );

		$choice_filters = array();

		foreach ( $forms as $form ) {
			if ( isset( $form['fields'] ) ) {
				foreach ( $form['fields'] as $field ) {
					/* @var GF_Field $field */
					if ( is_array( $field->choices ) ) {
						foreach ( $field->choices as $choice ) {
							$choice_text  = wp_specialchars_decode( $choice['text'], ENT_QUOTES );
							$search_value = is_string( $val ) ? wp_specialchars_decode( $val, ENT_QUOTES ) : $val;
							if ( ( $operator == '=' && strtolower( $choice_text ) == strtolower( $search_value ) ) || ( $operator == 'LIKE' && ! empty( $search_value ) && strpos( strtolower( $choice_text ), strtolower( $search_value ) ) !== false ) ) {
								if ( $field->gsurveyLikertEnableMultipleRows ) {
									$choice_value           = $choice['value'];
									$choice_search_operator = 'like';
									$choice_value = '%' . $choice_value;
								} else {
									$choice_value           = $choice['value'];
									$choice_search_operator = '=';
								}
								$choice_value_variants = $choice_search_operator == '=' && is_string( $choice_value ) ? $this->get_entity_compatible_search_values( $choice_value ) : array( $choice_value );
								if ( $choice_search_operator == '=' && $field->get_input_type() == 'checkbox' ) {
									$choice_filters[] = new GF_Query_Condition(
										new GF_Query_Column( $field->id, $form['id'] ),
										GF_Query_Condition::IN,
										new GF_Query_Series( array_map( function ( $choice_value_variant ) {
											return new GF_Query_Literal( $choice_value_variant );
										}, $choice_value_variants ) )
									);
									continue;
								}
								$choice_value_conditions = array();
								foreach ( $choice_value_variants as $choice_value_variant ) {
									$choice_value_conditions[] = new GF_Query_Condition(
										new GF_Query_Column( $field->id, $form['id'] ),
										$choice_search_operator,
										new GF_Query_Literal( $choice_value_variant )
									);
								}
								$choice_filters[] = count( $choice_value_conditions ) > 1
									? call_user_func_array( array( 'GF_Query_Condition', '_or' ), $choice_value_conditions )
									: $choice_value_conditions[0];
							}
						}
					}
				}
			}
		}

		if ( is_array( $val ) ) {
			foreach ( $val as &$v ) {
				$v = new GF_Query_Literal( $v );
			}
			$val = new GF_Query_Series( $val );

			$choice_filters[] = new GF_Query_Condition(
				new GF_Query_Column( GF_Query_Column::META, 0 ),
				$operator,
				$val
			);
		} else {
			if ( in_array( $operator, array( GF_Query_Condition::EQ, GF_Query_Condition::LIKE ), true ) && is_string( $val ) ) {
				if ( $original_operator == 'CONTAINS' ) {
					$search_values = array_map( function ( $search_value ) {
						return '%' . $search_value . '%';
					}, $search_values );
				}
				foreach ( $search_values as $search_value ) {
					$choice_filters[] = new GF_Query_Condition(
						new GF_Query_Column( GF_Query_Column::META, $form_ids ),
						$operator,
						new GF_Query_Literal( $search_value )
					);
				}
			} else {
				if ( $original_operator == 'CONTAINS' ) {
					$val = '%' . $val . '%';
				}
				$choice_filters[] = new GF_Query_Condition(
					new GF_Query_Column( GF_Query_Column::META, $form_ids ),
					$operator,
					new GF_Query_Literal( $val )
				);
			}
		}

		if ( count( $choice_filters ) > 1 ) {

			$combine_operator = in_array( $operator, array( GF_Query_Condition::NEQ, GF_Query_Condition::NIN ) ) ? '_and' : '_or';

			$condition = call_user_func_array( array( 'GF_Query_Condition', $combine_operator ), $choice_filters );
		} else {
			$condition = $choice_filters[0];
		}

		return $condition;
	}

	/**
	 * Return the submitted value and its plain-text and KSES-encoded ampersand forms.
	 *
	 * @since 3.2.0
	 *
	 * @param mixed $value The search value.
	 *
	 * @return array
	 */
	private function get_entity_compatible_search_values( $value ) {
		if ( ! is_string( $value ) || strpos( $value, '&' ) === false ) {
			return array( $value );
		}

		$decoded_value = wp_specialchars_decode( $value, ENT_QUOTES );

		return array_values( array_unique( array( $value, $decoded_value, str_replace( '&', '&amp;', $decoded_value ) ) ) );
	}

	/**
	 * Query a source.
	 *
	 * Sets the FROM clause.
	 *
	 * @param int|array The Form ID or array of IDs.
	 *
	 * @return GF_Query Chainable $this.
	 */
	public function from( $source ) {

		if ( ! is_array( $source ) ) {
			$source = array( $source );
		}

		$this->from = $source;

		/**
		 * Reserve the alias.
		 */
		$this->_alias( null, reset( $source ) );

		return $this;
	}

	/**
	 * Join on column tables. The serious stuff.
	 *
	 * LEFT JOIN $on_column.table alias ON alias.$on_column = $to_column
	 *
	 * @param GF_Query_Column $on_column The column to join on.
	 * @param GF_Query_Column $to_column The column to join the above to.
	 *
	 * @return GF_Query Chainable $this.
	 */
	public function join( $on_column, $to_column) {
		if ( $on_column instanceof GF_Query_Column && $to_column instanceof GF_Query_Column ) {
			$this->joins[] = array( $on_column, $to_column );
		}
		return $this;
	}

	/**
	 * Where something is something :)
	 *
	 * @param GF_Query_Condition $condition A condition.
	 *
	 * @return GF_Query Chainable $this.
	 */
	public function where( $condition ) {
		if ( $condition instanceof GF_Query_Condition ) {
			$this->where = $condition;
		}
		return $this;
	}

	/**
	 * Sets the order.
	 *
	 * @param GF_Query_Column|GF_Query_Call $column The field, function to order by.
	 * @param string $order The order (one of self::ASC, self::DESC or empty). Default for GF_Query_Column: self::ASC Default for GF_Query_Call: empty
	 *
	 * @return GF_Query Chainable $this.
	 */
	public function order( $column, $order = null ) {

		/**
		 * This is a function.
		 */
		if ( $column instanceof GF_Query_Call ) {

			if ( ! in_array( $order, array( self::ASC, self::DESC ) ) ) {
				$order = '';
			}

			$this->order[ spl_object_hash( $column ) . '()' ] = array( $column, $order );
		} elseif ( $column instanceof GF_Query_Column ) {

			if ( ! in_array( $order, array( self::ASC, self::DESC ) ) ) {
				$order = self::ASC;
			}

			$source_id = $column->source;
			$field_id = $column->field_id ? $column->field_id : '-';
			$this->order[ "{$source_id}_{$field_id}" ] = array( $column, $order );
		}

		return $this;
	}

	/**
	 * Sets the limit.
	 *
	 * @param int $limit The limit to set.
	 *
	 * @return GF_Query Chainable $this.
	 */
	public function limit( $limit ) {
		if ( is_numeric( $limit ) ) {
			$this->limit = $limit;
		}
		return $this;
	}

	/**
	 * Sets the offset.
	 *
	 * Use self::page() as a more convenient wrapper.
	 *
	 * @return GF_Query Chainable $this.
	 */
	public function offset( $offset ) {
		if ( is_numeric( $offset ) ) {
			$this->offset = $offset;
		}
		return $this;
	}

	/**
	 * Sets the offset from page.
	 *
	 * Calculated from self::$limit. If not set, offset will be 0.
	 *
	 * @return GF_Query Chainable $this.
	 */
	public function page( $page ) {
		if ( is_numeric( $page ) ) {
			$this->offset = max( 0, $page - 1 ) * $this->limit;
		}
		return $this;
	}

	/**
	 * Retrieve the results.
	 *
	 * @return array The resulting entries.
	 */
	public function get() {
		global $wpdb;

		$entries = array();

		$results = $this->query( true );

		return $this->get_entries( $results );
	}

	/**
	 * Retrieve the IDs for the results.
	 *
	 * @return array The resulting entry IDs.
	 */
	public function get_ids() {
		global $wpdb;

		$results = $this->query( true );

		$ids = array();

		foreach( $results as $result ) {
			$ids[] = $result[0];
		}

		return $ids;
	}

	/**
	 * Build the query and return the raw rows.
	 *
	 * @since 3.0.0 Added the $calculate_total_found parameter.
	 * 
	 * @param boolean $calculate_total_found Determines if the total_found property of the query object should be calculated by running an additional count() query. Defaults to false.
	 * 
	 * @return array The rows.
	 */
	private function query( $calculate_total_found = false ) {
		if ( count( $this->queries ) ) {
			GFCommon::log_debug( 'Reusing GF_Query is undefined behavior. Create a new instance instead.' );
		}

		if ( ! is_array( $this->from ) || ! count( $this->from ) ) {
			return array();
		}

		global $wpdb;

		/**
		 * FROM.
		 *
		 * We always select from the entry table first.
		 *  It is our main source.
		 */
		$from = sprintf( 'FROM `%s` AS `%s`', GFFormsModel::get_entry_table_name(), $this->_alias( null, reset( $this->from ) ) );

		/**
		 * ORDER.
		 */
		$order = '';
		if ( ! empty( $this->order ) && $orders = $this->_order_generate( $this->order ) ) {
			$order = 'ORDER BY ' . implode( ', ', $orders );
		}

		/**
		 * JOIN.
		 */
		$joins = $this->render_joins(
			$this->prepare_joins(
				$this->build_explicit_joins( $this->joins ),
				$this->build_where_joins( $this->where ),
				$this->build_order_joins( $this->where, $this->order )
			)
		);
		$join = count( $joins ) ? 'LEFT JOIN ' . implode( ' LEFT JOIN ', $joins ) : '';

		/**
		 * SELECT.
		 */
		$select = sprintf( 'SELECT DISTINCT %s', implode( ', ', $this->_select_infer( $this->joins ) ) );

		$form_ids = array();
		foreach ( $this->from as $f ) {
			$f = new GF_Query_Literal( $f );
			if ( $f->value ) {
				$form_ids[] = $f;
			}
		}

		if ( $form_ids ) {
			$this->where( GF_Query_Condition::_and(
			/**
			 * Prepend the selected form IDs.
			 */
				new GF_Query_Condition(
					new GF_Query_Column( 'form_id' ),
					GF_Query_Condition::IN,
					new GF_Query_Series( $form_ids )
				),

				$this->where
			) );
		}

		/**
		 * WHERE.
		 */
		if ( $where = $this->_where_unwrap( $this->where ) ) {
			$where = "WHERE $where";
		}

		/**
		 * LIMIT and OFFSET.
		 */
		$limit = $offset = '';
		if ( $this->limit ) {
			$limit = sprintf( 'LIMIT %d', $this->limit );
			if ( $this->offset ) {
				$offset = sprintf( 'OFFSET %d', $this->offset );
			}
		}

		$paginate = implode( ' ', array_filter( array( $limit, $offset ), 'strlen' ) );

		/**
		 * Filter the SQL query fragments to allow low-level advanced analysis and modification before the query is run.
		 *
		 * @since 2.4.3
		 *
		 * @param array $sql An array with all the SQL fragments: select, from, join, where, order, paginate.
		 */
		$sql = apply_filters( 'gform_gf_query_sql', compact( 'select', 'from', 'join', 'where', 'order', 'paginate' ) );
		$sql_main = implode( ' ', array_filter( $sql, 'strlen' ) );

		//echo $sql_main;
		GFCommon::log_debug( __METHOD__ . '(): sql => ' . $sql_main );

		$this->timer_start();
		$results = $wpdb->get_results( $sql_main, ARRAY_N ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$this->queries []= array( $this->timer_stop(), $sql_main );

		if ( is_null( $results ) ) {
			return array();
		}

		if ( $calculate_total_found ) {
			
			// Updating select to count all rows
			$sql['select'] = sprintf( 'SELECT COUNT( DISTINCT %s )', implode( ', ', $this->_select_infer( $this->joins, false ) ) );
			
			// Removing pagination and order by clauses from count query
			$sql['paginate'] = ''; 
			$sql['order']    = '';
			
			// Generating sql string
			$sql_count = implode( ' ', array_filter( $sql, 'strlen' ) );

			$this->total_found = (int) $wpdb->get_var( $sql_count ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		}

		return $results;
	}

	/**
	 * Generate the ORDER BY clause fragments.
	 *
	 * @param array $orders Usually self::$order, the orders.
	 *
	 * @internal
	 *
	 * @return array The ORDER BY clause fragments.
	 */
	public function _order_generate( $orders ) {
		$order_clauses = array();

		foreach ( $orders as $o ) {
			list( $column, $order ) = $o;

			if ( ! in_array( $order, array( self::ASC, self::DESC, '' ) ) ) {
				continue;
			}

			if ( $column instanceof GF_Query_Call ) {
				$order_clauses []= sprintf( '%s %s', $column->sql( $this ), $order );

			} else if ( $column instanceof GF_Query_Column ) {
				if ( $column->is_entry_column() ) {
					$order_clauses []= sprintf( '`%s`.`%s` %s', $this->_alias( null, $column->source ), $column->field_id, $order );

					/**
					 * An entry meta field.
					 */
				} else {
					$alias = $this->_alias( $column->field_id, $column->source, 'o' );
					$order_clauses []= sprintf( '`%s`.`meta_value` %s', $alias, $order );
				}
			}
		}

		$order_clauses = array_map( 'trim', $order_clauses );

		return $order_clauses;
	}

	/**
	 * Recursive function to find joins.
	 *
	 * @param $condition
	 * @param $already_joined
	 */
	private function find_joins( $condition, &$already_joined ) {
		if ( ! $condition instanceof GF_Query_Condition ) {
			return;
		}

		/**
		 * This is an OR or AND clause. Needs unwrapping.
		 */
		if ( in_array( $condition->operator, array( GF_Query_Condition::_AND, GF_Query_Condition::_OR ) ) ) {
			foreach ( $condition->expressions as $expression ) {
				$this->find_joins( $expression, $already_joined );
			}
			return;
		}

		foreach ( $condition->columns as $column ) {
			/** @var GF_Query_Column $column */
			if ( $column->is_entry_column() || ! $column->field_id || ! $column->source )
				continue;

			$source = $column->source;

			$source_id = is_array( $source ) ? reset( $source ) : $source;
			$field_id = $column->field_id;

			/** Reserve the alias. */
			$this->_alias( $column->field_id, $column->source, 'm' );

			$already_joined []= "{$source_id}_{$field_id}";
		}
	}

	/**
	 * Generate the needed SELECT columns from join arrays.
	 *
	 * @param array $joins The joins (from self::$joins)
	 *
	 * @internal
	 *
	 * @return string[] The individual SELECT columns.
	 */
	public function _select_infer( $joins, $add_alias = true ) {

		$selects[] = sprintf( '`%s`.`id`', $this->_alias( null, reset( $this->from ) ) );

		foreach ( $joins as $join ) {
			list( $on, $column ) = $join;
			if ( ! $on instanceof GF_Query_Column || ! $column instanceof GF_Query_Column ) {
				continue;
			}

			if ( ! $on->field_id || ! $on->source || ! $column->field_id || ! $column->source ) {
				continue;
			}

			$alias = $this->_alias( $on->is_entry_column() ? null : $on->field_id, $on->source );
			$select = sprintf( '`%s`.`%s`', $alias, $on->is_entry_column() ? 'id' : 'entry_id' );

			$selects[] = $add_alias ? sprintf( "{$select} AS `%s_id`", $alias ) : $select;
		}

		return $selects;
	}

	/**
	 * Generate the needed JOIN statements from join arrays.
	 *
	 * @param array $joins The joins (from self::$joins)
	 *
	 * @internal
	 *
	 * @return string[] The individual JOIN statements.
	 */
	public function _join_generate( $joins ) {
		return $this->render_joins( $this->build_explicit_joins( $joins ) );
	}

	/**
	 * Builds explicit joins without flattening their predicates into SQL.
	 *
	 * @since 3.3.0
	 *
	 * @param array $joins Pairs of columns passed to join().
	 *
	 * @return array Structured joins.
	 */
	private function build_explicit_joins( $joins ) {
		global $wpdb;

		$_joins = array();
		$explicit_aliases = array();

		foreach ( $joins as $join ) {
			list( $on, $column ) = $join;
			if ( ! $on instanceof GF_Query_Column || ! $column instanceof GF_Query_Column ) {
				continue;
			}

			if ( ! $on->field_id || ! $on->source || ! $column->field_id || ! $column->source ) {
				continue;
			}

			$conditions = array();

			/**
			 * Join on the entry table when dealing with an entry column.
			 */
			if ( $on->is_entry_column() ) {
				$table_on = GFFormsModel::get_entry_table_name();
				$alias_on = $this->_alias( null, $on->source, 't' );
				$column_on = $on->field_id;

				/**
				 * Join on the meta table when dealing with a meta field.
				 */
			} else {
				$table_on = GFFormsModel::get_entry_meta_table_name();
				$alias_on = $this->_alias( $on->field_id, $on->source, 'm' );
				$column_on = 'meta_value';

				/**
				 * Make sure a WHERE clause exists on meta fields.
				 */
				$conditions[] = $this->join_predicate(
					$wpdb->prepare( sprintf( '`%s`.`meta_key` = %%s', $alias_on ), $on->field_id ), // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber
					array( $alias_on ),
					true
				);
			}

			$conditions[] = $this->join_predicate( sprintf( '`%s`.`form_id` = %d', $alias_on, $on->source ), array( $alias_on ) );

			/**
			 * Join to on an entry table.
			 */
			if ( $column->is_entry_column() ) {
				$equals_table = $this->_alias( null, $column->source );
				$equals_column = $column->field_id;


				/**
				 * Join to a meta table.
				 */
			} else {
				$equals_table = $this->_alias( $column->field_id, $column->source, 'm' );
				$equals_column = 'meta_value';

				/**
				 * Make sure a WHERE clause exists on meta fields.
				 */
				$meta_condition = new GF_Query_Condition(
					new GF_Query_Column( 'meta_key', $column->source, $equals_table ),
					GF_Query_Condition::EQ,
					new GF_Query_Literal( $column->field_id )
				);

				$this->where(
					GF_Query_Condition::_and( $this->where, $meta_condition )
				);

				/**
				 * Make sure the initial join exists.
				 */
				$inferred = $this->build_where_joins( $meta_condition );
				foreach ( $inferred as &$inferred_join ) {
					$inferred_join['inferred'] = true;
				}
				unset( $inferred_join );
				$_joins = array_merge( $inferred, $_joins );
			}

			array_unshift(
				$conditions,
				$this->join_predicate(
					sprintf( '`%s`.`%s` = `%s`.`%s`', $alias_on, $column_on, $equals_table, $equals_column ),
					array( $alias_on, $equals_table )
				)
			);

			$_joins[]           = array(
				'table'      => $table_on,
				'alias'      => $alias_on,
				'source'     => $on->source,
				'conditions' => $conditions,
			);
			$explicit_aliases[] = $alias_on;
		}

		// A metadata alias joined explicitly must not also require the provisional
		// entry-table relationship inferred when it appeared on another join's RHS.
		return array_values(
			array_filter(
				$_joins,
				function ( $join ) use ( $explicit_aliases ) {
					return empty( $join['inferred'] ) || ! in_array( $join['alias'], $explicit_aliases, true );
				}
			)
		);
	}

	/**
	 * Generate the needed JOIN statements for a condition.
	 *
	 * @param array $condition A condition (from self::$where)
	 *
	 * @internal
	 *
	 * @return string[] The individual JOIN statements.
	 */
	public function _join_infer( $condition ) {
		return array_values( array_unique( $this->render_joins( $this->build_where_joins( $condition ) ) ) );
	}

	/**
	 * Builds inferred joins from the condition tree.
	 *
	 * @since 3.3.0
	 *
	 * @param GF_Query_Condition|array $condition The WHERE condition.
	 *
	 * @return array Structured joins.
	 */
	private function build_where_joins( $condition ) {
		$joins = array();

		if ( ! $condition instanceof GF_Query_Condition ) {
			return $joins;
		}

		/**
		 * This is an OR or AND clause. Needs unwrapping.
		 */
		if ( in_array( $condition->operator, array( GF_Query_Condition::_AND, GF_Query_Condition::_OR ) ) ) {

			foreach ( $condition->expressions as $expression ) {
				$joins = array_merge( $joins, $this->build_where_joins( $expression ) );
			}
			return $joins;
		}

		/**
		 * Regular WHERE clause JOIN inference.
		 */
		foreach ( $condition->columns as $column ) {
			if ( ! $column->field_id )
				continue;

			if ( $column->is_entry_column() ) {
				/**
				 * On meta joins, the joined entry table is missing. It has to be added.
				 */
				$source = $column->source;
				if ( is_array( $source ) ) {
					$source = reset( $source );
				}
				if ( ! $column->alias && $this->_alias( null, $source ) !== 't1' ) {
					$joins[] = array(
						'table'      => GFFormsModel::get_entry_table_name(),
						'alias'      => (string) $source,
						'source'     => $source,
						'conditions' => array(),
					);
				}
				continue;
			}

			$alias = $column->alias ? $column->alias : $this->_alias( $column->field_id, $column->source, 'm' );
			$conditions = array(
				$this->join_predicate(
					sprintf( '`%s`.`entry_id` = `%s`.`id`', $alias, $this->_alias( null, $column->source ) ),
					array( $alias, $this->_alias( null, $column->source ) )
				),
			);

			if ( ! $column->is_meta_column() && $column->field_id != GF_Query_Column::META ) {
				if ( $column->field_id == intval( $column->field_id ) && ( $field = GFFormsModel::get_field( GFAPI::get_form( $column->source ? $column->source : reset( $this->from ) ), $column->field_id ) ) && $field->get_entry_inputs() ) {
					/**
					 * Multi-input across all inputs.
					 */
					$literal = new GF_Query_Literal( sprintf( '%d.%%', $column->field_id ) );
					$operator = 'LIKE';
				} else {
					$literal = new GF_Query_Literal( $column->field_id );
					$operator = '=';
				}
				$conditions[] = $this->join_predicate(
					sprintf( '`%s`.`meta_key` %s %s', $alias, $operator, $literal->sql( $this ) ),
					array( $alias ),
					true
				);
			}
			$joins[] = array(
				'table'      => GFFormsModel::get_entry_meta_table_name(),
				'alias'      => $alias,
				'source'     => $column->source,
				'conditions' => $conditions,
			);
		}

		return $joins;
	}

	/**
	 * Generate the needed JOIN statements for stanalone ORDER BY clauses.
	 *
	 * @param array $condition A condition (from self::$where)
	 * @param array $order The orders (from self::$order )
	 *
	 * @internal
	 *
	 * @return string[] The individual JOIN statements.
	 */
	public function _join_infer_orders( $condition, $order ) {
		return $this->render_joins( $this->build_order_joins( $condition, $order ) );
	}

	/**
	 * Builds inferred joins for standalone ORDER BY expressions.
	 *
	 * @since 3.3.0
	 *
	 * @param GF_Query_Condition|array $condition The WHERE condition.
	 * @param array                   $order     The ordering expressions.
	 *
	 * @return array Structured joins.
	 */
	private function build_order_joins( $condition, $order ) {
		$already_joined = array();
		$this->find_joins( $condition, $already_joined );

		$joins = array();

		foreach ( $order as $o ) {
			list( $column, $_ ) = $o;

			if ( $column instanceof GF_Query_Call ) {
				$columns = $column->columns;
			} else if ( $column instanceof GF_Query_Column ) {
				$columns = array( $column );
			} else {
				continue;
			}

			foreach ( $columns as $column ) {
				if ( $column->is_entry_column() || $column->is_meta_column() ) {
					continue;
				}
				
				$source_id = $column->source;
				$field_id = $column->field_id ? $column->field_id : '-';
				$alias = $this->_alias( $column->field_id, $column->source, 'm' );

				if ( ! in_array( "{$source_id}_{$field_id}", $already_joined ) ) {
					$already_joined []= "{$source_id}_{$field_id}";

					$literal = new GF_Query_Literal( $field_id );
					$joins[] = array(
						'table'      => GFFormsModel::get_entry_meta_table_name(),
						'alias'      => $alias,
						'source'     => $column->source,
						'conditions' => array(
							$this->join_predicate(
								sprintf( '`%s`.`entry_id` = `%s`.`id`', $alias, $this->_alias( null, $column->source ) ),
								array( $alias, $this->_alias( null, $column->source ) )
							),
							$this->join_predicate(
								sprintf( '`%s`.`meta_key` = %s', $alias, $literal->sql( $this ) ),
								array( $alias ),
								true
							),
						),
					);
				}
			}
		}

		return $joins;
	}

	/**
	 * Remove simplified join statements on the same column.
	 * Used to avoid duplicate/non-unique aliases in joins.
	 * Merge join conditions on one alias into one statement.
	 * Also make sure the order of the joins resolves correctly.
	 * Cleans up incorrectly resolved WHERE inferences when explicit joins exist.
	 * Corrects bad WHERE resolves to join on an existing joined form.
	 *
	 * Compatibility adapter for callers using the original SQL-string helpers.
	 * Normal query execution keeps joins structured until rendering instead.
	 *
	 * @param string[] $explicit_joins Joins added via the join() method.
	 * @param string[] $where_inference_joins Joins added because of WHERE conditions.
	 * @param string[] $order_inference_joins Joins added because of ORDER statements.
	 *
	 * @return array
	 */
	public function _prime_joins( $explicit_joins, $where_inference_joins, $order_inference_joins ) {
		return $this->render_joins(
			$this->prepare_joins(
				array_filter( array_map( array( $this, 'parse_join' ), $explicit_joins ) ),
				array_filter( array_map( array( $this, 'parse_join' ), $where_inference_joins ) ),
				array_filter( array_map( array( $this, 'parse_join' ), $order_inference_joins ) )
			)
		);
	}

	/**
	 * Reconciles, merges and orders joins using their predicates and dependencies.
	 *
	 * @since 3.3.0
	 *
	 * @param array $explicit_joins        Explicit joins.
	 * @param array $where_inference_joins Joins inferred from filtering.
	 * @param array $order_inference_joins Joins inferred from sorting.
	 *
	 * @return array Structured joins in dependency order.
	 */
	private function prepare_joins( $explicit_joins, $where_inference_joins, $order_inference_joins ) {
		$explicit_join_aliases = array();
		foreach ( $explicit_joins as $join ) {
			$source = is_array( $join['source'] ) ? reset( $join['source'] ) : $join['source'];
			if ( $source ) {
				$explicit_join_aliases[ $source ] = $join['alias'];
			}
		}
		$explicit_aliases = array_column( $explicit_joins, 'alias' );

		$remaining_inference_joins = array();
		foreach ( array_merge( $where_inference_joins, $order_inference_joins ) as $join ) {
			if ( in_array( $join['alias'], $explicit_aliases, true ) ) {
				continue;
			}

			$source = is_array( $join['source'] ) ? reset( $join['source'] ) : $join['source'];
			$target = isset( $explicit_join_aliases[ $source ] ) ? $explicit_join_aliases[ $source ] : null;
			if ( ctype_digit( $join['alias'] ) ) {
				// Resolve the entry table for a form joined through a metadata value.
				if ( ! $target || 't' === $target[0] ) {
					continue;
				}
				$join['alias']      = $this->_alias( null, $join['source'] );
				$join['conditions'] = array(
					$this->join_predicate(
						sprintf( '`%s`.`id` = `%s`.`entry_id`', $join['alias'], $target ),
						array( $join['alias'], $target )
					),
				);
			} elseif ( $target && 't' !== $target[0] ) {
				// Rebind only the entry relationship; keep metadata restrictions intact.
				$conditions = array(
					$this->join_predicate(
						sprintf( '`%s`.`entry_id` = `%s`.`entry_id`', $join['alias'], $target ),
						array( $join['alias'], $target )
					),
				);
				foreach ( $join['conditions'] as $condition ) {
					if ( $condition['is_meta_key'] ) {
						$conditions[] = $condition;
					}
				}
				$join['conditions'] = $conditions;
			}
			$remaining_inference_joins[] = $join;
		}

		$unique_joins = array();
		foreach ( array_merge( $explicit_joins, $remaining_inference_joins ) as $join ) {
			$alias = $join['alias'];
			if ( ! isset( $unique_joins[ $alias ] ) ) {
				$unique_joins[ $alias ]               = $join;
				$unique_joins[ $alias ]['conditions'] = array();
			}
			foreach ( $join['conditions'] as $condition ) {
				$unique_joins[ $alias ]['conditions'][ $condition['sql'] ] = $condition;
			}
		}

		$main_table_alias = $this->_alias( null, reset( $this->from ) );
		$sorted_joins = array();

		do {
			$progress = false;
			foreach ( $unique_joins as $alias => $joins ) {
				$resolves = true;
				foreach ( $joins['conditions'] as $condition ) {
					if ( ! $condition['aliases'] ) {
						$resolves = false;
					}
					foreach ( $condition['aliases'] as $dependency ) {
						if ( $alias !== $dependency && $main_table_alias !== $dependency && ! isset( $sorted_joins[ $dependency ] ) ) {
							$resolves = false;
						}
					}
				}
				if ( $resolves ) {
					$sorted_joins[ $alias ] = $joins;
					unset( $unique_joins[ $alias ] );
					$progress = true;
				}
			}
		} while ( $progress && $unique_joins );

		return array_values( $sorted_joins );
	}

	/**
	 * Creates an atomic predicate with separately recorded alias dependencies.
	 *
	 * @since 3.3.0
	 *
	 * @param string $sql      Prepared predicate SQL.
	 * @param array  $aliases  Referenced table aliases, excluding literal contents.
	 * @param bool   $meta_key Whether this predicate restricts the metadata key.
	 *
	 * @return array Predicate.
	 */
	private function join_predicate( $sql, $aliases, $meta_key = false ) {
		return array( 'sql' => $sql, 'aliases' => $aliases, 'is_meta_key' => $meta_key );
	}

	/**
	 * Renders joins only after structural reconciliation is complete.
	 *
	 * @since 3.3.0
	 *
	 * @param array $joins Structured joins.
	 *
	 * @return string[] JOIN statements without LEFT JOIN prefixes.
	 */
	private function render_joins( $joins ) {
		$sql = array();
		foreach ( $joins as $join ) {
			if ( ctype_digit( $join['alias'] ) && ! $join['conditions'] ) {
				$on = '`%s`.`id` = `%s`.`entry_id`';
			} else {
				$conditions = array_column( $join['conditions'], 'sql' );
				$on         = implode( ' AND ', $conditions );
				if ( count( $conditions ) > 1 ) {
					$on = '(' . $on . ')';
				}
			}
			$sql[] = sprintf( '`%s` AS `%s` ON %s', $join['table'], $join['alias'], $on );
		}
		return $sql;
	}

	/**
	 * Masks quoted values without changing offsets in legacy JOIN SQL.
	 *
	 * Identifiers remain visible for dependency discovery. This is deliberately
	 * limited to the quoted literals emitted by the query helpers, not arbitrary SQL.
	 *
	 * @since 3.3.0
	 *
	 * @param string $sql Prepared SQL.
	 *
	 * @return string SQL with quoted values replaced by spaces.
	 */
	private function mask_join_literals( $sql ) {
		$masked = $sql;
		$length = strlen( $sql );
		for ( $i = 0; $i < $length; $i++ ) {
			if ( "'" !== $sql[ $i ] && '"' !== $sql[ $i ] ) {
				continue;
			}
			$quote        = $sql[ $i ];
			$masked[ $i ] = ' ';
			while ( ++$i < $length ) {
				$masked[ $i ] = ' ';
				if ( '\\' === $sql[ $i ] && $i + 1 < $length ) {
					$masked[ ++$i ] = ' ';
				} elseif ( $quote === $sql[ $i ] ) {
					if ( $i + 1 < $length && $quote === $sql[ $i + 1 ] ) {
						$masked[ ++$i ] = ' ';
					} else {
						break;
					}
				}
			}
		}
		return $masked;
	}

	/**
	 * Adapts the SQL format emitted by the legacy JOIN helpers to structured joins.
	 *
	 * Only top-level AND separators outside quoted values are considered. This
	 * adapter is not used by normal query execution and is not a general SQL parser.
	 *
	 * @since 3.3.0
	 *
	 * @param string $sql A JOIN statement without its LEFT JOIN prefix.
	 *
	 * @return array|null Structured join, or null for an unrecognized statement.
	 */
	private function parse_join( $sql ) {
		if ( ! preg_match( '/^`([^`]+)` AS `([motc]\d+|\d+)` ON (.*)$/s', $sql, $matches ) ) {
			return null;
		}
		$join = array( 'table' => $matches[1], 'alias' => $matches[2], 'source' => null, 'conditions' => array() );
		$on   = $matches[3];
		if ( ctype_digit( $join['alias'] ) && '`%s`.`id` = `%s`.`entry_id`' === $on ) {
			$join['source'] = (int) $join['alias'];
			return $join;
		}
		$key = array_search( $join['alias'], $this->aliases, true );
		if ( false !== $key && '-' !== $key ) {
			$source         = explode( '_', $key, 2 );
			$join['source'] = $source[0];
		}

		$masked = $this->mask_join_literals( $on );
		// Remove only parentheses enclosing the entire ON expression.
		while ( isset( $masked[0] ) && '(' === $masked[0] ) {
			$depth  = 0;
			$length = strlen( $masked );
			for ( $i = 0; $i < $length; $i++ ) {
				$depth += '(' === $masked[ $i ] ? 1 : ( ')' === $masked[ $i ] ? -1 : 0 );
				if ( 0 === $depth ) {
					break;
				}
			}
			if ( $i !== $length - 1 ) {
				break;
			}
			$on     = substr( $on, 1, -1 );
			$masked = substr( $masked, 1, -1 );
		}

		$start  = 0;
		$depth  = 0;
		$length = strlen( $masked );
		for ( $i = 0; $i <= $length; $i++ ) {
			if ( $i < $length ) {
				$depth += '(' === $masked[ $i ] ? 1 : ( ')' === $masked[ $i ] ? -1 : 0 );
			}
			if ( $i !== $length && ( 0 !== $depth || ' AND ' !== substr( $masked, $i, 5 ) ) ) {
				continue;
			}
			$predicate = trim( substr( $on, $start, $i - $start ) );
			$visible   = substr( $masked, $start, $i - $start );
			preg_match_all( '/`([motc]\d+)`\.`/', $visible, $aliases );
			$meta_key             = (bool) preg_match( '/^`' . preg_quote( $join['alias'], '/' ) . '`\.`meta_key` (?:=|LIKE) /', $predicate );
			$join['conditions'][] = $this->join_predicate( $predicate, $aliases[1], $meta_key );
			$i                   += 4;
			$start                = $i + 1;
		}
		return $join;
	}

	/**
	 * Return a nice table alias for this source/field.
	 *
	 * Every source is marked as unique by ID. Different instances
	 *  of the same source will have the same alias.
	 *
	 * @internal
	 *
	 * @param string $field_id The field.
	 * @param int|array $source The source. Default: self::$from
	 * @param string $prefix The table prefix. Default: "t"
	 *
	 * @return string|null The alias.
	 */
	public function _alias( $field_id, $source = null, $prefix = 't' ) {
		if ( 't' == $prefix && ( ! $source || empty ( $this->from ) || in_array( $source, $this->from ) ) ) {
			if ( ! isset( $this->aliases['-'] ) ) {
				$this->aliases['-'] = true;
			}
			return 't1';
		}

		if ( $source && is_array( $source ) ) {
			$source = reset( $source );
		}
		$source_id = $source ? $source : ( ( ! empty( $this->from[0] ) ) ? $this->from[0] : '-' );
		$field_id = $field_id ? $field_id : '-';

		$source_id = "{$source_id}_{$field_id}";

		if ( ! isset( $this->aliases[ $source_id ] ) ) {
			$this->aliases[ $source_id ] = sprintf( '%s%d', $prefix, count( $this->aliases ) + 1 );
		};

		return $this->aliases[ $source_id ];
	}

	/**
	 * Unwraps a nested array of conditionals into one long string.
	 *
	 * @param GF_Query_Condition $condition Either a condition or an array of conditions. Usually from self::$where.
	 *
	 * @internal
	 *
	 * @return string.
	 */
	public function _where_unwrap( $condition ) {
		if ( ! $condition instanceof GF_Query_Condition ) {
			return '';
		}

		/**
		 * This is an OR or AND clause. Needs unwrapping.
		 */
		if ( in_array( $condition->operator, array( GF_Query_Condition::_AND, GF_Query_Condition::_OR ) ) ) {

			/** Recurse. */
			$conditions = array_filter( array_map( array( $this, __FUNCTION__ ), $condition->expressions ), 'strlen' );

			if ( count( $conditions ) ) {
				return count( $conditions ) == 1 ? current( $conditions ) : '(' . implode( " {$condition->operator} ", $conditions ) . ')';
			}

			return '';
		}

		return $condition->sql( $this );
	}

	/**
	 * The CAST function call.
	 *
	 * @param string $field_id The field to cast.
	 * @param string $type The type, one of self::TYPE_*
	 *
	 * @unused This seems to be a development artifact. Candidate for removal.
	 *
	 * @return array|$field The function name, args in order. Or the field if error.
	 */
	public function cast( $field_id, $type ) {
		if ( ! in_array( $type, array( self::TYPE_SIGNED, self::TYPE_UNSIGNED, self::TYPE_DECIMAL ) ) ) {
			return $field_id;
		}

		if ( self::TYPE_DECIMAL === $type ) {
			$type = 'DECIMAL(65, 6)';
		}

		return array( 'CAST', $field_id, 'AS', $type );
	}

	/**
	 * Whether there are several forms that are being selected from or not.
	 *
	 * Does not return true for joins and unions.
	 *
	 * @return bool
	 */
	public function is_multisource() {
		return is_array( $this->from ) && count( $this->from ) > 1;
	}

	/**
	 * Shows the private internal state of this query.
	 *
	 * For debugging and testing purposes only.
	 *
	 * @internal
	 *
	 * @return array Containing introspection data.
	 */
	public function _introspect() {
		return array(
			'from' => $this->from,
			'joins' => $this->joins,
			'where' => $this->where,
			'offset' => $this->offset,
			'limit' => $this->limit,
			'order' => $this->order,

			'aliases' => $this->aliases,
			'queries' => $this->queries,
		);
	}

	/**
	 * Start the stopwatch.
	 *
	 * @return void
	 */
	private function timer_start() {
		$this->timer = microtime( true );
	}

	/**
	 * Stop the stopwatch.
	 *
	 * @return float The time it took in seconds.
	 */
	private function timer_stop() {
		return microtime( true ) - $this->timer;
	}

	/**
	 * Returns an array with the field values for a given entry ID.
	 *
	 * @param $entry_id
	 *
	 * @return array|bool
	 */
	public function get_entry( $entry_id ) {

		if ( empty( $entry_id ) ) {
			return false;
		}

		$entries = $this->get_entries( array( $entry_id ) );
		if ( empty( $entries ) ) {
			return false;
		}
		return array_pop( $entries );
	}

	/**
	 * Returns an array or array entries with the field values for the given entry IDs.
	 *
	 * @param int[]|int[][] $entry_ids A (nested) array of entry IDs to fetch. Invalid IDs are discarded.
	 *
	 * @return array[] An array of entry objects.
	 */
	public function get_entries( $entry_ids ) {
		global $wpdb;

		foreach ( $entry_ids as $i => $id ) {
			if ( ! is_array( $id ) ) {
				$entry_ids[ $i ] = array( $id );
			}
		}

		$ids = array();
		foreach ( $entry_ids as $entry_id ) {
			$ids = array_merge( $ids, $entry_id );
		}
		$ids = array_unique( $ids );

		if ( empty( $ids ) ) {
			return array();
		}

		$entry_table = GFFormsModel::get_entry_table_name();
		$sql = sprintf( "SELECT * from $entry_table WHERE id IN(%s)", $placeholders = implode( ',', array_fill( 0, count( $ids ), '%d' ) ) );
		$entryset = $wpdb->get_results( $wpdb->prepare( $sql, $ids ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		$entry_meta_table = GFFormsModel::get_entry_meta_table_name();

		$entries = array();

		foreach ( $entryset as $entry ) {
			$entries[ $entry['id'] ] = $entry;
		}

		$cache = array(
			'form_meta' => array(),
			'form_entry_meta' => array(),
		);

		$meta_clauses = array();

		foreach ( $entryset as $entry ) {
			$form_id = absint( $entry['form_id'] );
			if ( isset( $cache['form_entry_meta'][ $form_id ] ) ) {
				$entry_meta = $cache['form_entry_meta'][ $form_id ];
			} else {
				$entry_meta = $cache['form_entry_meta'][ $form_id ] = RGFormsModel::get_entry_meta( $form_id );
			}
			if ( ! empty( $entry_meta ) ) {
				$entry_meta_placeholders = implode( ',', array_fill( 0, count( $entry_meta ), '%s' ) );
				$sql = sprintf( '( form_id = %d AND meta_key IN (%s) )', $form_id, $entry_meta_placeholders );
				if ( ! isset( $meta_clauses[ $form_id ] ) ) {
					$meta_clauses[ $form_id ] = $wpdb->prepare( $sql, array_keys( $entry_meta ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
				}
			}
		}

		$meta_clauses_str =  empty ( $meta_clauses ) ?  '' : sprintf( 'OR (%s)', join( ' OR ', $meta_clauses ) );

		$sql = sprintf( "
SELECT entry_id, meta_key, meta_value, item_index 
FROM $entry_meta_table 
WHERE entry_id IN(%s) 
AND ( meta_key REGEXP '^[0-9|.]+$'
%s )
", $placeholders, $meta_clauses_str );
		$metaset = $wpdb->get_results( $wpdb->prepare( $sql, $ids ), ARRAY_A ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching


		foreach ( $metaset as $meta ) {
			$entries[ $meta['entry_id'] ][ $meta['meta_key'] . $meta['item_index'] ] = $meta['meta_value'];
		}

		$entries_with_encrypted_fields = GFFormsModel::get_openssl_encrypted_fields_by_entries( $ids );

		foreach ( $entryset as $entry ) {
			if ( isset( $cache['form_meta'][ $entry['form_id'] ] ) ) {
				$form = $cache['form_meta'][ $entry['form_id'] ];
			} else {
				$form = $cache['form_meta'][ $entry['form_id'] ] = RGFormsModel::get_form_meta( $entry['form_id'] );
			}

			$openssl_encrypted_fields = isset( $entries_with_encrypted_fields[ $entry['id'] ] ) ? $entries_with_encrypted_fields[ $entry['id'] ] : array();

			foreach ( $form['fields'] as $field ) {
				/* @var GF_Field $field */

				$inputs = $field->get_entry_inputs();
				if ( is_array( $inputs ) ) {
					foreach ( $inputs as $input ) {
						$value = rgar( $entries[ $entry['id'] ], (string) $input['id'] );
						if ( $field->get_input_type() == 'checkbox' && is_string( $value ) ) {
							$value = wp_specialchars_decode( $value, ENT_QUOTES );
						}
						$value = gf_apply_filters( array(
							'gform_get_input_value',
							$form['id'],
							$field->id,
							$input['id']
						), $value, $entry, $field, $input['id'] );
						$entries[ $entry['id'] ][ (string) $input['id'] ] = $value;
					}
				} else {
					$value = rgar( $entries[ $entry['id'] ], (string) $field->id );
					if ( in_array( (string) $field->id, $openssl_encrypted_fields ) ) {
						$value = GFCommon::openssl_decrypt( $value );
					}
					if ( $field->get_input_type() == 'radio' && is_string( $value ) ) {
						$value = wp_specialchars_decode( $value, ENT_QUOTES );
					}
					$value = gf_apply_filters( array(
						'gform_get_input_value',
						$form['id'],
						$field->id
					), $value, $entry, $field, '' );
					$entries[ $entry['id'] ][ $field->id ] = $value;
				}
			}

			if ( isset( $cache['form_entry_meta'][ $entry['form_id'] ] ) ) {
				$entry_meta = $cache['form_entry_meta'][ $entry['form_id'] ];
			}

			foreach ( array_keys( $entry_meta ) as $meta_key ) {
				if ( isset( $entries[ $entry['id'] ][ $meta_key ] ) ) {
					$entries[ $entry['id'] ][ $meta_key ] = maybe_unserialize( $entries[ $entry['id'] ][ $meta_key ] );
				} else {
					$entries[ $entry['id'] ][ $meta_key ] = false;
				}
			}

			GFFormsModel::hydrate_repeaters( $entries[ $entry['id'] ], $form, true );
		}

		$results = array();

		foreach ( $entry_ids as $entry_id ) {
			if ( count( $entry_id ) > 1 ) {
				$joined_entries = array();
				foreach ( $entry_id as $id ) {
					if ( ! isset( $entries[ $id ] ) ) {
						continue;
					}
					$joined_entries[ $entries[ $id ][ 'form_id' ] ] = &$entries[ $id ];
				}
				$results[] = $joined_entries;
			} elseif ( count( $entry_id ) == 1 ) {
				// Fix for Implicit Conversion from float to Int warning in PHP 8.1+
				$entry_key = is_numeric( $entry_id[0] ) ? (int) $entry_id[0] : $entry_id[0];
				if ( ! isset( $entries[ $entry_key ] ) ) {
					continue;
				}
				$results[] = &$entries[ $entry_id[0] ];
			}
		}

		return $results;
	}

	private function set_sub_field_values( $field, $db_values, $sub_field_values, $form, &$entry ) {
		if ( isset( $field->fields ) && is_array( $field->fields ) ) {
			foreach ( $field->fields as $sub_field ) {
				$this->set_sub_field_values( $sub_field, $db_values, $sub_field_values, $form, $entry );
			}
			return;
		}
		foreach( $db_values as $key => $db_value ) {
			if ( $key == $field->id || preg_match( "/$field->id(\.|_)/", $key ) ) {
				$entry[ $key ] = $db_value;
			}
		}
		return;
	}
}
