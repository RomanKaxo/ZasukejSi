# Scraper

> **Stav k 5. 12. 2026 (audit v5, R20): scraper je ve výchozím stavu vypnutý** (`SCRAPER_ENABLED=false`, `config/scraper.php`).
> Běhy, stahování, import i plánovač se zastaví s hláškou. Zapnout ho smí provozovatel až po právním posouzení a jen pro zdroje
> s doloženým právním základem; fotky a telefonní čísla třetích osob bez jejich souhlasu se nepřebírají.
> Bezpečná alternativa: pozvánka „převezmi svůj profil“ nebo ruční zadání administrátorem se souhlasem dotčené osoby.


Konfigurovatelný scraper pro sekundární projekty. Nový web se přidává jako **řádek v databázi a sada selektorů**, ne jako nová třída.

---

Postup, jak scraper celý projet a ověřit — krok za krokem, s tím, podle čeho se pozná, že to je dobře — je v [scraper-test-plan.md](scraper-test-plan.md).

## Jak to funguje

```
scrape_sources        web, adresa, adaptér, nastavení (prodleva, stránkování, obrázky)
  └─ scrape_field_maps    selektor → naše pole (+ transformace)
scrape_runs           jeden běh: kdy, kolik stránek, kolik nového, co selhalo
scrape_items          jeden nalezený profil, čeká na kontrolu
```

Běh **nikdy nezapisuje do `profiles`**. Položka se stáhne jako `pending`, člověk ji schválí a teprve pak z ní vznikne profil — a i ten je nepublikovaný a ve stavu ke schválení. Na web se nic nedostane bez dvou vědomých kroků.

---

## Spuštění

```bash
php artisan scrape:run eurogirlsescort-cz --dry-run --limit=3
```

| Přepínač | K čemu |
|---|---|
| `--dry-run` | stáhne a vyextrahuje, nic neuloží — na ladění selektorů |
| `--url=…` | jeden konkrétní profil místo procházení výpisu |
| `--limit=N` | zastaví po N detailech |
| `--pages=N` | kolik stránek výpisu projít |

Vypnutý zdroj jde spustit jen s `--dry-run`. V administraci je u zdroje tlačítko **Zkušební běh** se stejnými volbami.

Každý běh si zapisuje, co dělal — které stránky výpisu přečetl, kolik na nich bylo odkazů, co si vyžádal robots.txt a u zkušebního běhu jaké hodnoty selektory vrátily. V administraci je to u běhu pod **Průběh**; ladit selektory se dá odtud, bez konzole.

---

## Import do profilů

Schválená položka se stane profilem. V administraci je to akce u řádku a hromadná akce u výběru; u větší sklizně se hodí konzole, protože stahování fotek čeká prodlevu podle zdroje a u dvou tuctů profilů to trvá čtvrt hodiny.

```bash
php artisan scrape:import eurogirlsescort-cz --approve
```

| Přepínač | K čemu |
|---|---|
| `--approve` | vezme i čekající položky, ne jen schválené |
| `--limit=N` | zastaví po N položkách |
| `--without-images` | přeskočí stahování fotek |
| `--skip-duplicates` | vynechá položky označené jako možná duplicita |

Duplicita se před každým importem ověří znovu — uložený nález je snímek z okamžiku stažení a profil vzniklý tímtéž během v něm není. Jedna chybná položka nezastaví zbytek; skončí ve stavu `failed` s důvodem.

**Co vznikne, je nepublikované a ve stavu ke schválení.** Import přesouvá řádky do fronty, nedává nic na web.

---

## Duplicity

Scraper dřív poznal jen opakování sebe sama — tutéž `external_id` z téhož zdroje. Tatáž žena inzerovaná na druhém webu, nebo už existující jako profil u nás, prošla bez povšimnutí a import z ní udělal druhý profil.

Při stažení se u položky vyhodnotí, jestli nejde o někoho, koho už máme. Porovnává se v tomto pořadí:

| Signál | Síla | Jak |
|---|---|---|
| Telefon | silný | posledních devět číslic, takže `+420 777 123 456` a `777123456` je totéž |
| Jméno i město | střední | bez diakritiky, velikosti písmen a mezer — `Anička` = `ANICKA` |
| Jen jméno | slabý | pracovní jméno sdílí spousta dívek, takže je to nápověda, ne tvrzení |

Existující profil má přednost před jinou položkou ve frontě: profil už na webu je, takže druhý import je ta skutečná chyba. Zamítnutá položka se jako duplicita nenabízí — zamítnutí bylo rozhodnutí a tohle by ho vracelo zpět.

Nález se ukládá k položce, aby šel filtrovat bez dotazu na každý řádek. Je to snímek z okamžiku stažení; profil vzniklý později v něm není, proto je ve frontě hromadná akce **Znovu zkontrolovat duplicity**. Před importem se nález připomene v potvrzovacím okně.

Nic se neblokuje automaticky. Kontrola hlásí kandidáty s důvodem, rozhoduje pořád člověk.

---

## Co se hlásí do administrace

Provozní zprávy chodí **jen do administrace**, nikdy do zvonku na webu. Kanál byl původně jeden a „profily zmizely ze zdroje" tak mířilo každé dívce a každému členovi — o údržbě, se kterou nemůžou nic dělat. Oddělené je to sloupcem `audience`, ne konvencí, aby se zpráva pro obsluhu nemohla dostat na frontend tím, že někdo zapomene scope.

Hlásí se:

- **souhrn plánovaného běhu** — ale jen když je co říct. Běh, který nenašel nic nového, je systém fungující podle plánu, a notifikace o tom každou noc je způsob, jak přestat notifikace číst,
- **selhaný běh** a **pozastavený zdroj**,
- **profily, které zmizely ze zdroje**.

Ruční běh nehlásí nic: obsluha u toho seděla a výsledek viděla. Na nástěnce je dlaždice **Zprávy z provozu** za posledních 24 hodin.

## Automatické spouštění

Zdroj se sám nespouští, dokud mu nenastavíte interval (**Zdroj → Automatické spouštění**). Bez něj se chová jako dosud, tedy jen ručně.

| Pole | Význam |
|---|---|
| Interval (hodiny) | prázdné = žádné automatické spouštění; 24 znamená jednou denně |
| Další běh | prázdné a s vyplněným intervalem = hned při nejbližší kontrole |
| Stránek výpisu na běh | prázdné = `max_pages` z nastavení zdroje |
| Maximálně profilů na běh | prázdné = bez omezení |

Vypnutý zdroj se nespustí ani s intervalem — stejná pojistka, jakou má runner.

Plánovač kontroluje každou hodinu a spustí jen zdroje, jejichž slot nastal:

```bash
php artisan scrape:due
```

| Přepínač | K čemu |
|---|---|
| `--source=slug` | omezí na jeden zdroj |
| `--force` | spustí zapnuté zdroje bez ohledu na plán |

Vyžaduje cron `* * * * * php artisan schedule:run`, stejně jako životní cyklus předplatných. Běh, který selže, si slot přesto posune — jinak by každá další kontrola začínala tímtéž rozbitým zdrojem.

---

## Když web vrací 403

„HTTP 403 — web nás odmítl" je pravda a k ničemu. Neřekne, jestli web odmítá **adresu tohohle serveru**, **jméno našeho bota**, nebo **všechno, co nevypadá jako prohlížeč** — a každá z těch tří věcí se řeší jinak. Navíc odpověď závisí na tom, odkud se ptáte: tatáž adresa vrací 200 z vývojářského stroje a 403 ze serveru, takže hádat to lokálně je hádání.

U zdroje je proto **Diagnostika spojení**. Projde krátký žebřík pokusů odtamtud, kde na tom záleží, a řekne, na které příčce to prošlo:

1. současné nastavení zdroje,
2. hlavičky skutečného prohlížeče,
3. prohlížeč + `Referer` z téhož webu,
4. robots.txt se současným nastavením — *pustí nás web vůbec?*,
5. domovská stránka — *je to o cestě, nebo o adrese?*

U každého pokusu je stav, hlavička `Server`, kousek textu z odpovědi a rozpoznaná ochranná služba. **Tělo odpovědi je to podstatné:** stránka Cloudflaru se pozná na první pohled a bez ní se hádá, kdo vlastně odmítl.

Když něco projde, diagnostika rovnou vypíše `user_agent` a `headers` k uložení do nastavení zdroje.

### Co který výsledek znamená

| Výsledek | Co s tím |
|---|---|
| Projde až **hlavičky jako prohlížeč** | Web odmítá cokoli, co nevypadá jako prohlížeč. Uložte navržené nastavení. |
| Neprojde nic, **ani robots.txt** | Blokovaná je adresa serveru. Pomůže `proxy` u zdroje, nebo stahovat odjinud. |
| **robots.txt projde**, stránka ne | Blokace je na té cestě. Zkuste jiný vstupní bod, nebo ověřte, že stránka existuje. |
| **Kontrola prohlížeče** (Cloudflare „Just a moment") | Vyžaduje JavaScript a žádná kombinace hlaviček to neobejde. Zbývá `render_endpoint`, nebo proxy s adresou, které web důvěřuje. |

### Pět cest, jak z webu dostat profily

Seřazeno podle toho, jak dlouho vydrží — ne podle toho, jak rychle se zprovozní.

**1. Domluva s provozovatelem.** Export, feed nebo povolení pro adresu serveru. Jediné, co nepřestane fungovat, až ochrana přitvrdí, a u katalogu obvykle levnější než scrapování.

**2. Přímé stahování.** Funguje všude, kde není ochrana proti robotům. Nastavení viz níž.

**3. Vložení uložených stránek.** Dvě tlačítka u zdroje, obě **bez jediného požadavku na cizí web** — takže fungují i tam, kde web server odmítá. Selektory, věková pojistka, vlastní pravidla, kontrola duplicit i fronta ke kontrole jsou úplně stejné; liší se jen to, odkud HTML přišlo.

- **Vložit staženou stránku** — jeden profil, zkopírovaný zdrojový kód.
- **Nahrát ZIP se stránkami** — celá dávka najednou, až 500 stránek.

U ZIPu je těžká část adresa, ne archiv: uložená stránka neví, odkud je, protože prohlížeč ji pojmenuje podle titulku. Hledá se proto ve čtyřech místech, od nejdůvěryhodnějšího:

1. **manifest v archivu** (`manifest.csv`, `urls.csv`, `adresy.txt` — řádky `soubor.html;https://adresa`), protože ho někdo psal záměrně,
2. **komentář `saved from url=(…)`**, který Chrome a Edge píšou na začátek každé stránky uložené přes „Uložit jako" — díky tomu není potřeba psát nic,
3. **`<link rel="canonical">`**, tedy adresa, kterou uvádí sám web,
4. **`<meta property="og:url">`**.

Soubor, u kterého adresa není ani v jednom, se **nahlásí jménem a přeskočí**. Import pod špatnou adresou by tiše přepsal jiný profil, a to je horší než jeden řádek „tuhle jsem nepoznal".

Jeden archiv je jedna sklizeň: v historii běhů z toho vznikne **jeden běh**, ne padesát. Jedna rozbitá stránka nezastaví zbytek dávky.

Fotky se stahují až při importu profilu, takže ty už web pouštět musí — pokud ne, profil vznikne bez nich.

**4. Externí renderer** (`render_endpoint`). Adresa se pošle přes vykreslovací službu, která umí spustit JavaScript. Tlačítko **Otestovat renderer** ověří, jestli daná služba stránku opravdu vykreslí, nebo vrátí tutéž prázdnou skořápku.

**5. Proxy** (`proxy` u zdroje). Stahuje se z jiné adresy.

U posledních dvou stojí za to být přesný: pokud web zapnul kontrolu prohlížeče, je to přístupová kontrola, kterou tam někdo dal záměrně. Nastavit jiný User-Agent je jedna věc, obejít kontrolu je věc jiná — a rozhodnutí, jestli po té cestě jít, je na provozovateli, ne na scraperu. Proto ani jedno není zapnuté samo.

Co scraper **neumí a umět nebude**: řešit CAPTCHA, měnit otisk TLS ani jinak předstírat, že je prohlížeč, kterým není.

### Cookies

`cookies` u zdroje pošle hlavičku `Cookie` — formát `jmeno=hodnota; druhe=hodnota`. Hodí se u katalogů za přihlášením.

U kontroly prohlížeče typu Cloudflare **nepomůže**: ta váže své cookie na adresu a User-Agent, kterým ji vydala, takže zkopírovaná z jiného počítače neplatí. Lepší to říct rovnou než nechat někoho hodinu zkoušet.

### Poznámka k User-Agentu

Výchozí je `ZasukejSi/1.0 (+https://zasukejsi.cz/kontakt)`. Bez slova „bot", protože řada plošných pravidel odmítá cokoli, co ho v sobě má — včetně slušně ohlášených čtenářů, které robots.txt téhož webu povoluje. Adresa v něm zůstává: kdo se chce ozvat, ví kam. Řada plošných pravidel ale odmítá všechno, co není prohlížeč — včetně slušně ohlášených robotů, které **robots.txt téhož webu povoluje**. U eurogirlsescort.cz robots.txt nezakazuje žádnou cestu a předepisuje `Crawl-delay: 5`, který dodržujeme.

Přepnout se na hlavičky prohlížeče je proto obhajitelné, ale je to rozhodnutí, ne technikálie — a proto ho diagnostika **nabídne, neudělá sama**.

## Věková pojistka

**Nic pod osmnáct. Nikdy.**

Všechno ostatní, co scraper dělá, je otázka kvality — špatná cena je trapná, zastaralý profil otravný. Tohle do té kategorie nepatří, a proto je to pojistka, ne další řádek ve frontě ke kontrole: reviewer proklikávající padesát profilů v jedenáct večer je přesně ten mechanismus, který tu nesmí být poslední obranou.

Kontroluje se na dvou místech, kde data překračují hranici: když se ze stažené stránky stává položka ve frontě, a když se z položky stává profil. Položka s uvedeným věkem pod hranicí se rovnou zamítne a nedá se schválit ani importovat — ani po ruční úpravě, ani připojením k existujícímu profilu.

- `minimum_age` smí hranici **zvýšit** (web, který inzeruje jen ženy nad 21, to může říct), **snížit ji nemůže nikdo**. Pojistka bere `max(18, nastavení)`.
- **Neuvedený věk se neblokuje** — to není důkaz ničeho a patří do revize. Blokuje se uvedený věk pod hranicí.
- Věk se čte i z věty: „17 let" je sedmnáct. Nesmyslná hodnota se čte jako neuvedeno, ne jako „v pořádku".

## Vlastní pravidla

Věková pojistka je v kódu, protože se o ní nediskutuje. Všechno ostatní, co má zůstat venku — agenturní spam vlepený do každého popisu, město, které nechceme, inzerát bez telefonu — je úsudek o tomhle katalogu v tuhle chvíli a mění se. V kódu by to znamenalo deploy při každé změně, takže to patří do nastavení zdroje.

Jedno pravidlo na řádek, `pole operátor hodnota`. Položka, která pravidlu vyhoví, se rovnou zamítne:

```
# telefon vlepený do popisu = agentura
about_me ~ /whatsapp\s*\+\d{6,}/i
city != Brno
phone empty
```

Operátory: `~` (odpovídá výrazu) · `!~` (neodpovídá) · `=` · `!=` · `empty` · `not_empty`. Seznamy se posuzují jako text, takže pravidlo o službách funguje, i když jich je osm. Řádek začínající `#` je poznámka.

Pravidlo umí jedinou věc: **odmítnout položku**. Nepřepíše hodnotu, nic nepublikuje a nemění význam pole — což drží následek překlepu na jednom místě, a viditelném. Nesrozumitelný řádek se přeskočí a formulář to řekne při uložení; pravidlo, kterému nikdo nerozumí, nesmí potichu začít odmítat profily.

## Weby, které se skládají až v prohlížeči

Stránka postavená v Reactu nebo Vue přijde jako prázdná skořápka: selektory nenajdou nic. Spouštět kvůli tomu prohlížeč by znamenalo Chrome, frontu a hodně paměti kvůli hrstce webů.

Jenže skořápka prázdná není. Aby data nemusela stahovat dvakrát, veze si je s sebou — `__NEXT_DATA__`, `window.__NUXT__`, bloky `application/json`. Ta kopie je navíc **lepší než cokoli, co by vydoloval selektor**: je to vlastní datová struktura webu, s pořádnými typy, a s designem se nehýbe.

Selektor se zapíše jako `json:props.pageProps.profile.name`. **Dílna** takovou stránku pozná, řekne to a vypíše všechny dostupné klíče.

Zbývá případ, kdy stránka opravdu nic neveze a obsah si dotahuje až po načtení. Tam scraper nepomůže — a Dílna to napíše místo aby to předstírala. Pro ten případ je `render_endpoint`: adresa se pošle přes vykreslovací službu, kterou má provozovatel po ruce, a zbytek scraperu o tom neví. `{url}` v adrese se nahradí zakódovanou adresou, jinak se připojí jako `?url=`.

## Ohleduplnost k cílovému webu

Zabudované, ne volitelné:

- **`robots.txt` se čte při každém běhu** a ukládá ke zdroji, takže je zpětně dohledatelné, co web požadoval.
- **Prodleva mezi požadavky je vyšší z dvojice** „nastavení zdroje" a „`Crawl-delay` z robots.txt". Zdroj lze zpomalit, nikdy zrychlit pod hodnotu, kterou web žádá.
- Zakázané cesty se nestahují; požadavek na ně skončí chybou, ne tichým přeskočením.
- Prodleva se počítá **zvlášť pro každý host**, aby stahování fotek z CDN nebrzdilo čtení stránek a naopak.
- Každý požadavek jde přes `HttpFetcher`, takže na tohle nelze zapomenout na volajícím místě.
- **Kódování se převádí na UTF-8.** Podle hlavičky odpovědi, jinak podle `<meta charset>`, jinak jako Windows-1250 — což staré české, slovenské a polské weby většinou jsou. Bez toho se stránka nerozbila, jen tiše zapsala do profilu „Krist??na".
- **Zdroj se na dobu běhu zamkne.** Cron a kliknutí v administraci se snadno potkají a dva běhy naráz zátěž zdvojnásobí — prodleva mezi dotazy se totiž počítá zvlášť v každém procesu, takže sama proti souběhu nepomůže.
- **`max_requests` je strop na celý běh.** Chybné stránkování dokáže vyrobit nekonečný seznam adres; bez stropu by scraper poslušně ťukal, dokud ho někdo nezastaví. Zbytek se stáhne příště.
- **Nestahuje se, co se nezměnilo.** Detail se stahuje podmíněně (`If-None-Match`, `If-Modified-Since`); když web odpoví `304`, běh jde dál a nesahá se ani na fotky. Weby, které tyhle hlavičky neposílají, odchytí porovnání otisku obsahu.
- **`Retry-After` se respektuje.** Když web u `429` nebo `503` řekne, za jak dlouho to zkusit znovu, odsune se další dotaz na ten host o tu dobu — a hláška to řekne i obsluze.
- **Opakuje se jen to, co má smysl opakovat.** Výpadek spojení, `429` a chyby 5xx ano; `403` a `404` ne. Ptát se podruhé webu, který nás právě odmítl, je jistý způsob, jak si blokaci prodloužit.

U `eurogirlsescort.cz` robots.txt nezakazuje žádnou cestu a předepisuje `Crawl-delay: 5`. Zdroj má proto výchozí prodlevu 5 s.

---

## Přidání dalšího webu

**Začněte v Dílně** (Administrace → Scraper → Dílna). Stáhne jednu stránku a odpoví na to, co se jinak zjišťuje opakovanými zkušebními běhy:

- **Prozkoumat web** — je robots.txt čitelný, existuje sitemapa, jaké skupiny podobných odkazů na stránce jsou (s hotovým návrhem `detail_link_selector` i `detail_url_pattern`) a co web zveřejňuje sám o sobě.
- **Vyzkoušet selektory** — projde všechna mapování polí na zadané adrese a ukáže vedle sebe, **co selektor našel** a **co z toho zbylo po transformacích**. Selektor, který nenašel nic, vypadá jinak než selektor, který našel správně a hodnotu pak zahodila transformace — dřív to obojí vypadalo jako prázdné pole.

Nic z toho se neukládá a nevzniká z toho běh.

1. **Administrace → Scraper → Zdroje → Nový.** Vyplňte adresu a nastavení:

   | Klíč | Význam |
   |---|---|
   | `listing_path` | cesta k výpisu, např. `/eskort` |
   | `pagination_param` | parametr stránkování (`page`) |
   | `pagination_pattern` | nebo cesta, např. `/page/{page}/` |
   | `detail_link_selector` | selektor odkazů na detail |
   | `detail_url_pattern` | regulární výraz, kterým se odkazy profiltrují |
   | `external_id_pattern` | odkud vzít ID profilu (kvůli deduplikaci) |
   | `image_selector`, `image_attribute` | kde jsou fotky |
   | `image_prefer_pattern` | která velikost, když web nabízí víc variant |
   | `crawl_delay`, `timeout`, `max_pages`, `image_limit` | limity |
   | `discovery` | `listing` (procházet výpis) nebo `sitemap` |
   | `sitemap_url`, `sitemap_changed_only` | odkud číst sitemapu a jestli brát jen změněné |
   | `pagination_mode`, `next_link_selector` | `paged` (číslo stránky) nebo `next_link` (odkaz „další") |
   | `conditional_requests` | stahovat jen změněné stránky (výchozí zapnuto) |
   | `proxy` | jen pro weby blokující adresu serveru |
   | `auto_pause`, `failure_threshold` | po kolika selháních v řadě se zdroj sám pozastaví |
   | `max_attempts` | kolikrát se zkusí stránka, která se nepodařila stáhnout |
   | `run_window_from`, `run_window_to`, `run_days` | kdy se smí spouštět plánovaný běh |
   | `existence_confirmations`, `existence_interval_hours`, `existence_batch` | kontrola, že importované profily na zdroji pořád jsou |
   | `redesign_guard`, `redesign_min_items`, `redesign_ratio` | zastavení běhu, když web přestal jít přečíst |
   | `keep_snapshot` | uchovat staženou stránku pro Dílnu |
   | `minimum_age` | věková hranice; zvýšit lze, snížit pod 18 ne |
   | `max_requests` | strop požadavků na jeden běh, 0 = bez omezení |
   | `content_rules` | vlastní pravidla, čím se položka odmítne |
   | `render_endpoint` | externí služba, která stránku vykreslí v prohlížeči |

   Klíče z tabulky mají ve formuláři vlastní pole; syrový editor `Nastavení` je pro to ostatní.

2. **Mapování polí** — u zdroje záložka *Mapování polí*. Jeden řádek = jeden selektor a naše pole.

   Selektor je CSS, nebo XPath — a navíc:

   | Zápis | Co čte |
   |---|---|
   | `jsonld:name` | JSON-LD, které web publikuje pro vyhledávače |
   | `jsonld:address.addressLocality` | vnořená hodnota; do hloubky se jde tečkou |
   | `meta:og:title` | OpenGraph a ostatní meta značky |
   | `json:props.pageProps.profile.name` | data vložená do stránky u webů skládaných v prohlížeči |

   Tohle je **jediný zápis, který nezávisí na vzhledu stránky**: web ta data udržuje záměrně a přežijí i redesign, na rozdíl od selektoru. Weby, které publikují dost, jdou nastavit bez jediného selektoru — včetně galerie, protože `image_selector` přijímá stejný zápis (`jsonld:image`). Co konkrétní stránka nabízí, vypíše Dílna.

3. **Vyzkoušejte** `--dry-run --url=…` a selektory dolaďte.

4. Teprve pak zdroj **zapněte**.

Web s neobvyklým výpisem dostane vlastní adaptér: implementujte `SourceAdapter` a zaregistrujte ho v `AdapterRegistry`.

**Zkratka:** má-li web sitemapu, přepněte `discovery` na `sitemap` a `detail_link_selector`, `pagination_param` ani `pagination_pattern` řešit nemusíte. Stačí `detail_url_pattern`, aby se z celého webu vybraly jen profily.

### Přenesení nastavení jinam

U zdroje **Stáhnout nastavení** uloží JSON s nastavením i všemi mapováními polí. Na jiném prostředí ho **Načíst nastavení ze souboru** (tlačítko nad seznamem zdrojů) vrátí zpátky. Nic staženého se nepřenáší — je to recept, ne úroda. Načtený zdroj je vždy vypnutý a bez plánu, aby špatný selektor nezačal sám bušit do cizího webu.

---

## Transformace

Spouštějí se v zadaném pořadí. Bez argumentu jako `"trim"`, s argumentem jako `["regex", "/(\\d+)/"]`.

`trim` · `collapse_whitespace` · `lower` · `upper` · `strip_tags` · `digits` · `int` · `float` · `boolean` · `regex` · `replace` · `prefix` · `suffix` · `absolute_url` · `map` · `first` · `compact` · `unique` · `strip_invisible` · `reject`

**`strip_invisible`** odstraní mezery nulové šířky, spojovníky a BOM. Některé weby je sypou do textů proti kopírování; přežijí `trim` a skončí v profilu jako neviditelný chuchvalec na konci popisu.

**`reject`** zahodí celé položky odpovídající vzoru — `["reject", "/^\\d+\\s*Hodiny$/ui"]`. Běží nad seznamem dřív než transformace po prvcích, protože maže položky místo aby je přepisovala. Hodí se, když jeden selektor sbírá víc tabulek najednou: na eurogirlsescort.cz sdílí tabulka služeb značkování s otevírací dobou a ceníkem, takže mezi službami skončí „Úterý" a „12 Hodiny".

**Časté zaseknutí:** selektor jako `table tr` vrátí desítky řádků a `regex` proběhne na každém, takže většina vyjde prázdná. `compact` je zahodí, teprve pak má `first` smysl:

```json
[["regex", "/(\\d{3})\\s*cm/u"], "compact", "first", "int"]
```

---

## Deduplikace a opakované běhy

Položka je jednoznačná dvojicí zdroj + `external_id`. Další běh:

- **beze změny** (shodný hash obsahu) — jen se poznamená, že profil byl viděn
- **změněný** — přepíše se a vrátí ke kontrole
- **zamítnutý nebo importovaný** — zůstává, další běh ho do fronty nevrátí

U sitemapy se navíc dá nechat jen to, co web sám označil jako změněné od posledního úspěšného běhu (`sitemap_changed_only`). Z nočního běhu se tím stane pár profilů místo celého webu.

### Kdy se smí stahovat

Plánovanému běhu se dají nastavit **hodiny a dny**. Stahovat cizí web v jeho nejrušnější hodinu je nezdvořilé a zároveň nejjistější cesta k tomu, aby si nás všimli a zablokovali; ve tři ráno je to nestojí nic.

| Klíč | Význam |
|---|---|
| `run_window_from`, `run_window_to` | hodiny 0–23; okno smí přecházet přes půlnoc (22 → 6) |
| `run_days` | dny v týdnu 1–7, pondělí první; prázdné nebo všech sedm = bez omezení |

Mimo okno se běh nespustí a `scrape:due` napíše, kdy se okno zase otevře. **Ruční běh a `--force` se oknem neřídí** — když u toho někdo sedí a čeká, odpověď na „smím?" je zjevná.

### Když se stránka nepodaří stáhnout

Selhání detailu se **ukládá jako položka ve stavu Chyba**, ne jako číslo v počitadle. Dřív byla adresa pryč a profil se vrátil, až když někdo prošel celý výpis znovu — u běhů, které se ptají jen na to, co se změnilo, klidně nikdy.

Další pokus je vždycky s odstupem, který roste: **15 minut → 1 hodina → 6 hodin → 24 hodin**. Cokoli rozbilo první pokus je málokdy spravené o vteřinu později a ptát se hned znovu je způsob, jak už tak nemocný web dorazit. Po vyčerpání pokusů (`max_attempts`, výchozí 5) se zdroj sám ptát přestane; položka zůstane ve frontě s poznámkou.

Jeden běh si vezme nejvýš 50 takových adres, aby se z běhu po týdenním výpadku nestala tisícistránková dohánička.

V administraci u stažených položek je sloupec **Pokusy** (a kdy je další), filtry *Čeká na další pokus* a *Scraper to vzdal* a hromadná akce **Zkusit stáhnout hned**, když se ví, že web zase funguje. „Vrátit ke kontrole" počitadlo pokusů nuluje.

Zkušebního běhu se to netýká: nic nezaznamenává a frontu s sebou netahá.

### Fotky se neukládají dvakrát

Opakovaný import přidával celou galerii znovu, takže profil po třetím importu nesl tři kopie každé fotky. Dvě pojistky, každá chytá něco jiného:

- **shodná adresa** — nestojí ani jeden požadavek,
- **shodný otisk obsahu** — chytne tutéž fotku na nové adrese po redesignu i dvakrát pod jiným jménem v jedné galerii.

Fotky nahrané ručně se do porovnání zapojí taky: otisk se u nich dopočítá při prvním setkání a uloží.

### Jedna dívka, víc webů

Tatáž dívka inzeruje na třech katalozích. Import každého z nich udělal další profil a jediným lékem bylo dva ručně smazat — načež je další běh vyrobil znovu, protože nic nezaznamenalo, že je otázka vyřešená.

U položky je proto akce **Připojit k existujícímu profilu** (u položky označené jako duplicita je profil rovnou předvyplněný). Profil pak má víc zdrojů:

- doplní se jen prázdná pole a chybějící služby, **nic vyplněného se nepřepíše** — druhý katalog nepřebíjí něčí rozhodnutí,
- fotky, které profil už má, se nestahují znovu ani z jiného webu,
- **za zmizelý se profil ohlásí, až ho ztratí všechny zdroje.** Že ji jeden web stáhl, neznamená, že skončila.

V detailu profilu je záložka **Zdroje profilu**: odkud pochází, jestli tam inzerát pořád je, a tlačítko odpojit, když se ukáže, že to přece jen není tatáž osoba. Odpojení nic nemaže — položka se vrátí do fronty ke kontrole.

### Když se web předělá

Předělaný web rozbije všechny selektory naráz. Běh, který na to naběhne, není sklizeň — je to sto profilů označených za rozbité jedním po druhém scraperem, který stránku prostě neumí přečíst.

Dvě pojistky:

**Existující data se nepřepíšou prázdnem.** Stránka, která najednou nevrátí žádné z povinných polí, přestože dřív vracela, je mnohem častěji rozbitý selektor než dívka, co smazala celý inzerát a nechala stránku stát. Položka si podrží, co měla, a zapíše se to jako neúspěšný pokus (takže se to samo zkusí znovu).

**Běh se zastaví.** Když z prvních několika stránek většina nevrátí povinná pole (`redesign_min_items`, `redesign_ratio` — výchozí 5 stránek a 80 %), běh skončí chybou „vypadá to, že se web předělal". Prvních pár stačí k rozpoznání; zbývajících pětadevadesát jsou zbytečné dotazy na cizí server. Vypíná se `redesign_guard`.

### Uložená stránka

Oprava selektoru znamenala stáhnout stránku znovu — jednou, aby bylo vidět, co je špatně, a pak při každém pokusu. Každý takový dotaz jde na cizí server pro stránku, kterou jsme už jednou stáhli a zahodili, a na webu, který nás zrovna odmítá, to nejde vůbec.

Scraper si proto poslední staženou stránku nechává (gzipovanou na disku, `keep_snapshot`). V **Dílně** je přepínač **Použít uloženou stránku**: zkouška nad ní je tentýž pokus jako naživo, jen bez požadavku — je to přesně to, co viděl extraktor, včetně převodu kódování. Úklid je maže spolu se zbytkem účetnictví (`--snapshot-days`, výchozí 30 dní bez doteku).

### Historie změn

Opakovaný scrape přepsal položku na místě. Počitadlo řeklo „aktualizováno" a tím to skončilo — které pole se hnulo, z čeho na co, jestli přibyla nebo zmizela fotka, všechno pryč v okamžiku zápisu. To je rozdíl mezi katalogem a momentkou.

Každá skutečná změna teď zakládá řádek v historii, kterou najdete v **detailu položky**: pole, předchozí a nová hodnota, přidané i odebrané fotky. Beze změny se nezakládá nic, takže noční běh nad nehybným webem historii nenafoukne — je to seznam událostí, ne návštěv.

Dvě rozhodnutí, na kterých to stojí:

- **Přehozené pořadí seznamu není změna.** Web, který mezi dvěma načteními prohodí služby, nezměnil nic; hlásit to každou noc by pohřbilo změny, na kterých záleží.
- **Některé změny stojí za pozornost.** Cena, telefon, jméno, věk a město dostanou v historii vykřičník: přepsaný popis je běžný, zdvojnásobená cena nebo nový telefon je buď novinka, nebo jiná dívka za týmž inzerátem.

### Profil zastaralý oproti zdroji

Když se položka po importu na zdroji změní, profil u nás je momentka stránky, která už neříká totéž. Ve stažených položkách je proto sloupec **Změn na zdroji** s poznámkou „po importu" a filtr **Zdroj se změnil po importu**.

Akce **Doplnit z aktuálních dat** vyplní jen pole, která jsou v profilu prázdná, a doplní chybějící služby. **Nic, co jste v profilu upravili rukou, nepřepíše** — co se skutečně změnilo, ukáže historie, a opravit to je vědomé rozhodnutí, ne vedlejší účinek běhu.

### Profily, které ze zdroje zmizely

Scrapování jenom přidává. Dívka, která přestala inzerovat, ze zdroje zmizí — a u nás zůstávala navěky, veřejně a jako by byla aktuální. Z toho, co může scrapovaný katalog udělat špatně, je tohle jediné, co stojí návštěvníka něco skutečného: inzerát, který nikam nevede.

```
php artisan scrape:verify
```

Denně ve 4:20. U importovaných profilů ověří, že jejich stránka na zdroji pořád je, a řídí se dvěma pravidly:

**Jedna 404 nic nedokazuje.** Weby stěhují stránky, mají výpadky a botovi, kterého neznají, vracejí divné stavy. Profil se označí za zmizelý až po několika stejných odpovědích v různých dnech (`existence_confirmations`, výchozí 2, kontrola nejvýš jednou za `existence_interval_hours`). **403 se nepočítá vůbec** — to znamená, že nás web odmítá, ne že profil neexistuje. Pozastavený zdroj se přeskakuje, jinak by hlásil, že zmizely úplně všechny profily.

**Nic se nemaže samo.** Kontrola označí a upozorní; co dál, rozhoduje člověk. Zmizení ze zdroje má několik nevinných vysvětlení a jedno špatné a rozeznat je od sebe je úsudek o inzerátu skutečného člověka.

Administrátor dostane globální notifikaci a na nástěnce dlaždici **Zmizely ze zdroje**. Ve stažených položkách je filtr *Zmizely ze zdroje* a u každé dvě rozhodnutí:

- **Ponechat profil** — zůstane, jak je, a scraper se na něj už neptá;
- **Skrýt profil** — profil se archivuje, tedy zmizí z webu, ale **nic se nemaže**; kdyby se dívka na zdroj vrátila, jde ho zase zveřejnit.

Když se profil na zdroji objeví dřív, než někdo rozhodne, značka zmizí sama.

### Úklid

```
php artisan scrape:prune --dry-run
```

Maže mezipaměť adres, kterou nikdo nevyužije (výchozí starší než 60 dní), a dokončené běhy starší než 90 dní. **Stažené položky ani profily nemaže nikdy** — to je sklizeň, ne účetnictví. Plánováno na pondělní noc.

### Když zdroj přestane fungovat

Po několika selháních v řadě (výchozí 3, `failure_threshold`) se zdroj **sám pozastaví**: vypadne z plánu, v seznamu má červený stav a důvod. Ruční běh funguje dál, takže se dá zkoušet oprava; první úspěšný běh pauzu zruší. Chování se vypíná přepínačem `auto_pause`.

Důvod je i ve výpisu `scrape:due`, protože právě to cron pošle e-mailem.

---

## Fronta „K doplnění"

Scraper nikdy nerozšiřuje náš číselník sám. Když zdroj nabídne hodnotu, kterou nevedeme, uloží se do fronty a rozhodne o ní člověk v administraci pod **Scraper → K doplnění**.

Fronta pokrývá **všechna pole, která umíme zpracovat**, ne jen služby:

| Pole | Kam se hodnota doplní |
|---|---|
| `services` | Služby |
| `city` | Města |
| `bust_size`, `bust_type`, `eye_colour`, `hair_colour`, `hair_length`, `pubic_hair`, `travels` | Vlastnosti profilů |

Pole s pevnou množinou (ISO kód země, pohlaví) žádný číselník nemají — u nich se tlačítko „Doplnit do systému" nenabízí, protože není co rozšířit.

Jak to běží:

1. Běh scraperu položku zpracuje a chybějící hodnoty zapíše do fronty. Pravopis nedělá druhý záznam — „GFE - společnice" a „gfe spolecnice" jsou jedna položka, jen se zvýší počet výskytů.
2. **Hodnota, kterou neznáme, se na profil neuloží.** Kdyby se uložila, select v administraci by u ní ukazoval prázdno a další uložení by ji smazalo. Čeká ve frontě.
3. Položka s mezerou je nekompletní — nabízí se u ní „doplnit chybějící hodnoty" místo jednoklikového schválení.
4. Jakmile někdo hodnotu doplní, uvolní se položky, které na ni čekaly, a **profily, které už vznikly, hodnotu dostanou** bez opakovaného importu.

Doplnění už vytvořených profilů jde spustit i ručně:

```bash
php artisan scrape:unknown-values --resync
```

Další volby: `--list` jen vypíše, co chybí (nic nemění), `--approve-all` doplní všechno najednou — hodí se po prvním velkém sběru, kdy je katalog prázdný.

Hodnoty, které katalog zná, spravuje administrace v **Vlastnosti profilů**. Odtud je bere i formulář profilu — velikost prsou bývala natvrdo psané pole `['A'..'H']` na dvou místech.

---

## Právní stránka

Scraper stahuje **osobní údaje a cizí fotografie**. Sám o sobě neřeší, jestli je smíte použít — to je rozhodnutí na vás a nesouvisí s tím, že běh technicky projde.

Co je proto zabudované, aby to bylo obhajitelné:

- **Nic se nepublikuje automaticky.** Import vytvoří nepublikovaný profil ve stavu ke schválení.
- **Původ se neztrácí.** Každá položka si drží zdrojovou URL a každá stažená fotka má v `custom_properties` adresu, odkud pochází, a ID položky.
- **Smazání je jednoduché.** Fotky i profily jdou dohledat podle zdroje a odstranit.

Před ostrým nasazením doporučuji vyjasnit si právní základ zpracování osobních údajů a autorská práva k fotografiím. U profilů reálných osob v citlivé oblasti to není formalita.
