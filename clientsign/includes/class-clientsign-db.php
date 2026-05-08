<?php

if (!defined('ABSPATH')) {
    exit;
}

class ClientSign_DB
{
    public static function table_name()
    {
        global $wpdb;
        return $wpdb->prefix . 'clientsign_approvals';
    }

    public static function create_approval($data)
    {
        global $wpdb;

        $now = current_time('mysql');
        $inserted = $wpdb->insert(
            self::table_name(),
            array(
                'post_id' => (int) $data['post_id'],
                'client_email' => sanitize_email($data['client_email']),
                'client_name' => sanitize_text_field($data['client_name']),
                'token' => sanitize_text_field($data['token']),
                'token_expiry' => gmdate('Y-m-d H:i:s', strtotime($data['token_expiry'])),
                'status' => 'pending',
                'client_comment' => null,
                'agency_notified' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ),
            array('%d', '%s', '%s', '%s', '%s', '%s', '%s', '%d', '%s', '%s')
        );

        return $inserted ? (int) $wpdb->insert_id : false;
    }

    public static function get_by_token($token)
    {
        global $wpdb;
        return $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . self::table_name() . ' WHERE token = %s', $token));
    }

    public static function get_by_post($post_id)
    {
        global $wpdb;
        return $wpdb->get_results($wpdb->prepare('SELECT * FROM ' . self::table_name() . ' WHERE post_id = %d ORDER BY created_at DESC', $post_id));
    }

    public static function get_all($status = '')
    {
        global $wpdb;

        $table = self::table_name();
        if ($status && in_array($status, array('pending', 'approved', 'changes_requested'), true)) {
            return $wpdb->get_results($wpdb->prepare("SELECT * FROM {$table} WHERE status = %s ORDER BY created_at DESC", $status));
        }
        return $wpdb->get_results("SELECT * FROM {$table} ORDER BY created_at DESC");
    }

    public static function update_status($id, $status, $comment = '')
    {
        global $wpdb;
        return $wpdb->update(
            self::table_name(),
            array(
                'status' => $status,
                'client_comment' => $comment,
                'updated_at' => current_time('mysql'),
            ),
            array('id' => (int) $id),
            array('%s', '%s', '%s'),
            array('%d')
        );
    }

    public static function mark_agency_notified($id)
    {
        global $wpdb;
        return $wpdb->update(
            self::table_name(),
            array(
                'agency_notified' => 1,
                'updated_at' => current_time('mysql'),
            ),
            array('id' => (int) $id),
            array('%d', '%s'),
            array('%d')
        );
    }

    public static function delete($id)
    {
        global $wpdb;
        return $wpdb->delete(self::table_name(), array('id' => (int) $id), array('%d'));
    }

    public static function get($id)
    {
        global $wpdb;
        return $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . self::table_name() . ' WHERE id = %d', $id));
    }
}
