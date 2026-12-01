# PANO MEDYA İş ve Çekim Takip Sistemi

PANO MEDYA için WordPress kullanıcı altyapısını kullanan, ön yüzde `/takip/` adresinden açılan özel operasyon portalı.

## Gereksinimler
- WordPress 6.2+
- PHP 8.0+
- MySQL 5.7+ veya MariaDB 10.4+
- WordPress kalıcı bağlantıları açık olmalı

## Kurulum
1. Depoyu ZIP olarak indirin.
2. WordPress yönetim panelinde **Eklentiler → Yeni Ekle → Eklenti Yükle** adımından ZIP'i yükleyin.
3. Eklentiyi etkinleştirin. Etkinleştirme veritabanı tablolarını oluşturur ve `/takip/` adresini tanımlar.
4. Yönetici kullanıcısıyla `https://alanadiniz.com/takip/` adresini açın.
5. Operatör erişimi verilecek kullanıcıya WordPress'te **PANO MEDYA Operatörü** rolünü atayın.

Portal kendi özel arayüzünü kullanır; günlük operasyon için WordPress yönetim menüsü kullanılmaz. Giriş WordPress'in güvenli oturum ve parola altyapısıyla yapılır. Portal erişimi için `pano_access` yetkisi aranır.

## Şu ana kadar eklenenler
- Ön yüzde `/takip/` portal yönlendirmesi ve oturum/yetki kontrolü.
- Responsive sol menü, daraltılabilir masaüstü menüsü ve mobil menü.
- Gerçek iş kayıtlarından genel bakış özeti.
- Salon işletmesi oluşturma/listeleme.
- İşletmeye bağlı sınırsız organizasyon alanı oluşturma/listeleme.
- İşletme ve alan kayıtlarında kullanım varsa fiziksel silme yerine arşivleme yaklaşımı.
- Çekim ekibi oluşturma/listeleme ve ekip üyelerini ekleme/listeleme.
- Ekiplerin zaman aralığı müsaitliğini sorgulayan sunucu tarafı REST uç noktası.
- WordPress tablo önekiyle yeni ilişkisel tablolar: işletmeler, alanlar, ekipler, ekip üyeleri, iş-ekip bağlantıları, iş tahsilatları, işletme cari hareketleri ve denetim günlüğü.
- Mevcut eski iş/müşteri/ekip/finans tabloları geçiş sırasında veri kaybını önlemek için korunmuştur.

## Geliştirme aşamaları
1. Portal iskeleti ve veri modeli — **kodlandı, gerçek WordPress kurulum testi bekliyor**.
2. Salon işletmeleri ve organizasyon alanları — **CRUD temel işlemleri kodlandı, gerçek WordPress/MySQL testi bekliyor**.
3. Ekip ve ekip üyesi temel CRUD — **kodlandı; iş atama entegrasyonu ve gerçek test bekliyor**.
4. İş kayıtları — **oluşturma, listeleme, durum güncelleme ve silme ekranları kodlandı; işletme/alan, müşteri ve ekip bağlantıları eklendi; ekip çakışma kontrolü sunucu tarafında çalışacak şekilde bağlandı. Gerçek WordPress/MySQL testi bekliyor.**
5. Haftalık program — **haftalık görünüm ve önceki/sonraki hafta gezinmesi kodlandı; gerçek test bekliyor.**
6. İş tahsilatları — **tahsilat/iade kaydı, iş bağlantısı ve toplam tahsilat özeti ekranı kodlandı; gerçek test bekliyor.**
7. Salon cari hesapları, raporlar, güvenlik ve mobil testler — sıradaki aşamalar.

## Güvenlik notları
- Portal yalnızca oturum açmış ve PANO yetkisi bulunan kullanıcılara açılır.
- REST istekleri WordPress REST nonce ve capability kontrolleriyle korunur.
- Veri sorguları hazırlanmış sorgular veya `$wpdb` yazma metotlarıyla çalıştırılır.
- İşletme/alan kayıtları ilişkili iş varken arşivlenemez.
- Eklentiyi kaldırmak operasyon verilerini otomatik silmez.

## Test durumu ve sınırlamalar
Bu geliştirme aşamasında kod GitHub `main` dalına kaydedildi. Bağlı bir WordPress/cPanel veritabanına erişim olmadığı için eklenti etkinleştirme, gerçek CRUD, yetki senaryoları ve tarayıcı testleri henüz çalıştırılmadı. Bu nedenle sistem canlıya kurulmuş veya tamamlanmış olarak değerlendirilmemelidir. Eksik modüller menüde görünür ancak hazır olmadıkları açıkça belirtilir.

## Veri modeli belgesi
Ayrıntılı mimari ve ilişki tasarımı: [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md)
