<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

class DCM_Credits {
    public static function balance( $user_id ) {
        global $wpdb;
        $table = DCM_Database::table( 'transactions' );
        return (int) $wpdb->get_var( $wpdb->prepare(
            "SELECT COALESCE(balance_after, 0) FROM $table WHERE user_id = %d ORDER BY id DESC LIMIT 1", $user_id
        ) );
    }

    public static function adjust( $user_id, $amount, $description, $reference = '' ) {
        global $wpdb;
        $user_id = absint( $user_id );
        $amount  = (int) $amount;
        if ( ! get_user_by( 'id', $user_id ) || 0 === $amount ) { return new WP_Error( 'dcm_invalid_adjustment', 'Invalid user or adjustment.' ); }

        $wpdb->query( 'START TRANSACTION' );
        $table = DCM_Database::table( 'transactions' );
        $last = $wpdb->get_var( $wpdb->prepare(
            "SELECT balance_after FROM $table WHERE user_id = %d ORDER BY id DESC LIMIT 1 FOR UPDATE", $user_id
        ) );
        $balance = (int) $last;
        $new_balance = $balance + $amount;
        if ( $new_balance < 0 ) {
            $wpdb->query( 'ROLLBACK' );
            return new WP_Error( 'dcm_insufficient_credits', 'Insufficient credit balance.' );
        }
        $ok = $wpdb->insert( $table, array(
            'user_id' => $user_id,
            'type' => $amount > 0 ? 'credit' : 'debit',
            'amount' => $amount,
            'balance_after' => $new_balance,
            'reference' => sanitize_text_field( $reference ),
            'description' => sanitize_textarea_field( $description ),
            'created_at' => current_time( 'mysql', true ),
        ), array( '%d', '%s', '%d', '%d', '%s', '%s', '%s' ) );
        if ( false === $ok ) {
            $wpdb->query( 'ROLLBACK' );
            return new WP_Error( 'dcm_db_error', 'Could not record the credit transaction.' );
        }
        $wpdb->query( 'COMMIT' );
        return $new_balance;
    }

    public static function history( $user_id, $limit = 50 ) {
        global $wpdb;
        $table = DCM_Database::table( 'transactions' );
        return $wpdb->get_results( $wpdb->prepare(
            "SELECT * FROM $table WHERE user_id = %d ORDER BY id DESC LIMIT %d", $user_id, absint( $limit )
        ) );
    }
}
