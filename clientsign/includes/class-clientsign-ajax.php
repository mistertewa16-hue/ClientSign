<?php

if (!defined('ABSPATH')) {
    exit;
}

class ClientSign_Ajax
{
    public function __construct()
    {
        add_action('wp_ajax_csign_submit_response', array($this, 'submit_response'));
        add_action('wp_ajax_nopriv_csign_submit_response', array($this, 'submit_response'));
    }

    public function submit_response()
    {
        check_ajax_referer('csign_frontend_nonce', 'nonce');

        $token = sanitize_text_field(wp_unslash($_POST['token'] ?? ''));
        $action = sanitize_text_field(wp_unslash($_POST['response_action'] ?? ''));
        $comment = sanitize_textarea_field(wp_unslash($_POST['comment'] ?? ''));

        $validation = ClientSign_Token::validate_token($token);
        if (is_wp_error($validation)) {
            wp_send_json_error(array('message' => $validation->get_error_message()), 400);
        }

        $status = $action === 'approve' ? 'approved' : 'changes_requested';
        if (!in_array($action, array('approve', 'changes'), true)) {
            wp_send_json_error(array('message' => __('Invalid action.', 'clientsign')), 400);
        }

        ClientSign_DB::update_status($validation->id, $status, $comment);
        $updated = ClientSign_DB::get($validation->id);

        if ($updated && !$updated->agency_notified) {
            ClientSign_Mailer::send_agency_notification($updated);
            ClientSign_DB::mark_agency_notified($updated->id);
        }

        wp_send_json_success(array('message' => __('Thank you, your response has been recorded.', 'clientsign')));
    }
}
