<?php
/**
 * Minimal bootstrap for client-site optimizer CLI/tests.
 */

if ( ! function_exists( 'wp_json_encode' ) ) {
    function wp_json_encode( $data, $flags = 0 ) {
        return json_encode( $data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | $flags );
    }
}
if ( ! function_exists( 'wp_strip_all_tags' ) ) {
    function wp_strip_all_tags( $text ) {
        return strip_tags( (string) $text );
    }
}
if ( ! function_exists( 'trailingslashit' ) ) {
    function trailingslashit( $string ) {
        return rtrim( (string) $string, '/\\' ) . '/';
    }
}
if ( ! function_exists( 'esc_url' ) ) {
    function esc_url( $url ) {
        return (string) $url;
    }
}
if ( ! function_exists( 'esc_html' ) ) {
    function esc_html( $text ) {
        return htmlspecialchars( (string) $text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8' );
    }
}
if ( ! function_exists( 'wp_mkdir_p' ) ) {
    function wp_mkdir_p( $target ) {
        return is_dir( $target ) || mkdir( $target, 0755, true );
    }
}
if ( ! function_exists( 'wp_remote_get' ) ) {
    function wp_remote_get( $url, $args = array() ) {
        $timeout = (int) ( $args['timeout'] ?? 15 );
        $ctx     = stream_context_create( array( 'http' => array( 'timeout' => $timeout, 'ignore_errors' => true ) ) );
        $body    = @file_get_contents( $url, false, $ctx );
        if ( $body === false ) {
            return new WP_Error( 'http_error', 'Request failed.' );
        }
        $status = 0;
        if ( isset( $http_response_header[0] ) && preg_match( '/\s(\d{3})\s/', $http_response_header[0], $m ) ) {
            $status = (int) $m[1];
        }
        return array( 'response' => array( 'code' => $status ), 'body' => $body );
    }
}
if ( ! function_exists( 'wp_remote_post' ) ) {
    function wp_remote_post( $url, $args = array() ) {
        $timeout = (int) ( $args['timeout'] ?? 15 );
        $headers = (array) ( $args['headers'] ?? array() );
        $body    = (string) ( $args['body'] ?? '' );
        $header_lines = array();
        foreach ( $headers as $key => $value ) {
            $header_lines[] = $key . ': ' . $value;
        }
        if ( $body !== '' && ! isset( $headers['Content-Type'] ) ) {
            $header_lines[] = 'Content-Type: application/json';
        }
        $ctx = stream_context_create(
            array(
                'http' => array(
                    'method'        => 'POST',
                    'timeout'       => $timeout,
                    'ignore_errors' => true,
                    'header'        => implode( "\r\n", $header_lines ),
                    'content'       => $body,
                ),
            )
        );
        $response_body = @file_get_contents( $url, false, $ctx );
        if ( $response_body === false ) {
            return new WP_Error( 'http_error', 'Request failed.' );
        }
        $status = 0;
        if ( isset( $http_response_header[0] ) && preg_match( '/\s(\d{3})\s/', $http_response_header[0], $m ) ) {
            $status = (int) $m[1];
        }
        return array( 'response' => array( 'code' => $status ), 'body' => $response_body );
    }
}
if ( ! function_exists( 'wp_remote_retrieve_response_code' ) ) {
    function wp_remote_retrieve_response_code( $response ) {
        return is_array( $response ) ? (int) ( $response['response']['code'] ?? 0 ) : 0;
    }
}
if ( ! function_exists( 'wp_remote_retrieve_body' ) ) {
    function wp_remote_retrieve_body( $response ) {
        return is_array( $response ) ? (string) ( $response['body'] ?? '' ) : '';
    }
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
    function is_wp_error( $thing ) {
        return $thing instanceof WP_Error;
    }
}

if ( ! class_exists( 'ACB_Customer_Site_Guard' ) ) {
    require_once ACB_PLUGIN_DIR . 'includes/customers/class-acb-customer-site-guard.php';
}
require_once ACB_PLUGIN_DIR . 'includes/content/class-acb-content-domain-profile.php';
require_once ACB_PLUGIN_DIR . 'includes/content/class-acb-content-language-profile.php';
require_once ACB_PLUGIN_DIR . 'includes/customers/class-acb-client-site-customer-profile.php';
require_once ACB_PLUGIN_DIR . 'includes/customers/class-acb-client-site-scanner.php';
require_once ACB_PLUGIN_DIR . 'includes/customers/class-acb-client-site-recommender.php';
require_once ACB_PLUGIN_DIR . 'includes/customers/class-acb-client-site-optimizer.php';

function acb_cli_parse_options( array $args ): array {
    $opts = array();
    foreach ( $args as $arg ) {
        if ( strpos( $arg, '--' ) !== 0 ) {
            continue;
        }
        $pair = explode( '=', substr( $arg, 2 ), 2 );
        $key  = $pair[0];
        $val  = $pair[1] ?? true;
        $opts[ $key ] = $val;
    }
    return $opts;
}
