<?php
// ============================================================
//  api/expenses.php
//
//  GET    /api/expenses.php?group_id=X  → all expenses + splits
//  POST   /api/expenses.php             → add expense
//         body: { group_id, description, amount, payer_id, split_among: [person_id, ...] }
//  DELETE /api/expenses.php             → delete expense { id }
// ============================================================

require_once __DIR__ . '/../config.php';

$method = $_SERVER['REQUEST_METHOD'];

// ── GET ──────────────────────────────────────────────────────
if ($method === 'GET') {
    $groupId = (int) ($_GET['group_id'] ?? 0);
    if ($groupId === 0) respond(['error' => 'group_id is required.'], 400);

    // Fetch all expenses for the group
    $stmt = $pdo->prepare("
        SELECT e.id, e.description, e.amount, e.created_at,
               p.id AS payer_id, p.name AS payer_name
        FROM   expenses e
        JOIN   people   p ON p.id = e.payer_id
        WHERE  e.group_id = ?
        ORDER  BY e.created_at DESC
    ");
    $stmt->execute([$groupId]);
    $expenses = $stmt->fetchAll();

    // Attach the split list to each expense
    foreach ($expenses as &$exp) {
        $s = $pdo->prepare("
            SELECT p.id, p.name
            FROM   expense_splits es
            JOIN   people p ON p.id = es.person_id
            WHERE  es.expense_id = ?
        ");
        $s->execute([$exp['id']]);
        $exp['split_among'] = $s->fetchAll();          // [{id, name}, ...]
        $exp['amount']      = (float) $exp['amount'];  // cast for JS
    }

    respond(['expenses' => $expenses]);
}

// ── POST — add expense ────────────────────────────────────────
if ($method === 'POST') {
    $data        = body();
    $groupId     = (int)   ($data['group_id']    ?? 0);
    $description = trim(    $data['description']  ?? '');
    $amount      = (float) ($data['amount']       ?? 0);
    $payerId     = (int)   ($data['payer_id']     ?? 0);
    $splitAmong  = (array) ($data['split_among']  ?? []);   // [person_id, ...]

    // Validation
    if ($groupId === 0 || $description === '' || $amount <= 0 || $payerId === 0) {
        respond(['error' => 'group_id, description, amount, and payer_id are required.'], 400);
    }
    if (count($splitAmong) === 0) {
        respond(['error' => 'split_among must have at least one person.'], 400);
    }

    // Insert expense in a transaction so splits are atomic
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare("
            INSERT INTO expenses (group_id, description, amount, payer_id)
            VALUES (?, ?, ?, ?)
        ");
        $stmt->execute([$groupId, $description, $amount, $payerId]);
        $expenseId = (int) $pdo->lastInsertId();

        $ins = $pdo->prepare("INSERT INTO expense_splits (expense_id, person_id) VALUES (?, ?)");
        foreach ($splitAmong as $personId) {
            $ins->execute([$expenseId, (int) $personId]);
        }

        $pdo->commit();
    } catch (Exception $e) {
        $pdo->rollBack();
        respond(['error' => 'Failed to save expense: ' . $e->getMessage()], 500);
    }

    respond(['expense' => ['id' => $expenseId]], 201);
}

// ── DELETE — remove expense ────────────────────────────────────
if ($method === 'DELETE') {
    $data = body();
    $id   = (int) ($data['id'] ?? 0);
    if ($id === 0) respond(['error' => 'id is required.'], 400);

    // expense_splits deleted via CASCADE
    $pdo->prepare("DELETE FROM expenses WHERE id = ?")->execute([$id]);
    respond(['deleted' => true]);
}

respond(['error' => 'Method not allowed.'], 405);
