<?php
/**
 * Frontend Template: Preference Center
 *
 * Allows volunteers to manage their communication preferences including
 * email frequency, committee interests, and notification settings.
 * Uses Alpine.js via the preferenceCenter component.
 *
 * @package CSK_Volunteer
 * @since   1.0.0
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
?>

<div x-data="preferenceCenter" class="csk-preference-center">

    <!-- Not logged in message -->
    <?php if ( ! is_user_logged_in() ) : ?>
    <div class="csk-alert csk-alert-info">
        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M11.25 11.25l.041-.02a.75.75 0 0 1 1.063.852l-.708 2.836a.75.75 0 0 0 1.063.853l.041-.021M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9-3.75h.008v.008H12V8.25Z"/></svg>
        <span><?php
            printf(
                /* translators: %s: login URL */
                esc_html__( 'Please %s to manage your preferences. Your settings will be saved to your account.', 'csk-volunteer' ),
                '<a href="' . esc_url( wp_login_url( get_permalink() ) ) . '" style="font-weight:600;">' . esc_html__( 'log in', 'csk-volunteer' ) . '</a>'
            );
        ?></span>
    </div>
    <?php endif; ?>

    <h2 style="color:var(--csk-primary);margin:0 0 8px;"><?php esc_html_e( 'Communication Preferences', 'csk-volunteer' ); ?></h2>
    <p style="color:var(--csk-text-secondary);font-size:var(--csk-font-size-sm);margin-bottom:24px;">
        <?php esc_html_e( 'Choose how you want to stay informed about volunteer opportunities at CSK.', 'csk-volunteer' ); ?>
    </p>

    <!-- Loading -->
    <div class="csk-loading" x-show="loading">
        <div class="csk-spinner"></div>
    </div>

    <form @submit.prevent="savePreferences()" x-show="!loading">

        <!-- Email Frequency -->
        <div class="csk-form-group">
            <label class="csk-form-label"><?php esc_html_e( 'Email Frequency', 'csk-volunteer' ); ?></label>
            <p style="font-size:var(--csk-font-size-sm);color:var(--csk-text-secondary);margin:0 0 8px;">
                <?php esc_html_e( 'How often would you like to hear about new volunteer opportunities?', 'csk-volunteer' ); ?>
            </p>
            <div class="csk-radio-group" style="flex-direction:column;gap:8px;">
                <label class="csk-radio-label">
                    <input type="radio" name="freq" value="immediate" x-model="prefs.email_frequency">
                    <div>
                        <strong><?php esc_html_e( 'Immediate', 'csk-volunteer' ); ?></strong>
                        <span style="display:block;font-size:12px;color:var(--csk-text-secondary);">
                            <?php esc_html_e( 'Get notified right away when new opportunities matching your interests are posted', 'csk-volunteer' ); ?>
                        </span>
                    </div>
                </label>
                <label class="csk-radio-label">
                    <input type="radio" name="freq" value="daily" x-model="prefs.email_frequency">
                    <div>
                        <strong><?php esc_html_e( 'Daily Digest', 'csk-volunteer' ); ?></strong>
                        <span style="display:block;font-size:12px;color:var(--csk-text-secondary);">
                            <?php esc_html_e( 'One email per day with all new opportunities', 'csk-volunteer' ); ?>
                        </span>
                    </div>
                </label>
                <label class="csk-radio-label">
                    <input type="radio" name="freq" value="weekly" x-model="prefs.email_frequency">
                    <div>
                        <strong><?php esc_html_e( 'Weekly Roundup', 'csk-volunteer' ); ?></strong>
                        <span style="display:block;font-size:12px;color:var(--csk-text-secondary);">
                            <?php esc_html_e( 'A weekly summary of all available opportunities', 'csk-volunteer' ); ?>
                        </span>
                    </div>
                </label>
                <label class="csk-radio-label">
                    <input type="radio" name="freq" value="never" x-model="prefs.email_frequency">
                    <div>
                        <strong><?php esc_html_e( 'None', 'csk-volunteer' ); ?></strong>
                        <span style="display:block;font-size:12px;color:var(--csk-text-secondary);">
                            <?php esc_html_e( 'I\'ll check the website when I\'m ready', 'csk-volunteer' ); ?>
                        </span>
                    </div>
                </label>
            </div>
        </div>

        <!-- Committee Interests -->
        <div class="csk-form-group" style="margin-top:24px;">
            <label class="csk-form-label"><?php esc_html_e( 'Committee Interests', 'csk-volunteer' ); ?></label>
            <p style="font-size:var(--csk-font-size-sm);color:var(--csk-text-secondary);margin:0 0 12px;">
                <?php esc_html_e( 'Select the committees you\'re interested in hearing about:', 'csk-volunteer' ); ?>
            </p>
            <div class="csk-checkbox-group" style="flex-direction:column;gap:4px;">
                <template x-for="committee in committees" :key="committee">
                    <label class="csk-checkbox-label" style="width:100%;justify-content:flex-start;">
                        <input type="checkbox"
                            :checked="isCommitteeSelected(committee)"
                            @change="toggleCommittee(committee)">
                        <span x-text="committee"></span>
                    </label>
                </template>
            </div>
        </div>

        <!-- Opportunity Types -->
        <div class="csk-form-group" style="margin-top:24px;">
            <label class="csk-form-label"><?php esc_html_e( 'Opportunity Types', 'csk-volunteer' ); ?></label>
            <div class="csk-checkbox-group">
                <label class="csk-checkbox-label">
                    <input type="checkbox" :checked="isTypeSelected('one-time')" @change="toggleOpportunityType('one-time')">
                    <?php esc_html_e( 'One-Time', 'csk-volunteer' ); ?>
                </label>
                <label class="csk-checkbox-label">
                    <input type="checkbox" :checked="isTypeSelected('recurring')" @change="toggleOpportunityType('recurring')">
                    <?php esc_html_e( 'Recurring', 'csk-volunteer' ); ?>
                </label>
                <label class="csk-checkbox-label">
                    <input type="checkbox" :checked="isTypeSelected('ongoing')" @change="toggleOpportunityType('ongoing')">
                    <?php esc_html_e( 'Ongoing', 'csk-volunteer' ); ?>
                </label>
            </div>
        </div>

        <!-- Newsletter -->
        <div class="csk-form-group" style="margin-top:24px;display:flex;align-items:center;gap:12px;">
            <label class="csk-checkbox-label" style="border:none;padding:0;">
                <input type="checkbox" x-model="prefs.newsletter_subscribed">
                <strong><?php esc_html_e( 'Subscribe to the volunteer newsletter', 'csk-volunteer' ); ?></strong>
            </label>
        </div>

        <!-- SMS -->
        <div class="csk-form-group" style="margin-top:16px;">
            <label class="csk-checkbox-label" style="border:none;padding:0;">
                <input type="checkbox" x-model="prefs.sms_enabled">
                <strong><?php esc_html_e( 'Enable SMS updates for urgent needs', 'csk-volunteer' ); ?></strong>
            </label>
            <div x-show="prefs.sms_enabled" style="margin-top:8px;">
                <input type="tel" class="csk-form-input" x-model="prefs.phone"
                    placeholder="<?php esc_attr_e( 'Your mobile phone number', 'csk-volunteer' ); ?>"
                    style="max-width:300px;">
            </div>
        </div>

        <!-- Success message -->
        <div class="csk-alert csk-alert-success" x-show="saved" x-transition style="margin-top:16px;">
            <?php esc_html_e( 'Your preferences have been saved!', 'csk-volunteer' ); ?>
        </div>

        <!-- Error -->
        <div class="csk-alert csk-alert-error" x-show="error" x-transition style="margin-top:16px;">
            <span x-text="error"></span>
        </div>

        <!-- Save Button -->
        <div style="margin-top:24px;">
            <button type="submit" class="csk-btn csk-btn-primary csk-btn-lg" :disabled="saving">
                <span x-show="!saving"><?php esc_html_e( 'Save Preferences', 'csk-volunteer' ); ?></span>
                <span x-show="saving"><?php esc_html_e( 'Saving...', 'csk-volunteer' ); ?></span>
            </button>
        </div>

    </form>
</div>
