<?php

if (!defined('ABSPATH')) {
    exit;
}

class ClientSign_Admin
{
    public function __construct()
    {
        add_action('admin_menu', array($this, 'add_menu'));
        add_action('add_meta_boxes', array($this, 'add_meta_box'));
        add_action('admin_post_csign_send_approval', array($this, 'handle_send_approval'));
        add_action('admin_post_csign_delete_approval', array($this, 'handle_delete_approval'));
        add_action('admin_post_csign_resend_approval', array($this, 'handle_resend_approval'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_assets'));
    }

    public function enqueue_assets($hook)
    {
        if (strpos($hook, 'clientsign') !== false || $hook === 'post.php' || $hook === 'post-new.php') {
            wp_enqueue_style('wp-color-picker');
            wp_enqueue_style('csign-admin', CSIGN_PLUGIN_URL . 'admin/css/admin.css', array(), CSIGN_VERSION);
            wp_enqueue_script('csign-admin', CSIGN_PLUGIN_URL . 'admin/js/admin.js', array('jquery', 'wp-color-picker'), CSIGN_VERSION, true);
        }
    }

    public function add_menu()
    {
        add_menu_page(__('ClientSign', 'clientsign'), __('ClientSign', 'clientsign'), 'edit_posts', 'clientsign-approvals', array($this, 'render_approvals_page'), 'dashicons-yes-alt', 26);
        add_submenu_page('clientsign-approvals', __('Approvals', 'clientsign'), __('Approvals', 'clientsign'), 'edit_posts', 'clientsign-approvals', array($this, 'render_approvals_page'));
        add_submenu_page('clientsign-approvals', __('Settings', 'clientsign'), __('Settings', 'clientsign'), 'manage_options', 'clientsign-settings', array($this, 'render_settings_page'));
    }

    public function add_meta_box()
    {
        foreach (array('post', 'page') as $type) {
            add_meta_box('csign_meta_box', __('Send for Client Approval', 'clientsign'), array($this, 'render_meta_box'), $type, 'side', 'default');
        }
    }

    public function render_meta_box($post)
    {
        $approvals = ClientSign_DB::get_by_post($post->ID);
        ?>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
            <?php wp_nonce_field('csign_send_approval_nonce'); ?>
            <input type="hidden" name="action" value="csign_send_approval" />
            <input type="hidden" name="post_id" value="<?php echo esc_attr($post->ID); ?>" />
            <p><label><?php esc_html_e('Client Name', 'clientsign'); ?></label><input type="text" name="client_name" class="widefat" required></p>
            <p><label><?php esc_html_e('Client Email', 'clientsign'); ?></label><input type="email" name="client_email" class="widefat" required></p>
            <p><label><?php esc_html_e('Expiry', 'clientsign'); ?></label>
                <select name="expiry_days" class="widefat">
                    <option value="3"><?php esc_html_e('3 days', 'clientsign'); ?></option>
                    <option value="7" selected><?php esc_html_e('7 days', 'clientsign'); ?></option>
                    <option value="14"><?php esc_html_e('14 days', 'clientsign'); ?></option>
                    <option value="30"><?php esc_html_e('30 days', 'clientsign'); ?></option>
                </select>
            </p>
            <p><button type="submit" class="button button-primary"><?php esc_html_e('Generate & Send Magic Link', 'clientsign'); ?></button></p>
        </form>
        <hr>
        <strong><?php esc_html_e('Existing requests', 'clientsign'); ?></strong>
        <?php if ($approvals) : foreach ($approvals as $appr) : ?>
            <p><?php echo esc_html($appr->client_name . ' - ' . $appr->status . ' (' . $appr->created_at . ')'); ?></p>
        <?php endforeach; else : ?>
            <p><?php esc_html_e('No requests yet.', 'clientsign'); ?></p>
        <?php endif; ?>
        <?php
    }

    public function handle_send_approval()
    {
        if (!current_user_can('edit_posts') || !check_admin_referer('csign_send_approval_nonce')) {
            wp_die(esc_html__('Unauthorized request.', 'clientsign'));
        }
        $post_id = absint($_POST['post_id'] ?? 0);
        $client_name = sanitize_text_field(wp_unslash($_POST['client_name'] ?? ''));
        $client_email = sanitize_email(wp_unslash($_POST['client_email'] ?? ''));
        $days = absint($_POST['expiry_days'] ?? 7);

        $token = ClientSign_Token::generate_token();
        $expiry = gmdate('Y-m-d H:i:s', strtotime('+' . $days . ' days'));
        $id = ClientSign_DB::create_approval(compact('post_id', 'client_name', 'client_email', 'token') + array('token_expiry' => $expiry));

        if ($id) {
            ClientSign_Mailer::send_client_email($id);
            $link = ClientSign_Token::build_magic_link($token);
            set_transient('csign_notice_' . get_current_user_id(), $link, 60);
        }

        wp_safe_redirect(get_edit_post_link($post_id, 'url'));
        exit;
    }

    public function render_approvals_page()
    {
        if (!empty($_GET['copy_link'])) {
            echo '<div class="notice notice-success"><p>' . esc_html__('Magic link copied. If browser blocks copy, use the raw URL in actions table.', 'clientsign') . '</p></div>';
        }
        $status = sanitize_text_field($_GET['status'] ?? '');
        $approvals = ClientSign_DB::get_all($status);
        ?>
        <div class="wrap"><h1><?php esc_html_e('ClientSign Approvals', 'clientsign'); ?></h1>
        <?php $link = get_transient('csign_notice_' . get_current_user_id()); if ($link) : delete_transient('csign_notice_' . get_current_user_id()); ?>
            <div class="notice notice-success"><p><?php esc_html_e('Magic link generated:', 'clientsign'); ?> <code><?php echo esc_html($link); ?></code></p></div>
        <?php endif; ?>
        <p>
            <a href="<?php echo esc_url(admin_url('admin.php?page=clientsign-approvals')); ?>">All</a> |
            <a href="<?php echo esc_url(admin_url('admin.php?page=clientsign-approvals&status=pending')); ?>">Pending</a> |
            <a href="<?php echo esc_url(admin_url('admin.php?page=clientsign-approvals&status=approved')); ?>">Approved</a> |
            <a href="<?php echo esc_url(admin_url('admin.php?page=clientsign-approvals&status=changes_requested')); ?>">Changes Requested</a>
        </p>
        <table class="widefat"><thead><tr><th>Title</th><th>Client Name</th><th>Client Email</th><th>Status</th><th>Date Created</th><th>Actions</th></tr></thead><tbody>
        <?php foreach ($approvals as $row) : $magic = ClientSign_Token::build_magic_link($row->token); ?>
            <tr>
                <td><?php echo esc_html(get_the_title($row->post_id)); ?></td>
                <td><?php echo esc_html($row->client_name); ?></td>
                <td><?php echo esc_html($row->client_email); ?></td>
                <td><span class="csign-status csign-status-<?php echo esc_attr($row->status); ?>"><?php echo esc_html($row->status); ?></span></td>
                <td><?php echo esc_html($row->created_at); ?></td>
                <td>
                    <button class="button csign-copy-link" data-link="<?php echo esc_attr($magic); ?>"><?php esc_html_e('Copy Magic Link', 'clientsign'); ?></button>
                    <a class="button" href="<?php echo esc_url(wp_nonce_url(admin_url('admin-post.php?action=csign_resend_approval&id=' . (int) $row->id), 'csign_resend_' . (int) $row->id)); ?>"><?php esc_html_e('Resend Email', 'clientsign'); ?></a>
                    <a class="button button-link-delete" href="<?php echo esc_url(wp_nonce_url(admin_url('admin-post.php?action=csign_delete_approval&id=' . (int) $row->id), 'csign_delete_' . (int) $row->id)); ?>"><?php esc_html_e('Delete', 'clientsign'); ?></a>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody></table></div>
        <?php
    }

    public function handle_delete_approval()
    {
        $id = absint($_GET['id'] ?? 0);
        if (!current_user_can('edit_posts') || !wp_verify_nonce($_GET['_wpnonce'] ?? '', 'csign_delete_' . $id)) {
            wp_die(esc_html__('Unauthorized request.', 'clientsign'));
        }
        ClientSign_DB::delete($id);
        wp_safe_redirect(admin_url('admin.php?page=clientsign-approvals'));
        exit;
    }

    public function handle_resend_approval()
    {
        $id = absint($_GET['id'] ?? 0);
        if (!current_user_can('edit_posts') || !wp_verify_nonce($_GET['_wpnonce'] ?? '', 'csign_resend_' . $id)) {
            wp_die(esc_html__('Unauthorized request.', 'clientsign'));
        }
        ClientSign_Mailer::send_client_email($id);
        wp_safe_redirect(admin_url('admin.php?page=clientsign-approvals'));
        exit;
    }

    public function render_settings_page()
    {
        $settings = ClientSign_Settings::get_settings();
        ?>
        <div class="wrap"><h1><?php esc_html_e('ClientSign Settings', 'clientsign'); ?></h1>
            <form method="post" action="options.php">
                <?php settings_fields('clientsign_settings_group'); ?>
                <table class="form-table">
                    <tr><th><?php esc_html_e('Agency Name', 'clientsign'); ?></th><td><input class="regular-text" type="text" name="clientsign_settings[agency_name]" value="<?php echo esc_attr($settings['agency_name']); ?>"></td></tr>
                    <tr><th><?php esc_html_e('Agency Email', 'clientsign'); ?></th><td><input class="regular-text" type="email" name="clientsign_settings[agency_email]" value="<?php echo esc_attr($settings['agency_email']); ?>"></td></tr>
                    <tr><th><?php esc_html_e('Email Subject for client', 'clientsign'); ?></th><td><input class="regular-text" type="text" name="clientsign_settings[client_subject]" value="<?php echo esc_attr($settings['client_subject']); ?>"></td></tr>
                    <tr><th><?php esc_html_e('Email Body for client', 'clientsign'); ?></th><td><textarea class="large-text" rows="6" name="clientsign_settings[client_body]"><?php echo esc_textarea($settings['client_body']); ?></textarea></td></tr>
                    <tr><th><?php esc_html_e('Notification email subject', 'clientsign'); ?></th><td><input class="regular-text" type="text" name="clientsign_settings[notify_subject]" value="<?php echo esc_attr($settings['notify_subject']); ?>"></td></tr>
                    <tr><th><?php esc_html_e('Notification email body', 'clientsign'); ?></th><td><textarea class="large-text" rows="6" name="clientsign_settings[notify_body]"><?php echo esc_textarea($settings['notify_body']); ?></textarea></td></tr>
                    <tr><th><?php esc_html_e('Overlay button color', 'clientsign'); ?></th><td><input class="csign-color-field" type="text" name="clientsign_settings[button_color]" value="<?php echo esc_attr($settings['button_color']); ?>"></td></tr>
                </table>
                <?php submit_button(__('Save Settings', 'clientsign')); ?>
            </form>
        </div>
        <?php
    }
}
