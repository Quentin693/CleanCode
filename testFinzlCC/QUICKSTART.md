# ⚡ Démarrage Rapide - API Bibliothèque

## 🚀 En 5 minutes

### 1️⃣ Installation (30 secondes)

```bash
cd /Users/quentinho/Projets/EEMI/cleanCode/testFinzlCC
composer install
```

### 2️⃣ Base de données (10 secondes)

```bash
# Les migrations sont déjà exécutées, la BDD est prête !
# Si besoin de réinitialiser :
rm var/data.db
php bin/console doctrine:migrations:migrate --no-interaction
```

### 3️⃣ Lancer les tests (5 secondes)

```bash
php bin/phpunit
# ✅ Attendu : 23 tests, 53 assertions, OK (100%)
```

### 4️⃣ Démarrer le serveur (2 secondes)

```bash
symfony server:start
# ou
php -S localhost:8000 -t public/
```

### 5️⃣ Tester l'API (3 minutes)

#### Créer un utilisateur
```bash
curl -X POST http://localhost:8000/api/users \
  -H "Content-Type: application/json" \
  -d '{
    "name": "Alice Dupont",
    "email": "alice@example.com"
  }'
```

**Résultat attendu :**
```json
{
  "success": true,
  "message": "User created successfully.",
  "data": {
    "id": 1,
    "name": "Alice Dupont",
    "email": "alice@example.com"
  }
}
```

#### Ajouter des livres
```bash
# Livre 1
curl -X POST http://localhost:8000/api/library/books \
  -H "Content-Type: application/json" \
  -d '{
    "title": "Clean Code",
    "author": "Robert C. Martin",
    "category": "Programming"
  }'

# Livre 2
curl -X POST http://localhost:8000/api/library/books \
  -H "Content-Type: application/json" \
  -d '{
    "title": "The Pragmatic Programmer",
    "author": "Hunt & Thomas",
    "category": "Programming"
  }'

# Livre 3
curl -X POST http://localhost:8000/api/library/books \
  -H "Content-Type: application/json" \
  -d '{
    "title": "Design Patterns",
    "author": "Gang of Four",
    "category": "Programming"
  }'
```

#### Lister les livres disponibles
```bash
curl http://localhost:8000/api/library/books/available
```

**Résultat attendu :**
```json
{
  "success": true,
  "data": [
    {
      "id": 1,
      "title": "Clean Code",
      "author": "Robert C. Martin",
      "category": "Programming"
    },
    ...
  ]
}
```

#### Emprunter un livre
```bash
curl -X POST http://localhost:8000/api/library/borrow \
  -H "Content-Type: application/json" \
  -d '{
    "bookId": 1,
    "userId": 1
  }'
```

**Résultat attendu :**
```json
{
  "success": true,
  "message": "Book borrowed successfully.",
  "data": {
    "book": "Clean Code",
    "user": "Alice Dupont",
    "borrowedAt": "2025-12-10 10:30:00",
    "dueDate": "2025-12-24 10:30:00"
  }
}
```

#### Voir les livres empruntés par l'utilisateur
```bash
curl http://localhost:8000/api/library/users/1/borrowed-books
```

#### Retourner un livre
```bash
curl -X POST http://localhost:8000/api/library/return \
  -H "Content-Type: application/json" \
  -d '{
    "bookId": 1
  }'
```

#### Rechercher des livres
```bash
# Par titre/auteur
curl "http://localhost:8000/api/library/books/search?q=Clean"

# Par catégorie
curl "http://localhost:8000/api/library/books/search?category=Programming"

# Par auteur
curl "http://localhost:8000/api/library/books/search?author=Martin"
```

---

## 🧪 Scénarios de test

### Scénario 1 : Emprunt normal
```bash
# 1. Créer un utilisateur
curl -X POST http://localhost:8000/api/users \
  -H "Content-Type: application/json" \
  -d '{"name":"Bob","email":"bob@test.com"}'

# 2. Ajouter un livre
curl -X POST http://localhost:8000/api/library/books \
  -H "Content-Type: application/json" \
  -d '{"title":"Test Book","author":"Test Author"}'

# 3. Emprunter le livre
curl -X POST http://localhost:8000/api/library/borrow \
  -H "Content-Type: application/json" \
  -d '{"bookId":1,"userId":1}'

# 4. Retourner le livre
curl -X POST http://localhost:8000/api/library/return \
  -H "Content-Type: application/json" \
  -d '{"bookId":1}'
```

### Scénario 2 : Tester la limite de 3 livres
```bash
# L'utilisateur emprunte 3 livres (OK)
curl -X POST http://localhost:8000/api/library/borrow \
  -H "Content-Type: application/json" \
  -d '{"bookId":1,"userId":1}'

curl -X POST http://localhost:8000/api/library/borrow \
  -H "Content-Type: application/json" \
  -d '{"bookId":2,"userId":1}'

curl -X POST http://localhost:8000/api/library/borrow \
  -H "Content-Type: application/json" \
  -d '{"bookId":3,"userId":1}'

# Le 4ème emprunt devrait échouer
curl -X POST http://localhost:8000/api/library/borrow \
  -H "Content-Type: application/json" \
  -d '{"bookId":4,"userId":1}'

# ❌ Attendu : "You have reached the maximum limit of 3 borrowed books."
```

### Scénario 3 : Livre déjà emprunté
```bash
# Utilisateur 1 emprunte le livre 1
curl -X POST http://localhost:8000/api/library/borrow \
  -H "Content-Type: application/json" \
  -d '{"bookId":1,"userId":1}'

# Utilisateur 2 essaie d'emprunter le même livre
curl -X POST http://localhost:8000/api/library/borrow \
  -H "Content-Type: application/json" \
  -d '{"bookId":1,"userId":2}'

# ❌ Attendu : "This book is already borrowed."
```

---

## 📊 Endpoints disponibles

| Méthode | Route | Fonction |
|---------|-------|----------|
| GET | `/api/library/books` | Liste tous les livres |
| GET | `/api/library/books/available` | Livres disponibles |
| POST | `/api/library/books` | Ajouter un livre |
| GET | `/api/library/books/search` | Rechercher |
| POST | `/api/library/borrow` | Emprunter |
| POST | `/api/library/return` | Retourner |
| GET | `/api/library/overdue` | Livres en retard |
| GET | `/api/users` | Liste utilisateurs |
| POST | `/api/users` | Créer utilisateur |
| GET | `/api/users/{id}` | Détails utilisateur |

---

## 🎯 Points de vérification

Après avoir suivi ce guide, vous devriez avoir :

✅ Un serveur Symfony qui tourne sur le port 8000  
✅ Une base de données SQLite avec les tables `books` et `users`  
✅ 23 tests qui passent (100%)  
✅ Au moins 1 utilisateur créé  
✅ Au moins 1 livre ajouté  
✅ Au moins 1 emprunt effectué  

---

## 🐛 Problèmes courants

### Le serveur ne démarre pas
```bash
# Vérifier que le port 8000 est libre
lsof -ti:8000 | xargs kill -9
php -S localhost:8000 -t public/
```

### Les tests échouent
```bash
# Réinstaller les dépendances
rm -rf vendor/
composer install
php bin/phpunit
```

### Erreur de base de données
```bash
# Supprimer et recréer la BDD
rm var/data.db
php bin/console doctrine:migrations:migrate --no-interaction
```

---

## 📚 Documentation complète

Pour plus de détails, consultez :

1. **API_DOCUMENTATION.md** - Documentation complète de l'API
2. **LIBRARY_PROJECT.md** - Présentation du projet
3. **REFACTORING_COMPARISON.md** - Comparaison avant/après
4. **PROJECT_SUMMARY.md** - Synthèse et statistiques

---

## 🎓 Prochaines étapes

Après ce démarrage rapide, vous pouvez :

1. Explorer le code dans `src/`
2. Lire les tests dans `tests/`
3. Tester d'autres scénarios
4. Consulter le Web Profiler : `http://localhost:8000/_profiler`
5. Voir les logs : `tail -f var/log/dev.log`

---

**Temps total estimé : 5 minutes** ⚡️  
**Difficulté : Facile** 😊

