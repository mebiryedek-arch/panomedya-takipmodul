<?php
defined('ABSPATH') || exit;

final class PanoMedya_REST {
    public static function init(): void {
        add_action('rest_api_init', [self::class, 'routes']);
    }

    public static function routes(): void {
        register_rest_route('panomedya/v1', '/jobs', [
            [
                'methods' => WP_REST_Server::READABLE,
                'callback' => [self::class, 'list_jobs'],
                'permission_callback' => [self::class, 'can_manage_jobs'],
            ],
            [
                'methods' => WP_REST_Server::CREATABLE,
                'callback' => [self::class, 'create_job'],
                'permission_callback' => [self::class, 'can_manage_jobs'],
                'args' => [
                    'title' => ['required' => true, 'type' => 'string', 'sanitize_callback' => 'sanitize_text_field'],
                    'starts_at' => ['required' => true, 'type' => 'string'],
                    'ends_at' => ['required' => true, 'type' => 'string'],
                    'client_id' => ['type' => 'integer', 'default' => 0],
                    'location' => ['type' => 'string', 'sanitize_callback' => 'sanitize_text_field'],
                    'budget' => ['type' => 'number', 'default' => 0],
                    'notes' => ['type' => 'string', 'sanitize_callback' => 'sanitize_textarea_field'],
                ],
            ],
        ]);
        register_rest_route('panomedya/v1', '/calendar', [
            'methods' => WP_REST_Server::READABLE,
            'callback' => [self::class, 'calendar'],
            'permission_callback' => [self::class, 'can_manage_jobs'],
            'args' => [
                'from' => ['required' => true, 'type' => 'string'],
                'to' => ['required' => true, 'type' => 'string'],
            ],
        ]);
        register_rest_route('panomedya/v1', '/finance/summary', [
            'methods' => WP_REST_Server::READABLE,
            'callback' => [self::class, 'finance_summary'],
            'permission_callback' => static fn() => current_user_can('pano_manage_finance'),
        ]);
    }

    public static function can_manage_jobs(): bool {
        return current_user_can('pano_manage_jobs') || current_user_can('pano_manage_all');
    }

    private static function table(string $name): string {
        global $wpdb;
        return $wpdb->prefix . 'pano_' . $name;
    }

    public static function list_jobs(WP_REST_Request $request): WP_REST_Response {
        global $wpdb;
        $rows = $wpdb->get_results("SELECT j.*, c.name AS client_name FROM " . self::table('jobs') . " j LEFT JOIN " . self::table('clients') . " c ON c.id=j.client_id ORDER BY j.starts_at DESC LIMIT 200", ARRAY_A);
        return rest_ensure_response($rows ?: []);
    }

    public static function calendar(WP_REST_Request $request): WP_REST_Response {
        global $wpdb;
        $from = sanitize_text_field($request['from']);
        $to = sanitize_text_field($request['to']);
        if (!self::valid_datetime($from) || !self::valid_datetime($to) || strtotime($from) >= strtotime($to)) {
            return new WP_REST_Response(['message' => 'Geçersiz tarih aralığı.'], 400);
        }
        $sql = $wpdb->prepare(
            "SELECT id,title,status,location,starts_at,ends_at FROM " . self::table('jobs') . " WHERE starts_at < %s AND ends_at > %s ORDER BY starts_at",
            $to, $from
        );
        return rest_ensure_response($wpdb->get_results($sql, ARRAY_A) ?: []);
    }

    public static function create_job(WP_REST_Request $request): WP_REST_Response {
        global $wpdb;
        $start = sanitize_text_field($request['starts_at']);
        $end = sanitize_text_field($request['ends_at']);
        if (!self::valid_datetime($start) || !self::valid_datetime($end) || strtotime($start) >= strtotime($end)) {
            return new WP_REST_Response(['message' => 'Başlangıç ve bitiş tarihleri geçerli olmalı.'], 400);
        }
        $wpdb->query('START TRANSACTION');
        $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM " . self::table('jobs') . " WHERE starts_at < %s AND ends_at > %s FOR UPDATE",
            $end, $start
        ));
        $conflict = $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM " . self::table('jobs') . " WHERE starts_at < %s AND ends_at > %s LIMIT 1",
            $end, $start
        ));
        if ($conflict) {
            $wpdb->query('ROLLBACK');
            return new WP_REST_Response(['message' => 'Bu zaman aralığında başka bir iş bulunuyor.', 'conflict_job_id' => (int) $conflict], 409);
        }
        $ok = $wpdb->insert(self::table('jobs'), [
            'title' => sanitize_text_field($request['title']),
            'client_id' => absint($request['client_id']),
            'location' => sanitize_text_field($request['location']),
            'starts_at' => $start,
            'ends_at' => $end,
            'budget' => max(0, (float) $request['budget']),
            'notes' => sanitize_textarea_field($request['notes']),
            'created_by' => get_current_user_id(),
        ], ['%s','%d','%s','%s','%s','%f','%s','%d']);
        if (!$ok) {
            $wpdb->query('ROLLBACK');
            return new WP_REST_Response(['message' => 'İş kaydedilemedi.'], 500);
        }
        $id = (int) $wpdb->insert_id;
        $wpdb->query('COMMIT');
        return new WP_REST_Response(['id' => $id, 'message' => 'İş oluşturuldu.'], 201);
    }

    public static function finance_summary(): WP_REST_Response {
        global $wpdb;
        $table = self::table('transactions');
        $income = (float) $wpdb->get_var("SELECT COALESCE(SUM(amount),0) FROM $table WHERE kind='income'");
        $expense = (float) $wpdb->get_var("SELECT COALESCE(SUM(amount),0) FROM $table WHERE kind='expense'");
        return rest_ensure_response([
            'income' => $income,
            'expense' => $expense,
            'balance' => $income - $expense,
        ]);
    }

    private static function valid_datetime(string $value): bool {
        $date = DateTime::createFromFormat('Y-m-d H:i:s', $value);
        return $date instanceof DateTime && $date->format('Y-m-d H:i:s') === $value;
    }
}
