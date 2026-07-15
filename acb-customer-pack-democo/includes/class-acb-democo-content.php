<?php
/**
 * DemoCo minimal stub content class (SYNTHETIC/validation pack).
 *
 * Loaded at boot (via the registry's "files" list) when the "democo"
 * module is enabled — exercises the same load-position contract Fresco's
 * always-loaded month1-content class exercises. Deliberately trivial: this
 * slice validates registry generality, not a real content pipeline.
 *
 * @package ACB_Customer_Pack_Democo
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ACB_Democo_Content {

    /**
     * Minimal stub payload — enough surface to prove the class loaded and
     * is independently resolvable via the registry's provider map.
     */
    public static function get_payload(): array {
        return array(
            'customer'  => 'DemoCo (synthetic)',
            'site'      => 'https://democo.example.invalid',
            'is_stub'   => true,
        );
    }
}
