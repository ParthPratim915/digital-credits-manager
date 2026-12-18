<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

class DCM_Packages {
    public static function all( $active_only = true ) {
        global $wpdb;
        $table = DCM_Database::table( 'packages' );
        return $wpdb->get_results( 'SELECT * FROM ' . $table . ( $active_only ? ' WHERE active = 1' : '' ) . ' ORDER BY price ASC' );
    }
}
