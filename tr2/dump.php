<?php global $wpdb; $ids=json_decode(file_get_contents(__DIR__.'/ids.json'),true); $n=0; $f=__DIR__.'/'.$args[0]; $z=gzopen($f,'wb6');
foreach($ids as $i){ $p=$wpdb->get_row("SELECT ID,post_title t,post_excerpt e,post_content c,post_status s FROM $wpdb->posts WHERE ID=".(int)$i); if(!$p) continue; gzwrite($z,wp_json_encode([(int)$p->ID,'',$p->t,$p->e,$p->c,0,$p->s])."\n"); $n++; $wpdb->flush(); }
gzclose($z); echo $n.' '.filesize($f).' '.hash_file('sha256',$f)."\n";
