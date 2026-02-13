<?php
/**
 * Frontend Template: Support Request Form
 *
 * Allows community members to privately request help with dignity.
 * Uses Alpine.js for form interactivity.
 *
 * @package CSK_Volunteer
 * @since   1.0.0
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
?>

<div x-data="supportRequestForm" class="csk-support-form">

    <!-- Success State -->
    <div x-show="submitted" x-transition>
        <div style="text-align:center;padding:32px 16px;">
            <div style="font-size:48px;margin-bottom:16px;">&#128153;</div>
            <h2 style="color:var(--csk-primary);margin-bottom:8px;"><?php esc_html_e( 'Request Submitted', 'csk-volunteer' ); ?></h2>
            <p style="color:var(--csk-text-secondary);max-width:400px;margin:0 auto 24px;" x-text="successMessage || '<?php echo esc_js( __( 'Your request has been submitted. Our caring community will be in touch soon.', 'csk-volunteer' ) ); ?>'"></p>
            <button class="csk-btn csk-btn-primary" @click="resetForm()">
                <?php esc_html_e( 'Submit Another Request', 'csk-volunteer' ); ?>
            </button>
        </div>
    </div>

    <!-- Form -->
    <div x-show="!submitted">
        <h2><?php esc_html_e( 'Request Community Support', 'csk-volunteer' ); ?></h2>
        <p class="csk-form-intro">
            <?php esc_html_e( 'Our community is here for you. Whether you need a meal, a ride, a visit, or just someone to talk to, please let us know how we can help. All requests are handled with care and confidentiality.', 'csk-volunteer' ); ?>
        </p>

        <!-- Privacy Notice -->
        <div class="csk-privacy-notice">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z"/></svg>
            <span><?php esc_html_e( 'Your privacy is important to us. You control who sees your request. By default, only the Sunshine Committee will receive it.', 'csk-volunteer' ); ?></span>
        </div>

        <!-- Error -->
        <div class="csk-alert csk-alert-error" x-show="error" x-transition>
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z"/></svg>
            <span x-text="error"></span>
        </div>

        <form @submit.prevent="submitRequest()">

            <!-- Your Information -->
            <h3 style="margin:24px 0 12px;font-size:14px;text-transform:uppercase;letter-spacing:0.5px;color:var(--csk-primary);font-weight:700;">
                <?php esc_html_e( 'Your Information', 'csk-volunteer' ); ?>
            </h3>

            <div class="csk-form-group">
                <label class="csk-form-label" for="sr-name">
                    <?php esc_html_e( 'Your Name', 'csk-volunteer' ); ?> <span class="required">*</span>
                </label>
                <input type="text" id="sr-name" class="csk-form-input"
                    :class="{ error: errors.requestor_name }"
                    x-model="form.requestor_name"
                    placeholder="<?php esc_attr_e( 'Your full name', 'csk-volunteer' ); ?>">
                <div class="csk-form-error" x-show="errors.requestor_name" x-text="errors.requestor_name"></div>
            </div>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
                <div class="csk-form-group">
                    <label class="csk-form-label" for="sr-email">
                        <?php esc_html_e( 'Email', 'csk-volunteer' ); ?> <span class="required">*</span>
                    </label>
                    <input type="email" id="sr-email" class="csk-form-input"
                        :class="{ error: errors.requestor_email }"
                        x-model="form.requestor_email"
                        placeholder="<?php esc_attr_e( 'your@email.com', 'csk-volunteer' ); ?>">
                    <div class="csk-form-error" x-show="errors.requestor_email" x-text="errors.requestor_email"></div>
                </div>
                <div class="csk-form-group">
                    <label class="csk-form-label" for="sr-phone">
                        <?php esc_html_e( 'Phone', 'csk-volunteer' ); ?>
                    </label>
                    <input type="tel" id="sr-phone" class="csk-form-input"
                        x-model="form.requestor_phone"
                        placeholder="<?php esc_attr_e( '(555) 123-4567', 'csk-volunteer' ); ?>">
                </div>
            </div>

            <!-- Type of Support -->
            <h3 style="margin:24px 0 12px;font-size:14px;text-transform:uppercase;letter-spacing:0.5px;color:var(--csk-primary);font-weight:700;">
                <?php esc_html_e( 'Type of Support Needed', 'csk-volunteer' ); ?> <span class="required" style="color:var(--csk-error);">*</span>
            </h3>

            <div class="csk-support-type-grid">
                <button type="button" class="csk-support-type-btn" :class="{ selected: form.support_type === 'meals' }" @click="selectSupportType('meals')">
                    <span style="font-size:24px;">&#127858;</span>
                    <span><?php esc_html_e( 'Meals', 'csk-volunteer' ); ?></span>
                </button>
                <button type="button" class="csk-support-type-btn" :class="{ selected: form.support_type === 'rides' }" @click="selectSupportType('rides')">
                    <span style="font-size:24px;">&#128663;</span>
                    <span><?php esc_html_e( 'Rides', 'csk-volunteer' ); ?></span>
                </button>
                <button type="button" class="csk-support-type-btn" :class="{ selected: form.support_type === 'visits' }" @click="selectSupportType('visits')">
                    <span style="font-size:24px;">&#128075;</span>
                    <span><?php esc_html_e( 'Visits', 'csk-volunteer' ); ?></span>
                </button>
                <button type="button" class="csk-support-type-btn" :class="{ selected: form.support_type === 'prayer' }" @click="selectSupportType('prayer')">
                    <span style="font-size:24px;">&#128591;</span>
                    <span><?php esc_html_e( 'Prayer', 'csk-volunteer' ); ?></span>
                </button>
                <button type="button" class="csk-support-type-btn" :class="{ selected: form.support_type === 'technical' }" @click="selectSupportType('technical')">
                    <span style="font-size:24px;">&#128187;</span>
                    <span><?php esc_html_e( 'Tech Help', 'csk-volunteer' ); ?></span>
                </button>
                <button type="button" class="csk-support-type-btn" :class="{ selected: form.support_type === 'other' }" @click="selectSupportType('other')">
                    <span style="font-size:24px;">&#10024;</span>
                    <span><?php esc_html_e( 'Other', 'csk-volunteer' ); ?></span>
                </button>
            </div>
            <div class="csk-form-error" x-show="errors.support_type" x-text="errors.support_type" style="margin-top:8px;"></div>

            <!-- Other description -->
            <div class="csk-form-group" x-show="form.support_type === 'other'" style="margin-top:12px;">
                <label class="csk-form-label" for="sr-other">
                    <?php esc_html_e( 'Please describe the type of support', 'csk-volunteer' ); ?> <span class="required">*</span>
                </label>
                <input type="text" id="sr-other" class="csk-form-input"
                    :class="{ error: errors.support_type_other }"
                    x-model="form.support_type_other"
                    placeholder="<?php esc_attr_e( 'What type of help do you need?', 'csk-volunteer' ); ?>">
                <div class="csk-form-error" x-show="errors.support_type_other" x-text="errors.support_type_other"></div>
            </div>

            <!-- Urgency -->
            <h3 style="margin:24px 0 12px;font-size:14px;text-transform:uppercase;letter-spacing:0.5px;color:var(--csk-primary);font-weight:700;">
                <?php esc_html_e( 'Urgency Level', 'csk-volunteer' ); ?>
            </h3>

            <div class="csk-urgency-group">
                <button type="button" class="csk-urgency-btn" :class="{ selected: form.urgency === 'routine' }" @click="selectUrgency('routine')">
                    <?php esc_html_e( 'Routine', 'csk-volunteer' ); ?>
                </button>
                <button type="button" class="csk-urgency-btn" :class="{ selected: form.urgency === 'soon' }" @click="selectUrgency('soon')">
                    <?php esc_html_e( 'Soon', 'csk-volunteer' ); ?>
                </button>
                <button type="button" class="csk-urgency-btn" :class="{ selected: form.urgency === 'urgent', urgent: form.urgency === 'urgent' }" @click="selectUrgency('urgent')">
                    <?php esc_html_e( 'Urgent', 'csk-volunteer' ); ?>
                </button>
            </div>

            <!-- Duration -->
            <h3 style="margin:24px 0 12px;font-size:14px;text-transform:uppercase;letter-spacing:0.5px;color:var(--csk-primary);font-weight:700;">
                <?php esc_html_e( 'Expected Duration', 'csk-volunteer' ); ?> <span class="required" style="color:var(--csk-error);">*</span>
            </h3>

            <div class="csk-urgency-group">
                <button type="button" class="csk-urgency-btn" :class="{ selected: form.duration === 'one-time' }" @click="selectDuration('one-time')">
                    <?php esc_html_e( 'One-Time', 'csk-volunteer' ); ?>
                </button>
                <button type="button" class="csk-urgency-btn" :class="{ selected: form.duration === 'few-days' }" @click="selectDuration('few-days')">
                    <?php esc_html_e( 'A Few Days', 'csk-volunteer' ); ?>
                </button>
                <button type="button" class="csk-urgency-btn" :class="{ selected: form.duration === 'week' }" @click="selectDuration('week')">
                    <?php esc_html_e( 'A Week', 'csk-volunteer' ); ?>
                </button>
                <button type="button" class="csk-urgency-btn" :class="{ selected: form.duration === 'ongoing' }" @click="selectDuration('ongoing')">
                    <?php esc_html_e( 'Ongoing', 'csk-volunteer' ); ?>
                </button>
            </div>
            <div class="csk-form-error" x-show="errors.duration" x-text="errors.duration" style="margin-top:8px;"></div>

            <!-- Details -->
            <div class="csk-form-group" style="margin-top:24px;">
                <label class="csk-form-label" for="sr-details">
                    <?php esc_html_e( 'Please Tell Us More', 'csk-volunteer' ); ?> <span class="required">*</span>
                </label>
                <textarea id="sr-details" class="csk-form-textarea" rows="4"
                    :class="{ error: errors.details }"
                    x-model="form.details"
                    placeholder="<?php esc_attr_e( 'Please share any details that would help us provide the best support for you...', 'csk-volunteer' ); ?>"></textarea>
                <div class="csk-form-error" x-show="errors.details" x-text="errors.details"></div>
            </div>

            <!-- Best Times -->
            <div class="csk-form-group">
                <label class="csk-form-label" for="sr-times">
                    <?php esc_html_e( 'Best Times for Help', 'csk-volunteer' ); ?>
                </label>
                <input type="text" id="sr-times" class="csk-form-input"
                    x-model="form.best_times"
                    placeholder="<?php esc_attr_e( 'e.g., Weekday mornings, Sunday afternoons', 'csk-volunteer' ); ?>">
            </div>

            <!-- Privacy Level -->
            <h3 style="margin:24px 0 12px;font-size:14px;text-transform:uppercase;letter-spacing:0.5px;color:var(--csk-primary);font-weight:700;">
                <?php esc_html_e( 'Privacy Preference', 'csk-volunteer' ); ?>
            </h3>

            <div class="csk-form-group">
                <select class="csk-form-select" x-model="form.privacy_level" aria-label="<?php esc_attr_e( 'Privacy level', 'csk-volunteer' ); ?>">
                    <option value="sunshine-only"><?php esc_html_e( 'Sunshine Committee Only (most private)', 'csk-volunteer' ); ?></option>
                    <option value="specific-committee"><?php esc_html_e( 'Share with a Specific Committee', 'csk-volunteer' ); ?></option>
                    <option value="open"><?php esc_html_e( 'Open to All Congregants', 'csk-volunteer' ); ?></option>
                </select>
            </div>

            <!-- Specific committee (conditional) -->
            <div class="csk-form-group" x-show="form.privacy_level === 'specific-committee'">
                <label class="csk-form-label" for="sr-committee">
                    <?php esc_html_e( 'Which Committee?', 'csk-volunteer' ); ?>
                </label>
                <select id="sr-committee" class="csk-form-select" x-model="form.specific_committee">
                    <option value=""><?php esc_html_e( 'Select...', 'csk-volunteer' ); ?></option>
                    <?php
                    $committees = array(
                        'Sunshine', 'Social Action', 'Kiddush & Meal Help',
                        'Haverim', 'Membership', 'Programming',
                    );
                    foreach ( $committees as $c ) :
                    ?>
                        <option value="<?php echo esc_attr( $c ); ?>"><?php echo esc_html( $c ); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- Preferred Contact -->
            <div class="csk-form-group">
                <label class="csk-form-label"><?php esc_html_e( 'How should we contact you?', 'csk-volunteer' ); ?></label>
                <div class="csk-radio-group">
                    <label class="csk-radio-label">
                        <input type="radio" name="sr_contact" value="email" x-model="form.preferred_contact">
                        <?php esc_html_e( 'Email', 'csk-volunteer' ); ?>
                    </label>
                    <label class="csk-radio-label">
                        <input type="radio" name="sr_contact" value="phone" x-model="form.preferred_contact">
                        <?php esc_html_e( 'Phone', 'csk-volunteer' ); ?>
                    </label>
                    <label class="csk-radio-label">
                        <input type="radio" name="sr_contact" value="both" x-model="form.preferred_contact">
                        <?php esc_html_e( 'Either', 'csk-volunteer' ); ?>
                    </label>
                </div>
            </div>

            <!-- Submit -->
            <div style="margin-top:32px;">
                <button type="submit" class="csk-btn csk-btn-accent csk-btn-lg csk-btn-block" :disabled="loading">
                    <span x-show="!loading"><?php esc_html_e( 'Submit Request', 'csk-volunteer' ); ?></span>
                    <span x-show="loading"><?php esc_html_e( 'Submitting...', 'csk-volunteer' ); ?></span>
                </button>
            </div>
        </form>
    </div>
</div>
