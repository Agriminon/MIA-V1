# MIA V1

MIA est l'application de gestion d'**Agri Minon** (travaux agricoles, Brabant wallon et Hainaut).

> « Je travaille, je parle, MIA comprend et prépare ; je garde le contrôle des validations. »

- **MIA Manager** (bureau, ordinateur) : planning, travaux à valider, clients, personnel, matériel…
- **MIA Mobile** (chauffeurs, téléphone) : encodage rapide des travaux sur le terrain.

Les deux utilisent la même base de données.

## Technique

- PHP 8.1 ou plus, MySQL 5.7+ ou MariaDB 10.4+ (hébergement OVH).
- Aucune bibliothèque à installer : du PHP simple, une page = un fichier.
- Toutes les pages passent par `index.php?p=nom-de-la-page` (liste dans `app/routes.php`).

| Dossier | Contenu |
|---|---|
| `app/lib` | outils communs : base de données, connexion et droits, historique, formulaires |
| `app/pages` | le code de chaque page (`manager/…` pour le bureau, `mobile/…` pour les chauffeurs) |
| `app/vues` | l'affichage de chaque page (HTML) |
| `assets` | `mia.css` (charte) et `mia.js` |
| `database/migrations` | les changements de la base, numérotés, à exécuter dans l'ordre |
| `outils` | scripts à lancer en ligne de commande (mise à jour de la base, comptes, données de démo) |
| `fichiers` | fichiers envoyés (photos, PDF) ; non accessible depuis le web |

## Installer

Voir [docs/installation.md](docs/installation.md).

## Règles communes

Elles viennent des fiches de fonctions :
- **On n'efface rien** : on archive (colonne `archive_le`, vide = actif), avec confirmation.
- **Historique** : chaque création, modification et archivage va dans la table `historique`.
- **Droits** : 4 droits par module pour le bureau (Ajouter, Consulter, Modifier, Supprimer). Un bouton interdit n'est pas affiché, et le serveur vérifie toujours.
- **Listes** : toutes les listes de choix viennent de la base.
- **Données de démo** : uniquement fictives.
- **Mots de passe** : jamais dans le code ni sur GitHub (`config.local.php` est ignoré).

## Avancement

| Fiche | Fonction | État |
|---|---|---|
| 0 | Base : connexion, menu, droits, historique | ✅ |
| 1 | Clients | ✅ |
| 2 | Parcelles et assolements | ✅ |
| 3 | Tracteurs | ✅ |
| 4 | Outils | ✅ |
| 5 | Produits | ✅ |
| 6 | Comptes et droits | ✅ |
| 7 | Appli chauffeur : travail | ✅ |
| 8 | Travaux à valider | ✅ |
| 9 | Prix et lignes à facturer | ✅ |
| 10 | Relevé d'heures | ✅ |
| 11 | Entretiens et pleins | ✅ |
| 12 | Devis du chauffeur | ✅ |
| 13 | Dictée et Discuter avec Mia | ✅ |
| 14 | Accueil du Manager | ✅ |
| 15 | Planning manuel | ✅ |
| 16 | Stocks | ✅ |
| 17 | Pro forma et documents (partie A : pro forma ; partie B factures définitives à venir) | ✅ partie A |
| 18 | Accès client | ✅ |
| 19 | Karnott, exports, carte | ✅ (Karnott par import de fichier, en attendant leur accès) |
| 20 | Import LÉA | ✅ (format CSV provisoire, à adapter au vrai export LÉA) |

## Tests automatiques

- `php tests/prix_test.php` : calcul des prix et des lignes à facturer (fiche 9). Les données de test sont fictives et effacées à la fin.
- `php tests/dictee_test.php` : nombres dits à voix haute et compréhension par mots-clés (fiche 13), sans appel à l'IA.
- `php tests/import_lea_test.php` : import LÉA sur des fichiers fictifs, relancé deux fois pour vérifier qu'il n'y a pas de doublon (fiche 20). Tout est annulé à la fin.
