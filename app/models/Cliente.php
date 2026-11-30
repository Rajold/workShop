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

        /**
     * Lista los clientes y la cantidad de vehículos asociados.
     */
    public function all(): array
    {
        $stmt = $this->db->query("
            SELECT
                c.id,
                c.nombre,
                c.telefono,
                c.correo,
                c.estado,
                c.fecha_creacion,
                COUNT(v.id) AS total_vehiculos
            FROM clientes c
            LEFT JOIN vehiculos v
                ON v.cliente_id = c.id
            GROUP BY
                c.id,
                c.nombre,
                c.telefono,
                c.correo,
                c.estado,
                c.fecha_creacion
            ORDER BY c.nombre ASC
        ");

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Consulta los vehículos asociados a un cliente.
     */
    public function getVehicles(int $clienteId): array
    {
        $stmt = $this->db->prepare("
            SELECT
                id,
                placa,
                marca,
                modelo,
                color
            FROM vehiculos
            WHERE cliente_id = :cliente_id
            ORDER BY placa ASC
        ");

        $stmt->execute([
            ':cliente_id' => $clienteId
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }


    /**
     * Consulta el historial de reparaciones de todos
     * los vehículos asociados a un cliente.
     */
    public function getRepairHistory(int $clienteId): array
    {
        $stmt = $this->db->prepare("
            SELECT
                c.id AS caso_id,
                c.vehiculo_id,
                c.fecha_ingreso,
                c.fecha_cierre,
                c.causa,
                c.diagnostico,
                c.estado,
                c.precio_cobrado,
                c.descuento,
                v.placa,
                v.marca,
                v.modelo
            FROM casos c
            INNER JOIN vehiculos v
                ON v.id = c.vehiculo_id
            WHERE v.cliente_id = :cliente_id
            ORDER BY
                c.fecha_ingreso DESC,
                c.id DESC
        ");

        $stmt->execute([
            ':cliente_id' => $clienteId
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

        /**
     * Actualiza los datos personales de un cliente.
     */
    public function update(array $data): bool
    {
        $stmt = $this->db->prepare("
            UPDATE clientes
            SET
                nombre = :nombre,
                telefono = :telefono,
                correo = :correo
            WHERE id = :id
        ");

        return $stmt->execute([
            ':id' => (int)$data['id'],
            ':nombre' => trim($data['nombre']),
            ':telefono' => !empty($data['telefono'])
                ? trim($data['telefono'])
                : null,
            ':correo' => !empty($data['correo'])
                ? trim($data['correo'])
                : null
        ]);
    }

}
