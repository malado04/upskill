# LMS Pikine Nord

Plateforme de formation en ligne de la Mairie de Pikine Nord.
Refonte complète sur **Laravel 13 + Inertia + Vue 3 + Tailwind CSS 4**, d’après la maquette validée.

## Ce que contient l’application

| Espace | Pages |
| --- | --- |
| Public | Accueil (cycles du préscolaire à l’université, matières), catalogue avec recherche et filtres (cycle, classe, catégorie, niveau, prix, format, tri), page de cours avec programme |
| Comptes | Connexion, création de compte (élève ou apprenant avec sa classe, ou parent), déconnexion |
| Parent | Suivi de chaque enfant (cours, moyenne aux quiz, devoirs, certificats) et création du compte de l’enfant |
| Apprenant | Tableau de bord (reprise du cours, progression, devoirs, certificats, agenda), lecteur de leçon avec sommaire, notes personnelles, certificat imprimable |
| Administration | Vue d’ensemble (indicateurs, inscriptions par semaine et par catégorie), liste des cours, création et modification d’un cours avec son programme (modules et leçons) |

Le certificat est délivré automatiquement quand toutes les leçons d’un cours sont terminées.

### Du préscolaire à l’université

- **Cycles et classes** (`cycles`, `grades`) : Préscolaire (PS, MS, GS), Élémentaire (CI à CM2), Moyen (6e à 3e), Secondaire (Seconde à Terminale), Supérieur (Licence 1 à Master 2) et Formation professionnelle. L’administrateur ajoute des classes dans *Niveaux et classes*.
- **Matières et catégories** : matières scolaires, formations de la Mairie et catégories reprises d’upskill (Programmation, Design, Marketing, Business). La recherche trouve un cours par son titre, son résumé, son formateur, sa catégorie, son cycle ou sa classe.
- **QCM notés automatiquement** : le formateur saisit les questions (une ou plusieurs bonnes réponses, points) dans le programme du cours. La leçon quiz est validée si la note atteint le seuil du cours ; chaque essai est enregistré.
- **Années scolaires** (`academic_years`) : chaque inscription est rattachée à l’année en cours.
- **Parents** (`guardianships`) : un parent suit un ou plusieurs enfants.

## Installation en local

Prérequis : PHP 8.3+, Composer, Node.js 20+.

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
php artisan storage:link
npm run build        # ou « npm run dev » pendant le développement
php artisan serve
```

Pour MySQL, renseignez `DB_CONNECTION=mysql` et les accès dans `.env` (ce fichier ne doit jamais être versionné).

### Comptes de démonstration

Créés par `php artisan migrate --seed`, avec le mot de passe `password` :

- `admin@example.com` : administrateur
- `apprenant@example.com` : apprenante avec des cours en cours
- `eleve@example.com` : élève de CM1
- `parent@example.com` : parent de l’élève de CM1
- `cheikh.gueye@example.com` : formateur

Changez ou supprimez ces comptes avant toute mise en production.

## Organisation du code

- `app/Models` : `Course`, `CourseModule`, `Lesson`, `Category`, `Enrollment`, `Assignment`, `AssignmentSubmission`, `Certificate`, `Event`, `Cycle`, `Grade`, `AcademicYear`, `QuizQuestion`, `QuizOption`, `QuizAttempt`
- `app/Support/CourseProgress.php` : calcul de la progression et délivrance des certificats
- `app/Http/Controllers` : site public, espace apprenant, `Admin/` pour l’administration
- `resources/js/Layouts` : `PublicLayout`, `LearnerLayout`, `AdminLayout`
- `resources/js/Components` : `CourseCard`, `ProgressBar`, `ProgressRing`, `Pagination`, `FlashMessage`…
- `resources/js/Pages` : une page Vue par écran
- `resources/css/app.css` : la charte (couleurs, polices, boutons, champs) sous forme de tokens Tailwind

## Tests

```bash
php artisan test
```

## Rôles

- **Administrateur** : tout le menu d’administration ; valide et publie les cours.
- **Formateur** (`instructor`) : espace formateur limité à ses propres cours (programme, vidéo et texte de chaque leçon, photo du cours) et à la correction de leurs devoirs. Quand il demande la publication, le cours passe « En attente de validation » jusqu’à ce qu’un administrateur le publie.
- **Apprenant** : espace apprenant (élève, étudiant ou adulte en formation).
- **Parent** (`parent`) : espace parent, suivi des enfants rattachés.

Les photos de cours sont enregistrées sur le disque `public` : lancez `php artisan storage:link` une fois après l’installation.
