<?php
/**
 * Customer-site guard targeted tests (no WordPress bootstrap required).
 *
 * Usage: php scripts/test_customer_site_guard.php
 */

$root = dirname( __DIR__ );
define( 'ABSPATH', $root . '/' );

// Fixture pin for this diagnostic only — matches the values the
// ACB_Customer_Modules migration seeds on an existing Fresco install
// (see includes/customers/customer-module-definitions.php in
// acb-customer-pack-fresco/). The guard class itself carries no
// customer literals (ACBP-S3); this script supplies its own via the
// same config surface (get_option( 'acb_customer_site_pins' )) that
// production code reads.
const TEST_PINNED_CUSTOMER_ID = 6;
const TEST_PINNED_SITE_URL    = 'https://fresco.cafe';
$test_pins                    = array(
    TEST_PINNED_CUSTOMER_ID => array(
        'host'             => 'fresco.cafe',
        'site_url'         => TEST_PINNED_SITE_URL,
        'connector_prefix' => 'https://fresco.cafe/wp-json/acb-connector/v1/',
    ),
);

if ( ! function_exists( 'wp_parse_url' ) ) {
    function wp_parse_url( $url, $component = -1 ) {
        return parse_url( $url, $component );
    }
}
if ( ! function_exists( 'apply_filters' ) ) {
    function apply_filters( $tag, $value ) {
        return $value;
    }
}
if ( ! function_exists( 'get_option' ) ) {
    function get_option( $name, $default = false ) {
        global $test_pins;
        return $name === 'acb_customer_site_pins' ? $test_pins : $default;
    }
}

require_once $root . '/includes/customers/class-acb-customer-site-guard.php';

class ACB_Customer_Manager_Guard_Test {
    public static function get( int $id ): ?array {
        if ( $id === TEST_PINNED_CUSTOMER_ID ) {
            return array( 'site_url' => TEST_PINNED_SITE_URL );
        }
        return null;
    }
}

if ( ! class_exists( 'ACB_Customer_Manager' ) ) {
    class ACB_Customer_Manager extends ACB_Customer_Manager_Guard_Test {}
}

$failures = 0;
$passes   = 0;

function assert_true( bool $cond, string $label ): void {
    global $failures, $passes;
    if ( $cond ) {
        $passes++;
        echo "PASS {$label}\n";
    } else {
        $failures++;
        echo "FAIL {$label}\n";
    }
}

function assert_wp_error_code( $result, string $code, string $label ): void {
    global $failures, $passes;
    if ( is_wp_error( $result ) && $result->get_error_code() === $code ) {
        $passes++;
        echo "PASS {$label}\n";
    } else {
        $failures++;
        $actual = is_wp_error( $result ) ? $result->get_error_code() : 'not_wp_error';
        echo "FAIL {$label} (got {$actual})\n";
    }
}

if ( ! class_exists( 'WP_Error' ) ) {
    class WP_Error {
        private $code;
        private $message;
        private $data;
        public function __construct( $code = '', $message = '', $data = '' ) {
            $this->code    = $code;
            $this->message = $message;
            $this->data    = $data;
        }
        public function get_error_code() {
            return $this->code;
        }
        public function get_error_message() {
            return $this->message;
        }
        public function get_error_data() {
            return $this->data;
        }
    }
    function is_wp_error( $thing ) {
        return $thing instanceof WP_Error;
    }
}

$customer_id = TEST_PINNED_CUSTOMER_ID;

$fresco_pass = ACB_Customer_Site_Guard::validate_before_generation(
    $customer_id,
    array(
        'scan_base_url'          => 'https://fresco.cafe',
        'publication_target_url' => 'https://fresco.cafe',
        'connector_target_url'   => 'https://fresco.cafe/wp-json/acb-connector/v1/status',
        'internal_link_urls'     => array( 'https://fresco.cafe/product/test/' ),
    )
);
assert_true( ! is_wp_error( $fresco_pass ) && ! empty( $fresco_pass['passed'] ), 'Fresco scan URL passes' );

$parent_scan = ACB_Customer_Site_Guard::validate_before_generation(
    $customer_id,
    array( 'scan_base_url' => 'https://po-m.site' )
);
assert_wp_error_code( $parent_scan, ACB_Customer_Site_Guard::BLOCK_CODE, 'Parent po-m.site scan URL fails' );

$parent_product = ACB_Customer_Site_Guard::validate_before_generation(
    $customer_id,
    array(
        'scan_base_url'          => 'https://fresco.cafe',
        'publication_target_url' => 'https://fresco.cafe',
        'product_urls'           => array( 'https://po-m.site/product/coffee/' ),
    )
);
assert_wp_error_code( $parent_product, ACB_Customer_Site_Guard::BLOCK_CODE, 'Product URL from po-m.site fails' );

$parent_internal = ACB_Customer_Site_Guard::validate_before_generation(
    $customer_id,
    array(
        'scan_base_url'          => 'https://fresco.cafe',
        'publication_target_url' => 'https://fresco.cafe',
        'internal_link_urls'     => array( 'https://po-m.site/shop/' ),
    )
);
assert_wp_error_code( $parent_internal, ACB_Customer_Site_Guard::BLOCK_CODE, 'Internal link from po-m.site fails' );

$parent_publication = ACB_Customer_Site_Guard::validate_before_generation(
    $customer_id,
    array( 'publication_target_url' => 'https://po-m.site' )
);
assert_wp_error_code( $parent_publication, ACB_Customer_Site_Guard::BLOCK_CODE, 'Publication target po-m.site fails' );

$bad_connector = ACB_Customer_Site_Guard::validate_before_generation(
    $customer_id,
    array(
        'scan_base_url'        => 'https://fresco.cafe',
        'connector_target_url' => 'https://po-m.site/wp-json/acb-connector/v1/status',
    )
);
assert_wp_error_code( $bad_connector, ACB_Customer_Site_Guard::BLOCK_CODE, 'Connector target not matching fresco.cafe fails' );

$citation_ok = ACB_Customer_Site_Guard::validate_before_generation(
    $customer_id,
    array(
        'scan_base_url'          => 'https://fresco.cafe',
        'publication_target_url' => 'https://fresco.cafe',
        'citation_urls'          => array(
            array( 'url' => 'https://nahatcoffee.com/article', 'is_citation' => true ),
        ),
    )
);
assert_true( ! is_wp_error( $citation_ok ), 'External citation link allowed when marked citation' );

$citation_bad = ACB_Customer_Site_Guard::validate_before_generation(
    $customer_id,
    array(
        'scan_base_url'          => 'https://fresco.cafe',
        'publication_target_url' => 'https://fresco.cafe',
        'internal_link_urls'     => array( 'https://nahatcoffee.com/article' ),
    )
);
assert_wp_error_code( $citation_bad, ACB_Customer_Site_Guard::BLOCK_CODE, 'External URL without citation mark fails as internal link' );

$benchmark_ok = ACB_Customer_Site_Guard::validate_before_generation(
    $customer_id,
    array(
        'scan_base_url'          => 'https://fresco.cafe',
        'publication_target_url' => 'https://fresco.cafe',
        'benchmark_urls'         => array(
            array( 'url' => 'https://po-m.site/articles/costa-rica-coffee-guide/', 'role' => 'benchmark_input' ),
        ),
    )
);
assert_true( ! is_wp_error( $benchmark_ok ), 'Costa Rican reference URL allowed as benchmark input' );

$benchmark_as_customer = ACB_Customer_Site_Guard::validate_before_generation(
    $customer_id,
    array(
        'scan_base_url'          => 'https://fresco.cafe',
        'publication_target_url' => 'https://fresco.cafe',
        'image_urls'             => array( 'https://po-m.site/wp-content/uploads/costa-rica.jpg' ),
    )
);
assert_wp_error_code( $benchmark_as_customer, ACB_Customer_Site_Guard::BLOCK_CODE, 'Costa Rican Parent image blocked as customer data' );

echo PHP_EOL . "Passed: {$passes} Failed: {$failures}" . PHP_EOL;
exit( $failures > 0 ? 1 : 0 );
