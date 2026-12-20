<?php
/**
 * Real WordPress verification for P06-MESSAGE-CODE-009 (CB_Template_Engine).
 */

declare(strict_types=1);
define( 'WP_USE_THEMES', false );
require_once '/var/www/html/wp-load.php';

$passed = 0;
$failed = 0;
function assert_msg_009( bool $cond, string $label ): void {
    global $passed, $failed;
    if ( $cond ) {
        $passed++;
        fwrite( STDOUT, "  [PASS] {$label}\n" );
    } else {
        $failed++;
        fwrite( STDERR, "  [FAIL] {$label}\n" );
    }
}

$src = (string) file_get_contents( '/var/www/html/wp-content/plugins/carmilla-bridge/includes/class-cb-template-engine.php' );
assert_msg_009(
    ! preg_match( '/\b(eval|include|include_once|require|require_once|create_function)\s*\(/i', $src ),
    'Zero eval/PHP template include calls in CB_Template_Engine'
);

// 1. Plain text SMS with allowlist
$sms = CB_Template_Engine::render(
    'سلام {{name}}، کد: {{code}}، راز: {{secret}}',
    [ 'name' => 'سارا', 'code' => '4821', 'secret' => 'TOP_SECRET', 'nested' => [ 'bad' ] ],
    [ 'name', 'code' ],
    false
);
assert_msg_009(
    'سلام سارا، کد: 4821، راز: {{secret}}' === $sms
    && false === strpos( $sms, 'TOP_SECRET' )
    && false === strpos( $sms, 'dir="rtl"' ),
    'Plain text mode enforces allowlist and omits HTML RTL wrapper'
);

// 2. HTML preview escapes context XSS, strips script/onclick, wraps in RTL div
$html = CB_Template_Engine::render(
    '<p onclick="evil()">سلام {{name}}</p><script>alert(1)</script><?php echo "pwn"; ?>',
    [ 'name' => '<b>ali</b><script>xss()</script>', 'secret' => 'NO_LEAK' ],
    [ 'name' ],
    true
);
assert_msg_009(
    0 === strpos( $html, '<div dir="rtl"' )
    && false === strpos( $html, '<script>' )
    && false === strpos( $html, 'onclick=' )
    && false === strpos( $html, 'NO_LEAK' )
    && false === strpos( $html, 'pwn' )
    && false !== strpos( $html, '&lt;b&gt;ali&lt;/b&gt;' ),
    'HTML mode sanitizes tags, escapes XSS in variables, blocks PHP tags, and wraps in RTL'
);

// 3. Non-scalar value handled safely
$safe = CB_Template_Engine::render( 'val={{arr}}', [ 'arr' => [ 'a' => 'b' ] ], [ 'arr' ], false );
assert_msg_009( 'val=' === $safe, 'Non-scalar context value handled safely without warning' );

// 4. Empty template returns empty string
assert_msg_009( '' === CB_Template_Engine::render( '', [ 'name' => 'x' ], [ 'name' ], true ), 'Empty template returns empty string' );

echo "\nSummary: {$passed} passed, {$failed} failed.\n";
exit( $failed > 0 ? 1 : 0 );
