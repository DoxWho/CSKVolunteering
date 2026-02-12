<?php
/**
 * Plugin Name:       CSK Volunteer Management System
 * Plugin URI:        https://shaareikodesh.org
 * Description:       A comprehensive volunteer management system for Congregation Shaarei Kodesh. Browse volunteer opportunities, sign up to help, request community support, and manage volunteer coordination — all integrated with ShulCloud.
 * Version:           1.0.0
 * Requires at least: 5.9
 * Requires PHP:      7.4
 * Author:            Congregation Shaarei Kodesh
 * Author URI:        https://shaareikodesh.org
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       csk-volunteer
 * Domain Path:       /languages
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Plugin constants
 */
define( 'CSK_VOLUNTEER_VERSION', '1.0.0' );
define( 'CSK_VOLUNTEER_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'CSK_VOLUNTEER_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'CSK_VOLUNTEER_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

/**
 * Main plugin class
 *
 * Bootstraps the CSK Volunteer Management System including database tables,
 * REST API endpoints, custom post types, admin menus, shortcodes, and
 * scheduled tasks.
 *
 * @since 1.0.0
 */
class CSK_Volunteer_System {

    /**
     * Singleton instance
     *
     * @var CSK_Volunteer_System|null
     */
    private static $instance = null;

    /**
     * Database handler instance
     *
     * @var CSK_Volunteer_DB|null
     */
    public $db = null;

    /**
     * API handler instance
     *
     * @var CSK_Volunteer_API|null
     */
    public $api = null;

    /**
     * ShulCloud sync handler instance
     *
     * @var CSK_ShulCloud_Sync|null
     */
    public $shulcloud = null;

    /**
     * Get singleton instance
     *
     * @since  1.0.0
     * @return CSK_Volunteer_System
     */
    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Constructor — wire up all hooks
     *
     * @since 1.0.0
     */
    private function __construct() {
        $this->load_dependencies();
        $this->init_hooks();
    }

    /**
     * Require all include files
     *
     * @since 1.0.0
     */
    private function load_dependencies() {
        require_once CSK_VOLUNTEER_PLUGIN_DIR . 'includes/class-csk-volunteer-db.php';
        require_once CSK_VOLUNTEER_PLUGIN_DIR . 'includes/class-csk-volunteer-api.php';
        require_once CSK_VOLUNTEER_PLUGIN_DIR . 'includes/class-csk-shulcloud-sync.php';
        require_once CSK_VOLUNTEER_PLUGIN_DIR . 'includes/email-templates.php';
    }

    /**
     * Register all WordPress hooks
     *
     * @since 1.0.0
     */
    private function init_hooks() {
        // Activation / Deactivation
        register_activation_hook( __FILE__, array( $this, 'activate' ) );
        register_deactivation_hook( __FILE__, array( $this, 'deactivate' ) );

        // Core initialisation
        add_action( 'init', array( $this, 'register_post_types' ) );
        add_action( 'init', array( $this, 'register_taxonomies' ) );
        add_action( 'init', array( $this, 'register_user_roles' ) );

        // REST API
        add_action( 'rest_api_init', array( $this, 'register_api_routes' ) );

        // Admin
        add_action( 'admin_menu', array( $this, 'add_admin_menus' ) );
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );

        // Frontend shortcode
        add_shortcode( 'csk_volunteer_system', array( $this, 'render_shortcode' ) );
        add_shortcode( 'csk_support_request', array( $this, 'render_support_request_shortcode' ) );

        // Cron events
        add_action( 'csk_nightly_member_sync', array( $this, 'run_nightly_sync' ) );
        add_action( 'csk_daily_volunteer_digest', array( $this, 'run_daily_digest' ) );
        add_action( 'csk_weekly_volunteer_newsletter', array( $this, 'run_weekly_newsletter' ) );

        // ICS calendar download handler
        add_action( 'template_redirect', array( $this, 'handle_ics_download' ) );

        // Plugin action links
        add_filter( 'plugin_action_links_' . CSK_VOLUNTEER_PLUGIN_BASENAME, array( $this, 'plugin_action_links' ) );
    }

    /* ------------------------------------------------------------------
     * Activation / Deactivation
     * ----------------------------------------------------------------*/

    /**
     * Plugin activation callback
     *
     * Creates database tables, flushes rewrite rules, adds custom
     * capabilities, and schedules cron jobs.
     *
     * @since 1.0.0
     */
    public function activate() {
        // Create / update database tables
        $db = new CSK_Volunteer_DB();
        $db->create_tables();

        // Register CPTs so rewrite rules are flushed correctly
        $this->register_post_types();
        $this->register_taxonomies();
        flush_rewrite_rules();

        // Add custom capabilities
        $this->register_user_roles();

        // Schedule cron jobs
        if ( ! wp_next_scheduled( 'csk_nightly_member_sync' ) ) {
            wp_schedule_event( strtotime( 'tomorrow 02:00:00' ), 'daily', 'csk_nightly_member_sync' );
        }
        if ( ! wp_next_scheduled( 'csk_daily_volunteer_digest' ) ) {
            wp_schedule_event( strtotime( 'tomorrow 08:00:00' ), 'daily', 'csk_daily_volunteer_digest' );
        }
        if ( ! wp_next_scheduled( 'csk_weekly_volunteer_newsletter' ) ) {
            wp_schedule_event( strtotime( 'next Monday 10:00:00' ), 'weekly', 'csk_weekly_volunteer_newsletter' );
        }

        // Store version for future migrations
        update_option( 'csk_volunteer_version', CSK_VOLUNTEER_VERSION );
    }

    /**
     * Plugin deactivation callback
     *
     * Clears scheduled cron events and flushes rewrite rules.
     *
     * @since 1.0.0
     */
    public function deactivate() {
        wp_clear_scheduled_hook( 'csk_nightly_member_sync' );
        wp_clear_scheduled_hook( 'csk_daily_volunteer_digest' );
        wp_clear_scheduled_hook( 'csk_weekly_volunteer_newsletter' );
        flush_rewrite_rules();
    }

    /* ------------------------------------------------------------------
     * Custom Post Types & Taxonomies
     * ----------------------------------------------------------------*/

    /**
     * Register the Volunteer Opportunities custom post type
     *
     * @since 1.0.0
     */
    public function register_post_types() {
        register_post_type( 'csk_volunteer_opp', array(
            'labels' => array(
                'name'               => __( 'Volunteer Opportunities', 'csk-volunteer' ),
                'singular_name'      => __( 'Volunteer Opportunity', 'csk-volunteer' ),
                'add_new'            => __( 'Add New Opportunity', 'csk-volunteer' ),
                'add_new_item'       => __( 'Add New Volunteer Opportunity', 'csk-volunteer' ),
                'edit_item'          => __( 'Edit Opportunity', 'csk-volunteer' ),
                'view_item'          => __( 'View Opportunity', 'csk-volunteer' ),
                'search_items'       => __( 'Search Opportunities', 'csk-volunteer' ),
                'not_found'          => __( 'No opportunities found', 'csk-volunteer' ),
                'not_found_in_trash' => __( 'No opportunities found in Trash', 'csk-volunteer' ),
                'all_items'          => __( 'All Opportunities', 'csk-volunteer' ),
                'menu_name'          => __( 'Volunteer Opps', 'csk-volunteer' ),
            ),
            'public'        => true,
            'has_archive'   => true,
            'supports'      => array( 'title', 'editor', 'custom-fields', 'thumbnail' ),
            'show_in_rest'  => true,
            'rest_base'     => 'volunteer-opportunities',
            'menu_icon'     => 'dashicons-heart',
            'rewrite'       => array( 'slug' => 'volunteer-opportunities' ),
            'capability_type' => 'post',
            'map_meta_cap'  => true,
        ) );
    }

    /**
     * Register the Committee taxonomy
     *
     * @since 1.0.0
     */
    public function register_taxonomies() {
        register_taxonomy( 'csk_committee', array( 'csk_volunteer_opp' ), array(
            'labels' => array(
                'name'          => __( 'Committees', 'csk-volunteer' ),
                'singular_name' => __( 'Committee', 'csk-volunteer' ),
                'search_items'  => __( 'Search Committees', 'csk-volunteer' ),
                'all_items'     => __( 'All Committees', 'csk-volunteer' ),
                'edit_item'     => __( 'Edit Committee', 'csk-volunteer' ),
                'add_new_item'  => __( 'Add New Committee', 'csk-volunteer' ),
                'menu_name'     => __( 'Committees', 'csk-volunteer' ),
            ),
            'hierarchical' => true,
            'show_in_rest' => true,
            'rewrite'      => array( 'slug' => 'committee' ),
        ) );

        // Seed default committees on first activation
        $this->seed_committees();
    }

    /**
     * Register custom user role and capabilities for volunteer coordinators
     *
     * @since 1.0.0
     */
    public function register_user_roles() {
        // Add Volunteer Coordinator role (based on editor)
        if ( ! get_role( 'csk_volunteer_coordinator' ) ) {
            $editor = get_role( 'editor' );
            $caps   = $editor ? $editor->capabilities : array();
            $caps['csk_manage_volunteers'] = true;
            $caps['csk_view_support_requests'] = true;
            $caps['csk_manage_support_requests'] = true;
            add_role( 'csk_volunteer_coordinator', __( 'Volunteer Coordinator', 'csk-volunteer' ), $caps );
        }

        // Grant capabilities to administrators
        $admin = get_role( 'administrator' );
        if ( $admin ) {
            $admin->add_cap( 'csk_manage_volunteers' );
            $admin->add_cap( 'csk_view_support_requests' );
            $admin->add_cap( 'csk_manage_support_requests' );
        }
    }

    /**
     * Insert default CSK committees as taxonomy terms
     *
     * @since 1.0.0
     */
    private function seed_committees() {
        $committees = array(
            'Membership'               => 'Help CSK grow',
            'Haverim'                  => 'Small groups',
            'Programming'              => 'Fun stuff!',
            'Kiddush & Meal Help'      => 'Feed the soul',
            'Israel'                   => 'Programs, Financial Support & Connecting',
            'Youth'                    => 'Religious education and youth groups',
            'Strategic Planning'       => 'Our Future',
            'Spiritual Life & Holidays' => 'Shabbat Support and all Jewish holidays',
            'Social Action'            => 'Tikkun Olam',
            'Fundraising'              => 'The bottom line',
            'High Holidays'            => 'Get a jump on next year!',
            'Sunshine'                 => 'Outreach to our chaverim',
            'Sisterhood/Kol Isha'      => "Women's programming",
            "Men's Club"               => "Men's programming",
            'Ritual'                   => 'Dig into the spiritual life of CSK',
            'House & Renovation'       => 'Consider our space',
            'Gala'                     => 'Glitz and glam',
        );

        foreach ( $committees as $name => $description ) {
            if ( ! term_exists( $name, 'csk_committee' ) ) {
                wp_insert_term( $name, 'csk_committee', array(
                    'description' => $description,
                    'slug'        => sanitize_title( $name ),
                ) );
            }
        }
    }

    /* ------------------------------------------------------------------
     * REST API
     * ----------------------------------------------------------------*/

    /**
     * Register all custom REST API routes
     *
     * @since 1.0.0
     */
    public function register_api_routes() {
        $this->api = new CSK_Volunteer_API();
        $this->api->register_routes();
    }

    /* ------------------------------------------------------------------
     * Admin Menus & Assets
     * ----------------------------------------------------------------*/

    /**
     * Add admin menu pages
     *
     * @since 1.0.0
     */
    public function add_admin_menus() {
        // Main menu
        add_menu_page(
            __( 'CSK Volunteers', 'csk-volunteer' ),
            __( 'CSK Volunteers', 'csk-volunteer' ),
            'csk_manage_volunteers',
            'csk-volunteers',
            array( $this, 'render_admin_dashboard' ),
            'dashicons-heart',
            26
        );

        // Sub-pages
        add_submenu_page(
            'csk-volunteers',
            __( 'Dashboard', 'csk-volunteer' ),
            __( 'Dashboard', 'csk-volunteer' ),
            'csk_manage_volunteers',
            'csk-volunteers',
            array( $this, 'render_admin_dashboard' )
        );

        add_submenu_page(
            'csk-volunteers',
            __( 'Manage Opportunities', 'csk-volunteer' ),
            __( 'Opportunities', 'csk-volunteer' ),
            'csk_manage_volunteers',
            'csk-volunteer-opportunities',
            array( $this, 'render_admin_opportunities' )
        );

        add_submenu_page(
            'csk-volunteers',
            __( 'Support Requests', 'csk-volunteer' ),
            __( 'Support Requests', 'csk-volunteer' ),
            'csk_manage_support_requests',
            'csk-support-requests',
            array( $this, 'render_admin_support_requests' )
        );

        add_submenu_page(
            'csk-volunteers',
            __( 'Volunteer Directory', 'csk-volunteer' ),
            __( 'Directory', 'csk-volunteer' ),
            'csk_manage_volunteers',
            'csk-volunteer-directory',
            array( $this, 'render_admin_directory' )
        );

        add_submenu_page(
            'csk-volunteers',
            __( 'Templates', 'csk-volunteer' ),
            __( 'Templates', 'csk-volunteer' ),
            'csk_manage_volunteers',
            'csk-volunteer-templates',
            array( $this, 'render_admin_templates' )
        );

        add_submenu_page(
            'csk-volunteers',
            __( 'Settings', 'csk-volunteer' ),
            __( 'Settings', 'csk-volunteer' ),
            'manage_options',
            'csk-volunteer-settings',
            array( $this, 'render_admin_settings' )
        );
    }

    /**
     * Enqueue admin CSS and JS on plugin pages only
     *
     * @since 1.0.0
     * @param string $hook The current admin page hook suffix.
     */
    public function enqueue_admin_assets( $hook ) {
        // Only load on our plugin pages
        $plugin_pages = array(
            'toplevel_page_csk-volunteers',
            'csk-volunteers_page_csk-volunteer-opportunities',
            'csk-volunteers_page_csk-support-requests',
            'csk-volunteers_page_csk-volunteer-directory',
            'csk-volunteers_page_csk-volunteer-templates',
            'csk-volunteers_page_csk-volunteer-settings',
        );

        if ( ! in_array( $hook, $plugin_pages, true ) ) {
            return;
        }

        wp_enqueue_style(
            'csk-admin-styles',
            CSK_VOLUNTEER_PLUGIN_URL . 'css/admin-styles.css',
            array(),
            CSK_VOLUNTEER_VERSION
        );

        wp_enqueue_script(
            'csk-admin-dashboard',
            CSK_VOLUNTEER_PLUGIN_URL . 'js/admin-dashboard.js',
            array(),
            CSK_VOLUNTEER_VERSION,
            true
        );

        wp_localize_script( 'csk-admin-dashboard', 'cskAdminData', array(
            'apiUrl'      => esc_url_raw( rest_url( 'csk/v1/' ) ),
            'nonce'       => wp_create_nonce( 'wp_rest' ),
            'currentUser' => wp_get_current_user(),
            'pluginUrl'   => CSK_VOLUNTEER_PLUGIN_URL,
        ) );
    }

    /* ------------------------------------------------------------------
     * Frontend Shortcodes
     * ----------------------------------------------------------------*/

    /**
     * Render the main volunteer system shortcode [csk_volunteer_system]
     *
     * @since  1.0.0
     * @param  array $atts Shortcode attributes.
     * @return string      HTML output.
     */
    public function render_shortcode( $atts ) {
        $atts = shortcode_atts( array(
            'view'      => 'browse',   // browse | my-signups
            'committee' => '',
        ), $atts, 'csk_volunteer_system' );

        // Enqueue frontend assets
        $this->enqueue_frontend_assets();

        ob_start();
        include CSK_VOLUNTEER_PLUGIN_DIR . 'frontend-templates/opportunity-list.php';
        return ob_get_clean();
    }

    /**
     * Render the support request shortcode [csk_support_request]
     *
     * @since  1.0.0
     * @param  array $atts Shortcode attributes.
     * @return string      HTML output.
     */
    public function render_support_request_shortcode( $atts ) {
        $atts = shortcode_atts( array(), $atts, 'csk_support_request' );

        $this->enqueue_frontend_assets();

        ob_start();
        include CSK_VOLUNTEER_PLUGIN_DIR . 'frontend-templates/support-request-form.php';
        return ob_get_clean();
    }

    /**
     * Enqueue all frontend CSS and JS
     *
     * @since 1.0.0
     */
    private function enqueue_frontend_assets() {
        // Alpine.js (CDN)
        wp_enqueue_script(
            'alpine-js',
            'https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js',
            array(),
            '3.13.0',
            array( 'strategy' => 'defer' )
        );

        // API helpers
        wp_enqueue_script(
            'csk-api',
            CSK_VOLUNTEER_PLUGIN_URL . 'js/api.js',
            array(),
            CSK_VOLUNTEER_VERSION,
            true
        );

        // Main application
        wp_enqueue_script(
            'csk-volunteer-app',
            CSK_VOLUNTEER_PLUGIN_URL . 'js/volunteer-system.js',
            array( 'csk-api' ),
            CSK_VOLUNTEER_VERSION,
            true
        );

        // Frontend styles
        wp_enqueue_style(
            'csk-volunteer-styles',
            CSK_VOLUNTEER_PLUGIN_URL . 'css/volunteer-system.css',
            array(),
            CSK_VOLUNTEER_VERSION
        );

        // Localise data for JS
        $current_user = wp_get_current_user();
        wp_localize_script( 'csk-volunteer-app', 'cskData', array(
            'apiUrl'      => esc_url_raw( rest_url( 'csk/v1/' ) ),
            'nonce'       => wp_create_nonce( 'wp_rest' ),
            'currentUser' => array(
                'ID'           => $current_user->ID,
                'display_name' => $current_user->display_name,
                'user_email'   => $current_user->user_email,
            ),
            'committees'  => $this->get_committee_list(),
            'pluginUrl'   => CSK_VOLUNTEER_PLUGIN_URL,
            'isLoggedIn'  => is_user_logged_in(),
        ) );
    }

    /**
     * Return a simple array of committee names for the frontend
     *
     * @since  1.0.0
     * @return array
     */
    private function get_committee_list() {
        $terms = get_terms( array(
            'taxonomy'   => 'csk_committee',
            'hide_empty' => false,
            'orderby'    => 'name',
            'order'      => 'ASC',
        ) );

        if ( is_wp_error( $terms ) ) {
            // Fallback list
            return array(
                'Membership', 'Haverim', 'Programming', 'Kiddush & Meal Help',
                'Israel', 'Youth', 'Strategic Planning', 'Spiritual Life & Holidays',
                'Social Action', 'Fundraising', 'High Holidays', 'Sunshine',
                'Sisterhood/Kol Isha', "Men's Club", 'Ritual', 'House & Renovation',
                'Gala',
            );
        }

        return wp_list_pluck( $terms, 'name' );
    }

    /* ------------------------------------------------------------------
     * Admin Page Renderers
     * ----------------------------------------------------------------*/

    /**
     * Render admin dashboard page
     *
     * @since 1.0.0
     */
    public function render_admin_dashboard() {
        include CSK_VOLUNTEER_PLUGIN_DIR . 'admin-templates/dashboard.php';
    }

    /**
     * Render admin opportunity management page
     *
     * @since 1.0.0
     */
    public function render_admin_opportunities() {
        include CSK_VOLUNTEER_PLUGIN_DIR . 'admin-templates/opportunity-form.php';
    }

    /**
     * Render admin support requests page
     *
     * @since 1.0.0
     */
    public function render_admin_support_requests() {
        include CSK_VOLUNTEER_PLUGIN_DIR . 'admin-templates/dashboard.php';
    }

    /**
     * Render admin volunteer directory page
     *
     * @since 1.0.0
     */
    public function render_admin_directory() {
        include CSK_VOLUNTEER_PLUGIN_DIR . 'admin-templates/dashboard.php';
    }

    /**
     * Render admin templates page
     *
     * @since 1.0.0
     */
    public function render_admin_templates() {
        include CSK_VOLUNTEER_PLUGIN_DIR . 'admin-templates/dashboard.php';
    }

    /**
     * Render admin settings page
     *
     * @since 1.0.0
     */
    public function render_admin_settings() {
        include CSK_VOLUNTEER_PLUGIN_DIR . 'admin-templates/settings.php';
    }

    /* ------------------------------------------------------------------
     * Cron Callbacks
     * ----------------------------------------------------------------*/

    /**
     * Nightly ShulCloud member sync
     *
     * @since 1.0.0
     */
    public function run_nightly_sync() {
        $sync = new CSK_ShulCloud_Sync();
        $sync->sync_members();
    }

    /**
     * Send daily volunteer digest emails
     *
     * @since 1.0.0
     */
    public function run_daily_digest() {
        CSK_Email_Templates::send_daily_digest();
    }

    /**
     * Send weekly volunteer newsletter
     *
     * @since 1.0.0
     */
    public function run_weekly_newsletter() {
        CSK_Email_Templates::send_weekly_newsletter();
    }

    /* ------------------------------------------------------------------
     * ICS Calendar Download
     * ----------------------------------------------------------------*/

    /**
     * Handle .ics file download requests
     *
     * Triggered by ?csk_ics=signup&id={signup_id}
     *
     * @since 1.0.0
     */
    public function handle_ics_download() {
        if ( ! isset( $_GET['csk_ics'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
            return;
        }

        $type = sanitize_text_field( wp_unslash( $_GET['csk_ics'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
        if ( 'signup' !== $type || ! isset( $_GET['id'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
            return;
        }

        $signup_id = absint( $_GET['id'] ); // phpcs:ignore WordPress.Security.NonceVerification

        global $wpdb;
        $signups_table = $wpdb->prefix . 'csk_volunteer_signups';
        $opps_table    = $wpdb->prefix . 'csk_volunteer_opportunities';

        $signup = $wpdb->get_row( $wpdb->prepare(
            "SELECT s.*, o.title, o.start_datetime, o.end_datetime, o.location, o.description
             FROM {$signups_table} s
             JOIN {$opps_table} o ON s.opportunity_id = o.id
             WHERE s.id = %d",
            $signup_id
        ) );

        if ( ! $signup || ! $signup->start_datetime ) {
            wp_die( esc_html__( 'Calendar event not available.', 'csk-volunteer' ) );
        }

        $dtstart = gmdate( 'Ymd\THis\Z', strtotime( $signup->start_datetime ) );
        $dtend   = $signup->end_datetime
            ? gmdate( 'Ymd\THis\Z', strtotime( $signup->end_datetime ) )
            : gmdate( 'Ymd\THis\Z', strtotime( $signup->start_datetime . ' +2 hours' ) );

        $ics  = "BEGIN:VCALENDAR\r\n";
        $ics .= "VERSION:2.0\r\n";
        $ics .= "PRODID:-//CSK//Volunteer System//EN\r\n";
        $ics .= "BEGIN:VEVENT\r\n";
        $ics .= "UID:csk-signup-{$signup_id}@shaareikodesh.org\r\n";
        $ics .= "DTSTART:{$dtstart}\r\n";
        $ics .= "DTEND:{$dtend}\r\n";
        $ics .= 'SUMMARY:' . $this->ics_escape( $signup->title ) . "\r\n";
        $ics .= 'DESCRIPTION:' . $this->ics_escape( wp_strip_all_tags( $signup->description ) ) . "\r\n";
        if ( $signup->location ) {
            $ics .= 'LOCATION:' . $this->ics_escape( $signup->location ) . "\r\n";
        }
        $ics .= "STATUS:CONFIRMED\r\n";
        $ics .= "END:VEVENT\r\n";
        $ics .= "END:VCALENDAR\r\n";

        header( 'Content-Type: text/calendar; charset=utf-8' );
        header( 'Content-Disposition: attachment; filename="csk-volunteer-' . $signup_id . '.ics"' );
        echo $ics; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        exit;
    }

    /**
     * Escape a string for ICS format
     *
     * @since  1.0.0
     * @param  string $text Text to escape.
     * @return string
     */
    private function ics_escape( $text ) {
        $text = str_replace( array( "\\", ';', ',' ), array( "\\\\", '\;', '\,' ), $text );
        $text = str_replace( array( "\r\n", "\n", "\r" ), '\n', $text );
        return $text;
    }

    /* ------------------------------------------------------------------
     * Misc
     * ----------------------------------------------------------------*/

    /**
     * Add Settings link on the Plugins page
     *
     * @since  1.0.0
     * @param  array $links Existing plugin action links.
     * @return array
     */
    public function plugin_action_links( $links ) {
        $settings_link = sprintf(
            '<a href="%s">%s</a>',
            admin_url( 'admin.php?page=csk-volunteer-settings' ),
            __( 'Settings', 'csk-volunteer' )
        );
        array_unshift( $links, $settings_link );
        return $links;
    }
}

// Boot the plugin
CSK_Volunteer_System::get_instance();
