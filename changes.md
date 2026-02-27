## 4.2.3-routing-csrf-hotfix
- Corrige la route admin **/option** (alias vers config) pour éviter les erreurs 404 sur « Configuration du module ».
- Corrige la soumission du formulaire public (formOpen aligné sur l’action `index`).
- Corrige un bug CSRF (récursion involontaire) qui pouvait casser les POST.

# Module Rating — Historique

## 3.0.0
- Front-end “3 blocs” : récapitulatif (note + total), distribution (barres 1→5), détail par critères.
- Formulaire visiteur : pseudonyme (optionnel/obligatoire), notes par critères, commentaire (optionnel), calcul de la moyenne en direct.
- Back-end :
  - Validation manuelle (avis en attente) + écran de modération (approuver / rejeter / supprimer).
  - Dashboard global : statistiques par page + alerte si une page passe sous un seuil.
- Calcul de la note globale : moyenne **pondérée** (poids par critère).
- Migration automatique depuis les anciens formats de données.

## 1.0.1
- Correctif critique : écriture JSON conforme (`setData`) pour éviter une config corrompue.
- Auto-réparation : si la configuration/votes sont invalides, réinitialisation propre à l’ouverture.

## 1.0.0
- Première version.
- Multi-critères configurables.
- Note globale /5 + répartition 1→5.

## 4.2.1
- Modération : traitement des actions (approuver / rejeter / supprimer) fiabilisé (lecture directe de $_POST, sauvegarde vérifiée).


## 4.2.2
- Hotfix enregistrement des avis : fallback d’écriture `module.json` si `setData()` échoue silencieusement.
- Validation CSRF plus tolérante (ne bloque pas si le token n’est pas posté par le thème/helper).
- Compatibilité captcha renforcée (détection de plusieurs noms de champ hash).
- Correction variable `$pendingCount` non initialisée en configuration.
