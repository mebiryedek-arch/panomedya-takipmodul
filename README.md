# PANO MEDYA İş Takip

WordPress tabanlı iş, çekim, ekip ve finans yönetimi eklentisi için başlangıç sürümü.

## Gereksinimler
- WordPress 6.2+
- PHP 8.0+
- MySQL 5.7+ / MariaDB 10.4+

## Kurulum
1. `panomedya-takip.zip` dosyasını WordPress > Eklentiler > Yeni Ekle > Eklenti Yükle üzerinden yükleyin.
2. Eklentiyi etkinleştirin.
3. Yönetim panelindeki **PANO MEDYA** menüsünü açın.

## Mimari
- `panomedya-takip.php`: eklenti başlangıç noktası.
- `includes/class-installer.php`: dbDelta ile özel tablolar ve yetkiler.
- `includes/class-rest.php`: yetki kontrollü REST uçları, iş listeleme/oluşturma, takvim ve finans özeti.
- `includes/class-admin.php`: yönetim menüsü ve kontrol paneli.
- `assets/`: mobil uyumlu panel stili ve güvenli DOM oluşturma.

## Veri modeli
`clients`, `jobs`, `crew`, `assignments`, `transactions` tabloları oluşturulur.

## Güvenlik
REST uçları WordPress yetenek kontrolüyle korunur; girdiler sanitize edilir, SQL parametreleri hazırlanır ve panel çıktıları HTML escape edilir.

## Bilinen eksikler
Bu sürüm ilk çalışan iskelet niteliğindedir; üretim için tamamlanmış ürün değildir. Ekip üyesi bazlı çakışma ve atama akışları, müşteri/cari CRUD ve ekstre, tahsilat/gider CRUD, tam takvim arayüzü, PDF/Excel raporları, denetim günlüğü ve otomatik testler sonraki geliştirme adımlarıdır. Mevcut çakışma kontrolü tüm işleri genel olarak kontrol eder; aynı zaman diliminde farklı ekiplerin paralel işlerini henüz desteklemez.

## Test
WordPress ve MySQL entegrasyon testi bu geliştirme ortamında çalıştırılamadı. Canlıya almadan önce staging ortamında kurulum, yetki, REST nonce, çakışma ve mobil görünüm testleri yapılmalıdır.
