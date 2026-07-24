<?php
/**
 * Pengelola Data Submissions (Log Tanggapan Form & Ekspor CSV)
 */

if (!defined('ABSPATH')) {
    exit;
}

class Smart_Forms_Submissions_List {

    public function __construct() {
        add_action('admin_init', array($this, 'handle_actions'));
    }

    /**
     * Menangani aksi admin seperti Ekspor CSV, Resend ke Google Sheets, Hapus, & Aksi Masal
     */
    public function handle_actions() {
        if (!isset($_GET['page']) || $_GET['page'] !== 'smart-forms-submissions') {
            return;
        }

        if (!current_user_can('manage_options')) {
            return;
        }

        // Action: Ekspor CSV
        if (isset($_GET['action']) && $_GET['action'] === 'export_csv') {
            $form_id = isset($_GET['form_id']) ? intval($_GET['form_id']) : 0;
            check_admin_referer('export_csv_nonce');
            $this->export_to_csv($form_id);
            exit;
        }

        // Action: Kirim Ulang ke Google Sheets
        if (isset($_GET['action']) && $_GET['action'] === 'resend_sheets' && isset($_GET['sub_id'])) {
            $sub_id = intval($_GET['sub_id']);
            check_admin_referer('resend_sheets_' . $sub_id);
            
            $result = Smart_Forms_Google_Sheets::send($sub_id);
            $form_filter = isset($_GET['form_id']) ? '&form_id=' . intval($_GET['form_id']) : '';

            if ($result['success']) {
                wp_redirect(admin_url('admin.php?page=smart-forms-submissions' . $form_filter . '&msg=resent_success'));
            } else {
                wp_redirect(admin_url('admin.php?page=smart-forms-submissions' . $form_filter . '&msg=resent_failed&err=' . urlencode($result['message'])));
            }
            exit;
        }

        // Action: Hapus Submission
        if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['sub_id'])) {
            $sub_id = intval($_GET['sub_id']);
            check_admin_referer('delete_sub_' . $sub_id);
            Smart_Forms_DB::delete_submission($sub_id);

            $form_filter = isset($_GET['form_id']) ? '&form_id=' . intval($_GET['form_id']) : '';
            wp_redirect(admin_url('admin.php?page=smart-forms-submissions' . $form_filter . '&msg=deleted'));
            exit;
        }

        // Action: Bulk Actions (Aksi Masal)
        if (isset($_POST['bulk_action']) && !empty($_POST['sub_ids']) && is_array($_POST['sub_ids'])) {
            check_admin_referer('smart_forms_bulk_submissions');
            $action  = sanitize_text_field($_POST['bulk_action']);
            $sub_ids = array_map('intval', $_POST['sub_ids']);

            if ($action === 'bulk_delete') {
                foreach ($sub_ids as $id) {
                    Smart_Forms_DB::delete_submission($id);
                }
                wp_redirect(admin_url('admin.php?page=smart-forms-submissions&msg=bulk_deleted&count=' . count($sub_ids)));
                exit;
            } elseif ($action === 'bulk_resync') {
                $synced_count = 0;
                foreach ($sub_ids as $id) {
                    $res = Smart_Forms_Google_Sheets::send($id);
                    if ($res['success']) $synced_count++;
                }
                wp_redirect(admin_url('admin.php?page=smart-forms-submissions&msg=bulk_resynced&count=' . $synced_count));
                exit;
            }
        }
    }

    /**
     * Render Halaman Data Submissions
     */
    public static function render_page() {
        $forms = Smart_Forms_DB::get_forms('all');
        $selected_form_id = isset($_GET['form_id']) ? intval($_GET['form_id']) : 0;
        $search = isset($_GET['s']) ? sanitize_text_field($_GET['s']) : '';
        $paged = isset($_GET['paged']) ? max(1, intval($_GET['paged'])) : 1;
        $per_page = 20;
        $offset = ($paged - 1) * $per_page;

        $submissions = Smart_Forms_DB::get_submissions(array(
            'form_id' => $selected_form_id,
            'search'  => $search,
            'limit'   => $per_page,
            'offset'  => $offset
        ));

        $total_items = Smart_Forms_DB::count_submissions($selected_form_id, $search);
        $total_pages = ceil($total_items / $per_page);

        // Ambil skema fields dari form terpilih untuk header kolom dinamis
        $active_form = $selected_form_id > 0 ? Smart_Forms_DB::get_form($selected_form_id) : null;
        $form_fields = $active_form ? $active_form->fields_schema : array();

        ?>
        <div class="wrap smart-forms-admin-wrap">
            <h1 class="wp-heading-inline">Data Tanggapan (Submissions)</h1>
            <hr class="wp-header-end">

            <!-- Notifikasi Pesan -->
            <?php if (isset($_GET['msg'])) : ?>
                <?php if ($_GET['msg'] === 'resent_success') : ?>
                    <div class="notice notice-success is-dismissible"><p>Data berhasil dikirim ulang ke Google Sheets!</p></div>
                <?php elseif ($_GET['msg'] === 'resent_failed') : ?>
                    <div class="notice notice-error is-dismissible"><p>Gagal mengirim ke Google Sheets: <?php echo esc_html($_GET['err'] ?? ''); ?></p></div>
                <?php elseif ($_GET['msg'] === 'deleted') : ?>
                    <div class="notice notice-success is-dismissible"><p>Entri tanggapan telah dihapus.</p></div>
                <?php elseif ($_GET['msg'] === 'bulk_deleted') : ?>
                    <div class="notice notice-success is-dismissible"><p><?php echo intval($_GET['count'] ?? 0); ?> entri tanggapan berhasil dihapus.</p></div>
                <?php elseif ($_GET['msg'] === 'bulk_resynced') : ?>
                    <div class="notice notice-success is-dismissible"><p><?php echo intval($_GET['count'] ?? 0); ?> entri berhasil disinkronkan ulang ke Google Sheets.</p></div>
                <?php endif; ?>
            <?php endif; ?>

            <!-- Baris Filter & Ekspor -->
            <div class="tablenav top">
                <form method="get" style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap;">
                    <input type="hidden" name="page" value="smart-forms-submissions">

                    <select name="form_id" onchange="this.form.submit();">
                        <option value="0">-- Semua Formulir --</option>
                        <?php foreach ($forms as $f) : ?>
                            <option value="<?php echo $f->id; ?>" <?php selected($selected_form_id, $f->id); ?>>
                                <?php echo esc_html($f->title); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <input type="search" name="s" value="<?php echo esc_attr($search); ?>" placeholder="Cari di data jawaban...">
                    <button type="submit" class="button">Filter & Cari</button>

                    <?php 
                        $export_url = wp_nonce_url(admin_url('admin.php?page=smart-forms-submissions&action=export_csv&form_id=' . $selected_form_id), 'export_csv_nonce');
                    ?>
                    <a href="<?php echo esc_url($export_url); ?>" class="button button-primary">📥 Ekspor CSV <?php echo $selected_form_id > 0 ? 'Form Ini' : 'Semua Data'; ?></a>
                </form>
            </div>

            <!-- Form Aksi Masal & Tabel Data Submissions -->
            <form method="post" id="sf-bulk-form">
                <?php wp_nonce_field('smart_forms_bulk_submissions'); ?>

                <div class="tablenav top" style="margin-top: 10px;">
                    <div class="alignleft actions bulkactions">
                        <select name="bulk_action" id="bulk-action-selector-top">
                            <option value="">-- Aksi Masal --</option>
                            <option value="bulk_resync">🔄 Kirim Ulang Terpilih ke Sheets</option>
                            <option value="bulk_delete">❌ Hapus Entri Terpilih</option>
                        </select>
                        <button type="submit" class="button action" onclick="return confirm('Jalankan aksi masal ini pada entri yang dipilih?');">Terapkan</button>
                    </div>
                </div>

                <table class="wp-list-table widefat fixed striped table-view-list margin-top-15">
                    <thead>
                        <tr>
                            <th scope="col" style="width: 40px;"><input type="checkbox" id="cb-select-all" onclick="jQuery('.sf-cb-item').prop('checked', this.checked);"></th>
                            <th scope="col" style="width: 60px;">ID</th>
                            <th scope="col" style="width: 150px;">Formulir</th>
                            <th scope="col">Ringkasan Jawaban</th>
                            <th scope="col" style="width: 140px;">Status Sheets</th>
                            <th scope="col" style="width: 150px;">Tanggal Submit</th>
                            <th scope="col" style="width: 160px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($submissions)) : ?>
                            <?php foreach ($submissions as $sub) : 
                                $parent_form = Smart_Forms_DB::get_form($sub->form_id);
                                $form_title = $parent_form ? $parent_form->title : 'Form #' . $sub->form_id;
                                $resend_url = wp_nonce_url(admin_url('admin.php?page=smart-forms-submissions&action=resend_sheets&sub_id=' . $sub->id . ($selected_form_id ? '&form_id=' . $selected_form_id : '')), 'resend_sheets_' . $sub->id);
                                $delete_url = wp_nonce_url(admin_url('admin.php?page=smart-forms-submissions&action=delete&sub_id=' . $sub->id . ($selected_form_id ? '&form_id=' . $selected_form_id : '')), 'delete_sub_' . $sub->id);
                            ?>
                                <tr>
                                    <td><input type="checkbox" name="sub_ids[]" value="<?php echo $sub->id; ?>" class="sf-cb-item"></td>
                                    <td>#<?php echo $sub->id; ?></td>
                                    <td><strong><?php echo esc_html($form_title); ?></strong></td>
                                    <td>
                                        <div class="submission-summary">
                                            <?php 
                                            $data_preview = array();
                                            if (is_array($sub->submission_data)) {
                                                foreach ($sub->submission_data as $key => $val) {
                                                    if (is_array($val)) {
                                                        $val = implode(', ', $val);
                                                    }
                                                    $data_preview[] = '<strong>' . esc_html($key) . ':</strong> ' . esc_html($val);
                                                }
                                            }
                                            echo implode(' | ', array_slice($data_preview, 0, 3));
                                            if (count($data_preview) > 3) {
                                                echo ' ...';
                                            }
                                            ?>
                                        </div>
                                        <details style="margin-top: 5px;">
                                            <summary style="cursor: pointer; color: #2271b1; font-weight: 500;">Lihat Detail Lengkap</summary>
                                            <div class="submission-detail-box">
                                                <p><strong>IP User:</strong> <?php echo esc_html($sub->user_ip); ?></p>
                                                <table class="widefat striped" style="margin-top: 5px;">
                                                    <thead>
                                                        <tr>
                                                            <th>Field / Pertanyaan</th>
                                                            <th>Jawaban</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        <?php foreach ($sub->submission_data as $label => $ans) : ?>
                                                            <tr>
                                                                <td><strong><?php echo esc_html($label); ?></strong></td>
                                                                <td><?php echo esc_html(is_array($ans) ? implode(', ', $ans) : $ans); ?></td>
                                                            </tr>
                                                        <?php endforeach; ?>
                                                    </tbody>
                                                </table>
                                            </div>
                                        </details>
                                    </td>
                                    <td>
                                        <?php if ($sub->google_sheets_status === 'synced') : ?>
                                            <span class="status-tag status-active">Synced</span>
                                        <?php elseif ($sub->google_sheets_status === 'failed') : ?>
                                            <span class="status-tag status-disabled" title="<?php echo esc_attr($sub->google_sheets_error); ?>">Failed</span>
                                        <?php else : ?>
                                            <span class="status-tag status-pending">Pending</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo esc_html($sub->created_at); ?></td>
                                    <td>
                                        <a href="<?php echo esc_url($resend_url); ?>" class="button button-small">Resend Sheets</a>
                                        <a href="<?php echo esc_url($delete_url); ?>" class="button button-small button-link-delete" onclick="return confirm('Hapus entri ini?');">Hapus</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else : ?>
                            <tr>
                                <td colspan="7">Tidak ada data tanggapan ditemukan.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </form>

            <!-- Pagination -->
            <?php if ($total_pages > 1) : ?>
                <div class="tablenav bottom">
                    <div class="tablenav-pages">
                        <span class="displaying-num"><?php echo $total_items; ?> item</span>
                        <?php
                        echo paginate_links(array(
                            'base'      => add_query_arg('paged', '%#%'),
                            'format'    => '',
                            'prev_text' => '&laquo;',
                            'next_text' => '&raquo;',
                            'total'     => $total_pages,
                            'current'   => $paged
                        ));
                        ?>
                    </div>
                </div>
            <?php endif; ?>

            <?php Smart_Forms_Admin_Menu::render_promo_banner(false); ?>
        </div>
        <?php
    }

    /**
     * Ekspor Data Submissions ke File CSV
     */
    private function export_to_csv($form_id) {
        $form = Smart_Forms_DB::get_form($form_id);
        if (!$form) {
            wp_die('Formulir tidak ditemukan.');
        }

        $submissions = Smart_Forms_DB::get_submissions(array(
            'form_id' => $form_id,
            'limit'   => 5000,
            'offset'  => 0
        ));

        // Tentukan header CSV berdasarkan fields schema form
        $field_labels = array();
        foreach ($form->fields_schema as $field) {
            $field_labels[] = $field['label'];
        }

        $filename = 'submissions-' . sanitize_title($form->title) . '-' . date('Y-m-d') . '.csv';

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=' . $filename);

        $output = fopen('php://output', 'w');

        // Tulis UTF-8 BOM untuk kompatibilitas Excel
        fputs($output, "\xEF\xBB\xBF");

        // Row Header
        $csv_headers = array_merge(array('ID Submission', 'Tanggal Submit', 'User IP'), $field_labels, array('Status Google Sheets'));
        fputcsv($output, $csv_headers);

        // Row Content
        foreach ($submissions as $sub) {
            $row = array(
                $sub->id,
                $sub->created_at,
                $sub->user_ip
            );

            foreach ($field_labels as $label) {
                $val = isset($sub->submission_data[$label]) ? $sub->submission_data[$label] : '';
                if (is_array($val)) {
                    $val = implode('; ', $val);
                }
                $row[] = $val;
            }

            $row[] = $sub->google_sheets_status;
            fputcsv($output, $row);
        }

        fclose($output);
        exit;
    }
}
