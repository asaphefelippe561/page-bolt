<?php
define('ABSPATH','/'); function add_action(){} function register_post_type(){}
$d = dirname( __DIR__, 2 ) . '/includes/';
require $d.'pagebolt-i18n.php'; require $d.'class-pagebolt-cpt.php';
$out=array();
foreach (array('simple','robust','cookie','age','review') as $t) $out[$t]=PageBolt_CPT::get_template_defaults($t);
echo json_encode($out, JSON_UNESCAPED_UNICODE);
