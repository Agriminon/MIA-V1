<?php
// Fiche 13 : nombres dits à voix haute et compréhension par mots-clés. Sans appel à l'IA, sans écrire dans la base.
// Utilisation : php tests/dictee_test.php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit;
require __DIR__ . '/../app/boot.php';
require_once MIA_RACINE . '/app/lib/ia.php';
$GLOBALS['MIA_CONFIG']['ia_cle'] = '';   // jamais d'appel réel pendant le test
$ok = 0; $ko = 0;
$verifier = function (string $nom, $obtenu, $attendu) use (&$ok, &$ko) {
    if ($obtenu === $attendu) { $ok++; return; }
    $ko++; echo "ÉCHEC $nom : obtenu " . json_encode($obtenu, JSON_UNESCAPED_UNICODE) . ', attendu ' . json_encode($attendu, JSON_UNESCAPED_UNICODE) . "\n";
};
$verifier('septante', ia_texte_chiffres('septante deux litres'), '72 litres');
$verifier('nonante', ia_texte_chiffres('nonante neuf'), '99');
$verifier('quatre-vingt', ia_texte_chiffres('quatre-vingt-dix'), '90');
$verifier('cent vingt', ia_texte_chiffres('cent vingt litres'), '120 litres');
$verifier('virgule', ia_texte_chiffres('8,20 ha'), '8.20 ha');
$verifier('huit vingt', ia_texte_chiffres('huit vingt hectares'), '8 20 hectares');

$r = comprendre_mots_cles('prestation', "Commencé à 7 heures et demie, fini à 18 heures, pause d'une heure et quart", []);
$verifier('début', $r['debut'] ?? null, '07:30');
$verifier('fin', $r['fin'] ?? null, '18:00');
$verifier('pause', $r['arrets'][0] ?? null, ['type' => 'pause', 'minutes' => 75]);
$r = comprendre_mots_cles('plein', 'plein de cent vingt litres', []);
$verifier('litres', $r['litres'] ?? null, 120.0);
$r = comprendre_mots_cles('devis', 'devis déchaumage 900 euros', []);
$verifier('prix', $r['prix'] ?? null, 900.0);
// Un nom inconnu n'est jamais inventé.
$r = resoudre_champs('travail', ['client' => 'Client imaginaire XYZ'], []);
$verifier('pas inventé', isset($r['champs']['client_id']), false);
$verifier('pas trouvé', count($r['non_trouves']), 1);
echo $ko ? "$ko échec(s), $ok réussi(s).\n" : "Tout est bon ($ok vérifications).\n";
exit($ko ? 1 : 0);
