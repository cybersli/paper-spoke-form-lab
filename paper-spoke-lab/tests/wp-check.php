<?php
function psl_run_fixture_checks() {
    global $wpdb;
    $table=psl_table(); $id1=wp_generate_uuid4(); $id2=wp_generate_uuid4(); $oldpost=$_POST; $method=$_SERVER['REQUEST_METHOD'] ?? null; $user=get_current_user_id();
    $reports=[]; $mail=0;
    $guard=function($unused) use (&$mail) { ++$mail; return false; }; add_filter('pre_wp_mail',$guard);
    $read=function() use ($wpdb,$table) { return (int)$wpdb->get_var("SELECT COUNT(*) FROM {$table}"); };
    $check=function($ok,$name) use (&$reports) { if (!$ok) throw new RuntimeException('Failed: '.$name); $reports[]='PASS '.$name; };
    $visit=function($m,$fields) { $_SERVER['REQUEST_METHOD']=$m; $_POST=$fields; return do_shortcode('[paper_spoke_lab]'); };
    $has=function($html,$s) { return strpos($html,'data-status="'.$s.'"')!==false; };
    try {
        $admin=get_users(['role'=>'administrator','number'=>1,'fields'=>'ID']); if (!$admin) throw new RuntimeException('Missing disposable administrator');
        wp_set_current_user((int)$admin[0]); $base=$read(); $form=$visit('GET',[]);
        $check($has($form,'ready') && preg_match('/name="psl_nonce"[^>]+value="([^"]+)"/',$form,$m)===1,'actual form renders a WordPress nonce');
        $check(preg_match('/name="psl_id" value="([^"]+)"/',$form,$ids)===1,'actual form renders a request ID');
        $id1=$ids[1]; $post=['psl_action'=>'send','psl_nonce'=>$m[1],'psl_id'=>$id1,'psl_service'=>'wheel'];
        $check(wp_is_uuid($id1,4) && $id1!==$m[1],'nonce and idempotency key are distinct');
        $check($has($visit('GET',$post),'ready') && $read()===$base,'GET never writes');
        $bad=$post; unset($bad['psl_nonce']); $check($has($visit('POST',$bad),'token') && $read()===$base,'missing nonce rejected');
        $bad=$post; $bad['psl_nonce']='invalid'; $check($has($visit('POST',$bad),'token') && $read()===$base,'invalid nonce rejected');
        foreach (['psl_service'=>'unsupported','psl_id'=>'bad-id','psl_service_array'=>['brakes']] as $k=>$v) { $bad=$post; $bad[$k==='psl_service_array'?'psl_service':$k]=$v; $check($has($visit('POST',$bad),'invalid') && $read()===$base,'invalid input rejected: '.$k); }
        $first=$visit('POST',$post); $check($has($first,'stored') && $read()===$base+1,'first POST writes one receipt');
        $check(strpos($first,'data-form="retry"')!==false,'retry control shown');
        $check(strpos($first,esc_html("Wheel truing · Rider's Élan"))!==false && strpos($first,'&lt;Bench 3&gt;')!==false && strpos($first,'A &amp; B')!==false,'apostrophe, Unicode, and markup escaped');
        $check($has($visit('POST',$post),'repeat') && $read()===$base+1,'same-ID replay does not add a receipt');
        $bad=$post; $bad['psl_service']='brakes'; $check($has($visit('POST',$bad),'conflict') && $read()===$base+1 && $wpdb->get_var($wpdb->prepare("SELECT service FROM {$table} WHERE submission_id = %s",$id1))==='wheel','same ID with changed service does not overwrite');
        $new=$post; $new['psl_id']=$id2; $check($has($visit('POST',$new),'stored') && $read()===$base+2,'new ID with same contents creates another receipt');
        $check($has($visit('GET',[]),'ready') && $read()===$base+2,'status refresh leaves count unchanged');
        wp_set_current_user(0); $check(strpos($visit('POST',$post),'Private demo')!==false && $read()===$base+2,'unauthenticated access does not write');
        $check($mail===0,'no WordPress mail attempts'); return implode("\n",$reports);
    } finally {
        $wpdb->query($wpdb->prepare("DELETE FROM {$table} WHERE submission_id IN (%s,%s)",$id1,$id2));
        remove_filter('pre_wp_mail',$guard); wp_set_current_user($user); $_POST=$oldpost; if ($method===null) unset($_SERVER['REQUEST_METHOD']); else $_SERVER['REQUEST_METHOD']=$method;
    }
}
