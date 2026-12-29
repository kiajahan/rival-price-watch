<?php
/**
 * Tests for RPW_Extractor. Run: php tests/test-extractor.php
 *
 * @package RivalPriceWatch
 */

define( 'RPW_TESTING', true );
if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' ); // Only so the class files load; no WordPress is needed.
}
require __DIR__ . '/../includes/class-rpw-extractor.php';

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
	if ( $expected === $actual || ( is_float( $expected ) && is_float( $actual ) && abs( $expected - $actual ) < 0.0001 ) ) {
		echo "ok   {$name}\n";
		return;
	}
	++$failures;
	echo "FAIL {$name}: expected " . var_export( $expected, true ) . ', got ' . var_export( $actual, true ) . "\n";
}

// Number parsing.
$numbers = array(
	array( '1,299.99', 1299.99 ),
	array( '1.299,99 €', 1299.99 ),
	array( '1.299.000', 1299000.0 ),
	array( '12,500,000 تومان', 12500000.0 ),
	array( '۱۲٬۵۰۰٬۰۰۰ تومان', 12500000.0 ),
	array( '٤٥٫٥', 45.5 ),
	array( '$ 49', 49.0 ),
	array( '99,90', 99.9 ),
	array( '1 299,00', 1299.0 ),
	array( "CHF 1'299.50", 1299.5 ),
	array( 'free', null ),
);
foreach ( $numbers as $n ) {
	rpw_eq( $n[1], RPW_Extractor::normalize_number( $n[0] ), 'number ' . $n[0] );
}
rpw_eq( 1299.0, RPW_Extractor::normalize_number( '1299.00', true ), 'machine form 1299.00' );

// Variant hints are cut by characters, not bytes, so a Persian letter is never split (and
// a 52-letter hint mixing Persian and Latin is kept whole).
$rpw_hint = str_repeat( 'مشکی', 13 );
rpw_eq( $rpw_hint, RPW_Extractor::limit_chars( $rpw_hint, 100 ), '52 Persian letters kept whole' );
rpw_eq( 100, preg_match_all( '/./su', RPW_Extractor::limit_chars( str_repeat( 'ب', 101 ), 100 ) ), '101 Persian letters cut to 100 letters' );
rpw_eq( 1, preg_match( '//u', RPW_Extractor::limit_chars( 'ab' . str_repeat( 'سفید', 40 ), 100 ) ), 'cut text is still valid UTF-8' );
rpw_eq( 'abc', RPW_Extractor::limit_chars( 'abc', 100 ), 'short text unchanged' );
rpw_eq( 1.299, RPW_Extractor::normalize_number( '1.299', true ), 'machine form 1.299 stays decimal' );

// Page fixtures.
$cases = array(
	'jsonld-basic.html'     => array( 129.99, 'USD', true, 'json-ld' ),
	'jsonld-graph.html'     => array( 45900000.0, 'IRR', true, 'json-ld' ),
	'jsonld-offers.html'    => array( 899.0, 'EUR', true, 'json-ld' ),
	'jsonld-aggregate.html' => array( 19.5, 'GBP', null, 'json-ld' ),
	'meta-og.html'          => array( 349.0, 'USD', null, 'meta' ),
	'microdata.html'        => array( 2499000.0, 'IRR', false, 'microdata' ),
	'shopify-style.html'    => array( 59.0, 'CAD', true, 'json-ld' ),
	'none.html'             => array( null, null, null, 'none' ),
	'iran-toman-labelled-irr.html' => array( 365165000.0, 'IRT', null, 'json-ld+unit-from-page' ),
	'iran-code-before-price.html'  => array( 200000.0, 'IRT', true, 'json-ld+unit-from-page' ),
	'iran-real-rial.html'   => array( 24990000.0, 'IRR', null, 'json-ld' ),
	'iran-no-currency.html' => array( 12500000.0, 'IRT', null, 'meta+unit-from-page' ),
);
foreach ( $cases as $file => $want ) {
	$r = RPW_Extractor::extract( file_get_contents( __DIR__ . '/fixtures/' . $file ) );
	rpw_eq( $want[0], $r['price'], "$file price" );
	rpw_eq( $want[1], $r['currency'], "$file currency" );
	rpw_eq( $want[2], $r['in_stock'], "$file in_stock" );
	rpw_eq( $want[3], $r['source'], "$file source" );
}
rpw_eq( null, RPW_Extractor::extract( '' )['price'], 'empty html' );

// A Shopify-style page: one offer per variant, plus og:price tags.
$shopify = file_get_contents( __DIR__ . '/fixtures/shopify-style.html' );
foreach ( array( 'words', 'id' ) as $mode ) {
	$r = RPW_Extractor::extract( $shopify, 'BAG-NAVY', '', $mode );
	rpw_eq( 64.5, $r['price'], "shopify-style: the second SKU picks the second offer ({$mode})" );
	rpw_eq( 'CAD', $r['currency'], "shopify-style: second offer currency ({$mode})" );
	rpw_eq( true, $r['matched'], "shopify-style: second offer confirmed ({$mode})" );
}
$r = RPW_Extractor::extract( $shopify, 'BAG-MOSS', '', 'id' );
rpw_eq( 49.0, $r['price'], 'shopify-style: a sold-out variant is still read when asked for' );
rpw_eq( false, $r['in_stock'], 'shopify-style: and reported as out of stock' );
$r = RPW_Extractor::extract( $shopify, 'BAG-RED', '', 'id' );
rpw_eq( null, $r['price'], 'shopify-style: an unknown SKU gives no price' );
$r = RPW_Extractor::extract( preg_replace( '#<script.*?</script>#s', '', $shopify ) );
rpw_eq( 59.0, $r['price'], 'shopify-style: og:price:amount is read when there is no JSON-LD' );
rpw_eq( 'CAD', $r['currency'], 'shopify-style: og:price:currency is read when there is no JSON-LD' );

// --- Regression tests for wrong or lost price data. ---

// 1. Three-decimal currencies: "1.234" in machine-readable data is 1.234, not 1234.
$r = RPW_Extractor::extract( '<html><head><meta property="product:price:amount" content="1.234"><meta property="product:price:currency" content="KWD"></head></html>' );
rpw_eq( 1.234, $r['price'], 'meta 1.234 KWD stays decimal' );
rpw_eq( 'KWD', $r['currency'], 'meta KWD currency' );
$r = RPW_Extractor::extract( '<div itemscope itemtype="https://schema.org/Offer"><span itemprop="price" content="1.234">1.234</span><meta itemprop="priceCurrency" content="KWD"></div>' );
rpw_eq( 1.234, $r['price'], 'microdata content 1.234 stays decimal' );
$r = RPW_Extractor::extract( '<script type="application/ld+json">{"@type":"Product","offers":{"@type":"Offer","price":"1.234","priceCurrency":"KWD"}}</script>' );
rpw_eq( 1.234, $r['price'], 'json-ld "1.234" stays decimal' );
rpw_eq( 1299000.0, RPW_Extractor::normalize_number( '1.299.000', true ), 'machine form 1.299.000 is thousands' );
rpw_eq( 1234.0, RPW_Extractor::normalize_number( '1.234' ), 'text for people: 1.234 is thousands' );
$r = RPW_Extractor::extract( '<div itemscope itemtype="https://schema.org/Offer"><span itemprop="price">۱٬۲۵۰٬۰۰۰</span></div>' );
rpw_eq( 1250000.0, $r['price'], 'microdata text price still read as written for people' );

// 2. A nested offer keeps its currency and stock status.
$nested = '<script type="application/ld+json">{"@type":"Product","name":"Phone","offers":{"@type":"AggregateOffer","priceCurrency":"EUR","offers":[{"@type":"Offer","price":"499","availability":"https://schema.org/OutOfStock"}]}}</script>';
$r      = RPW_Extractor::extract( $nested );
rpw_eq( 499.0, $r['price'], 'nested offer price' );
rpw_eq( 'EUR', $r['currency'], 'nested offer inherits parent currency' );
rpw_eq( false, $r['in_stock'], 'nested offer keeps out-of-stock' );
$nested2 = '<script type="application/ld+json">{"@type":"Product","offers":{"@type":"AggregateOffer","offers":[{"@type":"Offer","price":"10","priceCurrency":"USD","availability":"InStock"}]}}</script>';
$r       = RPW_Extractor::extract( $nested2 );
rpw_eq( 'USD', $r['currency'], 'nested offer own currency' );
rpw_eq( true, $r['in_stock'], 'nested offer own stock status' );

// 3. Currency meta written with name= instead of property=.
$r = RPW_Extractor::extract( '<meta name="product:price:amount" content="349.00"><meta name="product:price:currency" content="usd">' );
rpw_eq( 349.0, $r['price'], 'meta name= price' );
rpw_eq( 'USD', $r['currency'], 'meta name= currency' );
$r = RPW_Extractor::extract( '<meta property="og:price:amount" content="20"><meta name="og:price:currency" content="GBP"><meta property="product:availability" content="out of stock">' );
rpw_eq( 'GBP', $r['currency'], 'og currency with name=' );
rpw_eq( false, $r['in_stock'], 'meta availability' );

// 4. Variants: without a hint the first product is used; with a hint, the matching offer.
$variants = '<script type="application/ld+json">{"@context":"https://schema.org","@type":"ProductGroup","name":"Galaxy S30","hasVariant":['
	. '{"@type":"Product","name":"Galaxy S30 128GB Black","sku":"S30-128-BK","gtin13":"8800000000011","color":"Black","offers":{"@type":"Offer","price":"700","priceCurrency":"EUR","availability":"InStock"}},'
	. '{"@type":"Product","name":"Galaxy S30 256GB Black","sku":"S30-256-BK","color":"Black","offers":{"@type":"Offer","price":"800","priceCurrency":"EUR","availability":"InStock"}},'
	. '{"@type":"Product","sku":"S30-256-BL","color":"Blue","size":"256GB","offers":{"@type":"Offer","price":"820","priceCurrency":"EUR","availability":"OutOfStock"}}'
	. ']}</script>'
	. '<script type="application/ld+json">{"@type":"Product","name":"Case for Galaxy S30","sku":"CASE-1","offers":{"@type":"Offer","price":"15","priceCurrency":"EUR"}}</script>';
$r        = RPW_Extractor::extract( $variants );
rpw_eq( 700.0, $r['price'], 'no hint: first product on the page' );
rpw_eq( 4, $r['candidates'], 'all offers are counted' );
rpw_eq( null, $r['matched'], 'no hint: matched is null' );
$r = RPW_Extractor::extract( $variants, 'S30-256-BK' );
rpw_eq( 800.0, $r['price'], 'hint by SKU' );
rpw_eq( true, $r['matched'], 'hint by SKU matched' );
rpw_eq( 'S30-256-BK', $r['sku'], 'matched SKU reported' );
$r = RPW_Extractor::extract( $variants, '8800000000011' );
rpw_eq( 700.0, $r['price'], 'hint by GTIN' );
$r = RPW_Extractor::extract( $variants, '256gb BLUE' );
rpw_eq( 820.0, $r['price'], 'hint by words (size + colour, any case)' );
rpw_eq( false, $r['in_stock'], 'matched variant stock status' );
rpw_eq( 'Galaxy S30', $r['name'], 'variant without a name takes the group name' );
$r = RPW_Extractor::extract( $variants, '۲۵۶gb black' );
rpw_eq( 800.0, $r['price'], 'hint with Persian digits' );
$r = RPW_Extractor::extract( $variants, '512GB' );
rpw_eq( null, $r['price'], 'hint that matches nothing gives no price' );
rpw_eq( false, $r['matched'], 'hint that matches nothing: matched is false' );
$r = RPW_Extractor::extract( '<meta property="og:price:amount" content="20">', '256GB' );
rpw_eq( 20.0, $r['price'], 'meta price with a hint is still read' );
rpw_eq( null, $r['matched'], 'meta price cannot be verified against a hint' );

// Offers with their own names inside one product.
$offers = '<script type="application/ld+json">{"@type":"Product","name":"Tablet","offers":[{"@type":"Offer","name":"64 GB","sku":"T-64","price":"300","priceCurrency":"USD"},{"@type":"Offer","name":"128 GB","sku":"T-128","price":"380","priceCurrency":"USD"}]}</script>';
rpw_eq( 300.0, RPW_Extractor::extract( $offers )['price'], 'offers of one product: lowest without a hint' );
rpw_eq( 380.0, RPW_Extractor::extract( $offers, 'tablet 128' )['price'], 'offer name and product name both match' );

// An exact identifier beats a cheaper offer whose identifier only contains it.
$exact = '<script type="application/ld+json">{"@type":"Product","name":"Shirt","offers":[{"@type":"Offer","sku":"ABC","price":"100","priceCurrency":"USD","availability":"https://schema.org/InStock"},{"@type":"Offer","sku":"ABC-XL","price":"50","priceCurrency":"USD","availability":"https://schema.org/InStock"}]}</script>';
$r     = RPW_Extractor::extract( $exact, 'ABC' );
rpw_eq( 100.0, $r['price'], 'exact SKU wins over a cheaper SKU that contains it' );
rpw_eq( 'ABC', $r['sku'], 'exact SKU reported' );
rpw_eq( 50.0, RPW_Extractor::extract( $exact, 'abc-xl' )['price'], 'other exact SKU, any case' );
rpw_eq( 50.0, RPW_Extractor::extract( $exact, 'shirt' )['price'], 'words still match every offer, lowest wins' );

// AggregateOffer: nested offers first, lowPrice only as a fallback.
$agg = '<script type="application/ld+json">{"@type":"Product","name":"Phone","offers":{"@type":"AggregateOffer","lowPrice":"10","highPrice":"100","priceCurrency":"USD","offers":[{"@type":"Offer","sku":"P-OLD","price":"10","availability":"https://schema.org/OutOfStock"},{"@type":"Offer","sku":"P-NEW","price":"100","availability":"https://schema.org/InStock"}]}}</script>';
$r   = RPW_Extractor::extract( $agg );
rpw_eq( 100.0, $r['price'], 'aggregate: the in-stock nested offer, not lowPrice of a sold-out one' );
rpw_eq( true, $r['in_stock'], 'aggregate: stock known from the nested offer' );
rpw_eq( 'USD', $r['currency'], 'aggregate: nested offer takes the parent currency' );
$r = RPW_Extractor::extract( $agg, 'P-NEW' );
rpw_eq( 100.0, $r['price'], 'aggregate: nested variant can be matched by SKU' );
rpw_eq( true, $r['matched'], 'aggregate: nested variant matched' );
rpw_eq( 10.0, RPW_Extractor::extract( '<script type="application/ld+json">{"@type":"Product","offers":{"@type":"AggregateOffer","lowPrice":"10","highPrice":"20","priceCurrency":"USD"}}</script>' )['price'], 'aggregate without nested offers: lowPrice' );
rpw_eq( 15.0, RPW_Extractor::extract( '<script type="application/ld+json">{"@type":"Product","offers":{"@type":"AggregateOffer","lowPrice":"15","offers":[{"@type":"Offer"}]}}</script>' )['price'], 'aggregate whose nested offers have no price: lowPrice' );

// Offers in different currencies are not compared as bare numbers.
$multi = '<script type="application/ld+json">{"@type":"Product","name":"Lamp","offers":[{"@type":"Offer","price":"100","priceCurrency":"USD"},{"@type":"Offer","price":"90","priceCurrency":"GBP"}]}</script>';
$r     = RPW_Extractor::extract( $multi );
rpw_eq( 100.0, $r['price'], 'mixed currencies: compared within the first currency only' );
rpw_eq( 'USD', $r['currency'], 'mixed currencies: first currency kept' );
$r = RPW_Extractor::extract( $multi, '', 'gbp' );
rpw_eq( 90.0, $r['price'], 'mixed currencies: the link currency is preferred' );
rpw_eq( 'GBP', $r['currency'], 'mixed currencies: preferred currency reported' );
rpw_eq( 100.0, RPW_Extractor::extract( $multi, '', 'EUR' )['price'], 'mixed currencies: unknown preference falls back to the first' );
$r = RPW_Extractor::extract( '<script type="application/ld+json">{"@type":"Product","offers":[{"@type":"Offer","price":"100","priceCurrency":"EUR"},{"@type":"Offer","price":"80"}]}</script>' );
rpw_eq( 100.0, $r['price'], 'an offer with no currency is not compared with offers that state one' );
rpw_eq( 'EUR', $r['currency'], 'the offer with a stated currency is used' );
$r = RPW_Extractor::extract( '<script type="application/ld+json">{"@type":"Product","offers":[{"@type":"Offer","price":"100"},{"@type":"Offer","price":"80"}]}</script>' );
rpw_eq( 80.0, $r['price'], 'when no offer states a currency, all are compared' );
rpw_eq( null, $r['currency'], 'and the currency is reported as unknown' );

// --- 0.2.4: values of one microdata offer are never taken from another offer. ---
$two = '<div itemscope itemtype="https://schema.org/Offer"><meta itemprop="price" content="10"></div><div itemscope itemtype="https://schema.org/Offer"><meta itemprop="price" content="100"><meta itemprop="priceCurrency" content="GBP"><link itemprop="availability" href="https://schema.org/OutOfStock"></div>';
$r   = RPW_Extractor::extract( $two );
rpw_eq( 10.0, $r['price'], 'microdata: first offer read' );
rpw_eq( null, $r['currency'], 'microdata: currency of another offer is not borrowed' );
rpw_eq( null, $r['in_stock'], 'microdata: stock of another offer is not borrowed' );
$shared = '<div itemscope itemtype="https://schema.org/Product"><span itemprop="name">Kettle</span><meta itemprop="priceCurrency" content="EUR"><div itemprop="offers" itemscope itemtype="https://schema.org/Offer"><meta itemprop="price" content="30"></div></div>';
$r      = RPW_Extractor::extract( $shared );
rpw_eq( 'EUR', $r['currency'], 'microdata: currency of the product that contains the offer is used' );
rpw_eq( 'Kettle', $r['name'], 'microdata: product name read' );
$loose = '<span itemprop="price" content="25"></span><span itemprop="priceCurrency" content="USD"></span>';
rpw_eq( 'USD', RPW_Extractor::extract( $loose )['currency'], 'microdata without items: loose currency still read' );
$variants = '<div itemscope itemtype="https://schema.org/Product"><span itemprop="name">Phone</span>'
	. '<div itemprop="offers" itemscope itemtype="https://schema.org/Offer"><span itemprop="name">128GB</span><meta itemprop="price" content="500"><meta itemprop="priceCurrency" content="USD"></div>'
	. '<div itemprop="offers" itemscope itemtype="https://schema.org/Offer"><span itemprop="name">256GB</span><meta itemprop="price" content="600"><meta itemprop="priceCurrency" content="USD"></div></div>';
$r = RPW_Extractor::extract( $variants, '256GB' );
rpw_eq( 600.0, $r['price'], 'microdata: variant hint picks the matching offer' );
rpw_eq( true, $r['matched'], 'microdata: hint verified' );
$r = RPW_Extractor::extract( $variants, '512GB' );
rpw_eq( null, $r['price'], 'microdata: hint that matches no offer gives no price' );
rpw_eq( false, $r['matched'], 'microdata: hint not matched' );
$r = RPW_Extractor::extract( '<div itemscope itemtype="https://schema.org/Offer"><meta itemprop="price" content="7"></div>', '256GB' );
rpw_eq( 7.0, $r['price'], 'microdata with nothing to match against: price kept' );
rpw_eq( null, $r['matched'], 'microdata with nothing to match against: not verified' );

// --- 0.2.4: meta tags are checked against the page title. ---
$r = RPW_Extractor::extract( '<meta property="og:price:amount" content="50"><meta property="og:title" content="Phone 128GB">', '256GB' );
rpw_eq( null, $r['price'], 'meta: title naming another variant gives no price' );
rpw_eq( false, $r['matched'], 'meta: hint not matched' );
$r = RPW_Extractor::extract( '<meta property="og:price:amount" content="50"><meta property="og:title" content="Phone 256 GB">', 'phone 256' );
rpw_eq( 50.0, $r['price'], 'meta: title naming the variant gives the price' );
rpw_eq( true, $r['matched'], 'meta: hint matched' );

// --- 0.2.4: toman written without separators, with spaces or with Arabic digits. ---
$jl = '<script type="application/ld+json">{"@type":"Product","offers":{"price":12500000,"priceCurrency":"IRR"}}</script>';
rpw_eq( 'IRT', RPW_Extractor::extract( $jl . '<p>12500000 تومان</p>' )['currency'], 'ungrouped toman amount' );
rpw_eq( 'IRT', RPW_Extractor::extract( $jl . '<p>۱۲۵۰۰۰۰۰ تومان</p>' )['currency'], 'ungrouped Persian toman amount' );
rpw_eq( 'IRT', RPW_Extractor::extract( $jl . '<p>12 500 000 تومان</p>' )['currency'], 'space-grouped toman amount' );
rpw_eq( 'IRT', RPW_Extractor::extract( $jl . '<p>١٢٬٥٠٠٬٠٠٠ تومان</p>' )['currency'], 'Arabic-digit toman amount' );
rpw_eq( 'IRR', RPW_Extractor::extract( $jl . '<p>125000000 تومان</p>' )['currency'], 'a different number does not count' );
rpw_eq( 'IRR', RPW_Extractor::extract( $jl . '<p>2 12500000 تومان</p><p>12500000 ریال</p>' )['currency'], 'numbers next to each other are not joined' );

// Odd data must not break the reader.
rpw_eq( null, RPW_Extractor::extract( '<script type="application/ld+json">{"@type":["Product"],"offers":{"price":{"x":1},"priceCurrency":["USD"]}}</script>' )['price'], 'non-scalar price ignored' );
rpw_eq( 5.0, RPW_Extractor::extract( '<script type="application/ld+json">{"@type":"WebPage","mainEntity":{"@type":"Product","offers":{"price":5}}}</script>' )['price'], 'product inside mainEntity' );

// A huge or hostile page must not make a check slow (0.2.4 took over a minute for this one).
$offers = str_repeat( '<div itemprop="offers" itemscope itemtype="https://schema.org/Offer"><meta itemprop="price" content="10"><meta itemprop="priceCurrency" content="USD"><span itemprop="name">x</span></div>', 5000 );
$start  = microtime( true );
$r      = RPW_Extractor::extract( '<div itemscope itemtype="https://schema.org/Product"><span itemprop="name">P</span>' . $offers . '</div>', 'x' );
rpw_eq( true, microtime( true ) - $start < 5, 'microdata with 5000 offers is read in a few seconds' );
rpw_eq( 10.0, $r['price'], 'and still gives the price' );
$long = RPW_Extractor::extract( '<div itemscope itemtype="https://schema.org/Offer"><span itemprop="name">' . str_repeat( 'ب', 1000 ) . '</span><meta itemprop="price" content="3"></div>' );
rpw_eq( 300, (int) preg_match_all( '/./su', $long['name'] ), 'a very long name is cut to 300 characters' );
rpw_eq( true, (bool) preg_match( '//u', $long['name'] ), 'without breaking a Persian character' );

// --- 0.2.10: the link's currency is not overwritten by an offer's currency while offers are read. ---
$two = '<div itemscope itemtype="https://schema.org/Product"><span itemprop="name">X</span>'
	. '<div itemprop="offers" itemscope itemtype="https://schema.org/Offer"><meta itemprop="priceCurrency" content="USD"><span itemprop="price" content="100">100</span></div>'
	. '<div itemprop="offers" itemscope itemtype="https://schema.org/Offer"><meta itemprop="priceCurrency" content="GBP"><span itemprop="price" content="90">90</span></div></div>';
$r = RPW_Extractor::extract( $two, '', 'USD' );
rpw_eq( 100.0, $r['price'], 'microdata: a USD link gets the USD offer' );
rpw_eq( 'USD', $r['currency'], 'microdata: and its currency' );
$r = RPW_Extractor::extract( $two, '', 'GBP' );
rpw_eq( 90.0, $r['price'], 'microdata: a GBP link gets the GBP offer' );

// --- 0.2.11: a minus sign is kept, so a negative price is rejected instead of read as positive. ---
rpw_eq( null, RPW_Extractor::extract( '<script type="application/ld+json">{"@type":"Product","offers":{"price":"-1","priceCurrency":"USD"}}</script>' )['price'], 'json-ld: "-1" is not a price of 1' );
rpw_eq( null, RPW_Extractor::extract( '<meta property="product:price:amount" content="-5"><meta property="product:price:currency" content="USD">' )['price'], 'meta: -5 is not a price of 5' );
rpw_eq( null, RPW_Extractor::extract( '<div itemscope itemtype="https://schema.org/Offer"><span itemprop="price">−20</span></div>' )['price'], 'microdata: a Unicode minus counts too' );
rpw_eq( -1234.5, RPW_Extractor::normalize_number( '-1.234,50' ), 'the sign is kept by the number reader' );
rpw_eq( 1234.5, RPW_Extractor::normalize_number( 'USD - 1.234,50' ), 'a dash with a space before the number is not a minus' );

// --- 0.2.12: machine-readable prices are read as whole numbers; cut-out numbers in text are rejected. ---
rpw_eq( 0.99, RPW_Extractor::normalize_number( '.99', true ), 'machine: ".99" is 0.99, not 99' );
rpw_eq( -0.99, RPW_Extractor::normalize_number( '-.99', true ), 'machine: "-.99" keeps its sign' );
rpw_eq( 1000.0, RPW_Extractor::normalize_number( '1e3', true ), 'machine: "1e3" is 1000, not 1' );
rpw_eq( 150.0, RPW_Extractor::normalize_number( '1.5E2', true ), 'machine: "1.5E2" is 150' );
rpw_eq( 1.234, RPW_Extractor::normalize_number( '1.234', true ), 'machine: "1.234" is still a decimal' );
rpw_eq( 1299000.0, RPW_Extractor::normalize_number( '1.299.000', true ), 'machine: "1.299.000" is still thousands' );
rpw_eq( null, RPW_Extractor::normalize_number( '$.99' ), 'text: "$.99" is not 99' );
rpw_eq( null, RPW_Extractor::normalize_number( '1e3 USD' ), 'text: "1e3" is not 1' );
rpw_eq( 1299.0, RPW_Extractor::normalize_number( 'Rs.1,299' ), 'text: "Rs.1,299" is still read' );
rpw_eq( 0.99, RPW_Extractor::extract( '<script type="application/ld+json">{"@type":"Product","offers":{"price":".99","priceCurrency":"USD"}}</script>' )['price'], 'json-ld: ".99" gives 0.99' );

// --- 0.2.13: exact-code mode and whole-word matching. ---
$offers = '<script type="application/ld+json">{"@type":"Product","name":"Phone","offers":['
	. '{"@type":"Offer","sku":"ABC-XL","name":"Phone XL infrared","price":"90","priceCurrency":"USD"},'
	. '{"@type":"Offer","sku":"ABC-M","name":"Phone M 1280","price":"95","priceCurrency":"USD"}]}</script>';
$r = RPW_Extractor::extract( $offers, 'ABC', '', 'id' );
rpw_eq( null, $r['price'], 'id mode: "ABC" does not pick "ABC-XL"' );
rpw_eq( false, $r['matched'], 'id mode: reported as variant not found' );
$r = RPW_Extractor::extract( $offers, 'abc-m', '', 'id' );
rpw_eq( 95.0, $r['price'], 'id mode: an exact code (any case) is found' );
rpw_eq( true, $r['matched'], 'id mode: and confirmed' );
$r = RPW_Extractor::extract( $offers, 'Phone XL', '', 'id' );
rpw_eq( null, $r['price'], 'id mode: words in the name do not count' );
$r = RPW_Extractor::extract( $offers, 'red' );
rpw_eq( false, $r['matched'], 'words: "red" does not match "infrared"' );
$r = RPW_Extractor::extract( $offers, '128' );
rpw_eq( false, $r['matched'], 'words: "128" does not match "1280"' );
$r = RPW_Extractor::extract( $offers, 'xl' );
rpw_eq( 90.0, $r['price'], 'words: a whole word still matches' );
rpw_eq( true, RPW_Extractor::matches( array( 'name' => 'Galaxy A55 128GB', 'color' => '', 'size' => '', 'sku' => '', 'gtin' => '', 'mpn' => '', 'url' => '' ), '128' ), 'words: "128" still matches "128GB"' );
rpw_eq( true, RPW_Extractor::matches( array( 'name' => 'گوشی رنگ مشکی‌مات', 'color' => '', 'size' => '', 'sku' => '', 'gtin' => '', 'mpn' => '', 'url' => '' ), 'مشکی' ), 'words: Persian word before a zero-width non-joiner' );
rpw_eq( false, RPW_Extractor::matches( array( 'name' => 'آبیاری', 'color' => '', 'size' => '', 'sku' => '', 'gtin' => '', 'mpn' => '', 'url' => '' ), 'آبی' ), 'words: Persian "آبی" does not match "آبیاری"' );
$r = RPW_Extractor::extract( '<meta property="og:price:amount" content="50"><meta property="og:title" content="Phone ABC">', 'ABC', '', 'id' );
rpw_eq( null, $r['matched'], 'id mode on meta tags: not confirmed (no codes there)' );

// Large pages: a script of several megabytes must not hide the price or the unit.
$big  = '<script>var a="' . str_repeat( 'abcdefghi ', 300000 ) . '";</script>';
$usd  = '<script type="application/ld+json">{"@type":"Product","name":"Phone","offers":{"price":"100","priceCurrency":"USD"}}</script>';
$rial = '<script type="application/ld+json">{"@type":"Product","name":"Phone","offers":{"price":"1500000","priceCurrency":"IRR"}}</script>';
rpw_eq( 100.0, RPW_Extractor::extract( '<!-- note -->' . $big . $usd )['price'], 'large page: price found when the page has a comment' );
rpw_eq( null, RPW_Extractor::extract( $big . '<!-- ' . $usd . ' -->' )['price'], 'large page: a commented-out price is still ignored' );
rpw_eq( 'IRT', RPW_Extractor::extract( $big . $rial . '<p>1,500,000 تومان</p>' )['currency'], 'large page: the toman unit on the page is still read' );
rpw_eq( 'IRT', RPW_Extractor::extract( '<!-- note -->' . $big . $rial . '<p>1,500,000 تومان</p>' )['currency'], 'large page with a comment: the toman unit is still read' );
$r = RPW_Extractor::extract( '<script type="application/ld+json">{"@type":"Product","description":"' . str_repeat( 'abcdefghi ', 300000 ) . '","offers":{"price":"5","priceCurrency":"USD"}}</script>' );
rpw_eq( 5.0, $r['price'], 'large page: a product data block of 3 MB is read' );
rpw_eq( 100.0, RPW_Extractor::extract( '<script>var open = "<!--";</script>' . $usd . '<!-- end -->' )['price'], 'a comment mark inside a script hides nothing' );
rpw_eq( 100.0, RPW_Extractor::extract( '<!-- not closed ' . $usd )['price'], 'a comment that never ends hides nothing' );

// Pages that are not UTF-8.
$cyr = "\xD2\xE5\xEB\xE5\xF4\xEE\xED"; // "Телефон" in windows-1251.
$ld  = '<script type="application/ld+json">{"@type":"Product","name":"' . $cyr . '","offers":{"price":"100","priceCurrency":"RUB"}}</script>';
$r   = RPW_Extractor::extract( '<meta charset="windows-1251">' . $ld, 'Телефон' );
rpw_eq( 100.0, $r['price'], 'windows-1251 page: JSON-LD price' );
rpw_eq( 'Телефон', $r['name'], 'windows-1251 page: name in the right letters' );
$r = RPW_Extractor::extract( RPW_Extractor::declare_charset( $ld, 'text/html; charset=windows-1251' ) );
rpw_eq( 'Телефон', $r['name'], 'charset given only in the HTTP header' );
rpw_eq( 'é', RPW_Extractor::declare_charset( 'é', 'text/html; charset=windows-1251' ), 'text that is already UTF-8 is not converted' );
$r = RPW_Extractor::extract( RPW_Extractor::declare_charset( '<div itemscope><span itemprop="name">' . $cyr . '</span><meta itemprop="price" content="7"></div>', 'text/html; charset=windows-1251' ) );
rpw_eq( 'Телефон', $r['name'], 'charset given only in the HTTP header: microdata' );
$r = RPW_Extractor::extract( '<meta charset="no-such-charset">' . $ld );
rpw_eq( 100.0, $r['price'], 'unknown charset: the price is still read' );
$r = RPW_Extractor::extract( str_replace( $cyr, "Phone \xC3 x", $ld ) );
rpw_eq( 100.0, $r['price'], 'one broken byte does not hide the price' );
$toman = "\xCA\xE6\xE3\xC7\xE4"; // "تومان" in windows-1256.
$r     = RPW_Extractor::extract( '<meta http-equiv="Content-Type" content="text/html; charset=windows-1256">' . $rial . '<p>1,500,000 ' . $toman . '</p>' );
rpw_eq( 'IRT', $r['currency'], 'windows-1256 page: the toman unit on the page is read' );

// A type written as a full schema.org address.
$r = RPW_Extractor::extract( str_replace( '"@type":"Product"', '"@type":"http://schema.org/Product"', $usd ) );
rpw_eq( 100.0, $r['price'], 'a type written as http://schema.org/Product is a product' );

// A number that starts with zero has no thousands separator.
rpw_eq( 0.5, RPW_Extractor::normalize_number( '0.500' ), '"0.500" is a half, not 500' );
rpw_eq( 0.925, RPW_Extractor::normalize_number( '0,925 KWD' ), '"0,925" is a decimal' );
rpw_eq( 1105.0, RPW_Extractor::normalize_number( '1,105' ), '"1,105" is still thousands' );

// Every schema.org availability value, written in the ways pages use.
$stock = array(
	'InStock'             => true,
	'LimitedAvailability' => true,
	'OnlineOnly'          => true,
	'InStoreOnly'         => true,
	'OutOfStock'          => false,
	'SoldOut'             => false,
	'Discontinued'        => false,
	'PreOrder'            => false,
	'PreSale'             => false,
	'BackOrder'           => false,
	'MadeToOrder'         => null,
	'Reserved'            => null,
	'NoSuchValue'         => null,
	''                    => null,
);
foreach ( $stock as $value => $want ) {
	foreach ( array( 'https://schema.org/', 'http://schema.org/', '' ) as $prefix ) {
		$offer = array( 'price' => '5', 'priceCurrency' => 'USD', 'availability' => $prefix . $value );
		$r     = RPW_Extractor::extract( '<script type="application/ld+json">' . json_encode( array( '@type' => 'Product', 'offers' => $offer ) ) . '</script>' );
		rpw_eq( $want, $r['in_stock'], 'availability "' . $prefix . $value . '"' );
		$r = RPW_Extractor::extract( '<div itemscope><meta itemprop="price" content="5"><link itemprop="availability" href="' . $prefix . $value . '"></div>' );
		rpw_eq( $want, $r['in_stock'], 'availability "' . $prefix . $value . '" in microdata' );
	}
}
$r = RPW_Extractor::extract( '<script type="application/ld+json">{"@type":"Product","offers":{"price":"5","priceCurrency":"USD"}}</script>' );
rpw_eq( null, $r['in_stock'], 'no availability on the page: unknown' );

// A number right before the price ("XC-190 200,000 toman") is not part of the price.
foreach ( array( 'XC-190 200,000 تومان', 'XC-190 ۲۰۰٬۰۰۰ تومان', '12 200,000 تومان', '256 200.000 تومان', '200 000 تومان', '200000 تومان' ) as $text ) {
	rpw_eq( 'IRT', RPW_Extractor::shown_iranian_unit( "<p>{$text}</p>", 200000.0 ), "unit after: {$text}" );
}
rpw_eq( null, RPW_Extractor::shown_iranian_unit( '<p>190,200,000 تومان</p>', 200000.0 ), 'the end of a longer number is not the price' );

// Several prices in one offer: the one customers pay now, in whatever order they are listed.
$spec = static function ( array $prices ) {
	$list = array();
	foreach ( $prices as $p ) {
		$list[] = array( '@type' => 'UnitPriceSpecification', 'price' => $p[0], 'priceCurrency' => 'EUR' ) + ( isset( $p[1] ) ? array( 'priceType' => $p[1] ) : array() );
	}
	$offer = array( '@type' => 'Offer', 'priceSpecification' => $list );
	return RPW_Extractor::extract( '<script type="application/ld+json">' . json_encode( array( '@type' => 'Product', 'offers' => array( $offer ) ) ) . '</script>' );
};
foreach ( array( 'ListPrice', 'RegularPrice', 'MSRP', 'SRP', 'StrikethroughPrice' ) as $type ) {
	foreach ( array( 'https://schema.org/', 'http://schema.org/', '' ) as $prefix ) {
		$old = array( '30.00', $prefix . $type );
		rpw_eq( 20.0, $spec( array( $old, array( '20.00' ) ) )['price'], "{$prefix}{$type} first, then the price now" );
		rpw_eq( 20.0, $spec( array( array( '20.00' ), $old ) )['price'], "the price now, then {$prefix}{$type}" );
	}
}
rpw_eq( 20.0, $spec( array( array( '30.00' ), array( '20.00', 'https://schema.org/SalePrice' ) ) )['price'], 'a price marked as sale price wins over one with no mark' );
rpw_eq( 20.0, $spec( array( array( '30.00', 'https://schema.org/ListPrice' ), array( '20.00', 'https://schema.org/SalePrice' ) ) )['price'], 'list price first, then sale price' );
rpw_eq( 30.0, $spec( array( array( '30.00', 'https://schema.org/ListPrice' ) ) )['price'], 'a list price alone is the price' );
rpw_eq( null, $spec( array( array( '30.00', 'https://schema.org/StrikethroughPrice' ) ) )['price'], 'a crossed-out price alone is not the price' );
rpw_eq( 'EUR', $spec( array( array( '30.00', 'ListPrice' ), array( '20.00' ) ) )['currency'], 'the currency comes with the price' );
rpw_eq( 30.0, $spec( array( array( '30.00' ), array( '25.00' ) ) )['price'], 'two prices with no mark: the first, as before' );
rpw_eq( 20.0, $spec( array( array( '', 'https://schema.org/SalePrice' ), array( '20.00' ) ) )['price'], 'an empty sale price is skipped' );

// Small mistakes in the product data.
$good   = '{"@type":"Product","name":"A, ] and , } // --> B","offers":{"price":"9.90","priceCurrency":"EUR"}}';
$broken = array(
	'comma before }'          => str_replace( '"EUR"}', '"EUR",}', $good ),
	'comma before ]'          => str_replace( array( '"offers":{', '"EUR"}' ), array( '"offers":[{', '"EUR"} , ]' ), $good ),
	'HTML comment, // before' => "<!--\n{$good}\n//-->",
	'// before both marks'    => "//<!--\n{$good}\n//-->",
	'CDATA with //'           => "//<![CDATA[\n{$good}\n//]]>",
	'line break in a text'    => str_replace( '","offers"', "\r\n\tC\",\"offers\"", $good ),
	'comma and comment'       => "<!--\n" . str_replace( '"EUR"}', "\"EUR\",\n}", $good ) . "\n// -->",
);
foreach ( $broken as $what => $json ) {
	$page = '<html><script type="application/ld+json">' . $json . '</script></html>';
	$r    = RPW_Extractor::extract( $page );
	rpw_eq( 9.9, $r['price'], "broken data: {$what}" );
	rpw_eq( 'A, ] and , } // --> B', substr( $r['name'], 0, 21 ), "broken data: {$what}, texts are not changed" );
	rpw_eq( null, RPW_Extractor::extract( $page, '', '', 'words', true )['price'], "strict reading: {$what} is not read" );
}
foreach ( array( "<!--{$good}-->", "/*<![CDATA[*/{$good}/*]]>*/", $good ) as $json ) {
	rpw_eq( 9.9, RPW_Extractor::extract( '<script type="application/ld+json">' . $json . '</script>', '', '', 'words', true )['price'], 'strict reading still accepts valid data' );
}
foreach ( array( '{"@type":"Product","offers":{"price":"9.90"', '{,}', 'not json,}', '{"@type":"Product" "offers":{"price":"9.90"}}' ) as $json ) {
	rpw_eq( null, RPW_Extractor::extract( '<script type="application/ld+json">' . $json . '</script>' )['price'], 'data that is too broken gives no price' );
}
$long = str_replace( '"EUR"}', '"EUR",}', str_replace( 'A, ] and', str_repeat( 'text \\" , } ', 120000 ) . ' and', $good ) );
rpw_eq( 9.9, RPW_Extractor::extract( '<script type="application/ld+json">' . $long . '</script>' )['price'], 'a comma too many in more than 1 MB of data' );

// Meta tags with a sale price: customers pay the sale price while the sale runs.
$sale_page = static function ( $tags ) {
	$html = '';
	foreach ( $tags as $name => $value ) {
		$html .= '<meta property="' . $name . '" content="' . $value . '">';
	}
	return '<html><head>' . $html . '</head><body></body></html>';
};
$base = array(
	'product:price:amount'        => '20',
	'product:price:currency'      => 'EUR',
	'product:sale_price:amount'   => '15',
	'product:sale_price:currency' => 'EUR',
);
$day  = 86400;
$sale_cases = array(
	'a sale price is read'                             => array( 15.0, array() ),
	'a sale price without its own currency'            => array( 15.0, array( 'product:sale_price:currency' => null ) ),
	'a sale price that is not lower is ignored'        => array( 20.0, array( 'product:sale_price:amount' => '20' ) ),
	'a higher "sale" price is ignored'                 => array( 20.0, array( 'product:sale_price:amount' => '25' ) ),
	'a sale price of 0 is ignored'                     => array( 20.0, array( 'product:sale_price:amount' => '0' ) ),
	'an empty sale price is ignored'                   => array( 20.0, array( 'product:sale_price:amount' => '' ) ),
	'a sale price in another currency is ignored'      => array( 20.0, array( 'product:sale_price:currency' => 'USD' ) ),
	'a sale that runs now'                             => array( 15.0, array( 'product:sale_price_dates:start' => gmdate( 'c', time() - $day ), 'product:sale_price_dates:end' => gmdate( 'c', time() + $day ) ) ),
	'a sale that has ended'                            => array( 20.0, array( 'product:sale_price_dates:start' => gmdate( 'c', time() - 3 * $day ), 'product:sale_price_dates:end' => gmdate( 'c', time() - $day ) ) ),
	'a sale that has not started'                      => array( 20.0, array( 'product:sale_price_dates:start' => gmdate( 'c', time() + $day ) ) ),
	'the last day of a sale counts'                    => array( 15.0, array( 'product:sale_price_dates:end' => gmdate( 'Y-m-d' ) ) ),
	'a sale that ended yesterday, date only'           => array( 20.0, array( 'product:sale_price_dates:end' => gmdate( 'Y-m-d', time() - $day ) ) ),
	'a sale with an unreadable date is not trusted'    => array( 20.0, array( 'product:sale_price_dates:end' => 'soon' ) ),
	'a sale with a date that does not exist'           => array( 20.0, array( 'product:sale_price_dates:end' => '2099-02-31' ) ),
);
foreach ( $sale_cases as $name => $case ) {
	$r = RPW_Extractor::extract( $sale_page( array_filter( array_merge( $base, $case[1] ), static function ( $v ) { return null !== $v; } ) ) );
	rpw_eq( $case[0], $r['price'], 'meta: ' . $name );
	rpw_eq( 'EUR', $r['currency'], 'meta: ' . $name . ' (currency)' );
}
$r = RPW_Extractor::extract( '<meta property="og:price:amount" content="20"><meta property="og:price:currency" content="GBP"><meta property="product:sale_price:amount" content="15">' );
rpw_eq( array( 15.0, 'GBP', 'meta' ), array( (float) $r['price'], $r['currency'], $r['source'] ), 'meta: og price with a product sale price' );
$r = RPW_Extractor::extract( '<meta name="product:price:amount" content="20"><meta name="product:sale_price:amount" content="15"><meta name="product:sale_price:currency" content="eur">' );
rpw_eq( array( 15.0, 'EUR' ), array( (float) $r['price'], $r['currency'] ), 'meta: the sale price can bring the currency' );
$twice = $sale_page( $base ) . $sale_page( $base );
rpw_eq( 15.0, RPW_Extractor::extract( $twice )['price'], 'meta: the same tags printed twice' );
$r = RPW_Extractor::extract( '<meta property="product:price:amount" content="20"><meta property="product:price:amount" content="40"><meta property="product:sale_price:amount" content="15">' );
rpw_eq( 20.0, $r['price'], 'meta: with several prices it is unclear which one is on sale' );
$r = RPW_Extractor::extract( '<meta property="product:price:amount" content="20"><meta property="product:sale_price:amount" content="15"><meta property="product:sale_price:amount" content="12">' );
rpw_eq( 20.0, $r['price'], 'meta: two different sale prices are not trusted' );
foreach ( array(
	'the normal price written in two ways' => array( 'product:price:amount', '20.00', 15.0 ),
	'the sale price written in two ways'   => array( 'product:sale_price:amount', '15.00', 15.0 ),
	'a really different normal price'      => array( 'product:price:amount', '20.01', 20.0 ),
	'a really different sale price'        => array( 'product:sale_price:amount', '15.01', 20.0 ),
	'a second sale price that is no number' => array( 'product:sale_price:amount', 'ask us', 20.0 ),
) as $name => $case ) {
	$r = RPW_Extractor::extract( $sale_page( $base ) . $sale_page( array( $case[0] => $case[1] ) ) );
	rpw_eq( $case[2], $r['price'], 'meta: ' . $name );
}
$r = RPW_Extractor::extract( $sale_page( $base + array( 'og:title' => 'Phone 128GB' ) ), '256GB' );
rpw_eq( null, $r['price'], 'meta: no sale price for a variant that is not on the page' );

echo "\n{$count} checks, {$failures} failed\n";
exit( $failures ? 1 : 0 );
