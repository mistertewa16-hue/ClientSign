<?php

if (!defined('ABSPATH')) {
    exit;
}

class ClientSign_Public
{
    private $approval = null;

    public function __construct()
    {
        add_action('template_redirect', array($this, 'detect_token'));
        add_action('wp_enqueue_scripts', array($this, 'enqueue_assets'));
        add_action('wp_footer', array($this, 'render_overlay'));
    }

    public function detect_token()
    {
        if (empty($_GET['clientsign_token'])) {
            return;
        }

        $token = sanitize_text_field(wp_unslash($_GET['clientsign_token']));
        $check = ClientSign_Token::validate_token($token);

        if (is_wp_error($check)) {
            wp_die(esc_html($check->get_error_message()), esc_html__('ClientSign', 'clientsign'), array('response' => 200));
        }

        $this->approval = $check;
        $post = get_post($check->post_id);

        if (!$post) {
            wp_die(esc_html__('This link is invalid.', 'clientsign'));
        }

        if (!is_singular() || (int) get_queried_object_id() !== (int) $check->post_id) {
            wp_safe_redirect(get_permalink($check->post_id) . '?clientsign_token=' . rawurlencode($token));
            exit;
        }
    }

    public function enqueue_assets()
    {
        if (!$this->approval) {
            return;
        }

        $settings = ClientSign_Settings::get_settings();
        wp_enqueue_style('csign-overlay', CSIGN_PLUGIN_URL . 'public/css/overlay.css', array(), CSIGN_VERSION);
        wp_add_inline_style('csign-overlay', ':root{--csign-btn-color:' . esc_attr($settings['button_color']) . ';}');
        wp_enqueue_script('csign-overlay', CSIGN_PLUGIN_URL . 'public/js/overlay.js', array(), CSIGN_VERSION, true);
        wp_localize_script('csign-overlay', 'csignData', array(
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('csign_frontend_nonce'),
            'token' => $this->approval->token,
            'thankyou' => __('Thank you, your response has been recorded.', 'clientsign'),
        ));
    }

    public function render_overlay()
    {
        if (!$this->approval) {
            return;
        }
        echo '<div id="csign-bar" class="csign-bar">';
        echo '<div class="csign-left">' . esc_html(sprintf(__('Reviewing: %s', 'clientsign'), get_the_title($this->approval->post_id))) . '</div>';
        echo '<div class="csign-right"><button id="csign-approve" class="csign-btn-approve">✓ ' . esc_html__('Approve', 'clientsign') . '</button> <button id="csign-changes" class="csign-btn-changes">✗ ' . esc_html__('Request Changes', 'clientsign') . '</button></div>';
        echo '<div id="csign-comment-wrap" class="csign-comment-wrap" style="display:none;"><label>' . esc_html__('Please describe what needs to change:', 'clientsign') . '</label><textarea id="csign-comment"></textarea><button id="csign-submit-changes" class="csign-btn-submit">' . esc_html__('Submit', 'clientsign') . '</button></div>';
        echo '<div id="csign-msg" class="csign-msg" style="display:none;"></div>';
        echo '</div>';
    }
}
