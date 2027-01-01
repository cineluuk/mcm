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
    if (!function_exists('mcm_club_language_saved')) {
        require_once __DIR__ . '/db.php';
    }
    $team = swiss_team((string) $club);
    $slug = is_array($team) ? (string) ($team['slug'] ?? '') : club_ref((string) $club);
    $saved = $slug !== '' ? mcm_club_language_saved($slug) : null;
    if (is_string($saved)) {
        return $saved;
    }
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
        'search_venue' => ['de' => 'Spielort suchen', 'fr' => 'Rechercher un lieu', 'it' => 'Cerca un luogo', 'en' => 'Search for a venue'],
        'no_venue' => ['de' => 'Kein Spielort gefunden.', 'fr' => 'Aucun lieu trouvé.', 'it' => 'Nessun luogo trovato.', 'en' => 'No venue found.'],
        'optional' => ['de' => 'optional', 'fr' => 'facultatif', 'it' => 'facoltativo', 'en' => 'optional'],
        'save_changes' => ['de' => 'Ändern und speichern', 'fr' => 'Modifier et enregistrer', 'it' => 'Modifica e salva', 'en' => 'Save changes'],
        'edit_match' => ['de' => 'Spiel ändern', 'fr' => 'Modifier le match', 'it' => 'Modifica partita', 'en' => 'Edit match'],
        'prev_match' => ['de' => 'Vorheriges Spiel', 'fr' => 'Match précédent', 'it' => 'Partita precedente', 'en' => 'Previous match'],
        'next_match' => ['de' => 'Nächstes Spiel', 'fr' => 'Match suivant', 'it' => 'Partita successiva', 'en' => 'Next match'],
        'no_match' => ['de' => 'Noch kein Spiel. Trag eines mit dem Plus ein.', 'fr' => 'Aucun match. Ajoutez-en un avec le plus.', 'it' => 'Nessuna partita. Aggiungine una con il più.', 'en' => 'No match yet. Add one with the plus button.'],
        'photo' => ['de' => 'Foto', 'fr' => 'Photo', 'it' => 'Foto', 'en' => 'Photo'],
        'photos' => ['de' => 'Fotos', 'fr' => 'Photos', 'it' => 'Foto', 'en' => 'Photos'],
        'lineup' => ['de' => 'Aufstellung', 'fr' => 'Composition', 'it' => 'Formazione', 'en' => 'Lineup'],
        'lineup_title_default' => ['de' => 'Starting XI', 'fr' => 'Starting XI', 'it' => 'Starting XI', 'en' => 'Starting XI'],
        'goal' => ['de' => 'Tor', 'fr' => 'But', 'it' => 'Gol', 'en' => 'Goal'],
        'goal_title_default' => ['de' => 'TOOOR!', 'fr' => 'TOOOR!', 'it' => 'TOOOR!', 'en' => 'TOOOR!'],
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
        'current_password' => ['de' => 'Aktuelles Passwort', 'fr' => 'Mot de passe actuel', 'it' => 'Password attuale', 'en' => 'Current password'],
        'new_password' => ['de' => 'Neues Passwort', 'fr' => 'Nouveau mot de passe', 'it' => 'Nuova password', 'en' => 'New password'],
        'repeat_password' => ['de' => 'Neues Passwort wiederholen', 'fr' => 'Répéter le nouveau mot de passe', 'it' => 'Ripeti la nuova password', 'en' => 'Repeat new password'],
        'password_show' => ['de' => 'Passwort anzeigen', 'fr' => 'Afficher le mot de passe', 'it' => 'Mostra la password', 'en' => 'Show password'],
        'password_hide' => ['de' => 'Passwort verbergen', 'fr' => 'Masquer le mot de passe', 'it' => 'Nascondi la password', 'en' => 'Hide password'],
        'player_db' => ['de' => 'Spielerdatenbank', 'fr' => 'Base des joueurs', 'it' => 'Database giocatori', 'en' => 'Player database'],
        'search_player' => ['de' => 'Spieler suchen', 'fr' => 'Rechercher un joueur', 'it' => 'Cerca un giocatore', 'en' => 'Search for a player'],
        'clear_player' => ['de' => 'Spieler entfernen', 'fr' => 'Retirer le joueur', 'it' => 'Rimuovi il giocatore', 'en' => 'Remove player'],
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
        'lut_active' => ['de' => 'Aktiver LUT: {name}', 'fr' => 'LUT active : {name}', 'it' => 'LUT attiva: {name}', 'en' => 'Active LUT: {name}'],
        'lut_replace' => ['de' => 'LUT neu hochladen', 'fr' => 'Téléverser une nouvelle LUT', 'it' => 'Carica una nuova LUT', 'en' => 'Upload a new LUT'],
        'lut_file' => ['de' => '.cube Datei hochladen', 'fr' => 'Téléverser un fichier .cube', 'it' => 'Carica un file .cube', 'en' => 'Upload a .cube file'],
        'lut_save' => ['de' => 'LUT speichern', 'fr' => 'Enregistrer la LUT', 'it' => 'Salva LUT', 'en' => 'Save LUT'],
        'lut_remove' => ['de' => 'LUT entfernen', 'fr' => 'Supprimer la LUT', 'it' => 'Rimuovi LUT', 'en' => 'Remove LUT'],
        'club_logo' => ['de' => 'Vereinslogo', 'fr' => 'Logo du club', 'it' => 'Logo del club', 'en' => 'Club logo'],
        'save_club' => ['de' => 'Verein speichern', 'fr' => 'Enregistrer le club', 'it' => 'Salva club', 'en' => 'Save club'],
        'logout' => ['de' => 'Logout', 'fr' => 'Déconnexion', 'it' => 'Esci', 'en' => 'Log out'],
        'delete_account' => ['de' => 'Account löschen', 'fr' => 'Supprimer le compte', 'it' => 'Elimina account', 'en' => 'Delete account'],
        'privacy_link' => ['de' => 'Datenschutz', 'fr' => 'Confidentialité', 'it' => 'Privacy', 'en' => 'Privacy'],
        'manual_link' => ['de' => 'Benutzerhandbuch', 'fr' => 'Guide d’utilisation', 'it' => 'Manuale utente', 'en' => 'User guide'],
        'terms_link' => ['de' => 'Nutzungsbedingungen', 'fr' => 'Conditions d’utilisation', 'it' => 'Condizioni d’uso', 'en' => 'Terms of use'],
        'privacy_title' => ['de' => 'Datenschutzbestimmungen', 'fr' => 'Politique de confidentialité', 'it' => 'Informativa sulla privacy', 'en' => 'Privacy policy'],
        'terms_title' => ['de' => 'Nutzungsbedingungen', 'fr' => 'Conditions d’utilisation', 'it' => 'Condizioni d’uso', 'en' => 'Terms of use'],
        'legal_stand' => ['de' => 'Stand: 28.12.2026 · MCM (Cineluuk)', 'fr' => 'État: 28.12.2026 · MCM (Cineluuk)', 'it' => 'Stato: 28.12.2026 · MCM (Cineluuk)', 'en' => 'As of: 28.12.2026 · MCM (Cineluuk)'],
        'login_legal' => ['de' => 'MCM darf nur mit einem Abonnement genutzt werden. Mit dem Login bestätigst du die Nutzungsbedingungen.', 'fr' => 'MCM ne peut être utilisé qu’avec un abonnement. Avec la connexion, vous confirmez les conditions d’utilisation.', 'it' => 'MCM può essere usato solo con un abbonamento. Con il login confermi le condizioni d’uso.', 'en' => 'MCM may only be used with a subscription. By logging in, you confirm the terms of use.'],
        'help' => ['de' => 'Bei Fragen, Problemen oder Optimierungsvorschlägen wende dich an ', 'fr' => 'Pour toute question, en cas de problème ou pour proposer une amélioration, écrivez à ', 'it' => 'Per domande, problemi o suggerimenti di miglioramento scrivi a ', 'en' => 'For questions, problems or suggestions for improvement, email '],
        'help_end' => ['de' => '.', 'fr' => '.', 'it' => '.', 'en' => '.'],
        'delete_sure' => ['de' => 'Bist du dir sicher? Der Login dieses Accounts wird gelöscht. Spiele und Spielerdaten können für den Verein bleiben.', 'fr' => 'Êtes-vous sûr ? La connexion de ce compte sera supprimée. Les matchs et les données des joueurs peuvent rester pour le club.', 'it' => 'Sei sicuro? Il login di questo account verrà eliminato. Partite e dati dei giocatori possono restare per il club.', 'en' => 'Are you sure? The login for this account will be deleted. Matches and player data may remain for the club.'],
        'delete_agree' => ['de' => 'Ich willige ein, dass der Login gelöscht wird.', 'fr' => 'J’accepte que la connexion soit supprimée.', 'it' => 'Accetto che il login venga eliminato.', 'en' => 'I agree that the login will be deleted.'],
        'delete_final' => ['de' => 'Endgültig löschen', 'fr' => 'Supprimer définitivement', 'it' => 'Elimina definitivamente', 'en' => 'Delete permanently'],
        'pdf_fail' => ['de' => 'Das PDF konnte nicht geteilt werden.', 'fr' => 'Le PDF n’a pas pu être partagé.', 'it' => 'Impossibile condividere il PDF.', 'en' => 'The PDF could not be shared.'],
        'pdf_title' => ['de' => 'MCM Fotograf', 'fr' => 'MCM Photographe', 'it' => 'MCM Fotografo', 'en' => 'MCM Photographer'],
        'templates_title' => ['de' => 'Grafikvorlagen', 'fr' => 'Modèles graphiques', 'it' => 'Modelli grafici', 'en' => 'Graphic templates'],
        'template_reset' => ['de' => 'Auf Standard zurücksetzen', 'fr' => 'Rétablir le modèle par défaut', 'it' => 'Ripristina il modello predefinito', 'en' => 'Reset to default'],
        'template_reset_confirm' => ['de' => 'Diese Vorlage auf die Standardeinstellungen zurücksetzen?', 'fr' => 'Rétablir les réglages par défaut de ce modèle ?', 'it' => 'Ripristinare le impostazioni predefinite di questo modello?', 'en' => 'Restore the default settings for this template?'],
        'pdf_connection_help' => ['de' => 'Unter Punkt 2 im {manual} findest du weitere Informationen und eine Schritt-für-Schritt-Anleitung, um die Fotokamera mit dem Server zu verbinden.', 'fr' => 'La section 2 du {manual} contient des informations complémentaires et des instructions pas à pas pour connecter l’appareil photo au serveur.', 'it' => 'Nella sezione 2 del {manual} trovi altre informazioni e le istruzioni passo per passo per collegare la fotocamera al server.', 'en' => 'Section 2 of the {manual} contains more information and step-by-step instructions for connecting the camera to the server.'],
        'pdf_inline_manual' => ['de' => 'Benutzerhandbuch', 'fr' => 'guide d’utilisation', 'it' => 'manuale utente', 'en' => 'user guide'],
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
        'show_number' => ['de' => 'Nummer beim Spieler anzeigen', 'fr' => 'Afficher le numéro avec le joueur', 'it' => 'Mostra il numero con il giocatore', 'en' => 'Show number with the player'],
        'with_hash' => ['de' => 'mit #', 'fr' => 'avec #', 'it' => 'con #', 'en' => 'with #'],
        'without_hash' => ['de' => 'ohne #', 'fr' => 'sans #', 'it' => 'senza #', 'en' => 'without #'],
        'own_number_mark' => ['de' => 'eigenes Zeichen', 'fr' => 'signe perso', 'it' => 'segno proprio', 'en' => 'own mark'],
        'mark_upload' => ['de' => 'Zeichen hochladen', 'fr' => 'Téléverser le signe', 'it' => 'Carica il segno', 'en' => 'Upload mark'],
        'mark_remove' => ['de' => 'Zeichen entfernen', 'fr' => 'Retirer le signe', 'it' => 'Rimuovi il segno', 'en' => 'Remove mark'],
        'number_mark_upload' => ['de' => 'Zeichen hochladen', 'fr' => 'Téléverser le signe', 'it' => 'Carica il segno', 'en' => 'Upload mark'],
        'number_mark_reset' => ['de' => 'Zeichen entfernen', 'fr' => 'Retirer le signe', 'it' => 'Rimuovi il segno', 'en' => 'Remove mark'],
        'number_mark_size' => ['de' => 'Optimal 256 × 256 Pixel, höchstens 2048 × 2048 Pixel, quadratisch. Es erscheint an der Stelle von #.', 'fr' => 'Idéal 256 × 256 pixels, au maximum 2048 × 2048 pixels, carré. Il apparaît à la place de #.', 'it' => 'Ideale 256 × 256 pixel, al massimo 2048 × 2048 pixel, quadrato. Appare al posto di #.', 'en' => 'Best at 256 × 256 pixels, at most 2048 × 2048 pixels, square. It appears where # is shown.'],
        'number_mark_fail' => ['de' => 'Das Nummernzeichen konnte nicht gespeichert werden.', 'fr' => 'Le signe de numéro n’a pas pu être enregistré.', 'it' => 'Il segno del numero non è stato salvato.', 'en' => 'The number mark could not be saved.'],
        'number_mark_too_big' => ['de' => 'Das Zeichen darf höchstens 2 MB und 2048 Pixel gross sein.', 'fr' => 'Le signe ne doit pas dépasser 2 Mo et 2048 pixels.', 'it' => 'Il segno può essere al massimo di 2 MB e 2048 pixel.', 'en' => 'The mark may be at most 2 MB and 2048 pixels.'],
        'template_elements' => ['de' => 'Grafikelemente', 'fr' => 'Éléments graphiques', 'it' => 'Elementi grafici', 'en' => 'Graphic elements'],
        'template_text' => ['de' => 'Textbearbeitung', 'fr' => 'Modification du texte', 'it' => 'Modifica testo', 'en' => 'Text editing'],
        'preview_image_size' => ['de' => 'Vorschaubild Grösse', 'fr' => 'Taille de l’image d’aperçu', 'it' => 'Dimensione immagine di anteprima', 'en' => 'Preview image size'],
        'template_help' => ['de' => 'Ziehen auf dem Foto verschiebt das Bild. Ziehen auf dem Text verschiebt die Schrift. Der Regler, das Mausrad oder zwei Finger ändern die Bildgrösse. Das Bild bleibt im Rahmen.', 'fr' => 'Glisser sur la photo déplace l’image. Glisser sur le texte déplace la police. Le curseur, la molette ou deux doigts changent la taille de l’image. L’image reste dans le cadre.', 'it' => 'Trascinare sulla foto sposta l’immagine. Trascinare sul testo sposta il carattere. Il cursore, la rotella o due dita cambiano la dimensione. L’immagine resta nel riquadro.', 'en' => 'Dragging on the photo moves the image. Dragging on the text moves the lettering. The slider, mouse wheel or two fingers change the image size. The image stays inside the frame.'],
        'missing_template' => ['de' => 'Für diese Grafik ist noch keine Vorlage hinterlegt.', 'fr' => 'Aucun modèle n’est encore enregistré pour ce graphique.', 'it' => 'Per questa grafica non è ancora stato salvato un modello.', 'en' => 'No template has been saved for this graphic yet.'],
        'upload_template' => ['de' => 'Vorlage hochladen', 'fr' => 'Téléverser un modèle', 'it' => 'Carica modello', 'en' => 'Upload template'],
        'test_image' => ['de' => 'Vorschaubild hochladen', 'fr' => 'Téléverser une image d’aperçu', 'it' => 'Carica un’immagine di anteprima', 'en' => 'Upload a preview image'],
        'test_image_remove' => ['de' => 'Vorschaubild löschen', 'fr' => 'Supprimer l’image d’aperçu', 'it' => 'Elimina l’immagine di anteprima', 'en' => 'Remove preview image'],
        'starting_eleven' => ['de' => 'Startelf', 'fr' => 'Onze de départ', 'it' => 'Titolari', 'en' => 'Starting eleven'],
        'substitutes' => ['de' => 'Auswechselspieler', 'fr' => 'Remplaçants', 'it' => 'Riserve', 'en' => 'Substitutes'],
        'player_n' => ['de' => 'Spieler {n}', 'fr' => 'Joueur {n}', 'it' => 'Giocatore {n}', 'en' => 'Player {n}'],
        'goal_n' => ['de' => 'Tor {n}', 'fr' => 'But {n}', 'it' => 'Gol {n}', 'en' => 'Goal {n}'],
        'sub_n' => ['de' => 'Auswechsel {n}', 'fr' => 'Remplaçant {n}', 'it' => 'Riserva {n}', 'en' => 'Substitute {n}'],
        'save_to_photos' => ['de' => 'In Fotos sichern', 'fr' => 'Enregistrer dans les photos', 'it' => 'Salva nelle foto', 'en' => 'Save to photos'],
        'scorer' => ['de' => 'Torschütze', 'fr' => 'Buteur', 'it' => 'Marcatore', 'en' => 'Scorer'],
        'minute' => ['de' => 'Minute', 'fr' => 'Minute', 'it' => 'Minuto', 'en' => 'Minute'],
        'goal_part_score' => ['de' => 'Spielstand', 'fr' => 'Score', 'it' => 'Risultato', 'en' => 'Score'],
        'goal_part_player' => ['de' => 'Spieler', 'fr' => 'Joueur', 'it' => 'Giocatore', 'en' => 'Player'],
        'goal_part_minute' => ['de' => 'Spielminute', 'fr' => 'Minute de jeu', 'it' => 'Minuto di gioco', 'en' => 'Match minute'],
        'score_part_scorers' => ['de' => 'Torschützen', 'fr' => 'Buteurs', 'it' => 'Marcatori', 'en' => 'Scorers'],
        'score_part_title' => ['de' => 'Titel', 'fr' => 'Titre', 'it' => 'Titolo', 'en' => 'Title'],
        'lineup_part_number' => ['de' => 'Spielernummer', 'fr' => 'Numéro', 'it' => 'Numero', 'en' => 'Number'],
        'lineup_part_name' => ['de' => 'Spielername', 'fr' => 'Nom', 'it' => 'Nome', 'en' => 'Name'],
        'lineup_part_captain' => ['de' => 'Kapitän', 'fr' => 'Capitaine', 'it' => 'Capitano', 'en' => 'Captain'],
        'captain_mark_upload' => ['de' => 'Optional: eigenes Kapitänzeichen hochladen', 'fr' => 'Facultatif : téléverser un signe de capitaine', 'it' => 'Facoltativo: carica un segno del capitano', 'en' => 'Optional: upload your own captain mark'],
        'captain_mark_size' => ['de' => 'Optimal 256 × 256 Pixel, quadratisch', 'fr' => 'Idéal 256 × 256 pixels, carré', 'it' => 'Ideale 256 × 256 pixel, quadrato', 'en' => 'Best at 256 × 256 pixels, square'],
        'captain_mark_reset' => ['de' => 'Zeichen entfernen', 'fr' => 'Retirer le signe', 'it' => 'Rimuovi il segno', 'en' => 'Remove mark'],
        'captain_mark_fail' => ['de' => 'Das Kapitänszeichen konnte nicht gespeichert werden.', 'fr' => 'Le signe de capitaine n’a pas pu être enregistré.', 'it' => 'Il segno del capitano non è stato salvato.', 'en' => 'The captain mark could not be saved.'],
        'captain_mark_too_big' => ['de' => 'Das Zeichen darf höchstens 2 MB und 2048 Pixel gross sein.', 'fr' => 'Le signe ne doit pas dépasser 2 Mo et 2048 pixels.', 'it' => 'Il segno può essere al massimo di 2 MB e 2048 pixel.', 'en' => 'The mark may be at most 2 MB and 2048 pixels.'],
        'lineup_part_sub_number' => ['de' => 'Ersatznummern', 'fr' => 'N° des remplaçants', 'it' => 'Numeri delle riserve', 'en' => 'Substitute numbers'],
        'lineup_part_sub_name' => ['de' => 'Ersatznamen', 'fr' => 'Noms des remplaçants', 'it' => 'Nomi delle riserve', 'en' => 'Substitute names'],
        'different_subs' => ['de' => 'Auswechselspieler anders', 'fr' => 'Réglages distincts pour les remplaçants', 'it' => 'Impostazioni separate per le riserve', 'en' => 'Style substitutes separately'],
        'lineup_arrangement' => ['de' => 'Anordnung', 'fr' => 'Disposition', 'it' => 'Disposizione', 'en' => 'Layout'],
        'lineup_starters' => ['de' => 'Startelf', 'fr' => 'Titulaires', 'it' => 'Titolari', 'en' => 'Starting eleven'],
        'lineup_bench' => ['de' => 'Auswechselspieler', 'fr' => 'Remplaçants', 'it' => 'Riserve', 'en' => 'Substitutes'],
        'lineup_list_spacing' => ['de' => 'Abstand in der Liste', 'fr' => 'Espacement dans la liste', 'it' => 'Spaziatura nella lista', 'en' => 'List spacing'],
        'lineup_number_settings' => ['de' => 'Nummern einstellen', 'fr' => 'Réglages des numéros', 'it' => 'Impostazioni dei numeri', 'en' => 'Number settings'],
        'sub_captain_mark_upload' => ['de' => 'Eigenes Kapitänszeichen für Ersatzbank', 'fr' => 'Signe de capitaine propre aux remplaçants', 'it' => 'Simbolo del capitano per le riserve', 'en' => 'Custom captain mark for substitutes'],
        'sub_captain_mark_scale' => ['de' => 'Grösse des Ersatz-Kapitänszeichens', 'fr' => 'Taille du signe de capitaine des remplaçants', 'it' => 'Dimensione del simbolo del capitano delle riserve', 'en' => 'Substitute captain mark size'],
        'sample_sub_1' => ['de' => 'Ersatz Eins', 'fr' => 'Remplaçant Un', 'it' => 'Riserva Uno', 'en' => 'Sub One'],
        'sample_sub_2' => ['de' => 'Ersatz Zwei', 'fr' => 'Remplaçant Deux', 'it' => 'Riserva Due', 'en' => 'Sub Two'],
        'sample_sub_3' => ['de' => 'Ersatz Drei', 'fr' => 'Remplaçant Trois', 'it' => 'Riserva Tre', 'en' => 'Sub Three'],
        'sample_sub_4' => ['de' => 'Ersatz Vier', 'fr' => 'Remplaçant Quatre', 'it' => 'Riserva Quattro', 'en' => 'Sub Four'],
        'sample_sub_5' => ['de' => 'Ersatz Fünf', 'fr' => 'Remplaçant Cinq', 'it' => 'Riserva Cinque', 'en' => 'Sub Five'],
        'sample_sub_6' => ['de' => 'Ersatz Sechs', 'fr' => 'Remplaçant Six', 'it' => 'Riserva Sei', 'en' => 'Sub Six'],
        'sample_sub_7' => ['de' => 'Ersatz Sieben', 'fr' => 'Remplaçant Sept', 'it' => 'Riserva Sette', 'en' => 'Sub Seven'],
        'sample_sub_8' => ['de' => 'Ersatz Acht', 'fr' => 'Remplaçant Huit', 'it' => 'Riserva Otto', 'en' => 'Sub Eight'],
        'sample_sub_9' => ['de' => 'Ersatz Neun', 'fr' => 'Remplaçant Neuf', 'it' => 'Riserva Nove', 'en' => 'Sub Nine'],
        'preview_subs' => ['de' => 'Auswechselspieler in der Vorschau', 'fr' => 'Remplaçants dans l’aperçu', 'it' => 'Riserve nell’anteprima', 'en' => 'Substitutes in the preview'],
        'lineup_layout_stack' => ['de' => 'Vertikal', 'fr' => 'Vertical', 'it' => 'Verticale', 'en' => 'Vertical'],
        'lineup_layout_inline' => ['de' => 'Horizontal', 'fr' => 'Horizontal', 'it' => 'Orizzontale', 'en' => 'Horizontal'],
        'number_column_spacing' => ['de' => 'Nummer–Name bei vertikaler Liste', 'fr' => 'Écart numéro–nom en liste verticale', 'it' => 'Distanza numero–nome in verticale', 'en' => 'Number–name gap in stacked lists'],
        'sub_numbers_inherit' => ['de' => 'Wie Startelf', 'fr' => 'Comme les titulaires', 'it' => 'Come i titolari', 'en' => 'Same as starting lineup'],
        'sub_numbers_hide' => ['de' => 'Ohne Nummern', 'fr' => 'Sans numéros', 'it' => 'Senza numeri', 'en' => 'Hide numbers'],
        'captain_mark' => ['de' => 'Kapitän', 'fr' => 'Capitaine', 'it' => 'Capitano', 'en' => 'Captain'],
        'gallery' => ['de' => 'Fotoauswahl', 'fr' => 'Sélection photo', 'it' => 'Selezione foto', 'en' => 'Photo selection'],
        'live' => ['de' => 'Live', 'fr' => 'Live', 'it' => 'Live', 'en' => 'Live'],
        'no_photos' => ['de' => 'Noch keine Bilder vorhanden.', 'fr' => 'Aucune image pour le moment.', 'it' => 'Nessuna immagine al momento.', 'en' => 'No photos yet.'],
        'no_match_photos' => ['de' => 'Noch keine Bilder von diesem Spiel.', 'fr' => 'Aucune image de ce match pour le moment.', 'it' => 'Nessuna immagine di questa partita al momento.', 'en' => 'No photos from this match yet.'],
        'photos_lead' => ['de' => 'Neue Kamera-Bilder erscheinen hier automatisch. Oder direkt mit dem Handy aufnehmen.', 'fr' => 'Les nouvelles photos de l’appareil apparaissent ici automatiquement. Ou prenez-en une directement avec le téléphone.', 'it' => 'Le nuove foto della fotocamera appaiono qui automaticamente. Oppure scattane una direttamente con il telefono.', 'en' => 'New camera photos appear here automatically. Or take one directly with the phone.'],
        'take_photo' => ['de' => 'Foto aufnehmen', 'fr' => 'Prendre une photo', 'it' => 'Scatta una foto', 'en' => 'Take a photo'],
        'upload' => ['de' => 'Hochladen', 'fr' => 'Téléverser', 'it' => 'Carica', 'en' => 'Upload'],
        'choose_photo' => ['de' => 'Foto wählen', 'fr' => 'Choisir une photo', 'it' => 'Scegli una foto', 'en' => 'Choose a photo'],
        'player_photo_hint' => ['de' => 'Optional. Am besten 1000 × 1000 Pixel, mindestens 480 × 480 Pixel. Das Gesicht mittig halten, damit es gut dargestellt wird.', 'fr' => 'Facultatif. Idéal: 1000 × 1000 pixels, au moins 480 × 480 pixels. Garder le visage au centre pour qu’il soit bien visible.', 'it' => 'Facoltativo. Ideale: 1000 × 1000 pixel, almeno 480 × 480 pixel. Tenere il volto al centro, così resta ben visibile.', 'en' => 'Optional. Best at 1000 × 1000 pixels, at least 480 × 480 pixels. Keep the face centered so it shows well.'],
        'choose_new_photo' => ['de' => 'Wähle ein neues Foto aus', 'fr' => 'Choisissez une nouvelle photo', 'it' => 'Scegli una nuova foto', 'en' => 'Choose a new photo'],
        'upload_new_file' => ['de' => 'Neue Datei hochladen', 'fr' => 'Téléverser un nouveau fichier', 'it' => 'Carica un nuovo file', 'en' => 'Upload a new file'],
        'photo_adjust' => ['de' => 'Bildkorrekturen', 'fr' => 'Corrections image', 'it' => 'Correzioni immagine', 'en' => 'Image corrections'],
        'zoom' => ['de' => 'Bild Zoom', 'fr' => 'Zoom image', 'it' => 'Zoom immagine', 'en' => 'Image zoom'],
        'brightness' => ['de' => 'Bild Helligkeit', 'fr' => 'Luminosité image', 'it' => 'Luminosità immagine', 'en' => 'Image brightness'],
        'saturation' => ['de' => 'Bildsättigung', 'fr' => 'Saturation image', 'it' => 'Saturazione immagine', 'en' => 'Image saturation'],
        'move_photo' => ['de' => 'Zum Verschieben kannst du das Bild direkt in der Vorschau ziehen.', 'fr' => 'Pour déplacer l’image, fais-la glisser directement dans l’aperçu.', 'it' => 'Per spostare l’immagine, trascinala direttamente nell’anteprima.', 'en' => 'To move the photo, drag it directly in the preview.'],
        'match_photos_lead' => ['de' => 'Nur Bilder von diesem Spiel. Aufnahmen von 2 Stunden vor dem Anpfiff bis 4 Stunden danach erscheinen hier von selbst.', 'fr' => 'Uniquement les images de ce match. Les prises de 2 heures avant le coup d’envoi jusqu’à 4 heures après apparaissent ici automatiquement.', 'it' => 'Solo le immagini di questa partita. Gli scatti da 2 ore prima del calcio d’inizio fino a 4 ore dopo appaiono qui automaticamente.', 'en' => 'Only photos from this match. Shots from 2 hours before kickoff until 4 hours after appear here automatically.'],
        'or_phone' => ['de' => 'Oder mit dem Handy aufnehmen', 'fr' => 'Ou prendre avec le téléphone', 'it' => 'Oppure scatta con il telefono', 'en' => 'Or take one with the phone'],
        'choose_date' => ['de' => 'Datum wählen', 'fr' => 'Choisir une date', 'it' => 'Scegli una data', 'en' => 'Choose a date'],
        'choose_time' => ['de' => 'Uhrzeit wählen', 'fr' => 'Choisir une heure', 'it' => 'Scegli un’ora', 'en' => 'Choose a time'],
        'prev_month' => ['de' => 'Vorheriger Monat', 'fr' => 'Mois précédent', 'it' => 'Mese precedente', 'en' => 'Previous month'],
        'next_month' => ['de' => 'Nächster Monat', 'fr' => 'Mois suivant', 'it' => 'Mese successivo', 'en' => 'Next month'],
        'confirm_delete_match' => ['de' => 'Möchtest du dieses Spiel wirklich löschen?', 'fr' => 'Veux-tu vraiment supprimer ce match ?', 'it' => 'Vuoi davvero eliminare questa partita?', 'en' => 'Do you really want to delete this match?'],
        'confirm_delete_player' => ['de' => 'Möchtest du den Spieler wirklich löschen?', 'fr' => 'Veux-tu vraiment supprimer ce joueur ?', 'it' => 'Vuoi davvero eliminare questo giocatore?', 'en' => 'Do you really want to delete this player?'],
        'confirm_leave_match' => ['de' => 'Möchtest du die Änderungen verwerfen oder speichern?', 'fr' => 'Veux-tu abandonner les modifications ou les enregistrer ?', 'it' => 'Vuoi scartare le modifiche o salvarle?', 'en' => 'Do you want to discard the changes or save them?'],
        'confirm_save_changes' => ['de' => 'Möchtest du die gemachten Änderungen speichern?', 'fr' => 'Veux-tu enregistrer les modifications ?', 'it' => 'Vuoi salvare le modifiche fatte?', 'en' => 'Do you want to save the changes you made?'],
        'confirm_discard_graphic' => ['de' => 'Möchtest du deine Eingaben verwerfen? Sie gehen dabei verloren.', 'fr' => 'Veux-tu abandonner tes saisies ? Elles seront perdues.', 'it' => 'Vuoi scartare i dati inseriti? Andranno persi.', 'en' => 'Discard your changes? Your entries will be lost.'],
        'player_use_name' => ['de' => '«{name}» übernehmen', 'fr' => 'Utiliser « {name} »', 'it' => 'Usa «{name}»', 'en' => 'Use “{name}”'],
        'sponsor_logos' => ['de' => 'Sponsoren hinzufügen', 'fr' => 'Logos des sponsors', 'it' => 'Loghi degli sponsor', 'en' => 'Sponsor logos'],
        'sponsor_slot' => ['de' => 'Sponsor {n}', 'fr' => 'Sponsor {n}', 'it' => 'Sponsor {n}', 'en' => 'Sponsor {n}'],
        'sponsor_width' => ['de' => 'Breite', 'fr' => 'Largeur', 'it' => 'Larghezza', 'en' => 'Width'],
        'sponsor_upload_error' => ['de' => 'Das Logo konnte nicht gespeichert werden. Verwende PNG, JPG oder WebP bis 2 MB und 3072 px.', 'fr' => 'Impossible d’enregistrer le logo. Utilisez un PNG, JPG ou WebP de 2 Mo et de 3072 px maximum.', 'it' => 'Impossibile salvare il logo. Usa un PNG, JPG o WebP fino a 2 MB e 3072 px.', 'en' => 'The logo could not be saved. Use a PNG, JPG or WebP up to 2 MB and 3072 px.'],
        'text_outline' => ['de' => 'Textkontur', 'fr' => 'Contour du texte', 'it' => 'Contorno del testo', 'en' => 'Text outline'],
        'text_outline_color' => ['de' => 'Konturfarbe', 'fr' => 'Couleur du contour', 'it' => 'Colore del contorno', 'en' => 'Outline colour'],
        'text_outline_width' => ['de' => 'Konturstärke', 'fr' => 'Épaisseur du contour', 'it' => 'Spessore del contorno', 'en' => 'Outline width'],
        'discard' => ['de' => 'Verwerfen', 'fr' => 'Abandonner', 'it' => 'Scarta', 'en' => 'Discard'],
        'player_deleted' => ['de' => 'Spieler gelöscht.', 'fr' => 'Joueur supprimé.', 'it' => 'Giocatore eliminato.', 'en' => 'Player deleted.'],
        'sample_player_1' => ['de' => 'Spieler Eins', 'fr' => 'Joueur Un', 'it' => 'Giocatore Uno', 'en' => 'Player One'],
        'sample_player_2' => ['de' => 'Spieler Zwei', 'fr' => 'Joueur Deux', 'it' => 'Giocatore Due', 'en' => 'Player Two'],
        'sample_player_3' => ['de' => 'Spieler Drei', 'fr' => 'Joueur Trois', 'it' => 'Giocatore Tre', 'en' => 'Player Three'],
        'sample_player_4' => ['de' => 'Spieler Vier', 'fr' => 'Joueur Quatre', 'it' => 'Giocatore Quattro', 'en' => 'Player Four'],
        'sample_player_5' => ['de' => 'Spieler Fünf', 'fr' => 'Joueur Cinq', 'it' => 'Giocatore Cinque', 'en' => 'Player Five'],
        'sample_player_6' => ['de' => 'Spieler Sechs', 'fr' => 'Joueur Six', 'it' => 'Giocatore Sei', 'en' => 'Player Six'],
        'sample_player_7' => ['de' => 'Spieler Sieben', 'fr' => 'Joueur Sept', 'it' => 'Giocatore Sette', 'en' => 'Player Seven'],
        'sample_player_8' => ['de' => 'Spieler Acht', 'fr' => 'Joueur Huit', 'it' => 'Giocatore Otto', 'en' => 'Player Eight'],
        'sample_player_9' => ['de' => 'Spieler Neun', 'fr' => 'Joueur Neuf', 'it' => 'Giocatore Nove', 'en' => 'Player Nine'],
        'sample_player_10' => ['de' => 'Spieler Zehn', 'fr' => 'Joueur Dix', 'it' => 'Giocatore Dieci', 'en' => 'Player Ten'],
        'sample_player_11' => ['de' => 'Spieler Elf', 'fr' => 'Joueur Onze', 'it' => 'Giocatore Undici', 'en' => 'Player Eleven'],
        'sample_player' => ['de' => 'Spieler', 'fr' => 'Joueur', 'it' => 'Giocatore', 'en' => 'Player'],
        'badge_half' => ['de' => 'HALBZEIT', 'fr' => 'MI-TEMPS', 'it' => 'INTERVALLO', 'en' => 'HALF-TIME'],
        'badge_final' => ['de' => 'ENDSTAND', 'fr' => 'SCORE FINAL', 'it' => 'RISULTATO', 'en' => 'FULL TIME'],
        'destination_settings' => ['de' => 'Ziel-Einstellungen', 'fr' => 'Réglages destinat.', 'it' => 'Impostaz. destinaz.', 'en' => 'Destination Settings'],
        'directory_settings' => ['de' => 'Verzeichnis-Einstlg.', 'fr' => 'Réglages répertoire', 'it' => 'Impostazioni elenco', 'en' => 'Directory Settings'],
        'server' => ['de' => 'Server', 'fr' => 'Serveur', 'it' => 'Server', 'en' => 'Server'],
        'port' => ['de' => 'Port', 'fr' => 'Port', 'it' => 'Porta', 'en' => 'Port'],
        'secure' => ['de' => 'Secure Protocol', 'fr' => 'Protocole sécurisé', 'it' => 'Protocollo sicuro', 'en' => 'Secure protocol'],
        'off' => ['de' => 'Aus', 'fr' => 'Désactivé', 'it' => 'Disattivato', 'en' => 'Off'],
        'username' => ['de' => 'Benutzer', 'fr' => 'Utilisateur', 'it' => 'Utente', 'en' => 'Username'],
        'folder' => ['de' => 'Ordner', 'fr' => 'Dossier', 'it' => 'Cartella', 'en' => 'Folder'],
        'folder_value' => ['de' => '/ (oder leer lassen)', 'fr' => '/ (ou laisser vide)', 'it' => '/ (oppure lasciare vuoto)', 'en' => '/ (or leave empty)'],
        'file_format' => ['de' => 'Dateiformat', 'fr' => 'Format de fichier', 'it' => 'Formato file', 'en' => 'File format'],
        'camera_ftp_formats' => ['de' => 'JPEG (schneller) oder RAW (.ARW)', 'fr' => 'JPEG (plus rapide) ou RAW (.ARW)', 'it' => 'JPEG (più rapido) o RAW (.ARW)', 'en' => 'JPEG (faster) or RAW (.ARW)'],
        'note' => ['de' => 'Hinweis', 'fr' => 'Remarque', 'it' => 'Nota', 'en' => 'Note'],
        'no_camera' => ['de' => 'Für diesen Verein ist noch kein eigener Kamerazugang eingerichtet.', 'fr' => 'Aucun accès caméra propre n’est encore configuré pour ce club.', 'it' => 'Per questo club non è ancora stato configurato un accesso fotocamera.', 'en' => 'No dedicated camera access has been set up for this club yet.'],
        'photographer_access' => ['de' => 'Fotografenzugang', 'fr' => 'Accès photographe', 'it' => 'Accesso fotografo', 'en' => 'Photographer access'],
        'form_again' => ['de' => 'Bitte das Formular erneut senden.', 'fr' => 'Veuillez renvoyer le formulaire.', 'it' => 'Invia di nuovo il modulo.', 'en' => 'Please submit the form again.'],
        'language_save_fail' => ['de' => 'Die Sprache konnte nicht gespeichert werden.', 'fr' => 'La langue n’a pas pu être enregistrée.', 'it' => 'La lingua non è stata salvata.', 'en' => 'The language could not be saved.'],
        'password_twice' => ['de' => 'Bitte das neue Passwort zweimal eingeben.', 'fr' => 'Veuillez saisir le nouveau mot de passe deux fois.', 'it' => 'Inserisci due volte la nuova password.', 'en' => 'Please enter the new password twice.'],
        'password_short' => ['de' => 'Das neue Passwort braucht mindestens 8 Zeichen.', 'fr' => 'Le nouveau mot de passe doit contenir au moins 8 caractères.', 'it' => 'La nuova password deve avere almeno 8 caratteri.', 'en' => 'The new password needs at least 8 characters.'],
        'password_mismatch' => ['de' => 'Die beiden Passwörter stimmen nicht überein.', 'fr' => 'Les deux mots de passe ne correspondent pas.', 'it' => 'Le due password non coincidono.', 'en' => 'The two passwords do not match.'],
        'password_current_wrong' => ['de' => 'Das aktuelle Passwort ist falsch.', 'fr' => 'Le mot de passe actuel est incorrect.', 'it' => 'La password attuale non è corretta.', 'en' => 'The current password is wrong.'],
        'login_locked' => ['de' => 'Zu viele Login-Versuche. Bitte in 15 Minuten erneut versuchen.', 'fr' => 'Trop de tentatives de connexion. Veuillez réessayer dans 15 minutes.', 'it' => 'Troppi tentativi di accesso. Riprova tra 15 minuti.', 'en' => 'Too many login attempts. Please try again in 15 minutes.'],
        'club_missing_name' => ['de' => 'Der Vereinsname fehlt.', 'fr' => 'Le nom du club manque.', 'it' => 'Manca il nome del club.', 'en' => 'The club name is missing.'],
        'match_edit_denied' => ['de' => 'Dieses Spiel kannst du nicht ändern.', 'fr' => 'Vous ne pouvez pas modifier ce match.', 'it' => 'Non puoi modificare questa partita.', 'en' => 'You cannot edit this match.'],
        'match_delete_denied' => ['de' => 'Dieses Spiel kannst du nicht löschen.', 'fr' => 'Vous ne pouvez pas supprimer ce match.', 'it' => 'Non puoi eliminare questa partita.', 'en' => 'You cannot delete this match.'],
        'match_delete_failed' => ['de' => 'Das Spiel konnte nicht gelöscht werden.', 'fr' => 'Le match n’a pas pu être supprimé.', 'it' => 'Non è stato possibile eliminare la partita.', 'en' => 'The match could not be deleted.'],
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
        'jpg_png' => ['de' => 'Nur JPG, PNG oder HEIC.', 'fr' => 'Uniquement JPG, PNG ou HEIC.', 'it' => 'Solo JPG, PNG o HEIC.', 'en' => 'JPG, PNG or HEIC only.'],
        'photo_resend' => ['de' => 'Bitte das Foto erneut senden.', 'fr' => 'Veuillez renvoyer la photo.', 'it' => 'Invia di nuovo la foto.', 'en' => 'Please send the photo again.'],
        'graphic_resend' => ['de' => 'Bitte die Grafik erneut senden.', 'fr' => 'Veuillez renvoyer le graphique.', 'it' => 'Invia di nuovo la grafica.', 'en' => 'Please send the graphic again.'],
        'template_format_save_fail' => ['de' => 'Das Vorlagenformat konnte nicht gespeichert werden.', 'fr' => 'Le format du modèle n’a pas pu être enregistré.', 'it' => 'Non è stato possibile salvare il formato del modello.', 'en' => 'The template format could not be saved.'],
        'template_missing' => ['de' => 'Diese Vorlage gibt es nicht.', 'fr' => 'Ce modèle n’existe pas.', 'it' => 'Questo modello non esiste.', 'en' => 'This template does not exist.'],
        'font_missing' => ['de' => 'Diese Schrift gibt es nicht.', 'fr' => 'Cette police n’existe pas.', 'it' => 'Questo carattere non esiste.', 'en' => 'This font does not exist.'],
        'color_missing' => ['de' => 'Bitte eine Farbe wählen.', 'fr' => 'Veuillez choisir une couleur.', 'it' => 'Scegli un colore.', 'en' => 'Please choose a colour.'],
        'size_range' => ['de' => 'Die Grösse muss zwischen 16 und {max} liegen.', 'fr' => 'La taille doit être comprise entre 16 et {max}.', 'it' => 'La dimensione deve essere tra 16 e {max}.', 'en' => 'The size must be between 16 and {max}.'],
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
        'calendar', 'new_match', 'save', 'save_changes', 'choose_club', 'search_club', 'no_club', 'search_venue', 'no_venue', 'optional',
        'edit_match', 'prev_match', 'next_match', 'no_match', 'photo', 'lineup', 'goal', 'halftime',
        'fulltime', 'loading', 'saved', 'not_saved', 'upload_fail', 'club_must_play', 'confirm_delete_match', 'confirm_delete_player', 'confirm_leave_match', 'confirm_save_changes', 'confirm_discard_graphic', 'player_use_name', 'discard', 'cancel', 'delete', 'save',
        'search_player', 'clear_player', 'no_player', 'players_failed', 'edit_player', 'player_save', 'player_add',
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
