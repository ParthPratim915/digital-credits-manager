<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

class DCM_Orders {
    public static function init() {
        add_action( 'admin_post_dcm_checkout', array( __CLASS__, 'checkout' ) );
        add_action( 'admin_post_dcm_update_order_status', array( __CLASS__, 'update_status' ) );
    }
    public static function checkout() {
        if ( ! is_user_logged_in() ) { auth_redirect(); }
        check_admin_referer( 'dcm_checkout' );
        $cart = DCM_Cart::items();
        if ( empty( $cart ) ) { wp_die( 'Your cart is empty.' ); }
        $items = array(); $total = 0;
        foreach ( $cart as $service_id => $quantity ) {
            $service = DCM_Services::get( $service_id );
            if ( ! $service || ! $service->active ) { wp_die( 'A service in your cart is no longer available. Please review your cart.' ); }
            $line = (int) $service->price * (int) $quantity;
            $items[] = array( 'service' => $service, 'quantity' => (int) $quantity, 'total' => $line );
            $total += $line;
        }
        $debit = DCM_Credits::adjust( get_current_user_id(), -$total, 'Service order checkout', 'checkout-' . wp_generate_uuid4() );
        if ( is_wp_error( $debit ) ) { wp_die( esc_html( $debit->get_error_message() ) . ' <a href="' . esc_url( wp_get_referer() ) . '">Go back</a>' ); }

        global $wpdb;
        $orders = DCM_Database::table('orders');
        $number = 'DCM-' . gmdate('Ymd') . '-' . strtoupper( wp_generate_password( 6, false, false ) );
        $now = current_time( 'mysql', true );
        $wpdb->insert( $orders, array(
            'order_number' => $number, 'user_id' => get_current_user_id(),
            'status' => 'received', 'credits_total' => $total,
            'customer_note' => sanitize_textarea_field( wp_unslash( $_POST['customer_note'] ?? '' ) ),
            'created_at' => $now, 'updated_at' => $now,
        ) );
        $order_id = (int) $wpdb->insert_id;
        if ( ! $order_id ) {
            DCM_Credits::adjust( get_current_user_id(), $total, 'Checkout rollback: order creation failed', 'rollback-' . $number );
            wp_die( 'Order could not be created. Your credits have been restored if the database accepted the rollback.' );
        }
        foreach ( $items as $item ) {
            $wpdb->insert( DCM_Database::table('order_items'), array(
                'order_id' => $order_id, 'service_id' => $item['service']->id,
                'service_name' => $item['service']->name, 'unit_price' => $item['service']->price,
                'quantity' => $item['quantity'], 'total_credits' => $item['total'],
            ) );
        }
        DCM_Tracking::add( $order_id, 'received', 'Order received. We will update the status here.' );
        DCM_Cart::clear();
        wp_safe_redirect( add_query_arg( 'dcm_order', rawurlencode( $number ), get_permalink() ) ); exit;
    }
    public static function update_status() {
        DCM_Security::verify_admin_request( 'dcm_update_order_status' );
        $order_id = absint( $_POST['order_id'] ?? 0 );
        $status = sanitize_key( wp_unslash( $_POST['status'] ?? 'received' ) );
        $allowed = array( 'received', 'processing', 'under_review', 'approved', 'published', 'completed', 'on_hold', 'cancelled' );
        if ( ! in_array( $status, $allowed, true ) ) { wp_die( 'Invalid status.' ); }
        global $wpdb;
        $wpdb->update( DCM_Database::table('orders'), array( 'status' => $status, 'updated_at' => current_time('mysql', true) ), array( 'id' => $order_id ) );
        DCM_Tracking::add( $order_id, $status, sanitize_textarea_field( wp_unslash( $_POST['message'] ?? '' ) ), esc_url_raw( wp_unslash( $_POST['tracking_url'] ?? '' ) ) );
        wp_safe_redirect( admin_url( 'admin.php?page=dcm-orders&updated=1' ) ); exit;
    }
    public static function for_user( $user_id ) {
        global $wpdb;
        $table = DCM_Database::table('orders');
        return $wpdb->get_results( $wpdb->prepare( "SELECT * FROM $table WHERE user_id = %d ORDER BY id DESC", $user_id ) );
    }
}
