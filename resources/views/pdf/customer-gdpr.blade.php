<!DOCTYPE html>
<html lang="hu">
<head>
    <meta charset="UTF-8">
    <title>Ügyfélkártya Kedvezmény Program - Belépési nyilatkozat</title>
    <style>
        @page { size: A4 portrait; margin: 12mm; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 7.5px; line-height: 1.35; margin: 0; color: #000; }
        h1 { font-size: 11px; margin: 0 0 6px 0; }
        h2 { font-size: 8px; text-align: center; margin: 8px 0 4px 0; }
        .head td { vertical-align: top; }
        table.data { width: 100%; border-collapse: collapse; margin: 4px 0 8px 0; }
        table.data td { border: 1px solid #000; padding: 6px 6px; font-size: 10px; }
        table.data td.label { width: 22%; font-weight: bold; }
        p { margin: 0 0 3px 0; text-align: justify; }
        .small { font-size: 7px; }
        .italic { font-style: italic; }
        .page-break { page-break-before: always; }
        .sign { margin-top: 40px; }
        .sign-line { border-top: 1px dotted #000; width: 300px; padding-top: 2px; text-align: center; font-size: 9px; }
        .big { font-size: 12px; }
    </style>
</head>
<body>
    <table class="head" width="100%">
        <tr>
            <td><h1>ÜGYFÉLKÁRTYA KEDVEZMÉNY PROGRAM</h1></td>
            <td align="right"><img src="{{ public_path('img/zemef_logo_biz.png') }}" alt="zemef" width="125" height="63"></td>
        </tr>
    </table>

    <strong style="font-size: 9px;">A résztvevő adatai:</strong>
    <table class="data">
        <tr><td class="label">Név:</td><td>{{ $customer->name }}</td></tr>
        <tr><td class="label">E-mail cím:</td><td>{{ $customer->email }}</td></tr>
        <tr><td class="label">Kedvenc üzlet:</td><td>{{ $businessName }}</td></tr>
        <tr><td class="label">Születési idő:</td><td>{{ $customer->birth_date ? \Carbon\Carbon::parse($customer->birth_date)->format('Y.m.d.') : '' }}</td></tr>
        <tr><td class="label">Telefonszám:</td><td>{{ $customer->phone }}</td></tr>
    </table>

    <p>Alulírott jelen belépési nyilatkozat aláírásával kijelentem, hogy az Ügyfélkártya Kedvezmény Programban részt kívánok venni az alábbiak szerint:</p>
    <p>Tudomásul veszem, hogy jelen szándéknyilatkozat önkéntes elhatározásom alapján történő kitöltésével és aláírásával jogosultságot szerzek a részemre kiállított Ügyfélkártya használatára, valamint az ahhoz kapcsolódó kedvezmények és szolgáltatások igénybevételére.</p>
    <p>Kijelentem, hogy az Ügyfélkártya Kedvezmény Program feltételeiről, és a biztosított kedvezményekről, szolgáltatásokról részletes tájékoztatást kaptam, a részvétel feltételeit elfogadom (Ügyfélkártya Kedvezmény Program ismertető).</p>
    <p>Elfogadom, hogy az Ügyfélkártya Kedvezmény Programban kizárólag az Ügyfélkártya felmutatásával vagyok jogosult a kapcsolódó kedvezmények és szolgáltatások igénybevételére.</p>
    <p>Elfogadom és tudomásul veszem, hogy a Zemef Kft. a megadott adatokat az Ügyfélkártya programban való részvételem céljából, és ezen célhoz kötötten használja fel és tartja nyilván, így ezen adatok harmadik személyek részére nem kerülnek továbbításra.</p>
    <p>Tudomásul veszem, hogy személyes adataimat a Zemef Kft. harmadik személyek részére kizárólag törvényben előírt kötelező rendkívüli adattovábbítások esetén adhatja át. A Zemef Kft. ezen adatokat teljes mértékben a vonatkozó jogszabályok betartásával kezeli.</p>
    <p>Hozzájárulásomat adom ahhoz, hogy a Zemef Kft. jelen nyilatkozatban foglalt személyes adataim kezelését végezze.</p>
    <p>Kijelentem, hogy az általam fentiekben megadott személyes adataim a valóságnak megfelelnek és a jelen dokumentumban megjelölt célú és időtartamú adatkezeléséhez önkéntesen, minden külső befolyás nélkül járulok hozzá.</p>
    <p>Elfogadom, hogy a Zemef Kft. nem vállal felelősséget az ügyfélkártya elveszítéséből adódó kár bekövetkeztéért, az illetéktelen felhasználásért, egyéb visszaélésért. Amennyiben az Ügyfélkártya megsemmisül, megsérül, elvész vagy ellopják köteles vagyok azt a Zemef Kft.-nek haladéktalanul jelezni.</p>
    <p>Alulírott jelen okirat aláírásával kijelentem, hogy a Belépési Nyilatkozatot áttanulmányoztam, az abban foglaltakat megértettem, és feltételeit magamra vonatkozónak elfogadom. Kijelentem, hogy az Adatkezelési szabályzatot megismertem és elfogadom.</p>
    <p>1. Hozzájárulok, hogy a Zemef Kft. az Ügyfélkártya használatával kapcsolatos információkról (pl. egyenlegközlés, kártyaműveletek, ajándék pontok …stb) a fent megadott elérhetőségeimre küldött üzenet formájában tájékoztatást nyújtson.</p>
    <p>2. Hozzájárulok, hogy a Zemef Kft. az általa szervezett akcióikról, eseményekről, a forgalmazott termékekről, szolgáltatásokról e-mail hírlevél formájában rendszeresen tájékoztasson. Tudomásom van róla, hogy jelen felhatalmazásom az Adatkezelési Szabályzatban foglaltak szerint bármikor visszavonható.</p>

    <h2>Hozzájáruló nyilatkozat közvetlen üzletszerzési célú adatok kezeléséhez</h2>
    <p>Jelen nyilatkozatban megadott személyes adataival ön kifejezetten, önkéntesen és a személyes adatai kezeléséhez kapcsolódó tájékoztatás megismerése után hozzájárul ahhoz, hogy a Zemef Kft (Székhely: cégjegyzékszám: 03-09-138127, adószám: 13192189-2-13, telephely: 6500 Baja, Köztársaság tér 6. fszt. 1., tel.: +36300833388, email: rendeles@zemef.hu, webhely: https://zemef.hu/), mint adatkezelő személyes adatait üzletszerzés (direkt marketing) céljából kezelje.</p>
    <p>&#9744; Kifejezetten hozzájárulok ahhoz, hogy a Zemef Kft. az általam megadott személyes adatokat közvetlen üzletszerzés céljából, a hozzájárulásom alapján visszavonásáig kezelje, nyilvántartsa, saját marketing és reklám tevékenység céljára felhasználja, részemre elektronikus levelezés, vagy azzal egyenértékű más kommunikációs csatornán hírlevelet, kiadványt küldjön, továbbá a megadott elérhetőségeimen üzletszerzési céllal direkt módon megkeressen.</p>
    <p>&#9744; Kijelentem, hogy a Zemef Kft. Törzsvásárlói kártya (Club Card Program) szabályzatát megismertem.</p>
    <p>&#9744; Kijelentem, hogy fenti nyilatkozataimat önkéntesen, a Zemef Kft adatkezelési tájékoztatójának megismerése tudatában teszem meg.</p>
    <p>szervezet neve, címe: Zemef Kft., 6500, Baja, Dózsa György út 75.</p>

    <div class="page-break"></div>

    <h2>ÜGYFÉLKÁRTYA KEDVEZMÉNY PROGRAM<br>BELÉPÉSI NYILATKOZAT - HOZZÁJÁRULÁSON ALAPULÓ SZEMÉLYES ADATOK KEZELÉSÉHEZ</h2>
    <p><strong><u>Tájékoztatás az érintett jogairól</u></strong></p>
    <p><strong>Az adatkezelő neve, címe:</strong> Zemef Kft., 6500, Baja, Dózsa György út 75.</p>
    <p><strong>Az adatkezelő képviselője (név, elérhetőség):</strong> Faddi Gábor, ügyvezető</p>
    <p><strong>Az adatkezelő honlapja:</strong> www.zemef.hu</p>
    <p><strong>Az adatkezelés jogalapja:</strong> hozzájárulás (GDPR 6. cikk (1) bek. a) pont)</p>
    <p><strong>Az adatkezelés célja:</strong> <strong>Név</strong>: kártyatulajdonos azonosítása, <strong>e-mail cím</strong>: kapcsolattartás és kártyatulajdonos azonosítása, <strong>kedvenc üzlet</strong>: kedvenc üzlete, <strong>születési idő</strong>: személyre szabott ajánlatok biztosítása és születésnapi köszöntő, <strong>telefonszám</strong>: kapcsolattartás</p>
    <p><strong>Adatfeldolgozó igénybevétele:</strong> Netlient Kft., 2600 Vác, Háló köz 3.</p>
    <p><strong>A személyes adatok tárolásának időtartama:</strong> Az utolsó rögzített vásárlói aktivitást követő 2 év után a kártya inaktívvá válik, ettől kezdve kizárólag tárolás történik, majd a következő 5 év elteltével, ha a kártyatulajdonos nem kéri a kártya újra aktiválást, megtörténik az adatok törlése.</p>
    <p><strong>Önnek, mint a Társaságunknál személyes adatok kezelésében érintett személynek joga van</strong></p>
    <p>a) kérelmezni Társaságunktól az Önre vonatkozó személyes adatokhoz való hozzáférést,</p>
    <p>b) az Ön személyes adatainak kiegészítését, helyesbítését, törlését vagy zárolását,</p>
    <p>c) jogszabályban meghatározott feltételek fennállása esetén Önnek joga van az adat-hordozhatósághoz, továbbá</p>
    <p>d) tiltakozhat az Ön személyes adatainak kezelése ellen, illetve</p>
    <p>e) Önnek joga van az adatkezelési hozzájárulását bármely időpontban ingyenesen visszavonni. A visszavonás nem érinti – a hozzájárulás visszavonása előtt – végrehajtott adatkezelés jogszerűségét. A visszavonást Ön postai vagy elektronikus úton is kezdeményezheti a rendeles@zemef.hu e-mail címen.</p>
    <p>f) Önnek joga van a felügyeleti hatósághoz panaszt benyújtani (Nemzeti Adatvédelmi és Információszabadság Hatóság, http://naih.hu, telefonszám: +36 (1) 391-1400, posta-cím: 1363 Budapest, Pf.: 9., e-mail: ugyfelszolgalat@naih.hu). Amennyiben Ön külföldi állampolgár, úgy a lakhelye szerinti felügyeleti hatóságnál is panaszt tehet.</p>
    <p>g) Jogai megsértése esetén Ön bírósághoz fordulhat. A bíróság az ügyben soron kívül jár el. Az adatvédelmi perek elbírálása a törvényszék hatáskörébe tartozik, a per – az Ön választása szerint – az Ön lakhelye vagy tartózkodási helye szerinti törvényszék előtt is megindítható.</p>
    <p>Kérjük Önt, hogy mielőtt a felügyeleti hatósághoz vagy bírósághoz fordulna panaszával – egyeztetés és a felmerült probléma minél gyorsabb megoldása érdekében – keresse meg Társaságunkat.</p>
    <p>További információ az adatkezelési tájékoztatónkban olvasható, amely Társaságunk honlapján (www.zemef.hu) a láblécben/fejlécben található. Az adatkezelési tájékoztató közvetlen linkje: https://zemef.ugyfelkartya.hu/adatvedelem</p>
    <p>A személyes adatok kezelése tekintetében a főbb irányadó jogszabályok a természetes személyeknek a személyes adatok kezeléséről szóló az Európai Parlament és a Tanács (EU) 2016/679 rendelete (GDPR), illetve az információs önrendelkezési jogról és az információ-szabadságról szóló 2011. évi CXII. törvény (Infotv.).</p>

    <p class="italic" style="margin-top: 8px;"><strong>Tájékoztatás</strong></p>
    <p class="italic">Az adatkezelés hozzájáruláson alapul, melynek megadása önkéntes. A reklámok közvetlen megkeresés módszerével történő küldésének a megtiltására, illetőleg hozzájárulása visszavonására bármikor indokolás nélkül, az alábbi címeken, illetve a Zemef Kft. bármelyik Zálogfiókjában - név, születési dátum megadásával – van lehetősége vagy a Zemef Kft fenti email elérhetőségen vagy postai küldeményként a Zemef Kft, 6500 Baja Köztársaság tér 6. fszt. 1. címen tudja szándékát bejelenteni.</p>
    <p class="italic">A megadott személyes adatokat a Zemef Kft munkavállalói ismerhetik meg. A Zemef Kft igénybe vesz adatfeldolgozókat, melyek felsorolását a Zemef Kft mindenkor hatályos adatvédelmi szabályzatának melléklete tartalmazza, amely – az adatkezelési tájékoztatóval együtt - megtekinthető valamennyi Zálogfiókban. A Zemef Kft Törzsvásárlói kártya (Club Card) megszerzésével kapcsolatban megadott személyes adatokat, mint adatfeldolgozó a Netlient Kft kezeli (2600 Vác, Háló köz 3., kapcsolattartó: Szilágyi András).</p>
    <p class="italic">A Zemef Kft kérelemre, a jogszabályban meghatározott határidőn belül köteles tájékoztatást adni a kezelt személyes adatokról, azok forrásáról, az adatkezelés céljáról, jogalapjáról, időtartamáról, az adatfeldolgozó nevéről, címéről és az adatkezeléssel összefüggő tevékenységéről, adatvédelmi incidens esetén az adatvédelmi incidens körülményeiről, hatásairól és az elhárítására megtett intézkedésekről, továbbá - az adatok továbbítása esetén - az adattovábbítás jogalapjáról és címzettjéről.</p>
    <p class="italic">Bármikor kérhető a személyes adatok helyesbítése, továbbá - jogszabály által meghatározott adatkezelések kivételével - az adatok zárolása vagy törlése, továbbá törvényben meghatározott esetekben az érintett tiltakozhat személyes adatainak a kezelése ellen. Amennyiben a személyes adatok kezelésével kapcsolatban jogsérelem következett be, vagy annak közvetlen veszélye áll fenn, úgy az érintett a Nemzeti Adatvédelmi és Információszabadság Hatóság felé bejelentést tehet, illetve a személyes adatok védelméhez fűződő jogok megsértése esetén bírósághoz fordulhat.</p>

    <p class="big" style="margin-top: 30px;">Alulírott jelen okirat aláírásával elismerem, hogy a <strong>{{ $customer->loyalty_card_number }}</strong> számú Ügyfélkártyát átvettem.</p>
    <p class="big">Aláírásommal igazolom, hogy a tájékoztatást az érintett jogaimról elolvastam.</p>

    <table width="100%" class="sign">
        <tr>
            <td><div class="sign-line">aláírás</div></td>
            <td align="right" style="font-size: 9px;">Kelt: {{ now()->format('Y.m.d.') }}</td>
        </tr>
    </table>
</body>
</html>
