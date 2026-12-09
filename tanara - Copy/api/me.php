<?php
// GET /api/me.php   header: Authorization: Bearer <token>   (untuk mengetes token)
require __DIR__ . '/_api.php';
$u = api_user();
json_out(['id' => (int)$u['id'], 'nama' => $u['nama'], 'role' => $u['role'], 'no_hp' => $u['no_hp']]);
