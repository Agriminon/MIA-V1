<?php
// Petits outils utilisés partout.
declare(strict_types=1);

/** Échappe un texte pour l'afficher dans une page. */
function e(mixed $texte): string
{
    return htmlspecialchars((string)($texte ?? ''), ENT_QUOTES, 'UTF-8');
}

/** Adresse d'une page de MIA : url('clients', ['id' => 3]). */
function url(string $page = '', array $params = []): string
{
    $base = rtrim((string)config('url_base', ''), '/');
    $q = $page !== '' ? ['p' => $page] + $params : $params;
    return $base . '/index.php' . ($q ? '?' . http_build_query($q) : '');
}

function asset(string $chemin): string
{
    $base = rtrim((string)config('url_base', ''), '/');
    $fichier = MIA_RACINE . '/assets/' . $chemin;
    $v = is_file($fichier) ? filemtime($fichier) : 0;
    return $base . '/assets/' . $chemin . '?v=' . $v;
}

function rediriger(string $page, array $params = []): never
{
    header('Location: ' . url($page, $params));
    exit;
}

/** Message court affiché une fois sur la page suivante. */
function flash(?string $message = null, string $type = 'ok'): ?array
{
    if ($message !== null) {
        $_SESSION['flash'] = ['texte' => $message, 'type' => $type];
        return null;
    }
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

/** Texte sans accents ni majuscules, pour chercher et comparer. */
function normaliser(?string $texte): string
{
    $t = mb_strtolower(trim((string)$texte), 'UTF-8');
    if (class_exists('Normalizer')) {
        $t = Normalizer::normalize($t, Normalizer::FORM_D);
        $t = preg_replace('/\p{Mn}/u', '', $t);
    } else {
        $t = strtr($t, ['à'=>'a','â'=>'a','ä'=>'a','é'=>'e','è'=>'e','ê'=>'e','ë'=>'e','î'=>'i','ï'=>'i','ô'=>'o','ö'=>'o','ù'=>'u','û'=>'u','ü'=>'u','ç'=>'c']);
    }
    $t = preg_replace('/[^a-z0-9]+/', ' ', $t);
    return trim(preg_replace('/\s+/', ' ', $t));
}

function nombre_fr(float|int|string|null $n, int $decimales = 2): string
{
    if ($n === null || $n === '') return '';
    return number_format((float)$n, $decimales, ',', ' ');
}

/** « 200 », « 0,43 » : sans les zéros inutiles (fiche 16). */
function nombre_court(float|int|string|null $n, int $max = 3): string
{
    if ($n === null || $n === '') return '';
    $t = number_format((float)$n, $max, ',', ' ');
    return str_contains($t, ',') ? rtrim(rtrim($t, '0'), ',') : $t;
}

/** Lit un nombre tapé à la belge (« 8,20 ») et renvoie un float ou null. */
function lire_nombre(mixed $valeur): ?float
{
    $v = trim(str_replace([' ', "\u{00A0}"], '', (string)$valeur));
    if ($v === '') return null;
    $v = str_replace(',', '.', $v);
    return is_numeric($v) ? (float)$v : null;
}

function date_fr(?string $date, bool $avecHeure = false): string
{
    if (!$date) return '';
    $ts = strtotime($date);
    return $avecHeure ? date('d/m/Y H:i', $ts) : date('d/m/Y', $ts);
}

function jour_fr(?int $ts = null): string
{
    $ts ??= time();
    $jours = ['dimanche','lundi','mardi','mercredi','jeudi','vendredi','samedi'];
    $mois = ['','janvier','février','mars','avril','mai','juin','juillet','août','septembre','octobre','novembre','décembre'];
    return ucfirst($jours[(int)date('w', $ts)]) . ' ' . (int)date('j', $ts) . ' ' . $mois[(int)date('n', $ts)];
}

function est_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function json(mixed $donnees, int $code = 200): never
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($donnees, JSON_UNESCAPED_UNICODE);
    exit;
}

function introuvable(string $message = 'Page introuvable.'): never
{
    http_response_code(404);
    page('erreur', ['titre' => 'Introuvable', 'message' => $message]);
    exit;
}
