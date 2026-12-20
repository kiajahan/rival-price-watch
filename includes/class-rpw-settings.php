<?php
/**
 * Plugin settings.
 *
 * @package RivalPriceWatch
 */

defined( 'ABSPATH' ) || exit;

/**
 * Settings stored in the rpw_settings option.
 */
class RPW_Settings {

	const OPTION = 'rpw_settings';

	/**
	 * Defaults.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'frequency'      => 'daily',
			'alerts'         => 1,
			'confirmed_only' => 0,
			'alert_email'    => get_option( 'admin_email' ),
			'alert_percent'  => 0,
			'delay'          => 3,
			'keep_days'      => 180,
		);
	}

	/**
	 * Get one setting or all.
	 *
	 * @param string|null $key Key.
	 * @return mixed
	 */
	public static function get( $key = null ) {
		$all = wp_parse_args( (array) get_option( self::OPTION, array() ), self::defaults() );
		if ( null === $key ) {
			return $all;
		}
		return isset( $all[ $key ] ) ? $all[ $key ] : null;
	}

	/**
	 * Allowed check frequencies.
	 *
	 * @return array<string, string>
	 */
	public static function frequencies() {
		return array(
			'twicedaily' => __( 'Twice a day', 'rival-price-watch' ),
			'daily'      => __( 'Once a day', 'rival-price-watch' ),
			'weekly'     => __( 'Once a week', 'rival-price-watch' ),
			'manual'     => __( 'Only when I click "Check now"', 'rival-price-watch' ),
		);
	}

	/**
	 * Clean submitted settings.
	 *
	 * @param mixed $input Raw input.
	 * @return array
	 */
	public static function sanitize( $input ) {
		$input = is_array( $input ) ? $input : array();
		$out   = self::defaults();

		$freq                  = isset( $input['frequency'] ) ? sanitize_key( $input['frequency'] ) : 'daily';
		$out['frequency']      = array_key_exists( $freq, self::frequencies() ) ? $freq : 'daily';
		$out['confirmed_only'] = empty( $input['confirmed_only'] ) ? 0 : 1;
		$out['alerts']         = empty( $input['alerts'] ) ? 0 : 1;

		// A mistyped address is not silently replaced: keep the previous one and say so.
		$typed = isset( $input['alert_email'] ) ? trim( (string) $input['alert_email'] ) : '';
		$email = sanitize_email( $typed );
		if ( is_email( $email ) ) {
			$out['alert_email'] = $email;
		} else {
			$old                = get_option( self::OPTION );
			$out['alert_email'] = is_array( $old ) && ! empty( $old['alert_email'] ) && is_email( $old['alert_email'] ) ? $old['alert_email'] : get_option( 'admin_email' );
			if ( '' !== $typed && function_exists( 'add_settings_error' ) ) {
				/* translators: 1: the address that was typed, 2: the address that is kept. */
				add_settings_error( self::OPTION, 'rpw_alert_email', sprintf( __( '"%1$s" is not a valid email address. Alerts still go to %2$s.', 'rival-price-watch' ), $typed, $out['alert_email'] ) );
			}
		}

		// Only alert when the rival is at least this many percent cheaper (0 = any difference).
		$percent              = isset( $input['alert_percent'] ) ? (float) str_replace( ',', '.', (string) $input['alert_percent'] ) : 0;
		$out['alert_percent'] = min( 90, max( 0, round( $percent, 2 ) ) );

		$out['delay']     = isset( $input['delay'] ) ? min( 30, max( 1, (int) $input['delay'] ) ) : 3;
		$out['keep_days'] = isset( $input['keep_days'] ) ? min( 3650, max( 7, (int) $input['keep_days'] ) ) : 180;

		return $out;
	}

	/**
	 * Your own price for a product in other currencies (markets), e.g. ['USD' => 79, 'EUR' => 72].
	 * The shop currency always uses the normal WooCommerce price.
	 *
	 * @param int $product_id Product ID.
	 * @return array<string, float>
	 */
	public static function market_prices( $product_id ) {
		return self::clean_market_prices( get_post_meta( $product_id, '_rpw_market_prices', true ) );
	}

	/** Accept a currency alone or a currency scoped to a variation or watch. */
	public static function market_key( $key ) {
		if ( ! preg_match( '/^([a-z]{3})(?::([1-9][0-9]*|w[a-f0-9]{32}))?$/iD', (string) $key, $parts ) ) {
			return '';
		}
		return strtoupper( $parts[1] ) . ( isset( $parts[2] ) ? ':' . strtolower( $parts[2] ) : '' );
	}

	/**
	 * Tidy a stored list of market prices.
	 *
	 * @param mixed $prices Stored value.
	 * @return array<string, float>
	 */
	public static function clean_market_prices( $prices ) {
		$out = array();
		foreach ( is_array( $prices ) ? $prices : array() as $cur => $price ) {
			$key = self::market_key( $cur );
			if ( '' !== $key && is_numeric( $price ) && (float) $price > 0 ) {
				$out[ $key ] = (float) $price;
			}
		}

		return $out;
	}

	/**
	 * Competitor links of a product.
	 *
	 * @param int $product_id Product ID.
	 * @return array<int, array{url: string, label: string, factor: float, currency: string, match: string, mode: string, watch_id: string, variation_id: int}>
	 */
	public static function links( $product_id ) {
		return self::clean_links( get_post_meta( $product_id, '_rpw_links', true ) );
	}

	/**
	 * Tidy a stored list of links.
	 *
	 * @param mixed $links Stored value.
	 * @return array<int, array{url: string, label: string, factor: float, currency: string, match: string, mode: string, watch_id: string, variation_id: int}>
	 */
	public static function clean_links( $links ) {
		if ( ! is_array( $links ) ) {
			return array();
		}
		$out = array();
		foreach ( $links as $l ) {
			if ( empty( $l['url'] ) ) {
				continue;
			}
			$out[] = array(
				'watch_id'      => isset( $l['watch_id'] ) && preg_match( '/^[a-f0-9]{32}$/D', (string) $l['watch_id'] ) ? $l['watch_id'] : '',
				'variation_id'  => max( 0, (int) ( $l['variation_id'] ?? 0 ) ),
				'url'           => (string) $l['url'],
				'label'         => isset( $l['label'] ) ? (string) $l['label'] : '',
				'factor'        => isset( $l['factor'] ) && (float) $l['factor'] > 0 ? (float) $l['factor'] : 1.0,
				'currency'      => isset( $l['currency'] ) ? (string) $l['currency'] : '',
				'match'         => isset( $l['match'] ) ? (string) $l['match'] : '',
				'mode'          => isset( $l['mode'] ) && 'id' === $l['mode'] ? 'id' : 'words',
			);
		}
		return $out;
	}

	/**
	 * Load local variations for all requested parents in one query. Disabled
	 * children still identify variable parents, but cannot supply a price.
	 *
	 * @param int[] $parents Product IDs.
	 * @return array Indexed by parent and then variation ID.
	 */
	public static function variations( array $parents ) {
		global $wpdb;
		if ( ! $parents ) {
			return array();
		}
		$placeholders = implode( ',', array_fill( 0, count( $parents ), '%d' ) );
		// $placeholders is one %d per parent ID, so every value still goes through prepare().
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT v.ID, v.post_parent, v.post_title, v.post_status, pm.meta_key, pm.meta_value
				FROM {$wpdb->posts} v LEFT JOIN {$wpdb->postmeta} pm ON pm.post_id = v.ID
				AND pm.meta_key IN ('_price','_sku','_global_unique_id')
				WHERE v.post_type = 'product_variation' AND v.post_parent IN ($placeholders)
				ORDER BY v.menu_order, v.ID",
				array_values( $parents )
			)
		);
		// phpcs:enable
		if ( null === $rows ) {
			// A failed lookup must not silently compare against the parent.
			return array_fill_keys( $parents, array() );
		}
		$out = array();
		foreach ( $rows as $row ) {
			$pid = (int) $row->post_parent;
			$id  = (int) $row->ID;
			if ( ! isset( $out[ $pid ] ) ) {
				$out[ $pid ] = array();
			}
			if ( 'publish' !== $row->post_status ) {
				continue;
			}
			$out[ $pid ][ $id ]['name'] = $row->post_title;
			if ( $row->meta_key ) {
				$out[ $pid ][ $id ][ $row->meta_key ] = $row->meta_value;
			}
		}
		return $out;
	}

	/**
	 * Annotate watches for comparison only. Never persist a price snapshot in
	 * the link. An explicit selection wins, otherwise only one exact code is safe.
	 *
	 * @param array      $links    Saved watches.
	 * @param array|null $children Published variations, null for a simple product.
	 * @return array
	 */
	public static function resolve_variations( array $links, $children ) {
		foreach ( $links as &$link ) {
			$id = (int) ( $link['variation_id'] ?? 0 );
			if ( ! $id ) {
				$hint = RPW_Extractor::fold( $link['match'] ?? '' );
				if ( null === $children || '' === $hint ) {
					continue;
				}
				$matches = array();
				foreach ( $children as $child_id => $child ) {
					if ( RPW_Extractor::fold( $child['_sku'] ?? '' ) === $hint
						|| RPW_Extractor::fold( $child['_global_unique_id'] ?? '' ) === $hint ) {
						$matches[] = $child_id;
					}
				}
				$id = 1 === count( $matches ) ? $matches[0] : 0;
			}
			$child = $children[ $id ] ?? null;
			if ( ! $child || (float) ( $child['_price'] ?? 0 ) <= 0 ) {
				$link['unresolved'] = true;
				continue;
			}
			$link['local_id']    = $id;
			$link['local_price'] = (float) $child['_price'];
			$link['local_label'] = self::variation_label( $id, $child );
		}
		unset( $link );
		return $links;
	}

	/** Display the local code and ID even when two variation names coincide. */
	public static function variation_label( $id, array $child ) {
		return '#' . $id . ' · ' . ( ! empty( $child['_sku'] ) ? $child['_sku'] : $child['name'] );
	}

	/** Get the same comparison data used by the bulk overview for one product. */
	public static function comparison_links( $product_id ) {
		$links = self::links( $product_id );
		foreach ( $links as $link ) {
			if ( $link['variation_id'] || '' !== $link['match'] ) {
				$children = self::variations( array( $product_id ) );
				return self::resolve_variations( $links, $children[ $product_id ] ?? null );
			}
		}
		return $links;
	}

	/**
	 * Short name for a link: its label, or the site name from the URL.
	 *
	 * @param array $link Link.
	 * @return string
	 */
	public static function link_name( array $link ) {
		$name = $link['label'];
		if ( '' === $name ) {
			$host = wp_parse_url( $link['url'], PHP_URL_HOST );
			$name = $host ? preg_replace( '/^www\./', '', $host ) : $link['url'];
		}
		return '' !== ( $link['match'] ?? '' ) ? $name . ' · ' . $link['match'] : $name;
	}
}
