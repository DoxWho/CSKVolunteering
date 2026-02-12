<?php
/**
 * CSK Volunteer REST API Class
 *
 * Registers and handles all custom REST API endpoints under the csk/v1 namespace.
 * Provides CRUD for opportunities, signups, support requests, preferences, and templates.
 *
 * @package CSK_Volunteer
 * @since   1.0.0
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class CSK_Volunteer_API {

    /**
     * REST namespace
     *
     * @var string
     */
    const NAMESPACE = 'csk/v1';

    /**
     * Database handler
     *
     * @var CSK_Volunteer_DB
     */
    private $db;

    /**
     * Constructor
     *
     * @since 1.0.0
     */
    public function __construct() {
        $this->db = new CSK_Volunteer_DB();
    }

    /**
     * Register all REST API routes
     *
     * @since 1.0.0
     */
    public function register_routes() {

        /* ---------------------------------------------------------------
         * OPPORTUNITIES
         * -------------------------------------------------------------*/

        // GET /opportunities — list with filters
        register_rest_route( self::NAMESPACE, '/opportunities', array(
            'methods'             => 'GET',
            'callback'            => array( $this, 'get_opportunities' ),
            'permission_callback' => '__return_true',
            'args'                => $this->get_opportunity_query_args(),
        ) );

        // POST /opportunities — create (admin)
        register_rest_route( self::NAMESPACE, '/opportunities', array(
            'methods'             => 'POST',
            'callback'            => array( $this, 'create_opportunity' ),
            'permission_callback' => array( $this, 'check_admin_permission' ),
            'args'                => $this->get_opportunity_write_args(),
        ) );

        // GET /opportunities/{id} — single
        register_rest_route( self::NAMESPACE, '/opportunities/(?P<id>\d+)', array(
            'methods'             => 'GET',
            'callback'            => array( $this, 'get_opportunity' ),
            'permission_callback' => '__return_true',
            'args'                => array(
                'id' => array(
                    'required'          => true,
                    'type'              => 'integer',
                    'sanitize_callback' => 'absint',
                ),
            ),
        ) );

        // PUT /opportunities/{id} — update (admin)
        register_rest_route( self::NAMESPACE, '/opportunities/(?P<id>\d+)', array(
            'methods'             => 'PUT',
            'callback'            => array( $this, 'update_opportunity' ),
            'permission_callback' => array( $this, 'check_admin_permission' ),
            'args'                => $this->get_opportunity_write_args(),
        ) );

        // DELETE /opportunities/{id} — archive or hard-delete (admin)
        register_rest_route( self::NAMESPACE, '/opportunities/(?P<id>\d+)', array(
            'methods'             => 'DELETE',
            'callback'            => array( $this, 'delete_opportunity' ),
            'permission_callback' => array( $this, 'check_admin_permission' ),
            'args'                => array(
                'id'   => array( 'required' => true, 'type' => 'integer', 'sanitize_callback' => 'absint' ),
                'hard' => array( 'required' => false, 'type' => 'boolean', 'default' => false ),
            ),
        ) );

        // POST /opportunities/{id}/duplicate — duplicate (admin)
        register_rest_route( self::NAMESPACE, '/opportunities/(?P<id>\d+)/duplicate', array(
            'methods'             => 'POST',
            'callback'            => array( $this, 'duplicate_opportunity' ),
            'permission_callback' => array( $this, 'check_admin_permission' ),
        ) );

        /* ---------------------------------------------------------------
         * SIGNUPS
         * -------------------------------------------------------------*/

        // POST /opportunities/{id}/signup — sign up
        register_rest_route( self::NAMESPACE, '/opportunities/(?P<id>\d+)/signup', array(
            'methods'             => 'POST',
            'callback'            => array( $this, 'signup_volunteer' ),
            'permission_callback' => '__return_true',
            'args'                => $this->get_signup_args(),
        ) );

        // GET /opportunities/{id}/signups — list signups (admin)
        register_rest_route( self::NAMESPACE, '/opportunities/(?P<id>\d+)/signups', array(
            'methods'             => 'GET',
            'callback'            => array( $this, 'get_signups' ),
            'permission_callback' => array( $this, 'check_admin_permission' ),
        ) );

        // DELETE /signups/{id} — cancel signup
        register_rest_route( self::NAMESPACE, '/signups/(?P<id>\d+)', array(
            'methods'             => 'DELETE',
            'callback'            => array( $this, 'cancel_signup' ),
            'permission_callback' => '__return_true',
        ) );

        // PUT /signups/{id}/complete — mark completed with hours (admin)
        register_rest_route( self::NAMESPACE, '/signups/(?P<id>\d+)/complete', array(
            'methods'             => 'PUT',
            'callback'            => array( $this, 'complete_signup' ),
            'permission_callback' => array( $this, 'check_admin_permission' ),
            'args'                => array(
                'hours_completed' => array( 'required' => false, 'type' => 'number', 'default' => 0 ),
            ),
        ) );

        // GET /opportunities/{id}/signups/export — CSV export (admin)
        register_rest_route( self::NAMESPACE, '/opportunities/(?P<id>\d+)/signups/export', array(
            'methods'             => 'GET',
            'callback'            => array( $this, 'export_signups' ),
            'permission_callback' => array( $this, 'check_admin_permission' ),
        ) );

        /* ---------------------------------------------------------------
         * SUPPORT REQUESTS
         * -------------------------------------------------------------*/

        // POST /support-requests — create
        register_rest_route( self::NAMESPACE, '/support-requests', array(
            'methods'             => 'POST',
            'callback'            => array( $this, 'create_support_request' ),
            'permission_callback' => '__return_true',
            'args'                => $this->get_support_request_args(),
        ) );

        // GET /support-requests — list (admin)
        register_rest_route( self::NAMESPACE, '/support-requests', array(
            'methods'             => 'GET',
            'callback'            => array( $this, 'get_support_requests' ),
            'permission_callback' => array( $this, 'check_admin_permission' ),
        ) );

        // PUT /support-requests/{id} — update (admin)
        register_rest_route( self::NAMESPACE, '/support-requests/(?P<id>\d+)', array(
            'methods'             => 'PUT',
            'callback'            => array( $this, 'update_support_request' ),
            'permission_callback' => array( $this, 'check_admin_permission' ),
        ) );

        /* ---------------------------------------------------------------
         * PREFERENCES
         * -------------------------------------------------------------*/

        // GET /preferences — get current user's prefs
        register_rest_route( self::NAMESPACE, '/preferences', array(
            'methods'             => 'GET',
            'callback'            => array( $this, 'get_preferences' ),
            'permission_callback' => '__return_true',
        ) );

        // POST /preferences — save
        register_rest_route( self::NAMESPACE, '/preferences', array(
            'methods'             => 'POST',
            'callback'            => array( $this, 'save_preferences' ),
            'permission_callback' => '__return_true',
        ) );

        /* ---------------------------------------------------------------
         * TEMPLATES (admin)
         * -------------------------------------------------------------*/

        register_rest_route( self::NAMESPACE, '/templates', array(
            'methods'             => 'GET',
            'callback'            => array( $this, 'get_templates' ),
            'permission_callback' => array( $this, 'check_admin_permission' ),
        ) );

        register_rest_route( self::NAMESPACE, '/templates', array(
            'methods'             => 'POST',
            'callback'            => array( $this, 'save_template' ),
            'permission_callback' => array( $this, 'check_admin_permission' ),
        ) );

        register_rest_route( self::NAMESPACE, '/templates/(?P<id>\d+)', array(
            'methods'             => 'DELETE',
            'callback'            => array( $this, 'delete_template' ),
            'permission_callback' => array( $this, 'check_admin_permission' ),
        ) );

        register_rest_route( self::NAMESPACE, '/templates/(?P<id>\d+)/create-opportunity', array(
            'methods'             => 'POST',
            'callback'            => array( $this, 'create_from_template' ),
            'permission_callback' => array( $this, 'check_admin_permission' ),
        ) );

        /* ---------------------------------------------------------------
         * DASHBOARD / ANALYTICS (admin)
         * -------------------------------------------------------------*/

        register_rest_route( self::NAMESPACE, '/dashboard/stats', array(
            'methods'             => 'GET',
            'callback'            => array( $this, 'get_dashboard_stats' ),
            'permission_callback' => array( $this, 'check_admin_permission' ),
        ) );

        register_rest_route( self::NAMESPACE, '/volunteers/directory', array(
            'methods'             => 'GET',
            'callback'            => array( $this, 'get_volunteer_directory' ),
            'permission_callback' => array( $this, 'check_admin_permission' ),
        ) );

        /* ---------------------------------------------------------------
         * COMMITTEES
         * -------------------------------------------------------------*/

        register_rest_route( self::NAMESPACE, '/committees', array(
            'methods'             => 'GET',
            'callback'            => array( $this, 'get_committees' ),
            'permission_callback' => '__return_true',
        ) );
    }

    /* ==================================================================
     * PERMISSION CALLBACKS
     * ================================================================*/

    /**
     * Check if the current user is an admin or volunteer coordinator
     *
     * @since  1.0.0
     * @return bool
     */
    public function check_admin_permission() {
        return current_user_can( 'manage_options' ) || current_user_can( 'csk_manage_volunteers' );
    }

    /* ==================================================================
     * OPPORTUNITY ENDPOINTS
     * ================================================================*/

    /**
     * GET /opportunities
     *
     * @since  1.0.0
     * @param  WP_REST_Request $request
     * @return WP_REST_Response
     */
    public function get_opportunities( $request ) {
        $args = array(
            'committee'   => $request->get_param( 'committee' ),
            'type'        => $request->get_param( 'type' ),
            'status'      => $request->get_param( 'status' ) ?: 'active',
            'urgent_only' => (bool) $request->get_param( 'urgent_only' ),
            'time_of_day' => $request->get_param( 'time_of_day' ),
            'search'      => $request->get_param( 'search' ),
            'day_type'    => $request->get_param( 'day_type' ),
            'page'        => (int) $request->get_param( 'page' ) ?: 1,
            'per_page'    => (int) $request->get_param( 'per_page' ) ?: 20,
        );

        $result = $this->db->get_opportunities( $args );

        $items = array_map( array( $this, 'format_opportunity' ), $result['items'] );

        $response = new WP_REST_Response( $items );
        $response->header( 'X-WP-Total', $result['total'] );
        $response->header( 'X-WP-TotalPages', $result['pages'] );

        return $response;
    }

    /**
     * GET /opportunities/{id}
     *
     * @since  1.0.0
     * @param  WP_REST_Request $request
     * @return WP_REST_Response|WP_Error
     */
    public function get_opportunity( $request ) {
        $opp = $this->db->get_opportunity( $request->get_param( 'id' ) );

        if ( ! $opp ) {
            return new WP_Error( 'not_found', __( 'Opportunity not found.', 'csk-volunteer' ), array( 'status' => 404 ) );
        }

        $formatted = $this->format_opportunity( $opp, true );

        return new WP_REST_Response( $formatted );
    }

    /**
     * POST /opportunities
     *
     * @since  1.0.0
     * @param  WP_REST_Request $request
     * @return WP_REST_Response|WP_Error
     */
    public function create_opportunity( $request ) {
        $data = $this->extract_opportunity_data( $request );
        $data['created_by'] = get_current_user_id();

        $id = $this->db->insert_opportunity( $data );

        if ( ! $id ) {
            return new WP_Error( 'db_error', __( 'Failed to create opportunity.', 'csk-volunteer' ), array( 'status' => 500 ) );
        }

        // Notify interested volunteers
        $this->notify_interested_volunteers( $id );

        return new WP_REST_Response( array(
            'id'      => $id,
            'message' => __( 'Opportunity created successfully.', 'csk-volunteer' ),
        ), 201 );
    }

    /**
     * PUT /opportunities/{id}
     *
     * @since  1.0.0
     * @param  WP_REST_Request $request
     * @return WP_REST_Response|WP_Error
     */
    public function update_opportunity( $request ) {
        $id  = $request->get_param( 'id' );
        $opp = $this->db->get_opportunity( $id );

        if ( ! $opp ) {
            return new WP_Error( 'not_found', __( 'Opportunity not found.', 'csk-volunteer' ), array( 'status' => 404 ) );
        }

        $data    = $this->extract_opportunity_data( $request );
        $updated = $this->db->update_opportunity( $id, $data );

        if ( ! $updated ) {
            return new WP_Error( 'db_error', __( 'Failed to update opportunity.', 'csk-volunteer' ), array( 'status' => 500 ) );
        }

        return new WP_REST_Response( array(
            'id'      => $id,
            'message' => __( 'Opportunity updated successfully.', 'csk-volunteer' ),
        ) );
    }

    /**
     * DELETE /opportunities/{id}
     *
     * @since  1.0.0
     * @param  WP_REST_Request $request
     * @return WP_REST_Response|WP_Error
     */
    public function delete_opportunity( $request ) {
        $id   = $request->get_param( 'id' );
        $hard = (bool) $request->get_param( 'hard' );

        $deleted = $this->db->delete_opportunity( $id, $hard );

        if ( ! $deleted ) {
            return new WP_Error( 'db_error', __( 'Failed to delete opportunity.', 'csk-volunteer' ), array( 'status' => 500 ) );
        }

        return new WP_REST_Response( array(
            'message' => $hard
                ? __( 'Opportunity permanently deleted.', 'csk-volunteer' )
                : __( 'Opportunity archived successfully.', 'csk-volunteer' ),
        ) );
    }

    /**
     * POST /opportunities/{id}/duplicate
     *
     * @since  1.0.0
     * @param  WP_REST_Request $request
     * @return WP_REST_Response|WP_Error
     */
    public function duplicate_opportunity( $request ) {
        $id     = $request->get_param( 'id' );
        $new_id = $this->db->duplicate_opportunity( $id, $request->get_json_params() );

        if ( ! $new_id ) {
            return new WP_Error( 'db_error', __( 'Failed to duplicate opportunity.', 'csk-volunteer' ), array( 'status' => 500 ) );
        }

        return new WP_REST_Response( array(
            'id'      => $new_id,
            'message' => __( 'Opportunity duplicated successfully.', 'csk-volunteer' ),
        ), 201 );
    }

    /* ==================================================================
     * SIGNUP ENDPOINTS
     * ================================================================*/

    /**
     * POST /opportunities/{id}/signup
     *
     * @since  1.0.0
     * @param  WP_REST_Request $request
     * @return WP_REST_Response|WP_Error
     */
    public function signup_volunteer( $request ) {
        $opportunity_id = $request->get_param( 'id' );

        // Verify opportunity exists and is active
        $opp = $this->db->get_opportunity( $opportunity_id );

        if ( ! $opp || ! in_array( $opp->status, array( 'active' ), true ) ) {
            return new WP_Error(
                'not_available',
                __( 'This opportunity is not currently accepting signups.', 'csk-volunteer' ),
                array( 'status' => 400 )
            );
        }

        // Check capacity
        if ( (int) $opp->volunteers_signed_up >= (int) $opp->volunteers_needed ) {
            return new WP_Error(
                'full',
                __( 'This opportunity is already full. Thank you for your interest!', 'csk-volunteer' ),
                array( 'status' => 400 )
            );
        }

        $email = sanitize_email( $request->get_param( 'email' ) );

        // Duplicate check
        if ( $this->db->is_already_signed_up( $opportunity_id, $email ) ) {
            return new WP_Error(
                'duplicate',
                __( 'Looks like that email address is already signed up. If this is you, check your inbox for your confirmation.', 'csk-volunteer' ),
                array( 'status' => 400 )
            );
        }

        // Resolve member/user IDs
        $member_id  = null;
        $wp_user_id = null;
        if ( is_user_logged_in() ) {
            $current    = wp_get_current_user();
            $wp_user_id = $current->ID;
            $member_id  = get_user_meta( $current->ID, 'shulcloud_member_id', true ) ?: null;
        }

        $signup_data = array(
            'opportunity_id'    => $opportunity_id,
            'member_id'         => $member_id,
            'wp_user_id'        => $wp_user_id,
            'full_name'         => sanitize_text_field( $request->get_param( 'full_name' ) ),
            'email'             => $email,
            'phone'             => sanitize_text_field( $request->get_param( 'phone' ) ),
            'availability_notes' => sanitize_textarea_field( $request->get_param( 'availability_notes' ) ),
            'special_skills'    => sanitize_textarea_field( $request->get_param( 'special_skills' ) ),
            'preferred_contact' => sanitize_text_field( $request->get_param( 'preferred_contact' ) ) ?: 'email',
        );

        $signup_id = $this->db->insert_signup( $signup_data );

        if ( ! $signup_id ) {
            return new WP_Error( 'db_error', __( 'Failed to create signup. Please try again.', 'csk-volunteer' ), array( 'status' => 500 ) );
        }

        // Send confirmation email to volunteer
        CSK_Email_Templates::send_volunteer_confirmation( $signup_id, $opp );

        // Notify coordinator
        CSK_Email_Templates::send_coordinator_notification( $opp, $signup_data );

        return new WP_REST_Response( array(
            'success'   => true,
            'signup_id' => $signup_id,
            'message'   => __( 'Thank you for signing up! You\'re helping make CSK a vibrant community. We\'ve sent a confirmation to your email with all the details.', 'csk-volunteer' ),
        ), 201 );
    }

    /**
     * GET /opportunities/{id}/signups
     *
     * @since  1.0.0
     * @param  WP_REST_Request $request
     * @return WP_REST_Response
     */
    public function get_signups( $request ) {
        $signups = $this->db->get_signups(
            $request->get_param( 'id' ),
            $request->get_param( 'status' ) ?: ''
        );

        return new WP_REST_Response( $signups );
    }

    /**
     * DELETE /signups/{id}
     *
     * @since  1.0.0
     * @param  WP_REST_Request $request
     * @return WP_REST_Response|WP_Error
     */
    public function cancel_signup( $request ) {
        $cancelled = $this->db->cancel_signup( $request->get_param( 'id' ) );

        if ( ! $cancelled ) {
            return new WP_Error( 'not_found', __( 'Signup not found or already cancelled.', 'csk-volunteer' ), array( 'status' => 404 ) );
        }

        return new WP_REST_Response( array(
            'message' => __( 'Your signup has been cancelled. You can always sign up again later!', 'csk-volunteer' ),
        ) );
    }

    /**
     * PUT /signups/{id}/complete
     *
     * @since  1.0.0
     * @param  WP_REST_Request $request
     * @return WP_REST_Response
     */
    public function complete_signup( $request ) {
        $this->db->complete_signup(
            $request->get_param( 'id' ),
            (float) $request->get_param( 'hours_completed' )
        );

        return new WP_REST_Response( array(
            'message' => __( 'Signup marked as completed.', 'csk-volunteer' ),
        ) );
    }

    /**
     * GET /opportunities/{id}/signups/export
     *
     * Streams CSV content.
     *
     * @since  1.0.0
     * @param  WP_REST_Request $request
     * @return WP_REST_Response
     */
    public function export_signups( $request ) {
        $rows = $this->db->export_signups_csv( $request->get_param( 'id' ) );

        $output = '';
        foreach ( $rows as $row ) {
            $output .= implode( ',', array_map( function ( $cell ) {
                return '"' . str_replace( '"', '""', $cell ) . '"';
            }, $row ) ) . "\n";
        }

        $response = new WP_REST_Response( $output );
        $response->header( 'Content-Type', 'text/csv; charset=utf-8' );
        $response->header( 'Content-Disposition', 'attachment; filename="signups-export.csv"' );

        return $response;
    }

    /* ==================================================================
     * SUPPORT REQUEST ENDPOINTS
     * ================================================================*/

    /**
     * POST /support-requests
     *
     * @since  1.0.0
     * @param  WP_REST_Request $request
     * @return WP_REST_Response|WP_Error
     */
    public function create_support_request( $request ) {
        // Resolve member/user IDs
        $member_id  = null;
        $wp_user_id = null;
        if ( is_user_logged_in() ) {
            $current    = wp_get_current_user();
            $wp_user_id = $current->ID;
            $member_id  = get_user_meta( $current->ID, 'shulcloud_member_id', true ) ?: null;
        }

        $data = array(
            'requestor_member_id'  => $member_id,
            'requestor_wp_user_id' => $wp_user_id,
            'requestor_name'       => sanitize_text_field( $request->get_param( 'requestor_name' ) ),
            'requestor_email'      => sanitize_email( $request->get_param( 'requestor_email' ) ),
            'requestor_phone'      => sanitize_text_field( $request->get_param( 'requestor_phone' ) ),
            'support_type'         => sanitize_text_field( $request->get_param( 'support_type' ) ),
            'support_type_other'   => sanitize_text_field( $request->get_param( 'support_type_other' ) ),
            'urgency'              => sanitize_text_field( $request->get_param( 'urgency' ) ) ?: 'routine',
            'duration'             => sanitize_text_field( $request->get_param( 'duration' ) ),
            'privacy_level'        => sanitize_text_field( $request->get_param( 'privacy_level' ) ) ?: 'sunshine-only',
            'specific_committee'   => sanitize_text_field( $request->get_param( 'specific_committee' ) ),
            'details'              => sanitize_textarea_field( $request->get_param( 'details' ) ),
            'best_times'           => sanitize_textarea_field( $request->get_param( 'best_times' ) ),
            'preferred_contact'    => sanitize_text_field( $request->get_param( 'preferred_contact' ) ) ?: 'email',
        );

        $id = $this->db->insert_support_request( $data );

        if ( ! $id ) {
            return new WP_Error( 'db_error', __( 'Failed to submit request. Please try again.', 'csk-volunteer' ), array( 'status' => 500 ) );
        }

        // Notify the appropriate committee coordinator
        CSK_Email_Templates::send_support_request_notification( $id, $data );

        return new WP_REST_Response( array(
            'id'      => $id,
            'message' => __( 'Your request has been submitted. Our caring community will be in touch soon.', 'csk-volunteer' ),
        ), 201 );
    }

    /**
     * GET /support-requests
     *
     * @since  1.0.0
     * @param  WP_REST_Request $request
     * @return WP_REST_Response
     */
    public function get_support_requests( $request ) {
        $result = $this->db->get_support_requests( array(
            'status'       => $request->get_param( 'status' ),
            'urgency'      => $request->get_param( 'urgency' ),
            'support_type' => $request->get_param( 'support_type' ),
            'page'         => (int) $request->get_param( 'page' ) ?: 1,
            'per_page'     => (int) $request->get_param( 'per_page' ) ?: 20,
        ) );

        $response = new WP_REST_Response( $result['items'] );
        $response->header( 'X-WP-Total', $result['total'] );
        $response->header( 'X-WP-TotalPages', $result['pages'] );

        return $response;
    }

    /**
     * PUT /support-requests/{id}
     *
     * @since  1.0.0
     * @param  WP_REST_Request $request
     * @return WP_REST_Response|WP_Error
     */
    public function update_support_request( $request ) {
        $id   = $request->get_param( 'id' );
        $data = array();

        $allowed = array( 'status', 'assigned_to', 'admin_notes', 'fulfilled_at' );
        foreach ( $allowed as $field ) {
            $val = $request->get_param( $field );
            if ( null !== $val ) {
                $data[ $field ] = sanitize_text_field( $val );
            }
        }

        if ( empty( $data ) ) {
            return new WP_Error( 'no_data', __( 'No fields to update.', 'csk-volunteer' ), array( 'status' => 400 ) );
        }

        $updated = $this->db->update_support_request( $id, $data );

        if ( ! $updated ) {
            return new WP_Error( 'db_error', __( 'Failed to update request.', 'csk-volunteer' ), array( 'status' => 500 ) );
        }

        return new WP_REST_Response( array(
            'message' => __( 'Support request updated.', 'csk-volunteer' ),
        ) );
    }

    /* ==================================================================
     * PREFERENCES ENDPOINTS
     * ================================================================*/

    /**
     * GET /preferences
     *
     * @since  1.0.0
     * @param  WP_REST_Request $request
     * @return WP_REST_Response|WP_Error
     */
    public function get_preferences( $request ) {
        $email = $request->get_param( 'email' );

        if ( ! $email && is_user_logged_in() ) {
            $email = wp_get_current_user()->user_email;
        }

        if ( ! $email ) {
            return new WP_Error( 'missing_email', __( 'Email address is required.', 'csk-volunteer' ), array( 'status' => 400 ) );
        }

        $prefs = $this->db->get_preferences( $email );

        return new WP_REST_Response( $prefs );
    }

    /**
     * POST /preferences
     *
     * @since  1.0.0
     * @param  WP_REST_Request $request
     * @return WP_REST_Response|WP_Error
     */
    public function save_preferences( $request ) {
        $email = sanitize_email( $request->get_param( 'email' ) );

        if ( ! $email && is_user_logged_in() ) {
            $email = wp_get_current_user()->user_email;
        }

        if ( ! $email || ! is_email( $email ) ) {
            return new WP_Error( 'invalid_email', __( 'A valid email address is required.', 'csk-volunteer' ), array( 'status' => 400 ) );
        }

        $data = array(
            'email'                 => $email,
            'email_frequency'       => sanitize_text_field( $request->get_param( 'email_frequency' ) ) ?: 'weekly',
            'committee_interests'   => wp_json_encode( $request->get_param( 'committee_interests' ) ?: array() ),
            'opportunity_types'     => wp_json_encode( $request->get_param( 'opportunity_types' ) ?: array() ),
            'sms_enabled'           => (int) (bool) $request->get_param( 'sms_enabled' ),
            'phone'                 => sanitize_text_field( $request->get_param( 'phone' ) ),
            'newsletter_subscribed' => (int) (bool) $request->get_param( 'newsletter_subscribed' ),
        );

        if ( is_user_logged_in() ) {
            $data['wp_user_id'] = get_current_user_id();
            $member_id          = get_user_meta( get_current_user_id(), 'shulcloud_member_id', true );
            if ( $member_id ) {
                $data['member_id'] = $member_id;
            }
        }

        $saved = $this->db->save_preferences( $data );

        if ( ! $saved ) {
            return new WP_Error( 'db_error', __( 'Failed to save preferences.', 'csk-volunteer' ), array( 'status' => 500 ) );
        }

        return new WP_REST_Response( array(
            'message' => __( 'Your preferences have been saved.', 'csk-volunteer' ),
        ) );
    }

    /* ==================================================================
     * TEMPLATE ENDPOINTS
     * ================================================================*/

    /**
     * GET /templates
     *
     * @since  1.0.0
     * @param  WP_REST_Request $request
     * @return WP_REST_Response
     */
    public function get_templates( $request ) {
        $templates = $this->db->get_templates( $request->get_param( 'committee' ) );
        return new WP_REST_Response( $templates );
    }

    /**
     * POST /templates
     *
     * @since  1.0.0
     * @param  WP_REST_Request $request
     * @return WP_REST_Response|WP_Error
     */
    public function save_template( $request ) {
        $data = array(
            'template_name'      => sanitize_text_field( $request->get_param( 'template_name' ) ),
            'committee'          => sanitize_text_field( $request->get_param( 'committee' ) ),
            'description'        => wp_kses_post( $request->get_param( 'description' ) ),
            'short_description'  => sanitize_text_field( $request->get_param( 'short_description' ) ),
            'opportunity_type'   => sanitize_text_field( $request->get_param( 'opportunity_type' ) ),
            'recurrence_pattern' => sanitize_text_field( $request->get_param( 'recurrence_pattern' ) ),
            'location'           => sanitize_text_field( $request->get_param( 'location' ) ),
            'volunteers_needed'  => absint( $request->get_param( 'volunteers_needed' ) ) ?: 1,
            'skills_required'    => wp_json_encode( $request->get_param( 'skills_required' ) ?: array() ),
            'time_of_day'        => sanitize_text_field( $request->get_param( 'time_of_day' ) ),
            'contact_name'       => sanitize_text_field( $request->get_param( 'contact_name' ) ),
            'contact_email'      => sanitize_email( $request->get_param( 'contact_email' ) ),
            'contact_phone'      => sanitize_text_field( $request->get_param( 'contact_phone' ) ),
            'created_by'         => get_current_user_id(),
        );

        $id = $this->db->save_template( $data, absint( $request->get_param( 'id' ) ) );

        if ( ! $id ) {
            return new WP_Error( 'db_error', __( 'Failed to save template.', 'csk-volunteer' ), array( 'status' => 500 ) );
        }

        return new WP_REST_Response( array(
            'id'      => $id,
            'message' => __( 'Template saved successfully.', 'csk-volunteer' ),
        ), 201 );
    }

    /**
     * DELETE /templates/{id}
     *
     * @since  1.0.0
     * @param  WP_REST_Request $request
     * @return WP_REST_Response
     */
    public function delete_template( $request ) {
        $this->db->delete_template( $request->get_param( 'id' ) );
        return new WP_REST_Response( array( 'message' => __( 'Template deleted.', 'csk-volunteer' ) ) );
    }

    /**
     * POST /templates/{id}/create-opportunity
     *
     * @since  1.0.0
     * @param  WP_REST_Request $request
     * @return WP_REST_Response|WP_Error
     */
    public function create_from_template( $request ) {
        $overrides = $request->get_json_params() ?: array();
        $new_id    = $this->db->create_from_template( $request->get_param( 'id' ), $overrides );

        if ( ! $new_id ) {
            return new WP_Error( 'db_error', __( 'Failed to create opportunity from template.', 'csk-volunteer' ), array( 'status' => 500 ) );
        }

        return new WP_REST_Response( array(
            'id'      => $new_id,
            'message' => __( 'Opportunity created from template.', 'csk-volunteer' ),
        ), 201 );
    }

    /* ==================================================================
     * DASHBOARD / ANALYTICS ENDPOINTS
     * ================================================================*/

    /**
     * GET /dashboard/stats
     *
     * @since  1.0.0
     * @return WP_REST_Response
     */
    public function get_dashboard_stats() {
        $stats = $this->db->get_dashboard_stats();
        return new WP_REST_Response( $stats );
    }

    /**
     * GET /volunteers/directory
     *
     * @since  1.0.0
     * @param  WP_REST_Request $request
     * @return WP_REST_Response
     */
    public function get_volunteer_directory( $request ) {
        $volunteers = $this->db->get_volunteer_directory( array(
            'search'   => $request->get_param( 'search' ),
            'page'     => (int) $request->get_param( 'page' ) ?: 1,
            'per_page' => (int) $request->get_param( 'per_page' ) ?: 50,
        ) );

        return new WP_REST_Response( $volunteers );
    }

    /* ==================================================================
     * COMMITTEES ENDPOINT
     * ================================================================*/

    /**
     * GET /committees
     *
     * @since  1.0.0
     * @return WP_REST_Response
     */
    public function get_committees() {
        $terms = get_terms( array(
            'taxonomy'   => 'csk_committee',
            'hide_empty' => false,
            'orderby'    => 'name',
            'order'      => 'ASC',
        ) );

        if ( is_wp_error( $terms ) ) {
            return new WP_REST_Response( array() );
        }

        $committees = array_map( function ( $term ) {
            return array(
                'id'          => $term->term_id,
                'name'        => $term->name,
                'slug'        => $term->slug,
                'description' => $term->description,
            );
        }, $terms );

        return new WP_REST_Response( $committees );
    }

    /* ==================================================================
     * FORMAT HELPERS
     * ================================================================*/

    /**
     * Format an opportunity database row for API response
     *
     * @since  1.0.0
     * @param  object $opp             Opportunity row.
     * @param  bool   $include_signups Whether to include signup list.
     * @return array
     */
    private function format_opportunity( $opp, $include_signups = false ) {
        $formatted = array(
            'id'                => (int) $opp->id,
            'title'             => $opp->title,
            'slug'              => $opp->slug,
            'description'       => $opp->description,
            'shortDescription'  => $opp->short_description,
            'committee'         => $opp->committee,
            'type'              => $opp->opportunity_type,
            'startDate'         => $opp->start_datetime,
            'endDate'           => $opp->end_datetime,
            'recurrencePattern' => $opp->recurrence_pattern,
            'location'          => $opp->location,
            'contactPerson'     => array(
                'name'  => $opp->contact_name,
                'email' => $opp->contact_email,
                'phone' => $opp->contact_phone,
            ),
            'volunteersNeeded'   => (int) $opp->volunteers_needed,
            'volunteersSignedUp' => (int) $opp->volunteers_signed_up,
            'spotsRemaining'     => max( 0, (int) $opp->volunteers_needed - (int) $opp->volunteers_signed_up ),
            'skills'             => json_decode( $opp->skills_required, true ),
            'timeOfDay'          => $opp->time_of_day,
            'isUrgent'           => (bool) $opp->is_urgent,
            'status'             => $opp->status,
            'createdAt'          => $opp->created_at,
            'updatedAt'          => $opp->updated_at,
        );

        if ( $include_signups ) {
            $signups = $this->db->get_signups( $opp->id );
            $formatted['signups'] = array_map( function ( $s ) {
                return array(
                    'id'         => (int) $s->id,
                    'name'       => $s->full_name,
                    'email'      => $s->email,
                    'signupDate' => $s->signup_date,
                    'status'     => $s->status,
                );
            }, $signups );
        }

        return $formatted;
    }

    /**
     * Extract opportunity data from a request
     *
     * @since  1.0.0
     * @param  WP_REST_Request $request
     * @return array
     */
    private function extract_opportunity_data( $request ) {
        return array(
            'title'              => sanitize_text_field( $request->get_param( 'title' ) ),
            'description'        => wp_kses_post( $request->get_param( 'description' ) ),
            'short_description'  => sanitize_text_field( $request->get_param( 'short_description' ) ),
            'committee'          => sanitize_text_field( $request->get_param( 'committee' ) ),
            'opportunity_type'   => sanitize_text_field( $request->get_param( 'opportunity_type' ) ),
            'start_datetime'     => sanitize_text_field( $request->get_param( 'start_datetime' ) ),
            'end_datetime'       => sanitize_text_field( $request->get_param( 'end_datetime' ) ),
            'recurrence_pattern' => sanitize_text_field( $request->get_param( 'recurrence_pattern' ) ),
            'location'           => sanitize_text_field( $request->get_param( 'location' ) ),
            'contact_name'       => sanitize_text_field( $request->get_param( 'contact_name' ) ),
            'contact_email'      => sanitize_email( $request->get_param( 'contact_email' ) ),
            'contact_phone'      => sanitize_text_field( $request->get_param( 'contact_phone' ) ),
            'volunteers_needed'  => absint( $request->get_param( 'volunteers_needed' ) ) ?: 1,
            'skills_required'    => wp_json_encode( $request->get_param( 'skills_required' ) ?: array() ),
            'time_of_day'        => sanitize_text_field( $request->get_param( 'time_of_day' ) ),
            'is_urgent'          => $request->get_param( 'is_urgent' ) ? 1 : 0,
            'status'             => sanitize_text_field( $request->get_param( 'status' ) ) ?: 'active',
        );
    }

    /**
     * Notify volunteers interested in a committee about a new opportunity
     *
     * @since 1.0.0
     * @param int $opportunity_id Opportunity ID.
     */
    private function notify_interested_volunteers( $opportunity_id ) {
        $opp = $this->db->get_opportunity( $opportunity_id );
        if ( ! $opp ) {
            return;
        }

        global $wpdb;
        $prefs_table = $wpdb->prefix . 'csk_volunteer_preferences';

        // Get all preferences where committee_interests includes this committee
        // and email_frequency is 'immediate'
        $subscribers = $wpdb->get_results( $wpdb->prepare(
            "SELECT email FROM {$prefs_table} WHERE email_frequency = 'immediate' AND committee_interests LIKE %s",
            '%' . $wpdb->esc_like( $opp->committee ) . '%'
        ) );

        foreach ( $subscribers as $sub ) {
            CSK_Email_Templates::send_new_opportunity_notification( $sub->email, $opp );
        }
    }

    /* ==================================================================
     * ARG SCHEMAS
     * ================================================================*/

    /**
     * Query args for GET /opportunities
     *
     * @since  1.0.0
     * @return array
     */
    private function get_opportunity_query_args() {
        return array(
            'committee'   => array( 'required' => false, 'type' => 'string', 'sanitize_callback' => 'sanitize_text_field' ),
            'type'        => array( 'required' => false, 'type' => 'string', 'enum' => array( 'one-time', 'recurring', 'ongoing' ) ),
            'status'      => array( 'required' => false, 'type' => 'string', 'default' => 'active' ),
            'urgent_only' => array( 'required' => false, 'type' => 'boolean', 'default' => false ),
            'time_of_day' => array( 'required' => false, 'type' => 'string', 'enum' => array( 'morning', 'afternoon', 'evening', 'flexible' ) ),
            'day_type'    => array( 'required' => false, 'type' => 'string', 'enum' => array( 'weekday', 'weekend' ) ),
            'search'      => array( 'required' => false, 'type' => 'string', 'sanitize_callback' => 'sanitize_text_field' ),
            'page'        => array( 'required' => false, 'type' => 'integer', 'default' => 1, 'minimum' => 1 ),
            'per_page'    => array( 'required' => false, 'type' => 'integer', 'default' => 20, 'minimum' => 1, 'maximum' => 100 ),
        );
    }

    /**
     * Args for POST/PUT opportunity
     *
     * @since  1.0.0
     * @return array
     */
    private function get_opportunity_write_args() {
        return array(
            'title'              => array( 'required' => true, 'type' => 'string', 'sanitize_callback' => 'sanitize_text_field' ),
            'description'        => array( 'required' => true, 'type' => 'string' ),
            'short_description'  => array( 'required' => true, 'type' => 'string', 'sanitize_callback' => 'sanitize_text_field' ),
            'committee'          => array( 'required' => true, 'type' => 'string', 'sanitize_callback' => 'sanitize_text_field' ),
            'opportunity_type'   => array( 'required' => true, 'type' => 'string', 'enum' => array( 'one-time', 'recurring', 'ongoing' ) ),
            'start_datetime'     => array( 'required' => false, 'type' => 'string' ),
            'end_datetime'       => array( 'required' => false, 'type' => 'string' ),
            'recurrence_pattern' => array( 'required' => false, 'type' => 'string' ),
            'location'           => array( 'required' => false, 'type' => 'string' ),
            'contact_name'       => array( 'required' => true, 'type' => 'string', 'sanitize_callback' => 'sanitize_text_field' ),
            'contact_email'      => array( 'required' => true, 'type' => 'string', 'sanitize_callback' => 'sanitize_email' ),
            'contact_phone'      => array( 'required' => false, 'type' => 'string' ),
            'volunteers_needed'  => array( 'required' => false, 'type' => 'integer', 'default' => 1 ),
            'skills_required'    => array( 'required' => false, 'type' => 'array', 'default' => array() ),
            'time_of_day'        => array( 'required' => false, 'type' => 'string', 'enum' => array( 'morning', 'afternoon', 'evening', 'flexible' ) ),
            'is_urgent'          => array( 'required' => false, 'type' => 'boolean', 'default' => false ),
            'status'             => array( 'required' => false, 'type' => 'string', 'default' => 'active' ),
        );
    }

    /**
     * Args for POST signup
     *
     * @since  1.0.0
     * @return array
     */
    private function get_signup_args() {
        return array(
            'full_name'          => array( 'required' => true, 'type' => 'string', 'sanitize_callback' => 'sanitize_text_field' ),
            'email'              => array( 'required' => true, 'type' => 'string', 'sanitize_callback' => 'sanitize_email', 'validate_callback' => 'is_email' ),
            'phone'              => array( 'required' => false, 'type' => 'string', 'sanitize_callback' => 'sanitize_text_field' ),
            'availability_notes' => array( 'required' => false, 'type' => 'string', 'sanitize_callback' => 'sanitize_textarea_field' ),
            'special_skills'     => array( 'required' => false, 'type' => 'string', 'sanitize_callback' => 'sanitize_textarea_field' ),
            'preferred_contact'  => array( 'required' => false, 'type' => 'string', 'default' => 'email', 'enum' => array( 'email', 'phone', 'both' ) ),
        );
    }

    /**
     * Args for POST support request
     *
     * @since  1.0.0
     * @return array
     */
    private function get_support_request_args() {
        return array(
            'requestor_name'     => array( 'required' => true, 'type' => 'string', 'sanitize_callback' => 'sanitize_text_field' ),
            'requestor_email'    => array( 'required' => true, 'type' => 'string', 'sanitize_callback' => 'sanitize_email', 'validate_callback' => 'is_email' ),
            'requestor_phone'    => array( 'required' => false, 'type' => 'string', 'sanitize_callback' => 'sanitize_text_field' ),
            'support_type'       => array( 'required' => true, 'type' => 'string', 'enum' => array( 'meals', 'rides', 'visits', 'prayer', 'technical', 'other' ) ),
            'support_type_other' => array( 'required' => false, 'type' => 'string' ),
            'urgency'            => array( 'required' => false, 'type' => 'string', 'default' => 'routine', 'enum' => array( 'routine', 'soon', 'urgent' ) ),
            'duration'           => array( 'required' => true, 'type' => 'string', 'enum' => array( 'one-time', 'few-days', 'week', 'ongoing' ) ),
            'privacy_level'      => array( 'required' => false, 'type' => 'string', 'default' => 'sunshine-only', 'enum' => array( 'sunshine-only', 'specific-committee', 'open' ) ),
            'specific_committee' => array( 'required' => false, 'type' => 'string' ),
            'details'            => array( 'required' => true, 'type' => 'string', 'sanitize_callback' => 'sanitize_textarea_field' ),
            'best_times'         => array( 'required' => false, 'type' => 'string' ),
            'preferred_contact'  => array( 'required' => false, 'type' => 'string', 'default' => 'email', 'enum' => array( 'email', 'phone', 'both' ) ),
        );
    }
}
