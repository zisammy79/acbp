<?php
/**
 * Fixture: ACBP-JOURNEY2 — ACB_Crypto_Helper idempotency guard, fixing
 * the wizard API-key double-encryption release-blocker (JOURNEY1's
 * headline finding, independently found+reproduced by both the builder
 * and the independent verifier on fresh WP — see that run's
 * evidence/HEADLINE-FINDING-double-encryption/repro.txt).
 *
 * Root cause: ACB_Crypto_Helper::encrypt_versioned() (called by
 * encrypt_or_empty(), used by both sanitize_settings() and the wizard's
 * ajax_save_step() step-3 handler) unconditionally prepended `enc:v1:`
 * and encrypted, with no guard against input that was already
 * `enc:v1:`-tagged. Because admin-ajax.php still fires admin_init (so
 * register_setting()'s sanitize_option_{$option} filter runs
 * sanitize_settings() on every update_option('acb_settings', ...) call,
 * including the wizard's own explicit-encrypt-then-store call), a
 * wizard-saved key got encrypted twice and became unrecoverable by the
 * single decrypt_or_plaintext() pass every read site uses.
 *
 * Fix under test: encrypt_versioned() now returns already-`enc:v1:`-
 * tagged input UNCHANGED instead of re-encrypting it. Does not touch the
 * decrypt path, the envelope format, or key derivation.
 *
 * Covers (INTAKE.md AC-1..AC-3):
 *  - AC-1: encrypt_or_empty(encrypt_or_empty(x)) === encrypt_or_empty(x)
 *    (idempotent); a plaintext still gets exactly one enc:v1: layer;
 *    empty -> empty; fail-open-to-plaintext on crypto-unavailable
 *    unchanged (exercised via a real child php-cli process with
 *    openssl_encrypt disabled, since no runkit/uopz is available in this
 *    environment to mock a builtin function in-process).
 *  - AC-3 discriminating power: this fixture is designed to FAIL, with
 *    real double-encryption reproduced, when the guard is reverted. See
 *    BUILD_REPORT.md for the actual revert-and-rerun evidence (this
 *    file cannot prove its own discriminating power by running itself
 *    once; that requires literally removing the guard and re-running).
 *  - The exact release-blocker scenario: a key saved via the real
 *    ACB_Onboarding_Wizard::ajax_save_step() step-3 handler, then fed
 *    back through the real Autonomous_Content_Bot::sanitize_settings()
 *    (replicating WordPress core's sanitize_option_{$option} filter,
 *    which register_setting() wires to admin_init and which DOES fire
 *    during admin-ajax.php requests) — single decrypt_or_plaintext()
 *    still recovers the original key, and repeated re-saves never
 *    accumulate additional layers.
 *
 * Product-owned test infrastructure — never shipped (not in manifests).
 */

require __DIR__ . '/stubs/wp-stubs.php';
require __DIR__ . '/lib.php';

// ------------------------------------------------------------------
// Group 1: ACB_Crypto_Helper in isolation — idempotency unit contract.
// ------------------------------------------------------------------

require acb_repo_root() . '/includes/security/class-acb-crypto-helper.php';

$plain = 'idempotency-test-key-abc123';

// A plaintext value still gets exactly one enc:v1: layer.
$once = ACB_Crypto_Helper::encrypt_or_empty( $plain );
acb_assert( strpos( $once, ACB_Crypto_Helper::VERSION_PREFIX ) === 0, 'encrypt_or_empty(plaintext) produces a versioned ciphertext' );
$once_stripped = substr( $once, strlen( ACB_Crypto_Helper::VERSION_PREFIX ) );
acb_assert( strpos( $once_stripped, ACB_Crypto_Helper::VERSION_PREFIX ) !== 0, 'a single encrypt_or_empty() pass produces exactly ONE enc:v1: layer (no accidental double-prefix even on first pass)' );

// The core idempotency contract: re-encrypting an already-tagged value
// is a no-op, byte for byte.
$twice = ACB_Crypto_Helper::encrypt_or_empty( $once );
acb_assert( $twice === $once, 'encrypt_or_empty(encrypt_or_empty(x)) === encrypt_or_empty(x) (AC-1 idempotency)' );
$thrice = ACB_Crypto_Helper::encrypt_or_empty( $twice );
acb_assert( $thrice === $once, 'a third re-encryption pass is still a no-op (idempotent under repeated application, not just once)' );

// A single decrypt_or_plaintext() pass recovers the original plaintext
// from the (idempotently) re-encrypted value — this is the actual
// contract every read site depends on.
acb_assert( ACB_Crypto_Helper::decrypt_or_plaintext( $twice ) === $plain, 'decrypt_or_plaintext() on a value that was encrypt_or_empty()-ed multiple times still recovers the original plaintext with a single pass' );

// Because the guard is a true no-op (early return before any fresh
// IV/openssl_encrypt() cycle), byte-identity across repeated calls is
// itself proof no second encryption cycle ran (a fresh encryption would
// produce a different ciphertext every time, since encrypt() uses a
// random IV per call).
$fresh_a = ACB_Crypto_Helper::encrypt_versioned( $plain );
$fresh_b = ACB_Crypto_Helper::encrypt_versioned( $plain );
acb_assert( $fresh_a !== $fresh_b, 'sanity: two independent FRESH encryptions of the same plaintext differ (random IV per call) — establishes that byte-identical output below is not a coincidence' );
$idempotent_a = ACB_Crypto_Helper::encrypt_versioned( $fresh_a );
$idempotent_b = ACB_Crypto_Helper::encrypt_versioned( $fresh_a );
acb_assert( $idempotent_a === $fresh_a && $idempotent_b === $fresh_a, 'encrypt_versioned() on already-tagged input returns byte-identical output every time (proves no fresh encrypt cycle ran, not just coincidentally-matching ciphertext)' );

// encrypt_versioned() (not just the encrypt_or_empty() wrapper) is
// itself idempotent, per INTAKE.md ("and encrypt_versioned() if it can
// be called directly with tagged input").
acb_assert( ACB_Crypto_Helper::encrypt_versioned( $once ) === $once, 'encrypt_versioned() directly on already-tagged input is idempotent' );

// Empty stays empty.
acb_assert( ACB_Crypto_Helper::encrypt_or_empty( '' ) === '', 'encrypt_or_empty(\'\') === \'\' (unchanged by the guard)' );
acb_assert( ACB_Crypto_Helper::decrypt_or_plaintext( '' ) === '', 'decrypt_or_plaintext(\'\') === \'\' (unchanged by the guard)' );

// Legacy-plaintext disambiguation and fail-closed tamper handling are
// unrelated to this guard and already covered by fixture-sec1-crypto —
// not re-asserted here to avoid duplicate coverage.

// ------------------------------------------------------------------
// Group 2: fail-open-to-plaintext when crypto is unavailable is
// UNCHANGED by the guard. No runkit/uopz extension is available in this
// environment to mock a builtin function (openssl_encrypt) in-process,
// so this is exercised via a real child php-cli process with
// openssl_encrypt disabled via -d disable_functions — function_exists()
// genuinely returns false for a disabled function, so this exercises
// the real ACB_Crypto_Helper::encrypt()'s
// `if ( ! function_exists( 'openssl_encrypt' ) )` fail-open branch, not
// a simulation of it.
// ------------------------------------------------------------------

$tests_dir_literal = var_export( __DIR__, true );
$repo_root_literal = var_export( acb_repo_root(), true );
$child_script = <<<PHP
<?php
require $tests_dir_literal . '/stubs/wp-stubs.php';
require $repo_root_literal . '/includes/security/class-acb-crypto-helper.php';
\$plain = 'failopen-test-key-xyz789';
echo ACB_Crypto_Helper::encrypt_or_empty( \$plain );
PHP;
$child_script_path = sys_get_temp_dir() . '/acb-journey2-failopen-child-' . getmypid() . '.php';
file_put_contents( $child_script_path, $child_script );

$php_bin = PHP_BINARY ?: 'php';
$cmd = escapeshellarg( $php_bin ) . ' -d disable_functions=openssl_encrypt -d display_errors=1 -d error_log=/dev/null ' . escapeshellarg( $child_script_path );
$child_output = shell_exec( $cmd );
unlink( $child_script_path );

acb_assert( $child_output === 'failopen-test-key-xyz789', 'encrypt_or_empty() still fails open to the original plaintext when openssl_encrypt is genuinely unavailable (crypto-unavailable behavior unchanged by the idempotency guard) — got: ' . var_export( $child_output, true ) );

// ------------------------------------------------------------------
// Group 3: the exact release-blocker scenario, through the real
// production code paths — ACB_Onboarding_Wizard::ajax_save_step() step
// 3 (the wizard's own explicit-encrypt-then-store call), followed by
// the real Autonomous_Content_Bot::sanitize_settings() fed the value
// ajax_save_step() just built and persisted (replicating what
// WordPress core's sanitize_option_acb_settings filter — wired by
// register_setting() to admin_init, which DOES fire during
// admin-ajax.php requests — does to every update_option('acb_settings',
// ...) call, including the wizard's own).
// ------------------------------------------------------------------

$GLOBALS['acb_test_options'] = array( 'acb_settings' => array() );
$GLOBALS['acb_test_hooks'] = array();
$GLOBALS['acb_test_current_user_can'] = true;
$GLOBALS['acb_test_valid_nonce'] = 'test-valid-nonce';

require acb_repo_root() . '/autonomous-content-bot.php';
do_action( 'plugins_loaded' ); // constructs the singleton (acb_init())
$plugin = Autonomous_Content_Bot::get_instance();
$wizard = ACB_Onboarding_Wizard::instance();

$real_key = 'operator-entered-anthropic-key-9001';

$_POST = array(
    'nonce'             => 'test-valid-nonce',
    'step'              => 3,
    'openai_api_key'    => '',
    'anthropic_api_key' => $real_key,
    'google_api_key'    => '',
);

try {
    $wizard->ajax_save_step();
    acb_assert( false, 'ajax_save_step() must call wp_send_json_success/error (unreachable if it did)' );
} catch ( ACB_Test_WP_Send_Json_Exception $e ) {
    acb_assert( $e->success === true, 'the real wizard step-3 AJAX handler reports success for the real key save' );
}

$after_wizard = get_option( 'acb_settings', array() );
acb_assert( strpos( (string) $after_wizard['anthropic_api_key'], ACB_Crypto_Helper::VERSION_PREFIX ) === 0, 'the wizard-saved key is stored with the versioned envelope' );
acb_assert( ACB_Crypto_Helper::decrypt_or_plaintext( $after_wizard['anthropic_api_key'] ) === $real_key, 'AC-2 (php-cli proxy): a single decrypt_or_plaintext() pass on the wizard-saved value recovers the ORIGINAL key exactly' );

// Now replicate WordPress core's sanitize_option_acb_settings filter:
// feed the exact array ajax_save_step() just persisted (already
// containing the encrypted anthropic_api_key) back through the real
// sanitize_settings() — this is precisely what happens on the very same
// admin-ajax.php request in production, per JOURNEY1's root-cause
// analysis (register_setting()'s sanitize_option filter fires on every
// update_option('acb_settings', ...) call regardless of call path).
$resanitized = $plugin->sanitize_settings( $after_wizard );

acb_assert( strpos( (string) $resanitized['anthropic_api_key'], ACB_Crypto_Helper::VERSION_PREFIX ) === 0, 'sanitize_settings() fed the wizard-stored (already-encrypted) value still produces a versioned envelope' );
// AC-3 discriminating check: re-sanitizing an already-encrypted value
// must be a byte-identical no-op. NOTE: checking for a literal second
// "enc:v1:" substring after stripping one layer is NOT a valid
// discriminator here — a real double-encryption wraps the already-
// tagged string (prefix included) in a FRESH outer cipher, so the
// re-encrypted bytes are opaque ciphertext and do not literally contain
// "enc:v1:" a second time even though the value is genuinely double-
// encrypted. The only reliable discriminators are (a) byte-identity
// with the pre-resanitize value, and (b) decrypt_or_plaintext()
// recovering the real key with a single pass — both asserted below,
// and both DO fail when the guard is reverted (confirmed via an actual
// revert-and-rerun; see BUILD_REPORT.md).
acb_assert( $resanitized['anthropic_api_key'] === $after_wizard['anthropic_api_key'], 'AC-3 discriminating check: sanitize_settings() re-invoked on an already-encrypted wizard-saved value is a byte-identical no-op — no second encryption cycle ran (this assertion FAILS, with a different ciphertext, if the idempotency guard is reverted)' );
acb_assert( ACB_Crypto_Helper::decrypt_or_plaintext( $resanitized['anthropic_api_key'] ) === $real_key, 'a single decrypt_or_plaintext() pass on the re-sanitized value STILL recovers the original key exactly (this is the exact JOURNEY1 headline-finding scenario, now fixed; this assertion FAILS if the idempotency guard is reverted)' );

// A THIRD save of the same option (e.g. a later wizard step, or a main
// Settings-page re-save with admin_init genuinely active) must still not
// accumulate a layer.
$resanitized_again = $plugin->sanitize_settings( $resanitized );
acb_assert( $resanitized_again['anthropic_api_key'] === $resanitized['anthropic_api_key'], 'a THIRD save of the same option is byte-identical to the second (no accumulation across repeated re-saves)' );
acb_assert( ACB_Crypto_Helper::decrypt_or_plaintext( $resanitized_again['anthropic_api_key'] ) === $real_key, 'the key is still recoverable with a single decrypt after a third save' );

$_POST = array();

acb_test_finish( 'fixture-journey2-idempotent-crypto' );
