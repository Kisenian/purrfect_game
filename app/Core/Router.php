<?php
//Фронт-контроллер: сопоставляет путь из URL с нужным контроллером.
class Router
{
    // Корень проекта.
    private $baseDir;

    // Маршруты: регулярное выражение => файл-обработчик.
    private $routes = [
        '#^/$#' => 'app/Controllers/HomeController.php',
        '#^/catalog$#' => 'app/Controllers/ListPage.php',
        '#^/game/(\d+)$#' => 'app/Controllers/GamePage.php',
        '#^/contacts$#' => 'app/Controllers/ContactPage.php',
        '#^/account$#' => 'app/Controllers/AccountPage.php',
        '#^/profile/edit$#' => 'app/Controllers/EditProfile.php',
        '#^/upload$#' => 'app/Controllers/upload.php',
        '#^/login$#' => 'app/Controllers/LoginPage.php',
        '#^/register$#' => 'app/Controllers/RegistrationPage.php',
        '#^/logout$#' => 'app/Controllers/logout.php',
        '#^/api/recommend$#' => 'app/Controllers/recommend.php',
        '#^/api/rating$#' => 'api/rating.php',
        '#^/api/favorite$#' => 'api/favorite.php',
        '#^/api/ratings$#' => 'api/ratings.php',
        '#^/api/users$#' => 'api/users.php',
    ];

    public function __construct($baseDir)
    {
        $this->baseDir = $baseDir;
    }

    /*
     Возвращает путь к контроллеру для данного пути запроса,
     либо null, если маршрут не найден. Для /game/{id} заполняет $_GET['id'].
     */
    public function dispatch($path)
    {
        $path = rtrim($path, '/');
        if ($path === '') {
            $path = '/';
        }

        foreach ($this->routes as $pattern => $target) {
            if (preg_match($pattern, $path, $matches)) {
                if (isset($matches[1])) {
                    $_GET['id'] = (int) $matches[1];
                }
                return $this->baseDir . '/' . $target;
            }
        }

        return null;
    }
}
