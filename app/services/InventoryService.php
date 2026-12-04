<?php

declare(strict_types=1);

require_once __DIR__ . '/../models/Part.php';
require_once __DIR__ . '/../models/CasePart.php';

class InventoryService
{
    private PDO $db;

    private Part $partModel;

    private CasePart $casePartModel;

    public function __construct(PDO $pdo)
    {
        $this->db = $pdo;
        $this->partModel = new Part($pdo);
        $this->casePartModel = new CasePart($pdo);
    }

    public function confirmCart(
        int $caseId,
        int $vehId,
        int $userId,
        int $pendingId = 0
    ): void {
        $cart = $_SESSION['case_cart'][$caseId] ?? [];

        if (empty($cart)) {
            throw new Exception('No hay artículos en el carrito.');
        }

        $this->db->beginTransaction();

        try {

            foreach ($cart as $item) {

                $part = $this->partModel->findById($item['part_id']);

                if (!$part) {
                    throw new Exception(
                        "No existe el artículo {$item['nombre']}."
                    );
                }

                if ($part['stock_actual'] < $item['cantidad']) {
                    throw new Exception(
                        "Stock insuficiente para {$item['nombre']}."
                    );
                }

                $nuevoStock = $part['stock_actual'] - $item['cantidad'];

                if (!$this->partModel->updateStock(
                    $part['id'],
                    $nuevoStock
                )) {
                    throw new Exception(
                        "No fue posible actualizar el stock."
                    );
                }

                if (!$this->partModel->registerMovement([

                    'parte_id'         => $part['id'],
                    'usuario_id'       => $userId,
                    'caso_id'          => $caseId,
                    'tipo'             => 'consumo',
                    'motivo'           => 'Consumo durante reparación',
                    'cantidad'         => $item['cantidad'],
                    'stock_resultante' => $nuevoStock,
                    'costo_unitario'   => $part['costo'],
                    'observacion'      => 'Aplicado desde WorkShop'

                ])) {

                    throw new Exception(
                        "No fue posible registrar el movimiento."
                    );
                }

                $this->casePartModel->add([

                    'caso_id'         => $caseId,

                    'parte_id'        => $part['id'],

                    'usuario_id'      => $userId,

                    'cantidad'        => $item['cantidad'],

                    'costo_unitario'  => $part['costo'],

                    'precio_unitario' => $item['precio_venta'],

                    'subtotal'        => $item['precio_venta'] * $item['cantidad']

                ]);
            }

            if ($pendingId > 0) {

                $pendingModel = new Pending($this->db);

                if (!$pendingModel->resolve(
                    $pendingId,
                    $caseId
                )) {

                    throw new Exception(
                        'No fue posible resolver el pendiente.'
                    );
                }
            }
            $this->db->commit();

            $this->clearCart($caseId);
        } catch (Throwable $e) {

            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $e;
        }
    }


    
public function addSinglePartToCase(
    int $caseId,
    int $partId,
    float $quantity,
    float $salePrice,
    int $userId
): void {
    if ($caseId <= 0 || $partId <= 0 || $userId <= 0) {
        throw new Exception('Datos inválidos para agregar el repuesto.');
    }

    if (!is_finite($quantity) || $quantity <= 0) {
        throw new Exception('La cantidad debe ser mayor que cero.');
    }

    if (!is_finite($salePrice) || $salePrice < 0) {
        throw new Exception('El precio de venta no puede ser negativo.');
    }

    $this->db->beginTransaction();

    try {
        $caseModel = new RepairCase($this->db);
        $case = $caseModel->findById($caseId);

        if (!$case) {
            throw new Exception('El caso de reparación no existe.');
        }

        if (strtolower((string)$case['estado']) !== 'abierto') {
            throw new Exception(
                'No se pueden agregar repuestos a un caso cerrado.'
            );
        }

        $part = $this->partModel->findById($partId);

        $stmt = $this->db->prepare("
    SELECT *
    FROM partes
    WHERE id = ?
    FOR UPDATE
");

$stmt->execute([$partId]);
$part = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$part) {
    throw new Exception('El repuesto seleccionado no existe.');
}

        if ((float)$part['stock_actual'] < $quantity) {
            throw new Exception(
                'Stock insuficiente para ' . $part['nombre'] . '.'
            );
        }

        $newStock = (float)$part['stock_actual'] - $quantity;

        if (!$this->partModel->updateStock($partId, $newStock)) {
            throw new Exception('No fue posible actualizar el inventario.');
        }

        if (!$this->partModel->registerMovement([
            'parte_id'         => $partId,
            'usuario_id'       => $userId,
            'caso_id'          => $caseId,
            'tipo'             => 'consumo',
            'motivo'           => 'Consumo durante reparación',
            'cantidad'         => $quantity,
            'stock_resultante' => $newStock,
            'costo_unitario'   => (float)$part['costo'],
            'observacion'      => 'Agregado desde repuestos compatibles'
        ])) {
            throw new Exception('No fue posible registrar el movimiento.');
        }

        if (!$this->casePartModel->add([
            'caso_id'         => $caseId,
            'parte_id'        => $partId,
            'usuario_id'      => $userId,
            'cantidad'        => $quantity,
            'costo_unitario'  => (float)$part['costo'],
            'precio_unitario' => $salePrice,
            'subtotal'        => $salePrice * $quantity
        ])) {
            throw new Exception('No fue posible asociar el repuesto al caso.');
        }

        $this->db->commit();
    } catch (Throwable $e) {
        if ($this->db->inTransaction()) {
            $this->db->rollBack();
        }

        throw $e;
    }
}

    
    /**
     * Modifica cantidad y precio de venta de un repuesto asociado a un caso.
     * Ajusta el inventario y registra el movimiento compensatorio.
     */
    public function updateCasePart(
        int $casePartId,
        int $caseId,
        float $newQuantity,
        float $newSalePrice,
        int $userId
    ): void {
        if ($casePartId <= 0 || $caseId <= 0 || $userId <= 0) {
            throw new Exception('Datos inválidos para editar el repuesto.');
        }

        if (!is_finite($newQuantity) || !is_finite($newSalePrice)) {
            throw new Exception('Los valores ingresados no son válidos.');
        }

        $newQuantity = round($newQuantity, 2);
        $newSalePrice = round($newSalePrice, 2);

        if ($newQuantity <= 0) {
            throw new Exception('La cantidad debe ser mayor que cero.');
        }

        if ($newSalePrice < 0) {
            throw new Exception('El precio de venta no puede ser negativo.');
        }

        $this->db->beginTransaction();

        try {
            // Bloquear el caso y comprobar que siga abierto.
            $stmt = $this->db->prepare("
                SELECT id, estado
                FROM casos
                WHERE id = :id
                FOR UPDATE
            ");
            $stmt->execute([':id' => $caseId]);
            $case = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$case) {
                throw new Exception('El caso de reparación no existe.');
            }

            if (strtolower((string)$case['estado']) !== 'abierto') {
                throw new Exception(
                    'No se pueden modificar repuestos de un caso cerrado.'
                );
            }

            // Bloquear el repuesto asociado al caso.
            $stmt = $this->db->prepare("
                SELECT *
                FROM caso_repuestos
                WHERE id = :id AND caso_id = :caso_id
                FOR UPDATE
            ");
            $stmt->execute([
                ':id' => $casePartId,
                ':caso_id' => $caseId
            ]);
            $casePart = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$casePart) {
                throw new Exception(
                    'El repuesto no está asociado a este caso.'
                );
            }

            $partId = (int)$casePart['parte_id'];
            $oldQuantity = round((float)$casePart['cantidad'], 2);
            $historicalCost = (float)$casePart['costo_unitario'];

            // Bloquear el registro de inventario.
            $stmt = $this->db->prepare("
                SELECT *
                FROM partes
                WHERE id = :id
                FOR UPDATE
            ");
            $stmt->execute([':id' => $partId]);
            $part = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$part) {
                throw new Exception('El repuesto no existe en el inventario.');
            }

            $currentStock = round((float)$part['stock_actual'], 2);
            $difference = round($newQuantity - $oldQuantity, 2);

            if ($difference > 0) {
                // Se necesita consumir más inventario.
                if ($currentStock < $difference) {
                    throw new Exception(
                        'Stock insuficiente. Disponible: ' . $currentStock
                    );
                }

                $newStock = round($currentStock - $difference, 2);
                $movementType = 'ajuste_salida';
                $movementReason = 'Aumento de consumo en caso #' . $caseId;
                $movementQuantity = $difference;

            } elseif ($difference < 0) {
                // Se devuelve al inventario la cantidad reducida.
                $movementQuantity = abs($difference);
                $newStock = round($currentStock + $movementQuantity, 2);
                $movementType = 'ajuste_entrada';
                $movementReason = 'Reducción de consumo en caso #' . $caseId;

            } else {
                // Solo cambia el precio de venta.
                $newStock = $currentStock;
                $movementType = null;
                $movementReason = null;
                $movementQuantity = 0;
            }

            if ($difference != 0.0) {
                if (!$this->partModel->updateStock($partId, $newStock)) {
                    throw new Exception(
                        'No fue posible actualizar el inventario.'
                    );
                }

                if (!$this->partModel->registerMovement([
                    'parte_id' => $partId,
                    'usuario_id' => $userId,
                    'caso_id' => $caseId,
                    'tipo' => $movementType,
                    'motivo' => $movementReason,
                    'cantidad' => $movementQuantity,
                    'stock_resultante' => $newStock,
                    'costo_unitario' => $historicalCost,
                    'observacion' => 'Edición del registro de caso_repuestos #' .
                        $casePartId
                ])) {
                    throw new Exception(
                        'No fue posible registrar el ajuste de inventario.'
                    );
                }
            }

            if (!$this->casePartModel->updateForCase(
                $casePartId,
                $caseId,
                $newQuantity,
                $newSalePrice
            )) {
                throw new Exception(
                    'No fue posible actualizar el repuesto del caso.'
                );
            }

            $this->db->commit();

        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $e;
        }
    }

    /**
     * Elimina un repuesto de un caso y devuelve su cantidad al inventario.
     */
    public function deleteCasePart(
        int $casePartId,
        int $caseId,
        int $userId
    ): void {
        if ($casePartId <= 0 || $caseId <= 0 || $userId <= 0) {
            throw new Exception('Datos inválidos para eliminar el repuesto.');
        }

        $this->db->beginTransaction();

        try {
            // Bloquear el caso y comprobar que siga abierto.
            $stmt = $this->db->prepare("
                SELECT id, estado
                FROM casos
                WHERE id = :id
                FOR UPDATE
            ");
            $stmt->execute([':id' => $caseId]);
            $case = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$case) {
                throw new Exception('El caso de reparación no existe.');
            }

            if (strtolower((string)$case['estado']) !== 'abierto') {
                throw new Exception(
                    'No se pueden eliminar repuestos de un caso cerrado.'
                );
            }

            // Bloquear el registro asociado al caso.
            $stmt = $this->db->prepare("
                SELECT *
                FROM caso_repuestos
                WHERE id = :id AND caso_id = :caso_id
                FOR UPDATE
            ");
            $stmt->execute([
                ':id' => $casePartId,
                ':caso_id' => $caseId
            ]);
            $casePart = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$casePart) {
                throw new Exception(
                    'El repuesto no está asociado a este caso.'
                );
            }

            $partId = (int)$casePart['parte_id'];
            $quantity = round((float)$casePart['cantidad'], 2);
            $historicalCost = (float)$casePart['costo_unitario'];

            // Bloquear el registro de inventario.
            $stmt = $this->db->prepare("
                SELECT *
                FROM partes
                WHERE id = :id
                FOR UPDATE
            ");
            $stmt->execute([':id' => $partId]);
            $part = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$part) {
                throw new Exception('El repuesto no existe en el inventario.');
            }

            $newStock = round(
                (float)$part['stock_actual'] + $quantity,
                2
            );

            if (!$this->partModel->updateStock($partId, $newStock)) {
                throw new Exception(
                    'No fue posible devolver el repuesto al inventario.'
                );
            }

            if (!$this->partModel->registerMovement([
                'parte_id' => $partId,
                'usuario_id' => $userId,
                'caso_id' => $caseId,
                'tipo' => 'ajuste_entrada',
                'motivo' => 'Devolución por eliminación del caso #' . $caseId,
                'cantidad' => $quantity,
                'stock_resultante' => $newStock,
                'costo_unitario' => $historicalCost,
                'observacion' => 'Eliminación del registro de caso_repuestos #' .
                    $casePartId
            ])) {
                throw new Exception(
                    'No fue posible registrar la devolución al inventario.'
                );
            }

            if (!$this->casePartModel->deleteForCase(
                $casePartId,
                $caseId
            )) {
                throw new Exception(
                    'No fue posible eliminar el repuesto del caso.'
                );
            }

            $this->db->commit();

        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $e;
        }
    }
private function clearCart(int $caseId): void
    {
        unset($_SESSION['case_cart'][$caseId]);
    }
}
