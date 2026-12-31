# Custom Asset SNMP for GLPI

[English](README.md) · **Türkçe**

GLPI Inventory görevlerinde uygun özel ağ cihazı ve yazıcı tanımlarını SNMP hedefi olarak sunar.

[Kurulum ZIP’i](https://github.com/bcetinkayadev/glpi-custom-asset-snmp/releases/download/v1.0.3/glpi-custom-asset-snmp-1.0.3.zip) · [SHA-256](https://github.com/bcetinkayadev/glpi-custom-asset-snmp/releases/download/v1.0.3/glpi-custom-asset-snmp-1.0.3.zip.sha256) · [Sürüm geçmişi](CHANGELOG.md)

| Sürüm | Eklenti dizini | Yerel test ortamı |
| --- | --- | --- |
| `1.0.3` · Ön sürüm | `fusinvcustomassets` | GLPI 12.0.2 · PHP 8.4 · MariaDB 11.8 |

## GLPI ekranı

![Ağ envanterinde özel SNMP hedefleri](docs/images/snmp.png)

GLPI Inventory içinde ağ envanteri görevinin **Hedefler** listesini aç. Bu örnekte IP kamera, etiket yazıcısı ve erişim noktası da seçilebilir.

*GLPI 12.0.2 · Türkçe arayüz · Örnek veriler*

## İlk kullanım

Ana envanter sınıfını `GenericNetworkAsset` veya `GenericPrinterAsset` olarak seç. Ağ envanteri görevinde özel sınıfın hedef listesine geldiğini kontrol et. Tek bir yetkili cihazla dene. Eklentinin ayrı ayar sayfası yoktur. Bilgisayar türleri normal Agent akışını kullanır.

## Kurulum

Önce GLPI Inventory 1.7.0 etkin olmalıdır. Envanter kapasitesi olan özel varlık, yetkili Agent ve GLPI’de kayıtlı SNMP kimlik bilgisi gerekir.

1. GLPI dosyalarını ve veritabanını yedekle. Önce bir test ortamı kullan.
2. Sürüm ekindeki `glpi-custom-asset-snmp-1.0.3.zip` dosyasını indir ve SHA-256 değerini yanındaki dosyayla karşılaştır.
3. ZIP’i GLPI’nin `plugins/` dizinine aç. `plugins/fusinvcustomassets/setup.php` doğrudan bu konumda olmalı.
4. GLPI eklenti yönetiminden kur ve etkinleştir. Arayüz metinleri Türkçedir.

## Yetkiler ve veriler

SNMP bilgilerini GLPI içinde sakla. Aynı envanter metodunu değiştiren başka bir eklenti varsa birlikte kullanmadan önce dene. Kaldırmadan önce bu hedefleri zamanlanmış görevlerden çıkar. Bu sürüm ayrı tablo oluşturmaz.

## Güncelleme ve geri dönüş

Aynı eklenti anahtarını kullanan kurulumda önce eklentiyi devre dışı bırak. Eski klasörü sakla ve yeni paketi temiz bir dizine aç. GLPI’nin güncelleme adımını çalıştırıp tekrar etkinleştir. Geri dönmek için birbiriyle uyumlu dosya ve veritabanı yedeğini birlikte yükle.

Önceki kurulum farklı bir anahtar kullanıyorsa tablo ve ayarları otomatik taşınmaz. Eski kurulumu kaldırmadan önce verileri test kopyasında doğrula. `archive/` etiketleri sürüm karşılaştırması içindir.

## Doğrulama

Yerel ve boş bir GLPI kurulumunda eklenti kurulumu ve etkinleştirme denendi. Gerçek cihaz, posta, dizin hizmeti ve kullanıcı oturumu gerektiren işlemleri kendi deneme ortamında doğrula.

[Değişiklikler](CHANGELOG.md) · [Güvenlik](SECURITY.md) · [Katkı](https://github.com/bcetinkayadev/glpi-custom-asset-snmp/blob/main/CONTRIBUTING.md) · [Lisans](LICENSE)
