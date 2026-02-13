<?php
/**
 * Admin Settings Template
 *
 * Plugin configuration page for ShulCloud integration, email settings,
 * and general options.
 *
 * @package CSK_Volunteer
 * @since   1.0.0
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Handle form submission
if ( isset( $_POST['csk_settings_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['csk_settings_nonce'] ) ), 'csk_save_settings' ) ) {

    // ShulCloud settings
    if ( isset( $_POST['csk_shulcloud_api_key'] ) ) {
        update_option( 'csk_shulcloud_api_key', sanitize_text_field( wp_unslash( $_POST['csk_shulcloud_api_key'] ) ) );
    }
    if ( isset( $_POST['csk_shulcloud_api_url'] ) ) {
        update_option( 'csk_shulcloud_api_url', esc_url_raw( wp_unslash( $_POST['csk_shulcloud_api_url'] ) ) );
    }

    // Email settings
    if ( isset( $_POST['csk_email_logo_url'] ) ) {
        update_option( 'csk_email_logo_url', esc_url_raw( wp_unslash( $_POST['csk_email_logo_url'] ) ) );
    }
    if ( isset( $_POST['csk_sunshine_committee_email'] ) ) {
        update_option( 'csk_sunshine_committee_email', sanitize_email( wp_unslash( $_POST['csk_sunshine_committee_email'] ) ) );
    }

    // General settings
    if ( isset( $_POST['csk_opportunities_per_page'] ) ) {
        update_option( 'csk_opportunities_per_page', absint( $_POST['csk_opportunities_per_page'] ) );
    }
    update_option( 'csk_show_signup_names', isset( $_POST['csk_show_signup_names'] ) ? '1' : '0' );
    update_option( 'csk_enable_support_requests', isset( $_POST['csk_enable_support_requests'] ) ? '1' : '0' );

    $settings_saved = true;
}

// Load current values
$shulcloud_api_key = get_option( 'csk_shulcloud_api_key', '' );
$shulcloud_api_url = get_option( 'csk_shulcloud_api_url', 'https://api.shulcloud.com/' );
$email_logo_url    = get_option( 'csk_email_logo_url', '' );
$sunshine_email    = get_option( 'csk_sunshine_committee_email', get_option( 'admin_email' ) );
$per_page          = get_option( 'csk_opportunities_per_page', 20 );
$show_names        = get_option( 'csk_show_signup_names', '1' );
$enable_support    = get_option( 'csk_enable_support_requests', '1' );
?>

<div class="csk-admin-wrap">
    <!-- Notices -->
    <div id="csk-admin-notices">
        <?php if ( ! empty( $settings_saved ) ) : ?>
            <div class="csk-admin-notice csk-admin-notice-success">
                <?php esc_html_e( 'Settings saved successfully.', 'csk-volunteer' ); ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Header -->
    <div class="csk-admin-header">
        <h1><?php esc_html_e( 'CSK Volunteer Settings', 'csk-volunteer' ); ?></h1>
    </div>

    <form method="post" action="" id="csk-admin-settings-form">
        <?php wp_nonce_field( 'csk_save_settings', 'csk_settings_nonce' ); ?>

        <!-- ShulCloud Integration -->
        <div class="csk-admin-panel">
            <div class="csk-admin-panel-header">
                <h2><?php esc_html_e( 'ShulCloud Integration', 'csk-volunteer' ); ?></h2>
            </div>
            <div class="csk-admin-panel-body">
                <div class="csk-admin-settings-section">
                    <div class="csk-admin-form-group">
                        <label class="csk-admin-form-label" for="csk-shulcloud-api-url">
                            <?php esc_html_e( 'ShulCloud API URL', 'csk-volunteer' ); ?>
                        </label>
                        <input type="url" id="csk-shulcloud-api-url" name="csk_shulcloud_api_url"
                            class="csk-admin-form-input" value="<?php echo esc_attr( $shulcloud_api_url ); ?>"
                            placeholder="https://api.shulcloud.com/">
                        <div class="csk-admin-form-help">
                            <?php esc_html_e( 'The base URL for your ShulCloud API instance.', 'csk-volunteer' ); ?>
                        </div>
                    </div>

                    <div class="csk-admin-form-group">
                        <label class="csk-admin-form-label" for="csk-shulcloud-api-key">
                            <?php esc_html_e( 'ShulCloud API Key', 'csk-volunteer' ); ?>
                        </label>
                        <input type="password" id="csk-shulcloud-api-key" name="csk_shulcloud_api_key"
                            class="csk-admin-form-input" value="<?php echo esc_attr( $shulcloud_api_key ); ?>"
                            placeholder="<?php esc_attr_e( 'Enter your ShulCloud API key', 'csk-volunteer' ); ?>">
                        <div class="csk-admin-form-help">
                            <?php esc_html_e( 'Your ShulCloud API key for member data synchronisation. Contact ShulCloud support to obtain this.', 'csk-volunteer' ); ?>
                        </div>
                    </div>

                    <?php
                    $sync = new CSK_ShulCloud_Sync();
                    if ( $sync->is_configured() ) :
                    ?>
                        <div class="csk-admin-notice csk-admin-notice-success">
                            <?php esc_html_e( 'ShulCloud integration is configured and active.', 'csk-volunteer' ); ?>
                        </div>
                    <?php else : ?>
                        <div class="csk-admin-notice csk-admin-notice-warning">
                            <?php esc_html_e( 'ShulCloud integration is not configured. Member data will not be synchronised.', 'csk-volunteer' ); ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Email Settings -->
        <div class="csk-admin-panel">
            <div class="csk-admin-panel-header">
                <h2><?php esc_html_e( 'Email Settings', 'csk-volunteer' ); ?></h2>
            </div>
            <div class="csk-admin-panel-body">
                <div class="csk-admin-settings-section">
                    <div class="csk-admin-form-group">
                        <label class="csk-admin-form-label" for="csk-email-logo">
                            <?php esc_html_e( 'Email Logo URL', 'csk-volunteer' ); ?>
                        </label>
                        <input type="url" id="csk-email-logo" name="csk_email_logo_url"
                            class="csk-admin-form-input" value="<?php echo esc_attr( $email_logo_url ); ?>"
                            placeholder="https://shaareikodesh.org/wp-content/uploads/logo.png">
                        <div class="csk-admin-form-help">
                            <?php esc_html_e( 'URL of the logo to display in email headers. Leave blank to use text header.', 'csk-volunteer' ); ?>
                        </div>
                    </div>

                    <div class="csk-admin-form-group">
                        <label class="csk-admin-form-label" for="csk-sunshine-email">
                            <?php esc_html_e( 'Sunshine Committee Email', 'csk-volunteer' ); ?>
                        </label>
                        <input type="email" id="csk-sunshine-email" name="csk_sunshine_committee_email"
                            class="csk-admin-form-input" value="<?php echo esc_attr( $sunshine_email ); ?>"
                            placeholder="sunshine@shaareikodesh.org">
                        <div class="csk-admin-form-help">
                            <?php esc_html_e( 'Email address for the Sunshine Committee. Support requests marked "Sunshine Only" will be sent here.', 'csk-volunteer' ); ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- General Settings -->
        <div class="csk-admin-panel">
            <div class="csk-admin-panel-header">
                <h2><?php esc_html_e( 'General Settings', 'csk-volunteer' ); ?></h2>
            </div>
            <div class="csk-admin-panel-body">
                <div class="csk-admin-settings-section">
                    <div class="csk-admin-form-group">
                        <label class="csk-admin-form-label" for="csk-per-page">
                            <?php esc_html_e( 'Opportunities Per Page', 'csk-volunteer' ); ?>
                        </label>
                        <input type="number" id="csk-per-page" name="csk_opportunities_per_page"
                            class="csk-admin-form-input" min="1" max="100" value="<?php echo esc_attr( $per_page ); ?>"
                            style="max-width:120px;">
                    </div>

                    <div class="csk-admin-form-group" style="display:flex;align-items:center;gap:12px;">
                        <label class="csk-admin-toggle">
                            <input type="checkbox" name="csk_show_signup_names" value="1" <?php checked( $show_names, '1' ); ?>>
                            <span class="csk-admin-toggle-slider"></span>
                        </label>
                        <span class="csk-admin-form-label" style="margin-bottom:0;">
                            <?php esc_html_e( 'Show volunteer names on opportunity detail pages', 'csk-volunteer' ); ?>
                        </span>
                    </div>

                    <div class="csk-admin-form-group" style="display:flex;align-items:center;gap:12px;">
                        <label class="csk-admin-toggle">
                            <input type="checkbox" name="csk_enable_support_requests" value="1" <?php checked( $enable_support, '1' ); ?>>
                            <span class="csk-admin-toggle-slider"></span>
                        </label>
                        <span class="csk-admin-form-label" style="margin-bottom:0;">
                            <?php esc_html_e( 'Enable the support request form for members', 'csk-volunteer' ); ?>
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Shortcode Reference -->
        <div class="csk-admin-panel">
            <div class="csk-admin-panel-header">
                <h2><?php esc_html_e( 'Shortcode Reference', 'csk-volunteer' ); ?></h2>
            </div>
            <div class="csk-admin-panel-body">
                <div class="csk-admin-settings-section">
                    <p><?php esc_html_e( 'Use these shortcodes to embed the volunteer system on your pages:', 'csk-volunteer' ); ?></p>

                    <table class="csk-admin-table" style="margin-top:12px;">
                        <thead>
                            <tr>
                                <th><?php esc_html_e( 'Shortcode', 'csk-volunteer' ); ?></th>
                                <th><?php esc_html_e( 'Description', 'csk-volunteer' ); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td><code>[csk_volunteer_system]</code></td>
                                <td><?php esc_html_e( 'Main volunteer opportunity browser with filters and signup', 'csk-volunteer' ); ?></td>
                            </tr>
                            <tr>
                                <td><code>[csk_volunteer_system view="browse"]</code></td>
                                <td><?php esc_html_e( 'Browse opportunities (default view)', 'csk-volunteer' ); ?></td>
                            </tr>
                            <tr>
                                <td><code>[csk_volunteer_system committee="Sunshine"]</code></td>
                                <td><?php esc_html_e( 'Show only opportunities for a specific committee', 'csk-volunteer' ); ?></td>
                            </tr>
                            <tr>
                                <td><code>[csk_support_request]</code></td>
                                <td><?php esc_html_e( 'Community support request form', 'csk-volunteer' ); ?></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Save Button -->
        <div style="margin-top:24px;">
            <button type="submit" class="csk-admin-btn csk-admin-btn-primary csk-admin-btn-lg">
                <?php esc_html_e( 'Save Settings', 'csk-volunteer' ); ?>
            </button>
        </div>

    </form>
</div>
