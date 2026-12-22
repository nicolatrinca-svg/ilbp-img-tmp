<?php global $wpdb; $in=json_decode(file_get_contents(__DIR__.'/'.$args[0]),true); $go=isset($args[1])&&'go'===$args[1];
if(!is_array($in)) exit("bad json\n"); $w=[]; $n=0; $same=0; $k=0; $bk=__DIR__.'/bak-'.$args[0].'l';
foreach($in as $e){ $id=(int)$e['id']; $p=$wpdb->get_row("SELECT post_title t,post_excerpt e,post_content c FROM $wpdb->posts WHERE ID=$id"); if(!$p){ $w[]="$id missing"; continue; }
 if(md5($p->c)===$e['n'] && (null===$e['t']||$p->t===$e['t']) && (null===$e['e']||$p->e===$e['e'])){ $same++; continue; }
 if(md5($p->c)!==$e['m']){ $w[]="$id {$e['l']} changed since dump, skipped"; continue; }
 if((null!==$e['t']&&$p->t!==$e['t0'])||(null!==$e['e']&&$p->e!==$e['e0'])){ $w[]="$id title/excerpt differs, skipped"; continue; }
 $x=$p->c; $bad=0; foreach($e['r'] as $r){ if(1!==substr_count($x,$r[0])) $bad++; else $x=str_replace($r[0],$r[1],$x); }
 if($bad||md5($x)!==$e['n']){ $w[]="$id nomatch $bad"; continue; }
 $n++; $k+=count($e['r']); if(!$go) continue;
 if(!file_put_contents($bk,wp_json_encode([$id,$p->t,$p->e,$p->c])."\n",FILE_APPEND)) exit("no backup\n");
 $d=['post_content'=>$x]; if(null!==$e['t']) $d['post_title']=$e['t']; if(null!==$e['e']) $d['post_excerpt']=$e['e'];
 $wpdb->update($wpdb->posts,$d,['ID'=>$id]); clean_post_cache($id);
 if(md5($wpdb->get_var("SELECT post_content FROM $wpdb->posts WHERE ID=$id"))!==$e['n']) $w[]="$id READBACK"; }
echo ($go?'GO':'DRY').' pages '.count($in)." ok $n edits $k already $same warn ".count($w)."\n".implode("\n",array_slice($w,0,20))."\n";
