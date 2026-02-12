<?php
/**
 * CSK Volunteer Database Class
 *
 * Handles creation of custom database tables, schema upgrades, and all
 * CRUD operations for volunteer opportunities, signups, support requests,
 * preferences, and templates.
 *
 * @package CSK_Volunteer
 * @since   1.0.0
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class CSK_Volunteer_DB {

    /**
     * WordPress database prefix
     *
     * @var string
     */
    private $prefix;

    /**
     * Table names (set in constructor)
     *
     * @var string
     */
    public $opportunities_table;
    public $signups_table;
    public $support_requests_table;
    public $preferences_table;
    public $templates_table;

    /**
     * Constructor — resolve table names
     *
     * @since 1.0.0
     */
    public function __construct() {
        global $wpdb;
        $this->prefix = $wpdb->prefix;

        $this->opportunities_table    = $this->prefix . 'csk_volunteer_opportunities';
        $this->signups_table          = $this->prefix . 'csk_volunteer_signups';
        $this->support_requests_table = $this->prefix . 'csk_support_requests';
        $this->preferences_table      = $this->prefix . 'csk_volunteer_preferences';
        $this->templates_table        = $this->prefix . 'csk_volunteer_templates';
    }

    /* ==================================================================
     * TABLE CREATION
     * ================================================================*/

    /**
     * Create or update all custom tables using dbDelta
     *
     * @since 1.0.0
     */
    public function create_tables() {
        global $wpdb;
        $charset_collate = $wpdb->get_charset_collate();

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';

        // ---- Volunteer Opportunities ----
        $sql_opportunities = "CREATE TABLE {$this->opportunities_table} (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            post_id bigint(20) unsigned DEFAULT NULL,
            title varchar(255) NOT NULL,
            slug varchar(255) NOT NULL,
            description longtext NOT NULL,
            short_description varchar(200) NOT NULL,
            committee varchar(100) NOT NULL,
            opportunity_type enum('one-time','recurring','ongoing') NOT NULL DEFAULT 'one-time',
            start_datetime datetime DEFAULT NULL,
            end_datetime datetime DEFAULT NULL,
            recurrence_pattern varchar(50) DEFAULT NULL,
            location varchar(255) DEFAULT NULL,
            contact_name varchar(100) NOT NULL,
            contact_email varchar(100) NOT NULL,
            contact_phone varchar(20) DEFAULT NULL,
            volunteers_needed int(11) NOT NULL DEFAULT 1,
            volunteers_signed_up int(11) NOT NULL DEFAULT 0,
            skills_required text DEFAULT NULL,
            time_of_day enum('morning','afternoon','evening','flexible') DEFAULT NULL,
            is_urgent tinyint(1) NOT NULL DEFAULT 0,
            status enum('active','filled','archived','cancelled') NOT NULL DEFAULT 'active',
            created_by bigint(20) unsigned NOT NULL,
            created_at datetime NOT NULL,
            updated_at datetime NOT NULL,
            PRIMARY KEY  (id),
            UNIQUE KEY unique_slug (slug),
            KEY idx_committee (committee),
            KEY idx_status (status),
            KEY idx_start_date (start_datetime),
            KEY idx_urgent (is_urgent)
        ) $charset_collate;";

        dbDelta( $sql_opportunities );

        // ---- Volunteer Signups ----
        $sql_signups = "CREATE TABLE {$this->signups_table} (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            opportunity_id bigint(20) unsigned NOT NULL,
            member_id varchar(50) DEFAULT NULL,
            wp_user_id bigint(20) unsigned DEFAULT NULL,
            full_name varchar(100) NOT NULL,
            email varchar(100) NOT NULL,
            phone varchar(20) DEFAULT NULL,
            availability_notes text DEFAULT NULL,
            special_skills text DEFAULT NULL,
            preferred_contact enum('email','phone','both') NOT NULL DEFAULT 'email',
            signup_date datetime NOT NULL,
            status enum('confirmed','cancelled','completed') NOT NULL DEFAULT 'confirmed',
            hours_completed decimal(5,2) DEFAULT NULL,
            created_at datetime NOT NULL,
            updated_at datetime NOT NULL,
            PRIMARY KEY  (id),
            KEY idx_opportunity (opportunity_id),
            KEY idx_member (member_id),
            KEY idx_email (email),
            KEY idx_signup_date (signup_date)
        ) $charset_collate;";

        dbDelta( $sql_signups );

        // ---- Support Requests ----
        $sql_support = "CREATE TABLE {$this->support_requests_table} (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            requestor_member_id varchar(50) DEFAULT NULL,
            requestor_wp_user_id bigint(20) unsigned DEFAULT NULL,
            requestor_name varchar(100) NOT NULL,
            requestor_email varchar(100) NOT NULL,
            requestor_phone varchar(20) DEFAULT NULL,
            support_type enum('meals','rides','visits','prayer','technical','other') NOT NULL,
            support_type_other varchar(100) DEFAULT NULL,
            urgency enum('routine','soon','urgent') NOT NULL DEFAULT 'routine',
            duration enum('one-time','few-days','week','ongoing') NOT NULL,
            privacy_level enum('sunshine-only','specific-committee','open') NOT NULL DEFAULT 'sunshine-only',
            specific_committee varchar(100) DEFAULT NULL,
            details longtext NOT NULL,
            best_times text DEFAULT NULL,
            preferred_contact enum('email','phone','both') NOT NULL DEFAULT 'email',
            status enum('open','in-progress','fulfilled','closed') NOT NULL DEFAULT 'open',
            assigned_to bigint(20) unsigned DEFAULT NULL,
            created_at datetime NOT NULL,
            fulfilled_at datetime DEFAULT NULL,
            admin_notes longtext DEFAULT NULL,
            updated_at datetime NOT NULL,
            PRIMARY KEY  (id),
            KEY idx_status (status),
            KEY idx_urgency (urgency),
            KEY idx_support_type (support_type),
            KEY idx_created_at (created_at)
        ) $charset_collate;";

        dbDelta( $sql_support );

        // ---- Volunteer Preferences ----
        $sql_prefs = "CREATE TABLE {$this->preferences_table} (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            member_id varchar(50) DEFAULT NULL,
            wp_user_id bigint(20) unsigned DEFAULT NULL,
            email varchar(100) NOT NULL,
            email_frequency enum('immediate','daily','weekly','never') NOT NULL DEFAULT 'weekly',
            committee_interests text DEFAULT NULL,
            opportunity_types text DEFAULT NULL,
            sms_enabled tinyint(1) NOT NULL DEFAULT 0,
            phone varchar(20) DEFAULT NULL,
            newsletter_subscribed tinyint(1) NOT NULL DEFAULT 1,
            created_at datetime NOT NULL,
            updated_at datetime NOT NULL,
            PRIMARY KEY  (id),
            UNIQUE KEY unique_email (email),
            KEY idx_member (member_id)
        ) $charset_collate;";

        dbDelta( $sql_prefs );

        // ---- Volunteer Templates ----
        $sql_templates = "CREATE TABLE {$this->templates_table} (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            template_name varchar(255) NOT NULL,
            committee varchar(100) NOT NULL,
            description longtext NOT NULL,
            short_description varchar(200) NOT NULL,
            opportunity_type enum('one-time','recurring','ongoing') NOT NULL,
            recurrence_pattern varchar(50) DEFAULT NULL,
            location varchar(255) DEFAULT NULL,
            volunteers_needed int(11) NOT NULL DEFAULT 1,
            skills_required text DEFAULT NULL,
            time_of_day enum('morning','afternoon','evening','flexible') DEFAULT NULL,
            contact_name varchar(100) DEFAULT NULL,
            contact_email varchar(100) DEFAULT NULL,
            contact_phone varchar(20) DEFAULT NULL,
            created_by bigint(20) unsigned NOT NULL,
            created_at datetime NOT NULL,
            PRIMARY KEY  (id),
            KEY idx_committee (committee)
        ) $charset_collate;";

        dbDelta( $sql_templates );
    }

    /* ==================================================================
     * OPPORTUNITY CRUD
     * ================================================================*/

    /**
     * Get opportunities with optional filters and pagination
     *
     * @since  1.0.0
     * @param  array $args {
     *     Optional. Array of query arguments.
     *
     *     @type string $committee   Filter by committee name.
     *     @type string $type        Filter by opportunity_type (one-time|recurring|ongoing).
     *     @type string $status      Filter by status. Default 'active'.
     *     @type bool   $urgent_only Only return urgent opportunities.
     *     @type string $time_of_day Filter by time_of_day.
     *     @type string $search      Search title and description.
     *     @type string $day_type    Filter by day type (weekday|weekend).
     *     @type int    $page        Page number. Default 1.
     *     @type int    $per_page    Items per page. Default 20.
     * }
     * @return array {
     *     @type array $items   Array of opportunity objects.
     *     @type int   $total   Total matching rows.
     *     @type int   $pages   Total pages.
     * }
     */
    public function get_opportunities( $args = array() ) {
        global $wpdb;

        $defaults = array(
            'committee'   => '',
            'type'        => '',
            'status'      => 'active',
            'urgent_only' => false,
            'time_of_day' => '',
            'search'      => '',
            'day_type'    => '',
            'page'        => 1,
            'per_page'    => 20,
        );
        $args = wp_parse_args( $args, $defaults );

        $where  = array( '1=1' );
        $params = array();

        if ( $args['status'] ) {
            $where[]  = 'status = %s';
            $params[] = $args['status'];
        }

        if ( $args['committee'] ) {
            $where[]  = 'committee = %s';
            $params[] = $args['committee'];
        }

        if ( $args['type'] ) {
            $where[]  = 'opportunity_type = %s';
            $params[] = $args['type'];
        }

        if ( $args['urgent_only'] ) {
            $where[] = 'is_urgent = 1';
        }

        if ( $args['time_of_day'] ) {
            $where[]  = 'time_of_day = %s';
            $params[] = $args['time_of_day'];
        }

        if ( $args['day_type'] ) {
            if ( 'weekday' === $args['day_type'] ) {
                $where[] = 'DAYOFWEEK(start_datetime) BETWEEN 2 AND 6';
            } elseif ( 'weekend' === $args['day_type'] ) {
                $where[] = '(DAYOFWEEK(start_datetime) = 1 OR DAYOFWEEK(start_datetime) = 7)';
            }
        }

        if ( $args['search'] ) {
            $like     = '%' . $wpdb->esc_like( $args['search'] ) . '%';
            $where[]  = '(title LIKE %s OR description LIKE %s OR short_description LIKE %s)';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        $where_clause = implode( ' AND ', $where );

        // Count
        $count_sql = "SELECT COUNT(*) FROM {$this->opportunities_table} WHERE {$where_clause}";
        if ( ! empty( $params ) ) {
            $count_sql = $wpdb->prepare( $count_sql, $params ); // phpcs:ignore WordPress.DB.PreparedSQL
        }
        $total = (int) $wpdb->get_var( $count_sql ); // phpcs:ignore WordPress.DB.PreparedSQL

        // Fetch
        $offset      = ( (int) $args['page'] - 1 ) * (int) $args['per_page'];
        $all_params  = array_merge( $params, array( (int) $args['per_page'], $offset ) );
        $query       = "SELECT * FROM {$this->opportunities_table} WHERE {$where_clause} ORDER BY is_urgent DESC, start_datetime ASC, created_at DESC LIMIT %d OFFSET %d";
        $results     = $wpdb->get_results( $wpdb->prepare( $query, $all_params ) ); // phpcs:ignore WordPress.DB.PreparedSQL

        return array(
            'items' => $results ? $results : array(),
            'total' => $total,
            'pages' => (int) ceil( $total / max( 1, (int) $args['per_page'] ) ),
        );
    }

    /**
     * Get a single opportunity by ID
     *
     * @since  1.0.0
     * @param  int $id Opportunity ID.
     * @return object|null
     */
    public function get_opportunity( $id ) {
        global $wpdb;
        return $wpdb->get_row( $wpdb->prepare(
            "SELECT * FROM {$this->opportunities_table} WHERE id = %d",
            $id
        ) );
    }

    /**
     * Insert a new opportunity
     *
     * @since  1.0.0
     * @param  array $data Associative array of column => value.
     * @return int|false    Inserted row ID or false on failure.
     */
    public function insert_opportunity( $data ) {
        global $wpdb;

        $data['created_at'] = current_time( 'mysql' );
        $data['updated_at'] = current_time( 'mysql' );

        if ( empty( $data['slug'] ) && ! empty( $data['title'] ) ) {
            $data['slug'] = sanitize_title( $data['title'] );
        }

        // Ensure unique slug
        $data['slug'] = $this->unique_slug( $data['slug'] );

        $result = $wpdb->insert( $this->opportunities_table, $data );
        return $result ? $wpdb->insert_id : false;
    }

    /**
     * Update an existing opportunity
     *
     * @since  1.0.0
     * @param  int   $id   Opportunity ID.
     * @param  array $data Columns to update.
     * @return bool
     */
    public function update_opportunity( $id, $data ) {
        global $wpdb;

        $data['updated_at'] = current_time( 'mysql' );

        return (bool) $wpdb->update(
            $this->opportunities_table,
            $data,
            array( 'id' => $id ),
            null,
            array( '%d' )
        );
    }

    /**
     * Delete (or archive) an opportunity
     *
     * @since  1.0.0
     * @param  int  $id   Opportunity ID.
     * @param  bool $hard If true, permanently delete. Otherwise archive.
     * @return bool
     */
    public function delete_opportunity( $id, $hard = false ) {
        global $wpdb;

        if ( $hard ) {
            return (bool) $wpdb->delete( $this->opportunities_table, array( 'id' => $id ), array( '%d' ) );
        }

        return $this->update_opportunity( $id, array( 'status' => 'archived' ) );
    }

    /**
     * Duplicate an opportunity (for recurring events)
     *
     * @since  1.0.0
     * @param  int   $id        Original opportunity ID.
     * @param  array $overrides Optional field overrides.
     * @return int|false         New opportunity ID or false.
     */
    public function duplicate_opportunity( $id, $overrides = array() ) {
        $original = $this->get_opportunity( $id );
        if ( ! $original ) {
            return false;
        }

        $data = (array) $original;
        unset( $data['id'] );
        $data['volunteers_signed_up'] = 0;
        $data['status']               = 'active';
        $data['slug']                 = '';

        $data = array_merge( $data, $overrides );

        return $this->insert_opportunity( $data );
    }

    /* ==================================================================
     * SIGNUP CRUD
     * ================================================================*/

    /**
     * Get signups for an opportunity
     *
     * @since  1.0.0
     * @param  int    $opportunity_id Opportunity ID.
     * @param  string $status         Filter by status (confirmed|cancelled|completed). Empty = all.
     * @return array
     */
    public function get_signups( $opportunity_id, $status = 'confirmed' ) {
        global $wpdb;

        $where  = 'opportunity_id = %d';
        $params = array( $opportunity_id );

        if ( $status ) {
            $where   .= ' AND status = %s';
            $params[] = $status;
        }

        return $wpdb->get_results( $wpdb->prepare(
            "SELECT * FROM {$this->signups_table} WHERE {$where} ORDER BY signup_date ASC",
            $params
        ) );
    }

    /**
     * Check if a specific email already signed up for an opportunity
     *
     * @since  1.0.0
     * @param  int    $opportunity_id Opportunity ID.
     * @param  string $email          Volunteer email.
     * @return bool
     */
    public function is_already_signed_up( $opportunity_id, $email ) {
        global $wpdb;
        return (bool) $wpdb->get_var( $wpdb->prepare(
            "SELECT id FROM {$this->signups_table} WHERE opportunity_id = %d AND email = %s AND status = 'confirmed'",
            $opportunity_id,
            $email
        ) );
    }

    /**
     * Insert a new signup
     *
     * @since  1.0.0
     * @param  array $data Signup data.
     * @return int|false    Signup ID or false.
     */
    public function insert_signup( $data ) {
        global $wpdb;

        $data['signup_date'] = current_time( 'mysql' );
        $data['created_at']  = current_time( 'mysql' );
        $data['updated_at']  = current_time( 'mysql' );
        $data['status']      = 'confirmed';

        $result = $wpdb->insert( $this->signups_table, $data );

        if ( $result ) {
            // Increment volunteer count on the opportunity
            $wpdb->query( $wpdb->prepare(
                "UPDATE {$this->opportunities_table} SET volunteers_signed_up = volunteers_signed_up + 1, updated_at = %s WHERE id = %d",
                current_time( 'mysql' ),
                $data['opportunity_id']
            ) );

            // Auto-fill if at capacity
            $opp = $this->get_opportunity( $data['opportunity_id'] );
            if ( $opp && $opp->volunteers_signed_up >= $opp->volunteers_needed ) {
                $this->update_opportunity( $data['opportunity_id'], array( 'status' => 'filled' ) );
            }

            return $wpdb->insert_id;
        }

        return false;
    }

    /**
     * Cancel a signup
     *
     * @since  1.0.0
     * @param  int $signup_id Signup ID.
     * @return bool
     */
    public function cancel_signup( $signup_id ) {
        global $wpdb;

        $signup = $wpdb->get_row( $wpdb->prepare(
            "SELECT * FROM {$this->signups_table} WHERE id = %d",
            $signup_id
        ) );

        if ( ! $signup || 'confirmed' !== $signup->status ) {
            return false;
        }

        $updated = $wpdb->update(
            $this->signups_table,
            array(
                'status'     => 'cancelled',
                'updated_at' => current_time( 'mysql' ),
            ),
            array( 'id' => $signup_id ),
            null,
            array( '%d' )
        );

        if ( $updated ) {
            // Decrement count
            $wpdb->query( $wpdb->prepare(
                "UPDATE {$this->opportunities_table} SET volunteers_signed_up = GREATEST(0, volunteers_signed_up - 1), updated_at = %s WHERE id = %d",
                current_time( 'mysql' ),
                $signup->opportunity_id
            ) );

            // Re-activate if it was filled
            $opp = $this->get_opportunity( $signup->opportunity_id );
            if ( $opp && 'filled' === $opp->status && $opp->volunteers_signed_up < $opp->volunteers_needed ) {
                $this->update_opportunity( $signup->opportunity_id, array( 'status' => 'active' ) );
            }
        }

        return (bool) $updated;
    }

    /**
     * Mark a signup as completed and log hours
     *
     * @since  1.0.0
     * @param  int   $signup_id       Signup ID.
     * @param  float $hours_completed Hours volunteered.
     * @return bool
     */
    public function complete_signup( $signup_id, $hours_completed = 0 ) {
        global $wpdb;
        return (bool) $wpdb->update(
            $this->signups_table,
            array(
                'status'          => 'completed',
                'hours_completed' => $hours_completed,
                'updated_at'      => current_time( 'mysql' ),
            ),
            array( 'id' => $signup_id ),
            null,
            array( '%d' )
        );
    }

    /**
     * Get all signups by a volunteer (across all opportunities)
     *
     * @since  1.0.0
     * @param  string $email Volunteer email.
     * @return array
     */
    public function get_volunteer_history( $email ) {
        global $wpdb;
        return $wpdb->get_results( $wpdb->prepare(
            "SELECT s.*, o.title AS opportunity_title, o.committee, o.start_datetime, o.location
             FROM {$this->signups_table} s
             JOIN {$this->opportunities_table} o ON s.opportunity_id = o.id
             WHERE s.email = %s
             ORDER BY s.signup_date DESC",
            $email
        ) );
    }

    /**
     * Get total volunteer hours for a person
     *
     * @since  1.0.0
     * @param  string $email Volunteer email.
     * @return float
     */
    public function get_total_hours( $email ) {
        global $wpdb;
        $hours = $wpdb->get_var( $wpdb->prepare(
            "SELECT SUM(hours_completed) FROM {$this->signups_table} WHERE email = %s AND status = 'completed'",
            $email
        ) );
        return $hours ? (float) $hours : 0.0;
    }

    /* ==================================================================
     * SUPPORT REQUEST CRUD
     * ================================================================*/

    /**
     * Insert a new support request
     *
     * @since  1.0.0
     * @param  array $data Request data.
     * @return int|false
     */
    public function insert_support_request( $data ) {
        global $wpdb;

        $data['created_at'] = current_time( 'mysql' );
        $data['updated_at'] = current_time( 'mysql' );
        $data['status']     = 'open';

        $result = $wpdb->insert( $this->support_requests_table, $data );
        return $result ? $wpdb->insert_id : false;
    }

    /**
     * Get support requests with optional filters
     *
     * @since  1.0.0
     * @param  array $args Filters: status, urgency, support_type, page, per_page.
     * @return array
     */
    public function get_support_requests( $args = array() ) {
        global $wpdb;

        $defaults = array(
            'status'       => '',
            'urgency'      => '',
            'support_type' => '',
            'page'         => 1,
            'per_page'     => 20,
        );
        $args = wp_parse_args( $args, $defaults );

        $where  = array( '1=1' );
        $params = array();

        if ( $args['status'] ) {
            $where[]  = 'status = %s';
            $params[] = $args['status'];
        }

        if ( $args['urgency'] ) {
            $where[]  = 'urgency = %s';
            $params[] = $args['urgency'];
        }

        if ( $args['support_type'] ) {
            $where[]  = 'support_type = %s';
            $params[] = $args['support_type'];
        }

        $where_clause = implode( ' AND ', $where );
        $offset       = ( (int) $args['page'] - 1 ) * (int) $args['per_page'];

        // Count
        $count_sql = "SELECT COUNT(*) FROM {$this->support_requests_table} WHERE {$where_clause}";
        if ( ! empty( $params ) ) {
            $count_sql = $wpdb->prepare( $count_sql, $params );
        }
        $total = (int) $wpdb->get_var( $count_sql );

        // Fetch
        $all_params = array_merge( $params, array( (int) $args['per_page'], $offset ) );
        $query      = "SELECT * FROM {$this->support_requests_table} WHERE {$where_clause} ORDER BY FIELD(urgency,'urgent','soon','routine'), created_at DESC LIMIT %d OFFSET %d";
        $results    = $wpdb->get_results( $wpdb->prepare( $query, $all_params ) );

        return array(
            'items' => $results ? $results : array(),
            'total' => $total,
            'pages' => (int) ceil( $total / max( 1, (int) $args['per_page'] ) ),
        );
    }

    /**
     * Update a support request
     *
     * @since  1.0.0
     * @param  int   $id   Request ID.
     * @param  array $data Columns to update.
     * @return bool
     */
    public function update_support_request( $id, $data ) {
        global $wpdb;
        $data['updated_at'] = current_time( 'mysql' );
        return (bool) $wpdb->update(
            $this->support_requests_table,
            $data,
            array( 'id' => $id ),
            null,
            array( '%d' )
        );
    }

    /* ==================================================================
     * PREFERENCES CRUD
     * ================================================================*/

    /**
     * Get or create volunteer preferences for an email
     *
     * @since  1.0.0
     * @param  string $email Email address.
     * @return object
     */
    public function get_preferences( $email ) {
        global $wpdb;

        $prefs = $wpdb->get_row( $wpdb->prepare(
            "SELECT * FROM {$this->preferences_table} WHERE email = %s",
            $email
        ) );

        if ( ! $prefs ) {
            // Return defaults
            return (object) array(
                'id'                    => 0,
                'email'                 => $email,
                'email_frequency'       => 'weekly',
                'committee_interests'   => '[]',
                'opportunity_types'     => '[]',
                'sms_enabled'           => 0,
                'phone'                 => '',
                'newsletter_subscribed' => 1,
            );
        }

        return $prefs;
    }

    /**
     * Upsert volunteer preferences
     *
     * @since  1.0.0
     * @param  array $data Preference data (must include 'email').
     * @return bool
     */
    public function save_preferences( $data ) {
        global $wpdb;

        $data['updated_at'] = current_time( 'mysql' );

        $existing = $wpdb->get_var( $wpdb->prepare(
            "SELECT id FROM {$this->preferences_table} WHERE email = %s",
            $data['email']
        ) );

        if ( $existing ) {
            return (bool) $wpdb->update(
                $this->preferences_table,
                $data,
                array( 'email' => $data['email'] )
            );
        }

        $data['created_at'] = current_time( 'mysql' );
        return (bool) $wpdb->insert( $this->preferences_table, $data );
    }

    /* ==================================================================
     * TEMPLATE CRUD
     * ================================================================*/

    /**
     * Get all templates
     *
     * @since  1.0.0
     * @param  string $committee Optional committee filter.
     * @return array
     */
    public function get_templates( $committee = '' ) {
        global $wpdb;

        if ( $committee ) {
            return $wpdb->get_results( $wpdb->prepare(
                "SELECT * FROM {$this->templates_table} WHERE committee = %s ORDER BY template_name ASC",
                $committee
            ) );
        }

        return $wpdb->get_results(
            "SELECT * FROM {$this->templates_table} ORDER BY template_name ASC"
        );
    }

    /**
     * Get a single template
     *
     * @since  1.0.0
     * @param  int $id Template ID.
     * @return object|null
     */
    public function get_template( $id ) {
        global $wpdb;
        return $wpdb->get_row( $wpdb->prepare(
            "SELECT * FROM {$this->templates_table} WHERE id = %d",
            $id
        ) );
    }

    /**
     * Save a template (insert or update)
     *
     * @since  1.0.0
     * @param  array $data Template data.
     * @param  int   $id   Optional ID for update.
     * @return int|false
     */
    public function save_template( $data, $id = 0 ) {
        global $wpdb;

        if ( $id ) {
            $wpdb->update( $this->templates_table, $data, array( 'id' => $id ) );
            return $id;
        }

        $data['created_at'] = current_time( 'mysql' );
        $result = $wpdb->insert( $this->templates_table, $data );
        return $result ? $wpdb->insert_id : false;
    }

    /**
     * Delete a template
     *
     * @since  1.0.0
     * @param  int $id Template ID.
     * @return bool
     */
    public function delete_template( $id ) {
        global $wpdb;
        return (bool) $wpdb->delete( $this->templates_table, array( 'id' => $id ), array( '%d' ) );
    }

    /**
     * Create an opportunity from a template
     *
     * @since  1.0.0
     * @param  int   $template_id Template ID.
     * @param  array $overrides   Field overrides (start_datetime, end_datetime, etc.).
     * @return int|false           New opportunity ID.
     */
    public function create_from_template( $template_id, $overrides = array() ) {
        $template = $this->get_template( $template_id );
        if ( ! $template ) {
            return false;
        }

        $data = array(
            'title'              => $template->template_name,
            'description'        => $template->description,
            'short_description'  => $template->short_description,
            'committee'          => $template->committee,
            'opportunity_type'   => $template->opportunity_type,
            'recurrence_pattern' => $template->recurrence_pattern,
            'location'           => $template->location,
            'volunteers_needed'  => $template->volunteers_needed,
            'skills_required'    => $template->skills_required,
            'time_of_day'        => $template->time_of_day,
            'contact_name'       => $template->contact_name ? $template->contact_name : '',
            'contact_email'      => $template->contact_email ? $template->contact_email : '',
            'contact_phone'      => $template->contact_phone,
            'created_by'         => get_current_user_id(),
        );

        $data = array_merge( $data, $overrides );

        return $this->insert_opportunity( $data );
    }

    /* ==================================================================
     * ANALYTICS / REPORTING
     * ================================================================*/

    /**
     * Get dashboard statistics
     *
     * @since  1.0.0
     * @return array
     */
    public function get_dashboard_stats() {
        global $wpdb;

        $stats = array();

        // Active opportunities
        $stats['active_opportunities'] = (int) $wpdb->get_var(
            "SELECT COUNT(*) FROM {$this->opportunities_table} WHERE status = 'active'"
        );

        // Total unique volunteers (by email)
        $stats['total_volunteers'] = (int) $wpdb->get_var(
            "SELECT COUNT(DISTINCT email) FROM {$this->signups_table} WHERE status IN ('confirmed','completed')"
        );

        // Active committees
        $stats['active_committees'] = (int) $wpdb->get_var(
            "SELECT COUNT(DISTINCT committee) FROM {$this->opportunities_table} WHERE status = 'active'"
        );

        // Open support requests
        $stats['open_support_requests'] = (int) $wpdb->get_var(
            "SELECT COUNT(*) FROM {$this->support_requests_table} WHERE status IN ('open','in-progress')"
        );

        // Urgent support requests
        $stats['urgent_support_requests'] = (int) $wpdb->get_var(
            "SELECT COUNT(*) FROM {$this->support_requests_table} WHERE status IN ('open','in-progress') AND urgency = 'urgent'"
        );

        // Total volunteer hours
        $stats['total_hours'] = (float) $wpdb->get_var(
            "SELECT COALESCE(SUM(hours_completed), 0) FROM {$this->signups_table} WHERE status = 'completed'"
        );

        // Signups this month
        $stats['signups_this_month'] = (int) $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(*) FROM {$this->signups_table} WHERE signup_date >= %s AND status = 'confirmed'",
            gmdate( 'Y-m-01 00:00:00' )
        ) );

        // Opportunities by committee
        $stats['by_committee'] = $wpdb->get_results(
            "SELECT committee, COUNT(*) as count FROM {$this->opportunities_table} WHERE status = 'active' GROUP BY committee ORDER BY count DESC"
        );

        // Recent signups (last 10)
        $stats['recent_signups'] = $wpdb->get_results(
            "SELECT s.full_name, s.signup_date, o.title AS opportunity_title
             FROM {$this->signups_table} s
             JOIN {$this->opportunities_table} o ON s.opportunity_id = o.id
             WHERE s.status = 'confirmed'
             ORDER BY s.signup_date DESC
             LIMIT 10"
        );

        return $stats;
    }

    /**
     * Get volunteer directory data
     *
     * @since  1.0.0
     * @param  array $args Filters: search, committee, page, per_page.
     * @return array
     */
    public function get_volunteer_directory( $args = array() ) {
        global $wpdb;

        $defaults = array(
            'search'   => '',
            'page'     => 1,
            'per_page' => 50,
        );
        $args = wp_parse_args( $args, $defaults );

        $where  = array( "s.status IN ('confirmed','completed')" );
        $params = array();

        if ( $args['search'] ) {
            $like     = '%' . $wpdb->esc_like( $args['search'] ) . '%';
            $where[]  = '(s.full_name LIKE %s OR s.email LIKE %s)';
            $params[] = $like;
            $params[] = $like;
        }

        $where_clause = implode( ' AND ', $where );
        $offset       = ( (int) $args['page'] - 1 ) * (int) $args['per_page'];

        $all_params = array_merge( $params, array( (int) $args['per_page'], $offset ) );

        $results = $wpdb->get_results( $wpdb->prepare(
            "SELECT
                s.email,
                s.full_name,
                s.phone,
                COUNT(DISTINCT s.opportunity_id) AS total_signups,
                COALESCE(SUM(s.hours_completed), 0) AS total_hours,
                GROUP_CONCAT(DISTINCT o.committee SEPARATOR ', ') AS committees,
                MAX(s.signup_date) AS last_active
             FROM {$this->signups_table} s
             JOIN {$this->opportunities_table} o ON s.opportunity_id = o.id
             WHERE {$where_clause}
             GROUP BY s.email, s.full_name, s.phone
             ORDER BY last_active DESC
             LIMIT %d OFFSET %d",
            $all_params
        ) );

        return $results ? $results : array();
    }

    /**
     * Export signups for an opportunity as CSV-friendly array
     *
     * @since  1.0.0
     * @param  int $opportunity_id Opportunity ID.
     * @return array
     */
    public function export_signups_csv( $opportunity_id ) {
        $signups = $this->get_signups( $opportunity_id, '' );
        $rows    = array();

        $rows[] = array( 'Name', 'Email', 'Phone', 'Preferred Contact', 'Signup Date', 'Status', 'Hours', 'Notes', 'Skills' );

        foreach ( $signups as $s ) {
            $rows[] = array(
                $s->full_name,
                $s->email,
                $s->phone,
                $s->preferred_contact,
                $s->signup_date,
                $s->status,
                $s->hours_completed,
                $s->availability_notes,
                $s->special_skills,
            );
        }

        return $rows;
    }

    /* ==================================================================
     * HELPERS
     * ================================================================*/

    /**
     * Generate a unique slug by appending a numeric suffix if needed
     *
     * @since  1.0.0
     * @param  string $slug Base slug.
     * @return string        Unique slug.
     */
    private function unique_slug( $slug ) {
        global $wpdb;

        $original = $slug;
        $counter  = 1;

        while ( $wpdb->get_var( $wpdb->prepare(
            "SELECT id FROM {$this->opportunities_table} WHERE slug = %s",
            $slug
        ) ) ) {
            $slug = $original . '-' . $counter;
            $counter++;
        }

        return $slug;
    }
}
