<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

class DCM_Database {
    public static function table( $name ) {
        global $wpdb;
        return $wpdb->prefix . 'dcm_' . $name;
    }

    public static function install() {
        global $wpdb;
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        $charset = $wpdb->get_charset_collate();
        $sql = array();
        $sql[] = "CREATE TABLE " . self::table('transactions') . " (
            id bigint unsigned NOT NULL AUTO_INCREMENT,
            user_id bigint unsigned NOT NULL,
            type varchar(24) NOT NULL,
            amount bigint NOT NULL,
            balance_after bigint NOT NULL,
            reference varchar(100) NOT NULL DEFAULT '',
            description text NULL,
            created_at datetime NOT NULL,
            PRIMARY KEY  (id),
            KEY user_id (user_id),
            KEY reference (reference)
        ) $charset;";
        $sql[] = "CREATE TABLE " . self::table('services') . " (
            id bigint unsigned NOT NULL AUTO_INCREMENT,
            name varchar(190) NOT NULL,
            slug varchar(190) NOT NULL,
            category varchar(100) NOT NULL DEFAULT '',
            description text NULL,
            price bigint unsigned NOT NULL DEFAULT 0,
            active tinyint(1) NOT NULL DEFAULT 1,
            created_at datetime NOT NULL,
            updated_at datetime NOT NULL,
            PRIMARY KEY  (id),
            UNIQUE KEY slug (slug)
        ) $charset;";
        $sql[] = "CREATE TABLE " . self::table('packages') . " (
            id bigint unsigned NOT NULL AUTO_INCREMENT,
            name varchar(190) NOT NULL,
            credits bigint unsigned NOT NULL,
            price decimal(12,2) NOT NULL,
            currency varchar(8) NOT NULL DEFAULT 'INR',
            description text NULL,
            active tinyint(1) NOT NULL DEFAULT 1,
            PRIMARY KEY  (id)
        ) $charset;";
        $sql[] = "CREATE TABLE " . self::table('orders') . " (
            id bigint unsigned NOT NULL AUTO_INCREMENT,
            order_number varchar(40) NOT NULL,
            user_id bigint unsigned NOT NULL,
            status varchar(30) NOT NULL DEFAULT 'received',
            credits_total bigint unsigned NOT NULL,
            customer_note text NULL,
            created_at datetime NOT NULL,
            updated_at datetime NOT NULL,
            PRIMARY KEY  (id),
            UNIQUE KEY order_number (order_number),
            KEY user_id (user_id)
        ) $charset;";
        $sql[] = "CREATE TABLE " . self::table('order_items') . " (
            id bigint unsigned NOT NULL AUTO_INCREMENT,
            order_id bigint unsigned NOT NULL,
            service_id bigint unsigned NOT NULL,
            service_name varchar(190) NOT NULL,
            unit_price bigint unsigned NOT NULL,
            quantity int unsigned NOT NULL,
            total_credits bigint unsigned NOT NULL,
            PRIMARY KEY  (id),
            KEY order_id (order_id)
        ) $charset;";
        $sql[] = "CREATE TABLE " . self::table('tracking') . " (
            id bigint unsigned NOT NULL AUTO_INCREMENT,
            order_id bigint unsigned NOT NULL,
            status varchar(30) NOT NULL,
            message text NULL,
            tracking_url text NULL,
            created_by bigint unsigned NOT NULL,
            created_at datetime NOT NULL,
            PRIMARY KEY  (id),
            KEY order_id (order_id)
        ) $charset;";
        foreach ( $sql as $statement ) { dbDelta( $statement ); }
        add_option( 'dcm_settings', array( 'currency' => 'INR', 'theme' => 'professional' ) );
    }
}
