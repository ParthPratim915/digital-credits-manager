<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

class DCM_Security {
    public static function can_manage() {
        return current_user_can( 'manage_options' );
    }
    public static function verify_admin_request( $nonce_action ) {
        if ( ! self::can_manage() || ! isset( $_POST['_wpnonce'] ) ||
             ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ), $nonce_action ) ) {
            wp_die( esc_html__( 'You are not allowed to perform this action.', 'digital-credits-manager' ) );
        }
    }
    public static function positive_int( $value ) {
        return max( 0, absint( $value ) );
    }
}
