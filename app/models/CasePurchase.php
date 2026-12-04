<?php

declare(strict_types=1);

class CasePurchase
{
    private PDO $db;

    public function __construct(PDO $pdo)
    {
        $this->db = $pdo;
    }

    /**
     * Registrar una compra directa asociada a un caso.
     */
    public function add(array $data): int
    {
        $cantidad = (float)$data['cantidad'];
        $costoUnitario = (float)$data['costo_unitario'];
        $precioUnitario = (float)$data['precio_unitario'];

        $subtotal = $cantidad * $precioUnitario;

        $stmt = $this->db->prepare("
            INSERT INTO compras_caso
            (
                caso_id,
                usuario_id,
                descripcion,
                proveedor,
                cantidad,
                costo_unitario,
                precio_unitario,
                subtotal,
                fecha,
                observacion
            )
            VALUES
            (
                :caso_id,
                :usuario_id,
                :descripcion,
                :proveedor,
                :cantidad,
                :costo_unitario,
                :precio_unitario,
                :subtotal,
                NOW(),
                :observacion
            )
        ");

        $stmt->execute([
            ':caso_id'        => (int)$data['caso_id'],
            ':usuario_id'     => (int)$data['usuario_id'],
            ':descripcion'    => trim($data['descripcion']),
            ':proveedor'      => trim($data['proveedor'] ?? ''),
            ':cantidad'       => $cantidad,
            ':costo_unitario' => $costoUnitario,
            ':precio_unitario' => $precioUnitario,
            ':subtotal'       => $subtotal,
            ':observacion'    => trim($data['observacion'] ?? '')
        ]);

        return (int)$this->db->lastInsertId();
    }

    /**
     * Obtener todas las compras directas de un caso.
     */
    /**
     * Obtener todas las compras directas de un caso.
     */
    public function findByCase(int $caseId): array
    {
        $stmt = $this->db->prepare("
            SELECT
                c.*,
                u.nombre AS usuario_nombre,
                (
                    SELECT COUNT(*)
                    FROM financiacion_compras_caso f
                    WHERE f.compra_id = c.id
                ) AS total_financiaciones
            FROM compras_caso c
            JOIN usuarios u ON u.id = c.usuario_id
            WHERE c.caso_id = :caso_id
            ORDER BY c.fecha ASC, c.id ASC
        ");

        $stmt->execute([
            ':caso_id' => $caseId
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Obtener una compra específica perteneciente a un caso.
     */
    public function findForCase(int $purchaseId, int $caseId): ?array
    {
        $stmt = $this->db->prepare("
        SELECT *
        FROM compras_caso
        WHERE id = :id
          AND caso_id = :caso_id
        LIMIT 1
    ");

        $stmt->execute([
            ':id' => $purchaseId,
            ':caso_id' => $caseId
        ]);

        $purchase = $stmt->fetch(PDO::FETCH_ASSOC);

        return $purchase ?: null;
    }

    /**
     * Obtener las fuentes de financiación de una compra
     * y el total pagado de cada obligación.
     */
    public function getFinancingByPurchase(int $purchaseId): array
    {
        $stmt = $this->db->prepare("
        SELECT
            f.*,
            COALESCE(
                (
                    SELECT SUM(p.monto)
                    FROM pagos_obligaciones_compras p
                    WHERE p.financiacion_id = f.id
                ),
                0
            ) AS total_pagado
        FROM financiacion_compras_caso f
        WHERE f.compra_id = :compra_id
        ORDER BY f.id ASC
    ");

        $stmt->execute([
            ':compra_id' => $purchaseId
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Actualizar todos los datos comerciales de una compra.
     */
    public function updateCompleteForCase(
        int $id,
        int $caseId,
        array $data
    ): bool {
        $cantidad = round((float)$data['cantidad'], 2);
        $costoUnitario = round((float)$data['costo_unitario'], 2);
        $precioUnitario = round((float)$data['precio_unitario'], 2);

        $subtotal = round($cantidad * $precioUnitario, 2);

        $stmt = $this->db->prepare("
        UPDATE compras_caso
        SET
            descripcion = :descripcion,
            proveedor = :proveedor,
            cantidad = :cantidad,
            costo_unitario = :costo_unitario,
            precio_unitario = :precio_unitario,
            subtotal = :subtotal,
            observacion = :observacion
        WHERE id = :id
          AND caso_id = :caso_id
    ");

        return $stmt->execute([
            ':descripcion' => trim($data['descripcion']),
            ':proveedor' => trim($data['proveedor'] ?? ''),
            ':cantidad' => $cantidad,
            ':costo_unitario' => $costoUnitario,
            ':precio_unitario' => $precioUnitario,
            ':subtotal' => $subtotal,
            ':observacion' => trim($data['observacion'] ?? ''),
            ':id' => $id,
            ':caso_id' => $caseId
        ]);
    }
    /**
     * Total cobrado al cliente por compras directas.
     */
    public function getTotalVentaByCase(int $caseId): float
    {
        $stmt = $this->db->prepare("
            SELECT COALESCE(SUM(subtotal), 0)
            FROM compras_caso
            WHERE caso_id = :caso_id
        ");

        $stmt->execute([
            ':caso_id' => $caseId
        ]);

        return (float)$stmt->fetchColumn();
    }

    /**
     * Costo real de las compras directas de un caso.
     */
    public function getTotalCostoByCase(int $caseId): float
    {
        $stmt = $this->db->prepare("
            SELECT COALESCE(
                SUM(cantidad * costo_unitario),
                0
            )
            FROM compras_caso
            WHERE caso_id = :caso_id
        ");

        $stmt->execute([
            ':caso_id' => $caseId
        ]);

        return (float)$stmt->fetchColumn();
    }

    /**
     * Utilidad generada por compras directas.
     */
    public function getUtilidadByCase(int $caseId): float
    {
        $stmt = $this->db->prepare("
            SELECT COALESCE(
                SUM(subtotal - (cantidad * costo_unitario)),
                0
            )
            FROM compras_caso
            WHERE caso_id = :caso_id
        ");

        $stmt->execute([
            ':caso_id' => $caseId
        ]);

        return (float)$stmt->fetchColumn();
    }

    /**
     * Eliminar una compra directa.
     */
    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare("
            DELETE FROM compras_caso
            WHERE id = :id
        ");

        return $stmt->execute([
            ':id' => $id
        ]);
    }


    public function updateForCase(
        int $id,
        int $caseId,
        string $description,
        ?string $supplier,
        float $salePrice,
        ?string $observation
    ): bool {
        $stmt = $this->db->prepare("
        UPDATE compras_caso
        SET
            descripcion = :descripcion,
            proveedor = :proveedor,
            precio_unitario = :precio_unitario,
            subtotal = ROUND(cantidad * :precio_subtotal, 2),
            observacion = :observacion
        WHERE id = :id
          AND caso_id = :caso_id
    ");

        $precio = round($salePrice, 2);

        return $stmt->execute([
            ':descripcion' => $description,
            ':proveedor' => $supplier,
            ':precio_unitario' => $precio,
            ':precio_subtotal' => $precio,
            ':observacion' => $observation,
            ':id' => $id,
            ':caso_id' => $caseId
        ]);
    }

    public function deleteForCase(int $id, int $caseId): bool
    {
        $stmt = $this->db->prepare("
        DELETE FROM compras_caso
        WHERE id = :id
          AND caso_id = :caso_id
    ");

        return $stmt->execute([
            ':id' => $id,
            ':caso_id' => $caseId
        ]);
    }

    public function hasFinancing(int $purchaseId): bool
    {
        $stmt = $this->db->prepare("
        SELECT COUNT(*)
        FROM financiacion_compras_caso
        WHERE compra_id = :compra_id
    ");

        $stmt->execute([
            ':compra_id' => $purchaseId
        ]);

        return (int) $stmt->fetchColumn() > 0;
    }
}
