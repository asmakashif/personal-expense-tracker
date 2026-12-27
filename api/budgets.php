<?php
declare(strict_types=1);

require_once __DIR__ . '/common.php';

api(function (): void {
    $userId = require_user();
    $method = $_SERVER['REQUEST_METHOD'] ?? '';

    if ($method === 'GET') {
        $period = trim((string)($_GET['month'] ?? (new DateTimeImmutable('first day of this month'))->format('Y-m')));
        [$year, $month] = validated_period($period);
        $start = sprintf('%04d-%02d-01', $year, $month);
        $next = (new DateTimeImmutable($start))->modify('+1 month')->format('Y-m-d');
        $statement = database()->prepare(
            'SELECT COALESCE((SELECT amount FROM budgets WHERE user_id = :budget_user AND `year` = :year AND `month` = :month), 0) AS amount,
                    COALESCE((SELECT SUM(amount) FROM expenses WHERE user_id = :expense_user AND expense_date >= :month_start AND expense_date < :next_month), 0) AS spent'
        );
        $statement->execute([
            'budget_user' => $userId, 'year' => $year, 'month' => $month,
            'expense_user' => $userId, 'month_start' => $start, 'next_month' => $next,
        ]);
        $row = $statement->fetch();
        $amount = (float)$row['amount'];
        $spent = (float)$row['spent'];
        respond([
            'month' => $period,
            'amount' => $amount,
            'spent' => $spent,
            'remaining' => $amount - $spent,
            'utilization' => $amount > 0 ? ($spent / $amount) * 100 : 0,
            'status' => $amount > 0 && $spent > $amount ? 'over' : ($amount > 0 && $spent >= $amount * 0.8 ? 'warning' : 'ok'),
        ]);
    }

    if ($method === 'POST' || $method === 'PUT') {
        require_csrf();
        $data = request_data();
        [$year, $month] = validated_period($data['month'] ?? null);
        $amount = validated_amount($data['amount'] ?? null);
        $statement = database()->prepare(
            'INSERT INTO budgets (user_id, `month`, `year`, amount)
             VALUES (:user_id, :month, :year, :amount)
             ON DUPLICATE KEY UPDATE amount = VALUES(amount)'
        );
        $statement->execute(['user_id' => $userId, 'month' => $month, 'year' => $year, 'amount' => $amount]);
        respond(['message' => 'Monthly budget saved.']);
    }

    if ($method === 'DELETE') {
        require_csrf();
        [$year, $month] = validated_period($_GET['month'] ?? null);
        $statement = database()->prepare('DELETE FROM budgets WHERE user_id = :user_id AND `year` = :year AND `month` = :month');
        $statement->execute(['user_id' => $userId, 'year' => $year, 'month' => $month]);
        respond(['message' => 'Monthly budget removed.']);
    }

    require_method('GET', 'POST', 'PUT', 'DELETE');
});
