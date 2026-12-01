<?php
defined('ABSPATH') || exit;

final class PanoMedya_Portal {
    public static function init(): void {
        add_action('init', [self::class, 'register_rewrite']);
        add_action('template_redirect', [self::class, 'serve_service_worker'], -1);
        add_filter('query_vars', [self::class, 'query_vars']);
        add_action('template_redirect', [self::class, 'render'], 0);
    }

    public static function register_rewrite(): void {
        add_rewrite_rule('^takip/?$', 'index.php?pano_portal=1', 'top');
        add_rewrite_rule('^pano-portal-sw\\.js$', 'index.php?pano_sw=1', 'top');
    }

    public static function query_vars(array $vars): array {
        $vars[] = 'pano_portal';
        $vars[] = 'pano_sw';
        return $vars;
    }

    public static function serve_service_worker(): void {
        if (!get_query_var('pano_sw')) { return; }
        status_header(200);
        header('Content-Type: application/javascript; charset=utf-8');
        header('Service-Worker-Allowed: /takip/');
        header('Cache-Control: no-cache, must-revalidate');
        echo "const CACHE='pano-medya-static-v1';\nself.addEventListener('install',event=>event.waitUntil(self.skipWaiting()));\nself.addEventListener('activate',event=>event.waitUntil(caches.keys().then(keys=>Promise.all(keys.filter(key=>key!==CACHE).map(key=>caches.delete(key)))).then(()=>self.clients.claim())));\nself.addEventListener('fetch',event=>{const request=event.request,url=new URL(request.url);if(request.method!=='GET'||url.origin!==self.location.origin)return;if(url.pathname.includes('/wp-content/plugins/')&&url.pathname.includes('/assets/')){event.respondWith(caches.open(CACHE).then(async cache=>{const cached=await cache.match(request);try{const fresh=await fetch(request);if(fresh.ok)cache.put(request,fresh.clone());return fresh;}catch(error){if(cached)return cached;throw error;}}));return;}if(request.mode==='navigate'&&url.pathname.startsWith('/takip/')){event.respondWith(fetch(request).catch(()=>new Response('<!doctype html><html lang=\\'tr\\'><meta name=\\'viewport\\' content=\\'width=device-width,initial-scale=1\\'><title>Çevrimdışı</title><body style=\\'font:16px sans-serif;padding:2rem;background:#f5f7fa;color:#172235\\'><h2>Bağlantı yok</h2><p>PANO MEDYA portalını kullanmak için internet bağlantısı gerekiyor. Bağlantı gelince sayfayı yenileyin.</p></body></html>',{headers:{'Content-Type':'text/html; charset=utf-8'}})));}});";;
        exit;
    }

    public static function deactivate(): void {
        flush_rewrite_rules();
    }


    private static function render_login(): void {
        status_header(200);
        nocache_headers();
        $form = wp_login_form([
            'echo' => false,
            'redirect' => home_url('/takip/'),
            'form_id' => 'pano-login-form',
            'label_username' => 'Kullanıcı adı',
            'label_password' => 'Şifre',
            'label_remember' => 'Oturumumu açık tut',
            'label_log_in' => 'Giriş yap',
            'remember' => true,
        ]);
        ?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo('charset'); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?php echo esc_html__('PANO MEDYA Giriş', 'panomedya'); ?></title>
<?php wp_head(); ?>
</head>
<body class="pano-portal-body pano-login-body">
<main class="pano-login-shell">
    <section class="pano-login-card">
        <div class="pano-login-brand"><span class="pano-brand-mark">P</span><div><strong>PANO MEDYA</strong><small>OPERASYON MERKEZİ</small></div></div>
        <h1>Tekrar hoş geldiniz</h1>
        <p>Devam etmek için kullanıcı bilgilerinizle giriş yapın.</p>
        <?php echo $form; // WordPress tarafından oluşturulan giriş formu. ?>
        <small class="pano-login-foot">Yetkili PANO MEDYA kullanıcılarına özeldir.</small>
    </section>
</main>
<?php wp_footer(); ?>
</body>
</html><?php
    }

    public static function render(): void {
        if (!get_query_var('pano_portal')) {
            return;
        }

        wp_enqueue_style('pano-portal', PANO_MEDYA_URL . 'assets/portal.css', [], PANO_MEDYA_VERSION);
        wp_enqueue_style('pano-portal-ui', PANO_MEDYA_URL . 'assets/portal-ui.css', ['pano-portal'], PANO_MEDYA_VERSION);

        if (!is_user_logged_in()) {
            self::render_login();
            exit;
        }
        if (!current_user_can('pano_access') && !current_user_can('pano_manage_all')) {
            wp_die(esc_html__('Bu uygulamaya erişim yetkiniz bulunmuyor.', 'panomedya'), esc_html__('Erişim engellendi', 'panomedya'), ['response' => 403]);
        }

        wp_enqueue_script('pano-portal', PANO_MEDYA_URL . 'assets/portal.js', [], PANO_MEDYA_VERSION, true);
        wp_localize_script('pano-portal', 'PanoPortal', [
            'api' => esc_url_raw(rest_url('panomedya/v1/')),
            'nonce' => wp_create_nonce('wp_rest'),
            'canFinance' => current_user_can('pano_manage_finance') || current_user_can('pano_manage_all'),
            'user' => wp_get_current_user()->display_name,
            'logout' => wp_logout_url(home_url('/takip/')),
            'serviceWorker' => home_url('/pano-portal-sw.js'),
        ]);

        status_header(200);
        nocache_headers();
        ?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo('charset'); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#14243d">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
<link rel="manifest" href="<?php echo esc_url(PANO_MEDYA_URL . 'assets/manifest.webmanifest'); ?>">
<link rel="icon" type="image/svg+xml" href="<?php echo esc_url(PANO_MEDYA_URL . 'assets/pano-icon.svg'); ?>">
<link rel="apple-touch-icon" href="<?php echo esc_url(PANO_MEDYA_URL . 'assets/pano-icon.svg'); ?>">
<title><?php echo esc_html__('PANO MEDYA Takip', 'panomedya'); ?></title>
<?php wp_head(); ?>
</head>
<body class="pano-portal-body">
<div class="pano-app" id="pano-app">
    <aside class="pano-sidebar" id="pano-sidebar">
        <a class="pano-brand" href="<?php echo esc_url(home_url('/takip/')); ?>"><span class="pano-brand-mark">P</span><span class="pano-brand-copy"><strong>PANO MEDYA</strong><small>OPERASYON MERKEZİ</small></span></a>
        <button class="pano-sidebar-toggle" id="pano-sidebar-toggle" type="button" aria-label="Menüyü daralt"><span>⇤</span></button>
        <nav class="pano-nav" aria-label="Ana menü">
            <a class="is-active" href="#overview" data-page="overview" title="Genel Bakış"><span>◫</span><b>Genel Bakış</b></a>
            <a href="#schedule" data-page="schedule" title="Aylık Takvim"><span>▦</span><b>Aylık Takvim</b></a>
            <a href="#jobs" data-page="jobs" title="İş Kayıtları"><span>▤</span><b>İş Kayıtları</b></a>
            <a href="#clients" data-page="clients" title="Müşteriler"><span>♙</span><b>Müşteriler</b></a>
            <a href="#new-job" data-page="new-job" title="Yeni İş Ekle"><span>＋</span><b>Yeni İş Ekle</b></a>
            <a href="#businesses" data-page="businesses" title="Salon İşletmeleri"><span>⌂</span><b>Salon İşletmeleri</b></a>
            <a href="#crews" data-page="crews" title="Çekim Ekipleri"><span>♧</span><b>Çekim Ekipleri</b></a>
            <a href="#accounts" data-page="accounts" title="Cari Hesaplar"><span>₺</span><b>Cari Hesaplar</b></a>
            <a href="#reports" data-page="reports" title="Raporlar"><span>▥</span><b>Raporlar</b></a>
            <a href="#settings" data-page="settings" title="Ayarlar"><span>⚙</span><b>Ayarlar</b></a>
        </nav>
        <div class="pano-sidebar-bottom"><span class="pano-user-avatar"><?php echo esc_html(substr(wp_get_current_user()->display_name, 0, 1)); ?></span><span class="pano-user-copy"><strong><?php echo esc_html(wp_get_current_user()->display_name); ?></strong><small>Yetkili kullanıcı</small></span><a href="<?php echo esc_url(wp_logout_url(home_url('/takip/'))); ?>" aria-label="Çıkış yap" title="Çıkış yap">↪</a></div>
    </aside>
    <div class="pano-mobile-backdrop" id="pano-mobile-backdrop" aria-hidden="true"></div>
    <div class="pano-main">
        <header class="pano-topbar"><button class="pano-mobile-menu" id="pano-mobile-menu" type="button" aria-label="Menüyü aç" aria-controls="pano-sidebar" aria-expanded="false">☰</button><div><span class="pano-breadcrumb">PANO MEDYA</span><h1 id="pano-page-title">Genel Bakış</h1></div><div class="pano-topbar-right"><span class="pano-date" id="pano-current-date"></span><span class="pano-status-dot">Sistem aktif</span></div></header>
        <main class="pano-content" id="pano-content"><section class="pano-loading">Uygulama hazırlanıyor…</section></main>
        <footer class="pano-footer">PANO MEDYA İş ve Çekim Takip Sistemi <span>v<?php echo esc_html(PANO_MEDYA_VERSION); ?></span></footer>
    </div>
</div>
<?php wp_footer(); ?>
</body>
</html><?php
        exit;
    }
}
, 'index.php?pano_portal=1', 'top');
        add_rewrite_rule('^pano-portal-sw\\.js
    }

    public static function query_vars(array $vars): array {
        $vars[] = 'pano_portal';
        return $vars;
    }

    public static function deactivate(): void {
        flush_rewrite_rules();
    }


    private static function render_login(): void {
        status_header(200);
        nocache_headers();
        $form = wp_login_form([
            'echo' => false,
            'redirect' => home_url('/takip/'),
            'form_id' => 'pano-login-form',
            'label_username' => 'Kullanıcı adı',
            'label_password' => 'Şifre',
            'label_remember' => 'Oturumumu açık tut',
            'label_log_in' => 'Giriş yap',
            'remember' => true,
        ]);
        ?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo('charset'); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?php echo esc_html__('PANO MEDYA Giriş', 'panomedya'); ?></title>
<?php wp_head(); ?>
</head>
<body class="pano-portal-body pano-login-body">
<main class="pano-login-shell">
    <section class="pano-login-card">
        <div class="pano-login-brand"><span class="pano-brand-mark">P</span><div><strong>PANO MEDYA</strong><small>OPERASYON MERKEZİ</small></div></div>
        <h1>Tekrar hoş geldiniz</h1>
        <p>Devam etmek için kullanıcı bilgilerinizle giriş yapın.</p>
        <?php echo $form; // WordPress tarafından oluşturulan giriş formu. ?>
        <small class="pano-login-foot">Yetkili PANO MEDYA kullanıcılarına özeldir.</small>
    </section>
</main>
<?php wp_footer(); ?>
</body>
</html><?php
    }

    public static function render(): void {
        if (!get_query_var('pano_portal')) {
            return;
        }

        wp_enqueue_style('pano-portal', PANO_MEDYA_URL . 'assets/portal.css', [], PANO_MEDYA_VERSION);
        wp_enqueue_style('pano-portal-ui', PANO_MEDYA_URL . 'assets/portal-ui.css', ['pano-portal'], PANO_MEDYA_VERSION);

        if (!is_user_logged_in()) {
            self::render_login();
            exit;
        }
        if (!current_user_can('pano_access') && !current_user_can('pano_manage_all')) {
            wp_die(esc_html__('Bu uygulamaya erişim yetkiniz bulunmuyor.', 'panomedya'), esc_html__('Erişim engellendi', 'panomedya'), ['response' => 403]);
        }

        wp_enqueue_script('pano-portal', PANO_MEDYA_URL . 'assets/portal.js', [], PANO_MEDYA_VERSION, true);
        wp_localize_script('pano-portal', 'PanoPortal', [
            'api' => esc_url_raw(rest_url('panomedya/v1/')),
            'nonce' => wp_create_nonce('wp_rest'),
            'canFinance' => current_user_can('pano_manage_finance') || current_user_can('pano_manage_all'),
            'user' => wp_get_current_user()->display_name,
            'logout' => wp_logout_url(home_url('/takip/')),
        ]);

        status_header(200);
        nocache_headers();
        ?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo('charset'); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?php echo esc_html__('PANO MEDYA Takip', 'panomedya'); ?></title>
<?php wp_head(); ?>
</head>
<body class="pano-portal-body">
<div class="pano-app" id="pano-app">
    <aside class="pano-sidebar" id="pano-sidebar">
        <a class="pano-brand" href="<?php echo esc_url(home_url('/takip/')); ?>"><span class="pano-brand-mark">P</span><span class="pano-brand-copy"><strong>PANO MEDYA</strong><small>OPERASYON MERKEZİ</small></span></a>
        <button class="pano-sidebar-toggle" id="pano-sidebar-toggle" type="button" aria-label="Menüyü daralt"><span>⇤</span></button>
        <nav class="pano-nav" aria-label="Ana menü">
            <a class="is-active" href="#overview" data-page="overview" title="Genel Bakış"><span>◫</span><b>Genel Bakış</b></a>
            <a href="#schedule" data-page="schedule" title="Aylık Takvim"><span>▦</span><b>Aylık Takvim</b></a>
            <a href="#jobs" data-page="jobs" title="İş Kayıtları"><span>▤</span><b>İş Kayıtları</b></a>
            <a href="#clients" data-page="clients" title="Müşteriler"><span>♙</span><b>Müşteriler</b></a>
            <a href="#new-job" data-page="new-job" title="Yeni İş Ekle"><span>＋</span><b>Yeni İş Ekle</b></a>
            <a href="#businesses" data-page="businesses" title="Salon İşletmeleri"><span>⌂</span><b>Salon İşletmeleri</b></a>
            <a href="#crews" data-page="crews" title="Çekim Ekipleri"><span>♧</span><b>Çekim Ekipleri</b></a>
            <a href="#accounts" data-page="accounts" title="Cari Hesaplar"><span>₺</span><b>Cari Hesaplar</b></a>
            <a href="#reports" data-page="reports" title="Raporlar"><span>▥</span><b>Raporlar</b></a>
            <a href="#settings" data-page="settings" title="Ayarlar"><span>⚙</span><b>Ayarlar</b></a>
        </nav>
        <div class="pano-sidebar-bottom"><span class="pano-user-avatar"><?php echo esc_html(substr(wp_get_current_user()->display_name, 0, 1)); ?></span><span class="pano-user-copy"><strong><?php echo esc_html(wp_get_current_user()->display_name); ?></strong><small>Yetkili kullanıcı</small></span><a href="<?php echo esc_url(wp_logout_url(home_url('/takip/'))); ?>" aria-label="Çıkış yap" title="Çıkış yap">↪</a></div>
    </aside>
    <div class="pano-main">
        <header class="pano-topbar"><button class="pano-mobile-menu" id="pano-mobile-menu" type="button" aria-label="Menüyü aç">☰</button><div><span class="pano-breadcrumb">PANO MEDYA</span><h1 id="pano-page-title">Genel Bakış</h1></div><div class="pano-topbar-right"><span class="pano-date" id="pano-current-date"></span><span class="pano-status-dot">Sistem aktif</span></div></header>
        <main class="pano-content" id="pano-content"><section class="pano-loading">Uygulama hazırlanıyor…</section></main>
        <footer class="pano-footer">PANO MEDYA İş ve Çekim Takip Sistemi <span>v<?php echo esc_html(PANO_MEDYA_VERSION); ?></span></footer>
    </div>
</div>
<?php wp_footer(); ?>
</body>
</html><?php
        exit;
    }
}
, 'index.php?pano_sw=1', 'top');
    }

    public static function query_vars(array $vars): array {
        $vars[] = 'pano_portal';
        return $vars;
    }

    public static function deactivate(): void {
        flush_rewrite_rules();
    }


    private static function render_login(): void {
        status_header(200);
        nocache_headers();
        $form = wp_login_form([
            'echo' => false,
            'redirect' => home_url('/takip/'),
            'form_id' => 'pano-login-form',
            'label_username' => 'Kullanıcı adı',
            'label_password' => 'Şifre',
            'label_remember' => 'Oturumumu açık tut',
            'label_log_in' => 'Giriş yap',
            'remember' => true,
        ]);
        ?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo('charset'); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?php echo esc_html__('PANO MEDYA Giriş', 'panomedya'); ?></title>
<?php wp_head(); ?>
</head>
<body class="pano-portal-body pano-login-body">
<main class="pano-login-shell">
    <section class="pano-login-card">
        <div class="pano-login-brand"><span class="pano-brand-mark">P</span><div><strong>PANO MEDYA</strong><small>OPERASYON MERKEZİ</small></div></div>
        <h1>Tekrar hoş geldiniz</h1>
        <p>Devam etmek için kullanıcı bilgilerinizle giriş yapın.</p>
        <?php echo $form; // WordPress tarafından oluşturulan giriş formu. ?>
        <small class="pano-login-foot">Yetkili PANO MEDYA kullanıcılarına özeldir.</small>
    </section>
</main>
<?php wp_footer(); ?>
</body>
</html><?php
    }

    public static function render(): void {
        if (!get_query_var('pano_portal')) {
            return;
        }

        wp_enqueue_style('pano-portal', PANO_MEDYA_URL . 'assets/portal.css', [], PANO_MEDYA_VERSION);
        wp_enqueue_style('pano-portal-ui', PANO_MEDYA_URL . 'assets/portal-ui.css', ['pano-portal'], PANO_MEDYA_VERSION);

        if (!is_user_logged_in()) {
            self::render_login();
            exit;
        }
        if (!current_user_can('pano_access') && !current_user_can('pano_manage_all')) {
            wp_die(esc_html__('Bu uygulamaya erişim yetkiniz bulunmuyor.', 'panomedya'), esc_html__('Erişim engellendi', 'panomedya'), ['response' => 403]);
        }

        wp_enqueue_script('pano-portal', PANO_MEDYA_URL . 'assets/portal.js', [], PANO_MEDYA_VERSION, true);
        wp_localize_script('pano-portal', 'PanoPortal', [
            'api' => esc_url_raw(rest_url('panomedya/v1/')),
            'nonce' => wp_create_nonce('wp_rest'),
            'canFinance' => current_user_can('pano_manage_finance') || current_user_can('pano_manage_all'),
            'user' => wp_get_current_user()->display_name,
            'logout' => wp_logout_url(home_url('/takip/')),
        ]);

        status_header(200);
        nocache_headers();
        ?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo('charset'); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?php echo esc_html__('PANO MEDYA Takip', 'panomedya'); ?></title>
<?php wp_head(); ?>
</head>
<body class="pano-portal-body">
<div class="pano-app" id="pano-app">
    <aside class="pano-sidebar" id="pano-sidebar">
        <a class="pano-brand" href="<?php echo esc_url(home_url('/takip/')); ?>"><span class="pano-brand-mark">P</span><span class="pano-brand-copy"><strong>PANO MEDYA</strong><small>OPERASYON MERKEZİ</small></span></a>
        <button class="pano-sidebar-toggle" id="pano-sidebar-toggle" type="button" aria-label="Menüyü daralt"><span>⇤</span></button>
        <nav class="pano-nav" aria-label="Ana menü">
            <a class="is-active" href="#overview" data-page="overview" title="Genel Bakış"><span>◫</span><b>Genel Bakış</b></a>
            <a href="#schedule" data-page="schedule" title="Aylık Takvim"><span>▦</span><b>Aylık Takvim</b></a>
            <a href="#jobs" data-page="jobs" title="İş Kayıtları"><span>▤</span><b>İş Kayıtları</b></a>
            <a href="#clients" data-page="clients" title="Müşteriler"><span>♙</span><b>Müşteriler</b></a>
            <a href="#new-job" data-page="new-job" title="Yeni İş Ekle"><span>＋</span><b>Yeni İş Ekle</b></a>
            <a href="#businesses" data-page="businesses" title="Salon İşletmeleri"><span>⌂</span><b>Salon İşletmeleri</b></a>
            <a href="#crews" data-page="crews" title="Çekim Ekipleri"><span>♧</span><b>Çekim Ekipleri</b></a>
            <a href="#accounts" data-page="accounts" title="Cari Hesaplar"><span>₺</span><b>Cari Hesaplar</b></a>
            <a href="#reports" data-page="reports" title="Raporlar"><span>▥</span><b>Raporlar</b></a>
            <a href="#settings" data-page="settings" title="Ayarlar"><span>⚙</span><b>Ayarlar</b></a>
        </nav>
        <div class="pano-sidebar-bottom"><span class="pano-user-avatar"><?php echo esc_html(substr(wp_get_current_user()->display_name, 0, 1)); ?></span><span class="pano-user-copy"><strong><?php echo esc_html(wp_get_current_user()->display_name); ?></strong><small>Yetkili kullanıcı</small></span><a href="<?php echo esc_url(wp_logout_url(home_url('/takip/'))); ?>" aria-label="Çıkış yap" title="Çıkış yap">↪</a></div>
    </aside>
    <div class="pano-main">
        <header class="pano-topbar"><button class="pano-mobile-menu" id="pano-mobile-menu" type="button" aria-label="Menüyü aç">☰</button><div><span class="pano-breadcrumb">PANO MEDYA</span><h1 id="pano-page-title">Genel Bakış</h1></div><div class="pano-topbar-right"><span class="pano-date" id="pano-current-date"></span><span class="pano-status-dot">Sistem aktif</span></div></header>
        <main class="pano-content" id="pano-content"><section class="pano-loading">Uygulama hazırlanıyor…</section></main>
        <footer class="pano-footer">PANO MEDYA İş ve Çekim Takip Sistemi <span>v<?php echo esc_html(PANO_MEDYA_VERSION); ?></span></footer>
    </div>
</div>
<?php wp_footer(); ?>
</body>
</html><?php
        exit;
    }
}
