<?php
// Fiche 13 : Discuter avec Mia depuis le téléphone. GET : la conversation du jour. POST : une question.
require_once MIA_RACINE . '/app/lib/ia.php';
$u = api_utilisateur();
if (!est_post()) json(['ok' => true, 'messages' => messages_conversation(conversation_du_jour((int)$u['id'], 'mobile', false))]);
$d = json_decode((string)file_get_contents('php://input'), true);
$r = discuter((string)($d['question'] ?? ''), $u, 'mobile');
json($r, $r['ok'] ? 200 : 422);
