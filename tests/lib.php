<?php
/**
 * Harness helpers + recorded pre-registry baseline load sets.
 *
 * Baselines were extracted from the last pre-registry loader state
 * (commit fcb25d9): `git show fcb25d9:autonomous-content-bot.php`
 * hard-required exactly these 51 includes/customers/class-*.php files
 * (including class-acb-fresco-month1-content.php; NEITHER
 * class-acb-fresco-premium-content-method.php NOR
 * class-acb-fresco-premium-quality-gate.php was ever loaded — per
 * ACBP-S1 independent verification D1). The connector loader
 * (`git show fcb25d9:acb-site-connector/acb-site-connector.php`)
 * hard-required exactly these 8 class files (including
 * class-fresco-articles-presentation.php).
 */

$GLOBALS['acb_test_pass'] = 0;
$GLOBALS['acb_test_fail'] = 0;

function acb_assert( $condition, string $label ): void {
    if ( $condition ) {
        $GLOBALS['acb_test_pass']++;
        echo "PASS  $label\n";
    } else {
        $GLOBALS['acb_test_fail']++;
        echo "FAIL  $label\n";
    }
}

function acb_assert_same_set( array $expected, array $actual, string $label ): void {
    sort( $expected );
    sort( $actual );
    if ( $expected === $actual ) {
        $GLOBALS['acb_test_pass']++;
        echo 'PASS  ' . $label . ' (' . count( $actual ) . " entries)\n";
    } else {
        $GLOBALS['acb_test_fail']++;
        echo "FAIL  $label\n";
        $missing = array_diff( $expected, $actual );
        $extra   = array_diff( $actual, $expected );
        foreach ( $missing as $m ) { echo "      missing: $m\n"; }
        foreach ( $extra as $e )   { echo "      extra:   $e\n"; }
    }
}

function acb_test_finish( string $fixture ): void {
    $pass = $GLOBALS['acb_test_pass'];
    $fail = $GLOBALS['acb_test_fail'];
    echo "----\n$fixture: $pass passed, $fail failed\n";
    exit( $fail === 0 ? 0 : 1 );
}

/** Repo root (tests/ parent). */
function acb_repo_root(): string {
    return dirname( __DIR__ );
}

/** Loaded includes/customers/class-*.php files, repo-relative, sorted. */
function acb_loaded_parent_customer_classes(): array {
    $root  = acb_repo_root() . '/';
    $found = array();
    foreach ( get_included_files() as $file ) {
        if ( strpos( $file, $root . 'includes/customers/class-' ) === 0 ) {
            $found[] = substr( $file, strlen( $root ) );
        }
    }
    sort( $found );
    return $found;
}

/** Loaded acb-site-connector class-*.php files, repo-relative, sorted. */
function acb_loaded_connector_classes(): array {
    $root  = acb_repo_root() . '/';
    $found = array();
    foreach ( get_included_files() as $file ) {
        if ( strpos( $file, $root . 'acb-site-connector/' ) === 0
            && strpos( basename( $file ), 'class-' ) === 0 ) {
            $found[] = substr( $file, strlen( $root ) );
        }
    }
    sort( $found );
    return $found;
}

/** Pre-registry parent baseline: the 51 hard-required customers class files. */
function acb_baseline_parent_customer_classes(): array {
    return array(
        'includes/customers/class-acb-aeo-reader-gate.php',
        'includes/customers/class-acb-article-pipeline-config.php',
        'includes/customers/class-acb-article-pipeline.php',
        'includes/customers/class-acb-article-run-db.php',
        'includes/customers/class-acb-article-run-delivery-evidence.php',
        'includes/customers/class-acb-article-run.php',
        'includes/customers/class-acb-brand-persona-config.php',
        'includes/customers/class-acb-brand-persona-gate.php',
        'includes/customers/class-acb-brand-persona-rewrite.php',
        'includes/customers/class-acb-client-rest.php',
        'includes/customers/class-acb-client-roles.php',
        'includes/customers/class-acb-client-site-customer-profile.php',
        'includes/customers/class-acb-client-site-optimizer.php',
        'includes/customers/class-acb-client-site-recommender.php',
        'includes/customers/class-acb-client-site-scanner.php',
        'includes/customers/class-acb-connector-readback.php',
        'includes/customers/class-acb-customer-article-body-gate.php',
        'includes/customers/class-acb-customer-article-generator.php',
        'includes/customers/class-acb-customer-article-section-plan.php',
        'includes/customers/class-acb-customer-content-artifact-cleanup.php',
        'includes/customers/class-acb-customer-db.php',
        'includes/customers/class-acb-customer-duplicate-h2-fix.php',
        'includes/customers/class-acb-customer-hebrew-review.php',
        'includes/customers/class-acb-customer-m11-completion-pipeline.php',
        'includes/customers/class-acb-customer-m11-final-client-confirmation-pipeline.php',
        'includes/customers/class-acb-customer-m11-persona-pipeline.php',
        'includes/customers/class-acb-customer-m11-polish-pipeline.php',
        'includes/customers/class-acb-customer-m12-delivery-record-pipeline.php',
        'includes/customers/class-acb-customer-m12-image-readback-pipeline.php',
        'includes/customers/class-acb-customer-m12-pipeline.php',
        'includes/customers/class-acb-customer-m12-review-delivery-pipeline.php',
        'includes/customers/class-acb-customer-m12-yoast-pipeline.php',
        'includes/customers/class-acb-customer-manager.php',
        'includes/customers/class-acb-customer-model-resolution.php',
        'includes/customers/class-acb-customer-research-packet.php',
        'includes/customers/class-acb-customer-scan-adapter.php',
        'includes/customers/class-acb-customer-scans.php',
        'includes/customers/class-acb-customer-site-guard.php',
        'includes/customers/class-acb-customer-stock-images.php',
        'includes/customers/class-acb-customer-suggestions.php',
        'includes/customers/class-acb-customers-rest.php',
        'includes/customers/class-acb-delivery-accounting.php',
        'includes/customers/class-acb-delivery-policy.php',
        'includes/customers/class-acb-fresco-month1-content.php',
        'includes/customers/class-acb-m12-candidate-loader.php',
        'includes/customers/class-acb-pairing-manager.php',
        'includes/customers/class-acb-publication-gate.php',
        'includes/customers/class-acb-quota-manager.php',
        'includes/customers/class-acb-remote-connector.php',
        'includes/customers/class-acb-yoast-readability-gate.php',
        'includes/customers/class-acb-yoast-seo-gate.php',
    );
}

/** Pre-registry connector baseline: the 8 hard-required class files. */
function acb_baseline_connector_classes(): array {
    return array(
        'acb-site-connector/admin/class-connector-settings-page.php',
        'acb-site-connector/includes/class-connector-auth.php',
        'acb-site-connector/includes/class-connector-pairing.php',
        'acb-site-connector/includes/class-connector-publication-validator.php',
        'acb-site-connector/includes/class-connector-publisher.php',
        'acb-site-connector/includes/class-connector-rest.php',
        'acb-site-connector/includes/class-connector-scanner.php',
        'acb-site-connector/includes/class-fresco-articles-presentation.php',
    );
}

/**
 * Customer-neutral registry infrastructure added by the de-Fresco slice;
 * always loaded, part of the post-registry expected sets.
 */
function acb_registry_connector_classes(): array {
    return array(
        'acb-site-connector/includes/class-acb-connector-customer-modules.php',
    );
}

/**
 * ACBP-S3 physical extraction path mapping: pre-pack product path =>
 * customer-pack path. This is the explicit oldpath->packpath table used
 * to prove fixture A' load-set equivalence against the recorded S2
 * fixture-A baseline, and it is emitted verbatim as run evidence.
 */
function acb_pack_path_mapping(): array {
    return array(
        'includes/customers/class-acb-fresco-month1-content.php'
            => 'acb-customer-pack-fresco/includes/class-acb-fresco-month1-content.php',
        'includes/customers/class-acb-fresco-premium-content-method.php'
            => 'acb-customer-pack-fresco/includes/class-acb-fresco-premium-content-method.php',
        'includes/customers/class-acb-fresco-premium-quality-gate.php'
            => 'acb-customer-pack-fresco/includes/class-acb-fresco-premium-quality-gate.php',
        'includes/customers/customer-module-definitions.php'
            => 'acb-customer-pack-fresco/includes/customer-module-definitions.php',
        'acb-site-connector/includes/class-fresco-articles-presentation.php'
            => 'acb-connector-pack-fresco/includes/class-fresco-articles-presentation.php',
        'acb-site-connector/includes/customers/customer-module-definitions.php'
            => 'acb-connector-pack-fresco/includes/customer-module-definitions.php',
    );
}

/** Map a loaded pack path back to its pre-pack product path. */
function acb_map_pack_path_to_old( string $path ): string {
    $reverse = array_flip( acb_pack_path_mapping() );
    return $reverse[ $path ] ?? $path;
}

/**
 * Loaded customers class files including parent-pack class files, each
 * pack path mapped back to its pre-pack product path (fixture A').
 */
function acb_loaded_parent_customer_classes_mapped(): array {
    $root    = acb_repo_root() . '/';
    $reverse = array_flip( acb_pack_path_mapping() );
    $found   = array();
    foreach ( get_included_files() as $file ) {
        $relative = substr( $file, strlen( $root ) );
        if ( strpos( $file, $root . 'includes/customers/class-' ) === 0 ) {
            $found[] = $relative;
        } elseif ( isset( $reverse[ $relative ] )
            && strpos( $reverse[ $relative ], 'includes/customers/class-' ) === 0 ) {
            // Moved class file loaded from the parent pack: count it under
            // its pre-pack product path (pack-support classes that never
            // existed in the product are intentionally not counted).
            $found[] = $reverse[ $relative ];
        }
    }
    sort( $found );
    return $found;
}

/**
 * Loaded connector class files including connector-pack class files,
 * each pack path mapped back to its pre-pack product path (fixture A').
 */
function acb_loaded_connector_classes_mapped(): array {
    $root    = acb_repo_root() . '/';
    $reverse = array_flip( acb_pack_path_mapping() );
    $found   = array();
    foreach ( get_included_files() as $file ) {
        $relative = substr( $file, strlen( $root ) );
        if ( strpos( $file, $root . 'acb-site-connector/' ) === 0
            && strpos( basename( $file ), 'class-' ) === 0 ) {
            $found[] = $relative;
        } elseif ( isset( $reverse[ $relative ] )
            && strpos( $reverse[ $relative ], 'acb-site-connector/' ) === 0
            && strpos( basename( $file ), 'class-' ) === 0 ) {
            $found[] = $reverse[ $relative ];
        }
    }
    sort( $found );
    return $found;
}

/** Former hardcoded site-guard pins (must match migrated config exactly). */
function acb_expected_seeded_pins(): array {
    return array(
        6 => array(
            'host'             => 'fresco.cafe',
            'site_url'         => 'https://fresco.cafe',
            'connector_prefix' => 'https://fresco.cafe/wp-json/acb-connector/v1/',
        ),
    );
}
