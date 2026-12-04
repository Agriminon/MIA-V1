<?php
// Tests du calcul des prix (fiche 9), sur des données fictives créées puis effacées.
// Utilisation : php tests/prix_test.php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
require __DIR__ . '/../app/boot.php';
require_once MIA_RACINE . '/app/lib/facturation.php';

$echecs = 0;
function verifier(string $nom, mixed $attendu, mixed $obtenu): void
{
    global $echecs;
    $ok = is_float($attendu) ? abs($attendu - (float)$obtenu) < 0.005 : $attendu == $obtenu;
    echo ($ok ? '  ok   ' : '  ÉCHEC ') . $nom . ($ok ? '' : ' : attendu ' . var_export($attendu, true) . ', obtenu ' . var_export($obtenu, true)) . "\n";
    if (!$ok) $echecs++;
}

db()->beginTransaction();
try {
    $n = (int)valeur('SELECT COALESCE(MAX(numero_client), 0) + 1000 FROM clients');
    $client = inserer('clients', ['numero_client' => $n, 'nom' => 'Client test fictif', 'nom_facturation' => 'Client test fictif', 'type_tva' => 'reelle']);
    $clientForfait = inserer('clients', ['numero_client' => $n + 1, 'nom' => 'Client forfait fictif', 'nom_facturation' => 'Client forfait fictif', 'type_tva' => 'forfait', 'remise_defaut' => 10]);
    $clientCoco = inserer('clients', ['numero_client' => $n + 2, 'nom' => 'Client cocontractant fictif', 'nom_facturation' => 'Client cocontractant fictif', 'type_tva' => 'cocontractant']);
    $tracteur = inserer('tracteurs', ['nom' => 'Tracteur test fictif']);
    $ha = unite_id('ha');
    $ballots = unite_id('ballots');

    // Andaineuse : 50 €/ha, +2,50 pour le client, +10 pour le tracteur.
    $andain = inserer('outils', ['nom' => 'Andaineuse test', 'type_travail' => 'Andainage', 'tva_reelle' => 6, 'tva_forfait' => 12]);
    $qHa = inserer('outils_quantites', ['outil_id' => $andain, 'position' => 1, 'unite_id' => $ha, 'type' => 'surface', 'obligatoire' => 1, 'prix_base' => 50]);
    $liste = inserer('outils_listes', ['outil_id' => $andain, 'position' => 1, 'libelle' => 'Largeur', 'obligatoire' => 0]);
    $large = inserer('outils_valeurs', ['liste_id' => $liste, 'libelle' => '9 m', 'ordre' => 1]);
    inserer('outils_valeurs_prix', ['valeur_id' => $large, 'quantite_id' => $qHa, 'supplement' => 1.40]);
    inserer('outils_prix_clients', ['outil_id' => $andain, 'client_id' => $client, 'quantite_id' => $qHa, 'supplement' => 2.50]);
    inserer('outils_prix_tracteurs', ['outil_id' => $andain, 'tracteur_id' => $tracteur, 'quantite_id' => $qHa, 'supplement' => 10]);

    // Presse : ballots facturés, heures non facturées, quantité facultative sans prix.
    $presse = inserer('outils', ['nom' => 'Presse test', 'type_travail' => 'Pressage']);
    $qBallots = inserer('outils_quantites', ['outil_id' => $presse, 'position' => 1, 'unite_id' => $ballots, 'prix_base' => 7]);
    $qHeures = inserer('outils_quantites', ['outil_id' => $presse, 'position' => 2, 'unite_id' => unite_id('heures'), 'prix_base' => 80, 'a_facturer' => 0]);
    $qSansPrix = inserer('outils_quantites', ['outil_id' => $presse, 'position' => 3, 'unite_id' => unite_id('pièces'), 'prix_base' => null]);
    $stats = inserer('outils', ['nom' => 'Outil stats test', 'type_travail' => 'Comptage', 'stats_seulement' => 1]);
    $qStats = inserer('outils_quantites', ['outil_id' => $stats, 'position' => 1, 'unite_id' => $ha, 'prix_base' => 30]);

    $cat = (int)valeur('SELECT id FROM produits_categories ORDER BY id LIMIT 1');
    $plastique = inserer('produits', ['categorie_id' => $cat, 'nom' => 'Plastique test', 'unite_dosage' => 'sans dosage', 'unite_stock' => 'rouleaux', 'facture' => 1, 'prix_vente' => 95, 'tva' => 21]);
    $engrais = inserer('produits', ['categorie_id' => $cat, 'nom' => 'Engrais test', 'unite_dosage' => 'kg/ha', 'unite_stock' => 'sacs', 'conversion' => 25, 'facture' => 1, 'prix_vente' => 20, 'tva' => 6]);
    $gratuit = inserer('produits', ['categorie_id' => $cat, 'nom' => 'Produit du client test', 'unite_dosage' => 'L/ha', 'unite_stock' => 'L', 'facture' => 0]);
    inserer('produits_prix_clients', ['produit_id' => $plastique, 'client_id' => $client, 'prix' => 90]);

    $travail = function (int $clientId, int $outilId, array $quantites, array $options = [], ?int $tracteurId = null, array $produits = [], ?int $facture = null) {
        $id = inserer('travaux', ['statut' => 'a_valider', 'client_id' => $clientId, 'client_facture_id' => $facture, 'outil_id' => $outilId, 'tracteur_id' => $tracteurId, 'source' => 'bureau']);
        foreach ($quantites as $qid => $v) {
            $q = ligne('SELECT q.position, u.nom FROM outils_quantites q JOIN unites u ON u.id = q.unite_id WHERE q.id = ?', [$qid]);
            inserer('travaux_quantites', ['travail_id' => $id, 'quantite_id' => $qid, 'position' => $q['position'], 'unite' => $q['nom'], 'valeur' => $v]);
        }
        foreach ($options as $lid => $vid) inserer('travaux_options', ['travail_id' => $id, 'liste_id' => $lid, 'valeur_id' => $vid, 'libelle' => valeur('SELECT libelle FROM outils_valeurs WHERE id = ?', [$vid]), 'liste_libelle' => 'x']);
        foreach ($produits as $pid => $total) inserer('travaux_produits', ['travail_id' => $id, 'produit_id' => $pid, 'total' => $total]);
        calculer_lignes($id);
        return $id;
    };

    echo "Prix de base + client (exemple de la fiche) :\n";
    $t1 = $travail($client, $andain, [$qHa => 8.20]);
    $l = lignes_travail($t1);
    verifier('une ligne', 1, count($l));
    verifier('prix 50 + 2,50', 52.50, $l[0]['prix_unitaire']);
    verifier('total 8,20 × 52,50', 430.50, $l[0]['total_ht']);
    verifier('TVA réelle de l\'outil', '6', $l[0]['tva_code']);
    verifier('description', 'Andainage', $l[0]['description']);
    verifier('unité de l\'outil', 'ha', $l[0]['unite']);

    echo "Option + client + tracteur :\n";
    $t2 = $travail($client, $andain, [$qHa => 10], [$liste => $large], $tracteur);
    $l = lignes_travail($t2)[0];
    verifier('50 + 1,40 + 2,50 + 10', 63.90, $l['prix_unitaire']);
    verifier('description avec option', 'Andainage / 9 m', $l['description']);
    verifier('détail du calcul', 'Prix de base 50,00 9 m + 1,40 client + 2,50 tracteur + 10,00 = 63,90', $l['detail_calcul']);

    echo "Client au forfait avec remise 10 % :\n";
    $t3 = $travail($clientForfait, $andain, [$qHa => 4]);
    $l = lignes_travail($t3)[0];
    verifier('pas de supplément client', 50.0, $l['prix_unitaire']);
    verifier('remise de la fiche client', 10.0, $l['remise']);
    verifier('total 4 × 50 × 0,9', 180.0, $l['total_ht']);
    verifier('TVA forfait de l\'outil', '12', $l['tva_code']);

    echo "Client à facturer différent (les prix suivent le client à facturer) :\n";
    $t4 = $travail($clientForfait, $andain, [$qHa => 2], [], null, [], $client);
    $l = lignes_travail($t4)[0];
    verifier('supplément du client facturé', 52.50, $l['prix_unitaire']);
    verifier('TVA du client facturé', '6', $l['tva_code']);

    echo "Co-contractant :\n";
    $t5 = $travail($clientCoco, $andain, [$qHa => 1], [], null, [$plastique => 2]);
    $l = lignes_travail($t5);
    verifier('régime du client sur l\'outil', 'cocontractant', $l[0]['tva_code']);
    verifier('régime du client sur le produit', 'cocontractant', $l[1]['tva_code']);

    echo "Presse : quantité non facturée, quantité vide, prix manquant :\n";
    $t6 = $travail($client, $presse, [$qBallots => 120, $qHeures => 3, $qSansPrix => 2]);
    $l = lignes_travail($t6);
    verifier('deux lignes (ballots + pièces)', 2, count($l));
    verifier('120 ballots × 7', 840.0, $l[0]['total_ht']);
    verifier('prix manquant signalé', 1, $l[1]['prix_manquant']);
    verifier('ligne à 0', 0.0, $l[1]['total_ht']);
    $t6b = $travail($client, $presse, [$qBallots => null]);
    verifier('quantité vide : pas de ligne', 0, count(lignes_travail($t6b)));

    echo "Outil « statistiques seulement » :\n";
    verifier('aucune ligne', 0, count(lignes_travail($travail($client, $stats, [$qStats => 5]))));

    echo "Produits :\n";
    $t7 = $travail($clientForfait, $andain, [$qHa => 1], [], null, [$plastique => 2, $engrais => 500, $gratuit => 10]);
    $l = lignes_travail($t7);
    verifier('produit non facturé ignoré', 3, count($l));
    $p = array_values(array_filter($l, fn($x) => $x['description'] === 'Plastique test'))[0];
    verifier('2 rouleaux × 95', 171.0, $p['total_ht']);   // remise 10 % du client forfait
    verifier('TVA du produit', '21', $p['tva_code']);
    $e = array_values(array_filter($l, fn($x) => $x['description'] === 'Engrais test'))[0];
    verifier('500 kg ÷ 25 = 20 sacs', 20.0, $e['quantite']);
    verifier('unité de stockage', 'sacs', $e['unite']);
    $t8 = $travail($client, $andain, [$qHa => 1], [], null, [$plastique => 2]);
    $p = array_values(array_filter(lignes_travail($t8), fn($x) => $x['origine'] === 'produit'))[0];
    verifier('prix du produit pour ce client', 90.0, $p['prix_unitaire']);

    echo "Prix changé à la main, puis recalcul :\n";
    $l = lignes_travail($t1)[0];
    appliquer_lignes_post($t1, ['lignes' => [$l['id'] => ['prix' => '55', 'remise' => '0', 'total' => nombre_fr($l['total_ht']), 'tva' => '6']]]);
    requete('UPDATE travaux_quantites SET valeur = 10 WHERE travail_id = ?', [$t1]);
    calculer_lignes($t1);
    $l = lignes_travail($t1)[0];
    verifier('prix choisi gardé', 55.0, $l['prix_unitaire']);
    verifier('prix calculé gardé à côté', 52.50, $l['prix_calcule']);
    verifier('total = 10 × 55', 550.0, $l['total_ht']);
    appliquer_lignes_post($t1, ['revenir' => $l['id'], 'lignes' => [$l['id'] => ['prix' => '55', 'remise' => '0', 'total' => '550,00', 'tva' => '6']]]);
    calculer_lignes($t1);
    $l = lignes_travail($t1)[0];
    verifier('revenir au prix calculé', 52.50, $l['prix_unitaire']);

    echo "Forfait (total tapé) :\n";
    appliquer_lignes_post($t1, ['lignes' => [$l['id'] => ['prix' => '52,50', 'remise' => '0', 'total' => '500', 'tva' => '6']]]);
    calculer_lignes($t1);
    $l = lignes_travail($t1)[0];
    verifier('total forfaitaire gardé', 500.0, $l['total_ht']);
    verifier('total calculé gardé', 525.0, $l['total_calcule']);

    echo "Ligne libre et totaux :\n";
    $err = appliquer_lignes_post($t1, ['nouvelle_ligne' => ['description' => 'Déplacement', 'quantite' => '1', 'unite' => 'unités', 'prix' => '25', 'tva' => '21']]);
    verifier('pas d\'erreur', [], $err);
    $err = appliquer_lignes_post($t1, ['nouvelle_ligne' => ['description' => 'Incomplète', 'quantite' => '', 'unite' => '', 'prix' => '', 'tva' => '21']]);
    verifier('ligne libre incomplète refusée', 1, count($err));
    calculer_lignes($t1);
    $tot = totaux_lignes(lignes_travail($t1));
    verifier('total HT 500 + 25', 525.0, $tot['ht']);
    verifier('TVA 30,00 + 5,25', 35.25, $tot['tva']);
    verifier('total TVAC', 560.25, $tot['tvac']);
} finally {
    db()->rollBack();   // rien n'est gardé
}
echo $echecs ? "\n$echecs échec(s).\n" : "\nTout est bon.\n";
exit($echecs ? 1 : 0);
