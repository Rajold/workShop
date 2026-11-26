<?php
// app/models/Cliente.php

declare(strict_types=1);

require_once __DIR__ . '/BaseModel.php';

class Cliente extends BaseModel
{
    public function searchByName(string $nombre): array
    {
        $nombre = trim($nombre);

        if (mb_strlen($nombre) < 2) {
            return [];
        }

        $stmt = $this->db->prepare("
            SELECT id, nombre, telefono, correo
            FROM clientes
            WHERE estado = 'activo'
              AND nombre LIKE :nombre
            ORDER BY nombre ASC
            LIMIT 10
        ");

        $stmt->execute([
            ':nombre' => '%' . $nombre . '%'
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare("
            SELECT id, nombre, telefono, correo
            FROM clientes
            WHERE id = :id
              AND estado = 'activo'
            LIMIT 1
        ");

        $stmt->execute([':id' => $id]);

        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function create(
        string $nombre,
        ?string $telefono = null,
        ?string $correo = null
    ): int {
        $stmt = $this->db->prepare("
            INSERT INTO clientes (nombre, telefono, correo)
            VALUES (:nombre, :telefono, :correo)
        ");

        $stmt->execute([
            ':nombre' => $nombre,
            ':telefono' => $telefono,
            ':correo' => $correo
        ]);

        return (int)$this->db->lastInsertId();
    }
}
