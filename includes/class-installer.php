<?php
defined('ABSPATH') || exit;

final class PanoMedya_Installer {
    public static function activate(): void {
        global $wpdb;
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        $charset = $wpdb->get_charset_collate();
        $prefix = $wpdb->prefix . 'pano_';
        $sql = [];
        $sql[] = "CREATE TABLE {$prefix}clients (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            name VARCHAR(190) NOT NULL,
            email VARCHAR(190) NULL,
            phone VARCHAR(40) NULL,
            tax_number VARCHAR(40) NULL,
            address TEXT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id), KEY name (name)
        ) $charset;";
        $sql[] = "CREATE TABLE {$prefix}jobs (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            client_id BIGINT UNSIGNED NULL,
            title VARCHAR(190) NOT NULL,
            job_type VARCHAR(80) NOT NULL DEFAULT 'production',
            status VARCHAR(30) NOT NULL DEFAULT 'planned',
            location VARCHAR(255) NULL,
            starts_at DATETIME NOT NULL,
            ends_at DATETIME NOT NULL,
            budget DECIMAL(12,2) NOT NULL DEFAULT 0,
            notes LONGTEXT NULL,
            created_by BIGINT UNSIGNED NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id), KEY schedule (starts_at, ends_at), KEY status (status), KEY client_id (client_id)
        ) $charset;";
        $sql[] = "CREATE TABLE {$prefix}crew (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            name VARCHAR(190) NOT NULL,
            role VARCHAR(100) NOT NULL,
            email VARCHAR(190) NULL,
            phone VARCHAR(40) NULL,
            active TINYINT(1) NOT NULL DEFAULT 1,
            PRIMARY KEY (id), KEY active (active)
        ) $charset;";
        $sql[] = "CREATE TABLE {$prefix}assignments (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            job_id BIGINT UNSIGNED NOT NULL,
            crew_id BIGINT UNSIGNED NOT NULL,
            duty VARCHAR(100) NULL,
            PRIMARY KEY (id), UNIQUE KEY job_crew (job_id, crew_id), KEY crew_id (crew_id)
        ) $charset;";
        $sql[] = "CREATE TABLE {$prefix}transactions (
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
            PRIMARY KEY (id), KEY date_kind (transaction_date, kind), KEY client_id (client_id), KEY job_id (job_id)
        ) $charset;";
        foreach ($sql as $statement) {
            dbDelta($statement);
        }
        add_role('pano_operator', 'PANO MEDYA Operatörü', ['read' => true, 'pano_manage_jobs' => true]);
        $admin = get_role('administrator');
        if ($admin && !$admin->has_cap('pano_manage_all')) {
            $admin->add_cap('pano_manage_all');
            $admin->add_cap('pano_manage_jobs');
            $admin->add_cap('pano_manage_finance');
        }
    }
}
