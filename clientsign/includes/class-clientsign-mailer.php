<?php

if (!defined('ABSPATH')) {
    exit;
}

class ClientSign_Mailer
{
    public static function send_client_email($approval_id)
    {
        $approval = ClientSign_DB::get($approval_id);
        if (!$approval) {
            return false;
        }

        $settings = ClientSign_Settings::get_settings();
        $post = get_post($approval->post_id);
        if (!$post) {
            return false;
        }

        $magic_link = ClientSign_Token::build_magic_link($approval->token);
        $data = array(
            'client_name' => $approval->client_name,
            'page_title' => get_the_title($post),
            'magic_link' => $magic_link,
            'expiry_date' => mysql2date(get_option('date_format') . ' ' . get_option('time_format'), $approval->token_expiry),
        );

        $subject = ClientSign_Settings::replace_placeholders($settings['client_subject'], $data);
        $body_text = ClientSign_Settings::replace_placeholders($settings['client_body'], $data);
        $body_html = nl2br(esc_html($body_text));

        $headers = array('Content-Type: text/html; charset=UTF-8');
        return wp_mail($approval->client_email, $subject, $body_html, $headers);
    }

    public static function send_agency_notification($approval)
    {
        $settings = ClientSign_Settings::get_settings();
        $post = get_post($approval->post_id);
        if (!$post || empty($settings['agency_email'])) {
            return false;
        }

        $data = array(
            'client_name' => $approval->client_name,
            'client_email' => $approval->client_email,
            'page_title' => get_the_title($post),
            'status' => $approval->status,
            'comment' => $approval->client_comment ? $approval->client_comment : '-',
            'admin_link' => admin_url('admin.php?page=clientsign-approvals'),
        );

        $subject = ClientSign_Settings::replace_placeholders($settings['notify_subject'], $data);
        $body_text = ClientSign_Settings::replace_placeholders($settings['notify_body'], $data);
        $body_html = nl2br(esc_html($body_text));

        $headers = array('Content-Type: text/html; charset=UTF-8');
        return wp_mail($settings['agency_email'], $subject, $body_html, $headers);
    }
}
