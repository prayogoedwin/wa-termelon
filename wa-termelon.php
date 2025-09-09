<?php
/*
Plugin Name: WA-TERMELON
Description: WhatsApp form based on shortcode and prefix for monitoring needs and integrated with unofficial WhatsApp API by NusaGateway.
Version: 1.5
Author: Edwin Ocky Prayogo
*/

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

// Create database table on activation
register_activation_hook(__FILE__, 'fwr_create_table');
function fwr_create_table() {
    global $wpdb;
    
    $table_name = $wpdb->prefix . 'form_wa_submissions';
    
    $charset_collate = $wpdb->get_charset_collate();
    
    $sql = "CREATE TABLE $table_name (
        id mediumint(9) NOT NULL AUTO_INCREMENT,
        prefix varchar(255) DEFAULT '' NOT NULL,
        nama varchar(255) NOT NULL,
        nohp varchar(50) NOT NULL,
        asal_kota varchar(255) NOT NULL,
        created_at datetime DEFAULT CURRENT_TIMESTAMP NOT NULL,
        PRIMARY KEY (id)
    ) $charset_collate;";
    
    require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
    dbDelta($sql);
}

// Add main admin menu
add_action('admin_menu', 'fwr_add_admin_menu');
function fwr_add_admin_menu() {
    // Main menu
    add_menu_page(
        'WA-TERMELON',
        'WA-TERMELON',
        'manage_options',
        'form-wa-redirect',
        'fwr_rekap_page',
        'dashicons-whatsapp',
        25
    );
    
    // Sub menu: Rekap (default)
    add_submenu_page(
        'form-wa-redirect',
        'Rekap Data',
        'Rekap',
        'manage_options',
        'form-wa-redirect',
        'fwr_rekap_page'
    );
    
    // Sub menu: Settings
    add_submenu_page(
        'form-wa-redirect',
        'Settings',
        'Settings',
        'manage_options',
        'form-wa-redirect-settings',
        'fwr_settings_page'
    );
}

// Register settings
add_action('admin_init', 'fwr_settings_init');
function fwr_settings_init() {
    register_setting('fwr_settings', 'fwr_redirect_url');
    register_setting('fwr_settings', 'fwr_admin_wa_numbers');
    register_setting('fwr_settings', 'fwr_admin_wa_message');
    register_setting('fwr_settings', 'fwr_public_wa_message');
    
    add_settings_section(
        'fwr_settings_section',
        'Form Settings',
        'fwr_settings_section_callback',
        'fwr_settings'
    );
    
    add_settings_field(
        'fwr_redirect_url',
        'WhatsApp Redirect URL',
        'fwr_redirect_url_render',
        'fwr_settings',
        'fwr_settings_section'
    );
    
    add_settings_field(
        'fwr_admin_wa_numbers',
        'Admin WhatsApp Numbers',
        'fwr_admin_wa_numbers_render',
        'fwr_settings',
        'fwr_settings_section'
    );
    
    add_settings_field(
        'fwr_admin_wa_message',
        'Admin Notification Template',
        'fwr_admin_wa_message_render',
        'fwr_settings',
        'fwr_settings_section'
    );
    
    add_settings_field(
        'fwr_public_wa_message',
        'Public WhatsApp Message Template',
        'fwr_public_wa_message_render',
        'fwr_settings',
        'fwr_settings_section'
    );
}

// Field render functions
function fwr_redirect_url_render() {
    $url = get_option('fwr_redirect_url');
    ?>
    <input type='text' name='fwr_redirect_url' value='<?php echo esc_attr($url); ?>' style='width: 100%;'>
    <p class="description">Base URL for WhatsApp redirect (will append message parameter)</p>
    <?php
}

function fwr_admin_wa_numbers_render() {
    $numbers = get_option('fwr_admin_wa_numbers');
    ?>
    <textarea name='fwr_admin_wa_numbers' rows='3' style='width: 100%;'><?php echo esc_textarea($numbers); ?></textarea>
    <p class="description">Admin WhatsApp numbers to receive notifications (one per line, format: 6281234567890)</p>
    <?php
}

function fwr_admin_wa_message_render() {
    $message = get_option('fwr_admin_wa_message');
    ?>
    <textarea name='fwr_admin_wa_message' rows='5' style='width: 100%;'><?php echo esc_textarea($message); ?></textarea>
    <p class="description">Admin notification template. Use {nohp}, {nama}, {asal_kota}, and {prefix} as placeholders.</p>
    <?php
}

function fwr_public_wa_message_render() {
    $message = get_option('fwr_public_wa_message');
    ?>
    <textarea name='fwr_public_wa_message' rows='5' style='width: 100%;'><?php echo esc_textarea($message); ?></textarea>
    <p class="description">Public WhatsApp message template. Use {nohp}, {nama}, {asal_kota}, and {prefix} as placeholders.</p>
    <?php
}

// Section callback
function fwr_settings_section_callback() {
    echo 'Configure the form WhatsApp redirect and notification settings';
}

// Settings page
function fwr_settings_page() {
    ?>
    <div class="wrap">
        <h1>Form WA Redirect Settings</h1>
        <form action='options.php' method='post'>
            <?php
            settings_fields('fwr_settings');
            do_settings_sections('fwr_settings');
            submit_button();
            ?>
        </form>
        
        <h2>Usage</h2>
        <p>You can add this form in several ways:</p>
        
        <h3>Shortcode</h3>
        <p>Use this shortcode in any page or post:</p>
        <code>[form_wa_redirect]</code><br><br>
        <p>Or with custom prefix:</p>
        <code>[form_wa_redirect prefix="#GMT"]</code><br>
        <code>[form_wa_redirect prefix="#GMT2"]</code><br>
        <code>[form_wa_redirect prefix="Custom Text"]</code>
        
        <h3>ID FORM</h3>
        <p>id form = 'fwr-form-gmt' (digunakan untuk definisikan google tag manager)</p>
        
        <h3>Elementor</h3>
        <p>1. Add a "Shortcode" widget to your page</p>
        <p>2. Paste the shortcode above</p>
        
        <h3>PHP Code</h3>
        <p>Use this PHP code in your theme files:</p>
        <code>&lt;?php echo do_shortcode('[form_wa_redirect]'); ?&gt;</code>
        
        <h3>Message Template</h3>
        <p>In your message templates, use <code>{prefix}</code> placeholder to show the custom prefix at the beginning of messages.</p>
        <p>Example template:</p>
        <code>{prefix}<br>Nama: {nama}<br>No HP: {nohp}<br>Asal Kota: {asal_kota}</code>
    </div>
    <?php
}

// Rekap page
function fwr_rekap_page() {
    global $wpdb;
    $table_name = $wpdb->prefix . 'form_wa_submissions';
    
    // Handle date filters
    $start_date = isset($_GET['start_date']) ? sanitize_text_field($_GET['start_date']) : date('Y-m-d');
    $end_date = isset($_GET['end_date']) ? sanitize_text_field($_GET['end_date']) : date('Y-m-d');
    
    // Get data with filters
    $where_clause = "WHERE DATE(created_at) BETWEEN %s AND %s";
    $submissions = $wpdb->get_results($wpdb->prepare(
        "SELECT * FROM $table_name $where_clause ORDER BY created_at DESC",
        $start_date,
        $end_date
    ));
    
    // Get summary by prefix
    $summary = $wpdb->get_results($wpdb->prepare(
        "SELECT prefix, COUNT(*) as count FROM $table_name $where_clause GROUP BY prefix ORDER BY count DESC",
        $start_date,
        $end_date
    ));
    
    ?>
    <div class="wrap fwr-full-width">
        <h1>📊 Rekap Data Form WA Redirect</h1>
        
        <!-- Filter Form -->
        <div class="fwr-card" style="margin-bottom: 25px;">
            <div class="fwr-card-header">
                <h3><span class="dashicons dashicons-calendar-alt"></span> Filter Tanggal</h3>
            </div>
            <div class="fwr-card-body">
                <form method="get" class="fwr-filter-form">
                    <input type="hidden" name="page" value="wa-termelon">
                    <div class="fwr-form-row">
                        <div class="fwr-form-group">
                            <label>Tanggal Mulai:</label>
                            <input type="date" name="start_date" value="<?php echo esc_attr($start_date); ?>">
                        </div>
                        <div class="fwr-form-group">
                            <label>Tanggal Akhir:</label>
                            <input type="date" name="end_date" value="<?php echo esc_attr($end_date); ?>">
                        </div>
                        <div class="fwr-form-group">
                            <label>&nbsp;</label>
                            <input type="submit" class="button-primary fwr-filter-btn" value="🔍 Filter Data">
                        </div>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Summary by Prefix -->
        <div class="fwr-card">
            <div class="fwr-card-header">
                <h3><span class="dashicons dashicons-chart-bar"></span> Ringkasan Berdasarkan Prefix</h3>
                <span class="fwr-date-range"><?php echo date('d M Y', strtotime($start_date)); ?> - <?php echo date('d M Y', strtotime($end_date)); ?></span>
            </div>
            <div class="fwr-card-body">
                <?php if ($summary): ?>
                    <div class="fwr-summary-grid">
                        <?php foreach ($summary as $row): ?>
                            <div class="fwr-summary-item">
                                <div class="fwr-summary-prefix">
                                    <span class="dashicons dashicons-tag"></span>
                                    <?php echo $row->prefix ? esc_html($row->prefix) : '(Tanpa Prefix)'; ?>
                                </div>
                                <div class="fwr-summary-count"><?php echo esc_html($row->count); ?></div>
                                <div class="fwr-summary-label">submissions</div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="fwr-no-data">
                        <span class="dashicons dashicons-info"></span>
                        Tidak ada data untuk rentang tanggal ini
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Detailed Data -->
        <div class="fwr-card" style="margin-top: 25px;">
            <div class="fwr-card-header">
                <h3><span class="dashicons dashicons-list-view"></span> Data Detail</h3>
                <span class="fwr-record-count"><?php echo count($submissions); ?> records</span>
            </div>
            <div class="fwr-card-body">
                <?php if ($submissions): ?>
                    <div class="fwr-table-responsive">
                        <table class="fwr-data-table">
                            <thead>
                                <tr>
                                    <th>📅 Tanggal & Waktu</th>
                                    <th>🏷️ Prefix</th>
                                    <th>👤 Nama</th>
                                    <th>📱 No HP</th>
                                    <th>🏙️ Asal Kota</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($submissions as $row): ?>
                                    <tr>
                                        <td>
                                            <div class="fwr-datetime">
                                                <div class="fwr-date"><?php echo esc_html(date('d/m/Y', strtotime($row->created_at))); ?></div>
                                                <div class="fwr-time"><?php echo esc_html(date('H:i:s', strtotime($row->created_at))); ?></div>
                                            </div>
                                        </td>
                                        <td>
                                            <?php if ($row->prefix): ?>
                                                <span class="fwr-prefix-badge"><?php echo esc_html($row->prefix); ?></span>
                                            <?php else: ?>
                                                <span class="fwr-no-prefix">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><strong><?php echo esc_html($row->nama); ?></strong></td>
                                        <td>
                                            <a href="tel:<?php echo esc_attr($row->nohp); ?>" class="fwr-phone-link">
                                                <?php echo esc_html($row->nohp); ?>
                                            </a>
                                        </td>
                                        <td><?php echo esc_html($row->asal_kota); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="fwr-no-data">
                        <span class="dashicons dashicons-info"></span>
                        Tidak ada data untuk rentang tanggal ini
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <style>
            .fwr-full-width {
                max-width: none !important;
                margin: 20px 20px 0 0;
            }
            
            .fwr-card {
                background: #fff;
                border: 1px solid #e1e1e1;
                border-radius: 8px;
                box-shadow: 0 2px 8px rgba(0,0,0,.1);
                overflow: hidden;
            }
            
            .fwr-card-header {
                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                color: white;
                padding: 20px 25px;
                display: flex;
                justify-content: space-between;
                align-items: center;
            }
            
            .fwr-card-header h3 {
                margin: 0;
                font-size: 18px;
                font-weight: 600;
                display: flex;
                align-items: center;
                gap: 10px;
            }
            
            .fwr-date-range, .fwr-record-count {
                background: rgba(255,255,255,0.2);
                padding: 5px 12px;
                border-radius: 15px;
                font-size: 13px;
                font-weight: 500;
            }
            
            .fwr-card-body {
                padding: 25px;
            }
            
            .fwr-filter-form .fwr-form-row {
                display: flex;
                gap: 20px;
                align-items: end;
                flex-wrap: wrap;
            }
            
            .fwr-form-group {
                display: flex;
                flex-direction: column;
                min-width: 200px;
            }
            
            .fwr-form-group label {
                font-weight: 600;
                margin-bottom: 8px;
                color: #333;
            }
            
            .fwr-form-group input[type="date"] {
                padding: 10px;
                border: 2px solid #e1e1e1;
                border-radius: 6px;
                font-size: 14px;
            }
            
            .fwr-filter-btn {
                padding: 12px 25px !important;
                font-size: 14px !important;
                font-weight: 600 !important;
                border-radius: 6px !important;
                height: auto !important;
                min-height: 44px;
            }
            
            .fwr-summary-grid {
                display: grid;
                grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
                gap: 20px;
            }
            
            .fwr-summary-item {
                background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
                color: white;
                padding: 25px;
                border-radius: 10px;
                text-align: center;
                box-shadow: 0 4px 15px rgba(240, 147, 251, 0.3);
                transition: transform 0.3s ease;
            }
            
            .fwr-summary-item:hover {
                transform: translateY(-5px);
            }
            
            .fwr-summary-prefix {
                font-size: 16px;
                font-weight: 600;
                margin-bottom: 10px;
                display: flex;
                align-items: center;
                justify-content: center;
                gap: 8px;
            }
            
            .fwr-summary-count {
                font-size: 32px;
                font-weight: bold;
                margin-bottom: 5px;
            }
            
            .fwr-summary-label {
                font-size: 12px;
                opacity: 0.9;
                text-transform: uppercase;
                letter-spacing: 1px;
            }
            
            .fwr-table-responsive {
                overflow-x: auto;
                border-radius: 8px;
                border: 1px solid #e1e1e1;
            }
            
            .fwr-data-table {
                width: 100%;
                border-collapse: collapse;
                min-width: 800px;
            }
            
            .fwr-data-table thead {
                background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
                color: white;
            }
            
            .fwr-data-table th {
                padding: 15px;
                text-align: left;
                font-weight: 600;
                font-size: 14px;
                border-bottom: 1px solid rgba(255,255,255,0.3);
            }
            
            .fwr-data-table td {
                padding: 15px;
                border-bottom: 1px solid #f0f0f0;
                vertical-align: top;
            }
            
            .fwr-data-table tbody tr:hover {
                background: #f8f9ff;
            }
            
            .fwr-datetime .fwr-date {
                font-weight: 600;
                color: #333;
            }
            
            .fwr-datetime .fwr-time {
                font-size: 12px;
                color: #666;
                margin-top: 3px;
            }
            
            .fwr-prefix-badge {
                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                color: white;
                padding: 6px 12px;
                border-radius: 15px;
                font-size: 12px;
                font-weight: 600;
                display: inline-block;
            }
            
            .fwr-no-prefix {
                color: #999;
                font-style: italic;
            }
            
            .fwr-phone-link {
                color: #25D366;
                text-decoration: none;
                font-weight: 600;
            }
            
            .fwr-phone-link:hover {
                text-decoration: underline;
            }
            
            .fwr-no-data {
                text-align: center;
                padding: 60px 20px;
                color: #666;
                font-size: 16px;
            }
            
            .fwr-no-data .dashicons {
                font-size: 48px;
                color: #ddd;
                display: block;
                margin: 0 auto 20px;
            }
            
            @media (max-width: 768px) {
                .fwr-full-width {
                    margin: 20px 10px 0 10px;
                }
                
                .fwr-filter-form .fwr-form-row {
                    flex-direction: column;
                    align-items: stretch;
                }
                
                .fwr-form-group {
                    min-width: auto;
                }
                
                .fwr-summary-grid {
                    grid-template-columns: 1fr;
                }
                
                .fwr-card-header {
                    flex-direction: column;
                    align-items: flex-start;
                    gap: 10px;
                }
            }
        </style>
    </div>
    <?php
}

// Shortcode for the form
add_shortcode('form_wa_redirect', 'fwr_form_shortcode');
function fwr_form_shortcode($atts = []) {
    // Parse shortcode attributes
    $atts = shortcode_atts([
        'prefix' => '' // default empty prefix
    ], $atts, 'form_wa_redirect');
    
    ob_start();
    
    $form_id = 'fwr-form-gmt';
    ?>
    
    <form id="<?php echo esc_attr($form_id); ?>" class="fwr-form" method="post">
        <div class="fwr-form-group">
            <label for="nama-<?php echo esc_attr($form_id); ?>">Nama Lengkap:</label>
            <input type="text" name="nama" id="nama-<?php echo esc_attr($form_id); ?>" required>
        </div>
        
        <div class="fwr-form-group">
            <label for="nohp-<?php echo esc_attr($form_id); ?>">Nomor WhatsApp:</label>
            <input type="tel" name="nohp" id="nohp-<?php echo esc_attr($form_id); ?>" required>
        </div>
        
        <div class="fwr-form-group">
            <label for="asal_kota-<?php echo esc_attr($form_id); ?>">Asal Kota:</label>
            <input type="text" name="asal_kota" id="asal_kota-<?php echo esc_attr($form_id); ?>" required>
        </div>
        
        <div class="fwr-form-group">
            <input type="submit" name="fwr_submit" value="Kirim via WhatsApp">
        </div>
        
        <!-- Hidden field to store prefix -->
        <input type="hidden" name="fwr_prefix" value="<?php echo esc_attr($atts['prefix']); ?>">
        
        <?php wp_nonce_field('fwr_form_action', 'fwr_nonce'); ?>
    </form>
    
    <style>
        .fwr-form {
            max-width: 500px;
            margin: 0 auto;
            padding: 20px;
            background: #f9f9f9;
            border-radius: 5px;
        }
        .fwr-form-group {
            margin-bottom: 15px;
        }
        .fwr-form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
        }
        .fwr-form-group input[type="text"],
        .fwr-form-group input[type="tel"] {
            width: 100%;
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 4px;
            box-sizing: border-box;
        }
        .fwr-form-group input[type="submit"] {
            background: #25D366;
            color: white;
            padding: 12px 20px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-weight: bold;
            width: 100%;
        }
        .fwr-form-group input[type="submit"]:hover {
            background: #128C7E;
        }
    </style>
    
    <?php
    return ob_get_clean();
}

// Handle form submission
add_action('init', 'fwr_handle_submission');
function fwr_handle_submission() {
    if (isset($_POST['fwr_submit'])) {
        // Verify nonce for security
        if (!isset($_POST['fwr_nonce']) || !wp_verify_nonce($_POST['fwr_nonce'], 'fwr_form_action')) {
            wp_die('Security check failed');
        }
        
        // Sanitize input
        $nama = sanitize_text_field($_POST['nama']);
        $nohp = sanitize_text_field($_POST['nohp']);
        $asal_kota = sanitize_text_field($_POST['asal_kota']);
        $prefix = sanitize_text_field($_POST['fwr_prefix']); // Get prefix from hidden field
        
        // Save to database
        global $wpdb;
        $table_name = $wpdb->prefix . 'form_wa_submissions';
        
        $wpdb->insert(
            $table_name,
            array(
                'prefix' => $prefix,
                'nama' => $nama,
                'nohp' => $nohp,
                'asal_kota' => $asal_kota,
                'created_at' => current_time('mysql')
            ),
            array(
                '%s',
                '%s',
                '%s',
                '%s',
                '%s'
            )
        );
        
        // Get settings
        $base_redirect_url = get_option('fwr_redirect_url');
        $admin_wa_numbers = get_option('fwr_admin_wa_numbers');
        $admin_wa_message_template = get_option('fwr_admin_wa_message');
        $public_wa_message_template = get_option('fwr_public_wa_message');
        
        // Prepare prefix text (add newline if prefix exists)
        $prefix_text = '';
        if (!empty($prefix)) {
            $prefix_text = $prefix . "\n";
        }
        
        // Prepare messages with prefix support
        $admin_wa_message = str_replace(
            array('{prefix}', '{nohp}', '{nama}', '{asal_kota}'),
            array($prefix_text, $nohp, $nama, $asal_kota),
            $admin_wa_message_template
        );
        
        $public_wa_message = str_replace(
            array('{prefix}', '{nohp}', '{nama}', '{asal_kota}'),
            array($prefix_text, $nohp, $nama, $asal_kota),
            $public_wa_message_template
        );
        
        // Send to multiple admin numbers
        if ($admin_wa_numbers && $admin_wa_message) {
            $numbers = explode("\n", str_replace("\r", "", $admin_wa_numbers));
            foreach ($numbers as $number) {
                $number = trim($number);
                if (!empty($number)) {
                    $wa_result = fwr_send_wa_notification($number, $admin_wa_message);
                    error_log('WhatsApp notification to ' . $number . ' result: ' . print_r($wa_result, true));
                }
            }
        }
        
        // Redirect to WhatsApp with public message
        if ($base_redirect_url) {
            $encoded_message = urlencode($public_wa_message);
            $redirect_url = $base_redirect_url . '&text=' . $encoded_message;
            wp_redirect($redirect_url);
            exit;
        }
    }
}

// WhatsApp sending function
function fwr_send_wa_notification($no_wa, $pesan) {
    $token = 'YOUR-NUSA-GATEWAY-WA-API_TOKEN';
    
    $curl = curl_init();
    curl_setopt_array($curl, array(
        CURLOPT_URL => 'http://nusagateway.com/api/send-message.php',
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_ENCODING => '',
        CURLOPT_MAXREDIRS => 10,
        CURLOPT_TIMEOUT => 0,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
        CURLOPT_CUSTOMREQUEST => 'POST',
        CURLOPT_POSTFIELDS => array(
            'token' => $token,
            'phone' => $no_wa,
            'message' => $pesan
        ),
    ));
    
    $response = curl_exec($curl);
    curl_close($curl);
    
    return json_decode($response, true);
}

// Register Elementor widget
add_action('elementor/widgets/register', 'fwr_register_elementor_widget');
function fwr_register_elementor_widget($widgets_manager) {
    if (defined('ELEMENTOR_PATH')) {
        require_once __DIR__ . '/elementor-widget.php';
        $widgets_manager->register(new FWR_Elementor_Widget());
    }
}