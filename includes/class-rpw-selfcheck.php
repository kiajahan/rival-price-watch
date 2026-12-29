<?php
/**
 * Self-check: read your own product pages the way search engines and
 * price-comparison sites do, and report product data that is missing or wrong.
 *
 * Only pages of this site are read, never another site.
 *
 * @package RivalPriceWatch
 */

defined( 'ABSPATH' ) || exit;

/**
 * Checks the structured product data on the shop's own product pages.
 */
class RPW_Selfcheck {

	/** Post meta holding the latest result of a product. */
	const META = '_rpw_selfcheck';

	/** Option holding when the last full check started and finished. */
	const RUN_OPTION = 'rpw_selfcheck_run';

	/** Problem levels, worst first. */
	const LEVELS = array( 'error', 'warn', 'info' );

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'wp_ajax_rpw_selfcheck_ids', array( __CLASS__, 'ajax_ids' ) );
		add_action( 'wp_ajax_rpw_selfcheck_one', array( __CLASS__, 'ajax_one' ) );
	}

	// ------------------------------------------------------------------
	// Pure analysis (no WordPress needed; covered by tests/test-selfcheck.php).
	// ------------------------------------------------------------------

	/**
	 * Compare the product data published on a page with what the shop knows.
	 *
	 * @param string $html   The page HTML.
	 * @param array  $expect What the shop knows about the product:
	 *                       currency  (string) shop currency code,
	 *                       prices    (float[]) accepted exact prices (with and without tax),
	 *                       min, max  (float|null) accepted range (grouped products),
	 *                       decimals  (int) price decimals,
	 *                       in_stock  (bool) stock status in the shop,
	 *                       name, sku (string) product name and SKU.
	 * @return array{issues: array, found: array} issues: list of [code, level, args].
	 */
	public static function analyze( $html, array $expect ) {
		$expect = array_merge(
			array(
				'currency' => '',
				'prices'   => array(),
				'min'      => null,
				'max'      => null,
				'decimals' => 2,
				'in_stock' => true,
				'name'     => '',
				'sku'      => '',
			),
			$expect
		);
		$issues = array();
		$scan   = self::scan_jsonld( (string) $html );
		$found  = RPW_Extractor::extract( (string) $html, '', '', 'words', true ); // Strict: search engines do not repair broken data.
		$shop   = strtoupper( (string) $expect['currency'] );
		$priced = ! empty( $expect['prices'] ) || null !== $expect['min'];

		if ( $scan['broken'] > 0 ) {
			$issues[] = array( 'broken_jsonld', 'warn', array( $scan['broken'] ) );
		}

		if ( null === $found['price'] ) {
			if ( ! $scan['products'] ) {
				$issues[] = array( 'no_data', 'error', array() );
			} elseif ( $priced ) {
				$issues[] = array( 'no_price', 'error', array() );
			}
			return array(
				'issues' => $issues,
				'found'  => self::found_summary( $found ),
			);
		}

		if ( 0 !== strpos( $found['source'], 'json-ld' ) ) {
			$issues[] = array( 'not_jsonld', 'info', array( $found['source'] ) );
		}

		// A different SKU and name together are evidence of an unrelated item.
		if ( ! empty( $found['offer_sku'] ) && '' !== $expect['sku'] && '' !== $expect['name'] && '' !== $found['name']
			&& self::fold( $found['offer_sku'] ) !== self::fold( $expect['sku'] )
			&& self::fold( $found['name'] ) !== self::fold( $expect['name'] )
			&& empty( $expect['has_children'] ) ) {
			$issues[] = array( 'wrong_item', 'warn', array() );
		}

		// Currency. The extractor reads the unit printed on the page for rial/toman;
		// "+unit-from-page" means the product data said something else.
		$data_cur = self::first_currency( $html, $found );
		$page_cur = RPW_Currency::normalize( $found['currency'] );
		if ( false !== strpos( $found['source'], '+unit-from-page' ) ) {
			$issues[] = array( 'unit_label', 'error', array( null === $data_cur ? '' : $data_cur, (string) $page_cur ) );
		} elseif ( null === $page_cur ) {
			$issues[] = array( 'no_currency', 'error', array( $shop ) );
		}

		// Price: compared only when the currency is the shop's, or rial/toman (×10).
		$price = (float) $found['price'];
		if ( null !== $page_cur && $page_cur !== $shop ) {
			$pair = array( $page_cur, $shop );
			sort( $pair );
			if ( array( 'IRR', 'IRT' ) === $pair ) {
				$price = 'IRR' === $page_cur ? $price / 10 : $price * 10;
			} else {
				$price = null;
			}
			$issues[] = array( 'wrong_currency', 'error', array( $page_cur, $shop ) );
		}
		if ( null !== $price && $priced && ! self::price_ok( $price, $expect ) ) {
			$issues[] = array( 'price_mismatch', 'error', array( (float) $found['price'], (string) $page_cur, self::expected_text( $expect ) ) );
		}

		// The same product published more than once with different prices.
		// Copies whose prices are all valid for this product (variants of a ProductGroup,
		// with and without tax) are fine.
		$dupes = self::duplicate_prices( $scan['candidates'], $expect );
		if ( count( $dupes ) > 1 ) {
			$wrong = 0;
			foreach ( array_keys( $dupes ) as $p ) {
				if ( ! $priced || ! self::price_ok( (float) $p, $expect ) ) {
					++$wrong;
				}
			}
			if ( $wrong ) {
				$issues[] = array( 'duplicate', 'warn', array( count( $dupes ) ) );
			}
		}

		if ( null === $found['in_stock'] ) {
			$issues[] = array( 'no_stock', 'info', array() );
		} elseif ( (bool) $found['in_stock'] !== (bool) $expect['in_stock'] ) {
			$issues[] = array( 'stock_mismatch', 'warn', array( (bool) $found['in_stock'] ) );
		}

		if ( '' === $found['sku'] ) {
			$issues[] = array( 'no_identifier', 'info', array() );
		}

		return array(
			'issues' => $issues,
			'found'  => self::found_summary( $found ),
		);
	}

	/**
	 * Worst level among the issues: 'error', 'warn' or 'ok' (info only counts as ok).
	 *
	 * @param array $issues Issues from analyze().
	 * @return string
	 */
	public static function status( array $issues ) {
		$levels = array_column( $issues, 1 );
		if ( in_array( 'error', $levels, true ) ) {
			return 'error';
		}
		if ( in_array( 'warn', $levels, true ) ) {
			return 'warn';
		}
		return 'ok';
	}

	/**
	 * JSON-LD blocks on the page: how many cannot be read, how many describe a
	 * product (with or without a price), and every priced offer.
	 *
	 * @param string $html Page HTML.
	 * @return array{blocks: int, broken: int, products: int, candidates: array}
	 */
	public static function scan_jsonld( $html ) {
		$blocks = RPW_Extractor::jsonld_blocks( $html, true );
		$out    = array(
			'blocks'     => count( $blocks ),
			'broken'     => 0,
			'products'   => 0,
			'candidates' => RPW_Extractor::jsonld_candidates( $html, true ),
		);
		foreach ( $blocks as $data ) {
			if ( null === $data ) {
				++$out['broken'];
			} else {
				$out['products'] += self::count_products( $data, 0 );
			}
		}
		return $out;
	}

	/**
	 * Count Product nodes in decoded JSON-LD.
	 *
	 * @param mixed $data  Decoded JSON.
	 * @param int   $depth Depth.
	 * @return int
	 */
	private static function count_products( $data, $depth ) {
		if ( ! is_array( $data ) || $depth > 8 ) {
			return 0;
		}
		$n = RPW_Extractor::is_product( $data ) ? 1 : 0;
		foreach ( $data as $v ) {
			if ( is_array( $v ) ) {
				$n += self::count_products( $v, $depth + 1 );
			}
		}
		return $n;
	}

	/**
	 * The currency stated in the product data itself (before the unit printed
	 * on the page was taken into account).
	 *
	 * @param string $html  Page HTML.
	 * @param array  $found Extractor result.
	 * @return string|null
	 */
	private static function first_currency( $html, array $found ) {
		if ( false === strpos( $found['source'], '+unit-from-page' ) ) {
			return RPW_Currency::normalize( $found['currency'] );
		}
		foreach ( RPW_Extractor::jsonld_candidates( $html, true ) as $c ) {
			if ( 0 === $c['group'] && null !== $c['currency'] ) {
				return RPW_Currency::normalize( $c['currency'] );
			}
		}
		return null;
	}

	/**
	 * Is the published price one the shop could show for this product?
	 *
	 * @param float $price  Price in the shop currency.
	 * @param array $expect See analyze().
	 * @return bool
	 */
	public static function price_ok( $price, array $expect ) {
		$step = pow( 10, -max( 0, (int) $expect['decimals'] ) ) / 2 + 1e-9;
		foreach ( (array) $expect['prices'] as $p ) {
			if ( abs( (float) $p - $price ) < $step ) {
				return true;
			}
		}
		if ( null !== $expect['min'] && null !== $expect['max'] ) {
			return $price > (float) $expect['min'] - $step && $price < (float) $expect['max'] + $step;
		}
		return false;
	}

	/**
	 * The expected price as plain text, for the report.
	 *
	 * @param array $expect See analyze().
	 * @return string
	 */
	private static function expected_text( array $expect ) {
		$d = max( 0, (int) $expect['decimals'] );
		if ( null !== $expect['min'] && null !== $expect['max'] && (float) $expect['min'] !== (float) $expect['max'] ) {
			return number_format( (float) $expect['min'], $d, '.', ',' ) . ' – ' . number_format( (float) $expect['max'], $d, '.', ',' );
		}
		$list = array();
		foreach ( (array) $expect['prices'] as $p ) {
			$list[ number_format( (float) $p, $d, '.', ',' ) ] = true;
		}
		if ( ! $list && null !== $expect['min'] ) {
			$list[ number_format( (float) $expect['min'], $d, '.', ',' ) ] = true;
		}
		// Keep the report compact for products with many different variation prices.
		$values = array_keys( $list );
		return implode( ' / ', array_slice( $values, 0, 5 ) ) . ( count( $values ) > 5 ? ' …' : '' );
	}

	/**
	 * Lowest price of each JSON-LD product that looks like this same product
	 * (same SKU or same name). Two or more different values mean the page
	 * publishes the product twice with different prices (often a theme or SEO
	 * plugin adding its own copy).
	 *
	 * @param array $candidates Offers from RPW_Extractor::jsonld_candidates().
	 * @param array $expect     See analyze().
	 * @return array<string, true> Distinct lowest prices.
	 */
	private static function duplicate_prices( array $candidates, array $expect ) {
		$name   = self::fold( $expect['name'] );
		$sku    = self::fold( $expect['sku'] );
		$groups = array();
		foreach ( $candidates as $c ) {
			$same = ( '' !== $sku && self::fold( $c['sku'] ) === $sku )
				|| ( '' !== $name && self::fold( $c['name'] ) === $name );
			if ( ! $same ) {
				continue;
			}
			$g = $c['group'];
			if ( ! isset( $groups[ $g ] ) || $c['price'] < $groups[ $g ] ) {
				$groups[ $g ] = $c['price'];
			}
		}
		$distinct = array();
		foreach ( $groups as $p ) {
			$distinct[ (string) round( $p, 4 ) ] = true;
		}
		return count( $groups ) > 1 ? $distinct : array();
	}

	/**
	 * Lower-case, trimmed, single-spaced text.
	 *
	 * @param string $s Text.
	 * @return string
	 */
	private static function fold( $s ) {
		$s = trim( (string) preg_replace( '/\s+/u', ' ', html_entity_decode( (string) $s, ENT_QUOTES, 'UTF-8' ) ) );
		return function_exists( 'mb_strtolower' ) ? mb_strtolower( $s, 'UTF-8' ) : strtolower( $s );
	}

	/**
	 * The parts of an extractor result that are kept with a check.
	 *
	 * @param array $found Extractor result.
	 * @return array
	 */
	private static function found_summary( array $found ) {
		return array(
			'price'    => $found['price'],
			'currency' => $found['currency'],
			'in_stock' => $found['in_stock'],
			'source'   => $found['source'],
		);
	}

	// ------------------------------------------------------------------
	// WordPress side.
	// ------------------------------------------------------------------

	/**
	 * What the shop knows about a product, for analyze().
	 *
	 * @param WC_Product $product Product.
	 * @return array
	 */
	public static function expect( $product ) {
		$prices = array();
		$min    = null;
		$max    = null;
		if ( $product->is_type( 'variable' ) ) {
			$all = array();
			foreach ( array( false, true ) as $display ) {
				$vp = $product->get_variation_prices( $display );
				if ( ! empty( $vp['price'] ) ) {
					$all = array_merge( $all, array_map( 'floatval', $vp['price'] ) );
				}
			}
			// Validate against real variation prices, including both display modes.
			$prices = $all;
		} elseif ( $product->is_type( 'grouped' ) ) {
			// WooCommerce publishes the lowest child price (regular or sale, with or without tax).
			$all = array();
			foreach ( array_filter( array_map( 'wc_get_product', $product->get_children() ) ) as $child ) {
				foreach ( array( $child->get_price(), $child->get_regular_price(), $child->get_sale_price() ) as $p ) {
					if ( '' !== (string) $p ) {
						$all[] = (float) $p;
						$all[] = (float) wc_get_price_including_tax( $child, array( 'price' => $p ) );
						$all[] = (float) wc_get_price_excluding_tax( $child, array( 'price' => $p ) );
					}
				}
			}
			if ( $all ) {
				$min = min( $all );
				$max = max( $all );
			}
		} elseif ( '' !== (string) $product->get_price() ) {
			$prices[] = (float) $product->get_price();
			$prices[] = (float) wc_get_price_to_display( $product );
			$prices[] = (float) wc_get_price_including_tax( $product );
			$prices[] = (float) wc_get_price_excluding_tax( $product );
		}
		return array(
			'has_children' => $product->is_type( 'variable' ) || $product->is_type( 'grouped' ),
			'currency' => RPW_Currency::shop(),
			'prices'   => array_values( array_unique( $prices ) ),
			'min'      => $min,
			'max'      => $max,
			'decimals' => wc_get_price_decimals(),
			'in_stock' => 'instock' === $product->get_stock_status(),
			'name'     => $product->get_name(),
			'sku'      => (string) $product->get_sku(),
		);
	}

	/**
	 * Products that visitors can see: published, no password, visible in the catalogue or search.
	 *
	 * @return int[]
	 */
	public static function product_ids() {
		$ids = get_posts(
			array(
				'post_type'        => 'product',
				'lang'             => '', // Every language, see RPW_Checker::watched_products().
				'post_status'      => 'publish',
				'has_password'     => false,
				'fields'           => 'ids',
				'posts_per_page'   => -1,
				'orderby'          => 'ID',
				'order'            => 'ASC',
				'no_found_rows'    => true,
				'tax_query'        => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
					array(
						'taxonomy' => 'product_visibility',
						'field'    => 'name',
						'terms'    => array( 'exclude-from-catalog', 'exclude-from-search' ),
						'operator' => 'AND',
					),
				),
			)
		);
		// The tax query above finds the hidden ones; everything else is visible.
		$hidden = array_map( 'intval', $ids );
		$all    = get_posts(
			array(
				'post_type'        => 'product',
				'lang'             => '', // Every language, see RPW_Checker::watched_products().
				'post_status'      => 'publish',
				'has_password'     => false,
				'fields'           => 'ids',
				'posts_per_page'   => -1,
				'orderby'          => 'ID',
				'order'            => 'ASC',
				'no_found_rows'    => true,
			)
		);
		return array_values( array_diff( array_map( 'intval', $all ), $hidden ) );
	}

	/**
	 * Read one product page of this site and store the result.
	 *
	 * @param int $pid Product ID.
	 * @return array|null The stored result, or null when the product cannot be checked.
	 */
	public static function check( $pid ) {
		$product = wc_get_product( $pid );
		if ( ! $product || 'publish' !== $product->get_status() ) {
			return null;
		}
		$url  = get_permalink( $pid );
		$args = array(
			'timeout'             => 15,
			'redirection'         => 3,
			'limit_response_size' => 10 * MB_IN_BYTES,
			'user-agent'          => sprintf( 'Mozilla/5.0 (compatible; RivalPriceWatch/%s)', RPW_VERSION ),
			'headers'             => array( 'Accept' => 'text/html,application/xhtml+xml' ),
		);
		/**
		 * Filter the HTTP request arguments used to read one of your own product pages.
		 *
		 * @param array $args wp_remote_get() arguments.
		 * @param int   $pid  Product ID.
		 */
		$args     = apply_filters( 'rpw_selfcheck_request_args', $args, $pid );
		$response = wp_safe_remote_get( $url, $args );

		$result = array(
			'time'   => time(),
			'url'    => $url,
			'issues' => array(),
			'found'  => null,
		);
		if ( is_wp_error( $response ) ) {
			$result['issues'][] = array( 'fetch', 'error', array( $response->get_error_message() ) );
		} else {
			$code = (int) wp_remote_retrieve_response_code( $response );
			if ( 200 !== $code ) {
				$result['issues'][] = array( 'http', 'error', array( $code ) );
			} else {
				$a                = self::analyze( RPW_Extractor::declare_charset( wp_remote_retrieve_body( $response ), wp_remote_retrieve_header( $response, 'content-type' ) ), self::expect( $product ) );
				$result['issues'] = $a['issues'];
				$result['found']  = $a['found'];
			}
		}
		$result['status'] = self::status( $result['issues'] );
		update_post_meta( $pid, self::META, $result );
		return $result;
	}

	/**
	 * Text of one issue, for people.
	 *
	 * @param array $issue [code, level, args].
	 * @return string
	 */
	public static function message( array $issue ) {
		list( $code, , $a ) = array_pad( $issue, 3, array() );
		$a                  = (array) $a;
		switch ( $code ) {
			case 'fetch':
				/* translators: %s: error message. */
				return sprintf( __( 'The page could not be read: %s. If this keeps happening, open Tools → Site Health: your server may not be able to reach its own address (the "loopback request" test).', 'rival-price-watch' ), (string) ( $a[0] ?? '' ) );
			case 'http':
				$code = (int) ( $a[0] ?? 0 );
				if ( in_array( $code, array( 403, 429, 503 ), true ) ) {
					/* translators: %d: HTTP status code. */
					return sprintf( __( 'The page answered with HTTP %d. A firewall or security plugin on your site may be blocking automatic requests; if so, search engines may be blocked too. Check its settings or the page in a private browser window.', 'rival-price-watch' ), $code );
				}
				/* translators: %d: HTTP status code. */
				return sprintf( __( 'The page answered with HTTP %d, so visitors and search engines may not see it either.', 'rival-price-watch' ), $code );
			case 'wrong_item':
				return __( 'Both the product name and SKU differ from WooCommerce. Verify the product before comparing prices.', 'rival-price-watch' );
			case 'no_data':
				return __( 'No product data found on the page. Search engines and price-comparison sites cannot read the price. A maintenance or "coming soon" page, or a theme that removes WooCommerce\'s product data, can cause this.', 'rival-price-watch' );
			case 'no_price':
				return __( 'The page describes the product, but its product data has no price.', 'rival-price-watch' );
			case 'no_currency':
				/* translators: %s: shop currency code. */
				return sprintf( __( 'The product data has a price but no currency (it should say %s).', 'rival-price-watch' ), (string) ( $a[0] ?? '' ) );
			case 'unit_label':
				return sprintf(
					/* translators: 1: currency in the product data (or "none"), 2: unit shown on the page. */
					__( 'The product data says the currency is %1$s, but the page shows the price in %2$s. Sites that read the data may show a price 10 times too high or too low.', 'rival-price-watch' ),
					'' !== (string) ( $a[0] ?? '' ) ? (string) $a[0] : __( 'none', 'rival-price-watch' ),
					(string) ( $a[1] ?? '' )
				);
			case 'wrong_currency':
				/* translators: 1: currency in the product data, 2: shop currency. */
				return sprintf( __( 'The product data says %1$s, but your shop sells in %2$s.', 'rival-price-watch' ), (string) ( $a[0] ?? '' ), (string) ( $a[1] ?? '' ) );
			case 'price_mismatch':
				return sprintf(
					/* translators: 1: price in the product data, 2: the price set in WooCommerce. */
					__( 'The product data says %1$s, but the price in WooCommerce is %2$s. A page cache or an SEO plugin may be showing an old price.', 'rival-price-watch' ),
					RPW_Checker::plain_price( (float) ( $a[0] ?? 0 ), (string) ( $a[1] ?? '' ) ),
					(string) ( $a[2] ?? '' )
				);
			case 'duplicate':
				/* translators: %d: number of different prices. */
				return sprintf( __( 'The page publishes this product more than once, with %d different prices. Often a theme or SEO plugin adds a second copy of the product data.', 'rival-price-watch' ), (int) ( $a[0] ?? 0 ) );
			case 'stock_mismatch':
				return ! empty( $a[0] )
					? __( 'The product data says "in stock", but the product is out of stock in WooCommerce.', 'rival-price-watch' )
					: __( 'The product data says "out of stock", but the product is in stock in WooCommerce.', 'rival-price-watch' );
			case 'broken_jsonld':
				/* translators: %d: number of broken blocks. */
				return sprintf( __( '%d block(s) of structured data on the page are not valid JSON, so most sites that read structured data will ignore them.', 'rival-price-watch' ), (int) ( $a[0] ?? 0 ) );
			case 'not_jsonld':
				return __( 'The price is only in meta tags or microdata. JSON-LD product data is read by more sites.', 'rival-price-watch' );
			case 'no_stock':
				return __( 'The product data does not say whether the product is in stock.', 'rival-price-watch' );
			case 'no_identifier':
				return __( 'The product data has no SKU, barcode (GTIN) or MPN. Price-comparison sites use these to match the same product across shops.', 'rival-price-watch' );
		}
		return (string) $code;
	}

	// ------------------------------------------------------------------
	// Admin tab.
	// ------------------------------------------------------------------

	/**
	 * The Self-check tab of WooCommerce → Rival Prices.
	 */
	public static function render() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only filters.
		$show  = isset( $_GET['show'] ) && in_array( $_GET['show'], array( 'all', 'error', 'warn' ), true ) ? sanitize_key( $_GET['show'] ) : 'problems';
		$paged = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1;
		// phpcs:enable
		$base = admin_url( 'admin.php?page=' . RPW_Admin::PAGE . '&tab=selfcheck' );
		$run  = get_option( self::RUN_OPTION, array() );

		$checked = get_posts(
			array(
				'post_type'        => 'product',
				'lang'             => '', // Every language, see RPW_Checker::watched_products().
				'post_status'      => 'publish', // Only these can be checked again.
				'fields'           => 'ids',
				'posts_per_page'   => -1,
				'no_found_rows'    => true,
				'meta_key'         => self::META, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			)
		);
		$counts = array(
			'error' => 0,
			'warn'  => 0,
			'ok'    => 0,
		);
		$rows   = array();
		$rank   = array(
			'error' => 0,
			'warn'  => 1,
			'ok'    => 2,
		);
		update_postmeta_cache( $checked );
		foreach ( $checked as $pid ) {
			$r = get_post_meta( $pid, self::META, true );
			if ( ! is_array( $r ) || ! isset( $r['status'], $rank[ $r['status'] ] ) ) {
				continue;
			}
			++$counts[ $r['status'] ];
			$keep = 'all' === $show || $show === $r['status'] || ( 'problems' === $show && 'ok' !== $r['status'] );
			if ( $keep ) {
				$rows[ $pid ] = $r;
			}
		}
		uasort(
			$rows,
			static function ( $a, $b ) use ( $rank ) {
				return array( $rank[ $a['status'] ], -$a['time'] ) <=> array( $rank[ $b['status'] ], -$b['time'] );
			}
		);
		$per   = 50;
		$total = count( $rows );
		$pages = max( 1, (int) ceil( $total / $per ) );
		$paged = min( $paged, $pages );
		$rows  = array_slice( $rows, ( $paged - 1 ) * $per, $per, true );
		if ( $rows ) {
			_prime_post_caches( array_keys( $rows ), false, false );
		}
		?>
		<div class="rpw-selfcheck">
			<p class="rpw-intro"><?php esc_html_e( 'Reads your own product pages the way search engines and price-comparison sites do, and lists product data that is missing or does not match your shop: price, currency, stock and product codes. Only pages of this site are read.', 'rival-price-watch' ); ?></p>

			<?php if ( 'yes' === get_option( 'woocommerce_coming_soon' ) ) : ?>
				<div class="notice notice-warning inline"><p><?php esc_html_e( 'Your store is in "Coming soon" mode. Visitors and search engines see the coming-soon page instead of your products, so the check will find no product data.', 'rival-price-watch' ); ?></p></div>
			<?php endif; ?>

			<div class="rpw-bar">
				<p>
					<?php
					if ( ! empty( $run['finished'] ) ) {
						/* translators: %s: date and time. */
						echo esc_html( sprintf( __( 'Last full check: %s', 'rival-price-watch' ), wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) $run['finished'] ) ) );
					} elseif ( ! empty( $run['started'] ) ) {
						esc_html_e( 'The last full check was stopped before the end.', 'rival-price-watch' );
					} else {
						esc_html_e( 'Not checked yet.', 'rival-price-watch' );
					}
					?>
				</p>
				<button type="button" class="button button-primary" id="rpw-sc-start"><?php esc_html_e( 'Check my product pages', 'rival-price-watch' ); ?></button>
				<button type="button" class="button" id="rpw-sc-stop" hidden><?php esc_html_e( 'Stop', 'rival-price-watch' ); ?></button>
			</div>
			<p id="rpw-sc-progress" class="rpw-sc-progress" role="status" aria-live="polite"></p>

			<?php if ( array_sum( $counts ) ) : ?>
				<ul class="subsubsub rpw-sc-filter">
					<?php
					$links = array(
						/* translators: %d: number of products. */
						'problems' => sprintf( __( 'Needs attention (%d)', 'rival-price-watch' ), $counts['error'] + $counts['warn'] ),
						/* translators: %d: number of products. */
						'error'    => sprintf( __( 'Problems (%d)', 'rival-price-watch' ), $counts['error'] ),
						/* translators: %d: number of products. */
						'warn'     => sprintf( __( 'Warnings (%d)', 'rival-price-watch' ), $counts['warn'] ),
						/* translators: %d: number of products. */
						'all'      => sprintf( __( 'All checked (%d)', 'rival-price-watch' ), array_sum( $counts ) ),
					);
					$last  = array_key_last( $links );
					foreach ( $links as $key => $label ) {
						printf(
							'<li><a href="%1$s"%2$s>%3$s</a>%4$s</li>',
							esc_url( add_query_arg( 'show', $key, $base ) ),
							$key === $show ? ' class="current" aria-current="page"' : '',
							esc_html( $label ),
							$key === $last ? '' : ' |'
						);
					}
					?>
				</ul>
				<br class="clear">
			<?php endif; ?>

			<?php if ( ! $rows ) : ?>
				<?php if ( array_sum( $counts ) ) : ?>
					<p class="rpw-sc-none"><?php esc_html_e( 'Nothing to show here.', 'rival-price-watch' ); ?></p>
				<?php endif; ?>
			<?php else : ?>
				<table class="widefat striped rpw-table rpw-sc-table">
					<thead>
						<tr>
							<th scope="col"><?php esc_html_e( 'Product', 'rival-price-watch' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Result', 'rival-price-watch' ); ?></th>
							<th scope="col"><?php esc_html_e( 'What was found', 'rival-price-watch' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Last checked', 'rival-price-watch' ); ?></th>
							<th scope="col"><span class="screen-reader-text"><?php esc_html_e( 'Actions', 'rival-price-watch' ); ?></span></th>
						</tr>
					</thead>
					<tbody>
					<?php foreach ( $rows as $pid => $r ) : ?>
						<?php
						/* translators: %s: product name. */
						$again_label = sprintf( __( 'Check again: %s', 'rival-price-watch' ), get_the_title( $pid ) );
						?>
						<tr>
							<td>
								<a href="<?php echo esc_url( get_edit_post_link( $pid ) ); ?>"><strong><?php echo esc_html( get_the_title( $pid ) ); ?></strong></a><br>
								<a class="rpw-muted" href="<?php echo esc_url( $r['url'] ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'View page', 'rival-price-watch' ); ?></a>
							</td>
							<td><?php echo self::badge( $r['status'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside. ?></td>
							<td>
								<?php if ( $r['issues'] ) : ?>
									<ul class="rpw-sc-issues">
										<?php foreach ( $r['issues'] as $issue ) : ?>
											<li class="rpw-sc-<?php echo esc_attr( $issue[1] ); ?>"><?php echo esc_html( self::message( $issue ) ); ?></li>
										<?php endforeach; ?>
									</ul>
								<?php else : ?>
									<?php esc_html_e( 'Price, currency and stock in the product data match your shop.', 'rival-price-watch' ); ?>
								<?php endif; ?>
								<?php if ( ! empty( $r['found']['price'] ) ) : ?>
									<span class="rpw-gap">
										<?php
										/* translators: 1: price with currency, 2: where it was read from, e.g. json-ld. */
										echo esc_html( sprintf( __( 'Read: %1$s (from %2$s)', 'rival-price-watch' ), RPW_Checker::plain_price( (float) $r['found']['price'], (string) RPW_Currency::normalize( $r['found']['currency'] ) ), $r['found']['source'] ) );
										?>
									</span>
								<?php endif; ?>
							</td>
							<td><?php echo esc_html( RPW_Admin::ago( gmdate( 'Y-m-d H:i:s', (int) $r['time'] ) ) ); ?></td>
							<td><button type="button" class="button button-small rpw-sc-again" aria-label="<?php echo esc_attr( $again_label ); ?>" data-product="<?php echo esc_attr( $pid ); ?>"><?php esc_html_e( 'Check again', 'rival-price-watch' ); ?></button></td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
				<?php
				if ( $pages > 1 ) {
					echo '<div class="tablenav"><div class="tablenav-pages">';
					echo wp_kses_post(
						paginate_links(
							array(
								'base'    => add_query_arg( 'paged', '%#%' ),
								'format'  => '',
								'current' => $paged,
								'total'   => $pages,
							)
						)
					);
					echo '</div></div>';
				}
				?>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Coloured result label.
	 *
	 * @param string $status error, warn or ok.
	 * @return string HTML.
	 */
	private static function badge( $status ) {
		$map = array(
			'error' => array( 'rpw-bad', __( 'Problem', 'rival-price-watch' ) ),
			'warn'  => array( 'rpw-warn', __( 'Warning', 'rival-price-watch' ) ),
			'ok'    => array( 'rpw-good', __( 'OK', 'rival-price-watch' ) ),
		);
		$b   = $map[ $status ] ?? $map['ok'];
		return '<span class="rpw-badge ' . esc_attr( $b[0] ) . '">' . esc_html( $b[1] ) . '</span>';
	}

	// ------------------------------------------------------------------
	// AJAX: the browser walks through the products one at a time.
	// ------------------------------------------------------------------

	/**
	 * Allowed to run the self-check? (The nonce is checked by each handler.)
	 */
	private static function guard() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_send_json_error( array( 'message' => __( 'You are not allowed to do this.', 'rival-price-watch' ) ), 403 );
		}
	}

	/**
	 * Start a full check: the list of products to read.
	 */
	public static function ajax_ids() {
		check_ajax_referer( 'rpw_selfcheck', 'nonce' );
		self::guard();
		update_option(
			self::RUN_OPTION,
			array(
				'started'  => time(),
				'finished' => 0,
			),
			false
		);
		wp_send_json_success( array( 'ids' => self::product_ids() ) );
	}

	/**
	 * Check one product. With last=1 the run is marked finished.
	 */
	public static function ajax_one() {
		check_ajax_referer( 'rpw_selfcheck', 'nonce' );
		self::guard();
		$pid = isset( $_POST['product'] ) ? absint( $_POST['product'] ) : 0;
		if ( ! $pid || ! current_user_can( 'edit_post', $pid ) ) {
			wp_send_json_error( array( 'message' => __( 'You are not allowed to do this.', 'rival-price-watch' ) ), 403 );
		}
		$result = self::check( $pid );
		if ( ! empty( $_POST['last'] ) ) {
			$run             = get_option( self::RUN_OPTION, array() );
			$run             = is_array( $run ) ? $run : array();
			$run['finished'] = time();
			update_option( self::RUN_OPTION, $run, false );
		}
		wp_send_json_success( array( 'status' => $result ? $result['status'] : 'skipped' ) );
	}
}
