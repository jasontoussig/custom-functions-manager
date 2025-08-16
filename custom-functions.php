<?php
/**
 * Plugin Name: Custom Functions Manager
 * Plugin URI: https://github.com/jasontoussig/custom-functions-manager
 * Description: A simple plugin to manage custom functions without modifying your theme's functions.php file.
 * Version: 1.0.0
 * Author: Jason Toussig
 * Author URI: https://github.com/jasontoussig
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: custom-functions-manager
 * Domain Path: /languages
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class CustomFunctionsManager {
    public function __construct() {
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_scripts'));
        add_action('wp_ajax_cfm_save_functions', array($this, 'save_functions'));
        add_action('init', array($this, 'load_functions'), 20);
        add_action('plugins_loaded', array($this, 'load_textdomain'));
    }

    public function load_textdomain() {
        load_plugin_textdomain('custom-functions-manager', false, dirname(plugin_basename(__FILE__)) . '/languages');
    }
    
    public function add_admin_menu() {
        add_management_page(
            __('Custom Functions', 'custom-functions-manager'),
            __('Custom Functions', 'custom-functions-manager'),
            'manage_options',
            'custom-functions',
            array($this, 'admin_page')
        );
    }
    
    public function enqueue_scripts($hook) {
        if ($hook !== 'tools_page_custom-functions') {
            return;
        }
        
    wp_enqueue_script('jquery');
    // Ace Editor is bundled locally
    wp_enqueue_script('ace-editor', plugin_dir_url(__FILE__) . 'assets/js/ace.js', array(), '1.5.0', true);
    wp_enqueue_script('cfm-admin', plugin_dir_url(__FILE__) . 'assets/js/admin.js', array('jquery', 'ace-editor'), '2.0.0', true);
    wp_enqueue_style('cfm-admin', plugin_dir_url(__FILE__) . 'assets/css/admin.css', array(), '2.0.0');

        wp_localize_script('cfm-admin', 'cfm_ajax', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('cfm_nonce')
        ));
    }
    
    public function admin_page() {
        $functions = get_option('cfm_custom_functions', '');
        $functions = $this->clean_functions_data($functions);
        ?>
        <div class="wrap">
            <h1><?php esc_html_e('Custom Functions Manager', 'custom-functions-manager'); ?></h1>
            <div class="cfm-notice">
                <p><strong><?php esc_html_e('Important:', 'custom-functions-manager'); ?></strong> <?php esc_html_e('All functions added here will work exactly as they would in your theme\'s functions.php file.', 'custom-functions-manager'); ?></p>
                <p style="color:#dc3232;"><strong><?php esc_html_e('Warning:', 'custom-functions-manager'); ?></strong> <?php esc_html_e('This plugin executes custom PHP code using eval(). Malicious or incorrect code can break your site or create security vulnerabilities. Only add code you fully trust and understand. Always test on a staging site first.', 'custom-functions-manager'); ?></p>
            </div>
            <div class="cfm-editor-container">
                <div class="cfm-header">
                    <h2><?php esc_html_e('Custom Functions', 'custom-functions-manager'); ?></h2>
                    <div class="cfm-actions">
                        <button type="button" id="save-functions" class="button button-primary"><?php esc_html_e('Save Functions', 'custom-functions-manager'); ?></button>
                    </div>
                </div>
                <div id="editor"></div>
                <div id="status"></div>
            </div>
        </div>
        <script>
        var cfm_saved_functions = <?php echo wp_json_encode($functions); ?>;
        </script>
        <?php
    }
    
    private function clean_functions_data($functions) {
        if (empty($functions)) {
            return '';
        }
        
        // Clean the functions data
        $functions = stripslashes($functions);
        $functions = html_entity_decode($functions, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        
        // Remove PHP tags if present
        $functions = preg_replace('/^<\?php\s*/', '', $functions);
        $functions = preg_replace('/\s*\?>$/', '', $functions);
        
        return $functions;
    }
    
    public function save_functions() {
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'cfm_nonce')) {
            wp_send_json_error(__('Security check failed.', 'custom-functions-manager'));
        }
        if (!current_user_can('manage_options')) {
            wp_send_json_error(__('Permission denied.', 'custom-functions-manager'));
        }
        $functions = isset($_POST['functions']) ? wp_unslash($_POST['functions']) : '';
        if (empty($functions)) {
            wp_send_json_error(__('No functions provided.', 'custom-functions-manager'));
        }
        // Clean the functions data
        $functions = $this->clean_functions_data($functions);
        // Get current functions to check if there are changes
        $current_functions = get_option('cfm_custom_functions', '');
        if ($current_functions === $functions) {
            wp_send_json_success(__('No changes made.', 'custom-functions-manager'));
        }
        update_option('cfm_custom_functions', $functions);
        wp_send_json_success(__('Functions saved successfully!', 'custom-functions-manager'));
    }
    
    public function load_functions() {
        $functions = get_option('cfm_custom_functions', '');
        if (!empty($functions)) {
            // Clean the functions data
            $functions = $this->clean_functions_data($functions);
            // Execute the functions with error handling
            if (!empty($functions)) {
                /*
                 * WARNING: The use of eval() is strongly discouraged and only used here because
                 * the purpose of this plugin is to allow advanced users to run custom PHP code
                 * from the admin. All risks are explained to the user. If there is a safer
                 * alternative in the future, it should be used instead.
                 *
                 * This block is wrapped in try/catch to avoid fatal errors and log issues.
                 */
                // phpcs:ignore WordPress.PHP.DiscouragedFunctions.eval -- Required for user custom code
                try {
                    eval($functions);
                } catch (ParseError $e) {
                    error_log('Custom Functions Manager: Parse error - ' . $e->getMessage());
                } catch (Error $e) {
                    error_log('Custom Functions Manager: Fatal error - ' . $e->getMessage());
                }
            }
        }
    }
}

new CustomFunctionsManager(); 