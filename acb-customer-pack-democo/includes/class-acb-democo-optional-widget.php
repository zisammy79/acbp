<?php
/**
 * DemoCo minimal optional class (SYNTHETIC/validation pack).
 *
 * Loadable only on demand, via
 * ACB_Customer_Modules::load_optional_class() / provider_class() — never
 * present when the "democo" module is disabled or absent. Exercises the
 * same optional_classes / provides on-demand-load contract Fresco's
 * premium-content-method class exercises.
 *
 * @package ACB_Customer_Pack_Democo
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class ACB_Democo_Optional_Widget {

    public static function label(): string {
        return 'democo-optional-widget (synthetic)';
    }
}
