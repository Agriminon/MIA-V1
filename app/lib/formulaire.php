<?php
// Aides pour les formulaires : champs, erreurs, valeurs.
declare(strict_types=1);

/** Lit un champ texte envoyé (nettoyé), ou null s'il est vide. */
function post_texte(string $nom, int $max = 255): ?string
{
    $v = trim((string)($_POST[$nom] ?? ''));
    if ($v === '') return null;
    return mb_substr($v, 0, $max);
}

/** Taux de TVA belges proposés partout (outils, produits). */
const TAUX_TVA = ['0.0' => '0 %', '6.0' => '6 %', '12.0' => '12 %', '21.0' => '21 %'];

function post_entier(string $nom): ?int
{
    $v = trim((string)($_POST[$nom] ?? ''));
    return ctype_digit($v) ? (int)$v : null;
}

function post_case(string $nom): int
{
    return empty($_POST[$nom]) ? 0 : 1;
}

/**
 * Affiche un champ avec son libellé et son erreur éventuelle.
 * $options : type, requis, aide, choix (pour select), attrs, valeur.
 */
function champ(string $nom, string $libelle, array $valeurs, array $erreurs, array $options = []): string
{
    $type = $options['type'] ?? 'text';
    $valeur = $options['valeur'] ?? ($valeurs[$nom] ?? '');
    $requis = !empty($options['requis']);
    $erreur = $erreurs[$nom] ?? null;
    $id = $options['id'] ?? ('champ_' . $nom);
    $attrs = $options['attrs'] ?? '';
    $classe = 'champ' . ($erreur ? ' champ-erreur' : '');

    $html = '<div class="' . $classe . '">';
    $html .= '<label for="' . e($id) . '">' . e($libelle) . ($requis ? ' <span class="requis" aria-hidden="true">*</span>' : '') . '</label>';

    if ($type === 'select') {
        $html .= '<select id="' . e($id) . '" name="' . e($nom) . '" ' . ($requis ? 'required ' : '') . $attrs . '>';
        if (!$requis || !empty($options['vide'])) {
            $html .= '<option value="">' . e($options['vide'] ?? '—') . '</option>';
        }
        foreach ($options['choix'] ?? [] as $cle => $texte) {
            $sel = ((string)$cle === (string)$valeur) ? ' selected' : '';
            $html .= '<option value="' . e($cle) . '"' . $sel . '>' . e($texte) . '</option>';
        }
        $html .= '</select>';
    } elseif ($type === 'textarea') {
        $html .= '<textarea id="' . e($id) . '" name="' . e($nom) . '" rows="' . (int)($options['lignes'] ?? 3) . '" ' . $attrs . '>' . e($valeur) . '</textarea>';
    } elseif ($type === 'checkbox') {
        $html = '<div class="' . $classe . ' champ-case"><label><input type="checkbox" name="' . e($nom) . '" value="1"' . ($valeur ? ' checked' : '') . ' ' . $attrs . '> ' . e($libelle) . '</label>';
    } else {
        $html .= '<input id="' . e($id) . '" type="' . e($type) . '" name="' . e($nom) . '" value="' . e($valeur) . '"' . ($requis ? ' required' : '') . ' ' . $attrs . '>';
    }
    if (!empty($options['aide'])) {
        $html .= '<p class="aide">' . e($options['aide']) . '</p>';
    }
    if ($erreur) {
        $html .= '<p class="message-erreur">' . e($erreur) . '</p>';
    }
    return $html . '</div>';
}
