<?php
/**
 * Tests for RPW_Selfcheck::analyze(). Run: php tests/test-selfcheck.php
 *
 * @package RivalPriceWatch
 */

define( 'RPW_TESTING', true );
if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' ); // Only so the class files load; no WordPress is needed.
}
if ( ! function_exists( '__' ) ) {
	/**
	 * Return text unchanged.
	 *
	 * @param string $text Text.
	 * @return string
	 */
	function __( $text ) {
		return $text;
	}
}
require __DIR__ . '/../includes/class-rpw-extractor.php';
require __DIR__ . '/../includes/class-rpw-currency.php';
require __DIR__ . '/../includes/class-rpw-selfcheck.php';

$failures = 0;
$count    = 0;

/**
 * Assert equal.
 *
 * @param mixed  $expected Expected.
 * @param mixed  $actual   Actual.
 * @param string $name     Test name.
 */
function rpw_eq( $expected, $actual, $name ) {
	global $failures, $count;
	++$count;
	if ( $expected === $actual ) {
		echo "ok   {$name}\n";
		return;
	}
	++$failures;
	echo "FAIL {$name}: expected " . var_export( $expected, true ) . ', got ' . var_export( $actual, true ) . "\n";
}

/**
 * Issue codes of an analysis, sorted.
 *
 * @param array $a analyze() result.
 * @return string
 */
function rpw_codes( array $a ) {
	$c = array_column( $a['issues'], 0 );
	sort( $c );
	return implode( ',', $c );
}

/**
 * A page with JSON-LD blocks.
 *
 * @param array  $nodes JSON-LD data, one block each.
 * @param string $body  Visible text.
 * @return string
 */
function rpw_page( array $nodes, $body = '' ) {
	$html = '<html><head>';
	foreach ( $nodes as $n ) {
		$html .= '<script type="application/ld+json">' . ( is_string( $n ) ? $n : json_encode( $n, JSON_UNESCAPED_UNICODE ) ) . '</script>';
	}
	return $html . '</head><body>' . $body . '</body></html>';
}

/**
 * WooCommerce-style Product node.
 *
 * @param array $offer Offer fields.
 * @param array $extra Product fields.
 * @return array
 */
function rpw_product( array $offer, array $extra = array() ) {
	return array_merge(
		array(
			'@context' => 'https://schema.org/',
			'@type'    => 'Product',
			'name'     => 'Blue Mug',
			'sku'      => 'MUG-1',
			'offers'   => array( array_merge( array( '@type' => 'Offer' ), $offer ) ),
		),
		$extra
	);
}

$usd = array(
	'currency' => 'USD',
	'prices'   => array( 19.99, 23.99 ),
	'decimals' => 2,
	'in_stock' => true,
	'name'     => 'Blue Mug',
	'sku'      => 'MUG-1',
);
$ok_offer = array(
	'price'         => '19.99',
	'priceCurrency' => 'USD',
	'availability'  => 'http://schema.org/InStock',
);

// 1. Everything right.
$a = RPW_Selfcheck::analyze( rpw_page( array( rpw_product( $ok_offer ) ) ), $usd );
rpw_eq( '', rpw_codes( $a ), 'correct WooCommerce data: no issues' );
rpw_eq( 'ok', RPW_Selfcheck::status( $a['issues'] ), 'correct data: status ok' );
rpw_eq( 19.99, $a['found']['price'], 'found price kept' );

// 2. Price with tax is accepted too.
$a = RPW_Selfcheck::analyze( rpw_page( array( rpw_product( array_merge( $ok_offer, array( 'price' => '23.99' ) ) ) ) ), $usd );
rpw_eq( '', rpw_codes( $a ), 'price including tax is accepted' );

// 3. Old price (page cache).
$a = RPW_Selfcheck::analyze( rpw_page( array( rpw_product( array_merge( $ok_offer, array( 'price' => '24.99' ) ) ) ) ), $usd );
rpw_eq( 'price_mismatch', rpw_codes( $a ), 'different price is reported' );
rpw_eq( 'error', RPW_Selfcheck::status( $a['issues'] ), 'price mismatch is an error' );
rpw_eq( '19.99 / 23.99', $a['issues'][0][2][2], 'expected prices listed' );

// 4. Rounding: 19.994 rounds to 19.99.
$a = RPW_Selfcheck::analyze( rpw_page( array( rpw_product( array_merge( $ok_offer, array( 'price' => '19.994' ) ) ) ) ), $usd );
rpw_eq( '', rpw_codes( $a ), 'difference below the shop decimals is ignored' );

// 5. No currency.
$no_cur = $ok_offer;
unset( $no_cur['priceCurrency'] );
$a = RPW_Selfcheck::analyze( rpw_page( array( rpw_product( $no_cur ) ) ), $usd );
rpw_eq( 'no_currency', rpw_codes( $a ), 'missing currency is reported' );

// 6. Wrong currency (no price comparison across currencies).
$a = RPW_Selfcheck::analyze( rpw_page( array( rpw_product( array_merge( $ok_offer, array( 'priceCurrency' => 'EUR' ) ) ) ) ), $usd );
rpw_eq( 'wrong_currency', rpw_codes( $a ), 'other currency is reported, price not compared' );

// 7. Toman shop labelling toman as IRR, page shows تومان.
$irt = array(
	'currency' => 'IRT',
	'prices'   => array( 45900000.0 ),
	'decimals' => 0,
	'in_stock' => true,
	'name'     => 'گوشی',
	'sku'      => 'P-1',
);
$a = RPW_Selfcheck::analyze(
	rpw_page(
		array( rpw_product( array( 'price' => '45900000', 'priceCurrency' => 'IRR', 'availability' => 'https://schema.org/InStock' ), array( 'name' => 'گوشی', 'sku' => 'P-1' ) ) ),
		'<p>قیمت: 45,900,000 تومان</p>'
	),
	$irt
);
rpw_eq( 'unit_label', rpw_codes( $a ), 'toman labelled IRR is reported, price itself matches' );
rpw_eq( array( 'IRR', 'IRT' ), array( $a['issues'][0][2][0], $a['issues'][0][2][1] ), 'unit_label names both units' );

// 8. Toman shop publishing correct rial (×10): only the currency is reported.
$a = RPW_Selfcheck::analyze(
	rpw_page( array( rpw_product( array( 'price' => '459000000', 'priceCurrency' => 'IRR', 'availability' => 'https://schema.org/InStock' ), array( 'name' => 'گوشی', 'sku' => 'P-1' ) ) ) ),
	$irt
);
rpw_eq( 'wrong_currency', rpw_codes( $a ), 'rial data in a toman shop: currency only, ×10 price matches' );

// 9. Product node without a price.
$a = RPW_Selfcheck::analyze( rpw_page( array( array( '@context' => 'https://schema.org/', '@type' => 'Product', 'name' => 'Blue Mug' ) ) ), $usd );
rpw_eq( 'no_price', rpw_codes( $a ), 'product without offers: no_price' );

// 10. Product with no price in the shop either: nothing to report about price.
$a = RPW_Selfcheck::analyze(
	rpw_page( array( array( '@context' => 'https://schema.org/', '@type' => 'Product', 'name' => 'Blue Mug' ) ) ),
	array_merge( $usd, array( 'prices' => array() ) )
);
rpw_eq( '', rpw_codes( $a ), 'unpriced product without price data: fine' );

// 11. Coming-soon page: no product data at all.
$a = RPW_Selfcheck::analyze( '<html><body><h1>Coming soon</h1></body></html>', $usd );
rpw_eq( 'no_data', rpw_codes( $a ), 'page with no product data' );
rpw_eq( null, $a['found']['price'], 'no price found' );

// 12. Broken JSON-LD next to a good block.
$a = RPW_Selfcheck::analyze( rpw_page( array( '{"@type": "Organization", "name": "Shop",}', rpw_product( $ok_offer ) ) ), $usd );
rpw_eq( 'broken_jsonld', rpw_codes( $a ), 'broken JSON-LD block is reported' );
rpw_eq( 'warn', RPW_Selfcheck::status( $a['issues'] ), 'broken block alone is a warning' );

// 12b. The product data itself has a small mistake: rivals' pages are read anyway, but your own
// page must still be reported, because search engines cannot read it.
$a = RPW_Selfcheck::analyze( rpw_page( array( substr( json_encode( rpw_product( $ok_offer ) ), 0, -1 ) . ',}' ) ), $usd );
rpw_eq( null, $a['found']['price'], 'own page with a comma too many: no price is read' );
rpw_eq( true, false !== strpos( rpw_codes( $a ), 'broken_jsonld' ), 'own page with a comma too many: reported' );
rpw_eq( 'error', RPW_Selfcheck::status( $a['issues'] ), 'own page with a comma too many: a problem' );

// 13. Theme/SEO plugin adds a second copy with another price.
$a = RPW_Selfcheck::analyze(
	rpw_page( array( rpw_product( $ok_offer ), rpw_product( array_merge( $ok_offer, array( 'price' => '21.00' ) ) ) ) ),
	$usd
);
rpw_eq( 'duplicate', rpw_codes( $a ), 'two copies with different prices: duplicate' );

// 14. Two copies with the same price are fine.
$a = RPW_Selfcheck::analyze( rpw_page( array( rpw_product( $ok_offer ), rpw_product( $ok_offer ) ) ), $usd );
rpw_eq( '', rpw_codes( $a ), 'two identical copies: no warning' );

// 15. Related products (other names and SKUs) do not count as copies.
$a = RPW_Selfcheck::analyze(
	rpw_page( array( rpw_product( $ok_offer ), rpw_product( array_merge( $ok_offer, array( 'price' => '5.00' ) ), array( 'name' => 'Spoon', 'sku' => 'SP-9' ) ) ) ),
	$usd
);
rpw_eq( '', rpw_codes( $a ), 'other products on the page are not duplicates' );

// 16. Stock differs.
$a = RPW_Selfcheck::analyze( rpw_page( array( rpw_product( $ok_offer ) ) ), array_merge( $usd, array( 'in_stock' => false ) ) );
rpw_eq( 'stock_mismatch', rpw_codes( $a ), 'in stock on the page, out of stock in the shop' );

// 17. No availability, no identifier: info only, status ok.
$a = RPW_Selfcheck::analyze(
	rpw_page( array( array( '@type' => 'Product', 'name' => 'Blue Mug', 'offers' => array( '@type' => 'Offer', 'price' => 19.99, 'priceCurrency' => 'USD' ) ) ) ),
	$usd
);
rpw_eq( 'no_identifier,no_stock', rpw_codes( $a ), 'missing stock and identifier are notes' );
rpw_eq( 'ok', RPW_Selfcheck::status( $a['issues'] ), 'notes alone keep status ok' );

// 18. Variable product: AggregateOffer low price within the range.
$var = array_merge(
	$usd,
	array(
		'prices' => array(),
		'min'    => 10.0,
		'max'    => 30.0,
	)
);
$a = RPW_Selfcheck::analyze(
	rpw_page( array( rpw_product( array( '@type' => 'AggregateOffer', 'lowPrice' => '10.00', 'highPrice' => '30.00', 'priceCurrency' => 'USD', 'availability' => 'https://schema.org/InStock' ) ) ) ),
	$var
);
rpw_eq( '', rpw_codes( $a ), 'variable product: price inside the variation range' );
$a = RPW_Selfcheck::analyze(
	rpw_page( array( rpw_product( array( '@type' => 'AggregateOffer', 'lowPrice' => '8.00', 'highPrice' => '30.00', 'priceCurrency' => 'USD', 'availability' => 'https://schema.org/InStock' ) ) ) ),
	$var
);
rpw_eq( 'price_mismatch', rpw_codes( $a ), 'variable product: price outside the range' );
rpw_eq( '10.00 – 30.00', $a['issues'][0][2][2], 'range shown as expected price' );

// 19. Only Open Graph meta tags.
$a = RPW_Selfcheck::analyze(
	'<html><head><meta property="product:price:amount" content="19.99"><meta property="product:price:currency" content="USD"><meta property="og:title" content="Blue Mug"></head></html>',
	$usd
);
rpw_eq( 'no_identifier,no_stock,not_jsonld', rpw_codes( $a ), 'meta-only price: notes, no error' );

// 20. Yoast-style @graph with the product inside.
$a = RPW_Selfcheck::analyze(
	rpw_page( array( array( '@context' => 'https://schema.org', '@graph' => array( array( '@type' => 'WebPage', 'name' => 'Blue Mug' ), rpw_product( $ok_offer ) ) ) ) ),
	$usd
);
rpw_eq( '', rpw_codes( $a ), 'product inside @graph is read' );

// 21. SEO-plugin ProductGroup: variants inherit the name, each is its own group; valid prices are not duplicates.
$group = array(
	'@context'   => 'https://schema.org/',
	'@type'      => 'ProductGroup',
	'name'       => 'Blue Mug',
	'hasVariant' => array(
		array( '@type' => 'Product', 'sku' => 'MUG-S', 'offers' => array( '@type' => 'Offer', 'price' => '10.00', 'priceCurrency' => 'USD', 'availability' => 'https://schema.org/InStock' ) ),
		array( '@type' => 'Product', 'sku' => 'MUG-L', 'offers' => array( '@type' => 'Offer', 'price' => '30.00', 'priceCurrency' => 'USD', 'availability' => 'https://schema.org/InStock' ) ),
	),
);
$a = RPW_Selfcheck::analyze( rpw_page( array( $group ) ), $var );
rpw_eq( '', rpw_codes( $a ), 'ProductGroup variants with valid prices: no duplicate warning' );
$group['hasVariant'][1]['offers']['price'] = '45.00';
$a = RPW_Selfcheck::analyze( rpw_page( array( $group ) ), $var );
rpw_eq( 'duplicate', rpw_codes( $a ), 'a variant with a price outside the range is reported' );

// 22. Since 0.5.0 a back-order is not an immediate offer: only "instock" counts as in stock.
$backorder = rpw_page( array( rpw_product( array_merge( $ok_offer, array( 'availability' => 'https://schema.org/BackOrder' ) ) ) ) );
$a = RPW_Selfcheck::analyze( $backorder, array_merge( $usd, array( 'in_stock' => false ) ) );
rpw_eq( '', rpw_codes( $a ), 'BackOrder matches a product on back-order in the shop' );
$a = RPW_Selfcheck::analyze( $backorder, $usd );
rpw_eq( 'stock_mismatch', rpw_codes( $a ), 'BackOrder on the page of an in-stock product is a mismatch' );

// 23. Messages.
rpw_eq( true, false !== strpos( RPW_Selfcheck::message( array( 'http', 'error', array( 403 ) ) ), 'firewall' ), 'HTTP 403 points to a firewall' );
rpw_eq( true, false === strpos( RPW_Selfcheck::message( array( 'http', 'error', array( 404 ) ) ), 'firewall' ), 'HTTP 404 does not' );

// price_ok edges.
rpw_eq( true, RPW_Selfcheck::price_ok( 100.0, array( 'prices' => array( 100 ), 'decimals' => 0, 'min' => null, 'max' => null ) ), 'price_ok exact' );
rpw_eq( false, RPW_Selfcheck::price_ok( 101.0, array( 'prices' => array( 100 ), 'decimals' => 0, 'min' => null, 'max' => null ) ), 'price_ok off by one unit' );
rpw_eq( false, RPW_Selfcheck::price_ok( 100.0, array( 'prices' => array(), 'decimals' => 2, 'min' => null, 'max' => null ) ), 'price_ok with nothing expected' );

echo "\n{$count} checks, {$failures} failed\n";
exit( $failures ? 1 : 0 );
