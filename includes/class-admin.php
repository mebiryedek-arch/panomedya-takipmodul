<?php
defined('ABSPATH') || exit;

final class PanoMedya_Admin {
    public static function init(): void {
        add_action('admin_menu', [self::class, 'menu']);
        add_action('admin_enqueue_scripts', [self::class, 'assets']);
    }

    public static function menu(): void {
        add_menu_page(
            'PANO MEDYA', 'PANO MEDYA', 'pano_manage_jobs',
            'panomedya', [self::class, 'render'], 'dashicons-video-alt3', 26
        );
    }

    public static function assets(string $hook): void {
        if ($hook !== 'toplevel_page_panomedya') return;
        wp_enqueue_style('panomedya-admin', PANO_MEDYA_URL . 'assets/admin.css', [], PANO_MEDYA_VERSION);
        wp_enqueue_script('panomedya-admin', PANO_MEDYA_URL . 'assets/admin.js', [], PANO_MEDYA_VERSION, true);
        wp_localize_script('panomedya-admin', 'PanoMedya', [
            'api' => esc_url_raw(rest_url('panomedya/v1/')),
            'nonce' => wp_create_nonce('wp_rest'),
            'canFinance' => current_user_can('pano_manage_finance'),
        ]);
    }

    public static function render(): void {
        if (!current_user_can('pano_manage_jobs')) wp_die(esc_html__('Bu sayfaya erişim yetkiniz yok.', 'panomedya'));
        ?>
        <div class="wrap pano-wrap">
            <header class="pano-header">
                <div><span class="pano-kicker">PRODUCTION MANAGEMENT</span><h1>PANO MEDYA <span>Kontrol Merkezi</span></h1></div>
                <span class="pano-live">● Sistem hazır</span>
            </header>
            <section class="pano-stats" aria-label="Özet göstergeler">
                <article><span>Aktif İşler</span><strong id="pano-job-count">—</strong><small>Planlanan ve devam eden</small></article>
                <article><span>Takvim Kayıtları</span><strong id="pano-calendar-count">—</strong><small>Yüklenen işler</small></article>
                <article class="pano-finance"><span>Finansal Bakiye</span><strong id="pano-balance">Yetki gerekli</strong><small>Gelir − gider</small></article>
            </section>
            <section class="pano-panel">
                <div class="pano-panel-heading"><div><h2>İş & Çekim Takibi</h2><p>Son oluşturulan operasyon kayıtları</p></div><button class="button button-primary" id="pano-refresh">Yenile</button></div>
                <div class="pano-table-wrap"><table class="widefat striped"><thead><tr><th>İş</th><th>Müşteri</th><th>Konum</th><th>Başlangıç</th><th>Durum</th></tr></thead><tbody id="pano-jobs"><tr><td colspan="5">Veriler yükleniyor…</td></tr></tbody></table></div>
            </section>
            <p class="pano-footnote">PANO MEDYA İş Takip · Veriler WordPress REST API üzerinden yetki kontrolüyle yüklenir.</p>
        </div>
        <?php
    }
}
