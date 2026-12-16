# Documentation de progression — Vulcain

Suivi vivant du développement (exigé par le cahier des charges, §35).

## Étape en cours (mise à jour du 16/12/2026)

**Cap : Vulkain vendu comme application autonome.** Les liens avec d'autres logiciels
restent dans le code mais sont éteints par défaut (voir « Intégrations désactivables »
ci-dessous). Feuille de route décidée par le porteur, dans cet ordre :

1. **Nettoyage** (en cours) : intégrations isolées, documentation remise à jour.
2. **Vitrine et cadre légal** : page d'accueil avec tarifs, CGV/CGU, confidentialité,
   mentions légales.
3. **Parcours de démarrage** : base prête à l'emploi selon le secteur à l'inscription
   (types de véhicules, modèles de protocole).
4. Puis **paiement Stripe** (abonnements, passage essai → actif / impayé, factures).

Mis en attente : lien Itineris (étape 2), télématique Traccar (en attente d'un essai
avec des boîtiers).

Rappel : tout le Lot B (B1 à B4) et la Phase 3.3 sont terminés (sections plus bas) ;
cet en-tête ne l'indiquait plus depuis juillet.

## Intégrations désactivables (terminée — 16/12/2026)
- `config/integrations.php` + `App\Support\Integrations` : trois interrupteurs de
  plateforme, **éteints par défaut** — `VULKAIN_ITINERIS`, `VULKAIN_INTRA_CHATEL`,
  `VULKAIN_TELEMATICS` (après changement du `.env` : `php artisan config:clear`).
- Middleware `integration:<nom>[,<nom>…]` (404 si aucune des intégrations listées n'est
  active) posé sur : API v1 (véhicules/contrôles : Itineris ou intra-Chatel ; services et
  référentiels : intra-Chatel), jetons API et notifications sortantes dans les Réglages,
  écran Référentiels intra-Chatel, cron `/cron/webhooks`, réception Traccar
  `/ingest/traccar`, carte « Suivi flotte ».
- Éteint, intra-Chatel n'émet plus aucune notification (`Webhooks::dispatch`) et
  `vulcain:retry-webhooks` ne fait rien.
- Front : état partagé `integrations` (Inertia). Masqués quand éteints : entrée de menu
  « Suivi flotte », onglet Télématique de la fiche véhicule, champ IMEI, mentions
  Itineris (formulaire véhicule, « Transmis à Itineris » des protocoles de service).
- `phpunit.xml` allume les trois pour continuer à tester leur code ;
  `IntegrationSwitchTest` vérifie le comportement éteint.

## Septembre – octobre 2026 — travaux non consignés jusqu'ici (résumé d'après l'historique Git)
- **Terrain (PWA)** : écran véhicule refondu (tuiles, sections en pages dédiées), mode
  binôme (équipier partageant la session de service), « Mes événements », photos depuis la
  galerie, instructions d'installation iOS.
- **Prises et fins de service** : protocoles de service (portée en cascade, jauges en %),
  suivi de service, relevés kilométriques datés (le compteur ne recule jamais, saut de plus
  de 2 000 km à vérifier), plein de carburant.
- **Contrôle carrosserie** (activable dans les Réglages, éteint par défaut) : schéma 2D
  par modèle de véhicule, pointage des dégâts, contrôle obligatoire à la prise et à la fin
  de service.
- **Désinfection** : périodicité par protocole, affectée aux véhicules, modale guidée.
- **Modèles de véhicules** : plan d'entretien par motorisation, génération rétroactive des
  échéances ; délais d'alerte configurables ; cron par URL pour les hébergements sans PHP
  CLI (voir `docs/DEPLOIEMENT-PLESK.md`).
- **Sacs et emplacements scellés** (plomb numéroté), QR d'accès véhicule.
- **Consommables** : sortie depuis l'inventaire, réarmement, alerte de manquement.
- **Armement de référence par type de véhicule** et indicateur de conformité (fiche
  véhicule + tableau de bord Parc), volumes O2 et monitorage selon l'arrêté du
  20 avril 2026.
- **Oxygène embarqué** : catalogue de bouteilles (B2/B5/B11/B15), dotation par véhicule
  et de référence par type, niveaux relevés en service, tableau de bord flotte avec
  actions directes.
- **Matériel** : identifiants automatiques par type et par matériel, ajout de matériel
  par emplacement depuis la fiche véhicule, mode de suivi modifiable.
- **Tableaux de bord** : Parc véhicules, Pharmacie, Événements, RH / Congés ; congés avec
  calendrier de charge et limite d'absents simultanés.
- **Administration** : panel dédié, menu latéral réorganisé, réinitialisation de mot de
  passe et suppression (archivage) d'agent par l'admin, invitations par lien copiable,
  e-mails à la marque Vulkain.
- **Liens externes** (désormais désactivables, voir plus haut) : lien Itineris étape 1
  (`docs/LIEN-ITINERIS.md`), lien intra-Chatel (`docs/LIEN-INTRA-CHATEL.md`), télématique
  Traccar (`docs/TELEMATIQUE-TRACCAR.md`).

## Phase 5 — Notifications in-app (terminée)
- Table `notifications` (base de données, additive). Cloche + compteur de non-lus dans
  l'en-tête, panneau déroulant (marquer lu / tout marquer lu), redirection vers la cible.
- Déclencheur : **assignation d'un événement** → notification à l'assigné (`EventAssigned`),
  sauf auto-assignation. Partagé au front via `notifications` (Inertia).
- **Tests (+1 = 104) : l'assignation notifie bien l'assigné.**

## Phase 5 — Exports CSV (terminée)
- Export CSV (BOM UTF-8, séparateur `;`) du **catalogue matériel** et des **événements**,
  boutons « ⬇ CSV » sur les écrans concernés (visibles selon `exports.create`).
  **Tests (+2 = 103) : export matériel, refus vérificateur.**

## Multi-site — mise en évidence du site en mode « tous les sites » (terminée)
- En **affichage multi-site** (aucun site actif sélectionné + plusieurs sites accessibles),
  chaque **véhicule** affiche un **badge de site** mis en évidence (couleur de marque) ;
  « Sans site » signalé. En mode site unique, le badge reste discret.
- (Rappel : accès par utilisateur = « Périmètre de sites » sur la fiche utilisateur ;
  bascule / « Tous les sites » = sélecteur d'en-tête — déjà en place.)

## Durcissement autorisations Desk + commande reset-password (terminée)
- **Correctif de sécurité** : un gestionnaire de groupe ne peut agir que sur les
  organisations **de son groupe** — `PlatformAdmin::canManageOrganisation()` appliqué à
  l'abonnement (voir/éditer) et à la suspension ; **création d'organisation réservée à
  l'exploitant global**. (Comble une fuite introduite par le portail groupe.)
- Commande **`vulcain:reset-password`** (`--email`, `--organisation`, `--platform`) —
  saisie masquée, Argon2id.
- **Tests (+2 = 121) : gestionnaire bloqué hors de son groupe, autorisé dans son groupe.**

## Multi-entreprises — portail groupe (Desk) (terminée)
- Entité **`Group`** (entreprise) ; `organisations.group_id` + `platform_admins.group_id`
  (migration additive). Un admin plateforme **sans groupe = exploitant global** (voit tout) ;
  **avec groupe = gestionnaire de groupe** (ne voit que ses organisations).
- Desk : tableau de bord **filtré par groupe** pour les gestionnaires ; page **Groupes**
  (exploitant global) — créer un groupe, rattacher des organisations, créer un compte
  **gestionnaire de groupe**. Nav Desk (Organisations / Groupes).
- **Tests (+4 = 119) : création+rattachement, cloisonnement du gestionnaire, accès Groupes
  refusé au gestionnaire, création d'un gestionnaire.**

## Application des limites de plan (terminée)
- Service `PlanLimits` : bloque la création au-delà du quota du plan (utilisateurs —
  actifs + invitations en attente —, véhicules, sites) avec un message clair invitant à
  faire évoluer l'abonnement. Sans abonnement / plan illimité : aucune limite.
- **Test (+1 = 115) : quota Découverte bloque un 2ᵉ site.**

## Desk — Abonnements par organisation (terminée)
- **Plans** (`Découverte` / `Standard` / `Pro`) avec limites (utilisateurs / véhicules /
  sites) + prix indicatif ; **statuts** (essai / actif / impayé / suspendu / résilié).
  Facturation (Stripe) toujours différée.
- Table `subscriptions` (1:1 organisation), création automatique (provisioning + seed
  idempotent, essai 30 j sur Découverte).
- **Page de gestion dédiée** dans le Desk (`/platform/organisations/{id}/subscription`) :
  plan, statut, échéance, notes commerciales, et **usage vs limites** (barres). Colonne
  Abonnement + accès depuis le tableau de bord Desk.
- **Tests (+4 = 114) : création auto à la provision, affichage, mise à jour, accès Desk requis.**

## Multi-sites (2/2) — Cloisonnement utilisateur + sélecteur de site (terminée)
- **Rattachement utilisateur ↔ sites** (fiche utilisateur) : périmètre par site ; aucun
  coché = accès à tout (règle « mixte » : admins non rattachés voient tout).
- **Sélecteur de site** dans l'en-tête (session `current_site_id`, route `site-switch`),
  partagé via `siteContext`. `SiteScope::forUser` combine périmètre utilisateur + site actif.
- **Filtrage** de la liste des véhicules par le périmètre effectif.
- **Tests (+1 = 110) : un utilisateur restreint à un site ne voit que ses véhicules.**

## Multi-sites (1/2) — Sites + rattachement des véhicules (terminée)
- Entité **`Site`** (centre / dépôt / autre) sous une organisation ; tables `sites`,
  `site_user` (périmètre utilisateur), colonnes `site_id` sur `vehicles` et `locations`
  (migration additive). Permission **`sites.manage`** (admin) — resync via `db:seed`.
- Écran **Sites** (CRUD) sous Configuration ; rattachement d'un **véhicule à un site**
  dans son formulaire. `User::accessibleSiteIds()` (null = voit tout) posé pour le
  cloisonnement (2/2). **Tests (+4 = 109) : création site, refus vérificateur, véhicule↔site,
  cloisonnement inter-organisation.**

## Phase 5 — Palette de recherche temps réel (terminée)
- Palette type « command-K » (popup) : ouverture via le bouton d'en-tête ou **⌘/Ctrl+K**,
  recherche **en temps réel** (débouncée, endpoint JSON `/search/suggest`), résultats
  **groupés par type**, navigation clavier (↑↓, Entrée, Échap) + clic. La page `/search`
  reste disponible en repli. **Test (+1 = 105) : suggest JSON groupé.**

## Phase 5 — Recherche globale (terminée)
- Barre de recherche dans l'en-tête + page de résultats (`/search`) groupés par catégorie
  (Matériel, Véhicules, Protocoles, Événements). Chaque catégorie n'apparaît que si
  l'utilisateur a la permission correspondante. **Tests (+2 = 101) : résultat matériel,
  filtrage par permission.**
- Correctif : `config/inertia.php` (`pages.paths` → `resources/js/Pages`, majuscule) — le
  défaut du package pointait sur `js/pages` (casse), cassant la résolution des pages.

## Phase 5 (1/?) — Rapport imprimable / PDF d'un protocole (terminée)
- Vue dédiée print-friendly (`protocols/report.blade.php`) : en-tête organisation, types,
  cible, vérificateur, compteurs, tableau par emplacement (anomalies surlignées),
  observations, zones de signature. Bouton « Imprimer / PDF » sur l'écran protocole
  (impression navigateur → PDF, zéro dépendance). **Test (+1 = 99) : rapport imprimable.**
- Correctif ops : entrypoint `chmod -R a+rwX storage bootstrap/cache` (+ création des
  sous-dossiers) — évite l'échec de compilation des vues (droits du bind mount).

## Phase 4 — Détail événement : assignation, commentaires, réparations (terminée)
- Modale de détail sur les cartes Kanban : **assignation** (à un utilisateur), **fil de
  commentaires** (table `event_comments`, additive), et — volet **réparations** — action de
  changement de **statut du matériel rattaché** (en réparation / HS / à remplacer /
  conforme…), tracée dans l'activity log.
- **Tests (+2 = 98 au total, verts)** : ajout de commentaire, mise à jour du statut matériel.

## Phase 4 — Alertes stock / péremption + FEFO pharmacie (terminée)
- Tableau de bord : cartes d'**alerte** cliquables (périmés, péremption < 30 j, stock bas,
  événements ouverts) — comptées côté serveur (`StockLot`, seuils matériel, événements).
- Pharmacie : tri **FEFO** (péremption la plus proche d'abord) + surlignage périmé/proche.

## Pharmacie — déclaration rapide des consommables (terminée)
- Espace **Pharmacie** (permission `pharmacy.manage`) : liste des consommables (stock,
  seuil, péremption la plus proche) + **déclaration rapide** d'un consommable (matériel
  suivi par lot). Les lots se gèrent ensuite depuis la fiche matériel. Gestion admin
  dédiée à venir. Entrée de menu « Pharmacie ». **Tests (+2 = 96 au total, verts)**.

## Phase 4 (1/2) — Événements + Kanban (terminée)
- Table `events` (type anomalie/réparation/autre, statut, priorité, rattachements
  véhicule/matériel/protocole, auteur, assigné). Migration **additive** (simple `migrate`).
- **Génération automatique** : à la validation d'un protocole, chaque anomalie devient un
  événement (`AnomalyEvents`), sans doublon ; HS/absent → priorité haute.
- **Tableau Kanban** (`Events/Index`) : colonnes À traiter / En cours / Résolu / Fermé,
  cartes (type, priorité, véhicule/matériel/assigné), déplacement ←/→ (tactile), création
  manuelle, suppression. Entrée de menu « Événements » (permission `anomalies.manage`).
- **Tests (+3 = 94 au total, verts)** : anomalie → événement, création, passage en colonne
  close (resolved_at).

## Phase 3.3 — Finalisation d'un protocole (terminée)
- **Récapitulatif** avant validation (modale) : contrôlés / non contrôlés / anomalies.
- **Observation obligatoire** sur chaque anomalie (série ou quantité/consommable) —
  bloquant à la validation, champ surligné en rouge tant qu'il manque.
- **Validation → verrouillage** : statut `validated`, `validated_at`, `duration_seconds`
  (durée lisible affichée). Écran en lecture seule ensuite.
- **Autosave débounced** pour la saisie des observations ; bannière d'erreur (flash.error).
- Sans changement de schéma (colonnes déjà présentes).
- **Tests (+1 = 92 au total, verts)** : validation refusée sans observation puis
  verrouillage avec durée.

## Lot B4 — Exécution différenciée matériel / consommable / quantité (terminé)
- Le snapshot éclate chaque matériel selon sa nature :
  - **série** : une ligne PAR n° de série attendu → états **Présent / Absent / Présent
    avec anomalie** (enum `ProtocolSerialState`) + **photo facultative** en cas d'anomalie
    (stockée sur le disque public, `storage:link` ajouté à l'entrypoint) ;
  - **consommable** : compter + **péremption la plus proche** à saisir, **dernière date
    connue en repère** (bouton de report rapide). L'exigence de péremption suit le réglage
    B2 : toujours en fixe, en mobile seulement si l'organisation la suit ;
  - **quantité** : +/- + états (inchangé).
- Champs `protocol_items` : `serial_number`, `last_known_expiry`, `expiry_required`,
  `observed_expiry`, `photo_path`. Écran tactile réécrit avec 3 types de cartes.
- Validation d'exécution branchée sur la nature (états série vs conforme/manquant…).
- **Tests (+2 = 91 au total, verts)** : éclatement série 1 ligne/n° série, exigence de
  péremption suivant le réglage mobile.

## Lot B3 — Cible de protocole par périmètre + exclusions (terminé)
- Un modèle de protocole ne cure plus le matériel à la main : il définit une **cible**
  = un **véhicule** (tout le matériel embarqué) OU un **emplacement** (+ « inclure les
  emplacements enfants »). Champs `scope_type`, `scope_id`, `include_children`.
- Service `ProtocolScope` : résout emplacements → matériels du périmètre (moins les
  `excluded_material_ids`), le véhicule déduit et le libellé de cible.
- `ProtocolSnapshot` réécrit : au démarrage, fige les matériels du périmètre. Les
  protocoles sur emplacement fixe / dépôt sont réservés aux gestionnaires.
- Éditeur de modèle : réglages (cible, types, fréquence) + **liste du périmètre** avec
  cases à cocher pour **exclure** un matériel. Table `protocol_template_items` supprimée.
- **Tests adaptés (89 au total, verts)** : création cible véhicule, exclusion, snapshot
  de périmètre immuable, autorisation vérificateur.

## Lot B2 — Réglage : suivi des péremptions en mobile (terminé)
- Réglage d'organisation `track_expiry_in_mobile` (stocké dans `organisations.settings`,
  **activé par défaut**) — `Organisation::tracksExpiryInMobile()`.
- Écran **Réglages** (permission `settings.manage`) avec l'option ; partagé au front via
  `tenant.settings` (consommé par l'exécution des protocoles au lot B4).
- **Tests (+3 = 90 au total, verts)** : défaut à vrai, désactivation par l'admin, accès refusé.

## Lot B1 — Emplacements mobile/fixe + chemin parent + matériel-conteneur (terminé)
- Emplacements typés **mobile** (à bord d'un véhicule) / **fixe** (dépôt, pièce de stock)
  — enum `LocationKind`. Colonne `kind` + rétro-remplissage (véhicule ⇒ mobile, sinon fixe).
- Un **matériel peut héberger un emplacement** (`holder_material_id`) : ex. la pochette d'un
  Lifepak 15 qui contient du consommable.
- Helper `Location::fullPath()` → « Véhicule › Parent › Emplacement » (préfixe véhicule pour
  le mobile, remontée de la hiérarchie). Affiché sur l'écran **Emplacements** et le
  **catalogue matériel** (matériel, exemplaires, lots).
- Écran Emplacements refondu : nature mobile/fixe (le véhicule ne s'affiche qu'en mobile),
  parent, matériel hôte, badges de nature, chemin complet.
- **Tests (+3 = 87 au total, verts)** : création fixe, véhicule requis en mobile, `fullPath`.

## Renommage « Inventaire » → « Protocole » + types (terminé)
- L'« inventaire » n'est plus le concept racine : c'est désormais un **type** parmi d'autres
  au sein d'un **Protocole**. Un modèle de protocole porte un ou plusieurs types
  (`inventaire`, `verification`, `controle_vehicule` — enum `ProtocolType`, extensible).
- Renommage complet du code : tables `protocol_templates` / `protocol_template_items` /
  `protocols` / `protocol_items`, modèles `Protocol*`, domaine `App\Domain\Protocol\*`,
  contrôleurs, routes (`/protocols`), permissions `protocols.perform | protocols.manage`,
  pages Vue `Pages/Protocols/*`, menu latéral « Protocoles ».
- Colonne `types` (JSON) sur le modèle **et** figée dans l'instantané du protocole réalisé ;
  cases à cocher côté admin (création + éditeur), badges de types côté liste/exécution.
- **84 tests verts**, build + Pint OK.

## Phase 3.2 — Réalisation d'inventaire (terminée)
- Tables `inventories` + `inventory_items` avec **instantané (snapshot) immuable** au
  démarrage : nom matériel/emplacement, quantité attendue, mode de suivi copiés — le
  catalogue peut changer sans jamais altérer un inventaire.
- **Démarrage** depuis un modèle (vérificateur limité à ses véhicules autorisés).
- **Écran tactile** (par emplacement) : quantité présente +/−, états Conforme / Manquant /
  HS / À remplacer, observation, progression ; enregistrement par élément.
- Consultation en lecture seule des inventaires validés ; un brouillon d'un autre
  vérificateur n'est pas ouvrable.
- Tableau de bord : compteur d'inventaires (total / en cours).
- Permission `inventories.perform | inventories.manage` ; anti-IDOR.
- **Tests (5, 84 au total, verts)** : snapshot immuable, accès véhicule autorisé,
  enregistrement, verrouillage post-validation, cloisonnement des brouillons.

## Phase 3.1 — Modèles d'inventaire + planification (terminée)
- Tables `inventory_templates` (véhicule, fréquence, version, actif) +
  `inventory_template_items` (matériel, emplacement, quantité attendue, ordre, photo requise).
- Fréquences (`InventoryFrequency` : quotidienne → trimestrielle + personnalisée avec jours).
- Écran **Modèles** (liste + création) et **éditeur** (réglages + éléments à contrôler,
  ajout depuis le catalogue, quantité inline, retrait). Permission `templates.manage`.
- **Version incrémentée** aux modifications de structure (préparation des snapshots immuables).
- Validations cloisonnées (véhicule/matériel/emplacement de l'organisation), anti-IDOR.
- Démo : « Inventaire hebdomadaire VSAV » avec 4 éléments.
- **Tests (5, 79 au total, verts)**.

## Phase 2.7 — Historique des actions (terminée)
- Table `activity_logs` (acteur, sujet polymorphe, action, valeurs avant→après, horodatage).
- Trait `RecordsActivity` : journalise automatiquement création / modification / suppression
  des véhicules, emplacements, matériels, exemplaires et lots (acteur + diff des champs,
  secrets exclus).
- **Historique par ressource** : sur la fiche matériel (matériel + ses exemplaires/lots) et
  la fiche véhicule (véhicule + emplacements + matériels).
- **Journal global** (`/activity`, permission `history.view`) + composant `HistoryList`.
- Cloisonné par organisation ; base du journal d'audit (§24).
- **Tests (4, 74 au total, verts)** : enregistrement création/modification (diff), cloisonnement,
  accès page, acteur.

## Phase 2.6 — Page véhicule dédiée (terminée)
- **Hub par véhicule** (`/vehicles/{id}`) : en-tête (type, statut, indicatif, immat., centre,
  km, utilisateurs autorisés), bandeau d'**alertes** (lots périmés, péremption < 30 j, sous
  seuil, non conformes), puis le **matériel groupé par emplacement** (suivi, stock/théorique,
  péremption, état). Liens vers les fiches matériel.
- Accès depuis les cartes véhicule (« Voir la fiche » / nom cliquable).
- **Test** de rendu + agrégation par emplacement (70 au total, verts).

## Phase 2.5 — Suivi du matériel (terminée)
- **3 modes de suivi** par matériel : `quantity` (stock courant `current_qty`),
  `serial` (exemplaires `material_items` avec n° de série/état/prochain contrôle),
  `lot` (`stock_lots` avec n° de lot, quantité, **péremption** — base FEFO).
- **Page détail matériel** adaptée au mode : réglage du stock / gestion des exemplaires /
  gestion des lots (alertes péremption < 30 j et périmé).
- Stock calculé selon le mode ; alerte sous seuil minimal.
- Anti-IDOR sur exemplaires et lots (autre organisation → 404).
- Démo enrichie : DSA (unitaire), Sérum physiologique (2 lots dont un proche péremption).
- **Tests (6, 69 au total, verts)**.

## Phase 2.3 — Emplacements (terminée)
- Hiérarchie parent/enfant, rattachement véhicule ou réserve globale, ordre, actif.
- Écran table + panneau de création ; validations cloisonnées ; anti auto-parent. 4 tests.

## Phase 2.4 — Catalogue matériel + catégories (terminée)
- Tables `material_categories` + `materials` (référence, catégorie, emplacement, mode de
  suivi quantité/unité, quantités théorique/min, n° série, péremption, prochain contrôle,
  statut, observations, soft delete) + enum `MaterialStatus` (conforme / manquant / HS /
  à remplacer / en réparation / indisponible). Index prêts pour QR/codes-barres.
- Écran Matériel : table + **mise à jour rapide du statut** (avec note), formulaire d'ajout,
  gestion des catégories, édition complète en modale (permission `catalog.manage`).
- Validations cloisonnées (catégorie/emplacement de l'organisation), anti-IDOR.
- **Données de démonstration** (org « demo ») : VSAV 01, 3 emplacements, 3 catégories,
  3 matériels (Collier cervical, Couverture de survie, BAVU).
- **Tests (7, 63 au total, verts)**.

## Phase 2.2 — Véhicules + affectations (terminée)
- Table `vehicles` (type, indicatif, immatriculation, centre, statut, mise en service,
  kilométrage, observations, soft delete) + statuts (`VehicleStatus` : disponible /
  indisponible / maintenance / réparation / réformé).
- Écran **Véhicules** en cartes (thème du secteur), CRUD via modale (permission
  `vehicles.manage`), suppression logique.
- **Affectations** utilisateurs↔véhicules (`vehicle_user`) : seuls les utilisateurs de
  l'organisation peuvent être affectés (les IDs étrangers sont ignorés).
- Anti-IDOR : binding cloisonné (véhicule d'une autre organisation → 404).
- **Tableau de bord** enrichi : compteurs véhicules / disponibles / utilisateurs actifs.
- **Tests (6, 52 au total, verts)** : accès (manager/refus), CRUD, affectations (filtrage
  inter-organisation), IDOR.

## Phase 2.1 — Administration des utilisateurs (terminée)
- Écran **Utilisateurs** (permission `users.manage`) : liste + recherche (nom/e-mail),
  rôle, statut, dernière connexion.
- **Invitation** d'un utilisateur avec choix du rôle (réutilise le flux d'invitation sécurisé).
- **Édition** (grade, rôle, actif/inactif) via modale ; garde-fou **anti auto-verrouillage**
  (impossible de retirer son propre accès administrateur).
- **Invitations en attente** : renvoyer / annuler.
- Anti-IDOR : binding de route cloisonné (utilisateur d'une autre organisation → 404).
- Notification d'invitation rendue **générique** (libellé du rôle).
- **Tests (6, 46 au total, verts)** : accès (admin/refus), invitation, édition rôle/statut,
  garde-fou self, IDOR inter-organisation.

## Phase 1.3 (partie 2) — Espace exploitant « Desk » + invitations (terminée)
- Modèle `PlatformAdmin` + **guard `platform`** (session), strictement séparé du métier ;
  table centrale `platform_admins`.
- **Desk** sur le domaine central (préfixe `/platform`, middleware `central`) : connexion
  exploitant, **tableau des organisations** (secteur, statut, nb utilisateurs), **création
  d'organisation** (choix du secteur), suspension/réactivation.
- **Provisionnement** (`OrganisationProvisioner`) : création + rôles + **invitation du 1er
  administrateur** (transaction).
- **Invitations** (`invitations`, `InvitationService`) : jeton haché SHA-256, usage unique,
  expirable, cloisonné ; lien vers le sous-domaine de l'organisation ; page d'activation
  (l'invité définit son mot de passe → devient administrateur, aucun mot de passe par défaut).
- Commande `vulcain:create-platform-admin` (mot de passe masqué, min. 12 car. mixtes).
- Redirection des invités : `/platform/*` → login Desk ; sinon login tenant.
- **Tests (10 nouveaux, 40 au total, verts)** : accès Desk (central vs tenant, guard séparé),
  provisionnement (rôles + invitation + notification, slug unique), acceptation (devient
  admin, usage unique, expiré, cloisonné par organisation).

## Phase 1.3 (partie 1) — RBAC dynamique + secteurs (terminée)
- **RBAC** via spatie/laravel-permission en mode « teams » : rôles **cloisonnés par
  organisation** (clé `organisation_id`), permissions globales, contexte synchronisé avec
  le `TenantContext`.
- 3 rôles métier : Administrateur (accès complet), Responsable pharmacie, Vérificateur ;
  catalogue de 17 permissions (`app/Domain/Identity/Rbac.php`), provisionnées par organisation.
- Permissions/rôles partagés à l'UI (menu adapté au rôle) ; middleware `permission`/`role`
  (vérif. **côté serveur**).
- **Verticalisation (secteurs)** : champ `secteur` sur l'organisation + abstraction
  `SectorProfile` (SDIS, ambulance privée, AASC) — vocabulaire, sous-titre et **branding
  (couleur d'accent) par secteur**, appliqués via variable CSS `--brand`.
- Commandes : `vulcain:create-user --role=…` et `vulcain:grant-role` (rôle à un utilisateur
  existant), mot de passe masqué.
- Données de démo : 4 organisations sur 3 secteurs (demo, caserne-nord, ambulance-sud,
  protection-civile), rôles provisionnés.
- **Tests (5 RBAC, 30 au total, verts)** : permissions par rôle, admin=toutes, rôles
  cloisonnés par organisation, middleware permission (autorisé/refusé).

## Reste en Phase 1.3 (partie 2)
- Espace **super-admin plateforme** (domaine central) : liste + **provisionnement
  d'organisations** (avec choix du secteur).
- **Invitation du 1er administrateur** (lien sécurisé, il définit son mot de passe).
- Commande `vulcain:create-platform-admin`.

## Phase 1.2 — Authentification (terminée)
- Champs utilisateur étendus (prénom, nom, identifiant, grade, actif/inactif, dernière
  connexion, avatar, suppression logique) ; e-mail et identifiant uniques **par organisation**.
- Connexion / déconnexion **cloisonnées** (Auth::attempt filtré par le scope tenant + `is_active`).
- Rotation de l'ID de session après connexion ; comptes inactifs bloqués.
- **Blocage temporaire** après N échecs via table `login_attempts` (+ rate limiter HTTP).
- Mot de passe oublié → **jeton haché SHA-256, à usage unique, expirable, cloisonné**
  (table `password_reset_tokens` scellée par organisation).
- Changement de mot de passe (vérifie l'actuel), édition de profil (e-mail unique/org).
- **Sessions actives listées et révocables** (pilote base de données).
- Front Inertia/Vue : `GuestLayout`, `AppLayout` (menu latéral + barre — thème sapeurs-pompiers),
  pages Login / ForgotPassword / ResetPassword / Dashboard / Profil.
- Commande sécurisée `vulcain:create-user` (mot de passe saisi masqué, jamais par défaut).
- **Tests (16 nouveaux, 25 au total, verts)** : connexion cloisonnée, échec, cross-tenant,
  compte inactif, lockout, déconnexion, reset (haché, usage unique, expiré, mauvais jeton,
  cloisonné), profil (unicité e-mail/org), changement de mot de passe, révocation de session.

## Phase 1.1 — Multi-tenant (terminée)
- Table centrale `organisations` (slug = sous-domaine, statut, settings JSON, soft delete).
- `users` cloisonné : colonne `organisation_id`, e-mail unique **par organisation**.
- `TenantContext` (singleton) + `OrganisationScope` (scope global) + trait `BelongsToOrganisation`
  (remplit `organisation_id` à la création, jamais en mass assignment).
- Middleware `ResolveTenant` : résolution par sous-domaine (404 inconnue, 403 suspendue),
  domaine central = espace plateforme.
- Garde-fou anti-fuite : lecture d'un modèle cloisonné sans contexte en HTTP → exception.
- Partage Inertia de l'organisation courante + utilisateur (données minimales).
- **Tests (9, tous verts)** : cloisonnement des lectures, blocage IDOR inter-tenant,
  remplissage auto de `organisation_id`, exception hors contexte, modes `runFor`/`runCrossTenant`,
  résolution par sous-domaine (OK / 404 / 403 / central).
- Vérif HTTP live : central 200, tenants connus 200, sous-domaine inconnu 404.

## Fonctionnalités terminées
- Analyse complète du cahier des charges (36 sections) + architecture SaaS (Mission 1).
- **Phase 0 — Socle** :
  - Laravel 13.18 (PHP 8.3), skeleton opérationnel.
  - Front **Inertia + Vue 3 + Tailwind** : build OK (755 modules), page d'accueil rendue via HTTP 200.
  - **Argon2id** configuré et vérifié comme algorithme de hachage par défaut.
  - Stack **Docker** (Nginx + PHP-FPM 8.3 + PostgreSQL 16 + Redis + worker de file + Vite).
  - CI GitHub Actions (composer, npm build, migrations PostgreSQL, Pint, tests).
  - `.env.example` durci (Argon, cookies, sessions en base, hôtes Docker), README d'installation.

## Fichiers créés (Phase 0, principaux)
- `docker/php/Dockerfile`, `docker/php/php.ini`, `docker/nginx/default.conf`, `docker-compose.yml`.
- `.github/workflows/ci.yml`, `README.md`.
- `config/hashing.php` (Argon2id), `bootstrap/app.php` (middleware Inertia).
- `resources/js/app.js`, `resources/js/Pages/Welcome.vue`, `resources/views/app.blade.php`, `vite.config.js`.
- `app/Http/Middleware/HandleInertiaRequests.php`, `routes/web.php`.

## Migrations exécutées
- Migrations Laravel de base (users, cache, jobs, sessions) — vérifiées localement (SQLite).
- Aucune table métier encore créée (elles arrivent en Phase 1).

## Tests ajoutés / résultats
- Vérifications manuelles Phase 0 : build front OK, boot HTTP 200, Argon2id opérationnel.
- Tests automatisés : à compléter dès la Phase 1 (multi-tenant, auth, RBAC).

## Décisions techniques
- Voir `docs/architecture.md` §8.

## Décisions validées (2026-07-06)
- Frontend : Inertia + Vue 3 + Tailwind.
- Isolation : base partagée + `organisation_id`.
- SaaS : structure abonnements/quotas + espace exploitant ; paiement (Stripe) reporté.
- Accès : sous-domaine par organisation + self-host Docker mono-tenant.

## Problèmes connus
- Aucun. En attente du feu vert pour démarrer la Phase 0.

## Prochaine étape
- Après confirmation : **Phase 0 — Initialisation du projet**, puis **Phase 1 — fondation
  multi‑tenant, authentification, RBAC**.
