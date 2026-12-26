<?php
/**
 * Product copy — a long description of its own for every towel, pillow
 * and gift bundle.
 *
 * The towels had no long description at all, and the colours of one pillow
 * shape, like all the gift bundles, shared one text, so their pages read
 * nearly the same. Each product
 * now has its own, written from its photograph: what it looks like, where it
 * suits, and what goes with it. Six short descriptions that contradicted
 * their photograph (or were not ekavian) are corrected too.
 *
 * The copy is written to the products from wp-admin, a few at a time, until
 * every one has been seen (see maybe_run()). A field is replaced only while it
 * is empty or still holds what the theme wrote; text the shop has written is
 * its own and stays. Prices, stock and everything else are not touched.
 *
 * The stored Serbian doubles as a msgid, as everywhere in the theme. The
 * description tab and the summary print the post's fields directly, past
 * ProductLine's product filters, so this class also translates them there.
 *
 * English and Russian: tools/product-copy-translations.php.
 *
 * @package CosyPaw
 */

declare(strict_types=1);

namespace Theme;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * ProductCopy.
 */
final class ProductCopy {

	/**
	 * Bump when a text is added or changed.
	 */
	public const VERSION = 5;

	/**
	 * Option recording which version this install has been brought up to.
	 */
	public const OPTION = 'cosypaw_product_copy_version';

	/**
	 * Products saved in one wp-admin request. Other plugins do work of their
	 * own on every save, and all of them at once could run out of time.
	 */
	public const BATCH = 15;

	/**
	 * Where Yoast keeps a product's description for Google.
	 */
	private const META_KEY = '_yoast_wpseo_metadesc';

	/**
	 * Product slug => long description. {slug|text} is a link to a product.
	 *
	 * @var array<string,string>
	 */
	public const DESCRIPTIONS = array(
		'peskiric-zirafa' => 'Žuta žirafa sa roškićima i rumenim obrazima viri iz mint zelene torbe, a šapice je prebacila preko ivice. Zelena je i traka za kačenje, pa ceo peškir deluje kao mali ranac na kukici. Lepo se uklapa u belo ili zeleno kupatilo. Iz iste serije su {peskiric-koalica|Koala u torbi} i {peskiric-zeka|Zeka u torbi}, pa braća i sestre mogu da imaju svako svoju životinjicu.',
		'peskiric-koalica' => 'Siva koala sa velikim ušima proviruje iz narandžaste torbe i drži se šapicama za ivicu. Oko nje je krem rub, a na vrhu siva traka za kačenje. Okači je niže, pored lavaboa, da dete može samo da je dohvati. Ako kupuješ za dvoje dece, uz nju ide {peskiric-kapibarica-u-torbi|Kapibarica u torbi}: isti oblik, druga boja, pa se peškiri ne mešaju.',
		'peskiric-zeka' => 'Bela zeka se smeje zatvorenih očiju iz koralne torbe. Jedno uvo joj je podignuto, a drugo preklopljeno. Rub i traka za kačenje su roze, pa se lepo slaže uz dečije stvari u toplim bojama. U istoj seriji je i {peskiric-zirafa|Žirafa u torbi}, u mint zelenoj.',
		'peskiric-kapibarica-u-torbi' => 'Kapibara krupne braon njuške sedi u svetloplavoj torbi, sa šapicama preko ivice i blago namrštenim pogledom. Plava je cela pozadina, zajedno sa trakom za kačenje. Dobar je izbor za nekoga ko voli kapibare, a nije više baš mali. Za par uzmi {peskiric-koalica|Koalu u torbi}, koja je narandžasta.',
		'peskiric-meda' => 'Braon meda pere zube: iz usta mu viri zelena četkica, a oko nje je bela pena. Zato mu je mesto baš pored lavaboa, gde dete svako veče radi isto. Isečen je u obliku mede, sa malim ušima i braon trakom za kačenje. Za još jednu životinjicu pogledaj {peskiric-panda|Pandu} sa bambusom.',
		'peskiric-pingvin' => 'Pingvin spava, sa vezenim zatvorenim očima i okruglim žutim kljunom. Sa strane su mu krilca, a dole vire dve bele čupave nožice. Jednostavniji je od ostalih motiva, bez crnih obrisa, pa lepo stoji i u kupatilu u kome nema ničeg dečijeg. Ima ga u više boja, pa svako u kući može da ima svog.',
		'peskiric-kuca-pecaros' => 'Belo kuce sedi i obema šapama drži plavu ribu. Uši su mu velike i spuštene, a na tabanima se vide crni jastučići. Osim ribe je ceo beo, pa se slaže uz svaku boju pločica. Za drugu kukicu uzmi {peskiric-meda|Medu} koji pere zube.',
		'peskiric-panda' => 'Panda jednom šapom grli zeleno stablo bambusa, a drugom maše. Crno-bela je na krem podlozi, sa crnom trakom za kačenje. Od šarenijih motiva je mirnija, pa je lako uklopiš i u kuhinju. Ako praviš paket sa životinjicama, dodaj {peskiric-kuca-pecaros|Kucu pecaroša}.',
		'zeka-sa-cvetom' => 'Bela zeka u roze haljinici drži cvet koji je visok skoro kao ona. Podloga je bledoroze, obrisi su crni, a traka za kačenje roze. Lep je poklon za devojčicu koja tek uči da sama pere ruke. Par joj je {zeka-u-haljinici|Zeka u haljinici}, bez cveta i sa raširenim rukama.',
		'zeka-u-haljinici' => 'Zeka stoji raširenih ruku, u jednostavnoj roze haljinici i sa dva uspravna uveta. Isečena je po svom obliku, pa na zidu izgleda kao mala lutka. Traka za kačenje je bela. Ako imaš dve devojčice, uz nju uzmi {zeka-sa-cvetom|Zeku sa cvetom}: lik je isti, a peškiri se lako razlikuju.',
		'peskiric-ananas' => 'Žuti ananas ima prošivene kockice po kori i tamnozelenu krunu, a uz ivicu je izvezeno „pineapple“. Traka za kačenje je žuta. Živih je boja, pa se vidi i u većoj kuhinji, na primer okačen pored sudopere. Sa {pomorandza|Pomorandžom} i {peskiric-avokado|Avokadom} pravi mali voćni set.',
		'peskiric-avokado' => 'Presečen avokado sa krupnom braon košticom, svetlozelenom sredinom i tamnijom korom. Sa strane je izvezeno „avocado“. Nema lice ni crtani lik, pa pristaje i kuhinji u kojoj nema dece. Zelenu nastavlja {magicna-krpa-avokado|Magična krpa avokado}, a za kontrast uzmi {peskiric-ananas|Ananas}.',
		'pomorandza' => 'Kriška pomorandže iz punog kruga: narandžasti režnjevi, žute linije između njih i krem kora oko svega. Na ivici je izvezeno „orange“, a traka za kačenje je narandžasta. Pristaje kuhinji u kojoj ima drveta ili bele boje. Od voća imamo još {peskiric-ananas|Ananas} i {tresnja|Trešnju}.',
		'tresnja' => 'Na krem ovalu su dve crvene trešnje vezane roze mašnom, a iznad njih piše „SWEET CHERRY“. Oko crteža ide dupli braon okvir, kao na staroj etiketi za džem. Više je ukras nego igračka, pa je dobar poklon drugarici za kuhinju ili kupatilo. Od nežnijih motiva pogledaj i {pastelni-cvet|Pastelni cvet}.',
		'peskiric-krofnica' => 'Okrugla krofna sa tirkiznom glazurom, talasastom ivicom i šarenim mrvicama. Testo je krem, kao i traka za kačenje. Izgleda dovoljno slatko da neko pita može li da se jede. Za kuhinju sa slatkišima na zidu dodaj joj {biskvit|Biskvit} ili {peskiric-keksic|Keksić}.',
		'biskvit' => 'Četvrtast biskvit sa talasastim ivicama, redovima rupica i malim osmehom u sredini. Oko njega je krem rub. Pošto nema životinje ni jakih boja, ne odudara ni u kuhinji u kojoj je sve ostalo u jednoj boji. Uz njega dobro stoji {sirko|Sirko}, pa imaš slatko i slano.',
		'peskiric-keksic' => 'Okrugli keks sa krupnim komadićima čokolade, koji žmuri od smeha. Boje je svetlog testa, sa tamnobraon linijom i pufnastim rubom, a traka za kačenje je krem. Okači ga pored sudopere ili uz sto za kojim deca užinaju. Četvrtasti keks sa rupicama je {biskvit|Biskvit}, a od slatkih motiva tu je i {peskiric-krofnica|Krofnica} sa tirkiznom glazurom.',
		'sirko' => 'Trouglasto parče sira sa rupama, krupnim očima koje gledaju u stranu i crvenim osmehom. Ispod vire dve bele nožice, pa izgleda kao da je krenuo u šetnju. Ivica je bela, a traka krem. Ako skupljaš hranu sa licem, sledeći je {biskvit|Biskvit}.',
		'bundeva' => 'Narandžasta bundeva sa vezenim osmehom kome fali poneki zub, rumenim obrazima i zelenom peteljkom. Okačena je o narandžastu petlju. Vadi se pred Noć veštica, ali je dovoljno vesela da ostane na zidu celu jesen. Uz nju lepo ide {pomorandza|Pomorandža}, u istim bojama.',
		'pastelni-cvet' => 'Roze cvet sa svetloplavom stabljikom stoji na žutoj podlozi, a oko svega je široka lila ivica. Oblik je nepravilan, sa blagim talasima, pa ne liči na običan okrugao peškir. Četiri pastelne boje na jednom mestu olakšavaju slaganje sa ostalim peškirima. Uz njega okači {zuta-lala|Žutu lalu}.',
		'zuta-lala' => 'Jedna žuta lala sa tamnozelenim listovima, na bledoroze podlozi i sa krem ivicom. Mirnija je od većine naših motiva i nema lice, pa pristaje i kupatilu za odrasle. Lep je mali poklon za useljenje ili za Osmi mart. Drugi cvet u ponudi je {pastelni-cvet|Pastelni cvet}, šareniji i nepravilnog oblika.',
		'nick-wilde-lisac' => 'Lisac sa podignutom obrvom i poluosmehom nosi zelenu košulju i tamnu kravatu. Narandžasto krzno se jasno vidi na svetloplavoj podlozi, a plava je i petlja za kačenje. Pravi je poklon za dete koje crtani zna napamet. Uz njega se od crtanih junaka uklapa {patrik-zvezda|Patrik Zvezda}.',
		'patrik-zvezda' => 'Patrik stoji naduvanih obraza, u zelenim bermudama sa ljubičastim cvetovima. Isečen je tačno po obliku, sa dve kratke noge i rukama sa strane. Dobar je za decu koja se ne odvajaju od crtaća ni dok peru ruke. Od junaka iz crtanih filmova imamo i {nick-wilde-lisac|Nick Wilde lisca}.',
		'kuca' => 'Belo kuce sa oklembešenim ušima sedi i pokazuje tabane, a oko vrata ima žutu maramicu. Obrisi su crni, pa se crtež vidi i iz drugog kraja kupatila. Žuti detalj ga lako povezuje sa ostalim žutim stvarima u sobi. Sličan mu je {peskiric-kuca-pecaros|Kuca pecaroš}, koji umesto maramice ima plavu ribu.',
		'judy-hopps-zec' => 'Judy maše u plavoj policijskoj uniformi, sa kapom i žutom značkom. Duge uši su joj spuštene sa strane, a podloga je siva. Dete koje se igra policajca dobija peškir koji ide uz igru. Partner iz crtanog joj je {nick-wilde-lisac|Nick Wilde lisac}.',
		'hello-kitty' => 'Hello Kitty u roze haljinici sa tregerima i crvenom mašnom kod uveta. Podloga je bledoroze i prati njen oblik. Lep je poklon za devojčicu, ali i za odraslu osobu koja je pamti iz detinjstva. Od roze motiva tu je i {zeka-sa-cvetom|Zeka sa cvetom}.',
		'sundjer-bob' => 'Sunđer Bob naduvanih obraza, u beloj košulji, sa crvenom kravatom i braon pantalonama. Žut je i krupnih očiju, na svetloj podlozi koja prati njegov oblik. Kad ga dete traži pored lavaboa, ne mora dugo da gleda. Najbolji drug mu je {patrik-zvezda|Patrik Zvezda}, pa ih uzmi zajedno.',
		'peskiric-kapibarica' => 'Kapibara sedi zatvorenih očiju, sa žutim šeširićem na glavi i rumenim obrazima. Telo joj je svetlobraon, a šape i njuška tamne. Krem rub i petlja se slažu sa kupatilom u prirodnim bojama. Ako ti se više sviđa u plavoj, pogledaj {peskiric-kapibarica-u-torbi|Kapibaricu u torbi}.',
		'peskiric-konjic' => 'Mali braon konj sa tamnom grivom, belom šarom na čelu i velikim sjajnim očima. Stoji na sve četiri noge, na krem podlozi koja prati oblik tela. Obradovaće dete koje crta konje po svim sveskama. Od životinjica je tu i {peskiric-panda|Panda} sa bambusom.',
		'peskiric-list' => 'Tamnozeleni list sa prošivenim žilama i nazubljenim krakovima, obrubljen krem ivicom. Traka za kačenje je na peteljci, pa list visi vrhom nadole. Bez lica je i bez crtanih detalja, za kupatilo ili kuhinju u prirodnim tonovima. Od biljnih motiva pogledaj i {zuta-lala|Žutu lalu}.',
		'peskiric-sovica' => 'Sova sivozelene boje ima ogromne okrugle oči sa narandžastim rubom i mali trouglasti kljun. Na krem stomaku je prošiveno perje, krila su braon, a dole vire nožice. Boje su prigušene, pa pristaje i dečijoj sobi i ozbiljnijem kupatilu. Ako ti treba još jedan miran motiv, tu je {peskiric-pingvin|Pingvin}.',
		'peskir-meda-krem' => 'Krem boja je najsvetlija od četiri i na njoj se vez najbolje vidi: braon meda, šapica i natpis GOODLUCK. Uklapa se uz belo kupatilo bez mnogo razmišljanja. Dugačak je 50 cm i širok 25 cm, pa je dovoljan i za lice i za kosu. Za par u toplim tonovima uzmi {peskir-meda-bez|bež}.',
		'peskir-meda-roze' => 'Bledoroze peškir sa vezenim medom, šapicom i natpisom GOODLUCK pri dnu. Boja je nežna, bliža puderu nego jakoj roze. Meri 50 cm x 25 cm i lepo pada preko drvenih merdevina ili držača. Ako u kupatilu treba da se zna čiji je čiji, drugi uzmi u {peskir-meda-plavi|plavoj}.',
		'peskir-meda-plavi' => 'Plava je prigušena, kao isprani džins, a na borduri su vezeni meda, šapica i natpis GOODLUCK. Tamniji je od krem i roze peškira, pa se tragovi svakodnevne upotrebe manje primećuju. Veličina je 50 cm x 25 cm. Uz njega dobro stoji {peskir-meda-krem|krem}.',
		'peskir-meda-bez' => 'Topla bež, boja peska, sa medom i šapicom u malo tamnijim braon tonovima i natpisom GOODLUCK ispod njih. Slaže se sa drvetom, pletenim korpama i biljkama. Duži je od naših peškira za ruke: 50 cm x 25 cm, taman za lice posle umivanja. Za svetliju varijantu istog peškira izaberi {peskir-meda-krem|krem}.',
		'cuddle-puff-jastuk-kruzic-braon' => 'Braon Kružić podseća na keks: okrugao, talasastih ivica i od rebrastog pliša boje karamele. Velike vezene oči i žuti kljunić gledaju pravo u tebe, a na vrhu je zeleni listić. Na stolici od drveta deluje kao da je tu oduvek. Veličina je 41 cm x 45 cm, a omčica služi da ga okačiš kad ne sediš na njemu. Za par na drugoj stolici uzmi {cuddle-puff-jastuk-kruzic-zuti|žuti Kružić}.',
		'cuddle-puff-jastuk-kruzic-sivi' => 'Od svih Kružića sivi se najlakše uklapa, jer ne vuče sobu ni na jednu boju. Veseo je zbog lica: krupne vezene oči, žuti kljunić i zeleni listić na vrhu. Dobar je za radnu stolicu ili sivu sofu kojoj treba nešto živo. Meri 41 cm x 45 cm, od rebrastog je pliša i ima omčicu za kačenje. Ako hoćeš istu boju u drugom obliku, tu je {cuddle-puff-jastuk-kockasti-sivi|sivi Kockasti}.',
		'cuddle-puff-jastuk-kruzic-zuti' => 'Žuti Kružić je najjarkija boja u ovoj grupi, topla kao žumance. Uz belu čupavu ivicu i zeleni listić izgleda kao neko nasmejano voće. Stavi ga tamo gde soba ima malo svetla ili na dečiju stolicu za crtanje. Rebrasti pliš je mekan pod rukom, a jastuk je velik 41 cm x 45 cm. Lepo se slaže sa {cuddle-puff-jastuk-kruzic-zeleni|zelenim Kružićem}.',
		'cuddle-puff-jastuk-kruzic-zeleni' => 'Svetlozelena boja ovog Kružića je negde između jabuke i mlade trave. Pošto je i listić na vrhu zelen, ceo jastuk liči na malu voćku sa očima. Pristaje sobi sa biljkama i svetlim drvetom. Napravljen je od rebrastog pliša, veličine 41 cm x 45 cm, sa omčicom u istoj boji. Za topliji par izaberi {cuddle-puff-jastuk-kruzic-braon|braon Kružić}.',
		'cuddle-puff-jastuk-kruzic-roze' => 'Prašnjavo roze, a ne bombon roze, pa ne mora da bude samo u dečijoj sobi. Kružić ima talasastu ivicu sa belim čupavim rubom, krupne vezene oči i žuti kljunić ispod njih. Na krem fotelji ili stolici za toaletnim stočićem odmah se primeti. Veličina je 41 cm x 45 cm. Istu boju u četvrtastom obliku ima {cuddle-puff-jastuk-kockasti-roze|roze Kockasti}.',
		'cuddle-puff-jastuk-kockasti-roze' => 'Četvrtast jastuk u prašnjavo roze boji, sa talasastim ivicama kao kod biskvita. Meri 41 cm x 41 cm, pa lepo leže na kvadratno sedište stolice. Lice mu je veselo: velike oči, žuti kljunić i zeleni listić u uglu. Rebrasti pliš ima meke pruge koje se osete pod prstima. Za par u drugoj boji pogledaj {cuddle-puff-jastuk-kockasti-sivi|sivi Kockasti}.',
		'cuddle-puff-jastuk-kockasti-braon' => 'Kad ga staviš na krem fotelju, braon Kockasti izgleda kao ogroman keks koji te gleda. Boja je mlečna čokolada, a ivica bela i čupava. Prošiven je na četiri mesta, pa je po sredini blago udubljen. Veličine je 41 cm x 41 cm i ima omčicu na donjem uglu. Od okruglih mu je najsličniji {cuddle-puff-jastuk-kruzic-braon|braon Kružić}.',
		'cuddle-puff-jastuk-kockasti-sivi' => 'Sivi Kockasti je za one koji vole zabavan jastuk, ali ne i šarenu sobu. Tkanina je mirno siva, sa rebrima po dužini, a boju daju samo žuti kljunić i zeleni listić. Na kancelarijskoj ili trpezarijskoj stolici pokriva sedište u širini od 41 cm. Bela čupava ivica ga odvaja od tamnijeg nameštaja. Ako želiš topliju varijantu, uzmi {cuddle-puff-jastuk-kockasti-braon|braon Kockasti}.',
		'cuddle-puff-jastuk-smajli-zuti' => 'Žuti Smajli je kao suncokret sa licem: oči su mu otvorene, osmeh širok, a obrazi rumeni. Lice je krem, pa se vez dobro vidi i sa drugog kraja sobe. Latice su debele i meke, pa može da posluži i kao naslon dok čitaš u krevetu. Najveselije izgleda na sivoj ili krem sofi. Drugar otvorenih očiju mu je {cuddle-puff-jastuk-smajli-lila|lila Smajli}.',
		'cuddle-puff-jastuk-smajli-beli' => 'Bela rada sa zažmurenim osmehom. Kod belog Smajlija je sredina žuta, za razliku od ostalih boja kod kojih je lice krem. Zbog toga najviše liči na pravi cvet. Stoji uz posteljinu svake boje, a na tamnoj sofi se posebno ističe. Ako ti je draža bela rada bez lica, pogledaj {cuddle-puff-jastuk-cvetic-beli|beli Cvetić}.',
		'cuddle-puff-jastuk-smajli-roze' => 'Roze Smajli žmuri od smeha, sa po tri vezene crtice na svakom obrazu. Latice su mu u punoj roze boji, a lice krem. Lep je poklon za rođendan devojčice. Danju ukrašava krevet, a uveče završi pod glavom uz crtani. U nežnijem tonu postoji {cuddle-puff-jastuk-smajli-lila|lila Smajli}.',
		'cuddle-puff-jastuk-smajli-braon' => 'Boja latica je kao medenjak, a krem lice žmuri i smeška se. Braon Smajli je najmirniji od pet boja, pa ga lako staviš i u dnevnu sobu, uz pleteno ćebe i drvo. Čupavi pliš je mekan i prijatan na obrazu. Dobar je izbor za nekoga ko voli tople, jesenje tonove. Uz njega se slaže {cuddle-puff-jastuk-smajli-beli|beli Smajli}.',
		'cuddle-puff-jastuk-smajli-lila' => 'Lila Smajli gleda otvorenim okicama i jedva primetno se smeška. Svetla lila uz krem lice pravi nežnu kombinaciju, bez jakih kontrasta. Pristaje sobi u pastelnim bojama ili uglu za čitanje. Okice i osmeh su izvezeni, a obrazi rumeni. Za isti ton bez lica izaberi {cuddle-puff-jastuk-latica-lila|lila Laticu}.',
		'cuddle-puff-jastuk-cvetic-beli' => 'Bele čupave latice i jarko narandžasta sredina: beli Cvetić je velika bela rada za sofu. Latice su izdužene i razdvojene, pa se oblik vidi i kad je naslonjen na druge jastuke. Bela traži malo više pažnje, zato ga radije drži na krevetu nego na kuhinjskoj stolici. Za obrnutu kombinaciju, narandžast cvet sa belom sredinom, pogledaj {cuddle-puff-jastuk-cvetic-narandzasti|narandžasti Cvetić}.',
		'cuddle-puff-jastuk-cvetic-narandzasti' => 'Ovo je najglasnija boja među Cvetićima: jarko narandžasta, sa malom belom sredinom. Jedan je dovoljan da promeni sivu ili bež sobu. Pliš je dug i čupav, a latice pune i izdužene. Ako voliš retro stil sedamdesetih, tu se najbolje uklapa. Sa {cuddle-puff-jastuk-cvetic-beli|belim Cvetićem} pravi par u istim bojama.',
		'cuddle-puff-jastuk-cvetic-ljubicasti' => 'Ljubičaste latice oko koralno roze sredine. Dve jake boje zajedno prave cvet iz crtanog filma, pa je zahvalan za sobu tinejdžerke ili dečiji ugao za igru. Čupav je sa svih strana i mekan kad se nasloniš. Na belom krevetu izgleda najbolje. Ako ti je ljubičasta prejaka, {cuddle-puff-jastuk-latica-lila|lila Latica} ima prigušen ton.',
		'cuddle-puff-jastuk-cvetic-sivi' => 'Sivi Cvetić ima belu sredinu i duge, pune latice. Oblik je razigran, a boja mirna, pa može i u dnevnu sobu u kojoj nema dečijih stvari. Uz teget ili belu sofu ne treba mu društvo. Ako ga ipak hoćeš, dodaj {cuddle-puff-jastuk-cvetic-zuti|žuti Cvetić}.',
		'cuddle-puff-jastuk-cvetic-zeleni' => 'Mint zelena sa žutom sredinom, sveža kao prolećna livada. Zeleni Cvetić je svetao, pa ne zatamnjuje ni manju sobu. Latice su izdužene, sa jasnim šavom između njih, i lepo se rašire kad ga položiš na krevet. Praktičan je izbor kad ne znaš pol bebe, a nosiš poklon za sobu. Od svetlih boja uz njega ide {cuddle-puff-jastuk-cvetic-zuti|žuti Cvetić}.',
		'cuddle-puff-jastuk-cvetic-zuti' => 'Jedini Cvetić sa kratkim, zaobljenim laticama, pa izgleda punije od ostalih. Žuta je bleda, kao puter, a sredina lila i veća nego kod drugih boja. Na stolici ili fotelji latice lepo ispune sedište. Nežne boje ga približavaju bebinoj sobi. Uz njega pogledaj {cuddle-puff-jastuk-cvetic-zeleni|zeleni Cvetić}, u mint tonu.',
		'cuddle-puff-jastuk-latica-roze' => 'Pet latica u obliku srca, od rebrastog pliša boje lososa, i krem sredina. Roze Latica je topla i malo starinska, kao cvet sa bakinog jorgana. Rebra idu od sredine ka ivici, pa se oblik ističe i kad je svetlo slabo. Lep je poklon za Dan zaljubljenih ili Osmi mart. Najbliža boja joj je {cuddle-puff-jastuk-latica-breskva|breskva}.',
		'cuddle-puff-jastuk-latica-sivi' => 'Prigušena siva i krem sredina, bez ijednog jakog detalja. Siva Latica je cvet za ljude koji inače ne kupuju cvetne jastuke. Rebrasti pliš daje teksturu, pa ni na jednobojnoj sofi ne izgleda prazno. Slaže se sa betonom, belom i svetlim drvetom. Za malo boje pored nje stavi {cuddle-puff-jastuk-latica-lila|lila Laticu}.',
		'cuddle-puff-jastuk-latica-zeleni' => 'Maslinasta je i smirena, bliža žalfiji nego travi. Zelena Latica se najbolje slaže uz lan, ratan i sobne biljke. Pet srcolikih latica okružuje krem sredinu, a rebrasti pliš je mekan i gust. Na krevetu sa belom posteljinom dovoljan je jedan. Topliji par iz iste grupe je {cuddle-puff-jastuk-latica-breskva|Latica u boji breskve}.',
		'cuddle-puff-jastuk-latica-lila' => 'Lila sa malo sive u sebi, kao sušena lavanda. Zbog toga je Latica u ovoj boji nežna, ali ne deluje dečije. Latice su srcolike i pune, a sredina krem. Stavi je u spavaću sobu ili na stolicu pored ogledala. Za jaču ljubičastu izaberi {cuddle-puff-jastuk-cvetic-ljubicasti|ljubičasti Cvetić}.',
		'cuddle-puff-jastuk-latica-breskva' => 'Boja je između breskve i terakote, topla i prirodna. Uz krem zidove i drvo ova Latica izgleda kao deo nameštaja, a ne kao igračka. Rebrasti pliš hvata svetlo, pa je ujutru svetlija, a uveče dublja. Ima pet latica u obliku srca i krem sredinu. Sa {cuddle-puff-jastuk-latica-zeleni|zelenom Laticom} pravi kombinaciju kao iz bašte.',
		'cuddle-puff-premium-jastuk-sarenko' => 'Šarenko je cvet i životinjica u jednom. Ima pet latica, svaku u drugoj boji: fuksija, tirkizna, žuta, lila i breskva. Iz sredine viri braon lice sa krem njuškicom i isplaženim jezikom, a na stomaku drži roze srce. Zbog malih nožica više liči na plišanu igračku nego na običan jastuk, pa ga je lepo pokloniti detetu. Ako tražiš jednobojan cvet sa licem, tu je {cuddle-puff-jastuk-smajli-zuti|žuti Smajli}.',
		'cuddle-puff-dugi-jastuk-dugonja' => 'Dugonja je dugačak 100 cm, pa može da se zagrli celom dužinom dok spavaš na boku. Biraš između četiri lika. Lavko je lav sa braon grivom, Žuća žuti mačak sa prugicama na glavi, Sivko sivo-beli mačak, a Slatkiš roze prasence. Mačići drže podignute šapice, a Lavko i Slatkiš na stomaku imaju natpis „Sweet“. Danju ga nasloni uz zid i dobićeš oslonac za leđa. Za manji jastuk uz njega pogledaj {cuddle-puff-jastuk-smajli-braon|braon Smajli}.',

		// Version 3: the gift bundles.
		'poklon-paket-dobrodoslica-za-bebu' => 'Paket za prvu posetu bebi, kad ne želiš da doneseš još jedan bodi. Roze {cuddle-puff-jastuk-kruzic-roze|jastuk Kružić} ide na fotelju u kojoj se beba hrani, a tri peškira pored kade: {peskiric-zeka|Zeka u torbi}, {peskiric-meda|Meda} i {zeka-sa-cvetom|Zeka sa cvetom}. Ako stiže dečak ili je soba već u drugoj boji, zameni jastuk žutim, zelenim, sivim ili braon. Peškiri će biti u upotrebi i kad beba poraste i počne sama da pere ruke.',
		'poklon-paket-kutak-za-decju-sobu' => 'Dva jastuka sa krupnim okicama i jedan peškir, dovoljno da ugao dečije sobe dobije svoje stanovnike. {cuddle-puff-jastuk-kruzic-zuti|Žuti Kružić} i {cuddle-puff-jastuk-kockasti-sivi|sivi Kockasti} stavi na pod pored police sa knjigama ili na dve male stolice. Uz njih ide {peskiric-zirafa|žirafa} u mint torbi, a možeš da izabereš i drugi oblik. Praktičan je i za selidbu u novu sobu, kad dete prvi put bira šta gde stoji.',
		'poklon-paket-za-vrtic' => 'U vrtiću svako dete ima svoju kukicu, a ovde su četiri peškira koja se ne mogu pomešati sa tuđim. {peskiric-kuca-pecaros|Kuca pecaroš}, {zeka-u-haljinici|Zeka u haljinici}, {peskiric-pingvin|Pingvin} i {peskiric-koalica|Koala u torbi} imaju petlju za kačenje. Dok se dva peru, druga dva su na smeni. Peru se u mašini na 40°C, bez omekšivača. Pusti dete da samo izabere oblike, pa će svoj peškir lakše zapamtiti.',
		'poklon-paket-drugari-u-torbi' => 'Cela serija u jednom paketu: {peskiric-zirafa|žirafa} u mint torbi, {peskiric-koalica|koala} u narandžastoj, {peskiric-kapibarica-u-torbi|kapibarica} u plavoj i {peskiric-zeka|zeka} u koralnoj. Pošto su svi istog oblika, a svaki druge boje, lepo izgledaju okačeni u nizu. Dobar je za kuću sa više dece, jer svako dobije svoju boju i nema svađe oko peškira. Možeš i da ih podeliš na četiri mala poklona.',
		'poklon-paket-prvi-rodjendan' => 'Za prvi rođendan dete ne traži igračku, a roditelji se obraduju nečemu što se koristi. {cuddle-puff-jastuk-cvetic-zuti|Žuti Cvetić} sa lila sredinom lepo ispadne na slikama pored torte, a posle ostaje u sobi. Uz njega idu tri peškira: {peskiric-pingvin|Pingvin}, {peskiric-zeka|Zeka u torbi} i {peskiric-meda|Meda}. Cvetić može da bude i u drugoj boji, na primer {cuddle-puff-jastuk-cvetic-zeleni|mint zelenoj}.',
		'poklon-paket-avokado-ljubav' => 'Za osobu koja avokado jede svaki dan i ima ga na šolji, čarapama i maski za telefon. {peskiric-avokado|Peškir Avokado} visi pored sudopere, a dve zelene {set-2-magicne-krpice-avokado|magične krpice} brišu stakla i radnu površinu. Na jednoj je izvezena kruška, na drugoj avokado. Sve je u zelenoj boji, pa izgleda kao komplet. Zgodan je i kao dodatak uz drugi poklon.',
		'poklon-paket-dorucak-u-kuhinji' => 'Biskvit, sir i krofna, a nijedna mrvica na stolu. Peškiri {biskvit|Biskvit}, {sirko|Sirko} i {peskiric-krofnica|Krofnica} vise u kuhinji i služe za ruke, a dve {set-2-magicne-krpice-avokado|magične krpice} su za sto i radnu ploču posle pravog doručka. Dobar je poklon za cimera, nekoga ko obožava da peče kolače ili porodicu koja doručkuje zajedno. Umesto krofne možeš da staviš {peskiric-avokado|Avokado}, ako domaćin više voli slano.',
		'poklon-paket-slatki-zalogaji' => 'Okačeni jedan do drugog, {peskiric-krofnica|krofna}, {tresnja|trešnja} i {peskiric-ananas|ananas} izgledaju kao izlog poslastičarnice sa voćem za savest. U paketu su i dve {set-2-magicne-krpice-avokado|magične krpice} za stakla i kuhinjske površine. Lep je za koleginicu koja uvek donese kolače na posao. Ako želiš samo voće, zameni krofnu {pomorandza|Pomorandžom}, cena ostaje ista.',
		'poklon-paket-mali-znak-paznje' => 'Kad treba poklon koji je ličan, a nije prevelik: za vaspitačicu, komšinicu koja čuva ključ ili drugaricu bez povoda. {zuta-lala|Žuta lala} je peškir za ruke koji liči na sliku, {peskir-meda-roze|roze peškir sa medom} je za lice, a dve magične krpice su za ogledala. Boje su nežne i nema ničeg dečijeg osim male vezene glave mede. Za Osmi mart lalu možeš da zameniš i {pastelni-cvet|Pastelnim cvetom}.',
		'poklon-paket-hvala-od-srca' => 'Za kraj školske godine ili uslugu koju ne možeš da platiš. {peskir-meda-krem|Krem peškir} sa vezenim medom i natpisom GOODLUCK je glavni deo paketa. Uz njega su {pastelni-cvet|Pastelni cvet} za ruke i dve magične krpice. Cvet možeš da zameniš i {zuta-lala|Žutom lalom} ili {tresnja|Trešnjom}. Skroman je po ceni, pa neće dovesti u nezgodan položaj onoga ko ga prima. Ako se više roditelja udružuje, poruči po jedan za svaku vaspitačicu.',
		'poklon-paket-kupatilo-za-celu-porodicu' => 'Četiri peškira za jedno kupatilo: dva za odrasle i dva za decu. Veliki su krem i plavi {peskir-meda-krem|peškir Meda}, 50 cm x 25 cm, a mali {peskiric-zirafa|Žirafa} i {peskiric-kapibarica-u-torbi|Kapibarica} u torbi. Svako ima svoju boju, pa se zna čiji je koji i kad su svi mokri. Dečije okači niže, da ih deca sama dohvate. Ako vas je petoro, dodaj još jedan dugi peškir u {peskir-meda-bez|bež} boji.',
		'poklon-paket-novi-dom' => 'Kad ideš na useljenje, a ne znaš šta im fali. {cuddle-puff-jastuk-kockasti-braon|Braon jastuk Kockasti} ide na sofu, {peskir-meda-krem|krem} i {peskir-meda-bez|bež} peškir u kupatilo, a dve {set-2-magicne-krpice-avokado|magične krpice} na sve one prozore koje tek treba oprati. Boje su neutralne: braon, krem i bež uklopiće se i dok zidovi još nisu okrečeni. Ako znaš boju njihove sofe, izaberi sivi ili roze jastuk.',
		'poklon-paket-za-dvoje' => 'Sve je u paru: roze i sivi {cuddle-puff-jastuk-kockasti-roze|jastuk Kockasti}, roze i plavi {peskir-meda-roze|peškir Meda}. Jastuci od 41 cm x 41 cm stanu jedan pored drugog na sofu, a u kupatilu više niko ne pita čiji je peškir. Za mladence, prvi zajednički stan ili godišnjicu. Boje nisu obavezne: oba jastuka mogu da budu siva, a peškiri krem i bež.',
		'poklon-paket-praznicna-kutija-mekoce' => 'Najveći paket koji imamo, za porodicu koja otvara poklone zajedno. Unutra su {cuddle-puff-jastuk-kruzic-braon|braon jastuk Kružić}, {peskir-meda-bez|bež peškir sa medom}, tri dečija peškira ({peskiric-pingvin|Pingvin}, {peskiric-meda|Meda} i {peskiric-zeka|Zeka u torbi}) i dve magične krpice. Ima sedam komada, pa svako za stolom može da izvuče po nešto. Jastuk i peškire možeš da zameniš drugim bojama i oblicima.',
		'poklon-paket-novogodisnji-paketic' => 'Četiri sitnice za ispod jelke koje će i u martu biti u upotrebi. {peskiric-pingvin|Pingvin} i {peskiric-kuca-pecaros|Kuca pecaroš} su za decu koja vole životinje, a {peskiric-krofnica|Krofnica} i {biskvit|Biskvit} glume slatkiše bez šećera. Možeš da ih daš zajedno ili da svaki spakuješ posebno, za četvoro dece. Ako znaš šta dete voli, bilo koji peškir zameni drugim oblikom po istoj ceni.',
		'poklon-paket-topla-zima' => 'Paket za kuću u kojoj se zimi najviše sedi u fotelji. {cuddle-puff-jastuk-kruzic-zeleni|Zeleni Kružić} je malo proleća usred januara, a {peskir-meda-krem|krem} i {peskir-meda-bez|bež} peškir sa medom su mekani za lice posle umivanja. {peskiric-pingvin|Pingvin} je tu za najmlađeg člana. Na njemu nema jelki ni pahulja, pa se ne sklanja posle praznika. Ako više voliš tople boje, uzmi jastuk u {cuddle-puff-jastuk-kruzic-braon|braon} ili {cuddle-puff-jastuk-kruzic-zuti|žutoj}.',
	);

	/**
	 * Product slug => the short description it had, and the corrected one.
	 *
	 * @var array<string,array{was:string,now:string}>
	 */
	public const SHORTS = array(
		'peskiric-koalica' => array(
			'was' => 'Siva koalica u žutom džemperu spava dok se ti umivaš. Visi na kuki, ne pada sa police i suši ruke bez pregovora — omiljena kod dece koja beže od peškira.',
			'now' => 'Siva koala viri iz narandžaste torbe i čeka pored lavaboa. Mekan peškir od plišane mikrofibre, sa trakom za kačenje.',
		),
		'peskiric-keksic' => array(
			'was' => 'Namigne kad ga uzmeš. Okrugli keks sa komadićima čokolade suši ručice u trenu i ostaje svež do večeri — plišana mikrofibra sa alkom za kačenje.',
			'now' => 'Okrugli keks sa komadićima čokolade koji ti namiguje. Plišana mikrofibra brzo upija, a traka služi za kačenje.',
		),
		'peskiric-zeka' => array(
			'was' => 'Najmekši stanar kupatila. Zeka dugih ušiju visi na kuki i prva je koju deca uzmu — plišana mikrofibra, lagana i jako upijajuća.',
			'now' => 'Bela zeka se smeje iz koralne torbe. Plišana mikrofibra, lagana i jako upijajuća, sa roze trakom za kačenje.',
		),
		'peskiric-kapibarica-u-torbi' => array(
			'was' => 'Smirena duša tvog kupatila. Kapibara umotana u plavo ćebence ne žuri nikuda i suši ruke bez drame — plišana mikrofibra, mašinsko pranje na 40°C.',
			'now' => 'Kapibara sedi u svetloplavoj torbi i čeka mokre ruke. Plišana mikrofibra, mašinsko pranje na 40°C.',
		),
		'bundeva' => array(
			'was' => 'Veseli i mekani peškir za ruke u obliku sočne bundeve. Izrađen od pufnastog i izuzetno upijajućeg materijala, donosi osvježavajući dodir u vaše kupatilo ili kuhinju.',
			'now' => 'Vesela narandžasta bundeva sa vezenim osmehom i zelenom peteljkom. Pufnast peškir za ruke koji dobro upija.',
		),
		'pomorandza' => array(
			'was' => 'Veseli i mekani peškir za ruke u obliku sočne kriške pomorandže. Izrađen od pufnastog i izuzetno upijajućeg materijala, donosi osvježavajući dodir u vaše kupatilo ili kuhinju.',
			'now' => 'Peškir za ruke u obliku kriške pomorandže, pufnast i jako upijajući. Za kupatilo ili kuhinju.',
		),
	);

	/**
	 * Product slug => texts this class wrote before and has since corrected,
	 * so a product still holding one gets the current text.
	 *
	 * 2026-12-26: the Keksić page carried a photograph of the Biskvit, and
	 * version 1 described that. The Keksić is the round one with chocolate.
	 *
	 * @var array<string,array{description:string,short?:string}>
	 */
	public const WITHDRAWN = array(
		'peskiric-keksic' => array(
			'description' => 'Četvrtast keks boje kakaa sa mlekom, sa rupicama po celoj površini i sitnim nasmejanim licem. Obrubljen je belom, pa se vidi i na tamnijim pločicama. Okači ga pored sudopere ili uz sto za kojim deca užinaju. Od slatkih motiva tu je i {peskiric-krofnica|Krofnica} sa tirkiznom glazurom.',
			'short'       => 'Četvrtast keks sa talasastim ivicama i malim osmehom. Plišana mikrofibra brzo upija, a traka služi za kačenje.',
		),

		// 2026-12-26: the last Keksić is in stock; four bundles hold another towel.
		'poklon-paket-dorucak-u-kuhinji' => array(
			'description' => 'Biskvit, keks i krofna, a nijedna mrvica na stolu. Peškiri {biskvit|Biskvit}, {peskiric-keksic|Keksić} i {peskiric-krofnica|Krofnica} vise u kuhinji i služe za ruke, a dve {set-2-magicne-krpice-avokado|magične krpice} su za sto i radnu ploču posle pravog doručka. Dobar je poklon za cimera, nekoga ko obožava da peče kolače ili porodicu koja doručkuje zajedno. Umesto keksa možeš da staviš {sirko|Sirka}, ako domaćin više voli slano.',
		),
		'poklon-paket-slatki-zalogaji' => array(
			'description' => 'Okačeni jedan do drugog, {peskiric-krofnica|krofna}, {peskiric-keksic|keks} i {peskiric-ananas|ananas} izgledaju kao izlog poslastičarnice sa malo voća za savest. U paketu su i dve {set-2-magicne-krpice-avokado|magične krpice} za stakla i kuhinjske površine. Lep je za koleginicu koja uvek donese kolače na posao. Ako želiš samo voće, zameni krofnu i keks {pomorandza|Pomorandžom} i {tresnja|Trešnjom}, cena ostaje ista.',
		),
		'poklon-paket-praznicna-kutija-mekoce' => array(
			'description' => 'Najveći paket koji imamo, za porodicu koja otvara poklone zajedno. Unutra su {cuddle-puff-jastuk-kruzic-braon|braon jastuk Kružić}, {peskir-meda-bez|bež peškir sa medom}, tri dečija peškira ({peskiric-pingvin|Pingvin}, {peskiric-meda|Meda} i {peskiric-keksic|Keksić}) i dve magične krpice. Ima sedam komada, pa svako za stolom može da izvuče po nešto. Jastuk i peškire možeš da zameniš drugim bojama i oblicima.',
		),
		'poklon-paket-novogodisnji-paketic' => array(
			'description' => 'Četiri sitnice za ispod jelke koje će i u martu biti u upotrebi. {peskiric-pingvin|Pingvin} i {peskiric-kuca-pecaros|Kuca pecaroš} su za decu koja vole životinje, a {peskiric-krofnica|Krofnica} i {peskiric-keksic|Keksić} glume slatkiše bez šećera. Možeš da ih daš zajedno ili da svaki spakuješ posebno, za četvoro dece. Ako znaš šta dete voli, bilo koji peškir zameni drugim oblikom po istoj ceni.',
		),
	);

	/**
	 * Product slug => the description for Google it had, and the one without
	 * a price. They said 990 RSD while the shop charged 790; the price belongs
	 * to the shop and to the product's own markup, where it is always current.
	 * Three more claims were wrong and are corrected with it: free delivery for
	 * three towels (Meda), and what the Koalica and the Kapibarica sit in.
	 *
	 * @var array<string,array{was:string,now:string}>
	 */
	public const METAS = array(
		'peskiric-list' => array(
			'was' => 'Tamnozeleni peškirić list sa alkom za kačenje, ručno šiven od plišane mikrofibre. 990 RSD, plaćanje pouzećem.',
			'now' => 'Tamnozeleni peškirić list sa alkom za kačenje, ručno šiven od plišane mikrofibre. Plaćanje pouzećem.',
		),
		'peskiric-krofnica' => array(
			'was' => 'Peškirić krofna sa tirkiznom glazurom i šarenim mrvicama, ručno šiven. Alka za kačenje. 990 RSD, dostava 2–4 radna dana.',
			'now' => 'Peškirić krofna sa tirkiznom glazurom i šarenim mrvicama, ručno šiven. Alka za kačenje. Dostava 2–4 radna dana.',
		),
		'peskiric-zeka' => array(
			'was' => 'Roze-beli peškirić zeka sa dugim ušima, ručno šiven, sa alkom za kačenje. 990 RSD — uzmi tri, plati dva.',
			'now' => 'Roze-beli peškirić zeka sa dugim ušima, ručno šiven, sa alkom za kačenje. Uzmi tri, plati dva.',
		),
		'peskiric-kuca-pecaros' => array(
			'was' => 'Belo peškirić kucence sa plavim detaljem, ručno šiveno od plišane mikrofibre. Alka za kačenje. 990 RSD, dostava 2–4 radna dana.',
			'now' => 'Belo peškirić kucence sa plavim detaljem, ručno šiveno od plišane mikrofibre. Alka za kačenje. Dostava 2–4 radna dana.',
		),
		'peskiric-kapibarica-u-torbi' => array(
			'was' => 'Peškirić kapibara umotana u plavo ćebence, ručno šivena, sa alkom za kačenje. Mekana i upijajuća. 990 RSD, isporuka 2–4 dana.',
			'now' => 'Peškirić kapibara u plavoj torbi, ručno šiven, sa alkom za kačenje. Mekan i upijajuć. Isporuka 2–4 dana.',
		),
		'peskiric-meda' => array(
			'was' => 'Braon peškirić meda, ručno šiven od plišane mikrofibre, sa alkom za kačenje. 990 RSD. Trio paket stiže uz besplatnu dostavu.',
			'now' => 'Braon peškirić meda, ručno šiven od plišane mikrofibre, sa alkom za kačenje. Uzmi tri, plati dva.',
		),
		'peskiric-keksic' => array(
			'was' => 'Peškirić čokoladni keks sa komadićima čokolade, ručno šiven, sa alkom za kačenje. Mekan i upijajuć. 990 RSD, plaćanje pouzećem.',
			'now' => 'Peškirić čokoladni keks sa komadićima čokolade, ručno šiven, sa alkom za kačenje. Mekan i upijajuć. Plaćanje pouzećem.',
		),
		'peskiric-ananas' => array(
			'was' => 'Žuti peškirić ananas sa zelenom krunom, ručno šiven, sa alkom za kačenje. Mekan i upijajuć. 990 RSD, isporuka 2–4 dana.',
			'now' => 'Žuti peškirić ananas sa zelenom krunom, ručno šiven, sa alkom za kačenje. Mekan i upijajuć. Isporuka 2–4 dana.',
		),
		'peskiric-avokado' => array(
			'was' => 'Peškirić avokado sa krupnom košticom, ručno šiven od plišane mikrofibre. Alka za kačenje. 990 RSD, plaćanje pouzećem.',
			'now' => 'Peškirić avokado sa krupnom košticom, ručno šiven od plišane mikrofibre. Alka za kačenje. Plaćanje pouzećem.',
		),
		'peskiric-sovica' => array(
			'was' => 'Peškirić sova krupnih očiju, ručno šiven, sa alkom za kačenje. Mekan i jako upijajuć. 990 RSD — uzmi tri i plati dva.',
			'now' => 'Peškirić sova krupnih očiju, ručno šiven, sa alkom za kačenje. Mekan i jako upijajuć. Uzmi tri i plati dva.',
		),
		'peskiric-pingvin' => array(
			'was' => 'Plavi peškirić pingvin sa belim stopalima, ručno šiven od plišane mikrofibre. Alka za kačenje. 990 RSD, pouzeće, isporuka 2–4 dana.',
			'now' => 'Plavi peškirić pingvin sa belim stopalima, ručno šiven od plišane mikrofibre. Alka za kačenje. Pouzeće, isporuka 2–4 dana.',
		),
		'peskiric-koalica' => array(
			'was' => 'Peškirić koala u žutom džemperu, ručno šiven, sa alkom za kačenje. Mekan, upijajuć i sladak. 990 RSD uz dostavu za 2–4 dana.',
			'now' => 'Peškirić koala u narandžastoj torbi, ručno šiven, sa alkom za kačenje. Mekan, upijajuć i sladak. Dostava za 2–4 dana.',
		),
		'peskiric-zirafa' => array(
			'was' => 'Peškirić žirafa sa roškićima, ručno šiven od plišane mikrofibre. Alka za kačenje, brzo suši ručice. 990 RSD, plaćanje pouzećem.',
			'now' => 'Peškirić žirafa sa roškićima, ručno šiven od plišane mikrofibre. Alka za kačenje, brzo suši ručice. Plaćanje pouzećem.',
		),
	);

	/**
	 * Constructor.
	 */
	public function __construct() {
		// After the product lines (10), which may be creating the products.
		add_action( 'admin_init', array( $this, 'maybe_run' ), 20 );

		// Before wpautop() and wptexturize() (10) change the text, and before
		// the shop's own per-language short description (10) replaces it.
		add_filter( 'the_content', array( $this, 'translate_content' ), 5 );
		add_filter( 'woocommerce_short_description', array( $this, 'translate' ), 5 );
	}

	/**
	 * Write the next few texts, on an ordinary wp-admin page view by someone
	 * allowed to edit products. The version is recorded once none are left.
	 *
	 * @return void
	 */
	public function maybe_run(): void {
		if ( (int) get_option( self::OPTION, 0 ) >= self::VERSION
			|| 'GET' !== ( $_SERVER['REQUEST_METHOD'] ?? '' )
			|| wp_doing_ajax()
			|| ! current_user_can( 'edit_products' ) ) {
			return;
		}

		if ( $this->run( self::BATCH ) < self::BATCH ) {
			update_option( self::OPTION, self::VERSION );
		}
	}

	/**
	 * Give products their text.
	 *
	 * @param int $limit Most products to save.
	 * @return int Number of products saved.
	 */
	public function run( int $limit ): int {
		$saved = 0;

		foreach ( self::DESCRIPTIONS as $slug => $text ) {
			if ( $saved >= $limit ) {
				break;
			}

			$post = get_page_by_path( $slug, OBJECT, 'product' );
			if ( ! is_object( $post ) || empty( $post->ID ) ) {
				continue;
			}

			$save      = array();
			$content   = (string) ( $post->post_content ?? '' );
			$withdrawn = self::WITHDRAWN[ $slug ] ?? null;
			if ( self::is_ours( $content )
				|| ( null !== $withdrawn && self::letters( $content ) === self::letters( self::html( $withdrawn['description'] ) ) ) ) {
				$save['post_content'] = self::html( $text );
			}

			$short = self::SHORTS[ $slug ] ?? null;
			$were  = array_filter( array( $short['was'] ?? '', $withdrawn['short'] ?? '' ) );
			if ( null !== $short && in_array( self::letters( (string) ( $post->post_excerpt ?? '' ) ), array_map( array( self::class, 'letters' ), $were ), true ) ) {
				$save['post_excerpt'] = $short['now'];
			}

			// Before the save below, which has Yoast read the product again.
			$meta    = self::METAS[ $slug ] ?? null;
			$changed = false;
			if ( null !== $meta && self::letters( (string) get_post_meta( (int) $post->ID, self::META_KEY, true ) ) === self::letters( $meta['was'] ) ) {
				update_post_meta( (int) $post->ID, self::META_KEY, $meta['now'] );
				$changed = true;
			}

			if ( $save || $changed ) {
				wp_update_post( array( 'ID' => (int) $post->ID ) + $save );
				++$saved;
			}
		}

		return $saved;
	}

	/**
	 * A text with its {slug|text} links written out. The address is relative
	 * to the site's root, so the stored text names no domain.
	 *
	 * @param string $text Text.
	 * @return string
	 */
	public static function html( string $text ): string {
		return (string) preg_replace( '/\{([a-z0-9-]+)\|([^}]+)\}/u', '<a href="/product/$1/">$2</a>', $text );
	}

	/**
	 * Translate the description tab of a product.
	 *
	 * @param mixed $content Post content.
	 * @return mixed
	 */
	public function translate_content( $content ) {
		return 'product' === get_post_type() ? $this->translate( $content ) : $content;
	}

	/**
	 * Gettext lookup for a stored text; one without a translation is returned
	 * as it is.
	 *
	 * @param mixed $text Stored text.
	 * @return mixed
	 */
	public function translate( $text ) {
		// An empty msgid is the catalogue's header.
		if ( ! is_string( $text ) || '' === trim( $text ) ) {
			return $text;
		}

		$msgid = trim( $text );
		// phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText -- stored copy is its own msgid.
		$translated = __( $msgid, 'cosypaw' );

		return $translated === $msgid ? $text : $translated;
	}

	/**
	 * Whether a long description is empty or one the theme wrote earlier.
	 *
	 * @param string $text Stored description.
	 * @return bool
	 */
	private static function is_ours( string $text ): bool {
		$letters = self::letters( $text );
		if ( '' === $letters ) {
			// An image or a shortcode alone is still the shop's content.
			return '' === trim( $text );
		}

		$known = array_merge( Pillows::descriptions(), LongTowels::descriptions(), GiftBundles::descriptions(), array( Dugonja::DESCRIPTION ) );

		return in_array( $letters, array_map( array( self::class, 'letters' ), $known ), true );
	}

	/**
	 * A text reduced to its letters and digits, so quotes, dashes and spacing
	 * that WordPress may have changed do not matter.
	 *
	 * @param string $text Text.
	 * @return string
	 */
	private static function letters( string $text ): string {
		$text = html_entity_decode( $text, ENT_QUOTES | ENT_HTML5, 'UTF-8' );

		return (string) preg_replace( '/[^\p{L}\p{N}]+/u', '', $text );
	}
}
