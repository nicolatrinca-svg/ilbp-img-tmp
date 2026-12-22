<?php
global $wpdb; $t=$wpdb->prefix.'icl_translations'; $o=[];
foreach([5120,2299,9528,1529,1500,1582,1173,2012,2795,2162,3150,2103,3825,8813,1004,1336,1902,3085,4864,911] as $i)
 foreach($wpdb->get_results($wpdb->prepare("SELECT z.language_code l,p.ID,p.post_status s,p.post_content c FROM $t z JOIN $t i ON i.trid=z.trid AND i.element_type=z.element_type JOIN $wpdb->posts p ON p.ID=z.element_id WHERE i.element_id=%d AND i.element_type='post_post' AND p.post_status='publish'",$i)) as $r) $o[]=[$i,$r->l,(int)$r->ID,$r->c];
$f=wp_upload_dir()['basedir'].'/'.$args[0]; file_put_contents($f,gzencode(wp_json_encode($o),9)); file_put_contents(__DIR__.'/bodies-original.json.gz',file_get_contents($f)); echo count($o).' '.filesize($f)."\n";
