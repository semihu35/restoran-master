<?php
// Kurulumda yüklenebilen hazır menüler. Fiyatlar yalnızca örnektir; her ürün "örnek" olarak işaretlenir
// ve panel, fiyatlar düzenlenene kadar yöneticiyi uyarır. İsimler ve porsiyonlar da panelden değiştirilebilir.

function hazir_porsiyon($ad) {
    $liste = array(
        'P' => array('Porsiyon', 'Portion'), 'Y' => array('Yarım porsiyon', 'Half portion'), 'T' => array('Tek', 'Single'),
        'K' => array('Karar', 'Medium'), 'D' => array('Duble', 'Double'), '20' => array('20\'lik şişe', '20 cl bottle'),
        '35' => array('35\'lik şişe', '35 cl bottle'), '50' => array('50\'lik şişe', '50 cl bottle'), '70' => array('70\'lik şişe', '70 cl bottle'),
        'KD' => array('Kadeh', 'Glass'), 'YS' => array('Yarım şişe', 'Half bottle'), 'S' => array('Şişe', 'Bottle'),
        '33' => array('33 cl', '33 cl'), '50c' => array('50 cl', '50 cl'), 'KC' => array('Küçük', 'Small'), 'B' => array('Büyük', 'Large'),
        'BR' => array('Bardak', 'Glass'), 'FN' => array('Fincan', 'Cup')
    );
    return $liste[$ad];
}

// Hazır seçenek grupları: [ad_tr, ad_en, tür, en az, en çok]
function hazir_grup($tur, $secenekler) {
    $liste = array(
        'ekle' => array('Ekstralar', 'Extras', 'ekle', 0, 0),
        'cikar' => array('Çıkarılacaklar', 'Leave out', 'cikar', 0, 0),
        'seker' => array('Şeker', 'Sugar', 'sec', 1, 1),
        'yaninda' => array('Yanında', 'Served with', 'ekle', 0, 0),
        'karisim' => array('Karışım', 'Mixer', 'sec', 0, 1),
    );
    return array('grup' => $liste[$tur], 'secenekler' => $secenekler);
}

// [ad_tr, ad_en, aciklama_tr, aciklama_en, mutfağa gider, alkollü, saat_bas, saat_bit, ürünler]
// Ürün: [ad_tr, ad_en, aciklama_tr, aciklama_en, miktar, alerjenler, işaretler, porsiyonlar [[kod, fiyat]], seçenekler [[tr, en, ek]]]
// İşaretler: v vejetaryen, g vegan, f glutensiz, a acı, s şefin önerisi
function hazir_yemek_menusu() {
    return array(
        array('Kahvaltı', 'Breakfast', 'Kahvaltı sabah servis edilir.', 'Breakfast is served in the morning.', 1, 0, '08:00', '12:00', array(
            array('Serpme kahvaltı', 'Turkish breakfast spread', 'Peynir çeşitleri, zeytin, bal, kaymak, reçel, domates, salatalık, yumurta ve sınırsız çay.', 'Cheeses, olives, honey, clotted cream, jam, tomato, cucumber, eggs and unlimited tea.', '2 kişilik', 'gluten,sut,yumurta', 'v', array(array('P', 900)), array()),
            array('Menemen', 'Menemen', 'Domates, biber ve yumurta.', 'Tomatoes, peppers and eggs.', '', 'yumurta', 'v', array(array('P', 220)), array(hazir_grup('ekle', array(array('Kaşar peyniri', 'Kashar cheese', 30), array('Soğan', 'Onion', 0))))),
            array('Sucuklu yumurta', 'Eggs with sucuk', '', '', '', 'yumurta', '', array(array('P', 240)), array()),
        )),
        array('Çorbalar', 'Soups', '', '', 1, 0, '', '', array(
            array('Mercimek çorbası', 'Lentil soup', 'Kırmızı mercimek, limon ve kıtır ekmekle.', 'Red lentils, served with lemon and croutons.', '', 'gluten,kereviz', 'vg', array(array('P', 150)), array()),
            array('Ezogelin çorbası', 'Ezogelin soup', '', '', '', 'gluten', 'vga', array(array('P', 150)), array()),
        )),
        array('Başlangıçlar ve mezeler', 'Starters and meze', '', '', 1, 0, '', '', array(
            array('Haydari', 'Haydari', 'Süzme yoğurt, nane ve sarımsak.', 'Strained yoghurt, mint and garlic.', '', 'sut', 'vf', array(array('P', 140)), array()),
            array('Humus', 'Hummus', '', '', '', 'susam', 'vgf', array(array('P', 150)), array()),
            array('Sigara böreği', 'Cheese rolls', '', '', '6 adet', 'gluten,sut,yumurta', 'v', array(array('P', 180)), array()),
            array('Kalamar tava', 'Fried calamari', 'Tarator sos ile.', 'With tarator sauce.', '', 'gluten,yumusakca,kuruyemis', '', array(array('P', 380)), array()),
        )),
        array('Salatalar', 'Salads', '', '', 1, 0, '', '', array(
            array('Çoban salata', 'Shepherd\'s salad', '', '', '', '', 'vgf', array(array('P', 160)), array(hazir_grup('cikar', array(array('Soğan', 'Onion', 0))))),
            array('Sezar salata', 'Caesar salad', '', '', '', 'gluten,sut,yumurta,balik', '', array(array('P', 320)), array(hazir_grup('ekle', array(array('Izgara tavuk', 'Grilled chicken', 60))))),
        )),
        array('Ana yemekler', 'Main courses', '', '', 1, 0, '', '', array(
            array('Hünkar beğendi', 'Hünkar beğendi', 'Közlenmiş patlıcan beğendi üzerinde kuzu.', 'Lamb stew on smoky aubergine purée.', '', 'sut,gluten', 's', array(array('P', 520)), array()),
            array('Mantı', 'Turkish dumplings', 'Yoğurt ve tereyağlı sos.', 'With yoghurt and butter sauce.', '', 'gluten,sut,yumurta', '', array(array('Y', 230), array('P', 340)), array(hazir_grup('cikar', array(array('Sarımsak', 'Garlic', 0))))),
            array('Sebzeli makarna', 'Vegetable pasta', '', '', '', 'gluten', 'vg', array(array('P', 280)), array()),
        )),
        array('Izgaralar', 'Grills', 'Izgaralar pilav, közlenmiş biber ve domatesle gelir.', 'Grills come with rice, grilled pepper and tomato.', 1, 0, '', '', array(
            array('Adana kebap', 'Adana kebab', '', '', '', 'gluten', 'a', array(array('Y', 320), array('P', 460)), array(hazir_grup('cikar', array(array('Acı biber', 'Chili', 0))))),
            array('Tavuk şiş', 'Chicken shish', '', '', '', '', 'f', array(array('Y', 280), array('P', 390)), array()),
            array('Izgara köfte', 'Grilled meatballs', '', '', '', 'gluten', '', array(array('P', 420)), array()),
        )),
        array('Tatlılar', 'Desserts', '', '', 1, 0, '', '', array(
            array('Fırın sütlaç', 'Baked rice pudding', '', '', '', 'sut', 'vf', array(array('P', 160)), array()),
            array('Künefe', 'Künefe', 'Antep fıstığıyla.', 'With pistachio.', '', 'gluten,sut,kuruyemis', 'vs', array(array('P', 260)), array(hazir_grup('ekle', array(array('Dondurma', 'Ice cream', 40))))),
        )),
        array('Sıcak içecekler', 'Hot drinks', '', '', 0, 0, '', '', array(
            array('Çay', 'Turkish tea', '', '', '', '', '', array(array('BR', 40)), array()),
            array('Türk kahvesi', 'Turkish coffee', '', '', '', '', '', array(array('FN', 90)), array(hazir_grup('seker', array(array('Sade', 'No sugar', 0), array('Az şekerli', 'A little sugar', 0), array('Orta şekerli', 'Medium sugar', 0), array('Şekerli', 'Sweet', 0))))),
            array('Filtre kahve', 'Filter coffee', '', '', '', '', '', array(array('FN', 110)), array(hazir_grup('ekle', array(array('Süt', 'Milk', 15))))),
        )),
        array('Soğuk içecekler', 'Cold drinks', '', '', 0, 0, '', '', array(
            array('Su', 'Water', '', '', '50 cl', '', '', array(array('P', 25)), array()),
            array('Maden suyu', 'Sparkling mineral water', '', '', '', '', '', array(array('P', 50)), array()),
            array('Ayran', 'Ayran', '', '', '', 'sut', '', array(array('P', 50)), array()),
            array('Kola', 'Cola', '', '', '33 cl', '', '', array(array('P', 80)), array()),
            array('Taze portakal suyu', 'Fresh orange juice', '', '', '', '', '', array(array('KC', 90), array('B', 130)), array()),
        )),
    );
}

function hazir_alkol_menusu() {
    $raki = array(array('T', 220), array('D', 400), array('20', 900), array('35', 1500), array('50', 2100), array('70', 2800));
    $viski = array(array('T', 400), array('K', 600), array('D', 750), array('35', 3500), array('50', 4800), array('70', 6500));
    $kisa = array(array('T', 300), array('D', 550), array('70', 4500));
    $sarap = array(array('KD', 250), array('YS', 700), array('S', 1300));
    $bira = array(array('33', 140), array('50c', 180));
    return array(
        array('Rakı', 'Rakı', 'Rakı kadehle ya da şişeyle servis edilir.', 'Served by the glass or by the bottle.', 0, 1, '', '', array(
            array('Yeni Rakı', 'Yeni Rakı', '', '', '', '', '', $raki, array()),
            array('Tekirdağ Rakısı', 'Tekirdağ Rakı', '', '', '', '', '', $raki, array()),
            array('Efe Rakı', 'Efe Rakı', '', '', '', '', '', $raki, array()),
        )),
        array('Viski', 'Whisky', '', '', 0, 1, '', '', array(
            array('Chivas Regal 12', 'Chivas Regal 12', '', '', '', '', '', $viski, array(hazir_grup('yaninda', array(array('Buz', 'Ice', 0), array('Soda', 'Soda', 20))))),
            array('Johnnie Walker Black Label', 'Johnnie Walker Black Label', '', '', '', '', '', $viski, array(hazir_grup('yaninda', array(array('Buz', 'Ice', 0))))),
            array('Jack Daniel\'s', 'Jack Daniel\'s', '', '', '', '', '', $viski, array(hazir_grup('yaninda', array(array('Buz', 'Ice', 0), array('Kola', 'Cola', 40))))),
            array('Jameson', 'Jameson', '', '', '', '', '', $viski, array(hazir_grup('yaninda', array(array('Buz', 'Ice', 0))))),
        )),
        array('Votka', 'Vodka', '', '', 0, 1, '', '', array(
            array('Absolut', 'Absolut', '', '', '', '', '', $kisa, array(hazir_grup('karisim', array(array('Portakal suyu', 'Orange juice', 50), array('Enerji içeceği', 'Energy drink', 70))))),
            array('Smirnoff', 'Smirnoff', '', '', '', '', '', $kisa, array()),
        )),
        array('Cin', 'Gin', '', '', 0, 1, '', '', array(
            array('Gordon\'s', 'Gordon\'s', '', '', '', '', '', $kisa, array(hazir_grup('karisim', array(array('Tonik', 'Tonic', 50))))),
            array('Beefeater', 'Beefeater', '', '', '', '', '', $kisa, array(hazir_grup('karisim', array(array('Tonik', 'Tonic', 50))))),
        )),
        array('Tekila', 'Tequila', '', '', 0, 1, '', '', array(
            array('Olmeca', 'Olmeca', '', '', '', '', '', $kisa, array()),
        )),
        array('Şarap', 'Wine', '', '', 0, 1, '', '', array(
            array('Kırmızı şarap', 'Red wine', 'Evin kırmızı şarabı.', 'House red wine.', '', 'sulfit', '', $sarap, array()),
            array('Beyaz şarap', 'White wine', 'Evin beyaz şarabı.', 'House white wine.', '', 'sulfit', '', $sarap, array()),
            array('Roze şarap', 'Rosé wine', '', '', '', 'sulfit', '', $sarap, array()),
        )),
        array('Bira', 'Beer', '', '', 0, 1, '', '', array(
            array('Efes Pilsen', 'Efes Pilsen', '', '', '', 'gluten', '', $bira, array()),
            array('Tuborg', 'Tuborg', '', '', '', 'gluten', '', $bira, array()),
            array('Fıçı bira', 'Draught beer', '', '', '', 'gluten', '', array(array('33', 130), array('50c', 170)), array()),
        )),
    );
}

function hazir_menu_yukle(PDO $pdo, $kategoriler) {
    $sira = (int)$pdo->query('SELECT COALESCE(MAX(sira), 0) FROM kategoriler')->fetchColumn();
    $k_ekle = $pdo->prepare('INSERT INTO kategoriler (ad_tr, ad_en, aciklama_tr, aciklama_en, sira, aktif, hedef, alkollu, saat_bas, saat_bit) VALUES (?, ?, ?, ?, ?, 1, ?, ?, ?, ?)');
    $u_ekle = $pdo->prepare('INSERT INTO urunler (kategori_id, ad_tr, ad_en, aciklama_tr, aciklama_en, miktar, alerjenler, vejetaryen, vegan, glutensiz, aci, sef_onerisi, sira, aktif, ornek) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, 1)');
    $p_ekle = $pdo->prepare('INSERT INTO porsiyonlar (urun_id, ad_tr, ad_en, fiyat, sira) VALUES (?, ?, ?, ?, ?)');
    $g_ekle = $pdo->prepare('INSERT INTO secenek_gruplari (urun_id, ad_tr, ad_en, tur, en_az, en_cok, sira) VALUES (?, ?, ?, ?, ?, ?, ?)');
    $s_ekle = $pdo->prepare('INSERT INTO secenekler (urun_id, ad_tr, ad_en, ek_fiyat, grup_id, sira) VALUES (?, ?, ?, ?, ?, ?)');
    foreach ($kategoriler as $k) {
        $sira += 10;
        $k_ekle->execute(array($k[0], $k[1], $k[2] ?: null, $k[3] ?: null, $sira, $k[4] ? 'mutfak' : 'bar', $k[5], $k[6] ?: null, $k[7] ?: null));
        $kid = (int)$pdo->lastInsertId();
        foreach ($k[8] as $i => $u) {
            $f = $u[6];
            $vegan = strpos($f, 'g') !== false ? 1 : 0;
            $u_ekle->execute(array($kid, $u[0], $u[1], $u[2] ?: null, $u[3] ?: null, $u[4] ?: null, $u[5] ?: null,
                (strpos($f, 'v') !== false || $vegan) ? 1 : 0, $vegan, strpos($f, 'f') !== false ? 1 : 0, strpos($f, 'a') !== false ? 1 : 0, strpos($f, 's') !== false ? 1 : 0, ($i + 1) * 10));
            $uid = (int)$pdo->lastInsertId();
            foreach ($u[7] as $j => $p) {
                $ad = hazir_porsiyon($p[0]);
                $p_ekle->execute(array($uid, $ad[0], $ad[1], $p[1], $j));
            }
            $ssira = 0;
            foreach ($u[8] as $gi => $grup) {
                $g = $grup['grup'];
                $g_ekle->execute(array($uid, $g[0], $g[1], $g[2], $g[3], $g[4], $gi));
                $gid = (int)$pdo->lastInsertId();
                foreach ($grup['secenekler'] as $s) $s_ekle->execute(array($uid, $s[0], $s[1], $s[2], $gid, $ssira++));
            }
        }
    }
}
