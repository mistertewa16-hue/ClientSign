<?php

if (!defined('ABSPATH')) {
    exit;
}

class ClientSign_Activator
{
    public static function activate()
    {
        global $wpdb;

        $table_name = $wpdb->prefix . 'clientsign_approvals';
        $charset_collate = $wpdb->get_charset_collate();

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';

        $sql = "CREATE TABLE {$table_name} (
            id int(11) NOT NULL AUTO_INCREMENT,
            post_id int(11) NOT NULL,
            client_email varchar(255) NOT NULL,
            client_name varchar(255) NOT NULL,
            token varchar(64) NOT NULL,
            token_expiry datetime NOT NULL,
            status varchar(30) NOT NULL DEFAULT 'pending',
            client_comment text NULL,
            agency_notified tinyint(1) NOT NULL DEFAULT 0,
            created_at datetime NOT NULL,
            updated_at datetime NOT NULL,
            PRIMARY KEY  (id),
            UNIQUE KEY token (token),
            KEY post_id (post_id),
            KEY status (status)
        ) {$charset_collate};";

        dbDelta($sql);

        if (!get_option('clientsign_settings')) {
            add_option('clientsign_settings', ClientSign_Settings::get_default_settings());
        }
    }
}
