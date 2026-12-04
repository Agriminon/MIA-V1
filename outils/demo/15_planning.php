<?php
// Données de démo FICTIVES (fiche 15) : une semaine de planning pour 3 chauffeurs.
require_once MIA_RACINE . '/app/lib/planning.php';
if (!valeur('SELECT COUNT(*) FROM planning')) {
    $chauffeurs = array_column(lignes("SELECT p.id FROM personnel p JOIN utilisateurs u ON u.personne_id = p.id WHERE u.role = 'chauffeur' AND u.actif = 1 ORDER BY p.id LIMIT 3"), 'id');
    $clients = array_column(lignes('SELECT id FROM clients WHERE archive_le IS NULL AND fusionne_dans_id IS NULL ORDER BY id LIMIT 4'), 'id');
    $outils = array_column(lignes('SELECT id FROM outils WHERE archive_le IS NULL ORDER BY id LIMIT 5'), 'id');
    $tracteurs = array_column(lignes("SELECT id FROM tracteurs WHERE archive_le IS NULL AND etat = 'service' ORDER BY id LIMIT 3"), 'id');
    if ($chauffeurs && $clients && $outils) {
        $lundi = lundi_de(date('Y-m-d'));
        $consignes = ['Entrer par le chemin du bas.', null, 'Attention au fossé le long de la route.', null, 'Le client sera présent à 8 h.'];
        $n = 0;
        for ($j = 0; $j < 6; $j++) {
            foreach ($chauffeurs as $i => $ouvrier) {
                if (($j + $i) % 4 === 3) continue;   // quelques jours libres
                $n++;
                $client = (int)$clients[$n % count($clients)];
                $outil = (int)$outils[($n + $i) % count($outils)];
                [$deb, $fin] = $j === 5 ? ['07:30', '12:30'] : ($n % 3 ? ['08:00', '17:00'] : ['07:00', '18:00']);
                $d = ['client_id' => $client, 'outil_id' => $outil, 'ouvrier_id' => (int)$ouvrier,
                    'tracteur_id' => $tracteurs ? (int)$tracteurs[$i % count($tracteurs)] : null,
                    'date' => date('Y-m-d', strtotime($lundi . " +$j days")), 'debut_prevu' => "$deb:00", 'fin_prevue' => "$fin:00",
                    'duree_prevue_min' => (int)((strtotime("2000-01-01 $fin") - strtotime("2000-01-01 $deb")) / 60),
                    'consignes' => $consignes[$n % count($consignes)],
                    'parcelles' => array_map('intval', array_column(lignes('SELECT id FROM parcelles WHERE client_id = ? AND archive_le IS NULL ORDER BY id LIMIT 2', [$client]), 'id')),
                    'options' => []];
                enregistrer_chantier($d, null);
            }
        }
    }
}
