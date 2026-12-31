<?php
/**
 * Compatibility tests, run with `wp eval-file tests/compat.php`.
 * Run on a disposable site only: content and settings are created.
 */
defined('ABSPATH') || exit(1);

$failures = 0;
$check = static function ($label, $ok, $detail = null) use (&$failures) {
    echo ($ok ? '  ok     ' : '  FAIL   ') . $label . "\n";
    if (!$ok) {
        $failures++;
        if ($detail !== null) echo '           got: ' . wp_json_encode($detail, JSON_UNESCAPED_UNICODE) . "\n";
    }
};
// A missing dependency is a failure, unless C2B_ALLOW_MISSING=1 (local runs).
$requires = static function ($name, $present) use ($check) {
    if (!$present && getenv('C2B_ALLOW_MISSING')) {
        echo "  skipped $name is missing\n";
        return false;
    }
    $check("$name is active", $present);
    return $present;
};
$guard = static function ($title, callable $test) use ($check) {
    echo "\n$title\n";
    try {
        $test();
    } catch (\Throwable $e) {
        $check('runs without error', false, get_class($e) . ': ' . $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')');
    }
};

echo 'WordPress ' . get_bloginfo('version') . ' · PHP ' . PHP_VERSION . "\n";
require_once ABSPATH . 'wp-admin/includes/plugin.php';
foreach (get_plugins() as $file => $data) {
    if (is_plugin_active($file)) echo "  {$data['Name']} {$data['Version']}\n";
}

$guard('Plugin', static function () use ($check) {
    $check('c2b-divi-projects is active', is_plugin_active('c2b-divi-projects/c2b-divi-projects.php'));
});

$guard('Dynamic Content and The Events Calendar', static function () use ($check, $requires) {
    $id = wp_insert_post(['post_title' => 'Content', 'post_status' => 'publish', 'post_content' => '<p>Some <strong>bold</strong> text</p>[gallery]']);
    $html = get_post_meta($id, 'c2b_content', true);
    $check('HTML content without shortcode', str_contains($html, '<strong>bold</strong>') && !str_contains($html, '[gallery]'), $html);
    wp_update_post(['ID' => $id, 'post_status' => 'private']);
    $check('private content is never exposed', get_post_meta($id, 'c2b_content', true) === '');

    if (!$requires('The Events Calendar', function_exists('tribe_events') && function_exists('tribe_get_start_date'))) return;
    $event = tribe_events()->set_args(['title' => 'Festival', 'status' => 'publish', 'start_date' => '2027-05-03 20:00:00', 'end_date' => '2027-05-05 22:30:00'])->create();
    $check('event created', $event instanceof WP_Post);
    if (!$event instanceof WP_Post) return;
    $expected = ['day' => '3', 'year' => '2027', 'start_time' => '20:00', 'end_time' => '22:30', 'period' => 'Du 3 au 5 May 2027'];
    foreach ($expected as $field => $value) {
        $got = get_post_meta($event->ID, "c2b_tec_$field", true);
        $check("c2b_tec_$field", $got === $value, $got);
    }
    foreach (Create2be\DiviFields\LEGACY as $old => $new) {
        $check("$old still works as $new", get_post_meta($event->ID, $old, true) === get_post_meta($event->ID, $new, true));
    }
    foreach (['tribe_get_end_date', 'tribe_event_is_all_day', 'tribe_get_venue', 'tribe_get_city', 'tribe_get_address', 'tribe_get_zip', 'tribe_get_country', 'tribe_get_cost'] as $function) {
        $check("$function() exists", function_exists($function));
    }
});

$guard('Projects by category', static function () use ($check) {
    $data = ['query_args' => ['post_type' => ['project'], 'meta_query' => [['key' => 'c2b_parent_term', 'value' => 'project_category']]]];
    $args = apply_filters('divi_loop_data_before_execution', $data)['query_args'];
    $check('without a parent category, no project is shown', ($args['post__in'] ?? null) === [0] && !isset($args['meta_query']), $args);
});

echo $failures ? "\n$failures failure(s).\n" : "\nAll tests passed.\n";
if ($failures) exit(1);
