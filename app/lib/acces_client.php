<?php
// Fiche 18 : accès client (l'agriculteur voit ses travaux, ses factures, ses parcelles et commande un travail).
declare(strict_types=1);

require_once MIA_RACINE . '/app/lib/parcelles.php';

const DROITS_CLIENT = [
    'infos' => 'Voir ses informations',
    'stats' => 'Voir ses statistiques (hectares, nombre de travaux)',
    'travaux' => 'Voir ses travaux réalisés',
    'travaux_prevus' => 'Voir ses travaux planifiés et à valider',
    'produits' => 'Voir les produits utilisés sur ses travaux',
    'factures' => 'Voir ses factures',
    'parcelles' => 'Voir ses parcelles et assolements',
    'parcelles_modifier' => 'Ajouter, modifier, archiver ses parcelles et assolements',
    'fichiers' => 'Voir ses fichiers',
    'commander' => 'Commander un travail',
];

const STATUTS_COMMANDE = ['nouvelle' => 'À planifier', 'planifiee' => 'Planifiée', 'refusee' => 'Refusée'];

/** Droits d'un client : ceux de sa fiche s'il en a, sinon ceux par défaut (Paramètres). */
function droits_client(?int $clientId): array
{
    $d = array_fill_keys(array_keys(DROITS_CLIENT), false);
    foreach (lignes('SELECT droit, autorise FROM acces_client_droits WHERE client_id IS NULL') as $l) if (isset($d[$l['droit']])) $d[$l['droit']] = (bool)$l['autorise'];
    if ($clientId) foreach (lignes('SELECT droit, autorise FROM acces_client_droits WHERE client_id = ?', [$clientId]) as $l) if (isset($d[$l['droit']])) $d[$l['droit']] = (bool)$l['autorise'];
    return $d;
}

function droits_client_propres(int $clientId): bool
{
    return (bool)valeur('SELECT COUNT(*) FROM acces_client_droits WHERE client_id = ?', [$clientId]);
}

/** Enregistre les cases cochées. $clientId null = droits par défaut. $defaut true = le client reprend les droits par défaut. */
function enregistrer_droits_client(?int $clientId, array $coches, bool $defaut = false): void
{
    $avant = droits_client($clientId);
    transaction(function () use ($clientId, $coches, $defaut) {
        if ($clientId) requete('DELETE FROM acces_client_droits WHERE client_id = ?', [$clientId]);
        else requete('DELETE FROM acces_client_droits WHERE client_id IS NULL');
        if ($clientId && $defaut) return;
        foreach (array_keys(DROITS_CLIENT) as $k) inserer('acces_client_droits', ['client_id' => $clientId, 'droit' => $k, 'autorise' => !empty($coches[$k]) ? 1 : 0]);
    });
    $apres = droits_client($clientId);
    $diff = [];
    foreach ($apres as $k => $v) if ($v !== $avant[$k]) $diff[] = DROITS_CLIENT[$k] . ($v ? ' : oui' : ' : non');
    if ($diff) noter_historique($clientId ? 'client' : 'parametres', $clientId ?? 0, 'modification', 'Droits de l\'accès client', null, implode(' ; ', $diff));
}

function est_client(): bool
{
    return (moi()['role'] ?? '') === 'client';
}

/** Le numéro du client connecté. Toutes les requêtes de l'espace client filtrent dessus (règle 1). */
function mon_client_id(): int
{
    $id = (int)(moi()['client_id'] ?? 0);
    if (!est_client() || !$id) { http_response_code(403); exit('Accès refusé.'); }
    return $id;
}

function client_peut(string $droit): bool
{
    static $cache = null;
    if (!est_client()) return false;
    $cache ??= droits_client(mon_client_id());
    return !empty($cache[$droit]);
}

function exiger_client(?string $droit = null): void
{
    exiger_connexion();
    if (!est_client()) rediriger('accueil');
    if ($droit && !client_peut($droit)) {
        http_response_code(403);
        page('erreur', ['titre' => 'Accès refusé', 'message' => 'Cette partie n\'est pas ouverte pour votre compte. Appelez le bureau.']);
        exit;
    }
}

/* ---------- Côté bureau : le compte du client ---------- */

function acces_du_client(int $clientId): ?array
{
    return ligne("SELECT * FROM utilisateurs WHERE client_id = ? AND role = 'client'", [$clientId]);
}

function creer_acces_client(int $clientId, string $identifiant, string $mdp): int|array
{
    require_once MIA_RACINE . '/app/lib/personnel.php';
    $e = [];
    $identifiant = trim($identifiant);
    if ($identifiant === '' || mb_strlen($identifiant) > 100) $e['identifiant'] = 'L\'identifiant est obligatoire (100 caractères maximum).';
    elseif (valeur('SELECT COUNT(*) FROM utilisateurs WHERE identifiant = ?', [$identifiant])) $e['identifiant'] = 'Cet identifiant est déjà pris.';
    if ($m = valider_mdp($mdp)) $e['mdp'] = $m;
    if (acces_du_client($clientId)) $e['identifiant'] = 'Ce client a déjà un accès.';
    if ($e) return $e;
    $uid = inserer('utilisateurs', ['personne_id' => null, 'client_id' => $clientId, 'identifiant' => $identifiant, 'mot_de_passe_hash' => password_hash($mdp, PASSWORD_DEFAULT),
        'doit_changer_mdp' => 1, 'role' => 'client', 'actif' => 1, 'cree_le' => date('Y-m-d H:i:s')]);
    noter_historique('utilisateur', $uid, 'creation', 'role', null, 'client');
    noter_historique('client', $clientId, 'modification', 'Accès client', null, $identifiant);
    return $uid;
}

/** Identifiant proposé : « prenom.nom » du nom du client, sans accents, libre. */
function identifiant_propose(string $nom): string
{
    $base = trim(preg_replace('/[^a-z0-9]+/', '.', normaliser($nom)), '.') ?: 'client';
    $base = mb_substr($base, 0, 40);
    $i = '';
    while (valeur('SELECT COUNT(*) FROM utilisateurs WHERE identifiant = ?', [$base . $i])) $i = (int)$i + 1;
    return $base . $i;
}

/* ---------- Côté client : ses données ---------- */

/** Travaux du client (chez lui ou facturés à lui). Jamais : notes internes, remarques IA, prix (règle 2). */
function travaux_espace(int $clientId, ?int $annee, bool $prevus): array
{
    $statuts = $prevus ? "'valide', 'a_valider'" : "'valide'";
    $params = [$clientId, $clientId];
    $w = '';
    if ($annee) { $w = ' AND YEAR(t.date_debut) = ?'; $params[] = $annee; }
    $l = lignes("SELECT t.id, t.statut, t.date_debut, t.duree_min, o.nom AS outil_nom, o.type_travail, p.initiales AS ouvrier
                 FROM travaux t LEFT JOIN outils o ON o.id = t.outil_id LEFT JOIN personnel p ON p.id = t.ouvrier_id
                 WHERE (t.client_id = ? OR t.client_facture_id = ?) AND t.archive_le IS NULL AND t.statut IN ($statuts)$w
                 ORDER BY t.date_debut DESC, t.id DESC LIMIT 500", $params);
    foreach ($l as &$t) {
        $t['parcelles'] = lignes('SELECT pa.nom, tp.surface_ha FROM travaux_parcelles tp JOIN parcelles pa ON pa.id = tp.parcelle_id WHERE tp.travail_id = ? ORDER BY pa.nom', [$t['id']]);
        $t['quantites'] = lignes('SELECT unite, valeur FROM travaux_quantites WHERE travail_id = ? AND valeur IS NOT NULL ORDER BY position', [$t['id']]);
        $t['produits'] = lignes('SELECT pr.nom, tp.dose, tp.unite_dosage, tp.total, pr.unite_stock FROM travaux_produits tp JOIN produits pr ON pr.id = tp.produit_id WHERE tp.travail_id = ? ORDER BY pr.nom', [$t['id']]);
    }
    return $l;
}

function chantiers_espace(int $clientId): array
{
    if (!table_existe('planning')) return [];
    return lignes("SELECT pl.id, pl.date, pl.debut_prevu, o.nom AS outil_nom FROM planning pl LEFT JOIN outils o ON o.id = pl.outil_id
                   WHERE pl.client_id = ? AND pl.statut = 'prevu' AND pl.archive_le IS NULL AND pl.date >= CURDATE() ORDER BY pl.date, pl.debut_prevu LIMIT 50", [$clientId]);
}

function stats_espace(int $clientId, ?int $annee): array
{
    $params = [$clientId, $clientId];
    $w = '';
    if ($annee) { $w = ' AND YEAR(t.date_debut) = ?'; $params[] = $annee; }
    return lignes("SELECT o.type_travail, COUNT(DISTINCT t.id) AS nb, COALESCE(SUM(tp.surface_ha), 0) AS ha
                   FROM travaux t LEFT JOIN outils o ON o.id = t.outil_id LEFT JOIN travaux_parcelles tp ON tp.travail_id = t.id
                   WHERE (t.client_id = ? OR t.client_facture_id = ?) AND t.statut = 'valide' AND t.archive_le IS NULL$w
                   GROUP BY o.type_travail ORDER BY nb DESC", $params);
}

function annees_espace(int $clientId): array
{
    return array_map('intval', array_column(lignes("SELECT DISTINCT YEAR(date_debut) AS a FROM travaux WHERE (client_id = ? OR client_facture_id = ?) AND archive_le IS NULL ORDER BY a DESC", [$clientId, $clientId]), 'a'));
}

/** Factures du client. Partie A : les pro forma envoyées ; les factures définitives viendront avec la suite de la fiche 17. */
function factures_espace(int $clientId): array
{
    if (!table_existe('factures')) return [];
    return lignes("SELECT id, type, numero, date, echeance, total_ht, total_ttc, statut FROM factures
                   WHERE client_id = ? AND archive_le IS NULL AND (type <> 'pro_forma' OR statut = 'envoyee') ORDER BY date DESC, id DESC", [$clientId]);
}

function fichiers_espace(int $clientId): array
{
    return lignes("SELECT f.id, f.nom_origine, f.taille, f.cree_le, f.fiche, pa.nom AS parcelle_nom FROM fichiers f
                   LEFT JOIN parcelles pa ON f.fiche = 'parcelle' AND pa.id = f.fiche_id
                   WHERE f.archive_le IS NULL AND ((f.fiche = 'client' AND f.fiche_id = ?) OR (f.fiche = 'parcelle' AND pa.client_id = ?))
                   ORDER BY f.cree_le DESC", [$clientId, $clientId]);
}

/** Un fichier que ce client a le droit d'ouvrir. */
function fichier_du_client(array $f, int $clientId): bool
{
    if ($f['archive_le']) return false;
    if ($f['fiche'] === 'client') return (int)$f['fiche_id'] === $clientId;
    if ($f['fiche'] === 'parcelle') return (int)valeur('SELECT client_id FROM parcelles WHERE id = ?', [$f['fiche_id']]) === $clientId;
    return false;
}

/** Une parcelle du client connecté, sinon null (règle 1 : jamais celle d'un autre). */
function parcelle_du_client(int $id, int $clientId): ?array
{
    $p = parcelle($id);
    return $p && (int)$p['client_id'] === $clientId ? $p : null;
}

/** Ce que le client change est noté « modifié par le client » et signalé au bureau (règle 3). */
function noter_par_client(string $fiche, int $id, string $quoi): void
{
    noter_historique($fiche, $id, 'modification', 'Modifié par le client', null, $quoi);
    inserer('acces_client_signalements', ['client_id' => mon_client_id(), 'fiche' => $fiche, 'fiche_id' => $id, 'texte' => mb_substr($quoi, 0, 300), 'le' => date('Y-m-d H:i:s')]);
}

/* ---------- Commandes ---------- */

function outils_commandables(): array
{
    return lignes('SELECT id, nom, type_travail FROM outils WHERE visible_client = 1 AND archive_le IS NULL ORDER BY type_travail, nom');
}

function commande(int $id): ?array
{
    $c = ligne('SELECT co.*, cl.nom AS client_nom, o.nom AS outil_nom FROM commandes co JOIN clients cl ON cl.id = co.client_id LEFT JOIN outils o ON o.id = co.outil_id WHERE co.id = ?', [$id]);
    if ($c) $c['parcelles'] = lignes('SELECT pa.id, pa.nom, pa.surface_ha FROM commandes_parcelles cp JOIN parcelles pa ON pa.id = cp.parcelle_id WHERE cp.commande_id = ? ORDER BY pa.nom', [$id]);
    return $c;
}

function commandes_du_client(int $clientId): array
{
    return lignes('SELECT co.*, o.nom AS outil_nom, pl.date AS date_prevue FROM commandes co LEFT JOIN outils o ON o.id = co.outil_id LEFT JOIN planning pl ON pl.id = co.planning_id
                   WHERE co.client_id = ? ORDER BY co.cree_le DESC LIMIT 50', [$clientId]);
}

function commandes_a_planifier(): array
{
    if (!table_existe('commandes')) return [];
    $l = lignes("SELECT co.*, cl.nom AS client_nom, o.nom AS outil_nom FROM commandes co JOIN clients cl ON cl.id = co.client_id LEFT JOIN outils o ON o.id = co.outil_id
                 WHERE co.statut = 'nouvelle' ORDER BY co.periode_du, co.id");
    foreach ($l as &$c) $c['ha'] = (float)valeur('SELECT COALESCE(SUM(pa.surface_ha), 0) FROM commandes_parcelles cp JOIN parcelles pa ON pa.id = cp.parcelle_id WHERE cp.commande_id = ?', [$c['id']]);
    return $l;
}

/** Vérifie et enregistre la commande du client. Renvoie l'id ou les erreurs. */
function enregistrer_commande(int $clientId, array $post): int|array
{
    $e = [];
    $outil = (string)($post['outil'] ?? '');
    $texte = mb_substr(trim((string)($post['texte'] ?? '')), 0, 500);
    $outilId = null;
    if ($outil === 'autre') { if ($texte === '') $e['texte'] = 'Décrivez le travail souhaité.'; }
    elseif (ctype_digit($outil) && valeur('SELECT COUNT(*) FROM outils WHERE id = ? AND visible_client = 1 AND archive_le IS NULL', [(int)$outil])) $outilId = (int)$outil;
    else $e['outil'] = 'Choisissez le travail souhaité.';
    $du = (string)($post['du'] ?? ''); $au = (string)($post['au'] ?? '');
    if (!date_valide($du)) $e['du'] = 'Date de début obligatoire.';
    if (!date_valide($au)) $e['au'] = 'Date de fin obligatoire.';
    elseif (date_valide($du) && $au < $du) $e['au'] = 'La fin doit être le même jour ou après le début.';
    if (date_valide($au) && $au < date('Y-m-d')) $e['au'] = 'Cette période est déjà passée.';
    $ids = array_values(array_unique(array_filter(array_map('intval', (array)($post['parcelles'] ?? [])))));
    foreach ($ids as $pid) if (!parcelle_du_client($pid, $clientId)) { $e['parcelles'] = 'Parcelle inconnue.'; break; }
    if ($e) return $e;
    return transaction(function () use ($clientId, $outilId, $texte, $du, $au, $ids, $post) {
        $id = inserer('commandes', ['client_id' => $clientId, 'outil_id' => $outilId, 'texte' => $texte ?: null, 'periode_du' => $du, 'periode_au' => $au,
            'remarque' => mb_substr(trim((string)($post['remarque'] ?? '')), 0, 2000) ?: null, 'statut' => 'nouvelle', 'cree_par' => moi_id(), 'cree_le' => date('Y-m-d H:i:s')]);
        foreach ($ids as $pid) inserer('commandes_parcelles', ['commande_id' => $id, 'parcelle_id' => $pid]);
        noter_historique('commande', $id, 'creation', null, null, 'par le client');
        return $id;
    });
}

function refuser_commande(int $id, string $message): void
{
    requete("UPDATE commandes SET statut = 'refusee', message_refus = ?, traite_par = ?, traite_le = NOW() WHERE id = ? AND statut = 'nouvelle'", [$message, moi_id(), $id]);
    noter_historique('commande', $id, 'modification', 'Statut', 'À planifier', 'Refusée : ' . $message);
}

/** Appelé quand le bureau enregistre un chantier venu d'une commande. */
function commande_planifiee(int $commandeId, int $planningId): void
{
    requete("UPDATE commandes SET statut = 'planifiee', planning_id = ?, traite_par = ?, traite_le = NOW() WHERE id = ? AND statut = 'nouvelle'", [$planningId, moi_id(), $commandeId]);
    noter_historique('commande', $commandeId, 'modification', 'Statut', 'À planifier', 'Planifiée (chantier ' . $planningId . ')');
}

/** « À surveiller » : commandes à planifier et changements faits par les clients (7 derniers jours, pas encore vus). */
function alertes_acces_client(): array
{
    $a = [];
    if (!table_existe('commandes')) return $a;
    if (peut('travaux_planifies')) foreach (commandes_a_planifier() as $c) {
        $a[] = ['couleur' => 'orange', 'url' => url('planning', ['date' => max($c['periode_du'], date('Y-m-d'))]), 'gras' => 'Commande de ' . $c['client_nom'],
            'texte' => ' : ' . ($c['outil_nom'] ?? $c['texte']) . ' entre le ' . date_fr($c['periode_du']) . ' et le ' . date_fr($c['periode_au'])];
    }
    if (peut('parcelles')) foreach (lignes("SELECT s.*, c.nom AS client_nom FROM acces_client_signalements s JOIN clients c ON c.id = s.client_id
                                            WHERE s.vu_le IS NULL ORDER BY s.le DESC LIMIT 10") as $s) {
        $a[] = ['couleur' => 'vert', 'url' => url('client', ['id' => $s['client_id'], 'vu_signalement' => $s['id']]), 'gras' => $s['client_nom'],
            'texte' => ' a modifié ses parcelles : ' . $s['texte']];
    }
    return $a;
}
