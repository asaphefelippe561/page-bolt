<?php
/**
 * Generic legal page (Privacy Policy / Terms of Use).
 *
 * Standalone HTML — no wp_head(), same approach as the presell templates.
 * Served by PageBolt_Legal::serve() on template_redirect.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

$page = get_query_var( 'pagebolt_legal' );
$data = PageBolt_Legal::content( $page );
$lang = $data['lang'];
$dir  = in_array( $lang, array( 'ar', 'he' ), true ) ? 'rtl' : 'ltr';

// ?ref= carries the presell URL so the visitor can go back to the product.
$ref = isset( $_GET['ref'] ) ? esc_url_raw( wp_unslash( $_GET['ref'] ) ) : '';
if ( '' !== $ref && 0 !== strpos( $ref, home_url() ) ) {
    $ref = ''; // only accept same-site refs
}
// Propagate ref to cross-links (privacy ↔ terms).
if ( '' !== $ref ) {
    $data['other_url'] = add_query_arg( 'ref', rawurlencode( $ref ), $data['other_url'] );
}
$back_url   = '' !== $ref ? $ref : home_url( '/' );
$back_label = 'pt' === $lang ? '← Voltar' : '← Back';
?>
<!DOCTYPE html>
<html lang="<?php echo esc_attr( $lang ); ?>" dir="<?php echo esc_attr( $dir ); ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?php echo esc_html( $data['title'] ); ?></title>
<meta name="robots" content="noindex, nofollow">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Quicksand:wght@400;600;700&display=swap" rel="stylesheet">
<style>
*{margin:0;padding:0;box-sizing:border-box}
body{font-family:'Quicksand',sans-serif;font-size:16px;line-height:1.75;color:#333;background:#fafafa}
main{max-width:720px;margin:0 auto;padding:48px 20px 64px}
h1{font-size:28px;font-weight:700;color:#222;margin-bottom:4px}
.updated{font-size:13px;color:#999;margin-bottom:32px}
h2{font-size:19px;font-weight:700;color:#222;margin:28px 0 8px}
p,ul{margin:0 0 14px}
ul{padding-left:24px}
li{margin-bottom:2px}
a{color:#2563eb;text-decoration:none}
a:hover{text-decoration:underline}
.contact{margin-top:28px;padding-top:20px;border-top:1px solid #e5e5e5;font-size:14px;color:#666}
.nav{display:flex;gap:16px;margin-top:32px;padding-top:20px;border-top:1px solid #e5e5e5;font-size:14px}
.nav a{color:#888}
.nav a:hover{color:#333}
@media(max-width:480px){main{padding:32px 16px 48px}h1{font-size:24px}h2{font-size:17px}}
</style>
</head>
<body>
<main>
    <h1><?php echo esc_html( $data['title'] ); ?></h1>
    <p class="updated"><?php echo esc_html( 'pt' === $lang ? 'Atualizado em ' . gmdate( 'Y' ) : 'Updated ' . gmdate( 'Y' ) ); ?></p>
    <?php
    // Body is built from static strings with esc_html'd placeholders — safe.
    echo $data['body']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
    ?>
    <div class="nav">
        <a href="<?php echo esc_url( $back_url ); ?>"><?php echo esc_html( $back_label ); ?></a>
        <a href="<?php echo esc_url( $data['other_url'] ); ?>"><?php echo esc_html( $data['other_label'] ); ?></a>
    </div>
</main>
</body>
</html>
