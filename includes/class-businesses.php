<?php
defined('ABSPATH') || exit;

final class PanoMedya_Businesses {
    public static function init(): void {
        add_action('rest_api_init', [self::class, 'routes']);
    }

    private static function table(string $name): string {
        global $wpdb;
        return $wpdb->prefix . 'pano_' . $name;
    }

    private static function can_manage(): bool {
        return current_user_can('pano_manage_jobs') || current_user_can('pano_manage_all');
    }

    public static function routes(): void {
        register_rest_route('panomedya/v1', '/businesses', [
            ['methods' => WP_REST_Server::READABLE, 'callback' => [self::class, 'list_businesses'], 'permission_callback' => [self::class, 'can_manage']],
            ['methods' => WP_REST_Server::CREATABLE, 'callback' => [self::class, 'create_business'], 'permission_callback' => [self::class, 'can_manage']],
        ]);
        register_rest_route('panomedya/v1', '/businesses/(?P<id>\d+)', [
            ['methods' => WP_REST_Server::EDITABLE, 'callback' => [self::class, 'update_business'], 'permission_callback' => [self::class, 'can_manage']],
            ['methods' => WP_REST_Server::DELETABLE, 'callback' => [self::class, 'archive_business'], 'permission_callback' => [self::class, 'can_manage']],
        ]);
        register_rest_route('panomedya/v1', '/venues', [
            ['methods' => WP_REST_Server::READABLE, 'callback' => [self::class, 'list_venues'], 'permission_callback' => [self::class, 'can_manage']],
            ['methods' => WP_REST_Server::CREATABLE, 'callback' => [self::class, 'create_venue'], 'permission_callback' => [self::class, 'can_manage']],
        ]);
        register_rest_route('panomedya/v1', '/venues/(?P<id>\d+)', [
            ['methods' => WP_REST_Server::EDITABLE, 'callback' => [self::class, 'update_venue'], 'permission_callback' => [self::class, 'can_manage']],
            ['methods' => WP_REST_Server::DELETABLE, 'callback' => [self::class, 'archive_venue'], 'permission_callback' => [self::class, 'can_manage']],
        ]);
    }

    public static function can_manage(): bool { return self::can_manage_user(); }
    private static function can_manage_user(): bool {
        return current_user_can('pano_manage_jobs') || current_user_can('pano_manage_all');
    }

    public static function list_businesses(): WP_REST_Response {
        global $wpdb;
        $sql = "SELECT b.*, (SELECT COUNT(*) FROM " . self::table('venues') . " v WHERE v.business_id=b.id AND v.is_active=1 AND v.archived_at IS NULL) AS venue_count,
                (SELECT COALESCE(SUM(CASE WHEN l.direction='credit' THEN l.amount ELSE -l.amount END),0) FROM " . self::table('business_ledger') . " l WHERE l.business_id=b.id) AS ledger_balance
                FROM " . self::table('businesses') . " b WHERE b.is_active=1 AND b.archived_at IS NULL ORDER BY b.name";
        return rest_ensure_response($wpdb->get_results($sql, ARRAY_A) ?: []);
    }

    public static function create_business(WP_REST_Request $request): WP_REST_Response {
        global $wpdb;
        $name = sanitize_text_field($request->get_param('name'));
        if ($name === '') return new WP_REST_Response(['message' => 'İşletme adı zorunludur.'], 400);
        $ok = $wpdb->insert(self::table('businesses'), [
            'name' => $name,
            'contact_name' => sanitize_text_field($request->get_param('contact_name')),
            'phone' => sanitize_text_field($request->get_param('phone')),
            'address' => sanitize_textarea_field($request->get_param('address')),
            'agreement' => sanitize_textarea_field($request->get_param('agreement')),
            'notes' => sanitize_textarea_field($request->get_param('notes')),
        ], ['%s','%s','%s','%s','%s','%s']);
        if (!$ok) return new WP_REST_Response(['message' => 'İşletme kaydedilemedi.'], 500);
        self::audit('business.created', 'business', (int) $wpdb->insert_id, $name);
        return new WP_REST_Response(['id' => (int) $wpdb->insert_id], 201);
    }

    public static function update_business(WP_REST_Request $request): WP_REST_Response {
        global $wpdb;
        $id = absint($request['id']);
        $old = $wpdb->get_row($wpdb->prepare("SELECT * FROM " . self::table('businesses') . " WHERE id=%d AND archived_at IS NULL", $id), ARRAY_A);
        if (!$old) return new WP_REST_Response(['message' => 'İşletme bulunamadı.'], 404);
        $name = sanitize_text_field($request->get_param('name') ?? $old['name']);
        if ($name === '') return new WP_REST_Response(['message' => 'İşletme adı zorunludur.'], 400);
        $ok = $wpdb->update(self::table('businesses'), [
            'name' => $name,
            'contact_name' => sanitize_text_field($request->get_param('contact_name') ?? $old['contact_name']),
            'phone' => sanitize_text_field($request->get_param('phone') ?? $old['phone']),
            'address' => sanitize_textarea_field($request->get_param('address') ?? $old['address']),
            'agreement' => sanitize_textarea_field($request->get_param('agreement') ?? $old['agreement']),
            'notes' => sanitize_textarea_field($request->get_param('notes') ?? $old['notes']),
            'updated_at' => current_time('mysql'),
        ], ['id' => $id]);
        if ($ok === false) return new WP_REST_Response(['message' => 'İşletme güncellenemedi.'], 500);
        self::audit('business.updated', 'business', $id, $name);
        return rest_ensure_response(['id' => $id]);
    }

    public static function archive_business(WP_REST_Request $request): WP_REST_Response {
        global $wpdb;
        $id = absint($request['id']);
        $used = (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM " . self::table('jobs') . " WHERE business_id=%d AND is_archived=0", $id));
        if ($used > 0) return new WP_REST_Response(['message' => 'Bu işletmeye bağlı işler var. Önce işleri arşivleyin veya başka işletmeye aktarın.'], 409);
        $ok = $wpdb->update(self::table('businesses'), ['is_active' => 0, 'archived_at' => current_time('mysql')], ['id' => $id], ['%d','%s'], ['%d']);
        if (!$ok) return new WP_REST_Response(['message' => 'İşletme arşivlenemedi.'], 500);
        return rest_ensure_response(['id' => $id, 'archived' => true]);
    }

    public static function list_venues(WP_REST_Request $request): WP_REST_Response {
        global $wpdb;
        $business_id = absint($request->get_param('business_id'));
        $where = $business_id ? $wpdb->prepare(' AND v.business_id=%d', $business_id) : '';
        $sql = "SELECT v.*, b.name AS business_name FROM " . self::table('venues') . " v INNER JOIN " . self::table('businesses') . " b ON b.id=v.business_id WHERE v.is_active=1 AND v.archived_at IS NULL" . $where . " ORDER BY b.name,v.name";
        return rest_ensure_response($wpdb->get_results($sql, ARRAY_A) ?: []);
    }

    public static function create_venue(WP_REST_Request $request): WP_REST_Response {
        global $wpdb;
        $business_id = absint($request->get_param('business_id'));
        $name = sanitize_text_field($request->get_param('name'));
        $valid = $wpdb->get_var($wpdb->prepare("SELECT id FROM " . self::table('businesses') . " WHERE id=%d AND is_active=1 AND archived_at IS NULL", $business_id));
        if (!$valid || $name === '') return new WP_REST_Response(['message' => 'Geçerli işletme ve organizasyon alanı adı zorunludur.'], 400);
        $ok = $wpdb->insert(self::table('venues'), ['business_id'=>$business_id,'name'=>$name,'description'=>sanitize_textarea_field($request->get_param('description'))], ['%d','%s','%s']);
        if (!$ok) return new WP_REST_Response(['message'=>'Organizasyon alanı kaydedilemedi.'],500);
        self::audit('venue.created','venue',(int)$wpdb->insert_id,$name);
        return new WP_REST_Response(['id'=>(int)$wpdb->insert_id],201);
    }

    public static function update_venue(WP_REST_Request $request): WP_REST_Response {
        global $wpdb;
        $id=absint($request['id']);
        $old=$wpdb->get_row($wpdb->prepare("SELECT * FROM ".self::table('venues')." WHERE id=%d AND archived_at IS NULL",$id),ARRAY_A);
        if(!$old)return new WP_REST_Response(['message'=>'Organizasyon alanı bulunamadı.'],404);
        $business_id=absint($request->get_param('business_id')??$old['business_id']);
        $name=sanitize_text_field($request->get_param('name')??$old['name']);
        $valid=$wpdb->get_var($wpdb->prepare("SELECT id FROM ".self::table('businesses')." WHERE id=%d AND is_active=1 AND archived_at IS NULL",$business_id));
        if(!$valid||$name==='')return new WP_REST_Response(['message'=>'Geçerli işletme ve alan adı seçilmelidir.'],400);
        $ok=$wpdb->update(self::table('venues'),['business_id'=>$business_id,'name'=>$name,'description'=>sanitize_textarea_field($request->get_param('description')??$old['description'])],['id'=>$id]);
        if($ok===false)return new WP_REST_Response(['message'=>'Alan güncellenemedi.'],500);
        return rest_ensure_response(['id'=>$id]);
    }

    public static function archive_venue(WP_REST_Request $request): WP_REST_Response {
        global $wpdb;
        $id=absint($request['id']);
        $used=(int)$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM ".self::table('jobs')." WHERE venue_id=%d AND is_archived=0",$id));
        if($used>0)return new WP_REST_Response(['message'=>'Bu alana bağlı işler var. Önce işleri arşivleyin veya başka alana taşıyın.'],409);
        $ok=$wpdb->update(self::table('venues'),['is_active'=>0,'archived_at'=>current_time('mysql')],['id'=>$id],['%d','%s'],['%d']);
        if(!$ok)return new WP_REST_Response(['message'=>'Organizasyon alanı arşivlenemedi.'],500);
        return rest_ensure_response(['id'=>$id,'archived'=>true]);
    }

    private static function audit(string $action,string $type,int $id,string $summary): void {
        global $wpdb;
        $wpdb->insert(self::table('audit_log'),['user_id'=>get_current_user_id(),'action'=>$action,'object_type'=>$type,'object_id'=>$id,'summary'=>$summary],['%d','%s','%s','%d','%s']);
    }
}
