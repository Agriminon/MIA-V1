<?php
// Fiche 18 : l'espace du client (travaux, factures, parcelles, commander, infos). Tout est filtré sur son numéro de client.
require_once MIA_RACINE . '/app/lib/acces_client.php';
exiger_client();
$cid = mon_client_id();
$permis = array_filter(['travaux' => client_peut('travaux') || client_peut('travaux_prevus'), 'factures' => client_peut('factures') || client_peut('fichiers'),
    'parcelles' => client_peut('parcelles'), 'commander' => client_peut('commander'), 'infos' => client_peut('infos')]);
$onglet = (string)($_GET['onglet'] ?? '');
if (!isset($permis[$onglet])) $onglet = (string)(array_key_first($permis) ?? '');

if (est_post()) {
    verifier_csrf();
    $action = (string)($_POST['action'] ?? '');
    if ($action === 'commander') {
        exiger_client('commander');
        $r = enregistrer_commande($cid, $_POST);
        if (is_array($r)) { $_SESSION['commande_post'] = $_POST; flash(implode(' ', $r) . ' Rien n\'a été envoyé.', 'erreur'); rediriger('espace', ['onglet' => 'commander']); }
        flash('Commande envoyée. Le bureau vous répondra en la planifiant.');
        rediriger('espace', ['onglet' => 'commander']);
    }
    if ($action === 'archiver_parcelle') {
        exiger_client('parcelles_modifier');
        $p = parcelle_du_client(post_entier('id') ?? 0, $cid);
        if ($p && !$p['archive_le']) {
            requete('UPDATE parcelles SET archive_le = NOW() WHERE id = ?', [$p['id']]);
            noter_par_client('parcelle', (int)$p['id'], 'parcelle « ' . $p['nom'] . ' » archivée');
            flash('Parcelle archivée.');
        }
        rediriger('espace', ['onglet' => 'parcelles']);
    }
    rediriger('espace');
}

$d = ['titre' => 'Mon espace', 'onglet_client' => $onglet, 'onglet' => $onglet, 'client' => ligne('SELECT * FROM clients WHERE id = ?', [$cid])];
if ($onglet === 'travaux') {
    $annees = annees_espace($cid);
    $annee = (int)($_GET['annee'] ?? ($annees[0] ?? date('Y')));
    if ($annee && !in_array($annee, $annees, true)) $annee = $annees[0] ?? (int)date('Y');
    $d += ['annees' => $annees, 'annee' => $annee, 'travaux' => client_peut('travaux') || client_peut('travaux_prevus') ? travaux_espace($cid, $annee, client_peut('travaux_prevus')) : [],
        'stats' => client_peut('stats') ? stats_espace($cid, $annee) : null, 'chantiers' => client_peut('travaux_prevus') ? chantiers_espace($cid) : []];
    if (!client_peut('travaux')) $d['travaux'] = array_values(array_filter($d['travaux'], fn($t) => $t['statut'] !== 'valide'));
}
if ($onglet === 'factures') $d += ['factures' => client_peut('factures') ? factures_espace($cid) : null, 'fichiers' => client_peut('fichiers') ? fichiers_espace($cid) : null];
if ($onglet === 'parcelles') {
    $d['parcelles'] = parcelles_du_client($cid);
    $d['assolements'] = lignes('SELECT a.*, tc.nom AS culture_nom, tc.couleur AS culture_couleur, (SELECT GROUP_CONCAT(pa.nom ORDER BY pa.nom SEPARATOR \', \') FROM assolements_parcelles ap JOIN parcelles pa ON pa.id = ap.parcelle_id WHERE ap.assolement_id = a.id) AS parcelles
                                FROM assolements a JOIN types_cultures tc ON tc.id = a.type_culture_id WHERE a.client_id = ? AND a.archive_le IS NULL ORDER BY a.debut DESC LIMIT 100', [$cid]);
}
if ($onglet === 'commander') {
    $d += ['outils' => outils_commandables(), 'parcelles' => parcelles_du_client($cid), 'commandes' => commandes_du_client($cid), 'v' => $_SESSION['commande_post'] ?? []];
    unset($_SESSION['commande_post']);
}
page('client/espace', $d);
