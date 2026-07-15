<?php
/**
 * Google Ads Keyword Planner Client
 *
 * Handles OAuth refresh-token flow and keyword idea/metrics requests.
 *
 * @package Autonomous_Content_Bot
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ACB_Google_Ads_Client {
    private const API_VERSION = 'v23';
    private const TOKEN_TRANSIENT = 'acb_gads_access_token';
    private const TOKEN_BUFFER_SECONDS = 300;

    private $options = array();

    public function __construct( array $options ) {
        // ACBP-SEC2 AC-S10: google_ads_developer_token / _client_secret /
        // _refresh_token may be versioned ciphertext (ACBP-SEC2 AC-S8) or,
        // for a not-yet-migrated install, legacy plaintext. Decrypted once
        // here -- this is the single choke point every construction site
        // of this class shares (confirmed via grep: every `new
        // ACB_Google_Ads_Client(...)` call passes the full options array),
        // so nothing below this line needs to know about encryption.
        // Non-secret sibling fields (customer_id, login_customer_id,
        // client_id) are left untouched, unchanged from before.
        $options['google_ads_developer_token'] = ACB_Crypto_Helper::decrypt_or_plaintext( (string) ( $options['google_ads_developer_token'] ?? '' ) );
        $options['google_ads_client_secret'] = ACB_Crypto_Helper::decrypt_or_plaintext( (string) ( $options['google_ads_client_secret'] ?? '' ) );
        $options['google_ads_refresh_token'] = ACB_Crypto_Helper::decrypt_or_plaintext( (string) ( $options['google_ads_refresh_token'] ?? '' ) );
        $this->options = $options;
    }

    public function is_configured(): bool {
        return ! empty( $this->options['google_ads_developer_token'] )
            && ! empty( $this->options['google_ads_customer_id'] )
            && ! empty( $this->options['google_ads_client_id'] )
            && ! empty( $this->options['google_ads_client_secret'] )
            && ! empty( $this->options['google_ads_refresh_token'] );
    }

    public function test_connection(): array {
        if ( ! $this->is_configured() ) {
            return array(
                'success' => false,
                'message' => __( 'Missing Google Ads credentials.', 'autonomous-content-bot' ),
            );
        }

        $result = $this->get_keyword_ideas( array( 'test keyword' ) );
        if ( empty( $result ) ) {
            return array(
                'success' => false,
                'message' => __( 'Google Ads request failed. Check credentials.', 'autonomous-content-bot' ),
            );
        }

        return array(
            'success' => true,
            'message' => __( 'Google Ads connection successful.', 'autonomous-content-bot' ),
        );
    }

    public function get_keyword_ideas( array $keywords, string $language_code = 'en', string $geo_target = '2840' ): array {
        if ( empty( $keywords ) ) {
            return array();
        }

        $keywords = array_values( array_unique( array_filter( array_map( 'sanitize_text_field', $keywords ) ) ) );
        if ( empty( $keywords ) ) {
            return array();
        }

        $customer_id = sanitize_text_field( $this->options['google_ads_customer_id'] ?? '' );
        $language_id = $this->get_language_constant_id( $language_code );

        $payload = array(
            'customerId' => $customer_id,
            'language'   => 'languageConstants/' . $language_id,
            'geoTargetConstants' => array( 'geoTargetConstants/' . $geo_target ),
            'keywordSeed' => array(
                'keywords' => $keywords,
            ),
            'includeAdultKeywords' => false,
        );

        $response = $this->make_request( "customers/{$customer_id}:generateKeywordIdeas", $payload );
        $results = $response['results'] ?? array();

        if ( empty( $results ) || ! is_array( $results ) ) {
            return array();
        }

        $ideas = array();
        foreach ( $results as $row ) {
            $text = $row['text'] ?? '';
            $metrics = $row['keywordIdeaMetrics'] ?? array();

            if ( empty( $text ) ) {
                continue;
            }

            $monthly = $metrics['monthlySearchVolumes'] ?? array();
            $monthly_values = array();
            foreach ( $monthly as $entry ) {
                $monthly_values[] = (int) ( $entry['monthlySearches'] ?? 0 );
            }

            $ideas[] = array(
                'keyword'               => $text,
                'avg_monthly_searches'  => (int) ( $metrics['avgMonthlySearches'] ?? 0 ),
                'competition'           => strtoupper( (string) ( $metrics['competition'] ?? 'UNSPECIFIED' ) ),
                'competition_index'     => (int) ( $metrics['competitionIndex'] ?? 0 ),
                'low_top_of_page_bid'   => (float) ( $metrics['lowTopOfPageBidMicros'] ?? 0 ) / 1000000,
                'high_top_of_page_bid'  => (float) ( $metrics['highTopOfPageBidMicros'] ?? 0 ) / 1000000,
                'monthly_search_volumes' => $monthly_values,
                'trend_direction'       => $this->calculate_trend_direction( $monthly_values ),
            );
        }

        return $ideas;
    }

    public function get_keyword_metrics( array $keywords ): array {
        if ( empty( $keywords ) ) {
            return array();
        }

        $keywords = array_values( array_unique( array_filter( array_map( 'sanitize_text_field', $keywords ) ) ) );
        if ( empty( $keywords ) ) {
            return array();
        }

        $cache_key = 'acb_gads_metrics_' . md5( wp_json_encode( $keywords ) );
        $cached = get_transient( $cache_key );
        if ( false !== $cached ) {
            return $cached;
        }

        $ideas = $this->get_keyword_ideas( $keywords );
        $metrics = array();
        foreach ( $ideas as $idea ) {
            $key = strtolower( $idea['keyword'] );
            $metrics[ $key ] = $idea;
        }

        set_transient( $cache_key, $metrics, 12 * HOUR_IN_SECONDS );

        return $metrics;
    }

    private function get_access_token(): string {
        $cached = get_transient( self::TOKEN_TRANSIENT );
        if ( ! empty( $cached['token'] ) && ! empty( $cached['expires_at'] ) && time() < (int) $cached['expires_at'] ) {
            return $cached['token'];
        }

        $client_id = $this->options['google_ads_client_id'] ?? '';
        $client_secret = $this->options['google_ads_client_secret'] ?? '';
        $refresh_token = $this->options['google_ads_refresh_token'] ?? '';

        $response = wp_remote_post( 'https://oauth2.googleapis.com/token', array(
            'timeout' => 20,
            'body'    => array(
                'grant_type'    => 'refresh_token',
                'client_id'     => $client_id,
                'client_secret' => $client_secret,
                'refresh_token' => $refresh_token,
            ),
        ) );

        if ( is_wp_error( $response ) ) {
            return '';
        }

        $body = json_decode( wp_remote_retrieve_body( $response ), true );
        $token = $body['access_token'] ?? '';
        $expires_in = (int) ( $body['expires_in'] ?? 0 );

        if ( empty( $token ) || $expires_in <= 0 ) {
            return '';
        }

        $expires_at = time() + max( 0, $expires_in - self::TOKEN_BUFFER_SECONDS );
        set_transient( self::TOKEN_TRANSIENT, array(
            'token'      => $token,
            'expires_at' => $expires_at,
        ), $expires_in );

        return $token;
    }

    private function make_request( string $endpoint, array $data ): array {
        $access_token = $this->get_access_token();
        if ( empty( $access_token ) ) {
            return array();
        }

        $developer_token = $this->options['google_ads_developer_token'] ?? '';
        $login_customer_id = $this->options['google_ads_login_customer_id'] ?? '';

        $headers = array(
            'Authorization'  => 'Bearer ' . $access_token,
            'developer-token' => $developer_token,
            'Content-Type'   => 'application/json',
        );

        if ( ! empty( $login_customer_id ) ) {
            $headers['login-customer-id'] = $login_customer_id;
        }

        $url = 'https://googleads.googleapis.com/' . self::API_VERSION . '/' . ltrim( $endpoint, '/' );

        $response = wp_remote_post( $url, array(
            'timeout' => 20,
            'headers' => $headers,
            'body'    => wp_json_encode( $data ),
        ) );

        if ( is_wp_error( $response ) ) {
            return array();
        }

        $body = json_decode( wp_remote_retrieve_body( $response ), true );
        if ( ! is_array( $body ) ) {
            return array();
        }

        return $body;
    }

    private function get_language_constant_id( string $language_code ): string {
        $map = array(
            'en' => '1000',
        );

        return $map[ strtolower( $language_code ) ] ?? '1000';
    }

    private function calculate_trend_direction( array $monthly_values ): string {
        if ( count( $monthly_values ) < 2 ) {
            return 'stable';
        }

        $start = (int) reset( $monthly_values );
        $end = (int) end( $monthly_values );

        if ( $start === 0 ) {
            return $end > 0 ? 'rising' : 'stable';
        }

        $change = ( $end - $start ) / $start;
        if ( $change > 0.15 ) {
            return 'rising';
        }
        if ( $change < -0.15 ) {
            return 'declining';
        }

        return 'stable';
    }
}
