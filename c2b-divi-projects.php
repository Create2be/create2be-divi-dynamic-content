<?php
/**
 * Plugin Name: Create2be – Divi Dynamic Content
 * Author: Create2be
 * Author URI: https://create2.be
 * Description: Champs dynamiques pour les boucles Divi 5, The Events Calendar et filtrage des projets par catégorie parente.
 * Version: 1.3.0
 * Requires PHP: 7.4
 * Requires at least: 5.7
 * Tested up to: 7.2
 * Update URI: https://github.com/Create2be/create2be-divi-dynamic-content
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */
use ET\Builder\Packages\Module\Options\Loop\LoopContext;
defined('ABSPATH') || exit;
require_once __DIR__ . '/updates.php';

add_filter('divi_loop_data_before_execution', static function ($data) {
    $args = $data['query_args'] ?? [];
    if (array_values((array) ($args['post_type'] ?? [])) !== ['project']
        || !is_array($args['meta_query'] ?? null)) {
        return $data;
    }
    foreach ($args['meta_query'] as $index => $clause) {
        if (($clause['key'] ?? '') !== 'c2b_parent_term'
            || ($clause['value'] ?? '') !== 'project_category') {
            continue;
        }
        // Remove the opt-in marker before WordPress builds its SQL.
        unset($args['meta_query'][$index]);
        if (!array_diff_key($args['meta_query'], ['relation' => true])) {
            unset($args['meta_query']);
        }
        $context = is_callable([LoopContext::class, 'get']) ? LoopContext::get() : null;
        $term = is_object($context) && is_callable([$context, 'get_result_for_position'])
            ? $context->get_result_for_position(0) : null;
        if (!is_object($term) || ($term->taxonomy ?? '') !== 'project_category'
            || (int) ($term->term_id ?? 0) <= 0) {
            // Missing context must never expose an unfiltered project list.
            $args['post__in'] = [0];
        } else {
            $filter = [
                'taxonomy' => 'project_category',
                'field' => 'term_id',
                'terms' => [(int) $term->term_id],
                'include_children' => false,
            ];
            $args['tax_query'] = empty($args['tax_query']) ? [$filter]
                : ['relation' => 'AND', $args['tax_query'], $filter];
        }
        $data['query_args'] = $args;
        break;
    }
    return $data;
}, 8);

// Separate Divi Visual Builder query endpoint. Never relax the frontend filter.
add_filter('divi_module_options_loop_post_type_results_query_args', static function ($args, $params = []) {
    if (array_values((array) ($args['post_type'] ?? [])) !== ['project']
        || !is_array($args['meta_query'] ?? null)) {
        return $args;
    }
    foreach ($args['meta_query'] as $index => $clause) {
        if (($clause['key'] ?? '') !== 'c2b_parent_term'
            || ($clause['value'] ?? '') !== 'project_category') {
            continue;
        }
        unset($args['meta_query'][$index]);
        if (!array_diff_key($args['meta_query'], ['relation' => true])) {
            unset($args['meta_query']);
        }
        $context = is_callable([LoopContext::class, 'get']) ? LoopContext::get() : null;
        $item = is_object($context) && is_callable([$context, 'get_result_for_position'])
            ? $context->get_result_for_position(0) : null;
        $id = is_object($item) && ($item->taxonomy ?? '') === 'project_category'
            ? (int) ($item->term_id ?? 0) : 0;
        // Only use explicit parent term identifiers. Never guess from a post ID.
        if ($id < 1 && is_array($params)) {
            foreach (['parentTermId','parentTermID','parent_term_id','__parent_loop_term_id'] as $key) {
                $candidate = $params[$key] ?? null;
                if (is_numeric($candidate) && (int) $candidate > 0
                    && get_term((int) $candidate, 'project_category') instanceof WP_Term) {
                    $id = (int) $candidate;
                    break;
                }
            }
        }
        if ($id > 0) {
            $filter = ['taxonomy'=>'project_category', 'field'=>'term_id',
                'terms'=>[$id], 'include_children'=>false];
            $args['tax_query'] = empty($args['tax_query']) ? [$filter]
                : ['relation'=>'AND', $args['tax_query'], $filter];
        }
        // Without a parent term, retain Divi's normal project preview for layout editing.
        if (!headers_sent() && defined('REST_REQUEST') && REST_REQUEST && current_user_can('edit_pages')) {
            header('X-C2B-Preview: ' . ($id > 0 ? 'term-' . $id : 'sample'));
        }
        break;
    }
    return $args;
}, 8, 2);

// Visual Builder 5.21.0 only. Transform the installed asset in memory.
// No theme files, saved Divi attributes or third-party assets are written.
function c2b_521_module_path() {
    return get_template_directory() . '/includes/builder-5/visual-builder/build/module.js';
}
function c2b_521_matches($hash) {
    return $hash === '3652511b5aaf04a16f6cc5558fdd29908d390bec1a294126bc8fc85531cca916';
}
function c2b_521_transform($js) {
    if (!c2b_521_matches(hash('sha256', $js))) return $js;
    $changes = [
        'loopQueryItems:o}=(0,Q.useContext)(tt.loopContext),i=' =>
        'loopQueryItems:o,loopIndexPath:c2bPath}=(0,Q.useContext)(tt.loopContext),i=',
        'const Ee=l?.props?.attrs??Ag;' =>
        'const c2bItem=o?.[c2bPath?.[c2bPath.length-1]],c2bTerm=W==="post_types"&&c2bItem?.taxonomy==="project_category"&&ce?.some?.(v=>v.metaKey==="c2b_parent_term"&&v.metaValue==="project_category")?Number(c2bItem.id):0;const Ee=l?.props?.attrs??Ag;',
        'const a=`/divi/v1/loop/query-results?' =>
        'if(c2bTerm&&o.get("post_type")==="project")o.set("parent_term_id",String(c2bTerm));const a=`/divi/v1/loop/query-results?',
        'se,le,ue,de,ce,Re,we,fe]' => 'se,le,ue,de,ce,Re,we,fe,c2bTerm]',
        'Ve=!q&&o?o:Oe,' => 'Ve=c2bTerm?x:!q&&o?o:Oe,',
    ];
    foreach ($changes as $from => $to) {
        if (substr_count($js, $from) !== 1) return $js;
    }
    return strtr($js, $changes);
}
add_filter('script_loader_src', static function ($src) {
    if (!is_string($src) || strpos($src, '/visual-builder/build/module.js') === false
        || !current_user_can('edit_pages')) return $src;
    $path = c2b_521_module_path();
    if (wp_parse_url($src, PHP_URL_PATH) !== wp_parse_url(get_template_directory_uri() . '/includes/builder-5/visual-builder/build/module.js', PHP_URL_PATH)
        || !is_readable($path) || !c2b_521_matches(hash_file('sha256', $path))) return $src;
    return add_query_arg('action', 'c2b_521_project_module', admin_url('admin-ajax.php'));
}, 20);
add_action('wp_ajax_c2b_521_project_module', static function () {
    if (!current_user_can('edit_pages')) wp_die('', '', ['response'=>403]);
    $path = c2b_521_module_path();
    if (!is_readable($path)) wp_die('', '', ['response'=>404]);
    nocache_headers();
    header('Content-Type: application/javascript; charset=UTF-8');
    header('X-Content-Type-Options: nosniff');
    echo c2b_521_transform(file_get_contents($path));
    exit;
});

require_once __DIR__ . '/fields.php';
