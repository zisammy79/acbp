<?php
/**
 * Minimal self-contained WordPress stubs for the product php-cli compat
 * harness. No WordPress installation, no database, no network.
 *
 * Provides exactly what the plugin load + activation paths touch:
 * options store (in-memory), hooks registry, plugin path helpers, URL
 * helpers, WP_Error, a seedable $wpdb test double, and a fake
 * ABSPATH tree containing a no-op dbDelta (wp-admin/includes/upgrade.php).
 *
 * Product-owned test infrastructure — never shipped (not in manifests).
 */

// E_DEPRECATED excluded: pre-existing product-code deprecation notices
// under PHP 8.5 (implicit nullable params) are not under test here.
error_reporting( E_ALL & ~E_DEPRECATED );

// ---------------------------------------------------------------- constants
if ( ! defined( 'ABSPATH' ) ) {
    $acb_test_abspath = sys_get_temp_dir() . '/acb-test-wp-' . getmypid() . '/';
    if ( ! is_dir( $acb_test_abspath . 'wp-admin/includes' ) ) {
        mkdir( $acb_test_abspath . 'wp-admin/includes', 0777, true );
    }
    file_put_contents(
        $acb_test_abspath . 'wp-admin/includes/upgrade.php',
        "<?php if ( ! function_exists( 'dbDelta' ) ) { function dbDelta( \$queries = '', \$execute = true ) { return array(); } }\n"
    );
    define( 'ABSPATH', $acb_test_abspath );
}
if ( ! defined( 'WP_CONTENT_DIR' ) ) {
    define( 'WP_CONTENT_DIR', rtrim( ABSPATH, '/' ) . '/wp-content' );
}
foreach ( array(
    'MINUTE_IN_SECONDS' => 60,
    'HOUR_IN_SECONDS'   => 3600,
    'DAY_IN_SECONDS'    => 86400,
    'WEEK_IN_SECONDS'   => 604800,
    'MONTH_IN_SECONDS'  => 2592000,
    'YEAR_IN_SECONDS'   => 31536000,
) as $acb_test_const => $acb_test_value ) {
    if ( ! defined( $acb_test_const ) ) {
        define( $acb_test_const, $acb_test_value );
    }
}
if ( ! defined( 'OBJECT' ) )  { define( 'OBJECT', 'OBJECT' ); }
if ( ! defined( 'ARRAY_A' ) ) { define( 'ARRAY_A', 'ARRAY_A' ); }
if ( ! defined( 'ARRAY_N' ) ) { define( 'ARRAY_N', 'ARRAY_N' ); }

// ---------------------------------------------------------------- state
$GLOBALS['acb_test_options'] = array();
$GLOBALS['acb_test_hooks']   = array(); // tag => list of callables
$GLOBALS['acb_test_home_url'] = 'https://example.com';
$GLOBALS['acb_test_roles']   = array();

// ---------------------------------------------------------------- options
function get_option( $name, $default = false ) {
    return array_key_exists( $name, $GLOBALS['acb_test_options'] ) ? $GLOBALS['acb_test_options'][ $name ] : $default;
}
function add_option( $name, $value = '' ) {
    if ( ! array_key_exists( $name, $GLOBALS['acb_test_options'] ) ) {
        $GLOBALS['acb_test_options'][ $name ] = $value;
    }
    return true;
}
function update_option( $name, $value ) {
    $GLOBALS['acb_test_options'][ $name ] = $value;
    return true;
}
function delete_option( $name ) {
    unset( $GLOBALS['acb_test_options'][ $name ] );
    return true;
}
// In-memory transient store with real expiration semantics (needed by
// ACBP-SEC1's pairing rate limiter fixture; previously a no-op that never
// actually stored anything, since no fixture exercised transients before
// this slice).
$GLOBALS['acb_test_transients'] = array(); // name => array('value'=>.., 'expires_at'=>0|timestamp)

function get_transient( $name ) {
    if ( ! array_key_exists( $name, $GLOBALS['acb_test_transients'] ) ) {
        return false;
    }
    $entry = $GLOBALS['acb_test_transients'][ $name ];
    if ( $entry['expires_at'] !== 0 && $entry['expires_at'] < time() ) {
        unset( $GLOBALS['acb_test_transients'][ $name ] );
        return false;
    }
    return $entry['value'];
}
function set_transient( $name, $value, $expiration = 0 ) {
    $GLOBALS['acb_test_transients'][ $name ] = array(
        'value'      => $value,
        'expires_at' => $expiration > 0 ? time() + (int) $expiration : 0,
    );
    return true;
}
function delete_transient( $name ) {
    unset( $GLOBALS['acb_test_transients'][ $name ] );
    return true;
}

// ---------------------------------------------------------------- hooks
function add_filter( $tag, $callback, $priority = 10, $accepted_args = 1 ) {
    $GLOBALS['acb_test_hooks'][ $tag ][] = array( 'callback' => $callback, 'priority' => $priority, 'args' => $accepted_args );
    return true;
}
function add_action( $tag, $callback, $priority = 10, $accepted_args = 1 ) {
    return add_filter( $tag, $callback, $priority, $accepted_args );
}
function apply_filters( $tag, $value, ...$extra ) {
    foreach ( $GLOBALS['acb_test_hooks'][ $tag ] ?? array() as $hook ) {
        $value = call_user_func_array( $hook['callback'], array_merge( array( $value ), $extra ) );
    }
    return $value;
}
function do_action( $tag, ...$args ) {
    foreach ( $GLOBALS['acb_test_hooks'][ $tag ] ?? array() as $hook ) {
        call_user_func_array( $hook['callback'], $args );
    }
}
function has_action( $tag, $callback = false ) { return isset( $GLOBALS['acb_test_hooks'][ $tag ] ); }
function has_filter( $tag, $callback = false ) { return isset( $GLOBALS['acb_test_hooks'][ $tag ] ); }
function remove_action( $tag, $callback, $priority = 10 ) { return true; }
function remove_filter( $tag, $callback, $priority = 10 ) { return true; }
function register_activation_hook( $file, $callback ) {
    $GLOBALS['acb_test_hooks']['__activation__' . $file ][] = array( 'callback' => $callback, 'priority' => 10, 'args' => 0 );
}
function register_deactivation_hook( $file, $callback ) {
    $GLOBALS['acb_test_hooks']['__deactivation__' . $file ][] = array( 'callback' => $callback, 'priority' => 10, 'args' => 0 );
}
function add_shortcode( $tag, $callback ) { return true; }

// ---------------------------------------------------------------- paths/urls
function plugin_dir_path( $file ) { return rtrim( dirname( $file ), '/\\' ) . '/'; }
function plugin_dir_url( $file ) { return 'https://example.com/wp-content/plugins/' . basename( dirname( $file ) ) . '/'; }
function plugin_basename( $file ) { return basename( dirname( $file ) ) . '/' . basename( $file ); }
function home_url( $path = '' ) { return rtrim( $GLOBALS['acb_test_home_url'], '/' ) . $path; }
function get_home_url( $blog_id = null, $path = '' ) { return home_url( $path ); }
function site_url( $path = '' ) { return home_url( $path ); }
function get_site_url( $blog_id = null, $path = '' ) { return home_url( $path ); }
function admin_url( $path = '' ) { return home_url( '/wp-admin/' . ltrim( $path, '/' ) ); }
function rest_url( $path = '' ) { return home_url( '/wp-json/' . ltrim( $path, '/' ) ); }
function wp_parse_url( $url, $component = -1 ) { return parse_url( $url, $component ); }

// ---------------------------------------------------------------- HTTP (stubbed provider layer)
// No real network call is ever made by this harness. Test fixtures seed
// $GLOBALS['acb_test_http_stub'] with either:
//  - a callable: function( string $url, array $args, string $method ): array — returns
//    an array( 'status' => int, 'body' => string ) or a WP_Error-returning shape, or
//  - an array of canned responses keyed by a URL substring, each shaped
//    array( 'status' => int, 'body' => string ) (first substring match wins).
// wp_remote_get()/wp_remote_post() both funnel through this so the exact
// same product code path used against real WordPress (make_request() /
// wp_remote_post() in class-base-llm-provider.php, wp_remote_get() in
// each provider's fetch_available_models()) is exercised here, just
// against a stub instead of the network — added for ACBP-JOURNEY1
// issues 1 and 2 (structural, no-real-key connection-test and live
// model-fetch coverage).
$GLOBALS['acb_test_http_stub'] = null;
$GLOBALS['acb_test_http_calls'] = array();

function acb_test_http_dispatch( string $url, array $args, string $method ) {
    $GLOBALS['acb_test_http_calls'][] = array( 'url' => $url, 'args' => $args, 'method' => $method );

    $stub = $GLOBALS['acb_test_http_stub'] ?? null;

    if ( is_callable( $stub ) ) {
        $result = call_user_func( $stub, $url, $args, $method );
    } elseif ( is_array( $stub ) ) {
        $result = null;
        foreach ( $stub as $needle => $canned ) {
            if ( is_int( $needle ) ) {
                continue;
            }
            if ( strpos( $url, $needle ) !== false ) {
                $result = $canned;
                break;
            }
        }
        if ( $result === null ) {
            $result = array( 'status' => 599, 'body' => wp_json_encode( array( 'error' => array( 'message' => 'no stub configured for URL: ' . $url ) ) ) );
        }
    } else {
        return new WP_Error( 'acb_test_http_unstubbed', 'No HTTP stub configured for this test run.' );
    }

    if ( $result instanceof WP_Error ) {
        return $result;
    }

    return array(
        'response' => array( 'code' => (int) ( $result['status'] ?? 200 ) ),
        'body'     => (string) ( $result['body'] ?? '' ),
    );
}

function wp_remote_post( $url, $args = array() ) {
    return acb_test_http_dispatch( (string) $url, (array) $args, 'POST' );
}
function wp_remote_get( $url, $args = array() ) {
    return acb_test_http_dispatch( (string) $url, (array) $args, 'GET' );
}
function wp_remote_retrieve_response_code( $response ) {
    if ( is_wp_error( $response ) ) { return 0; }
    return (int) ( $response['response']['code'] ?? 0 );
}
function wp_remote_retrieve_body( $response ) {
    if ( is_wp_error( $response ) ) { return ''; }
    return (string) ( $response['body'] ?? '' );
}

// ---------------------------------------------------------------- misc
function wp_json_encode( $data, $options = 0, $depth = 512 ) { return json_encode( $data, $options, $depth ); }
function sanitize_text_field( $str ) { return trim( strip_tags( (string) $str ) ); }
function wp_strip_all_tags( $text, $remove_breaks = false ) {
    $text = preg_replace( '@<(script|style)[^>]*?>.*?</\\1>@si', '', (string) $text );
    $text = strip_tags( $text );
    if ( $remove_breaks ) {
        $text = preg_replace( '/[\r\n\t ]+/', ' ', $text );
    }
    return trim( $text );
}
function sanitize_key( $key ) { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $key ) ); }
function sanitize_email( $email ) { return filter_var( trim( (string) $email ), FILTER_SANITIZE_EMAIL ) ?: ''; }
function sanitize_textarea_field( $str ) { return trim( strip_tags( (string) $str ) ); }
function absint( $value ) { return abs( (int) $value ); }
function esc_url( $url ) { return (string) $url; }
function esc_url_raw( $url ) { return (string) $url; }
function esc_html( $text ) { return (string) $text; }
function esc_attr( $text ) { return (string) $text; }
function esc_textarea( $text ) { return (string) $text; }
function esc_js( $text ) { return (string) $text; }
function __( $text, $domain = 'default' ) { return $text; }
function _e( $text, $domain = 'default' ) { echo $text; }
function _n( $single, $plural, $number, $domain = 'default' ) { return $number == 1 ? $single : $plural; }
function esc_html__( $text, $domain = 'default' ) { return $text; }
function esc_attr__( $text, $domain = 'default' ) { return $text; }
function esc_html_e( $text, $domain = 'default' ) { echo $text; }
function esc_attr_e( $text, $domain = 'default' ) { echo $text; }
function current_time( $type, $gmt = 0 ) {
    if ( 'timestamp' === $type ) { return time(); }
    if ( 'mysql' === $type ) { return gmdate( 'Y-m-d H:i:s' ); }
    return gmdate( $type );
}
function wp_mkdir_p( $target ) { return is_dir( $target ) ? true : @mkdir( $target, 0777, true ); }
function flush_rewrite_rules( $hard = true ) {}
function wp_next_scheduled( $hook, $args = array() ) { return false; }
function wp_schedule_event( $timestamp, $recurrence, $hook, $args = array() ) { return true; }
function wp_clear_scheduled_hook( $hook, $args = array() ) { return 0; }
function wp_unschedule_event( $timestamp, $hook, $args = array() ) { return true; }
function add_role( $role, $display_name, $capabilities = array() ) { $GLOBALS['acb_test_roles'][ $role ] = $capabilities; return null; }
function remove_role( $role ) { unset( $GLOBALS['acb_test_roles'][ $role ] ); }
function get_role( $role ) { return isset( $GLOBALS['acb_test_roles'][ $role ] ) ? (object) array( 'name' => $role ) : null; }
function is_admin() { return false; }
function wp_generate_password( $length = 12, $special_chars = true, $extra_special_chars = false ) {
    return substr( str_repeat( 'abcdef0123456789', 8 ), 0, $length );
}
function wp_salt( $scheme = 'auth' ) { return 'test-salt'; }
function wp_hash( $data, $scheme = 'auth' ) { return hash_hmac( 'md5', (string) $data, wp_salt( $scheme ) ); }
function wp_rand( $min = 0, $max = 0 ) { return random_int( (int) $min, (int) ( $max ?: PHP_INT_MAX ) ); }
function is_category( $category = '' ) { return false; }
function get_bloginfo( $show = '' ) { return 'Test Site'; }
// ---------------------------------------------------------------- posts (minimal, seedable)
// No real post/term storage exists in this harness. Default empty --
// safe for every pre-existing fixture (none call these). Seed
// $GLOBALS['acb_test_posts'] / ['acb_test_post_categories'] /
// ['acb_test_post_tags'] to exercise a caller's real WP-data-gathering
// glue (e.g. ACB_Scan_Suggestions::generate(), ACBP-JOURNEY1 issue 3)
// without a real WordPress install.
$GLOBALS['acb_test_posts'] = array();
$GLOBALS['acb_test_post_categories'] = array();
$GLOBALS['acb_test_post_tags'] = array();
function get_posts( $args = array() ) { return $GLOBALS['acb_test_posts']; }
function get_the_category( $post_id = 0 ) { return $GLOBALS['acb_test_post_categories'][ $post_id ] ?? array(); }
function get_the_tags( $post_id = 0 ) { return $GLOBALS['acb_test_post_tags'][ $post_id ] ?? false; }
function is_wp_error( $thing ) { return $thing instanceof WP_Error; }

// ---------------------------------------------------------------- admin-screen primitives
// (users/caps/nonces/notices/output helpers — added for ACBP-UX1 Delivery
// Runs admin-screen harness; not exercised by the pre-existing load-set
// fixtures, additive only.)
$GLOBALS['acb_test_current_user_can'] = true;
$GLOBALS['acb_test_current_user_id']  = 1;
$GLOBALS['acb_test_valid_nonce']      = 'test-valid-nonce';
$GLOBALS['acb_test_settings_errors']  = array();

function current_user_can( $capability, ...$args ) { return (bool) $GLOBALS['acb_test_current_user_can']; }
function get_current_user_id() { return (int) $GLOBALS['acb_test_current_user_id']; }

function wp_verify_nonce( $nonce, $action = -1 ) {
    return ( is_string( $nonce ) && $nonce === $GLOBALS['acb_test_valid_nonce'] ) ? 1 : false;
}
function wp_create_nonce( $action = -1 ) { return $GLOBALS['acb_test_valid_nonce']; }
function wp_nonce_field( $action = -1, $name = '_wpnonce', $referer = true, $echo = true ) {
    $field = '<input type="hidden" name="' . $name . '" value="' . $GLOBALS['acb_test_valid_nonce'] . '" />';
    if ( $echo ) { echo $field; }
    return $field;
}
function check_admin_referer( $action = -1, $query_arg = '_wpnonce' ) { return true; }

class ACB_Test_WP_Die_Exception extends RuntimeException {}
function wp_die( $message = '', $title = '', $args = array() ) {
    throw new ACB_Test_WP_Die_Exception( is_string( $message ) ? $message : '' );
}

function check_ajax_referer( $action = -1, $query_arg = false, $stop = true ) { return true; }

// Extends Error (not Exception/RuntimeException) deliberately: in real
// WordPress, wp_send_json_success()/wp_send_json_error() end the request
// via wp_die(), which application code's own `catch ( Exception $e )`
// blocks around the same call (a common, valid pattern -- e.g.
// ajax_test_api()'s try/catch in class-acb-onboarding-wizard.php) never
// intercepts, because execution has already terminated. Simulating that
// stop-execution with a plain Exception/RuntimeException subclass would
// let a surrounding `catch ( Exception $e )` swallow it and re-wrap it
// as a second, generic wp_send_json_error() call -- a test-harness
// artifact with no real-WordPress equivalent. Error and Exception are
// both Throwable but not related to each other, so `catch (Exception $e)`
// correctly does not catch this, while fixtures that catch it by its
// own concrete class name (every fixture in this repo does) are
// unaffected.
class ACB_Test_WP_Send_Json_Exception extends Error {
    public $data;
    public $success;
    public function __construct( $data, bool $success ) {
        parent::__construct( $success ? 'wp_send_json_success' : 'wp_send_json_error' );
        $this->data = $data;
        $this->success = $success;
    }
}
function wp_send_json_success( $data = null, $status_code = null ) {
    throw new ACB_Test_WP_Send_Json_Exception( $data, true );
}
function wp_send_json_error( $data = null, $status_code = null ) {
    throw new ACB_Test_WP_Send_Json_Exception( $data, false );
}

function add_settings_error( $setting, $code, $message, $type = 'error' ) {
    $GLOBALS['acb_test_settings_errors'][] = compact( 'setting', 'code', 'message', 'type' );
}
function settings_errors( $setting = '' ) {
    foreach ( $GLOBALS['acb_test_settings_errors'] as $e ) {
        if ( $setting === '' || $e['setting'] === $setting ) {
            $class = ( $e['type'] === 'error' ) ? 'notice-error' : 'notice-success';
            echo '<div class="notice ' . $class . '"><p>' . $e['message'] . '</p></div>';
        }
    }
}

function selected( $a, $b = true, $echo = true ) {
    $result = ( (string) $a === (string) $b ) ? " selected='selected'" : '';
    if ( $echo ) { echo $result; }
    return $result;
}
function checked( $a, $b = true, $echo = true ) {
    $result = ( (string) $a === (string) $b ) ? " checked='checked'" : '';
    if ( $echo ) { echo $result; }
    return $result;
}
function disabled( $a, $b = true, $echo = true ) {
    $result = ( (string) $a === (string) $b ) ? " disabled='disabled'" : '';
    if ( $echo ) { echo $result; }
    return $result;
}
function submit_button( $text = 'Save Changes', $type = 'primary', $name = 'submit', $wrap = true, $other = null ) {
    echo '<button type="submit" name="' . $name . '" class="button button-' . $type . '">' . $text . '</button>';
}
function sanitize_title( $title ) {
    $title = strtolower( trim( (string) $title ) );
    $title = preg_replace( '/[^a-z0-9]+/', '-', $title );
    return trim( (string) $title, '-' );
}
function wp_unslash( $value ) { return $value; }

// ---------------------------------------------------------------- WP_Hook
// Minimal shape-compatible stand-in for WordPress core's real WP_Hook
// class (public $callbacks keyed by priority => id => array('function'=>
// callable, 'accepted_args'=>int)). Added for ACBP-JOURNEY1 issue 5
// (ACB_Notice_Scope) fixture coverage of the real
// strip_foreign_callbacks() code path, which mutates $GLOBALS['wp_filter']
// exactly as it would against a real WordPress install.
if ( ! class_exists( 'WP_Hook' ) ) {
    class WP_Hook {
        public $callbacks = array();
    }
}

// ---------------------------------------------------------------- WP_Error
if ( ! class_exists( 'WP_Error' ) ) {
    class WP_Error {
        public $errors = array();
        public $error_data = array();
        public function __construct( $code = '', $message = '', $data = '' ) {
            if ( $code !== '' ) {
                $this->errors[ $code ][] = $message;
                if ( $data !== '' ) { $this->error_data[ $code ] = $data; }
            }
        }
        public function get_error_code() { $codes = array_keys( $this->errors ); return $codes[0] ?? ''; }
        public function get_error_message( $code = '' ) {
            if ( $code === '' ) { $code = $this->get_error_code(); }
            return $this->errors[ $code ][0] ?? '';
        }
        public function get_error_data( $code = '' ) {
            if ( $code === '' ) { $code = $this->get_error_code(); }
            return $this->error_data[ $code ] ?? null;
        }
        public function add( $code, $message, $data = '' ) {
            $this->errors[ $code ][] = $message;
            if ( $data !== '' ) { $this->error_data[ $code ] = $data; }
        }
    }
}

// ---------------------------------------------------------------- $wpdb
class ACB_Test_WPDB {
    public $prefix = 'wp_';
    public $insert_id = 0;
    public $last_error = '';
    /** Seedable customer rows: id => associative row array. */
    public $customers = array();
    /** Seedable acb_article_runs rows: id => associative row array (raw DB shape: *_json string fields). */
    public $runs = array();

    public function get_charset_collate() { return 'DEFAULT CHARACTER SET utf8mb4'; }
    public function prepare( $query, ...$args ) {
        if ( count( $args ) === 1 && is_array( $args[0] ) ) { $args = $args[0]; }
        $query = str_replace( array( '%s', '%d', '%f' ), array( "'%s'", '%d', '%f' ), $query );
        return vsprintf( $query, $args );
    }
    public function get_row( $query = null, $output = OBJECT, $y = 0 ) {
        $query = (string) $query;
        if ( strpos( $query, 'acb_article_runs' ) !== false && preg_match( '/WHERE id = (\d+)/i', $query, $m ) ) {
            $row = $this->runs[ (int) $m[1] ] ?? null;
            if ( $row === null ) { return null; }
            return $output === ARRAY_A ? $row : (object) $row;
        }
        if ( preg_match( '/WHERE id = (\d+)/i', $query, $m ) ) {
            $row = $this->customers[ (int) $m[1] ] ?? null;
            if ( $row === null ) { return null; }
            return $output === ARRAY_A ? $row : (object) $row;
        }
        // ACB_Pairing_Manager (ACBP-SEC1 fixture) looks customers up by
        // pairing_token_hash / api_key_hash rather than id.
        if ( preg_match( "/WHERE pairing_token_hash = '([0-9a-f]+)'/i", $query, $m )
            || preg_match( "/WHERE api_key_hash = '([0-9a-f]+)'/i", $query, $m ) ) {
            $field = ( stripos( $query, 'pairing_token_hash' ) !== false ) ? 'pairing_token_hash' : 'api_key_hash';
            foreach ( $this->customers as $row ) {
                if ( isset( $row[ $field ] ) && $row[ $field ] === $m[1] ) {
                    return $output === ARRAY_A ? $row : (object) $row;
                }
            }
            return null;
        }
        return null;
    }
    public function get_results( $query = null, $output = OBJECT ) {
        $query = (string) $query;
        if ( strpos( $query, 'acb_article_runs' ) !== false ) {
            $rows = array_values( $this->runs );
            usort( $rows, static function ( $a, $b ) {
                return ( (int) ( $b['id'] ?? 0 ) ) <=> ( (int) ( $a['id'] ?? 0 ) );
            } );
            return $output === ARRAY_A ? $rows : array_map( static function ( $r ) { return (object) $r; }, $rows );
        }
        return array();
    }
    public function get_var( $query = null, $x = 0, $y = 0 ) { return null; }
    public function get_col( $query = null, $x = 0 ) { return array(); }
    public function query( $query ) { return 0; }
    public function insert( $table, $data, $format = null ) {
        $this->insert_id++;
        if ( strpos( (string) $table, 'acb_article_runs' ) !== false ) {
            $data['id'] = $this->insert_id;
            $this->runs[ $this->insert_id ] = $data;
        }
        return 1;
    }
    public function update( $table, $data, $where, $format = null, $where_format = null ) {
        $table = (string) $table;
        if ( strpos( $table, 'acb_article_runs' ) !== false && isset( $where['id'] ) && isset( $this->runs[ $where['id'] ] ) ) {
            $this->runs[ $where['id'] ] = array_merge( $this->runs[ $where['id'] ], $data );
            return 1;
        }
        if ( strpos( $table, 'acb_customers' ) !== false && isset( $where['id'] ) && isset( $this->customers[ $where['id'] ] ) ) {
            $this->customers[ $where['id'] ] = array_merge( $this->customers[ $where['id'] ], $data );
            return 1;
        }
        return 1;
    }
    public function delete( $table, $where, $where_format = null ) { return 1; }
    public function esc_like( $text ) { return addcslashes( (string) $text, '_%\\' ); }
}
$GLOBALS['wpdb'] = new ACB_Test_WPDB();
