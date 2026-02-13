<?php
/**
 * Admin Opportunity Form & List Template
 *
 * Combined view with a list of existing opportunities and a form
 * to create or edit opportunities.
 *
 * @package CSK_Volunteer
 * @since   1.0.0
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Get committees for the dropdown
$committees = get_terms( array(
    'taxonomy'   => 'csk_committee',
    'hide_empty' => false,
    'orderby'    => 'name',
    'order'      => 'ASC',
) );

if ( is_wp_error( $committees ) ) {
    $committees = array();
}
?>

<div class="csk-admin-wrap">
    <!-- Notices -->
    <div id="csk-admin-notices"></div>

    <!-- Header -->
    <div class="csk-admin-header">
        <h1><?php esc_html_e( 'Manage Volunteer Opportunities', 'csk-volunteer' ); ?></h1>
    </div>

    <!-- Two-column: List + Form -->
    <div class="csk-admin-grid-2">

        <!-- Left: Opportunity List -->
        <div>
            <div class="csk-admin-panel">
                <div class="csk-admin-panel-header">
                    <h2><?php esc_html_e( 'All Opportunities', 'csk-volunteer' ); ?></h2>
                </div>
                <div class="csk-admin-panel-body" id="csk-admin-opportunities-table">
                    <div class="csk-admin-loading"><div class="csk-admin-spinner"></div></div>
                </div>
            </div>
        </div>

        <!-- Right: Create/Edit Form -->
        <div>
            <div class="csk-admin-panel">
                <div class="csk-admin-panel-header">
                    <h2 id="form-title"><?php esc_html_e( 'Create New Opportunity', 'csk-volunteer' ); ?></h2>
                </div>
                <div class="csk-admin-panel-body">
                    <form id="csk-admin-opportunity-form" class="csk-admin-form">

                        <!-- Title -->
                        <div class="csk-admin-form-group">
                            <label class="csk-admin-form-label" for="opp-title">
                                <?php esc_html_e( 'Title', 'csk-volunteer' ); ?>
                                <span class="required">*</span>
                            </label>
                            <input type="text" id="opp-title" name="title" class="csk-admin-form-input" required
                                placeholder="<?php esc_attr_e( 'e.g., Kiddush Setup Help', 'csk-volunteer' ); ?>">
                        </div>

                        <!-- Short Description -->
                        <div class="csk-admin-form-group">
                            <label class="csk-admin-form-label" for="opp-short-desc">
                                <?php esc_html_e( 'Short Description', 'csk-volunteer' ); ?>
                                <span class="required">*</span>
                            </label>
                            <input type="text" id="opp-short-desc" name="short_description" class="csk-admin-form-input" required maxlength="200"
                                placeholder="<?php esc_attr_e( 'Brief summary shown on cards (max 200 chars)', 'csk-volunteer' ); ?>">
                            <div class="csk-admin-form-help"><?php esc_html_e( 'This appears on the opportunity cards. Keep it concise.', 'csk-volunteer' ); ?></div>
                        </div>

                        <!-- Full Description -->
                        <div class="csk-admin-form-group">
                            <label class="csk-admin-form-label" for="opp-description">
                                <?php esc_html_e( 'Full Description', 'csk-volunteer' ); ?>
                                <span class="required">*</span>
                            </label>
                            <textarea id="opp-description" name="description" class="csk-admin-form-textarea" required
                                placeholder="<?php esc_attr_e( 'Detailed description of the volunteer opportunity...', 'csk-volunteer' ); ?>"></textarea>
                        </div>

                        <!-- Committee -->
                        <div class="csk-admin-form-group">
                            <label class="csk-admin-form-label" for="opp-committee">
                                <?php esc_html_e( 'Committee', 'csk-volunteer' ); ?>
                                <span class="required">*</span>
                            </label>
                            <select id="opp-committee" name="committee" class="csk-admin-form-select" required>
                                <option value=""><?php esc_html_e( 'Select a committee...', 'csk-volunteer' ); ?></option>
                                <?php foreach ( $committees as $committee ) : ?>
                                    <option value="<?php echo esc_attr( $committee->name ); ?>">
                                        <?php echo esc_html( $committee->name ); ?>
                                        <?php if ( $committee->description ) : ?>
                                            — <?php echo esc_html( $committee->description ); ?>
                                        <?php endif; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <!-- Type & Time of Day -->
                        <div class="csk-admin-form-row">
                            <div class="csk-admin-form-group">
                                <label class="csk-admin-form-label" for="opp-type">
                                    <?php esc_html_e( 'Type', 'csk-volunteer' ); ?>
                                    <span class="required">*</span>
                                </label>
                                <select id="opp-type" name="opportunity_type" class="csk-admin-form-select" required>
                                    <option value="one-time"><?php esc_html_e( 'One-Time', 'csk-volunteer' ); ?></option>
                                    <option value="recurring"><?php esc_html_e( 'Recurring', 'csk-volunteer' ); ?></option>
                                    <option value="ongoing"><?php esc_html_e( 'Ongoing', 'csk-volunteer' ); ?></option>
                                </select>
                            </div>
                            <div class="csk-admin-form-group">
                                <label class="csk-admin-form-label" for="opp-time-of-day">
                                    <?php esc_html_e( 'Time of Day', 'csk-volunteer' ); ?>
                                </label>
                                <select id="opp-time-of-day" name="time_of_day" class="csk-admin-form-select">
                                    <option value="flexible"><?php esc_html_e( 'Flexible', 'csk-volunteer' ); ?></option>
                                    <option value="morning"><?php esc_html_e( 'Morning', 'csk-volunteer' ); ?></option>
                                    <option value="afternoon"><?php esc_html_e( 'Afternoon', 'csk-volunteer' ); ?></option>
                                    <option value="evening"><?php esc_html_e( 'Evening', 'csk-volunteer' ); ?></option>
                                </select>
                            </div>
                        </div>

                        <!-- Start & End Date -->
                        <div class="csk-admin-form-row">
                            <div class="csk-admin-form-group">
                                <label class="csk-admin-form-label" for="opp-start">
                                    <?php esc_html_e( 'Start Date & Time', 'csk-volunteer' ); ?>
                                </label>
                                <input type="datetime-local" id="opp-start" name="start_datetime" class="csk-admin-form-input">
                            </div>
                            <div class="csk-admin-form-group">
                                <label class="csk-admin-form-label" for="opp-end">
                                    <?php esc_html_e( 'End Date & Time', 'csk-volunteer' ); ?>
                                </label>
                                <input type="datetime-local" id="opp-end" name="end_datetime" class="csk-admin-form-input">
                            </div>
                        </div>

                        <!-- Recurrence Pattern -->
                        <div class="csk-admin-form-group">
                            <label class="csk-admin-form-label" for="opp-recurrence">
                                <?php esc_html_e( 'Recurrence Pattern', 'csk-volunteer' ); ?>
                            </label>
                            <select id="opp-recurrence" name="recurrence_pattern" class="csk-admin-form-select">
                                <option value=""><?php esc_html_e( 'None (one-time)', 'csk-volunteer' ); ?></option>
                                <option value="daily"><?php esc_html_e( 'Daily', 'csk-volunteer' ); ?></option>
                                <option value="weekly"><?php esc_html_e( 'Weekly', 'csk-volunteer' ); ?></option>
                                <option value="monthly"><?php esc_html_e( 'Monthly', 'csk-volunteer' ); ?></option>
                                <option value="custom"><?php esc_html_e( 'Custom', 'csk-volunteer' ); ?></option>
                            </select>
                        </div>

                        <!-- Location -->
                        <div class="csk-admin-form-group">
                            <label class="csk-admin-form-label" for="opp-location">
                                <?php esc_html_e( 'Location', 'csk-volunteer' ); ?>
                            </label>
                            <input type="text" id="opp-location" name="location" class="csk-admin-form-input"
                                placeholder="<?php esc_attr_e( 'e.g., CSK Main Hall, 19785-4 Hampton Drive', 'csk-volunteer' ); ?>">
                        </div>

                        <!-- Volunteers Needed -->
                        <div class="csk-admin-form-group">
                            <label class="csk-admin-form-label" for="opp-volunteers">
                                <?php esc_html_e( 'Volunteers Needed', 'csk-volunteer' ); ?>
                                <span class="required">*</span>
                            </label>
                            <input type="number" id="opp-volunteers" name="volunteers_needed" class="csk-admin-form-input" min="1" value="1" required>
                        </div>

                        <!-- Contact Info -->
                        <h3 style="margin-top:24px;margin-bottom:12px;font-size:14px;text-transform:uppercase;letter-spacing:0.5px;color:#1B4F72;">
                            <?php esc_html_e( 'Contact Person', 'csk-volunteer' ); ?>
                        </h3>

                        <div class="csk-admin-form-group">
                            <label class="csk-admin-form-label" for="opp-contact-name">
                                <?php esc_html_e( 'Name', 'csk-volunteer' ); ?>
                                <span class="required">*</span>
                            </label>
                            <input type="text" id="opp-contact-name" name="contact_name" class="csk-admin-form-input" required
                                value="<?php echo esc_attr( wp_get_current_user()->display_name ); ?>">
                        </div>

                        <div class="csk-admin-form-row">
                            <div class="csk-admin-form-group">
                                <label class="csk-admin-form-label" for="opp-contact-email">
                                    <?php esc_html_e( 'Email', 'csk-volunteer' ); ?>
                                    <span class="required">*</span>
                                </label>
                                <input type="email" id="opp-contact-email" name="contact_email" class="csk-admin-form-input" required
                                    value="<?php echo esc_attr( wp_get_current_user()->user_email ); ?>">
                            </div>
                            <div class="csk-admin-form-group">
                                <label class="csk-admin-form-label" for="opp-contact-phone">
                                    <?php esc_html_e( 'Phone', 'csk-volunteer' ); ?>
                                </label>
                                <input type="tel" id="opp-contact-phone" name="contact_phone" class="csk-admin-form-input">
                            </div>
                        </div>

                        <!-- Skills -->
                        <div class="csk-admin-form-group">
                            <label class="csk-admin-form-label" for="opp-skills">
                                <?php esc_html_e( 'Skills Required (comma-separated)', 'csk-volunteer' ); ?>
                            </label>
                            <input type="text" id="opp-skills" name="skills_required" class="csk-admin-form-input"
                                placeholder="<?php esc_attr_e( 'e.g., cooking, driving, tech', 'csk-volunteer' ); ?>">
                            <div class="csk-admin-form-help"><?php esc_html_e( 'Leave blank if no special skills are needed.', 'csk-volunteer' ); ?></div>
                        </div>

                        <!-- Urgent -->
                        <div class="csk-admin-form-group" style="display:flex;align-items:center;gap:12px;">
                            <label class="csk-admin-toggle">
                                <input type="checkbox" name="is_urgent">
                                <span class="csk-admin-toggle-slider"></span>
                            </label>
                            <span class="csk-admin-form-label" style="margin-bottom:0;">
                                <?php esc_html_e( 'Mark as Urgent', 'csk-volunteer' ); ?>
                            </span>
                        </div>

                        <!-- Submit -->
                        <div style="margin-top:24px;display:flex;gap:8px;">
                            <button type="submit" class="csk-admin-btn csk-admin-btn-primary">
                                <?php esc_html_e( 'Save Opportunity', 'csk-volunteer' ); ?>
                            </button>
                            <button type="button" class="csk-admin-btn csk-admin-btn-secondary" onclick="this.form.reset();this.form.removeAttribute('data-opportunity-id');document.getElementById('form-title').textContent='<?php echo esc_js( __( 'Create New Opportunity', 'csk-volunteer' ) ); ?>';">
                                <?php esc_html_e( 'Clear Form', 'csk-volunteer' ); ?>
                            </button>
                        </div>

                    </form>
                </div>
            </div>

            <!-- Save as Template -->
            <div class="csk-admin-panel" style="margin-top:16px;">
                <div class="csk-admin-panel-body" style="text-align:center;">
                    <p style="color:#6C757D;font-size:13px;margin:0 0 8px;">
                        <?php esc_html_e( 'Frequently create similar opportunities?', 'csk-volunteer' ); ?>
                    </p>
                    <button class="csk-admin-btn csk-admin-btn-sm csk-admin-btn-secondary" onclick="alert('Template feature coming soon!');">
                        <?php esc_html_e( 'Save as Template', 'csk-volunteer' ); ?>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Signups Modal (reused from dashboard) -->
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
