<?php
// Données de démo FICTIVES : citernes, plan d'entretien, un entretien et deux pleins (fiche 11).
require_once MIA_RACINE . '/app/lib/entretiens.php';

$cour = inserer('citernes', ['nom' => 'Citerne de la cour', 'capacite_l' => 5000, 'carburant' => 'Gasoil']);
inserer('citernes', ['nom' => 'Citerne du hangar', 'capacite_l' => 3000, 'carburant' => 'Gasoil']);
$case = ligne("SELECT id, compteur_h FROM tracteurs WHERE nom = 'Case 240'");
$fendt = ligne("SELECT id, compteur_h FROM tracteurs WHERE nom = 'Fendt 724'");
$herse = (int)valeur("SELECT id FROM outils WHERE nom = 'Herse rotative 4 m'");
$type = fn($nom) => (int)valeur('SELECT id FROM entretiens_types WHERE nom = ?', [$nom]);
$chauffeur = ligne("SELECT u.id, u.personne_id FROM utilisateurs u WHERE u.role = 'chauffeur' ORDER BY u.id LIMIT 1");
$uuid = fn() => sprintf('%04x%04x-%04x-4%03x-%04x-%04x%04x%04x', mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xfff), mt_rand(0x8000, 0xbfff), mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff));

if ($case && $fendt) {
    $c = (float)$case['compteur_h'];
    // Vidange due dans 40 h (orange), graissage en retard de 2 jours (rouge), filtres loin (vert).
    enregistrer_plan('tracteur', (int)$case['id'], ['type_id' => $type('Vidange moteur'), 'tous_les_h' => 500, 'tous_les_jours' => 365, 'prevenir_h' => 50, 'prevenir_jours' => 30,
        'depart_compteur' => $c - 460, 'depart_date' => date('Y-m-d', strtotime('-5 months')), 'produits' => []], null);
    enregistrer_plan('tracteur', (int)$case['id'], ['type_id' => $type('Graissage'), 'tous_les_h' => null, 'tous_les_jours' => 7, 'prevenir_h' => 50, 'prevenir_jours' => 2,
        'depart_compteur' => null, 'depart_date' => date('Y-m-d', strtotime('-9 days')), 'produits' => []], null);
    enregistrer_plan('tracteur', (int)$fendt['id'], ['type_id' => $type('Filtres'), 'tous_les_h' => 1000, 'tous_les_jours' => null, 'prevenir_h' => 50, 'prevenir_jours' => 7,
        'depart_compteur' => (float)$fendt['compteur_h'] - 300, 'depart_date' => date('Y-m-d', strtotime('-3 months')), 'produits' => []], null);
    if ($herse) enregistrer_plan('outil', $herse, ['type_id' => $type('Graissage'), 'tous_les_h' => 50, 'tous_les_jours' => 30, 'prevenir_h' => 10, 'prevenir_jours' => 5,
        'depart_compteur' => null, 'depart_date' => date('Y-m-d', strtotime('-20 days')), 'produits' => []], null);

    // Deux pleins du Case : le second a une consommation (litres ÷ heures entre les deux).
    $demo = ['statut' => 'valide', 'source' => 'bureau', 'cree_le' => date('Y-m-d H:i:s'), 'valide_le' => date('Y-m-d H:i:s')];
    inserer('pleins', ['tracteur_id' => $case['id'], 'citerne_id' => $cour, 'ouvrier_id' => $chauffeur['personne_id'] ?? null, 'date' => date('Y-m-d', strtotime('-6 days')), 'litres' => 310, 'compteur' => $c - 22] + $demo);
    inserer('pleins', ['tracteur_id' => $case['id'], 'citerne_id' => $cour, 'ouvrier_id' => $chauffeur['personne_id'] ?? null, 'date' => date('Y-m-d', strtotime('-2 days')), 'litres' => 285, 'compteur' => $c] + $demo);
    recalculer_conso((int)$case['id']);

    // Un plein et un entretien envoyés par un chauffeur, à valider.
    if ($chauffeur) {
        $u = ['id' => $chauffeur['id'], 'personne_id' => $chauffeur['personne_id']];
        recevoir_plein(['uuid' => $uuid(), 'date' => date('Y-m-d', strtotime('-1 day')), 'tracteur_id' => $fendt['id'], 'citerne_id' => $cour, 'litres' => 240, 'compteur' => (float)$fendt['compteur_h'] + 9], $u);
        $hier = date('Y-m-d', strtotime('-1 day'));
        recevoir_entretien(['uuid' => $uuid(), 'materiel_type' => 'tracteur', 'materiel_id' => $case['id'], 'type_id' => $type('Graissage'),
            'date_debut' => "$hier 17:00", 'date_fin' => "$hier 17:30", 'remarque' => 'Graisseur du pivot avant bouché, à changer.'], $u);
    }
}
