<?php
/**
 * ACSD - Textele oficiale pentru retragere, în cele 24 de limbi UE, ca date.
 * Modelul de formular: anexa I partea B din Directiva 2011/83/UE, versiunea
 * consolidată 28.05.2022 (după Directiva (UE) 2019/2161). Etichetele butoanelor:
 * art. 11a alin. (1) și (3) din Directiva 2011/83/UE, introdus de Directiva
 * (UE) 2023/2673. Sursa: EUR-Lex / Oficiul pentru Publicații, versiunea în
 * fiecare limbă. În irlandeză, versiunea consolidată are doar primul rând
 * tradus; restul modelului e publicat în engleză și e păstrat așa.
 *
 * @package ConformKit
 */

defined( 'ABSPATH' ) || exit;

class ConformKit_Official_Texts {

	/**
	 * ACSD - Textul oficial pentru o cheie, în limba anunțului (sau cea cerută).
	 *
	 * @param string $key      title|intro|to|lines|note|button|confirm.
	 * @param string $language Cod de două litere; gol = limba curentă a anunțului.
	 * @return mixed String sau, pentru lines, listă de stringuri.
	 */
	public static function get( $key, $language = '' ) {
		$language = '' !== $language ? sanitize_key( $language ) : ConformKit_Assets::current_language();
		$all      = self::all();
		$texts    = isset( $all[ $language ] ) ? $all[ $language ] : $all['en'];
		$value    = isset( $texts[ $key ] ) ? $texts[ $key ] : '';

		/**
		 * ACSD - Permite o formulare echivalentă, neambiguă (art. 11a o admite pentru butoane).
		 *
		 * @param mixed  $value    Textul oficial.
		 * @param string $key      Cheia.
		 * @param string $language Limba.
		 */
		return apply_filters( 'conformkit_official_text', $value, $key, $language );
	}

	/**
	 * ACSD - Toate limbile. Textele nu se traduc prin gettext: sunt textele oficiale.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function all() {
		return array(
			'bg' => array(
				'title'   => 'Стандартен формуляр за отказ',
				'intro'   => '(попълнете и изпратете настоящия формуляр единствено ако желаете да се откажете от договора)',
				'to'      => 'До %s:',
				'lines'   => array(
					'С настоящото уведомявам/уведомяваме (*), че се отказвам/отказваме (*) от сключения от мен/нас (*) договор за покупка на следните стоки (*)/за предоставяне на следната услуга (*)',
					'Поръчано на (*)/получено на (*)',
					'Име на потребителя(ите)',
					'Адрес на потребителя(ите)',
					'Подпис на потребителя(ите) (само в случай че настоящият формуляр е на хартия)',
					'Дата',
				),
				'note'    => '(*) Ненужното се зачертава.',
				'button'  => 'Откажете се от договора тук',
				'confirm' => 'Потвърждавам отказа',
			),
			'cs' => array(
				'title'   => 'Vzorový formulář pro odstoupení od smlouvy',
				'intro'   => '(vyplňte tento formulář a pošlete jej zpět pouze v případě, že chcete odstoupit od smlouvy)',
				'to'      => 'Adresát %s:',
				'lines'   => array(
					'Oznamuji/oznamujeme (*), že tímto odstupuji/odstupujeme (*) od smlouvy o nákupu tohoto zboží (*)/o poskytnutí těchto služeb (*)',
					'Datum objednání (*)/datum obdržení (*)',
					'Jméno spotřebitele/spotřebitelů',
					'Adresa spotřebitele/spotřebitelů',
					'Podpis spotřebitele/spotřebitelů (pouze pokud je tento formulář zasílán v papírové podobě)',
					'Datum',
				),
				'note'    => '(*) Nehodící se škrtněte.',
				'button'  => 'Zde odstoupit od smlouvy',
				'confirm' => 'Potvrdit odstoupení od smlouvy',
			),
			'da' => array(
				'title'   => 'Standardfortrydelsesformular',
				'intro'   => '(denne formular udfyldes og returneres kun, hvis fortrydelsesretten gøres gældende)',
				'to'      => 'Til %s:',
				'lines'   => array(
					'Jeg/vi (*) meddeler herved, at jeg/vi (*) ønsker at gøre fortrydelsesretten gældende i forbindelse med min/vores (*) købsaftale om følgende varer (*)/levering af følgende tjenesteydelser (*)',
					'Bestilt den (*)/modtaget den (*)',
					'Forbrugerens navn (Forbrugernes navne)',
					'Forbrugerens adresse (Forbrugernes adresse)',
					'Forbrugerens underskrift (Forbrugernes underskrifter) (kun hvis formularens indhold meddeles på papir)',
					'Dato',
				),
				'note'    => '(*) Det ikke-relevante udstreges.',
				'button'  => 'Fortryd aftale',
				'confirm' => 'Bekræft fortrydelse',
			),
			'de' => array(
				'title'   => 'Muster-Widerrufsformular',
				'intro'   => '(Wenn Sie den Vertrag widerrufen wollen, dann füllen Sie bitte dieses Formular aus und senden Sie es zurück)',
				'to'      => 'An %s:',
				'lines'   => array(
					'Hiermit widerrufe(n) ich/wir (*) den von mir/uns (*) abgeschlossenen Vertrag über den Kauf der folgenden Waren (*)/die Erbringung der folgenden Dienstleistung (*)',
					'Bestellt am (*)/erhalten am (*)',
					'Name des/der Verbraucher(s)',
					'Anschrift des/der Verbraucher(s)',
					'Unterschrift des/der Verbraucher(s) (nur bei Mitteilung auf Papier)',
					'Datum',
				),
				'note'    => '(*) Unzutreffendes streichen.',
				'button'  => 'Vertrag widerrufen',
				'confirm' => 'Widerruf bestätigen',
			),
			'el' => array(
				'title'   => 'Υπόδειγμα εντύπου υπαναχώρησης',
				'intro'   => '(συμπληρώστε και επιστρέψτε το παρόν έντυπο μόνο εάν επιθυμείτε να υπαναχωρήσετε από τη σύμβαση)',
				'to'      => 'Προς %s:',
				'lines'   => array(
					'Γνωστοποιώ/Γνωστοποιούμε (*) με την παρούσα ότι υπαναχωρώ/υπαναχωρούμε (*) από τη σύμβασή μου/μας (*) πώλησης των ακόλουθων αγαθών (*)/παροχής της ακόλουθης υπηρεσίας (*)',
					'Που παραγγέλθηκε(-αν) στις (*)/που παρελήφθη(-σαν) στις (*)',
					'Όνομα καταναλωτή(-ών)',
					'Διεύθυνση καταναλωτή(-ών)',
					'Υπογραφή καταναλωτή(-ών) (μόνο εάν το παρόν έντυπο κοινοποιηθεί σε χαρτί)',
					'Ημερομηνία',
				),
				'note'    => '(*) Διαγράφεται η περιττή ένδειξη.',
				'button'  => 'Πατήστε εδώ για υπαναχώρηση',
				'confirm' => 'Επιβεβαίωση υπαναχώρησης',
			),
			'en' => array(
				'title'   => 'Model withdrawal form',
				'intro'   => '(complete and return this form only if you wish to withdraw from the contract)',
				'to'      => 'To %s:',
				'lines'   => array(
					'I/We (*) hereby give notice that I/We (*) withdraw from my/our (*) contract of sale of the following goods (*)/for the provision of the following service (*),',
					'Ordered on (*)/received on (*),',
					'Name of consumer(s),',
					'Address of consumer(s),',
					'Signature of consumer(s) (only if this form is notified on paper),',
					'Date',
				),
				'note'    => '(*) Delete as appropriate.',
				'button'  => 'Withdraw from contract here',
				'confirm' => 'Confirm withdrawal',
			),
			'es' => array(
				'title'   => 'Modelo de formulario de desistimiento',
				'intro'   => '(solo debe cumplimentar y enviar el presente formulario si desea desistir del contrato)',
				'to'      => 'A la atención de %s:',
				'lines'   => array(
					'Por la presente le comunico/comunicamos (*) que desisto de mi/desistimos de nuestro (*) contrato de venta del siguiente bien/prestación del siguiente servicio (*)',
					'Pedido el/recibido el (*)',
					'Nombre del consumidor o de los consumidores',
					'Dirección del consumidor o de los consumidores',
					'Firma del consumidor o de los consumidores (solo si el presente formulario se presenta en papel)',
					'Fecha',
				),
				'note'    => '(*) Táchese lo que no proceda.',
				'button'  => 'Desistir del contrato aquí',
				'confirm' => 'Confirmar desistimiento',
			),
			'et' => array(
				'title'   => 'Taganemisteate näidisvorm',
				'intro'   => '(täitke ja tagastage käesolev vorm üksnes juhul, kui soovite lepingust taganeda)',
				'to'      => 'Kellele: %s:',
				'lines'   => array(
					'Käesolevaga soovin/soovime (*) taganeda lepingust, millega on ostetud järgmine kaup (*) / on tellitud järgmine teenus (*)',
					'Tellimuse esitamise kuupäev (*) / kättesaamise kuupäev (*)',
					'Tarbija nimi / tarbijate nimed',
					'Tarbija(te) aadress(id)',
					'Tarbija allkiri / tarbijate allkirjad (ainult juhul, kui käesolev vorm esitatakse paberkandjal)',
					'Kuupäev',
				),
				'note'    => '(*) Mittevajalik maha tõmmata.',
				'button'  => 'Taganen lepingust',
				'confirm' => 'Kinnitan taganemise',
			),
			'fi' => array(
				'title'   => 'Malliperuuttamislomake',
				'intro'   => '(täyttäkää ja palauttakaa tämä lomake vain siinä tapauksessa, että haluatte peruuttaa sopimuksen)',
				'to'      => 'Vastaanottaja %s:',
				'lines'   => array(
					'Ilmoitan/Ilmoitamme (*), että haluan/haluamme (*) peruuttaa tekemäni/tekemämme (*) sopimuksen, joka koskee seuraavien tavaroiden toimittamista (*) / seuraavan palvelun suorittamista (*):',
					'Tilauspäivä (*)/Vastaanottopäivä (*)',
					'Kuluttajan nimi (*) / Kuluttajien nimet (*)',
					'Kuluttajan osoite (*) / Kuluttajien osoitteet (*)',
					'Kuluttajan allekirjoitus (*) / Kuluttajien allekirjoitukset (*) (vain jos lomake täytetään paperimuodossa)',
					'Päiväys',
				),
				'note'    => '(*) Tarpeeton yliviivataan.',
				'button'  => 'Peruuta sopimus tästä',
				'confirm' => 'Vahvista peruuttaminen',
			),
			'fr' => array(
				'title'   => 'Modèle de formulaire de rétractation',
				'intro'   => '(Veuillez compléter et renvoyer le présent formulaire uniquement si vous souhaitez vous rétracter du contrat)',
				'to'      => 'À l’attention de %s:',
				'lines'   => array(
					'Je/Nous (*) vous notifie/notifions (*) par la présente ma/notre (*) rétractation du contrat portant sur la vente du bien (*)/pour la prestation de service (*) ci-dessous',
					'Commandé le (*)/reçu le (*)',
					'Nom du (des) consommateur(s)',
					'Adresse du (des) consommateur(s)',
					'Signature du (des) consommateur(s) (uniquement en cas de notification du présent formulaire sur papier)',
					'Date',
				),
				'note'    => '(*) Biffez la mention inutile.',
				'button'  => 'Renoncer au contrat ici',
				'confirm' => 'Confirmer la rétractation',
			),
			'ga' => array(
				'title'   => 'Model withdrawal form',
				'intro'   => '(complete and return this form only if you wish to withdraw from the contract)',
				'to'      => 'Chuig %s:',
				'lines'   => array(
					'I/We (*) hereby give notice that I/We (*) withdraw from my/our (*) contract of sale of the following goods (*)/for the provision of the following service (*),',
					'Ordered on (*)/received on (*),',
					'Name of consumer(s),',
					'Address of consumer(s),',
					'Signature of consumer(s) (only if this form is notified on paper),',
					'Date',
				),
				'note'    => '(*) Delete as appropriate.',
				'button'  => 'Tarraing siar ón gconradh anseo',
				'confirm' => 'Dearbhaigh an tarraingt siar',
			),
			'hr' => array(
				'title'   => 'Uzorak obrasca o odustajanju',
				'intro'   => '(ovaj obrazac trebate ispuniti i vratiti nam ga samo ako želite odustati od ugovora)',
				'to'      => 'Prima %s:',
				'lines'   => array(
					'ja/mi (*) ovim izjavljujem/izjavljujemo (*) da odustajem/odustajemo (*) od svojeg ugovora za prodaju sljedeće robe (*)/za pružanje sljedeće usluge (*),',
					'naručene dana (*)/primljene dana (*),',
					'naziv potrošača,',
					'adresa potrošača,',
					'potpis potrošača (samo ako se ovaj obrazac ispunjava na papiru),',
					'datum.',
				),
				'note'    => '(*) Prekrižiti nepotrebno.',
				'button'  => 'Odustati od ugovora',
				'confirm' => 'Potvrditi odustajanje',
			),
			'hu' => array(
				'title'   => 'Elállásinyilatkozat-minta',
				'intro'   => '(csak a szerződéstől való elállási szándék esetén töltse ki és juttassa vissza)',
				'to'      => 'Címzett: %s:',
				'lines'   => array(
					'Alulírott/ak (*) kijelenti/k, hogy alulírott/ak (*) eláll/nak (*) az alábbi áruk adásvételétől (*)/az alábbi szolgáltatás igénybevételétől (*)',
					'Megrendelés időpontja (*)/átvétel időpontja (*)',
					'Fogyasztó(k) neve',
					'Fogyasztó(k) címe',
					'A fogyasztó(k) aláírása (kizárólag írásban történő értesítés esetén)',
					'Kelt',
				),
				'note'    => '(*) A nem kívánt rész törlendő.',
				'button'  => 'Elállás a szerződéstől',
				'confirm' => 'Elállás megerősítése',
			),
			'it' => array(
				'title'   => 'Modulo di recesso tipo',
				'intro'   => '(compilare e restituire il presente modulo solo se si desidera recedere dal contratto)',
				'to'      => 'Destinatario %s:',
				'lines'   => array(
					'Con la presente io/noi (*) notifichiamo il recesso dal mio/nostro (*) contratto di vendita dei seguenti beni/servizi (*)',
					'Ordinato il (*)/ricevuto il (*)',
					'Nome del/dei consumatore(i)',
					'Indirizzo del/dei consumatore(i)',
					'Firma del/dei consumatore(i) (solo se il presente modulo è notificato in versione cartacea)',
					'Data',
				),
				'note'    => '(*) Cancellare la dicitura inutile.',
				'button'  => 'Recedere dal contratto qui',
				'confirm' => 'Conferma recesso',
			),
			'lt' => array(
				'title'   => 'Pavyzdinė sutarties atsisakymo forma',
				'intro'   => '(šią formą pildyti ir grąžinti tik tada, jei norite atsisakyti sutarties)',
				'to'      => 'Kam %s:',
				'lines'   => array(
					'Aš/Mes (*) pranešu (-ame), kad atsisakau (-ome) toliau išvardytų prekių pardavimo (*)/toliau nurodytos paslaugos teikimo sutarties (*)',
					'Užsakytos (*)/gautos (*)',
					'Vartotojo (-ų) vardas, pavardė',
					'Vartotojo (-ų) adresas',
					'Vartotojo (-ų) parašas (-ai) (tik jei forma pateikiama popieriuje)',
					'Data',
				),
				'note'    => '(*) Išbraukti, kas nereikalinga.',
				'button'  => 'Atsisakyti sutarties čia',
				'confirm' => 'Patvirtinti sutarties atsisakymą',
			),
			'lv' => array(
				'title'   => 'Atteikuma veidlapas paraugs',
				'intro'   => '(aizpildiet un nosūtiet šo veidlapu tikai tad, ja vēlaties atteikties no līguma)',
				'to'      => 'Adresāts: %s:',
				'lines'   => array(
					'Es/mēs (*) paziņoju/paziņojam, ka es/mēs (*) vēlos/vēlamies atteikties no manis/mūsu (*) noslēgtā pārdošanas līguma par šādu preču iegādi (*)/pakalpojumu sniegšanu (*)',
					'Pasūtīšanas datums (*)/saņemšanas datums (*)',
					'Patērētāja(-u) vārds(-i) un uzvārds(-i)',
					'Patērētāja(-u) adrese',
					'Patērētāja(-u) paraksts (tikai tad, ja šo veidlapu nosūta uz papīra)',
					'Datums',
				),
				'note'    => '(*) Nevajadzīgo svītrot.',
				'button'  => 'Atteikties no līguma',
				'confirm' => 'Apstiprināt atteikumu',
			),
			'mt' => array(
				'title'   => 'Formola standard ta’ reċess',
				'intro'   => '(imla u rritorna din il-formola fil-każ biss li tixtieq tirreċedi mill-kuntratt)',
				'to'      => 'Lil %s:',
				'lines'   => array(
					'Jien/Aħna (*) bil-preżenti ninnotifika(w) (*) li nirreċedi/u (*) mill-kuntratt ta’ bejgħ tiegħi/tagħna (*) tal-oġġetti li ġejjin (*)/għall-forniment tas-servizz li ġej (*)',
					'Ordnat(i) fi (*)/li wasal/waslu fi (*)',
					'Isem il-konsumatur(i)',
					'Indirizz tal-konsumatur(i)',
					'Firma tal-konsumatur(i) (fil-każ biss li din il-formola hija notifikata fuq il-karta)',
					'Data',
				),
				'note'    => '(*) Aqta’ fejn xieraq.',
				'button'  => 'Irtira mill-kuntratt hawnhekk',
				'confirm' => 'Ikkonferma r-reċess',
			),
			'nl' => array(
				'title'   => 'Modelformulier voor herroeping',
				'intro'   => '(dit formulier alleen invullen en terugzenden als u de overeenkomst wilt herroepen)',
				'to'      => 'Aan %s:',
				'lines'   => array(
					'Ik/Wij (*) deel/delen (*) u hierbij mede dat ik/wij (*) onze overeenkomst betreffende de verkoop van de volgende goederen/levering van de volgende dienst (*) herroep/herroepen (*)',
					'Besteld op (*)/Ontvangen op (*)',
					'Naam/Namen consument(en)',
					'Adres consument(en)',
					'Handtekening van consument(en) (alleen wanneer dit formulier op papier wordt ingediend)',
					'Datum',
				),
				'note'    => '(*) Doorhalen wat niet van toepassing is.',
				'button'  => 'Hier de overeenkomst herroepen',
				'confirm' => 'Herroeping bevestigen',
			),
			'pl' => array(
				'title'   => 'Wzór formularza odstąpienia od umowy',
				'intro'   => '(formularz ten należy wypełnić i odesłać tylko w przypadku chęci odstąpienia od umowy)',
				'to'      => 'Adresat %s:',
				'lines'   => array(
					'Ja/My (*) niniejszym informuję/informujemy (*) o moim/naszym (*) odstąpieniu od umowy sprzedaży następujących towarów (*)/o świadczenie następującej usługi (*)',
					'Data zamówienia (*)/odbioru (*)',
					'Imię i nazwisko/Nazwa/nazwisko konsumenta(-ów)',
					'Adres konsumenta(-ów)',
					'Podpis konsumenta(-ów) (tylko jeżeli formularz jest przesyłany w wersji papierowej)',
					'Data',
				),
				'note'    => '(*) Niepotrzebne skreślić.',
				'button'  => 'Odstąp od umowy tutaj',
				'confirm' => 'Potwierdź odstąpienie od umowy',
			),
			'pt' => array(
				'title'   => 'Modelo de formulário de retractação',
				'intro'   => '(só deve preencher e devolver o presente formulário se quiser retractar-se do contrato)',
				'to'      => 'Para %s:',
				'lines'   => array(
					'Pela presente comunico/comunicamos (*) que me retracto/nos retractamos (*) do meu/nosso (*) contrato de compra e venda relativo ao seguinte bem/para a prestação do seguinte serviço (*)',
					'Solicitado em (*)/recebido em (*)',
					'Nome do(s) consumidor(es)',
					'Endereço do(s) consumidor(es)',
					'Assinatura do(s) consumidor(es) (só no caso de o presente formulário ser notificado em papel)',
					'Data',
				),
				'note'    => '(*) Riscar o que não interessa.',
				'button'  => 'Retrate-se do contrato aqui',
				'confirm' => 'Confirmar retratação',
			),
			'ro' => array(
				'title'   => 'Model de formular de retragere',
				'intro'   => '(prezentul formular se trimite înapoi completat doar dacă doriți să vă retrageți din contract)',
				'to'      => 'Către %s:',
				'lines'   => array(
					'Vă informez/vă informăm (*) prin prezenta cu privire la retragerea mea/noastră (*) din contractul referitor la vânzarea următoarelor bunuri (*)/prestarea următoarelor servicii (*)',
					'Comandate la data (*)/primite la data (*)',
					'Numele consumatorului (consumatorilor)',
					'Adresa consumatorului (consumatorilor)',
					'Semnătura consumatorului (consumatorilor) (doar în cazul în care acest formular este notificat pe hârtie)',
					'Data',
				),
				'note'    => '(*) A se elimina mențiunea inutilă, după caz.',
				'button'  => 'Retrageți-vă din contract aici',
				'confirm' => 'Confirmați retragerea',
			),
			'sk' => array(
				'title'   => 'Vzorový formulár na odstúpenie od zmluvy',
				'intro'   => '(vyplňte a zašlite tento formulár len v prípade, že si želáte odstúpiť od zmluvy)',
				'to'      => 'Komu %s:',
				'lines'   => array(
					'Týmto oznamujem/oznamujeme (*), že odstupujem/odstupujeme (*) od kúpnej zmluvy na tento tovar/od zmluvy o poskytnutí tejto služby (*)',
					'Dátum objednania/dátum prijatia (*)',
					'Meno spotrebiteľa/spotrebiteľov',
					'Adresa spotrebiteľa/spotrebiteľov',
					'Podpis spotrebiteľa/spotrebiteľov (iba ak sa tento formulár podáva na papieri)',
					'Dátum',
				),
				'note'    => '(*) Nehodiace sa prečiarknite.',
				'button'  => 'Odstúpiť od zmluvy tu',
				'confirm' => 'Potvrdiť odstúpenie od zmluvy',
			),
			'sl' => array(
				'title'   => 'Vzorčni odstopni obrazec',
				'intro'   => '(ta obrazec izpolnite in pošljite samo, če želite odstopiti od pogodbe)',
				'to'      => '%s:',
				'lines'   => array(
					'Obveščam/Obveščamo (*) vas, da odstopam/odstopamo (*) od pogodbe za prodajo naslednjega blaga (*)/za zagotovitev naslednje storitve (*)',
					'Naročeno dne (*)/prejeto dne (*)',
					'Ime potrošnika(-ov)',
					'Naslov potrošnika(-ov)',
					'Podpis potrošnika(-ov) (samo če se obrazec pošlje na papirju)',
					'Datum',
				),
				'note'    => '(*) Po potrebi črtajte.',
				'button'  => 'Kliknite tukaj za odstop od pogodbe',
				'confirm' => 'Potrdi odstop od pogodbe',
			),
			'sv' => array(
				'title'   => 'Mall för ångerblankett',
				'intro'   => '(Blanketten ska fyllas i och återsändas bara om du vill frånträda avtalet)',
				'to'      => 'Till %s:',
				'lines'   => array(
					'Jag/Vi (*) meddelar härmed att jag/vi (*) frånträder mitt/vårt (*) köpeavtal avseende följande varor (*)/tjänster (*)',
					'Beställdes den (*)/mottogs den (*)',
					'Konsumentens/konsumenternas namn:',
					'Konsumentens/konsumenternas adress:',
					'Konsumentens/konsumenternas underskrift (endast om denna blankett meddelas på papper)',
					'Datum:',
				),
				'note'    => '(*) Stryk det som inte är tillämpligt.',
				'button'  => 'Ångra avtalet här',
				'confirm' => 'Bekräfta frånträde',
			),
		);
	}
}
