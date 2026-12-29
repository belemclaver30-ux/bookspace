# BookSpace

Plateforme mobile-first de réservation d'espaces (studios de répétition, terrains de football) à Ouagadougou. Cadrée par `docs/TDR_Plateforme_Reservation_Espaces.pdf`. Trois rôles : client, gérant (propriétaire d'espaces), admin.

**Application 100 % Laravel** : Laravel 12 + Blade + Livewire 3 (Alpine.js fourni par Livewire), un seul projet à la racine du dépôt, un seul serveur. L'ancien frontend React/Vite (Figma Make) et le dossier `backend/` ont été supprimés le 2026-10-02 — ne pas les recréer.

## Lancer l'application

Sur cette machine (Windows + XAMPP), voir `start.bat` ou :
```
# MySQL (XAMPP) doit tourner sur le port 3306, base "bookspace"
npm run build          # compile CSS/JS dans public/build (ou `npm run dev` pour le rechargement à chaud)
php artisan serve --host=127.0.0.1 --port=8000
```
Ouvrir `http://127.0.0.1:8000` (pas `localhost` : `php artisan serve` n'écoute qu'en IPv4). Comptes de démo dans le `README.md`.

## Structure

- `routes/web.php` — toutes les pages (composants Livewire pleine page), groupées par rôle : `guest`, `auth`, `role:client`, `role:gerant` (préfixe `gerant/`), `role:admin` (préfixe `admin/`). Auth par **session** (connexion par numéro de téléphone).
- `app/Livewire/` — un composant par écran :
  - `Auth/` (Connexion, Inscription)
  - `Client/` (Accueil, EspaceFiche, Paiement, Confirmation, MesReservations, ReservationDetail)
  - `Client/EspaceFiche` — page **publique** d'un espace (`/espaces/{id}`, layout `site`) : photos, infos, choix du créneau (`Concerns/ChoixDuCreneau`, sélection gardée dans l'URL), « Confirmer la réservation » puis fenêtre de paiement de l'acompte. `/espaces/{id}/reserver` redirige vers `#reserver`. Visiteur sans compte : nom + numéro vérifié par code SMS → compte client préparé (`users.compte_provisoire`, sans mot de passe utilisable) et connecté → paiement → il choisit un mot de passe pour suivre la réservation. Un compte préparé se récupère par « mot de passe oublié », jamais par l'inscription. Choisir un mot de passe remet `compte_provisoire` à false (`User::booted`).
  - `Concerns/RetourApresConnexion` — connexion/inscription lancées depuis un espace (`?retour=/espaces/{id}` ou bouton Confirmer) : le client revient sur l'espace ; gérant/admin vont à leur accueil.
  - `Gerant/` (TableauDeBord, Espaces, EspaceGestion, Reservations, Demandes)
  - `Admin/` (TableauDeBord, Validations, Gerants = coordonnées de versement et reversements, Litiges, Parametres)
  - `Notifications`, `Profil` (communs) ; `Profil/` (Compte = photo, infos, changement de numéro vérifié par SMS, compte de versement Mobile Money du gérant ; Securite = mot de passe, déconnexion des autres appareils, suppression du compte ; Preferences = SMS/rappels ; Aide = FAQ par rôle + contact + signalement → `Litige` ; Favoris (client) ; Revenus (gérant, 12 mois))
  - `Auth/MotDePasseOublie` — réinitialisation par code SMS en 3 étapes (numéro → code, validé au 6e chiffre, renvoi après 60 s → nouveau mot de passe) + écran « plus accès à mon numéro » vers le support. La validation du code est gardée en session (pas dans une propriété Livewire). Tout changement de mot de passe déclenche `NotificationService::motDePasseModifie()` (SMS d'alerte même si les SMS sont coupés).
  - `Auth/InscriptionGoogle` — première connexion avec Google (`/auth/google` → `Web/GoogleController` → `/inscription/google`) : numéro vérifié par SMS, type de compte, puis compte créé ou relié (`users.google_id`). Règles dans `GoogleService` ; **ne jamais retrouver un compte par son e-mail** (non vérifié chez BookSpace). Bouton masqué en production sans `GOOGLE_CLIENT_ID` / `GOOGLE_CLIENT_SECRET`.
  - `Messages/` (Boite = boîte de réception, Fil = discussion, rafraîchie toutes les 10 s) — messagerie client ↔ gérant, ouverte depuis une réservation (`/messages/reservation/{id}`) ; rôles client et gérant uniquement
  - `VisiteGuidee` — visite guidée proposée une fois au nouvel utilisateur (client sur `/app`, gérant sur `/gerant`, colonne `users.visite_terminee_at`), marquée vue dès son premier affichage (jamais reproposée automatiquement, même visite interrompue), relançable depuis Profil > Aide. Les étapes (PHP) visent des éléments `data-visite="…"` ; placement et navigation dans `resources/js/visite.js`. Renommer ou retirer un `data-visite` casse l'étape correspondante.
  - `Notifications` — notifications dépliables au clic (texte complet + lien vers la page concernée), marquées lues à l'ouverture
- `resources/views/livewire/` — vues des composants ; `resources/views/onboarding.blade.php` — accueil public.
- `resources/views/legal/` — conditions d'utilisation et politique de confidentialité (pages publiques `/conditions`, `/confidentialite`). **Projets de texte à faire valider par un juriste.**
- `resources/views/components/` — composants Blade : `layouts/` (`base`, `site` = page publique pleine largeur avec en-tête du site, `ecran` = sans navigation : colonne sur mobile, carte large sur ordinateur (`etroit` pour paiement/confirmation/textes, `vitrine` = connexion/inscription coupées en deux), `client` = barre latérale, en tiroir ☰ sur mobile, `dashboard` = back-office gérant/admin), `logo-marque`, `graph/` (SVG maison rendus côté serveur : `aire`, `anneau`, `barres`, `jauge`), `icone`, `erreur`, `badge-statut`, `carte-espace`, `cloche`, `retour`, `panneau`, `ligne`, `vide`.
- `resources/js/` — `app.js` (démarre Livewire/Alpine), `cartes.js` (cartes Leaflet chargées à la demande : `carteItineraire`, `carteLocalisation`).
- `resources/css/app.css` — Tailwind v4 + tokens de marque (`@theme`) + classes utilitaires maison (`btn-primaire`, `champ`, `carte`, `puce`…).
- `app/Support/helpers.php` — aides de vue : `fcfa()`, `date_longue()`, `plage_horaire()`, `libelle_type()`…
- `routes/api.php` + `app/Http/Controllers/Api/` — API JSON (Sanctum) conservée pour les **webhooks de paiement** (`POST /api/paiements/callback[/yenga]`, signés HMAC) et un éventuel client mobile. L'application web ne l'appelle pas.

Palette de marque (`resources/css/app.css`) : orange `#FC4E00` (`brand`, actions), `#BD3100` (`brand-dark`, surfaces sombres), `#F3BB00` (`gold`) / `#EB9F04` (`attente`).

## Logique métier (`app/Services/`)

Les composants Livewire et les contrôleurs d'API délèguent aux mêmes services — **ne pas dupliquer de règle métier dans un composant** :

- `ReservationService` — création (verrou transactionnel anti-double-réservation), réservation manuelle du gérant, report, annulation.
- `DisponibiliteService` — horaires, blocages, créneaux du jour.
- `PaiementService` + `MobileMoney/` — drivers interchangeables (`fake` en dev, `yenga`…).
- `DemandeService` — demandes client d'annulation/report validées par le gérant.
- `NotificationService` + `Sms/` — fil in-app + SMS (`log` en dev). Respecte les préférences de l'utilisateur (`users.notif_sms`, `users.notif_rappels`) : passer par `notifier()`, ne jamais appeler la passerelle SMS directement pour un utilisateur ayant un compte.
- `StatistiquesService` — tableaux de bord gérant et admin.
- `ReversementService` — part des acomptes due aux gérants (réservations en ligne **terminées**, hors réservations manuelles) ; l'admin enregistre le virement Mobile Money fait hors application (table `reversements`, `reservations.reversement_id`).
- `PhotoEspaceService` / `ImageConversionService` — photos converties en WebP (orientation EXIF des téléphones appliquée).
- `VueImmersiveService` — vue immersive d'un espace (table `espace_vues`) : 4 angles pris du centre (face, droite, arrière, gauche ; visible seulement quand les 4 sont là) et panorama 360° facultatif (≥ 2:1, réduit à 4096 px) qui prend le pas sur les angles. Visionneuse `<x-vue-immersive>` + `resources/js/vue-immersive.js` ; Photo Sphere Viewer (three.js) n'est chargé qu'à l'ouverture d'une vue 360°.
- `InscriptionService`, `GeoService` (Nominatim/OSRM).
- `ConnexionService` — vérification des identifiants pour le web et l'API, avec limites anti-force brute (par numéro+IP et par numéro).
- `CodeVerificationService` — codes SMS à 6 chiffres (hachés, 10 min, 5 essais, 3 envois/h par numéro) ; partent même si l'utilisateur a coupé les SMS.
- `MessagerieService` — une conversation par couple (client, gérant), possible seulement s'ils ont une réservation en commun ; compteur `nonLus()` des pastilles de navigation.
- `CompteService` — « supprimer mon compte » = **anonymisation** (pas de `delete()` sur `users` : les clés étrangères effaceraient en cascade réservations, paiements et avis).

Tâches planifiées (`routes/console.php`) : `reservations:expirer`, `reservations:cloturer`, `reservations:rappeler`. Historisation dans `audit_events`.

## Tests

`php artisan test` (PHPUnit, SQLite en mémoire). `tests/Feature/Web/` couvre l'application Livewire, `tests/Feature/*.php` l'API et les services. `phpunit.xml` force `MOMO_DRIVER=fake` et `SMS_DRIVER=log` : les tests n'appellent jamais Yenga ni la passerelle SMS réelle, même si `.env` les active.

## Conventions

- Code et interface en français (noms de classes, méthodes, vues).
- Interactivité : Livewire d'abord ; Alpine uniquement pour l'état purement visuel (onglets, tiroir, galerie) et les API navigateur (géolocalisation, Leaflet).
- Middleware `AuthenticateSession` actif : changer le mot de passe d'un utilisateur ferme ses autres sessions (reconnecter la session courante avec `Auth::login()`).
- Les propriétés publiques Livewire sont modifiables par le navigateur : les services revalident toute valeur métier (date, durée, montant…) ; ne jamais se fier à une valeur fixée côté composant.
- Webhooks de paiement : la signature n'est sautée qu'avec `MOMO_DRIVER=fake` hors production (`PaiementController::secretWebhook`).
- Toute action Livewire revérifie l'appartenance de la ressource (client propriétaire de la réservation, gérant propriétaire de l'espace). Le rôle est contrôlé par le middleware `role:` (rejoué sur les requêtes Livewire).
- Pastilles « non lus » : `<x-pastille :nombre="…" compteur="notifications|messages">` ; un composant qui change ce nombre émet `$this->dispatch('compteur', type: …, nombre: …)` pour les mettre à jour sans recharger.
- Bouton retour : toujours `<x-retour href="…">` — il revient à la page précédente de l'application (`resources/js/retour.js`) ; `href` n'est que la destination de secours (lien ouvert directement). Ne pas ouvrir de page interne dans un nouvel onglet (`target="_blank"`) : le retour n'y aurait pas d'historique. Un formulaire qu'on peut quitter pour lire une autre page garde sa saisie (`#[Session]`, ou `#[Url]` pour filtres et pagination).
- Numéros de téléphone : toujours passer par `User::normaliserTelephone()` (8 chiffres → +226…) et chercher un compte avec `User::variantesTelephone()` (comptes anciens enregistrés sans indicatif).
- Message bref après redirection : `session()->flash('toast', '…')` (composant `<x-toast>` dans le layout de base).
- Champs de formulaire : police ≥ 16 px (évite le zoom iOS), un `<label>` par champ.
- Après modification de CSS/JS : `npm run build` (`public/build` n'est pas versionné).
