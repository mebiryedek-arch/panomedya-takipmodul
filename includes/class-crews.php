<?php
defined('ABSPATH') || exit;

final class PanoMedya_Crews {
    private static function table(string $name): string { global $wpdb; return $wpdb->prefix . 'pano_' . $name; }
    public static function init(): void { add_action('rest_api_init', [self::class, 'routes']); }
    public static function can_manage(): bool { return current_user_can('pano_manage_jobs') || current_user_can('pano_manage_all'); }

    public static function routes(): void {
        register_rest_route('panomedya/v1', '/crews', [
            ['methods'=>WP_REST_Server::READABLE,'callback'=>[self::class,'list_crews'],'permission_callback'=>[self::class,'can_manage']],
            ['methods'=>WP_REST_Server::CREATABLE,'callback'=>[self::class,'create_crew'],'permission_callback'=>[self::class,'can_manage']],
        ]);
        register_rest_route('panomedya/v1', '/crews/(?P<id>\d+)', [
            ['methods'=>WP_REST_Server::EDITABLE,'callback'=>[self::class,'update_crew'],'permission_callback'=>[self::class,'can_manage']],
            ['methods'=>WP_REST_Server::DELETABLE,'callback'=>[self::class,'archive_crew'],'permission_callback'=>[self::class,'can_manage']],
        ]);
        register_rest_route('panomedya/v1', '/crews/(?P<id>\d+)/members', [
            ['methods'=>WP_REST_Server::READABLE,'callback'=>[self::class,'list_members'],'permission_callback'=>[self::class,'can_manage']],
            ['methods'=>WP_REST_Server::CREATABLE,'callback'=>[self::class,'create_member'],'permission_callback'=>[self::class,'can_manage']],
        ]);
        register_rest_route('panomedya/v1', '/crew-members/(?P<id>\d+)', [
            ['methods'=>WP_REST_Server::EDITABLE,'callback'=>[self::class,'update_member'],'permission_callback'=>[self::class,'can_manage']],
            ['methods'=>WP_REST_Server::DELETABLE,'callback'=>[self::class,'archive_member'],'permission_callback'=>[self::class,'can_manage']],
        ]);
        register_rest_route('panomedya/v1', '/crews/availability', [
            'methods'=>WP_REST_Server::READABLE,
            'callback'=>[self::class,'availability'],
            'permission_callback'=>[self::class,'can_manage'],
            'args'=>['starts_at'=>['required'=>true,'type'=>'string'],'ends_at'=>['required'=>true,'type'=>'string']],
        ]);
    }

    public static function list_crews(): WP_REST_Response {
        global $wpdb;
        $sql="SELECT c.*,(SELECT COUNT(*) FROM ".self::table('crew_members')." m WHERE m.crew_id=c.id AND m.is_active=1) AS member_count FROM ".self::table('crews')." c WHERE c.is_active=1 AND c.archived_at IS NULL ORDER BY c.name";
        return rest_ensure_response($wpdb->get_results($sql,ARRAY_A)?:[]);
    }

    public static function create_crew(WP_REST_Request $request): WP_REST_Response {
        global $wpdb;
        $name=sanitize_text_field($request->get_param('name'));
        if($name==='')return new WP_REST_Response(['message'=>'Ekip adı zorunludur.'],400);
        $ok=$wpdb->insert(self::table('crews'),['name'=>$name,'leader_name'=>sanitize_text_field($request->get_param('leader_name')),'phone'=>sanitize_text_field($request->get_param('phone')),'notes'=>sanitize_textarea_field($request->get_param('notes'))],['%s','%s','%s','%s']);
        return $ok?new WP_REST_Response(['id'=>(int)$wpdb->insert_id],201):new WP_REST_Response(['message'=>'Ekip kaydedilemedi.'],500);
    }

    public static function update_crew(WP_REST_Request $request): WP_REST_Response {
        global $wpdb;
        $id=absint($request['id']);$old=$wpdb->get_row($wpdb->prepare("SELECT * FROM ".self::table('crews')." WHERE id=%d AND archived_at IS NULL",$id),ARRAY_A);
        if(!$old)return new WP_REST_Response(['message'=>'Ekip bulunamadı.'],404);
        $name=sanitize_text_field($request->get_param('name')??$old['name']);if($name==='')return new WP_REST_Response(['message'=>'Ekip adı zorunludur.'],400);
        $ok=$wpdb->update(self::table('crews'),['name'=>$name,'leader_name'=>sanitize_text_field($request->get_param('leader_name')??$old['leader_name']),'phone'=>sanitize_text_field($request->get_param('phone')??$old['phone']),'notes'=>sanitize_textarea_field($request->get_param('notes')??$old['notes'])],['id'=>$id]);
        return $ok===false?new WP_REST_Response(['message'=>'Ekip güncellenemedi.'],500):rest_ensure_response(['id'=>$id]);
    }

    public static function archive_crew(WP_REST_Request $request): WP_REST_Response {
        global $wpdb;$id=absint($request['id']);
        $used=(int)$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM ".self::table('job_crews')." jc INNER JOIN ".self::table('jobs')." j ON j.id=jc.job_id WHERE jc.crew_id=%d AND j.is_archived=0 AND j.status<>'cancelled'",$id));
        if($used)return new WP_REST_Response(['message'=>'Bu ekibe atanmış aktif işler var. Önce ekip atamalarını değiştirin.'],409);
        $ok=$wpdb->update(self::table('crews'),['is_active'=>0,'archived_at'=>current_time('mysql')],['id'=>$id],['%d','%s'],['%d']);
        return !$ok?new WP_REST_Response(['message'=>'Ekip arşivlenemedi.'],500):rest_ensure_response(['id'=>$id,'archived'=>true]);
    }

    public static function list_members(WP_REST_Request $request): WP_REST_Response {
        global $wpdb;$crew_id=absint($request['id']);
        return rest_ensure_response($wpdb->get_results($wpdb->prepare("SELECT id,crew_id,name,role,gender,phone,is_active FROM ".self::table('crew_members')." WHERE crew_id=%d AND is_active=1 ORDER BY name",$crew_id),ARRAY_A)?:[]);
    }

    public static function create_member(WP_REST_Request $request): WP_REST_Response {
        global $wpdb;$crew_id=absint($request['id']);$name=sanitize_text_field($request->get_param('name'));
        $valid=$wpdb->get_var($wpdb->prepare("SELECT id FROM ".self::table('crews')." WHERE id=%d AND is_active=1 AND archived_at IS NULL",$crew_id));
        if(!$valid||$name==='')return new WP_REST_Response(['message'=>'Geçerli ekip ve üye adı zorunludur.'],400);
        $ok=$wpdb->insert(self::table('crew_members'),['crew_id'=>$crew_id,'name'=>$name,'role'=>sanitize_text_field($request->get_param('role')),'gender'=>in_array($request->get_param('gender'),['female','male','unspecified'],true)?$request->get_param('gender'):'unspecified','phone'=>sanitize_text_field($request->get_param('phone'))],['%d','%s','%s','%s']);
        return $ok?new WP_REST_Response(['id'=>(int)$wpdb->insert_id],201):new WP_REST_Response(['message'=>'Ekip üyesi eklenemedi.'],500);
    }

    public static function update_member(WP_REST_Request $request): WP_REST_Response {
        global $wpdb;$id=absint($request['id']);$old=$wpdb->get_row($wpdb->prepare("SELECT * FROM ".self::table('crew_members')." WHERE id=%d",$id),ARRAY_A);
        if(!$old)return new WP_REST_Response(['message'=>'Ekip üyesi bulunamadı.'],404);
        $name=sanitize_text_field($request->get_param('name')??$old['name']);if($name==='')return new WP_REST_Response(['message'=>'Üye adı zorunludur.'],400);
        $ok=$wpdb->update(self::table('crew_members'),['name'=>$name,'role'=>sanitize_text_field($request->get_param('role')??$old['role']),'gender'=>in_array($request->get_param('gender')??$old['gender'],['female','male','unspecified'],true)?($request->get_param('gender')??$old['gender']):'unspecified','phone'=>sanitize_text_field($request->get_param('phone')??$old['phone'])],['id'=>$id]);
        return $ok===false?new WP_REST_Response(['message'=>'Üye güncellenemedi.'],500):rest_ensure_response(['id'=>$id]);
    }

    public static function archive_member(WP_REST_Request $request): WP_REST_Response {
        global $wpdb;$id=absint($request['id']);
        $ok=$wpdb->update(self::table('crew_members'),['is_active'=>0],['id'=>$id],['%d'],['%d']);
        return !$ok?new WP_REST_Response(['message'=>'Üye arşivlenemedi.'],500):rest_ensure_response(['id'=>$id,'archived'=>true]);
    }

    public static function availability(WP_REST_Request $request): WP_REST_Response {
        global $wpdb;$start=sanitize_text_field($request['starts_at']);$end=sanitize_text_field($request['ends_at']);
        $a=DateTime::createFromFormat('Y-m-d H:i:s',$start);$b=DateTime::createFromFormat('Y-m-d H:i:s',$end);
        if(!$a||!$b||$a->format('Y-m-d H:i:s')!==$start||$b->format('Y-m-d H:i:s')!==$end||$a>=$b)return new WP_REST_Response(['message'=>'Geçerli başlangıç ve bitiş saatleri girilmelidir.'],400);
        $sql=$wpdb->prepare("SELECT c.id AS crew_id,c.name AS crew_name,j.id AS job_id,j.job_number,j.title,j.starts_at,j.ends_at FROM ".self::table('job_crews')." jc INNER JOIN ".self::table('crews')." c ON c.id=jc.crew_id INNER JOIN ".self::table('jobs')." j ON j.id=jc.job_id WHERE c.is_active=1 AND j.is_archived=0 AND j.status<>'cancelled' AND j.starts_at < %s AND j.ends_at > %s ORDER BY j.starts_at",$end,$start);
        return rest_ensure_response($wpdb->get_results($sql,ARRAY_A)?:[]);
    }
}
