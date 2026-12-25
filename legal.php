<?php
declare(strict_types=1);

function legal_sections(string $kind): array
{
    $lang = current_lang();
    $pages = $kind === 'terms' ? legal_terms() : legal_privacy();

    return $pages[$lang] ?? $pages['de'];
}

function legal_privacy(): array
{
    return [
        'de' => [
            ['1. Verantwortliche Stelle', 'Verantwortlich für den Matchday Content Manager unter mcm.cineluuk.ch ist Lukas Schlegel, Betreiber von cineluuk, contact@cineluuk.ch.'],
            ['2. Welche Daten verarbeitet werden', [
                'Zugangsdaten des Vereinsaccounts, insbesondere Vereinsname, Passwort in gehashter Form, Rolle und Kontostatus.',
                'Sitzungsdaten für den Login, den CSRF-Schutz und die Spracheinstellung.',
                'Technische Angaben bei der Login-Prüfung über Cloudflare Turnstile, zum Beispiel IP-Adresse und Browserinformationen.',
                'Spieldaten wie Mannschaften, Anstosszeit und Spielort.',
                'Fotos der Vereinskamera und Uploads vom Handy sowie daraus erstellte Spielgrafiken.',
                'Spielerdaten wie Name, Rückennummer und Spielerfoto.',
                'Vereinsdaten wie Logo, Farb-LUT, Grafikvorlagen, eigene Schriften und die Gestaltung der Grafiken.',
                'Zugangsdaten für den Kamerazugang des Vereins, soweit ein solcher eingerichtet ist.',
                'Server-Logs des Hostings, zum Beispiel IP-Adresse, Zeitpunkt des Zugriffs und aufgerufene Seite.',
                'Lokal im Browser gespeicherte Hinweise, zum Beispiel dass ein Foto zu einem Spiel gesichert wurde.',
            ]],
            ['3. Zwecke der Verarbeitung', 'Die Daten werden verarbeitet, um den Matchday Content Manager für den Verein bereitzustellen. Dazu gehören Login, Spielkalender, Annahme und Bearbeitung von Fotos, Erstellung von Spielgrafiken, Spielerdatenbank, Grafikvorlagen, Support und die Sicherheit des Angebots.'],
            ['4. Rechtsgrundlagen', 'Die Verarbeitung erfolgt je nach Zweck zur Durchführung des Nutzungsverhältnisses, aufgrund berechtigter Interessen wie Sicherheit und Betrieb, zur Erfüllung gesetzlicher Pflichten oder, soweit erforderlich, auf Grundlage einer Einwilligung.'],
            ['5. Weitergabe an Dritte', 'Daten werden nur weitergegeben, soweit dies für den Betrieb nötig ist. Dazu gehören der Hosting-Anbieter Infomaniak, der Server für die Bildverarbeitung, Cloudflare für die Login-Prüfung sowie Google Fonts und cdnjs für Schriften und die Hintergrundgrafik. Eine Weitergabe zu Werbezwecken findet nicht statt.'],
            ['6. Speicherfrist', 'Personenbezogene Daten werden nur so lange gespeichert, wie es für den Betrieb des Vereinsaccounts, die Sicherheit oder gesetzliche Pflichten nötig ist. Fotos in der Fotogallery werden 48 Stunden nach dem Upload gelöscht. Nach dem Löschen des Accounts wird der Benutzerzugang entfernt. Andere Vereinsinhalte wie Spiele und Spielerdaten können für den Verein weiterbestehen, bis sie gelöscht werden. Lokal im Browser gespeicherte Daten können über die Browser-Einstellungen gelöscht werden.'],
            ['7. Rechte der betroffenen Personen', 'Betroffene Personen haben das Recht auf Auskunft, Berichtigung, Löschung, Einschränkung der Verarbeitung, Datenherausgabe und, soweit anwendbar, Widerspruch gegen die Verarbeitung. In der Schweiz kann zudem eine Meldung an den Eidgenössischen Datenschutz- und Öffentlichkeitsbeauftragten erfolgen.'],
            ['8. Cookies und lokale Speicherung', 'MCM verwendet ein technisch notwendiges Session-Cookie für den Login. Es werden keine Analyse- oder Werbe-Cookies gesetzt. Cloudflare Turnstile kann technisch notwendige Cookies setzen. Die Sprache wird in der Sitzung gespeichert. Der Hinweis zu einem gesicherten Foto bleibt nur im Browser.'],
            ['9. Kontakt', 'Kontakt für Datenschutzanfragen: contact@cineluuk.ch.'],
        ],
        'fr' => [
            ['1. Responsable du traitement', 'Le responsable du Matchday Content Manager sur mcm.cineluuk.ch est Lukas Schlegel, exploitant de cineluuk, contact@cineluuk.ch.'],
            ['2. Données traitées', [
                'Données d’accès du compte club, notamment le nom du club, le mot de passe sous forme hachée, le rôle et le statut du compte.',
                'Données de session pour la connexion, la protection CSRF et la langue.',
                'Informations techniques lors du contrôle de connexion via Cloudflare Turnstile, par exemple l’adresse IP et des informations du navigateur.',
                'Données de match comme les équipes, l’heure du coup d’envoi et le lieu.',
                'Photos de la caméra du club et envois depuis le téléphone, ainsi que les graphiques de match créés à partir de ces photos.',
                'Données des joueurs comme le nom, le numéro et la photo.',
                'Données du club comme le logo, la LUT couleur, les modèles graphiques, les polices propres et la mise en forme des graphiques.',
                'Identifiants d’accès caméra du club, s’ils sont configurés.',
                'Journaux serveur de l’hébergement, par exemple l’adresse IP, l’heure d’accès et la page consultée.',
                'Indications enregistrées localement dans le navigateur, par exemple qu’une photo a été sauvegardée pour un match.',
            ]],
            ['3. Finalités du traitement', 'Les données sont traitées pour fournir le Matchday Content Manager au club. Cela comprend la connexion, le calendrier, la réception et le traitement des photos, la création de graphiques, la base des joueurs, les modèles, le support et la sécurité du service.'],
            ['4. Bases juridiques', 'Selon la finalité, le traitement repose sur l’exécution de la relation d’utilisation, sur des intérêts légitimes comme la sécurité et l’exploitation, sur des obligations légales ou, si nécessaire, sur un consentement.'],
            ['5. Transmission à des tiers', 'Les données ne sont transmises que si cela est nécessaire au fonctionnement. Cela concerne l’hébergeur Infomaniak, le serveur de traitement d’images, Cloudflare pour le contrôle de connexion ainsi que Google Fonts et cdnjs pour les polices et le fond graphique. Aucune transmission à des fins publicitaires n’a lieu.'],
            ['6. Durée de conservation', 'Les données personnelles ne sont conservées que le temps nécessaire au compte du club, à la sécurité ou à des obligations légales. Les photos de la galerie sont supprimées 48 heures après leur envoi. Après la suppression du compte, l’accès utilisateur est retiré. Les autres contenus du club comme les matchs et les données des joueurs peuvent rester jusqu’à leur suppression. Les données locales du navigateur peuvent être effacées dans les réglages du navigateur.'],
            ['7. Droits des personnes concernées', 'Les personnes concernées ont le droit d’accès, de rectification, d’effacement, de limitation, de remise des données et, le cas échéant, d’opposition. En Suisse, une communication au Préposé fédéral à la protection des données et à la transparence est également possible.'],
            ['8. Cookies et stockage local', 'MCM utilise un cookie de session techniquement nécessaire pour la connexion. Aucun cookie d’analyse ou de publicité n’est déposé. Cloudflare Turnstile peut déposer des cookies techniquement nécessaires. La langue est enregistrée dans la session. L’indication d’une photo sauvegardée reste uniquement dans le navigateur.'],
            ['9. Contact', 'Contact pour les demandes de protection des données: contact@cineluuk.ch.'],
        ],
        'it' => [
            ['1. Titolare del trattamento', 'Il titolare del Matchday Content Manager su mcm.cineluuk.ch è Lukas Schlegel, gestore di cineluuk, contact@cineluuk.ch.'],
            ['2. Dati trattati', [
                'Dati di accesso dell’account del club, in particolare nome del club, password in forma hash, ruolo e stato dell’account.',
                'Dati di sessione per il login, la protezione CSRF e la lingua.',
                'Dati tecnici durante il controllo di accesso tramite Cloudflare Turnstile, ad esempio indirizzo IP e informazioni del browser.',
                'Dati della partita come squadre, orario d’inizio e luogo.',
                'Foto della fotocamera del club e caricamenti dal telefono, nonché le grafiche create da queste foto.',
                'Dati dei giocatori come nome, numero di maglia e foto.',
                'Dati del club come logo, LUT colore, modelli grafici, caratteri propri e impostazione delle grafiche.',
                'Credenziali di accesso alla fotocamera del club, se configurate.',
                'Log del server di hosting, ad esempio indirizzo IP, ora di accesso e pagina richiesta.',
                'Indicazioni salvate localmente nel browser, ad esempio che una foto è stata salvata per una partita.',
            ]],
            ['3. Finalità del trattamento', 'I dati sono trattati per fornire il Matchday Content Manager al club. Ciò comprende login, calendario, ricezione e modifica delle foto, creazione di grafiche, banca dati dei giocatori, modelli, supporto e sicurezza del servizio.'],
            ['4. Basi giuridiche', 'A seconda della finalità, il trattamento si basa sull’esecuzione del rapporto d’uso, su interessi legittimi come sicurezza e gestione, su obblighi di legge o, se necessario, sul consenso.'],
            ['5. Comunicazione a terzi', 'I dati vengono comunicati solo se necessario al funzionamento. Rientrano l’hosting Infomaniak, il server per l’elaborazione delle immagini, Cloudflare per il controllo di accesso nonché Google Fonts e cdnjs per caratteri e grafica di sfondo. Non avviene alcuna comunicazione a fini pubblicitari.'],
            ['6. Periodo di conservazione', 'I dati personali sono conservati solo per il tempo necessario all’account del club, alla sicurezza o a obblighi di legge. Le foto della galleria vengono cancellate 48 ore dopo il caricamento. Dopo la cancellazione dell’account, l’accesso utente viene rimosso. Gli altri contenuti del club come partite e dati dei giocatori possono restare fino alla loro cancellazione. I dati locali del browser possono essere eliminati nelle impostazioni del browser.'],
            ['7. Diritti degli interessati', 'Gli interessati hanno diritto di accesso, rettifica, cancellazione, limitazione, consegna dei dati e, se applicabile, opposizione. In Svizzera è inoltre possibile una segnalazione all’Incaricato federale della protezione dei dati e della trasparenza.'],
            ['8. Cookie e memoria locale', 'MCM usa un cookie di sessione tecnicamente necessario per il login. Non vengono impostati cookie di analisi o pubblicitari. Cloudflare Turnstile può impostare cookie tecnicamente necessari. La lingua è salvata nella sessione. L’indicazione di una foto salvata resta solo nel browser.'],
            ['9. Contatto', 'Contatto per richieste sulla protezione dei dati: contact@cineluuk.ch.'],
        ],
        'en' => [
            ['1. Controller', 'The controller for the Matchday Content Manager at mcm.cineluuk.ch is Lukas Schlegel, operator of cineluuk, contact@cineluuk.ch.'],
            ['2. Data that is processed', [
                'Club account access data, in particular club name, hashed password, role and account status.',
                'Session data for login, CSRF protection and language setting.',
                'Technical data during the login check via Cloudflare Turnstile, for example IP address and browser information.',
                'Match data such as teams, kickoff time and venue.',
                'Photos from the club camera and phone uploads, as well as match graphics created from those photos.',
                'Player data such as name, shirt number and player photo.',
                'Club data such as logo, colour LUT, graphic templates, custom fonts and graphic styling.',
                'Camera access credentials for the club, where such access is set up.',
                'Hosting server logs, for example IP address, time of access and requested page.',
                'Notes stored locally in the browser, for example that a photo was saved for a match.',
            ]],
            ['3. Purposes of processing', 'The data is processed to provide the Matchday Content Manager to the club. This includes login, match calendar, photo intake and processing, match graphics, player database, templates, support and security of the service.'],
            ['4. Legal bases', 'Depending on the purpose, processing is based on performance of the user relationship, legitimate interests such as security and operation, legal obligations or, where required, consent.'],
            ['5. Sharing with third parties', 'Data is shared only where needed to run the service. This includes the host Infomaniak, the image processing server, Cloudflare for the login check, and Google Fonts and cdnjs for fonts and the background graphic. Data is not shared for advertising.'],
            ['6. Retention', 'Personal data is kept only as long as needed for the club account, security or legal duties. Photos in the photo gallery are deleted 48 hours after upload. After account deletion, user access is removed. Other club content such as matches and player data may remain until it is deleted. Local browser data can be cleared in the browser settings.'],
            ['7. Rights of data subjects', 'Data subjects have the right of access, rectification, erasure, restriction, data delivery and, where applicable, objection. In Switzerland, a report to the Federal Data Protection and Information Commissioner is also possible.'],
            ['8. Cookies and local storage', 'MCM uses a technically necessary session cookie for login. No analytics or advertising cookies are set. Cloudflare Turnstile may set technically necessary cookies. The language is stored in the session. The note that a photo was saved stays only in the browser.'],
            ['9. Contact', 'Contact for privacy requests: contact@cineluuk.ch.'],
        ],
    ];
}

function legal_terms(): array
{
    return [
        'de' => [
            ['1. Geltungsbereich', 'Diese Nutzungsbedingungen gelten für den Matchday Content Manager unter mcm.cineluuk.ch. Mit dem Login bestätigt der Verein, dass er diese Bedingungen zur Kenntnis genommen hat.'],
            ['2. Leistung', 'MCM dient dem Verein zur Verwaltung von Spielen, Fotos, Spielern, Grafikvorlagen und Spielgrafiken. Der genaue Funktionsumfang kann weiterentwickelt werden.'],
            ['3. Zugang', 'Der Zugang erfolgt mit Vereinsname und Passwort. Das Passwort ist geheim zu halten. Der Verein ist für die Nutzung über seinen Account verantwortlich.'],
            ['4. Pflichten der Nutzer', 'Es dürfen nur Inhalte hochgeladen und bearbeitet werden, für die der Verein die nötigen Rechte hat. Unrechtmässige, beleidigende oder fremde Inhalte ohne Berechtigung sind nicht erlaubt. Spieler- und Fotodaten sind sorgfältig zu behandeln.'],
            ['5. Inhalte und Rechte', 'Der Verein bleibt für seine Fotos, Spielerdaten, Logos und Grafiken verantwortlich. MCM darf diese Inhalte speichern und verarbeiten, soweit das für den Dienst nötig ist. Fotos in der Fotogallery werden 48 Stunden nach dem Upload gelöscht. Hochgeladene Schriften und Vorlagen müssen vom Verein rechtmässig verwendet werden dürfen.'],
            ['6. Verfügbarkeit', 'Es wird ein möglichst störungsfreier Betrieb angestrebt. Wartung, technische Störungen oder Ausfälle bei Dienstleistern können die Nutzung vorübergehend einschränken.'],
            ['7. Haftung', 'Die Haftung richtet sich nach den gesetzlichen Bestimmungen. Für Inhalte, die der Verein hochlädt oder veröffentlicht, bleibt der Verein verantwortlich. Eine Haftung für leichte Fahrlässigkeit ist im gesetzlich zulässigen Umfang ausgeschlossen.'],
            ['8. Löschung des Accounts', 'Der Account kann im Profil gelöscht werden. Danach ist der Login nicht mehr möglich. Vereinsinhalte können weiterbestehen, bis sie entfernt werden.'],
            ['9. Änderungen', 'Diese Nutzungsbedingungen können angepasst werden, wenn sich der Dienst oder die rechtlichen Anforderungen ändern. Die aktuelle Fassung ist in MCM abrufbar.'],
            ['10. Anwendbares Recht', 'Es gilt Schweizer Recht, soweit keine zwingenden gesetzlichen Bestimmungen entgegenstehen.'],
            ['11. Kontakt', 'Fragen zu diesen Nutzungsbedingungen: contact@cineluuk.ch.'],
        ],
        'fr' => [
            ['1. Champ d’application', 'Ces conditions d’utilisation s’appliquent au Matchday Content Manager sur mcm.cineluuk.ch. En se connectant, le club confirme en avoir pris connaissance.'],
            ['2. Prestation', 'MCM sert au club pour gérer les matchs, photos, joueurs, modèles graphiques et graphiques de match. L’étendue des fonctions peut évoluer.'],
            ['3. Accès', 'L’accès se fait avec le nom du club et le mot de passe. Le mot de passe doit rester secret. Le club est responsable de l’utilisation de son compte.'],
            ['4. Obligations des utilisateurs', 'Seuls des contenus pour lesquels le club dispose des droits nécessaires peuvent être téléversés et traités. Les contenus illicites, injurieux ou appartenant à des tiers sans autorisation ne sont pas permis. Les données des joueurs et les photos doivent être traitées avec soin.'],
            ['5. Contenus et droits', 'Le club reste responsable de ses photos, données de joueurs, logos et graphiques. MCM peut enregistrer et traiter ces contenus dans la mesure nécessaire au service. Les photos de la galerie sont supprimées 48 heures après leur envoi. Les polices et modèles téléversés doivent pouvoir être utilisés licitement par le club.'],
            ['6. Disponibilité', 'Un fonctionnement aussi stable que possible est visé. La maintenance, des dérangements techniques ou des pannes chez des prestataires peuvent limiter temporairement l’utilisation.'],
            ['7. Responsabilité', 'La responsabilité est régie par les dispositions légales. Le club reste responsable des contenus qu’il téléverse ou publie. La responsabilité pour négligence légère est exclue dans la mesure permise par la loi.'],
            ['8. Suppression du compte', 'Le compte peut être supprimé dans le profil. Ensuite, la connexion n’est plus possible. Les contenus du club peuvent rester jusqu’à leur suppression.'],
            ['9. Modifications', 'Ces conditions peuvent être adaptées si le service ou les exigences légales changent. La version actuelle est disponible dans MCM.'],
            ['10. Droit applicable', 'Le droit suisse s’applique, sous réserve des dispositions légales impératives.'],
            ['11. Contact', 'Questions sur ces conditions d’utilisation: contact@cineluuk.ch.'],
        ],
        'it' => [
            ['1. Ambito di applicazione', 'Queste condizioni d’uso valgono per il Matchday Content Manager su mcm.cineluuk.ch. Con il login il club conferma di averne preso atto.'],
            ['2. Prestazione', 'MCM serve al club per gestire partite, foto, giocatori, modelli grafici e grafiche di partita. L’insieme delle funzioni può essere sviluppato ulteriormente.'],
            ['3. Accesso', 'L’accesso avviene con nome del club e password. La password va tenuta segreta. Il club è responsabile dell’uso del proprio account.'],
            ['4. Obblighi degli utenti', 'Possono essere caricati e modificati solo contenuti per i quali il club ha i diritti necessari. Non sono ammessi contenuti illeciti, offensivi o di terzi senza autorizzazione. I dati dei giocatori e le foto vanno trattati con cura.'],
            ['5. Contenuti e diritti', 'Il club resta responsabile di foto, dati dei giocatori, loghi e grafiche. MCM può salvare e trattare questi contenuti nella misura necessaria al servizio. Le foto della galleria vengono cancellate 48 ore dopo il caricamento. Caratteri e modelli caricati devono poter essere usati lecitamente dal club.'],
            ['6. Disponibilità', 'Si punta a un funzionamento il più possibile regolare. Manutenzione, guasti tecnici o interruzioni presso fornitori possono limitare temporaneamente l’uso.'],
            ['7. Responsabilità', 'La responsabilità segue le disposizioni di legge. Il club resta responsabile dei contenuti che carica o pubblica. La responsabilità per negligenza lieve è esclusa nei limiti consentiti dalla legge.'],
            ['8. Cancellazione dell’account', 'L’account può essere cancellato nel profilo. Dopo non è più possibile accedere. I contenuti del club possono restare fino alla loro rimozione.'],
            ['9. Modifiche', 'Queste condizioni possono essere adattate se cambiano il servizio o i requisiti legali. La versione attuale è disponibile in MCM.'],
            ['10. Diritto applicabile', 'Si applica il diritto svizzero, salvo disposizioni imperative.'],
            ['11. Contatto', 'Domande su queste condizioni d’uso: contact@cineluuk.ch.'],
        ],
        'en' => [
            ['1. Scope', 'These terms of use apply to the Matchday Content Manager at mcm.cineluuk.ch. By logging in, the club confirms that it has taken note of these terms.'],
            ['2. Service', 'MCM is used by the club to manage matches, photos, players, graphic templates and match graphics. The feature set may be developed further.'],
            ['3. Access', 'Access is with club name and password. The password must be kept secret. The club is responsible for use of its account.'],
            ['4. User duties', 'Only content for which the club has the necessary rights may be uploaded and edited. Unlawful, offensive or third-party content without permission is not allowed. Player data and photos must be handled carefully.'],
            ['5. Content and rights', 'The club remains responsible for its photos, player data, logos and graphics. MCM may store and process this content as needed for the service. Photos in the photo gallery are deleted 48 hours after upload. Uploaded fonts and templates must be lawfully usable by the club.'],
            ['6. Availability', 'The aim is operation that is as uninterrupted as possible. Maintenance, technical faults or outages at service providers may temporarily limit use.'],
            ['7. Liability', 'Liability follows the statutory rules. The club remains responsible for content it uploads or publishes. Liability for slight negligence is excluded to the extent permitted by law.'],
            ['8. Account deletion', 'The account can be deleted in the profile. After that, login is no longer possible. Club content may remain until it is removed.'],
            ['9. Changes', 'These terms may be updated if the service or legal requirements change. The current version is available in MCM.'],
            ['10. Applicable law', 'Swiss law applies, unless mandatory legal provisions provide otherwise.'],
            ['11. Contact', 'Questions about these terms of use: contact@cineluuk.ch.'],
        ],
    ];
}

function render_legal_page(string $kind): void
{
    require_once __DIR__ . '/auth.php';
    require_once __DIR__ . '/ui.php';
    require_once __DIR__ . '/clubs.php';

    $user = current_user();
    $title = $kind === 'terms' ? t('terms_title') : t('privacy_title');
    page_start($title, false);
    echo '<div class="legal-page">';
    echo '<a class="text-back" href="' . (is_array($user) ? '/' : '/login.php') . '" aria-label="' . h(t('back')) . '">';
    echo '<svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path d="M15 5L8 12l7 7" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"></path></svg>';
    echo '<span>' . h(t('back')) . '</span></a>';
    if (is_array($user)) {
        render_brand_head($user, false);
    } else {
        echo '<div class="gallery-head"><span></span><div class="brand-lockup">';
        echo '<img class="logo" src="/assets/mcm-logo.png?v=6" alt="Matchday Content Manager">';
        echo '</div></div>';
    }
    echo '<h1>' . h($title) . '</h1>';
    foreach (legal_sections($kind) as $section) {
        echo '<section class="legal-box">';
        echo '<h2>' . h((string) $section[0]) . '</h2>';
        if (is_array($section[1])) {
            echo '<ul>';
            foreach ($section[1] as $item) {
                echo '<li>' . h((string) $item) . '</li>';
            }
            echo '</ul>';
        } else {
            echo '<p>' . h((string) $section[1]) . '</p>';
        }
        echo '</section>';
    }
    echo '<p class="legal-stand">' . h(t('legal_stand')) . '</p>';
    echo '</div>';
    page_end('calendar');
}
