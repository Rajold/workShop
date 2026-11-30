<?php

declare(strict_types=1);

class MovimientoCreditoCliente extends BaseModel
{
    /**
     * Registrar un movimiento de crédito de un cliente.
     *
     * Tipos permitidos: generado: aumenta el saldo a favor aplicado: disminuye el saldo a favor.
     */
    public function registrar(
        int $clienteId,
        int $casoId,
        string $tipo,
        float $monto,
        int $usuarioId,
        ?string $descripcion = null,
        ?string $tokenOperacion = null
    ): int {
        if ($clienteId <= 0 || $casoId <= 0 || $usuarioId <= 0) {
            throw new InvalidArgumentException(
                'Los identificadores del movimiento no son válidos.'
            );
        }

        if (!in_array($tipo, ['generado', 'aplicado'], true)) {
            throw new InvalidArgumentException(
                'El tipo de movimiento de crédito no es válido.'
            );
        }

        if (!is_finite($monto) || $monto <= 0) {
            throw new InvalidArgumentException(
                'El monto debe ser mayor que cero.'
            );
        }

        if ($descripcion !== null) {
            $descripcion = trim($descripcion);

            if (mb_strlen($descripcion) > 255) {
                throw new InvalidArgumentException(
                    'La descripción no puede superar 255 caracteres.'
                );
            }
        }

        $sql = "
    INSERT INTO movimientos_credito_clientes (
        cliente_id,
        caso_id,
        tipo,
        monto,
        descripcion,
        registrado_por,
        token_operacion
    ) VALUES (
        :cliente_id,
        :caso_id,
        :tipo,
        :monto,
        :descripcion,
        :registrado_por,
        :token_operacion
    )
";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            ':cliente_id' => $clienteId,
            ':caso_id' => $casoId,
            ':tipo' => $tipo,
            ':monto' => number_format($monto, 2, '.', ''),
            ':descripcion' => $descripcion,
            ':registrado_por' => $usuarioId,
            ':token_operacion' => $tokenOperacion
        ]);

        return (int) $this->db->lastInsertId();
    }

    /**
     * Consultar el saldo disponible de un cliente.
     *
     * Créditos generados - créditos aplicados.
     */
    public function obtenerSaldo(int $clienteId): float
    {
        $sql = "
            SELECT COALESCE(
                SUM(
                    CASE
                        WHEN tipo = 'generado' THEN monto
                        WHEN tipo = 'aplicado' THEN -monto
                        ELSE 0
                    END
                ),
                0
            )
            FROM movimientos_credito_clientes
            WHERE cliente_id = :cliente_id
        ";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            ':cliente_id' => $clienteId
        ]);

        return (float) $stmt->fetchColumn();
    }

    /**
     * Consultar el historial de crédito de un cliente.
     */
    public function obtenerHistorial(int $clienteId): array
    {
        $sql = "
            SELECT
                mc.*,
                c.fecha_ingreso,
                c.fecha_cierre,
                v.placa,
                u.nombre AS usuario_nombre
            FROM movimientos_credito_clientes mc
            INNER JOIN casos c
                ON c.id = mc.caso_id
            INNER JOIN vehiculos v
                ON v.id = c.vehiculo_id
            INNER JOIN usuarios u
                ON u.id = mc.registrado_por
            WHERE mc.cliente_id = :cliente_id
            ORDER BY mc.fecha DESC, mc.id DESC
        ";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            ':cliente_id' => $clienteId
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
