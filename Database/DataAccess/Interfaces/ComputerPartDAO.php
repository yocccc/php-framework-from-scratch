<?php

namespace Database\DataAccess\Interfaces;

use Models\ComputerPart;

interface ComputerPartDAO
{
    public function create(ComputerPart $partData): bool;
    public function getById(int $id): ?ComputerPart;
    public function update(ComputerPart $partData): bool;
    public function delete(int $id): bool;
    public function createOrUpdate(ComputerPart $partData): bool;

    public function getRandom(): ?ComputerPart;

    /** @return ComputerPart[] */
    public function getAll(int $offset, int $limit): array;

    /** @return ComputerPart[] */
    public function getAllByType(string $type, int $offset, int $limit): array;
}
