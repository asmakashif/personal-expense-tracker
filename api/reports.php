<?php
declare(strict_types=1);

require_once __DIR__ . '/common.php';

api(function (): void {
    require_method('GET');
    $userId = require_user();
    $period = trim((string)($_GET['month'] ?? (new DateTimeImmutable('first day of this month'))->format('Y-m')));
    [$year, $month] = validated_period($period);
    $start = sprintf('%04d-%02d-01', $year, $month);
    $next = (new DateTimeImmutable($start))->modify('+1 month')->format('Y-m-d');
    $previousStart = (new DateTimeImmutable($start))->modify('-1 month')->format('Y-m-d');
    $pdo = database();

    if (($_GET['format'] ?? '') === 'csv') {
        $statement = $pdo->prepare(
            'SELECT expense_date, title, category, payment_method, description, amount
             FROM expenses WHERE user_id = :user_id AND expense_date >= :month_start AND expense_date < :next_month
             ORDER BY expense_date DESC, id DESC'
        );
        $statement->execute(['user_id' => $userId, 'month_start' => $start, 'next_month' => $next]);
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="expense-report-' . $period . '.csv"');
        $output = fopen('php://output', 'wb');
        if ($output === false) {
            throw new ApiException(500, 'Could not create the CSV report.');
        }
        fwrite($output, "\xEF\xBB\xBF");
        fputcsv($output, ['Date', 'Title', 'Category', 'Payment method', 'Description', 'Amount']);
        while ($row = $statement->fetch()) {
            foreach (['title', 'category', 'payment_method', 'description'] as $field) {
                if (preg_match('/^[\s]*[=+\-@]/u', (string)$row[$field])) {
                    $row[$field] = "'" . $row[$field];
                }
            }
            fputcsv($output, array_values($row));
        }
        fclose($output);
        exit;
    }

    $categoryQuery = $pdo->prepare(
        'SELECT category, SUM(amount) AS total, COUNT(*) AS count
         FROM expenses WHERE user_id = :user_id AND expense_date >= :month_start AND expense_date < :next_month
         GROUP BY category ORDER BY total DESC'
    );
    $categoryQuery->execute(['user_id' => $userId, 'month_start' => $start, 'next_month' => $next]);
    $categories = $categoryQuery->fetchAll();

    $totalsQuery = $pdo->prepare(
        'SELECT COALESCE(SUM(CASE WHEN expense_date >= :month_start AND expense_date < :next_month THEN amount ELSE 0 END), 0) AS total,
                COUNT(CASE WHEN expense_date >= :count_start AND expense_date < :count_end THEN 1 END) AS count,
                COALESCE(SUM(CASE WHEN expense_date >= :previous_start AND expense_date < :month_again THEN amount ELSE 0 END), 0) AS previous_total
         FROM expenses WHERE user_id = :user_id'
    );
    $totalsQuery->execute([
        'month_start' => $start, 'next_month' => $next,
        'count_start' => $start, 'count_end' => $next,
        'previous_start' => $previousStart, 'month_again' => $start,
        'user_id' => $userId,
    ]);
    $totals = $totalsQuery->fetch();

    $trendQuery = $pdo->prepare(
        "SELECT MONTH(expense_date) AS month, SUM(amount) AS total
         FROM expenses WHERE user_id = :user_id AND expense_date >= :year_start AND expense_date < :year_end
         GROUP BY MONTH(expense_date) ORDER BY month"
    );
    $trendQuery->execute([
        'user_id' => $userId,
        'year_start' => sprintf('%04d-01-01', $year),
        'year_end' => sprintf('%04d-01-01', $year + 1),
    ]);
    $trendByMonth = [];
    foreach ($trendQuery->fetchAll() as $row) {
        $trendByMonth[(int)$row['month']] = (float)$row['total'];
    }
    $monthlyTrend = [];
    for ($monthIndex = 1; $monthIndex <= 12; $monthIndex++) {
        $monthlyTrend[] = [
            'month' => sprintf('%04d-%02d', $year, $monthIndex),
            'total' => $trendByMonth[$monthIndex] ?? 0,
        ];
    }

    $total = (float)$totals['total'];
    $previous = (float)$totals['previous_total'];
    $daysInMonth = (int)(new DateTimeImmutable($next))->modify('-1 day')->format('d');
    $categoryRows = array_map(static function (array $row): array {
        return ['category' => $row['category'], 'total' => (float)$row['total'], 'count' => (int)$row['count']];
    }, $categories);
    respond([
        'month' => $period,
        'total' => $total,
        'transactionCount' => (int)$totals['count'],
        'highestCategory' => $categoryRows[0]['category'] ?? null,
        'averageDaily' => $total / $daysInMonth,
        'previousMonthTotal' => $previous,
        'changePercent' => $previous > 0 ? (($total - $previous) / $previous) * 100 : null,
        'categories' => $categoryRows,
        'monthlyTrend' => $monthlyTrend,
    ]);
});
