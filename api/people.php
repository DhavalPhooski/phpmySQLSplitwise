<?php
// ============================================================
//  api/people.php
//
//  GET    /api/people.php?group_id=X  → list people in group
//  POST   /api/people.php             → add person  { group_id, name }
//  PUT    /api/people.php             → rename       { id, name }
//  DELETE /api/people.php             → remove       { id }
// ============================================================

require_once __DIR__ . '/../config.php';

$method = $_SERVER['REQUEST_METHOD'];

// ── GET ──────────────────────────────────────────────────────
if ($method === 'GET') {
    $groupId = (int) ($_GET['group_id'] ?? 0);
    if ($groupId === 0) respond(['error' => 'group_id is required.'], 400);

    $stmt = $pdo->prepare("SELECT id, name FROM people WHERE group_id = ? ORDER BY id");
    $stmt->execute([$groupId]);
    respond(['people' => $stmt->fetchAll()]);
}

// ── POST — add person ─────────────────────────────────────────
if ($method === 'POST') {
    $data    = body();
    $groupId = (int) ($data['group_id'] ?? 0);
    $name    = trim($data['name'] ?? '');

    if ($groupId === 0 || $name === '') {
        respond(['error' => 'group_id and name are required.'], 400);
    }

    // Duplicate check within same group
    $chk = $pdo->prepare("SELECT id FROM people WHERE group_id = ? AND name = ?");
    $chk->execute([$groupId, $name]);
    if ($chk->fetch()) {
        respond(['error' => 'Person already exists in this group.'], 409);
    }

    $stmt = $pdo->prepare("INSERT INTO people (group_id, name) VALUES (?, ?)");
    $stmt->execute([$groupId, $name]);
    $id = (int) $pdo->lastInsertId();

    respond(['person' => ['id' => $id, 'name' => $name]], 201);
}

// ── PUT — rename person ───────────────────────────────────────
if ($method === 'PUT') {
    $data = body();
    $id   = (int) ($data['id']   ?? 0);
    $name = trim($data['name']   ?? '');

    if ($id === 0 || $name === '') {
        respond(['error' => 'id and name are required.'], 400);
    }

    // Get current person's group to check duplicate
    $row = $pdo->prepare("SELECT group_id FROM people WHERE id = ?");
    $row->execute([$id]);
    $person = $row->fetch();
    if (!$person) respond(['error' => 'Person not found.'], 404);

    $chk = $pdo->prepare("SELECT id FROM people WHERE group_id = ? AND name = ? AND id != ?");
    $chk->execute([$person['group_id'], $name, $id]);
    if ($chk->fetch()) {
        respond(['error' => 'That name is already taken.'], 409);
    }

    $pdo->prepare("UPDATE people SET name = ? WHERE id = ?")->execute([$name, $id]);
    respond(['updated' => true]);
}

// ── DELETE — remove person ────────────────────────────────────
if ($method === 'DELETE') {
    $data = body();
    $id   = (int) ($data['id'] ?? 0);
    if ($id === 0) respond(['error' => 'id is required.'], 400);

    // NOTE: ON DELETE CASCADE in expense_splits handles cleanup
    $pdo->prepare("DELETE FROM people WHERE id = ?")->execute([$id]);
    respond(['deleted' => true]);
}

respond(['error' => 'Method not allowed.'], 405);
