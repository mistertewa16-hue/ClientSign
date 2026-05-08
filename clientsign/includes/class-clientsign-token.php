<?php

if (!defined('ABSPATH')) {
    exit;
}

class ClientSign_Token
{
    public static function generate_token()
    {
        return wp_generate_password(32, false);
    }

    public static function build_magic_link($token)
    {
        return add_query_arg('clientsign_token', rawurlencode($token), home_url('/'));
    }

    public static function validate_token($token)
    {
        $token = sanitize_text_field($token);
        $approval = ClientSign_DB::get_by_token($token);

        if (!$approval) {
            return new WP_Error('invalid', __('This link is invalid.', 'clientsign'));
        }

        if (strtotime($approval->token_expiry) < current_time('timestamp', true)) {
            return new WP_Error('expired', __('This review link has expired. Please contact the agency.', 'clientsign'));
        }

        if ($approval->status !== 'pending') {
            return new WP_Error('already_actioned', sprintf(__('You have already submitted your response. Status: %s', 'clientsign'), $approval->status));
        }

        return $approval;
    }
}
