<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Customer-facing shortcodes for Digital Credits Manager.
 */
class DCM_Shortcodes {

    public static function init() {
        add_shortcode( 'dcm_dashboard', array( __CLASS__, 'dashboard' ) );
        add_shortcode( 'dcm_balance', array( __CLASS__, 'balance' ) );
        add_shortcode( 'dcm_services', array( __CLASS__, 'services' ) );
        add_shortcode( 'dcm_cart', array( __CLASS__, 'cart' ) );
        add_shortcode( 'dcm_checkout', array( __CLASS__, 'checkout' ) );
        add_shortcode( 'dcm_transactions', array( __CLASS__, 'transactions' ) );
        add_shortcode( 'dcm_tracking', array( __CLASS__, 'tracking' ) );
    }

    private static function login_prompt() {
        return '<p class="dcm-notice">Please <a href="' . esc_url( wp_login_url( get_permalink() ) ) . '">log in</a> to access your credits and orders.</p>';
    }

    public static function balance() {
        if ( ! is_user_logged_in() ) { return self::login_prompt(); }
        $balance = DCM_Credits::balance( get_current_user_id() );
        return '<div class="dcm-card dcm-balance-card"><span>Available credits</span><strong>' . esc_html( number_format_i18n( $balance ) ) . '</strong></div>';
    }

    public static function services() {
        $services = DCM_Services::all();
        if ( empty( $services ) ) { return '<p class="dcm-notice">No services are currently available.</p>'; }

        $html = '<div class="dcm-grid">';
        foreach ( $services as $service ) {
            $html .= '<article class="dcm-card"><h3>' . esc_html( $service->name ) . '</h3><p>' . esc_html( $service->description ) . '</p><p><strong>' . esc_html( number_format_i18n( $service->price ) ) . ' credits</strong></p>';
            if ( is_user_logged_in() ) {
                $html .= '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="dcm_add_to_cart"><input type="hidden" name="service_id" value="' . absint( $service->id ) . '">' . wp_nonce_field( 'dcm_cart_action', '_wpnonce', true, false ) . '<button type="submit" class="dcm-button">Add to cart</button></form>';
            } else {
                $html .= '<a class="dcm-button" href="' . esc_url( wp_login_url( get_permalink() ) ) . '">Log in to order</a>';
            }
            $html .= '</article>';
        }
        return $html . '</div>';
    }

    public static function cart() {
        if ( ! is_user_logged_in() ) { return self::login_prompt(); }

        $cart = DCM_Cart::items();
        $html = '<div class="dcm-card dcm-cart-card"><h2>Your cart</h2>';
        if ( empty( $cart ) ) { return $html . '<p class="dcm-notice">Your cart is currently empty.</p></div>'; }

        $total = 0;
        $html .= '<div class="dcm-table-wrap"><table class="dcm-table"><thead><tr><th>Service</th><th>Credits each</th><th>Quantity</th><th>Subtotal</th><th>Action</th></tr></thead><tbody>';

        foreach ( $cart as $id => $qty ) {
            $service = DCM_Services::get( $id );
            if ( ! $service || ! $service->active ) { continue; }

            $quantity = absint( $qty );
            $subtotal = (int) $service->price * $quantity;
            $total += $subtotal;

            $html .= '<tr><td>' . esc_html( $service->name ) . '</td><td>' . esc_html( number_format_i18n( $service->price ) ) . '</td><td><input type="number" min="0" max="99" name="quantity[' . absint( $id ) . ']" value="' . esc_attr( $quantity ) . '" form="dcm-update-cart"></td><td>' . esc_html( number_format_i18n( $subtotal ) ) . '</td><td><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="dcm_remove_from_cart"><input type="hidden" name="service_id" value="' . absint( $id ) . '">' . wp_nonce_field( 'dcm_cart_action', '_wpnonce', true, false ) . '<button type="submit" class="dcm-link">Remove</button></form></td></tr>';
        }

        $html .= '</tbody></table></div>';
        $html .= '<form id="dcm-update-cart" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="dcm_update_cart">' . wp_nonce_field( 'dcm_cart_action', '_wpnonce', true, false ) . '<p class="dcm-total">Total: <strong>' . esc_html( number_format_i18n( $total ) ) . ' credits</strong></p><button type="submit" class="dcm-button">Update cart</button></form>';
        $checkout_page = get_page_by_path( 'checkout' );
        $checkout_url = $checkout_page ? get_permalink( $checkout_page ) : home_url( '/checkout/' );
        $html .= '<p class="dcm-cart-checkout"><a class="dcm-button" href="' . esc_url( $checkout_url ) . '">Proceed to checkout</a></p></div>';

        return $html;
    }

    public static function checkout() {
        if ( ! is_user_logged_in() ) { return self::login_prompt(); }

        $cart = DCM_Cart::items();
        if ( empty( $cart ) ) { return '<div class="dcm-card"><h2>Checkout</h2><p class="dcm-notice">Your cart is empty.</p></div>'; }

        $total = 0;
        foreach ( $cart as $id => $qty ) {
            $service = DCM_Services::get( $id );
            if ( ! $service || ! $service->active ) { continue; }
            $total += (int) $service->price * absint( $qty );
        }

        $balance = DCM_Credits::balance( get_current_user_id() );
        $remaining = $balance - $total;

        $html = '<div class="dcm-card dcm-checkout-card"><h2>Checkout</h2><div class="dcm-checkout-summary"><p>Order total: <strong>' . esc_html( number_format_i18n( $total ) ) . ' credits</strong></p><p>Available balance: <strong>' . esc_html( number_format_i18n( $balance ) ) . ' credits</strong></p><p>Remaining balance after checkout: <strong>' . esc_html( number_format_i18n( max( 0, $remaining ) ) ) . ' credits</strong></p></div>';

        if ( $balance < $total ) {
            return $html . '<p class="dcm-notice">Insufficient credit balance. Please purchase additional credits or contact the administrator. Online credit purchasing is not available in this release.</p></div>';
        }

        $html .= '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="dcm_checkout">' . wp_nonce_field( 'dcm_checkout', '_wpnonce', true, false ) . '<label for="dcm-customer-note">Order note (optional)</label><textarea id="dcm-customer-note" name="customer_note" placeholder="Add any special instructions for your order..."></textarea><button type="submit" class="dcm-button">Place order and use credits</button></form></div>';

        return $html;
    }

    public static function transactions() {
        if ( ! is_user_logged_in() ) { return self::login_prompt(); }

        $transactions = DCM_Credits::history( get_current_user_id() );
        $html = '<div class="dcm-card dcm-transaction-card"><h2>Transaction history</h2><div class="dcm-table-wrap"><table class="dcm-table"><thead><tr><th>Date</th><th>Type</th><th>Amount</th><th>Balance</th><th>Description</th></tr></thead><tbody>';

        if ( empty( $transactions ) ) {
            $html .= '<tr><td colspan="5">No transactions found.</td></tr>';
        } else {
            foreach ( $transactions as $row ) {
                $date = mysql2date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $row->created_at );
                $amount_class = ( (int) $row->amount >= 0 ) ? 'dcm-credit-positive' : 'dcm-credit-negative';
                $html .= '<tr><td>' . esc_html( $date ) . '</td><td><span class="dcm-transaction-type">' . esc_html( ucfirst( $row->type ) ) . '</span></td><td><strong class="' . esc_attr( $amount_class ) . '">' . esc_html( number_format_i18n( $row->amount ) ) . '</strong></td><td>' . esc_html( number_format_i18n( $row->balance_after ) ) . '</td><td>' . esc_html( $row->description ) . '</td></tr>';
            }
        }

        return $html . '</tbody></table></div></div>';
    }

    public static function tracking() {
        if ( ! is_user_logged_in() ) { return self::login_prompt(); }

        $orders = DCM_Orders::for_user( get_current_user_id() );
        $html = '<div class="dcm-card dcm-tracking-card"><h2>My orders and tracking</h2>';

        if ( empty( $orders ) ) {
            return $html . '<p class="dcm-notice">You have not placed any orders yet.</p></div>';
        }

        foreach ( $orders as $order ) {
            $status = ucwords( str_replace( '_', ' ', $order->status ) );
            $html .= '<section class="dcm-order"><h3>' . esc_html( $order->order_number ) . '</h3><p>Status: <strong>' . esc_html( $status ) . '</strong> · ' . esc_html( $order->created_at ) . '</p><ul>';

            foreach ( DCM_Tracking::for_order( $order->id ) as $event ) {
                $event_status = ucwords( str_replace( '_', ' ', $event->status ) );
                $link = $event->tracking_url ? '<a href="' . esc_url( $event->tracking_url ) . '" target="_blank" rel="noopener noreferrer">View link</a>' : '';
                $html .= '<li><strong>' . esc_html( $event_status ) . '</strong> — ' . esc_html( $event->message ) . ' ' . $link . '</li>';
            }

            $html .= '</ul></section>';
        }

        return $html . '</div>';
    }

    public static function dashboard() {
        if ( ! is_user_logged_in() ) { return self::login_prompt(); }

        $user = wp_get_current_user();

        return '<div class="dcm-dashboard"><h2>My account</h2><p>Welcome, ' . esc_html( $user->display_name ) . '</p>' . self::balance() . '<nav class="dcm-actions"><a href="#dcm-services">Services</a><a href="#dcm-cart">Cart</a><a href="#dcm-orders">Orders</a><a href="#dcm-transactions">Transactions</a></nav><section id="dcm-services"><h3>Available services</h3>' . self::services() . '</section><section id="dcm-cart"><h3>Shopping cart</h3>' . self::cart() . '</section><section id="dcm-orders">' . self::tracking() . '</section><section id="dcm-transactions">' . self::transactions() . '</section></div>';
    }
}
