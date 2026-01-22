<?php

/**
 * Admin Settings Page
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Render the settings page
 */
function odoo_contact_render_settings_page()
{
    // Handle test connection
    if (isset($_POST['test_connection']) && check_admin_referer('odoo_test_connection')) {
        $odoo_api = new Odoo_API();
        $test_result = $odoo_api->test_connection();

        if ($test_result['success']) {
            echo '<div class="notice notice-success is-dismissible"><p><strong>Success!</strong> ' . esc_html($test_result['message']) . '</p></div>';
        } else {
            echo '<div class="notice notice-error is-dismissible"><p><strong>Error!</strong> ' . esc_html($test_result['message']) . '</p></div>';
        }
    }
?>

    <div class="wrap">
        <h1><?php _e('Odoo Contact Integration Settings', 'odoo-contact'); ?></h1>

        <div class="odoo-settings-container">
            <div class="odoo-settings-main">
                <form method="post" action="options.php">
                    <?php settings_fields('odoo_contact_settings'); ?>

                    <div class="odoo-settings-section">
                        <h2><?php _e('Odoo Connection Settings', 'odoo-contact'); ?></h2>
                        <table class="form-table">
                            <tr>
                                <th scope="row">
                                    <label for="odoo_url"><?php _e('Odoo URL', 'odoo-contact'); ?></label>
                                </th>
                                <td>
                                    <input
                                        type="url"
                                        id="odoo_url"
                                        name="odoo_url"
                                        value="<?php echo esc_attr(get_option('odoo_url')); ?>"
                                        class="regular-text"
                                        placeholder="https://your-odoo-server.com">
                                    <p class="description">
                                        <?php _e('Your Odoo server URL (e.g., https://your-odoo-server.com)', 'odoo-contact'); ?>
                                    </p>
                                </td>
                            </tr>

                            <tr>
                                <th scope="row">
                                    <label for="odoo_db"><?php _e('Database Name', 'odoo-contact'); ?></label>
                                </th>
                                <td>
                                    <input
                                        type="text"
                                        id="odoo_db"
                                        name="odoo_db"
                                        value="<?php echo esc_attr(get_option('odoo_db')); ?>"
                                        class="regular-text">
                                    <p class="description">
                                        <?php _e('Your Odoo database name', 'odoo-contact'); ?>
                                    </p>
                                </td>
                            </tr>

                            <tr>
                                <th scope="row">
                                    <label for="odoo_username"><?php _e('Username/Email', 'odoo-contact'); ?></label>
                                </th>
                                <td>
                                    <input
                                        type="text"
                                        id="odoo_username"
                                        name="odoo_username"
                                        value="<?php echo esc_attr(get_option('odoo_username')); ?>"
                                        class="regular-text">
                                    <p class="description">
                                        <?php _e('Your Odoo username or email', 'odoo-contact'); ?>
                                    </p>
                                </td>
                            </tr>

                            <tr>
                                <th scope="row">
                                    <label for="odoo_password"><?php _e('Password', 'odoo-contact'); ?></label>
                                </th>
                                <td>
                                    <input
                                        type="password"
                                        id="odoo_password"
                                        name="odoo_password"
                                        value="<?php echo esc_attr(get_option('odoo_password')); ?>"
                                        class="regular-text">
                                    <p class="description">
                                        <?php _e('Your Odoo password', 'odoo-contact'); ?>
                                    </p>
                                </td>
                            </tr>

                            <tr>
                                <th scope="row">
                                    <label for="odoo_api_key"><?php _e('API Key (Optional)', 'odoo-contact'); ?></label>
                                </th>
                                <td>
                                    <input
                                        type="text"
                                        id="odoo_api_key"
                                        name="odoo_api_key"
                                        value="<?php echo esc_attr(get_option('odoo_api_key')); ?>"
                                        class="regular-text">
                                    <p class="description">
                                        <?php _e('API key for Odoo 17+ (recommended for better security)', 'odoo-contact'); ?>
                                    </p>
                                </td>
                            </tr>
                        </table>
                    </div>

                    <div class="odoo-settings-section">
                        <h2><?php _e('CRM Settings', 'odoo-contact'); ?></h2>
                        <table class="form-table">
                            <tr>
                                <th scope="row">
                                    <label for="odoo_create_lead"><?php _e('Create Leads', 'odoo-contact'); ?></label>
                                </th>
                                <td>
                                    <select id="odoo_create_lead" name="odoo_create_lead">
                                        <option value="yes" <?php selected(get_option('odoo_create_lead', 'yes'), 'yes'); ?>>
                                            <?php _e('Yes', 'odoo-contact'); ?>
                                        </option>
                                        <option value="no" <?php selected(get_option('odoo_create_lead'), 'no'); ?>>
                                            <?php _e('No', 'odoo-contact'); ?>
                                        </option>
                                    </select>
                                    <p class="description">
                                        <?php _e('Automatically create leads in Odoo CRM when form is submitted', 'odoo-contact'); ?>
                                    </p>
                                </td>
                            </tr>

                            <tr>
                                <th scope="row">
                                    <label for="odoo_team_id"><?php _e('Sales Team ID (Optional)', 'odoo-contact'); ?></label>
                                </th>
                                <td>
                                    <input
                                        type="number"
                                        id="odoo_team_id"
                                        name="odoo_team_id"
                                        value="<?php echo esc_attr(get_option('odoo_team_id')); ?>"
                                        class="small-text">
                                    <p class="description">
                                        <?php _e('Assign leads to a specific sales team (enter team ID from Odoo)', 'odoo-contact'); ?>
                                    </p>
                                </td>
                            </tr>
                        </table>
                    </div>

                    <div class="odoo-settings-section">
                        <h2><?php _e('Auto-Reply Settings', 'odoo-contact'); ?></h2>
                        <table class="form-table">
                            <tr>
                                <th scope="row">
                                    <label for="odoo_enable_autoreply"><?php _e('Enable Auto-Reply', 'odoo-contact'); ?></label>
                                </th>
                                <td>
                                    <select id="odoo_enable_autoreply" name="odoo_enable_autoreply" onchange="toggleAutoReplyFields(this.value)">
                                        <option value="yes" <?php selected(get_option('odoo_enable_autoreply', 'yes'), 'yes'); ?>>
                                            <?php _e('Yes', 'odoo-contact'); ?>
                                        </option>
                                        <option value="no" <?php selected(get_option('odoo_enable_autoreply'), 'no'); ?>>
                                            <?php _e('No', 'odoo-contact'); ?>
                                        </option>
                                    </select>
                                    <p class="description">
                                        <?php _e('Send automatic reply via Odoo outgoing mail server when form is submitted', 'odoo-contact'); ?>
                                    </p>
                                </td>
                            </tr>

                            <tr class="autoreply-field" style="display: <?php echo get_option('odoo_enable_autoreply', 'yes') === 'yes' ? 'table-row' : 'none'; ?>;">
                                <th scope="row">
                                    <label for="odoo_autoreply_subject"><?php _e('Auto-Reply Subject', 'odoo-contact'); ?></label>
                                </th>
                                <td>
                                    <input
                                        type="text"
                                        id="odoo_autoreply_subject"
                                        name="odoo_autoreply_subject"
                                        value="<?php echo esc_attr(get_option('odoo_autoreply_subject', 'Thank you for contacting us!')); ?>"
                                        class="regular-text">
                                </td>
                            </tr>

                            <tr class="autoreply-field" style="display: <?php echo get_option('odoo_enable_autoreply', 'yes') === 'yes' ? 'table-row' : 'none'; ?>;">
                                <th scope="row">
                                    <label for="odoo_autoreply_message"><?php _e('Auto-Reply Message', 'odoo-contact'); ?></label>
                                </th>
                                <td>
                                    <?php
                                    $default_message = 'Dear {name},<br><br>Thank you for contacting us. We have received your message and will get back to you shortly.<br><br>Best regards,<br>The Team';
                                    wp_editor(
                                        get_option('odoo_autoreply_message', $default_message),
                                        'odoo_autoreply_message',
                                        array(
                                            'textarea_name' => 'odoo_autoreply_message',
                                            'textarea_rows' => 10,
                                            'media_buttons' => false,
                                        )
                                    );
                                    ?>
                                    <p class="description">
                                        <?php _e('Available placeholders: {name}, {email}', 'odoo-contact'); ?>
                                    </p>
                                </td>
                            </tr>
                        </table>
                        <script>
                            function toggleAutoReplyFields(value) {
                                const fields = document.querySelectorAll('.autoreply-field');
                                fields.forEach(field => {
                                    field.style.display = value === 'yes' ? 'table-row' : 'none';
                                });
                            }
                        </script>
                    </div>

                    <?php submit_button(__('Save Settings', 'odoo-contact')); ?>
                </form>

                <div class="odoo-settings-section">
                    <h2><?php _e('Test Connection', 'odoo-contact'); ?></h2>
                    <form method="post">
                        <?php wp_nonce_field('odoo_test_connection'); ?>
                        <p>
                            <?php _e('Click the button below to test your Odoo connection.', 'odoo-contact'); ?>
                        </p>
                        <button type="submit" name="test_connection" class="button button-secondary">
                            <?php _e('Test Connection', 'odoo-contact'); ?>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
<?php
}
