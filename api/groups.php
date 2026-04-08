<?php
// ============================================================
//  api/groups.php
//
//  GET  /api/groups.php          → list all groups
//  POST /api/groups.php          → create a group   { name }
//  DELETE /api/groups.php        → delete a group   { id }
// ============================================================

require_once __DIR__ . '/../config.php';

$method = $_SERVER['REQUEST_METHOD'];

// ── GET — fetch all groups ───────────────────────────────────
if ($method === 'GET') {
    $stmt = $pdo->query("SELECT id, name, created_at FROM `groups` ORDER BY created_at DESC");
    respond(['groups' => $stmt->fetchAll()]);
}

// ── POST — create a group ────────────────────────────────────
if ($method === 'POST') {
    $data = body();
    $name = trim($data['name'] ?? '');

    if ($name === '') {
        respond(['error' => 'Group name is required.'], 400);
    }

    $stmt = $pdo->prepare("INSERT INTO `groups` (name) VALUES (?)");
    $stmt->execute([$name]);
    $id = (int) $pdo->lastInsertId();

    respond(['group' => ['id' => $id, 'name' => $name]], 201);
}

// ── DELETE — delete a group (cascade removes people + expenses)
if ($method === 'DELETE') {
    $data = body();
    $id   = (int) ($data['id'] ?? 0);

    if ($id === 0) respond(['error' => 'id is required.'], 400);

    $pdo->prepare("DELETE FROM `groups` WHERE id = ?")->execute([$id]);
    respond(['deleted' => true]);
}

respond(['error' => 'Method not allowed.'], 405);
