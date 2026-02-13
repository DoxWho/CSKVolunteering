<?php
/**
 * Admin Dashboard Template
 *
 * Main overview page showing statistics, recent activity,
 * committee breakdown, and quick actions.
 *
 * @package CSK_Volunteer
 * @since   1.0.0
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$current_page = isset( $_GET['page'] ) ? sanitize_text_field( wp_unslash( $_GET['page'] ) ) : 'csk-volunteers'; // phpcs:ignore WordPress.Security.NonceVerification
?>

<div class="csk-admin-wrap">
    <!-- Notices area -->
    <div id="csk-admin-notices"></div>

    <!-- Header -->
    <div class="csk-admin-header">
        <h1>
            <?php
            switch ( $current_page ) {
                case 'csk-support-requests':
                    esc_html_e( 'Support Requests', 'csk-volunteer' );
                    break;
                case 'csk-volunteer-directory':
                    esc_html_e( 'Volunteer Directory', 'csk-volunteer' );
                    break;
                case 'csk-volunteer-templates':
                    esc_html_e( 'Opportunity Templates', 'csk-volunteer' );
                    break;
                default:
                    esc_html_e( 'CSK Volunteer Dashboard', 'csk-volunteer' );
                    break;
            }
            ?>
        </h1>
        <div class="csk-admin-header-actions">
            <?php if ( 'csk-volunteers' === $current_page ) : ?>
                <a href="<?php echo esc_url( admin_url( 'admin.php?page=csk-volunteer-opportunities' ) ); ?>" class="csk-admin-btn csk-admin-btn-primary">
                    + <?php esc_html_e( 'New Opportunity', 'csk-volunteer' ); ?>
                </a>
            <?php endif; ?>
        </div>
    </div>

    <?php if ( 'csk-volunteers' === $current_page ) : ?>
    <!-- DASHBOARD VIEW -->

    <!-- Stat Cards -->
    <div class="csk-admin-stats" id="csk-admin-stats">
        <div class="csk-admin-stat-card">
            <div class="csk-admin-stat-value" id="stat-active-opps">--</div>
            <div class="csk-admin-stat-label"><?php esc_html_e( 'Active Opportunities', 'csk-volunteer' ); ?></div>
        </div>
        <div class="csk-admin-stat-card">
            <div class="csk-admin-stat-value accent" id="stat-total-volunteers">--</div>
            <div class="csk-admin-stat-label"><?php esc_html_e( 'Total Volunteers', 'csk-volunteer' ); ?></div>
        </div>
        <div class="csk-admin-stat-card">
            <div class="csk-admin-stat-value" id="stat-active-committees">--</div>
            <div class="csk-admin-stat-label"><?php esc_html_e( 'Active Committees', 'csk-volunteer' ); ?></div>
        </div>
        <div class="csk-admin-stat-card">
            <div class="csk-admin-stat-value warning" id="stat-open-requests">--</div>
            <div class="csk-admin-stat-label"><?php esc_html_e( 'Open Requests', 'csk-volunteer' ); ?></div>
        </div>
        <div class="csk-admin-stat-card">
            <div class="csk-admin-stat-value accent" id="stat-total-hours">--</div>
            <div class="csk-admin-stat-label"><?php esc_html_e( 'Total Hours', 'csk-volunteer' ); ?></div>
        </div>
        <div class="csk-admin-stat-card">
            <div class="csk-admin-stat-value" id="stat-monthly-signups">--</div>
            <div class="csk-admin-stat-label"><?php esc_html_e( 'Signups This Month', 'csk-volunteer' ); ?></div>
        </div>
    </div>

    <!-- Two-column layout -->
    <div class="csk-admin-grid-2">
        <!-- Left: Recent Activity -->
        <div class="csk-admin-panel">
            <div class="csk-admin-panel-header">
                <h2><?php esc_html_e( 'Recent Activity', 'csk-volunteer' ); ?></h2>
                <a href="<?php echo esc_url( admin_url( 'admin.php?page=csk-volunteer-directory' ) ); ?>" class="csk-admin-btn csk-admin-btn-sm csk-admin-btn-secondary">
                    <?php esc_html_e( 'View All', 'csk-volunteer' ); ?>
                </a>
            </div>
            <div class="csk-admin-panel-body">
                <ul class="csk-admin-activity" id="csk-admin-activity">
                    <li class="csk-admin-loading"><div class="csk-admin-spinner"></div></li>
                </ul>
            </div>
        </div>

        <!-- Right: Committee Breakdown -->
        <div class="csk-admin-panel">
            <div class="csk-admin-panel-header">
                <h2><?php esc_html_e( 'By Committee', 'csk-volunteer' ); ?></h2>
            </div>
            <div class="csk-admin-panel-body">
                <div class="csk-admin-committee-list" id="csk-admin-committees">
                    <div class="csk-admin-loading"><div class="csk-admin-spinner"></div></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Links -->
    <div class="csk-admin-panel" style="margin-top: 24px;">
        <div class="csk-admin-panel-header">
            <h2><?php esc_html_e( 'Quick Actions', 'csk-volunteer' ); ?></h2>
        </div>
        <div class="csk-admin-panel-body" style="display: flex; gap: 12px; flex-wrap: wrap;">
            <a href="<?php echo esc_url( admin_url( 'admin.php?page=csk-volunteer-opportunities' ) ); ?>" class="csk-admin-btn csk-admin-btn-primary">
                <?php esc_html_e( 'Create Opportunity', 'csk-volunteer' ); ?>
            </a>
            <a href="<?php echo esc_url( admin_url( 'admin.php?page=csk-support-requests' ) ); ?>" class="csk-admin-btn csk-admin-btn-secondary">
                <?php esc_html_e( 'View Support Requests', 'csk-volunteer' ); ?>
            </a>
            <a href="<?php echo esc_url( admin_url( 'admin.php?page=csk-volunteer-directory' ) ); ?>" class="csk-admin-btn csk-admin-btn-secondary">
                <?php esc_html_e( 'Volunteer Directory', 'csk-volunteer' ); ?>
            </a>
            <a href="<?php echo esc_url( admin_url( 'admin.php?page=csk-volunteer-settings' ) ); ?>" class="csk-admin-btn csk-admin-btn-secondary">
                <?php esc_html_e( 'Settings', 'csk-volunteer' ); ?>
            </a>
        </div>
    </div>

    <?php elseif ( 'csk-support-requests' === $current_page ) : ?>
    <!-- SUPPORT REQUESTS VIEW -->
    <div class="csk-admin-panel">
        <div class="csk-admin-panel-header">
            <h2><?php esc_html_e( 'All Support Requests', 'csk-volunteer' ); ?></h2>
        </div>
        <div class="csk-admin-panel-body" id="csk-admin-support-table">
            <div class="csk-admin-loading"><div class="csk-admin-spinner"></div></div>
        </div>
    </div>

    <?php elseif ( 'csk-volunteer-directory' === $current_page ) : ?>
    <!-- VOLUNTEER DIRECTORY VIEW -->
    <div class="csk-admin-panel">
        <div class="csk-admin-panel-header">
            <h2><?php esc_html_e( 'All Volunteers', 'csk-volunteer' ); ?></h2>
        </div>
        <div class="csk-admin-panel-body" id="csk-admin-directory-table">
            <div class="csk-admin-loading"><div class="csk-admin-spinner"></div></div>
        </div>
    </div>

    <?php elseif ( 'csk-volunteer-templates' === $current_page ) : ?>
    <!-- TEMPLATES VIEW -->
    <div class="csk-admin-panel">
        <div class="csk-admin-panel-header">
            <h2><?php esc_html_e( 'Saved Templates', 'csk-volunteer' ); ?></h2>
            <button class="csk-admin-btn csk-admin-btn-primary csk-admin-btn-sm" onclick="document.getElementById('template-form-panel').style.display='block'">
                + <?php esc_html_e( 'New Template', 'csk-volunteer' ); ?>
            </button>
        </div>
        <div class="csk-admin-panel-body">
            <div class="csk-admin-empty">
                <h3><?php esc_html_e( 'Template Library', 'csk-volunteer' ); ?></h3>
                <p><?php esc_html_e( 'Save opportunity templates for recurring events. Create a template, then quickly generate new opportunities from it.', 'csk-volunteer' ); ?></p>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Signups Modal -->
    <div id="csk-admin-signups-modal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,0.5);z-index:100000;align-items:center;justify-content:center;padding:20px;">
        <div style="background:#fff;border-radius:8px;max-width:800px;width:100%;max-height:80vh;overflow-y:auto;padding:24px;">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;">
                <h2 style="margin:0;color:#1B4F72;"><?php esc_html_e( 'Volunteer Signups', 'csk-volunteer' ); ?></h2>
                <button onclick="cskAdmin.closeModal('csk-admin-signups-modal')" class="csk-admin-btn-icon" style="font-size:18px;">&times;</button>
            </div>
            <div id="csk-admin-signups-body">
                <div class="csk-admin-loading"><div class="csk-admin-spinner"></div></div>
            </div>
        </div>
    </div>

</div>
