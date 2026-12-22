<?php
/*
Plugin Name: Paper Spoke Form Lab
Description: Private synthetic form and receipt lab. Shortcode: [paper_spoke_lab]
Version: 1.0.0
*/
defined('ABSPATH') || exit;
function psl_table() { global $wpdb; return $wpdb->prefix . 'paper_spoke_lab'; }
function psl_setup() {
    global $wpdb;
    $table = psl_table(); $charset = $wpdb->get_charset_collate();
    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    dbDelta("CREATE TABLE {$table} (
        submission_id varchar(36) NOT NULL,
        service varchar(20) NOT NULL,
        PRIMARY KEY  (submission_id)
    ) {$charset};");
}
register_activation_hook(__FILE__, 'psl_setup');
function psl_choices() {
    return ['wheel' => "Wheel truing · Rider's Élan", 'brakes' => 'Brake tune · A & B', 'gears' => 'Gear check · <Bench 3>'];
}
function psl_field($name) {
    return isset($_POST[$name]) && is_string($_POST[$name]) ? wp_unslash($_POST[$name]) : '';
}
function psl_process() {
    global $wpdb;
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || psl_field('psl_action') !== 'send') return 'ready';
    if (!current_user_can('manage_options') || !wp_verify_nonce(psl_field('psl_nonce'), 'psl_send')) return 'token';
    $id = psl_field('psl_id'); $service = psl_field('psl_service');
    if (!wp_is_uuid($id, 4) || $id !== strtolower($id) || !isset(psl_choices()[$service])) return 'invalid';
    $table = psl_table();
    $read = $wpdb->prepare("SELECT service FROM {$table} WHERE submission_id = %s", $id);
    $saved = $wpdb->get_var($read);
    if ($saved === null) {
        // The unique key also applies if another request inserts between the read and write.
        $old = $wpdb->suppress_errors(true);
        try { $written = $wpdb->query($wpdb->prepare("INSERT INTO {$table} (submission_id, service) VALUES (%s, %s)", $id, $service)); }
        finally { $wpdb->suppress_errors($old); }
        if ($written === 1) return 'stored';
        $saved = $wpdb->get_var($read);
        if ($saved === null) return 'storage';
    }
    return $saved === $service ? 'repeat' : 'conflict';
}
function psl_view() {
    global $wpdb;
    if (!current_user_can('manage_options')) return '<p>Private demo. Sign in as a site administrator to use the lab.</p>';
    $labels = psl_choices(); $status = psl_process();
    $notes = ['ready'=>'Ready for a test.', 'stored'=>'One test enquiry stored.', 'repeat'=>'Same request received again. No second receipt.', 'conflict'=>'This ID belongs to a different service. No changes made.', 'invalid'=>'Choose a listed service and a valid request ID.', 'token'=>'Form token missing or expired. No changes made.', 'storage'=>'Could not confirm storage. Check the local database.'];
    $id = wp_generate_uuid4(); $table = psl_table();
    $rows = $wpdb->get_results("SELECT submission_id, service FROM {$table} ORDER BY submission_id LIMIT 8", ARRAY_A);
    $count = $wpdb->get_var("SELECT COUNT(*) FROM {$table}");
    if ($count === null || !is_array($rows)) { $rows = []; $status = 'storage'; }
    ob_start(); ?>
<section class="psl" data-status="<?php echo esc_attr($status); ?>">
<style>.psl{max-width:640px;margin:2rem auto;padding:clamp(1rem,4vw,2.25rem);background:#f7f6ec;color:#183b34;border-top:6px solid #38705a;font:16px/1.5 system-ui}.psl h2{font:700 2rem/1.15 Georgia,serif;margin:.35rem 0}.psl .tag{font-size:.78rem;font-weight:700;letter-spacing:.1em}.psl form,.psl aside{margin:1em 0}.psl select,.psl button{font:inherit;padding:.45em}.psl button{background:#174638;color:white;border:0;border-radius:4px;cursor:pointer}.psl li{overflow-wrap:anywhere}.psl small{display:block}</style>
<span class="tag">PAPER SPOKE / FICTIONAL WORKSHOP</span><h2>Workshop enquiry lab</h2>
<p>Test one synthetic enquiry. Nothing is emailed. No names or contact details are collected.</p>
<form method="post" data-form="new">
<input type="hidden" name="psl_action" value="send"><input type="hidden" name="psl_id" value="<?php echo esc_attr($id); ?>">
<?php wp_nonce_field('psl_send','psl_nonce',false); ?>
<label>Demo service <select name="psl_service"><?php foreach ($labels as $key=>$label): ?><option value="<?php echo esc_attr($key); ?>"><?php echo esc_html($label); ?></option><?php endforeach; ?></select></label>
<button type="submit">Send a new enquiry</button></form>
<p role="status"><?php echo esc_html($notes[$status]); ?></p>
<?php if (in_array($status, ['stored','repeat'], true)): ?>
<form method="post" data-form="retry">
<input type="hidden" name="psl_action" value="send"><input type="hidden" name="psl_id" value="<?php echo esc_attr(psl_field('psl_id')); ?>">
<input type="hidden" name="psl_service" value="<?php echo esc_attr(psl_field('psl_service')); ?>">
<input type="hidden" name="psl_nonce" value="<?php echo esc_attr(wp_create_nonce('psl_send')); ?>">
<button type="submit">Retry the same enquiry</button></form><?php endif; ?>
<aside><strong>Simulated inbox · <span data-count><?php echo $count === null ? '?' : (int)$count; ?></span> receipts</strong>
<small>Up to eight receipts, sorted by ID.</small><ul><?php foreach ($rows as $row): ?><li><code><?php echo esc_html($row['submission_id']); ?></code> · <?php echo esc_html($labels[$row['service']] ?? 'Unknown service'); ?></li><?php endforeach; ?></ul></aside>
<?php $qa = get_option('psl_fixture_report'); if (is_string($qa) && $qa !== ''): ?><details><summary>Fixture setup checks (WordPress)</summary><pre><?php echo esc_html($qa); ?></pre></details><?php endif; ?>
</section><?php return ob_get_clean();
}
add_shortcode('paper_spoke_lab','psl_view');
