# PANO MEDYA İş Takip

PANO MEDYA için WordPress tabanlı iş/çekim, müşteri, ekip ve temel finans takip eklentisi.

## Gereksinimler
- WordPress 6.2+
- PHP 8.0+
- MySQL 5.7+ veya MariaDB 10.4+

## Kurulum
1. Depoyu ZIP olarak indirin.
2. WordPress yönetim panelinde **Eklentiler → Yeni Ekle → Eklenti Yükle** adımından ZIP'i yükleyin.
3. Eklentiyi etkinleştirin.
4. Yönetim panelindeki **PANO MEDYA** menüsünü açın.

Etkinleştirme sırasında müşteri, iş, ekip, ekip ataması ve finans hareketi tabloları oluşturulur.

## Mevcut özellikler
- PANO MEDYA yönetim paneli ve mobil uyumlu hızlı kayıt formları.
- İş/çekim oluşturma ve listeleme.
- Takvim tarih aralığı sorgusu.
- İşe ekip üyesi atama; atanan ekip üyesinin aynı zaman aralığında başka işte olup olmadığını kontrol etme.
- Müşteri kaydı ve listeleme.
- Ekip üyesi kaydı ve listeleme.
- Tahsilat/gelir ve gider hareketi ekleme/listeleme.
- Finans toplamları ve müşteri bazlı cari hareket özeti.
- REST API uçlarında WordPress capability kontrolleri, nonce doğrulaması, girdi temizleme ve hazırlanmış SQL sorguları.

## REST uçları
- `GET/POST /wp-json/panomedya/v1/jobs`
- `GET /wp-json/panomedya/v1/calendar?from=YYYY-MM-DD%20HH:MM:SS&to=YYYY-MM-DD%20HH:MM:SS`
- `GET/POST /wp-json/panomedya/v1/clients`
- `GET /wp-json/panomedya/v1/clients/{id}/statement` (finans yetkisi)
- `GET/POST /wp-json/panomedya/v1/crew`
- `GET/POST /wp-json/panomedya/v1/transactions` (finans yetkisi)
- `GET /wp-json/panomedya/v1/finance/summary` (finans yetkisi)

## Veri tabloları
`wp_pano_clients`, `wp_pano_jobs`, `wp_pano_crew`, `wp_pano_assignments`, `wp_pano_transactions` (kurulumdaki WordPress tablo ön eki değişebilir).

## Güvenlik ve canlıya alma notları
REST uçları WordPress oturumu ve REST nonce ile çalışır; yetkiler rol bazında kontrol edilir. SQL değerleri prepare/insert kullanılarak işlenir, panel çıktıları HTML escape edilir. Canlıya almadan önce staging ortamında yedek alarak kurulum, yetki, form doğrulama, zaman çakışması, e-posta/telefon verileri ve mobil görünüm test edilmelidir.

## Henüz tamamlanmayanlar
Tam görsel takvim (hafta/ay sürükle-bırak), iş düzenleme/silme ve durum akışları, ekipman envanteri/ataması, müşteri düzenleme ve kapsamlı cari ekstre dışa aktarma, finans kayıtlarında düzenleme/silme ve dosya ekleri, PDF/Excel raporları, denetim günlüğü, otomatik birim/entegrasyon testleri sonraki geliştirme adımlarıdır.

**Test durumu:** Bu geliştirme oturumunda uzak GitHub dosyaları güncellendi; ancak WordPress, PHP ve MySQL çalıştırılan bir entegrasyon ortamı bulunmadığından PHP lint ve gerçek uygulama testi yapılamadı.


## Son eklenen özellik

- Aylık çekim takvimi: önceki/sonraki ay gezinme ve gün bazında planlanan işleri görüntüleme.
