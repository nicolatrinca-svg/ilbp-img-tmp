<?php
global $wpdb; $o=[]; $ids=json_decode(file_get_contents(__DIR__.'/zhids.json'),true);
foreach($ids as $k=>$i) $o[]=[(int)$k,(int)$i,$wpdb->get_var("SELECT post_content FROM $wpdb->posts WHERE ID=".(int)$i)];
$f=wp_upload_dir()['basedir'].'/'.$args[0]; file_put_contents($f,gzencode(wp_json_encode($o),9)); copy($f,__DIR__.'/bodies-zh-cn-reviewed.json.gz'); echo count($o).' '.filesize($f)."\n";
