<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

class DCM_Services {
    public static function init() {
        add_action( 'admin_post_dcm_save_service', array( __CLASS__, 'save' ) );
        add_action( 'admin_post_dcm_delete_service', array( __CLASS__, 'delete' ) );
    }
    public static function all( $active_only = true ) {
        global $wpdb;
        $table = DCM_Database::table( 'services' );
        $where = $active_only ? 'WHERE active = 1' : '';
        return $wpdb->get_results( "SELECT * FROM $table $where ORDER BY name ASC" );
    }
    public static function get( $id ) {
        global $wpdb;
        $table = DCM_Database::table( 'services' );
        return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $table WHERE id = %d", $id ) );
    }
    public static function save() {
        DCM_Security::verify_admin_request( 'dcm_save_service' );
        global $wpdb;
        $id = absint( $_POST['service_id'] ?? 0 );
        $name = sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) );
        $slug = sanitize_title( wp_unslash( $_POST['slug'] ?? $name ) );
        if ( '' === $name || '' === $slug ) { wp_die( 'Service name is required.' ); }
        $data = array(
            'name' => $name, 'slug' => $slug,
            'category' => sanitize_text_field( wp_unslash( $_POST['category'] ?? '' ) ),
            'description' => sanitize_textarea_field( wp_unslash( $_POST['description'] ?? '' ) ),
            'price' => absint( $_POST['price'] ?? 0 ),
            'active' => isset( $_POST['active'] ) ? 1 : 0,
            'updated_at' => current_time( 'mysql', true ),
        );
        if ( $id ) {
            $wpdb->update( DCM_Database::table('services'), $data, array( 'id' => $id ) );
        } else {
            $data['created_at'] = current_time( 'mysql', true );
            $wpdb->insert( DCM_Database::table('services'), $data );
        }
        wp_safe_redirect( admin_url( 'admin.php?page=dcm-services&saved=1' ) ); exit;
    }
    public static function delete() {
        DCM_Security::verify_admin_request( 'dcm_delete_service' );
        global $wpdb;
        $wpdb->delete( DCM_Database::table('services'), array( 'id' => absint( $_POST['service_id'] ?? 0 ) ) );
        wp_safe_redirect( admin_url( 'admin.php?page=dcm-services' ) ); exit;
    }
}
