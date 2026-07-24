<?php
/**
 * Pengelola Menu WP Admin & Halaman Dashboard Plugin
 */

if (!defined('ABSPATH')) {
    exit;
}

class Smart_Forms_Admin_Menu {

    public function __construct() {
        add_action('admin_menu', array($this, 'register_admin_menus'));
        add_action('admin_init', array($this, 'handle_form_actions'));
    }

    /**
     * Registrasi Menu & Submenu di Sidebar WP Admin
     */
    public function register_admin_menus() {
        // Menu Utama: Smart Forms
        add_menu_page(
            'Smart Forms',
            'Smart Forms',
            'manage_options',
            'smart-forms',
            array($this, 'render_forms_list_page'),
            'dashicons-feedback',
            30
        );

        // Submenu 1: Semua Form
        add_submenu_page(
            'smart-forms',
            'Semua Formulir',
            'Semua Formulir',
            'manage_options',
            'smart-forms',
            array($this, 'render_forms_list_page')
        );

        // Submenu 2: Buat Form Baru / Form Builder
        add_submenu_page(
            'smart-forms',
            'Form Builder',
            '➕ Buat Form Baru',
            'manage_options',
            'smart-forms-builder',
            array('Smart_Forms_Form_Builder', 'render_page')
        );

        // Submenu 3: Data Tanggapan (Submissions)
        add_submenu_page(
            'smart-forms',
            'Data Tanggapan',
            '📥 Tanggapan',
            'manage_options',
            'smart-forms-submissions',
            array('Smart_Forms_Submissions_List', 'render_page')
        );

        // Submenu 4: Panduan Integrasi Google Sheets
        add_submenu_page(
            'smart-forms',
            'Panduan Google Sheets',
            '📖 Panduan Integrasi',
            'manage_options',
            'smart-forms-guide',
            array('Smart_Forms_Guide_Page', 'render_page')
        );
    }

    /**
     * Menangani Aksi Form di Dashboard Admin (Hapus Form, Duplicate)
     */
    public function handle_form_actions() {
        if (!isset($_GET['page']) || $_GET['page'] !== 'smart-forms') {
            return;
        }

        if (!current_user_can('manage_options')) {
            return;
        }

        // Hapus Form
        if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
            $form_id = intval($_GET['id']);
            check_admin_referer('delete_form_' . $form_id);

            Smart_Forms_DB::delete_form($form_id);
            wp_redirect(admin_url('admin.php?page=smart-forms&msg=deleted'));
            exit;
        }

        // Duplikat Form
        if (isset($_GET['action']) && $_GET['action'] === 'duplicate' && isset($_GET['id'])) {
            $form_id = intval($_GET['id']);
            check_admin_referer('duplicate_form_' . $form_id);

            $form = Smart_Forms_DB::get_form($form_id);
            if ($form) {
                $new_title = $form->title . ' (Salinan)';
                Smart_Forms_DB::save_form(0, $new_title, $form->fields_schema, $form->settings);
                wp_redirect(admin_url('admin.php?page=smart-forms&msg=duplicated'));
                exit;
            }
        }
    }

    /**
     * Render Halaman Daftar Semua Formulir
     */
    public function render_forms_list_page() {
        $forms = Smart_Forms_DB::get_forms('all');
        ?>
        <div class="wrap smart-forms-admin-wrap">
            <h1 class="wp-heading-inline">Daftar Formulir Smart Forms</h1>
            <a href="<?php echo esc_url(admin_url('admin.php?page=smart-forms-builder')); ?>" class="page-title-action">➕ Buat Form Baru</a>
            <hr class="wp-header-end">

            <?php if (isset($_GET['msg']) && $_GET['msg'] === 'deleted') : ?>
                <div class="notice notice-success is-dismissible"><p>Formulir berhasil dihapus.</p></div>
            <?php endif; ?>
            <?php if (isset($_GET['msg']) && $_GET['msg'] === 'duplicated') : ?>
                <div class="notice notice-success is-dismissible"><p>📋 Formulir berhasil diduplikat!</p></div>
            <?php endif; ?>

            <table class="wp-list-table widefat fixed striped table-view-list margin-top-15">
                <thead>
                    <tr>
                        <th scope="col" style="width: 60px;">ID</th>
                        <th scope="col">Judul Formulir</th>
                        <th scope="col" style="width: 220px;">Shortcode</th>
                        <th scope="col" style="width: 100px;">Tanggapan</th>
                        <th scope="col" style="width: 100px;">Konversi</th>
                        <th scope="col" style="width: 150px;">Tanggal Dibuat</th>
                        <th scope="col" style="width: 200px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($forms)) : ?>
                        <?php foreach ($forms as $f) : 
                            $edit_url      = admin_url('admin.php?page=smart-forms-builder&id=' . $f->id);
                            $subs_url      = admin_url('admin.php?page=smart-forms-submissions&form_id=' . $f->id);
                            $duplicate_url = wp_nonce_url(admin_url('admin.php?page=smart-forms&action=duplicate&id=' . $f->id), 'duplicate_form_' . $f->id);
                            $delete_url    = wp_nonce_url(admin_url('admin.php?page=smart-forms&action=delete&id=' . $f->id), 'delete_form_' . $f->id);
                            $sub_count     = Smart_Forms_DB::count_submissions($f->id);
                            $conv_rate     = Smart_Forms_Analytics::get_conversion_rate($f->id);
                        ?>
                            <tr>
                                <td>#<?php echo $f->id; ?></td>
                                <td>
                                    <strong><a href="<?php echo esc_url($edit_url); ?>"><?php echo esc_html($f->title); ?></a></strong>
                                </td>
                                <td>
                                    <code class="sf-shortcode-copy" title="Klik untuk menyalin" onclick="navigator.clipboard.writeText('[smart_form id=&quot;<?php echo $f->id; ?>&quot;]'); alert('Shortcode berhasil disalin!');">[smart_form id="<?php echo $f->id; ?>"]</code>
                                </td>
                                <td>
                                    <a href="<?php echo esc_url($subs_url); ?>"><strong><?php echo $sub_count; ?></strong> entri</a>
                                </td>
                                <td><?php echo $conv_rate; ?>%</td>
                                <td><?php echo esc_html($f->created_at); ?></td>
                                <td>
                                    <a href="<?php echo esc_url($edit_url); ?>" class="button button-small button-primary">Edit</a>
                                    <a href="<?php echo esc_url($duplicate_url); ?>" class="button button-small button-secondary" title="Duplikat Form ini">📋 Salin</a>
                                    <a href="<?php echo esc_url($delete_url); ?>" class="button button-small button-link-delete" onclick="return confirm('Apakah Anda yakin ingin menghapus formulir ini beserta seluruh data jawabannya?');">Hapus</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else : ?>
                        <tr>
                            <td colspan="7">Belum ada formulir. <a href="<?php echo esc_url(admin_url('admin.php?page=smart-forms-builder')); ?>">Buat formulir pertama Anda sekarang!</a></td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>

            <?php self::render_promo_banner(false); ?>
        </div>
        <?php
    }

    /**
     * Banner Promosi Jasa Digital Crediblemark.com
     */
    public static function render_promo_banner($compact = false) {
        if ($compact) {
            ?>
            <div class="card sf-promo-card-compact" style="background: #0a0a0a; border-radius: 12px; padding: 16px; color: #ffffff; margin-top: 15px; border: 1px solid rgba(254,215,0,0.2); box-shadow: 0 4px 20px rgba(254,215,0,0.08);">
                <div style="display:flex; align-items:center; gap:6px; margin-bottom:10px;">
                    <span style="width:6px; height:6px; background:#FFB800; border-radius:50%; display:inline-block; box-shadow:0 0 6px #FFB800; animation:ping 1.5s infinite;"></span>
                    <span style="font-size:9px; font-weight:900; letter-spacing:0.12em; text-transform:uppercase; color:#FFB800;">INDEPENDENT DIGITAL CONSULTANT</span>
                </div>
                <h4 style="margin:0 0 6px 0; color:#ffffff; font-size:13px; font-weight:800; line-height:1.3; letter-spacing:-0.02em;">Need a Custom Web & App System?</h4>
                <p style="margin:0 0 6px 0; font-size:11px; color:#71717a; line-height:1.5;">Crediblemark builds digital systems that are relevant, efficient & scalable — from Landing Pages to SaaS.</p>
                <div style="display:flex; flex-direction:column; gap:4px; margin-bottom:12px;">
                    <div style="font-size:10px; color:#a1a1aa; display:flex; align-items:center; gap:6px;">
                        <span style="color:#FFB800;">✓</span> Analysis Before Development
                    </div>
                    <div style="font-size:10px; color:#a1a1aa; display:flex; align-items:center; gap:6px;">
                        <span style="color:#FFB800;">✓</span> 100% Code Ownership — Zero Monthly Fees
                    </div>
                    <div style="font-size:10px; color:#a1a1aa; display:flex; align-items:center; gap:6px;">
                        <span style="color:#FFB800;">✓</span> 90-Day Bug Warranty
                    </div>
                </div>
                <a href="https://crediblemark.com" target="_blank" style="display:block; background:#FFB800; color:#000000; text-align:center; font-weight:900; font-size:11px; border-radius:8px; padding:9px 12px; text-decoration:none; letter-spacing:0.02em; transition:opacity 0.2s;">
                    🚀 Free Consultation at Crediblemark.com
                </a>
                <p style="margin:6px 0 0 0; font-size:10px; color:#52525b; text-align:center; font-style:italic;">Get recommendations, cost estimates & timeline.</p>
            </div>
            <?php
        } else {
            ?>
            <div id="sf-promo-banner-full" style="background:#0a0a0a; border:1px solid rgba(254,215,0,0.15); border-radius:14px; padding:18px 24px; margin-top:24px; box-shadow:0 0 32px rgba(254,215,0,0.05); position:relative; overflow:hidden; transition:opacity 0.3s, max-height 0.4s;">
                <!-- Glow -->
                <div style="position:absolute; top:-40px; right:-40px; width:180px; height:180px; background:rgba(254,215,0,0.04); border-radius:50%; filter:blur(50px); pointer-events:none;"></div>

                <!-- Close button -->
                <button onclick="sfDismissPromoBanner()" title="Tutup" style="position:absolute; top:10px; right:12px; background:transparent; border:none; cursor:pointer; color:#52525b; font-size:16px; line-height:1; padding:4px 6px; border-radius:6px; z-index:10; transition:color 0.2s;" onmouseover="this.style.color='#a1a1aa'" onmouseout="this.style.color='#52525b'">✕</button>

                <div style="display:flex; align-items:center; gap:0; position:relative; z-index:1;">

                    <!-- Left: Branding + Body -->
                    <div style="flex:1; padding-right:24px; border-right:1px solid rgba(255,255,255,0.06);">
                        <div style="display:flex; align-items:center; gap:6px; margin-bottom:8px;">
                            <span style="display:inline-block; width:6px; height:6px; background:#FFB800; border-radius:50%; box-shadow:0 0 6px #FFB800; flex-shrink:0;"></span>
                            <span style="font-size:9px; font-weight:900; letter-spacing:0.12em; text-transform:uppercase; color:#FFB800;">Crediblemark &middot; Independent Digital Consultant</span>
                        </div>
                        <h3 style="margin:0 0 6px 0; color:#ffffff; font-size:15px; font-weight:900; line-height:1.2; letter-spacing:-0.02em;">
                            Designer of Your&nbsp;<span style="background:linear-gradient(90deg,#FFB800,#f59e0b); -webkit-background-clip:text; -webkit-text-fill-color:transparent; background-clip:text;">Business Digital System</span>
                        </h3>
                        <p style="margin:0 0 10px 0; font-size:11.5px; color:#71717a; line-height:1.55;">From process analysis to a ready-to-use system — Custom Web, WordPress, SaaS, CRM &amp; API Integration.</p>
                        <div style="display:flex; flex-wrap:wrap; gap:6px 20px;">
                            <span style="font-size:10.5px; color:#a1a1aa; white-space:nowrap;"><span style="color:#FFB800; font-weight:900;">✓</span> Analysis Before Development</span>
                            <span style="font-size:10.5px; color:#a1a1aa; white-space:nowrap;"><span style="color:#FFB800; font-weight:900;">✓</span> Transparent Scope</span>
                            <span style="font-size:10.5px; color:#a1a1aa; white-space:nowrap;"><span style="color:#FFB800; font-weight:900;">✓</span> 100% Code Ownership</span>
                            <span style="font-size:10.5px; color:#a1a1aa; white-space:nowrap;"><span style="color:#FFB800; font-weight:900;">✓</span> 90-Day Bug Warranty</span>
                        </div>
                    </div>

                    <!-- Right: CTA -->
                    <div style="flex-shrink:0; display:flex; flex-direction:column; align-items:center; justify-content:center; gap:8px; padding-left:24px; min-width:170px;">
                        <a href="https://crediblemark.com" target="_blank" style="display:block; background:#FFB800; color:#000000; font-weight:900; font-size:12px; padding:10px 20px; border-radius:50px; text-decoration:none; text-align:center; white-space:nowrap; box-shadow:0 0 20px rgba(254,215,0,0.3); width:100%; box-sizing:border-box;">
                            🚀 Free Consultation
                        </a>
                        <a href="https://crediblemark.com/en/portfolio" target="_blank" style="display:block; border:1px solid rgba(254,215,0,0.2); color:#a1a1aa; font-weight:700; font-size:11px; padding:7px 14px; border-radius:50px; text-decoration:none; text-align:center; white-space:nowrap; width:100%; box-sizing:border-box;">
                            ⚡ View Portfolio
                        </a>
                        <p style="margin:0; font-size:9.5px; color:#52525b; text-align:center; font-style:italic; line-height:1.4;">Get cost estimate &amp; timeline<br>in a 30-min session.</p>
                    </div>
                </div>
            </div>
            <script>
            (function() {
                var STORAGE_KEY = 'sf_promo_banner_dismissed';
                var banner = document.getElementById('sf-promo-banner-full');
                if (!banner) return;

                // Hide immediately if already dismissed
                if (localStorage.getItem(STORAGE_KEY) === '1') {
                    banner.style.display = 'none';
                    return;
                }

                // Expose dismiss function globally for the onclick handler
                window.sfDismissPromoBanner = function() {
                    banner.style.opacity = '0';
                    banner.style.maxHeight = '0';
                    banner.style.padding = '0';
                    banner.style.marginTop = '0';
                    banner.style.overflow = 'hidden';
                    setTimeout(function() { banner.style.display = 'none'; }, 400);
                    localStorage.setItem(STORAGE_KEY, '1');
                };
            })();
            </script>
            <?php
        }
    }
}
