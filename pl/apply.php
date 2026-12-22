<?php
global $wpdb; $in=json_decode(file_get_contents(__DIR__.'/'.$args[0]),true); $go=isset($args[1])&&'go'===$args[1];
if(!is_array($in)) exit("bad json\n"); $w=[]; $n=0; $same=0; $log=fopen(__DIR__.'/log.jsonl','a'); $bk=__DIR__.'/bak-'.$args[0].'l'; $pre=[]; 
foreach($in as $e){ $c=$wpdb->get_var("SELECT post_content FROM $wpdb->posts WHERE ID=".(int)$e['id']); if(null===$c){ $w[]=$e['id'].' missing'; continue; }
 if(md5($c)===$e['n']){ $same++; continue; } $x=$c; $bad=0; foreach($e['r'] as $r){ if(1!==substr_count($x,$r[0])) $bad++; else $x=str_replace($r[0],$r[1],$x); }
 if($bad){ $w[]=$e['l'].' '.$e['g'].' nomatch '.$bad; continue; } if(md5($c)!==$e['m']) $w[]=$e['l'].' '.$e['g'].' body changed since dump, patched'; elseif(md5($x)!==$e['n']) { $w[]=$e['l'].' '.$e['g'].' md5'; continue; }
 $n++; if(!$go) continue; if(!file_put_contents($bk,wp_json_encode([(int)$e['id'],$c])."\n",FILE_APPEND)) exit("no backup\n");
 $wpdb->update($wpdb->posts,['post_content'=>$x],['ID'=>(int)$e['id']]); clean_post_cache((int)$e['id']); do_action('litespeed_purge_post',(int)$e['id']);
 if($wpdb->get_var("SELECT post_content FROM $wpdb->posts WHERE ID=".(int)$e['id'])!==$x) $w[]=$e['id'].' READBACK';
 fwrite($log,json_encode(['t'=>gmdate('c'),'id'=>$e['id'],'l'=>$e['l'],'edits'=>count($e['r'])])."\n"); }
echo ($go?'GO':'DRY').' pages '.count($in).' ok '.$n.' already '.$same.' warn '.count($w)."\n".implode("\n",array_slice($w,0,25))."\n";
