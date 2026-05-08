<?php

if (!defined('ABSPATH')) {
    exit;
}

class ClientSign_Settings
{
    const OPTION_KEY = 'clientsign_settings';

    public static function init()
    {
        register_setting('clientsign_settings_group', self::OPTION_KEY, array(__CLASS__, 'sanitize'));
    }

    public static function get_default_settings()
    {
        return array(
            'agency_name' => get_bloginfo('name'),
            'agency_email' => get_option('admin_email'),
            'client_subject' => 'Please review and approve: {page_title}',
            'client_body' => "Hi {client_name},\n\nPlease review: {page_title}\n\nMagic link: {magic_link}\nThis link expires on {expiry_date}.\n\nThank you.",
            'notify_subject' => 'Client {client_name} has responded to {page_title}',
            'notify_body' => "Client: {client_name} ({client_email})\nPage: {page_title}\nStatus: {status}\nComment: {comment}\n\nManage approvals: {admin_link}",
            'button_color' => '#2563EB',
        );
    }

    public static function get_settings()
    {
        return wp_parse_args(get_option(self::OPTION_KEY, array()), self::get_default_settings());
    }

    public static function sanitize($input)
    {
        return array(
            'agency_name' => sanitize_text_field($input['agency_name'] ?? ''),
            'agency_email' => sanitize_email($input['agency_email'] ?? ''),
            'client_subject' => sanitize_text_field($input['client_subject'] ?? ''),
            'client_body' => sanitize_textarea_field($input['client_body'] ?? ''),
            'notify_subject' => sanitize_text_field($input['notify_subject'] ?? ''),
            'notify_body' => sanitize_textarea_field($input['notify_body'] ?? ''),
            'button_color' => sanitize_hex_color($input['button_color'] ?? '#2563EB'),
        );
    }

    public static function replace_placeholders($text, $data)
    {
        foreach ($data as $key => $value) {
            $text = str_replace('{' . $key . '}', (string) $value, $text);
        }
        return $text;
    }
}
