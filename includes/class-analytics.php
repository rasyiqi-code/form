<?php
/**
 * Pengelola Analitik Formulir (View Counter & Tingkat Konversi)
 */

if (!defined('ABSPATH')) {
    exit;
}

class Smart_Forms_Analytics {

    /**
     * Tambah jumlah tayangan (view count) formulir
     */
    public static function track_view($form_id) {
        $form_id = intval($form_id);
        if ($form_id <= 0) return;

        // Gunakan transient/cookie singkat untuk cegah spam hit refresh berulang dari user yang sama
        $transient_key = 'sf_viewed_' . $form_id . '_' . md5($_SERVER['REMOTE_ADDR'] ?? '');
        if (get_transient($transient_key)) {
            return;
        }

        set_transient($transient_key, 1, 300); // 5 menit

        $views = self::get_views($form_id);
        update_option('smart_forms_views_' . $form_id, $views + 1);
    }

    /**
     * Ambil total tayangan formulir
     */
    public static function get_views($form_id) {
        return intval(get_option('smart_forms_views_' . intval($form_id), 0));
    }

    /**
     * Hitung persentase tingkat konversi (Submissions / Views * 100%)
     */
    public static function get_conversion_rate($form_id) {
        $views = self::get_views($form_id);
        $submissions = Smart_Forms_DB::count_submissions($form_id);

        if ($views <= 0) return 0;
        return round(($submissions / $views) * 100, 1);
    }
}
