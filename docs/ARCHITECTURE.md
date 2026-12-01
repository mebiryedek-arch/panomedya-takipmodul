# PANO MEDYA Takip — Mimari ve Veri Modeli

## 1. Ürün sınırları

Bu proje WordPress eklentisidir. WordPress; kimlik doğrulama, oturum, roller/yetkiler ve MySQL bağlantısını sağlar. Günlük kullanım arayüzü WordPress yönetim ekranından bağımsız, ön yüzde `/takip/` uygulama sayfası olarak sunulur. Uygulama yalnızca oturum açmış ve PANO yetkisi olan kullanıcılara açıktır.

Kapsam: çekim işlerinin kaydı ve programlanması, salon/organizasyon alanı ilişkileri, ekip ataması ve zaman çakışması kontrolü, iş tahsilatları, salon cari hareketleri ve operasyon raporları. Genel muhasebe, bordro ve düğün organizasyon yönetimi kapsam dışıdır.

## 2. Uygulama katmanları

- **WordPress entegrasyonu:** Eklenti yaşam döngüsü, özel roller/capability'ler, oturum kontrolü, nonce ve uygulama sayfası yönlendirmesi.
- **Veri katmanı:** `$wpdb`, tablo adları için `$wpdb->prefix`, tüm kullanıcı girdilerinde prepare/insert/update/delete ve kontrollü transaction kullanımı.
- **İş kuralları:** İş durum geçişleri, bakiye hesapları, salon-işletme doğrulaması ve ekip zaman çakışması denetimi.
- **REST katmanı:** `panomedya/v1` altında JSON uçları. Her uçta giriş doğrulaması, nonce ve capability kontrolü.
- **Arayüz:** Ayrı PHP görünüm parçaları, CSS ve JavaScript. Mobil kenar menüsü; genel bakış, işler, haftalık program, işletmeler, ekipler, cari, raporlar ve ayarlar.
- **Dışa aktarma:** İlk sürümde tarayıcı yazdırma için yazdırma stili; PDF olarak kaydetme tarayıcının yazdırma/PDF özelliğiyle. Sunucu taraflı PDF kütüphanesi ancak gereksinim doğarsa eklenir.

## 3. Veri modeli

Tüm tablolar WordPress tablo öneki + `pano_` ile adlandırılır. Tarih/saat değerleri WordPress sitesinin saat dilimine göre saklanır. Para alanları `DECIMAL(12,2)`; kimlikler `BIGINT UNSIGNED`. Kayıtların çoğunda `created_at`, `updated_at`, gerektiğinde `is_active` veya `archived_at` bulunur.

### Tablolar

1. **businesses** — Salon işletmeleri: ad, yetkili kişi, telefon, adres, anlaşma bilgisi, açıklama, aktiflik.
2. **venues** — Organizasyon alanları: `business_id`, alan adı, açıklama, aktiflik. Bir işletmeye çok sayıda alan bağlanır.
3. **clients** — Müşteriler: ad, telefon, e-posta, adres, not.
4. **crews** — Çekim ekipleri: ekip adı, sorumlu, telefon, açıklama, aktiflik.
5. **crew_members** — Ekip üyeleri: `crew_id`, ad, görev, telefon, aktiflik.
6. **jobs** — İş kaydı: otomatik iş numarası, `client_id`, isteğe bağlı `business_id` ve `venue_id`, iş türü, durum, çekim tarihi, başlangıç/bitiş saati, konum, anlaşılan ücret, açıklama, arşiv bilgisi.
7. **job_crews** — İş-ekip çoktan çoğa ilişkisi: `job_id`, `crew_id`, görev notu. Aynı ekip aynı işe bir kez atanır.
8. **job_payments** — İş tahsilatları: `job_id`, tarih, tutar, yöntem, açıklama, oluşturan kullanıcı. Kapora da ilk tahsilat olarak burada tutulur; toplam tahsilat bu tablodan hesaplanır.
9. **business_ledger** — Salon işletmesi cari hareketleri: `business_id`, isteğe bağlı `job_id`, tarih, hareket türü (borç/alacak), tutar, açıklama. İş tahsilatlarından bağımsızdır; aynı ödeme iki kez sayılmaz.
10. **audit_log** — Önemli ekleme, güncelleme, arşivleme ve tahsilat işlemlerinin kullanıcı/tarih/işlem özeti. Hassas oturum bilgisi saklanmaz.

### İlişki ve silme politikası

- `businesses 1—N venues`; `businesses 1—N jobs` (işletme bağı isteğe bağlı); `venues 1—N jobs` (alan bağı isteğe bağlı).
- `clients 1—N jobs`; `jobs N—N crews` üzerinden `job_crews`; `crews 1—N crew_members`.
- `jobs 1—N job_payments`; `businesses 1—N business_ledger`.
- İşletme, salon, müşteri ve ekipler ilişkili geçmiş kayıt varsa fiziksel silinmez; pasife alınır/arşivlenir. İş tahsilatları iş kaydı silindiğinde kaybolmaz; iş arşivlenir.
- `venue_id` girilmişse sunucu, salonun seçilen `business_id` altında olduğunu doğrular. Salon seçimi zorunlu değildir.

## 4. Kritik iş kuralları

### Ekip çakışması

Bir işin zaman aralığı `[başlangıç, bitiş)` kabul edilir. Aynı ekip için çakışma koşulu:
`mevcut_baslangic < yeni_bitis AND mevcut_bitis > yeni_baslangic`.
Böylece bir işin bitişi diğerinin başlangıcına eşitse çakışma sayılmaz. İptal edilmiş/arşivlenmiş işler çakışma hesabına girmez. Kontrol hem iş oluşturma hem düzenleme sırasında, sunucu tarafında yapılır. Yanıtta çakışan işin numarası, tarihi ve saati döndürülür; kullanıcı ekip değiştirebilir. Kaydetme sırasında eşzamanlı istek yarışları için mümkün olan yerde transaction ve ekip bazlı kilitleme uygulanır.

### İş ve tahsilat

İş durumları: `new`, `planned`, `crew_assigned`, `shot`, `completed`, `cancelled`. Kullanıcı arayüzünde Türkçe karşılıkları gösterilir. İptal edilen işler varsayılan takvim ve çakışma sorgularında hariç tutulur.

`toplam_tahsilat = SUM(job_payments.amount)`.
`kalan_bakiye = agreed_fee - toplam_tahsilat`.
Kapora ayrı bir bakiye alanı olarak çoğaltılmaz; ödeme kaydı türü/etiketi ile gösterilir. Negatif kalan bakiye varsa fazla tahsilat olarak açıkça belirtilir.

Salon cari bakiyesi yalnızca `business_ledger` hareketlerinden hesaplanır. İş tahsilatları otomatik olarak salon cari hareketi oluşturmaz; böylece aynı tutar mükerrer sayılmaz. İşletmeyle mahsuplaşma gerektiğinde kullanıcı açık bir cari hareket oluşturur.

## 5. Güvenlik

- REST uçları giriş yapmış kullanıcı, `wp_rest` nonce ve ilgili capability kontrolü ister.
- Finans görüntüleme/yazma yetkileri operasyon yetkilerinden ayrılır.
- Tüm alanlar sunucuda tür, uzunluk, tarih ve aralık bakımından doğrulanır; metin alanları sanitize edilir.
- SQL sorgularında `$wpdb->prepare()`; yazmalarda `$wpdb->insert/update/delete` kullanılır.
- HTML çıktıları bağlama uygun `esc_html`, `esc_attr`, `esc_url` ile kaçışlanır.
- Silme/arşivleme ve tahsilat işlemleri için kullanıcı onayı ve sunucu tarafı yetki kontrolü bulunur.
- Eklenti kaldırılırken operasyon verileri varsayılan olarak silinmez. Veriyi silen uninstall seçeneği ayrı ve açık onaylı olmalıdır.
- Hata yanıtları SQL, dosya yolu, kimlik bilgisi veya stack trace içermez.

## 6. Ekranlar ve teslim sırası

1. Eklenti iskeleti, uygulama sayfası, roller, tablolar ve kurulum/güncelleme sürümleme.
2. Salon işletmesi ve organizasyon alanı CRUD.
3. Ekip ve ekip üyesi CRUD; müsaitlik kontrolü.
4. Müşteri ve iş CRUD; iş numarası ve durum akışı.
5. İş tahsilatları ve salon cari hareketleri.
6. Haftalık/günlük takvim, filtreler, yazdırma.
7. Genel bakış ve raporlar.
8. Mobil erişilebilirlik, güvenlik gözden geçirme ve test.

## 7. Test ve dürüst teslim ölçütü

Bir modül ancak gerçek veritabanı işlemleri ve yetki kontrolleri çalıştığında tamamlandı sayılır. En azından PHP lint, JavaScript sözdizimi kontrolü, tablo kurulum/güncelleme, CRUD, salon-işletme ilişki doğrulaması, ekip çakışması (örtüşen ve bitiş-başlangıç eşit), tahsilat bakiyesi ve yetkisiz erişim senaryoları test edilir. Gerçek WordPress/MySQL ortamı olmadan entegrasyon testi yapılmış gibi sunulmaz.
