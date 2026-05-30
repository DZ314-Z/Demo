<?php
session_start();
if(!isset($_SESSION['user_id'])) die('Чтобы посмотреть личный кабинет, надо войти в аккаунт.');
include('db.php');


$con->query("CREATE TABLE IF NOT EXISTS request_ratings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    request_id INT NOT NULL,
    user_id INT NOT NULL,
    rating INT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_request (request_id)
)");


if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['review'])) {
    $review = $con->real_escape_string($_POST['review']);
    $rating = (int)$_POST['rating'];
    $user_id = (int)$_SESSION['user_id'];
    $request_id = (int)$_POST['request_id'];
    
    $con->query("UPDATE request SET review='$review' WHERE id='$request_id' AND user_id='$user_id'");
    $con->query("INSERT INTO request_ratings (request_id, user_id, rating) VALUES ('$request_id', '$user_id', '$rating') 
                 ON DUPLICATE KEY UPDATE rating='$rating'");
    echo '<div class="success-message">Отзыв и оценка успешно сохранены!</div>';
}

$user_id = (int)$_SESSION['user_id'];
$user_query = $con->query("SELECT * FROM users WHERE id='$user_id'");
$user = $user_query->fetch_assoc();


$query = $con->query("
    SELECT r.*, COALESCE(rr.rating, 0) as rating 
    FROM request r 
    LEFT JOIN request_ratings rr ON r.id = rr.request_id 
    WHERE r.user_id='$user_id' 
    ORDER BY r.date DESC
");


$stats_result = $con->query("
    SELECT
        COUNT(*) as total,
        SUM(CASE WHEN status = 'Новая' THEN 1 ELSE 0 END) as new_requests,
        SUM(CASE WHEN status = 'В обработке' THEN 1 ELSE 0 END) as in_progress,
        SUM(CASE WHEN status = 'Завершено' THEN 1 ELSE 0 END) as completed,
        SUM(CASE WHEN status = 'Отменено' THEN 1 ELSE 0 END) as cancelled,
        AVG(CASE WHEN rr.rating > 0 THEN rr.rating ELSE NULL END) as avg_rating
    FROM request r
    LEFT JOIN request_ratings rr ON r.id = rr.request_id
    WHERE r.user_id='$user_id'
");
$stats = $stats_result->fetch_assoc();


$completed_requests = $con->query("
    SELECT r.*, COALESCE(rr.rating, 0) as rating 
    FROM request r 
    LEFT JOIN request_ratings rr ON r.id = rr.request_id 
    WHERE r.user_id='$user_id' AND r.status='Завершено' AND rr.rating > 0 AND r.review IS NOT NULL AND r.review != ''
    ORDER BY r.date DESC 
    LIMIT 10
");


$requests_array = [];
if($query) {
    while($row = $query->fetch_assoc()) {
        $requests_array[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Личный кабинет — Пассажирам.РФ</title>
    <link href="https://fonts.googleapis.com/css2?family=PT+Sans:wght@400;700&family=PT+Sans:ital@1&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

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

        body {
            font-family: 'PT Sans', sans-serif;
            background: var(--light-bg);
            min-height: 100vh;
            padding: 40px 20px;
        }

        .header {
            background: var(--white);
            border-bottom: 2px solid var(--blue);
            padding: 16px 0;
            margin-bottom: 30px;
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .header .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 24px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .logo {
            font-size: 24px;
            font-weight: 700;
            color: var(--dark-blue);
            text-decoration: none;
        }

        .logo:hover {
            color: var(--blue);
        }

        .header-buttons {
            display: flex;
            gap: 12px;
        }

        .btn-header {
            background: var(--blue);
            color: var(--white);
            padding: 8px 20px;
            border-radius: 6px;
            text-decoration: none;
            transition: all 0.3s ease;
            font-weight: 700;
            font-size: 14px;
        }

        .btn-header-outline {
            background: transparent;
            color: var(--blue);
            border: 1.5px solid var(--blue);
            padding: 8px 20px;
            border-radius: 6px;
            text-decoration: none;
            transition: all 0.3s ease;
            font-weight: 700;
            font-size: 14px;
        }

        .btn-header-outline:hover {
            background: var(--blue);
            color: var(--white);
        }

        .btn-header:hover {
            background: var(--dark-blue);
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(0,123,255,0.3);
        }

        .main-container {
            max-width: 1200px;
            margin: 0 auto;
        }

        .welcome-section {
            background: linear-gradient(135deg, var(--dark-blue), var(--blue));
            padding: 40px;
            border-radius: 16px;
            margin-bottom: 30px;
            color: var(--white);
            box-shadow: 0 8px 20px rgba(0,0,0,0.1);
        }

        .welcome-section h1 {
            font-size: 32px;
            margin-bottom: 10px;
        }

        .welcome-section p {
            font-size: 16px;
            opacity: 0.9;
        }

        .user-info {
            margin-top: 15px;
            display: flex;
            gap: 20px;
            flex-wrap: wrap;
        }

        .user-info span {
            background: rgba(255,255,255,0.2);
            padding: 6px 14px;
            border-radius: 20px;
            font-size: 14px;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 20px;
            margin-bottom: 40px;
        }

        .stat-card {
            background: var(--white);
            padding: 20px;
            border-radius: 12px;
            text-align: center;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
            border-left: 4px solid var(--blue);
            transition: all 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(0,123,255,0.1);
        }

        .stat-number {
            font-size: 32px;
            font-weight: 700;
            color: var(--dark-blue);
        }

        .stat-label {
            color: var(--text-muted);
            font-size: 13px;
            margin-top: 5px;
        }

        .reviews-slider-section {
            background: var(--white);
            border-radius: 16px;
            padding: 30px;
            margin-bottom: 40px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
        }

        .reviews-slider-section h2 {
            color: var(--dark-blue);
            margin-bottom: 20px;
            font-size: 24px;
            text-align: center;
        }

        .reviews-slider {
            position: relative;
            overflow: hidden;
            border-radius: 12px;
        }

        .reviews-slides {
            display: flex;
            transition: transform 0.5s ease;
        }

        .review-slide {
            min-width: 100%;
            padding: 20px;
            background: var(--light-bg);
            border-radius: 12px;
            box-sizing: border-box;
        }

        .review-slide-content {
            text-align: center;
        }

        .review-slide-content h3 {
            color: var(--dark-blue);
            margin-bottom: 10px;
        }

        .review-stars {
            color: var(--yellow);
            font-size: 24px;
            margin: 10px 0;
            letter-spacing: 4px;
        }

        .review-text {
            color: var(--text-dark);
            font-size: 14px;
            line-height: 1.6;
            margin-top: 10px;
        }

        .slider-btn {
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
            background: var(--blue);
            color: white;
            border: none;
            cursor: pointer;
            padding: 12px 16px;
            border-radius: 50%;
            font-size: 18px;
            transition: 0.3s;
            z-index: 10;
        }

        .slider-btn.prev {
            left: 10px;
        }

        .slider-btn.next {
            right: 10px;
        }

        .slider-btn:hover {
            background: var(--dark-blue);
            transform: translateY(-50%) scale(1.1);
        }

        .slider-dots {
            text-align: center;
            margin-top: 20px;
        }

        .slider-dot {
            cursor: pointer;
            height: 10px;
            width: 10px;
            margin: 0 5px;
            background-color: var(--gray);
            border-radius: 50%;
            display: inline-block;
            transition: 0.3s;
        }

        .slider-dot.active, .slider-dot:hover {
            background-color: var(--blue);
            transform: scale(1.2);
        }

        .requests-slider-section {
            background: var(--white);
            border-radius: 16px;
            padding: 30px;
            margin-bottom: 40px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
        }

        .requests-slider-section h2 {
            color: var(--dark-blue);
            margin-bottom: 20px;
            font-size: 24px;
            text-align: center;
        }

        .requests-slider-container {
            position: relative;
            overflow: hidden;
            border-radius: 16px;
        }

        .requests-slides {
            display: flex;
            transition: transform 0.5s ease;
        }

        .request-slide {
            min-width: 100%;
            padding: 10px;
            box-sizing: border-box;
        }

        .request-card {
            background: var(--white);
            border: 1px solid var(--border-light);
            border-radius: 16px;
            padding: 24px;
            transition: all 0.3s ease;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        }

        .request-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 30px rgba(0,123,255,0.15);
            border-color: var(--blue);
        }

        .request-card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            flex-wrap: wrap;
            gap: 10px;
        }

        .request-card-header h3 {
            color: var(--dark-blue);
            font-size: 20px;
            font-weight: 700;
        }

        .status-badge {
            padding: 4px 14px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 700;
        }

        .status-new {
            background: #fff3cd;
            color: #856404;
        }

        .status-processing {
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
            margin: 15px 0;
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
            font-size: 15px;
            color: var(--text-dark);
            margin-top: 5px;
        }

        .edit-review-btn {
            background: transparent;
            color: var(--blue);
            border: 1.5px solid var(--blue);
            padding: 8px 20px;
            border-radius: 30px;
            cursor: pointer;
            font-size: 13px;
            font-weight: 600;
            transition: all 0.3s ease;
            margin-top: 10px;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .edit-review-btn:hover {
            background: var(--blue);
            color: var(--white);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,123,255,0.3);
        }

        .cancel-edit-btn {
            background: transparent;
            color: var(--gray);
            border: 1.5px solid var(--gray);
            padding: 8px 20px;
            border-radius: 30px;
            cursor: pointer;
            font-size: 13px;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .cancel-edit-btn:hover {
            background: var(--gray);
            color: var(--white);
        }

        .rating-stars {
            display: inline-flex;
            gap: 5px;
            cursor: pointer;
            margin-top: 10px;
        }

        .rating-star {
            font-size: 28px;
            color: var(--gray);
            transition: 0.2s;
            cursor: pointer;
        }

        .rating-star:hover,
        .rating-star.active {
            color: var(--yellow);
        }

        .review-form {
            margin-top: 20px;
            padding-top: 20px;
            border-top: 1px solid var(--border-light);
            display: none;
        }

        .review-form.active {
            display: block;
            animation: slideDown 0.3s ease;
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .review-form textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid var(--border-light);
            border-radius: 8px;
            font-family: 'PT Sans', sans-serif;
            resize: vertical;
            margin-bottom: 10px;
            font-size: 14px;
        }

        .review-form textarea:focus {
            outline: none;
            border-color: var(--blue);
        }

        .review-form button[type="submit"] {
            background: var(--blue);
            color: var(--white);
            border: none;
            padding: 10px 24px;
            border-radius: 30px;
            cursor: pointer;
            font-weight: 700;
            transition: all 0.3s ease;
        }

        .review-form button[type="submit"]:hover {
            background: var(--dark-blue);
            transform: translateY(-1px);
        }

        .existing-review {
            margin-top: 15px;
            padding: 15px;
            background: var(--light-bg);
            border-radius: 12px;
            border-left: 3px solid var(--blue);
        }

        .existing-rating {
            color: var(--yellow);
            font-size: 20px;
            margin-bottom: 8px;
            letter-spacing: 3px;
        }

        .existing-review-text {
            color: var(--text-dark);
            font-size: 14px;
            line-height: 1.5;
            margin-top: 8px;
        }

        .form-buttons {
            display: flex;
            gap: 12px;
            margin-top: 10px;
        }

        .requests-slider-btn {
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
            background: var(--blue);
            color: white;
            border: none;
            cursor: pointer;
            padding: 12px 16px;
            border-radius: 50%;
            font-size: 18px;
            transition: 0.3s;
            z-index: 10;
        }

        .requests-slider-btn.prev {
            left: 10px;
        }

        .requests-slider-btn.next {
            right: 10px;
        }

        .requests-slider-btn:hover {
            background: var(--dark-blue);
            transform: translateY(-50%) scale(1.1);
        }

        .requests-slider-dots {
            text-align: center;
            margin-top: 20px;
        }

        .requests-slider-dot {
            cursor: pointer;
            height: 10px;
            width: 10px;
            margin: 0 5px;
            background-color: var(--gray);
            border-radius: 50%;
            display: inline-block;
            transition: 0.3s;
        }

        .requests-slider-dot.active, .requests-slider-dot:hover {
            background-color: var(--blue);
            transform: scale(1.2);
        }

        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: var(--text-muted);
        }

        .empty-state a {
            color: var(--blue);
            text-decoration: none;
            font-weight: 700;
        }

        .create-button {
            text-align: center;
            margin-top: 30px;
        }

        .create-button a {
            background: var(--blue);
            color: var(--white);
            padding: 12px 32px;
            text-decoration: none;
            border-radius: 30px;
            font-weight: 700;
            display: inline-block;
            transition: all 0.3s ease;
        }

        .create-button a:hover {
            background: var(--dark-blue);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,123,255,0.3);
        }

        .success-message {
            background: #d4edda;
            color: #155724;
            padding: 14px;
            border-radius: 8px;
            margin-bottom: 20px;
            text-align: center;
            animation: slideDown 0.3s ease;
        }

        @media (max-width: 768px) {
            .header .container {
                flex-direction: column;
                gap: 15px;
            }
            .welcome-section {
                padding: 25px;
            }
            .welcome-section h1 {
                font-size: 24px;
            }
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            .rating-star {
                font-size: 22px;
            }
            .requests-slider-btn {
                padding: 8px 12px;
                font-size: 14px;
            }
        }
    </style>
</head>
<body>

<header class="header">
    <div class="container">
        <a href="index.php" class="logo">Пассажирам.РФ</a>
        <div class="header-buttons">
            <a href="index.php" class="btn-header-outline">На главную</a>
            <a href="create.php" class="btn-header">Новая заявка</a>
            <a href="?logout=1" class="btn-header-outline" onclick="return confirm('Выйти из аккаунта?')">Выход</a>
        </div>
    </div>
</header>

<div class="main-container">
    <div class="welcome-section">
        <h1>Личный кабинет</h1>
        <p>Добро пожаловать в ваш личный кабинет. Здесь вы можете отслеживать свои заявки на обучение.</p>
        <div class="user-info">
            <span>👤 <?php echo htmlspecialchars($user['fullname']); ?></span>
            <span>📧 <?php echo htmlspecialchars($user['email']); ?></span>
            <span>📱 <?php echo htmlspecialchars($user['phone']); ?></span>
        </div>
    </div>

    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-number"><?php echo isset($stats['total']) ? $stats['total'] : 0; ?></div>
            <div class="stat-label">Всего заявок</div>
        </div>
        <div class="stat-card">
            <div class="stat-number" style="color: #856404;"><?php echo isset($stats['new_requests']) ? $stats['new_requests'] : 0; ?></div>
            <div class="stat-label">Новые</div>
        </div>
        <div class="stat-card">
            <div class="stat-number" style="color: #0c5460;"><?php echo isset($stats['in_progress']) ? $stats['in_progress'] : 0; ?></div>
            <div class="stat-label">В обработке</div>
        </div>
        <div class="stat-card">
            <div class="stat-number" style="color: #155724;"><?php echo isset($stats['completed']) ? $stats['completed'] : 0; ?></div>
            <div class="stat-label">Завершено</div>
        </div>
        <div class="stat-card">
            <div class="stat-number" style="color: #721c24;"><?php echo isset($stats['cancelled']) ? $stats['cancelled'] : 0; ?></div>
            <div class="stat-label">Отменено</div>
        </div>
        <div class="stat-card">
            <div class="stat-number"><?php echo isset($stats['avg_rating']) ? round($stats['avg_rating'], 1) : 0; ?></div>
            <div class="stat-label">Средний рейтинг</div>
        </div>
    </div>


    <?php if(isset($completed_requests) && $completed_requests && $completed_requests->num_rows > 0): ?>
    <div class="reviews-slider-section">
        <h2>⭐ Ваши отзывы о прошедшем обучении</h2>
        <div class="reviews-slider">
            <div class="reviews-slides" id="reviewsSlides">
                <?php 
                $slide_index = 0;
                while($review_item = $completed_requests->fetch_assoc()): 
                    $rating = (int)$review_item['rating'];
                    $stars = '';
                    for($i = 1; $i <= 5; $i++) {
                        $stars .= $i <= $rating ? '★' : '☆';
                    }
                ?>
                <div class="review-slide" data-slide="<?php echo $slide_index; ?>">
                    <div class="review-slide-content">
                        <h3>Заявка #<?php echo $review_item['id']; ?></h3>
                        <p><strong>Направление:</strong> <?php echo htmlspecialchars($review_item['curses']); ?></p>
                        <div class="review-stars"><?php echo $stars; ?></div>
                        <div class="review-text">"<?php echo htmlspecialchars($review_item['review']); ?>"</div>
                        <p style="margin-top: 10px; font-size: 12px; color: var(--text-muted);">Дата: <?php echo date('d.m.Y', strtotime($review_item['date'])); ?></p>
                    </div>
                </div>
                <?php 
                $slide_index++;
                endwhile; 
                ?>
            </div>
            <?php if($completed_requests->num_rows > 1): ?>
            <button class="slider-btn prev" onclick="changeSlide(-1)">❮</button>
            <button class="slider-btn next" onclick="changeSlide(1)">❯</button>
            <?php endif; ?>
        </div>
        <?php if($completed_requests->num_rows > 1): ?>
        <div class="slider-dots" id="sliderDots">
            <?php for($i = 0; $i < $completed_requests->num_rows; $i++): ?>
                <span class="slider-dot <?php echo $i === 0 ? 'active' : ''; ?>" onclick="currentSlide(<?php echo $i; ?>)"></span>
            <?php endfor; ?>
        </div>
        <?php endif; ?>
    </div>
    <?php endif; ?>


    <div class="requests-slider-section">
        <h2>📋 Мои заявки на обучение</h2>
        
        <?php if(count($requests_array) == 0): ?>
            <div class="empty-state">
                У вас пока нет заявок на обучение.<br><br>
                <a href="create.php">Создать новую заявку</a>
            </div>
        <?php else: ?>
            <div class="requests-slider-container">
                <div class="requests-slides" id="requestsSlides">
                    <?php foreach($requests_array as $index => $request): 
                        $status_class = '';
                        $status_text = htmlspecialchars($request['status']);
                        if($status_text == 'Новая') $status_class = 'status-new';
                        elseif($status_text == 'В обработке') $status_class = 'status-processing';
                        elseif($status_text == 'Завершено') $status_class = 'status-completed';
                        elseif($status_text == 'Отменено') $status_class = 'status-cancelled';
                        
                        $rating = (int)($request['rating'] ?? 0);
                        $has_review = !empty($request['review']);
                        $is_completed = ($request['status'] === 'Завершено');
                    ?>
                    <div class="request-slide" data-slide="<?php echo $index; ?>">
                        <div class="request-card">
                            <div class="request-card-header">
                                <h3>Заявка #<?php echo $request['id']; ?></h3>
                                <span class="status-badge <?php echo $status_class; ?>"><?php echo $status_text; ?></span>
                            </div>

                            <div class="request-details">
                                <div class="detail-item">
                                    <div class="detail-label">Дата подачи</div>
                                    <div class="detail-value"><?php echo htmlspecialchars($request['date']); ?></div>
                                </div>
                                <div class="detail-item">
                                    <div class="detail-label">Направление обучения</div>
                                    <div class="detail-value"><?php echo htmlspecialchars($request['curses']); ?></div>
                                </div>
                                <div class="detail-item">
                                    <div class="detail-label">Форма оплаты</div>
                                    <div class="detail-value"><?php echo htmlspecialchars($request['payment']); ?></div>
                                </div>
                            </div>

                            <?php if($is_completed): ?>
                                <?php if($has_review): ?>
                                <div class="existing-review" id="existing-review-<?php echo $request['id']; ?>">
                                    <div class="existing-rating">
                                        <?php 
                                        for($i = 1; $i <= 5; $i++) {
                                            echo $i <= $rating ? '★' : '☆';
                                        }
                                        ?>
                                    </div>
                                    <div class="existing-review-text">
                                        <strong>Ваш отзыв:</strong> <?php echo htmlspecialchars($request['review']); ?>
                                    </div>
                                    <button class="edit-review-btn" onclick="editReview(<?php echo $request['id']; ?>, <?php echo $rating; ?>, '<?php echo addslashes($request['review']); ?>')">
                                        ✏️ Изменить отзыв
                                    </button>
                                </div>
                                <?php else: ?>
                                <div class="existing-review" id="existing-review-<?php echo $request['id']; ?>" style="background: #fff3cd; border-left-color: #ffc107;">
                                    <div class="existing-review-text">
                                        <strong>📝 Вы ещё не оставили отзыв на это обучение.</strong>
                                    </div>
                                    <button class="edit-review-btn" onclick="editReview(<?php echo $request['id']; ?>, 0, '')">
                                        ✏️ Оставить отзыв
                                    </button>
                                </div>
                                <?php endif; ?>
                                
                                <div class="review-form" id="review-form-<?php echo $request['id']; ?>">
                                    <form action="" method="POST" class="rating-form">
                                        <input type="hidden" name="request_id" value="<?php echo $request['id']; ?>">
                                        <input type="hidden" name="rating" id="rating_<?php echo $request['id']; ?>" value="<?php echo $rating; ?>">
                                        
                                        <label><strong>⭐ Ваша оценка:</strong></label>
                                        <div class="rating-stars" data-request-id="<?php echo $request['id']; ?>">
                                            <?php for($i = 1; $i <= 5; $i++): ?>
                                                <span class="rating-star <?php echo $i <= $rating ? 'active' : ''; ?>" data-value="<?php echo $i; ?>">★</span>
                                            <?php endfor; ?>
                                        </div>
                                        
                                        <label style="margin-top: 15px;"><strong>📝 Ваш отзыв:</strong></label>
                                        <textarea name="review" rows="4" id="review_text_<?php echo $request['id']; ?>" placeholder="Расскажите о качестве обучения, инструкторах, автопарке..."><?php echo htmlspecialchars($request['review'] ?? ''); ?></textarea>
                                        
                                        <div class="form-buttons">
                                            <button type="submit">💾 Сохранить отзыв</button>
                                            <button type="button" class="cancel-edit-btn" onclick="cancelEdit(<?php echo $request['id']; ?>)">Отмена</button>
                                        </div>
                                    </form>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                
                <?php if(count($requests_array) > 1): ?>
                <button class="requests-slider-btn prev" onclick="changeRequestSlide(-1)">❮</button>
                <button class="requests-slider-btn next" onclick="changeRequestSlide(1)">❯</button>
                <?php endif; ?>
            </div>
            
            <?php if(count($requests_array) > 1): ?>
            <div class="requests-slider-dots" id="requestsSliderDots">
                <?php for($i = 0; $i < count($requests_array); $i++): ?>
                    <span class="requests-slider-dot <?php echo $i === 0 ? 'active' : ''; ?>" onclick="currentRequestSlide(<?php echo $i; ?>)"></span>
                <?php endfor; ?>
            </div>
            <?php endif; ?>
            
            <div class="create-button">
                <a href="create.php">➕ Записаться на курсы</a>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>

let currentSlideIndex = 0;
let reviewSlides = document.querySelectorAll('.review-slide');
const reviewsSlidesContainer = document.getElementById('reviewsSlides');
const totalReviewSlides = reviewSlides.length;

function showSlide(index) {
    if (!reviewsSlidesContainer || totalReviewSlides === 0) return;
    if (index >= totalReviewSlides) currentSlideIndex = 0;
    if (index < 0) currentSlideIndex = totalReviewSlides - 1;
    
    reviewsSlidesContainer.style.transform = 'translateX(-' + (currentSlideIndex * 100) + '%)';
    
    document.querySelectorAll('.slider-dot').forEach(function(dot, i) {
        if (i === currentSlideIndex) {
            dot.classList.add('active');
        } else {
            dot.classList.remove('active');
        }
    });
}

function changeSlide(n) {
    if (totalReviewSlides === 0) return;
    currentSlideIndex += n;
    if (currentSlideIndex >= totalReviewSlides) currentSlideIndex = 0;
    if (currentSlideIndex < 0) currentSlideIndex = totalReviewSlides - 1;
    showSlide(currentSlideIndex);
}

function currentSlide(n) {
    currentSlideIndex = n;
    showSlide(currentSlideIndex);
}

if (totalReviewSlides > 1) {
    setInterval(function() {
        changeSlide(1);
    }, 8000);
}


let currentRequestSlideIndex = 0;
let requestSlides = document.querySelectorAll('.request-slide');
const requestsSlidesContainer = document.getElementById('requestsSlides');
const totalRequestSlides = requestSlides.length;

function showRequestSlide(index) {
    if (!requestsSlidesContainer || totalRequestSlides === 0) return;
    if (index >= totalRequestSlides) currentRequestSlideIndex = 0;
    if (index < 0) currentRequestSlideIndex = totalRequestSlides - 1;
    
    requestsSlidesContainer.style.transform = 'translateX(-' + (currentRequestSlideIndex * 100) + '%)';
    
    document.querySelectorAll('.requests-slider-dot').forEach(function(dot, i) {
        if (i === currentRequestSlideIndex) {
            dot.classList.add('active');
        } else {
            dot.classList.remove('active');
        }
    });
}

function changeRequestSlide(n) {
    if (totalRequestSlides === 0) return;
    currentRequestSlideIndex += n;
    if (currentRequestSlideIndex >= totalRequestSlides) currentRequestSlideIndex = 0;
    if (currentRequestSlideIndex < 0) currentRequestSlideIndex = totalRequestSlides - 1;
    showRequestSlide(currentRequestSlideIndex);
}

function currentRequestSlide(n) {
    currentRequestSlideIndex = n;
    showRequestSlide(currentRequestSlideIndex);
}


function editReview(requestId, currentRating, currentReview) {
    const existingReviewDiv = document.getElementById('existing-review-' + requestId);
    if (existingReviewDiv) {
        existingReviewDiv.style.display = 'none';
    }
    
    const formDiv = document.getElementById('review-form-' + requestId);
    if (formDiv) {
        formDiv.classList.add('active');
        
        const textarea = document.getElementById('review_text_' + requestId);
        if (textarea) {
            textarea.value = currentReview;
        }
        
        const ratingInput = document.getElementById('rating_' + requestId);
        if (ratingInput) {
            ratingInput.value = currentRating;
        }
        
        const stars = formDiv.querySelectorAll('.rating-star');
        stars.forEach(function(star, index) {
            if (index < currentRating) {
                star.classList.add('active');
            } else {
                star.classList.remove('active');
            }
        });
    }
}

function cancelEdit(requestId) {
    const existingReviewDiv = document.getElementById('existing-review-' + requestId);
    if (existingReviewDiv) {
        existingReviewDiv.style.display = 'block';
    }
    
    const formDiv = document.getElementById('review-form-' + requestId);
    if (formDiv) {
        formDiv.classList.remove('active');
    }
}


document.querySelectorAll('.rating-stars').forEach(function(starsContainer) {
    const stars = starsContainer.querySelectorAll('.rating-star');
    const requestId = starsContainer.dataset.requestId;
    const ratingInput = document.getElementById('rating_' + requestId);
    
    stars.forEach(function(star) {
        star.addEventListener('click', function() {
            const value = parseInt(this.dataset.value);
            if (ratingInput) ratingInput.value = value;
            
            stars.forEach(function(s, index) {
                if (index < value) {
                    s.classList.add('active');
                } else {
                    s.classList.remove('active');
                }
            });
        });
        
        star.addEventListener('mouseenter', function() {
            const value = parseInt(this.dataset.value);
            stars.forEach(function(s, index) {
                if (index < value) {
                    s.style.color = '#ffc107';
                } else {
                    s.style.color = '#6c757d';
                }
            });
        });
        
        star.addEventListener('mouseleave', function() {
            const currentRating = ratingInput ? parseInt(ratingInput.value) : 0;
            stars.forEach(function(s, index) {
                if (index < currentRating) {
                    s.style.color = '#ffc107';
                } else {
                    s.style.color = '#6c757d';
                }
            });
        });
    });
});
</script>

</body>
</html>