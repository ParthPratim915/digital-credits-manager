<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

class DCM_Tracking {
    public static function add( $order_id, $status, $message = '', $url = '' ) {
        global $wpdb;
        return $wpdb->insert( DCM_Database::table('tracking'), array(
            'order_id' => absint( $order_id ), 'status' => sanitize_key( $status ),
            'message' => sanitize_textarea_field( $message ), 'tracking_url' => esc_url_raw( $url ),
            'created_by' => get_current_user_id(), 'created_at' => current_time( 'mysql', true ),
        ) );
    }
    public static function for_order( $order_id ) {
        global $wpdb;
        $table = DCM_Database::table('tracking');
        return $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $table WHERE order_id = %d ORDER BY id ASC", $order_id ) );
    }
}
