<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

class DCM_Cart {
    public static function init() {
        add_action( 'admin_post_dcm_add_to_cart', array( __CLASS__, 'add' ) );
        add_action( 'admin_post_nopriv_dcm_add_to_cart', array( __CLASS__, 'login_required' ) );
        add_action( 'admin_post_dcm_remove_from_cart', array( __CLASS__, 'remove' ) );
        add_action( 'admin_post_dcm_update_cart', array( __CLASS__, 'update' ) );
    }
    private static function key() { return 'dcm_cart_' . get_current_user_id(); }
    public static function items() {
        if ( ! is_user_logged_in() ) { return array(); }
        $cart = get_user_meta( get_current_user_id(), self::key(), true );
        return is_array( $cart ) ? $cart : array();
    }
    public static function add() {
        if ( ! is_user_logged_in() ) { self::login_required(); }
        check_admin_referer( 'dcm_cart_action' );
        $service_id = absint( $_POST['service_id'] ?? 0 );
        $service = DCM_Services::get( $service_id );
        if ( ! $service || ! $service->active ) { wp_die( 'This service is unavailable.' ); }
        $cart = self::items();
        $cart[$service_id] = min( 99, absint( $cart[$service_id] ?? 0 ) + 1 );
        update_user_meta( get_current_user_id(), self::key(), $cart );
        wp_safe_redirect( wp_get_referer() ?: home_url( '/' ) ); exit;
    }
    public static function remove() {
        if ( ! is_user_logged_in() ) { auth_redirect(); }
        check_admin_referer( 'dcm_cart_action' );
        $cart = self::items(); unset( $cart[ absint( $_POST['service_id'] ?? 0 ) ] );
        update_user_meta( get_current_user_id(), self::key(), $cart );
        wp_safe_redirect( wp_get_referer() ?: home_url( '/' ) ); exit;
    }
    public static function update() {
        if ( ! is_user_logged_in() ) { auth_redirect(); }
        check_admin_referer( 'dcm_cart_action' );
        $quantities = isset( $_POST['quantity'] ) && is_array( $_POST['quantity'] ) ? wp_unslash( $_POST['quantity'] ) : array();
        $remove_id = absint( $_POST['remove_id'] ?? 0 );
        $cart = array();
        foreach ( $quantities as $id => $quantity ) {
            $id = absint( $id ); $quantity = min( 99, absint( $quantity ) );
            if ( $id && $id !== $remove_id && $quantity && DCM_Services::get( $id ) ) { $cart[$id] = $quantity; }
        }
        update_user_meta( get_current_user_id(), self::key(), $cart );
        wp_safe_redirect( wp_get_referer() ?: home_url( '/' ) ); exit;
    }
    public static function clear() { delete_user_meta( get_current_user_id(), self::key() ); }
    public static function login_required() { auth_redirect(); exit; }
}
