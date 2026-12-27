<?php
declare(strict_types=1);

require_once __DIR__ . '/common.php';

api(function (): void {
    require_method('GET');
    $userId = require_user();
    $period = trim((string)($_GET['month'] ?? (new DateTimeImmutable('first day of this month'))->format('Y-m')));
    [$year, $monthNumber] = validated_period($period);
    $chartYear = filter_var($_GET['year'] ?? $year, FILTER_VALIDATE_INT, ['options' => ['min_range' => 2000, 'max_range' => 2200]]);
    if ($chartYear === false) {
        throw new ApiException(400, 'Chart year must be between 2000 and 2200.');
    }
    $monthStart = sprintf('%04d-%02d-01', $year, $monthNumber);
    $nextMonth = (new DateTimeImmutable($monthStart))->modify('+1 month')->format('Y-m-d');
    $previousStart = (new DateTimeImmutable($monthStart))->modify('-1 month')->format('Y-m-d');

    $summary = database()->prepare(
        'SELECT COALESCE(SUM(CASE WHEN expense_date >= :month_start AND expense_date < :next_month THEN amount ELSE 0 END), 0) AS month_total,
                COALESCE(SUM(CASE WHEN expense_date >= :previous_start AND expense_date < :month_start_again THEN amount ELSE 0 END), 0) AS previous_total,
                COUNT(CASE WHEN expense_date >= :count_start AND expense_date < :count_end THEN 1 END) AS month_count
         FROM expenses WHERE user_id = :user_id'
    );
    $summary->execute([
        'month_start' => $monthStart,
        'next_month' => $nextMonth,
        'previous_start' => $previousStart,
        'month_start_again' => $monthStart,
        'count_start' => $monthStart,
        'count_end' => $nextMonth,
        'user_id' => $userId,
    ]);
    $totals = $summary->fetch();

    $budget = database()->prepare('SELECT amount FROM budgets WHERE user_id = :user_id AND `year` = :year AND `month` = :month');
    $budget->execute(['user_id' => $userId, 'year' => $year, 'month' => $monthNumber]);
    $budgetAmount = (float)($budget->fetchColumn() ?: 0);

    $trend = database()->prepare(
        "SELECT MONTH(expense_date) AS month, SUM(amount) AS total
         FROM expenses
         WHERE user_id = :user_id AND expense_date >= :year_start AND expense_date < :year_end
         GROUP BY MONTH(expense_date) ORDER BY month"
    );
    $trend->execute([
        'user_id' => $userId,
        'year_start' => sprintf('%04d-01-01', $chartYear),
        'year_end' => sprintf('%04d-01-01', $chartYear + 1),
    ]);
    $trendByMonth = [];
    foreach ($trend->fetchAll() as $row) {
        $trendByMonth[(int)$row['month']] = (float)$row['total'];
    }
    $monthlyTrend = [];
    for ($monthIndex = 1; $monthIndex <= 12; $monthIndex++) {
        $monthlyTrend[] = [
            'month' => sprintf('%04d-%02d', $chartYear, $monthIndex),
            'total' => $trendByMonth[$monthIndex] ?? 0,
        ];
    }

    $recent = database()->prepare(
        'SELECT id, title, amount, category, description, payment_method, expense_date
         FROM expenses WHERE user_id = :user_id ORDER BY expense_date DESC, id DESC LIMIT 5'
    );
    $recent->execute(['user_id' => $userId]);

    $monthTotal = (float)$totals['month_total'];
    respond([
        'month' => $period,
        'chartYear' => $chartYear,
        'summary' => [
            'monthTotal' => $monthTotal,
            'previousMonthTotal' => (float)$totals['previous_total'],
            'monthCount' => (int)$totals['month_count'],
            'budgetTotal' => $budgetAmount,
            'remainingBudget' => $budgetAmount - $monthTotal,
            'budgetUtilization' => $budgetAmount > 0 ? ($monthTotal / $budgetAmount) * 100 : 0,
        ],
        'monthlyTrend' => $monthlyTrend,
        'recentExpenses' => $recent->fetchAll(),
    ]);
});
