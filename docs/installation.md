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

## Chez OVH

1. Envoyer les fichiers dans le dossier du site (par exemple `www/test/`), sauf `config.local.php`.
2. Créer `config.local.php` directement sur le serveur, avec les accès MySQL d'OVH, et `'url_base' => '/test'` si MIA est dans un sous-dossier.
3. Lancer `php outils/migrer.php` en SSH (ou importer les fichiers de `database/migrations` dans phpMyAdmin, dans l'ordre).
4. Créer le premier compte avec `php outils/creer_gerant.php` en SSH.
5. Le fichier `.htaccess` bloque l'accès web aux dossiers `app`, `database`, `outils` et `fichiers`.
6. Activer le HTTPS (certificat Let's Encrypt gratuit chez OVH).
