<?php
namespace App\Services;

use App\Repositories\CategoryRepository;

final class CategoryService
{
    public function __construct(private CategoryRepository $categories) {}

    public function list(): array
    {
        return $this->categories->all();
    }

    public function create(string $name): int
    {
        $name = trim($name);
        if ($name === '') {
            throw new ValidationException('Назва категорії обов\'язкова');
        }
        if (mb_strlen($name) > 100) {
            throw new ValidationException('Назва категорії занадто довга (максимум 100 символів)');
        }
        if ($this->categories->findByName($name) !== null) {
            throw new ValidationException("Категорія «{$name}» вже існує");
        }
        return $this->categories->create($name);
    }

    /** Товари видаленої категорії залишаються без категорії (ON DELETE SET NULL). */
    public function delete(int $id): void
    {
        if ($this->categories->find($id) === null) {
            throw new ValidationException('Категорію не знайдено');
        }
        $this->categories->delete($id);
    }
}
