# Ügyfélkártyák jelenlegi működése

## Fogalmak

- **Kártyatípus**: a `customer_cards` táblában definiált besorolás, például bronz, ezüst vagy gyémánt. A típus tartalmazza a kártyaszintű pontszabályokat és a kedvezményidőszakokat.
- **Ügyfélkártya**: egy ügyfélhez rendelt aktuális kártyatípus. Egy ügyfélnek egyszerre egy aktív besorolása lehet. A besorolás adminisztrátori művelet; a vásárlás és a pontszám nem sorolja át automatikusan az ügyfelet.
- **Saját kártyaazonosítók**: minden ügyfélnek külön 12 jegyű `loyalty_card_number` és külön 20 karakteres `loyalty_card_code` tartozik. A régi `customers.card_number` mezőt a rendszer nem használja ehhez az azonosításhoz.

## Kártyatípus és besorolás kezelése

A kártyatípusok a **Ügyfélkártyák** listából hozhatók létre és szerkeszthetők. Az ügyfelek besorolása az **Ügyfelekhez rendelt kártyák** oldalon tömegesen, vagy az ügyfél adatlapjának **Kártyatörténet** fülén egyenként módosítható. Új típus hozzárendelése lecseréli az ügyfél korábbi típusát; a pontjai ettől nem vesznek el. A kártya leválasztása nem törli a pontnaplót.

A kiosztási lista ügyfélstátusz, saját kártyaszám, név, e-mail, telefon és kártyatípus szerint szűrhető. Az ügyfél nevére kattintva megnyílik az adatlapja.

## Kedvezmények

Egy kártyatípushoz több dátumozott kedvezményidőszak rögzíthető. Az időszak tartalmazhat alap kedvezménytípust és értéket, termékeket, terméktípus- és kategóriaszabályokat, szolgáltatási kedvezményeket, valamint tört nemesfém bónuszt.

Az értékesítés napján érvényes bejegyzést a rendszer választja ki. A kezdő és záró dátum is beleszámít az időszakba. Átfedéskor a későbbi kezdőnapú bejegyzés nyer; azonos kezdőnapnál a később létrehozott. Ha nincs érvényes időszak, nem jár kártyakedvezmény. A kedvezmény alkalmazásához az alapkártyának is aktívnak és dátum szerint érvényesnek kell lennie.

A pontszabályok és pontbeváltási korlátok kártyatípushoz tartoznak, nem az időszakos kedvezményhez.

## Pontok és pontnapló

A `customer_card_point_transactions` napló az egyes pontjóváírásokat, beváltásokat és lejáratokat külön sorban tárolja. A pont-egyenleg az ügyfél összes kártyatípusának még felhasználható pontjaiból áll, ezért kézi besorolásváltáskor megmarad.

- Jóváírás csak olyan nyugtás vagy számlás értékesítésnél történik, amelyhez ügyfél és kiválasztott kártyatípus is tartozik.
- A jóváírt pontot a kártyatípus `point_amount` és `point_value` beállítása számolja a vásárlás végösszegéből.
- A `point_expiry_months` értéke esetén az adott jóváírás lejárata a vásárlás dátumától számított hónapokkal későbbi. Üres értéknél nincs lejárat.
- A pénztárban 1 pont 1 Ft-nak felel meg. Beváltáskor a rendszer a leghamarabb lejáró pontokat használja fel először, és ellenőrzi a rendelkezésre álló egyenleget, valamint a kártyán megadott `redeem_percent` vásárlási korlátot.
- A lejárt pontokról a `customercard:expire-points` parancs ír naplóbejegyzést. A parancs naponta 00:15-kor van ütemezve; ehhez a Laravel scheduler futtatása szükséges.
- Az ügyfél adatlapján és a kártya részletein a pontmozgások előzménye látható. A `customercard.index` oldalon a pontok hónapok szerinti lejáratszűrője a még fel nem használt naplótételeket mutatja.

A pontnapló bevezetése előtti vásárlásokhoz nincs pontelőzmény, ezért azokból korábbi pontjóváírás nem keletkezik.

## Szintek és inaktivitás

A kártyatípus `tier_points` értéke a mobil felületen kijelzett szintküszöb. A mobil az aktuális típusnál magasabb küszöbű aktív típusok közül a legközelebbit veszi következő szintnek, és megmutatja a pont-egyenleghez képesti különbséget. Ez tájékoztató jellegű; a rendszer nem lépteti át automatikusan az ügyfelet.

A `inactivity_months` jelenleg kártyatípus-beállításként menthető, de önmagában nem töröl pontot, nem módosít besorolást és nem hoz létre inaktivitási eseményt.

## Mobil ügyfélkártya

A `/mobil/customer/login` oldalon az ügyfél e-mail-címmel és saját egyedi kártyakódjával jelentkezik be. Belépéshez az ügyfélfióknak aktívnak kell lennie, és legalább egy aktív kártyatípushoz hozzá kell lennie rendelve. A mobiloldal az aktuális kártyatípust, annak kedvezményét és érvényességét, az ügyfél egyedi kártyaszámát, a pont-egyenleget és a következő szintig hiányzó pontot mutatja.

## Üzembe helyezés

Az ügyfélkártya-típusok, a kedvezményidőszakok és a pontnapló használatához futtatni kell az adatbázis-migrációkat. Újabb ügyfél létrehozásakor az alkalmazás automatikusan generálja a kártyaszámot és a belépési kódot; az adatbázis egyedi indexei megakadályozzák az ismétlődést.
