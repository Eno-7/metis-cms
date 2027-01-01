# Metis CMS

## 1.8.0

- Kullanıcı rolleri, modül izinleri, oturum yönetimi ve iki aşamalı giriş eklendi.
- Yedekleme, geri yükleme, çeviri ve dil bağlantıları eklendi.

## 1.7.0

- Ayarlar menüsüne form oluşturucu, SMTP testi, Turnstile, aydınlatma ve çerez tercihleri eklendi.
- Sayfa SEO, 301 yönlendirmeleri, önbellek, WebP, dosya depolama ve CDN ayarları eklendi.

## 1.6.6

- Metis Analytics ziyaretçi ölçümü etkin temanın iç sayfalarında da çalışır. Taslak ve tema önizlemeleri ölçüm dışında kalır.
- Mevcut ölçüm kimliği ve yönetici ziyaretlerini hariç tutma ayarı korunur.

## 1.6.5

- Kontrol panelindeki Son içerikler tablosu kaldırıldı. İçerik sayaçları, son üç form mesajı ve güncelleme durumu gösterilir.
- Metis Analytics etkin olduğunda 7, 28 ve 90 günlük trafik grafikleri, etkileşimler, popüler sayfalar, arama sorguları, trafik kaynakları ve cihaz dağılımı panelde yer alır.

## 1.6.4

- Metis Analytics 1.1.2 ile GA4 ziyaretçi ölçümü tema dosyalarını düzenlemeden etkinleştirilebilir. Yönetici ziyaretleri isteğe bağlı olarak hariç tutulabilir.
- Kontrol panelindeki örnek trafik verileri kaldırıldı. Etkin Metis Analytics eklentisi, bağlı Google Analytics ve Search Console mülklerinin raporlarını gösterir.

## 1.6.3

- Temalar ve Yüklü Eklentiler ekranlarında 15 dakikalık önbellek süresini beklemeden güncellemeler kontrol edilebilir.
- Panel, bulunan güncelleme sayısını ve son başarılı kontrol zamanını gösterir. Mağazaya ulaşılamadığında uyarı verir.

## 1.6.2

- Tema kartından ve dosya editöründen ayrı demo aktarım ekranına ulaşılabilir.
- Aktarım öncesinde yeni, korunan ve desteklenmeyen kayıt sayıları ile eklenecek içeriklerin başlıkları gösterilir.
- Etkin olmayan temaların eksik içerikleri de aktarılabilir. Yeni kayıtlar yayımlanır ve ilgili içerik türleri etkinleşir.
- Tekrar aktarımda aynı kısa ada sahip kayıtlar, taslaklar, çöp kutusu, mevcut iletişim bilgileri ve etkin tema korunur.

## 1.6.1

- Tema kartlarında kurulu sürüm, yerleşik tema bilgisi ve mağazadaki yeni sürüm gösterilir.
- Mağazadan tema güncellemelerinde önceki dosyalar yedeklenir. Demo içerik aktarımı isteğe bağlıdır.
- Metis Kurumsal kopyaları tek kartta toplanır. Etkin ve yerleşik temalar kaldırmaya karşı korunur.

## 1.6.0

- Temalar, theme.json içindeki contentTypes ile yerleşik ve özel içerik türlerini etkinleştirebilir.
- TPL döngülerinde slug filtresi, item.index ve item.first kullanılabilir.
- İsteğe bağlı örnek içerik aktarımı, yeni sayfaları pageTemplates ile eşleştirir ve mevcut kayıtları korur.
- Eklentiler ortak ayar düzenini kullanır. SSS listesinde arama yapılabilir.

## 1.1.0

- Sürüm numarası panelde, site sağlığında ve kurulum ekranında görünür.
- Yönetim yönlendirmesi admin/router.php, çekirdek işleyişi core/runtime.php dosyasına taşındı.
- Yeni temalar content/themes/ içine kurulur. Önceki themes/ dizini aynı tema kimlikleriyle okunur. Çakışmada eski kayıt önceliklidir.
- Geçişte MySQL şeması, tema klasörleri ve site ayarları değişmez.

## 1.0.0

- İlk sürüm kaydı. MySQL kurulumu, TPL temaları ve yönetim paneli.
