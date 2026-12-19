<?php
/*
Plugin Name: Disable Update Notices
Description: This plugin allows you to disable update notices for selected plugins, themes and WordPress.
Version: 1.5.1
Author: Muhammad Ilham
Author URI: https://www.linkedin.com/in/muhammad-ilham-shogir/
*/

if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

if (!class_exists('Disable_Update_Notices')) {

    class Disable_Update_Notices
    {

        // Singleton instance
        private static $instance = null;

        // Option keys
        private const DISABLED_PLUGINS = 'disabled_plugins';
        private const DISABLED_THEMES = 'disabled_themes';
        private const DISABLE_WORDPRESS_UPDATES = 'disable_wordpress_updates';
        private const HIDDEN_PLUGINS = 'hidden_plugins';

        // Prefix used to store must-use plugin keys (avoids collisions with regular single-file plugins)
        private const MU_PREFIX = 'mu:';

        // Header written into loader files created for folder-based mu-plugins installed from a zip
        private const MU_FOLDER_HEADER = 'DUN MU Folder';

        // Prevent from creating multiple instances
        private function __construct()
        {
            // Initialize hooks and filters
            $this->initHooks();
        }

        // Initialize hooks and filters
        private function initHooks()
        {
            add_action('admin_menu', [$this, 'add_plugin_page']);
            add_action('admin_init', [$this, 'admin_init_tasks']);
            add_action('admin_post_dun_install_mu_plugin', [$this, 'handle_install_mu_plugin']);
            add_action('admin_post_dun_uninstall_mu_plugin', [$this, 'handle_uninstall_mu_plugin']);
            add_action('admin_enqueue_scripts', [$this, 'enqueue_styles']); // Enqueue styles
            add_filter('site_transient_update_plugins', [$this, 'disable_selected_plugin_updates']);
            add_filter('site_transient_update_themes', [$this, 'disable_selected_theme_updates']);
            add_filter('plugin_action_links_' . plugin_basename(__FILE__), [$this, 'add_plugin_action_links']);
            add_filter('plugin_row_meta', [$this, 'add_plugin_row_meta_links'], 10, 2);

            // Hide selected plugins from the Plugins screen
            add_filter('all_plugins', [$this, 'hide_selected_plugins']);
            add_action('pre_current_active_plugins', [$this, 'hide_selected_mu_plugins']);
            add_filter('site_transient_update_plugins', [$this, 'remove_hidden_plugin_updates']);
        }

        // Method to get the instance of the class
        public static function getInstance()
        {
            if (self::$instance === null) {
                self::$instance = new Disable_Update_Notices();
            }

            return self::$instance;
        }

        // Method to add the plugin page
        public function add_plugin_page()
        {
            add_options_page(
                __('Disable Update Notices', 'disable-update-notices'),
                __('Disable Update Notices', 'disable-update-notices'),
                'manage_options',
                'disable-update-notices',
                [$this, 'admin_page_content']
            );
        }

        // Method to add plugin action links
        public function add_plugin_action_links($links)
        {
            $settings_link = '<a href="options-general.php?page=disable-update-notices">' . __('Settings') . '</a>';
            array_unshift($links, $settings_link);

            return $links;
        }

        // Method to add plugin row meta links
        public function add_plugin_row_meta_links($links, $file)
        {
            $base = plugin_basename(__FILE__);
            if ($file == $base) {
                $links[] = '<a href="https://github.com/ilhamhady/disable-update-notice" target="_blank">' . __('Repo', 'disable-update-notices') . '</a>';
                $links[] = '<a href="https://wa.me/6281232724414" target="_blank">' . __('Contact', 'disable-update-notices') . '</a>';
            }

            return $links;
        }

        // Method for admin_init tasks
        public function admin_init_tasks()
        {
            $this->page_init();
            $this->check_wp_updates();
        }

        // Method to enqueue styles
        public function enqueue_styles($hook_suffix)
        {
            // Only needed on this plugin's settings page
            if ($hook_suffix !== 'settings_page_disable-update-notices') {
                return;
            }

            // Version by file modification time so browsers and caches pick up every style change
            $path = plugin_dir_path(__FILE__) . 'style.css';
            $version = file_exists($path) ? (string) filemtime($path) : null;

            wp_enqueue_style('disable-update-notices-style', plugin_dir_url(__FILE__) . 'style.css', array(), $version);
        }

        // Register settings and define sections
        public function page_init()
        {
            // Plugin settings
            register_setting('disable_update_notices_settings', self::DISABLED_PLUGINS, [$this, 'sanitize']);
            add_settings_section('setting_section', 'Plugin Update Notices', [$this, 'section_info'], 'disable-update-notices');
            add_settings_field(self::DISABLED_PLUGINS, 'Disable update notices for:', [$this, 'disabled_plugins_callback'], 'disable-update-notices', 'setting_section');

            // Theme settings
            register_setting('disable_theme_update_notices_settings', self::DISABLED_THEMES, [$this, 'sanitize']);
            add_settings_section('theme_setting_section', 'Theme Update Notices', [$this, 'theme_update_section_info'], 'theme-update-notices');
            add_settings_field(self::DISABLED_THEMES, 'Disable update notices for:', [$this, 'disabled_themes_callback'], 'theme-update-notices', 'theme_setting_section');

            // WordPress settings
            register_setting('disable_wordpress_update_notices_settings', self::DISABLE_WORDPRESS_UPDATES, [$this, 'sanitize']);
            add_settings_section('wordpress_update_setting_section', 'WordPress Update Notices', [$this, 'wordpress_update_section_info'], 'wordpress-update-notices');
            add_settings_field(self::DISABLE_WORDPRESS_UPDATES, 'Disable update notices for:', [$this, 'wordpress_updates_callback'], 'wordpress-update-notices', 'wordpress_update_setting_section');

            // Hide plugins settings
            register_setting('hide_plugins_settings', self::HIDDEN_PLUGINS, [$this, 'sanitize_hidden_plugins']);
            add_settings_section('hide_plugins_section', 'Hide Plugins', [$this, 'hide_plugins_section_info'], 'hide-plugins');
            add_settings_field(self::HIDDEN_PLUGINS, 'Hide from plugins list:', [$this, 'hidden_plugins_callback'], 'hide-plugins', 'hide_plugins_section');
        }

        // Admin page content
        public function admin_page_content()
        {
            $this->active_tab = isset($_GET['tab']) ? $_GET['tab'] : 'plugins';
            ?>
            <div class="wrap">
                <h1>
                    <?php esc_html_e('Disable Update Notices', 'disable-update-notices'); ?>
                </h1>
                <h2 class="nav-tab-wrapper">
                    <a href="?page=disable-update-notices&tab=plugins"
                        class="nav-tab <?php echo $this->active_tab == 'plugins' ? 'nav-tab-active' : ''; ?>"><?php esc_html_e('Plugin Updates', 'disable-update-notices'); ?></a>
                    <a href="?page=disable-update-notices&tab=themes"
                        class="nav-tab <?php echo $this->active_tab == 'themes' ? 'nav-tab-active' : ''; ?>"><?php esc_html_e('Theme Updates', 'disable-update-notices'); ?></a>
                    <a href="?page=disable-update-notices&tab=wordpress"
                        class="nav-tab <?php echo $this->active_tab == 'wordpress' ? 'nav-tab-active' : ''; ?>"><?php esc_html_e('WordPress Updates', 'disable-update-notices'); ?></a>
                    <a href="?page=disable-update-notices&tab=hide-plugins"
                        class="nav-tab <?php echo $this->active_tab == 'hide-plugins' ? 'nav-tab-active' : ''; ?>"><?php esc_html_e('Hide Plugins', 'disable-update-notices'); ?></a>
                    <a href="?page=disable-update-notices&tab=mu-plugins"
                        class="nav-tab <?php echo $this->active_tab == 'mu-plugins' ? 'nav-tab-active' : ''; ?>"><?php esc_html_e('MU-Plugins', 'disable-update-notices'); ?></a>
                </h2>
                <?php if ($this->active_tab == 'mu-plugins') : ?>
                    <?php $this->mu_plugins_tab_content(); ?>
                <?php else : ?>
                <form method="post" action="options.php">
                    <?php
                    if ($this->active_tab == 'plugins') {
                        settings_fields('disable_update_notices_settings');
                        do_settings_sections('disable-update-notices');
                    } else if ($this->active_tab == 'themes') {
                        settings_fields('disable_theme_update_notices_settings');
                        do_settings_sections('theme-update-notices');
                    } else if ($this->active_tab == 'wordpress') {
                        settings_fields('disable_wordpress_update_notices_settings');
                        do_settings_sections('wordpress-update-notices');
                    } else if ($this->active_tab == 'hide-plugins') {
                        settings_fields('hide_plugins_settings');
                        do_settings_sections('hide-plugins');
                    }
                    submit_button();
                    ?>
                </form>
                <?php endif; ?>
            </div>
            <?php
        }

        // Data sanitization
        public function sanitize($input)
        {
            return isset($input) ? $input : array();
        }

        // Hidden plugins sanitization
        public function sanitize_hidden_plugins($input)
        {
            if (!is_array($input)) {
                return array();
            }

            return array_values(array_unique(array_map('sanitize_text_field', wp_unslash($input))));
        }

        // Get hidden plugins option as an array
        private function get_hidden_plugins()
        {
            $hidden_plugins = get_option(self::HIDDEN_PLUGINS, array());

            return is_array($hidden_plugins) ? $hidden_plugins : array();
        }

        // Hide plugins section info
        public function hide_plugins_section_info()
        {
            esc_html_e('Choose the plugins you want to hide completely from the Plugins list. Hidden plugins keep running; they are only removed from the list.', 'disable-update-notices');
        }

        // Plugin section info
        public function section_info()
        {
            esc_html_e('Choose the plugins for which you want to disable update notices:', 'disable-update-notices');
        }

        // Theme section info
        public function theme_update_section_info()
        {
            esc_html_e('Choose the themes for which you want to disable update notices:', 'disable-update-notices');
        }

        // WordPress section info
        public function wordpress_update_section_info()
        {
            esc_html_e('Choose the WordPress updates for which you want to disable update notices:', 'disable-update-notices');
        }

        // Disabled plugin checkboxes
        public function disabled_plugins_callback()
        {
            $disabled_plugins = get_option(self::DISABLED_PLUGINS);
            if (!is_array($disabled_plugins)) {
                $disabled_plugins = array();
            }
            $all_plugins = get_plugins();

            foreach ($all_plugins as $plugin_path => $plugin_data) {
                $checked = in_array($plugin_path, $disabled_plugins) ? 'checked="checked"' : '';
                echo '<div class="checklist-item">';
                echo '<div class="checkbox"><input type="checkbox" name="disabled_plugins[]" value="' . esc_attr($plugin_path) . '" ' . $checked . '></div>';
                echo '<div class="item-name">' . esc_html($plugin_data['Name']) . ' ' . $this->plugin_status_badge($plugin_path) . '</div>';
                echo '</div>';
            }
        }

        // Hidden plugins checkboxes (regular + must-use plugins)
        public function hidden_plugins_callback()
        {
            $hidden_plugins = $this->get_hidden_plugins();

            if (!function_exists('get_plugins')) {
                require_once ABSPATH . 'wp-admin/includes/plugin.php';
            }

            echo '<h4>' . esc_html__('Plugins', 'disable-update-notices') . '</h4>';
            foreach (get_plugins() as $plugin_path => $plugin_data) {
                $this->render_hidden_plugin_checkbox($plugin_path, $plugin_data['Name'], $hidden_plugins, $this->plugin_status_badge($plugin_path));
            }

            $mu_plugins = get_mu_plugins();
            echo '<h4>' . esc_html__('Must-Use Plugins', 'disable-update-notices') . '</h4>';
            if (empty($mu_plugins)) {
                echo '<p class="description">' . esc_html__('No must-use plugins found.', 'disable-update-notices') . '</p>';
            }
            foreach ($mu_plugins as $plugin_path => $plugin_data) {
                $name = !empty($plugin_data['Name']) ? $plugin_data['Name'] : $plugin_path;
                $this->render_hidden_plugin_checkbox(self::MU_PREFIX . $plugin_path, $name, $hidden_plugins, $this->mu_plugin_status_badge());
            }
        }

        // Render a single hidden plugin checkbox
        private function render_hidden_plugin_checkbox($value, $name, $hidden_plugins, $badge = '')
        {
            $checked = in_array($value, $hidden_plugins, true) ? 'checked="checked"' : '';
            echo '<div class="checklist-item">';
            echo '<div class="checkbox"><input type="checkbox" name="hidden_plugins[]" value="' . esc_attr($value) . '" ' . $checked . '></div>';
            echo '<div class="item-name">' . esc_html($name) . ' ' . $badge . '</div>';
            echo '</div>';
        }

        // Status label markup. $state is a fixed key (active, inactive, network); $text is the visible label.
        private function status_badge($state, $text)
        {
            return '<span class="dun-status dun-status-' . esc_attr($state) . '">' . esc_html($text) . '</span>';
        }

        // Active / Network Active / Inactive label for a regular plugin
        private function plugin_status_badge($plugin_path)
        {
            if (!function_exists('is_plugin_active')) {
                require_once ABSPATH . 'wp-admin/includes/plugin.php';
            }

            if (is_multisite() && is_plugin_active_for_network($plugin_path)) {
                return $this->status_badge('network', __('Network Active', 'disable-update-notices'));
            }

            if (is_plugin_active($plugin_path)) {
                return $this->status_badge('active', __('Active', 'disable-update-notices'));
            }

            return $this->status_badge('inactive', __('Inactive', 'disable-update-notices'));
        }

        // Must-use plugins always run, so they are always active
        private function mu_plugin_status_badge()
        {
            return $this->status_badge('active', __('Active (must-use)', 'disable-update-notices'));
        }

        // Active / Active (parent theme) / Inactive label for a theme
        private function theme_status_badge($stylesheet)
        {
            if ($stylesheet === get_stylesheet()) {
                return $this->status_badge('active', __('Active', 'disable-update-notices'));
            }

            // The parent of an active child theme is in use too
            if ($stylesheet === get_template()) {
                return $this->status_badge('active', __('Active (parent theme)', 'disable-update-notices'));
            }

            return $this->status_badge('inactive', __('Inactive', 'disable-update-notices'));
        }

        // Remove hidden regular plugins from the Plugins list
        public function hide_selected_plugins($plugins)
        {
            if (!is_array($plugins)) {
                return $plugins;
            }

            foreach ($this->get_hidden_plugins() as $plugin_path) {
                unset($plugins[$plugin_path]);
            }

            return $plugins;
        }

        // Remove hidden must-use plugins from the Plugins list (no per-item filter exists for them)
        public function hide_selected_mu_plugins()
        {
            global $wp_list_table, $totals;

            if (!is_object($wp_list_table) || !is_array($wp_list_table->items)) {
                return;
            }

            $hidden_mu = array();
            foreach ($this->get_hidden_plugins() as $key) {
                if (strpos($key, self::MU_PREFIX) === 0) {
                    $hidden_mu[] = substr($key, strlen(self::MU_PREFIX));
                }
            }

            if (empty($hidden_mu)) {
                return;
            }

            $removed = 0;
            $mu_plugins = get_mu_plugins();
            foreach ($hidden_mu as $plugin_file) {
                if (!isset($mu_plugins[$plugin_file])) {
                    continue;
                }
                $removed++;
                if (isset($wp_list_table->items[$plugin_file])) {
                    unset($wp_list_table->items[$plugin_file]);
                }
            }

            if ($removed && is_array($totals) && isset($totals['mustuse'])) {
                $totals['mustuse'] = max(0, $totals['mustuse'] - $removed);
            }
        }

        // Drop hidden plugins from the update transient so no update badge reveals them
        public function remove_hidden_plugin_updates($transient)
        {
            if (!is_object($transient) || !isset($transient->response)) {
                return $transient;
            }

            foreach ($this->get_hidden_plugins() as $plugin_path) {
                unset($transient->response[$plugin_path]);
            }

            return $transient;
        }

        // MU-Plugins tab: list installed must-use plugins and an upload form
        private function mu_plugins_tab_content()
        {
            $this->render_mu_plugin_notice();

            $can_install = current_user_can('install_plugins');
            $can_delete = current_user_can('delete_plugins');
            $mu_plugins = get_mu_plugins();
            ?>
            <h2><?php esc_html_e('Installed Must-Use Plugins', 'disable-update-notices'); ?></h2>
            <p class="description">
                <?php
                /* translators: %s: mu-plugins directory path */
                printf(esc_html__('Must-use plugins live in %s and run automatically on every page. They cannot be deactivated, only removed.', 'disable-update-notices'), '<code>' . esc_html(WPMU_PLUGIN_DIR) . '</code>');
                ?>
            </p>
            <table class="widefat striped dun-mu-table">
                <thead>
                    <tr>
                        <th><?php esc_html_e('Plugin', 'disable-update-notices'); ?></th>
                        <th><?php esc_html_e('File', 'disable-update-notices'); ?></th>
                        <th><?php esc_html_e('Version', 'disable-update-notices'); ?></th>
                        <th><?php esc_html_e('Status', 'disable-update-notices'); ?></th>
                        <th><?php esc_html_e('Action', 'disable-update-notices'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($mu_plugins)) : ?>
                        <tr><td colspan="5"><?php esc_html_e('No must-use plugins installed.', 'disable-update-notices'); ?></td></tr>
                    <?php endif; ?>
                    <?php foreach ($mu_plugins as $plugin_file => $plugin_data) : ?>
                        <tr>
                            <td><strong><?php echo esc_html(!empty($plugin_data['Name']) ? $plugin_data['Name'] : $plugin_file); ?></strong></td>
                            <td>
                                <code><?php echo esc_html($plugin_file); ?></code>
                                <?php $mu_folder = $this->get_mu_loader_folder($plugin_file); ?>
                                <?php if ($mu_folder !== '') : ?>
                                    <br><span class="description"><?php
                                    /* translators: %s: folder name */
                                    printf(esc_html__('Loads %s', 'disable-update-notices'), '<code>' . esc_html($mu_folder) . '/</code>');
                                    ?></span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo esc_html($plugin_data['Version']); ?></td>
                            <td><?php echo $this->mu_plugin_status_badge(); ?></td>
                            <td>
                                <?php if ($can_delete) : ?>
                                    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>"
                                        onsubmit="return confirm('<?php echo esc_js(sprintf(__('Uninstall %s? The file will be deleted permanently.', 'disable-update-notices'), $plugin_file)); ?>');">
                                        <input type="hidden" name="action" value="dun_uninstall_mu_plugin">
                                        <input type="hidden" name="mu_plugin" value="<?php echo esc_attr($plugin_file); ?>">
                                        <?php wp_nonce_field('dun_uninstall_mu_plugin_' . $plugin_file); ?>
                                        <button type="submit" class="button button-link-delete"><?php esc_html_e('Uninstall', 'disable-update-notices'); ?></button>
                                    </form>
                                <?php else : ?>
                                    &mdash;
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <?php if ($can_install) : ?>
                <h2><?php esc_html_e('Install Must-Use Plugin', 'disable-update-notices'); ?></h2>
                <p class="description"><?php esc_html_e('Upload a .php file or a .zip archive. A zip with only .php files installs each file; a zip with a plugin folder installs the folder plus a loader file, since WordPress only runs files at the top of the mu-plugins directory. Plugins run immediately, and activation hooks do not fire. Only upload code you trust.', 'disable-update-notices'); ?></p>
                <form method="post" enctype="multipart/form-data" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                    <input type="hidden" name="action" value="dun_install_mu_plugin">
                    <?php wp_nonce_field('dun_install_mu_plugin'); ?>
                    <p><input type="file" name="mu_plugin_file" accept=".php,.zip" required></p>
                    <?php submit_button(__('Install Now', 'disable-update-notices'), 'primary', 'submit', false); ?>
                </form>
            <?php else : ?>
                <p><?php esc_html_e('You do not have permission to install plugins (file modifications may be disabled on this site).', 'disable-update-notices'); ?></p>
            <?php endif;
        }

        // Show the result notice after an install/uninstall redirect
        private function render_mu_plugin_notice()
        {
            if (empty($_GET['dun_msg'])) {
                return;
            }

            $messages = array(
                'installed'     => array('success', __('Must-use plugin installed.', 'disable-update-notices')),
                'uninstalled'   => array('success', __('Must-use plugin uninstalled.', 'disable-update-notices')),
                'no_file'       => array('error', __('No file was uploaded.', 'disable-update-notices')),
                'invalid_type'  => array('error', __('Only .php and .zip files can be installed as must-use plugins.', 'disable-update-notices')),
                'exists'        => array('error', __('A must-use plugin with that file or folder name already exists. Uninstall it first.', 'disable-update-notices')),
                'fs_unavailable' => array('error', __('Could not access the filesystem directly. Zip installs need direct file access (FS_METHOD "direct").', 'disable-update-notices')),
                'unzip_failed'  => array('error', __('Could not extract the zip archive. Make sure it is a valid zip file.', 'disable-update-notices')),
                'invalid_name'  => array('error', __('The zip contains a file name that is not allowed. Rename the files using letters, numbers, dashes and underscores.', 'disable-update-notices')),
                'empty_zip'     => array('error', __('The zip archive does not contain any PHP files.', 'disable-update-notices')),
                'no_main_file'  => array('error', __('No main plugin file found. The plugin folder needs a .php file with a "Plugin Name:" header at its top level.', 'disable-update-notices')),
                'not_found'     => array('error', __('That must-use plugin was not found.', 'disable-update-notices')),
                'write_failed'  => array('error', __('Could not write to the mu-plugins directory. Check file permissions.', 'disable-update-notices')),
                'delete_failed' => array('error', __('Could not delete the file. Check file permissions.', 'disable-update-notices')),
                'folder_left'   => array('warning', __('The plugin was uninstalled, but its folder could not be deleted. It no longer runs; remove the folder manually.', 'disable-update-notices')),
            );

            $key = sanitize_key(wp_unslash($_GET['dun_msg']));
            if (!isset($messages[$key])) {
                return;
            }

            printf('<div class="notice notice-%1$s is-dismissible"><p>%2$s</p></div>', esc_attr($messages[$key][0]), esc_html($messages[$key][1]));
        }

        // Redirect back to the MU-Plugins tab with a message
        private function redirect_mu_tab($msg)
        {
            wp_safe_redirect(add_query_arg(
                array('page' => 'disable-update-notices', 'tab' => 'mu-plugins', 'dun_msg' => $msg),
                admin_url('options-general.php')
            ));
            exit;
        }

        // Handle must-use plugin upload
        public function handle_install_mu_plugin()
        {
            if (!current_user_can('install_plugins')) {
                wp_die(esc_html__('You do not have permission to install plugins.', 'disable-update-notices'), 403);
            }
            check_admin_referer('dun_install_mu_plugin');

            if (empty($_FILES['mu_plugin_file']) || !is_uploaded_file($_FILES['mu_plugin_file']['tmp_name']) || $_FILES['mu_plugin_file']['error'] !== UPLOAD_ERR_OK) {
                $this->redirect_mu_tab('no_file');
            }

            $file_name = sanitize_file_name(wp_unslash($_FILES['mu_plugin_file']['name']));
            $extension = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
            if (!in_array($extension, array('php', 'zip'), true) || pathinfo($file_name, PATHINFO_FILENAME) === '') {
                $this->redirect_mu_tab('invalid_type');
            }

            if (!wp_mkdir_p(WPMU_PLUGIN_DIR)) {
                $this->redirect_mu_tab('write_failed');
            }

            if ($extension === 'zip') {
                $this->redirect_mu_tab($this->install_mu_plugin_zip($_FILES['mu_plugin_file']['tmp_name'], $file_name));
            }

            $destination = trailingslashit(WPMU_PLUGIN_DIR) . $file_name;
            if (file_exists($destination)) {
                $this->redirect_mu_tab('exists');
            }

            if (!@move_uploaded_file($_FILES['mu_plugin_file']['tmp_name'], $destination)) {
                $this->redirect_mu_tab('write_failed');
            }

            // Match the permissions WordPress uses for files it creates
            $stat = @stat(dirname($destination));
            if ($stat) {
                @chmod($destination, $stat['mode'] & 0000666);
            }

            $this->redirect_mu_tab('installed');
        }

        // Install mu-plugin(s) from a zip archive. Returns a dun_msg code.
        private function install_mu_plugin_zip($zip_path, $zip_name)
        {
            global $wp_filesystem;

            require_once ABSPATH . 'wp-admin/includes/file.php';

            // Only direct access: the upload request can't prompt for FTP credentials
            if (get_filesystem_method() !== 'direct' || !WP_Filesystem()) {
                return 'fs_unavailable';
            }

            $temp_dir = trailingslashit(get_temp_dir()) . 'dun-mu-' . wp_generate_password(12, false);
            if (!$wp_filesystem->mkdir($temp_dir)) {
                return 'write_failed';
            }

            $result = $this->install_mu_plugin_from_dir($zip_path, $zip_name, $temp_dir);
            $wp_filesystem->delete($temp_dir, true);

            return $result;
        }

        // Extract the zip into $temp_dir and install from there. Returns a dun_msg code.
        private function install_mu_plugin_from_dir($zip_path, $zip_name, $temp_dir)
        {
            global $wp_filesystem;

            // unzip_file() skips __MACOSX and any entry that would escape the target directory
            if (is_wp_error(unzip_file($zip_path, $temp_dir))) {
                return 'unzip_failed';
            }

            $files = array();
            $dirs = array();
            foreach ((array) scandir($temp_dir) as $entry) {
                if ($entry === '' || $entry[0] === '.') {
                    continue;
                }
                if (is_dir($temp_dir . '/' . $entry)) {
                    $dirs[] = $entry;
                } else {
                    $files[] = $entry;
                }
            }

            $php_files = array_values(array_filter($files, function ($file) {
                return strtolower(pathinfo($file, PATHINFO_EXTENSION)) === 'php';
            }));
            $mu_dir = trailingslashit(WPMU_PLUGIN_DIR);

            // Case 1: only loose .php files -> install each one at the top of mu-plugins
            if (empty($dirs)) {
                if (empty($php_files)) {
                    return 'empty_zip';
                }
                foreach ($php_files as $file) {
                    if (sanitize_file_name($file) !== $file) {
                        return 'invalid_name';
                    }
                    if (file_exists($mu_dir . $file)) {
                        return 'exists';
                    }
                }
                foreach ($php_files as $file) {
                    if (!$wp_filesystem->copy($temp_dir . '/' . $file, $mu_dir . $file, false, FS_CHMOD_FILE)) {
                        return 'write_failed';
                    }
                }
                return 'installed';
            }

            // Case 2: a plugin folder. Use the single wrapping folder (loose non-PHP files like a README are
            // ignored), or the archive root named after the zip.
            if (count($dirs) === 1 && empty($php_files)) {
                $source = $temp_dir . '/' . $dirs[0];
                $folder = sanitize_file_name($dirs[0]);
            } else {
                $source = $temp_dir;
                $folder = sanitize_file_name(pathinfo($zip_name, PATHINFO_FILENAME));
            }

            if ($folder === '' || validate_file($folder) !== 0) {
                return 'unzip_failed';
            }

            $main_file = $this->find_main_plugin_file($source, $folder);
            if ($main_file === '') {
                return 'no_main_file';
            }

            $loader_file = $folder . '.php';
            if (file_exists($mu_dir . $folder) || file_exists($mu_dir . $loader_file)) {
                return 'exists';
            }

            if (!$wp_filesystem->mkdir($mu_dir . $folder, FS_CHMOD_DIR) || is_wp_error(copy_dir($source, $mu_dir . $folder))) {
                $wp_filesystem->delete($mu_dir . $folder, true);
                return 'write_failed';
            }

            // Write the loader last, so a half-copied folder is never loaded
            $loader = $this->build_mu_loader($source . '/' . $main_file, $folder, $main_file);
            if (!$wp_filesystem->put_contents($mu_dir . $loader_file, $loader, FS_CHMOD_FILE)) {
                $wp_filesystem->delete($mu_dir . $folder, true);
                return 'write_failed';
            }

            return 'installed';
        }

        // Find the top-level .php file with a Plugin Name header, preferring {folder}.php
        private function find_main_plugin_file($dir, $folder)
        {
            $candidates = glob(trailingslashit($dir) . '*.php');
            if (empty($candidates)) {
                return '';
            }

            usort($candidates, function ($a, $b) use ($folder) {
                return (basename($b) === $folder . '.php') - (basename($a) === $folder . '.php');
            });

            foreach ($candidates as $candidate) {
                $headers = get_file_data($candidate, array('name' => 'Plugin Name'));
                if (!empty($headers['name'])) {
                    return basename($candidate);
                }
            }

            return '';
        }

        // Build the loader file contents, copying the main file's headers so the plugin lists with its real name
        private function build_mu_loader($main_path, $folder, $main_file)
        {
            $headers = get_file_data($main_path, array(
                'Plugin Name' => 'Plugin Name',
                'Description' => 'Description',
                'Version'     => 'Version',
                'Author'      => 'Author',
            ));

            $lines = array();
            foreach ($headers as $label => $value) {
                // Strip anything that could end the comment block or add lines
                $value = trim(str_replace(array('*/', "\r", "\n"), ' ', (string) $value));
                if ($value !== '') {
                    $lines[] = ' * ' . $label . ': ' . $value;
                }
            }
            $lines[] = ' * ' . self::MU_FOLDER_HEADER . ': ' . $folder;

            return "<?php\n/**\n" . implode("\n", $lines) . "\n */\n\n"
                . "if (!defined('ABSPATH')) {\n    exit;\n}\n\n"
                . 'require_once __DIR__ . ' . var_export('/' . $folder . '/' . $main_file, true) . ";\n";
        }

        // Folder a loader file points to, or '' if the file is not a loader created by this plugin
        private function get_mu_loader_folder($plugin_file)
        {
            $path = trailingslashit(WPMU_PLUGIN_DIR) . $plugin_file;
            if (!is_file($path)) {
                return '';
            }

            $headers = get_file_data($path, array('folder' => self::MU_FOLDER_HEADER));
            $folder = $headers['folder'];

            if ($folder === '' || validate_file($folder) !== 0 || strpbrk($folder, '/\\') !== false || !is_dir(trailingslashit(WPMU_PLUGIN_DIR) . $folder)) {
                return '';
            }

            return $folder;
        }

        // Handle must-use plugin deletion
        public function handle_uninstall_mu_plugin()
        {
            if (!current_user_can('delete_plugins')) {
                wp_die(esc_html__('You do not have permission to delete plugins.', 'disable-update-notices'), 403);
            }

            $plugin_file = isset($_POST['mu_plugin']) ? wp_unslash($_POST['mu_plugin']) : '';
            check_admin_referer('dun_uninstall_mu_plugin_' . $plugin_file);

            // Only allow deleting files WordPress itself reports as mu-plugins (top-level of the mu-plugins dir)
            $mu_plugins = get_mu_plugins();
            if ($plugin_file === '' || !isset($mu_plugins[$plugin_file]) || validate_file($plugin_file) !== 0) {
                $this->redirect_mu_tab('not_found');
            }

            $path = trailingslashit(WPMU_PLUGIN_DIR) . $plugin_file;
            $folder = $this->get_mu_loader_folder($plugin_file);

            // Delete the loader first: a loader left pointing at a deleted folder would break the site
            if (!@unlink($path)) {
                $this->redirect_mu_tab('delete_failed');
            }

            if ($folder !== '') {
                require_once ABSPATH . 'wp-admin/includes/file.php';
                global $wp_filesystem;
                if (get_filesystem_method() !== 'direct' || !WP_Filesystem() || !$wp_filesystem->delete(trailingslashit(WPMU_PLUGIN_DIR) . $folder, true)) {
                    $this->redirect_mu_tab('folder_left');
                }
            }

            // Clean up any "hidden" setting for the removed file
            $hidden_plugins = $this->get_hidden_plugins();
            $remaining = array_values(array_diff($hidden_plugins, array(self::MU_PREFIX . $plugin_file)));
            if ($remaining !== $hidden_plugins) {
                update_option(self::HIDDEN_PLUGINS, $remaining);
            }

            $this->redirect_mu_tab('uninstalled');
        }

        // Disabled themes checkboxes
        public function disabled_themes_callback()
        {
            $disabled_themes = get_option(self::DISABLED_THEMES);
            if (!is_array($disabled_themes)) {
                $disabled_themes = array();
            }
            $all_themes = wp_get_themes();

            foreach ($all_themes as $theme_path => $theme_data) {
                $checked = in_array($theme_path, $disabled_themes) ? 'checked="checked"' : '';
                echo '<div class="checklist-item">';
                echo '<div class="checkbox"><input type="checkbox" name="disabled_themes[]" value="' . esc_attr($theme_path) . '" ' . $checked . '></div>';
                echo '<div class="item-name">' . esc_html($theme_data->get('Name')) . ' ' . $this->theme_status_badge($theme_path) . '</div>';
                echo '</div>';
            }
        }

        // WordPress update checkboxes
        public function wordpress_updates_callback()
        {
            $disable_wordpress_updates = get_option(self::DISABLE_WORDPRESS_UPDATES);
            if (false === $disable_wordpress_updates) {
                $disable_wordpress_updates = array();
            }

            $updates = array('core', 'major', 'minor', 'translation');

            foreach ($updates as $update) {
                $checked = in_array($update, $disable_wordpress_updates) ? 'checked="checked"' : '';
                echo '<div class="checklist-item">';
                echo '<div class="checkbox"><input type="checkbox" name="disable_wordpress_updates[]" value="' . esc_attr($update) . '" ' . $checked . '></div>';
                echo '<div class="item-name">WordPress ' . esc_html(ucwords($update)) . ' Update</div>';
                echo '</div>';
            }
        }

        // Disable selected plugin updates
        public function disable_selected_plugin_updates($transient)
        {
            if (!is_object($transient) || !isset($transient->response)) {
                return $transient;
            }

            $disabled_plugins = get_option(self::DISABLED_PLUGINS);

            if (!empty($disabled_plugins)) {
                foreach ($disabled_plugins as $plugin_path) {
                    if (isset($transient->response[$plugin_path])) {
                        unset($transient->response[$plugin_path]);
                    }
                }
            }

            return $transient;
        }

        // Disable selected theme updates
        public function disable_selected_theme_updates($transient)
        {
            if (!is_object($transient) || !isset($transient->response)) {
                return $transient;
            }

            $disabled_themes = get_option(self::DISABLED_THEMES);

            if (!empty($disabled_themes)) {
                foreach ($disabled_themes as $theme_path) {
                    if (isset($transient->response[$theme_path])) {
                        unset($transient->response[$theme_path]);
                    }
                }
            }

            return $transient;
        }

        // Check for and disable WordPress updates
        public function check_wp_updates()
        {
            $disable_wordpress_updates = get_option(self::DISABLE_WORDPRESS_UPDATES, array());
            if (in_array('core', $disable_wordpress_updates)) {
                add_filter('pre_site_transient_update_core', '__return_null');
            }
            if (in_array('major', $disable_wordpress_updates)) {
                add_filter('allow_major_auto_core_updates', '__return_false');
            }
            if (in_array('minor', $disable_wordpress_updates)) {
                add_filter('allow_minor_auto_core_updates', '__return_false');
            }
            if (in_array('translation', $disable_wordpress_updates)) {
                add_filter('auto_update_translation', '__return_false');
            }
        }
    }

    // Initialize the plugin
    Disable_Update_Notices::getInstance();
}

?>