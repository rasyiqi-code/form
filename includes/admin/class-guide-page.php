<?php
/**
 * Halaman Panduan Integrasi Google Sheets (Google Apps Script Webhook)
 */

if (!defined('ABSPATH')) {
    exit;
}

class Smart_Forms_Guide_Page {

    public function __construct() {
        // Constructor if needed
    }

    /**
     * Render Halaman Panduan Google Sheets
     */
    public static function render_page() {
        ?>
        <div class="wrap smart-forms-admin-wrap">
            <h1>📖 Panduan Integrasi Google Sheets Sync</h1>
            <p class="description">Ikuti langkah mudah di bawah ini untuk menghubungkan formulir WordPress Anda secara otomatis ke Google Spreadsheet.</p>

            <div class="card" style="max-width: 900px; margin-top: 20px; padding: 24px;">
                <h2>Langkah 1: Buka Google Sheets & Apps Script</h2>
                <ol>
                    <li>Buat Spreadsheet baru di <a href="https://sheets.google.com" target="_blank">Google Sheets</a>.</li>
                    <li>Buka menu <strong>Ekstensi (Extensions)</strong> &gt; <strong>Apps Script</strong>.</li>
                </ol>

                <h2 style="margin-top: 24px;">Langkah 2: Tempel Kode Apps Script</h2>
                <p>Hapus semua kode bawaan di editor Apps Script, lalu salin dan tempelkan kode JavaScript di bawah ini:</p>

                <div style="position: relative;">
                    <textarea readonly id="apps-script-code" class="widefat" rows="18" style="font-family: monospace; font-size: 13px; background: #0f172a; color: #38bdf8; padding: 16px; border-radius: 8px;">
function doPost(e) {
  try {
    var sheet = SpreadsheetApp.getActiveSpreadsheet().getActiveSheet();
    var contents = JSON.parse(e.postData.contents);
    
    var data = contents.data;
    var submittedAt = contents.submitted_at;
    var submissionId = contents.submission_id;
    
    // 1. Buat Header Otomatis jika sheet masih kosong
    if (sheet.getLastRow() === 0) {
      var headers = ['ID Submission', 'Waktu Submit'];
      for (var key in data) {
        headers.push(key);
      }
      sheet.appendRow(headers);
      sheet.getRange(1, 1, 1, headers.length).setFontWeight("bold").setBackground("#e2e8f0");
    }
    
    // 2. Susun Baris Data Baru
    var firstRowHeaders = sheet.getRange(1, 1, 1, sheet.getLastColumn()).getValues()[0];
    var rowData = [];
    
    for (var i = 0; i < firstRowHeaders.length; i++) {
      var header = firstRowHeaders[i];
      if (header === 'ID Submission') {
        rowData.push(submissionId);
      } else if (header === 'Waktu Submit') {
        rowData.push(submittedAt);
      } else {
        var val = data[header] !== undefined ? data[header] : '';
        if (Array.isArray(val)) {
          val = val.join(', ');
        }
        rowData.push(val);
      }
    }
    
    sheet.appendRow(rowData);
    
    return ContentService.createTextOutput(JSON.stringify({result: "success"}))
      .setMimeType(ContentService.MimeType.JSON);
      
  } catch (error) {
    return ContentService.createTextOutput(JSON.stringify({result: "error", error: error.message}))
      .setMimeType(ContentService.MimeType.JSON);
  }
}
                    </textarea>
                    <button type="button" class="button button-secondary" onclick="var copyText = document.getElementById('apps-script-code'); copyText.select(); navigator.clipboard.writeText(copyText.value); alert('Kode Google Apps Script telah disalin!');" style="margin-top: 10px;">📋 Salin Kode Apps Script</button>
                </div>

                <h2 style="margin-top: 24px;">Langkah 3: Deploy sebagai Web App</h2>
                <ol>
                    <li>Klik tombol <strong>Deploy (Terapkan)</strong> di sudut kanan atas editor Apps Script &gt; pilih <strong>New deployment (Penerapan baru)</strong>.</li>
                    <li>Pilih jenis penerapan: <strong>Web app (Aplikasi Web)</strong>.</li>
                    <li>Atur <strong>Execute as (Jalankan sebagai)</strong>: <code>Me (Saya)</code>.</li>
                    <li>Atur <strong>Who has access (Siapa yang memiliki akses)</strong>: <code>Anyone (Siapa saja)</code>. <strong style="color: #d63638;">(PENTING!)</strong></li>
                    <li>Klik <strong>Deploy</strong> dan berikan izin akses Google (Authorize Access).</li>
                    <li>Salin <strong>Web App URL</strong> yang dihasilkan (berakhiran <code>/exec</code>).</li>
                </ol>

                <h2 style="margin-top: 24px;">Langkah 4: Tempelkan Webhook URL di WP Admin</h2>
                <p>Buka <a href="<?php echo esc_url(admin_url('admin.php?page=smart-forms-builder')); ?>">Form Builder</a> pada formulir Anda, tempelkan Web App URL tersebut pada bidang <strong>Google Apps Script Webhook URL</strong> di sidebar kanan, klik <strong>🧪 Uji Koneksi Webhook</strong>, lalu simpan formulir Anda!</p>
            </div>
        </div>
        <?php
    }
}
