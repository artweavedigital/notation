# Module ZwiiCMS — Avis & Notes (rating)

Ce module ajoute un bloc d’**avis notés** (type “produit / article”) directement sur une page ZwiiCMS.

Il fournit :

- un **score global** calculé automatiquement (moyenne pondérée des critères) ;
- une **répartition 1 → 5 étoiles** (barres + décompte) ;
- des **notes par critères** (ex. Facilité d’utilisation, Apparence, Qualité/prix, Fonctionnalité) ;
- un **formulaire d’avis** (pseudo, étoiles par critère, commentaire) ;
- une **modération** (validation manuelle) ;
- un **dashboard** (statistiques globales + alertes sous un seuil).

> Stockage : ZwiiCMS n’utilise pas une base SQL par défaut pour les modules. Le module enregistre les avis dans les données Zwii (JSON) via `getData()` / `setData()`.

---

## 1) Installation

1. Administration Zwii → **Modules** (ou Extensions) → **Installer / Importer**.
2. Importez l’archive ZIP du module.
3. Vérifiez qu’un module nommé **“Avis & Notes”** apparaît dans la liste.

---

## 2) Créer la page “produit / article”

1. Administration → **Pages** → **Ajouter**.
2. Donnez un titre (ex. “Mon service”, “Produit X”, “Article Y”).
3. Dans les options de la page, choisissez le **module : rating**.
4. (Optionnel) Laissez le contenu de la page vide si vous ne voulez afficher que le bloc d’avis.

Le module se rend sur :

- **/votre-page** → affichage visiteurs

---

## 3) Configuration (admin)

Accès direct :

- **/votre-page/config**

Vous pouvez régler :

- titre du bloc “Avis” ;
- critères (libellé, activation, pondération) ;
- pseudo (activé / obligatoire) ;
- commentaire (activé / obligatoire) ;
- modération (validation manuelle avant publication) ;
- affichage des commentaires ;
- seuil d’alerte (ex. alerte sous 3/5).

---

## 4) Modération (admin)

Accès direct :

- **/votre-page/moderation**

Fonctions :

- valider / refuser les avis en attente ;
- supprimer un avis publié ;
- voir le détail des notes par critères.

---

## 5) Dashboard (admin)

Accès direct :

- **/votre-page/dashboard**

Fonctions :

- vue d’ensemble des moyennes par page utilisant le module ;
- décompte des avis ;
- liste “alerte” si une page passe sous le seuil configuré.

---

## 6) Dépannage — “Je vois le code HTML au lieu de la page”

Si votre navigateur affiche des balises (`<head>`, `<script>`, etc.) **en texte** :

1. Vérifiez que l’URL ne commence pas par `view-source:`.
2. Ouvrez les DevTools → **Network** → cliquez la requête → vérifiez **Content-Type**.
   - attendu : `text/html; charset=UTF-8`
3. Si vous voyez `text/plain`, c’est un réglage serveur / proxy / cache.
   - ce module force aussi `Content-Type: text/html` côté PHP (garde‑fou), mais un proxy peut l’écraser.

---

## 7) Compatibilité

- ZwiiCMS 14.x
- PHP 8.1+

