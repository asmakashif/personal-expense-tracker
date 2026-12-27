<?php
declare(strict_types=1);

require_once __DIR__ . '/common.php';

function expense_fields(array $data): array
{
    $title = validated_text($data['title'] ?? null, 'Title', 120);
    $amount = validated_amount($data['amount'] ?? null);
    $category = validated_choice($data['category'] ?? null, 'category', ['Rent', 'Bills', 'Food', 'Transport','Others']);
    $description = validated_text($data['description'] ?? '', 'Description', 500, false);
    $paymentMethod = validated_choice($data['paymentMethod'] ?? null, 'payment method', ['Cash', 'Credit Card', 'Debit Card', 'UPI', 'Net Banking']);
    $date = $data['expenseDate'] ?? null;
    if (!is_string($date) || !valid_date($date)) {
        throw new ApiException(422, 'Enter a valid expense date.');
    }
    return [$title, $amount, $category, $description, $paymentMethod, $date];
}

api(function (): void {
    $userId = require_user();
    $method = $_SERVER['REQUEST_METHOD'] ?? '';
    if ($method === 'GET') {
        if (isset($_GET['id'])) {
            $id = positive_id($_GET['id'], 'Expense ID');
            $statement = database()->prepare(
                'SELECT id, title, amount, category, description, payment_method, expense_date
                 FROM expenses WHERE id = :id AND user_id = :user_id'
            );
            $statement->execute(['id' => $id, 'user_id' => $userId]);
            $expense = $statement->fetch();
            if (!$expense) {
                throw new ApiException(404, 'Expense not found.');
            }
            respond(['item' => $expense]);
        }
        $page = filter_var($_GET['page'] ?? '1', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($page === false) {
            throw new ApiException(400, 'Page must be a positive integer.');
        }
        $limit = 10;
        $params = ['user_id' => $userId];
        $where = ['user_id = :user_id'];
        $search = trim((string)($_GET['search'] ?? ''));
        if ($search !== '') {
            $where[] = '(title LIKE :title_search OR category LIKE :category_search OR description LIKE :description_search OR payment_method LIKE :payment_search)';
            $term = '%' . $search . '%';
            $params['title_search'] = $term;
            $params['category_search'] = $term;
            $params['description_search'] = $term;
            $params['payment_search'] = $term;
        }
        $category = trim((string)($_GET['category'] ?? ''));
        if ($category !== '') {
            $where[] = 'category = :category';
            $params['category'] = validated_choice($category, 'category', ['Rent', 'Bills', 'Food', 'Transport']);
        }
        $month = trim((string)($_GET['month'] ?? ''));
        if ($month !== '') {
            [$year, $monthNumber] = validated_period($month);
            $monthStart = sprintf('%04d-%02d-01', $year, $monthNumber);
            $nextMonth = (new DateTimeImmutable($monthStart))->modify('+1 month')->format('Y-m-d');
            $where[] = 'expense_date >= :month_start AND expense_date < :next_month';
            $params['month_start'] = $monthStart;
            $params['next_month'] = $nextMonth;
        }
        foreach (['from' => 'date_from', 'to' => 'date_to'] as $queryKey => $parameterKey) {
            $value = trim((string)($_GET[$queryKey] ?? ''));
            if ($value !== '') {
                if (!valid_date($value)) {
                    throw new ApiException(400, 'Date filters must use YYYY-MM-DD.');
                }
                $where[] = ($queryKey === 'from' ? 'expense_date >= :' : 'expense_date <= :') . $parameterKey;
                $params[$parameterKey] = $value;
            }
        }
        $sortFields = ['date' => 'expense_date', 'amount' => 'amount', 'category' => 'category'];
        $sortKey = (string)($_GET['sort'] ?? 'date');
        if (!isset($sortFields[$sortKey])) {
            throw new ApiException(400, 'Unsupported sort field.');
        }
        $direction = strtolower((string)($_GET['direction'] ?? 'desc'));
        if (!in_array($direction, ['asc', 'desc'], true)) {
            throw new ApiException(400, 'Sort direction must be asc or desc.');
        }

        $pdo = database();
        $predicate = implode(' AND ', $where);
        $count = $pdo->prepare("SELECT COUNT(*) FROM expenses WHERE {$predicate}");
        $count->execute($params);
        $total = (int)$count->fetchColumn();
        $query = $pdo->prepare(
            "SELECT id, title, amount, category, description, payment_method, expense_date
             FROM expenses WHERE {$predicate}
             ORDER BY {$sortFields[$sortKey]} {$direction}, id DESC
             LIMIT :limit OFFSET :offset"
        );
        foreach ($params as $key => $value) {
            $query->bindValue(':' . $key, $value);
        }
        $query->bindValue(':limit', $limit, PDO::PARAM_INT);
        $query->bindValue(':offset', ($page - 1) * $limit, PDO::PARAM_INT);
        $query->execute();
        respond(['items' => $query->fetchAll(), 'page' => $page, 'pageSize' => $limit, 'total' => $total]);
    }

    if ($method === 'POST' || $method === 'PUT') {
        require_csrf();
        $data = request_data();
        [$title, $amount, $category, $description, $paymentMethod, $date] = expense_fields($data);
        $pdo = database();
        if ($method === 'POST') {
            $statement = $pdo->prepare(
                'INSERT INTO expenses (user_id, title, amount, category, description, payment_method, expense_date)
                 VALUES (:user_id, :title, :amount, :category, :description, :payment_method, :expense_date)'
            );
            $statement->execute([
                'user_id' => $userId, 'title' => $title, 'amount' => $amount, 'category' => $category,
                'description' => $description, 'payment_method' => $paymentMethod, 'expense_date' => $date,
            ]);
            respond(['id' => (int)$pdo->lastInsertId()], 201);
        }

        $id = positive_id($data['id'] ?? null, 'Expense ID');
        $statement = $pdo->prepare(
            'UPDATE expenses
             SET title = :title, amount = :amount, category = :category, description = :description,
                 payment_method = :payment_method, expense_date = :expense_date
             WHERE id = :id AND user_id = :user_id'
        );
        $statement->execute([
            'title' => $title, 'amount' => $amount, 'category' => $category, 'description' => $description,
            'payment_method' => $paymentMethod, 'expense_date' => $date, 'id' => $id, 'user_id' => $userId,
        ]);
        if ($statement->rowCount() === 0) {
            $exists = $pdo->prepare('SELECT id FROM expenses WHERE id = :id AND user_id = :user_id');
            $exists->execute(['id' => $id, 'user_id' => $userId]);
            if (!$exists->fetch()) {
                throw new ApiException(404, 'Expense not found.');
            }
        }
        respond(['message' => 'Expense updated.']);
    }

    if ($method === 'DELETE') {
        require_csrf();
        $id = positive_id($_GET['id'] ?? null, 'Expense ID');
        $statement = database()->prepare('DELETE FROM expenses WHERE id = :id AND user_id = :user_id');
        $statement->execute(['id' => $id, 'user_id' => $userId]);
        if ($statement->rowCount() === 0) {
            throw new ApiException(404, 'Expense not found.');
        }
        respond(['message' => 'Expense deleted.']);
    }

    require_method('GET', 'POST', 'PUT', 'DELETE');
});
