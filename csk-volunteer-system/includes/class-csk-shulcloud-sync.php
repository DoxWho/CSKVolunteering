<?php
/**
 * ShulCloud API Integration
 *
 * Provides methods for synchronising member data between ShulCloud and
 * WordPress.  When the ShulCloud API key and URL are not configured the
 * methods degrade gracefully (no-ops).
 *
 * @package CSK_Volunteer
 * @since   1.0.0
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class CSK_ShulCloud_Sync {

    /**
     * ShulCloud API key
     *
     * @var string
     */
    private $api_key;

    /**
     * ShulCloud API base URL
     *
     * @var string
     */
    private $api_url;

    /**
     * Constructor — loads credentials from wp_options
     *
     * @since 1.0.0
     */
    public function __construct() {
        $this->api_key = get_option( 'csk_shulcloud_api_key', '' );
        $this->api_url = get_option( 'csk_shulcloud_api_url', 'https://api.shulcloud.com/' );
    }

    /**
     * Check if the integration is properly configured
     *
     * @since  1.0.0
     * @return bool
     */
    public function is_configured() {
        return ! empty( $this->api_key ) && ! empty( $this->api_url );
    }

    /* ------------------------------------------------------------------
     * Member Operations
     * ----------------------------------------------------------------*/

    /**
     * Get a single member from ShulCloud by their member ID
     *
     * @since  1.0.0
     * @param  string $member_id ShulCloud member ID.
     * @return array|false        Decoded member data or false on failure.
     */
    public function get_member( $member_id ) {
        return $this->api_request( "members/{$member_id}" );
    }

    /**
     * Get a list of members with optional filters
     *
     * @since  1.0.0
     * @param  array $filters Optional key/value filters (query params).
     * @return array|false
     */
    public function get_members( $filters = array() ) {
        return $this->api_request( 'members', $filters );
    }

    /**
     * Run a full member sync from ShulCloud to WordPress
     *
     * Fetches all members from ShulCloud and creates or updates the
     * corresponding WordPress user accounts.  The ShulCloud member ID
     * is stored in user_meta as 'shulcloud_member_id'.
     *
     * @since 1.0.0
     */
    public function sync_members() {
        if ( ! $this->is_configured() ) {
            error_log( '[CSK Volunteer] ShulCloud sync skipped: API not configured.' );
            return;
        }

        $members = $this->get_members();

        if ( ! is_array( $members ) ) {
            error_log( '[CSK Volunteer] ShulCloud sync failed: could not retrieve members.' );
            return;
        }

        $synced  = 0;
        $created = 0;
        $errors  = 0;

        foreach ( $members as $member ) {
            $result = $this->update_or_create_wp_user( $member );

            if ( is_wp_error( $result ) ) {
                error_log( '[CSK Volunteer] Sync error for member ' . ( $member['id'] ?? '?' ) . ': ' . $result->get_error_message() );
                $errors++;
            } elseif ( 'created' === $result ) {
                $created++;
            }
            $synced++;
        }

        error_log( sprintf(
            '[CSK Volunteer] ShulCloud sync complete: %d processed, %d new, %d errors.',
            $synced, $created, $errors
        ) );
    }

    /**
     * Update or create a WordPress user from a ShulCloud member record
     *
     * @since  1.0.0
     * @param  array $member ShulCloud member data. Expected keys:
     *                       id, first_name, last_name, email, phone.
     * @return string|WP_Error 'updated', 'created', or WP_Error.
     */
    public function update_or_create_wp_user( $member ) {
        if ( empty( $member['email'] ) ) {
            return new WP_Error( 'missing_email', 'Member record is missing an email address.' );
        }

        $email     = sanitize_email( $member['email'] );
        $member_id = sanitize_text_field( $member['id'] ?? '' );
        $first     = sanitize_text_field( $member['first_name'] ?? '' );
        $last      = sanitize_text_field( $member['last_name'] ?? '' );
        $phone     = sanitize_text_field( $member['phone'] ?? '' );

        // Try to find existing user by email
        $user = get_user_by( 'email', $email );

        if ( $user ) {
            // Update existing
            wp_update_user( array(
                'ID'           => $user->ID,
                'first_name'   => $first,
                'last_name'    => $last,
                'display_name' => trim( "$first $last" ),
            ) );

            update_user_meta( $user->ID, 'shulcloud_member_id', $member_id );
            update_user_meta( $user->ID, 'phone', $phone );

            return 'updated';
        }

        // Create new user
        $username = sanitize_user( strtolower( $first . '.' . $last ), true );
        if ( username_exists( $username ) ) {
            $username .= '-' . wp_rand( 100, 999 );
        }

        $user_id = wp_insert_user( array(
            'user_login'   => $username,
            'user_email'   => $email,
            'first_name'   => $first,
            'last_name'    => $last,
            'display_name' => trim( "$first $last" ),
            'user_pass'    => wp_generate_password( 16 ),
            'role'         => 'subscriber',
        ) );

        if ( is_wp_error( $user_id ) ) {
            return $user_id;
        }

        update_user_meta( $user_id, 'shulcloud_member_id', $member_id );
        update_user_meta( $user_id, 'phone', $phone );

        return 'created';
    }

    /**
     * Look up a WordPress user by their ShulCloud member ID
     *
     * @since  1.0.0
     * @param  string $member_id ShulCloud member ID.
     * @return WP_User|false
     */
    public function get_wp_user_by_member_id( $member_id ) {
        $users = get_users( array(
            'meta_key'   => 'shulcloud_member_id',
            'meta_value' => $member_id,
            'number'     => 1,
        ) );

        return ! empty( $users ) ? $users[0] : false;
    }

    /* ------------------------------------------------------------------
     * Event Sync (placeholder for future use)
     * ----------------------------------------------------------------*/

    /**
     * Sync events from ShulCloud
     *
     * This is a placeholder for future integration with ShulCloud's
     * events API, which could be used to auto-create volunteer
     * opportunities from synagogue events.
     *
     * @since 1.0.0
     */
    public function sync_events() {
        if ( ! $this->is_configured() ) {
            return;
        }

        $events = $this->api_request( 'events' );

        if ( ! is_array( $events ) ) {
            return;
        }

        // TODO: Implement event-to-opportunity mapping
        // foreach ( $events as $event ) { ... }
    }

    /* ------------------------------------------------------------------
     * Communication
     * ----------------------------------------------------------------*/

    /**
     * Send an email via ShulCloud's email API
     *
     * Falls back to wp_mail() if ShulCloud API is not configured.
     *
     * @since  1.0.0
     * @param  string $to      Recipient email.
     * @param  string $subject Subject line.
     * @param  string $body    HTML body.
     * @return bool
     */
    public function send_email( $to, $subject, $body ) {
        if ( ! $this->is_configured() ) {
            // Fall back to WordPress mail
            $headers = array( 'Content-Type: text/html; charset=UTF-8' );
            return wp_mail( $to, $subject, $body, $headers );
        }

        $response = $this->api_request( 'emails', array(), 'POST', array(
            'to'      => $to,
            'subject' => $subject,
            'body'    => $body,
        ) );

        return ! empty( $response );
    }

    /* ------------------------------------------------------------------
     * HTTP Helpers
     * ----------------------------------------------------------------*/

    /**
     * Make an HTTP request to the ShulCloud API
     *
     * @since  1.0.0
     * @param  string $endpoint API endpoint (relative to base URL).
     * @param  array  $params   Query parameters for GET requests.
     * @param  string $method   HTTP method (GET or POST).
     * @param  array  $body     Request body for POST requests.
     * @return array|false       Decoded response or false on failure.
     */
    private function api_request( $endpoint, $params = array(), $method = 'GET', $body = array() ) {
        if ( ! $this->is_configured() ) {
            return false;
        }

        $url = trailingslashit( $this->api_url ) . ltrim( $endpoint, '/' );

        if ( ! empty( $params ) && 'GET' === $method ) {
            $url .= '?' . http_build_query( $params );
        }

        $args = array(
            'method'  => $method,
            'headers' => array(
                'Authorization' => 'Bearer ' . $this->api_key,
                'Content-Type'  => 'application/json',
                'Accept'        => 'application/json',
            ),
            'timeout' => 30,
        );

        if ( 'POST' === $method && ! empty( $body ) ) {
            $args['body'] = wp_json_encode( $body );
        }

        $response = wp_remote_request( $url, $args );

        if ( is_wp_error( $response ) ) {
            error_log( '[CSK Volunteer] ShulCloud API error: ' . $response->get_error_message() );
            return false;
        }

        $code = wp_remote_retrieve_response_code( $response );
        if ( $code < 200 || $code >= 300 ) {
            error_log( sprintf(
                '[CSK Volunteer] ShulCloud API returned HTTP %d for %s %s',
                $code, $method, $endpoint
            ) );
            return false;
        }

        $body_raw = wp_remote_retrieve_body( $response );
        $decoded  = json_decode( $body_raw, true );

        return is_array( $decoded ) ? $decoded : false;
    }
}
