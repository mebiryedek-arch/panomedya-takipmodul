<?php
defined('ABSPATH') || exit;

final class PanoMedya_Admin {
    public static function init(): void {
        add_action('admin_menu', [self::class, 'menu']);

        add_action('admin_post_pano_save_app_user', [self::class, 'save_app_user']);
        add_action('admin_post_pano_save_app_settings', [self::class, 'save_app_settings']);
        add_action('admin_enqueue_scripts', [self::class, 'assets']);
    }

    public static function menu(): void {
        add_menu_page('PANO MEDYA', 'PANO MEDYA', 'install_plugins', 'panomedya', [self::class, 'render'], 'dashicons-video-alt3', 26);
        add_submenu_page('panomedya', 'Uygulama Kullanıcıları', 'Uygulama Kullanıcıları', 'install_plugins', 'pano-app-users', [self::class, 'render_app_users']);
        add_submenu_page('panomedya', 'Uygulama Ayarları', 'Uygulama Ayarları', 'manage_options', 'pano-app-settings', [self::class, 'render_app_settings']);

        add_submenu_page('panomedya', 'İş Durumları', 'İş Durumları', 'install_plugins', 'pano-job-statuses', [self::class, 'render_job_statuses']);
        add_submenu_page('panomedya', 'İş Kategorileri', 'İş Kategorileri', 'install_plugins', 'pano-job-categories', [self::class, 'render_job_categories']);
        add_submenu_page('panomedya', 'Çekim Türleri', 'Çekim Türleri', 'install_plugins', 'pano-shoot-types', [self::class, 'render_shoot_types']);

    }

    public static function assets(string $hook): void {
        $page = sanitize_key(wp_unslash($_GET['page'] ?? ''));
        if (!in_array($page, ['panomedya', 'pano-app-users', 'pano-shoot-types', 'pano-app-settings'], true)) return;
        wp_enqueue_style('panomedya-admin', PANO_MEDYA_URL . 'assets/admin.css', [], PANO_MEDYA_VERSION);
        if ($page === 'panomedya') return;
        if ($page === 'pano-app-settings') { wp_enqueue_media(); wp_add_inline_script('jquery', 'jQuery(function($){var frame;$("#pano-icon-choose").on("click",function(e){e.preventDefault();frame=wp.media({title:"Uygulama simgesi seç",button:{text:"Bu simgeyi kullan"},multiple:false,library:{type:"image"}});frame.on("select",function(){var item=frame.state().get("selection").first().toJSON();$("#pano-app-icon-url").val(item.url);$("#pano-app-icon-preview").attr("src",item.url).show();$("#pano-icon-clear").prop("hidden",false);});frame.open();});$("#pano-icon-clear").on("click",function(){$("#pano-app-icon-url").val("");$("#pano-app-icon-preview").hide();$(this).prop("hidden",true);});});'); return; }
        if ($page === 'pano-shoot-types') {
            wp_enqueue_script('panomedya-shoot-types', PANO_MEDYA_URL . 'assets/shoot-types.js', [], PANO_MEDYA_VERSION, true);
            wp_localize_script('panomedya-shoot-types', 'PanoMedyaTypes', [
                'api' => esc_url_raw(rest_url('panomedya/v1/')),
                'nonce' => wp_create_nonce('wp_rest'),
            ]);
            return;
        }
    }

    public static function render_app_users(): void {
        if (!current_user_can('install_plugins') && !current_user_can('manage_options')) wp_die(esc_html__('Bu sayfaya erişim yetkiniz yok.', 'panomedya'));
        $users = get_users(['role' => 'pano_operator', 'orderby' => 'display_name', 'order' => 'ASC']);
        $total_users = count($users);
        $active_users = 0;
        foreach ($users as $app_user) {
            if (get_user_meta($app_user->ID, 'pano_app_active', true) !== '0') $active_users++;
        }
        ?>
        <div class="wrap pano-users-wrap">
            <header class="pano-users-hero">
                <div class="pano-users-hero-copy">
                    <span class="pano-users-eyebrow">PANO MEDYA · YÖNETİM MERKEZİ</span>
                    <h1>Uygulama kullanıcıları</h1>
                    <p>Takip portalına erişen ekibinizi yönetin, hesap bilgilerini güncelleyin ve güvenli parola atayın.</p>
                </div>
                <div class="pano-users-hero-mark" aria-hidden="true"><span class="dashicons dashicons-shield-alt"></span></div>
            </header>

            <?php if (!empty($_GET['pano_saved'])) : ?>
                <div class="notice notice-success is-dismissible pano-users-notice"><p><strong>Kaydedildi.</strong> Uygulama hesabı bilgileri güncellendi.</p></div>
            <?php endif; ?>

            <section class="pano-users-metrics" aria-label="Kullanıcı özeti">
                <article><span class="dashicons dashicons-groups"></span><div><small>Toplam hesap</small><strong><?php echo esc_html((string) $total_users); ?></strong></div></article>
                <article><span class="dashicons dashicons-yes-alt"></span><div><small>Portal erişimi açık</small><strong><?php echo esc_html((string) $active_users); ?></strong></div></article>
                <article><span class="dashicons dashicons-lock"></span><div><small>Güvenlik</small><strong>Korunan</strong></div></article>
            </section>

            <div class="pano-users-layout">
                <section class="pano-users-panel pano-users-create">
                    <div class="pano-users-section-head">
                        <div><span class="pano-users-step">01 · YENİ HESAP</span><h2>Ekibine kullanıcı ekle</h2><p>Yeni ekip üyesi için portal giriş bilgilerini oluşturun.</p></div>
                        <span class="dashicons dashicons-user-plus"></span>
                    </div>
                    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="pano-users-form">
                        <input type="hidden" name="action" value="pano_save_app_user">
                        <input type="hidden" name="user_id" value="0">
                        <?php wp_nonce_field('pano_save_app_user'); ?>
                        <label><span>Kullanıcı adı <em>*</em></span><input class="regular-text" name="username" required autocomplete="off" placeholder="ornek.kullanici"></label>
                        <label><span>Görünen ad <em>*</em></span><input class="regular-text" name="display_name" required placeholder="Ad Soyad"></label>
                        <label><span>E-posta adresi</span><input class="regular-text" type="email" name="email" placeholder="ornek@firma.com"></label>
                        <label><span>Uygulama parolası <em>*</em></span><input class="regular-text" type="password" name="password" minlength="8" required autocomplete="new-password" placeholder="En az 8 karakter"></label>
                        <p class="pano-users-hint"><span class="dashicons dashicons-info-outline"></span> Bu parola yalnızca <code>/takip/</code> portalında kullanılır. WordPress yönetici parolasını değiştirmez.</p>
                        <button type="submit" class="button button-primary pano-users-submit"><span class="dashicons dashicons-plus-alt2"></span> Uygulama hesabı oluştur</button>
                    </form>
                </section>

                <section class="pano-users-panel pano-users-list">
                    <div class="pano-users-section-head">
                        <div><span class="pano-users-step">02 · HESAP YÖNETİMİ</span><h2>Mevcut kullanıcılar</h2><p>Hesap bilgilerini düzenleyin veya yeni parola belirleyin.</p></div>
                        <span class="pano-users-count"><?php echo esc_html((string) $total_users); ?> hesap</span>
                    </div>
                    <?php if (!$users) : ?>
                        <div class="pano-users-empty"><span class="dashicons dashicons-admin-users"></span><strong>Henüz uygulama hesabı yok</strong><p>İlk ekip hesabını oluşturduğunuzda burada listelenecek.</p></div>
                    <?php else : ?>
                        <div class="pano-users-cards">
                            <?php foreach ($users as $user) : ?>
                                <article class="pano-user-card">
                                    <div class="pano-user-card-top">
                                        <span class="pano-user-avatar"><?php echo esc_html(strtoupper(substr($user->display_name ?: $user->user_login, 0, 1))); ?></span>
                                        <div class="pano-user-identity"><strong><?php echo esc_html($user->display_name ?: $user->user_login); ?></strong><span>@<?php echo esc_html($user->user_login); ?></span></div>
                                        <span class="pano-user-state"><i></i> Uygulama hesabı</span>
                                    </div>
                                    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="pano-users-form pano-user-edit-form">
                                        <input type="hidden" name="action" value="pano_save_app_user">
                                        <input type="hidden" name="user_id" value="<?php echo esc_attr((string) $user->ID); ?>">
                                        <input type="hidden" name="username" value="<?php echo esc_attr($user->user_login); ?>">
                                        <?php wp_nonce_field('pano_save_app_user'); ?>
                                        <div class="pano-user-fields">
                                            <label><span>Görünen ad</span><input class="regular-text" name="display_name" required value="<?php echo esc_attr($user->display_name); ?>"></label>
                                            <label><span>E-posta</span><input class="regular-text" type="email" name="email" value="<?php echo esc_attr($user->user_email); ?>"></label>
                                            <label class="pano-user-password"><span>Yeni uygulama parolası</span><input class="regular-text" type="password" name="password" minlength="8" autocomplete="new-password" placeholder="Değiştirmeyeceksen boş bırak"></label>
                                        </div>
                                        <div class="pano-user-card-footer"><small>Parola boş bırakılırsa mevcut parola korunur.</small><button type="submit" class="button button-secondary pano-users-save"><span class="dashicons dashicons-saved"></span> Değişiklikleri kaydet</button></div>
                                    </form>
                                </article>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </section>
            </div>
            <p class="pano-users-footnote"><span class="dashicons dashicons-lock"></span> Parolalar güvenli parola özeti olarak saklanır; mevcut parolalar görüntülenemez.</p>
        </div>
        <?php
    }

    public static function save_app_user(): void {
        if (!current_user_can('install_plugins') && !current_user_can('manage_options')) wp_die(esc_html__('Yetkiniz yok.', 'panomedya'));
        check_admin_referer('pano_save_app_user');
        $id = absint($_POST['user_id'] ?? 0);
        $username = sanitize_user(wp_unslash($_POST['username'] ?? ''), true);
        $name = sanitize_text_field(wp_unslash($_POST['display_name'] ?? ''));
        $email = sanitize_email(wp_unslash($_POST['email'] ?? ''));
        $password = (string) wp_unslash($_POST['password'] ?? '');
        if ($name === '' || ($email !== '' && !is_email($email)) || ($password !== '' && strlen($password) < 8)) {
            wp_die('Ad, e-posta veya şifre bilgilerini kontrol edin. Şifre en az 8 karakter olmalıdır.');
        }
        if ($id) {
            $existing = get_user_by('id', $id);
            if (!$existing || !in_array('pano_operator', (array) $existing->roles, true)) wp_die('Uygulama hesabı bulunamadı.');
            $data = ['ID' => $id, 'display_name' => $name, 'user_email' => $email];
            if ($password !== '') update_user_meta($id, 'pano_app_password_hash', wp_hash_password($password));
            $result = wp_update_user($data);
        } else {
            if ($username === '' || strlen($password) < 8 || username_exists($username)) wp_die('Kullanıcı adı geçersiz, zaten kullanımda veya şifre eksik.');
            if ($email && email_exists($email)) wp_die('Bu e-posta adresi zaten kullanımda.');
            $result = wp_insert_user(['user_login' => $username, 'user_pass' => wp_generate_password(48, true, true), 'display_name' => $name, 'user_email' => $email, 'role' => 'pano_operator']);
            if (!is_wp_error($result)) {
                update_user_meta($result, 'pano_app_active', 1);
                update_user_meta($result, 'pano_app_password_hash', wp_hash_password($password));
            }
        }
        if (is_wp_error($result)) wp_die(esc_html($result->get_error_message()));
        wp_safe_redirect(add_query_arg(['page' => 'pano-app-users', 'pano_saved' => '1'], admin_url('admin.php')));
        exit;
    }


    public static function default_job_statuses(): array {
        return [
            'pending' => 'Bekliyor',
            'approved' => 'Onaylandı',
            'shot' => 'Çekim Yapıldı',
            'delivered' => 'Teslim Edildi',
            'cancelled' => 'İptal',
            'new' => 'Yeni',
            'planned' => 'Planlandı',
            'crew_assigned' => 'Ekip Atandı',
            'completed' => 'Tamamlandı',
            'in_progress' => 'Devam Ediyor',
        ];
    }

    public static function job_statuses(): array {
        $saved = get_option('pano_job_statuses', []);
        return is_array($saved) && $saved ? $saved : self::default_job_statuses();
    }

    public static function render_job_statuses(): void {
        if (!current_user_can('install_plugins') && !current_user_can('manage_options')) wp_die(esc_html__('Bu sayfaya erişim yetkiniz yok.', 'panomedya'));
        global $wpdb;
        $table = $wpdb->prefix . 'pano_jobs';
        $message = '';
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['pano_save_job_statuses'])) {
            check_admin_referer('pano_save_job_statuses');
            $old = self::job_statuses();
            $posted = isset($_POST['statuses']) && is_array($_POST['statuses']) ? wp_unslash($_POST['statuses']) : [];
            $next = [];
            $moves = [];
            foreach ($posted as $key => $row) {
                $key = sanitize_key($key);
                $label = sanitize_text_field($row['label'] ?? '');
                if ($key === '' || $label === '') continue;
                if (!empty($row['active'])) {
                    $next[$key] = $label;
                } elseif (isset($old[$key])) {
                    $replacement = sanitize_key($row['replacement'] ?? '');
                    if ($replacement === '' || (!isset($next[$replacement]) && !isset($old[$replacement]))) {
                        $message = 'Silinen her durum için aktarılacak bir durum seçin.';
                        break;
                    }
                    if ($replacement === $key) { $message = 'Bir durum kendisine aktarılamaz.'; break; }
                    $moves[$key] = $replacement;
                }
            }
            $new_key = sanitize_key(wp_unslash($_POST['new_key'] ?? ''));
            $new_label = sanitize_text_field(wp_unslash($_POST['new_label'] ?? ''));
            if (!$message && $new_key !== '' && $new_label !== '') {
                if (isset($old[$new_key]) || isset($next[$new_key])) $message = 'Bu durum kodu zaten kullanılıyor.';
                else $next[$new_key] = $new_label;
            }
            if (!$message && !$next) $message = 'En az bir durum aktif kalmalıdır.';
            if (!$message) {
                foreach ($moves as $from => $to) {
                    if (!isset($next[$to])) { $message = 'Aktarım hedefi aktif durumlar arasında olmalıdır.'; break; }
                }
            }
            if (!$message) {
                foreach ($moves as $from => $to) $wpdb->update($table, ['status' => $to], ['status' => $from], ['%s'], ['%s']);
                update_option('pano_job_statuses', $next, false);
                $message = 'İş durumları kaydedildi. Kullanılan durumlar seçtiğiniz hedefe aktarıldı.';
            }
        }
        $statuses = self::job_statuses();
        ?>
        <div class="wrap">
          <h1>PANO MEDYA – İş Durumları</h1>
          <p>Durum adlarını düzenleyin, yeni durum ekleyin. Kullanılan bir durumu kapatırken kayıtlarını başka bir aktif duruma aktarabilirsiniz.</p>
          <?php if ($message) : ?><div class="notice notice-info"><p><?php echo esc_html($message); ?></p></div><?php endif; ?>
          <form method="post">
            <?php wp_nonce_field('pano_save_job_statuses'); ?>
            <table class="widefat striped" style="max-width:900px">
              <thead><tr><th>Durum adı</th><th>Durum kodu</th><th>Aktif</th><th>Silinen kayıtları aktar</th></tr></thead>
              <tbody>
              <?php foreach ($statuses as $key => $label) : ?>
                <tr>
                  <td><input type="text" name="statuses[<?php echo esc_attr($key); ?>][label]" value="<?php echo esc_attr($label); ?>" required></td>
                  <td><code><?php echo esc_html($key); ?></code></td>
                  <td><label><input type="checkbox" name="statuses[<?php echo esc_attr($key); ?>][active]" value="1" checked> Aktif</label></td>
                  <td><select name="statuses[<?php echo esc_attr($key); ?>][replacement]"><option value="">Aktif bırakılırsa gerekmez</option><?php foreach ($statuses as $target => $target_label) : if ($target !== $key) : ?><option value="<?php echo esc_attr($target); ?>"><?php echo esc_html($target_label); ?></option><?php endif; endforeach; ?></select></td>
                </tr>
              <?php endforeach; ?>
              </tbody>
            </table>
            <h2>Yeni durum ekle</h2>
            <p><label>Durum kodu <input name="new_key" placeholder="ornek: odeme_bekliyor" pattern="[a-z0-9_-]+"></label>
            <label>Görünen ad <input name="new_label" placeholder="Ödeme Bekliyor"></label></p>
            <?php submit_button('Durumları Kaydet', 'primary', 'pano_save_job_statuses'); ?>
          </form>
        </div>
        <?php
    }


    public static function default_job_categories(): array {
        return [
            'bireysel' => ['label' => 'Bireysel', 'behavior' => 'individual'],
            'salon' => ['label' => 'Salon', 'behavior' => 'salon'],
            'kurumsal' => ['label' => 'Kurumsal', 'behavior' => 'corporate'],
        ];
    }

    public static function job_categories(): array {
        $saved = get_option('pano_job_categories', []);
        return is_array($saved) && $saved ? $saved : self::default_job_categories();
    }

    public static function render_job_categories(): void {
        if (!current_user_can('install_plugins') && !current_user_can('manage_options')) wp_die(esc_html__('Bu sayfaya erişim yetkiniz yok.', 'panomedya'));
        global $wpdb;
        $table = $wpdb->prefix . 'pano_jobs';
        $message = '';
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['pano_save_job_categories'])) {
            check_admin_referer('pano_save_job_categories');
            $old = self::job_categories();
            $posted = isset($_POST['categories']) && is_array($_POST['categories']) ? wp_unslash($_POST['categories']) : [];
            $next = [];
            $moves = [];
            foreach ($posted as $raw_key => $row) {
                $key = sanitize_key($raw_key);
                $label = sanitize_text_field($row['label'] ?? '');
                $behavior = sanitize_key($row['behavior'] ?? 'individual');
                if ($key === '' || $label === '') continue;
                if (!in_array($behavior, ['individual', 'salon', 'corporate'], true)) $behavior = 'individual';
                if (!empty($row['active'])) {
                    $next[$key] = ['label' => $label, 'behavior' => $behavior];
                } elseif (isset($old[$key])) {
                    $replacement = sanitize_key($row['replacement'] ?? '');
                    if ($replacement === '' || $replacement === $key) { $message = 'Silinecek kategori için farklı bir aktarım kategorisi seçin.'; break; }
                    $moves[$key] = $replacement;
                }
            }
            $new_label = sanitize_text_field(wp_unslash($_POST['new_label'] ?? ''));
            $new_behavior = sanitize_key(wp_unslash($_POST['new_behavior'] ?? 'individual'));
            if (!$message && $new_label !== '') {
                $new_key = sanitize_title(remove_accents($new_label));
                if ($new_key === '' || isset($old[$new_key]) || isset($next[$new_key])) $message = 'Bu kategori adı/kodu zaten kullanılıyor.';
                else {
                    if (!in_array($new_behavior, ['individual', 'salon', 'corporate'], true)) $new_behavior = 'individual';
                    $next[$new_key] = ['label' => $new_label, 'behavior' => $new_behavior];
                }
            }
            if (!$message && !$next) $message = 'En az bir kategori aktif kalmalıdır.';
            foreach ($moves as $from => $to) if (!isset($next[$to])) { $message = 'Aktarım hedefi aktif kategoriler arasında olmalıdır.'; break; }
            if (!$message) {
                foreach ($moves as $from => $to) $wpdb->update($table, ['category' => $to], ['category' => $from], ['%s'], ['%s']);
                update_option('pano_job_categories', $next, false);
                $message = 'Kategoriler kaydedildi. Silinen kategorilerdeki işler seçtiğiniz kategoriye aktarıldı.';
            }
        }
        $categories = self::job_categories();
        ?>
        <div class="wrap">
          <h1>PANO MEDYA – Kategoriler</h1>
          <p>Kategori adlarını düzenleyin, yeni kategori ekleyin veya kaldırın. Kaldırılan kategoride iş varsa önce başka bir kategoriye aktarılır. Davranış, iş formunda gösterilecek alanları belirler.</p>
          <?php if ($message) : ?><div class="notice notice-info"><p><?php echo esc_html($message); ?></p></div><?php endif; ?>
          <form method="post">
            <?php wp_nonce_field('pano_save_job_categories'); ?>
            <table class="widefat striped" style="max-width:1000px">
              <thead><tr><th>Kategori adı</th><th>Form davranışı</th><th>Kod</th><th>Aktif</th><th>İşleri aktar</th></tr></thead>
              <tbody>
              <?php foreach ($categories as $key => $category) : $label = is_array($category) ? ($category['label'] ?? $key) : $category; $behavior = is_array($category) ? ($category['behavior'] ?? 'individual') : ($key === 'salon' ? 'salon' : ($key === 'kurumsal' ? 'corporate' : 'individual')); ?>
                <tr>
                  <td><input type="text" name="categories[<?php echo esc_attr($key); ?>][label]" value="<?php echo esc_attr($label); ?>" required></td>
                  <td><select name="categories[<?php echo esc_attr($key); ?>][behavior]"><option value="individual" <?php selected($behavior, 'individual'); ?>>Bireysel alanları</option><option value="salon" <?php selected($behavior, 'salon'); ?>>Salon alanları</option><option value="corporate" <?php selected($behavior, 'corporate'); ?>>Kurumsal alanları</option></select></td>
                  <td><code><?php echo esc_html($key); ?></code></td>
                  <td><label><input type="checkbox" name="categories[<?php echo esc_attr($key); ?>][active]" value="1" checked> Aktif</label></td>
                  <td><select name="categories[<?php echo esc_attr($key); ?>][replacement]"><option value="">Aktifse gerekmez</option><?php foreach ($categories as $target => $target_category) : if ($target !== $key) : $target_label = is_array($target_category) ? ($target_category['label'] ?? $target) : $target_category; ?><option value="<?php echo esc_attr($target); ?>"><?php echo esc_html($target_label); ?></option><?php endif; endforeach; ?></select></td>
                </tr>
              <?php endforeach; ?>
              </tbody>
            </table>
            <h2>Yeni kategori ekle</h2>
            <p><label>Kategori adı <input name="new_label" placeholder="Örn. Etkinlik" /></label>
            <label>Form davranışı <select name="new_behavior"><option value="individual">Bireysel alanları</option><option value="salon">Salon alanları</option><option value="corporate">Kurumsal alanları</option></select></label></p>
            <?php submit_button('Kategorileri Kaydet', 'primary', 'pano_save_job_categories'); ?>
          </form>
        </div>
        <?php
    }

    public static function render_shoot_types(): void {
        if (!current_user_can('install_plugins') && !current_user_can('manage_options') && !current_user_can('pano_manage_settings') && !current_user_can('pano_manage_all')) wp_die(esc_html__('Bu sayfaya erişim yetkiniz yok.', 'panomedya'));
        global $wpdb;
        $types = $wpdb->get_results("SELECT id,name,price,color,sort_order FROM " . $wpdb->prefix . "pano_shoot_types WHERE is_active=1 ORDER BY sort_order,id", ARRAY_A);
        ?>
        <div class="wrap pano-types-wrap">
            <header class="pano-types-hero">
                <div><span class="pano-users-eyebrow">PANO MEDYA · OPERASYON TANIMLARI</span><h1>Çekim Türleri</h1><p>Çekim ve hizmet kalemlerinizi, ücretlerini ve takvim renklerini tek merkezden yönetin.</p></div>
                <span class="dashicons dashicons-art" aria-hidden="true"></span>
            </header>
            <div class="pano-types-info"><span class="dashicons dashicons-info-outline"></span><div><strong>Renkler takvimde kullanılır</strong><p>Her iş türü için belirlediğiniz renk, o türün seçildiği iş kayıtlarının takvim kartı zemininde gösterilir. Bir işte birden fazla tür varsa ilk seçilen türün rengi kullanılır.</p></div></div>
            <section class="pano-types-panel">
                <div class="pano-types-heading"><div><span class="pano-users-step">KATALOĞUNUZ</span><h2>Çekim türleri ve ücretler</h2><p>Tür ekleyin, adını veya ücretini güncelleyin; kullanmadıklarınızı listeden kaldırın.</p></div><span class="pano-types-total"><?php echo esc_html((string) count($types)); ?> aktif tür</span></div>
                <div class="pano-types-table-wrap">
                    <table class="widefat pano-types-table">
                        <thead><tr><th>Takvim rengi</th><th>Çekim türü adı</th><th>Standart ücret (₺)</th><th>Önizleme</th><th></th></tr></thead>
                        <tbody id="pano-shoot-types-rows">
                        <?php foreach ($types as $type) : $color = preg_match('/^#[0-9A-Fa-f]{6}$/', (string) ($type['color'] ?? '')) ? $type['color'] : '#4778B8'; ?>
                            <tr data-id="<?php echo esc_attr((string) $type['id']); ?>">
                                <td><input class="pano-type-color" type="color" value="<?php echo esc_attr($color); ?>" aria-label="Takvim rengi"></td>
                                <td><input class="pano-type-name" type="text" value="<?php echo esc_attr($type['name']); ?>" maxlength="190" required placeholder="Örn. Drone Çekimi"></td>
                                <td><input class="pano-type-price" type="number" min="0" step="0.01" value="<?php echo esc_attr((string) $type['price']); ?>"></td>
                                <td><span class="pano-type-preview" style="--type-color:<?php echo esc_attr($color); ?>"><?php echo esc_html($type['name']); ?></span></td>
                                <td><button type="button" class="button pano-type-remove">Kaldır</button></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <div class="pano-types-actions"><button type="button" class="button button-secondary" id="pano-type-add"><span class="dashicons dashicons-plus-alt2"></span> Yeni çekim türü ekle</button><button type="button" class="button button-primary" id="pano-type-save"><span class="dashicons dashicons-saved"></span> Değişiklikleri kaydet</button></div>
                <p id="pano-type-feedback" class="pano-types-feedback" role="status" aria-live="polite"></p>
            </section>
            <p class="pano-users-footnote"><span class="dashicons dashicons-shield-alt"></span> Değişiklikler kaydedildiğinde yeni iş formlarında ve takvimde kullanılır. Daha önce oluşturulmuş işlerin kayıtlı tür bilgileri korunur.</p>
        </div>
        <?php
    }


    public static function save_app_settings(): void {
        if (!current_user_can('manage_options')) wp_die('Bu işlem için yetkiniz yok.');
        check_admin_referer('pano_save_app_settings');
        $url = esc_url_raw(wp_unslash($_POST['app_icon_url'] ?? ''));
        if ($url && !wp_attachment_is_image(attachment_url_to_postid($url))) wp_die('Lütfen medya kütüphanesinden bir görsel seçin.');
        update_option('pano_app_icon_url', $url);
        flush_rewrite_rules();
        wp_safe_redirect(admin_url('admin.php?page=pano-app-settings&updated=1'));
        exit;
    }

    public static function render_app_settings(): void {
        if (!current_user_can('manage_options')) wp_die('Bu sayfaya erişim yetkiniz yok.');
        $icon = esc_url((string) get_option('pano_app_icon_url', ''));
        ?>
        <div class="wrap">
            <h1>PANO MEDYA · Uygulama Ayarları</h1>
            <p>Portalın ve telefona yüklenen uygulamanın simgesini seçin.</p>
            <?php if (!empty($_GET['updated'])) : ?><div class="notice notice-success is-dismissible"><p>Uygulama simgesi kaydedildi.</p></div><?php endif; ?>
            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" style="max-width:680px;background:#fff;border:1px solid #dcdcde;padding:24px;border-radius:12px">
                <input type="hidden" name="action" value="pano_save_app_settings">
                <?php wp_nonce_field('pano_save_app_settings'); ?>
                <h2 style="margin-top:0">Uygulama simgesi</h2>
                <p>Altın PANO MEDYA logonuzu önce Medya Kütüphanesi'ne yükleyin, ardından buradan seçin. Kare PNG veya WebP önerilir.</p>
                <input type="hidden" id="pano-app-icon-url" name="app_icon_url" value="<?php echo esc_attr($icon); ?>">
                <div style="display:flex;align-items:center;gap:18px;margin:18px 0">
                    <img id="pano-app-icon-preview" src="<?php echo $icon ?: esc_url(PANO_MEDYA_URL . 'assets/pano-icon.svg'); ?>" alt="Uygulama simgesi" style="width:112px;height:112px;object-fit:contain;border:1px solid #ddd;border-radius:18px;background:#f6f7f7;padding:6px">
                    <div><button type="button" class="button button-secondary" id="pano-icon-choose">Medya kütüphanesinden seç</button>
                    <button type="button" class="button" id="pano-icon-clear" <?php echo $icon ? '' : 'hidden'; ?>>Varsayılan simgeye dön</button></div>
                </div>
                <?php submit_button('Uygulama simgesini kaydet'); ?>
            </form>
        </div>
        <?php
    }

    public static function render(): void {
        if (!current_user_can('install_plugins') && !current_user_can('manage_options') && !current_user_can('pano_manage_jobs') && !current_user_can('pano_manage_all')) wp_die(esc_html__('Bu sayfaya erişim yetkiniz yok.', 'panomedya'));
        global $wpdb;
        $menu = [
            ['title'=>'Çekim Türleri','desc'=>'Çekim kalemleri, standart ücretler ve takvim renkleri','icon'=>'dashicons-art','url'=>admin_url('admin.php?page=pano-shoot-types'),'tag'=>'OPERASYON'],
            ['title'=>'İş Kategorileri','desc'=>'Bireysel, salon ve kurumsal iş akışları','icon'=>'dashicons-category','url'=>admin_url('admin.php?page=pano-job-categories'),'tag'=>'YAPILANDIRMA'],
            ['title'=>'İş Durumları','desc'=>'İş aşamalarını ve durum seçeneklerini yönetin','icon'=>'dashicons-yes-alt','url'=>admin_url('admin.php?page=pano-job-statuses'),'tag'=>'YAPILANDIRMA'],
            ['title'=>'Uygulama Kullanıcıları','desc'=>'Portal hesapları ve uygulama parolaları','icon'=>'dashicons-admin-users','url'=>admin_url('admin.php?page=pano-app-users'),'tag'=>'ERİŞİM'],
            ['title'=>'Uygulama Ayarları','desc'=>'PWA uygulama simgesini seçin','icon'=>'dashicons-smartphone','url'=>admin_url('admin.php?page=pano-app-settings'),'tag'=>'UYGULAMA'],
        ];
        $memory = ini_get('memory_limit');
        $upload = ini_get('upload_max_filesize');
        $server = isset($_SERVER['SERVER_SOFTWARE']) ? sanitize_text_field(wp_unslash($_SERVER['SERVER_SOFTWARE'])) : 'Belirtilmiyor';
        $db_version = $wpdb->db_version();
        ?>
        <div class="wrap pano-control-wrap">
            <header class="pano-control-hero"><div><span class="pano-users-eyebrow">PANO MEDYA · SİSTEM YÖNETİMİ</span><h1>Yönetim Merkezi</h1><p>Modül yapılandırmaları ve teknik sistem bilgileri. Bu ekran yalnızca yönetim araçlarını içerir.</p></div><span class="dashicons dashicons-admin-tools" aria-hidden="true"></span></header>
            <section class="pano-control-section"><div class="pano-control-section-head"><div><span class="pano-users-step">01 · YÖNETİM MODÜLLERİ</span><h2>Yapılandırma menüleri</h2><p>İlgili ayar ekranına doğrudan geçiş yapın.</p></div></div>
                <div class="pano-control-menu-grid">
                <?php foreach ($menu as $item) : ?>
                    <a class="pano-control-menu-card" href="<?php echo esc_url($item['url']); ?>"><span class="pano-control-menu-icon"><span class="dashicons <?php echo esc_attr($item['icon']); ?>"></span></span><span class="pano-control-menu-copy"><small><?php echo esc_html($item['tag']); ?></small><strong><?php echo esc_html($item['title']); ?></strong><em><?php echo esc_html($item['desc']); ?></em></span><span class="dashicons dashicons-arrow-right-alt2 pano-control-arrow"></span></a>
                <?php endforeach; ?>
                </div>
            </section>
            <section class="pano-control-section"><div class="pano-control-section-head"><div><span class="pano-users-step">02 · ORTAM BİLGİLERİ</span><h2>Teknik sistem bilgileri</h2><p>WordPress çalışma ortamının sunucu ve yazılım sürümleri.</p></div><span class="pano-control-status"><i></i> WordPress yanıt veriyor</span></div>
                <div class="pano-tech-grid">
                    <article><small>PHP Sürümü</small><strong><?php echo esc_html(PHP_VERSION); ?></strong><span>Sunucu PHP çalışma zamanı</span></article>
                    <article><small>WordPress Sürümü</small><strong><?php echo esc_html(get_bloginfo('version')); ?></strong><span>İçerik yönetim sistemi</span></article>
                    <article><small>PANO MEDYA Sürümü</small><strong><?php echo esc_html(PANO_MEDYA_VERSION); ?></strong><span>Kurulu eklenti sürümü</span></article>
                    <article><small>Veritabanı</small><strong><?php echo esc_html($db_version ?: '—'); ?></strong><span>MySQL / MariaDB sunucu sürümü</span></article>
                    <article><small>PHP Bellek Limiti</small><strong><?php echo esc_html($memory ?: '—'); ?></strong><span>PHP memory_limit</span></article>
                    <article><small>Yükleme Limiti</small><strong><?php echo esc_html($upload ?: '—'); ?></strong><span>PHP upload_max_filesize</span></article>
                    <article class="pano-tech-wide"><small>Sunucu Yazılımı</small><strong><?php echo esc_html($server); ?></strong><span>HTTP sunucu ortamı</span></article>
                    <article><small>Site Zaman Dilimi</small><strong><?php echo esc_html(wp_timezone_string() ?: 'UTC'); ?></strong><span><?php echo esc_html(wp_date('d.m.Y H:i:s')); ?></span></article>
                </div>
            </section>
            <footer class="pano-control-footer"><span class="dashicons dashicons-lock"></span> Teknik değerler sunucu ve WordPress yapılandırmasından okunur; bu ekrandan sistem ayarları değiştirilmez.</footer>
        </div>
        <?php
    }
}
