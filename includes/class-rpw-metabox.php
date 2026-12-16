<?php
/**
 * "Rival prices" box on the product edit screen.
 *
 * @package RivalPriceWatch
 */

defined( 'ABSPATH' ) || exit;

/**
 * Product meta box.
 */
class RPW_Metabox {

	const MAX_LINKS = 10;

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'add_meta_boxes_product', array( __CLASS__, 'add' ) );
		add_action( 'save_post_product', array( __CLASS__, 'save' ), 10, 2 );
		add_action( 'admin_notices', array( __CLASS__, 'rejected_notice' ) );
	}

	/**
	 * Register the box.
	 */
	public static function add() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}
		add_meta_box( 'rpw-links', __( 'Rival prices', 'rival-price-watch' ), array( __CLASS__, 'render' ), 'product', 'normal', 'default' );
	}

	/**
	 * Box content.
	 *
	 * @param WP_Post $post Product post.
	 */
	public static function render( $post ) {
		$links = RPW_Settings::links( $post->ID );
		wp_nonce_field( 'rpw_save_links', 'rpw_nonce' );
		?>
		<p class="description"><?php esc_html_e( 'Paste the link of this same product on competitor sites. The price is read from the page\'s product data (the same data Google uses), so most shops work without any setup.', 'rival-price-watch' ); ?></p>

		<div class="rpw-links-wrap">
		<table class="rpw-links widefat">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Competitor product link', 'rival-price-watch' ); ?></th>
					<th><?php esc_html_e( 'Name (optional)', 'rival-price-watch' ); ?></th>
					<th><?php esc_html_e( 'Variant (optional)', 'rival-price-watch' ); ?> <?php self::help_button( 'variant', __( 'Variant (optional)', 'rival-price-watch' ) ); ?></th>
					<th><?php esc_html_e( 'Currency', 'rival-price-watch' ); ?> <?php self::help_button( 'currency', __( 'Currency', 'rival-price-watch' ) ); ?></th>
					<th><?php esc_html_e( 'Price × ', 'rival-price-watch' ); ?> <?php self::help_button( 'factor', __( 'Price × ', 'rival-price-watch' ) ); ?></th>
					<th></th>
				</tr>
			</thead>
			<tbody>
				<?php
				$rows = $links ? $links : array( self::blank() );
				foreach ( $rows as $l ) {
					self::row( $l );
				}
				?>
			</tbody>
		</table>
		<?php // Sent after every row: save() only changes links when it arrives (see there). ?>
		<input type="hidden" name="rpw_rows_end" value="1">
		</div>
		<?php
		// Column help (#7): shown on demand under the table, so it works with the keyboard,
		// on touch screens and with screen readers, unlike a title="" tooltip.
		$rpw_help = array(
			'variant'  => array( __( 'Variant (optional)', 'rival-price-watch' ), __( 'Only needed when the competitor page lists several versions of the product. Type words that describe the right one, for example: 256GB black (each word must appear as a whole word), or choose Exact SKU / barcode / MPN and type its code. Leave empty to use the first product on the page.', 'rival-price-watch' ) ),
			'currency' => array( __( 'Currency', 'rival-price-watch' ), __( 'Which currency this site sells in. Auto-detect reads it from the page; if the page does not say, the link is not compared until you choose one here.', 'rival-price-watch' ) ),
			'factor'   => array( __( 'Price × ', 'rival-price-watch' ), __( 'The competitor price is multiplied by this number before comparing, for example 1.1 if the site shows prices without a 10% tax. Leave it at 1 in most cases.', 'rival-price-watch' ) ),
		);
		foreach ( $rpw_help as $rpw_key => $rpw_text ) :
			?>
			<div class="rpw-col-help" id="rpw-help-<?php echo esc_attr( $rpw_key ); ?>" hidden>
				<strong><?php echo esc_html( trim( $rpw_text[0] ) ); ?></strong>
				<p><?php echo esc_html( $rpw_text[1] ); ?></p>
			</div>
		<?php endforeach; ?>
		<template id="rpw-row-template"><?php self::row( self::blank() ); ?></template>
		<div class="rpw-preview" hidden aria-live="polite"></div>
		<p>
			<button type="button" class="button rpw-add"><?php esc_html_e( '+ Add competitor', 'rival-price-watch' ); ?></button>
			<span class="rpw-muted"><?php esc_html_e( 'Use "Test" to see what is read from a link before you save.', 'rival-price-watch' ); ?></span>
		</p>

		<?php if ( $links ) : ?>
			<div class="rpw-latest">
				<h4><?php esc_html_e( 'Prices by market', 'rival-price-watch' ); ?></h4>
				<p class="description"><?php esc_html_e( 'Rivals are grouped by the currency they sell in and compared in that currency. Set your own price for each foreign market; without it, your shop price is converted with your exchange rates (≈).', 'rival-price-watch' ); ?></p>
				<?php foreach ( RPW_Checker::markets( $post->ID ) as $cur => $m ) : ?>
					<?php self::market_section( $cur, $m ); ?>
				<?php endforeach; ?>
				<?php self::history_chart( $post->ID, $links ); ?>
				<p><a class="button" href="<?php echo esc_url( RPW_Admin::check_url( $post->ID ) ); ?>"><?php esc_html_e( 'Check now', 'rival-price-watch' ); ?></a>
				<span class="rpw-muted"><?php esc_html_e( 'Save the product first if you changed the links.', 'rival-price-watch' ); ?></span></p>
			</div>
		<?php endif; ?>
		<?php
	}

	/**
	 * One market (currency) section: your price in that currency, each rival's own price, the difference.
	 *
	 * @param string $cur Currency code.
	 * @param array  $m   Market data from RPW_Checker::markets().
	 */
	private static function market_section( $cur, array $m ) {
		$shop = RPW_Currency::shop();
		?>
		<div class="rpw-market">
			<div class="rpw-market-head">
				<strong><?php echo esc_html( $cur . ' · ' . RPW_Currency::name( $cur ) ); ?></strong>
				<span class="rpw-market-own">
					<?php if ( $cur === $shop ) : ?>
						<?php esc_html_e( 'Your price:', 'rival-price-watch' ); ?>
						<?php echo $m['own'] ? wp_kses_post( RPW_Checker::money( $m['own'], $cur ) ) : '&mdash;'; ?>
						<span class="rpw-muted">(<?php esc_html_e( 'shop price', 'rival-price-watch' ); ?>)</span>
					<?php else : ?>
						<label>
							<?php
							/* translators: %s: currency code. */
							echo esc_html( sprintf( __( 'Your price in %s:', 'rival-price-watch' ), $cur ) );
							?>
							<input type="text" inputmode="decimal" class="small-text rpw-market-input" name="rpw_market_price[<?php echo esc_attr( $cur ); ?>]"
								value="<?php echo 'set' === $m['own_source'] ? esc_attr( RPW_Currency::format_rate( $m['own'] ) ) : ''; ?>"
								placeholder="<?php echo 'converted' === $m['own_source'] ? esc_attr( '≈ ' . number_format_i18n( $m['own'], 2 ) ) : ''; ?>">
						</label>
						<?php if ( 'converted' === $m['own_source'] ) : ?>
							<span class="rpw-muted"><?php esc_html_e( '(empty: converted from your shop price)', 'rival-price-watch' ); ?></span>
						<?php elseif ( 'none' === $m['own_source'] ) : ?>
							<span class="rpw-muted"><?php esc_html_e( '(set a price or an exchange rate to compare)', 'rival-price-watch' ); ?></span>
						<?php endif; ?>
					<?php endif; ?>
				</span>
			</div>
			<ul>
				<?php foreach ( $m['rows'] as $r ) : ?>
					<?php $last = $r['last']; ?>
					<li>
						<a href="<?php echo esc_url( $r['link']['url'] ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( RPW_Settings::link_name( $r['link'] ) ); ?></a>:
						<?php
						if ( ! $last ) {
							echo '<span class="rpw-muted">' . esc_html__( 'not checked yet', 'rival-price-watch' ) . '</span>';
						} elseif ( in_array( $last->status, array( 'ok', 'norate' ), true ) && ( null !== $last->raw_price || null !== $last->price ) ) {
							$native = (float) RPW_Checker::price_in_market( $last, $cur );
							echo '<span title="' . esc_attr( 'ok' === $last->status ? $last->message : '' ) . '">' . wp_kses_post( RPW_Checker::money( $native, $cur ) ) . '</span>';
							if ( '0' === (string) $last->in_stock ) {
								echo ' <span class="rpw-muted">(' . esc_html__( 'out of stock', 'rival-price-watch' ) . ')</span>';
							}
						} else {
							echo '<span class="rpw-error" title="' . esc_attr( $last->message ) . '">' . esc_html( RPW_Admin::status_label( $last->status ) ) . '</span>';
						}
						?>
					</li>
				<?php endforeach; ?>
			</ul>
			<p>
				<?php echo ( 'converted' === $m['own_source'] && null !== $m['diff'] ? '<span class="rpw-muted">≈</span> ' : '' ) . RPW_Admin::diff_badge( $m['diff'], $m['gap'], $cur ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside. ?>
				<?php if ( $m['checked'] ) : ?>
					<span class="rpw-muted"><?php echo esc_html( RPW_Admin::ago( $m['checked'] ) ); ?></span>
				<?php endif; ?>
			</p>
		</div>
		<?php
	}

	/**
	 * After saving: a link whose multiplier, currency or variant changed had its last price
	 * read the old way. Record that (history is kept), so it is no longer compared or
	 * emailed, and queue the link to be checked again.
	 *
	 * @param int   $post_id   Product ID.
	 * @param array $old_links Links before saving, keyed by link hash.
	 * @param array $links     Links now saved.
	 * @return int Number of links marked as changed.
	 */
	public static function links_changed( $post_id, array $old_links, array $links ) {
		$changed = 0;
		$latest  = RPW_DB::latest_for_product( $post_id );
		foreach ( $links as $link ) {
			$hash = RPW_DB::hash( $link['url'] );
			if ( isset( $old_links[ $hash ] ) && self::reading_changed( $old_links[ $hash ], $link ) ) {
				// Keep the link in the same market (currency) until it is read again.
				$cur = '' !== $link['currency'] ? $link['currency'] : ( ! empty( $latest[ $hash ]->raw_currency ) ? (string) $latest[ $hash ]->raw_currency : '' );
				RPW_DB::add(
					$post_id,
					$link['url'],
					array(
						'status'       => 'changed',
						'raw_currency' => '' !== $cur ? $cur : null,
						'message'      => __( 'The link settings were changed. The price is read again at the next check.', 'rival-price-watch' ),
					)
				);
				RPW_Jobs::requeue( $post_id, $hash );
				++$changed;
			}
		}
		if ( $changed ) {
			RPW_Checker::collect_alert( $post_id );
			RPW_Checker::ensure_scheduled();
		}
		return $changed;
	}

	/**
	 * Did a link's settings change in a way that changes how its price is read?
	 *
	 * @param array $old Saved link.
	 * @param array $new Link being saved.
	 * @return bool
	 */
	public static function reading_changed( array $old, array $new ) {
		return abs( (float) $old['factor'] - (float) $new['factor'] ) > 1e-9
			|| (string) $old['currency'] !== (string) $new['currency']
			|| trim( (string) $old['match'] ) !== trim( (string) $new['match'] )
			|| ( isset( $old['mode'] ) ? $old['mode'] : 'words' ) !== ( isset( $new['mode'] ) ? $new['mode'] : 'words' );
	}

	/**
	 * Empty link.
	 *
	 * @return array
	 */
	private static function blank() {
		return array(
			'url'      => '',
			'label'    => '',
			'factor'   => 1,
			'currency' => '',
			'match'    => '',
			'mode'     => 'words',
		);
	}

	/**
	 * Help button for a column header. It opens the matching help panel under the table.
	 *
	 * @param string $key  Column key: variant, currency or factor.
	 * @param string $name Translated column name, used in the button's accessible name.
	 */
	private static function help_button( $key, $name ) {
		/* translators: %s: column name, for example "Currency". */
		$label = sprintf( __( 'Help: %s', 'rival-price-watch' ), trim( $name ) );
		?>
		<button type="button" class="button-link rpw-help-toggle" aria-expanded="false" aria-controls="rpw-help-<?php echo esc_attr( $key ); ?>" aria-label="<?php echo esc_attr( $label ); ?>"><span class="dashicons dashicons-editor-help" aria-hidden="true"></span></button>
		<?php
	}

	/**
	 * One input row.
	 *
	 * @param array $l Link.
	 */
	private static function row( array $l ) {
		$cur = isset( $l['currency'] ) ? $l['currency'] : '';
		?>
		<tr>
			<td><input type="url" class="widefat" name="rpw_url[]" value="<?php echo esc_attr( $l['url'] ); ?>" placeholder="https://"></td>
			<td><input type="text" class="widefat" name="rpw_label[]" value="<?php echo esc_attr( $l['label'] ); ?>"></td>
			<td>
				<input type="text" class="widefat" name="rpw_match[]" maxlength="100" value="<?php echo esc_attr( isset( $l['match'] ) ? $l['match'] : '' ); ?>">
				<select name="rpw_mode[]" class="rpw-mode" aria-label="<?php esc_attr_e( 'Match the variant by', 'rival-price-watch' ); ?>">
					<option value="words" <?php selected( isset( $l['mode'] ) ? $l['mode'] : 'words', 'words' ); ?>><?php esc_html_e( 'Words in the name', 'rival-price-watch' ); ?></option>
					<option value="id" <?php selected( isset( $l['mode'] ) ? $l['mode'] : 'words', 'id' ); ?>><?php esc_html_e( 'Exact SKU / barcode / MPN', 'rival-price-watch' ); ?></option>
				</select>
			</td>
			<td>
				<select name="rpw_currency[]">
					<option value=""><?php esc_html_e( 'Auto-detect', 'rival-price-watch' ); ?></option>
					<?php foreach ( array_keys( RPW_Currency::codes() ) as $code ) : ?>
						<option value="<?php echo esc_attr( $code ); ?>" <?php selected( $cur, $code ); ?>><?php echo esc_html( $code . ' · ' . RPW_Currency::name( $code ) ); ?></option>
					<?php endforeach; ?>
				</select>
			</td>
			<td><input type="number" class="small-text" step="any" min="0" name="rpw_factor[]" value="<?php echo esc_attr( (string) $l['factor'] ); ?>"></td>
			<td class="rpw-row-actions"><button type="button" class="button button-small rpw-test"><?php esc_html_e( 'Test', 'rival-price-watch' ); ?></button> <button type="button" class="button-link rpw-remove" aria-label="<?php esc_attr_e( 'Remove', 'rival-price-watch' ); ?>">&times;</button></td>
		</tr>
		<?php
	}

	/**
	 * Small SVG line chart of each rival's price over time, plus your current price.
	 *
	 * @param int   $pid   Product ID.
	 * @param array $links Links.
	 */
	private static function history_chart( $pid, array $links ) {
		$series = array();
		$min    = null;
		$max    = null;
		$t0     = null;
		$t1     = null;
		foreach ( $links as $i => $l ) {
			$points = array_reverse( RPW_DB::history( $pid, $l['url'], 60 ) );
			if ( count( $points ) < 2 ) {
				continue;
			}
			$pts = array();
			foreach ( $points as $p ) {
				$t     = strtotime( $p->checked_at . ' UTC' );
				$v     = (float) $p->price;
				$pts[] = array( $t, $v );
				$min   = null === $min ? $v : min( $min, $v );
				$max   = null === $max ? $v : max( $max, $v );
				$t0    = null === $t0 ? $t : min( $t0, $t );
				$t1    = null === $t1 ? $t : max( $t1, $t );
			}
			$series[ $i ] = $pts;
		}
		if ( ! $series || $t1 === $t0 ) {
			return;
		}
		$product = wc_get_product( $pid );
		$own     = $product ? (float) $product->get_price() : 0;
		if ( $own > 0 ) {
			$min = min( $min, $own );
			$max = max( $max, $own );
		}
		if ( $max === $min ) {
			$max += 1;
			$min -= 1;
		}
		$w      = 600;
		$h      = 160;
		$pad    = 8;
		$colors = array( '#2271b1', '#d63638', '#00a32a', '#dba617', '#8c5ccf', '#e26f1f', '#3c434a', '#1e8cbe', '#b32d2e', '#008a20' );
		$x      = static function ( $t ) use ( $t0, $t1, $w, $pad ) {
			return round( $pad + ( $t - $t0 ) / ( $t1 - $t0 ) * ( $w - 2 * $pad ), 1 );
		};
		$y      = static function ( $v ) use ( $min, $max, $h, $pad ) {
			return round( $h - $pad - ( $v - $min ) / ( $max - $min ) * ( $h - 2 * $pad ), 1 );
		};
		echo '<div class="rpw-chart"><svg viewBox="0 0 ' . (int) $w . ' ' . (int) $h . '" role="img" aria-label="' . esc_attr__( 'Price history', 'rival-price-watch' ) . '">';
		if ( $own > 0 ) {
			$yy = $y( $own );
			echo '<line x1="' . (int) $pad . '" x2="' . (int) ( $w - $pad ) . '" y1="' . esc_attr( $yy ) . '" y2="' . esc_attr( $yy ) . '" stroke="#1d2327" stroke-dasharray="4 4" stroke-width="1.5"/>';
		}
		foreach ( $series as $i => $pts ) {
			$d = array();
			foreach ( $pts as $p ) {
				$d[] = $x( $p[0] ) . ',' . $y( $p[1] );
			}
			echo '<polyline fill="none" stroke-width="2" stroke="' . esc_attr( $colors[ $i % count( $colors ) ] ) . '" points="' . esc_attr( implode( ' ', $d ) ) . '"/>';
		}
		echo '</svg><ul class="rpw-legend">';
		if ( $own > 0 ) {
			echo '<li><span class="rpw-dash"></span>' . esc_html__( 'Your price', 'rival-price-watch' ) . '</li>';
		}
		foreach ( array_keys( $series ) as $i ) {
			echo '<li><span style="background:' . esc_attr( $colors[ $i % count( $colors ) ] ) . '"></span>' . esc_html( RPW_Settings::link_name( $links[ $i ] ) ) . '</li>';
		}
		echo '</ul></div>';
	}

	/**
	 * After a save: say which new competitor links could not be added.
	 */
	public static function rejected_notice() {
		$key  = 'rpw_rejected_' . get_current_user_id();
		$urls = get_transient( $key );
		if ( ! is_array( $urls ) || ! $urls ) {
			return;
		}
		delete_transient( $key );
		echo '<div class="notice notice-error is-dismissible"><p>' . esc_html__( 'Rival Price Watch: these competitor links were not added, because the address is not a valid public web address or its site could not be found right now. Check the address and save again:', 'rival-price-watch' ) . '</p><ul>';
		foreach ( $urls as $u ) {
			echo '<li><code>' . esc_html( (string) $u ) . '</code></li>';
		}
		echo '</ul></div>';
	}

	/**
	 * Save links.
	 *
	 * @param int     $post_id Post ID.
	 * @param WP_Post $post    Post.
	 */
	public static function save( $post_id, $post ) {
		if ( ! isset( $_POST['rpw_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['rpw_nonce'] ) ), 'rpw_save_links' ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) || ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}
		// The box always sends at least one link row and then the end marker. If either is
		// missing, the form was cut short (for example by the server's max_input_vars on a very
		// large product form). Change nothing then: reading it as "all links removed" would
		// delete every link's price history and queued checks.
		if ( ! isset( $_POST['rpw_url'], $_POST['rpw_rows_end'] ) ) {
			return;
		}

		$urls    = isset( $_POST['rpw_url'] ) ? (array) wp_unslash( $_POST['rpw_url'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized below.
		$labels  = isset( $_POST['rpw_label'] ) ? (array) wp_unslash( $_POST['rpw_label'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$factors = isset( $_POST['rpw_factor'] ) ? (array) wp_unslash( $_POST['rpw_factor'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$matches = isset( $_POST['rpw_match'] ) ? (array) wp_unslash( $_POST['rpw_match'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$modes   = isset( $_POST['rpw_mode'] ) ? (array) wp_unslash( $_POST['rpw_mode'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- compared with a fixed value below.
		$curs    = isset( $_POST['rpw_currency'] ) ? (array) wp_unslash( $_POST['rpw_currency'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$valid   = RPW_Currency::codes();

		$old_links = array();
		foreach ( RPW_Settings::links( $post_id ) as $l ) {
			$old_links[ RPW_DB::hash( $l['url'] ) ] = $l;
		}
		$old_hashes = array_keys( $old_links );

		$links    = array();
		$seen     = array();
		$rejected = array();
		foreach ( $urls as $i => $raw ) {
			$typed = trim( (string) $raw );
			$url   = esc_url_raw( $typed, array( 'http', 'https' ) );
			if ( '' === $url ) {
				if ( '' !== $typed ) {
					$rejected[] = $typed;
				}
				continue;
			}
			$hash = RPW_DB::hash( $url );
			// wp_http_validate_url() looks the site up in DNS. A link that is already saved is
			// kept even when that lookup fails right now (a DNS outage must not erase its
			// history); every fetch checks the address again with wp_safe_remote_get().
			if ( ! isset( $old_links[ $hash ] ) && ! wp_http_validate_url( $url ) ) {
				$rejected[] = $typed;
				continue;
			}
			if ( isset( $seen[ $hash ] ) ) {
				continue;
			}
			$seen[ $hash ] = true;
			$factor        = isset( $factors[ $i ] ) ? (float) str_replace( ',', '.', (string) $factors[ $i ] ) : 1.0;
			$cur           = isset( $curs[ $i ] ) ? strtoupper( sanitize_key( (string) $curs[ $i ] ) ) : '';
			$links[]       = array(
				'url'      => $url,
				'label'    => isset( $labels[ $i ] ) ? sanitize_text_field( (string) $labels[ $i ] ) : '',
				'factor'   => $factor > 0 ? $factor : 1.0,
				'currency' => isset( $valid[ $cur ] ) ? $cur : '',
				'match'    => isset( $matches[ $i ] ) ? RPW_Extractor::limit_chars( sanitize_text_field( (string) $matches[ $i ] ), 100 ) : '',
				'mode'     => isset( $modes[ $i ] ) && 'id' === $modes[ $i ] ? 'id' : 'words',
			);
			if ( count( $links ) >= self::MAX_LINKS ) {
				break;
			}
		}

		if ( $rejected ) {
			set_transient( 'rpw_rejected_' . get_current_user_id(), array_slice( $rejected, 0, 10 ), 5 * MINUTE_IN_SECONDS );
		}

		// Forget history of links that were removed.
		foreach ( array_diff( $old_hashes, array_keys( $seen ) ) as $gone ) {
			RPW_DB::delete_product( $post_id, $gone );
		}

		// Your own price per foreign market (currency). Only the markets whose box was on the
		// page are changed (an empty box clears its price); a price for a market that was not
		// shown (for example while its rival's last check failed) is kept.
		$market = $links ? RPW_Settings::market_prices( $post_id ) : array();
		foreach ( (array) ( isset( $_POST['rpw_market_price'] ) ? wp_unslash( $_POST['rpw_market_price'] ) : array() ) as $cur => $val ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- parsed below.
			$cur = strtoupper( sanitize_key( (string) $cur ) );
			if ( ! isset( RPW_Currency::codes()[ $cur ] ) ) {
				continue;
			}
			$price = RPW_Currency::parse_rate( sanitize_text_field( (string) $val ) );
			if ( null !== $price && $price > 0 ) {
				$market[ $cur ] = $price;
			} else {
				unset( $market[ $cur ] );
			}
		}
		if ( $market ) {
			update_post_meta( $post_id, '_rpw_market_prices', $market );
		} else {
			delete_post_meta( $post_id, '_rpw_market_prices' );
		}

		if ( $links ) {
			update_post_meta( $post_id, '_rpw_links', $links );
			self::links_changed( $post_id, $old_links, $links );
		} else {
			delete_post_meta( $post_id, '_rpw_links' );
			delete_post_meta( $post_id, '_rpw_alerted' );
			delete_post_meta( $post_id, '_rpw_pending' );
		}
	}
}
