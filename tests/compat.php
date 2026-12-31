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
    $check('create2be-divi-dynamic-content is active', is_plugin_active('create2be-divi-dynamic-content/create2be-divi-dynamic-content.php'));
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

$guard('Updates', static function () use ($check) {
    $file = 'create2be-divi-dynamic-content/create2be-divi-dynamic-content.php';
    $installed = get_plugin_data(WP_PLUGIN_DIR . "/$file", false, false);
    $check('Update URI header matches the repository', $installed['UpdateURI'] === Create2be\DynamicContent\Updates\REPOSITORY, $installed['UpdateURI']);

    // WordPress.org and GitHub are simulated.
    $reply = null;
    $asked = [];
    $mock = static function ($value, $request, $url) use (&$reply, &$asked) {
        $answer = static fn($code, $body) => ['headers' => [], 'body' => $body, 'response' => ['code' => $code, 'message' => ''], 'cookies' => [], 'filename' => null];
        if (str_contains($url, 'api.wordpress.org')) return $answer(200, '{"plugins":[],"translations":[],"no_update":[]}');
        if (strpos($url, Create2be\DynamicContent\Updates\REPOSITORY . '/') !== 0) return $answer(404, ''); // Other plugins.
        $asked[] = [$url, $request['user-agent']];
        return is_array($reply) ? $answer(200, wp_json_encode($reply)) : $answer(404, 'Not Found');
    };
    add_filter('pre_http_request', $mock, 10, 3);
    $updates = static function ($release) use (&$reply, $file) {
        $reply = $release;
        delete_site_transient('update_plugins');
        wp_update_plugins();
        $found = get_site_transient('update_plugins');
        return [$found->response[$file] ?? null, $found->no_update[$file] ?? null];
    };
    $release = ['version' => '99.1.0', 'requires' => '6.7', 'requires_php' => '8.2', 'tested' => '7.2'];

    [$new] = $updates($release);
    $check('new version offered', ($new->new_version ?? '') === '99.1.0', $new);
    $check('package taken from the repository', ($new->package ?? '') === Create2be\DynamicContent\Updates\REPOSITORY . '/releases/download/99.1.0/create2be-divi-dynamic-content.zip', $new);
    $check('site address not disclosed', $asked === [[Create2be\DynamicContent\Updates\REPOSITORY . '/releases/latest/download/update.json', 'WordPress']], $asked);
    [$new, $same] = $updates(['version' => $installed['Version']] + $release);
    $check('current version: nothing offered', $new === null && $same !== null, [$new, $same]);
    $check('release not found: nothing offered', $updates(null)[0] === null);
    $check('invalid release file: nothing offered', $updates(['version' => '99/../x'] + $release)[0] === null && $updates(['version' => '99.1.0'])[0] === null);
    $check('other GitHub plugins unaffected', apply_filters('update_plugins_github.com', false, ['UpdateURI' => 'https://github.com/other/plugin'], 'other/other.php', []) === false);

    require_once ABSPATH . 'wp-admin/includes/plugin-install.php';
    $reply = $release;
    $details = plugins_api('plugin_information', ['slug' => 'create2be-divi-dynamic-content']);
    $check('details window', !is_wp_error($details) && $details->version === '99.1.0', $details);
    remove_filter('pre_http_request', $mock);
    delete_site_transient('update_plugins');
});

echo $failures ? "\n$failures failure(s).\n" : "\nAll tests passed.\n";
if ($failures) exit(1);
