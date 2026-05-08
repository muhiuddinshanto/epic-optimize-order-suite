<?php
/**
 * Plugin Name: Epic Optimize Order Manager Suite
 * Plugin URI: https://epicoptimize.com
 * Description: Combined plugin for Order Manager dashboard, category-based order restriction, WooCommerce order limit by IP, custom login branding, and admin settings. HPOS compatible.
 * Version: 2.0.0
 * Author: Epic Optimize
 * Text Domain: epic-optimize-suite
 * Requires at least: 5.0
 * Tested up to: 6.4
 * WC requires at least: 4.0
 * WC tested up to: 8.5
 * Requires PHP: 7.4
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! class_exists( 'Epic_Optimize_Order_Manager_Suite' ) ) {

    final class Epic_Optimize_Order_Manager_Suite {

        const VERSION = '2.0.0';
        const TEXT_DOMAIN = 'epic-optimize-suite';
        const ORDER_MANAGER_ROLE = 'order_manager';
        const META_ALLOWED_CATS = 'epic_allowed_product_categories';
        const OPTION_SELECTED_USER = 'epic_optimize_order_manager_user';
        const OPTION_CUSTOM_LOGO = 'epic_optimize_custom_logo';

        private static $instance = null;

        public static function instance() {
            if ( null === self::$instance ) {
                self::$instance = new self();
            }
            return self::$instance;
        }

        private function __construct() {
            add_action( 'before_woocommerce_init', array( $this, 'declare_hpos_compatibility' ) );
            add_action( 'plugins_loaded', array( $this, 'load_textdomain' ) );
            add_action( 'init', array( $this, 'ensure_order_manager_role' ) );

            register_activation_hook( __FILE__, array( $this, 'activate_plugin' ) );

            // User profile category restriction fields.
            add_action( 'show_user_profile', array( $this, 'render_user_category_fields' ) );
            add_action( 'edit_user_profile', array( $this, 'render_user_category_fields' ) );
            add_action( 'personal_options_update', array( $this, 'save_user_category_fields' ) );
            add_action( 'edit_user_profile_update', array( $this, 'save_user_category_fields' ) );

            // Order restriction by category.
            add_filter( 'woocommerce_order_query_args', array( $this, 'restrict_orders_by_category' ), 999 );
            add_filter( 'request', array( $this, 'restrict_legacy_order_list_request' ), 999 );

            // Login branding.
            add_action( 'login_enqueue_scripts', array( $this, 'customize_login_logo' ) );
            add_filter( 'login_headerurl', array( $this, 'login_logo_url' ) );
            add_filter( 'login_redirect', array( $this, 'login_redirect' ), 10, 3 );

            // Dashboard and admin restrictions.
            add_action( 'admin_menu', array( $this, 'register_dashboard_menu' ) );
            add_action( 'admin_menu', array( $this, 'register_settings_menu' ) );
            add_action( 'admin_init', array( $this, 'register_settings' ) );
            add_action( 'admin_init', array( $this, 'assign_selected_user_role' ) );
            add_action( 'admin_init', array( $this, 'restrict_admin_access' ), 100 );
            add_action( 'after_setup_theme', array( $this, 'hide_admin_bar' ) );
            add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
            add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_media_uploader' ) );

            // Frontend and order-limit feature.
            add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_frontend_assets' ) );
            add_action( 'woocommerce_after_checkout_validation', array( $this, 'restrict_multiple_orders_by_ip' ), 10, 2 );
        }

        public function declare_hpos_compatibility() {
            if ( class_exists( '\\Automattic\\WooCommerce\\Utilities\\FeaturesUtil' ) ) {
                \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
            }
        }

        public function load_textdomain() {
            load_plugin_textdomain( self::TEXT_DOMAIN, false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
        }

        public function activate_plugin() {
            $this->ensure_order_manager_role();

            $defaults = array(
                'wolip_enable_time_limit' => 'no',
                'wolip_limit_value'       => 7,
                'wolip_limit_unit'        => 'days',
                'wolip_whitelisted_ips'   => array( '127.0.0.1' ),
                'wolip_messenger_link'    => 'https://www.facebook.com/messages/t/840155665843886',
                'wolip_whatsapp_number'   => '8801979695914',
                'wolip_whatsapp_message'  => 'Hello, I need to place an urgent order',
                'wolip_button_style'      => 'gradient',
                'wolip_error_icon'        => 'warning',
            );

            foreach ( $defaults as $key => $value ) {
                if ( false === get_option( $key ) ) {
                    update_option( $key, $value );
                }
            }
        }

        public function ensure_order_manager_role() {
            if ( ! get_role( self::ORDER_MANAGER_ROLE ) ) {
                add_role(
                    self::ORDER_MANAGER_ROLE,
                    'Order Manager',
                    array(
                        'read'                    => true,
                        'order_manager'           => true,
                        'edit_shop_orders'        => true,
                        'read_shop_orders'        => true,
                        'edit_others_shop_orders' => true,
                        'edit_products'           => true,
                        'read_products'           => true,
                        'edit_others_products'    => true,
                        'publish_products'        => true,
                        'edit_published_products' => true,
                        'manage_woocommerce'      => true,
                        'view_admin_dashboard'    => true,
                        'view_woocommerce_reports'=> true,
                    )
                );
            }
        }

        private function get_logo_url() {
            $custom_logo = get_option( self::OPTION_CUSTOM_LOGO, '' );
            return ! empty( $custom_logo ) ? esc_url( $custom_logo ) : 'https://muhiuddin.usapharmaonline.com/wp-content/uploads/2025/05/Epic-Optimizze.png';
        }

        public function customize_login_logo() {
            $logo_url = $this->get_logo_url();
            ?>
            <style type="text/css">
                body.login div#login h1 a {
                    background-image: url('<?php echo esc_url( $logo_url ); ?>') !important;
                    background-size: contain !important;
                    background-repeat: no-repeat !important;
                    background-position: center !important;
                    width: 100% !important;
                    height: 120px !important;
                    margin: 0 auto 10px !important;
                    display: block !important;
                    text-indent: -9999px;
                    animation: logoScaleUp 0.8s ease-in-out;
                }
                body.login div#login h1::after {
                    content: 'Epic Optimize';
                    display: block;
                    text-align: center;
                    font-size: 20px;
                    font-weight: 700;
                    color: transparent;
                    background: linear-gradient(90deg, #0073aa, #00a0d2);
                    -webkit-background-clip: text;
                    background-clip: text;
                    margin: 10px 0 20px;
                    font-family: Arial, sans-serif;
                    text-shadow: 0 2px 4px rgba(0,0,0,0.2);
                }
                @keyframes logoScaleUp {
                    from { opacity: 0; transform: scale(0.8); }
                    to { opacity: 1; transform: scale(1); }
                }
            </style>
            <?php
        }

        public function login_logo_url() {
            return home_url();
        }

        public function render_user_category_fields( $user ) {
            if ( ! in_array( self::ORDER_MANAGER_ROLE, (array) $user->roles, true ) && ! current_user_can( 'manage_options' ) ) {
                return;
            }

            $selected_cats = get_user_meta( $user->ID, self::META_ALLOWED_CATS, true );
            if ( ! is_array( $selected_cats ) ) {
                $selected_cats = array();
            }

            $categories = get_terms(
                array(
                    'taxonomy'   => 'product_cat',
                    'hide_empty' => false,
                )
            );

            wp_nonce_field( 'epic_save_allowed_categories', 'epic_allowed_categories_nonce' );
            ?>
            <h3><?php esc_html_e( 'Allowed Order Categories', self::TEXT_DOMAIN ); ?></h3>
            <table class="form-table">
                <tr>
                    <th><label><?php esc_html_e( 'Select Categories', self::TEXT_DOMAIN ); ?></label></th>
                    <td>
                        <div style="max-height: 200px; overflow-y: auto; border: 1px solid #ccc; padding: 10px; border-radius: 5px;">
                            <?php if ( ! empty( $categories ) && ! is_wp_error( $categories ) ) : ?>
                                <?php foreach ( $categories as $category ) : ?>
                                    <label style="display:block; margin-bottom:5px;">
                                        <input type="checkbox" name="epic_allowed_product_categories[]" value="<?php echo esc_attr( $category->term_id ); ?>" <?php checked( in_array( (int) $category->term_id, array_map( 'intval', $selected_cats ), true ) ); ?>>
                                        <?php echo esc_html( $category->name ); ?>
                                    </label>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                        <p class="description">সিলেক্ট করা ক্যাটাগরির প্রোডাক্ট যে অর্ডারে আছে, শুধু সেই অর্ডারগুলোই এই ইউজার দেখতে পাবে।</p>
                    </td>
                </tr>
            </table>
            <?php
        }

        public function save_user_category_fields( $user_id ) {
            if ( ! current_user_can( 'edit_user', $user_id ) ) {
                return false;
            }

            if ( ! isset( $_POST['epic_allowed_categories_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['epic_allowed_categories_nonce'] ) ), 'epic_save_allowed_categories' ) ) {
                return false;
            }

            $categories = isset( $_POST['epic_allowed_product_categories'] ) ? (array) wp_unslash( $_POST['epic_allowed_product_categories'] ) : array();
            $categories = array_map( 'intval', $categories );
            update_user_meta( $user_id, self::META_ALLOWED_CATS, $categories );
        }

        public function restrict_orders_by_category( $query_args ) {
            if ( ! is_admin() ) {
                return $query_args;
            }

            $user = wp_get_current_user();
            if ( ! in_array( self::ORDER_MANAGER_ROLE, (array) $user->roles, true ) ) {
                return $query_args;
            }

            $allowed_categories = get_user_meta( $user->ID, self::META_ALLOWED_CATS, true );
            $allowed_categories = array_filter( array_map( 'intval', (array) $allowed_categories ) );

            if ( empty( $allowed_categories ) ) {
                $query_args['post__in'] = array( 0 );
                return $query_args;
            }

            global $wpdb;
            $placeholders = implode( ',', array_fill( 0, count( $allowed_categories ), '%d' ) );

            $sql = $wpdb->prepare(
                "SELECT DISTINCT items.order_id
                FROM {$wpdb->prefix}woocommerce_order_items AS items
                INNER JOIN {$wpdb->prefix}woocommerce_order_itemmeta AS itemmeta ON items.order_item_id = itemmeta.order_item_id
                INNER JOIN {$wpdb->prefix}term_relationships AS tr ON itemmeta.meta_value = tr.object_id
                INNER JOIN {$wpdb->prefix}term_taxonomy AS tt ON tr.term_taxonomy_id = tt.term_taxonomy_id
                WHERE itemmeta.meta_key = '_product_id'
                AND tt.taxonomy = 'product_cat'
                AND tt.term_id IN ($placeholders)",
                $allowed_categories
            );

            $order_ids = $wpdb->get_col( $sql );

            $query_args['post__in'] = ! empty( $order_ids ) ? array_map( 'intval', $order_ids ) : array( 0 );
            return $query_args;
        }

        public function restrict_legacy_order_list_request( $vars ) {
            global $pagenow, $typenow;

            if ( is_admin() && ( ( 'edit.php' === $pagenow && 'shop_order' === $typenow ) || ( isset( $_GET['page'] ) && 'wc-orders' === $_GET['page'] ) ) ) {
                $vars = $this->restrict_orders_by_category( $vars );
            }

            return $vars;
        }

        public function register_dashboard_menu() {
            if ( current_user_can( self::ORDER_MANAGER_ROLE ) ) {
                add_menu_page(
                    'Order Manager Dashboard',
                    'Home',
                    self::ORDER_MANAGER_ROLE,
                    'order-manager-dashboard',
                    array( $this, 'render_dashboard_page' ),
                    'dashicons-admin-home',
                    1
                );
            }
        }

        public function enqueue_admin_assets( $hook ) {
            wp_enqueue_style( 'epic-optimize-admin-fonts', 'https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&family=Orbitron:wght@400;500;700&display=swap', array(), null );

            if ( false !== strpos( $hook, 'epic-optimize-settings' ) || false !== strpos( $hook, 'wolip-settings' ) ) {
                wp_enqueue_style( 'epic-order-suite-admin', plugin_dir_url( __FILE__ ) . 'assets/admin.css', array(), self::VERSION );
                wp_enqueue_script( 'epic-order-suite-admin', plugin_dir_url( __FILE__ ) . 'assets/admin.js', array( 'jquery' ), self::VERSION, true );
            }
        }

        public function enqueue_frontend_assets() {
            if ( function_exists( 'is_checkout' ) && is_checkout() ) {
                wp_enqueue_style( 'epic-order-suite-frontend', plugin_dir_url( __FILE__ ) . 'assets/frontend.css', array(), self::VERSION );
            }
        }

        public function render_dashboard_page() {
            $user = wp_get_current_user();
            $username = $user->display_name ? $user->display_name : 'User';
            $logo_url = $this->get_logo_url();
            ?>
            <div class="wrap">
                <div style="text-align:center; padding:30px 20px; max-width:800px; margin:0 auto; background:linear-gradient(135deg, #0f172a 0%, #1e3a8a 100%); min-height:100vh;">
                    <img src="<?php echo esc_url( $logo_url ); ?>" alt="Epic Optimize Logo" style="max-width:220px; height:auto; margin-bottom:20px; filter:drop-shadow(0 0 20px #06b6d4); animation:neonPulse 2s infinite ease-in-out;">
                    <h1 class="welcome-header" style="font-size:32px; color:#e2e8f0; font-family:'Orbitron', sans-serif; font-weight:700; text-shadow:0 0 10px #06b6d4, 0 0 20px #06b6d4; animation:glitch 1.5s infinite alternate;">Welcome, <?php echo esc_html( $username ); ?>!</h1>
                    <div class="quick-actions" style="display:grid; grid-template-columns:repeat(auto-fit, minmax(150px, 1fr)); gap:15px; margin-bottom:30px;">
                        <a href="<?php echo esc_url( admin_url( 'edit.php?post_type=shop_order' ) ); ?>" class="neon-button" style="display:flex; align-items:center; justify-content:center; background:linear-gradient(45deg, #06b6d4, #3b82f6); color:#e2e8f0; padding:12px 20px; border-radius:8px; text-decoration:none; font-family:'Orbitron', sans-serif; font-size:14px; box-shadow:0 0 10px #06b6d4;">অর্ডারগুলো</a>
                        <a href="<?php echo esc_url( admin_url( 'edit.php?post_type=product' ) ); ?>" class="neon-button" style="display:flex; align-items:center; justify-content:center; background:linear-gradient(45deg, #06b6d4, #3b82f6); color:#e2e8f0; padding:12px 20px; border-radius:8px; text-decoration:none; font-family:'Orbitron', sans-serif; font-size:14px; box-shadow:0 0 10px #06b6d4;">সব প্রোডাক্ট</a>
                        <a href="<?php echo esc_url( admin_url( 'post-new.php?post_type=product' ) ); ?>" class="neon-button" style="display:flex; align-items:center; justify-content:center; background:linear-gradient(45deg, #06b6d4, #3b82f6); color:#e2e8f0; padding:12px 20px; border-radius:8px; text-decoration:none; font-family:'Orbitron', sans-serif; font-size:14px; box-shadow:0 0 10px #06b6d4;">নতুন প্রোডাক্ট যোগ</a>
                        <a href="<?php echo esc_url( admin_url( 'admin.php?page=wc-admin&path=/analytics/overview' ) ); ?>" class="neon-button" style="display:flex; align-items:center; justify-content:center; background:linear-gradient(45deg, #06b6d4, #3b82f6); color:#e2e8f0; padding:12px 20px; border-radius:8px; text-decoration:none; font-family:'Orbitron', sans-serif; font-size:14px; box-shadow:0 0 10px #06b6d4;">বিশ্লেষণ</a>
                    </div>
                    <div class="epic-optimize-welcome" style="background:rgba(15, 23, 42, 0.8); border:1px solid #06b6d4; border-radius:16px; padding:30px; max-width:600px; margin:20px auto; box-shadow:0 0 20px rgba(6, 182, 212, 0.5); font-family:'Poppins', sans-serif; line-height:1.8;">
                        <p style="font-size:16px; color:#06b6d4;"><span>🌌</span> প্রিয় <strong style="color:#e2e8f0;"><?php echo esc_html( $username ); ?></strong>,<br>Epic Optimize এ আপনাকে আন্তরিক স্বাগতম!</p>
                        <p style="font-size:14px; color:#94a3b8;">এখান থেকে আপনি আপনার ওয়েবসাইটের অর্ডার, প্রোডাক্ট এবং অন্যান্য গুরুত্বপূর্ণ বিষয়গুলো সহজেই নিয়ন্ত্রণ করতে পারবেন।</p>
                        <h3 style="font-size:18px; color:#e2e8f0; font-family:'Orbitron', sans-serif;">🚀 আপনার পরবর্তী করণীয়:</h3>
                        <ul style="text-align:left; font-size:14px; color:#94a3b8; padding-left:25px;">
                            <li>আপনার প্রোডাক্ট যোগ করুন বা সম্পাদনা করুন</li>
                            <li>অর্ডারগুলো মনিটর করুন</li>
                            <li>প্রয়োজন হলে আমাদের সাপোর্ট টিমের সাথে যোগাযোগ করুন</li>
                            <li>ওয়েবসাইটের বিভিন্ন ফিচার এক্সপ্লোর করুন</li>
                        </ul>
                        <p style="font-size:14px; color:#e2e8f0; margin-top:25px;">
                            <strong>WhatsApp:</strong><br>
                            <a href="https://wa.me/+8801987363537" target="_blank" class="neon-button" style="display:inline-block; background:linear-gradient(45deg, #06b6d4, #3b82f6); color:#e2e8f0; padding:10px 20px; border-radius:8px; text-decoration:none; margin-top:10px;">+8801987363537 💬</a>
                        </p>
                        <p style="font-size:14px; color:#e2e8f0; margin-top:15px;">
                            <strong>ওয়েবসাইট:</strong><br>
                            <a href="https://www.epicoptimize.com" target="_blank" class="neon-button" style="display:inline-block; background:linear-gradient(45deg, #06b6d4, #3b82f6); color:#e2e8f0; padding:10px 20px; border-radius:8px; text-decoration:none; margin-top:10px;">www.epicoptimize.com 🌐</a>
                        </p>
                    </div>
                    <style>
                        .neon-button:hover { transform: scale(1.05); box-shadow: 0 0 20px #06b6d4, 0 0 30px #3b82f6; }
                        @keyframes neonPulse { 0% { box-shadow: 0 0 10px #06b6d4; } 50% { box-shadow: 0 0 20px #06b6d4, 0 0 30px #06b6d4; } 100% { box-shadow: 0 0 10px #06b6d4; } }
                        @keyframes glitch { 0% { transform: translate(0); } 20% { transform: translate(-2px, 2px); } 40% { transform: translate(-2px, -2px); } 60% { transform: translate(2px, 2px); } 80% { transform: translate(2px, -2px); } 100% { transform: translate(0); } }
                        @media (max-width: 600px) { .quick-actions { grid-template-columns: 1fr; } .welcome-header { font-size: 24px; } }
                    </style>
                </div>
            </div>
            <?php
        }

        public function login_redirect( $redirect_to, $request, $user ) {
            if ( isset( $user->roles ) && in_array( self::ORDER_MANAGER_ROLE, (array) $user->roles, true ) ) {
                return admin_url( 'admin.php?page=order-manager-dashboard' );
            }
            return $redirect_to;
        }

        public function hide_admin_bar() {
            if ( current_user_can( self::ORDER_MANAGER_ROLE ) ) {
                show_admin_bar( false );
            }
        }

        public function restrict_admin_access() {
            if ( current_user_can( self::ORDER_MANAGER_ROLE ) && ! defined( 'DOING_AJAX' ) && ! wp_doing_cron() ) {
                global $pagenow;
                if ( in_array( $pagenow, array( 'edit.php', 'options-general.php' ), true ) && ! isset( $_GET['post_type'] ) ) {
                    wp_safe_redirect( admin_url( 'admin.php?page=order-manager-dashboard' ) );
                    exit;
                }
            }
        }

        public function register_settings_menu() {
            add_options_page(
                'Epic Optimize Dashboard Settings',
                'Epic Optimize Dashboard',
                'manage_options',
                'epic-optimize-settings',
                array( $this, 'render_settings_page' )
            );
        }

        public function render_settings_page() {
            $current_ip = class_exists( 'WC_Geolocation' ) ? WC_Geolocation::get_ip_address() : '';
            ?>
            <div class="wrap wolip-settings-wrap">
                <h1>Epic Optimize Suite Settings</h1>
                <form method="post" action="options.php">
                    <?php
                    settings_fields( 'epic_optimize_settings_group' );
                    do_settings_sections( 'epic-optimize-settings' );
                    submit_button();
                    ?>
                </form>
                <?php if ( $current_ip ) : ?>
                    <p><strong>Your current IP:</strong> <code><?php echo esc_html( $current_ip ); ?></code></p>
                <?php endif; ?>
            </div>
            <?php
        }

        public function register_settings() {
            register_setting( 'epic_optimize_settings_group', self::OPTION_SELECTED_USER, array( 'sanitize_callback' => 'absint' ) );
            register_setting( 'epic_optimize_settings_group', self::OPTION_CUSTOM_LOGO, array( 'sanitize_callback' => 'esc_url_raw' ) );
            register_setting( 'epic_optimize_settings_group', 'wolip_enable_time_limit', array( 'sanitize_callback' => array( $this, 'sanitize_yes_no' ) ) );
            register_setting( 'epic_optimize_settings_group', 'wolip_limit_value', array( 'sanitize_callback' => 'absint' ) );
            register_setting( 'epic_optimize_settings_group', 'wolip_limit_unit', array( 'sanitize_callback' => array( $this, 'sanitize_limit_unit' ) ) );
            register_setting( 'epic_optimize_settings_group', 'wolip_whitelisted_ips', array( 'sanitize_callback' => array( $this, 'sanitize_whitelisted_ips' ) ) );
            register_setting( 'epic_optimize_settings_group', 'wolip_messenger_link', array( 'sanitize_callback' => 'esc_url_raw' ) );
            register_setting( 'epic_optimize_settings_group', 'wolip_whatsapp_number', array( 'sanitize_callback' => 'sanitize_text_field' ) );
            register_setting( 'epic_optimize_settings_group', 'wolip_whatsapp_message', array( 'sanitize_callback' => 'sanitize_text_field' ) );
            register_setting( 'epic_optimize_settings_group', 'wolip_button_style', array( 'sanitize_callback' => array( $this, 'sanitize_button_style' ) ) );
            register_setting( 'epic_optimize_settings_group', 'wolip_error_icon', array( 'sanitize_callback' => array( $this, 'sanitize_error_icon' ) ) );

            add_settings_section( 'epic_optimize_main_section', 'Dashboard Configuration', array( $this, 'settings_section_callback' ), 'epic-optimize-settings' );
            add_settings_field( self::OPTION_SELECTED_USER, 'Select Order Manager User', array( $this, 'user_field_callback' ), 'epic-optimize-settings', 'epic_optimize_main_section' );
            add_settings_field( self::OPTION_CUSTOM_LOGO, 'Custom Logo', array( $this, 'logo_field_callback' ), 'epic-optimize-settings', 'epic_optimize_main_section' );
            add_settings_field( 'wolip_enable_time_limit', 'Enable Time Limit', array( $this, 'time_limit_field_callback' ), 'epic-optimize-settings', 'epic_optimize_main_section' );
            add_settings_field( 'wolip_limit_value', 'Waiting Period', array( $this, 'waiting_period_field_callback' ), 'epic-optimize-settings', 'epic_optimize_main_section' );
            add_settings_field( 'wolip_whitelisted_ips', 'Whitelisted IPs', array( $this, 'whitelist_field_callback' ), 'epic-optimize-settings', 'epic_optimize_main_section' );
            add_settings_field( 'wolip_messenger_link', 'Messenger Link', array( $this, 'messenger_field_callback' ), 'epic-optimize-settings', 'epic_optimize_main_section' );
            add_settings_field( 'wolip_whatsapp_number', 'WhatsApp Number', array( $this, 'whatsapp_number_field_callback' ), 'epic-optimize-settings', 'epic_optimize_main_section' );
            add_settings_field( 'wolip_whatsapp_message', 'WhatsApp Message', array( $this, 'whatsapp_message_field_callback' ), 'epic-optimize-settings', 'epic_optimize_main_section' );
            add_settings_field( 'wolip_button_style', 'Button Style', array( $this, 'button_style_field_callback' ), 'epic-optimize-settings', 'epic_optimize_main_section' );
            add_settings_field( 'wolip_error_icon', 'Error Icon', array( $this, 'error_icon_field_callback' ), 'epic-optimize-settings', 'epic_optimize_main_section' );
        }

        public function settings_section_callback() {
            echo '<p>Configure dashboard, logo, order manager role assignment, and IP order limit settings.</p>';
        }

        public function user_field_callback() {
            $selected_user_id = get_option( self::OPTION_SELECTED_USER, '' );
            $users = get_users( array( 'role__not_in' => array( 'administrator' ) ) );
            echo '<select name="' . esc_attr( self::OPTION_SELECTED_USER ) . '"><option value="">Select a user</option>';
            foreach ( $users as $user ) {
                echo '<option value="' . esc_attr( $user->ID ) . '" ' . selected( $selected_user_id, $user->ID, false ) . '>' . esc_html( $user->display_name . ' (' . $user->user_login . ')' ) . '</option>';
            }
            echo '</select><p class="description">Select a user to assign the Order Manager role.</p>';
        }

        public function logo_field_callback() {
            $custom_logo = get_option( self::OPTION_CUSTOM_LOGO, '' );
            ?>
            <input type="text" name="<?php echo esc_attr( self::OPTION_CUSTOM_LOGO ); ?>" id="epic_optimize_custom_logo" value="<?php echo esc_attr( $custom_logo ); ?>" readonly style="width:300px;" />
            <input type="button" class="button" value="Upload Logo" id="epic_optimize_upload_logo_button" />
            <p class="description">Upload a logo to display on login page and dashboard.</p>
            <?php if ( $custom_logo ) : ?>
                <p><img src="<?php echo esc_url( $custom_logo ); ?>" style="max-width:220px; height:auto;" alt="Logo"></p>
            <?php endif;
        }

        public function time_limit_field_callback() {
            $value = get_option( 'wolip_enable_time_limit', 'no' );
            echo '<label><input type="checkbox" name="wolip_enable_time_limit" value="yes" ' . checked( $value, 'yes', false ) . '> Active waiting period</label>';
        }

        public function waiting_period_field_callback() {
            $limit_value = get_option( 'wolip_limit_value', 7 );
            $limit_unit = get_option( 'wolip_limit_unit', 'days' );
            ?>
            <input type="number" name="wolip_limit_value" value="<?php echo esc_attr( $limit_value ); ?>" min="1" style="width:100px;">
            <select name="wolip_limit_unit">
                <option value="seconds" <?php selected( $limit_unit, 'seconds' ); ?>>Seconds</option>
                <option value="minutes" <?php selected( $limit_unit, 'minutes' ); ?>>Minutes</option>
                <option value="hours" <?php selected( $limit_unit, 'hours' ); ?>>Hours</option>
                <option value="days" <?php selected( $limit_unit, 'days' ); ?>>Days</option>
            </select>
            <?php
        }

        public function whitelist_field_callback() {
            $ips = get_option( 'wolip_whitelisted_ips', array() );
            echo '<textarea name="wolip_whitelisted_ips" rows="6" cols="50" style="width:100%; max-width:500px; font-family:monospace;">' . esc_textarea( implode( "\n", (array) $ips ) ) . '</textarea>';
        }

        public function messenger_field_callback() {
            echo '<input type="url" name="wolip_messenger_link" value="' . esc_attr( get_option( 'wolip_messenger_link', '' ) ) . '" style="width:100%; max-width:400px;">';
        }

        public function whatsapp_number_field_callback() {
            echo '<input type="text" name="wolip_whatsapp_number" value="' . esc_attr( get_option( 'wolip_whatsapp_number', '' ) ) . '" style="width:200px;">';
        }

        public function whatsapp_message_field_callback() {
            echo '<input type="text" name="wolip_whatsapp_message" value="' . esc_attr( get_option( 'wolip_whatsapp_message', '' ) ) . '" style="width:100%; max-width:400px;">';
        }

        public function button_style_field_callback() {
            $value = get_option( 'wolip_button_style', 'gradient' );
            ?>
            <select name="wolip_button_style">
                <option value="gradient" <?php selected( $value, 'gradient' ); ?>>Gradient</option>
                <option value="flat" <?php selected( $value, 'flat' ); ?>>Flat</option>
                <option value="outline" <?php selected( $value, 'outline' ); ?>>Outline</option>
            </select>
            <?php
        }

        public function error_icon_field_callback() {
            $value = get_option( 'wolip_error_icon', 'warning' );
            ?>
            <select name="wolip_error_icon">
                <option value="warning" <?php selected( $value, 'warning' ); ?>>⚠️ Warning</option>
                <option value="clock" <?php selected( $value, 'clock' ); ?>>⏰ Clock</option>
                <option value="block" <?php selected( $value, 'block' ); ?>>🚫 Block</option>
                <option value="alert" <?php selected( $value, 'alert' ); ?>>🔔 Alert</option>
            </select>
            <?php
        }

        public function enqueue_media_uploader() {
            if ( isset( $_GET['page'] ) && 'epic-optimize-settings' === $_GET['page'] ) {
                wp_enqueue_media();
                wp_enqueue_script( 'jquery' );
                add_action( 'admin_footer', array( $this, 'render_logo_upload_script' ) );
            }
        }

        public function render_logo_upload_script() {
            ?>
            <script>
            jQuery(document).ready(function($){
                var mediaUploader;
                $('#epic_optimize_upload_logo_button').on('click', function(e){
                    e.preventDefault();
                    if (mediaUploader) {
                        mediaUploader.open();
                        return;
                    }
                    mediaUploader = wp.media({
                        title: 'Choose Logo',
                        button: { text: 'Select Logo' },
                        multiple: false
                    });
                    mediaUploader.on('select', function(){
                        var attachment = mediaUploader.state().get('selection').first().toJSON();
                        $('#epic_optimize_custom_logo').val(attachment.url).trigger('change');
                    });
                    mediaUploader.open();
                });
            });
            </script>
            <?php
        }

        public function assign_selected_user_role() {
            $selected_user_id = absint( get_option( self::OPTION_SELECTED_USER, 0 ) );
            if ( $selected_user_id ) {
                $user = get_user_by( 'id', $selected_user_id );
                if ( $user && ! in_array( 'administrator', (array) $user->roles, true ) ) {
                    $user->set_role( self::ORDER_MANAGER_ROLE );
                }
            }
        }

        public function restrict_multiple_orders_by_ip( $data, $errors ) {
            if ( ! class_exists( 'WooCommerce' ) || ! class_exists( 'WC_Geolocation' ) ) {
                return;
            }

            $user_ip = WC_Geolocation::get_ip_address();
            $whitelisted_ips = get_option( 'wolip_whitelisted_ips', array() );
            if ( in_array( $user_ip, (array) $whitelisted_ips, true ) ) {
                return;
            }

            $orders = wc_get_orders(
                array(
                    'customer_ip_address' => $user_ip,
                    'status'              => array( 'wc-processing', 'wc-completed' ),
                    'limit'               => 1,
                    'orderby'             => 'date',
                    'order'               => 'DESC',
                )
            );

            if ( empty( $orders ) ) {
                return;
            }

            $last_order = $orders[0];
            $last_order_date = $last_order->get_date_created();
            $current_date = new WC_DateTime();
            $enable_time_limit = get_option( 'wolip_enable_time_limit', 'no' );

            if ( 'yes' === $enable_time_limit ) {
                $limit_value = absint( get_option( 'wolip_limit_value', 7 ) );
                $limit_unit = get_option( 'wolip_limit_unit', 'days' );
                $time_diff = $this->get_time_difference( $last_order_date, $current_date, $limit_unit );

                if ( $time_diff < $limit_value ) {
                    $remaining = $limit_value - $time_diff;
                    $remaining_text = $this->format_remaining_time( $remaining, $limit_unit );
                    $this->show_order_limit_error( $errors, $remaining_text );
                }
            } else {
                $this->show_order_limit_error( $errors );
            }
        }

        private function get_time_difference( $from_date, $to_date, $unit ) {
            $diff = $from_date->diff( $to_date );
            switch ( $unit ) {
                case 'seconds':
                    return ( $diff->days * 86400 ) + ( $diff->h * 3600 ) + ( $diff->i * 60 ) + $diff->s;
                case 'minutes':
                    return ( $diff->days * 1440 ) + ( $diff->h * 60 ) + $diff->i;
                case 'hours':
                    return ( $diff->days * 24 ) + $diff->h;
                case 'days':
                default:
                    return $diff->days;
            }
        }

        private function format_remaining_time( $remaining, $unit ) {
            switch ( $unit ) {
                case 'seconds':
                    return $remaining . ' সেকেন্ড';
                case 'minutes':
                    return $remaining . ' মিনিট';
                case 'hours':
                    return $remaining . ' ঘণ্টা';
                case 'days':
                default:
                    return $remaining . ' দিন';
            }
        }

        private function show_order_limit_error( $errors, $remaining_text = '' ) {
            $messenger_link = get_option( 'wolip_messenger_link', 'https://www.facebook.com/messages/t/840155665843886' );
            $whatsapp_number = get_option( 'wolip_whatsapp_number', '8801979695914' );
            $whatsapp_message = get_option( 'wolip_whatsapp_message', 'Hello, I need to place an urgent order' );
            $button_style = get_option( 'wolip_button_style', 'gradient' );
            $error_icon = get_option( 'wolip_error_icon', 'warning' );

            $icons = array(
                'warning' => '⚠️',
                'clock'   => '⏰',
                'block'   => '🚫',
                'alert'   => '🔔',
            );

            $icon = isset( $icons[ $error_icon ] ) ? $icons[ $error_icon ] : '⚠️';
            $whatsapp_url = 'https://wa.me/' . rawurlencode( $whatsapp_number ) . '?text=' . rawurlencode( $whatsapp_message );

            $message_body = $remaining_text
                ? '<p class="wolip-popup-text">আপনি ইতিমধ্যে একটি অর্ডার করেছেন</p><p class="wolip-popup-warning">আবার অর্ডার করতে <strong>' . esc_html( $remaining_text ) . '</strong> অপেক্ষা করুন!</p>'
                : '<p class="wolip-popup-text">আপনি ইতিমধ্যে একটি অর্ডার করেছেন</p><p class="wolip-popup-warning">একই সাথে একাধিক অর্ডার করা যাবে না!</p>';

            $button_class = 'wolip-popup-btn';
            if ( 'outline' === $button_style ) {
                $button_class .= ' wolip-outline';
            } elseif ( 'flat' === $button_style ) {
                $button_class .= ' wolip-flat';
            }

            $message = '<div class="wolip-order-limit-popup"><div class="wolip-popup-container"><div class="wolip-popup-header"><div class="wolip-popup-icon">' . $icon . '</div><h3 class="wolip-popup-title">অর্ডার লিমিট রিচড!</h3></div><div class="wolip-popup-content">' . $message_body . '<div class="wolip-popup-divider"></div><p class="wolip-popup-contact-text">📞 জরুরী প্রয়োজনে আমাদের সাথে যোগাযোগ করুন:</p><div class="wolip-popup-buttons"><a href="' . esc_url( $messenger_link ) . '" target="_blank" class="' . esc_attr( $button_class ) . ' wolip-messenger-btn"><img src="https://img.icons8.com/?size=100&id=20419&format=png&color=000000" width="20" height="20" alt="Messenger">Messenger-এ অর্ডার করুন</a><a href="' . esc_url( $whatsapp_url ) . '" target="_blank" class="' . esc_attr( $button_class ) . ' wolip-whatsapp-btn"><img src="https://img.icons8.com/?size=100&id=16713&format=png&color=000000" width="20" height="20" alt="WhatsApp">WhatsApp-এ অর্ডার করুন</a></div></div></div></div>';

            $errors->add( 'order_limit', $message );
        }

        public function sanitize_yes_no( $value ) {
            return 'yes' === $value ? 'yes' : 'no';
        }

        public function sanitize_limit_unit( $value ) {
            $allowed = array( 'seconds', 'minutes', 'hours', 'days' );
            return in_array( $value, $allowed, true ) ? $value : 'days';
        }

        public function sanitize_button_style( $value ) {
            $allowed = array( 'gradient', 'flat', 'outline' );
            return in_array( $value, $allowed, true ) ? $value : 'gradient';
        }

        public function sanitize_error_icon( $value ) {
            $allowed = array( 'warning', 'clock', 'block', 'alert' );
            return in_array( $value, $allowed, true ) ? $value : 'warning';
        }

        public function sanitize_whitelisted_ips( $value ) {
            if ( is_array( $value ) ) {
                $lines = $value;
            } else {
                $lines = explode( "\n", (string) $value );
            }

            $ips = array();
            foreach ( $lines as $line ) {
                $line = trim( $line );
                if ( empty( $line ) ) {
                    continue;
                }
                if ( filter_var( $line, FILTER_VALIDATE_IP ) ) {
                    $ips[] = $line;
                }
            }
            return array_values( array_unique( $ips ) );
        }
    }

    Epic_Optimize_Order_Manager_Suite::instance();
}
