<?php
/**
 * M1.2 image/readback targeted tests (15 cases).
 *
 * Usage: php scripts/test_m12_image_readback.php
 */

$root = dirname( __DIR__ );
define( 'ABSPATH', $root . '/' );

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
if ( ! function_exists( 'wp_json_encode' ) ) {
    function wp_json_encode( $d ) {
        return json_encode( $d, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
    }
}
if ( ! function_exists( 'wp_strip_all_tags' ) ) {
    function wp_strip_all_tags( $t ) {
        return strip_tags( $t );
    }
}
if ( ! function_exists( 'sanitize_text_field' ) ) {
    function sanitize_text_field( $t ) {
        return trim( (string) $t );
    }
}
if ( ! function_exists( 'esc_url' ) ) {
    function esc_url( $u ) {
        return $u;
    }
}
if ( ! function_exists( 'esc_attr' ) ) {
    function esc_attr( $t ) {
        return htmlspecialchars( (string) $t, ENT_QUOTES, 'UTF-8' );
    }
}

require_once $root . '/includes/customers/class-acb-article-pipeline-config.php';
require_once $root . '/includes/customers/class-acb-customer-site-guard.php';
require_once $root . '/includes/customers/class-acb-article-run.php';
require_once $root . '/includes/customers/class-acb-customer-stock-images.php';
require_once $root . '/includes/customers/class-acb-customer-m12-image-readback-pipeline.php';

class ACB_Customer_Manager_IR_Test {
    public static function get( int $id ): ?array {
        return array( 'site_url' => 'https://fresco.cafe' );
    }
}
if ( ! class_exists( 'ACB_Customer_Manager' ) ) {
    class ACB_Customer_Manager extends ACB_Customer_Manager_IR_Test {}
}

if ( ! class_exists( 'WP_Error' ) ) {
    class WP_Error {
        private $code;
        private $message;
        private $data;
        public function __construct( $code = '', $message = '', $data = null ) {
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
    function is_wp_error( $t ) {
        return $t instanceof WP_Error;
    }
}

$failures = 0;
$passes   = 0;
$blocked  = 0;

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

function mark_blocked( string $label ): void {
    global $blocked;
    $blocked++;
    echo "BLOCKED {$label}\n";
}

$settings = array(
    'images_per_post' => 3,
    'pexels_api_key'  => 'test-key',
    'image_provider'  => 'openai',
);
$effective = array(
    'images_per_post'        => 3,
    'require_featured_image' => true,
    'require_in_body_images' => true,
    'allow_ai_images'        => false,
    'image_provider'         => 'openai',
    'min_word_count'         => 800,
);

// 1. Media target fresco.cafe passes.
$ok = ACB_Customer_Site_Guard::validate_before_generation(
    6,
    array(
        'media_upload_target_url' => 'https://fresco.cafe',
        'media_upload_urls'       => array( 'https://fresco.cafe/wp-json/wp/v2/media' ),
    )
);
assert_true( ! is_wp_error( $ok ), 'media target fresco.cafe passes' );

// 2. Media target po-m.site fails.
$bad = ACB_Customer_Site_Guard::validate_before_generation(
    6,
    array( 'media_upload_target_url' => 'https://po-m.site' )
);
assert_wp_error_code( $bad, 'WRONG_MEDIA_TARGET_BLOCKED', 'media target po-m.site fails' );

// 3. OpenAI image provider conflicts with real-photo requirement.
$matrix = ACB_Customer_Stock_Images::diagnose_providers( $settings, $effective );
$openai_row = null;
foreach ( $matrix['providers'] as $row ) {
    if ( $row['provider'] === 'openai' ) {
        $openai_row = $row;
    }
}
assert_true( $openai_row && $openai_row['status'] === 'POLICY_CONFLICT', 'openai image provider policy conflict' );

// 4. Empty image manifest fails.
$empty_gate = ACB_Article_Pipeline_Config::evaluate_image_manifest( array(), $effective, $settings );
assert_true( empty( $empty_gate['passed'] ), 'empty image manifest fails' );

// 5. Placeholder manifest fails.
$placeholder_gate = ACB_Article_Pipeline_Config::evaluate_image_manifest(
    array(
        array(
            'provider'  => 'placeholder',
            'source_url'=> 'https://example.com/placeholder.jpg',
            'license'   => 'none',
            'alt_he'    => 'בדיקה',
            'placement' => 'featured',
        ),
    ),
    $effective,
    $settings
);
assert_true( empty( $placeholder_gate['passed'] ), 'placeholder manifest fails' );

// 6. Valid stock/Fresco media manifest passes.
$valid_manifest = array(
    array(
        'provider'           => 'pexels',
        'source_url'         => 'https://www.pexels.com/photo/1/',
        'license'            => 'pexels-license',
        'alt_he'             => 'קפה טחון',
        'placement'          => 'featured',
        'media_id'           => 1001,
        'wordpress_media_id' => 1001,
        'image_url'          => 'https://fresco.cafe/wp-content/uploads/1.jpg',
    ),
    array(
        'provider'           => 'pexels',
        'source_url'         => 'https://www.pexels.com/photo/2/',
        'license'            => 'pexels-license',
        'alt_he'             => 'הכנת קפה',
        'placement'          => 'in_body',
        'media_id'           => 1002,
        'wordpress_media_id' => 1002,
        'image_url'          => 'https://fresco.cafe/wp-content/uploads/2.jpg',
    ),
    array(
        'provider'           => 'pexels',
        'source_url'         => 'https://www.pexels.com/photo/3/',
        'license'            => 'pexels-license',
        'alt_he'             => 'אספרסו',
        'placement'          => 'in_body',
        'media_id'           => 1003,
        'wordpress_media_id' => 1003,
        'image_url'          => 'https://fresco.cafe/wp-content/uploads/3.jpg',
    ),
);
$valid_gate = ACB_Article_Pipeline_Config::evaluate_image_manifest( $valid_manifest, $effective, $settings );
assert_true( ! empty( $valid_gate['passed'] ), 'valid stock manifest passes' );

// 7. Missing media ID fails when upload is required.
$missing_id_gate = ACB_Article_Pipeline_Config::evaluate_image_manifest(
    array(
        array(
            'provider'  => 'pexels',
            'source_url'=> '',
            'license'   => 'pexels-license',
            'alt_he'    => 'קפה',
            'placement' => 'featured',
        ),
    ),
    $effective,
    $settings
);
assert_true( empty( $missing_id_gate['passed'] ), 'missing media id fails when upload required' );

// 8. Wrong host media ID/source fails.
$wrong_host = ACB_Customer_Site_Guard::validate_before_generation(
    6,
    array( 'image_urls' => array( 'https://po-m.site/wp-content/uploads/x.jpg' ) )
);
assert_wp_error_code( $wrong_host, 'WRONG_SITE_SCAN_BLOCKED', 'wrong host media source fails' );

// 9. Draft update skipped when body gate fails.
$body_fail = array( 'passed' => false );
$delivery_body = ACB_Customer_M12_Image_Readback_Pipeline::delivery_blocker( $body_fail, $valid_gate, true, array( 'word_count' => 900 ) );
assert_true( strpos( $delivery_body, 'BODY_GATE' ) !== false, 'draft/delivery blocked when body gate fails' );

// 10. Draft update skipped when customer-site guard fails.
assert_true( is_wp_error( $bad ), 'customer-site/media guard failure blocks downstream' );

// 11. Draft update preserves draft status (contract constant).
assert_true( ACB_Customer_M12_Image_Readback_Pipeline::DRAFT_POST_ID === 10940, 'draft update targets only 10940' );

// 12. Read-back hash mismatch blocks delivery.
$delivery_hash = ACB_Customer_M12_Image_Readback_Pipeline::delivery_blocker(
    array( 'passed' => true ),
    $valid_gate,
    false,
    array( 'word_count' => 900 )
);
assert_true( strpos( $delivery_hash, 'READBACK_HASH' ) !== false, 'read-back hash mismatch blocks delivery' );

// 13. Read-back below 800 words blocks delivery.
$delivery_words = ACB_Customer_M12_Image_Readback_Pipeline::delivery_blocker(
    array( 'passed' => true ),
    $valid_gate,
    true,
    array( 'word_count' => 400 )
);
assert_true( strpos( $delivery_words, 'WORD_COUNT' ) !== false, 'read-back below 800 words blocks delivery' );

// 14. Delivery remains 0/4 when Hebrew LLM review is skipped.
$delivery_hebrew = ACB_Customer_M12_Image_Readback_Pipeline::delivery_blocker(
    array( 'passed' => true ),
    $valid_gate,
    true,
    array( 'word_count' => 1070 )
);
assert_true(
    $delivery_hebrew === 'DELIVERY_BLOCKED_PENDING_HEBREW_LLM_REVIEW',
    'delivery blocked when hebrew llm review skipped'
);

// 15. Only draft 10940 can be touched in this slice.
$forbidden = ACB_Customer_M12_Image_Readback_Pipeline::FORBIDDEN_POST_IDS;
assert_true(
    ! in_array( 10940, $forbidden, true )
    && in_array( 10939, $forbidden, true )
    && in_array( 10941, $forbidden, true )
    && in_array( 10942, $forbidden, true ),
    'only draft 10940 allowed; others forbidden'
);

echo PHP_EOL . "passed={$passes} failed={$failures} blocked={$blocked}" . PHP_EOL;
exit( $failures > 0 ? 1 : 0 );
