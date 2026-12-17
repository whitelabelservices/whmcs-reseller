# WhiteLabelServices WHMCS Modülü

WhiteLabelServices VPS hizmetlerini WHMCS üzerinden sağlamak ve yönetmek için sunucu modülü, yönetim paneli eklentisi ve WHMCS hook yükleyicisi.

> Modül bildirimi sürümü: `1.2.0`  
> Uyumluluk: PHP `7.4` – `8.4`, WHMCS `7.x` / `8.x` / `8.10+ (Smarty 4)` / `9.x`  
> Lisans: Proprietary

## Gereksinimler

- Çalışan bir WHMCS kurulumu (`7.x`, `8.x`, `8.10+` Smarty 4 veya `9.x`)
- PHP `7.4` – `8.4`, `cURL`, `JSON`, `OpenSSL` ve geçerli SSL/CA sertifika deposu
- WhiteLabelServices API adresi ve reseller kullanıcı bilgileri
- Kısa `/wls/` adresi kullanılacaksa Apache `mod_rewrite`
- Düzenli çalışan WHMCS cron görevi (önerilen: 1–5 dakika)

## Dosya yapısı

Depo, WHMCS kök dizinini yansıtacak şekilde hazırlanmıştır:

```text
includes/
└── hooks/
    └── whitelabelservices_loader.php
modules/
├── addons/
│   └── wlsportal/
└── servers/
    └── WhiteLabelServices/
docs/
└── apache-wls-panel-rewrite.txt
```

## Kurulum

1. WHMCS dosyalarının ve veritabanının yedeğini alın.
2. Bu depodaki `modules` ve `includes` klasörlerini, klasör yapısını koruyarak WHMCS kök dizinine yükleyin. Depo klasörünün kendisini WHMCS içine koymayın.
3. Aşağıdaki yolların oluştuğunu doğrulayın:

   ```text
   {WHMCS_ROOT}/modules/servers/WhiteLabelServices/WhiteLabelServices.php
   {WHMCS_ROOT}/modules/addons/wlsportal/wlsportal.php
   {WHMCS_ROOT}/includes/hooks/whitelabelservices_loader.php
   ```

4. Dosyaların web sunucusu tarafından okunabildiğini doğrulayın. Gereğinden geniş yazma izinleri (`777` gibi) vermeyin.

`whitelabelservices_loader.php`, WHMCS tarafından hook olarak yüklenir ve sunucu modülündeki `hooks.php` dosyasını çağırır. Bu dosya özellikle `{WHMCS_ROOT}/includes/hooks/` altında kalmalıdır.

## Sunucu bağlantısı (bir kez)

1. WHMCS yönetim alanında **System Settings > Servers** bölümünü açın.
2. Yeni sunucu ekleyin ve modül olarak **WhiteLabelServices** seçin.
3. **Hostname** alanına API sunucusunun alan adını protokol eklemeden yazın. Modül bağlantıyı HTTPS üzerinden kurar.
4. Reseller API kullanıcı adını ve parolasını WHMCS sunucu alanlarına girin.
5. **Test Connection** ile bağlantıyı doğrulayın ve sunucuyu etkinleştirin.

Gerçek kullanıcı adı, parola, erişim tokenı veya yenileme tokenı kaynak dosyalara ve Git deposuna yazılmamalıdır. Kimlik bilgileri WHMCS sunucu yapılandırması üzerinden sağlanır; API tokenları modül tarafından çalışma zamanında alınır ve yönetilir.

Sunucu bağlantısı yalnızca bir kez tanımlanır. Ürünler için ayrıca API adresi, kullanıcı bilgisi veya token girilmez; portal bu bağlantıyı kullanır ve token işlemlerini otomatik yürütür.

## WLS yönetim paneli

Paket, `modules/addons/wlsportal` altında bir yönetim paneli kısayolu içerir.

1. **System Settings > Addon Modules** bölümünden **WLS Panel** eklentisini etkinleştirin.
2. Yönetici rollerine eklenti erişim yetkisi verin.
3. Paneli WHMCS addon sayfasından açın.

### Öne çıkan Bayi (Reseller) Yönetim Yetenekleri
- **Tam Yedekleme (VM Backups) & Snapshot Yönetimi (`WlsVmBackups`, `WlsVmSnapshots`):** Çoklu lokasyon Proxmox VE API üzerinden sunucu bazlı tam yedek alma (`snapshot`/`suspend`/`stop`), geri yükleme ve silme; canlı RBAC + yedekleme depolama keşfi, sıkı `vmid` izolasyonu, opak `backup_id`/`task_id` vekili ve sunucu taraflı atomik kilitli kota kontrolü.
- **Cloud Firewall Yönetimi (`admin/firewall.php`) & Çok Kiracılı Müşteri Firewall Sekmesi:** Tüm 13 `/api/cloudfirewall/*` (`v1.1.0`) ucunu destekler. Bayiler tüm filonun güvenlik gruplarını, IPv4/IPv6 gelen izin kurallarını (IN ACCEPT) ve sunucu koruma haritasını yönetebilir; son kullanıcılar kendi sunucuları için izole güvenlik duvarı açıp kural ekleyebilir (gerçek müşteri IP'si ile "Mevcut IP'm", paylaşımlı gruplarda salt-okunur koruma, giden TCP 25 kilit göstergesi).
- **Müşteri Arayüzü Stüdyosu (`admin/client_ui.php`) & Çoklu Düzen VPS Paneli:** Bayi yönetim panelinden son kullanıcı arayüzünün düzenini (**Sol Sidebar**, **Üst Bar**, **Kompakt**), tema modunu (**Açık / Koyu / Otomatik** + isteğe bağlı müşteri tema geçişi), 4 başlık stilini, marka HEX renk paletini (canlı WCAG kontrast kontrolü), 6 hazır kurumsal şablonu ve 11 bileşen görünürlük ayarını canlı Masaüstü/Tablet/Mobil önizleme ile yönetme; 8 dilde tam yerel destek (`TR/EN/DE/FR/ES/RU/AR/AZ`).
- **Cüzdan Ömrü (Runway) & Fatura Merkezi:** 7/14/30 günlük yenileme nakit akışı tahmini, tek tıkla eksik bakiye tamamlama, WLS faturalarını krediyle ödeme, 24 saatlik paylaşılabilir ödeme linki (`pay-link`) ve isteğe bağlı kapalı döngü otomatik yenileme (`InvoicePaid` → `/renew` + `/credit`).
- **Gerçek Zamanlı P&L, MRR & Canlı Teklif Simülatörü (`admin/analytics.php`):** Lokasyon (`TR/DE/US`), paket ve hizmet bazlı kâr/zarar, net marj, zarardaki hizmet tespiti, CSV dışa aktarma ve canlı toptan maliyet/komisyon simülasyonu.
- **Kur Sapması (FX Drift) & Otomatik Fiyat Koruma:** Günlük cron ile WHMCS döviz kuru sapmalarını izler, uyarı gönderir ve isteğe bağlı `.99` yuvarlamalı otomatik fiyat güncellemesi yapar.
- **WHMCS Yerel Yönetici Widget & Müşteri Özet Şeridi:** WHMCS Ana Sayfa özeti (`AdminHomeWidgets`), müşteri profilinde WLS sunucu şeridi (`AdminAreaClientSummaryPage`) ve modernize edilmiş hizmet detay sekmesi (`AdminServicesTabFields`).
- **Çok Kanallı Bildirim Yönlendirici (`WlsNotifier`):** Slack, Discord, Telegram ve HMAC-SHA256 Webhook kanallarına gerçek zamanlı bakiye, iptal, kurulum gecikmesi, kur sapması ve destek yanıtı bildirimleri.
- **Özellik Politikası & Bakım Duyuruları:** Global veya ürün bazlı müşteri yetki matrisi (Konsol, Rebuild, rDNS, Ağ, Hostname, Reset) ve lokasyon hedefli (`TR/DE/US/Tümü`) white-label bakım/durum banner yayıncısı.
- **Order Manager Toplu İşlemler, Sahipsiz Servis Aktarımı & Çift Yönlü Destek Köprüsü:** Toplu senkron/güç eşitleme, eşleşmemiş WLS servislerini tek tıkla WHMCS müşterisine aktarma, fatura döngüsü eşitleme, kapalı destek taleplerini yeniden açma/ek indirme ve WLS NOC yanıtlarının son kullanıcıya görünmeden özel WHMCS Admin Notu (`AddTicketNote`) olarak senkronlanması.

## Ürünleri WLS Admin Portal'dan içe aktarma (3 Lokasyon Desteği)

WHMCS tarafında elle ürün açmanız veya ürünün modül alanlarını tek tek doldurmanız gerekmez.

1. **WLS Admin Portal > Ürün & Lokasyon Yönetimi** (`admin/pricing.php`) ekranını açın.
2. Üstteki lokasyon kartlarından **Türkiye (İstanbul)**, **Almanya (Frankfurt)**, **ABD (New York)** veya **Tümü** filtresini seçin; isterseniz **Cloud Server** / **LXC Container** kategorisi arasında geçiş yapın.
3. **Katalogdan İçe Aktar** sekmesinde kâr marjını (`0%` dahil), **WHMCS Grup Modunu** (önerilen: *Lokasyona Göre Otomatik Grup TR / DE / US*), isteğe bağlı **Marka Ön Eki** (white-label isimlendirme) ve taslak ayarını belirleyin.
4. Tek tek **İçe Aktar** ya da checkbox / **3 Lokasyon VDS Seç** kısayolu ile **Seçilileri İçe Aktar** düğmesini kullanarak toplu aktarım yapın.
5. **Kurulu Ürünler** sekmesinden tüm dönem/para birimi fiyatlarını güncelleyebilir veya **Seçenekleri Senkronla** ile OS şablonları ve yapılandırılabilir seçenekleri yenileyebilirsiniz.

İçe aktarma işlemi lokasyona göre WHMCS ürün gruplarını WHMCS sistem dilinize uygun varsayılan adla oluşturur ve 13 WHMCS dili için (`english`, `turkish`, `german`, `french`, `spanish`, `dutch`, `italian`, `portuguese-br`, `portuguese-pt`, `russian`, `arabic`, `azerbaijani`, `ukranian`) `tbldynamic_translations` çevirilerini otomatik kaydeder; böylece her müşteri kendi WHMCS diline uygun kategori isimlerini görür. Ayrıca çoklu para birimi kur dönüşümlü fiyatlar, `Cloud Flex` (`sliderinput`) kaynak seçenekleri ve `1 IP Address (Included) = $0.00` dropdown IP kademeleri otomatik oluşturulur.

## Müşteri Paneli Çoklu Dil Desteği (WHMCS Yerel Dil Sistemi)

- Müşteri hizmet yönetimi arayüzü (`templates/clientarea.tpl`) özel dil butonları yerine doğrudan **WHMCS'in aktif müşteri dilini** (`$_SESSION['Language']` → müşteri profili dili → WHMCS sistem dili → `english`) kullanır.
- Modül `modules/servers/WhiteLabelServices/lang/` altında 8 hazır dil dosyası ile gelir (`english`, `turkish`, `german`, `french`, `spanish`, `russian`, `arabic`, `azerbaijani`).
- Yeni bir dil eklemek için `lang/{whmcs_dil_adi}.php` dosyası eklenebilir veya WHMCS'in standart `lang/overrides/{dil}.php` dosyalarında `$_LANG['wls_<anahtar>'] = '...';` tanımlanarak tüm metinler güncelleme-güvenli biçimde özelleştirilebilir.

## Çoklu Lokasyon White-Label Konsol Tüneli & Telemetri

- **Bayinin Kendi Alan Adında Yerel noVNC:** Müşteri konsol ekranı (`console.php`) 302 yönlendirme yapmadan doğrudan bayinin kendi WHMCS alan adında açılır ve modül içindeki yerel noVNC HTML5 istemcisini (`assets/novnc/`) çalıştırır (`Ctrl+Alt+Del`, Metin/Şifre Yazdırma, Tam Ekran, Ölçekleme ve Yeniden Bağlan araç çubuğuyla).
- **Cloudflare Worker WebSocket Tüneli:** Merkezi Cloudflare KV + Worker kayıt servisi (`https://whmcs.whitelabelservices.us`) 90 saniyelik AES-256-GCM şifreli tek kullanımlık oturum tokenı ile `PVEAuthCookie` başlığını sunucu tarafında Proxmox kümelerine (TR/DE/US) enjekte ederek WebSocket trafiğini tüneller — Safari/Firefox çerez engellerine takılmaz ve PHP sunucusunu yormaz.
- **Opsiyonel Özel Konsol Alan Adı (CNAME):** Bayi isterse **WLS Panel > Ayarlar > Özel Konsol Alan Adı** alanına kendi alt alan adını (örn. `console.alanadiniz.com`, DNS `CNAME → whmcs.whitelabelservices.us`) yazarak WebSocket bağlantısının da tamamen kendi markasından geçmesini sağlayabilir; boş bırakılırsa varsayılan merkezi Worker tüneli otomatik kullanılır.
- **Live Migration & HA Uyumluluğu:** Her konsol açılışında ilgili kümenin Proxmox `/api2/json/cluster/resources` ucu canlı sorgulanır; live migration veya HA failover sonrası node değişse bile bağlantı her zaman güncel node'a yönlenir.
- **NOC Telemetri:** Portal API istekleri NOC istatistikleri için standart `X-WLS-*` header'larını içerir.

## Sipariş, Kupon ve Aktivasyon Kuyruğu

- **Aktivasyon Takibi:** Yeni siparişler cron üzerinden kademeli aralıklarla (`0-30 dk` her cron, `30 dk-6 sa` 5 dk, `6 sa` sonrası 15 dk, uyarı eşiği sonrası saatlik) takip edilir. Ayarlanabilir eşik (varsayılan `24 saat`) aşılırsa yöneticiye tek seferlik bildirim gönderilir.
- **Promosyon Kodu Politikası:** Global promosyon kodu **WLS Panel > Ayarlar** üzerinden tanımlanır; ürün bazlı kapatmak için WHMCS Ürün Modül Ayarları > Promosyon Kodu alanına `NONE` yazılabilir. İsteğe bağlı olarak kupon reddedildiğinde (`coupon_not_applicable_1` vb.) kuponsuz otomatik devam (`promo_fallback_retry`) etkinleştirilebilir.
- **Bayi Finans & Güvenlik Araçları:** WLS Dashboard üzerinden **Fatura PDF İndirme**, **Bakiye Yükle (Add Funds)**, **Düşük Bakiye Uyarısı** (saatlik cron + tek seferlik e-posta + Dashboard banner'ı), **Ürünler Maliyet/Marj Koruması** (*Maliyet Altı* / *Düşük Marj* canlı etiketleri) ve 6 noktalı **Sistem Sağlığı & CNAME Self-Check** testi sunulur.
- **Order Manager & Yenileme Riski:** **Sipariş & Hizmet Yöneticisi** (`admin/order_manager.php`), WHMCS hizmetlerini canlı WLS API hizmetleriyle eşleştirir; ≤3 gün içinde WLS süresi dolacak veya WHMCS–WLS bitiş tarihi ≥3 gün kaymış hizmetleri **Yenileme Riski** filtresiyle öne çıkarır; İncele penceresinden tek tıkla **WLS Siparişini Tetikle**, **WLS'te Yenile**, **Güç Durumunu Eşitle**, **Hizmeti Ayır** ve son 12 **İşlem Geçmişi (Audit Log)** kaydını gösterir.
- **İptal ve Destek Kuyruğu Kontrolü:** İptal iletimi **3 modlu** (`Manuel Onay [varsayılan güvenli]` / `Otomatik` / `Kapalı`) olarak **İptal Yönetimi** veya **Ayarlar** ekranından seçilebilir; destek bileti otomatik iletimi (`auto_forward_tickets`) varsayılan olarak kapalıdır ve tek tıkla açılıp kapatılabilir.

## Apache kısa URL ayarı

Bu adım yalnızca Apache kullanan ve paneli `https://alanadiniz.com/wls/` adresinden açmak isteyen kurulumlar içindir.

WHMCS kök dizinindeki mevcut `.htaccess` dosyasını yedekleyin. Dosyayı değiştirmeyin veya tamamen üzerine yazmayın; `RewriteEngine On` satırından sonra ve WHMCS genel front-controller kuralından önce aşağıdaki bloğu ekleyin:

```apache
RewriteRule ^wls/?$ modules/servers/WhiteLabelServices/admin/index.php [L,QSA]
RewriteRule ^wls/(.+)$ modules/servers/WhiteLabelServices/admin/$1 [L,QSA]
```

Aynı kayıt [`docs/apache-wls-panel-rewrite.txt`](docs/apache-wls-panel-rewrite.txt) dosyasında da bulunur. Kuralları değiştirmeden kullanın.

Nginx veya IIS bu `.htaccess` kurallarını kullanmaz; eşdeğer yönlendirme web sunucusu yapılandırmasına ayrıca eklenmelidir.

## Kurulum kontrolü

- **Test Connection** başarılı oluyor.
- WLS API ürünleri **Ürün & Lokasyon Yönetimi > Katalogdan İçe Aktar** altında listeleniyor.
- İçe aktarılan ürün **Kurulu Ürünler (WHMCS)** sekmesine geçiyor ve WHMCS ürün kaydı + 13 dilli lokasyon grubu otomatik oluşuyor.
- `includes/hooks/whitelabelservices_loader.php` ve `modules/servers/WhiteLabelServices/console.php` yerinde ve okunabilir.
- Dashboard üzerindeki **Sistem Sağlığı Testi (Test)** tüm kontrollerden yeşil geçiyor.
- WHMCS cron görevi hatasız tamamlanıyor.
- Addon modülü yetkili yönetici hesabıyla açılıyor.
- Apache kısa URL kullanılıyorsa `/wls/` yolu 404 vermiyor.
- Test siparişi, canlı müşteri veya ödeme oluşturmadan önce beklenen hizmet akışını tamamlıyor.

## Sorun giderme

- **404 /wls/**: `mod_rewrite` etkinliğini, `.htaccess` desteğini (`AllowOverride`) ve kuralların WHMCS genel yönlendirmesinden önce olduğunu kontrol edin.
- **Authentication failed**: Hostname, reseller kullanıcı adı/parolası, HTTPS erişimi ve sunucu saatini kontrol edin; ardından **Test Connection** çalıştırın.
- **Hook çalışmıyor**: Loader dosyasının tam olarak `includes/hooks/` altında olduğunu ve `modules/servers/WhiteLabelServices/hooks.php` dosyasının bulunduğunu doğrulayın.
- **Kuyruk görevleri ilerlemiyor**: WHMCS cron görevinin düzenli çalıştığını ve WHMCS activity log kayıtlarını kontrol edin.
- **Ürün listesi boş**: WhiteLabelServices sunucusunun aktif olduğunu, API hesabının ürünleri görme yetkisini ve bağlantı testini kontrol edin.

Üretimde yalnızca gerektiğinde debug modunu açın; inceleme tamamlanınca tekrar kapatın.

## Güncelleme

Güncelleme öncesinde dosya ve veritabanı yedeği alın. Yeni `modules` ve `includes` içeriklerini aynı yolları koruyarak yükleyin. Mevcut `.htaccess` dosyanızı paketle değiştirmeyin; gerekiyorsa rewrite bloğunu elle birleştirin. Ardından bağlantı testi ve test siparişi akışını yeniden çalıştırın.
