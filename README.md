# ClinicManager — Plateforme web sécurisée de gestion d'une clinique (Symfony 7.4 LTS)

Projet « Développement d'applications sécurisées » — conception **Secure by Design**.
Le modèle de données suit le diagramme de classes fourni (Utilisateur abstrait → Patient / Médecin / Secrétaire / Administrateur, Spécialité, RendezVous, Dossier médical, Consultation, Ordonnance, Facture, Journal d'audit).

## Installation

```bash
composer install
# Cle de chiffrement et secret : ne jamais commiter les vraies valeurs (utiliser .env.local)
echo "APP_SECRET=$(php -r 'echo bin2hex(random_bytes(16));')" >> .env.local
echo "APP_DATA_KEY=$(php -r 'echo base64_encode(random_bytes(32));')" >> .env.local
# adapter DATABASE_URL (MySQL 8) dans .env.local, puis :
php bin/console doctrine:database:create
php bin/console doctrine:schema:create          # ou : make:migration + migrate
php bin/console doctrine:fixtures:load          # donnees de demo
symfony server:start                            # ou : php -S 127.0.0.1:8000 -t public
```

Comptes de démonstration (mot de passe `ChangeMe!2026`, à supprimer hors démo) :
`admin@clinic.test`, `secretaire@clinic.test`, `medecin1@clinic.test`, `medecin2@clinic.test`, `patient1@clinic.test`, `patient2@clinic.test`.

> Attention : changer `APP_DATA_KEY` après avoir chiffré des données les rend illisibles. Les fixtures ont été écrites avec la clé de dev.

## Matrice des droits

| Fonction | Patient | Médecin | Secrétaire | Admin |
|---|---|---|---|---|
| Ses rendez-vous / en prendre | oui | — | — | — |
| Planning (tous / les siens) | siens | siens | tous | non |
| Créer / confirmer / annuler un RDV | créer, annuler (siens) | confirmer, annuler (siens) | tout | non |
| Fiche administrative patient | — | — | oui | non |
| Dossier médical | le sien (lecture) | patients avec RDV (lecture/écriture) | **non** | **non** |
| Consultation / ordonnance | lecture (siennes) | créer/modifier (auteur) | non | non |
| Facturation | — | — | oui | non |
| Comptes utilisateurs, journal d'audit, alertes | — | — | — | oui |

## Risques → protections → code

| Risque | Protection | Où |
|---|---|---|
| Vol de compte | Hash `auto` (Argon2id/bcrypt), mot de passe ≥ 12 car. + `PasswordStrength`, `login_throttling` (5/15 min), verrouillage après 5 échecs, message d'erreur générique (pas d'énumération), cookies `HttpOnly`/`SameSite`/`Secure`, session 30 min, fixation de session migrée | `config/packages/security.yaml`, `framework.yaml`, `Security/UserChecker.php`, `SecuritySubscriber` |
| Accès au dossier d'un autre patient (IDOR) | Voters objet par objet, refus par défaut | `Security/*Voter.php` |
| Élévation de privilèges | `access_control` (`^/admin` → ROLE_ADMIN, reste authentifié), `#[IsGranted]`, rôle du patient jamais lu depuis la requête | `security.yaml`, contrôleurs |
| Injection SQL | Doctrine ORM / DQL paramétré, `LIKE` échappé | repositories, `PatientController::index` |
| XSS | Autoescape Twig, `nl2br` après échappement, CSP (hors debug) | templates, `SecurityHeadersSubscriber` |
| CSRF | Jetons sur tous les formulaires Symfony, sur les actions POST (`isCsrfTokenValid`) et sur le login | contrôleurs, `login.html.twig` |
| Fuite de données | Chiffrement libsodium des champs sensibles (diagnostic, notes, allergies, antécédents, secret MFA), `Cache-Control: no-store`, HSTS, moindre privilège | `Doctrine/EncryptedTextType.php` |
| Consultation abusive | Journal d'audit de chaque accès (dossier, consultation, fiche patient, journal lui-même) + IP | `Service/AuditLogger.php` |
| Modification non autorisée d'un diagnostic | Voter `EDIT` (médecin auteur), trace `CONSULTATION_MODIFIEE` (champs modifiés, jamais le contenu), `dateModification` | `ConsultationController::edit` |
| Double réservation | Contrôle de chevauchement médecin **et** patient | `RendezVousRepository::hasConflict` |
| Perte de données | Voir « Sauvegardes » ci-dessous | procédure |

### Module de surveillance (fonctionnalité différenciante)
- `ACCES_REFUSE` est journalisé à chaque refus d'un utilisateur connecté ; au 5ᵉ refus en 10 min → `ALERTE_ACCES_SUSPECT`.
- 5 échecs de connexion sur un même courriel en 15 min → `ALERTE_FORCE_BRUTE`.
- Les alertes apparaissent sur le tableau de bord admin et dans `/admin/audit` (filtrable). Seuils réglables dans `config/services.yaml`.
- Une alerte n'est pas une preuve d'attaque : elle doit être analysée dans son contexte (erreur de manipulation, collègue en remplacement, etc.).

## Tests

```bash
APP_ENV=test php bin/console doctrine:schema:create   # SQLite de test (.env.test)
php bin/phpunit
```
- `VoterTest` : isolation entre patients, accès médecin limité aux patients avec RDV, secrétaire/admin sans accès médical.
- `EncryptedTextTypeTest` : aller-retour, nonce aléatoire, détection d'altération.
- `AccessControlTest` : redirection des anonymes, jeton CSRF du login, en-têtes de sécurité.

**OWASP ZAP** (à faire en environnement de test, `APP_ENV=prod`, HTTPS) : scan baseline puis scan actif authentifié avec un compte par rôle ; documenter chaque alerte (vrai positif / faux positif) et la correction.
Tests manuels à consigner : IDOR (changer l'id dans `/dossiers/{id}` avec un autre patient), CSRF (rejouer un POST sans jeton), force brute (6 échecs), XSS (`<script>` dans motif/diagnostic), accès `/admin/*` par un non-admin.

## Sauvegardes
`mysqldump --single-transaction clinicmanager | gpg -c > sauvegarde.sql.gpg` (quotidien) ; **tester la restauration** sur une base vierge ; conserver la clé `APP_DATA_KEY` séparément (sans elle, les sauvegardes chiffrées sont inutilisables).

## Mise en production (checklist)
HTTPS obligatoire, `APP_ENV=prod APP_DEBUG=0`, `cookie_secure: true`, `trusted_proxies` si reverse proxy, utilisateur MySQL à droits limités, secrets hors dépôt, supprimer les fixtures.

## Limites et pistes d'amélioration
- MFA : le champ `secretMFA` (chiffré) est prêt ; brancher `scheb/2fa-bundle` (TOTP) pour les rôles médecin/admin.
- Disponibilités des médecins (créneaux/horaires) : seul le contrôle anti-chevauchement est implémenté ; ajouter une entité `Disponibilite` si l'encadrant le demande.
- Accès médecin « bris de glace » (urgence, avec justification journalisée) ; rotation de la clé de chiffrement ; journal d'audit en écriture seule au niveau base (droits SQL) ou signé/chaîné pour l'intégrité ; gestion CRUD des spécialités ; réinitialisation de mot de passe.

## Répartition suggérée
1. Patients, rendez-vous, modèle de données : `Entity/`, `PatientController`, `RendezVousController`, `RendezVousRepository`.
2. Authentification, rôles, contrôle d'accès, tests de sécurité : `security.yaml`, `Security/`, `AdminController`, `tests/`, ZAP.
3. Consultations, tableau de bord, journalisation et alertes : `ConsultationController`, `DossierController`, `DashboardController`, `AuditLogger`, `SecuritySubscriber`.
Relecture croisée du code et test commun des permissions.
# Clinicmanager
# Clinicmanagerdesign
