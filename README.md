# Scolaris — Application de gestion d'une école

Projet BDR & SQL — CDP IT 3, 2026-2027 — **Sujet 2**
Binôme : **AMAOU-TALLE Kevin** et **LARE George**

Application web de gestion d'un établissement scolaire ou universitaire : élèves (ou
étudiants), classes (ou promotions), enseignants, matières (ou UE), notes, paiements,
bulletins (ou relevés de notes), avec **exports PDF** et **assistant de préconfiguration**.

---

## Contenu du dossier

| Dossier | Contenu |
|---|---|
| `01_Base_de_donnees/` | `gestion_ecole.sql` (création de la base, tables, contraintes, vue et données d'exemple), `requetes_exemples.sql` (requêtes SQL commentées) et `repartir_de_zero.sql` (efface la démo pour une nouvelle école) |
| `02_Application/` | Code source de l'application PHP (PHP 8 + PDO + MariaDB) |
| `03_Diagrammes/` | MCD et MLD (Merise) |
| `04_Rapport/` | Rapport de présentation du projet (Word et PDF) |

---

## Installation et lancement

Prérequis : **XAMPP** (PHP 8.2+, MariaDB 10.4+) installé sur le PC.

1. **Démarrer MariaDB** (XAMPP Control Panel, ou automatiquement par le lanceur).
2. **Importer la base de données** (une seule fois) :
   - avec phpMyAdmin : créer/importer le fichier `01_Base_de_donnees/gestion_ecole.sql`, ou
   - en ligne de commande :
     ```
     D:\Datas\xamp\mysql\bin\mysql.exe -h 127.0.0.1 -P 3306 -u root -p < "01_Base_de_donnees\gestion_ecole.sql"
     ```
     (chemin de l'exemple : XAMPP installé dans `D:\Datas\xamp` ; adaptez-le à votre PC)
3. **Vérifier la connexion** dans `02_Application/config/database.php`
   (hôte, port, nom de la base, utilisateur, mot de passe). Le fichier fourni contient un
   mot de passe fictif (`VOTRE_MOT_DE_PASSE`) : remplacez-le par celui de votre MySQL local
   (sous XAMPP, il est souvent vide : `''`).
4. **Lancer l'application** :
   - double-cliquer sur `02_Application/demarrer_application.bat` : le navigateur s'ouvre sur
     `http://127.0.0.1:8000/login.php` et la fenêtre noire fait tourner le serveur PHP
     (la fermer arrête l'application) ; ou
   - en ligne de commande :
     ```
     "D:\Datas\xamp\php\php.exe" -S 127.0.0.1:8000 -t "02_Application"
     ```

La base livrée est déjà préconfigurée en **Collège & lycée** (Complexe scolaire Les Palmiers,
année 2026-2027, notes sur 20) avec des données de démonstration et deux comptes (voir
« Comptes de démonstration »). Pour découvrir l'assistant de préconfiguration, ouvrir
**Configuration** (compte administrateur) puis « Réinitialiser ».

**Pour une nouvelle école ou université** : exécuter une fois
`01_Base_de_donnees/repartir_de_zero.sql` (il efface les données de démonstration et les
comptes ; la table `niveau` est conservée), puis ouvrir l'application : la page de connexion
propose **Créer le compte administrateur** (première utilisation).

---

## Première utilisation : compte administrateur puis préconfiguration

1. **Créer le compte administrateur** : tant qu'aucun compte n'existe, la page de connexion
   affiche le bloc **« Première utilisation ? »** avec le bouton **Créer le compte
   administrateur** (nom complet, identifiant, mot de passe et confirmation). Dès ce premier
   compte créé, l'inscription est fermée (HTTP 403) : la page de connexion garde un bouton
   **Créer un compte** qui explique que les autres comptes sont créés par l'administrateur
   (menu Système → Utilisateurs).
2. **L'assistant de préconfiguration** s'ouvre alors (4 étapes) :

   - **Type d'établissement** : École primaire (CP1 → CM2), Collège (6ème → 3ème), Lycée
     (2nde → Terminale), Collège & lycée, ou Université (Licence 1 → Master 2).
   - **Identité de l'établissement** : nom, année scolaire (ou académique) et barème des notes
     (sur 20 ou sur 10).
   - **Niveaux à ouvrir** : chaque niveau coché crée automatiquement sa classe (ou promotion).
   - **Matières (ou UE) à créer** : listes proposées par défaut, à décocher ou modifier ensuite.

3. **Ajouter les agents** : menu **Système → Utilisateurs** (administrateur). L'écran liste
   les comptes et permet d'ajouter à tout moment un **Agent de scolarité** ou un
   **Administrateur** (identifiant unique, mot de passe haché). Chaque agent se connecte
   ensuite avec son propre identifiant.

L'application adapte alors tout seule :

- les **niveaux** proposés (table `niveau`, rattachés à un cycle) ;
- le **vocabulaire** : élève ou étudiant, classe ou promotion, matière ou UE, bulletin ou
  relevé de notes ;
- le **barème** des notes : 0 à 20, ou 0 à 10 pour une école primaire, affiché partout.

Tant que la configuration n'est pas faite, un agent qui se connecte voit la page
« Application en cours de configuration ».

La page **Configuration** (administrateur) résume l'établissement (type, année, barème,
vocabulaire, contenu de la base) et permet de **réinitialiser** la configuration pour
rechoisir un type d'établissement (les données sont alors effacées, les comptes restent).

---

## Comptes de démonstration

| Rôle | Identifiant | Mot de passe |
|---|---|---|
| Administrateur | `admin` | `admin123` |
| Agent de scolarité | `agent` | `agent123` |

Les mots de passe sont stockés **hachés (bcrypt)** dans la table `utilisateur`.
La page de connexion n'affiche plus ces identifiants : ils sont donnés ici uniquement pour
la démonstration.

---

## Rôles des utilisateurs

- **Administrateur** : accès complet — gestion des élèves, classes, enseignants, matières,
  notes et paiements (ajout, modification, suppression), page Configuration, écran
  **Utilisateurs** (création des comptes agents ou administrateurs).
- **Agent de scolarité** : consultation de toute l'école ; il peut inscrire et modifier les
  élèves, saisir et modifier les notes et les paiements, consulter les bulletins et
  télécharger les PDF. Il ne gère ni les classes, ni les enseignants, ni les matières,
  ni la configuration, ni les utilisateurs, et ne supprime rien.

---

## Fonctionnalités

- **Tableau de bord** : cartes de synthèse (effectifs, places disponibles, enseignants,
  paiements encaissés), actions rapides, effectifs par classe (jauge de remplissage),
  alertes (élèves sans note, élèves sans paiement de scolarité), derniers paiements,
  dernières notes, classement des meilleurs élèves.
- **Élèves** : liste, recherche, filtre par classe, inscription, modification, suppression
  (administrateur, si l'élève n'a ni note ni paiement), accès direct au bulletin.
- **Classes** : liste avec effectif et jauge, recherche, filtre par niveau, ajout,
  modification, suppression (administrateur, si la classe est vide), désignation d'un
  professeur titulaire, lien vers les élèves de la classe.
- **Enseignants** : liste, recherche, ajout, modification, suppression (administrateur, si
  l'enseignant n'est pas titulaire d'une classe), choix des matières enseignées (relation
  n,n).
- **Matières (UE)** : liste avec nombre d'enseignants, nombre de notes et moyenne de la
  matière, ajout, modification, suppression (administrateur, si la matière n'a pas de note).
- **Notes** : saisie et modification (de 0 au barème : 20, ou 10 au primaire), filtres par
  classe, matière et élève, suppression (administrateur).
- **Paiements** : enregistrement et modification des frais (inscription, scolarité,
  cantine, transport, autre), filtres par classe, type et élève, total affiché,
  suppression (administrateur), **reçu de paiement PDF** téléchargeable sur chaque ligne.
- **Bulletins (relevés de notes)** : liste triée par classe et moyenne, bulletin par élève
  (notes par matière, moyenne de la matière, moyenne générale pondérée, rang dans la
  classe, mention et appréciations), **téléchargement PDF** et impression.
- **Exports PDF** : documents mis en page par l'application elle-même (aucune bibliothèque
  externe) — bulletin / relevé de notes (`pdf_bulletin.php?id=…`, ex.
  `bulletin-TCHALLA-Ama-6eme-A.pdf`) et reçu de paiement (`pdf_recu.php?id=…`, ex.
  `recu-EL-2026-001-0001.pdf`) avec montant en lettres, numéro de reçu et emplacement de
  signature.
- **Configuration** : résumé de l'établissement, contenu de la base, réinitialisation.
- **Comptes et utilisateurs** : création du premier compte administrateur à la première
  utilisation (inscription ouverte uniquement tant qu'aucun compte n'existe), puis écran
  **Utilisateurs** (administrateur) pour lister les comptes et ajouter des agents de
  scolarité ou des administrateurs à tout moment.

---

## Règles de gestion appliquées

1. Le matricule d'un élève, le matricule d'un enseignant, le code d'une classe et le code
   d'une matière sont uniques.
2. Un élève appartient à une seule classe ; une classe appartient à un niveau du cycle de
   l'établissement configuré.
3. Une classe ne dépasse pas sa capacité ; sa capacité ne peut pas descendre sous son
   effectif actuel.
4. Une note est comprise entre 0 et le **barème** de l'établissement (20 par défaut, 10 pour
   le primaire), avec 2 décimales au maximum.
5. La moyenne d'une matière est la moyenne de ses notes ; la moyenne générale est la
   moyenne des notes pondérée par le coefficient de chaque matière, arrondie à 2 décimales.
6. Un paiement a un montant strictement positif et un type de frais défini.
7. Suppression bloquée : un élève qui a des notes ou des paiements, une classe qui a des
   élèves, une matière qui a des notes, un enseignant titulaire d'une classe ne peuvent
   pas être supprimés.
8. Une classe a au plus un professeur titulaire (facultatif) ; un enseignant peut être
   titulaire de plusieurs classes.
9. Authentification obligatoire ; l'administrateur a un accès complet, l'agent de
   scolarité consulte tout et gère élèves, notes et paiements sans pouvoir supprimer ni
   gérer classes, enseignants, matières et configuration.
10. Aucune date future : inscription, évaluation, paiement, embauche.
11. La préconfiguration fixe le type d'établissement (primaire, collège, lycée, collège &
    lycée, université) : seuls les niveaux de ses cycles sont proposés, le barème par défaut
    est 10 au primaire et 20 sinon, et le vocabulaire s'adapte (élève/étudiant,
    classe/promotion, matière/UE, bulletin/relevé de notes).
12. Un compte a un identifiant unique et un mot de passe haché. Le premier compte
    (administrateur) est créé à la première utilisation ; l'inscription est ensuite fermée
    et seuls les administrateurs créent de nouveaux comptes (agent ou administrateur).

---

## Sécurité

- Requêtes SQL **préparées** (PDO) contre les injections SQL.
- Mots de passe **hachés** avec `password_hash()` (bcrypt) et vérifiés avec `password_verify()`.
- **Création de compte contrôlée** : `inscription.php` n'est accessible que tant qu'aucun
  compte n'existe (ensuite HTTP 403 « Création de compte fermée ») ; l'écran `utilisateurs.php`
  est réservé à l'administrateur (GET et POST) et n'accepte que les rôles agent ou admin.
- **Jeton CSRF** vérifié sur tous les formulaires POST.
- Échappement HTML systématique (`htmlspecialchars`) contre les injections XSS.
- Contrôle des **rôles** côté serveur (administrateur / agent de scolarité).
- Session régénérée à la connexion ; contrôle de la configuration avant toute page métier.
- **Transaction** SQL pour l'enregistrement d'un enseignant et de ses matières, et pour la
  configuration de l'établissement.
