<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

class DCM_Admin {
    public static function init() {
        add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
        add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
        add_action( 'admin_post_dcm_adjust_credits', array( __CLASS__, 'adjust_credits' ) );
    }
    public static function assets( $hook ) {
        if ( false !== strpos( $hook, 'dcm-' ) ) {
            wp_enqueue_style( 'dcm-admin', DCM_URL . 'admin/css/admin.css', array(), DCM_VERSION );
        }
    }
    private static function header( $title, $description, $active = 'dashboard' ) {
        $tabs = array( 'dashboard' => array('Overview','dcm-dashboard'), 'services' => array('Services','dcm-services'), 'orders' => array('Orders','dcm-orders'), 'credits' => array('Credit adjustment','dcm-credits') );
        echo '<div class="wrap dcm-admin-wrap"><div class="dcm-admin-hero"><div><span class="dcm-eyebrow">DIGITAL CREDITS MANAGER</span><h1>' . esc_html($title) . '</h1><p>' . esc_html($description) . '</p></div><span class="dcm-version">Version ' . esc_html(DCM_VERSION) . '</span></div><nav class="dcm-admin-tabs">';
        foreach ( $tabs as $key => $tab ) { echo '<a class="' . ( $active === $key ? 'is-active' : '' ) . '" href="' . esc_url(admin_url('admin.php?page=' . $tab[1])) . '">' . esc_html($tab[0]) . '</a>'; }
        echo '</nav>';
    }
    public static function menu() {
        add_menu_page( 'Digital Credits', 'Digital Credits', 'manage_options', 'dcm-dashboard', array( __CLASS__, 'dashboard' ), 'dashicons-tickets-alt', 56 );
        add_submenu_page( 'dcm-dashboard', 'Services', 'Services', 'manage_options', 'dcm-services', array( __CLASS__, 'services' ) );
        add_submenu_page( 'dcm-dashboard', 'Orders', 'Orders', 'manage_options', 'dcm-orders', array( __CLASS__, 'orders' ) );
        add_submenu_page( 'dcm-dashboard', 'Credit adjustment', 'Credit adjustment', 'manage_options', 'dcm-credits', array( __CLASS__, 'credits' ) );
    }
    public static function dashboard() {
        global $wpdb;
        $users = (int) $wpdb->get_var( "SELECT COUNT(DISTINCT user_id) FROM " . DCM_Database::table('transactions') );
        $orders = (int) $wpdb->get_var( "SELECT COUNT(*) FROM " . DCM_Database::table('orders') );
        $services = count( DCM_Services::all(false) );
        $active = count( DCM_Services::all(true) );
        self::header( 'Overview', 'A clear view of your credit activity, services and customer orders.', 'dashboard' );
        echo '<div class="dcm-admin-stats">';
        self::stat( 'Customer accounts', $users, 'dashicons-groups', 'Customers with credit activity' );
        self::stat( 'Total orders', $orders, 'dashicons-clipboard', 'Orders placed through checkout' );
        self::stat( 'Active services', $active, 'dashicons-screenoptions', $services . ' services configured' );
        self::stat( 'Credit ledger', 'Live', 'dashicons-chart-line', 'Transaction records are the balance source' );
        echo '</div><div class="dcm-admin-columns"><section class="dcm-panel"><div class="dcm-panel-heading"><div><h2>Get started</h2><p>Set up the essentials before inviting customers.</p></div></div><div class="dcm-quick-grid">';
        self::quick_link( 'Add a service', 'dashicons-plus-alt2', 'Create a service and set its credit price.', 'dcm-services' );
        self::quick_link( 'Allocate test credits', 'dashicons-tickets-alt', 'Add a starting balance to a test customer.', 'dcm-credits' );
        self::quick_link( 'Review orders', 'dashicons-visibility', 'Track orders and post customer updates.', 'dcm-orders' );
        echo '</div></section><aside class="dcm-panel dcm-notice-panel"><span class="dashicons dashicons-info-outline"></span><h2>Testing mode</h2><p>This release supports manual credit allocation and credit-based service checkout. Online payment gateways and automated credit purchases are not included yet.</p><a href="' . esc_url(admin_url('admin.php?page=dcm-credits')) . '">Allocate test credits <span aria-hidden="true">→</span></a></aside></div>';
        echo '<div class="dcm-panel dcm-shortcode-panel"><h2>Customer pages</h2><p>Create WordPress pages and insert these shortcodes to publish the customer-facing experience.</p><div class="dcm-shortcode-list"><code>[dcm_dashboard]</code><code>[dcm_services]</code><code>[dcm_cart]</code><code>[dcm_checkout]</code><code>[dcm_transactions]</code><code>[dcm_tracking]</code></div></div></div>';
    }
    private static function stat( $label, $value, $icon, $note ) {
        echo '<div class="dcm-stat-card"><span class="dcm-stat-icon dashicons ' . esc_attr($icon) . '"></span><span class="dcm-stat-label">' . esc_html($label) . '</span><strong>' . esc_html($value) . '</strong><small>' . esc_html($note) . '</small></div>';
    }
    private static function quick_link( $title, $icon, $description, $page ) {
        echo '<a class="dcm-quick-link" href="' . esc_url(admin_url('admin.php?page=' . $page)) . '"><span class="dashicons ' . esc_attr($icon) . '"></span><span><strong>' . esc_html($title) . '</strong><small>' . esc_html($description) . '</small></span><b aria-hidden="true">→</b></a>';
    }
    public static function services() {
        if ( ! current_user_can('manage_options') ) { return; }
        $services = DCM_Services::all(false);
        self::header( 'Service catalogue', 'Create and manage the services customers can redeem with credits.', 'services' );
        echo '<div class="dcm-admin-columns dcm-services-layout"><section class="dcm-panel"><div class="dcm-panel-heading"><div><h2>Add a service</h2><p>Set a clear name, category and credit price.</p></div></div>';
        echo '<form class="dcm-admin-form" method="post" action="' . esc_url(admin_url('admin-post.php')) . '"><input type="hidden" name="action" value="dcm_save_service">' . wp_nonce_field('dcm_save_service','_wpnonce',true,false);
        echo '<label>Service name<input required name="name" placeholder="e.g. Premium Press Release"></label><div class="dcm-form-row"><label>URL slug<input name="slug" placeholder="premium-press-release"></label><label>Category<input name="category" placeholder="Distribution"></label></div><label>Description<textarea name="description" rows="4" placeholder="Describe what this service includes..."></textarea></label><label>Credit price<input type="number" min="0" name="price" value="500" required></label><label class="dcm-checkbox"><input type="checkbox" name="active" checked> Make this service available to customers</label><button class="button button-primary dcm-primary-button">Save service</button></form></section>';
        echo '<section class="dcm-panel"><div class="dcm-panel-heading"><div><h2>Your services</h2><p>' . esc_html(count($services)) . ' configured service(s). Existing orders keep their original price.</p></div><span class="dcm-count-pill">' . esc_html(count($services)) . ' total</span></div>';
        if ( empty($services) ) { echo '<div class="dcm-empty-state"><span class="dashicons dashicons-screenoptions"></span><h3>No services yet</h3><p>Add your first service using the form.</p></div>'; }
        else { echo '<div class="dcm-service-list">'; foreach ( $services as $service ) { echo '<div class="dcm-service-row"><span class="dcm-service-avatar">' . esc_html(strtoupper(substr($service->name,0,1))) . '</span><span class="dcm-service-info"><strong>' . esc_html($service->name) . '</strong><small>' . esc_html($service->category ? $service->category : 'Uncategorised') . ' · ' . ( $service->active ? 'Active' : 'Inactive' ) . '</small></span><strong class="dcm-service-price">' . esc_html(number_format_i18n($service->price)) . '<small> credits</small></strong></div>'; } echo '</div>'; }
        echo '</section></div></div>';
    }
    public static function credits() {
        self::header( 'Credit adjustment', 'Add or deduct credits manually for a customer. Every adjustment is recorded in the ledger.', 'credits' );
        echo '<div class="dcm-admin-columns"><section class="dcm-panel dcm-credit-form-panel"><div class="dcm-panel-heading"><div><h2>Adjust customer balance</h2><p>Use a positive number to add credits or a negative number to deduct them.</p></div></div><form class="dcm-admin-form" method="post" action="' . esc_url(admin_url('admin-post.php')) . '"><input type="hidden" name="action" value="dcm_adjust_credits">' . wp_nonce_field('dcm_adjust_credits','_wpnonce',true,false);
        echo '<label>WordPress user ID<input type="number" name="user_id" min="1" required placeholder="e.g. 5"></label><label>Credit change<input type="number" name="amount" required placeholder="e.g. 2500"></label><label>Reason / description<input type="text" name="description" class="regular-text" required placeholder="Initial testing balance"></label><button class="button button-primary dcm-primary-button">Apply adjustment</button></form></section><aside class="dcm-panel dcm-tip-panel"><span class="dashicons dashicons-shield-alt"></span><h2>Ledger safety</h2><p>Adjustments are appended as new transactions. Do not manually edit database balances. To correct an error, add a compensating transaction with a clear explanation.</p></aside></div></div>';
    }
    public static function orders() {
        global $wpdb;
        $orders = $wpdb->get_results( "SELECT * FROM " . DCM_Database::table('orders') . " ORDER BY id DESC LIMIT 100" );
        self::header( 'Customer orders', 'Review incoming orders and publish progress updates to customer tracking.', 'orders' );
        echo '<div class="dcm-panel"><div class="dcm-panel-heading"><div><h2>Recent orders</h2><p>Showing the latest 100 orders.</p></div></div>';
        if ( empty($orders) ) { echo '<div class="dcm-empty-state"><span class="dashicons dashicons-clipboard"></span><h3>No orders yet</h3><p>Customer orders will appear here after checkout.</p></div>'; }
        else { echo '<div class="dcm-table-wrap"><table class="widefat dcm-admin-table"><thead><tr><th>Order</th><th>Customer</th><th>Credits</th><th>Status</th><th>Update order</th></tr></thead><tbody>'; foreach ( $orders as $order ) { $customer = get_user_by('id',$order->user_id); echo '<tr><td><strong>' . esc_html($order->order_number) . '</strong><small>' . esc_html($order->created_at) . '</small></td><td>' . esc_html($customer ? $customer->display_name : 'User #' . $order->user_id) . '<small>' . esc_html($customer ? $customer->user_email : '') . '</small></td><td>' . esc_html(number_format_i18n($order->credits_total)) . '</td><td><span class="dcm-status-badge dcm-status-' . esc_attr($order->status) . '">' . esc_html(ucwords(str_replace('_',' ',$order->status))) . '</span></td><td><form class="dcm-order-update" method="post" action="' . esc_url(admin_url('admin-post.php')) . '"><input type="hidden" name="action" value="dcm_update_order_status"><input type="hidden" name="order_id" value="' . absint($order->id) . '">' . wp_nonce_field('dcm_update_order_status','_wpnonce',true,false) . '<select name="status"><option value="received">Received</option><option value="processing">Processing</option><option value="under_review">Under review</option><option value="approved">Approved</option><option value="published">Published</option><option value="completed">Completed</option><option value="on_hold">On hold</option><option value="cancelled">Cancelled</option></select><input name="message" placeholder="Customer update"><input name="tracking_url" placeholder="Tracking URL (optional)"><button class="button">Save update</button></form></td></tr>'; } echo '</tbody></table></div>'; }
        echo '</div></div>';
    }
    public static function adjust_credits() {
        DCM_Security::verify_admin_request('dcm_adjust_credits');
        $result = DCM_Credits::adjust( absint($_POST['user_id'] ?? 0), (int)($_POST['amount'] ?? 0), sanitize_text_field(wp_unslash($_POST['description'] ?? '')), 'admin-' . wp_generate_uuid4() );
        if ( is_wp_error($result) ) { wp_die(esc_html($result->get_error_message())); }
        wp_safe_redirect(admin_url('admin.php?page=dcm-credits&updated=1')); exit;
    }
}
