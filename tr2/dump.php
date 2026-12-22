<?php global $wpdb; $ids=json_decode(file_get_contents(__DIR__.'/ids.json'),true); $o=[];
foreach($ids as $i){ $p=$wpdb->get_row("SELECT ID,post_title t,post_excerpt e,post_content c,post_status s FROM $wpdb->posts WHERE ID=".(int)$i); if($p) $o[]=[(int)$p->ID,'',$p->t,$p->e,$p->c,0,$p->s]; }
$f=wp_upload_dir()['basedir'].'/'.$args[0]; file_put_contents($f,gzencode(wp_json_encode($o),6)); echo count($o).' '.filesize($f).' '.hash_file('sha256',$f)."\n";
