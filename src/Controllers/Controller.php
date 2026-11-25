<?php
namespace App\Controllers;

/** Спільні методи для контролерів: відображення сторінки та перенаправлення. */
abstract class Controller
{
    protected function render(string $view, array $data): void
    {
        extract($data);
        $e = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
        require dirname(__DIR__) . '/Views/' . $view . '.php';
    }

    protected function redirect(string $url): void
    {
        header('Location: ' . $url);
        exit;
    }
}
