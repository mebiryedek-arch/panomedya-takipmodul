<?php
defined('ABSPATH') || exit;

final class PanoMedya_Installer {
    public static function activate(): void {
        global $wpdb;
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        $charset = $wpdb->get_charset_collate();
        $p = $wpdb->prefix . 'pano_';
        $tables = [];

        $tables[] = "CREATE TABLE {$p}clients (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            name VARCHAR(190) NOT NULL,
            email VARCHAR(190) NULL,
            phone VARCHAR(40) NULL,
            tax_number VARCHAR(40) NULL,
            address TEXT NULL,
            notes TEXT NULL,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NULL,
            PRIMARY KEY  (id),
            KEY name (name),
            KEY is_active (is_active)
        ) $charset;";

        $tables[] = "CREATE TABLE {$p}businesses (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            name VARCHAR(190) NOT NULL,
            contact_name VARCHAR(190) NULL,
            phone VARCHAR(40) NULL,
            address TEXT NULL,
            agreement TEXT NULL,
            notes TEXT NULL,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            archived_at DATETIME NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NULL,
            PRIMARY KEY  (id),
            KEY name (name),
            KEY is_active (is_active)
        ) $charset;";

        $tables[] = "CREATE TABLE {$p}venues (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            business_id BIGINT UNSIGNED NOT NULL,
            name VARCHAR(190) NOT NULL,
            description TEXT NULL,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            archived_at DATETIME NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            KEY business_id (business_id),
            KEY is_active (is_active)
        ) $charset;";

        $tables[] = "CREATE TABLE {$p}crews (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            name VARCHAR(190) NOT NULL,
            leader_name VARCHAR(190) NULL,
            phone VARCHAR(40) NULL,
            notes TEXT NULL,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            archived_at DATETIME NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            KEY is_active (is_active)
        ) $charset;";

        $tables[] = "CREATE TABLE {$p}crew_members (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            crew_id BIGINT UNSIGNED NOT NULL,
            name VARCHAR(190) NOT NULL,
            role VARCHAR(100) NULL,
            gender VARCHAR(20) NOT NULL DEFAULT 'unspecified',
            phone VARCHAR(40) NULL,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            KEY crew_id (crew_id),
            KEY is_active (is_active)
        ) $charset;";

        $tables[] = "CREATE TABLE {$p}jobs (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            job_number VARCHAR(32) NULL,
            client_id BIGINT UNSIGNED NULL,
            business_id BIGINT UNSIGNED NULL,
            title VARCHAR(190) NOT NULL,
            category VARCHAR(30) NOT NULL DEFAULT 'bireysel',
            couple_name VARCHAR(190) NULL,
            tel1 VARCHAR(40) NULL,
            tel2 VARCHAR(40) NULL,
            company_name VARCHAR(190) NULL,
            contact_person VARCHAR(190) NULL,
            event_name VARCHAR(190) NULL,
            event_date DATE NULL,
            linked_job_id BIGINT UNSIGNED NULL,
            selected_types LONGTEXT NULL,
            discount_amount DECIMAL(12,2) NOT NULL DEFAULT 0,
            job_total DECIMAL(12,2) NOT NULL DEFAULT 0,
            job_type VARCHAR(80) NOT NULL DEFAULT 'other',
            crew_preference VARCHAR(20) NOT NULL DEFAULT 'any',
            status VARCHAR(30) NOT NULL DEFAULT 'new',
            location VARCHAR(255) NULL,
            starts_at DATETIME NOT NULL,
            ends_at DATETIME NOT NULL,
            agreed_fee DECIMAL(12,2) NOT NULL DEFAULT 0,
            budget DECIMAL(12,2) NOT NULL DEFAULT 0,
            notes LONGTEXT NULL,
            created_by BIGINT UNSIGNED NOT NULL,
            is_archived TINYINT(1) NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NULL,
            PRIMARY KEY  (id),
            KEY job_number (job_number),
            KEY schedule (starts_at, ends_at),
            KEY status (status),
            KEY client_id (client_id),
            KEY business_id (business_id),
            KEY is_archived (is_archived)
        ) $charset;";

        $tables[] = "CREATE TABLE {$p}job_crews (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            job_id BIGINT UNSIGNED NOT NULL,
            crew_id BIGINT UNSIGNED NOT NULL,
            duty VARCHAR(100) NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            UNIQUE KEY job_crew (job_id, crew_id),
            KEY crew_id (crew_id)
        ) $charset;";

        $tables[] = "CREATE TABLE {$p}job_payments (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            job_id BIGINT UNSIGNED NOT NULL,
            payment_type VARCHAR(20) NOT NULL DEFAULT 'payment',
            amount DECIMAL(12,2) NOT NULL,
            payment_date DATE NOT NULL,
            method VARCHAR(40) NULL,
            description TEXT NULL,
            created_by BIGINT UNSIGNED NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            KEY job_id (job_id),
            KEY payment_date (payment_date)
        ) $charset;";

        $tables[] = "CREATE TABLE {$p}business_ledger (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            business_id BIGINT UNSIGNED NOT NULL,
            job_id BIGINT UNSIGNED NULL,
            direction VARCHAR(10) NOT NULL,
            amount DECIMAL(12,2) NOT NULL,
            entry_date DATE NOT NULL,
            description TEXT NULL,
            created_by BIGINT UNSIGNED NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            KEY business_id (business_id),
            KEY job_id (job_id),
            KEY entry_date (entry_date)
        ) $charset;";

        $tables[] = "CREATE TABLE {$p}audit_log (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            user_id BIGINT UNSIGNED NOT NULL,
            action VARCHAR(80) NOT NULL,
            object_type VARCHAR(40) NOT NULL,
            object_id BIGINT UNSIGNED NULL,
            summary TEXT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            KEY user_id (user_id),
            KEY object_lookup (object_type, object_id),
            KEY created_at (created_at)
        ) $charset;";

        // Legacy finance table retained during migration to avoid losing historical records.
        $tables[] = "CREATE TABLE {$p}transactions (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            job_id BIGINT UNSIGNED NULL,
            client_id BIGINT UNSIGNED NULL,
            kind VARCHAR(20) NOT NULL,
            category VARCHAR(80) NOT NULL DEFAULT 'general',
            amount DECIMAL(12,2) NOT NULL,
            transaction_date DATE NOT NULL,
            method VARCHAR(40) NULL,
            reference_no VARCHAR(100) NULL,
            description TEXT NULL,
            created_by BIGINT UNSIGNED NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            KEY date_kind (transaction_date, kind),
            KEY client_id (client_id),
            KEY job_id (job_id)
        ) $charset;";

        $tables[] = "CREATE TABLE {$p}shoot_types (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            name VARCHAR(190) NOT NULL,
            price DECIMAL(12,2) NOT NULL DEFAULT 0,
            color VARCHAR(7) NOT NULL DEFAULT '#4778B8',
            sort_order INT NOT NULL DEFAULT 0,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            KEY is_active (is_active),
            KEY sort_order (sort_order)
        ) $charset;";

        foreach ($tables as $sql) {
            dbDelta($sql);
        }

        // Remove the retired job-to-venue field and its index from existing installations.
        $jobs_table = $p . 'jobs';
        $venue_column = $wpdb->get_var($wpdb->prepare("SHOW COLUMNS FROM {$jobs_table} LIKE %s", 'venue_id'));
        if ($venue_column) {
            $venue_index = $wpdb->get_var($wpdb->prepare("SHOW INDEX FROM {$jobs_table} WHERE Key_name = %s", 'venue_id'));
            if ($venue_index) $wpdb->query("ALTER TABLE {$jobs_table} DROP INDEX venue_id");
            $wpdb->query("ALTER TABLE {$jobs_table} DROP COLUMN venue_id");
        }

        add_role('pano_operator', 'PANO MEDYA Operatörü', [
            'read' => true,
            'pano_access' => true,
            'pano_manage_jobs' => true,
        ]);
        $operator = get_role('pano_operator');
        if ($operator) {
            foreach (['pano_access', 'pano_manage_jobs', 'pano_manage_settings'] as $cap) {
                $operator->add_cap($cap);
            }
        }
        $admin = get_role('administrator');
        if ($admin) {
            foreach (['pano_access', 'pano_manage_jobs', 'pano_manage_finance', 'pano_manage_all', 'pano_manage_settings'] as $cap) {
                $admin->add_cap($cap);
            }
        }

        if (!get_option('pano_medya_shoot_types_seeded')) {
            $defaults = ['Jimmy Çekimi','Drone Çekimi','Albüm Çekim','Pano Medya Herşey Dahil','Ekonomik Paket','Düğün Hikayesi','Nişan Çekimi','Nikah Çekimi'];
            foreach ($defaults as $index => $name) {
                $wpdb->insert($p . 'shoot_types', ['name' => $name, 'price' => 0, 'sort_order' => $index + 1, 'is_active' => 1], ['%s','%f','%d','%d']);
            }
            update_option('pano_medya_shoot_types_seeded', 1);
        }
        update_option('pano_medya_db_version', PANO_MEDYA_VERSION);
        PanoMedya_Portal::register_rewrite();
        flush_rewrite_rules();
    }
}
