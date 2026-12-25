<?php
declare(strict_types=1);

function mcm_allowed_langs(): array
{
    return ['de', 'it', 'fr', 'en'];
}

function club_language(?string $club): string
{
    if (!function_exists('swiss_team')) {
        require_once __DIR__ . '/clubs.php';
    }
    $team = swiss_team((string) $club);
    $lang = strtolower(trim((string) ($team['language'] ?? '')));
    if (!in_array($lang, mcm_allowed_langs(), true) && is_array($team)) {
        $slug = (string) ($team['slug'] ?? '');
        if ($slug !== '' && function_exists('cineluuk_api_get')) {
            $info = function_exists('cineluuk_api_data')
                ? cineluuk_api_data('/mcm/clubs/' . rawurlencode($slug))
                : null;
            $lang = is_array($info) ? strtolower(trim((string) ($info['language'] ?? ''))) : '';
            if (!in_array($lang, mcm_allowed_langs(), true)) {
                $body = cineluuk_api_get('/clubicons/' . rawurlencode($slug) . '/info');
                $legacy = is_string($body) ? json_decode($body, true) : null;
                $lang = is_array($legacy) ? strtolower(trim((string) ($legacy['language'] ?? ''))) : '';
            }
        }
    }

    return in_array($lang, mcm_allowed_langs(), true) ? $lang : 'de';
}

function current_lang(): string
{
    if (function_exists('mcm_session_start')) {
        mcm_session_start();
    } elseif (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    $allowed = mcm_allowed_langs();
    $pick = strtolower((string) ($_GET['lang'] ?? ''));
    if (in_array($pick, $allowed, true)) {
        $_SESSION['lang'] = $pick;
        $_SESSION['lang_manual'] = true;
    }

    $lang = strtolower((string) ($_SESSION['lang'] ?? ''));
    if (in_array($lang, $allowed, true)) {
        return $lang;
    }

    if (function_exists('current_user')) {
        $user = current_user();
        if (is_array($user)) {
            return club_language((string) ($user['club'] ?? ''));
        }
    }

    return 'en';
}

function apply_club_language(string $club): void
{
    if (function_exists('mcm_session_start')) {
        mcm_session_start();
    }
    $_SESSION['lang'] = club_language($club);
    unset($_SESSION['lang_manual']);
}

function i18n_catalog(): array
{
    static $catalog = null;
    if (is_array($catalog)) {
        return $catalog;
    }

    $catalog = [
        'back' => ['de' => 'Zurück', 'fr' => 'Retour', 'it' => 'Indietro', 'en' => 'Back'],
        'save' => ['de' => 'Speichern', 'fr' => 'Enregistrer', 'it' => 'Salva', 'en' => 'Save'],
        'saved' => ['de' => 'Gespeichert.', 'fr' => 'Enregistré.', 'it' => 'Salvato.', 'en' => 'Saved.'],
        'cancel' => ['de' => 'Abbrechen', 'fr' => 'Annuler', 'it' => 'Annulla', 'en' => 'Cancel'],
        'delete' => ['de' => 'Löschen', 'fr' => 'Supprimer', 'it' => 'Elimina', 'en' => 'Delete'],
        'login' => ['de' => 'Anmelden', 'fr' => 'Connexion', 'it' => 'Accedi', 'en' => 'Sign in'],
        'password' => ['de' => 'Passwort', 'fr' => 'Mot de passe', 'it' => 'Password', 'en' => 'Password'],
        'club' => ['de' => 'Verein', 'fr' => 'Club', 'it' => 'Club', 'en' => 'Club'],
        'choose_club' => ['de' => 'Verein wählen', 'fr' => 'Choisir un club', 'it' => 'Scegli un club', 'en' => 'Choose your club'],
        'search_club' => ['de' => 'Verein suchen', 'fr' => 'Rechercher un club', 'it' => 'Cerca un club', 'en' => 'Search for a club'],
        'no_club' => ['de' => 'Kein Verein gefunden.', 'fr' => 'Aucun club trouvé.', 'it' => 'Nessun club trovato.', 'en' => 'No club found.'],
        'login_error' => ['de' => 'Passwort falsch. Bitte versuchen Sie es erneut oder wenden Sie sich an ', 'fr' => 'Mot de passe incorrect. Veuillez réessayer ou écrire à ', 'it' => 'Password errata. Riprova oppure scrivi a ', 'en' => 'Wrong password. Please try again or contact '],
        'calendar' => ['de' => 'Spielkalender', 'fr' => 'Calendrier', 'it' => 'Calendario', 'en' => 'Match calendar'],
        'new_match' => ['de' => 'Neues Spiel eintragen', 'fr' => 'Ajouter un match', 'it' => 'Inserisci una partita', 'en' => 'Add a match'],
        'add_match' => ['de' => 'Spiel eintragen', 'fr' => 'Ajouter un match', 'it' => 'Inserisci partita', 'en' => 'Add match'],
        'today' => ['de' => 'Heute', 'fr' => 'Aujourd’hui', 'it' => 'Oggi', 'en' => 'Today'],
        'to_current_match' => ['de' => 'Zum aktuellen Spiel', 'fr' => 'Au match actuel', 'it' => 'Alla partita attuale', 'en' => 'To the current match'],
        'tomorrow' => ['de' => 'Morgen', 'fr' => 'Demain', 'it' => 'Domani', 'en' => 'Tomorrow'],
        'hour' => ['de' => 'Stunde', 'fr' => 'Heure', 'it' => 'Ora', 'en' => 'Hour'],
        'home_team' => ['de' => 'Heimteam', 'fr' => 'Équipe à domicile', 'it' => 'Squadra di casa', 'en' => 'Home team'],
        'away_team' => ['de' => 'Gastteam', 'fr' => 'Équipe visiteuse', 'it' => 'Squadra ospite', 'en' => 'Away team'],
        'home' => ['de' => 'Heim', 'fr' => 'Domicile', 'it' => 'Casa', 'en' => 'Home'],
        'away' => ['de' => 'Gast', 'fr' => 'Extérieur', 'it' => 'Ospite', 'en' => 'Away'],
        'date' => ['de' => 'Datum', 'fr' => 'Date', 'it' => 'Data', 'en' => 'Date'],
        'time' => ['de' => 'Uhrzeit', 'fr' => 'Heure', 'it' => 'Ora', 'en' => 'Time'],
        'venue' => ['de' => 'Spielort', 'fr' => 'Lieu', 'it' => 'Luogo', 'en' => 'Venue'],
        'optional' => ['de' => 'optional', 'fr' => 'facultatif', 'it' => 'facoltativo', 'en' => 'optional'],
        'save_changes' => ['de' => 'Ändern und speichern', 'fr' => 'Modifier et enregistrer', 'it' => 'Modifica e salva', 'en' => 'Save changes'],
        'edit_match' => ['de' => 'Spiel ändern', 'fr' => 'Modifier le match', 'it' => 'Modifica partita', 'en' => 'Edit match'],
        'prev_match' => ['de' => 'Vorheriges Spiel', 'fr' => 'Match précédent', 'it' => 'Partita precedente', 'en' => 'Previous match'],
        'next_match' => ['de' => 'Nächstes Spiel', 'fr' => 'Match suivant', 'it' => 'Partita successiva', 'en' => 'Next match'],
        'no_match' => ['de' => 'Noch kein Spiel. Trag eines mit dem Plus ein.', 'fr' => 'Aucun match. Ajoutez-en un avec le plus.', 'it' => 'Nessuna partita. Aggiungine una con il più.', 'en' => 'No match yet. Add one with the plus button.'],
        'photo' => ['de' => 'Foto', 'fr' => 'Photo', 'it' => 'Foto', 'en' => 'Photo'],
        'photos' => ['de' => 'Fotos', 'fr' => 'Photos', 'it' => 'Foto', 'en' => 'Photos'],
        'lineup' => ['de' => 'Aufstellung', 'fr' => 'Composition', 'it' => 'Formazione', 'en' => 'Lineup'],
        'goal' => ['de' => 'Tor', 'fr' => 'But', 'it' => 'Gol', 'en' => 'Goal'],
        'halftime' => ['de' => 'Halbzeit', 'fr' => 'Mi-temps', 'it' => 'Intervallo', 'en' => 'Half-time'],
        'fulltime' => ['de' => 'Endstand', 'fr' => 'Score final', 'it' => 'Risultato finale', 'en' => 'Full time'],
        'halftime_score' => ['de' => 'Halbzeitstand', 'fr' => 'Score à la mi-temps', 'it' => 'Risultato intervallo', 'en' => 'Half-time score'],
        'loading' => ['de' => 'Lädt', 'fr' => 'Chargement', 'it' => 'Caricamento', 'en' => 'Loading'],
        'not_saved' => ['de' => 'Nicht gespeichert.', 'fr' => 'Non enregistré.', 'it' => 'Non salvato.', 'en' => 'Not saved.'],
        'photo_saved' => ['de' => 'Foto in Galerie gespeichert.', 'fr' => 'Photo enregistrée dans la galerie.', 'it' => 'Foto salvata nella galleria.', 'en' => 'Photo saved to the gallery.'],
        'photo_not_saved' => ['de' => 'Foto nicht gespeichert.', 'fr' => 'Photo non enregistrée.', 'it' => 'Foto non salvata.', 'en' => 'Photo not saved.'],
        'templates' => ['de' => 'Vorlagen', 'fr' => 'Modèles', 'it' => 'Modelli', 'en' => 'Templates'],
        'profile' => ['de' => 'Profil', 'fr' => 'Profil', 'it' => 'Profilo', 'en' => 'Profile'],
        'club_profile' => ['de' => 'Vereinsprofil', 'fr' => 'Profil du club', 'it' => 'Profilo del club', 'en' => 'Club profile'],
        'connection' => ['de' => 'Verbindungsadresse', 'fr' => 'Adresse de connexion', 'it' => 'Indirizzo di connessione', 'en' => 'Connection details'],
        'share_details' => ['de' => 'Angaben teilen', 'fr' => 'Partager les données', 'it' => 'Condividi i dati', 'en' => 'Share details'],
        'language' => ['de' => 'Sprache', 'fr' => 'Langue', 'it' => 'Lingua', 'en' => 'Language'],
        'change_password' => ['de' => 'Passwort ändern', 'fr' => 'Changer le mot de passe', 'it' => 'Cambia password', 'en' => 'Change password'],
        'new_password' => ['de' => 'Neues Passwort', 'fr' => 'Nouveau mot de passe', 'it' => 'Nuova password', 'en' => 'New password'],
        'repeat_password' => ['de' => 'Neues Passwort wiederholen', 'fr' => 'Répéter le nouveau mot de passe', 'it' => 'Ripeti la nuova password', 'en' => 'Repeat new password'],
        'player_db' => ['de' => 'Spielerdatenbank', 'fr' => 'Base des joueurs', 'it' => 'Database giocatori', 'en' => 'Player database'],
        'search_player' => ['de' => 'Spieler suchen', 'fr' => 'Rechercher un joueur', 'it' => 'Cerca un giocatore', 'en' => 'Search for a player'],
        'add_player' => ['de' => 'Neuer Spieler hinzufügen', 'fr' => 'Ajouter un nouveau joueur', 'it' => 'Aggiungi un nuovo giocatore', 'en' => 'Add a new player'],
        'player_add' => ['de' => 'Spieler hinzufügen', 'fr' => 'Ajouter le joueur', 'it' => 'Aggiungi giocatore', 'en' => 'Add player'],
        'player_save' => ['de' => 'Spieler speichern', 'fr' => 'Enregistrer le joueur', 'it' => 'Salva giocatore', 'en' => 'Save player'],
        'player_saved' => ['de' => 'Spieler gespeichert.', 'fr' => 'Joueur enregistré.', 'it' => 'Giocatore salvato.', 'en' => 'Player saved.'],
        'edit_player' => ['de' => 'Spieler ändern', 'fr' => 'Modifier le joueur', 'it' => 'Modifica giocatore', 'en' => 'Edit player'],
        'name' => ['de' => 'Name', 'fr' => 'Nom', 'it' => 'Nome', 'en' => 'Name'],
        'shirt_number' => ['de' => 'Trikotnummer', 'fr' => 'Numéro de maillot', 'it' => 'Numero di maglia', 'en' => 'Shirt number'],
        'no_player' => ['de' => 'Kein Spieler gefunden.', 'fr' => 'Aucun joueur trouvé.', 'it' => 'Nessun giocatore trovato.', 'en' => 'No player found.'],
        'players_failed' => ['de' => 'Spieler konnten nicht geladen werden.', 'fr' => 'Les joueurs n’ont pas pu être chargés.', 'it' => 'Impossibile caricare i giocatori.', 'en' => 'Players could not be loaded.'],
        'lut_title' => ['de' => 'Fotofarbdesign', 'fr' => 'Style couleur des photos', 'it' => 'Stile colore delle foto', 'en' => 'Photo colour style'],
        'lut_lead' => ['de' => 'Eine .cube-LUT aus Lightroom oder DaVinci wird auf neue Fotos gelegt, bevor sie in der Galerie erscheinen.', 'fr' => 'Une LUT .cube de Lightroom ou DaVinci est appliquée aux nouvelles photos avant leur apparition dans la galerie.', 'it' => 'Una LUT .cube di Lightroom o DaVinci viene applicata alle nuove foto prima che appaiano in galleria.', 'en' => 'A .cube LUT from Lightroom or DaVinci is applied to new photos before they appear in the gallery.'],
        'lut_saved' => ['de' => 'LUT erfolgreich gespeichert.', 'fr' => 'LUT enregistrée avec succès.', 'it' => 'LUT salvata con successo.', 'en' => 'LUT saved successfully.'],
        'lut_removed' => ['de' => 'LUT entfernt.', 'fr' => 'LUT supprimée.', 'it' => 'LUT rimossa.', 'en' => 'LUT removed.'],
        'lut_active' => ['de' => 'Aktive LUT', 'fr' => 'LUT active', 'it' => 'LUT attiva', 'en' => 'Active LUT'],
        'lut_replace' => ['de' => 'LUT neu hochladen', 'fr' => 'Téléverser une nouvelle LUT', 'it' => 'Carica una nuova LUT', 'en' => 'Upload a new LUT'],
        'lut_file' => ['de' => '.cube Datei hochladen', 'fr' => 'Téléverser un fichier .cube', 'it' => 'Carica un file .cube', 'en' => 'Upload a .cube file'],
        'lut_save' => ['de' => 'LUT speichern', 'fr' => 'Enregistrer la LUT', 'it' => 'Salva LUT', 'en' => 'Save LUT'],
        'lut_remove' => ['de' => 'LUT entfernen', 'fr' => 'Supprimer la LUT', 'it' => 'Rimuovi LUT', 'en' => 'Remove LUT'],
        'club_logo' => ['de' => 'Vereinslogo', 'fr' => 'Logo du club', 'it' => 'Logo del club', 'en' => 'Club logo'],
        'save_club' => ['de' => 'Verein speichern', 'fr' => 'Enregistrer le club', 'it' => 'Salva club', 'en' => 'Save club'],
        'logout' => ['de' => 'Logout', 'fr' => 'Déconnexion', 'it' => 'Esci', 'en' => 'Log out'],
        'delete_account' => ['de' => 'Account löschen', 'fr' => 'Supprimer le compte', 'it' => 'Elimina account', 'en' => 'Delete account'],
        'privacy_link' => ['de' => 'Datenschutz', 'fr' => 'Confidentialité', 'it' => 'Privacy', 'en' => 'Privacy'],
        'terms_link' => ['de' => 'Nutzungsbedingungen', 'fr' => 'Conditions d’utilisation', 'it' => 'Condizioni d’uso', 'en' => 'Terms of use'],
        'privacy_title' => ['de' => 'Datenschutzbestimmungen', 'fr' => 'Politique de confidentialité', 'it' => 'Informativa sulla privacy', 'en' => 'Privacy policy'],
        'terms_title' => ['de' => 'Nutzungsbedingungen', 'fr' => 'Conditions d’utilisation', 'it' => 'Condizioni d’uso', 'en' => 'Terms of use'],
        'legal_stand' => ['de' => 'Stand: 22.12.2026 · MCM', 'fr' => 'État: 22.12.2026 · MCM', 'it' => 'Stato: 22.12.2026 · MCM', 'en' => 'As of: 22.12.2026 · MCM'],
        'help' => ['de' => 'Bei Problemen oder Fragen wende dich an ', 'fr' => 'En cas de problème ou de question, écrivez à ', 'it' => 'In caso di problemi o domande scrivi a ', 'en' => 'If you have a problem or a question, write to '],
        'help_end' => ['de' => '.', 'fr' => '.', 'it' => '.', 'en' => '.'],
        'delete_sure' => ['de' => 'Bist du dir sicher? Alle Daten dieses Accounts werden gelöscht.', 'fr' => 'Êtes-vous sûr ? Toutes les données de ce compte seront supprimées.', 'it' => 'Sei sicuro? Tutti i dati di questo account verranno eliminati.', 'en' => 'Are you sure? All data for this account will be deleted.'],
        'delete_agree' => ['de' => 'Ich willige ein, dass alle Daten gelöscht werden.', 'fr' => 'J’accepte que toutes les données soient supprimées.', 'it' => 'Accetto che tutti i dati vengano eliminati.', 'en' => 'I agree that all data will be deleted.'],
        'delete_final' => ['de' => 'Endgültig löschen', 'fr' => 'Supprimer définitivement', 'it' => 'Elimina definitivamente', 'en' => 'Delete permanently'],
        'pdf_fail' => ['de' => 'Das PDF konnte nicht geteilt werden.', 'fr' => 'Le PDF n’a pas pu être partagé.', 'it' => 'Impossibile condividere il PDF.', 'en' => 'The PDF could not be shared.'],
        'pdf_title' => ['de' => 'MCM Fotograf', 'fr' => 'MCM Photographe', 'it' => 'MCM Fotografo', 'en' => 'MCM Photographer'],
        'templates_title' => ['de' => 'Grafikvorlagen', 'fr' => 'Modèles graphiques', 'it' => 'Modelli grafici', 'en' => 'Graphic templates'],
        'templates_lead' => ['de' => 'Lade das Bild hoch und wähle 9:16, 3:4 oder 1:1. Das Foto lässt sich im Rahmen verschieben, vergrössern und verkleinern. Schrift, Farbe und Textposition stellst du direkt darauf ein.', 'fr' => 'Téléversez l’image et choisissez 9:16, 3:4 ou 1:1. La photo peut être déplacée, agrandie ou réduite dans le cadre. Police, couleur et position du texte se règlent directement dessus.', 'it' => 'Carica l’immagine e scegli 9:16, 3:4 o 1:1. La foto si può spostare, ingrandire e ridurre nel riquadro. Carattere, colore e posizione del testo si impostano direttamente sopra.', 'en' => 'Upload the image and choose 9:16, 3:4 or 1:1. The photo can be moved, enlarged and reduced inside the frame. Font, colour and text position are set directly on it.'],
        'graphic' => ['de' => 'Grafik', 'fr' => 'Graphique', 'it' => 'Grafica', 'en' => 'Graphic'],
        'format' => ['de' => 'Format', 'fr' => 'Format', 'it' => 'Formato', 'en' => 'Format'],
        'no_template' => ['de' => 'Noch keine Vorlage.', 'fr' => 'Aucun modèle pour le moment.', 'it' => 'Nessun modello al momento.', 'en' => 'No template yet.'],
        'image' => ['de' => 'Bild', 'fr' => 'Image', 'it' => 'Immagine', 'en' => 'Image'],
        'font' => ['de' => 'Schrift', 'fr' => 'Police', 'it' => 'Carattere', 'en' => 'Font'],
        'custom_font' => ['de' => 'Eigene Schrift', 'fr' => 'Police perso', 'it' => 'Carattere proprio', 'en' => 'Own font'],
        'upload_font' => ['de' => 'Schrift hochladen', 'fr' => 'Téléverser une police', 'it' => 'Carica carattere', 'en' => 'Upload font'],
        'bold' => ['de' => 'Fett', 'fr' => 'Gras', 'it' => 'Grassetto', 'en' => 'Bold'],
        'italic' => ['de' => 'Kursiv', 'fr' => 'Italique', 'it' => 'Corsivo', 'en' => 'Italic'],
        'underline' => ['de' => 'Unterstrichen', 'fr' => 'Souligné', 'it' => 'Sottolineato', 'en' => 'Underline'],
        'uppercase' => ['de' => 'Grossbuchstaben', 'fr' => 'Majuscules', 'it' => 'Maiuscolo', 'en' => 'Uppercase'],
        'align_left' => ['de' => 'Links', 'fr' => 'Gauche', 'it' => 'Sinistra', 'en' => 'Left'],
        'align_center' => ['de' => 'Mitte', 'fr' => 'Centre', 'it' => 'Centro', 'en' => 'Center'],
        'align_right' => ['de' => 'Rechts', 'fr' => 'Droite', 'it' => 'Destra', 'en' => 'Right'],
        'font_type' => ['de' => 'Bitte TTF, OTF, WOFF oder WOFF2 hochladen.', 'fr' => 'Veuillez téléverser un fichier TTF, OTF, WOFF ou WOFF2.', 'it' => 'Carica un file TTF, OTF, WOFF o WOFF2.', 'en' => 'Please upload a TTF, OTF, WOFF or WOFF2 file.'],
        'font_too_big' => ['de' => 'Die Schrift darf höchstens 2 MB gross sein.', 'fr' => 'La police ne doit pas dépasser 2 Mo.', 'it' => 'Il carattere può essere al massimo di 2 MB.', 'en' => 'The font may be at most 2 MB.'],
        'font_upload_fail' => ['de' => 'Die Schrift konnte nicht hochgeladen werden.', 'fr' => 'La police n’a pas pu être téléversée.', 'it' => 'Impossibile caricare il carattere.', 'en' => 'The font could not be uploaded.'],
        'color' => ['de' => 'Farbe', 'fr' => 'Couleur', 'it' => 'Colore', 'en' => 'Colour'],
        'size' => ['de' => 'Grösse', 'fr' => 'Taille', 'it' => 'Dimensione', 'en' => 'Size'],
        'width' => ['de' => 'Breite', 'fr' => 'Largeur', 'it' => 'Larghezza', 'en' => 'Width'],
        'height' => ['de' => 'Höhe', 'fr' => 'Hauteur', 'it' => 'Altezza', 'en' => 'Height'],
        'show_number' => ['de' => 'Nummer beim Spieler', 'fr' => 'Numéro avec le joueur', 'it' => 'Numero con il giocatore', 'en' => 'Number with the player'],
        'with_hash' => ['de' => 'mit #', 'fr' => 'avec #', 'it' => 'con #', 'en' => 'with #'],
        'without_hash' => ['de' => 'ohne #', 'fr' => 'sans #', 'it' => 'senza #', 'en' => 'without #'],
        'template_help' => ['de' => 'Ziehen auf dem Foto verschiebt das Bild. Ziehen auf dem Text verschiebt die Schrift. Der Regler, das Mausrad oder zwei Finger ändern die Bildgrösse. Das Bild bleibt im Rahmen.', 'fr' => 'Glisser sur la photo déplace l’image. Glisser sur le texte déplace la police. Le curseur, la molette ou deux doigts changent la taille de l’image. L’image reste dans le cadre.', 'it' => 'Trascinare sulla foto sposta l’immagine. Trascinare sul testo sposta il carattere. Il cursore, la rotella o due dita cambiano la dimensione. L’immagine resta nel riquadro.', 'en' => 'Dragging on the photo moves the image. Dragging on the text moves the lettering. The slider, mouse wheel or two fingers change the image size. The image stays inside the frame.'],
        'missing_template' => ['de' => 'Für diese Grafik ist noch keine Vorlage hinterlegt.', 'fr' => 'Aucun modèle n’est encore enregistré pour ce graphique.', 'it' => 'Per questa grafica non è ancora stato salvato un modello.', 'en' => 'No template has been saved for this graphic yet.'],
        'upload_template' => ['de' => 'Vorlage hochladen', 'fr' => 'Téléverser un modèle', 'it' => 'Carica modello', 'en' => 'Upload template'],
        'test_image' => ['de' => 'Testbild hochladen', 'fr' => 'Téléverser une image test', 'it' => 'Carica un’immagine di prova', 'en' => 'Upload a test image'],
        'test_image_remove' => ['de' => 'Testbild löschen', 'fr' => 'Supprimer l’image test', 'it' => 'Elimina l’immagine di prova', 'en' => 'Remove test image'],
        'starting_eleven' => ['de' => 'Startelf', 'fr' => 'Onze de départ', 'it' => 'Titolari', 'en' => 'Starting eleven'],
        'substitutes' => ['de' => 'Auswechselspieler', 'fr' => 'Remplaçants', 'it' => 'Riserve', 'en' => 'Substitutes'],
        'player_n' => ['de' => 'Spieler {n}', 'fr' => 'Joueur {n}', 'it' => 'Giocatore {n}', 'en' => 'Player {n}'],
        'sub_n' => ['de' => 'Auswechsel {n}', 'fr' => 'Remplaçant {n}', 'it' => 'Riserva {n}', 'en' => 'Substitute {n}'],
        'save_to_photos' => ['de' => 'In Fotos sichern', 'fr' => 'Enregistrer dans les photos', 'it' => 'Salva nelle foto', 'en' => 'Save to photos'],
        'scorer' => ['de' => 'Torschütze', 'fr' => 'Buteur', 'it' => 'Marcatore', 'en' => 'Scorer'],
        'minute' => ['de' => 'Minute', 'fr' => 'Minute', 'it' => 'Minuto', 'en' => 'Minute'],
        'goal_part_score' => ['de' => 'Spielstand', 'fr' => 'Score', 'it' => 'Risultato', 'en' => 'Score'],
        'goal_part_player' => ['de' => 'Spieler', 'fr' => 'Joueur', 'it' => 'Giocatore', 'en' => 'Player'],
        'goal_part_minute' => ['de' => 'Spielminute', 'fr' => 'Minute de jeu', 'it' => 'Minuto di gioco', 'en' => 'Match minute'],
        'score_part_scorers' => ['de' => 'Torschützen', 'fr' => 'Buteurs', 'it' => 'Marcatori', 'en' => 'Scorers'],
        'lineup_part_number' => ['de' => 'Spielernummer', 'fr' => 'Numéro', 'it' => 'Numero', 'en' => 'Number'],
        'lineup_part_name' => ['de' => 'Spielername', 'fr' => 'Nom', 'it' => 'Nome', 'en' => 'Name'],
        'lineup_part_captain' => ['de' => 'Kapitän', 'fr' => 'Capitaine', 'it' => 'Capitano', 'en' => 'Captain'],
        'lineup_part_sub_number' => ['de' => 'Ausw. Nummer', 'fr' => 'N° rempl.', 'it' => 'N. riserva', 'en' => 'Sub number'],
        'lineup_part_sub_name' => ['de' => 'Ausw. Name', 'fr' => 'Nom rempl.', 'it' => 'Nome riserva', 'en' => 'Sub name'],
        'lineup_part_sub_captain' => ['de' => 'Ausw. Kapitän', 'fr' => 'Cap. rempl.', 'it' => 'Cap. riserva', 'en' => 'Sub captain'],
        'different_subs' => ['de' => 'Auswechselspieler anders', 'fr' => 'Remplaçants différents', 'it' => 'Riserve diverse', 'en' => 'Different substitutes'],
        'sample_sub_1' => ['de' => 'Ersatz Eins', 'fr' => 'Remplaçant Un', 'it' => 'Riserva Uno', 'en' => 'Sub One'],
        'sample_sub_2' => ['de' => 'Ersatz Zwei', 'fr' => 'Remplaçant Deux', 'it' => 'Riserva Due', 'en' => 'Sub Two'],
        'captain_mark' => ['de' => 'Kapitän', 'fr' => 'Capitaine', 'it' => 'Capitano', 'en' => 'Captain'],
        'gallery' => ['de' => 'Fotogallery', 'fr' => 'Galerie photo', 'it' => 'Galleria foto', 'en' => 'Photo gallery'],
        'live' => ['de' => 'Live', 'fr' => 'Live', 'it' => 'Live', 'en' => 'Live'],
        'no_photos' => ['de' => 'Noch keine Bilder vorhanden.', 'fr' => 'Aucune image pour le moment.', 'it' => 'Nessuna immagine al momento.', 'en' => 'No photos yet.'],
        'no_match_photos' => ['de' => 'Noch keine Bilder von diesem Spiel.', 'fr' => 'Aucune image de ce match pour le moment.', 'it' => 'Nessuna immagine di questa partita al momento.', 'en' => 'No photos from this match yet.'],
        'photos_lead' => ['de' => 'Neue Kamera-Bilder erscheinen hier automatisch. Oder direkt mit dem Handy aufnehmen.', 'fr' => 'Les nouvelles photos de l’appareil apparaissent ici automatiquement. Ou prenez-en une directement avec le téléphone.', 'it' => 'Le nuove foto della fotocamera appaiono qui automaticamente. Oppure scattane una direttamente con il telefono.', 'en' => 'New camera photos appear here automatically. Or take one directly with the phone.'],
        'take_photo' => ['de' => 'Foto aufnehmen', 'fr' => 'Prendre une photo', 'it' => 'Scatta una foto', 'en' => 'Take a photo'],
        'upload' => ['de' => 'Hochladen', 'fr' => 'Téléverser', 'it' => 'Carica', 'en' => 'Upload'],
        'choose_photo' => ['de' => 'Foto wählen', 'fr' => 'Choisir une photo', 'it' => 'Scegli una foto', 'en' => 'Choose a photo'],
        'player_photo_hint' => ['de' => 'Am besten 1000 × 1000 Pixel, mindestens 480 × 480 Pixel. Das Gesicht mittig halten, damit es gut dargestellt wird.', 'fr' => 'Idéal: 1000 × 1000 pixels, au moins 480 × 480 pixels. Garder le visage au centre pour qu’il soit bien visible.', 'it' => 'Ideale: 1000 × 1000 pixel, almeno 480 × 480 pixel. Tenere il volto al centro, così resta ben visibile.', 'en' => 'Best at 1000 × 1000 pixels, at least 480 × 480 pixels. Keep the face centered so it shows well.'],
        'choose_new_photo' => ['de' => 'Wähle ein neues Foto aus', 'fr' => 'Choisissez une nouvelle photo', 'it' => 'Scegli una nuova foto', 'en' => 'Choose a new photo'],
        'upload_new_file' => ['de' => 'Neue Datei hochladen', 'fr' => 'Téléverser un nouveau fichier', 'it' => 'Carica un nuovo file', 'en' => 'Upload a new file'],
        'zoom' => ['de' => 'Zoom', 'fr' => 'Zoom', 'it' => 'Zoom', 'en' => 'Zoom'],
        'move_photo' => ['de' => 'Bild verschieben. Mit dem Regler zoomen.', 'fr' => 'Déplacer l’image. Zoomer avec le curseur.', 'it' => 'Sposta l’immagine. Usa il cursore per lo zoom.', 'en' => 'Move the photo. Zoom with the slider.'],
        'match_photos_lead' => ['de' => 'Nur Bilder von diesem Spiel. Aufnahmen von 2 Stunden vor dem Anpfiff bis 4 Stunden danach erscheinen hier von selbst.', 'fr' => 'Uniquement les images de ce match. Les prises de 2 heures avant le coup d’envoi jusqu’à 4 heures après apparaissent ici automatiquement.', 'it' => 'Solo le immagini di questa partita. Gli scatti da 2 ore prima del calcio d’inizio fino a 4 ore dopo appaiono qui automaticamente.', 'en' => 'Only photos from this match. Shots from 2 hours before kickoff until 4 hours after appear here automatically.'],
        'or_phone' => ['de' => 'Oder mit dem Handy aufnehmen', 'fr' => 'Ou prendre avec le téléphone', 'it' => 'Oppure scatta con il telefono', 'en' => 'Or take one with the phone'],
        'choose_date' => ['de' => 'Datum wählen', 'fr' => 'Choisir une date', 'it' => 'Scegli una data', 'en' => 'Choose a date'],
        'choose_time' => ['de' => 'Uhrzeit wählen', 'fr' => 'Choisir une heure', 'it' => 'Scegli un’ora', 'en' => 'Choose a time'],
        'prev_month' => ['de' => 'Vorheriger Monat', 'fr' => 'Mois précédent', 'it' => 'Mese precedente', 'en' => 'Previous month'],
        'next_month' => ['de' => 'Nächster Monat', 'fr' => 'Mois suivant', 'it' => 'Mese successivo', 'en' => 'Next month'],
        'confirm_delete_match' => ['de' => 'Dieses Spiel löschen?', 'fr' => 'Supprimer ce match ?', 'it' => 'Eliminare questa partita?', 'en' => 'Delete this match?'],
        'sample_player_1' => ['de' => 'Spieler Eins', 'fr' => 'Joueur Un', 'it' => 'Giocatore Uno', 'en' => 'Player One'],
        'sample_player_2' => ['de' => 'Spieler Zwei', 'fr' => 'Joueur Deux', 'it' => 'Giocatore Due', 'en' => 'Player Two'],
        'sample_player_3' => ['de' => 'Spieler Drei', 'fr' => 'Joueur Trois', 'it' => 'Giocatore Tre', 'en' => 'Player Three'],
        'sample_player' => ['de' => 'Spieler', 'fr' => 'Joueur', 'it' => 'Giocatore', 'en' => 'Player'],
        'badge_half' => ['de' => 'HALBZEIT', 'fr' => 'MI-TEMPS', 'it' => 'INTERVALLO', 'en' => 'HALF-TIME'],
        'badge_final' => ['de' => 'ENDSTAND', 'fr' => 'SCORE FINAL', 'it' => 'RISULTATO', 'en' => 'FULL TIME'],
        'server' => ['de' => 'Server', 'fr' => 'Serveur', 'it' => 'Server', 'en' => 'Server'],
        'port' => ['de' => 'Port', 'fr' => 'Port', 'it' => 'Porta', 'en' => 'Port'],
        'secure' => ['de' => 'Secure Protocol', 'fr' => 'Protocole sécurisé', 'it' => 'Protocollo sicuro', 'en' => 'Secure protocol'],
        'off' => ['de' => 'Aus', 'fr' => 'Désactivé', 'it' => 'Disattivato', 'en' => 'Off'],
        'username' => ['de' => 'Benutzer', 'fr' => 'Utilisateur', 'it' => 'Utente', 'en' => 'Username'],
        'folder' => ['de' => 'Ordner', 'fr' => 'Dossier', 'it' => 'Cartella', 'en' => 'Folder'],
        'folder_value' => ['de' => '/ (oder leer lassen)', 'fr' => '/ (ou laisser vide)', 'it' => '/ (oppure lasciare vuoto)', 'en' => '/ (or leave empty)'],
        'file_format' => ['de' => 'Dateiformat', 'fr' => 'Format de fichier', 'it' => 'Formato file', 'en' => 'File format'],
        'note' => ['de' => 'Hinweis', 'fr' => 'Remarque', 'it' => 'Nota', 'en' => 'Note'],
        'no_camera' => ['de' => 'Für diesen Verein ist noch kein eigener Kamerazugang eingerichtet.', 'fr' => 'Aucun accès caméra propre n’est encore configuré pour ce club.', 'it' => 'Per questo club non è ancora stato configurato un accesso fotocamera.', 'en' => 'No dedicated camera access has been set up for this club yet.'],
        'photographer_access' => ['de' => 'Fotografenzugang', 'fr' => 'Accès photographe', 'it' => 'Accesso fotografo', 'en' => 'Photographer access'],
        'form_again' => ['de' => 'Bitte das Formular erneut senden.', 'fr' => 'Veuillez renvoyer le formulaire.', 'it' => 'Invia di nuovo il modulo.', 'en' => 'Please submit the form again.'],
        'password_twice' => ['de' => 'Bitte das neue Passwort zweimal eingeben.', 'fr' => 'Veuillez saisir le nouveau mot de passe deux fois.', 'it' => 'Inserisci due volte la nuova password.', 'en' => 'Please enter the new password twice.'],
        'password_short' => ['de' => 'Das neue Passwort braucht mindestens 8 Zeichen.', 'fr' => 'Le nouveau mot de passe doit contenir au moins 8 caractères.', 'it' => 'La nuova password deve avere almeno 8 caratteri.', 'en' => 'The new password needs at least 8 characters.'],
        'password_mismatch' => ['de' => 'Die beiden Passwörter stimmen nicht überein.', 'fr' => 'Les deux mots de passe ne correspondent pas.', 'it' => 'Le due password non coincidono.', 'en' => 'The two passwords do not match.'],
        'club_missing_name' => ['de' => 'Der Vereinsname fehlt.', 'fr' => 'Le nom du club manque.', 'it' => 'Manca il nome del club.', 'en' => 'The club name is missing.'],
        'match_edit_denied' => ['de' => 'Dieses Spiel kannst du nicht ändern.', 'fr' => 'Vous ne pouvez pas modifier ce match.', 'it' => 'Non puoi modificare questa partita.', 'en' => 'You cannot edit this match.'],
        'match_delete_denied' => ['de' => 'Dieses Spiel kannst du nicht löschen.', 'fr' => 'Vous ne pouvez pas supprimer ce match.', 'it' => 'Non puoi eliminare questa partita.', 'en' => 'You cannot delete this match.'],
        'club_first' => ['de' => 'Zuerst im Profil den Verein eintragen.', 'fr' => 'Indiquez d’abord le club dans le profil.', 'it' => 'Inserisci prima il club nel profilo.', 'en' => 'Enter the club in the profile first.'],
        'pick_teams' => ['de' => 'Heimteam und Gastteam auswählen.', 'fr' => 'Choisissez l’équipe à domicile et l’équipe visiteuse.', 'it' => 'Scegli la squadra di casa e la squadra ospite.', 'en' => 'Choose the home team and the away team.'],
        'teams_differ' => ['de' => 'Heim und Gast müssen zwei verschiedene Vereine sein.', 'fr' => 'Le domicile et l’extérieur doivent être deux clubs différents.', 'it' => 'Casa e ospite devono essere due club diversi.', 'en' => 'Home and away must be two different clubs.'],
        'club_must_play' => ['de' => 'Dein Verein muss als Heim- oder Gastteam dabei sein.', 'fr' => 'Votre club doit être l’équipe à domicile ou visiteuse.', 'it' => 'Il tuo club deve essere la squadra di casa o ospite.', 'en' => 'Your club must be the home or away team.'],
        'need_datetime' => ['de' => 'Datum und Uhrzeit brauchen wir.', 'fr' => 'La date et l’heure sont nécessaires.', 'it' => 'Servono data e ora.', 'en' => 'Date and time are required.'],
        'match_too_long' => ['de' => 'Die Begegnung ist zu lang.', 'fr' => 'Le nom du match est trop long.', 'it' => 'Il nome della partita è troppo lungo.', 'en' => 'The match name is too long.'],
        'club_missing' => ['de' => 'Der Verein fehlt.', 'fr' => 'Le club manque.', 'it' => 'Manca il club.', 'en' => 'The club is missing.'],
        'player_name_missing' => ['de' => 'Der Spielername fehlt.', 'fr' => 'Le nom du joueur manque.', 'it' => 'Manca il nome del giocatore.', 'en' => 'The player name is missing.'],
        'shirt_range' => ['de' => 'Die Trikotnummer muss zwischen 1 und 99 liegen.', 'fr' => 'Le numéro de maillot doit être compris entre 1 et 99.', 'it' => 'Il numero di maglia deve essere tra 1 e 99.', 'en' => 'The shirt number must be between 1 and 99.'],
        'player_save_fail' => ['de' => 'Der Spieler konnte nicht gespeichert werden.', 'fr' => 'Le joueur n’a pas pu être enregistré.', 'it' => 'Impossibile salvare il giocatore.', 'en' => 'The player could not be saved.'],
        'player_missing' => ['de' => 'Der Spieler wurde nicht gefunden.', 'fr' => 'Le joueur est introuvable.', 'it' => 'Giocatore non trovato.', 'en' => 'The player was not found.'],
        'photo_missing' => ['de' => 'Bitte ein Foto auswählen.', 'fr' => 'Veuillez choisir une photo.', 'it' => 'Scegli una foto.', 'en' => 'Please choose a photo.'],
        'photo_choose' => ['de' => 'Bitte ein Foto wählen.', 'fr' => 'Veuillez choisir une photo.', 'it' => 'Scegli una foto.', 'en' => 'Please choose a photo.'],
        'photo_save_fail' => ['de' => 'Das Foto konnte nicht gespeichert werden.', 'fr' => 'La photo n’a pas pu être enregistrée.', 'it' => 'Impossibile salvare la foto.', 'en' => 'The photo could not be saved.'],
        'photo_too_big' => ['de' => 'Das Foto darf höchstens 5 MB gross sein.', 'fr' => 'La photo ne doit pas dépasser 5 Mo.', 'it' => 'La foto può essere al massimo di 5 MB.', 'en' => 'The photo may be at most 5 MB.'],
        'photo_type' => ['de' => 'Bitte ein Foto als JPEG, PNG oder WebP hochladen.', 'fr' => 'Veuillez téléverser une photo JPEG, PNG ou WebP.', 'it' => 'Carica una foto JPEG, PNG o WebP.', 'en' => 'Please upload a JPEG, PNG or WebP photo.'],
        'upload_fail' => ['de' => 'Upload hat nicht geklappt.', 'fr' => 'Le téléversement a échoué.', 'it' => 'Caricamento non riuscito.', 'en' => 'Upload failed.'],
        'jpg_png' => ['de' => 'Nur JPG oder PNG.', 'fr' => 'Uniquement JPG ou PNG.', 'it' => 'Solo JPG o PNG.', 'en' => 'JPG or PNG only.'],
        'photo_resend' => ['de' => 'Bitte das Foto erneut senden.', 'fr' => 'Veuillez renvoyer la photo.', 'it' => 'Invia di nuovo la foto.', 'en' => 'Please send the photo again.'],
        'graphic_resend' => ['de' => 'Bitte die Grafik erneut senden.', 'fr' => 'Veuillez renvoyer le graphique.', 'it' => 'Invia di nuovo la grafica.', 'en' => 'Please send the graphic again.'],
        'template_missing' => ['de' => 'Diese Vorlage gibt es nicht.', 'fr' => 'Ce modèle n’existe pas.', 'it' => 'Questo modello non esiste.', 'en' => 'This template does not exist.'],
        'font_missing' => ['de' => 'Diese Schrift gibt es nicht.', 'fr' => 'Cette police n’existe pas.', 'it' => 'Questo carattere non esiste.', 'en' => 'This font does not exist.'],
        'color_missing' => ['de' => 'Bitte eine Farbe wählen.', 'fr' => 'Veuillez choisir une couleur.', 'it' => 'Scegli un colore.', 'en' => 'Please choose a colour.'],
        'size_range' => ['de' => 'Die Grösse muss zwischen 16 und 200 liegen.', 'fr' => 'La taille doit être comprise entre 16 et 200.', 'it' => 'La dimensione deve essere tra 16 e 200.', 'en' => 'The size must be between 16 and 200.'],
        'font_save_fail' => ['de' => 'Die Schrift konnte nicht gespeichert werden.', 'fr' => 'La police n’a pas pu être enregistrée.', 'it' => 'Impossibile salvare il carattere.', 'en' => 'The font could not be saved.'],
        'logo_fail' => ['de' => 'Das Logo hat nicht geklappt.', 'fr' => 'Le logo n’a pas fonctionné.', 'it' => 'Il logo non è riuscito.', 'en' => 'The logo did not work.'],
        'logo_type' => ['de' => 'Das Logo braucht JPG, PNG oder WebP.', 'fr' => 'Le logo doit être en JPG, PNG ou WebP.', 'it' => 'Il logo deve essere JPG, PNG o WebP.', 'en' => 'The logo needs JPG, PNG or WebP.'],
        'lut_choose' => ['de' => 'Bitte eine LUT-Datei wählen.', 'fr' => 'Veuillez choisir un fichier LUT.', 'it' => 'Scegli un file LUT.', 'en' => 'Please choose a LUT file.'],
        'lut_too_big' => ['de' => 'Die LUT darf höchstens 50 MB gross sein.', 'fr' => 'La LUT ne doit pas dépasser 50 Mo.', 'it' => 'La LUT può essere al massimo di 50 MB.', 'en' => 'The LUT may be at most 50 MB.'],
        'lut_type' => ['de' => 'Bitte eine .cube-Datei aus Lightroom oder DaVinci hochladen.', 'fr' => 'Veuillez téléverser un fichier .cube de Lightroom ou DaVinci.', 'it' => 'Carica un file .cube di Lightroom o DaVinci.', 'en' => 'Please upload a .cube file from Lightroom or DaVinci.'],
        'lut_read_fail' => ['de' => 'Die LUT-Datei konnte nicht gelesen werden.', 'fr' => 'Le fichier LUT n’a pas pu être lu.', 'it' => 'Impossibile leggere il file LUT.', 'en' => 'The LUT file could not be read.'],
        'lut_save_fail' => ['de' => 'Die LUT konnte nicht gespeichert werden.', 'fr' => 'La LUT n’a pas pu être enregistrée.', 'it' => 'Impossibile salvare la LUT.', 'en' => 'The LUT could not be saved.'],
        'month_1' => ['de' => 'Januar', 'fr' => 'Janvier', 'it' => 'Gennaio', 'en' => 'January'],
        'month_2' => ['de' => 'Februar', 'fr' => 'Février', 'it' => 'Febbraio', 'en' => 'February'],
        'month_3' => ['de' => 'März', 'fr' => 'Mars', 'it' => 'Marzo', 'en' => 'March'],
        'month_4' => ['de' => 'April', 'fr' => 'Avril', 'it' => 'Aprile', 'en' => 'April'],
        'month_5' => ['de' => 'Mai', 'fr' => 'Mai', 'it' => 'Maggio', 'en' => 'May'],
        'month_6' => ['de' => 'Juni', 'fr' => 'Juin', 'it' => 'Giugno', 'en' => 'June'],
        'month_7' => ['de' => 'Juli', 'fr' => 'Juillet', 'it' => 'Luglio', 'en' => 'July'],
        'month_8' => ['de' => 'August', 'fr' => 'Août', 'it' => 'Agosto', 'en' => 'August'],
        'month_9' => ['de' => 'September', 'fr' => 'Septembre', 'it' => 'Settembre', 'en' => 'September'],
        'month_10' => ['de' => 'Oktober', 'fr' => 'Octobre', 'it' => 'Ottobre', 'en' => 'October'],
        'month_11' => ['de' => 'November', 'fr' => 'Novembre', 'it' => 'Novembre', 'en' => 'November'],
        'month_12' => ['de' => 'Dezember', 'fr' => 'Décembre', 'it' => 'Dicembre', 'en' => 'December'],
        'wd_mo' => ['de' => 'Mo', 'fr' => 'Lu', 'it' => 'Lu', 'en' => 'Mo'],
        'wd_tu' => ['de' => 'Di', 'fr' => 'Ma', 'it' => 'Ma', 'en' => 'Tu'],
        'wd_we' => ['de' => 'Mi', 'fr' => 'Me', 'it' => 'Me', 'en' => 'We'],
        'wd_th' => ['de' => 'Do', 'fr' => 'Je', 'it' => 'Gi', 'en' => 'Th'],
        'wd_fr' => ['de' => 'Fr', 'fr' => 'Ve', 'it' => 'Ve', 'en' => 'Fr'],
        'wd_sa' => ['de' => 'Sa', 'fr' => 'Sa', 'it' => 'Sa', 'en' => 'Sa'],
        'wd_su' => ['de' => 'So', 'fr' => 'Di', 'it' => 'Do', 'en' => 'Su'],
        'day_su' => ['de' => 'Sonntag', 'fr' => 'Dimanche', 'it' => 'Domenica', 'en' => 'Sunday'],
        'day_mo' => ['de' => 'Montag', 'fr' => 'Lundi', 'it' => 'Lunedì', 'en' => 'Monday'],
        'day_tu' => ['de' => 'Dienstag', 'fr' => 'Mardi', 'it' => 'Martedì', 'en' => 'Tuesday'],
        'day_we' => ['de' => 'Mittwoch', 'fr' => 'Mercredi', 'it' => 'Mercoledì', 'en' => 'Wednesday'],
        'day_th' => ['de' => 'Donnerstag', 'fr' => 'Jeudi', 'it' => 'Giovedì', 'en' => 'Thursday'],
        'day_fr' => ['de' => 'Freitag', 'fr' => 'Vendredi', 'it' => 'Venerdì', 'en' => 'Friday'],
        'day_sa' => ['de' => 'Samstag', 'fr' => 'Samedi', 'it' => 'Sabato', 'en' => 'Saturday'],
        'mon_short_1' => ['de' => 'Jan', 'fr' => 'Jan', 'it' => 'Gen', 'en' => 'Jan'],
        'mon_short_2' => ['de' => 'Feb', 'fr' => 'Fév', 'it' => 'Feb', 'en' => 'Feb'],
        'mon_short_3' => ['de' => 'Mär', 'fr' => 'Mar', 'it' => 'Mar', 'en' => 'Mar'],
        'mon_short_4' => ['de' => 'Apr', 'fr' => 'Avr', 'it' => 'Apr', 'en' => 'Apr'],
        'mon_short_5' => ['de' => 'Mai', 'fr' => 'Mai', 'it' => 'Mag', 'en' => 'May'],
        'mon_short_6' => ['de' => 'Jun', 'fr' => 'Juin', 'it' => 'Giu', 'en' => 'Jun'],
        'mon_short_7' => ['de' => 'Jul', 'fr' => 'Juil', 'it' => 'Lug', 'en' => 'Jul'],
        'mon_short_8' => ['de' => 'Aug', 'fr' => 'Aoû', 'it' => 'Ago', 'en' => 'Aug'],
        'mon_short_9' => ['de' => 'Sep', 'fr' => 'Sep', 'it' => 'Set', 'en' => 'Sep'],
        'mon_short_10' => ['de' => 'Okt', 'fr' => 'Oct', 'it' => 'Ott', 'en' => 'Oct'],
        'mon_short_11' => ['de' => 'Nov', 'fr' => 'Nov', 'it' => 'Nov', 'en' => 'Nov'],
        'mon_short_12' => ['de' => 'Dez', 'fr' => 'Déc', 'it' => 'Dic', 'en' => 'Dec'],
    ];

    return $catalog;
}

function t(string $key, array $replace = []): string
{
    $catalog = i18n_catalog();
    $lang = current_lang();
    $text = $catalog[$key][$lang] ?? $catalog[$key]['de'] ?? $key;
    foreach ($replace as $name => $value) {
        $text = str_replace('{' . $name . '}', (string) $value, $text);
    }

    return $text;
}

function i18n_js(): array
{
    $keys = [
        'calendar', 'new_match', 'save', 'save_changes', 'choose_club', 'search_club', 'no_club',
        'edit_match', 'prev_match', 'next_match', 'no_match', 'photo', 'lineup', 'goal', 'halftime',
        'fulltime', 'loading', 'saved', 'not_saved', 'upload_fail', 'club_must_play', 'confirm_delete_match',
        'search_player', 'no_player', 'players_failed', 'edit_player', 'player_save', 'player_add',
        'add_player', 'choose_photo', 'choose_new_photo', 'upload_new_file', 'choose_date', 'choose_time', 'prev_month', 'next_month', 'today', 'tomorrow', 'hour', 'minute',
        'month_1', 'month_2', 'month_3', 'month_4', 'month_5', 'month_6', 'month_7', 'month_8',
        'month_9', 'month_10', 'month_11', 'month_12',
        'wd_mo', 'wd_tu', 'wd_we', 'wd_th', 'wd_fr', 'wd_sa', 'wd_su',
        'day_su', 'day_mo', 'day_tu', 'day_we', 'day_th', 'day_fr', 'day_sa',
        'pdf_fail', 'pdf_title',
    ];
    $out = [];
    foreach ($keys as $key) {
        $out[$key] = t($key);
    }

    return $out;
}

function i18n_script(): string
{
    return '<script>window.MCM_LANG=' . json_encode(current_lang()) . ';window.MCM_I18N=' . json_encode(i18n_js(), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) . ';</script>';
}
