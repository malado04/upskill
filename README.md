# LMS Pikine Nord

Plateforme de formation en ligne de la Mairie de Pikine Nord.
Refonte complète sur **Laravel 13 + Inertia + Vue 3 + Tailwind CSS 4**, d’après la maquette validée.

## Ce que contient l’application

| Espace | Pages |
| --- | --- |
| Public | Accueil (niveaux du préscolaire à l’université, parcours), catalogue avec recherche et filtres (niveau, catégorie, TD/TP, difficulté, prix, format, tri), page de cours, parcours vers un objectif |
| Comptes | Connexion, création de compte (élève avec son niveau et son objectif, ou parent), déconnexion |
| Parent | Suivi de chaque enfant (niveau, objectif, cours, quiz, devoirs, parcours, historique) et création du compte de l’enfant |
| Apprenant | Tableau de bord (reprise du cours, recommandations, parcours suivis), lecteur de leçon (vidéo, résumé, documents PDF, QCM, examen), historique par niveau, profil (niveau, objectif, centres d’intérêt), certificat imprimable |
| Administration | Vue d’ensemble, cours et leçons (documents, TD/TP, questions, assistant IA), examens à corriger, parcours, niveaux |

Le certificat est délivré automatiquement quand toutes les leçons d’un cours sont terminées, examen compris.

### Une plateforme de documentation par niveau

- **Niveaux** (`education_levels`) : Préscolaire, Primaire, Collège, Lycée, Université, Formation professionnelle. Pas de classes ni d’années scolaires : chaque cours a un niveau, l’administrateur gère la liste dans *Niveaux*.
- **Leçons riches** : chaque leçon est un cours, un TD ou un TP. Elle peut contenir une vidéo, un texte, un résumé et des documents (`lesson_documents`) : PDF, images, vidéos, fichiers Office (20 Mo maximum chacun) ou liens (YouTube et Vimeo deviennent des vidéos).
- **QCM et examens** : un QCM est noté automatiquement. Un examen final est chronométré ; ses questions ouvertes sont corrigées par le formateur dans *Examens à corriger*, et la note s’affiche ensuite chez l’élève et chez le parent.
- **Profil et recommandations** : l’élève indique son niveau, ce qu’il veut devenir ou la formation qu’il prépare, et ses centres d’intérêt. Le tableau de bord lui propose les cours et les parcours qui correspondent, avec la raison de chaque suggestion.
- **Parcours** (`learning_paths`) : une suite de cours vers un objectif (« Préparer une licence d’informatique », « Réussir le BFEM »…). L’élève suit sa progression étape par étape ; l’historique garde ses cours terminés de niveau en niveau, du préscolaire à l’université.
- **Catégories** : matières scolaires, formations de la Mairie et catégories reprises d’upskill (Programmation, Design, Marketing, Business). La recherche trouve un cours par son titre, son résumé, son formateur, sa catégorie ou son niveau.

### Classes en ligne (comme Google Classroom)

- Le maître crée un cours **« Classe privée (sur invitation) »** : il n’apparaît pas dans le catalogue et le maître le publie sans validation.
- **Types de cours** : cours, révision en ligne, rattrapage, cours de vacances, cours pendant les fêtes, préparation d’examen, examen blanc, préparation de concours, avec des dates de début et de fin. Le titre du cours précise le reste.
- Dans **Gérer la classe** (`/admin/cours/{cours}/classe`), le maître invite ses élèves par e-mail ou leur donne le **code de la classe**. Il publie des **annonces** et des **travaux** (devoir, exercice, TD, TP, rattrapage) avec leur date limite. Il fixe aussi les **dates limites** des QCM, examens, TD et TP du programme, et suit la progression de chaque élève.
- L’élève voit l’invitation sur son tableau de bord et l’accepte, ou rejoint la classe avec le code. La page de sa classe (`/classe/{cours}`) montre les annonces et les travaux à rendre, avec leur date limite.
- **Messages** : l’élève et ses parents écrivent au maître, qui leur répond. L’administration peut écrire à tout le monde.
- Invitations et partage par **WhatsApp**, et **alertes** des nouveaux travaux : voir plus bas.

Les e-mails d’invitation partent avec la configuration `MAIL_*` du `.env`. Par défaut ils sont écrits dans `storage/logs`.

### WhatsApp et alertes

- **Inviter par WhatsApp** : dans « Gérer la classe », le maître peut taper des numéros WhatsApp (77 123 45 67 ou +221…) en plus des e-mails. Un bouton « WhatsApp » ouvre ensuite son propre WhatsApp avec le message et le lien d’invitation déjà écrits : c’est gratuit, rien à configurer.
- **Partager la classe** : le bouton « Partager sur WhatsApp » envoie le lien de la classe (`/rejoindre/{code}`) à un contact ou à un groupe. Un élève sans compte crée son compte puis revient sur le lien.
- **Joindre un élève ou un parent** : le maître a un bouton WhatsApp à côté de chaque élève (et de ses parents) et dans les messages. Le numéro d’un élève n’est jamais montré aux autres élèves.
- **Alertes** : les élèves d’une classe et leurs parents sont prévenus quand le maître publie un devoir, un exercice, un TD, un TP ou ajoute une leçon. Les personnes qui suivent un domaine (centres d’intérêt du profil, ou inscrites à un cours du domaine) sont prévenues quand un nouveau cours y est publié. L’alerte apparaît sous la cloche (`/espace/notifications`), part par e-mail si la personne le souhaite, et sur WhatsApp si elle a coché son accord dans son profil.
- Les alertes passent par la file d’attente : en production, lancez `php artisan queue:work` (ou mettez `QUEUE_CONNECTION=sync`).

**Alertes WhatsApp automatiques (payantes, désactivées par défaut).** Elles utilisent la WhatsApp Business Platform (Cloud API) de Meta :

1. Créer un compte Meta Business (business.facebook.com) et faire vérifier l’entreprise ou la mairie.
2. Sur developers.facebook.com, créer une application de type « Business » et y ajouter WhatsApp. Ajouter un numéro de téléphone dédié (il ne doit pas être utilisé dans l’application WhatsApp normale) et un moyen de paiement.
3. Faire approuver deux modèles de messages, catégorie « Utilitaire », langue français :
   - `nouveau_travail` : « Bonjour {{1}}, nouveau travail dans la classe {{2}} : {{3}}. Date limite : {{4}}. Ouvrir : {{5}} »
   - `nouveau_cours` : « Bonjour {{1}}, un nouveau cours est publié en {{2}} : {{3}}. Le découvrir : {{4}} »
4. Créer un jeton permanent (utilisateur système) et mettre dans `.env` : `WHATSAPP_TOKEN`, `WHATSAPP_PHONE_NUMBER_ID`.

Chaque alerte WhatsApp est facturée par Meta au tarif « utilitaire » du pays du destinataire (pour le Sénégal, zone « Reste de l’Afrique »). Seules les personnes qui ont donné leur accord dans leur profil les reçoivent ; la date de l’accord est enregistrée.

### Cours payants

- Un cours avec un prix ne s’ouvre qu’une fois payé. L’apprenant clique sur « Acheter ce cours » : il reçoit une **référence de paiement** (PN-XXXXXX) et les consignes pour payer au centre multimédia.
- Dans **Revenus et paiements** (`/admin/revenus`), l’administration confirme le paiement reçu (espèces, Wave, Orange Money, virement) : le cours s’ouvre et l’apprenant est prévenu. Elle peut aussi **débloquer** un cours pour une personne (paiement reçu, bourse, accès offert).
- Une classe privée payante fonctionne de la même façon : l’invitation attend le paiement.
- Le paiement en ligne (Wave, Orange Money, carte) n’est pas encore branché : il le sera quand le prestataire sera choisi.

### Mot de passe oublié et correction des QCM

- « Mot de passe oublié ? » sur la page de connexion envoie un lien valable 60 minutes par e-mail.
- Après chaque essai de QCM, l’apprenant voit sa réponse, la bonne réponse et l’explication écrite par le formateur (ou proposée par l’assistant IA). Pour un examen, les bonnes réponses ne s’affichent qu’une fois l’examen réussi.

### Assistant IA (facultatif)

Dans l’éditeur d’une leçon, le formateur peut demander à Claude (Anthropic) un QCM, des questions d’examen, une fiche de TD/TP ou un résumé, adaptés au niveau et à l’objectif visé. Les PDF de la leçon servent de source. Rien n’est publié automatiquement : le résultat remplit le formulaire, le formateur relit puis enregistre. Aucune donnée personnelle d’élève n’est envoyée.

Pour l’activer, ajoutez dans `.env` (jamais dans le dépôt) :

```
ANTHROPIC_API_KEY=votre-clé
LMS_AI_MONTHLY_BUDGET_USD=20
```

Modèle utilisé : `claude-opus-5-5` (4 $ par million de jetons en entrée, 20 $ en sortie, soit environ 0,06 $ pour un QCM de 10 questions). Chaque génération est enregistrée avec son coût (`ai_generations`) et l’assistant s’arrête quand le budget du mois est atteint.

Le guide complet, par rôle, est dans [docs/guide-utilisation.md](docs/guide-utilisation.md).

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

### Installation sur Windows

1. Installez [Laragon](https://laragon.org) (gratuit, il fournit PHP, Composer et MySQL) ou PHP 8.3+ et [Composer](https://getcomposer.org) séparément, puis [Node.js 20+](https://nodejs.org).
2. Dans `php.ini`, activez les extensions `pdo_sqlite`, `sqlite3`, `fileinfo`, `gd`, `zip`, `mbstring` et `intl` (retirez le `;` devant la ligne), et passez `upload_max_filesize` et `post_max_size` à `50M`.
3. Dézippez le projet, ouvrez PowerShell dans le dossier et lancez :

```powershell
composer install
npm install
copy .env.example .env
php artisan key:generate
New-Item database\database.sqlite -ItemType File
php artisan migrate --seed
php artisan storage:link
npm run build
php artisan serve
```

4. Ouvrez http://127.0.0.1:8000. Pour repartir des données de démonstration : `php artisan migrate:fresh --seed`.

Si `storage:link` échoue, relancez PowerShell « en tant qu’administrateur ».

### Comptes de démonstration

Créés par `php artisan migrate --seed`, tous avec le mot de passe `password` :

| Compte | Rôle | À essayer |
|---|---|---|
| `admin@example.com` | Administrateur | Tout le menu : cours à valider, revenus et paiements sur place, livres, actualités et pages légales, paramètres (bandeau, inscriptions, IA) |
| `pape.sy@example.com` | Maître | Classe « Révisions de Noël : maths CM1 » (code `NOEL25`) : annonces, travaux, élèves, onglet Résultats, onglet Visio, devoir rendu en photos à corriger, messages et groupe de classe |
| `eleve@example.com` | Élève (Moussa) | Sa classe, la visio, le devoir corrigé avec commentaires, le QCM avec correction expliquée, les messages, les livres |
| `parent@example.com` | Parent (Fatou) | Suivi de Moussa, ses devoirs et ses photos, messages au maître |
| `apprenant@example.com` | Apprenante adulte | Cours en cours, certificat `PN-DEMO2026`, cours payant en attente de paiement (référence `PN-DEMO25`) |
| `ibou.seck@example.com` | Lycéen | Copie d’examen à corriger par le formateur |
| `cheikh.gueye@example.com` | Formateur | Espace formateur limité à ses cours, assistant IA (si la clé est dans `.env`) |

Pages publiques à essayer : `/avis`, `/soutien-scolaire`, `/actualites`, `/livres`, `/verifier-certificat/PN-DEMO2026`.

Changez ou supprimez ces comptes avant toute mise en production.

### Soutien scolaire (collège)

La page publique `/soutien-scolaire` présente trois formules (répétitions, aide aux devoirs, remise à niveau) et un formulaire de demande. L’administrateur reçoit la demande dans « Soutien scolaire », contacte la famille sur WhatsApp, attribue un maître et suit le statut. Le maître voit les élèves qui lui sont confiés, et le parent suit sa demande dans son espace. Dans les données de démonstration, une demande attend un maître et une autre est confiée à `pape.sy@example.com`.

### Avis

Chaque cours a ses avis notés de 1 à 5 étoiles, écrits seulement par les élèves inscrits (un avis par personne, modifiable). La note du cours est la moyenne des avis visibles. La page `/avis` et l’accueil montrent les avis sur la plateforme, que toute personne connectée peut donner. Dans « Avis », l’administrateur masque ou réaffiche un avis ; il n’en modifie jamais le texte.

### Classe en visio

Le maître programme une visio dans l’onglet « Visio » de sa classe. Les élèves et leurs parents sont prévenus dans leur espace et par e-mail, et le maître peut partager le lien sur WhatsApp. La salle ouvre 15 minutes avant le début.

La visio utilise Jitsi Meet, un logiciel libre :

- par défaut, le serveur public gratuit `meet.jit.si`. La visio s’ouvre dans un nouvel onglet, parce que meet.jit.si coupe au bout de 5 minutes les visios intégrées dans un autre site. Le premier arrivé (le maître) ouvre la salle en se connectant avec un compte Google, GitHub ou Facebook ;
- pour l’afficher dans la page et ne dépendre de personne, la mairie peut installer son propre serveur Jitsi (gratuit, mais il faut louer un serveur) et mettre son nom dans `LMS_VISIO_DOMAIN`.

## Organisation du code

- `app/Models` : `Course`, `CourseModule`, `Lesson`, `Category`, `Enrollment`, `Assignment`, `AssignmentSubmission`, `Certificate`, `Event`, `EducationLevel`, `LessonDocument`, `LearningPath`, `LearningPathStep`, `AiGeneration`, `QuizQuestion`, `QuizOption`, `QuizAttempt`
- `app/Support/CourseProgress.php` : calcul de la progression et délivrance des certificats
- `app/Support/Assessment.php` : correction des QCM et des examens
- `app/Support/Recommendations.php` : cours et parcours conseillés selon le profil
- `app/Services/AiAssistant.php` : appel à l’API Claude
- `app/Http/Controllers` : site public, espace apprenant, `Admin/` pour l’administration
- `resources/js/Layouts` : `PublicLayout`, `LearnerLayout`, `AdminLayout`
- `resources/js/Components` : `CourseCard`, `ProgressBar`, `ProgressRing`, `Pagination`, `FlashMessage`…
- `resources/js/Pages` : une page Vue par écran
- `resources/css/app.css` : la charte (couleurs, polices, boutons, champs) sous forme de tokens Tailwind

## Files d’attente

Les alertes (e-mail, WhatsApp) partent en arrière-plan. En local, `.env.example` utilise `QUEUE_CONNECTION=sync` (tout part tout de suite). En production, mettez `QUEUE_CONNECTION=database` et laissez tourner `php artisan queue:work`.

## Tests

```bash
php artisan test
```

## Rôles

- **Administrateur** : tout le menu d’administration ; valide et publie les cours.
- **Formateur** (`instructor`) : espace formateur limité à ses propres cours (programme, vidéo et texte de chaque leçon, photo du cours) et à la correction de leurs devoirs. Quand il demande la publication, le cours passe « En attente de validation » jusqu’à ce qu’un administrateur le publie.
- **Apprenant** : espace apprenant (élève, étudiant ou adulte en formation).
- **Parent** (`parent`) : espace parent, suivi des enfants rattachés.

Les photos de cours et les documents sont enregistrés sur le disque `public` : lancez `php artisan storage:link` une fois après l’installation. Pour envoyer des fichiers de plus de 2 Mo, augmentez `upload_max_filesize` et `post_max_size` dans `php.ini` (par exemple 25M).
