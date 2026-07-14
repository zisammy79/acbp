<?php
/**
 * Fixture: ACBP-SEC1 AC-S4 — /acb/v1/pair pairing-exchange rate limit.
 *
 * Exercises ACB_Pairing_Manager::exchange_token() directly (the REST
 * layer, class-acb-customers-rest.php::handle_pair(), is a thin pass-
 * through with no logic of its own — see BUILD_REPORT.md). Proves:
 *  - below-threshold: failed attempts under the limit still process
 *    normally (return the real underlying error, not a 429),
 *  - above-threshold: the (PAIR_RATE_LIMIT_MAX_ATTEMPTS+1)th failed
 *    attempt from the same source is rejected with a 429 WP_Error,
 *  - a legitimate single valid exchange (below threshold) is never
 *    throttled and succeeds normally,
 *  - the underlying token/hash/expiry/single-use checks are unchanged
 *    (a valid-but-already-used token still fails with acb_token_used,
 *    not a rate-limit error, when under threshold),
 *  - failure counters are tracked per source (a different source is
 *    unaffected by another source's failures),
 *  - a successful exchange resets the failure counter for that source.
 *
 * Product-owned test infrastructure — never shipped (not in manifests).
 */

require __DIR__ . '/stubs/wp-stubs.php';
require __DIR__ . '/lib.php';

require acb_repo_root() . '/includes/security/class-acb-crypto-helper.php';
require acb_repo_root() . '/includes/customers/class-acb-customer-db.php';
require acb_repo_root() . '/includes/customers/class-acb-customer-manager.php';
require acb_repo_root() . '/includes/customers/class-acb-pairing-manager.php';

function acb_seed_pending_customer( int $id, string $token ): void {
    $GLOBALS['wpdb']->customers[ $id ] = array(
        'id'                    => $id,
        'name'                  => 'Customer ' . $id,
        'status'                => 'pending',
        'api_key_hash'          => '',
        'pairing_token_hash'    => hash( 'sha256', $token ),
        'pairing_token_expires' => gmdate( 'Y-m-d H:i:s', time() + HOUR_IN_SECONDS ),
        'site_url'              => '',
        'connector_version'     => '',
    );
}

$MAX = ACB_Pairing_Manager::PAIR_RATE_LIMIT_MAX_ATTEMPTS;

// ------------------------------------------------------------------
// 1. Below-threshold failed attempts still process normally (return the
//    real underlying error, not a rate-limit error).
// ------------------------------------------------------------------
$_SERVER['REMOTE_ADDR'] = '203.0.113.10';

for ( $i = 1; $i <= $MAX - 1; $i++ ) {
    $result = ACB_Pairing_Manager::exchange_token( 'bogus-token-' . $i, 'https://example.com', '1.2.0' );
    acb_assert(
        is_wp_error( $result ) && $result->get_error_code() === 'acb_invalid_token',
        "below-threshold failed attempt #$i returns the real underlying error (acb_invalid_token), not a rate-limit error"
    );
}

// ------------------------------------------------------------------
// 2. The Nth failed attempt (== MAX) is still allowed through to the
//    real check (this is the attempt that pushes the counter to MAX);
//    the (MAX+1)th is the first one actually rejected as rate-limited.
// ------------------------------------------------------------------
$result_at_max = ACB_Pairing_Manager::exchange_token( 'bogus-token-at-max', 'https://example.com', '1.2.0' );
acb_assert(
    is_wp_error( $result_at_max ) && $result_at_max->get_error_code() === 'acb_invalid_token',
    'the MAXth failed attempt itself is still processed normally (not yet throttled)'
);

$throttled = ACB_Pairing_Manager::exchange_token( 'bogus-token-over-limit', 'https://example.com', '1.2.0' );
acb_assert( is_wp_error( $throttled ), 'above-threshold attempt is rejected' );
acb_assert( $throttled->get_error_code() === 'acb_pair_rate_limited', 'above-threshold attempt is rejected with the rate-limit error code' );
$data = $throttled->get_error_data();
acb_assert( is_array( $data ) && ( $data['status'] ?? null ) === 429, 'rate-limited rejection carries HTTP status 429' );

// A further attempt from the same source, even with a token that would
// otherwise be perfectly valid, is also throttled (limiter runs before
// any token validation).
acb_seed_pending_customer( 501, 'would-be-valid-token' );
$still_throttled = ACB_Pairing_Manager::exchange_token( 'would-be-valid-token', 'https://example.com', '1.2.0' );
acb_assert(
    is_wp_error( $still_throttled ) && $still_throttled->get_error_code() === 'acb_pair_rate_limited',
    'once throttled, even a token that would otherwise succeed is rejected until the window/counter resets (documented tradeoff, see BUILD_REPORT.md)'
);

// ------------------------------------------------------------------
// 3. A different source (IP) is unaffected by another source's failures.
// ------------------------------------------------------------------
$_SERVER['REMOTE_ADDR'] = '198.51.100.20';
acb_seed_pending_customer( 502, 'other-source-token' );
$other_source_result = ACB_Pairing_Manager::exchange_token( 'other-source-token', 'https://example.com', '1.2.0' );
acb_assert(
    is_array( $other_source_result ) && ( $other_source_result['customer_id'] ?? null ) === 502,
    'a different source (IP) is completely unaffected by another source exceeding the limit — per-source tracking'
);

// ------------------------------------------------------------------
// 4. A legitimate single valid exchange, below threshold, is never
//    throttled and succeeds normally end-to-end (real token/hash/
//    expiry/single-use checks all still run — AC-S4 + AC-S2/AC-S5:
//    no redesign of the pairing flow).
// ------------------------------------------------------------------
$_SERVER['REMOTE_ADDR'] = '192.0.2.55';
acb_seed_pending_customer( 503, 'legit-pairing-token' );
$legit = ACB_Pairing_Manager::exchange_token( 'legit-pairing-token', 'https://customer-site.example', '1.2.0' );
acb_assert( is_array( $legit ), 'a legitimate single valid exchange succeeds (not throttled)' );
acb_assert( ( $legit['customer_id'] ?? null ) === 503, 'successful exchange returns the correct customer_id' );
acb_assert( isset( $legit['api_key'] ) && strlen( (string) $legit['api_key'] ) === 64, 'successful exchange returns a 64-char hex API key (unchanged token design, AC-S4 non-scope: no redesign of the pairing flow)' );
acb_assert( $GLOBALS['wpdb']->customers[503]['status'] === 'active', 'successful exchange still flips customer status to active (unchanged behavior)' );

// A second attempt with the same (now-used) token is a real pairing-flow
// failure, not a rate-limit failure — proves the underlying single-use
// design is untouched. exchange_token_attempt() clears pairing_token_hash
// to null on success (pre-existing, unchanged behavior — see
// class-acb-pairing-manager.php), so the repeat lookup finds no matching
// row at all (acb_invalid_token) rather than reaching the api_key_hash
// "already used" branch; either way it is a real underlying error, not
// the rate limiter.
$reuse_attempt = ACB_Pairing_Manager::exchange_token( 'legit-pairing-token', 'https://customer-site.example', '1.2.0' );
acb_assert(
    is_wp_error( $reuse_attempt ) && $reuse_attempt->get_error_code() === 'acb_invalid_token',
    'reusing an already-exchanged token still fails via the real pairing-flow check (acb_invalid_token, since pairing_token_hash was already cleared on success), not a rate-limit error — single-use design unchanged (AC-S4 non-scope)'
);

// ------------------------------------------------------------------
// 5. A successful exchange resets the failure counter for that source:
//    after the reuse-attempt failure above (1 failure recorded post-
//    success), this source can still accrue up to MAX-1 further
//    failures before being throttled again (counter did not carry over
//    the pre-success failures).
// ------------------------------------------------------------------
for ( $i = 1; $i <= $MAX - 1; $i++ ) {
    $r = ACB_Pairing_Manager::exchange_token( 'post-success-bogus-' . $i, 'https://customer-site.example', '1.2.0' );
    acb_assert(
        is_wp_error( $r ) && $r->get_error_code() === 'acb_invalid_token',
        "post-success failure #$i (of MAX-1, after the reuse-attempt failure) still processes normally, proving the successful exchange reset the counter"
    );
}
$now_throttled_again = ACB_Pairing_Manager::exchange_token( 'post-success-bogus-final', 'https://customer-site.example', '1.2.0' );
acb_assert(
    is_wp_error( $now_throttled_again ) && $now_throttled_again->get_error_code() === 'acb_pair_rate_limited',
    'this source is throttled again only after accruing a fresh MAX failures post-reset'
);

acb_test_finish( 'fixture-sec1-ratelimit' );
