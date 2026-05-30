<?php
session_start();


if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: index.php');
    exit;
}


$is_admin = isset($_SESSION['admin']) && $_SESSION['admin'];
?>
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Пассажирам.РФ — запись на курсы водителей пассажирских перевозок</title>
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
    }

    body {
      font-family: 'PT Sans', sans-serif;
      background: var(--light-bg);
      color: var(--text-dark);
      line-height: 1.5;
      min-height: 100vh;
    }

    .header {
      background: var(--white);
      border-bottom: 2px solid var(--blue);
      box-shadow: 0 2px 8px rgba(0,0,0,0.05);
      position: sticky;
      top: 0;
      z-index: 100;
    }

    .nav {
      display: flex;
      justify-content: space-between;
      align-items: center;
      max-width: 1200px;
      margin: 0 auto;
      padding: 16px 24px;
    }

    .logo {
      font-size: 24px;
      font-weight: 700;
      color: var(--dark-blue);
      text-decoration: none;
      transition: color 0.3s ease;
    }

    .logo:hover {
      color: var(--blue);
    }

    .nav-buttons {
      display: flex;
      gap: 12px;
      flex-wrap: wrap;
    }

    .nav-buttons a {
      padding: 8px 20px;
      border-radius: 6px;
      font-size: 15px;
      font-weight: 600;
      text-decoration: none;
      transition: all 0.3s ease;
    }

    .btn-login, .btn-register, .btn-admin, .btn-lk, .btn-create, .btn-exit {
      background: transparent;
      border: 1.5px solid var(--blue);
      color: var(--blue);
    }

    .btn-login:hover, .btn-register:hover, .btn-admin:hover, 
    .btn-lk:hover, .btn-create:hover, .btn-exit:hover {
      background: var(--blue);
      color: var(--white);
      transform: translateY(-1px);
      box-shadow: 0 4px 12px rgba(0,123,255,0.3);
    }

    .features-section {
      max-width: 1200px;
      margin: 40px auto 0 auto;
      padding: 0 24px;
    }

    .features-title {
      text-align: center;
      font-size: 36px;
      font-weight: 700;
      color: var(--dark-blue);
      margin-bottom: 48px;
    }

    .features-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
      gap: 30px;
    }

    .feature-card {
      background: var(--white);
      padding: 32px 24px;
      border-radius: 12px;
      text-align: center;
      box-shadow: 0 2px 8px rgba(0,0,0,0.05);
      transition: all 0.3s ease;
      border: 1px solid var(--border-light);
    }

    .feature-card:hover {
      transform: translateY(-4px);
      box-shadow: 0 8px 20px rgba(0,123,255,0.1);
      border-color: var(--blue);
    }

    .feature-card h3 {
      font-size: 22px;
      font-weight: 700;
      color: var(--dark-blue);
      margin-bottom: 12px;
    }

    .feature-card p {
      font-size: 15px;
      color: var(--text-muted);
      line-height: 1.6;
    }

    .slideshow-container {
      max-width: 1000px;
      position: relative;
      margin: 60px auto 40px auto;
      border-radius: 12px;
      overflow: hidden;
      box-shadow: 0 8px 20px rgba(0,0,0,0.1);
    }

    .mySlides {
      display: none;
    }

    .fade {
      animation: fadeIn 1.2s ease;
    }

    @keyframes fadeIn {
      from { opacity: 0.4; transform: scale(1.05); }
      to { opacity: 1; transform: scale(1); }
    }

    .mySlides img {
      width: 100%;
      height: 420px;
      object-fit: cover;
    }

    .slide-text {
      position: absolute;
      bottom: 20px;
      left: 20px;
      background: var(--dark-blue);
      padding: 12px 24px;
      border-radius: 30px;
      font-size: 18px;
      font-weight: 700;
      color: var(--white);
      box-shadow: 0 4px 12px rgba(0,0,0,0.2);
    }

    .prev, .next {
      position: absolute;
      top: 50%;
      transform: translateY(-50%);
      background: rgba(0,123,255,0.7);
      color: white;
      border: none;
      cursor: pointer;
      padding: 12px 18px;
      font-size: 18px;
      border-radius: 50%;
      transition: 0.3s;
    }

    .prev { left: 16px; }
    .next { right: 16px; }

    .prev:hover, .next:hover {
      background: var(--dark-blue);
      transform: translateY(-50%) scale(1.1);
    }

    .dot-container {
      text-align: center;
      padding: 20px 0;
    }

    .dot {
      cursor: pointer;
      height: 12px;
      width: 12px;
      margin: 0 6px;
      background-color: var(--gray);
      border-radius: 50%;
      display: inline-block;
      transition: 0.3s;
    }

    .dot.active, .dot:hover {
      background-color: var(--blue);
      transform: scale(1.2);
    }

    /* Блок автопарка */
    .autopark-section {
      max-width: 1200px;
      margin: 60px auto;
      padding: 0 24px;
    }

    .autopark-title {
      text-align: center;
      font-size: 36px;
      font-weight: 700;
      color: var(--dark-blue);
      margin-bottom: 48px;
    }

    .autopark-grid {
      display: grid;
      grid-template-columns: repeat(4, 1fr);
      gap: 25px;
    }

    .autopark-card {
      background: var(--white);
      border-radius: 12px;
      overflow: hidden;
      box-shadow: 0 4px 12px rgba(0,0,0,0.08);
      transition: all 0.3s ease;
      border: 1px solid var(--border-light);
    }

    .autopark-card:hover {
      transform: translateY(-5px);
      box-shadow: 0 12px 24px rgba(0,123,255,0.15);
      border-color: var(--blue);
    }

    .autopark-card img {
      width: 100%;
      height: 220px;
      object-fit: cover;
      transition: transform 0.3s ease;
    }

    .autopark-card:hover img {
      transform: scale(1.05);
    }

    .autopark-card-content {
      padding: 16px;
      text-align: center;
    }

    .autopark-card-content h3 {
      font-size: 18px;
      font-weight: 700;
      color: var(--dark-blue);
      margin-bottom: 6px;
    }

    .autopark-card-content p {
      font-size: 14px;
      color: var(--text-muted);
    }

    .footer {
      text-align: center;
      padding: 30px;
      background: var(--white);
      border-top: 1px solid var(--border-light);
      font-size: 13px;
      color: var(--text-muted);
      margin-top: 60px;
    }

    @media (max-width: 1024px) {
      .autopark-grid {
        grid-template-columns: repeat(2, 1fr);
      }
    }

    @media (max-width: 768px) {
      .nav {
        flex-direction: column;
        gap: 15px;
      }
      .features-title {
        font-size: 28px;
      }
      .features-grid {
        grid-template-columns: 1fr;
      }
      .feature-card h3 {
        font-size: 20px;
      }
      .mySlides img {
        height: 260px;
      }
      .slide-text {
        font-size: 14px;
        padding: 8px 16px;
      }
      .autopark-title {
        font-size: 28px;
      }
      .autopark-grid {
        grid-template-columns: 1fr;
        gap: 20px;
      }
      .autopark-card img {
        height: 200px;
      }
    }
  </style>
</head>
<body>

<header class="header">
  <div class="nav">
    <a href="index.php" class="logo">Пассажирам.РФ</a>
    <div class="nav-buttons">
      <?php if (!isset($_SESSION['user_id'])): ?>
        <a href="login.php" class="btn-login">Войти</a>
        <a href="register.php" class="btn-register">Регистрация</a>
      <?php elseif ($is_admin): ?>
        <a href="admin.php" class="btn-admin">Панель администратора</a>
        <a href="?logout=1" class="btn-exit">Выход</a>
      <?php elseif (isset($_SESSION['user_id'])): ?>
        <a href="history.php" class="btn-lk">Мои заявки</a>
        <a href="create.php" class="btn-create">Новая заявка</a>
        <a href="?logout=1" class="btn-exit">Выход</a>
      <?php endif; ?>
    </div>
  </div>
</header>

<section class="features-section">
  <h1 class="features-title">Преимущества обучения у нас</h1>
  <div class="features-grid">
    <div class="feature-card">
      <h3>Официальные документы</h3>
      <p>После обучения выдаём свидетельство установленного образца, которое котируется во всех транспортных компаниях России.</p>
    </div>
    <div class="feature-card">
      <h3>Гибкий график занятий</h3>
      <p>Учитесь в удобное время: вечерние группы, занятия по выходным или индивидуальный график под ваш ритм жизни.</p>
    </div>
    <div class="feature-card">
      <h3>Помощь с трудоустройством</h3>
      <p>Сотрудничаем с ведущими автопарками и транспортными предприятиями. Помогаем выпускникам найти работу.</p>
    </div>
    <div class="feature-card">
      <h3>Современный автопарк</h3>
      <p>Обучение на новых автобусах, электробусах и трамваях с кондиционерами и автоматическими коробками передач.</p>
    </div>
    <div class="feature-card">
      <h3>Опытные инструкторы</h3>
      <p>Преподаватели с многолетним стажем работы в пассажирских перевозках. Индивидуальный подход к каждому ученику.</p>
    </div>
    <div class="feature-card">
      <h3>Рассрочка без процентов</h3>
      <p>Оплачивайте обучение частями. Доступные цены и специальные предложения для наших учеников.</p>
    </div>
  </div>
</section>

<div class="slideshow-container">
  <div class="mySlides fade">
    <img src="https://www.m24.ru/b/d/nBkSUhL2g1kgms6wPqzZvc62gYT28pj21CLFh_fH_nKUPXuaDyXTjHou4MVO6BCVoZKf9GqVe5Q_CPawk214LyWK9G1N5ho=bCJb6WxPBmMVFYvl90sZCg.jpg" alt="Автобус в городе">
    <div class="slide-text">Курсы водителей автобусов</div>
  </div>

  <div class="mySlides fade">
    <img src="https://upload.wikimedia.org/wikipedia/commons/thumb/4/41/KAMAZ-6282._Электробус._Москва_07.08.2025.jpg/960px-KAMAZ-6282._Электробус._Москва_07.08.2025.jpg" alt="Современный электробус">
    <div class="slide-text">Электробусы - транспорт будущего</div>
  </div>

  <div class="mySlides fade">
    <img src="https://гэт.рус/images/news/1439537842.jpg" alt="Трамвай на рельсах">
    <div class="slide-text">Вождение трамвая с нуля</div>
  </div>

  <div class="mySlides fade">
    <img src="https://avatars.mds.yandex.net/i?id=0d8f871da94e9d66f5eac92d4dd27fbe_l-5869113-images-thumbs&n=13" alt="Обучение в классе">
    <div class="slide-text">Теория ПДД и практика</div>
  </div>

  <a class="prev" onclick="plusSlides(-1)">❮</a>
  <a class="next" onclick="plusSlides(1)">❯</a>
</div>

<div class="dot-container">
  <span class="dot" onclick="currentSlide(1)"></span>
  <span class="dot" onclick="currentSlide(2)"></span>
  <span class="dot" onclick="currentSlide(3)"></span>
  <span class="dot" onclick="currentSlide(4)"></span>
</div>

<!-- Блок "Наш автопарк" -->
<section class="autopark-section">
  <h2 class="autopark-title">Наш автопарк</h2>
  <div class="autopark-grid">
    <div class="autopark-card">
      <img src="https://upload.wikimedia.org/wikipedia/commons/thumb/8/8c/LIAZ_5292.71_2020_%284%29.jpg/1280px-LIAZ_5292.71_2020_%284%29.jpg" alt="Современный автобус">
      <div class="autopark-card-content">
        <h3>ЛиАЗ 5292</h3>
        <p>Низкопольный автобус для комфортной перевозки пассажиров</p>
      </div>
    </div>
    <div class="autopark-card">
      <img src="https://upload.wikimedia.org/wikipedia/commons/thumb/4/41/KAMAZ-6282._Электробус._Москва_07.08.2025.jpg/960px-KAMAZ-6282._Электробус._Москва_07.08.2025.jpg" alt="Электробус">
      <div class="autopark-card-content">
        <h3>КАМАЗ-6282</h3>
        <p>Современный электробус с запасом хода до 200 км</p>
      </div>
    </div>
    <div class="autopark-card">
      <img src="https://upload.wikimedia.org/wikipedia/commons/thumb/5/5a/Tatra_T3SU_in_Saint_Petersburg.JPG/1280px-Tatra_T3SU_in_Saint_Petersburg.JPG" alt="Трамвай">
      <div class="autopark-card-content">
        <h3>Tatra T3SU</h3>
        <p>Надёжный трамвай для городских перевозок</p>
      </div>
    </div>
    <div class="autopark-card">
      <img src="https://upload.wikimedia.org/wikipedia/commons/thumb/1/1c/MAZ_203_2022_%281%29.jpg/1280px-MAZ_203_2022_%281%29.jpg" alt="Комфортабельный автобус">
      <div class="autopark-card-content">
        <h3>МАЗ 203</h3>
        <p>Комфортабельный автобус для междугородних перевозок</p>
      </div>
    </div>
  </div>
</section>

<footer class="footer">
  2025 Пассажирам.РФ - запись на курсы водителей пассажирского транспорта в вашем городе
</footer>
<script>
let slideIndex = 1;
showSlides(slideIndex);

function plusSlides(n) {
  showSlides(slideIndex += n);
}

function currentSlide(n) {
  showSlides(slideIndex = n);
}

function showSlides(n) {
  let slides = document.getElementsByClassName("mySlides");
  let dots = document.getElementsByClassName("dot");

  if (n > slides.length) { slideIndex = 1 }
  if (n < 1) { slideIndex = slides.length }

  for (let i = 0; i < slides.length; i++) {
    slides[i].style.display = "none";
  }
  for (let i = 0; i < dots.length; i++) {
    dots[i].className = dots[i].className.replace(" active", "");
  }

  slides[slideIndex-1].style.display = "block";
  dots[slideIndex-1].className += " active";
}

let slideInterval = setInterval(() => plusSlides(1), 4000);

const container = document.querySelector('.slideshow-container');
if (container) {
  container.addEventListener('mouseenter', () => clearInterval(slideInterval));
  container.addEventListener('mouseleave', () => {
    slideInterval = setInterval(() => plusSlides(1), 4000);
  });
}
</script>
</body>
</html>