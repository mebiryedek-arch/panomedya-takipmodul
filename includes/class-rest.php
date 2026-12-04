<?php
defined('ABSPATH') || exit;

final class PanoMedya_REST {
    public static function init(): void { add_action('rest_api_init', [self::class, 'routes']); }

    public static function routes(): void {
        register_rest_route('panomedya/v1', '/job-statuses', ['methods' => WP_REST_Server::READABLE, 'callback' => static function () { return rest_ensure_response(PanoMedya_Admin::job_statuses()); }, 'permission_callback' => [self::class, 'can_manage_jobs']]);
        register_rest_route('panomedya/v1', '/job-categories', ['methods' => WP_REST_Server::READABLE, 'callback' => static function () { return rest_ensure_response(PanoMedya_Admin::job_categories()); }, 'permission_callback' => [self::class, 'can_manage_jobs']]);
        register_rest_route('panomedya/v1', '/portal-settings', [
            ['methods' => WP_REST_Server::READABLE, 'callback' => [self::class, 'get_portal_settings'], 'permission_callback' => [self::class, 'can_manage_jobs']],
            ['methods' => WP_REST_Server::CREATABLE, 'callback' => [self::class, 'save_portal_settings'], 'permission_callback' => [self::class, 'can_manage_jobs']],
        ]);
        register_rest_route('panomedya/v1', '/shoot-types', [
            ['methods' => WP_REST_Server::READABLE, 'callback' => [self::class, 'list_shoot_types'], 'permission_callback' => [self::class, 'can_manage_jobs']],
            ['methods' => WP_REST_Server::CREATABLE, 'callback' => [self::class, 'save_shoot_types'], 'permission_callback' => [self::class, 'can_manage_jobs']],
        ]);
        register_rest_route('panomedya/v1', '/jobs', [
            ['methods' => WP_REST_Server::READABLE, 'callback' => [self::class, 'list_jobs'], 'permission_callback' => [self::class, 'can_manage_jobs']],
            ['methods' => WP_REST_Server::CREATABLE, 'callback' => [self::class, 'create_job'], 'permission_callback' => [self::class, 'can_manage_jobs'],
                'args' => [
                    'title' => ['required' => true, 'type' => 'string', 'sanitize_callback' => 'sanitize_text_field'],
                    'starts_at' => ['required' => true, 'type' => 'string'], 'ends_at' => ['required' => false, 'type' => 'string'],
                    'client_id' => ['type' => 'integer', 'default' => 0], 'business_id' => ['type' => 'integer', 'default' => 0], 
                    'job_type' => ['type' => 'string', 'default' => 'other', 'sanitize_callback' => 'sanitize_key'], 'crew_preference' => ['type' => 'string', 'default' => 'any', 'enum' => ['any','female_only','male_only']], 'location' => ['type' => 'string', 'sanitize_callback' => 'sanitize_text_field'],
                    'agreed_fee' => ['type' => 'number', 'default' => 0], 'budget' => ['type' => 'number', 'default' => 0], 'notes' => ['type' => 'string', 'sanitize_callback' => 'sanitize_textarea_field'],
                    'crew_ids' => ['type' => 'array', 'items' => ['type' => 'integer'], 'default' => []],
                ],
            ],
        ]);
        register_rest_route('panomedya/v1', '/jobs/(?P<id>\\d+)', [
            ['methods' => WP_REST_Server::EDITABLE, 'callback' => [self::class, 'update_job'], 'permission_callback' => [self::class, 'can_manage_jobs']],
            ['methods' => WP_REST_Server::DELETABLE, 'callback' => [self::class, 'delete_job'], 'permission_callback' => [self::class, 'can_manage_jobs']],
        ]);
        register_rest_route('panomedya/v1', '/jobs/(?P<id>\\d+)/payments', [
            'methods' => WP_REST_Server::READABLE,
            'callback' => [self::class, 'list_job_payments_for_job'],
            'permission_callback' => [self::class, 'can_manage_jobs'],
        ]);
        register_rest_route('panomedya/v1', '/calendar', ['methods' => WP_REST_Server::READABLE, 'callback' => [self::class, 'calendar'], 'permission_callback' => [self::class, 'can_manage_jobs'], 'args' => ['from' => ['required' => true, 'type' => 'string'], 'to' => ['required' => true, 'type' => 'string']]]);
        register_rest_route('panomedya/v1', '/job-payments', [
            ['methods' => WP_REST_Server::READABLE, 'callback' => [self::class, 'list_job_payments'], 'permission_callback' => [self::class, 'can_manage_finance']],
            ['methods' => WP_REST_Server::CREATABLE, 'callback' => [self::class, 'create_job_payment'], 'permission_callback' => [self::class, 'can_manage_finance']],
        ]);
        register_rest_route('panomedya/v1', '/clients', [
            ['methods' => WP_REST_Server::READABLE, 'callback' => [self::class, 'list_clients'], 'permission_callback' => [self::class, 'can_manage_jobs']],
            ['methods' => WP_REST_Server::CREATABLE, 'callback' => [self::class, 'create_client'], 'permission_callback' => [self::class, 'can_manage_jobs']],
        ]);
        register_rest_route('panomedya/v1', '/clients/(?P<id>\\d+)', [
            'methods' => WP_REST_Server::EDITABLE,
            'callback' => [self::class, 'update_client'],
            'permission_callback' => [self::class, 'can_manage_jobs'],
        ]);
        register_rest_route('panomedya/v1', '/clients/(?P<id>\\d+)/statement', [
            'methods' => WP_REST_Server::READABLE,
            'callback' => [self::class, 'client_statement'],
            'permission_callback' => [self::class, 'can_manage_finance'],
        ]);
        register_rest_route('panomedya/v1', '/crew', [
            ['methods' => WP_REST_Server::READABLE, 'callback' => [self::class, 'list_crew'], 'permission_callback' => [self::class, 'can_manage_jobs']],
            ['methods' => WP_REST_Server::CREATABLE, 'callback' => [self::class, 'create_crew'], 'permission_callback' => [self::class, 'can_manage_jobs']],
        ]);
        register_rest_route('panomedya/v1', '/transactions', [
            ['methods' => WP_REST_Server::READABLE, 'callback' => [self::class, 'list_transactions'], 'permission_callback' => [self::class, 'can_manage_finance']],
            ['methods' => WP_REST_Server::CREATABLE, 'callback' => [self::class, 'create_transaction'], 'permission_callback' => [self::class, 'can_manage_finance']],
        ]);
        register_rest_route('panomedya/v1', '/finance/summary', ['methods' => WP_REST_Server::READABLE, 'callback' => [self::class, 'finance_summary'], 'permission_callback' => [self::class, 'can_manage_finance']]);
        register_rest_route('panomedya/v1', '/app-users', [
            ['methods' => WP_REST_Server::READABLE, 'callback' => [self::class, 'list_app_users'], 'permission_callback' => [self::class, 'can_manage_app_users']],
            ['methods' => WP_REST_Server::CREATABLE, 'callback' => [self::class, 'create_app_user'], 'permission_callback' => [self::class, 'can_manage_app_users']],
        ]);
        register_rest_route('panomedya/v1', '/app-users/(?P<id>\\d+)', [
            ['methods' => WP_REST_Server::EDITABLE, 'callback' => [self::class, 'update_app_user'], 'permission_callback' => [self::class, 'can_manage_app_users']],
            ['methods' => WP_REST_Server::DELETABLE, 'callback' => [self::class, 'delete_app_user'], 'permission_callback' => [self::class, 'can_manage_app_users']],
        ]);
    }

    public static function get_portal_settings(WP_REST_Request $request): WP_REST_Response {
        $defaults = ['category_colors'=>['bireysel'=>'#EAF2FF','salon'=>'#EAF8F0','kurumsal'=>'#FFF3E6'],'whatsapp_template'=>'Merhaba {isim}, {tarih} tarihli düğününüz için dış çekim konusunda sizinle görüşmek isteriz. Size uygun olduğunuz bir zamanda kısa bir görüşme yapabilir miyiz?'];
        $saved = get_option('pano_portal_settings', []);
        return rest_ensure_response(wp_parse_args(is_array($saved) ? $saved : [], $defaults));
    }

    public static function save_portal_settings(WP_REST_Request $request): WP_REST_Response {
        if (!current_user_can('pano_manage_settings') && !current_user_can('pano_manage_all') && !current_user_can('manage_options')) return new WP_REST_Response(['message'=>'Bu ayarı değiştirme yetkiniz yok.'],403);
        $input = $request->get_json_params(); $colors = [];
        foreach (['bireysel','salon','kurumsal'] as $category) {
            $candidate = sanitize_hex_color($input['category_colors'][$category] ?? '');
            $colors[$category] = $candidate ?: ['bireysel'=>'#EAF2FF','salon'=>'#EAF8F0','kurumsal'=>'#FFF3E6'][$category];
        }
        $template = sanitize_textarea_field($input['whatsapp_template'] ?? '');
        if ($template === '') return new WP_REST_Response(['message'=>'WhatsApp mesaj şablonu boş bırakılamaz.'],400);
        if (strlen($template) > 4500) return new WP_REST_Response(['message'=>'Mesaj şablonu en fazla 1500 karakter olabilir.'],400);
        $settings = ['category_colors'=>$colors,'whatsapp_template'=>$template];
        update_option('pano_portal_settings', $settings, false);
        return rest_ensure_response($settings);
    }

    public static function can_manage_jobs(): bool { return current_user_can('pano_manage_jobs') || current_user_can('pano_manage_all'); }
    public static function can_manage_finance(): bool { return current_user_can('pano_manage_finance') || current_user_can('pano_manage_all'); }
    private static function table(string $name): string { global $wpdb; return $wpdb->prefix . 'pano_' . $name; }

    public static function list_shoot_types(WP_REST_Request $request): WP_REST_Response {
        global $wpdb;
        return rest_ensure_response($wpdb->get_results("SELECT id,name,price,color,sort_order,is_active FROM " . self::table('shoot_types') . " WHERE is_active=1 ORDER BY sort_order,id", ARRAY_A) ?: []);
    }

    public static function save_shoot_types(WP_REST_Request $request): WP_REST_Response {
        global $wpdb;
        if (!current_user_can('pano_manage_settings') && !current_user_can('pano_manage_all') && !current_user_can('manage_options')) return new WP_REST_Response(['message'=>'Bu ayarı değiştirme yetkiniz yok.'],403);
        $items = $request->get_json_params();
        if (!is_array($items) || !$items) return new WP_REST_Response(['message'=>'En az bir çekim türü girin.'],400);
        $wpdb->query('START TRANSACTION');
        $wpdb->query("UPDATE " . self::table('shoot_types') . " SET is_active=0");
        foreach (array_values($items) as $index => $item) {
            $name = sanitize_text_field($item['name'] ?? '');
            $price = max(0, (float) ($item['price'] ?? 0));
            $color = sanitize_hex_color($item['color'] ?? '#4778B8') ?: '#4778B8';
            if ($name === '') { $wpdb->query('ROLLBACK'); return new WP_REST_Response(['message'=>'Çekim türü adı boş olamaz.'],400); }
            $id = absint($item['id'] ?? 0);
            if ($id) {
                $ok = $wpdb->update(self::table('shoot_types'), ['name'=>$name,'price'=>$price,'color'=>$color,'sort_order'=>$index+1,'is_active'=>1], ['id'=>$id], ['%s','%f','%s','%d','%d'], ['%d']);
            } else {
                $ok = $wpdb->insert(self::table('shoot_types'), ['name'=>$name,'price'=>$price,'color'=>$color,'sort_order'=>$index+1,'is_active'=>1], ['%s','%f','%s','%d','%d']);
            }
            if ($ok === false) { $wpdb->query('ROLLBACK'); return new WP_REST_Response(['message'=>'Çekim türleri kaydedilemedi.'],500); }
        }
        $wpdb->query('COMMIT');
        return self::list_shoot_types($request);
    }

    public static function list_jobs(WP_REST_Request $request): WP_REST_Response {
        global $wpdb;
        $rows = $wpdb->get_results("SELECT j.*, (SELECT COALESCE(SUM(CASE WHEN pp.payment_type='refund' THEN -pp.amount ELSE pp.amount END),0) FROM " . self::table('job_payments') . " pp WHERE pp.job_id=j.id) AS paid_total, GREATEST(0,COALESCE(NULLIF(j.job_total,0),j.agreed_fee)-j.discount_amount) AS net_total, CASE WHEN (SELECT COALESCE(SUM(CASE WHEN ps.payment_type='refund' THEN -ps.amount ELSE ps.amount END),0) FROM " . self::table('job_payments') . " ps WHERE ps.job_id=j.id) >= GREATEST(0,COALESCE(NULLIF(j.job_total,0),j.agreed_fee)-j.discount_amount) THEN 'paid' WHEN (SELECT COALESCE(SUM(CASE WHEN ps2.payment_type='refund' THEN -ps2.amount ELSE ps2.amount END),0) FROM " . self::table('job_payments') . " ps2 WHERE ps2.job_id=j.id)>0 THEN 'partial' ELSE 'unpaid' END AS payment_status, c.name AS client_name, b.name AS business_name, (SELECT COUNT(*) FROM " . self::table('job_crews') . " jc WHERE jc.job_id=j.id) AS crew_count, (SELECT GROUP_CONCAT(jc2.crew_id ORDER BY jc2.crew_id SEPARATOR ',') FROM " . self::table('job_crews') . " jc2 WHERE jc2.job_id=j.id) AS crew_ids FROM " . self::table('jobs') . " j LEFT JOIN " . self::table('clients') . " c ON c.id=j.client_id LEFT JOIN " . self::table('businesses') . " b ON b.id=j.business_id WHERE j.is_archived=0 ORDER BY j.starts_at ASC LIMIT 300", ARRAY_A);
        return rest_ensure_response($rows ?: []);
    }

    public static function calendar(WP_REST_Request $request): WP_REST_Response {
        global $wpdb;
        $from = sanitize_text_field($request['from']); $to = sanitize_text_field($request['to']);
        if (!self::valid_datetime($from) || !self::valid_datetime($to) || strtotime($from) >= strtotime($to)) return new WP_REST_Response(['message' => 'Geçersiz tarih aralığı.'], 400);
        $sql = $wpdb->prepare("SELECT id,title,status,location,starts_at,ends_at FROM " . self::table('jobs') . " WHERE is_archived=0 AND status<>'cancelled' AND starts_at < %s AND ends_at > %s ORDER BY starts_at", $to, $from);
        return rest_ensure_response($wpdb->get_results($sql, ARRAY_A) ?: []);
    }

    public static function create_job(WP_REST_Request $request): WP_REST_Response {
        global $wpdb;
        $start = sanitize_text_field($request['starts_at']);
        $end_input = sanitize_text_field($request->get_param('ends_at') ?: '');
        $duration_hours = max(1, min(24, (int) ($request->get_param('duration_hours') ?: 4)));
        $end = $end_input !== '' ? $end_input : (self::valid_datetime($start) ? date('Y-m-d H:i:s', strtotime($start . ' +' . $duration_hours . ' hours')) : '');
        if (!self::valid_datetime($start) || !self::valid_datetime($end) || strtotime($start) >= strtotime($end)) return new WP_REST_Response(['message' => 'İş adı ve geçerli başlangıç tarihi/saatini girin.'], 400);
        $crew_ids = array_values(array_unique(array_filter(array_map('absint', (array) $request['crew_ids']))));
        $crew_preference = sanitize_key($request->get_param('crew_preference') ?: 'any');
        if (!in_array($crew_preference, ['any','female_only','male_only'], true)) return new WP_REST_Response(['message'=>'Geçersiz ekip tercihi.'],400);
        $business_id = absint($request['business_id']);
        if ($business_id && !$wpdb->get_var($wpdb->prepare("SELECT id FROM " . self::table('businesses') . " WHERE id=%d AND is_active=1", $business_id))) return new WP_REST_Response(['message'=>'Seçilen işletme bulunamadı veya pasif.'],400);
        $category = sanitize_key($request->get_param('category') ?: 'bireysel');
        if (!array_key_exists($category, PanoMedya_Admin::job_categories())) return new WP_REST_Response(['message'=>'Geçersiz kategori.'],400);
        $type_ids = array_values(array_unique(array_filter(array_map('absint',(array)$request->get_param('shoot_type_ids')))));
        $type_snapshot = [];
        foreach ($type_ids as $type_id) {
            $type = $wpdb->get_row($wpdb->prepare("SELECT id,name,price,color FROM ".self::table('shoot_types')." WHERE id=%d AND is_active=1",$type_id),ARRAY_A);
            if (!$type) return new WP_REST_Response(['message'=>'Seçilen çekim türlerinden biri bulunamadı.'],400);
            $type_snapshot[] = ['id'=>(int)$type['id'],'name'=>$type['name'],'price'=>(float)$type['price'],'color'=>sanitize_hex_color($type['color'] ?? '#4778B8') ?: '#4778B8'];
        }
        $discount = max(0,(float)$request->get_param('discount_amount'));
        $total = max(0,(float)$request->get_param('agreed_fee'));
        $deposits = (array)$request->get_param('deposit_entries');
        $wpdb->query('START TRANSACTION');
        foreach ($crew_ids as $crew_id) {
            if ($crew_preference !== 'any') {
                $required_gender = $crew_preference === 'female_only' ? 'female' : 'male';
                $member_total = (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM ".self::table('crew_members')." WHERE crew_id=%d AND is_active=1", $crew_id));
                $matching_total = (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM ".self::table('crew_members')." WHERE crew_id=%d AND is_active=1 AND gender=%s", $crew_id, $required_gender));
                if (!$member_total || $member_total !== $matching_total) { $wpdb->query('ROLLBACK'); return new WP_REST_Response(['message' => $required_gender === 'female' ? 'Yalnızca kadın ekip tercihi için seçilen ekibin tüm aktif üyeleri kadın olarak tanımlanmalı.' : 'Yalnızca erkek ekip tercihi için seçilen ekibin tüm aktif üyeleri erkek olarak tanımlanmalı.','crew_id'=>$crew_id],400); }
            }
            if (!$wpdb->get_var($wpdb->prepare("SELECT id FROM " . self::table('crews') . " WHERE id=%d AND is_active=1", $crew_id))) { $wpdb->query('ROLLBACK'); return new WP_REST_Response(['message'=>'Seçilen ekiplerden biri bulunamadı veya pasif.'],400); }
            $conflict = $wpdb->get_var($wpdb->prepare(
                "SELECT a.job_id FROM " . self::table('job_crews') . " a INNER JOIN " . self::table('crews') . " c ON c.id=a.crew_id INNER JOIN " . self::table('jobs') . " j ON j.id=a.job_id WHERE a.crew_id=%d AND c.is_active=1 AND j.is_archived=0 AND j.status<>'cancelled' AND j.starts_at < %s AND j.ends_at > %s LIMIT 1 FOR UPDATE",
                $crew_id, $end, $start
            ));
            if ($conflict) {
                $wpdb->query('ROLLBACK');
                return new WP_REST_Response(['message' => 'Ekip üyesi seçilen saatlerde başka bir çekimde görevli.', 'crew_id' => $crew_id, 'conflict_job_id' => (int) $conflict], 409);
            }
        }
        $ok = $wpdb->insert(self::table('jobs'), [
            'title' => sanitize_text_field($request['title']), 'client_id' => absint($request['client_id']),
            'business_id' => $business_id,
            'category' => $category, 'couple_name' => sanitize_text_field($request->get_param('couple_name')),
            'tel1' => sanitize_text_field($request->get_param('tel1')), 'tel2' => sanitize_text_field($request->get_param('tel2')),
            'company_name' => sanitize_text_field($request->get_param('company_name')), 'contact_person' => sanitize_text_field($request->get_param('contact_person')),
            'event_name' => sanitize_text_field($request->get_param('event_name')), 'event_date' => sanitize_text_field($request->get_param('event_date')) ?: null,
            'linked_job_id' => absint($request->get_param('linked_job_id')), 'selected_types' => wp_json_encode($type_snapshot, JSON_UNESCAPED_UNICODE),
            'discount_amount' => $discount, 'job_total' => $total,
            'job_type' => sanitize_key($request['job_type'] ?: 'other'), 'crew_preference' => $crew_preference, 'location' => sanitize_text_field($request['location']),
            'starts_at' => $start, 'ends_at' => $end, 'agreed_fee' => $total,
            'budget' => max(0, (float) $request['budget']), 'notes' => sanitize_textarea_field($request['notes']),
            'status' => 'pending', 'created_by' => get_current_user_id(),
        ]);
        if (!$ok) { $wpdb->query('ROLLBACK'); return new WP_REST_Response(['message' => 'İş kaydedilemedi.'], 500); }
        $job_id = (int) $wpdb->insert_id;
        foreach ($crew_ids as $crew_id) {
            $assigned = $wpdb->insert(self::table('job_crews'), ['job_id' => $job_id, 'crew_id' => $crew_id], ['%d','%d']);
            if (!$assigned) { $wpdb->query('ROLLBACK'); return new WP_REST_Response(['message' => 'Ekip ataması kaydedilemedi.'], 500); }
        }
        foreach ($deposits as $deposit) {
            $deposit_date = sanitize_text_field($deposit['date'] ?? '');
            $deposit_amount = (float) ($deposit['amount'] ?? 0);
            if ($deposit_amount > 0 && preg_match('/^\\d{4}-\\d{2}-\\d{2}$/', $deposit_date)) {
                $wpdb->insert(self::table('job_payments'), ['job_id'=>$job_id,'payment_type'=>'payment','amount'=>$deposit_amount,'payment_date'=>$deposit_date,'method'=>'other','description'=>'İş kaydı kaporası','created_by'=>get_current_user_id()], ['%d','%s','%f','%s','%s','%s','%d']);
            }
        }
        $wpdb->query('COMMIT');
        return new WP_REST_Response(['id' => $job_id, 'message' => 'İş ve ekip atamaları oluşturuldu.'], 201);
    }


    public static function update_job(WP_REST_Request $request): WP_REST_Response {
        global $wpdb;
        $job_id = absint($request['id']);
        $existing = $wpdb->get_row($wpdb->prepare("SELECT * FROM " . self::table('jobs') . " WHERE id=%d", $job_id), ARRAY_A);
        if (!$existing) return new WP_REST_Response(['message' => 'İş kaydı bulunamadı.'], 404);
        $allowed = array_keys(PanoMedya_Admin::job_statuses());
        $status = sanitize_key($request->get_param('status') ?? $existing['status']);
        if (!in_array($status, $allowed, true)) return new WP_REST_Response(['message' => 'Geçersiz iş durumu.'], 400);
        $title = sanitize_text_field($request->get_param('title') ?? $existing['title']);
        $location = sanitize_text_field($request->get_param('location') ?? $existing['location']);
        $notes = sanitize_textarea_field($request->get_param('notes') ?? $existing['notes']);
        $client_id = absint($request->get_param('client_id') ?? $existing['client_id']);
        $business_id = absint($request->get_param('business_id') ?? $existing['business_id']);
        $job_type = sanitize_key($request->get_param('job_type') ?? $existing['job_type']);
        $agreed_fee = max(0, (float) ($request->get_param('agreed_fee') ?? $existing['agreed_fee']));
        $budget = max(0, (float) ($request->get_param('budget') ?? $existing['budget']));
        $crew_preference = sanitize_key($request->get_param('crew_preference') ?? ($existing['crew_preference'] ?? 'any'));
        if (!in_array($crew_preference, ['any','female_only','male_only'], true)) return new WP_REST_Response(['message'=>'Geçersiz ekip tercihi.'],400);
        if ($business_id && !$wpdb->get_var($wpdb->prepare("SELECT id FROM ".self::table('businesses')." WHERE id=%d AND is_active=1", $business_id))) return new WP_REST_Response(['message'=>'Seçilen işletme bulunamadı veya pasif.'],400);
        $start = sanitize_text_field($request->get_param('starts_at') ?? $existing['starts_at']);
        $end_input = sanitize_text_field($request->get_param('ends_at') ?? '');
        $duration_hours = max(1, min(24, (int) ($request->get_param('duration_hours') ?: 4)));
        $end = $end_input !== '' ? $end_input : ($request->has_param('starts_at') ? (self::valid_datetime($start) ? date('Y-m-d H:i:s', strtotime($start . ' +' . $duration_hours . ' hours')) : '') : $existing['ends_at']);
        if ($title === '' || !self::valid_datetime($start) || !self::valid_datetime($end) || strtotime($start) >= strtotime($end)) return new WP_REST_Response(['message' => 'İş adı ve geçerli başlangıç tarihi/saatini girin.'], 400);
        $crew_ids = $request->has_param('crew_ids') ? array_values(array_unique(array_filter(array_map('absint', (array) $request->get_param('crew_ids'))))) : null;
        $wpdb->query('START TRANSACTION');
        if ($crew_ids !== null) {
            foreach ($crew_ids as $crew_id) {
                if ($crew_preference !== 'any') {
                    $required_gender = $crew_preference === 'female_only' ? 'female' : 'male';
                    $member_total = (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM ".self::table('crew_members')." WHERE crew_id=%d AND is_active=1", $crew_id));
                    $matching_total = (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM ".self::table('crew_members')." WHERE crew_id=%d AND is_active=1 AND gender=%s", $crew_id, $required_gender));
                    if (!$member_total || $member_total !== $matching_total) { $wpdb->query('ROLLBACK'); return new WP_REST_Response(['message' => $required_gender === 'female' ? 'Yalnızca kadın ekip tercihi için seçilen ekibin tüm aktif üyeleri kadın olarak tanımlanmalı.' : 'Yalnızca erkek ekip tercihi için seçilen ekibin tüm aktif üyeleri erkek olarak tanımlanmalı.','crew_id'=>$crew_id],400); }
                }
                if (!$wpdb->get_var($wpdb->prepare("SELECT id FROM " . self::table('crews') . " WHERE id=%d AND is_active=1", $crew_id))) { $wpdb->query('ROLLBACK'); return new WP_REST_Response(['message'=>'Seçilen ekiplerden biri bulunamadı veya pasif.'],400); }
                $conflict = $wpdb->get_var($wpdb->prepare("SELECT a.job_id FROM " . self::table('job_crews') . " a INNER JOIN " . self::table('crews') . " c ON c.id=a.crew_id INNER JOIN " . self::table('jobs') . " j ON j.id=a.job_id WHERE a.crew_id=%d AND a.job_id<>%d AND c.is_active=1 AND j.is_archived=0 AND j.status<>'cancelled' AND j.starts_at < %s AND j.ends_at > %s LIMIT 1 FOR UPDATE", $crew_id, $job_id, $end, $start));
                if ($conflict) { $wpdb->query('ROLLBACK'); return new WP_REST_Response(['message' => 'Ekip üyesi seçilen saatlerde başka bir çekimde görevli.', 'crew_id' => $crew_id, 'conflict_job_id' => (int) $conflict], 409); }
            }
        }
        $job_data = ['title'=>$title,'client_id'=>$client_id,'business_id'=>$business_id,'job_type'=>$job_type,'crew_preference'=>$crew_preference,'agreed_fee'=>$agreed_fee,'budget'=>$budget,'location'=>$location,'notes'=>$notes,'starts_at'=>$start,'ends_at'=>$end,'status'=>$status];
        foreach (['category','couple_name','tel1','tel2','company_name','contact_person','event_name','event_date','linked_job_id','discount_amount'] as $field) { if ($request->has_param($field)) { $value=$request->get_param($field); if ($field === 'category') { $value = sanitize_key($value); if (!array_key_exists($value, PanoMedya_Admin::job_categories())) return new WP_REST_Response(['message'=>'Geçersiz kategori.'],400); } $job_data[$field]=in_array($field,['linked_job_id'],true)?absint($value):(in_array($field,['discount_amount'],true)?max(0,(float)$value):sanitize_text_field($value)); } }
        if ($request->has_param('agreed_fee')) $job_data['job_total']=$agreed_fee;
        if ($request->has_param('shoot_type_ids')) { $snap=[]; foreach ((array)$request->get_param('shoot_type_ids') as $type_id) { $t=$wpdb->get_row($wpdb->prepare("SELECT id,name,price FROM ".self::table('shoot_types')." WHERE id=%d AND is_active=1",absint($type_id)),ARRAY_A); if($t)$snap[]=['id'=>(int)$t['id'],'name'=>$t['name'],'price'=>(float)$t['price'],'color'=>$t['color']]; } $job_data['selected_types']=wp_json_encode($snap,JSON_UNESCAPED_UNICODE); }
        $updated = $wpdb->update(self::table('jobs'), $job_data, ['id'=>$job_id]);
        if ($updated === false) { $wpdb->query('ROLLBACK'); return new WP_REST_Response(['message'=>'İş güncellenemedi.'],500); }
        if ($crew_ids !== null) {
            $wpdb->delete(self::table('job_crews'), ['job_id'=>$job_id], ['%d']);
            foreach ($crew_ids as $crew_id) if (!$wpdb->insert(self::table('job_crews'), ['job_id'=>$job_id,'crew_id'=>$crew_id], ['%d','%d'])) { $wpdb->query('ROLLBACK'); return new WP_REST_Response(['message'=>'Ekip atamaları güncellenemedi.'],500); }
        }
        $wpdb->query('COMMIT');
        return rest_ensure_response(['id'=>$job_id,'message'=>'İş kaydı güncellendi.']);
    }

    public static function delete_job(WP_REST_Request $request): WP_REST_Response {
        global $wpdb;
        $job_id = absint($request['id']);
        $exists = $wpdb->get_var($wpdb->prepare("SELECT id FROM " . self::table('jobs') . " WHERE id=%d", $job_id));
        if (!$exists) return new WP_REST_Response(['message'=>'İş kaydı bulunamadı.'],404);
        $wpdb->query('START TRANSACTION');
        $wpdb->delete(self::table('assignments'), ['job_id'=>$job_id], ['%d']);
        $wpdb->update(self::table('transactions'), ['job_id'=>null], ['job_id'=>$job_id], ['%d'], ['%d']);
        $deleted = $wpdb->delete(self::table('jobs'), ['id'=>$job_id], ['%d']);
        if (!$deleted) { $wpdb->query('ROLLBACK'); return new WP_REST_Response(['message'=>'İş silinemedi.'],500); }
        $wpdb->query('COMMIT');
        return rest_ensure_response(['id'=>$job_id,'message'=>'İş kaydı silindi.']);
    }

    public static function list_job_payments_for_job(WP_REST_Request $request): WP_REST_Response {
        global $wpdb;
        $job_id = absint($request->get_param('id'));
        if (!$job_id) return new WP_REST_Response(['message'=>'Geçersiz iş kaydı.'],400);
        $exists = $wpdb->get_var($wpdb->prepare("SELECT id FROM " . self::table('jobs') . " WHERE id=%d", $job_id));
        if (!$exists) return new WP_REST_Response(['message'=>'İş kaydı bulunamadı.'],404);
        $rows = $wpdb->get_results($wpdb->prepare(
            "SELECT id,job_id,payment_type,amount,payment_date,method,description FROM " . self::table('job_payments') . " WHERE job_id=%d ORDER BY payment_date DESC,id DESC",
            $job_id
        ), ARRAY_A);
        return rest_ensure_response($rows ?: []);
    }

    public static function list_job_payments(WP_REST_Request $request): WP_REST_Response {
        global $wpdb;
        $rows = $wpdb->get_results("SELECT p.*, j.title AS job_title, j.job_number FROM " . self::table('job_payments') . " p INNER JOIN " . self::table('jobs') . " j ON j.id=p.job_id ORDER BY p.payment_date DESC,p.id DESC LIMIT 500", ARRAY_A);
        return rest_ensure_response($rows ?: []);
    }

    public static function create_job_payment(WP_REST_Request $request): WP_REST_Response {
        global $wpdb;
        $job_id = absint($request->get_param('job_id'));
        $amount = (float) $request->get_param('amount');
        $date = sanitize_text_field($request->get_param('payment_date'));
        $type = sanitize_key($request->get_param('payment_type') ?: 'payment');
        if (!$job_id || !$wpdb->get_var($wpdb->prepare("SELECT id FROM " . self::table('jobs') . " WHERE id=%d AND is_archived=0", $job_id))) return new WP_REST_Response(['message'=>'İş kaydı bulunamadı.'],404);
        if (!in_array($type, ['payment','refund'], true) || $amount <= 0 || !preg_match('/^\\d{4}-\\d{2}-\\d{2}$/', $date)) return new WP_REST_Response(['message'=>'Tahsilat türü, pozitif tutar ve geçerli tarih girilmelidir.'],400);
        $ok = $wpdb->insert(self::table('job_payments'), [
            'job_id'=>$job_id, 'payment_type'=>$type, 'amount'=>$amount, 'payment_date'=>$date,
            'method'=>sanitize_text_field($request->get_param('method')),
            'description'=>sanitize_textarea_field($request->get_param('description')),
            'created_by'=>get_current_user_id(),
        ], ['%d','%s','%f','%s','%s','%s','%d']);
        return $ok ? new WP_REST_Response(['id'=>(int)$wpdb->insert_id,'message'=>'Tahsilat hareketi kaydedildi.'],201) : new WP_REST_Response(['message'=>'Tahsilat kaydedilemedi.'],500);
    }

    public static function list_clients(WP_REST_Request $request): WP_REST_Response {
        global $wpdb; return rest_ensure_response($wpdb->get_results("SELECT id,name,email,phone,tax_number,address FROM " . self::table('clients') . " ORDER BY name LIMIT 500", ARRAY_A) ?: []);
    }
    public static function create_client(WP_REST_Request $request): WP_REST_Response {
        global $wpdb;
        $name = sanitize_text_field($request->get_param('name'));
        if ($name === '') return new WP_REST_Response(['message' => 'Müşteri adı zorunludur.'], 400);
        $ok = $wpdb->insert(self::table('clients'), [
            'name' => $name, 'email' => sanitize_email($request->get_param('email')),
            'phone' => sanitize_text_field($request->get_param('phone')), 'tax_number' => sanitize_text_field($request->get_param('tax_number')),
            'address' => sanitize_textarea_field($request->get_param('address')),
        ], ['%s','%s','%s','%s','%s']);
        return $ok ? new WP_REST_Response(['id' => (int) $wpdb->insert_id], 201) : new WP_REST_Response(['message' => 'Müşteri kaydedilemedi.'], 500);
    }


    public static function update_client(WP_REST_Request $request): WP_REST_Response {
        global $wpdb;
        $id = absint($request['id']);
        $name = sanitize_text_field($request->get_param('name'));
        if ($name === '') return new WP_REST_Response(['message' => 'Müşteri adı zorunludur.'], 400);
        $updated = $wpdb->update(self::table('clients'), [
            'name' => $name,
            'email' => sanitize_email($request->get_param('email')),
            'phone' => sanitize_text_field($request->get_param('phone')),
            'tax_number' => sanitize_text_field($request->get_param('tax_number')),
            'address' => sanitize_textarea_field($request->get_param('address')),
        ], ['id' => $id], ['%s','%s','%s','%s','%s'], ['%d']);
        if ($updated === false) return new WP_REST_Response(['message' => 'Müşteri güncellenemedi.'], 500);
        return rest_ensure_response(['updated' => true, 'id' => $id]);
    }

    public static function client_statement(WP_REST_Request $request): WP_REST_Response {
        global $wpdb;
        $client_id = absint($request['id']);
        $client = $wpdb->get_row($wpdb->prepare("SELECT id,name,email,phone,tax_number,address FROM " . self::table('clients') . " WHERE id=%d", $client_id), ARRAY_A);
        if (!$client) return new WP_REST_Response(['message' => 'Müşteri bulunamadı.'], 404);
        $rows = $wpdb->get_results($wpdb->prepare(
            "SELECT id,kind,category,amount,transaction_date,method,reference_no,description FROM " . self::table('transactions') . " WHERE client_id=%d ORDER BY transaction_date,id", $client_id
        ), ARRAY_A);
        $income = 0.0; $expense = 0.0;
        foreach (($rows ?: []) as $row) {
            if ($row['kind'] === 'income') $income += (float) $row['amount'];
            if ($row['kind'] === 'expense') $expense += (float) $row['amount'];
        }
        return rest_ensure_response(['client' => $client, 'transactions' => $rows ?: [], 'total_income' => $income, 'total_expense' => $expense, 'balance' => $income - $expense]);
    }

    public static function list_crew(WP_REST_Request $request): WP_REST_Response {
        global $wpdb; return rest_ensure_response($wpdb->get_results("SELECT id,name,role,email,phone,active FROM " . self::table('crew') . " WHERE active=1 ORDER BY name LIMIT 500", ARRAY_A) ?: []);
    }
    public static function create_crew(WP_REST_Request $request): WP_REST_Response {
        global $wpdb;
        $name = sanitize_text_field($request->get_param('name')); $role = sanitize_text_field($request->get_param('role'));
        if ($name === '' || $role === '') return new WP_REST_Response(['message' => 'Ekip üyesi adı ve görevi zorunludur.'], 400);
        $ok = $wpdb->insert(self::table('crew'), ['name' => $name, 'role' => $role, 'email' => sanitize_email($request->get_param('email')), 'phone' => sanitize_text_field($request->get_param('phone'))], ['%s','%s','%s','%s']);
        return $ok ? new WP_REST_Response(['id' => (int) $wpdb->insert_id], 201) : new WP_REST_Response(['message' => 'Ekip üyesi kaydedilemedi.'], 500);
    }

    public static function list_transactions(WP_REST_Request $request): WP_REST_Response {
        global $wpdb;
        $sql = "SELECT t.*, c.name AS client_name, j.title AS job_title FROM " . self::table('transactions') . " t LEFT JOIN " . self::table('clients') . " c ON c.id=t.client_id LEFT JOIN " . self::table('jobs') . " j ON j.id=t.job_id ORDER BY t.transaction_date DESC, t.id DESC LIMIT 500";
        return rest_ensure_response($wpdb->get_results($sql, ARRAY_A) ?: []);
    }
    public static function create_transaction(WP_REST_Request $request): WP_REST_Response {
        global $wpdb;
        $kind = sanitize_key($request->get_param('kind'));
        $amount = (float) $request->get_param('amount');
        $date = sanitize_text_field($request->get_param('transaction_date'));
        if (!in_array($kind, ['income','expense'], true) || $amount <= 0 || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) return new WP_REST_Response(['message' => 'Tür, pozitif tutar ve geçerli tarih girilmelidir.'], 400);
        $ok = $wpdb->insert(self::table('transactions'), [
            'job_id' => absint($request->get_param('job_id')), 'client_id' => absint($request->get_param('client_id')),
            'kind' => $kind, 'category' => sanitize_text_field($request->get_param('category') ?: 'general'),
            'amount' => $amount, 'transaction_date' => $date, 'method' => sanitize_text_field($request->get_param('method')),
            'reference_no' => sanitize_text_field($request->get_param('reference_no')),
            'description' => sanitize_textarea_field($request->get_param('description')), 'created_by' => get_current_user_id(),
        ], ['%d','%d','%s','%s','%f','%s','%s','%s','%s','%d']);
        return $ok ? new WP_REST_Response(['id' => (int) $wpdb->insert_id], 201) : new WP_REST_Response(['message' => 'Finans kaydı eklenemedi.'], 500);
    }

    public static function finance_summary(): WP_REST_Response {
        global $wpdb; $table = self::table('transactions');
        $income = (float) $wpdb->get_var("SELECT COALESCE(SUM(amount),0) FROM $table WHERE kind='income'");
        $expense = (float) $wpdb->get_var("SELECT COALESCE(SUM(amount),0) FROM $table WHERE kind='expense'");
        return rest_ensure_response(['income' => $income, 'expense' => $expense, 'balance' => $income - $expense]);
    }

    public static function can_manage_app_users(): bool { return current_user_can('manage_options'); }

    public static function list_app_users(): WP_REST_Response {
        $users = get_users(['role' => 'pano_operator', 'orderby' => 'display_name', 'order' => 'ASC']);
        return rest_ensure_response(array_map(static function ($user) {
            return ['id' => (int) $user->ID, 'username' => $user->user_login, 'name' => $user->display_name, 'email' => $user->user_email, 'active' => (bool) get_user_meta($user->ID, 'pano_app_active', true) || get_user_meta($user->ID, 'pano_app_active', true) === ''];
        }, $users));
    }

    public static function create_app_user(WP_REST_Request $request): WP_REST_Response {
        $username = sanitize_user((string) $request->get_param('username'), true);
        $password = (string) $request->get_param('password');
        $name = sanitize_text_field((string) $request->get_param('name'));
        $email = sanitize_email((string) $request->get_param('email'));
        if ($username === '' || strlen($password) < 8 || $name === '') return new WP_REST_Response(['message' => 'Kullanıcı adı, ad ve en az 8 karakterli uygulama parolası gereklidir.'], 400);
        if (username_exists($username)) return new WP_REST_Response(['message' => 'Bu kullanıcı adı zaten kullanılıyor.'], 409);
        if ($email && !is_email($email)) return new WP_REST_Response(['message' => 'E-posta adresi geçerli değil.'], 400);
        if ($email && email_exists($email)) return new WP_REST_Response(['message' => 'Bu e-posta adresi zaten kayıtlı.'], 409);
        $id = wp_insert_user(['user_login' => $username, 'user_pass' => wp_generate_password(48, true, true), 'display_name' => $name, 'user_email' => $email, 'role' => 'pano_operator']);
        if (is_wp_error($id)) return new WP_REST_Response(['message' => $id->get_error_message()], 400);
        update_user_meta($id, 'pano_app_active', 1);
        update_user_meta($id, 'pano_app_password_hash', wp_hash_password($password));
        return new WP_REST_Response(['id' => (int) $id, 'message' => 'Uygulama hesabı oluşturuldu.'], 201);
    }

    public static function update_app_user(WP_REST_Request $request): WP_REST_Response {
        $id = absint($request['id']);
        $user = get_user_by('id', $id);
        if (!$user || !in_array('pano_operator', (array) $user->roles, true)) return new WP_REST_Response(['message' => 'Uygulama kullanıcısı bulunamadı.'], 404);
        $name = sanitize_text_field((string) $request->get_param('name'));
        $email = sanitize_email((string) $request->get_param('email'));
        $password = (string) $request->get_param('password');
        if ($name === '') return new WP_REST_Response(['message' => 'Ad alanı boş bırakılamaz.'], 400);
        if ($email && !is_email($email)) return new WP_REST_Response(['message' => 'E-posta adresi geçerli değil.'], 400);
        $data = ['ID' => $id, 'display_name' => $name, 'user_email' => $email];
        if ($password !== '') {
            if (strlen($password) < 8) return new WP_REST_Response(['message' => 'Yeni uygulama parolası en az 8 karakter olmalıdır.'], 400);
            update_user_meta($id, 'pano_app_password_hash', wp_hash_password($password));
        }
        $result = wp_update_user($data);
        if (is_wp_error($result)) return new WP_REST_Response(['message' => $result->get_error_message()], 400);
        return rest_ensure_response(['message' => 'Kullanıcı bilgileri güncellendi.']);
    }

    public static function delete_app_user(WP_REST_Request $request): WP_REST_Response {
        $id = absint($request['id']);
        $user = get_user_by('id', $id);
        if (!$user || !in_array('pano_operator', (array) $user->roles, true)) return new WP_REST_Response(['message' => 'Uygulama kullanıcısı bulunamadı.'], 404);
        require_once ABSPATH . 'wp-admin/includes/user.php';
        if (!wp_delete_user($id)) return new WP_REST_Response(['message' => 'Kullanıcı silinemedi.'], 500);
        return rest_ensure_response(['message' => 'Uygulama hesabı silindi.']);
    }

    private static function valid_datetime(string $value): bool {
        $date = DateTime::createFromFormat('Y-m-d H:i:s', $value);
        return $date instanceof DateTime && $date->format('Y-m-d H:i:s') === $value;
    }
}
