<?php
declare(strict_types=1);

function legal_linked_text(string $text): string
{
    $safe = h($text);
    $email = 'contact@cineluuk.ch';

    return str_replace($email, '<a href="mailto:' . $email . '">' . $email . '</a>', $safe);
}

function legal_sections(string $kind): array
{
    $lang = current_lang();
    $pages = $kind === 'terms' ? legal_terms() : legal_privacy();

    return $pages[$lang] ?? $pages['de'];
}

function legal_imprint_ui(): array
{
    $lang = current_lang();
    $copy = [
        'de' => [
            'button' => 'Impressum einsehen',
            'checking' => 'Prüfung läuft',
            'fail' => 'Die Prüfung ist fehlgeschlagen. Bitte versuche es erneut.',
        ],
        'fr' => [
            'button' => 'Afficher les mentions légales',
            'checking' => 'Contrôle en cours',
            'fail' => 'Le contrôle a échoué. Veuillez réessayer.',
        ],
        'it' => [
            'button' => 'Mostra le note legali',
            'checking' => 'Controllo in corso',
            'fail' => 'Il controllo non è riuscito. Riprova.',
        ],
        'en' => [
            'button' => 'View legal notice',
            'checking' => 'Checking',
            'fail' => 'The check failed. Please try again.',
        ],
    ];

    return $copy[$lang] ?? $copy['de'];
}

function render_imprint_box(): void
{
    require_once __DIR__ . '/auth.php';

    $copy = legal_imprint_ui();
    $host = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
    $host = (string) preg_replace('/:\d+$/', '', $host);
    $local = $host === '127.0.0.1' || $host === 'localhost';
    $site = trim((string) (mcm_config()['imprint_turnstile_site'] ?? ''));
    $secretReady = trim((string) (mcm_config()['imprint_turnstile_secret'] ?? '')) !== '';
    echo '<button class="imprint-open" type="button">' . h($copy['button']) . '</button>';
    echo '<div class="imprint-check" hidden>';
    echo '<p class="imprint-spinner" role="status"><span class="imprint-spinner-icon" aria-hidden="true"></span><span>' . h($copy['checking']) . '</span></p>';
    if (!$local && $site !== '' && $secretReady) {
        echo '<div class="imprint-turnstile cf-turnstile" data-sitekey="' . h($site) . '" data-action="imprint" hidden></div>';
    }
    echo '<p class="imprint-error" role="alert" hidden>' . h($copy['fail']) . '</p>';
    echo '</div>';
    echo '<address class="imprint-result" hidden></address>';
    echo '<script src="/js/impressum.js?v=4" defer></script>';
}

function legal_privacy(): array
{
    return [
        'de' => [
            ['1. Verantwortliche Stelle', 'Verantwortlich für den Betrieb und den Inhalt des Matchday Content Manager (MCM) unter mcm.cineluuk.ch ist Lukas Schlegel, Inhaber von Cineluuk, erreichbar unter contact@cineluuk.ch.'],
            ['2. Welche Daten verarbeitet werden', [
                'Zugangsdaten des Vereinsaccounts, insbesondere Vereinsname, Passwort (verschlüsselt), Rolle und Kontostatus.',
                'Sitzungsdaten für das Login, den Schutz vor unbefugten Anfragen (CSRF-Schutz) und die Speicherung der Spracheinstellung.',
                'Technische Angaben bei der Prüfung über Cloudflare Turnstile, zum Beispiel IP-Adresse und Browserinformationen. Die Prüfung gilt für das Login und für das Einsehen des Impressums.',
                'Vereins- und Spieldaten wie Mannschaften, Anstosszeit und Spielort (Cineluuk API).',
                'Fotos der Vereinskamera und Uploads vom Handy sowie daraus erstellte Spielgrafiken. Kamerafotos werden vor der Galerie verkleinert. In der Galerie werden zusätzlich kleine Vorschaubilder erzeugt.',
                'Spielerdaten wie Name, Rückennummer und Spielerfoto, die durch den Verein hochgeladen werden.',
                'Vereinsdaten wie Logo, Farbdesign (LUT), Grafikvorlagen, eigene Schriften und die Gestaltung der Grafiken.',
                'Zugangsdaten für den Kamerazugang des Vereins.',
                'Server-Logs des Hostings, zum Beispiel IP-Adresse, Zeitpunkt des Zugriffs und aufgerufene Seite.',
                'Lokal im Browser gespeicherte Hinweise, zum Beispiel beim Foto- oder LUT-Upload.',
            ]],
            ['3. Zwecke der Verarbeitung', 'Die Daten werden verarbeitet, um die volle Funktionsfähigkeit, Aktualität und Sicherheit des MCM sicherzustellen. Dazu gehören Login, Spielkalender, Annahme und Bearbeitung von Fotos, Erstellung von Spielgrafiken, Spielerdatenbank, Grafikvorlagen, Support und die Sicherheit des Angebots.'],
            ['4. Rechtsgrundlagen', 'Die Verarbeitung erfolgt je nach Zweck zur Durchführung des Nutzungsverhältnisses, aufgrund berechtigter Interessen wie Sicherheit und Betrieb oder zur Erfüllung gesetzlicher Pflichten. Sie richtet sich nach dem revidierten Schweizer Datenschutzgesetz (DSG) von 2023 und, soweit anwendbar, nach der europäischen Datenschutz-Grundverordnung (DSGVO), in Kraft seit 2018. MCM darf nur mit einem Abonnement und nach Bestätigung der Nutzungsbedingungen genutzt werden. Der Verein ist dafür verantwortlich, Spieler, Eltern oder andere abgebildete Personen soweit nötig zu informieren und die erforderlichen Einwilligungen oder anderen Rechtsgrundlagen für Fotos und Spielerdaten einzuholen.'],
            ['5. Weitergabe an Dritte', 'Daten werden nur weitergegeben, soweit dies für die Funktionsfähigkeit des MCM nötig ist. Dazu gehören der Hosting-Anbieter Infomaniak und deren Server für die Bildverarbeitung sowie Cloudflare für die Login-Prüfung. Schriften, Logo und die Hintergrundgrafik liegen auf dem MCM-Server. Eine Weitergabe der Daten zu Werbezwecken ist nicht vorgesehen.'],
            ['6. Speicherfrist', 'Personenbezogene Daten werden nur so lange gespeichert, wie es für den Betrieb des Vereinsaccounts, die Sicherheit oder gesetzliche Pflichten nötig ist. Fotos in der Fotogalerie und die zugehörigen Vorschaubilder werden 48 Stunden nach dem Upload automatisch gelöscht. Bei der Deaktivierung des Vereinszugangs wird der Verein in der Anmeldeliste ausgeblendet. Vereinsinhalte wie Spiele und Spielerdaten bleiben erhalten. Eine endgültige Löschung der Daten, auch in der API, muss schriftlich bei contact@cineluuk.ch angefragt werden. Lokal im Browser gespeicherte Daten können direkt über die Browser-Einstellungen gelöscht werden.'],
            ['7. Rechte der betroffenen Personen', 'Betroffene Personen, die in irgendeiner Form in der Datenbank gespeichert sind, haben das Recht auf Auskunft, Berichtigung, Löschung oder Einschränkung der Verarbeitung ihrer Daten. Anfragen dazu können an contact@cineluuk.ch gesendet werden. In der Schweiz kann zudem eine Meldung an den Eidgenössischen Datenschutz- und Öffentlichkeitsbeauftragten erfolgen, wenn eine Datenproblematik vorliegt.'],
            ['8. Cookies und lokale Speicherung', 'Der MCM verwendet ein technisch notwendiges Session-Cookie für den Login. Es werden keine Analyse- oder Werbe-Cookies gesetzt. Cloudflare Turnstile kann technisch notwendige Cookies setzen. Die Sprache wird in der Sitzung gespeichert. Der Hinweis beim Foto- oder LUT-Upload bleibt nur lokal im Browser gespeichert. Ein Cookie-Banner ist nicht zwingend notwendig, weil der MCM keine Analyse-, Tracking- oder Werbe-Cookies einsetzt. Die Speicherung dient nur dem Login, der Sicherheit und der Sprache und ist für den grundlegenden Betrieb der Seite erforderlich.'],
            ['9. Datenverarbeitung in der Schweiz', 'Die Bildverarbeitung und Bildspeicherung des MCM erfolgen in der Schweiz. Für die Verarbeitung von Kamera-Uploads kommt ein virtueller Server (VPS) in der Schweiz zum Einsatz. Auch die übrigen Daten werden soweit möglich in der Schweiz verarbeitet. Bei externen Diensten wie Cloudflare kann eine Verarbeitung im Ausland erfolgen. Der Hosting-Anbieter Infomaniak leistet für seine Emissionen einen Klimaschutzbeitrag.'],
            ['10. Kontakt & Impressum', 'Kontakt für Datenschutzanfragen: contact@cineluuk.ch.'],
        ],
        'fr' => [
            ['1. Responsable du traitement', 'Le responsable de l’exploitation et du contenu du Matchday Content Manager (MCM) sur mcm.cineluuk.ch est Lukas Schlegel, titulaire de Cineluuk, joignable à contact@cineluuk.ch.'],
            ['2. Données traitées', [
                'Données d’accès du compte club, notamment le nom du club, le mot de passe (chiffré), le rôle et le statut du compte.',
                'Données de session pour la connexion, la protection contre les requêtes non autorisées (protection CSRF) et l’enregistrement de la langue.',
                'Informations techniques lors du contrôle via Cloudflare Turnstile, par exemple l’adresse IP et des informations du navigateur. Le contrôle concerne la connexion et la consultation des mentions légales.',
                'Données du club et du match, comme les équipes, l’heure du coup d’envoi et le lieu (API Cineluuk).',
                'Photos prises avec l’appareil du club ou envoyées depuis un téléphone, ainsi que les visuels de match créés à partir de ces photos. Les photos de l’appareil sont redimensionnées avant leur affichage dans la galerie. Des vignettes sont également générées.',
                'Données des joueurs comme le nom, le numéro de maillot et la photo, téléversées par le club.',
                'Données du club comme le logo, le rendu des couleurs (LUT), les modèles graphiques, les polices personnalisées et la mise en forme des visuels.',
                'Identifiants de connexion de l’appareil photo du club.',
                'Journaux serveur de l’hébergement, par exemple l’adresse IP, l’heure d’accès et la page consultée.',
                'Indications enregistrées localement dans le navigateur, par exemple lors de l’envoi d’une photo ou d’une LUT.',
            ]],
            ['3. Finalités du traitement', 'Les données sont traitées pour assurer le bon fonctionnement et la sécurité de MCM et maintenir son contenu à jour. Cela comprend la connexion, le calendrier, la réception et le traitement des photos, la création de visuels de match, la base de données des joueurs, les modèles, le support et la sécurité du service.'],
            ['4. Bases juridiques', 'Selon la finalité, le traitement repose sur l’exécution de la relation d’utilisation, sur des intérêts légitimes comme la sécurité et l’exploitation ou sur des obligations légales. Il suit la loi fédérale suisse révisée sur la protection des données (LPD) de 2023 et, lorsqu’elle s’applique, le règlement général européen sur la protection des données (RGPD), en vigueur depuis 2018. MCM ne peut être utilisé qu’avec un abonnement et après confirmation des conditions d’utilisation. Le club est responsable d’informer, si nécessaire, les joueurs, les parents ou les autres personnes photographiées et d’obtenir les consentements ou autres bases juridiques requis pour les photos et les données des joueurs.'],
            ['5. Transmission à des tiers', 'Les données ne sont transmises que si cela est nécessaire au fonctionnement du MCM. Cela concerne l’hébergeur Infomaniak et ses serveurs de traitement d’images ainsi que Cloudflare pour le contrôle de connexion. Les polices, le logo et le fond graphique sont hébergés sur le serveur MCM. Aucune transmission à des fins publicitaires n’est prévue.'],
            ['6. Durée de conservation', 'Les données personnelles ne sont conservées que le temps nécessaire au compte du club, à la sécurité ou à des obligations légales. Les photos de la galerie et les vignettes correspondantes sont supprimées automatiquement 48 heures après leur envoi. Après la désactivation de l’accès, le club est masqué dans la liste de connexion. Ses contenus, tels que les matchs et les données des joueurs, sont conservés. Une suppression définitive des données, y compris dans l’API, doit être demandée par écrit à contact@cineluuk.ch. Les données locales du navigateur peuvent être effacées directement dans les réglages du navigateur.'],
            ['7. Droits des personnes concernées', 'Les personnes concernées dont les données sont enregistrées d’une manière ou d’une autre dans la base de données ont le droit d’accès, de rectification, d’effacement ou de limitation du traitement de leurs données. Les demandes peuvent être envoyées à contact@cineluuk.ch. En Suisse, une communication au Préposé fédéral à la protection des données et à la transparence est également possible en cas de problème lié aux données.'],
            ['8. Cookies et stockage local', 'Le MCM utilise un cookie de session techniquement nécessaire pour la connexion. Aucun cookie d’analyse ou de publicité n’est déposé. Cloudflare Turnstile peut déposer des cookies techniquement nécessaires. La langue est enregistrée dans la session. Le message affiché lors de l’envoi d’une photo ou d’une LUT est conservé uniquement dans le navigateur. Une bannière cookies n’est pas strictement nécessaire, car le MCM n’utilise pas de cookies d’analyse, de suivi ou de publicité. Le stockage sert uniquement à la connexion, à la sécurité et à la langue et est nécessaire au fonctionnement de base du site.'],
            ['9. Traitement des données en Suisse', 'Les images du MCM sont stockées et traitées en Suisse. Les images envoyées depuis les appareils photo sont traitées sur un serveur virtuel (VPS) en Suisse. Dans la mesure du possible, les autres données sont également traitées en Suisse. Les services externes, comme Cloudflare, peuvent traiter des données à l’étranger. L’hébergeur Infomaniak verse une contribution à la protection du climat pour ses émissions.'],
            ['10. Contact et mentions légales', 'Questions relatives à la protection des données : contact@cineluuk.ch.'],
        ],
        'it' => [
            ['1. Titolare del trattamento', 'Responsabile della gestione e dei contenuti del Matchday Content Manager (MCM) su mcm.cineluuk.ch è Lukas Schlegel, titolare di Cineluuk, raggiungibile a contact@cineluuk.ch.'],
            ['2. Dati trattati', [
                'Dati di accesso dell’account del club, in particolare nome del club, password (cifrata), ruolo e stato dell’account.',
                'Dati di sessione per il login, la protezione da richieste non autorizzate (protezione CSRF) e il salvataggio della lingua.',
                'Dati tecnici durante il controllo tramite Cloudflare Turnstile, ad esempio indirizzo IP e informazioni del browser. Il controllo vale per il login e per la consultazione delle note legali.',
                'Dati del club e della partita come squadre, orario d’inizio e luogo (API Cineluuk).',
                'Foto scattate con la fotocamera del club o caricate dal telefono, oltre alle grafiche di partita create con quelle foto. Le foto della fotocamera vengono ridimensionate prima della pubblicazione in galleria. Vengono inoltre generate delle anteprime.',
                'Dati dei giocatori come nome, numero di maglia e foto, caricati dal club.',
                'Dati del club come logo, resa cromatica (LUT), modelli grafici, caratteri personalizzati e impostazioni delle grafiche.',
                'Credenziali usate dalla fotocamera del club per collegarsi al server.',
                'Log del server di hosting, ad esempio indirizzo IP, ora di accesso e pagina richiesta.',
                'Indicazioni salvate localmente nel browser, ad esempio durante il caricamento di una foto o di una LUT.',
            ]],
            ['3. Finalità del trattamento', 'I dati sono trattati per mantenere MCM funzionante, aggiornato e sicuro. Ciò comprende login, calendario, ricezione e modifica delle foto, creazione di grafiche, banca dati dei giocatori, modelli, supporto e sicurezza del servizio.'],
            ['4. Basi giuridiche', 'A seconda della finalità, il trattamento si basa sull’esecuzione del rapporto d’uso, su interessi legittimi come sicurezza e gestione o su obblighi di legge. Segue la legge federale svizzera riveduta sulla protezione dei dati (LPD) del 2023 e, se applicabile, il regolamento generale europeo sulla protezione dei dati (GDPR), in vigore dal 2018. MCM può essere usato solo con un abbonamento e dopo la conferma delle condizioni d’uso. Il club è responsabile di informare, se necessario, giocatori, genitori o altre persone ritratte e di ottenere i consensi o le altre basi giuridiche richiesti per foto e dati dei giocatori.'],
            ['5. Comunicazione a terzi', 'I dati vengono comunicati solo se necessario al funzionamento del MCM. Rientrano l’hosting Infomaniak e i suoi server per l’elaborazione delle immagini nonché Cloudflare per il controllo di accesso. Caratteri, logo e grafica di sfondo sono ospitati sul server MCM. Non è prevista alcuna comunicazione a fini pubblicitari.'],
            ['6. Periodo di conservazione', 'I dati personali sono conservati solo per il tempo necessario all’account del club, alla sicurezza o a obblighi di legge. Le foto della galleria e le relative anteprime vengono cancellate automaticamente 48 ore dopo il caricamento. Quando l’accesso viene disattivato, il club viene nascosto dall’elenco di accesso. I suoi contenuti, come partite e dati dei giocatori, vengono conservati. La cancellazione definitiva dei dati, anche nell’API, deve essere richiesta per iscritto a contact@cineluuk.ch. I dati locali del browser possono essere eliminati direttamente nelle impostazioni del browser.'],
            ['7. Diritti degli interessati', 'Gli interessati i cui dati sono salvati in qualsiasi forma nella banca dati hanno diritto di accesso, rettifica, cancellazione o limitazione del trattamento dei loro dati. Le richieste possono essere inviate a contact@cineluuk.ch. In Svizzera è inoltre possibile una segnalazione all’Incaricato federale della protezione dei dati e della trasparenza, se sussiste un problema relativo ai dati.'],
            ['8. Cookie e memoria locale', 'Il MCM usa un cookie di sessione tecnicamente necessario per il login. Non vengono impostati cookie di analisi o pubblicitari. Cloudflare Turnstile può impostare cookie tecnicamente necessari. La lingua è salvata nella sessione. Il messaggio visualizzato durante il caricamento di una foto o di una LUT viene conservato solo nel browser. Un banner cookie non è strettamente necessario, perché il MCM non usa cookie di analisi, tracciamento o pubblicità. La memorizzazione serve solo a login, sicurezza e lingua ed è necessaria al funzionamento di base del sito.'],
            ['9. Trattamento dei dati in Svizzera', 'Le immagini del MCM vengono conservate e trattate in Svizzera. Le immagini inviate dalle fotocamere vengono elaborate su un server virtuale (VPS) in Svizzera. Ove possibile, anche gli altri dati vengono trattati in Svizzera. I servizi esterni, come Cloudflare, possono trattare dati all’estero. Il fornitore di hosting Infomaniak versa un contributo per la protezione del clima a fronte delle proprie emissioni.'],
            ['10. Contatto e note legali', 'Contatto per richieste sulla protezione dei dati: contact@cineluuk.ch.'],
        ],
        'en' => [
            ['1. Controller', 'Lukas Schlegel, owner of Cineluuk, is responsible for the operation and content of the Matchday Content Manager (MCM) at mcm.cineluuk.ch. He can be reached at contact@cineluuk.ch.'],
            ['2. Data we process', [
                'Club account details, including the club name, password (encrypted), role and account status.',
                'Session data for login, protection against unauthorised requests (CSRF protection) and storing the language setting.',
                'Technical data during the Cloudflare Turnstile check, for example IP address and browser information. The check covers login and viewing the legal notice.',
                'Club and match data such as teams, kickoff time and venue (Cineluuk API).',
                'Photos from the club camera or uploaded from a phone, and match graphics created from those photos. Camera photos are resized before they appear in the gallery. The gallery also uses thumbnails.',
                'Player data such as name, shirt number and player photo, uploaded by the club.',
                'Club data such as logo, colour grading (LUT), graphic templates, custom fonts and graphic styling.',
                'Credentials the club camera uses to connect to the server.',
                'Hosting server logs, for example IP address, time of access and requested page.',
                'Notes stored locally in the browser, for example during a photo or LUT upload.',
            ]],
            ['3. Purposes of processing', 'The data is processed to keep MCM fully functional, current and secure. This includes login, match calendar, receiving and processing photos, creating match graphics, player database, templates, support and security of the service.'],
            ['4. Legal bases', 'Depending on the purpose, processing is based on providing the service under the agreement with the club, legitimate interests such as security and operation, or legal obligations. It follows the revised Swiss Federal Act on Data Protection (FADP) of 2023 and, where it applies, the European General Data Protection Regulation (GDPR), in force since 2018. MCM may only be used with a subscription and after the terms of use are confirmed. The club is responsible for informing players, parents or other people shown in photos where needed, and for obtaining the necessary consent or another applicable legal basis for photos and player data.'],
            ['5. Sharing with third parties', 'Data is shared only where needed for MCM to function. This includes the host Infomaniak and its servers for image processing, and Cloudflare for the login check. Fonts, the logo and the background graphic are hosted on the MCM server. Sharing data for advertising is not intended.'],
            ['6. Retention', 'Personal data is kept only as long as needed for the club account, security or legal duties. Photos in the photo gallery and the related thumbnails are deleted automatically 48 hours after upload. When club access is deactivated, the club is hidden from the sign-in list. Club content such as matches and player data is retained. To request permanent deletion of the data, including data held in the API, write to contact@cineluuk.ch. Local browser data can be cleared directly in the browser settings.'],
            ['7. Rights of data subjects', 'Data subjects whose data is stored in any form in the database have the right of access, rectification, erasure or restriction of processing of their data. Requests can be sent to contact@cineluuk.ch. In Switzerland, a report to the Federal Data Protection and Information Commissioner is also possible if there is a data protection issue.'],
            ['8. Cookies and local storage', 'MCM uses a technically necessary session cookie for login. No analytics or advertising cookies are set. Cloudflare Turnstile may set technically necessary cookies. The language is stored in the session. The message shown during a photo or LUT upload is stored only in the browser. A cookie banner is not strictly necessary because MCM does not use analytics, tracking or advertising cookies. Storage is only for login, security and language, and it is required for the basic operation of the site.'],
            ['9. Data processing in Switzerland', 'MCM images are stored and processed in Switzerland. Camera uploads are processed on a virtual private server (VPS) in Switzerland. Other data is also processed in Switzerland where possible. External services such as Cloudflare may process data abroad. The hosting provider, Infomaniak, makes a climate protection contribution for its emissions.'],
            ['10. Contact & legal notice', 'Contact for privacy requests: contact@cineluuk.ch.'],
        ],
    ];
}

function legal_terms(): array
{
    return [
        'de' => [
            ['1. Geltungsbereich', 'Diese Nutzungsbedingungen gelten für die Nutzung des Matchday Content Manager (MCM), erreichbar unter mcm.cineluuk.ch. Der Verein darf den MCM nur nutzen, wenn ein Abonnement besteht und diese Bedingungen angenommen sind. Mit dem Abschluss des Abonnements und dem ersten Login bestätigt der Nutzer, womit auch die Nutzerin gemeint ist, dass er diese Bedingungen zur Kenntnis genommen hat und damit einverstanden ist.'],
            ['2. Leistung', 'MCM dient dem Verein zur Verwaltung von Spielen, Fotos, Spielern, Grafikvorlagen und Spielgrafiken. Der genaue Funktionsumfang ist nicht abschliessend und kann sich verändern oder weiterentwickeln. Nach Abschluss des Abonnements und Übergabe des Zugangs darf der Verein den MCM für die vereinbarte Abonnementdauer im Rahmen dieser Bedingungen nutzen.'],
            ['3. Abonnement', 'Ein Abonnement kommt zustande, sobald der Verein die Nutzung des MCM anfragt, den Preisen des Abonnements zustimmt und diese Nutzungsbedingungen annimmt. Dabei wird auf diese Nutzungsbedingungen und die Datenschutzbestimmungen hingewiesen. Ohne dieses Abonnement besteht kein Recht, den MCM zu nutzen. Mit dem ersten Login bestätigt der Verein, diese Nutzungsbedingungen gelesen und angenommen zu haben. Das Halbjahresabonnement läuft sechs aufeinanderfolgende Monate ab dem Datum der Freischaltung. Das Jahresabonnement läuft zwölf aufeinanderfolgende Monate ab dem Datum der Freischaltung. Die Laufzeit ist nicht an die Hinrunde, Rückrunde oder den Saisonkalender einer bestimmten Liga gebunden.'],
            ['4. Zugang und Löschung', 'Der Zugang zum MCM wird von Cineluuk (Lukas Schlegel) auf Anfrage an contact@cineluuk.ch erstellt und erst nach Abschluss des Abonnements sowie der Bestätigung dieser Nutzungsbedingungen übergeben. Das Login erfolgt mit Vereinsname und einem individuellen Passwort. Das Login ist so lange gültig, wie das Abonnement andauert. Läuft das Abonnement aus oder wählt der Verein «Vereinszugang deaktivieren» in der Applikation, wird der Vereinszugang deaktiviert. Der Verein wird in der Anmeldeliste ausgeblendet. Seine Inhalte wie Spiele und Spielerdaten bleiben erhalten. Die vollständige Löschung kann schriftlich bei contact@cineluuk.ch verlangt werden.'],
            ['5. Inhalte, Pflichten und Haftung', 'Es dürfen nur Inhalte hochgeladen und bearbeitet werden, für die der Verein die nötigen Rechte hat. Unrechtmässige, beleidigende oder fremde Inhalte ohne Berechtigung sind nicht erlaubt. Spieler- und Fotodaten sind besonders sorgfältig zu behandeln. Bei Spielerinnen und Spielern unter 18 Jahren holt der Verein die nötige Zustimmung der Erziehungsberechtigten ein, soweit das Gesetz dies verlangt. MCM darf diese Inhalte speichern und verarbeiten, soweit das für den Dienst nötig ist. Fotos in der Fotogalerie und die Vorschaubilder werden 48 Stunden nach dem Upload gelöscht. Hochgeladene Schriften und Vorlagen müssen vom Verein rechtmässig verwendet werden dürfen. Das Passwort für das Login ist geheim zu halten. Der Verein ist für die Nutzung und die Aktivitäten über seinen Benutzeraccount verantwortlich. Die Haftung für unrechtmässig verwendete oder problematische Inhalte richtet sich nach den gesetzlichen Bestimmungen. Für Inhalte, die der Verein hochlädt oder veröffentlicht, bleibt der Verein verantwortlich. Eine Haftung für leichte Fahrlässigkeit ist im gesetzlich zulässigen Umfang ausgeschlossen.'],
            ['6. Verfügbarkeit', 'Cineluuk ist für die Funktionsfähigkeit und störungsfreie Abläufe von MCM verantwortlich. Durch Wartung, technische Störungen oder Ausfälle bei Dienstleistern kann die Nutzung vorübergehend eingeschränkt sein und nicht zu jeder Zeit garantiert werden.'],
            ['7. Änderungen', 'Diese Nutzungsbedingungen können angepasst werden, wenn sich der Dienst oder die rechtlichen Anforderungen ändern. Die aktuelle Fassung ist jederzeit auf dieser Seite aufrufbar. Im unteren Bereich der Seite steht auch das Datum, an dem die Nutzungsbedingungen zuletzt aktualisiert wurden. Für das Abonnement gilt der letzte Stand der Nutzungsbedingungen vor Beginn des Abonnements.'],
            ['8. Anwendbares Recht', 'Es gilt Schweizer Recht, soweit keine zwingenden gesetzlichen Bestimmungen entgegenstehen.'],
            ['9. Kontakt & Impressum', 'Fragen zu diesen Nutzungsbedingungen: contact@cineluuk.ch.'],
        ],
        'fr' => [
            ['1. Champ d’application', 'Ces conditions d’utilisation s’appliquent à l’usage du Matchday Content Manager (MCM), accessible sur mcm.cineluuk.ch. Le club ne peut utiliser MCM que si un abonnement existe et que ces conditions sont acceptées. Avec la conclusion de l’abonnement et la première connexion, l’utilisateur, ce terme désignant aussi l’utilisatrice, confirme avoir pris connaissance de ces conditions et les accepter.'],
            ['2. Prestation', 'MCM sert au club pour gérer les matchs, photos, joueurs, modèles graphiques et graphiques de match. L’étendue précise des fonctions n’est pas exhaustive et peut évoluer. Après la conclusion de l’abonnement et la remise de l’accès, le club peut utiliser MCM pendant la durée convenue, dans le cadre de ces conditions.'],
            ['3. Abonnement', 'Un abonnement est conclu dès que le club demande l’utilisation de MCM, accepte les prix de l’abonnement et accepte ces conditions d’utilisation. Ces conditions et la politique de confidentialité sont alors indiquées. Sans cet abonnement, il n’existe aucun droit d’utiliser MCM. Avec la première connexion, le club confirme avoir lu et accepté ces conditions. L’abonnement semestriel dure six mois consécutifs à compter de la date d’activation. L’abonnement annuel dure douze mois consécutifs à compter de la date d’activation. La durée de l’abonnement n’est liée ni à la phase aller ni à la phase retour, ni au calendrier de la saison d’une ligue particulière.'],
            ['4. Accès et suppression', 'L’accès à MCM est créé par Cineluuk (Lukas Schlegel) sur demande à contact@cineluuk.ch et n’est remis qu’après la conclusion de l’abonnement et la confirmation de ces conditions. La connexion se fait avec le nom du club et un mot de passe individuel. L’accès reste valable pendant toute la durée de l’abonnement. Si l’abonnement prend fin ou si le club sélectionne « Désactiver l’accès du club », l’accès est désactivé. Le club est masqué dans la liste de connexion et ses contenus, notamment les matchs et les données des joueurs, sont conservés. La suppression complète peut être demandée par écrit à contact@cineluuk.ch.'],
            ['5. Contenus, obligations et responsabilité', 'Seuls des contenus pour lesquels le club dispose des droits nécessaires peuvent être téléversés et traités. Les contenus illicites, injurieux ou appartenant à des tiers sans autorisation ne sont pas permis. Les données des joueurs et les photos doivent être traitées avec un soin particulier. Pour les joueuses et joueurs de moins de 18 ans, le club obtient le consentement nécessaire des titulaires de l’autorité parentale, lorsque la loi l’exige. MCM peut enregistrer et traiter ces contenus dans la mesure nécessaire au service. Les photos de la galerie et les vignettes sont supprimées 48 heures après leur envoi. Les polices et modèles téléversés doivent pouvoir être utilisés licitement par le club. Le mot de passe de connexion doit rester secret. Le club est responsable de l’utilisation et des activités effectuées avec son compte. La responsabilité pour des contenus utilisés de manière illicite ou problématiques suit les dispositions légales. Le club reste responsable des contenus qu’il téléverse ou publie. La responsabilité pour négligence légère est exclue dans la mesure permise par la loi.'],
            ['6. Disponibilité', 'Cineluuk est responsable du fonctionnement et du déroulement sans perturbation de MCM. La maintenance, des dérangements techniques ou des pannes chez des prestataires peuvent limiter temporairement l’utilisation, qui ne peut pas être garantie à tout moment.'],
            ['7. Modifications', 'Ces conditions peuvent être adaptées si le service ou les exigences légales changent. La version actuelle est consultable en tout temps sur cette page. La date de la dernière mise à jour figure aussi en bas de page. Pour l’abonnement, la version applicable est le dernier état des conditions avant le début de l’abonnement.'],
            ['8. Droit applicable', 'Le droit suisse s’applique, sous réserve des dispositions légales impératives.'],
            ['9. Contact et mentions légales', 'Questions sur ces conditions d’utilisation : contact@cineluuk.ch.'],
        ],
        'it' => [
            ['1. Ambito di applicazione', 'Queste condizioni d’uso valgono per l’utilizzo del Matchday Content Manager (MCM), raggiungibile su mcm.cineluuk.ch. Il club può usare MCM solo se esiste un abbonamento e queste condizioni sono accettate. Con la sottoscrizione dell’abbonamento e il primo accesso, chi utilizza MCM conferma di aver preso visione delle condizioni e di accettarle.'],
            ['2. Prestazione', 'MCM serve al club per gestire partite, foto, giocatori, modelli grafici e grafiche di partita. L’insieme preciso delle funzioni non è esaustivo e può cambiare o essere sviluppato ulteriormente. Dopo la conclusione dell’abbonamento e la consegna dell’accesso, il club può usare MCM per la durata concordata, nel quadro di queste condizioni.'],
            ['3. Abbonamento', 'Un abbonamento si conclude non appena il club richiede l’uso di MCM, accetta i prezzi dell’abbonamento e accetta queste condizioni d’uso. In quel momento si rimanda a queste condizioni e all’informativa sulla privacy. Senza questo abbonamento non esiste alcun diritto di usare MCM. Con il primo login il club conferma di aver letto e accettato queste condizioni. L’abbonamento semestrale dura sei mesi consecutivi a partire dalla data di attivazione. L’abbonamento annuale dura dodici mesi consecutivi a partire dalla data di attivazione. La durata dell’abbonamento non è legata al girone di andata, al girone di ritorno o al calendario stagionale di un campionato specifico.'],
            ['4. Accesso e cancellazione', 'L’accesso a MCM viene creato da Cineluuk (Lukas Schlegel) su richiesta a contact@cineluuk.ch e viene consegnato solo dopo la conclusione dell’abbonamento e la conferma di queste condizioni. Il login avviene con il nome del club e una password individuale. L’accesso resta valido per l’intera durata dell’abbonamento. Alla scadenza dell’abbonamento o se il club seleziona «Disattiva l’accesso del club», l’accesso viene disattivato. Il club viene nascosto dall’elenco di accesso e i suoi contenuti, come le partite e i dati dei giocatori, vengono conservati. La cancellazione completa può essere richiesta per iscritto a contact@cineluuk.ch.'],
            ['5. Contenuti, obblighi e responsabilità', 'Possono essere caricati e modificati solo contenuti per i quali il club ha i diritti necessari. Non sono ammessi contenuti illeciti, offensivi o di terzi senza autorizzazione. I dati dei giocatori e le foto vanno trattati con particolare cura. Per giocatrici e giocatori sotto i 18 anni il club ottiene il consenso necessario dei titolari della responsabilità genitoriale, se la legge lo richiede. MCM può salvare e trattare questi contenuti nella misura necessaria al servizio. Le foto della galleria e le anteprime vengono cancellate 48 ore dopo il caricamento. Caratteri e modelli caricati devono poter essere usati lecitamente dal club. La password di accesso va tenuta segreta. Il club è responsabile dell’uso e delle attività svolte con il proprio account. La responsabilità per contenuti usati in modo illecito o problematici segue le disposizioni di legge. Il club resta responsabile dei contenuti che carica o pubblica. La responsabilità per negligenza lieve è esclusa nei limiti consentiti dalla legge.'],
            ['6. Disponibilità', 'Cineluuk è responsabile del funzionamento e dello svolgimento regolare di MCM. Manutenzione, guasti tecnici o interruzioni presso fornitori possono limitare temporaneamente l’uso, che non può essere garantito in ogni momento.'],
            ['7. Modifiche', 'Queste condizioni possono essere adattate se cambiano il servizio o i requisiti legali. La versione attuale è consultabile in ogni momento su questa pagina. In fondo alla pagina è indicata anche la data dell’ultimo aggiornamento. Per l’abbonamento vale l’ultima versione delle condizioni precedente all’inizio dell’abbonamento.'],
            ['8. Diritto applicabile', 'Si applica il diritto svizzero, salvo disposizioni imperative.'],
            ['9. Contatto e note legali', 'Domande su queste condizioni d’uso: contact@cineluuk.ch.'],
        ],
        'en' => [
            ['1. Scope', 'These terms of use apply to the use of the Matchday Content Manager (MCM), available at mcm.cineluuk.ch. The club may use MCM only if a subscription exists and these terms have been accepted. By taking out a subscription and signing in for the first time, the user confirms that they have read and accepted these terms.'],
            ['2. Service', 'MCM is used by the club to manage matches, photos, players, graphic templates and match graphics. This list of features is not exhaustive and may change as the service develops. Once the club has subscribed and received access, it may use MCM for the agreed subscription period under these terms.'],
            ['3. Subscription', 'A subscription is agreed once the club requests access to MCM, agrees to the subscription prices and accepts these terms of use. The club is directed to these terms and the privacy policy at that point. Without this subscription there is no right to use MCM. With the first login, the club confirms that it has read and accepted these terms. The six-month subscription runs for six consecutive months from the date of activation. The annual subscription runs for twelve consecutive months from the date of activation. The subscription term is independent of the first or second half of the season and of any league’s season calendar.'],
            ['4. Access and deletion', 'Access to MCM is created by Cineluuk (Lukas Schlegel) on request to contact@cineluuk.ch and is handed over only after the subscription is concluded and these terms are confirmed. The club signs in with its name and an individual password. Access remains valid for the duration of the subscription. When the subscription ends or the club selects “Deactivate club access”, club access is deactivated. The club is hidden from the sign-in list and its content, including matches and player data, is retained. Full deletion can be requested in writing from contact@cineluuk.ch.'],
            ['5. Content, duties and liability', 'Only content for which the club has the necessary rights may be uploaded and edited. Unlawful, offensive or third-party content without permission is not allowed. Player data and photos must be handled with particular care. For players under 18, the club obtains the required consent of the legal guardians where the law requires it. MCM may store and process this content as needed for the service. Photos in the photo gallery and the thumbnails are deleted 48 hours after upload. Uploaded fonts and templates must be lawfully usable by the club. The login password must be kept secret. The club is responsible for use and activity through its user account. Liability for unlawfully used or problematic content is governed by law. The club remains responsible for content it uploads or publishes. Liability for slight negligence is excluded to the extent permitted by law.'],
            ['6. Availability', 'Cineluuk is responsible for the functionality and smooth operation of MCM. Maintenance, technical faults or outages at service providers may temporarily limit use, and use cannot be guaranteed at all times.'],
            ['7. Changes', 'These terms may be updated if the service or legal requirements change. The current version is available on this page at any time. The date of the last update is also shown at the bottom of the page. The version that applies to the subscription is the latest terms before the subscription begins.'],
            ['8. Applicable law', 'Swiss law applies, unless mandatory legal provisions provide otherwise.'],
            ['9. Contact & legal notice', 'Questions about these terms of use: contact@cineluuk.ch.'],
        ],
    ];
}

function render_legal_page(string $kind): void
{
    require_once __DIR__ . '/auth.php';
    require_once __DIR__ . '/ui.php';
    require_once __DIR__ . '/clubs.php';

    $user = current_user();
    $back = is_array($user) ? (($_GET['from'] ?? null) === 'profile' ? '/profile.php#profile-legal' : '/') : '/login.php';
    $title = $kind === 'terms' ? t('terms_title') : t('privacy_title');
    page_start($title, false);
    echo '<div class="legal-page">';
    echo '<a class="text-back" href="' . h($back) . '" aria-label="' . h(t('back')) . '">';
    echo '<svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path d="M15 5L8 12l7 7" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"></path></svg>';
    echo '<span>' . h(t('back')) . '</span></a>';
    render_brand_head($user, false);
    echo '<h1>' . h($title) . '</h1>';
    $sections = legal_sections($kind);
    $last = count($sections) - 1;
    foreach ($sections as $index => $section) {
        $imprint = ($kind === 'privacy' || $kind === 'terms') && $index === $last;
        if ($imprint) {
            require_once __DIR__ . '/auth.php';
            $host = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
            $host = (string) preg_replace('/:\d+$/', '', $host);
            $local = $host === '127.0.0.1' || $host === 'localhost';
            echo '<section class="legal-box imprint-box" data-local="' . ($local ? '1' : '0') . '" data-csrf="' . h(csrf_token()) . '">';
        } else {
            echo '<section class="legal-box">';
        }
        echo '<h2>' . h((string) $section[0]) . '</h2>';
        if (is_array($section[1])) {
            echo '<ul>';
            foreach ($section[1] as $item) {
                echo '<li>' . h((string) $item) . '</li>';
            }
            echo '</ul>';
        } else {
            $body = (string) $section[1];
            echo '<p>' . legal_linked_text($body) . '</p>';
        }
        if ($imprint) {
            render_imprint_box();
        }
        echo '</section>';
    }
    echo '<p class="legal-stand">' . h(t('legal_stand')) . '</p>';
    echo '</div>';
    page_end('calendar');
}
