---
marp: true
theme: default
size: 16:9
paginate: true
style: |
  section { font-size: 23px; }
  h3 { margin: 0.4em 0 0.2em; }
  blockquote { margin: 0.3em 0; }
  pre { font-size: 17px; }
  table { font-size: 20px; }
  section.title { background: #172033; color: #F8FAFC; text-align: center; justify-content: center; }
  section.title .brand-logos { display: flex; align-items: center; justify-content: center; gap: 38px; margin: 0 auto 22px; }
  section.title .brand-logos img { display: block; object-fit: contain; }
  section.title .ofppt-logo { width: 100px; height: 100px; }
  section.title .solicode-logo { width: 240px; height: 80px; object-fit: cover; object-position: center; }
  section.title h1 { color: #F8FAFC; border: 0; }
  section.title h2 { color: #D1D5DB; }
---
<!-- _class: title -->

<div class="brand-logos">
  <img class="ofppt-logo" src="images/ofppt_logo.png" alt="Logo OFPPT">
  <img class="solicode-logo" src="images/logo_solicode.png" alt="Logo Solicode">
</div>

# Mini-framework MVC en PHP

## Architecture, responsabilités et circulation des données



**Présentée par :** Asaas soukayna  
**Encadrée par :** ES-Sarraj Fouad

---

## Plan de la présentation

1. Introduction
2. Structure du mini-framework
3. Responsabilités des couches
4. Exemple métier : Article et Catégorie
5. Interactions entre les couches
6. Conclusion

---

## 1. Introduction

### Objectif
> Organiser le code en couches, chacune avec **un rôle précis**, pour obtenir une application claire, testable et facile à faire évoluer.

### Les cinq composants
**Router** · **Controller** · **Service** · **Model** · **View**

### Exemple métier
Un blog avec **deux entités seulement** :
- **Article** : la classe principale
- **Catégorie** : la classe de classification (un article appartient à une catégorie)

---

## 2. Structure du mini-framework

```text
mini-blog/
├── public/
│   └── index.php            ← point d'entrée unique
├── app/
│   ├── Core/
│   │   ├── Router.php       ← associe une URL à un contrôleur
│   │   ├── View.php         ← affiche un gabarit
│   │   └── Database.php     ← connexion PDO
│   ├── Controllers/         ← ArticleController, CategorieController
│   ├── Services/            ← ArticleService, CategorieService
│   ├── Models/              ← Article, Categorie, ArticleDAO, CategorieDAO
│   └── Views/               ← articles/, categories/, layout.php
└── routes.php               ← la liste des routes
```

---

## 2. Point de départ : le projet MVC_Template

| Existe déjà | À ajouter pour le mini-framework |
|---|---|
| `api.php` (point d'entrée) | **Router** (remplace `api.php` seul) |
| `DisciplineController` | **View** (gabarits PHP) |
| `DisciplineService` et `BaseService` | Fichier de **routes** |
| Modèle et DAO (`Discipline`, `DisciplineDAO`) | |
| `Database` (PDO) | |

Le template expose une API JSON consommée par `index.html` ; le mini-framework y ajoute le routage et l'affichage côté serveur.

---

## 2. Vue d'ensemble

```text
Navigateur
    │  GET /articles/3
    ▼
 Router ──► Controller ──► Service ──► Model (DAO) ──► Base de données
                │
                └──────► View ──► réponse HTML
```

- Un seul point d'entrée : `public/index.php`.
- Chaque flèche = **une dépendance dans un seul sens**.
- Les données reviennent par le même chemin, puis la vue produit la page.

---

## 3. Router

### Rôle
Choisir **quel contrôleur et quelle action** exécuter selon la méthode HTTP et l'URL.

```php
$router->get('/articles',        [ArticleController::class, 'index']);
$router->get('/articles/{id}',   [ArticleController::class, 'show']);
$router->post('/articles',       [ArticleController::class, 'store']);
$router->get('/categories',      [CategorieController::class, 'index']);
```

- Extrait les paramètres de l'URL (`{id}`).
- Répond **404** si aucune route ne correspond.
- **Ne contient aucune logique métier.**

---

## 3. Controller

### Rôle
Faire le lien entre **la requête HTTP** et **le métier**.

```php
public function show(int $id): void
{
    $article = $this->service->trouver($id);
    View::render('articles/show', ['article' => $article]);
}
```

- Lit les entrées (`$_POST`, paramètres de route).
- Appelle le **Service**, puis choisit la **View**.
- Traduit les erreurs en réponses (404, 422, 500).
- **Pas de SQL, pas de règles métier.**

---

## 3. Service

### Rôle
Porter les **règles métier** et orchestrer les opérations.

```php
public function creer(array $data): int
{
    if (mb_strlen(trim($data['titre'] ?? '')) < 4) {
        throw new InvalidArgumentException('Le titre doit contenir au moins 4 caractères');
    }
    if (!$this->categorieDao->existe((int) $data['id_categorie'])) {
        throw new InvalidArgumentException('Catégorie inconnue');
    }
    return $this->articleDao->ajouter($data);
}
```

**Ne connaît ni HTTP, ni HTML, ni SQL.**

---

## 3. Model

### Rôle
Représenter les **données** et y **accéder**.

- **Entité** (`Article`, `Categorie`) : propriétés et getters, rien d'autre.
- **DAO** (`ArticleDAO`, `CategorieDAO`) : requêtes SQL préparées via PDO.

```php
public function trouverParId(int $id): ?array
{
    $stmt = $this->pdo->prepare(
        'SELECT a.*, c.libelle AS categorie
         FROM article a JOIN categorie c ON c.id_categorie = a.id_categorie
         WHERE a.id_article = ?'
    );
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}
```

---

## 3. View

### Rôle
**Afficher** les données reçues, rien de plus.

```php
<h1><?= htmlspecialchars($article['titre']) ?></h1>
<p class="categorie"><?= htmlspecialchars($article['categorie']) ?></p>
<div><?= nl2br(htmlspecialchars($article['contenu'])) ?></div>
```

- Un gabarit PHP par page, intégré dans `layout.php`.
- Échappe toujours la sortie avec `htmlspecialchars` (protection XSS).
- **Aucun appel au DAO, aucun SQL.**

---

## 3. Récapitulatif des responsabilités

| Couche | Fait | Ne fait pas |
|---|---|---|
| **Router** | Associe URL → action | Logique métier |
| **Controller** | Lit la requête, appelle le service, choisit la vue | SQL, règles métier |
| **Service** | Règles métier, orchestration | HTTP, HTML, SQL |
| **Model** | Entités et accès aux données (DAO) | Règles métier, affichage |
| **View** | Affiche les données | Requêtes, logique |

---

## 4. Exemple métier : Article et Catégorie

| Entité | Rôle | Attributs proposés |
|---|---|---|
| **Article** | Classe principale | `id_article`, `titre`, `contenu`, `date_publication`, `id_categorie` |
| **Catégorie** | Classification | `id_categorie`, `libelle`, `description` |

**Relation :** une Catégorie regroupe **plusieurs** Articles ; un Article appartient à **une seule** Catégorie.

```text
Catégorie (1) ────────── (N) Article
 id_categorie PK              id_article PK
 libelle                      titre
 description                  contenu
                              id_categorie FK
```

---

## 4. Routes et classes du blog

| Méthode | URL | Contrôleur : action |
|---|---|---|
| GET | `/articles` | `ArticleController::index` |
| GET | `/articles/{id}` | `ArticleController::show` |
| POST | `/articles` | `ArticleController::store` |
| GET | `/categories` | `CategorieController::index` |
| POST | `/categories` | `CategorieController::store` |

Chaque entité a sa chaîne : **Controller → Service → DAO → Entité**.

---

## 5. Interactions : afficher un article

`GET /articles/3`

1. **Router** reconnaît `/articles/{id}` et appelle `ArticleController::show(3)`.
2. **Controller** appelle `ArticleService::trouver(3)`.
3. **Service** demande l'article à `ArticleDAO` ; si absent, il lève une erreur « introuvable ».
4. **DAO** exécute la requête SQL et retourne les données.
5. **Controller** transmet l'article à la **View** `articles/show`.
6. **View** produit la page HTML renvoyée au navigateur.

---

## 5. Interactions : créer un article

`POST /articles`

1. **Router** appelle `ArticleController::store`.
2. **Controller** lit les champs du formulaire et appelle `ArticleService::creer`.
3. **Service** vérifie : titre valide, catégorie existante.
4. **DAO** insère la ligne dans `article`.
5. **Controller** redirige vers `/articles` en cas de succès, ou réaffiche le formulaire avec le message d'erreur du Service.

---

## 5. Règles de dépendance

```text
Router → Controller → Service → DAO → Base de données
              └────► View
```

| Interdit | Pourquoi |
|---|---|
| View → DAO | La vue n'accède pas aux données |
| Controller → SQL | Le SQL vit dans le DAO |
| Service → `$_POST`, `header()` | Le service ignore HTTP |
| DAO → règles métier | Le DAO ne fait que stocker et lire |

Pour tester sans base de données, le Service dépend d'une **interface** de DAO (principe DIP).

---

## 6. Conclusion

- Cinq composants, **un rôle chacun**.
- Un flux unique : **Router → Controller → Service → Model**, puis **View**.
- Exemple du blog : **Article** (principale) et **Catégorie** (classification).
- Gain : code lisible, testable, extensible (nouvelle entité = nouvelle chaîne Controller / Service / DAO / Views).

### Prochaines étapes
- Implémenter `Router`, `View` et `routes.php`.
- Écrire les entités et DAO `Article` et `Categorie`.