<?php
/**
 * Shared helpers: defaults, settings, rule sets, sanitising, product resolution.
 *
 * @package SizeFinderWoo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Default global settings.
 */
function sfw_defaults() {
	return array(
		'button_label' => "What's my size?",
		'position'     => 'before_form', // before_form | after_options | before_cart | manual.
		'units'        => 'imperial',    // imperial | metric.
		'accent'       => '#722F37',
		'radius'       => 12,
		'accent_mode'  => 'custom', // custom | theme.
		'button_radius_mode' => 'custom', // custom | match.
		'button_radius' => 12,
		'align'        => 'left', // left | center | right.
		'badge'        => 1, // size badge on product listings.
		'images'       => array(), // custom option pictures: key => attachment id.
		'share'        => 1, // "Send my size" link on the result screen.
		'between'      => 1, // "between sizes" tip on the result screen.
		'analytics'    => 0,
		'flow'         => 'compact', // compact | classic.
		'profiles'     => 1,
		'retention_months' => 24,
		'texts'        => sfw_default_texts(),
	);
}

/**
 * Default editable texts. Keys are used by the front-end script.
 */
function sfw_default_texts() {
	return array(
		'title'           => 'Find Your Perfect Fit',
		'height'          => 'Height',
		'weight'          => 'Weight',
		'age'             => 'Age',
		'next'            => 'Next',
		'next_hint'       => 'See your recommended size',
		'previous'        => 'Previous',
		'or'              => 'OR',
		'know_title'      => 'I know my measurements',
		'know_sub'        => 'Use measurements for a better fit',
		'know_intro'      => 'Enter the sizes you normally wear in this style.',
		'know_submit'     => 'Show my size',
		'shoulders_title' => 'Your Shoulder Looks',
		'stomach_title'   => 'Your Stomach Looks',
		'fit_title'       => 'Your Size Preference',
		'result_title'    => 'Your Best Fit',
		'result_intro'    => 'Based on your answers, this is the size we suggest.',
		'sold_out'        => 'Your ideal size (%1$s) is currently sold out. The closest available size is shown above.',
		'none_available'  => 'Sorry, there are no sizes available for this product right now.',
		'see_size'        => 'See my size',
		'foot_title'      => 'Measure your foot',
		'foot_label'      => 'Foot length',
		'foot_help'       => 'Stand on a sheet of paper with your heel against a wall. Mark the tip of your longest toe, then measure from the wall to the mark. Measure both feet and use the longer one.',
		'details_title'   => 'A little more about you',
		'continue'        => 'Continue',
		'edit'            => 'Edit Responses',
		'reset'           => 'Clear my saved answers',
		'consent'         => 'Your answers are used only to suggest a size and are kept on this device.',
		'close'           => 'Close',
		'shoulders_narrow'  => 'Narrow',
		'shoulders_average' => 'Average',
		'shoulders_broad'   => 'Broad',
		'stomach_flat'      => 'Flat',
		'stomach_average'   => 'Average',
		'stomach_fuller'    => 'Fuller',
		'fit_slim'          => 'Slim Fit',
		'fit_regular'       => 'Regular',
		'fit_relaxed'       => 'Relaxed',
		'me'                => 'Me',
		'for_label'         => 'Sizing for',
		'who_add'           => '+ Someone else',
		'buy_title'         => 'Buy For Someone',
		'buy_sub'           => 'Get size recommendation for someone else',
		'name_title'        => 'Who is this for?',
		'name_label'        => 'Name',
		'name_placeholder'  => 'For example Dad',
		'name_submit'       => 'Start',
		'save_title'        => 'Save For Me',
		'save_sub'          => 'Save your size recommendation',
		'save_for'          => 'Save size for %s',
		'saved'             => 'Saved to your account',
		'save_consent'      => 'I agree that this store may keep these measurements on my account to recommend sizes. I can remove them at any time from My Account.',
		'save_confirm'      => 'Save',
		'login_to_save'     => 'Log in to save this size to your account.',
		'login'             => 'Log in',
		'saving'            => 'Saving...',
		'save_error'        => 'Could not save. Please try again.',
		'remove'            => 'Remove',
		'remove_saved'      => 'Remove from my account',
		'remove_profile'    => 'Remove %s',
		'account_title'     => 'Size profiles',
		'account_intro'     => 'Sizes you saved from the size finder. Remove any you no longer want us to keep.',
		'account_empty'     => 'You have no saved sizes.',
		'start_over'        => 'Start over',
		'share_btn'         => 'Send my size to someone',
		'share_title'       => 'Send my size',
		'share_note'        => 'This link carries the answers you gave, including height and weight, so whoever opens it sees the sizes we suggest for you. Only send it to someone you trust.',
		'share_copy'        => 'Copy link',
		'share_copied'      => 'Link copied',
		'share_native'      => 'Share',
		'share_back'        => 'Back to my size',
		'shared_profile'    => 'Shared size',
		'between_up'        => 'You are between %1$s and %2$s. %1$s is the closest match; %2$s is a roomier fit.',
		'between_down'      => 'You are between %1$s and %2$s. %1$s is the closest match; %2$s is a snugger fit.',
		'between_pick_up'   => 'Prefer a roomier fit? Choose %s',
		'between_pick_down' => 'Prefer a snugger fit? Choose %s',
		'between_back'      => 'Back to %s',
		'badge_size'        => 'Your size: %s',
		'badge_soldout'     => 'Your size is sold out',
		'guide_btn'         => 'Size guide',
		'guide_title'       => 'Size guide',
		'tab_chart'         => 'Size chart',
		'tab_measure'       => 'How to measure',
		'view_chart'        => 'View size chart',
		'your_size'         => 'Your size',
	);
}

/**
 * Default rule set: trousers with waist + length attributes.
 */
function sfw_default_rule_set() {
	return array(
		'id'              => 'trousers',
		'name'            => 'Trousers',
		'apply_all'       => 1,
		'categories'      => array(),
		'primary_key'     => 'pa_waist',
		'primary_label'   => 'Waist',
		'secondary_key'   => 'pa_length',
		'secondary_label' => 'Length',
		'size_mode'       => 'numeric',
		'estimate'        => 'waist', // waist | chest | foot
		'foot'            => array( 'ease' => 0.5 ),
		'chest'           => array( 'base' => 19, 'bmi' => 0.8, 'height' => 0.1, 'ease' => 4 ),
		'letter_tol'      => 0,
		'letter_chart'    => '', // optional: take letter sizes from a size chart.
		'letter_col'      => 0,
		'ask_shoulders'   => 0,
		'bands'           => array( array( 20.5, 30 ), array( 25.5, 32 ), array( 28, 34 ), array( 30.5, 36 ), array( 33, 38 ), array( 36, 40 ), array( 39, 42 ), array( 999, 44 ) ),
		'age_rules'       => array( array( 45, 1 ) ),
		'stomach'         => array( 'flat' => -1, 'average' => 0, 'fuller' => 2 ),
		'shoulders'       => array( 'narrow' => 0, 'average' => 0, 'broad' => 0 ),
		'fit'             => array( 'slim' => -1, 'regular' => 0, 'relaxed' => 1 ),
		'length_pct'      => 58.8,
		'primary_sizes'   => array( 32, 34, 36, 38, 40, 42, 44 ),
		'secondary_sizes' => array( 40, 42, 43, 44, 45 ),
		'letter_map'      => array( array( 32, 'S', 'Small' ), array( 34, 'M', 'Medium' ), array( 36, 'L', 'Large' ), array( 38, 'XL', 'Extra Large' ), array( 40, '2XL', '2XL' ), array( 42, '3XL', '3XL' ), array( 999, '4XL', '4XL' ) ),
	);
}

function sfw_get_settings() {
	$saved = get_option( 'sfw_settings', array() );
	$saved = is_array( $saved ) ? $saved : array();
	$out   = array_merge( sfw_defaults(), $saved );
	$out['texts'] = array_merge( sfw_default_texts(), isset( $saved['texts'] ) && is_array( $saved['texts'] ) ? $saved['texts'] : array() );
	return $out;
}

function sfw_get_rule_sets() {
	$sets = get_option( 'sfw_rule_sets', null );
	if ( null === $sets || false === $sets ) {
		return array( sfw_default_rule_set() );
	}
	if ( ! is_array( $sets ) ) {
		return array();
	}
	$def = sfw_default_rule_set();
	foreach ( $sets as $k => $rs ) {
		// Rule sets saved before 1.2 have no letter sizes: give them the defaults (editable, and clearable by saving an empty box).
		if ( is_array( $rs ) && ! array_key_exists( 'letter_map', $rs ) ) {
			$sets[ $k ]['letter_map'] = $def['letter_map'];
		}
	}
	return array_values( $sets );
}

function sfw_get_rule_set( $id ) {
	foreach ( sfw_get_rule_sets() as $rs ) {
		if ( isset( $rs['id'] ) && (string) $rs['id'] === (string) $id ) {
			return $rs;
		}
	}
	return null;
}

/**
 * Parse "a,b" lines (or an array of pairs) into sorted numeric pairs.
 */
function sfw_parse_pairs( $input ) {
	$pairs = array();
	if ( is_array( $input ) ) {
		foreach ( $input as $row ) {
			if ( is_array( $row ) && isset( $row[0], $row[1] ) && is_numeric( $row[0] ) && is_numeric( $row[1] ) ) {
				$pairs[] = array( (float) $row[0] + 0, (float) $row[1] + 0 );
			}
		}
	} else {
		$lines = preg_split( '/\r\n|\r|\n/', (string) $input );
		foreach ( $lines as $line ) {
			$bits = preg_split( '/[\s,;]+/', trim( $line ) );
			if ( count( $bits ) >= 2 && is_numeric( $bits[0] ) && is_numeric( $bits[1] ) ) {
				$pairs[] = array( (float) $bits[0] + 0, (float) $bits[1] + 0 );
			}
		}
	}
	usort(
		$pairs,
		function ( $a, $b ) {
			return $a[0] <=> $b[0];
		}
	);
	return $pairs;
}

function sfw_pairs_to_text( $pairs ) {
	$lines = array();
	foreach ( (array) $pairs as $p ) {
		$lines[] = $p[0] . ',' . $p[1];
	}
	return implode( "\n", $lines );
}

/**
 * Parse "32, 34, 36" (or an array) into a sorted list of numbers.
 */
function sfw_parse_list( $input ) {
	$items = is_array( $input ) ? $input : preg_split( '/[\s,;]+/', (string) $input );
	$out   = array();
	foreach ( $items as $i ) {
		if ( is_numeric( $i ) ) {
			$out[] = (float) $i + 0;
		}
	}
	$out = array_values( array_unique( $out ) );
	sort( $out );
	return $out;
}

/**
 * Parse letter size lines "limit, short, long" (or an array of rows). A shopper's
 * final size up to and including the limit gets that label.
 */
function sfw_parse_letters( $input ) {
	$rows = array();
	if ( is_array( $input ) ) {
		foreach ( $input as $r ) {
			if ( is_array( $r ) && isset( $r[0], $r[1] ) && is_numeric( $r[0] ) && '' !== trim( (string) $r[1] ) ) {
				$rows[] = array( (float) $r[0] + 0, sanitize_text_field( $r[1] ), isset( $r[2] ) ? sanitize_text_field( $r[2] ) : '' );
			}
		}
	} else {
		foreach ( preg_split( '/\r\n|\r|\n/', (string) $input ) as $line ) {
			$bits = array_map( 'trim', explode( ',', $line ) );
			if ( count( $bits ) >= 2 && is_numeric( $bits[0] ) && '' !== $bits[1] ) {
				$rows[] = array( (float) $bits[0] + 0, sanitize_text_field( $bits[1] ), isset( $bits[2] ) ? sanitize_text_field( $bits[2] ) : '' );
			}
		}
	}
	usort(
		$rows,
		function ( $a, $b ) {
			return $a[0] <=> $b[0];
		}
	);
	return $rows;
}

/**
 * First number in a chart cell; for ranges ("32 - 36") the middle. Handles 17½.
 */
function sfw_measure_value( $cell ) {
	$t = str_replace( array( '½', '¼', '¾' ), array( '.5', '.25', '.75' ), (string) $cell );
	$t = preg_replace( '/(\d)\s*\.(\d)/', '$1.$2', $t );
	if ( ! preg_match_all( '/\d+(?:\.\d+)?|\.\d+/', $t, $m ) || empty( $m[0] ) ) {
		return null;
	}
	$n = array_map( 'floatval', array_slice( $m[0], 0, 2 ) );
	return count( $n ) > 1 ? ( $n[0] + $n[1] ) / 2 : $n[0];
}

/**
 * Letter ladder for a rule set: from its linked size chart (one place to edit the
 * sizes) or, failing that, the manual Letter sizes box.
 */
function sfw_effective_letters( $rs ) {
	$manual = isset( $rs['letter_map'] ) ? $rs['letter_map'] : array();
	if ( empty( $rs['letter_chart'] ) || empty( $rs['letter_col'] ) ) {
		return $manual;
	}
	foreach ( sfw_get_charts() as $c ) {
		if ( (string) $c['id'] !== (string) $rs['letter_chart'] || count( $c['table'] ) < 3 ) {
			continue;
		}
		$label_col = max( 0, (int) $c['match_col'] - 1 );
		$val_col   = (int) $rs['letter_col'] - 1;
		$names     = array( 'XXS' => 'Double Extra Small', 'XS' => 'Extra Small', 'S' => 'Small', 'M' => 'Medium', 'L' => 'Large', 'XL' => 'Extra Large' );
		$rows      = array();
		foreach ( array_slice( $c['table'], 1 ) as $r ) {
			$label = isset( $r[ $label_col ] ) ? trim( $r[ $label_col ] ) : '';
			$val   = isset( $r[ $val_col ] ) ? sfw_measure_value( $r[ $val_col ] ) : null;
			if ( '' === $label || null === $val ) {
				continue;
			}
			$rows[] = array( $val + ( isset( $rs['letter_tol'] ) ? (float) $rs['letter_tol'] : 0 ), $label, isset( $names[ strtoupper( $label ) ] ) ? $names[ strtoupper( $label ) ] : $label );
		}
		if ( count( $rows ) < 2 ) {
			return $manual;
		}
		usort(
			$rows,
			function ( $a, $b ) {
				return $a[0] <=> $b[0];
			}
		);
		$rows[ count( $rows ) - 1 ][0] = 999; // The largest size catches everything bigger.
		return $rows;
	}
	return $manual;
}

function sfw_letters_to_text( $rows ) {
	$lines = array();
	foreach ( (array) $rows as $r ) {
		$lines[] = $r[0] . ',' . $r[1] . ( '' !== $r[2] ? ',' . $r[2] : '' );
	}
	return implode( "\n", $lines );
}

function sfw_list_to_text( $list ) {
	return implode( ', ', (array) $list );
}

function sfw_num( $v, $default = 0 ) {
	return is_numeric( $v ) ? (float) $v + 0 : $default;
}

function sfw_clean_key( $v ) {
	return preg_replace( '/[^A-Za-z0-9_\-]/', '', (string) $v );
}

/**
 * Sanitise the rule sets option. Safe to run twice on the same data.
 */
function sfw_sanitize_rule_sets( $input ) {
	if ( ! is_array( $input ) ) {
		return array();
	}
	$out  = array();
	$used = array();
	$def  = sfw_default_rule_set();

	foreach ( $input as $rs ) {
		if ( ! is_array( $rs ) ) {
			continue;
		}
		$id = isset( $rs['id'] ) ? sanitize_key( $rs['id'] ) : '';
		if ( '' === $id || in_array( $id, $used, true ) ) {
			$id = 'rs' . strtolower( wp_generate_password( 6, false ) );
		}
		$used[] = $id;

		$name = isset( $rs['name'] ) ? sanitize_text_field( $rs['name'] ) : '';
		$bands = sfw_parse_pairs( isset( $rs['bands'] ) ? $rs['bands'] : $def['bands'] );
		if ( ! $bands ) {
			$bands = $def['bands'];
		}

		$out[] = array(
			'id'              => $id,
			'name'            => '' !== $name ? $name : 'Rule set',
			'apply_all'       => empty( $rs['apply_all'] ) ? 0 : 1,
			'categories'      => isset( $rs['categories'] ) ? array_values( array_filter( array_map( 'absint', (array) $rs['categories'] ) ) ) : array(),
			'primary_key'     => sfw_clean_key( isset( $rs['primary_key'] ) ? $rs['primary_key'] : '' ),
			'primary_label'   => sanitize_text_field( isset( $rs['primary_label'] ) ? $rs['primary_label'] : 'Size' ),
			'secondary_key'   => sfw_clean_key( isset( $rs['secondary_key'] ) ? $rs['secondary_key'] : '' ),
			'secondary_label' => sanitize_text_field( isset( $rs['secondary_label'] ) ? $rs['secondary_label'] : '' ),
			'size_mode'       => isset( $rs['size_mode'] ) && 'letter' === $rs['size_mode'] ? 'letter' : 'numeric',
			'ask_shoulders'   => empty( $rs['ask_shoulders'] ) ? 0 : 1,
			'bands'           => $bands,
			'age_rules'       => sfw_parse_pairs( isset( $rs['age_rules'] ) ? $rs['age_rules'] : array() ),
			'stomach'         => array(
				'flat'    => sfw_num( isset( $rs['stomach']['flat'] ) ? $rs['stomach']['flat'] : 0 ),
				'average' => sfw_num( isset( $rs['stomach']['average'] ) ? $rs['stomach']['average'] : 0 ),
				'fuller'  => sfw_num( isset( $rs['stomach']['fuller'] ) ? $rs['stomach']['fuller'] : 0 ),
			),
			'shoulders'       => array(
				'narrow'  => sfw_num( isset( $rs['shoulders']['narrow'] ) ? $rs['shoulders']['narrow'] : 0 ),
				'average' => sfw_num( isset( $rs['shoulders']['average'] ) ? $rs['shoulders']['average'] : 0 ),
				'broad'   => sfw_num( isset( $rs['shoulders']['broad'] ) ? $rs['shoulders']['broad'] : 0 ),
			),
			'fit'             => array(
				'slim'    => sfw_num( isset( $rs['fit']['slim'] ) ? $rs['fit']['slim'] : 0 ),
				'regular' => sfw_num( isset( $rs['fit']['regular'] ) ? $rs['fit']['regular'] : 0 ),
				'relaxed' => sfw_num( isset( $rs['fit']['relaxed'] ) ? $rs['fit']['relaxed'] : 0 ),
			),
			'length_pct'      => max( 0, min( 100, sfw_num( isset( $rs['length_pct'] ) ? $rs['length_pct'] : 0 ) ) ),
			'primary_sizes'   => sfw_parse_list( isset( $rs['primary_sizes'] ) ? $rs['primary_sizes'] : array() ),
			'secondary_sizes' => sfw_parse_list( isset( $rs['secondary_sizes'] ) ? $rs['secondary_sizes'] : array() ),
			'estimate'        => isset( $rs['estimate'] ) && in_array( $rs['estimate'], array( 'chest', 'foot' ), true ) ? $rs['estimate'] : 'waist',
			'foot'            => array( 'ease' => max( -3, min( 3, sfw_num( isset( $rs['foot']['ease'] ) ? $rs['foot']['ease'] : 0.5 ) ) ) ),
			'chest'           => array(
				'base'   => max( -50, min( 100, sfw_num( isset( $rs['chest']['base'] ) ? $rs['chest']['base'] : 19 ) ) ),
				'bmi'    => max( 0, min( 5, sfw_num( isset( $rs['chest']['bmi'] ) ? $rs['chest']['bmi'] : 0.8 ) ) ),
				'height' => max( -1, min( 1, sfw_num( isset( $rs['chest']['height'] ) ? $rs['chest']['height'] : 0.1 ) ) ),
				'ease'   => max( -10, min( 20, sfw_num( isset( $rs['chest']['ease'] ) ? $rs['chest']['ease'] : 4 ) ) ),
			),
			'letter_tol'      => isset( $rs['letter_tol'] ) ? max( 0, min( 5, sfw_num( $rs['letter_tol'] ) ) ) : 0,
			'letter_chart'    => isset( $rs['letter_chart'] ) ? sanitize_key( $rs['letter_chart'] ) : '',
			'letter_col'      => isset( $rs['letter_col'] ) ? min( 12, absint( $rs['letter_col'] ) ) : 0,
			'letter_map'      => sfw_parse_letters( isset( $rs['letter_map'] ) ? $rs['letter_map'] : array() ),
		);
	}
	return $out;
}

/**
 * Sanitise the global settings option. Safe to run twice.
 */
function sfw_sanitize_settings( $input ) {
	$def   = sfw_defaults();
	$input = is_array( $input ) ? $input : array();
	$out   = array();

	$out['button_label'] = isset( $input['button_label'] ) && '' !== trim( $input['button_label'] ) ? sanitize_text_field( $input['button_label'] ) : $def['button_label'];
	$out['position']     = isset( $input['position'] ) && in_array( $input['position'], array( 'before_form', 'after_options', 'before_cart', 'manual' ), true ) ? $input['position'] : $def['position'];
	$out['units']        = isset( $input['units'] ) && 'metric' === $input['units'] ? 'metric' : 'imperial';
	$accent              = isset( $input['accent'] ) ? sanitize_hex_color( $input['accent'] ) : '';
	$out['accent']       = $accent ? $accent : $def['accent'];
	$out['radius']       = isset( $input['radius'] ) ? max( 0, min( 40, absint( $input['radius'] ) ) ) : $def['radius'];
	$out['accent_mode']  = isset( $input['accent_mode'] ) && 'theme' === $input['accent_mode'] ? 'theme' : 'custom';
	$out['button_radius_mode'] = isset( $input['button_radius_mode'] ) && 'match' === $input['button_radius_mode'] ? 'match' : 'custom';
	$out['button_radius'] = isset( $input['button_radius'] ) ? max( 0, min( 60, absint( $input['button_radius'] ) ) ) : $def['button_radius'];
	$out['align']        = isset( $input['align'] ) && in_array( $input['align'], array( 'left', 'center', 'right' ), true ) ? $input['align'] : $def['align'];
	$out['analytics']    = empty( $input['analytics'] ) ? 0 : 1;
	$out['badge']        = array_key_exists( 'badge', $input ) ? ( empty( $input['badge'] ) ? 0 : 1 ) : $def['badge'];
	$out['images']       = array();
	if ( isset( $input['images'] ) && is_array( $input['images'] ) ) {
		foreach ( sfw_illustration_keys() as $k ) {
			$id = isset( $input['images'][ $k ] ) ? absint( $input['images'][ $k ] ) : 0;
			if ( $id && wp_attachment_is_image( $id ) ) {
				$out['images'][ $k ] = $id;
			}
		}
	}
	$out['share']        = array_key_exists( 'share', $input ) ? ( empty( $input['share'] ) ? 0 : 1 ) : $def['share'];
	$out['between']      = array_key_exists( 'between', $input ) ? ( empty( $input['between'] ) ? 0 : 1 ) : $def['between'];
	$out['flow']         = isset( $input['flow'] ) && 'classic' === $input['flow'] ? 'classic' : 'compact';
	$out['profiles']     = array_key_exists( 'profiles', $input ) ? ( empty( $input['profiles'] ) ? 0 : 1 ) : $def['profiles'];
	$out['retention_months'] = isset( $input['retention_months'] ) ? max( 0, min( 120, absint( $input['retention_months'] ) ) ) : $def['retention_months'];

	$texts = array();
	foreach ( sfw_default_texts() as $k => $default ) {
		$v           = isset( $input['texts'][ $k ] ) ? sanitize_text_field( $input['texts'][ $k ] ) : '';
		$texts[ $k ] = '' !== $v ? $v : $default;
	}
	$out['texts'] = $texts;
	return $out;
}

/**
 * Work out which rule set (if any) applies to a product.
 */
function sfw_resolve_rule_set( $product_id ) {
	$override = get_post_meta( $product_id, '_sfw_rule_set', true );
	if ( 'none' === $override ) {
		return null;
	}
	if ( $override ) {
		$rs = sfw_get_rule_set( $override );
		if ( $rs ) {
			return $rs;
		}
	}

	$sets = sfw_get_rule_sets();
	$cats = wp_get_post_terms( $product_id, 'product_cat', array( 'fields' => 'ids' ) );
	$cats = is_wp_error( $cats ) ? array() : $cats;
	$all  = $cats;
	foreach ( $cats as $c ) {
		$all = array_merge( $all, get_ancestors( $c, 'product_cat', 'taxonomy' ) );
	}
	$all = array_unique( array_map( 'intval', $all ) );

	foreach ( $sets as $rs ) {
		if ( ! empty( $rs['categories'] ) && array_intersect( array_map( 'intval', $rs['categories'] ), $all ) ) {
			return $rs;
		}
	}
	foreach ( $sets as $rs ) {
		if ( ! empty( $rs['apply_all'] ) ) {
			return $rs;
		}
	}
	return null;
}

/**
 * The slice of a rule set the browser needs.
 */
function sfw_rule_for_js( $rs ) {
	$letters = sfw_effective_letters( $rs );
	$letter  = isset( $rs['size_mode'] ) && 'letter' === $rs['size_mode'] && ! empty( $letters );
	return array(
		'id'              => $rs['id'],
		'primary_key'     => $rs['primary_key'],
		'primary_label'   => $rs['primary_label'],
		'size_mode'       => $letter ? 'letter' : 'numeric',
		'estimate'        => isset( $rs['estimate'] ) && in_array( $rs['estimate'], array( 'chest', 'foot' ), true ) ? $rs['estimate'] : 'waist',
		'chest'           => isset( $rs['chest'] ) ? $rs['chest'] : array( 'base' => 19, 'bmi' => 0.8, 'height' => 0.1, 'ease' => 4 ),
		'foot'            => isset( $rs['foot'] ) ? $rs['foot'] : array( 'ease' => 0.5 ),
		'secondary_key'   => $letter ? '' : $rs['secondary_key'],
		'secondary_label' => $rs['secondary_label'],
		'ask_shoulders'   => (bool) $rs['ask_shoulders'],
		'bands'           => $rs['bands'],
		'age_rules'       => $rs['age_rules'],
		'stomach'         => $rs['stomach'],
		'shoulders'       => $rs['shoulders'],
		'fit'             => $rs['fit'],
		'length_pct'      => $rs['length_pct'],
		'primary_sizes'   => $rs['primary_sizes'],
		'secondary_sizes' => $rs['secondary_sizes'],
		'letters'         => $letters,
	);
}

/**
 * Keys of the option pictures (stage_option).
 */
function sfw_illustration_keys() {
	return array(
		'shoulders_narrow', 'shoulders_average', 'shoulders_broad',
		'stomach_flat', 'stomach_average', 'stomach_fuller',
		'fit_slim', 'fit_regular', 'fit_relaxed',
	);
}

/**
 * Illustration markup. A picture chosen in settings wins; then a theme file; then the built-in drawing.
 * Theme override: {theme}/mode-lagos-size-finder/svg/{name}.svg
 */
function sfw_get_illustrations() {
	$names = array(
		'shoulders-narrow', 'shoulders-average', 'shoulders-broad',
		'stomach-flat', 'stomach-average', 'stomach-fuller',
		'fit-slim', 'fit-regular', 'fit-relaxed',
	);
	$out    = array();
	$custom = sfw_get_settings();
	$custom = isset( $custom['images'] ) && is_array( $custom['images'] ) ? $custom['images'] : array();
	foreach ( $names as $n ) {
		$key = str_replace( '-', '_', $n );
		if ( ! empty( $custom[ $key ] ) ) {
			$url = wp_get_attachment_image_url( (int) $custom[ $key ], 'medium' );
			if ( $url ) {
				$out[ $key ] = '<img class="sfw-art-img" src="' . esc_url( $url ) . '" alt="" loading="lazy">';
				continue;
			}
		}
		$path  = SFW_DIR . 'assets/svg/' . $n . '.svg';
		$theme = get_stylesheet_directory() . '/mode-lagos-size-finder/svg/' . $n . '.svg';
		if ( file_exists( $theme ) ) {
			$path = $theme;
		}
		$svg = file_exists( $path ) ? file_get_contents( $path ) : ''; // phpcs:ignore WordPress.WP.AlternativeFunctions
		$out[ str_replace( '-', '_', $n ) ] = apply_filters( 'sfw_illustration', $svg, $n );
	}
	return $out;
}


/* ------------------------------------------------------------------ */
/* Size charts                                                        */
/* ------------------------------------------------------------------ */

/**
 * Starting point for a new chart (sample values; edit freely).
 */
function sfw_default_chart() {
	return array(
		'id'           => '',
		'name'         => 'New size chart',
		'title'        => 'Size guide',
		'apply_all'    => 0,
		'categories'   => array(),
		'table'        => array(
			array( 'Size', 'Waist', 'Length', 'Hem' ),
			array( '32', '32', '39', '20' ),
			array( '34', '34', '40', '21' ),
			array( '36', '36', '41', '23' ),
			array( '38', '38', '42', '25' ),
			array( '40', '40', '42', '25' ),
			array( '42', '42', '43', '26' ),
		),
		'match_col'    => 1,
		'image_id'     => 0,
		'measure_text' => '',
		'fit_label'    => '',
		'fit_pos'      => 0,
		'fit_ends'     => array( 'Small', 'Normal', 'Large' ),
		'note'         => '',
	);
}

/**
 * Parse a pasted table. One row per line; cells separated by a tab (pasted from
 * a spreadsheet), a pipe or a comma. The first line is the header row.
 * Also accepts an already-parsed array so sanitising twice is harmless.
 */
function sfw_parse_table( $input ) {
	$rows = array();
	if ( is_array( $input ) ) {
		foreach ( $input as $r ) {
			if ( is_array( $r ) ) {
				$rows[] = array_map( 'sanitize_text_field', array_map( 'strval', array_values( $r ) ) );
			}
		}
	} else {
		foreach ( preg_split( '/\r\n|\r|\n/', (string) $input ) as $line ) {
			if ( '' === trim( $line ) ) {
				continue;
			}
			if ( false !== strpos( $line, "\t" ) ) {
				$cells = explode( "\t", $line );
			} elseif ( false !== strpos( $line, '|' ) ) {
				$cells = explode( '|', $line );
			} else {
				$cells = explode( ',', $line );
			}
			$rows[] = array_map( 'sanitize_text_field', array_map( 'trim', $cells ) );
		}
	}
	$rows = array_slice( $rows, 0, 61 );
	$cols = 0;
	foreach ( $rows as $r ) {
		$cols = max( $cols, count( $r ) );
	}
	$cols = min( $cols, 12 );
	foreach ( $rows as $k => $r ) {
		$r          = array_slice( $r, 0, $cols );
		$rows[ $k ] = array_pad( $r, $cols, '' );
	}
	return array_values( $rows );
}

function sfw_table_to_text( $rows ) {
	$lines = array();
	foreach ( (array) $rows as $r ) {
		$lines[] = implode( ' | ', (array) $r );
	}
	return implode( "\n", $lines );
}

/**
 * Turn product category names into term IDs (used by chart imports).
 * Names that do not exist are collected in $missing.
 */
function sfw_category_ids_by_name( $names, &$missing = array() ) {
	$ids = array();
	foreach ( (array) $names as $name ) {
		$name = sanitize_text_field( $name );
		if ( '' === $name ) {
			continue;
		}
		$t = get_term_by( 'name', $name, 'product_cat' );
		if ( ! $t || is_wp_error( $t ) ) {
			$t = get_term_by( 'slug', sanitize_title( $name ), 'product_cat' );
		}
		if ( $t && ! is_wp_error( $t ) ) {
			$ids[] = (int) $t->term_id;
		} else {
			$missing[] = $name;
		}
	}
	return $ids;
}

function sfw_get_charts() {
	$charts = get_option( 'sfw_charts', array() );
	return is_array( $charts ) ? array_values( $charts ) : array();
}

function sfw_sanitize_charts( $input ) {
	if ( ! is_array( $input ) ) {
		return array();
	}
	$out  = array();
	$used = array();
	$def  = sfw_default_chart();

	foreach ( $input as $c ) {
		if ( ! is_array( $c ) ) {
			continue;
		}
		$id = isset( $c['id'] ) ? sanitize_key( $c['id'] ) : '';
		if ( '' === $id || in_array( $id, $used, true ) ) {
			$id = 'ch' . strtolower( wp_generate_password( 6, false ) );
		}
		$used[] = $id;

		if ( ! empty( $c['category_names'] ) && function_exists( 'get_term_by' ) ) {
			$c['categories'] = array_merge( isset( $c['categories'] ) ? (array) $c['categories'] : array(), sfw_category_ids_by_name( $c['category_names'] ) );
		}
		$name  = isset( $c['name'] ) ? sanitize_text_field( $c['name'] ) : '';
		$table = sfw_parse_table( isset( $c['table'] ) ? $c['table'] : array() );
		$cols  = $table ? count( $table[0] ) : 0;
		$ends  = isset( $c['fit_ends'] ) ? array_values( (array) $c['fit_ends'] ) : $def['fit_ends'];
		$ends  = array_pad( array_map( 'sanitize_text_field', array_map( 'strval', array_slice( $ends, 0, 3 ) ) ), 3, '' );

		$out[] = array(
			'id'           => $id,
			'name'         => '' !== $name ? $name : 'Size chart',
			'title'        => isset( $c['title'] ) ? sanitize_text_field( $c['title'] ) : '',
			'apply_all'    => empty( $c['apply_all'] ) ? 0 : 1,
			'categories'   => isset( $c['categories'] ) ? array_values( array_filter( array_map( 'absint', (array) $c['categories'] ) ) ) : array(),
			'table'        => $table,
			'match_col'    => isset( $c['match_col'] ) ? max( 0, min( $cols, absint( $c['match_col'] ) ) ) : 0,
			'image_id'     => isset( $c['image_id'] ) ? absint( $c['image_id'] ) : 0,
			'measure_text' => isset( $c['measure_text'] ) ? wp_kses_post( $c['measure_text'] ) : '',
			'fit_label'    => isset( $c['fit_label'] ) ? sanitize_text_field( $c['fit_label'] ) : '',
			'fit_pos'      => isset( $c['fit_pos'] ) ? max( 0, min( 5, absint( $c['fit_pos'] ) ) ) : 0,
			'fit_ends'     => $ends,
			'note'         => isset( $c['note'] ) ? sanitize_text_field( $c['note'] ) : '',
		);
	}
	return $out;
}

/**
 * Which chart applies to a product: product override, then category (including
 * parent categories), then any chart marked "all products".
 */
function sfw_resolve_chart( $product_id ) {
	$override = get_post_meta( $product_id, '_sfw_chart', true );
	if ( 'none' === $override ) {
		return null;
	}
	$charts = sfw_get_charts();
	if ( $override ) {
		foreach ( $charts as $c ) {
			if ( (string) $c['id'] === (string) $override ) {
				return $c;
			}
		}
	}
	$cats = wp_get_post_terms( $product_id, 'product_cat', array( 'fields' => 'ids' ) );
	$cats = is_wp_error( $cats ) ? array() : $cats;
	$all  = $cats;
	foreach ( $cats as $cid ) {
		$all = array_merge( $all, get_ancestors( $cid, 'product_cat', 'taxonomy' ) );
	}
	$all = array_unique( array_map( 'intval', $all ) );
	foreach ( $charts as $c ) {
		if ( ! empty( $c['categories'] ) && array_intersect( array_map( 'intval', $c['categories'] ), $all ) ) {
			return $c;
		}
	}
	foreach ( $charts as $c ) {
		if ( ! empty( $c['apply_all'] ) ) {
			return $c;
		}
	}
	return null;
}

/**
 * The slice of a chart the browser needs.
 */
function sfw_chart_for_js( $c, $texts ) {
	$img = $c['image_id'] ? wp_get_attachment_image_url( $c['image_id'], 'large' ) : '';
	$alt = $c['image_id'] ? get_post_meta( $c['image_id'], '_wp_attachment_image_alt', true ) : '';
	return array(
		'title'   => '' !== $c['title'] ? $c['title'] : $texts['guide_title'],
		'rows'    => $c['table'],
		'match'   => (int) $c['match_col'] - 1,
		'image'   => $img ? esc_url_raw( $img ) : '',
		'alt'     => (string) $alt,
		'measure' => '' !== trim( $c['measure_text'] ) ? wpautop( wp_kses_post( $c['measure_text'] ) ) : '',
		'fit'     => $c['fit_pos'] > 0 ? array( 'label' => $c['fit_label'], 'pos' => (int) $c['fit_pos'], 'ends' => $c['fit_ends'] ) : null,
		'note'    => $c['note'],
	);
}
