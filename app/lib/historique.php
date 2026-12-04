<?php
// Table commune « historique » : qui a changé quoi, quand.
declare(strict_types=1);

function noter_historique(string $fiche, int $ficheId, string $action, ?string $champ = null, mixed $ancienne = null, mixed $nouvelle = null): void
{
    inserer('historique', [
        'utilisateur_id' => moi_id(),
        'fiche' => $fiche,
        'fiche_id' => $ficheId,
        'action' => $action,
        'champ' => $champ,
        'ancienne_valeur' => $ancienne === null ? null : (string)$ancienne,
        'nouvelle_valeur' => $nouvelle === null ? null : (string)$nouvelle,
        'le' => date('Y-m-d H:i:s'),
    ]);
}

/** Note chaque champ qui a changé entre l'ancienne et la nouvelle version. */
function noter_changements(string $fiche, int $ficheId, array $avant, array $apres): void
{
    foreach ($apres as $champ => $nouvelle) {
        $ancienne = $avant[$champ] ?? null;
        if ((string)$ancienne !== (string)$nouvelle) {
            noter_historique($fiche, $ficheId, 'modification', $champ, $ancienne, $nouvelle);
        }
    }
}

function historique_de(string $fiche, int $ficheId, int $limite = 50): array
{
    return lignes(
        "SELECT h.*, CONCAT(p.prenom, ' ', p.nom) AS auteur
         FROM historique h
         LEFT JOIN utilisateurs u ON u.id = h.utilisateur_id
         LEFT JOIN personnel p ON p.id = u.personne_id
         WHERE h.fiche = ? AND h.fiche_id = ?
         ORDER BY h.le DESC, h.id DESC LIMIT " . (int)$limite,
        [$fiche, $ficheId]
    );
}
