<?php
namespace App\Services;

use App\Repositories\SupplierRepository;

final class SupplierService
{
    public function __construct(private SupplierRepository $suppliers) {}

    public function list(): array
    {
        return $this->suppliers->all();
    }

    public function create(string $name, ?string $contact = null): int
    {
        $name = trim($name);
        $contact = trim((string) $contact);

        if ($name === '') {
            throw new ValidationException('Назва постачальника обов\'язкова');
        }
        if (mb_strlen($name) > 150) {
            throw new ValidationException('Назва постачальника занадто довга (максимум 150 символів)');
        }
        if (mb_strlen($contact) > 200) {
            throw new ValidationException('Контакти занадто довгі (максимум 200 символів)');
        }
        return $this->suppliers->create($name, $contact === '' ? null : $contact);
    }

    public function delete(int $id): void
    {
        if ($this->suppliers->find($id) === null) {
            throw new ValidationException('Постачальника не знайдено');
        }
        $this->suppliers->delete($id);
    }
}
