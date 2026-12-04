# Installer MIA

## Sur un ordinateur (pour tester)

1. Installer PHP 8.1+ et MariaDB (ou MySQL).
2. Créer une base vide `mia` (encodage `utf8mb4`) et un utilisateur MySQL.
3. Copier `config.example.php` en `config.local.php` et remplir les accès à la base.
4. Mettre la base à jour : `php outils/migrer.php`
5. Au choix :
   - données fictives pour tester : `php outils/donnees_demo.php` (affiche les comptes de démo une seule fois) ;
   - ou un vrai premier compte : `php outils/creer_gerant.php` (le mot de passe est demandé à l'écran).
6. Lancer : `php -S localhost:8000` puis ouvrir http://localhost:8000

## Chez OVH (sans ligne de commande)

1. Espace client OVH > Hébergement > Bases de données : créer une base MySQL. Noter le serveur, le nom de la base et l'utilisateur.
2. Sur GitHub : bouton vert « Code » > « Download ZIP ». Décompresser.
3. Envoyer le contenu du dossier par FTP (FileZilla) dans `www/mia-v1/`.
4. Sur le serveur, copier `config.example.php` en `config.local.php` et remplir :
   - les accès MySQL d'OVH ;
   - `'url_base' => '/mia-v1'` ;
   - `'cle_installation'` : une longue phrase secrète (16 caractères minimum), que vous seul connaissez.
5. Ouvrir `https://agriminon.be/mia-v1/index.php?p=installation`, taper la clé, cliquer « Mettre la base à jour », puis créer le premier compte Gérant.
6. Vider `cle_installation` dans `config.local.php` quand c'est fini. La page d'installation n'est plus visible.
7. Nouvelle version de MIA : renvoyer les fichiers par FTP (sauf `config.local.php`), remettre la clé, et rouvrir la page d'installation pour mettre la base à jour.

Le fichier `.htaccess` bloque l'accès web aux dossiers `app`, `database`, `outils` et `fichiers`. Activer le HTTPS (certificat Let's Encrypt gratuit chez OVH).

## Chez OVH (avec SSH)

Mêmes étapes 1 à 4, puis `php outils/migrer.php` et `php outils/creer_gerant.php`.

## Intelligence artificielle (fiche 13)

Sans clé, Mia comprend déjà les dictées simples (noms, surnoms, nombres, heures) et répond sur les entretiens et les notes de réglage.

Pour les phrases plus libres et pour « Discuter avec Mia », il faut une clé de l'API Claude (Anthropic) :

1. Créer un compte sur console.anthropic.com, avec un plafond de dépenses mensuel (quelques dizaines d'euros au départ, cahier 13).
2. Créer une clé et la coller **directement sur le serveur**, dans `config.local.php` : `'ia_cle' => '…'`. Ne jamais l'envoyer par message ni la mettre sur GitHub.
3. Le coût de chaque appel est suivi dans Paramètres, « Consignes et coût de l'IA ».

La transcription des sons enregistrés sans réseau n'est pas encore branchée (l'API Claude ne lit pas le son) : les sons sont gardés et le bureau peut les écouter dans le travail.
