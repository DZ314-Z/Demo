<?php
include('db.php');
session_start();

if (!isset($_SESSION['admin']) || $_SESSION['admin'] !== true) {
    header('Location: login.php');
    exit;
}

if (isset($_GET['logout'])) {
    session_unset();
    session_destroy();
    header('Location: login.php');
    exit;
}

$valid_statuses = ['Новая', 'В обработке', 'Завершено', 'Отменено', 'Все'];
$status_updated = false;


if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['request_id'])) {
    $request_id = (int)$_POST['request_id'];
    $status = $_POST['status'] ?? '';

    if (!in_array($status, $valid_statuses, true)) {
        die('Недопустимый статус заявки');
    }

    $stmt = $con->prepare("UPDATE request SET status = ? WHERE id = ?");
    $stmt->bind_param('si', $status, $request_id);

    if (!$stmt->execute()) {
        die('Ошибка обновления: ' . $con->error);
    } else {
        $status_updated = true;
    }
}


$selected_status = $_GET['status'] ?? 'Все';
if (!in_array($selected_status, $valid_statuses)) {
    $selected_status = 'Все';
}


$page = (int)($_GET['page'] ?? 1);
$limit = 10;
$offset = ($page - 1) * $limit;


if ($selected_status == 'Все') {
    $status_filter = "";
    $count_query = $con->query("SELECT COUNT(*) as total FROM request");
} else {
    $status_filter = "WHERE request.status = '$selected_status'";
    $count_query = $con->query("SELECT COUNT(*) as total FROM request WHERE status = '$selected_status'");
}

$total_count_result = $count_query->fetch_assoc();
$total_requests = $total_count_result['total'];
$total_pages = ceil($total_requests / $limit);


$query = $con->query("
    SELECT request.*, users.login, users.fullname, COALESCE(rr.rating, 0) as user_rating
    FROM request
    INNER JOIN users ON request.user_id = users.id
    LEFT JOIN request_ratings rr ON request.id = rr.request_id
    $status_filter
    ORDER BY request.date DESC
    LIMIT $limit OFFSET $offset
");

if (!$query) die('Ошибка запроса: ' . $con->error);

// Статистика по всем статусам
$stats_query = $con->query("
    SELECT
        COUNT(*) as total,
        SUM(CASE WHEN status = 'Новая' THEN 1 ELSE 0 END) as new_requests,
        SUM(CASE WHEN status = 'В обработке' THEN 1 ELSE 0 END) as in_progress,
        SUM(CASE WHEN status = 'Завершено' THEN 1 ELSE 0 END) as completed,
        SUM(CASE WHEN status = 'Отменено' THEN 1 ELSE 0 END) as cancelled
    FROM request
");
$stats = $stats_query->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Панель администратора — Пассажирам.РФ</title>
    <link href="https://fonts.googleapis.com/css2?family=PT+Sans:wght@400;700&family=PT+Sans:ital@1&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --blue: #007bff;
            --dark-blue: #0d47a1;
            --gray: #6c757d;
            --white: #ffffff;
            --light-bg: #f8f9fa;
            --border-light: #dee2e6;
            --text-dark: #212529;
            --text-muted: #6c757d;
            --yellow: #ffc107;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'PT Sans', sans-serif;
            background: var(--light-bg);
            min-height: 100vh;
            padding: 20px;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            background: var(--white);
            border-radius: 16px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
            overflow: hidden;
        }

        .header {
            background: var(--white);
            padding: 25px 30px;
            border-bottom: 3px solid var(--blue);
        }

        .header h1 {
            color: var(--dark-blue);
            font-size: 28px;
            margin-bottom: 5px;
        }

        .subtitle {
            color: var(--text-muted);
            font-size: 14px;
        }

        .nav-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 30px;
            background: var(--light-bg);
            border-bottom: 1px solid var(--border-light);
            flex-wrap: wrap;
            gap: 15px;
        }

        .nav-buttons {
            display: flex;
            gap: 12px;
            align-items: center;
        }

        .btn {
            padding: 8px 20px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 700;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 14px;
        }

        .btn-outline {
            background: transparent;
            color: var(--blue);
            border: 1.5px solid var(--blue);
        }

        .btn-outline:hover {
            background: var(--blue);
            color: var(--white);
            transform: translateY(-1px);
        }

        .filter-section {
            display: flex;
            align-items: center;
            gap: 15px;
            flex-wrap: wrap;
        }

        .filter-label {
            font-weight: 600;
            color: var(--text-dark);
            font-size: 14px;
        }

        .filter-select {
            padding: 8px 16px;
            border: 1.5px solid var(--border-light);
            border-radius: 8px;
            font-size: 14px;
            font-family: 'PT Sans', sans-serif;
            background: var(--white);
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .filter-select:focus {
            outline: none;
            border-color: var(--blue);
        }

        .filter-select:hover {
            border-color: var(--blue);
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            padding: 25px 30px;
            background: var(--light-bg);
        }

        .stat-card {
            background: var(--white);
            padding: 20px;
            border-radius: 12px;
            text-align: center;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
            border-left: 4px solid var(--blue);
            transition: all 0.3s ease;
            cursor: pointer;
            text-decoration: none;
            display: block;
        }

        .stat-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(0,123,255,0.1);
        }

        .stat-number {
            font-size: 32px;
            font-weight: 700;
            margin: 10px 0;
        }

        .stat-label {
            color: var(--text-muted);
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .requests-container {
            padding: 0 30px 30px;
        }

        .request-item {
            background: var(--white);
            border-radius: 12px;
            padding: 24px;
            margin-bottom: 20px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
            border: 1px solid var(--border-light);
            transition: all 0.3s ease;
        }

        .request-item:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(0,123,255,0.1);
            border-color: var(--blue);
        }

        .request-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 20px;
            flex-wrap: wrap;
            gap: 10px;
        }

        .user-info h3 {
            color: var(--dark-blue);
            margin-bottom: 4px;
            font-size: 18px;
        }

        .user-info p {
            color: var(--text-muted);
            font-size: 14px;
        }

        .request-id {
            background: var(--light-bg);
            padding: 4px 12px;
            border-radius: 20px;
            font-weight: 700;
            color: var(--dark-blue);
            font-size: 13px;
        }

        .status-badge {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 700;
            display: inline-block;
            margin-left: 10px;
        }

        .status-new {
            background: #fff3cd;
            color: #856404;
        }

        .status-progress {
            background: #d1ecf1;
            color: #0c5460;
        }

        .status-completed {
            background: #d4edda;
            color: #155724;
        }

        .status-cancelled {
            background: #f8d7da;
            color: #721c24;
        }

        .request-details {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin: 20px 0;
        }

        .detail-item {
            padding: 12px;
            background: var(--light-bg);
            border-radius: 8px;
        }

        .detail-label {
            font-size: 11px;
            color: var(--text-muted);
            text-transform: uppercase;
        }

        .detail-value {
            font-size: 14px;
            color: var(--text-dark);
            margin-top: 5px;
        }

        .review-block {
            margin-top: 15px;
            padding: 12px;
            background: #e8f4fd;
            border-radius: 8px;
            border-left: 3px solid var(--blue);
        }

        .review-label {
            font-size: 12px;
            color: var(--text-muted);
            margin-bottom: 5px;
        }

        .review-text {
            font-size: 14px;
            color: var(--text-dark);
        }

        .review-rating {
            color: var(--yellow);
            font-size: 16px;
            margin-bottom: 5px;
            letter-spacing: 2px;
        }

        .status-form {
            margin-top: 20px;
            padding-top: 20px;
            border-top: 1px solid var(--border-light);
        }

        .form-group {
            margin-bottom: 15px;
        }

        .form-label {
            display: block;
            margin-bottom: 8px;
            font-weight: 700;
            font-size: 14px;
        }

        .form-select {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid var(--border-light);
            border-radius: 8px;
            font-size: 14px;
            font-family: 'PT Sans', sans-serif;
        }

        .form-select:focus {
            outline: none;
            border-color: var(--blue);
        }

        .btn-save {
            width: 100%;
            padding: 10px;
            background: var(--blue);
            color: var(--white);
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 700;
            transition: all 0.3s ease;
        }

        .btn-save:hover {
            background: var(--dark-blue);
            transform: translateY(-1px);
        }

        .pagination {
            display: flex;
            justify-content: center;
            gap: 8px;
            margin: 30px 0;
            padding-bottom: 30px;
            flex-wrap: wrap;
        }

        .page-link {
            padding: 6px 14px;
            border: 1px solid var(--border-light);
            border-radius: 8px;
            text-decoration: none;
            color: var(--dark-blue);
            font-weight: 700;
            transition: all 0.3s ease;
        }

        .page-link:hover,
        .page-link.active {
            background: var(--blue);
            color: var(--white);
            border-color: var(--blue);
        }

        .empty-state {
            text-align: center;
            padding: 60px;
        }

        .empty-state i {
            font-size: 48px;
            color: var(--blue);
        }

        .empty-state h3 {
            color: var(--dark-blue);
            margin-top: 15px;
        }

        .empty-state p {
            color: var(--text-muted);
        }

        .notification {
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 14px 22px;
            background: var(--blue);
            color: var(--white);
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.2);
            z-index: 1000;
            animation: slideInRight 0.3s ease-out, fadeOut 0.3s ease-out 2.5s forwards;
            font-weight: 700;
        }

        @keyframes slideInRight {
            from {
                opacity: 0;
                transform: translateX(100px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        @keyframes fadeOut {
            to {
                opacity: 0;
                visibility: hidden;
            }
        }

        @media (max-width: 768px) {
            .stats-grid {
                grid-template-columns: 1fr;
                padding: 20px;
            }
            .request-item {
                padding: 18px;
            }
            .request-header {
                flex-direction: column;
                align-items: flex-start;
            }
            .nav-bar {
                flex-direction: column;
                padding: 15px;
            }
            .requests-container {
                padding: 0 20px 20px;
            }
            .filter-section {
                width: 100%;
                justify-content: space-between;
            }
            .filter-select {
                flex: 1;
            }
            .nav-buttons {
                width: 100%;
                justify-content: flex-end;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1><i class="fas fa-bus"></i> Панель администратора</h1>
            <p class="subtitle">Управление заявками на обучение водителей пассажирских перевозок</p>
        </div>

        <div class="nav-bar">
            <div class="filter-section">
                <span class="filter-label"><i class="fas fa-filter"></i> Фильтр по статусу:</span>
                <select id="statusFilter" class="filter-select" onchange="window.location.href='?status=' + this.value + '&page=1'">
                    <option value="Все" <?php echo $selected_status == 'Все' ? 'selected' : ''; ?>>Все заявки</option>
                    <option value="Новая" <?php echo $selected_status == 'Новая' ? 'selected' : ''; ?>>Новые</option>
                    <option value="В обработке" <?php echo $selected_status == 'В обработке' ? 'selected' : ''; ?>>В обработке</option>
                    <option value="Завершено" <?php echo $selected_status == 'Завершено' ? 'selected' : ''; ?>>Завершено</option>
                    <option value="Отменено" <?php echo $selected_status == 'Отменено' ? 'selected' : ''; ?>>Отменено</option>
                </select>
            </div>
            <div class="nav-buttons">
                <a href="index.php" class="btn btn-outline">
                    <i class="fas fa-home"></i> Главная
                </a>
                <a href="?logout=1" class="btn btn-outline" onclick="return confirm('Выйти из аккаунта?')">
                    <i class="fas fa-sign-out-alt"></i> Выход
                </a>
            </div>
        </div>

        <div class="stats-grid">
            <a href="?status=Все&page=1" class="stat-card" style="text-decoration: none;">
                <div class="stat-number" style="color: var(--blue);"><?php echo $stats['total']; ?></div>
                <div class="stat-label">Всего заявок</div>
            </a>
            <a href="?status=Новая&page=1" class="stat-card" style="text-decoration: none;">
                <div class="stat-number" style="color: #856404;"><?php echo $stats['new_requests']; ?></div>
                <div class="stat-label">Новые</div>
            </a>
            <a href="?status=В обработке&page=1" class="stat-card" style="text-decoration: none;">
                <div class="stat-number" style="color: #0c5460;"><?php echo $stats['in_progress']; ?></div>
                <div class="stat-label">В обработке</div>
            </a>
            <a href="?status=Завершено&page=1" class="stat-card" style="text-decoration: none;">
                <div class="stat-number" style="color: #155724;"><?php echo $stats['completed']; ?></div>
                <div class="stat-label">Завершено</div>
            </a>
            <a href="?status=Отменено&page=1" class="stat-card" style="text-decoration: none;">
                <div class="stat-number" style="color: #721c24;"><?php echo $stats['cancelled']; ?></div>
                <div class="stat-label">Отменено</div>
            </a>
        </div>

        <div class="requests-container">
            <?php if ($query->num_rows === 0): ?>
                <div class="empty-state">
                    <i class="fas fa-clipboard-list"></i>
                    <h3>Заявок не найдено</h3>
                    <p>По выбранному фильтру заявок нет</p>
                </div>
            <?php else: ?>
                <?php while ($request = $query->fetch_assoc()): ?>
                    <?php
                    $status_class = '';
                    $status_text = $request['status'];
                    if ($status_text == 'Новая') $status_class = 'status-new';
                    elseif ($status_text == 'В обработке') $status_class = 'status-progress';
                    elseif ($status_text == 'Завершено') $status_class = 'status-completed';
                    elseif ($status_text == 'Отменено') $status_class = 'status-cancelled';
                    
                    
                    $rating = (int)($request['user_rating'] ?? 0);
                    $stars = '';
                    for($i = 1; $i <= 5; $i++) {
                        $stars .= $i <= $rating ? '★' : '☆';
                    }
                    ?>
                    <div class="request-item">
                        <div class="request-header">
                            <div class="user-info">
                                <h3><i class="fas fa-user"></i> <?php echo htmlspecialchars($request['login']); ?></h3>
                                <p><?php echo htmlspecialchars($request['fullname']); ?></p>
                            </div>
                            <div>
                                <span class="request-id">Заявка №<?php echo $request['id']; ?></span>
                                <span class="status-badge <?php echo $status_class; ?>"><?php echo htmlspecialchars($request['status']); ?></span>
                            </div>
                        </div>

                        <div class="request-details">
                            <div class="detail-item">
                                <div class="detail-label"><i class="far fa-calendar-alt"></i> Дата подачи</div>
                                <div class="detail-value"><?php echo htmlspecialchars($request['date']); ?></div>
                            </div>
                            <div class="detail-item">
                                <div class="detail-label"><i class="fas fa-graduation-cap"></i> Направление</div>
                                <div class="detail-value"><?php echo htmlspecialchars($request['curses'] ?? '—'); ?></div>
                            </div>
                            <div class="detail-item">
                                <div class="detail-label"><i class="fas fa-credit-card"></i> Форма оплаты</div>
                                <div class="detail-value"><?php echo htmlspecialchars($request['payment'] ?? '—'); ?></div>
                            </div>
                        </div>

                        <?php if(!empty($request['review'])): ?>
                        <div class="review-block">
                            <div class="review-rating">
                                Оценка: <?php echo $stars; ?> (<?php echo $rating; ?>/5)
                            </div>
                            <div class="review-label"><i class="fas fa-comment"></i> Отзыв пользователя:</div>
                            <div class="review-text">"<?php echo htmlspecialchars($request['review']); ?>"</div>
                        </div>
                        <?php else: ?>
                            <?php if($request['status'] == 'Завершено'): ?>
                            <div class="review-block" style="background: #fff3cd; border-left-color: #ffc107;">
                                <div class="review-text">Пользователь ещё не оставил отзыв на это обучение.</div>
                            </div>
                            <?php endif; ?>
                        <?php endif; ?>

                        <div class="status-form">
                            <form method="POST" class="status-update-form">
                                <input type="hidden" name="request_id" value="<?php echo $request['id']; ?>">
                                <div class="form-group">
                                    <label class="form-label"><i class="fas fa-tag"></i> Изменить статус заявки:</label>
                                    <select name="status" class="form-select">
                                        <option value="Новая" <?php echo $request['status'] == 'Новая' ? 'selected' : ''; ?>>Новая</option>
                                        <option value="В обработке" <?php echo $request['status'] == 'В обработке' ? 'selected' : ''; ?>>В обработке</option>
                                        <option value="Завершено" <?php echo $request['status'] == 'Завершено' ? 'selected' : ''; ?>>Завершено</option>
                                        <option value="Отменено" <?php echo $request['status'] == 'Отменено' ? 'selected' : ''; ?>>Отменено</option>
                                    </select>
                                </div>
                                <button type="submit" class="btn-save"><i class="fas fa-save"></i> Сохранить изменения</button>
                            </form>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php endif; ?>
        </div>

        <?php if ($total_pages > 1): ?>
            <div class="pagination">
                <?php if ($page > 1): ?>
                    <a href="?status=<?php echo urlencode($selected_status); ?>&page=<?php echo $page - 1; ?>" class="page-link">← Предыдущая</a>
                <?php endif; ?>
                
                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                    <a href="?status=<?php echo urlencode($selected_status); ?>&page=<?php echo $i; ?>" class="page-link <?php echo $page == $i ? 'active' : ''; ?>"><?php echo $i; ?></a>
                <?php endfor; ?>
                
                <?php if ($page < $total_pages): ?>
                    <a href="?status=<?php echo urlencode($selected_status); ?>&page=<?php echo $page + 1; ?>" class="page-link">Следующая →</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>

    <?php if ($status_updated): ?>
        <div class="notification"><i class="fas fa-check-circle"></i> Статус заявки успешно обновлён!</div>
    <?php endif; ?>

    <script>
        document.querySelectorAll('.status-update-form').forEach(function(form) {
            form.addEventListener('submit', function(e) {
                var btn = this.querySelector('.btn-save');
                var originalText = btn.innerHTML;
                btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Сохранение...';
                btn.disabled = true;
                setTimeout(function() {
                    btn.disabled = false;
                    btn.innerHTML = originalText;
                }, 2000);
            });
        });

        var notification = document.querySelector('.notification');
        if (notification) {
            setTimeout(function() {
                notification.style.opacity = '0';
                setTimeout(function() {
                    if (notification) notification.remove();
                }, 300);
            }, 3000);
        }
    </script>
</body>
</html>