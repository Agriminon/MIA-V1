<?php
// Fiche 13 : une phrase dictée → les champs du formulaire (par l'IA, sinon par mots-clés).
require_once MIA_RACINE . '/app/lib/ia.php';
if (!est_post()) json(['erreur' => 'methode'], 405);
$u = api_utilisateur();
$d = json_decode((string)file_get_contents('php://input'), true);
if (!is_array($d)) json(['ok' => false, 'erreur' => 'Données illisibles.'], 400);
$type = (string)($d['type'] ?? '');
if ($type === 'devis' && empty($u['peut_devis'])) json(['ok' => false, 'erreur' => 'Pas autorisé.'], 403);
$etat = [];
foreach (['client_id', 'outil_id', 'tracteur_id'] as $k) if (id_ou_null($d['etat'][$k] ?? null)) $etat[$k] = (int)$d['etat'][$k];
json(['ok' => true] + comprendre($type, (string)($d['texte'] ?? ''), $etat, !empty($u['peut_devis'])));
