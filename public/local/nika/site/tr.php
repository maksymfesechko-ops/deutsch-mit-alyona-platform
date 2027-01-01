<?php
// This file is part of the Deutsch mit Alyona platform, built on Moodle.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.


/**
 * Website texts in Turkish. Not yet read by a native speaker. Words in braces are filled in by local_nika\offer.
 *
 * @package    local_nika
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

return [
    'ui' => [
        'short' => 'TR', 'skip' => 'İçeriğe geç', 'nav' => 'Site bölümleri', 'menu' => 'Menü', 'language' => 'Dil', 'nika' => 'Sincap Nika',
        'login' => 'Giriş', 'cabinet' => 'Kurslarım',
        'cta_open' => 'Tanıtım dersine kaydolun', 'cta_closed' => 'Deneme kaydını deneyin',
        'note_open' => '{trial}', 'note_closed' => 'Şu anda kapalı test yapıyoruz. Kayıt ve ödeme henüz açık değil.',
        'final_open' => ['Seviye testiyle başlayın', 'Sitedeki soruları yanıtlayın, sonra tanıtım dersine gelin. {trial}'],
        'final_closed' => ['Kayıt testten sonra açılacak', 'Ekibimiz şu anda platformu test ediyor. Kayıt ve ödeme henüz açık değil.'],
        'foot' => 'Almanya’da yaşam ve iş için Almanca. Hamburg’dan çevrim içi dersler.',
        'foot_learn' => 'Öğrenme', 'foot_help' => 'Destek', 'foot_contact' => 'İletişim', 'foot_mail' => 'E-posta', 'foot_legal' => 'Yasal bilgiler',
        'closed' => 'Kapalı prototip. Kayıt ve ödeme henüz açık değil.', 'calm' => 'Animasyonu kapat',
        'status_testing' => 'Kapalı test', 'status_open' => 'Kayıt açık',
        'start_pending' => 'İç testten sonra duyuracağız', 'price_pending' => 'Tarihle birlikte duyuracağız', 'schedule_pending' => 'Haftada iki kez, günler netleşecek',
        'trial_pending' => 'Tanıtım dersinin koşullarını kayıt açılınca duyuracağız.', 'trial_approved' => 'Seviye testi ve tanıtım dersi ücretsizdir. Ders 30 dakika sürer, grupta en fazla dört kişi olur.',
    ],
    'menu' => ['goals' => 'Hedefiniz', 'courses' => 'START kursu', 'program' => 'Program', 'method' => 'Nasıl öğreniyoruz', 'about' => 'Alona hakkında', 'prices' => 'Fiyat', 'faq' => 'Sorular', 'contacts' => 'İletişim', 'saturday' => 'Buluşmalar', 'trial' => 'Tanıtım dersi', 'diagnose' => 'Seviyenizi ölçün'],
    'offer' => [
        'title' => 'START kursu', 'text' => 'Daha önce Almanca öğrenmiş ama konuşurken zorlanan yetişkinler için.',
        'facts' => [['Dersler', '60 dakikalık 8 ders'], ['Grup', 'En fazla 4 kişi'], ['Nerede', 'Çevrim içi, tarayıcınızda'], ['Ne zaman', '{schedule}'], ['Açıklamalar', 'Rusça, derste Almanca konuşuruz'], ['Başlangıç', '{start}'], ['Fiyat', '{price}']],
        'link' => 'Kursun içeriği',
    ],
    'lessons' => [
        ['Tanışma', 'Kendinizi tanıtmak, nereli olduğunuzu ve nerede yaşadığınızı söylemek. Nereden başladığınıza da burada bakarız.', 'Ich wohne seit zwei Jahren in Hamburg.', 'İki yıldır Hamburg’da yaşıyorum.'],
        ['Sayılar, saatler ve tarihler', 'Telefon numarasını, randevunun gününü ve saatini not etmek.', 'Der Termin ist am 14. März um neun Uhr.', 'Randevu 14 Mart’ta saat dokuzda.'],
        ['Günlük düzen', 'Gününüzü anlatmak ve ne zaman boş olduğunuzu söylemek.', 'Ich stehe um sechs auf und arbeite bis vier.', 'Altıda kalkarım ve dörde kadar çalışırım.'],
        ['Söz dizimi ve sorular', 'Anlaşılır bir soru sormak ve yanıtı anlamak.', 'Wann fängt der Kurs an?', 'Kurs ne zaman başlıyor?'],
        ['Alışveriş', 'Fiyat ve beden sormak, aradığınızı bulmak.', 'Haben Sie das auch in Größe 40?', 'Bunun 40 bedeni de var mı?'],
        ['Kafe ve hizmet', 'Sipariş vermek, hesabı istemek, bir sorun olduğunu söylemek.', 'Wir möchten bitte zahlen.', 'Hesabı ödemek istiyoruz, lütfen.'],
        ['Ulaşım ve sözleşme', 'Yol sormak ve geç kalacağınızı haber vermek.', 'Ich komme zehn Minuten später.', 'On dakika geç geleceğim.'],
        ['Yardımsız konuşma', 'Art arda birkaç durumun içinden geçmek. İlk dersle karşılaştırırız.', 'Das habe ich nicht verstanden. Noch einmal, bitte.', 'Anlamadım. Bir kez daha, lütfen.'],
    ],
    'route' => [
        ['START', 'Ekip içinde test ediyoruz', 'Temeli bilenler için sekiz ders: kendini tanıtmak, sözleşmek, alışveriş yapmak, bir yere gitmek.', 'green', true],
        ['A1', 'Dersleri hazırlıyoruz', 'Kendiniz, aileniz, gününüz, alışveriş ve yol hakkında basit cümleler.', 'green', false],
        ['A2', 'Dersleri hazırlıyoruz', 'Ev, doktor, iş, resmî mektuplar, geçmişi anlatmak.', 'green', false],
        ['B1', 'Planlanıyor', 'Bilinen konularda serbest konuşma, mektuplar, kendi görüşünüz.', 'brown', false],
        ['B2', 'Planlanıyor', 'İş yerinde tartışmalar, gerekçeler, zor metinler.', 'gold', false],
        ['C1', 'Planlanıyor', 'Sunumlar, müzakereler, üslup incelikleri.', 'gold', false],
    ],
    'walk' => [
        ['Durum', 'Bir giyim mağazasındasınız. Kazağı beğendiniz ama bedeni uymuyor.', ''],
        ['Kalıplar', 'Hemen söyleyebileceğiniz hazır kalıplar alırız.', 'Haben Sie das auch in Größe 40?'],
        ['Diyalog', 'Selamdan kasaya kadar bütün konuşmayı inceleriz.', 'Moment, ich schaue nach.'],
        ['Alıştırma', 'Ürünü, rengi ve fiyatı değiştiririz. Yanına kısa bir kural ekleriz.', 'den Pullover, die Jacke, das Hemd'],
        ['Rol', 'Alona tezgâhın arkasında, siz yardımsız alışveriş yaparsınız.', 'Gut, den nehme ich.'],
    ],
    'faqs' => [
        ['Başlamadan önce', [
            ['Seviyemi bilmiyorum. Ne yapmalıyım?', 'Sitedeki seviye testini yapın: 20 soru, kayıt gerekmez. Sonra tanıtım dersinde Alona konuşmanızı dinler ve grubun size uyup uymadığını söyler.'],
            ['Sıfırdan başlayabilir miyim?', 'START temeli bilenler içindir: kendini tanıtabilen ve basit soruları anlayanlar. Sıfırdan başlayan kursu henüz hazırlıyoruz.'],
            ['Zoom gerekli mi?', 'Hayır. Ders tarayıcınızda, kendi hesabınızda açılır. Bir şey yüklemeniz gerekmez.'],
            ['Dersler için neye ihtiyacım var?', 'Kameralı ve mikrofonlu bir bilgisayar, tablet veya telefon, internet ve sessiz bir saat.'],
            ['Açıklamalar hangi dilde?', 'Rusça. Bu arada olabildiğince çok Almanca konuşuruz. Derslerdeki yazılı açıklamalar Rusça ve Ukraincedir, henüz Türkçeye çevrilmedi. Site ve öğrenci hesabı Türkçedir.'],
        ]],
        ['Kurs sırasında', [
            ['Dersler arasında ne kadar zaman gerekir?', 'Her dersten sonra 30–40 dakika ayırın: test, kelimeler ve ev ödevi.'],
            ['Dersin kaydını alabilir miyim?', 'Hayır, dersleri kaydetmiyoruz. Kalıplar, diyalog ve alıştırmalar hesabınızda kalır.'],
            ['Sekiz dersten sonra ne olacak?', 'Bitiş testini yapar ve neyin değiştiğini görürsünüz. Sonraki sekiz dersi hazırlıyoruz, kontrol edilince sunacağız.'],
        ]],
        ['Ödeme ve sonuç', [
            ['Kayıt ne zaman açılacak?', 'İç testten sonra. Başlangıç tarihini ve fiyatı da o zaman duyuracağız.'],
            ['Nasıl öderim, vazgeçersem ne olur?', 'Ödeme, erteleme ve cayma koşullarını bir şey ödemeden önce alırsınız.'],
            ['Bir seviye ya da sınav garantisi veriyor musunuz?', 'Hayır. Sekiz ders seviye değil, somut beceriler kazandırır. Sertifika vermiyoruz.'],
            ['Kursu Jobcenter öder mi?', 'Hayır. Bunlar özel derslerdir.'],
        ]],
    ],
    'home' => [
        'title' => 'Almanya’da yaşam ve iş için Alona ile Almanca', 'description' => 'Alona ile en fazla dört kişilik grupta canlı çevrim içi dersler: 60 dakikalık 8 ders.',
        'hero' => ['title' => 'Almanya’da yaşam ve iş için Alona ile Almanca', 'text' => '{teacher} küçük grupta canlı dersleri kendisi verir. Her gün karşılaştığınız durumları onunla çalışırsınız.',
            'proof' => ['8 ders', 'en fazla 4 kişi', 'çevrim içi'], 'link' => 'Ders nasıl geçer'],
        'film' => ['sign' => '{teacher}', 'first' => 'Almanca', 'name' => 'Alona ile', 'text' => 'Alona Krokhmal canlı çevrim içi dersleri kendisi verir, grupta en fazla dört kişi olur. Her derste konuşursunuz: fırında, doktorda, garda, komşularla.', 'listen' => 'Dokunun ve dinleyin', 'voice' => 'Bilgisayar sesi. Derslerde Alona’nın kendisi konuşur.', 'who' => 'Öğretmeniniz', 'stops' => [
            ['kaffee', 'Kafede', 'Einen Kaffee und ein Stück Kuchen, bitte.', 'Bir kahve ve bir dilim pasta, lütfen.'],
            ['wohnung', 'Ev ararken', 'Ist die Wohnung noch frei?', 'Daire hâlâ boş mu?'],
            ['bahn', 'Garda', 'Von welchem Gleis fährt der Zug?', 'Tren hangi perondan kalkıyor?'],
        ]],
        'talk' => ['title' => 'Deneyin: fırındasınız', 'from' => '“Alışveriş” dersinden', 'scene' => 'Satıcı size sesleniyor. Ne yanıt verirsiniz?',
            'done' => 'Almanca ekmek aldınız. Derste bunu yüksek sesle söylersiniz, Alona telaffuza yardım eder.', 'again' => 'Bir kez daha',
            'turns' => [
                [['Guten Morgen! Was darf es sein?', 'Günaydın! Ne istersiniz?'], 'Satıcı size sesleniyor. Ne yanıt verirsiniz?', [
                    ['Zwei Brötchen, bitte.', 'İki küçük ekmek, lütfen.'],
                    ['Ich bin Brötchen.', '', 'Bu, “Ben bir küçük ekmeğim” demek. Bir şey istemek için sayı ve bitte sözü yeter.'],
                    ['Wo ist der Bahnhof?', '', 'Bu, “Gar nerede?” sorusu. İşe yarar ama sokakta.'],
                ]],
                [['Gern. Sonst noch etwas?', 'Memnuniyetle. Başka bir şey?'], 'Başka bir şeye ihtiyacınız yok.', [
                    ['Ja, ich heiße Alex.', '', 'Burada adınızı sormuyorlar. Sonst noch etwas? “Başka bir şey?” demektir.'],
                    ['Nein, danke. Das ist alles.', 'Hayır, teşekkürler. Hepsi bu.'],
                    ['Gute Nacht!', '', 'Bu, “İyi geceler” demek. Sabah fırında şaşırırlar.'],
                ]],
                [['Das macht 90 Cent. Schönen Tag noch!', '90 sent ediyor. İyi günler!']],
            ]],
        'teacher' => ['title' => 'Dersleri Alona verir', 'role' => 'Almanca öğretmeni', 'trytitle' => 'Derste nasıl konuştuğumuzu deneyin', 'trytext' => '“Alışveriş” dersinden kısa bir konuşma. Canlı derste bunu yüksek sesle söylersiniz, Alona telaffuza yardım eder.', 'alt' => '{teacher}, Almanca öğretmeni', 'link' => 'Alona hakkında daha fazla',
            'text' => '{teacher} tanıtım derslerini ve dersleri kendisi verir, ev ödevlerini yanıtlar ve grubun sırada neye ihtiyacı olduğuna karar verir.', 'more' => 'Hataları sakince ele alır: önce düşüncenizi tamamlarsınız, sonra birlikte düzeltirsiniz.', 'speaks' => 'Dersler Almanca geçer. Açıklama gerekince Alona Rusçaya veya İngilizceye geçer. Ukraynacayı da anlar.'],
        'say' => ['title' => 'Kendi başınıza neler söyleyeceksiniz', 'text' => 'Her ders, aynı hafta işinize yarayacak bir konuşmayla biter.', 'link' => 'Sekiz dersin tamamı', 'items' => [
            ['Saat kararlaştırmak', 'Passt Ihnen Dienstag um halb zehn?', 'Salı günü dokuz buçuk size uyar mı?'],
            ['Almak ve sipariş vermek', 'Ich hätte gern zwei Brötchen und einen Kaffee.', 'İki küçük ekmek ve bir kahve istiyorum.'],
            ['Yol sormak', 'Entschuldigung, wo fährt die S3 nach Altona ab?', 'Affedersiniz, Altona yönüne S3 nereden kalkıyor?'],
        ]],
        'tour' => ['title' => 'Öğrenmek için her şey tek girişte', 'text' => 'Dersler, materyaller ve ev ödevleri kendi platformumuzda.', 'tabs' => [
            'cabinet' => ['Hesabım', 'Girişten sonra sıradaki dersi ve ondan önce yapılacakları hemen görürsünüz: kalıpları tekrarlamak, testi çözmek, ödevi göndermek.', 'Sıradaki ders ve yapılacaklar listesiyle öğrenci hesabı'],
            'class' => ['Video sınıfı', 'Alona, grup, tahta, ders materyalleri ve sohbet tek ekranda. Bilgisayarda ve telefonda tarayıcıda açılır. Dersleri kaydetmiyoruz.', 'Video sınıfı: katılımcılar, ders materyalleri ve mikrofon, kamera, el kaldırma düğmeleri'],
            'nuts' => ['Fındıklar', 'Kelime çalışması. Her yeni kelime bir fındığın içinde saklıdır, zor olanlar daha sık döner. Kelimeyi açmak için fındığa dokunun.', ''],
        ], 'words' => [['iş', 'die', 'Arbeit'], ['doktor', 'der', 'Arzt'], ['pencere', 'das', 'Fenster']], 'hint' => 'Almancası nedir?', 'done' => 'Üç kelime açtınız.', 'again' => 'Kapat ve tekrarla'],
        'lesson' => ['title' => 'Ders nasıl geçer', 'text' => '“Alışveriş” konusu örneğinde 60 dakika ve beş adım.', 'link' => 'Yöntem hakkında daha fazla'],
        'route' => ['title' => 'Nereye kadar ilerleyebilirsiniz', 'text' => 'Başlangıçta yalnızca START’a kayıt olunabilecek. Diğer basamaklar Alona dersleri kontrol edince gelecek.', 'link' => 'Basamaklara göre program'],
        'faq' => ['title' => 'Sık sorulan sorular', 'link' => 'Tüm sorular', 'pick' => [[0, 0], [0, 1], [0, 2], [2, 2], [2, 0]]],
    ],
    'goals' => [
        ['type' => 'head', 'title' => 'Almanca size neden gerekli?', 'text' => 'Hedefinizi seçin. Nereden başlayacağınızı gösterelim. Açıklamalar Rusça, derste Almanca konuşuruz.'],
        ['type' => 'goals', 'text' => 'Hedefinizi seçin. Nereden başlayacağınızı gösterelim.', 'labels' => ['Kimler için', 'Ne öğrenirsiniz', 'İçinde ne var', 'Seviye', 'Önemli'], 'first' => 'Okulun ilk kursu', 'soon' => 'Hazırlanıyor', 'check' => 'Seviyenizi ölçün', 'topics' => 'Konulara bakın', 'link' => 'Tüm hedefler ayrıntılı',
            // Code, name, promise, for whom, what is learnt, what is inside, level, note. A goal can be moved or taken out here.
            'items' => [
                ['talk', 'Konuşmaya başlamak', 'Almanca öğrendiniz ama konuşurken zorlanıyorsunuz.', 'Temeli biliyor, kendinizi tanıtabiliyor ve basit soruları anlıyorsunuz.', 'Tanışmak, saat kararlaştırmak, alışveriş yapmak, sipariş vermek, yol sormak.', 'START kursu: 60 dakikalık 8 ders, en fazla 4 kişi.', 'A1 başlangıcı', ''],
                ['iş', 'İş', 'İş bulmak ve orada rahatça konuşmak.', 'Almanya’da iş arıyorsunuz ya da çalışıyorsunuz ve iş arkadaşlarınızı anlamak istiyorsunuz.', 'İş ilanlarını okumak, özgeçmiş ve başvuru yazmak, görüşmede yanıt vermek, vardiya devretmek, sözleşmeyi anlamak.', 'Farklı seviyelerde iş hakkında 38 ders.', 'A1’den B2’ye', ''],
                ['exam', 'B1 sınavı', 'Sınava hazırlanmak ve sizi neyin beklediğini bilmek.', 'Vatandaşlık, kalıcı oturum veya meslek eğitimi için B1 gerekiyor ya da sınavı tekrarlamak istiyorsunuz.', 'Görevleri anlamak, not alarak okumak ve dinlemek, 30 dakikada mektup yazmak, sözlü bölümde iki kişi plan yapmak.', 'Biri baştan sona deneme sınavı olan 10 ders.', 'Zaten yaklaşık B1 düzeyinde konuşuyorsunuz', 'Sınav bizde değil, sınav merkezinde yapılır. Geçme sözü vermiyoruz. Hangi sertifikanın gerektiğini ilgili dairenize sorun.'],
                ['life', 'Ev, doktor, resmî daireler', 'İşlerinizi tercümansız, kendiniz halletmek.', 'Almanya’da yaşıyorsunuz ve telefon etmek ya da mektup okumak için başkalarından rica etmekten yoruldunuz.', 'Ev kiralamak, doktordan randevu almak, telefon etmek, resmî bir mektubu anlamak ve yanıtlamak.', 'Ev, sağlık, telefon görüşmeleri ve belgeler hakkında 77 ders.', 'A1’den B1’e', 'Dil öğretiyoruz, hukuki veya tıbbi danışmanlık vermiyoruz.'],
                ['school', 'Okuldaki çocuk', 'Okulu anlamak ve öğretmenle konuşmak.', 'Çocuğunuz anaokuluna veya okula gidiyor.', 'Okuldan gelen mektupları okumak, öğretmene yazmak, görüşmede ve veli toplantısında konuşmak.', 'Veliler için 9 ders.', 'A2', ''],
                ['study', 'Eğitim ve diploma', 'Meslek edinmek ya da kendi mesleğinizi sürdürmek.', 'Ausbildung, üniversite veya diploma denkliği düşünüyorsunuz.', 'Kurs seçmek, başvuru ve motivasyon mektubu yazmak, danışmada konuşmak, sunum yapmak.', 'Eğitim ve meslek hakkında 21 ders.', 'B1 ve B2', 'Diplomayı resmî kurum tanır, biz dil konusunda yardım ederiz.'],
                ['career', 'Kariyer', 'Toplantıları, müzakereleri ve ekibi Almanca yönetmek.', 'Zaten Almanca çalışıyorsunuz ve daha güvenli konuşmak istiyorsunuz.', 'Müzakere etmek, proje hakkında bilgi vermek, geri bildirim vermek, iş mektupları yazmak.', 'Müzakere, proje, yönetim ve yazışma üzerine 63 ders.', 'B2 ve C1', ''],
            ]],
    ],
    'courses' => [
        ['type' => 'head', 'status' => true, 'title' => 'START kursu: pratik Almanca', 'text' => 'A1’i zayıf yetişkinler için sekiz canlı ders. Temeli yeniler ve hemen konuşmada kullanırız.'],
        ['type' => 'offer', 'more' => 'Konularına göre sekiz ders', 'title' => 'Bu kurs size uygun mu?', 'columns' => [['Evet, eğer', ['adınızı ve adresinizi söyleyebiliyorsanız', 'yavaş konuşulduğunda basit soruları anlıyorsanız', 'en azından kısa cümlelerle yanıt verebiliyorsanız']], ['Henüz değil, eğer', ['sıfırdan başlıyorsanız', 'günlük konularda zaten rahat konuşuyorsanız', 'sınav hazırlığı arıyorsanız']]]],
        ['type' => 'columns', 'tone' => 'mist', 'title' => 'Neler dahil', 'columns' => [['Dahil', ['Alona ile 8 canlı ders', 'başta ve sonda test', 'hesabınızda kalıplar, diyaloglar ve testler', 'Alona’nın yanıtladığı ev ödevleri', '“Fındıklar” kelime çalışması']], ['Dahil değil', ['ders kayıtları', 'sınav ve sertifika', 'belirli bir tarihe seviye sözü']]]],
        ['type' => 'steps', 'title' => 'Gruba nasıl katılırsınız', 'text' => 'Kayıt açıldığında böyle olacak.', 'items' => [['Seviye testi', '20 soruyu yanıtlar ve neyi başardığınızı hemen görürsünüz.'], ['Başvuru', 'Size nasıl ulaşacağımızı ve Almancanın nerede gerektiğini yazarsınız.'], ['Tanıtım dersi', 'Küçük grupta 30 dakika. Alona konuşmanızı dinler, kursu önerir ya da dürüstçe beklemenizi tavsiye eder.'], ['Koşullar', 'Programı, fiyatı ve sözleşmeyi alır, rahatça okursunuz.'], ['Gruptaki yeriniz', 'Ödemeden sonra program ve ilk dersle hesabınız açılır.']]],
    ],
    'program' => [
        ['type' => 'head', 'title' => 'Program', 'text' => 'İlk kurs START kontrol için hazır. C1’e giden yolu basamak basamak kuruyoruz.'],
        ['type' => 'lessons', 'title' => 'START: sekiz ders', 'text' => 'Her biri tek bir durum hakkında. Dersten bir cümle görmek için dokunun.'],
        ['type' => 'route', 'tone' => 'mist', 'title' => 'A1’den C1’e yol', 'text' => 'Bu durumlar gerçektir: bir basamak kontrol edilmeden ona kayıt alınmaz.'],
        ['type' => 'text', 'title' => 'Tempo', 'html' => '<p>Belirli sayıda dersten sonra bir seviye sözü vermiyoruz. Bu, nereden başladığınıza ve dersler arasında ne kadar konuştuğunuza bağlı. Bu yüzden kurs bir testle başlar ve biter: farkı görürsünüz.</p>'],
    ],
    'method' => [
        ['type' => 'head', 'title' => 'Önce konuşuruz, sonra kural', 'text' => 'Almancayı ikinci dil olarak öğretiyoruz: Almanya’da yaşayan ve onu her gün duyan insanlar için.'],
        ['type' => 'walk', 'title' => 'Bir ders, beş adım', 'text' => 'Örnek: “Alışveriş”, 60 dakika.'],
        ['type' => 'ideas', 'tone' => 'mist', 'title' => 'Öğretimimiz neye dayanır', 'items' => [['Bugün ne kadar gerekiyorsa o kadar kural', 'Dil bilgisini cümle onsuz kurulamadığında açıklarız.'], ['Hatalar, sakince', 'Önce düşüncenizi tamamlarsınız, sonra düzeltiriz.'], ['Tekrar eder ve geri döneriz', 'Ders önceki konuyla başlar, zor kelimeler geri gelir.'], ['Siz konuşursunuz', 'Dersin büyük bölümü sizin konuşmanıza ayrılır.']]],
        ['type' => 'text', 'title' => 'Dersler arasında', 'html' => '<p>Hesabınızda dersin kalıpları ve diyaloğu, kendinizi sınama testi ve Alona’nın yanıtladığı ev ödevi bulunur. Kelimeleri “Fındıklar” ile öğrenirsiniz: der, die veya das seçersiniz ve fındık kırılır.</p><p>Her dersten sonra 30–40 dakika sürer.</p>'],
    ],
    'about' => [
        ['type' => 'teacher', 'title' => '{teacher}, öğretmen', 'html' => '<p>Okulun tüm derslerini Alona verir: tanıtım dersleri, grup ve ev ödevlerinin değerlendirilmesi. Her dersi kursa girmeden önce de o kontrol eder.</p><p>Rusça açıklar ve derste daha çok sizin konuşmanıza özen gösterir.</p>'],
        ['type' => 'ideas', 'tone' => 'mist', 'title' => 'Nasıl çalışıyoruz', 'items' => [['Seviye konusunda dürüstüz', 'Tanıtım dersinden sonra neyi başardığınızı ve grubun size uyup uymadığını bilirsiniz.'], ['Küçük grup', 'En fazla dört kişi, herkesin konuşmaya zamanı olur.'], ['Büyük sözler vermeyiz', 'Sınav ya da seviye garantisi vermiyoruz. Ne yapmayı öğrendiğinizi gösteriyoruz.'], ['Verileriniz korunur', 'Dersleri kaydetmiyoruz, görüntü okulun kendi sunucusundan geçer.']]],
        ['type' => 'text', 'title' => 'Arkasında kim var', 'html' => '<p>Deutsch mit Alyona’yı {teacher} ve {cofounder} kurdu. Öğretimden Alona, platform ve organizasyondan Maksym sorumlu.</p><p>Dersler arasında hesabınızda sincap Nika ipucu verir.</p>'],
    ],
    'saturday' => [
        ['type' => 'head', 'title' => 'Hamburg’da buluşmalar', 'text' => 'İleride için bir fikir: bir kafede, Alona ile aynı masada Almanca sohbet. Tarih ve koşullar henüz belli değil.'],
        ['type' => 'text', 'title' => 'Nasıl düşünüyoruz', 'html' => '<p>Bir buçuk saat, küçük bir grup, tek konu. Önce birkaç hazır kalıp, sonra ikili konuşma ve isim vermeden hatalara kısa bir bakış.</p><p>İlk START kursundan sonra başlarız. Şu anda buluşmalara kayıt yok.</p>'],
    ],
    'prices' => [
        ['type' => 'head', 'status' => true, 'title' => 'START kursunun fiyatı', 'text' => 'Tek kurs, tüm paket için tek fiyat, abonelik yok.'],
        ['type' => 'offer', 'title' => 'Fiyata neler dahil', 'columns' => [['Dahil', ['60 dakikalık 8 canlı ders', 'başta ve sonda test', 'hesap, materyaller ve “Fındıklar”', 'Alona’nın ev ödevlerinize yanıtları']], ['Dahil değil', ['ders kayıtları', 'sınav ve sertifika']]]],
        ['type' => 'text', 'tone' => 'mist', 'title' => 'Ödeme ve vazgeçme', 'html' => '<p>Sitede henüz ödeme yok. Ödeme yöntemini, erteleme ve cayma kurallarını bir şey ödemeden önce yazılı olarak alırsınız.</p>'],
    ],
    'faq' => [['type' => 'head', 'title' => 'Sorular ve yanıtlar', 'text' => 'Sorunuzu bulamadınız mı? Bize yazın.'], ['type' => 'faq']],
    'contacts' => [['type' => 'contacts', 'title' => 'Bize yazın', 'text' => 'Seviyenizi ve Almancanın size en çok nerede gerektiğini kısaca yazın. Alona yanıtlar.', 'items' => [['WhatsApp', '{phone}', '{phonelink}'], ['E-posta', '{email}', 'mailto:{email}'], ['Neredeyiz', 'Hamburg, çevrim içi dersler', '']]]],
    'trial' => ['title' => 'Tanıtım dersi', 'text' => 'En fazla dört kişilik grupta 30 dakika: dersi ve video sınıfını denersiniz. Kendinizden biraz söz edin, size bir saat önerelim.', 'text_closed' => 'Bu, kayıt formunun testidir. Lütfen uydurma bir ad ve iletişim bilgisi yazın: gerçek başvuruları henüz almıyoruz.',
        'name' => 'Size nasıl hitap edelim?', 'contact' => 'Telefon, WhatsApp veya e-posta', 'contact_hint' => 'Size nerede uygunsa oraya yazarız.', 'level' => 'Şu anki Almancanız', 'goal' => 'Almanca size neden gerekli?', 'goal_hint' => 'İsteğe bağlı. Uygun dersleri bulmamıza yardım eder.',
        'levels' => ['zero' => 'Sıfırdan başlıyorum', 'a1' => 'Temeli biliyorum, zor konuşuyorum', 'a2' => 'Günlük konularda derdimi anlatıyorum', 'unsure' => 'Bilmiyorum'],
        'submit' => 'Başvuruyu gönder', 'submit_closed' => 'Deneme başvurusunu gönder', 'privacy' => 'Bilgileri yalnızca başvurunuzu yanıtlamak için kullanırız. Ayrıntılar:', 'choose' => 'Seçin',
        'error' => 'Lütfen işaretli alanları kontrol edin.', 'error_name' => 'Size nasıl hitap edeceğimizi yazın.', 'error_contact' => 'Yanıt verebilmemiz için telefon veya e-posta yazın.', 'error_level' => 'Bir yanıt seçin. “Bilmiyorum” da olur.',
        'error_session' => 'Sayfa çok uzun süre açık kaldı. Bilgileri kontrol edip yeniden gönderin.', 'busy' => 'Şu anda çok fazla başvuru var. Bir saat sonra deneyin veya bize yazın.',
        'sent' => 'Başvuru gönderildi', 'sent_text' => 'Sizinle iletişime geçip tanıtım dersi için saat önereceğiz.', 'sent_closed' => 'Deneme başvurusu kaydedildi. Gerçek okulda şimdi size bir saat önerirdik.', 'back' => 'Ana sayfaya dön'],
];
