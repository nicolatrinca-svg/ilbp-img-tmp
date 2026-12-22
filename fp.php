<?php
global $wpdb; $wpdb->query('SET SESSION group_concat_max_len=10000000'); $q=<<<'Q'
SELECT COUNT(*) n, MD5(GROUP_CONCAT(CONCAT_WS(':',x.ID,x.md5,x.tmd5,x.emd5,x.post_status,x.meta) ORDER BY x.ID SEPARATOR '|')) fp, MAX(x.post_modified) lastmod FROM (SELECT p.ID, MD5(p.post_content) md5, MD5(p.post_title) tmd5, MD5(p.post_excerpt) emd5, p.post_status, p.post_modified, (SELECT MD5(GROUP_CONCAT(CONCAT(m.meta_key,'=',m.meta_value) ORDER BY m.meta_key SEPARATOR '|')) FROM {prefix}postmeta m WHERE m.post_id=p.ID AND (m.meta_key IN ('_thumbnail_id','_wp_page_template') OR m.meta_key LIKE 'slider_home%')) meta FROM {prefix}posts p JOIN {prefix}icl_translations t ON t.element_id=p.ID AND t.element_type IN ('post_post','post_page') WHERE t.language_code='it' AND p.post_status NOT IN ('trash','auto-draft','inherit')) x
Q;
print_r($wpdb->get_results(str_replace('{prefix}',$wpdb->prefix,$q)));
