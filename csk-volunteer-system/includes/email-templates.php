<?php
/**
 * CSK Email Templates
 *
 * All email notifications sent by the volunteer system. Generates
 * responsive HTML emails with the CSK brand colours.
 *
 * @package CSK_Volunteer
 * @since   1.0.0
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class CSK_Email_Templates {

    /* ------------------------------------------------------------------
     * Volunteer Signup Confirmation
     * ----------------------------------------------------------------*/

    /**
     * Send a confirmation email to a volunteer after signing up
     *
     * @since  1.0.0
     * @param  int    $signup_id   Signup row ID.
     * @param  object $opportunity Opportunity row (from DB).
     * @return bool
     */
    public static function send_volunteer_confirmation( $signup_id, $opportunity ) {
        global $wpdb;
        $table = $wpdb->prefix . 'csk_volunteer_signups';

        $signup = $wpdb->get_row( $wpdb->prepare(
            "SELECT * FROM {$table} WHERE id = %d",
            $signup_id
        ) );

        if ( ! $signup ) {
            return false;
        }

        $to      = $signup->email;
        $subject = sprintf(
            /* translators: %s: opportunity title */
            __( 'Confirmed: %s — Congregation Shaarei Kodesh', 'csk-volunteer' ),
            $opportunity->title
        );

        // Build email body
        $body = self::get_header();

        $body .= '<h1 style="color:#1B4F72;margin-bottom:20px;font-size:24px;">'
            . esc_html__( 'Thank You for Volunteering!', 'csk-volunteer' )
            . '</h1>';

        $body .= '<p>' . sprintf(
            /* translators: %s: volunteer name */
            esc_html__( 'Dear %s,', 'csk-volunteer' ),
            esc_html( $signup->full_name )
        ) . '</p>';

        $body .= '<p>' . sprintf(
            /* translators: %s: opportunity title */
            esc_html__( 'Thank you for signing up to volunteer for %s. Your commitment helps make Congregation Shaarei Kodesh a vibrant and caring community.', 'csk-volunteer' ),
            '<strong>' . esc_html( $opportunity->title ) . '</strong>'
        ) . '</p>';

        // Details box
        $body .= '<div style="background-color:#F8F9FA;padding:20px;margin:20px 0;border-left:4px solid #D4AF37;border-radius:4px;">';
        $body .= '<h2 style="margin-top:0;color:#1B4F72;font-size:18px;">'
            . esc_html__( 'Opportunity Details', 'csk-volunteer' )
            . '</h2>';
        $body .= '<p><strong>' . esc_html__( 'What:', 'csk-volunteer' ) . '</strong> '
            . esc_html( $opportunity->title ) . '</p>';

        if ( $opportunity->start_datetime ) {
            $body .= '<p><strong>' . esc_html__( 'When:', 'csk-volunteer' ) . '</strong> '
                . esc_html( date_i18n( 'l, F j, Y \a\t g:i A', strtotime( $opportunity->start_datetime ) ) )
                . '</p>';
        }

        if ( $opportunity->location ) {
            $body .= '<p><strong>' . esc_html__( 'Where:', 'csk-volunteer' ) . '</strong> '
                . esc_html( $opportunity->location ) . '</p>';
        }

        $body .= '<p><strong>' . esc_html__( 'Contact:', 'csk-volunteer' ) . '</strong> '
            . esc_html( $opportunity->contact_name ) . '<br>';
        $body .= esc_html__( 'Email:', 'csk-volunteer' ) . ' <a href="mailto:'
            . esc_attr( $opportunity->contact_email ) . '" style="color:#1B4F72;">'
            . esc_html( $opportunity->contact_email ) . '</a>';

        if ( $opportunity->contact_phone ) {
            $body .= '<br>' . esc_html__( 'Phone:', 'csk-volunteer' ) . ' '
                . esc_html( $opportunity->contact_phone );
        }

        $body .= '</p></div>';

        // Notes & skills
        if ( $signup->availability_notes ) {
            $body .= '<p><strong>' . esc_html__( 'Your Notes:', 'csk-volunteer' ) . '</strong><br>'
                . nl2br( esc_html( $signup->availability_notes ) ) . '</p>';
        }

        if ( $signup->special_skills ) {
            $body .= '<p><strong>' . esc_html__( 'Skills you mentioned:', 'csk-volunteer' ) . '</strong> '
                . esc_html( $signup->special_skills ) . '</p>';
        }

        // Calendar link
        if ( $opportunity->start_datetime ) {
            $ics_url = site_url( "?csk_ics=signup&id={$signup_id}" );
            $body .= '<p style="margin-top:30px;">'
                . '<a href="' . esc_url( $ics_url ) . '" style="background-color:#1B4F72;color:#ffffff;padding:12px 24px;text-decoration:none;border-radius:4px;display:inline-block;font-weight:600;">'
                . esc_html__( 'Add to Calendar', 'csk-volunteer' )
                . '</a></p>';
        }

        $body .= '<p style="margin-top:30px;padding-top:20px;border-top:1px solid #ddd;color:#666;">'
            . sprintf(
                /* translators: %s: contact person name */
                esc_html__( 'If you need to cancel or have questions, please contact %s.', 'csk-volunteer' ),
                esc_html( $opportunity->contact_name )
            ) . '</p>';

        $body .= self::get_footer();

        return self::send( $to, $subject, $body );
    }

    /* ------------------------------------------------------------------
     * Coordinator Notification — New Signup
     * ----------------------------------------------------------------*/

    /**
     * Notify the opportunity coordinator about a new volunteer signup
     *
     * @since  1.0.0
     * @param  object $opportunity Opportunity row.
     * @param  array  $signup_data Signup form data.
     * @return bool
     */
    public static function send_coordinator_notification( $opportunity, $signup_data ) {
        $to      = $opportunity->contact_email;
        $subject = sprintf(
            /* translators: %s: opportunity title */
            __( 'New Volunteer Signup: %s', 'csk-volunteer' ),
            $opportunity->title
        );

        $body = self::get_header();

        $body .= '<h1 style="color:#1B4F72;margin-bottom:20px;font-size:24px;">'
            . esc_html__( 'New Volunteer Signup', 'csk-volunteer' )
            . '</h1>';

        $body .= '<p>' . esc_html__( 'Good news! Someone has signed up for your volunteer opportunity.', 'csk-volunteer' ) . '</p>';

        // Volunteer info
        $body .= '<div style="background-color:#F8F9FA;padding:20px;margin:20px 0;border-radius:4px;">';
        $body .= '<h2 style="margin-top:0;color:#1B4F72;font-size:18px;">'
            . esc_html__( 'Volunteer Information', 'csk-volunteer' )
            . '</h2>';
        $body .= '<p><strong>' . esc_html__( 'Name:', 'csk-volunteer' ) . '</strong> '
            . esc_html( $signup_data['full_name'] ) . '</p>';
        $body .= '<p><strong>' . esc_html__( 'Email:', 'csk-volunteer' ) . '</strong> '
            . '<a href="mailto:' . esc_attr( $signup_data['email'] ) . '" style="color:#1B4F72;">'
            . esc_html( $signup_data['email'] ) . '</a></p>';

        if ( ! empty( $signup_data['phone'] ) ) {
            $body .= '<p><strong>' . esc_html__( 'Phone:', 'csk-volunteer' ) . '</strong> '
                . esc_html( $signup_data['phone'] ) . '</p>';
        }

        $body .= '<p><strong>' . esc_html__( 'Preferred Contact:', 'csk-volunteer' ) . '</strong> '
            . esc_html( ucfirst( $signup_data['preferred_contact'] ?? 'email' ) ) . '</p>';
        $body .= '</div>';

        if ( ! empty( $signup_data['availability_notes'] ) ) {
            $body .= '<p><strong>' . esc_html__( 'Availability Notes:', 'csk-volunteer' ) . '</strong><br>'
                . nl2br( esc_html( $signup_data['availability_notes'] ) ) . '</p>';
        }

        if ( ! empty( $signup_data['special_skills'] ) ) {
            $body .= '<p><strong>' . esc_html__( 'Special Skills:', 'csk-volunteer' ) . '</strong><br>'
                . nl2br( esc_html( $signup_data['special_skills'] ) ) . '</p>';
        }

        $current_count = (int) $opportunity->volunteers_signed_up + 1;
        $body .= '<p><strong>' . esc_html__( 'Opportunity:', 'csk-volunteer' ) . '</strong> '
            . esc_html( $opportunity->title ) . '</p>';
        $body .= '<p><strong>' . esc_html__( 'Current Signups:', 'csk-volunteer' ) . '</strong> '
            . $current_count . ' ' . esc_html__( 'of', 'csk-volunteer' ) . ' '
            . $opportunity->volunteers_needed . '</p>';

        // Admin link
        $admin_url = admin_url( 'admin.php?page=csk-volunteer-opportunities&opportunity=' . $opportunity->id );
        $body .= '<p style="margin-top:30px;">'
            . '<a href="' . esc_url( $admin_url ) . '" style="background-color:#1B4F72;color:#ffffff;padding:12px 24px;text-decoration:none;border-radius:4px;display:inline-block;font-weight:600;">'
            . esc_html__( 'View All Signups', 'csk-volunteer' )
            . '</a></p>';

        $body .= self::get_footer();

        return self::send( $to, $subject, $body );
    }

    /* ------------------------------------------------------------------
     * Support Request Notification
     * ----------------------------------------------------------------*/

    /**
     * Notify the appropriate committee about a new support request
     *
     * @since  1.0.0
     * @param  int   $request_id Request row ID.
     * @param  array $data       Request form data.
     * @return bool
     */
    public static function send_support_request_notification( $request_id, $data ) {
        // Determine recipient based on privacy level
        $to = get_option( 'csk_sunshine_committee_email', get_option( 'admin_email' ) );

        if ( 'specific-committee' === ( $data['privacy_level'] ?? '' ) && ! empty( $data['specific_committee'] ) ) {
            $committee_email = get_option( 'csk_committee_email_' . sanitize_title( $data['specific_committee'] ) );
            if ( $committee_email ) {
                $to = $committee_email;
            }
        }

        $subject = sprintf(
            /* translators: %s: support type */
            __( '[CSK] New Support Request: %s', 'csk-volunteer' ),
            ucfirst( $data['support_type'] )
        );

        $body = self::get_header();

        // Urgency banner
        if ( 'urgent' === ( $data['urgency'] ?? '' ) ) {
            $body .= '<div style="background-color:#E74C3C;color:#ffffff;padding:12px 20px;border-radius:4px;margin-bottom:20px;font-weight:600;text-align:center;">'
                . esc_html__( 'URGENT REQUEST', 'csk-volunteer' )
                . '</div>';
        }

        $body .= '<h1 style="color:#1B4F72;margin-bottom:20px;font-size:24px;">'
            . esc_html__( 'New Support Request', 'csk-volunteer' )
            . '</h1>';

        $body .= '<p>' . esc_html__( 'A community member has requested support. Please review the details below and coordinate a response.', 'csk-volunteer' ) . '</p>';

        // Request details
        $body .= '<div style="background-color:#F8F9FA;padding:20px;margin:20px 0;border-radius:4px;">';
        $body .= '<p><strong>' . esc_html__( 'From:', 'csk-volunteer' ) . '</strong> '
            . esc_html( $data['requestor_name'] ) . '</p>';
        $body .= '<p><strong>' . esc_html__( 'Type of Support:', 'csk-volunteer' ) . '</strong> '
            . esc_html( ucfirst( $data['support_type'] ) );
        if ( 'other' === $data['support_type'] && ! empty( $data['support_type_other'] ) ) {
            $body .= ' — ' . esc_html( $data['support_type_other'] );
        }
        $body .= '</p>';
        $body .= '<p><strong>' . esc_html__( 'Urgency:', 'csk-volunteer' ) . '</strong> '
            . esc_html( ucfirst( $data['urgency'] ?? 'routine' ) ) . '</p>';
        $body .= '<p><strong>' . esc_html__( 'Duration:', 'csk-volunteer' ) . '</strong> '
            . esc_html( ucfirst( str_replace( '-', ' ', $data['duration'] ?? '' ) ) ) . '</p>';
        $body .= '<p><strong>' . esc_html__( 'Privacy:', 'csk-volunteer' ) . '</strong> '
            . esc_html( ucfirst( str_replace( '-', ' ', $data['privacy_level'] ?? 'sunshine-only' ) ) ) . '</p>';
        $body .= '</div>';

        $body .= '<p><strong>' . esc_html__( 'Details:', 'csk-volunteer' ) . '</strong></p>';
        $body .= '<div style="background-color:#fff;padding:15px;border:1px solid #ddd;border-radius:4px;">'
            . nl2br( esc_html( $data['details'] ) )
            . '</div>';

        if ( ! empty( $data['best_times'] ) ) {
            $body .= '<p><strong>' . esc_html__( 'Best Times:', 'csk-volunteer' ) . '</strong> '
                . esc_html( $data['best_times'] ) . '</p>';
        }

        $body .= '<p><strong>' . esc_html__( 'Contact:', 'csk-volunteer' ) . '</strong> '
            . esc_html( $data['requestor_email'] );
        if ( ! empty( $data['requestor_phone'] ) ) {
            $body .= ' | ' . esc_html( $data['requestor_phone'] );
        }
        $body .= ' (' . esc_html( ucfirst( $data['preferred_contact'] ?? 'email' ) ) . ')</p>';

        // Admin link
        $admin_url = admin_url( 'admin.php?page=csk-support-requests&request=' . $request_id );
        $body .= '<p style="margin-top:30px;">'
            . '<a href="' . esc_url( $admin_url ) . '" style="background-color:#27AE60;color:#ffffff;padding:12px 24px;text-decoration:none;border-radius:4px;display:inline-block;font-weight:600;">'
            . esc_html__( 'Manage Request', 'csk-volunteer' )
            . '</a></p>';

        $body .= self::get_footer();

        return self::send( $to, $subject, $body );
    }

    /* ------------------------------------------------------------------
     * New Opportunity Notification
     * ----------------------------------------------------------------*/

    /**
     * Notify a subscriber about a new opportunity matching their interests
     *
     * @since  1.0.0
     * @param  string $email       Subscriber email.
     * @param  object $opportunity Opportunity row.
     * @return bool
     */
    public static function send_new_opportunity_notification( $email, $opportunity ) {
        $subject = sprintf(
            /* translators: %s: opportunity title */
            __( 'New Volunteer Opportunity: %s', 'csk-volunteer' ),
            $opportunity->title
        );

        $body = self::get_header();

        $body .= '<h1 style="color:#1B4F72;margin-bottom:20px;font-size:24px;">'
            . esc_html__( 'New Volunteer Opportunity', 'csk-volunteer' )
            . '</h1>';

        $body .= '<p>' . esc_html__( 'A new volunteer opportunity matching your interests has been posted!', 'csk-volunteer' ) . '</p>';

        $body .= '<div style="background-color:#F8F9FA;padding:20px;margin:20px 0;border-left:4px solid #27AE60;border-radius:4px;">';
        $body .= '<h2 style="margin-top:0;color:#1B4F72;font-size:18px;">'
            . esc_html( $opportunity->title ) . '</h2>';
        $body .= '<p style="color:#444;">' . esc_html( $opportunity->short_description ) . '</p>';

        if ( $opportunity->start_datetime ) {
            $body .= '<p><strong>' . esc_html__( 'When:', 'csk-volunteer' ) . '</strong> '
                . esc_html( date_i18n( 'l, F j, Y \a\t g:i A', strtotime( $opportunity->start_datetime ) ) )
                . '</p>';
        }

        if ( $opportunity->location ) {
            $body .= '<p><strong>' . esc_html__( 'Where:', 'csk-volunteer' ) . '</strong> '
                . esc_html( $opportunity->location ) . '</p>';
        }

        $body .= '<p><strong>' . esc_html__( 'Committee:', 'csk-volunteer' ) . '</strong> '
            . esc_html( $opportunity->committee ) . '</p>';

        $spots = max( 0, (int) $opportunity->volunteers_needed - (int) $opportunity->volunteers_signed_up );
        $body .= '<p><strong>' . esc_html__( 'Spots Available:', 'csk-volunteer' ) . '</strong> '
            . $spots . ' ' . esc_html__( 'of', 'csk-volunteer' ) . ' ' . $opportunity->volunteers_needed . '</p>';

        $body .= '</div>';

        // Sign up button
        $signup_url = site_url( 'volunteer-opportunities/?signup=' . $opportunity->id );
        $body .= '<p style="margin-top:20px;">'
            . '<a href="' . esc_url( $signup_url ) . '" style="background-color:#27AE60;color:#ffffff;padding:14px 28px;text-decoration:none;border-radius:4px;display:inline-block;font-weight:600;font-size:16px;">'
            . esc_html__( 'Sign Up Now', 'csk-volunteer' )
            . '</a></p>';

        // Preferences link
        $prefs_url = site_url( 'volunteer-preferences' );
        $body .= '<p style="margin-top:30px;font-size:13px;color:#888;">'
            . sprintf(
                /* translators: %s: preferences page URL */
                esc_html__( 'You received this because you opted in for immediate notifications. %s', 'csk-volunteer' ),
                '<a href="' . esc_url( $prefs_url ) . '" style="color:#1B4F72;">'
                . esc_html__( 'Update your preferences', 'csk-volunteer' ) . '</a>'
            ) . '</p>';

        $body .= self::get_footer();

        return self::send( $email, $subject, $body );
    }

    /* ------------------------------------------------------------------
     * Digest / Newsletter
     * ----------------------------------------------------------------*/

    /**
     * Send daily digest to subscribers who opted for daily updates
     *
     * @since 1.0.0
     */
    public static function send_daily_digest() {
        global $wpdb;
        $prefs_table = $wpdb->prefix . 'csk_volunteer_preferences';
        $opps_table  = $wpdb->prefix . 'csk_volunteer_opportunities';

        // Get daily subscribers
        $subscribers = $wpdb->get_results(
            "SELECT email, committee_interests FROM {$prefs_table} WHERE email_frequency = 'daily'"
        );

        if ( empty( $subscribers ) ) {
            return;
        }

        // Get opportunities created or updated in last 24 hours
        $recent = $wpdb->get_results( $wpdb->prepare(
            "SELECT * FROM {$opps_table} WHERE status = 'active' AND updated_at >= %s ORDER BY is_urgent DESC, start_datetime ASC",
            gmdate( 'Y-m-d H:i:s', strtotime( '-24 hours' ) )
        ) );

        if ( empty( $recent ) ) {
            return;
        }

        foreach ( $subscribers as $sub ) {
            self::send_digest_email( $sub->email, $recent, __( 'Daily Volunteer Digest', 'csk-volunteer' ) );
        }
    }

    /**
     * Send weekly newsletter to subscribers
     *
     * @since 1.0.0
     */
    public static function send_weekly_newsletter() {
        global $wpdb;
        $prefs_table = $wpdb->prefix . 'csk_volunteer_preferences';
        $opps_table  = $wpdb->prefix . 'csk_volunteer_opportunities';

        $subscribers = $wpdb->get_results(
            "SELECT email FROM {$prefs_table} WHERE email_frequency = 'weekly' OR newsletter_subscribed = 1"
        );

        if ( empty( $subscribers ) ) {
            return;
        }

        // Get all active opportunities
        $active = $wpdb->get_results(
            "SELECT * FROM {$opps_table} WHERE status = 'active' ORDER BY is_urgent DESC, start_datetime ASC LIMIT 20"
        );

        if ( empty( $active ) ) {
            return;
        }

        foreach ( $subscribers as $sub ) {
            self::send_digest_email( $sub->email, $active, __( 'Weekly Volunteer Roundup', 'csk-volunteer' ) );
        }
    }

    /**
     * Send a digest-style email listing multiple opportunities
     *
     * @since  1.0.0
     * @param  string $to            Recipient email.
     * @param  array  $opportunities Array of opportunity rows.
     * @param  string $title         Email title.
     * @return bool
     */
    private static function send_digest_email( $to, $opportunities, $title ) {
        $subject = sprintf(
            /* translators: %s: digest title */
            __( '%s — Congregation Shaarei Kodesh', 'csk-volunteer' ),
            $title
        );

        $body = self::get_header();

        $body .= '<h1 style="color:#1B4F72;margin-bottom:20px;font-size:24px;">'
            . esc_html( $title ) . '</h1>';
        $body .= '<p>' . esc_html__( 'Here are the latest volunteer opportunities at CSK:', 'csk-volunteer' ) . '</p>';

        foreach ( $opportunities as $opp ) {
            $spots = max( 0, (int) $opp->volunteers_needed - (int) $opp->volunteers_signed_up );
            $urgent_badge = $opp->is_urgent
                ? ' <span style="background-color:#E74C3C;color:#fff;padding:2px 8px;border-radius:3px;font-size:12px;font-weight:600;">'
                  . esc_html__( 'URGENT', 'csk-volunteer' ) . '</span>'
                : '';

            $body .= '<div style="border:1px solid #e0e0e0;border-radius:8px;padding:16px;margin-bottom:16px;">';
            $body .= '<p style="margin:0 0 4px;"><span style="background-color:#1B4F72;color:#fff;padding:2px 10px;border-radius:3px;font-size:12px;">'
                . esc_html( $opp->committee ) . '</span>' . $urgent_badge . '</p>';
            $body .= '<h3 style="margin:8px 0 4px;color:#1B4F72;">' . esc_html( $opp->title ) . '</h3>';
            $body .= '<p style="margin:0 0 8px;color:#555;">' . esc_html( $opp->short_description ) . '</p>';
            $body .= '<p style="margin:0;font-size:14px;color:#888;">';
            if ( $opp->start_datetime ) {
                $body .= esc_html( date_i18n( 'M j, Y', strtotime( $opp->start_datetime ) ) ) . ' &middot; ';
            }
            $body .= $spots . ' ' . esc_html__( 'spots remaining', 'csk-volunteer' );
            $body .= '</p>';
            $body .= '</div>';
        }

        // View all link
        $all_url = site_url( 'volunteer-opportunities' );
        $body .= '<p style="text-align:center;margin-top:30px;">'
            . '<a href="' . esc_url( $all_url ) . '" style="background-color:#D4AF37;color:#1B4F72;padding:14px 28px;text-decoration:none;border-radius:4px;display:inline-block;font-weight:600;">'
            . esc_html__( 'View All Opportunities', 'csk-volunteer' )
            . '</a></p>';

        $body .= self::get_footer();

        return self::send( $to, $subject, $body );
    }

    /* ------------------------------------------------------------------
     * Thank-You Email (Automated post-event)
     * ----------------------------------------------------------------*/

    /**
     * Send a thank-you email to a volunteer after completing an opportunity
     *
     * @since  1.0.0
     * @param  object $signup      Signup row.
     * @param  object $opportunity Opportunity row.
     * @return bool
     */
    public static function send_thank_you( $signup, $opportunity ) {
        $subject = sprintf(
            /* translators: %s: opportunity title */
            __( 'Thank You! — %s', 'csk-volunteer' ),
            $opportunity->title
        );

        $body = self::get_header();

        $body .= '<h1 style="color:#1B4F72;margin-bottom:20px;font-size:24px;">'
            . esc_html__( 'Thank You for Making a Difference!', 'csk-volunteer' )
            . '</h1>';

        $body .= '<p>' . sprintf(
            /* translators: %s: volunteer name */
            esc_html__( 'Dear %s,', 'csk-volunteer' ),
            esc_html( $signup->full_name )
        ) . '</p>';

        $body .= '<p>' . sprintf(
            /* translators: %s: opportunity title */
            esc_html__( 'Thank you for volunteering your time for %s. Your generosity and dedication strengthen our community in ways both big and small.', 'csk-volunteer' ),
            '<strong>' . esc_html( $opportunity->title ) . '</strong>'
        ) . '</p>';

        if ( $signup->hours_completed > 0 ) {
            $body .= '<div style="background-color:#F8F9FA;padding:20px;margin:20px 0;border-left:4px solid #D4AF37;border-radius:4px;text-align:center;">';
            $body .= '<p style="font-size:36px;font-weight:700;color:#D4AF37;margin:0;">'
                . number_format( (float) $signup->hours_completed, 1 ) . '</p>';
            $body .= '<p style="font-size:14px;color:#666;margin:4px 0 0;">'
                . esc_html__( 'volunteer hours logged', 'csk-volunteer' ) . '</p>';
            $body .= '</div>';
        }

        // Browse more opportunities
        $browse_url = site_url( 'volunteer-opportunities' );
        $body .= '<p style="margin-top:30px;">'
            . '<a href="' . esc_url( $browse_url ) . '" style="background-color:#27AE60;color:#ffffff;padding:12px 24px;text-decoration:none;border-radius:4px;display:inline-block;font-weight:600;">'
            . esc_html__( 'Browse More Opportunities', 'csk-volunteer' )
            . '</a></p>';

        $body .= self::get_footer();

        return self::send( $signup->email, $subject, $body );
    }

    /* ------------------------------------------------------------------
     * Milestone Recognition
     * ----------------------------------------------------------------*/

    /**
     * Send a milestone recognition email when a volunteer reaches an
     * hours milestone (10, 25, 50, 100)
     *
     * @since  1.0.0
     * @param  string $email       Volunteer email.
     * @param  string $name        Volunteer name.
     * @param  float  $total_hours Total hours accumulated.
     * @return bool|void            False if not a milestone.
     */
    public static function send_milestone_recognition( $email, $name, $total_hours ) {
        $milestones = array( 10, 25, 50, 100, 250, 500 );
        $hit        = null;

        foreach ( $milestones as $m ) {
            if ( $total_hours >= $m && $total_hours < $m + 5 ) {
                $hit = $m;
                break;
            }
        }

        if ( ! $hit ) {
            return false;
        }

        $subject = sprintf(
            /* translators: 1: milestone hours, 2: volunteer name */
            __( 'Mazal Tov! You\'ve reached %1$d volunteer hours, %2$s!', 'csk-volunteer' ),
            $hit,
            $name
        );

        $body = self::get_header();

        $body .= '<div style="text-align:center;margin:30px 0;">';
        $body .= '<p style="font-size:48px;margin:0;">&#127942;</p>';
        $body .= '<h1 style="color:#D4AF37;margin:10px 0;font-size:28px;">'
            . esc_html__( 'Milestone Achievement!', 'csk-volunteer' )
            . '</h1>';
        $body .= '<p style="font-size:20px;color:#1B4F72;font-weight:600;">'
            . sprintf(
                /* translators: %d: milestone hours */
                esc_html__( '%d Volunteer Hours', 'csk-volunteer' ),
                $hit
            ) . '</p>';
        $body .= '</div>';

        $body .= '<p>' . sprintf(
            /* translators: 1: volunteer name, 2: milestone hours */
            esc_html__( 'Dear %1$s, you have generously given %2$d hours of your time to our community. Your dedication is truly remarkable and deeply appreciated.', 'csk-volunteer' ),
            esc_html( $name ),
            $hit
        ) . '</p>';

        $body .= '<p>' . esc_html__( 'Thank you for being such an important part of Congregation Shaarei Kodesh. Your volunteer spirit embodies the best of our community.', 'csk-volunteer' ) . '</p>';

        $body .= self::get_footer();

        return self::send( $email, $subject, $body );
    }

    /* ------------------------------------------------------------------
     * Template Parts
     * ----------------------------------------------------------------*/

    /**
     * Get the standard email header HTML
     *
     * @since  1.0.0
     * @return string
     */
    private static function get_header() {
        $logo_url = get_option( 'csk_email_logo_url', '' );

        $html  = '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">';
        $html .= '<style>body{margin:0;padding:0;}a{color:#1B4F72;}</style></head>';
        $html .= '<body style="font-family:-apple-system,BlinkMacSystemFont,\'Segoe UI\',Roboto,Oxygen,sans-serif;line-height:1.6;color:#333;background-color:#f5f5f5;margin:0;padding:0;">';
        $html .= '<div style="max-width:600px;margin:0 auto;padding:20px;">';
        $html .= '<div style="background-color:#ffffff;border-radius:8px;overflow:hidden;box-shadow:0 2px 8px rgba(0,0,0,0.08);">';

        // Header bar
        $html .= '<div style="background-color:#1B4F72;padding:24px;text-align:center;">';
        if ( $logo_url ) {
            $html .= '<img src="' . esc_url( $logo_url ) . '" alt="CSK Logo" style="max-width:180px;margin-bottom:8px;">';
        } else {
            $html .= '<h2 style="color:#D4AF37;margin:0;font-size:20px;">Congregation Shaarei Kodesh</h2>';
            $html .= '<p style="color:#ffffff;margin:4px 0 0;font-size:13px;">Volunteer System</p>';
        }
        $html .= '</div>';

        // Content area
        $html .= '<div style="padding:30px;">';

        return $html;
    }

    /**
     * Get the standard email footer HTML
     *
     * @since  1.0.0
     * @return string
     */
    private static function get_footer() {
        $prefs_url = site_url( 'volunteer-preferences' );

        $html  = '</div>'; // close content
        $html .= '<div style="background-color:#F8F9FA;padding:20px 30px;border-top:2px solid #D4AF37;text-align:center;font-size:13px;color:#666;">';
        $html .= '<p style="margin:0 0 8px;"><strong>Congregation Shaarei Kodesh</strong></p>';
        $html .= '<p style="margin:0 0 8px;">19785-4 Hampton Drive, Boca Raton, FL 33434-2839</p>';
        $html .= '<p style="margin:0 0 8px;">Phone: (561) 852-6555 | Email: <a href="mailto:office@shaareikodesh.org" style="color:#1B4F72;">office@shaareikodesh.org</a></p>';
        $html .= '<p style="margin:16px 0 0;font-size:12px;color:#999;">';
        $html .= esc_html__( 'You are receiving this email because you are connected to the CSK volunteer system.', 'csk-volunteer' ) . '<br>';
        $html .= '<a href="' . esc_url( $prefs_url ) . '" style="color:#1B4F72;">'
            . esc_html__( 'Update your email preferences', 'csk-volunteer' ) . '</a>';
        $html .= '</p>';
        $html .= '</div>'; // close footer
        $html .= '</div>'; // close card
        $html .= '</div>'; // close wrapper
        $html .= '</body></html>';

        return $html;
    }

    /* ------------------------------------------------------------------
     * Send Helper
     * ----------------------------------------------------------------*/

    /**
     * Send an HTML email via wp_mail()
     *
     * @since  1.0.0
     * @param  string $to      Recipient.
     * @param  string $subject Subject.
     * @param  string $body    HTML body.
     * @return bool
     */
    private static function send( $to, $subject, $body ) {
        $headers = array(
            'Content-Type: text/html; charset=UTF-8',
            'From: Congregation Shaarei Kodesh <' . get_option( 'admin_email' ) . '>',
        );

        $sent = wp_mail( $to, $subject, $body, $headers );

        if ( ! $sent ) {
            error_log( sprintf(
                '[CSK Volunteer] Failed to send email to %s: %s',
                $to,
                $subject
            ) );
        }

        return $sent;
    }
}
