<?php
defined('ABSPATH') || exit;

final class PanoMedya_Admin {
    public static function init(): void {
        add_action('admin_menu', [self::class, 'menu']);
        add_action('admin_enqueue_scripts', [self::class, 'assets']);
    }

    public static function menu(): void {
        add_menu_page('PANO MEDYA', 'PANO MEDYA', 'pano_manage_jobs', 'panomedya', [self::class, 'render'], 'dashicons-video-alt3', 26);
    }

    public static function assets(string $hook): void {
        if ($hook !== 'toplevel_page_panomedya') return;
        wp_enqueue_style('panomedya-admin', PANO_MEDYA_URL . 'assets/admin.css', [], PANO_MEDYA_VERSION);
        wp_enqueue_script('panomedya-admin', PANO_MEDYA_URL . 'assets/admin.js', [], PANO_MEDYA_VERSION, true);
        wp_localize_script('panomedya-admin', 'PanoMedya', [
            'api' => esc_url_raw(rest_url('panomedya/v1/')),
            'nonce' => wp_create_nonce('wp_rest'),
            'canFinance' => current_user_can('pano_manage_finance') || current_user_can('pano_manage_all'),
        ]);
    }

    public static function render(): void {
        if (!current_user_can('pano_manage_jobs') && !current_user_can('pano_manage_all')) wp_die(esc_html__('Bu sayfaya erişim yetkiniz yok.', 'panomedya'));
        ?>
        <div class="wrap pano-wrap">
            <header class="pano-header">
                <div><span class="pano-kicker">PRODUCTION MANAGEMENT</span><h1>PANO MEDYA <span>Kontrol Merkezi</span></h1></div>
                <span class="pano-live">● Sistem hazır</span>
            </header>
            <section class="pano-stats" aria-label="Özet göstergeler">
                <article><span>Aktif İşler</span><strong id="pano-job-count">—</strong><small>Planlanan ve devam eden</small></article>
                <article><span>Takvim Kayıtları</span><strong id="pano-calendar-count">—</strong><small>Yüklenen işler</small></article>
                <article class="pano-finance"><span>Finansal Bakiye</span><strong id="pano-balance">—</strong><small>Gelir − gider</small></article>
            </section>
            <section class="pano-panel pano-create-panel">
                <div class="pano-panel-heading"><div><h2>Hızlı Kayıt Oluştur</h2><p>Yeni iş, müşteri ve ekip kayıtları ekleyin.</p></div></div>
                <div class="pano-forms">
                    <form id="pano-job-form" class="pano-form">
                        <h3>Yeni İş / Çekim</h3>
                        <label>İş adı<input name="title" required maxlength="190"></label>
                        <label>Müşteri<select name="client_id" id="pano-client-select"><option value="0">Müşteri seçin</option></select></label>
                        <div class="pano-form-grid"><label>Başlangıç<input type="datetime-local" name="starts_at" required></label><label>Bitiş<input type="datetime-local" name="ends_at" required></label></div>
                        <label>Konum<input name="location"></label>
                        <label>Bütçe (₺)<input type="number" name="budget" min="0" step="0.01" value="0"></label>
                        <label>Ekip üyeleri<select name="crew_ids" id="pano-crew-select" multiple size="4"></select></label>
                        <label>Notlar<textarea name="notes" rows="2"></textarea></label>
                        <button class="button button-primary" type="submit">İşi Kaydet</button>
                    </form>
                    <form id="pano-client-form" class="pano-form">
                        <h3>Yeni Müşteri</h3>
                        <label>Firma / kişi adı<input name="name" required></label>
                        <label>E-posta<input type="email" name="email"></label>
                        <label>Telefon<input name="phone"></label>
                        <label>Vergi no<input name="tax_number"></label>
                        <label>Adres<textarea name="address" rows="2"></textarea></label>
                        <button class="button button-primary" type="submit">Müşteriyi Kaydet</button>
                    </form>
                    <form id="pano-crew-form" class="pano-form">
                        <h3>Yeni Ekip Üyesi</h3>
                        <label>Ad soyad<input name="name" required></label>
                        <label>Görev / uzmanlık<input name="role" required placeholder="Kameraman, yönetmen…"></label>
                        <label>E-posta<input type="email" name="email"></label>
                        <label>Telefon<input name="phone"></label>
                        <button class="button button-primary" type="submit">Ekip Üyesini Kaydet</button>
                    </form>
                    <?php if (current_user_can('pano_manage_finance') || current_user_can('pano_manage_all')) : ?>
                    <form id="pano-transaction-form" class="pano-form">
                        <h3>Tahsilat / Gider</h3>
                        <label>Kayıt türü<select name="kind"><option value="income">Tahsilat / Gelir</option><option value="expense">Gider</option></select></label>
                        <label>Tutar (₺)<input name="amount" type="number" min="0.01" step="0.01" required></label>
                        <label>Tarih<input name="transaction_date" type="date" required></label>
                        <label>Kategori<input name="category" value="general"></label>
                        <label>Açıklama<textarea name="description" rows="2"></textarea></label>
                        <button class="button button-primary" type="submit">Finans Kaydını Ekle</button>
                    </form>
                    <?php endif; ?>
                </div>
                <p id="pano-form-message" class="pano-message" role="status" aria-live="polite"></p>
            </section>
            <section class="pano-panel pano-calendar-panel">
                <div class="pano-panel-heading"><div><h2>Çekim Takvimi</h2><p>Aylık görünümde planlanan işleri takip edin.</p></div>
                    <div class="pano-calendar-nav"><button class="button" id="pano-calendar-prev" type="button" aria-label="Önceki ay">‹</button><strong id="pano-calendar-title"></strong><button class="button" id="pano-calendar-next" type="button" aria-label="Sonraki ay">›</button></div>
                </div>
                <div class="pano-calendar-grid" id="pano-calendar" aria-live="polite"><p>Takvim yükleniyor…</p></div>
            </section>
            <section class="pano-panel">
                <div class="pano-panel-heading"><div><h2>İş & Çekim Takibi</h2><p>Son oluşturulan operasyon kayıtları</p></div><button class="button button-primary" id="pano-refresh" type="button">Yenile</button></div>
                <div class="pano-table-wrap"><table class="widefat striped"><thead><tr><th>İş</th><th>Müşteri</th><th>Konum</th><th>Başlangıç</th><th>İşlemler / Durum</th></tr></thead><tbody id="pano-jobs"><tr><td colspan="5">Veriler yükleniyor…</td></tr></tbody></table></div>
            </section>
            <p class="pano-footnote">PANO MEDYA İş Takip · Kayıtlar WordPress REST API üzerinden yetki kontrolüyle işlenir.</p>
        </div>
        <?php
    }
}
