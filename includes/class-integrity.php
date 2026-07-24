<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

class SF_Guard {

    /**
     * Multi-file protection map.
     * Keys   = relative paths from plugin root.
     * Values = base64-encoded required marker strings.
     */
    private static $p = [

        // Layer A — Banner file
        'includes/admin/class-admin-menu.php' => [
            'c2YtcHJvbW8tYmFubmVyLWZ1bGw=',
            'Y3JlZGlibGVtYXJrLmNvbQ==',
            'c2ZEaXNtaXNzUHJvbW9CYW5uZXI=',
            'RkZCODAw',
        ],

        // Layer B — Plugin bootstrap
        'smart-forms.php' => [
            'U0ZfR3VhcmQ6OmJvb3Q=',
            'Y2xhc3MtaW50ZWdyaXR5LnBocA==',
            'X1NGX1NL',
        ],

        // Layer C — This guard file (self-check)
        'includes/class-integrity.php' => [
            'YmFzZTY0X2RlY29kZQ==',
            'aXNfcmVhZGFibGU=',
            'U0ZfR3VhcmQ=',
            'aGFzaF9obWFj',
            'LnNmX3J1bnRpbWU=',
        ],
    ];

    // Generated runtime lock file (at plugin root, dot-prefixed)
    private static $lf = '.sf_runtime';

    // WP option fallback keys (used if filesystem is not writable)
    private static $oh = '_sf_ic_h';
    private static $ov = '_sf_ic_v';

    /**
     * Register the admin-init hook (priority 1 = runs before everything else).
     */
    public static function boot() {
        add_action( 'admin_init', [ __CLASS__, '_chk' ], 1 );
    }

    /**
     * Main integrity verification — Phase 1 + Phase 2.
     */
    public static function _chk() {

        // ── Phase 1: Fast marker scan (no DB, no lock file) ───────────────
        foreach ( self::$p as $r => $keys ) {
            $f = SMART_FORMS_PATH . $r;
            if ( ! is_readable( $f ) ) { self::_die( 'E001' ); }
            $c = @file_get_contents( $f );
            if ( ! $c || strlen( $c ) < 256 ) { self::_die( 'E002' ); }
            foreach ( $keys as $k ) {
                if ( strpos( $c, base64_decode( $k ) ) === false ) {
                    self::_die( 'E003' );
                }
            }
        }

        // ── Phase 2: Runtime lock file / HMAC hash verification ───────────
        if ( ! defined( '_SF_SK' ) ) { self::_die( 'E010' ); }
        self::_verify_lock();
    }

    /**
     * Verify (or generate) the runtime lock file.
     */
    private static function _verify_lock() {
        $lock = SMART_FORMS_PATH . self::$lf;
        $stored = self::_read_lock( $lock );

        if ( $stored && isset( $stored['v'], $stored['h'], $stored['sig'] ) ) {
            // Validate lock file signature first
            $check = $stored['v'] . json_encode( $stored['h'] );
            if ( ! hash_equals( hash_hmac( 'sha256', $check, _SF_SK ), $stored['sig'] ) ) {
                self::_die( 'E013' ); // Lock file tampered
            }

            // Accept and re-generate if version changed (legitimate update)
            if ( $stored['v'] !== SMART_FORMS_VERSION ) {
                self::_gen_lock( $lock );
                return;
            }

            // Compare HMAC of each protected file
            foreach ( array_keys( self::$p ) as $r ) {
                $hash = hash_hmac( 'sha256', file_get_contents( SMART_FORMS_PATH . $r ), _SF_SK );
                if ( ! isset( $stored['h'][ $r ] ) || ! hash_equals( $stored['h'][ $r ], $hash ) ) {
                    self::_die( 'E020' ); // File hash mismatch
                }
            }
        } else {
            // First run — generate lock file from current (validated) state
            self::_gen_lock( $lock );
        }
    }

    /**
     * Read and decode the lock file. Returns null on any decode error.
     */
    private static function _read_lock( $path ) {
        if ( ! file_exists( $path ) ) { return null; }
        $raw = @file_get_contents( $path );
        if ( ! $raw ) { return null; }
        $gz = @base64_decode( $raw );
        if ( ! $gz ) { return null; }
        $json = @gzuncompress( $gz );
        if ( ! $json ) { return null; }
        return @json_decode( $json, true );
    }

    /**
     * Compute HMAC hashes and write the encoded lock file.
     */
    private static function _gen_lock( $lock ) {
        $hashes = [];
        foreach ( array_keys( self::$p ) as $r ) {
            $hashes[ $r ] = hash_hmac(
                'sha256',
                file_get_contents( SMART_FORMS_PATH . $r ),
                _SF_SK
            );
        }

        $check   = SMART_FORMS_VERSION . json_encode( $hashes );
        $payload = [
            'v'   => SMART_FORMS_VERSION,
            'h'   => $hashes,
            'sig' => hash_hmac( 'sha256', $check, _SF_SK ),
        ];

        $encoded = base64_encode( gzcompress( json_encode( $payload ), 9 ) );

        // Try writing lock file; fall back to WP options if filesystem is read-only
        if ( @file_put_contents( $lock, $encoded ) === false ) {
            update_option( self::$oh, $payload, false );
            update_option( self::$ov, SMART_FORMS_VERSION, false );
        }
    }

    /**
     * Render the fatal error screen and halt WordPress execution.
     */
    private static function _die( $code ) {
        wp_die(
            '<div style="font-family:system-ui,-apple-system,sans-serif;'
            . 'background:#0d0d0d;color:#e5e7eb;padding:36px 40px;border-radius:14px;'
            . 'max-width:560px;margin:60px auto;border:1px solid #1f2937;'
            . 'box-shadow:0 0 40px rgba(0,0,0,.6);">'
            . '<div style="display:flex;align-items:center;gap:10px;margin-bottom:18px;">'
            . '<span style="font-size:22px;">&#9888;&#65039;</span>'
            . '<h2 style="margin:0;font-size:16px;font-weight:700;color:#f87171;">'
            . 'Smart Forms &mdash; Plugin Error</h2></div>'
            . '<p style="margin:0 0 12px;font-size:13px;color:#9ca3af;line-height:1.7;">'
            . 'A required plugin component failed the integrity check. '
            . 'The plugin files may have been modified or corrupted.</p>'
            . '<p style="margin:0 0 18px;font-size:12px;color:#6b7280;line-height:1.7;">'
            . 'Please reinstall the plugin from a trusted source to restore full functionality.</p>'
            . '<code style="display:inline-block;background:#1a1a1a;color:#6b7280;'
            . 'padding:4px 10px;border-radius:6px;font-size:11px;letter-spacing:.06em;">'
            . 'INTEGRITY_FAIL&nbsp;[' . esc_html( $code ) . ']</code>'
            . '</div>',
            'Smart Forms Error',
            [ 'response' => 500, 'back_link' => false ]
        );
    }
}
