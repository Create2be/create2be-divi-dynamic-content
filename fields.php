<?php
namespace Create2be\DiviFields;
defined('ABSPATH') || exit;

const FIELDS = [
    'c2b_content' => 'Contenu intégral (HTML)',
    'c2b_tec_description' => 'TEC · Description (HTML)',
    'c2b_tec_start_date' => 'TEC · Date de début',
    'c2b_tec_end_date' => 'TEC · Date de fin',
    'c2b_tec_start_time' => 'TEC · Heure de début',
    'c2b_tec_end_time' => 'TEC · Heure de fin',
    'c2b_tec_day' => 'TEC · Jour',
    'c2b_tec_month' => 'TEC · Mois',
    'c2b_tec_year' => 'TEC · Année',
    'c2b_tec_period' => 'TEC · Période',
    'c2b_tec_venue' => 'TEC · Lieu',
    'c2b_tec_address' => 'TEC · Adresse',
    'c2b_tec_city' => 'TEC · Ville',
    'c2b_tec_price' => 'TEC · Prix avec devise',
    'c2b_tec_url' => 'TEC · Site de l’événement',
];

// French names used up to 1.1.2. Existing layouts keep working.
const LEGACY = [
    'c2b_contenu' => 'c2b_content',
    'c2b_tec_date_debut' => 'c2b_tec_start_date',
    'c2b_tec_date_fin' => 'c2b_tec_end_date',
    'c2b_tec_heure_debut' => 'c2b_tec_start_time',
    'c2b_tec_heure_fin' => 'c2b_tec_end_time',
    'c2b_tec_jour' => 'c2b_tec_day',
    'c2b_tec_mois' => 'c2b_tec_month',
    'c2b_tec_annee' => 'c2b_tec_year',
    'c2b_tec_periode' => 'c2b_tec_period',
    'c2b_tec_lieu' => 'c2b_tec_venue',
    'c2b_tec_adresse' => 'c2b_tec_address',
    'c2b_tec_ville' => 'c2b_tec_city',
    'c2b_tec_prix' => 'c2b_tec_price',
];

add_filter('divi_module_dynamic_content_options', static function ($options) {
    $id = 'loop_post_meta_key_manual_custom_field';
    if (!isset($options[$id]['fields']['select_loop_meta_key']['options'])) return $options;
    $items = [];
    foreach (FIELDS as $key => $label) {
        if ($key !== 'c2b_content' && !function_exists('tribe_get_start_date')) continue;
        $items['loop_post_meta_key_' . $key] = ['label' => $label];
    }
    $options[$id]['fields']['select_loop_meta_key']['options']['loop_post_meta_key_group_c2b'] =
        ['label' => 'Create2be', 'options' => $items];
    return $options;
}, 999);

function field($id, $key) {
    $p = get_post($id);
    if (!$p || !is_post_publicly_viewable($p) || $p->post_password !== '') return '';
    if ($key !== 'c2b_content' && $p->post_type !== 'tribe_events') return '';
    if ($key === 'c2b_content' || $key === 'c2b_tec_description') {
        // Keep authored markup without re-entering the page builder or running shortcodes.
        $html = strip_shortcodes($p->post_content);
        $html = has_blocks($html) ? preg_replace('/<!--.*?-->/s', '', $html) : wpautop($html);
        return wp_kses_post($html);
    }
    if (!function_exists('tribe_get_start_date')) return '';
    $formats = ['day'=>'j', 'month'=>'F', 'year'=>'Y', 'start_date'=>'j F Y', 'end_date'=>'j F Y',
                'start_time'=>'H:i', 'end_time'=>'H:i'];
    $part = substr($key, 8);
    if (isset($formats[$part])) {
        if (substr($part, -5) === '_time' && tribe_event_is_all_day($id)) return '';
        return strpos($part, 'end_') === 0
            ? tribe_get_end_date($id, false, $formats[$part])
            : tribe_get_start_date($id, false, $formats[$part]);
    }
    switch ($part) {
        case 'period':
            $a = tribe_get_start_date($id, false, 'Y-m-d');
            $b = tribe_get_end_date($id, false, 'Y-m-d');
            if (!$a) return '';
            if (!$b || $a === $b) return tribe_get_start_date($id, false, 'j F Y');
            $fmt = substr($a,0,7) === substr($b,0,7) ? 'j' :
                (substr($a,0,4) === substr($b,0,4) ? 'j F' : 'j F Y');
            return 'Du ' . tribe_get_start_date($id, false, $fmt) . ' au ' . tribe_get_end_date($id, false, 'j F Y');
        case 'venue': return tribe_get_venue($id);
        case 'city': return tribe_get_city($id);
        case 'address':
            return implode(', ', array_filter([tribe_get_address($id),
                trim(tribe_get_zip($id).' '.tribe_get_city($id)), tribe_get_country($id)]));
        case 'price': return tribe_get_cost($id, true);
        case 'url': return esc_url_raw(get_post_meta($id, '_EventURL', true), ['https','http']);
    }
    return '';
}

add_filter('get_post_metadata', static function ($prior, $id, $key, $single) {
    if ($prior !== null) return $prior;
    $key = LEGACY[$key] ?? $key;
    if (!isset(FIELDS[$key])) return $prior;
    static $busy = [];
    $token = $id . ':' . $key;
    if (isset($busy[$token])) return $single ? '' : [];
    $busy[$token] = true;
    try {
        $value = (string) field($id, $key);
        if ($key !== 'c2b_content' && $key !== 'c2b_tec_description') {
            $value = wp_strip_all_tags($value);
        }
        return $single ? $value : [$value];
    } finally {
        unset($busy[$token]);
    }
}, 10, 4);
