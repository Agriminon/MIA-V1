<?php
// Fiche 12 : aperçu imprimable du devis (le navigateur l'enregistre en PDF). Modèle provisoire : le vrai modèle vient avec la fiche 17.
require_once MIA_RACINE . '/app/lib/devis.php';
exiger_manager();
exiger('devis', 'consulter');
$id = (int)($_GET['id'] ?? 0);
$d = devis_un($id);
if (!$d) introuvable('Devis introuvable.');
$client = $d['client_id'] ? ligne('SELECT nom, rue, code_postal, localite, numero_tva FROM clients WHERE id = ?', [$d['client_id']]) : null;
$lignes = lignes_devis($id);
$param = fn($k) => valeur('SELECT valeur FROM parametres WHERE cle = ?', [$k]);
echo rendre('manager/devis_apercu', ['d' => $d, 'client' => $client, 'lignes' => $lignes, 'totaux' => totaux_lignes($lignes),
    'entreprise' => ['nom' => $param('entreprise_nom') ?: 'Agri Minon', 'adresse' => $param('entreprise_adresse'), 'tva' => $param('entreprise_tva')]]);
