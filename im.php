<?php
// w im.php <commit> : images from the public repo branch into the media library (re-runnable)
require_once ABSPATH.'wp-admin/includes/image.php'; require_once ABSPATH.'wp-admin/includes/file.php'; require_once ABSPATH.'wp-admin/includes/media.php';
global $wpdb; do_action('wpml_switch_language','fa'); $u='https://raw.githubusercontent.com/nicolatrinca-svg/ilbp-img-tmp/'.$args[0].'/fa/';
$n=$s=0; $bad=[]; foreach(json_decode(wp_remote_retrieve_body(wp_remote_get($u.'_index.json')),true) as $f){
 if($wpdb->get_var($wpdb->prepare("SELECT post_id FROM $wpdb->postmeta WHERE meta_key='_wp_attached_file' AND meta_value LIKE %s",'%/'.$wpdb->esc_like($f)))){ $s++; continue; }
 $t=download_url($u.rawurlencode($f)); if(is_wp_error($t)){ $bad[]=$f; continue; }
 $id=media_handle_sideload(['name'=>$f,'tmp_name'=>$t],0,null,['post_author'=>2]); if(is_wp_error($id)||substr(get_attached_file($id),-strlen('2026/12/'.$f))!=='2026/12/'.$f) $bad[]=$f; else $n++;
 if(!is_wp_error($id)) do_action('wpml_set_element_language_details',['element_id'=>$id,'element_type'=>'post_attachment','trid'=>false,'language_code'=>'fa','source_language_code'=>null]);
 if($n%20===0) echo "$n "; }
echo "\nnew $n skipped $s bad ".json_encode($bad)."\n";
