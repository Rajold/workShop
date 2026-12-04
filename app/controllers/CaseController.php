<?php
require_once __DIR__ . '/../models/RepairCase.php';
require_once __DIR__ . '/../models/Avance.php';
require_once __DIR__ . '/../models/WorkSession.php';
require_once __DIR__ . '/../models/CasePurchase.php';
require_once __DIR__ . '/../models/MovimientoFinanciero.php';
require_once __DIR__ . '/../models/MovimientoCreditoCliente.php';

class CaseController
{
    private PDO $pdo;
    private RepairCase $caseModel;
    private Avance $avanceModel;
    private CasePurchase $casePurchaseModel;
    private MovimientoFinanciero $movimientoModel;
    private MovimientoCreditoCliente $creditoClienteModel;

    public function __construct(PDO $pdo)
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $this->pdo = $pdo;
        $this->caseModel = new RepairCase($pdo);
        $this->avanceModel = new Avance($pdo);
        $this->casePurchaseModel = new CasePurchase($pdo);
        $this->movimientoModel = new MovimientoFinanciero($pdo);
        $this->creditoClienteModel = new MovimientoCreditoCliente($pdo);
    }

    private function ensureLogged(): void
    {
        if (empty($_SESSION['user_id'])) {
            header('Location: index.php?controller=auth&action=login');
            exit;
        }
    }

    // Mostrar detalles del caso y formulario de avances
    // Mostrar detalles del caso, avances, pagos e historial
    public function ver(): void
    {
        $this->ensureLogged();

        if (empty($_GET['id'])) {
            echo "ID de caso no especificado";
            return;
        }

        $id = (int) $_GET['id'];

        $caso = $this->caseModel->findById($id);

        if (!$caso) {
            echo "Caso no encontrado";
            return;
        }

        $avances = $this->avanceModel->getByCase($id);

        $historial = $this->caseModel->getHistoryByVehicleId(
            (int) $caso['vehiculo_id']
        );

        // Cuentas activas para recibir abonos
        $cuentasPago = $this->movimientoModel->cuentas();

        // Historial de pagos de esta reparación
        $stmt = $this->pdo->prepare("
        SELECT
            p.id,
            p.monto,
            p.fecha_pago,
            p.observacion,
            c.nombre AS cuenta_nombre,
            u.nombre AS usuario_nombre
        FROM pagos_casos p
        INNER JOIN cuentas_financieras c
            ON c.id = p.cuenta_id
        INNER JOIN usuarios u
            ON u.id = p.registrado_por
        WHERE p.caso_id = :caso_id
        ORDER BY p.fecha_pago DESC, p.id DESC
    ");

        $stmt->execute([':caso_id' => $id]);

        $pagos = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Total abonado
        $totalPagado = 0.0;

        foreach ($pagos as $pago) {
            $totalPagado += (float) $pago['monto'];
        }

        // Valor neto y saldo pendiente
        $valorNeto = null;
        $saldoPendiente = null;

        if ($caso['estado'] === 'cerrado') {
            $valorNeto =
                (float) $caso['precio_cobrado']
                - (float) $caso['descuento'];

            $saldoPendiente = $valorNeto - $totalPagado;
        }

        // Token para evitar que un mismo envío se procese dos veces
        $tokenPago = bin2hex(random_bytes(16));

        require __DIR__ . '/../views/casos/ver.php';
    }


    // Guardar nuevo avance
    public function add(): void
    {
        $this->ensureLogged();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $caso_id = (int)$_POST['caso_id'];
            $descripcion = trim($_POST['descripcion']);

            $this->avanceModel->add($caso_id, $_SESSION['user_id'], $descripcion);

            header('Location: index.php?controller=case&action=ver&id=' . $caso_id);
            exit;
        }

        echo "Error al procesar el avance";
    }

    //  Cerrar caso
    public function cerrar(): void
    {
        $this->ensureLogged();

        if (
            $_SERVER['REQUEST_METHOD'] !== 'POST' ||
            empty($_POST['caso_id'])
        ) {
            echo "<div class='alert alert-danger'>Solicitud inválida.</div>";
            return;
        }

        $caseId = (int) $_POST['caso_id'];
        $mechanicId = (int) ($_SESSION['user_id'] ?? 0);

        $precioCobrado = (int) ($_POST['precio_cobrado'] ?? 0);
        $descuento = (int) ($_POST['descuento'] ?? 0);

        // 1. Validar datos económicos
        if ($caseId <= 0 || $mechanicId <= 0) {
            echo "<div class='alert alert-danger'>El caso o el usuario no son válidos.</div>";
            return;
        }

        if ($precioCobrado < 0) {
            echo "<div class='alert alert-danger'>El precio cobrado no puede ser negativo.</div>";
            return;
        }

        if ($descuento < 0 || $descuento > $precioCobrado) {
            echo "<div class='alert alert-danger'>El descuento no es válido.</div>";
            return;
        }

        try {
            $this->pdo->beginTransaction();

            // 2. Obtener el vehículo y comprobar que el caso siga abierto
            $stmt = $this->pdo->prepare("
           
SELECT
    c.vehiculo_id,
    v.cliente_id
FROM casos c
INNER JOIN vehiculos v
    ON v.id = c.vehiculo_id
WHERE c.id = :id
  AND c.estado = 'abierto'
LIMIT 1
FOR UPDATE

        ");

            $stmt->execute([
                ':id' => $caseId
            ]);

            $resultado = $stmt->fetch(PDO::FETCH_ASSOC);

            if (
                !$resultado ||
                empty($resultado['vehiculo_id']) ||
                (int) $resultado['vehiculo_id'] <= 0
            ) {
                $this->pdo->rollBack();

                echo "<div class='alert alert-danger'>
                El caso no existe, ya está cerrado o no tiene un vehículo válido asociado.
            </div>";
                return;
            }

            $vehiculoId = (int) $resultado['vehiculo_id'];

            $clienteId = !empty($resultado['cliente_id'])
                ? (int) $resultado['cliente_id']
                : null;

            // 3. Calcular el costo de los repuestos del inventario
            $stmt = $this->pdo->prepare("
            SELECT COALESCE(
                SUM(cantidad * costo_unitario),
                0
            )
            FROM caso_repuestos
            WHERE caso_id = :caso_id
        ");

            $stmt->execute([
                ':caso_id' => $caseId
            ]);

            $costoRepuestosInventario = (float) $stmt->fetchColumn();

            // 4. Calcular el costo de las compras directas del caso
            $stmt = $this->pdo->prepare("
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

            $costoComprasDirectas = (float) $stmt->fetchColumn();

            // 5. Calcular el costo total de los repuestos
            $costoTotalRepuestos =
                $costoRepuestosInventario +
                $costoComprasDirectas;

            // 6. Calcular el ingreso neto y la utilidad bruta
            $ingresoReal = $precioCobrado - $descuento;

            // Comprobar que los anticipos no superen el valor neto
            $stmt = $this->pdo->prepare("
    SELECT COALESCE(SUM(monto), 0)
    FROM pagos_casos
    WHERE caso_id = :caso_id
");

            $stmt->execute([':caso_id' => $caseId]);

            $totalAbonado = (float) $stmt->fetchColumn();

            // 7. Calcular el excedente de los anticipos
            $excedente = max(0, round($totalAbonado - $ingresoReal, 2));

            $devolucion = 0.0;
            $creditoGenerado = 0.0;

            // Los vehículos históricos sin cliente conservan la validación anterior.
            if ($clienteId === null && $excedente > 0) {
                throw new RuntimeException(
                    'No se puede cerrar la reparación: los anticipos recibidos '
                        . 'superan el valor neto que se va a cobrar.'
                );
            }

            // Para vehículos asociados a clientes, exigir distribución del excedente.
            if ($clienteId !== null && $excedente > 0) {
                $devolucion = round(
                    (float) ($_POST['devolucion_excedente'] ?? 0),
                    2
                );

                $creditoGenerado = round(
                    (float) ($_POST['credito_excedente'] ?? 0),
                    2
                );

                if (
                    $devolucion < 0 ||
                    $creditoGenerado < 0 ||
                    !is_finite($devolucion) ||
                    !is_finite($creditoGenerado)
                ) {
                    throw new RuntimeException(
                        'Los valores de devolución y crédito no son válidos.'
                    );
                }

                if (
                    abs(($devolucion + $creditoGenerado) - $excedente) > 0.01
                ) {
                    throw new RuntimeException(
                        'La devolución y el crédito deben sumar exactamente el excedente de los anticipos.'
                    );
                }
            }

            $utilidad = $ingresoReal - $costoTotalRepuestos;

            // 7. Cerrar el caso y guardar los valores económicos
            $stmt = $this->pdo->prepare("
            UPDATE casos
            SET
                estado = 'cerrado',
                precio_cobrado = :precio,
                descuento = :descuento,
                utilidad = :utilidad,
                fecha_cierre = NOW(),
                cerrado_por = :cerrado_por
            WHERE id = :id
              AND estado = 'abierto'
        ");

            $stmt->execute([
                ':precio' => $precioCobrado,
                ':descuento' => $descuento,
                ':utilidad' => $utilidad,
                ':cerrado_por' => $mechanicId,
                ':id' => $caseId
            ]);

            if ($stmt->rowCount() !== 1) {
                throw new RuntimeException(
                    'No se pudo cerrar el caso. Verifica si ya fue cerrado.'
                );
            }

            // 8. Registrar la devolución del excedente, si corresponde
            if ($devolucion > 0) {
                $cuentaDevolucionId = (int) (
                    $_POST['cuenta_devolucion_id'] ?? 0
                );

                if ($cuentaDevolucionId <= 0) {
                    throw new RuntimeException(
                        'Debes seleccionar una cuenta para registrar la devolución.'
                    );
                }

                $this->movimientoModel->registrar(
                    $cuentaDevolucionId,
                    'egreso',
                    'salida',
                    $devolucion,
                    'Devolución de excedente del caso #' . $caseId,
                    $mechanicId,
                    $caseId,
                    'Caso #' . $caseId,
                    null,
                    'DEVOLUCION-EXCEDENTE-CASO-' . $caseId
                );
            }

            // 9. Registrar el crédito generado para el cliente
            if ($creditoGenerado > 0) {
                if ($clienteId === null) {
                    throw new RuntimeException(
                        'No se puede generar crédito para un vehículo sin cliente asociado.'
                    );
                }

                // Bloquear al cliente para sincronizar generación y aplicación de crédito
                $stmtCliente = $this->pdo->prepare("
    SELECT id
    FROM clientes
    WHERE id = :cliente_id
    FOR UPDATE
");

                $stmtCliente->execute([
                    ':cliente_id' => $clienteId
                ]);

                if (!$stmtCliente->fetchColumn()) {
                    throw new RuntimeException(
                        'No se encontró el cliente asociado al vehículo.'
                    );
                }

                $this->creditoClienteModel->registrar(
                    $clienteId,
                    $caseId,
                    'generado',
                    $creditoGenerado,
                    $mechanicId,
                    'Crédito generado por excedente del caso #' . $caseId
                );
            }

            // 8. Finalizar la sesión de trabajo activa, si existe
            $workSession = new WorkSession($this->pdo);

            $active = $workSession->getActiveByCaseAndMechanic(
                $caseId,
                $mechanicId
            );

            if ($active) {
                $workSession->end((int) $active['id']);
            }

            // 9. Registrar el avance automático del cierre
            $this->avanceModel->add(
                $caseId,
                $mechanicId,
                'Caso cerrado por el mecánico.',
                'Mano de obra',
                0
            );

            // 10. Confirmar todos los cambios
            $this->pdo->commit();

            // 11. Volver a la pantalla del caso
            header(
                'Location: index.php?controller=mechanic&action=viewCase&case_id='
                    . $caseId
                    . '&veh_id='
                    . $vehiculoId
            );

            exit;
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            error_log(
                'Error al cerrar el caso #' . $caseId . ': ' . $e->getMessage()
            );

            echo "<div class='alert alert-danger'>
            Ocurrió un error al cerrar el caso. Revisa el registro de errores del servidor.
        </div>";
        }
    }

    // 🔓 Reabrir un caso cerrado
    public function reabrir(): void
    {
        $this->ensureLogged();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $_SESSION['error_message'] = 'Solicitud inválida.';
            header('Location: index.php');
            exit;
        }

        $caseId = (int)($_POST['caso_id'] ?? 0);
        $mechanicId = (int)$_SESSION['user_id'];

        $motivo = trim($_POST['motivo'] ?? '');
        $comentario = trim($_POST['comentario'] ?? '');

        if ($caseId <= 0) {
            $_SESSION['error_message'] = 'Caso no válido.';
            header('Location: index.php');
            exit;
        }

        if ($motivo === '') {
            $_SESSION['error_message'] = 'Debe indicar el motivo de la reapertura.';
            header(
                "Location: index.php?controller=mechanic&action=viewCase&case_id={$caseId}"
            );
            exit;
        }

        // Obtener el caso para conocer el vehículo
        $caso = $this->caseModel->findById($caseId);

        if (!$caso) {
            $_SESSION['error_message'] = 'El caso no existe.';
            header('Location: index.php');
            exit;
        }

        try {

            $this->caseModel->reabrir(
                $caseId,
                $mechanicId,
                $motivo,
                $comentario
            );

            $_SESSION['success_message'] =
                'El caso #' . $caseId . ' fue reabierto correctamente.';
        } catch (Throwable $e) {

            $_SESSION['error_message'] = $e->getMessage();
        }

        header(
            "Location: index.php?controller=mechanic" .
                "&action=viewCase" .
                "&veh_id={$caso['vehiculo_id']}" .
                "&case_id={$caseId}"
        );

        exit;
    }

    // 🆕 Crear un nuevo caso desde uno cerrado
    public function nuevoDesdeExistente(): void
    {
        $this->ensureLogged();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {

            $vehiculo_id = (int)($_POST['vehiculo_id'] ?? 0);
            $referencia_anterior = (int)($_POST['referencia_anterior'] ?? 0);
            $tipo_ingreso = $_POST['tipo_ingreso'] ?? '';
            $motivo_ingreso = trim($_POST['motivo_ingreso'] ?? '');
            $observaciones = trim($_POST['observaciones'] ?? '');

            $mecanico_id = (int)$_SESSION['user_id'];

            // Validaciones básicas
            if (!$vehiculo_id || !$referencia_anterior || !$motivo_ingreso) {

                $_SESSION['error_message'] = "Debe indicar el motivo del nuevo ingreso.";

                header(
                    "Location: index.php?controller=mechanic&action=viewCase" .
                        "&veh_id={$vehiculo_id}&case_id={$referencia_anterior}"
                );

                exit;
            }

            // 1️⃣ Verificar si el vehículo ya tiene un caso abierto
            $stmt = $this->pdo->prepare("
            SELECT COUNT(*)
            FROM casos
            WHERE vehiculo_id = :vehiculo_id
            AND estado = 'abierto'
        ");

            $stmt->execute([
                'vehiculo_id' => $vehiculo_id
            ]);

            $abiertos = (int)$stmt->fetchColumn();

            if ($abiertos > 0) {

                $_SESSION['error_message'] =
                    "El vehículo ya tiene un caso abierto. Debe cerrarse antes de crear uno nuevo.";

                header(
                    "Location: index.php?controller=mechanic&action=viewCase" .
                        "&veh_id={$vehiculo_id}&case_id={$referencia_anterior}"
                );

                exit;
            }

            // 2️⃣ Obtener información del caso anterior
            $stmt = $this->pdo->prepare("
            SELECT causa, diagnostico, observaciones
            FROM casos
            WHERE id = :id
        ");

            $stmt->execute([
                'id' => $referencia_anterior
            ]);

            $anterior = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$anterior) {

                $_SESSION['error_message'] = "El caso anterior no existe.";

                header(
                    "Location: index.php?controller=mechanic&action=viewCase" .
                        "&veh_id={$vehiculo_id}&case_id={$referencia_anterior}"
                );

                exit;
            }

            /*
         * 3️⃣ Determinar si el nuevo caso continúa el anterior
         *
         * Si es una falla diferente, el nuevo caso es independiente.
         * Si es una continuación, conservamos la referencia mediante
         * las observaciones del nuevo caso.
         */

            if ($tipo_ingreso === 'relacionado') {

                $observacionesCaso = "Continuación del caso #{$referencia_anterior}";

                if ($observaciones !== '') {
                    $observacionesCaso .= ". " . $observaciones;
                }
            } else {

                $observacionesCaso = $observaciones;
            }

            // 4️⃣ Crear el nuevo caso
            $stmt = $this->pdo->prepare("
    INSERT INTO casos
    (
        vehiculo_id,
        mecanico_id,
        causa,
        diagnostico,
        observaciones,
        estado,
        fecha_ingreso,
        hora_ingreso
    )
    VALUES
    (
        :vehiculo_id,
        :mecanico_id,
        :causa,
        :diagnostico,
        :observaciones,
        'abierto',
        CURDATE(),
        CURTIME()
    )
");


            $stmt->execute([
                'vehiculo_id' => $vehiculo_id,
                'mecanico_id' => $mecanico_id,
                'causa' => $motivo_ingreso,
                'diagnostico' => '',
                'observaciones' => $observacionesCaso
            ]);

            $nuevoCasoId = (int)$this->pdo->lastInsertId();

            // 5️⃣ Registrar avance automático
            $descripcionAvance = "🆕 Caso creado";

            if ($tipo_ingreso === 'relacionado') {
                $descripcionAvance .=
                    " como continuación del caso anterior #{$referencia_anterior}";
            } else {
                $descripcionAvance .=
                    " por falla o servicio diferente";
            }

            $this->avanceModel->add(
                $nuevoCasoId,
                $mecanico_id,
                $descripcionAvance,
                'Mano de obra',
                0
            );

            // 6️⃣ Redirigir al nuevo caso
            header(
                "Location: index.php?controller=mechanic&action=viewCase" .
                    "&veh_id={$vehiculo_id}&case_id={$nuevoCasoId}"
            );

            exit;
        }

        echo "Solicitud inválida.";
    }


    public function registrarCompraDirecta(): void
    {
        $this->ensureLogged();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $_SESSION['error_message'] = 'Solicitud inválida.';
            header('Location: index.php');
            exit;
        }

        $caseId = (int)($_POST['caso_id'] ?? 0);

        $descripcion = trim($_POST['descripcion'] ?? '');
        $proveedor = trim($_POST['proveedor'] ?? '');
        $observacion = trim($_POST['observacion'] ?? '');

        $cantidad = (float)($_POST['cantidad'] ?? 0);
        $costoUnitario = (float)($_POST['costo_unitario'] ?? 0);
        $precioUnitario = (float)($_POST['precio_unitario'] ?? 0);

        $usuarioId = (int)$_SESSION['user_id'];

        if (
            $caseId <= 0 ||
            $descripcion === '' ||
            !is_finite($cantidad) ||
            !is_finite($costoUnitario) ||
            !is_finite($precioUnitario) ||
            $cantidad <= 0 ||
            $costoUnitario < 0 ||
            $precioUnitario < 0
        ) {
            $_SESSION['error_message'] =
                'Debe completar correctamente los datos de la compra.';

            header('Location: index.php');
            exit;
        }

        $vehiculoId = 0;

        try {

            /*
         * Las columnas cantidad y costo_unitario son DECIMAL(10,2).
         * Calculamos el costo con la misma precisión que se almacenará.
         */
            $cantidad = round($cantidad, 2);
            $costoUnitario = round($costoUnitario, 2);

            $costoTotal = round($cantidad * $costoUnitario, 2);

            /*
         * Obtener las fuentes de financiación enviadas por el formulario.
         */
            $financiacion = $_POST['financiacion'] ?? null;

            if (!is_array($financiacion) || empty($financiacion)) {
                throw new RuntimeException(
                    'Debe indicar cómo se financiará la compra.'
                );
            }

            /*
         * Validar y normalizar cada fuente.
         */
            $fuentes = [];
            $totalFinanciado = 0;

            foreach ($financiacion as $fila) {

                if (!is_array($fila)) {
                    throw new RuntimeException(
                        'Los datos de financiación no son válidos.'
                    );
                }

                $origen = trim($fila['origen'] ?? '');

                $montoTexto = trim((string)($fila['monto'] ?? ''));

                if (!is_numeric($montoTexto)) {
                    throw new RuntimeException(
                        'Debe indicar un monto válido para cada fuente.'
                    );
                }

                $monto = (float)$montoTexto;

                if (!is_finite($monto) || $monto <= 0) {
                    throw new RuntimeException(
                        'Todos los montos de financiación deben ser mayores que cero.'
                    );
                }

                $montoCentavos = (int)round($monto * 100);

                if ($montoCentavos <= 0) {
                    throw new RuntimeException(
                        'El monto de financiación es demasiado pequeño.'
                    );
                }

                if (!in_array(
                    $origen,
                    ['caja', 'banco', 'personal', 'credito'],
                    true
                )) {
                    throw new RuntimeException(
                        'La fuente de financiación seleccionada no es válida.'
                    );
                }

                $cuentaId = null;

                if ($origen === 'caja' || $origen === 'banco') {

                    $cuentaId = (int)($fila['cuenta_id'] ?? 0);

                    if ($cuentaId <= 0) {
                        throw new RuntimeException(
                            'Debe seleccionar una cuenta para Caja o Banco.'
                        );
                    }

                    /*
                 * Verificar que la cuenta corresponda al origen elegido.
                 */
                    $stmtCuenta = $this->pdo->prepare("
                    SELECT id
                    FROM cuentas_financieras
                    WHERE id = :id
                      AND tipo = :tipo
                      AND activa = 1
                ");

                    $stmtCuenta->execute([
                        ':id' => $cuentaId,
                        ':tipo' => $origen
                    ]);

                    if (!$stmtCuenta->fetchColumn()) {
                        throw new RuntimeException(
                            'La cuenta seleccionada no corresponde al medio de financiación.'
                        );
                    }
                }

                $totalFinanciado += $montoCentavos;

                $fuentes[] = [
                    'origen' => $origen,
                    'cuenta_id' => $cuentaId,
                    'monto_centavos' => $montoCentavos,
                    'observacion' => trim($fila['observacion'] ?? '')
                ];
            }

            /*
         * La suma de las fuentes debe coincidir exactamente
         * con el costo real de adquisición.
         */
            $costoCentavos = (int)round($costoTotal * 100);

            if ($totalFinanciado !== $costoCentavos) {
                throw new RuntimeException(
                    'La financiación debe sumar exactamente el costo de adquisición: $' .
                        number_format($costoTotal, 2, ',', '.')
                );
            }

            /*
         * Iniciar transacción.
         */
            $this->pdo->beginTransaction();

            /*
         * Bloquear el caso para impedir registrar compras
         * si fue cerrado mientras se procesaba la solicitud.
         */
            $stmtCaso = $this->pdo->prepare("
            SELECT id, vehiculo_id, estado
            FROM casos
            WHERE id = :id
            FOR UPDATE
        ");

            $stmtCaso->execute([
                ':id' => $caseId
            ]);

            $caso = $stmtCaso->fetch(PDO::FETCH_ASSOC);

            if (!$caso) {
                throw new RuntimeException('El caso no existe.');
            }

            $vehiculoId = (int)$caso['vehiculo_id'];

            if ($caso['estado'] !== 'abierto') {
                throw new RuntimeException(
                    'No se pueden registrar compras directas en un caso cerrado.'
                );
            }

            /*
         * Registrar la compra directa.
         */
            $compraId = $this->casePurchaseModel->add([
                'caso_id' => $caseId,
                'usuario_id' => $usuarioId,
                'descripcion' => $descripcion,
                'proveedor' => $proveedor,
                'cantidad' => $cantidad,
                'costo_unitario' => $costoUnitario,
                'precio_unitario' => $precioUnitario,
                'observacion' => $observacion
            ]);

            /*
         * Preparar inserción de fuentes de financiación.
         */
            $stmtFinanciacion = $this->pdo->prepare("
            INSERT INTO financiacion_compras_caso
            (
                compra_id,
                origen,
                cuenta_id,
                movimiento_id,
                monto,
                usuario_id,
                fecha_registro,
                observacion
            )
            VALUES
            (
                :compra_id,
                :origen,
                :cuenta_id,
                :movimiento_id,
                :monto,
                :usuario_id,
                NOW(),
                :observacion
            )
        ");

            /*
         * Registrar cada fuente.
         */
            foreach ($fuentes as $fuente) {

                $movimientoId = null;

                /*
             * Caja y Banco representan dinero que sale realmente
             * de las cuentas del taller en el momento de la compra.
             */
                if (
                    $fuente['origen'] === 'caja' ||
                    $fuente['origen'] === 'banco'
                ) {

                    $monto = $fuente['monto_centavos'] / 100;

                    $movimientoId = $this->movimientoModel->registrar(
                        $fuente['cuenta_id'],
                        'egreso',
                        'salida',
                        $monto,
                        'Compra directa: ' . $descripcion,
                        $usuarioId,
                        $caseId,
                        'Caso #' . $caseId,
                        null,
                        'compra_caso:' . $compraId
                    );
                }

                /*
             * Personal y Crédito proveedor no generan egresos
             * en este momento. Se registra la obligación pendiente.
             */
                $stmtFinanciacion->execute([
                    ':compra_id' => $compraId,
                    ':origen' => $fuente['origen'],
                    ':cuenta_id' => $fuente['cuenta_id'],
                    ':movimiento_id' => $movimientoId,
                    ':monto' => $fuente['monto_centavos'] / 100,
                    ':usuario_id' => $usuarioId,
                    ':observacion' => $fuente['observacion'] !== ''
                        ? $fuente['observacion']
                        : null
                ]);
            }

            /*
         * Confirmar compra, financiación y movimientos juntos.
         */
            $this->pdo->commit();

            $_SESSION['success_message'] =
                'Compra directa y financiación registradas correctamente.';
        } catch (Throwable $e) {

            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            error_log(
                'Error registrando compra directa: ' . $e->getMessage()
            );

            $_SESSION['error_message'] =
                'No fue posible registrar la compra: ' . $e->getMessage();
        }

        /*
     * Regresar a la vista del caso.
     */
        if ($vehiculoId > 0) {

            header(
                'Location: index.php?controller=mechanic&action=viewCase' .
                    '&veh_id=' . $vehiculoId .
                    '&case_id=' . $caseId
            );
        } else {

            header('Location: index.php');
        }

        exit;
    }


    /**
     * Actualizar una compra directa asociada a un caso.
     * No modifica cantidad ni costo de adquisición.
     */
    public function updateCompraDirecta(): void
    {
        $this->ensureLogged();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $_SESSION['error_message'] = 'Solicitud inválida.';
            header('Location: index.php');
            exit;
        }

        $caseId = (int)($_POST['caso_id'] ?? 0);
        $compraId = (int)($_POST['compra_id'] ?? 0);
        $usuarioId = (int)($_SESSION['user_id'] ?? 0);

        $descripcion = trim($_POST['descripcion'] ?? '');
        $proveedor = trim($_POST['proveedor'] ?? '');
        $observacion = trim($_POST['observacion'] ?? '');

        $cantidadTexto = str_replace(
            ',',
            '.',
            trim($_POST['cantidad'] ?? '')
        );

        $costoTexto = str_replace(
            ',',
            '.',
            trim($_POST['costo_unitario'] ?? '')
        );

        $precioTexto = str_replace(
            ',',
            '.',
            trim($_POST['precio_unitario'] ?? '')
        );

        $vehiculoId = 0;

        try {
            /*
         * 1. Validar datos comerciales.
         */
            if (
                $caseId <= 0 ||
                $compraId <= 0 ||
                $usuarioId <= 0 ||
                $descripcion === '' ||
                mb_strlen($descripcion) > 255 ||
                mb_strlen($proveedor) > 255 ||
                mb_strlen($observacion) > 255 ||
                !preg_match('/^\d+(?:\.\d{1,2})?$/', $cantidadTexto) ||
                !preg_match('/^\d+(?:\.\d{1,2})?$/', $costoTexto) ||
                !preg_match('/^\d+(?:\.\d{1,2})?$/', $precioTexto)
            ) {
                throw new RuntimeException(
                    'Verifique los datos de la compra.'
                );
            }

            $cantidad = round((float)$cantidadTexto, 2);
            $costoUnitario = round((float)$costoTexto, 2);
            $precioUnitario = round((float)$precioTexto, 2);

            if (
                !is_finite($cantidad) ||
                !is_finite($costoUnitario) ||
                !is_finite($precioUnitario) ||
                $cantidad <= 0 ||
                $costoUnitario < 0 ||
                $precioUnitario < 0
            ) {
                throw new RuntimeException(
                    'La cantidad, el costo o el precio no son válidos.'
                );
            }

            $costoTotal = round($cantidad * $costoUnitario, 2);
            $costoCentavos = (int)round($costoTotal * 100);

            /*
         * 2. Validar nuevas fuentes de financiación.
         */
            $financiacion = $_POST['financiacion'] ?? null;

            if (!is_array($financiacion) || empty($financiacion)) {
                throw new RuntimeException(
                    'Debe indicar cómo se financiará la compra.'
                );
            }

            $fuentes = [];
            $totalFinanciado = 0;

            foreach ($financiacion as $fila) {
                if (!is_array($fila)) {
                    throw new RuntimeException(
                        'Los datos de financiación no son válidos.'
                    );
                }

                $origen = trim($fila['origen'] ?? '');

                $montoTexto = str_replace(
                    ',',
                    '.',
                    trim((string)($fila['monto'] ?? ''))
                );

                if (
                    !preg_match(
                        '/^\d+(?:\.\d{1,2})?$/',
                        $montoTexto
                    )
                ) {
                    throw new RuntimeException(
                        'El monto de financiación no tiene un formato válido.'
                    );
                }

                $montoCentavos = (int)round(
                    (float)$montoTexto * 100
                );

                if ($montoCentavos <= 0) {
                    throw new RuntimeException(
                        'Todos los montos deben ser mayores que cero.'
                    );
                }

                if (!in_array(
                    $origen,
                    ['caja', 'banco', 'personal', 'credito'],
                    true
                )) {
                    throw new RuntimeException(
                        'La fuente de financiación no es válida.'
                    );
                }

                $cuentaId = null;

                if ($origen === 'caja' || $origen === 'banco') {
                    $cuentaId = (int)($fila['cuenta_id'] ?? 0);

                    if ($cuentaId <= 0) {
                        throw new RuntimeException(
                            'Debe seleccionar una cuenta para Caja o Banco.'
                        );
                    }

                    $stmtCuenta = $this->pdo->prepare("
                    SELECT id
                    FROM cuentas_financieras
                    WHERE id = :id
                      AND tipo = :tipo
                      AND activa = 1
                ");

                    $stmtCuenta->execute([
                        ':id' => $cuentaId,
                        ':tipo' => $origen
                    ]);

                    if (!$stmtCuenta->fetchColumn()) {
                        throw new RuntimeException(
                            'La cuenta seleccionada no corresponde al origen indicado.'
                        );
                    }
                }

                $observacionFinanciacion = trim(
                    $fila['observacion'] ?? ''
                );

                if (mb_strlen($observacionFinanciacion) > 255) {
                    throw new RuntimeException(
                        'La observación de financiación supera 255 caracteres.'
                    );
                }

                $totalFinanciado += $montoCentavos;

                $fuentes[] = [
                    'origen' => $origen,
                    'cuenta_id' => $cuentaId,
                    'monto_centavos' => $montoCentavos,
                    'observacion' => $observacionFinanciacion
                ];
            }

            if ($totalFinanciado !== $costoCentavos) {
                throw new RuntimeException(
                    'La financiación debe sumar exactamente el costo de adquisición: $'
                        . number_format($costoTotal, 2, ',', '.')
                );
            }

            /*
         * 3. Iniciar transacción y bloquear el caso.
         */
            $this->pdo->beginTransaction();

            $stmtCaso = $this->pdo->prepare("
            SELECT id, vehiculo_id, mecanico_id, estado
            FROM casos
            WHERE id = :id
            FOR UPDATE
        ");

            $stmtCaso->execute([
                ':id' => $caseId
            ]);

            $caso = $stmtCaso->fetch(PDO::FETCH_ASSOC);

            if (!$caso) {
                throw new RuntimeException(
                    'El caso indicado no existe.'
                );
            }

            $vehiculoId = (int)$caso['vehiculo_id'];

            if ($caso['estado'] !== 'abierto') {
                throw new RuntimeException(
                    'No se pueden modificar compras de un caso cerrado.'
                );
            }

            $esAdmin = ($_SESSION['user_role'] ?? '') === 'admin';

            $esResponsable =
                (int)$caso['mecanico_id'] === $usuarioId;

            if (!$esAdmin && !$esResponsable) {
                throw new RuntimeException(
                    'No tiene permiso para modificar esta compra.'
                );
            }

            /*
         * 4. Bloquear y verificar la compra.
         */
            $stmtCompra = $this->pdo->prepare("
            SELECT id
            FROM compras_caso
            WHERE id = :id
              AND caso_id = :caso_id
            FOR UPDATE
        ");

            $stmtCompra->execute([
                ':id' => $compraId,
                ':caso_id' => $caseId
            ]);

            if (!$stmtCompra->fetchColumn()) {
                throw new RuntimeException(
                    'La compra no existe o no pertenece a este caso.'
                );
            }

            /*
         * 5. Bloquear financiación existente.
         */
            $stmtFinanciacionActual = $this->pdo->prepare("
            SELECT
                id,
                origen,
                cuenta_id,
                movimiento_id,
                monto,
                observacion
            FROM financiacion_compras_caso
            WHERE compra_id = :compra_id
            ORDER BY id ASC
            FOR UPDATE
        ");

            $stmtFinanciacionActual->execute([
                ':compra_id' => $compraId
            ]);

            $financiacionesActuales =
                $stmtFinanciacionActual->fetchAll(PDO::FETCH_ASSOC);

            /*
         * 6. Bloquear pagos históricos de las obligaciones.
         */
            $pagosPorFinanciacion = [];

            if (!empty($financiacionesActuales)) {
                $idsFinanciacion = array_map(
                    static fn($f) => (int)$f['id'],
                    $financiacionesActuales
                );

                $placeholders = [];
                $parametros = [];

                foreach ($idsFinanciacion as $i => $id) {
                    $placeholder = ':fin_' . $i;

                    $placeholders[] = $placeholder;
                    $parametros[$placeholder] = $id;
                }

                $sqlPagos = "
                SELECT
                    id,
                    financiacion_id,
                    monto
                FROM pagos_obligaciones_compras
                WHERE financiacion_id IN (
                    " . implode(',', $placeholders) . "
                )
                FOR UPDATE
            ";

                $stmtPagos = $this->pdo->prepare($sqlPagos);
                $stmtPagos->execute($parametros);

                $pagos = $stmtPagos->fetchAll(PDO::FETCH_ASSOC);

                foreach ($pagos as $pago) {
                    $finId = (int)$pago['financiacion_id'];

                    if (!isset($pagosPorFinanciacion[$finId])) {
                        $pagosPorFinanciacion[$finId] = 0;
                    }

                    $pagosPorFinanciacion[$finId] +=
                        (int)round((float)$pago['monto'] * 100);
                }
            }

            /*
         * 7. Comparar financiación anterior y nueva.
         *
         * La comparación se realiza por origen, cuenta y monto.
         * El orden de las filas no afecta el resultado.
         */
            $clavesActuales = [];
            $clavesNuevas = [];

            foreach ($financiacionesActuales as $f) {
                $clave =
                    $f['origen'] . '|'
                    . (int)($f['cuenta_id'] ?? 0) . '|'
                    . (int)round((float)$f['monto'] * 100);

                $clavesActuales[] = $clave;
            }

            foreach ($fuentes as $f) {
                $clave =
                    $f['origen'] . '|'
                    . (int)($f['cuenta_id'] ?? 0) . '|'
                    . $f['monto_centavos'];

                $clavesNuevas[] = $clave;
            }

            sort($clavesActuales, SORT_STRING);
            sort($clavesNuevas, SORT_STRING);

            $financiacionCambio =
                $clavesActuales !== $clavesNuevas;

            /*
         * 8. Si existen pagos, no permitir cambios
         * que alteren las obligaciones.
         */
            if ($financiacionCambio) {
                foreach ($financiacionesActuales as $f) {
                    $finId = (int)$f['id'];

                    $totalPagadoCentavos =
                        $pagosPorFinanciacion[$finId] ?? 0;

                    if ($totalPagadoCentavos > 0) {
                        throw new RuntimeException(
                            'No se puede modificar la financiación porque la obligación #'
                                . $finId
                                . ' tiene pagos registrados. '
                                . 'Los pagos históricos deben conservarse.'
                        );
                    }
                }
            }

            /*
         * 9. Actualizar datos comerciales de la compra.
         */
            $actualizado = $this->casePurchaseModel->updateCompleteForCase(
                $compraId,
                $caseId,
                [
                    'descripcion' => $descripcion,
                    'proveedor' => $proveedor !== ''
                        ? $proveedor
                        : null,
                    'cantidad' => $cantidad,
                    'costo_unitario' => $costoUnitario,
                    'precio_unitario' => $precioUnitario,
                    'observacion' => $observacion !== ''
                        ? $observacion
                        : null
                ]
            );

            if (!$actualizado) {
                throw new RuntimeException(
                    'No fue posible actualizar los datos comerciales de la compra.'
                );
            }

            /*
         * 10. Si la financiación no cambia, conservar
         * todos sus movimientos y registros.
         *
         * Solo se actualizan las observaciones.
         */
            if (!$financiacionCambio) {
                $filasPendientes = [];

                foreach ($financiacionesActuales as $f) {
                    $clave =
                        $f['origen'] . '|'
                        . (int)($f['cuenta_id'] ?? 0) . '|'
                        . (int)round((float)$f['monto'] * 100);

                    $filasPendientes[$clave][] = $f;
                }

                foreach ($fuentes as $fuente) {
                    $clave =
                        $fuente['origen'] . '|'
                        . (int)($fuente['cuenta_id'] ?? 0) . '|'
                        . $fuente['monto_centavos'];

                    if (empty($filasPendientes[$clave])) {
                        continue;
                    }

                    $registroActual = array_shift(
                        $filasPendientes[$clave]
                    );

                    $stmtObservacion = $this->pdo->prepare("
                    UPDATE financiacion_compras_caso
                    SET observacion = :observacion
                    WHERE id = :id
                ");

                    $stmtObservacion->execute([
                        ':observacion' =>
                        $fuente['observacion'] !== ''
                            ? $fuente['observacion']
                            : null,
                        ':id' => (int)$registroActual['id']
                    ]);
                }
            }

            /*
         * 11. Si la financiación cambia:
         *
         * - Revertir los egresos anteriores.
         * - Conservar intactos los movimientos históricos.
         * - Reemplazar los registros de financiación sin pagos.
         * - Registrar los nuevos egresos.
         */
            if ($financiacionCambio) {

                /*
             * Revertir egresos antiguos de Caja y Banco.
             */
                foreach ($financiacionesActuales as $f) {
                    $origenAnterior = $f['origen'];

                    if (
                        $origenAnterior !== 'caja' &&
                        $origenAnterior !== 'banco'
                    ) {
                        continue;
                    }

                    $movimientoAnteriorId =
                        (int)($f['movimiento_id'] ?? 0);

                    $cuentaAnteriorId =
                        (int)($f['cuenta_id'] ?? 0);

                    $montoAnteriorCentavos =
                        (int)round((float)$f['monto'] * 100);

                    if (
                        $movimientoAnteriorId <= 0 ||
                        $cuentaAnteriorId <= 0 ||
                        $montoAnteriorCentavos <= 0
                    ) {
                        throw new RuntimeException(
                            'La financiación anterior tiene datos contables incompletos. '
                                . 'No es posible efectuar la reversión.'
                        );
                    }

                    /*
                 * Comprobar el movimiento original.
                 */
                    $stmtMovimientoAnterior = $this->pdo->prepare("
                    SELECT
                        id,
                        cuenta_id,
                        tipo,
                        sentido,
                        monto
                    FROM movimientos_financieros
                    WHERE id = :id
                    FOR UPDATE
                ");

                    $stmtMovimientoAnterior->execute([
                        ':id' => $movimientoAnteriorId
                    ]);

                    $movimientoAnterior =
                        $stmtMovimientoAnterior->fetch(PDO::FETCH_ASSOC);

                    if (!$movimientoAnterior) {
                        throw new RuntimeException(
                            'No se encontró el movimiento financiero original.'
                        );
                    }

                    if (
                        (int)$movimientoAnterior['cuenta_id']
                        !== $cuentaAnteriorId ||
                        $movimientoAnterior['tipo'] !== 'egreso' ||
                        $movimientoAnterior['sentido'] !== 'salida' ||
                        (int)round(
                            (float)$movimientoAnterior['monto'] * 100
                        ) !== $montoAnteriorCentavos
                    ) {
                        throw new RuntimeException(
                            'El movimiento original no coincide con la financiación registrada. '
                                . 'Se canceló la actualización por seguridad contable.'
                        );
                    }

                    /*
                 * Reversión contable:
                 * ajuste + entrada en la cuenta original.
                 *
                 * El movimiento histórico no se modifica.
                 */
                    $this->movimientoModel->registrar(
                        $cuentaAnteriorId,
                        'ajuste',
                        'entrada',
                        $montoAnteriorCentavos / 100,
                        'Reversión de compra directa #' . $compraId
                            . ' - movimiento original #' . $movimientoAnteriorId,
                        $usuarioId,
                        $caseId,
                        'Caso #' . $caseId,
                        null,
                        'REV-COMPRA-' . $compraId
                            . '-FIN-' . (int)$f['id']
                            . '-MOV-' . $movimientoAnteriorId
                    );
                }

                /*
             * Eliminar registros de financiación anteriores.
             *
             * Solo se llega aquí si ninguna obligación tiene pagos.
             * Los movimientos financieros históricos permanecen.
             */
                $stmtEliminarFinanciacion = $this->pdo->prepare("
                DELETE FROM financiacion_compras_caso
                WHERE compra_id = :compra_id
            ");

                $stmtEliminarFinanciacion->execute([
                    ':compra_id' => $compraId
                ]);

                /*
             * 12. Registrar las nuevas fuentes de financiación.
             */
                $stmtInsertFinanciacion = $this->pdo->prepare("
                INSERT INTO financiacion_compras_caso
                (
                    compra_id,
                    origen,
                    cuenta_id,
                    movimiento_id,
                    monto,
                    usuario_id,
                    fecha_registro,
                    observacion
                )
                VALUES
                (
                    :compra_id,
                    :origen,
                    :cuenta_id,
                    NULL,
                    :monto,
                    :usuario_id,
                    NOW(),
                    :observacion
                )
            ");

                $stmtActualizarMovimiento = $this->pdo->prepare("
                UPDATE financiacion_compras_caso
                SET movimiento_id = :movimiento_id
                WHERE id = :id
            ");

                foreach ($fuentes as $indice => $fuente) {

                    /*
                 * Crear primero el registro de financiación.
                 */
                    $stmtInsertFinanciacion->execute([
                        ':compra_id' => $compraId,
                        ':origen' => $fuente['origen'],
                        ':cuenta_id' => $fuente['cuenta_id'],
                        ':monto' => number_format(
                            $fuente['monto_centavos'] / 100,
                            2,
                            '.',
                            ''
                        ),
                        ':usuario_id' => $usuarioId,
                        ':observacion' => $fuente['observacion'] !== ''
                            ? $fuente['observacion']
                            : null
                    ]);

                    $nuevaFinanciacionId =
                        (int)$this->pdo->lastInsertId();

                    /*
                 * Caja y Banco generan egresos.
                 */
                    if (
                        $fuente['origen'] === 'caja' ||
                        $fuente['origen'] === 'banco'
                    ) {
                        $referenciaNueva =
                            'COMPRA-CASO-' . $compraId
                            . '-FIN-' . $nuevaFinanciacionId;

                        $movimientoNuevoId =
                            $this->movimientoModel->registrar(
                                $fuente['cuenta_id'],
                                'egreso',
                                'salida',
                                $fuente['monto_centavos'] / 100,
                                'Compra directa: ' . $descripcion,
                                $usuarioId,
                                $caseId,
                                'Caso #' . $caseId,
                                null,
                                $referenciaNueva
                            );

                        /*
                     * Vincular el nuevo egreso a la financiación.
                     */
                        $stmtActualizarMovimiento->execute([
                            ':movimiento_id' => $movimientoNuevoId,
                            ':id' => $nuevaFinanciacionId
                        ]);
                    }

                    /*
                 * Personal y Crédito proveedor:
                 * no generan egreso al crear la obligación.
                 * Los pagos futuros se registran mediante
                 * pagarObligacionCompra().
                 */
                }
            }

            /*
         * 13. Confirmar transacción.
         */
            $this->pdo->commit();

            $_SESSION['success_message'] =
                'Compra directa y financiación actualizadas correctamente.';
        } catch (Throwable $e) {

            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            error_log(
                'Error actualizando compra directa #' . $compraId
                    . ': ' . $e->getMessage()
            );

            $_SESSION['error_message'] = $e->getMessage();
        }

        /*
     * 14. Volver al caso.
     */
        if ($vehiculoId > 0) {
            header(
                'Location: index.php?controller=mechanic&action=viewCase'
                    . '&veh_id=' . $vehiculoId
                    . '&case_id=' . $caseId
            );
        } else {
            header('Location: index.php');
        }

        exit;
    }


    /**
     * Eliminar una compra directa únicamente si no tiene financiación.
     */
    public function deleteCompraDirecta(): void
    {
        $this->ensureLogged();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $_SESSION['error_message'] = 'Solicitud inválida.';
            header('Location: index.php');
            exit;
        }

        $caseId = (int)($_POST['caso_id'] ?? 0);
        $compraId = (int)($_POST['compra_id'] ?? 0);

        $vehiculoId = 0;
        $mensajeError = 'No fue posible eliminar la compra.';

        try {
            if ($caseId <= 0 || $compraId <= 0) {
                throw new RuntimeException('Datos de compra inválidos.');
            }

            $this->pdo->beginTransaction();

            // Bloquear y verificar el caso.
            $stmt = $this->pdo->prepare("
                SELECT id, vehiculo_id, mecanico_id, estado
                FROM casos
                WHERE id = :id
                FOR UPDATE
            ");
            $stmt->execute([':id' => $caseId]);
            $caso = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$caso) {
                throw new RuntimeException('El caso indicado no existe.');
            }

            $vehiculoId = (int)$caso['vehiculo_id'];

            if ($caso['estado'] !== 'abierto') {
                throw new RuntimeException(
                    'No se pueden eliminar compras de un caso cerrado.'
                );
            }

            $esAdmin = ($_SESSION['user_role'] ?? '') === 'admin';
            $esResponsable =
                (int)$caso['mecanico_id'] ===
                (int)($_SESSION['user_id'] ?? 0);

            if (!$esAdmin && !$esResponsable) {
                throw new RuntimeException(
                    'No tiene permiso para eliminar esta compra.'
                );
            }

            // Bloquear la compra y comprobar que pertenece al caso.
            $stmt = $this->pdo->prepare("
                SELECT id
                FROM compras_caso
                WHERE id = :id
                  AND caso_id = :caso_id
                FOR UPDATE
            ");
            $stmt->execute([
                ':id' => $compraId,
                ':caso_id' => $caseId
            ]);

            if (!$stmt->fetchColumn()) {
                throw new RuntimeException(
                    'La compra no existe o no pertenece a este caso.'
                );
            }

            // Comprobar si tiene fuentes de financiación registradas.
            $stmt = $this->pdo->prepare("
                SELECT id
                FROM financiacion_compras_caso
                WHERE compra_id = :compra_id
                FOR UPDATE
            ");
            $stmt->execute([':compra_id' => $compraId]);

            if ($stmt->fetchColumn()) {
                throw new RuntimeException(
                    'No se puede eliminar esta compra porque tiene financiación registrada. ' .
                        'Para conservar la trazabilidad contable se requiere una reversión financiera.'
                );
            }

            $eliminado = $this->casePurchaseModel->deleteForCase(
                $compraId,
                $caseId
            );

            if (!$eliminado) {
                throw new RuntimeException(
                    'No fue posible eliminar la compra.'
                );
            }

            $this->pdo->commit();

            $_SESSION['success_message'] =
                'Compra directa eliminada correctamente.';
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            $_SESSION['error_message'] = $e instanceof RuntimeException
                ? $e->getMessage()
                : $mensajeError;
        }

        if ($vehiculoId > 0) {
            header(
                'Location: index.php?controller=mechanic&action=viewCase' .
                    '&veh_id=' . $vehiculoId .
                    '&case_id=' . $caseId
            );
        } else {
            header('Location: index.php');
        }

        exit;
    }



    /**
     * Registrar un pago parcial o total de una obligación
     * generada por una compra directa.
     */
    public function pagarObligacionCompra(): void
    {
        $this->ensureLogged();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo "Solicitud inválida.";
            return;
        }

        $caseId = (int)($_POST['caso_id'] ?? 0);
        $financiacionId = (int)($_POST['financiacion_id'] ?? 0);
        $cuentaId = (int)($_POST['cuenta_id'] ?? 0);
        $usuarioId = (int)($_SESSION['user_id'] ?? 0);
        $vehiculoId = (int)($_POST['veh_id'] ?? 0);

        $montoTexto = str_replace(
            ',',
            '.',
            trim($_POST['monto'] ?? '')
        );

        $observacion = trim($_POST['observacion'] ?? '');
        $token = trim($_POST['token_pago_obligacion'] ?? '');

        try {

            if (
                $caseId <= 0 ||
                $financiacionId <= 0 ||
                $cuentaId <= 0 ||
                $usuarioId <= 0
            ) {
                throw new RuntimeException(
                    'Los datos del pago están incompletos.'
                );
            }

            if (!preg_match('/^\d+(?:\.\d{1,2})?$/', $montoTexto)) {
                throw new RuntimeException(
                    'El monto del pago no tiene un formato válido.'
                );
            }

            $montoCentavos = (int)round(
                (float)$montoTexto * 100
            );

            if ($montoCentavos <= 0) {
                throw new RuntimeException(
                    'El monto debe ser mayor que cero.'
                );
            }

            if (!preg_match('/^[a-f0-9]{32}$/i', $token)) {
                throw new RuntimeException(
                    'El identificador del pago no es válido.'
                );
            }

            if (mb_strlen($observacion) > 255) {
                throw new RuntimeException(
                    'La observación no puede superar 255 caracteres.'
                );
            }

            $this->pdo->beginTransaction();

            /*
             * Bloquear la obligación para impedir pagos simultáneos
             * que puedan superar su saldo pendiente.
             */
            $stmt = $this->pdo->prepare("
                SELECT
                    f.id,
                    f.origen,
                    f.monto,
                    cc.descripcion,
                    cc.proveedor,
                    cc.caso_id,
                    c.vehiculo_id

                FROM financiacion_compras_caso f

                INNER JOIN compras_caso cc
                    ON cc.id = f.compra_id

                INNER JOIN casos c
                    ON c.id = cc.caso_id

                WHERE f.id = :financiacion_id
                  AND cc.caso_id = :caso_id
                  AND f.origen IN ('personal', 'credito')

                FOR UPDATE
            ");

            $stmt->execute([
                ':financiacion_id' => $financiacionId,
                ':caso_id' => $caseId
            ]);

            $obligacion = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$obligacion) {
                throw new RuntimeException(
                    'La obligación no existe o no pertenece a este caso.'
                );
            }

            $vehiculoId = (int)$obligacion['vehiculo_id'];

            /*
             * Identificador único para evitar duplicar el mismo envío.
             */
            $referencia = 'OBL-COMPRA-' .
                $financiacionId . '-' . $token;

            $stmt = $this->pdo->prepare("
                SELECT id
                FROM movimientos_financieros
                WHERE referencia = :referencia
                LIMIT 1
            ");

            $stmt->execute([
                ':referencia' => $referencia
            ]);

            if ($stmt->fetchColumn()) {
                $this->pdo->commit();

                header(
                    'Location: index.php?controller=mechanic&action=viewCase'
                        . '&case_id=' . $caseId
                        . '&veh_id=' . $vehiculoId
                );
                exit;
            }

            /*
             * Calcular cuánto se ha pagado anteriormente.
             */
            $stmt = $this->pdo->prepare("
                SELECT COALESCE(SUM(monto), 0)
                FROM pagos_obligaciones_compras
                WHERE financiacion_id = :financiacion_id
            ");

            $stmt->execute([
                ':financiacion_id' => $financiacionId
            ]);

            $abonadoCentavos = (int)round(
                (float)$stmt->fetchColumn() * 100
            );

            $valorObligacionCentavos = (int)round(
                (float)$obligacion['monto'] * 100
            );

            $saldoCentavos =
                $valorObligacionCentavos - $abonadoCentavos;

            if ($saldoCentavos <= 0) {
                throw new RuntimeException(
                    'Esta obligación ya está completamente pagada.'
                );
            }

            if ($montoCentavos > $saldoCentavos) {
                throw new RuntimeException(
                    'El pago supera el saldo pendiente de la obligación.'
                );
            }

            /*
             * Verificar que la cuenta esté activa y sea Caja o Banco.
             */
            $stmt = $this->pdo->prepare("
                SELECT id, nombre, tipo
                FROM cuentas_financieras
                WHERE id = :cuenta_id
                  AND activa = 1
                  AND tipo IN ('caja', 'banco')
            ");

            $stmt->execute([
                ':cuenta_id' => $cuentaId
            ]);

            $cuenta = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$cuenta) {
                throw new RuntimeException(
                    'La cuenta seleccionada no existe, está inactiva '
                        . 'o no es Caja/Banco.'
                );
            }

            /*
             * Descripción del egreso financiero.
             */
            $descripcionMovimiento =
                'Pago obligación ' .
                ($obligacion['origen'] === 'personal'
                    ? 'dinero personal'
                    : 'crédito proveedor') .
                ': ' . $obligacion['descripcion'];

            if (!empty($obligacion['proveedor'])) {
                $descripcionMovimiento .=
                    ' - ' . $obligacion['proveedor'];
            }

            /*
             * Registrar el egreso en Caja o Banco.
             */
            $movimientoId = $this->movimientoModel->registrar(
                $cuentaId,
                'egreso',
                'salida',
                $montoCentavos / 100,
                $descripcionMovimiento,
                $usuarioId,
                $caseId,
                'Caso #' . $caseId,
                null,
                $referencia
            );

            /*
             * Registrar el pago asociado al movimiento.
             */
            $stmt = $this->pdo->prepare("
                INSERT INTO pagos_obligaciones_compras (
                    financiacion_id,
                    cuenta_id,
                    movimiento_id,
                    monto,
                    usuario_id,
                    fecha_pago,
                    observacion
                ) VALUES (
                    :financiacion_id,
                    :cuenta_id,
                    :movimiento_id,
                    :monto,
                    :usuario_id,
                    NOW(),
                    :observacion
                )
            ");

            $stmt->execute([
                ':financiacion_id' => $financiacionId,
                ':cuenta_id' => $cuentaId,
                ':movimiento_id' => $movimientoId,
                ':monto' => number_format(
                    $montoCentavos / 100,
                    2,
                    '.',
                    ''
                ),
                ':usuario_id' => $usuarioId,
                ':observacion' => $observacion !== ''
                    ? $observacion
                    : null
            ]);

            $this->pdo->commit();

            $_SESSION['success_message'] =
                'Pago de obligación registrado correctamente.';
        } catch (Throwable $e) {

            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            error_log(
                'Error pagando obligación de compra: '
                    . $e->getMessage()
            );

            $_SESSION['error_message'] = $e->getMessage();
        }

        header(
            'Location: index.php?controller=mechanic&action=viewCase'
                . '&case_id=' . $caseId
                . '&veh_id=' . $vehiculoId
        );
        exit;
    }


    public function imprimir(): void
    {
        $this->ensureLogged();

        $caseId = (int)($_GET['case_id'] ?? 0);

        if (!$caseId) {
            die("Caso no válido.");
        }

        require_once __DIR__ . '/../models/Avance.php';
        require_once __DIR__ . '/../pdf/CasePdf.php';

        $avanceModel = new Avance($this->pdo);

        require_once __DIR__ . '/../models/CasePart.php';

        $casePartModel = new CasePart($this->pdo);

        require_once __DIR__ . '/../models/CasePurchase.php';

        $casePurchaseModel = new CasePurchase($this->pdo);

        $caso = $this->caseModel->findById($caseId);
        $avances = $avanceModel->getByCase($caseId);
        $totales = $avanceModel->getTotalesPorCaso($caseId);
        $caseParts = $casePartModel->findByCase($caseId);
        $casePurchases = $casePurchaseModel->findByCase($caseId);

        $pdf = new CasePdf();

        $pdf->AliasNbPages();

        $pdf->generate(
            $caso,
            $avances,
            $totales,
            $caseParts,
            $casePurchases
        );
    }

    // Registrar un abono del cliente
    public function pagar(): void
    {
        $this->ensureLogged();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo "Solicitud inválida.";
            return;
        }

        $caseId = (int) ($_POST['caso_id'] ?? 0);
        $cuentaId = (int) ($_POST['cuenta_id'] ?? 0);
        $usuarioId = (int) ($_SESSION['user_id'] ?? 0);

        $montoTexto = trim($_POST['monto'] ?? '');
        $montoTexto = str_replace(',', '.', $montoTexto);

        $observacion = trim($_POST['observacion'] ?? '');
        $token = trim($_POST['token_pago'] ?? '');

        // Validaciones iniciales
        if (
            $caseId <= 0 ||
            $cuentaId <= 0 ||
            $usuarioId <= 0
        ) {
            echo "Los datos del pago no son válidos.";
            return;
        }

        if (!preg_match('/^\d+(?:\.\d{1,2})?$/', $montoTexto)) {
            echo "El monto del abono no es válido.";
            return;
        }

        $monto = (float) $montoTexto;
        $montoCentavos = (int) round($monto * 100);

        if ($montoCentavos <= 0) {
            echo "El abono debe ser mayor que cero.";
            return;
        }

        if (strlen($observacion) > 255) {
            echo "La observación no puede superar 255 caracteres.";
            return;
        }

        if (!preg_match('/^[a-f0-9]{32}$/', $token)) {
            echo "El identificador de la operación no es válido.";
            return;
        }

        $vehiculoId = (int) ($_POST['veh_id'] ?? 0);

        try {
            $this->pdo->beginTransaction();

            // Bloquear el caso mientras se procesa el abono
            $stmt = $this->pdo->prepare("
            SELECT
                id,
                vehiculo_id,
                estado,
                precio_cobrado,
                descuento
            FROM casos
            WHERE id = :id
            FOR UPDATE
        ");

            $stmt->execute([':id' => $caseId]);

            $caso = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$caso) {
                throw new RuntimeException(
                    'La reparación no existe.'
                );
            }

            $vehiculoId = (int) $caso['vehiculo_id'];

            // Comprobar si este mismo envío ya fue procesado
            $referencia = 'PAGO-' . $token;

            $stmt = $this->pdo->prepare("
            SELECT id
            FROM movimientos_financieros
            WHERE referencia = :referencia
            LIMIT 1
        ");

            $stmt->execute([':referencia' => $referencia]);

            if ($stmt->fetchColumn()) {
                $this->pdo->commit();

                header(
                    'Location: index.php?controller=mechanic&action=viewCase&case_id='
                        . $caseId . '&veh_id=' . $vehiculoId
                );
                exit;
            }

            // Calcular los abonos anteriores
            $stmt = $this->pdo->prepare("
            SELECT COALESCE(SUM(monto), 0)
            FROM pagos_casos
            WHERE caso_id = :caso_id
        ");

            $stmt->execute([':caso_id' => $caseId]);

            $totalPagadoCentavos = (int) round(
                (float) $stmt->fetchColumn() * 100
            );

            // Si está cerrado, comprobar el saldo pendiente
            if ($caso['estado'] === 'cerrado') {
                $valorNetoCentavos = (
                    (int) $caso['precio_cobrado']
                    - (int) $caso['descuento']
                ) * 100;

                // Consultar el crédito aplicado anteriormente al caso
                $stmtCredito = $this->pdo->prepare("
    SELECT COALESCE(SUM(monto), 0)
    FROM movimientos_credito_clientes
    WHERE caso_id = :caso_id
      AND tipo = 'aplicado'
");

                $stmtCredito->execute([':caso_id' => $caseId]);

                $creditoAplicadoCentavos = (int) round(
                    (float) $stmtCredito->fetchColumn() * 100
                );

                // Restar tanto los pagos en efectivo como el crédito aplicado
                $saldoCentavos =
                    $valorNetoCentavos
                    - $totalPagadoCentavos
                    - $creditoAplicadoCentavos;

                if ($saldoCentavos <= 0) {
                    throw new RuntimeException(
                        'Esta reparación ya está completamente pagada.'
                    );
                }

                if ($montoCentavos > $saldoCentavos) {
                    throw new RuntimeException(
                        'El abono supera el saldo pendiente de la reparación.'
                    );
                }
            }

            // Registrar el ingreso en Caja o Banco
            $movimientoId = $this->movimientoModel->registrar(
                $cuentaId,
                'ingreso',
                'entrada',
                $montoCentavos / 100,
                'Abono de reparación #' . $caseId,
                $usuarioId,
                $caseId,
                'Caso #' . $caseId,
                null,
                $referencia
            );

            // Registrar el pago asociado al movimiento financiero
            $stmt = $this->pdo->prepare("
            INSERT INTO pagos_casos (
                caso_id,
                caso_referencia,
                monto,
                cuenta_id,
                registrado_por,
                movimiento_id,
                observacion
            ) VALUES (
                :caso_id,
                :caso_referencia,
                :monto,
                :cuenta_id,
                :registrado_por,
                :movimiento_id,
                :observacion
            )
        ");

            $stmt->execute([
                ':caso_id' => $caseId,
                ':caso_referencia' => 'Caso #' . $caseId,
                ':monto' => number_format($montoCentavos / 100, 2, '.', ''),
                ':cuenta_id' => $cuentaId,
                ':registrado_por' => $usuarioId,
                ':movimiento_id' => $movimientoId,
                ':observacion' => $observacion !== ''
                    ? $observacion
                    : null,
            ]);

            // Confirmar ambas operaciones
            $this->pdo->commit();

            header(
                'Location: index.php?controller=mechanic&action=viewCase&case_id='
                    . $caseId . '&veh_id=' . $vehiculoId
            );
            exit;
        } catch (Throwable $e) {

            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            error_log(
                'Error al registrar pago del caso #'
                    . $caseId . ': ' . $e->getMessage()
            );

            $_SESSION['error_message'] = $e->getMessage();

            header(
                'Location: index.php?controller=mechanic&action=viewCase&case_id='
                    . $caseId . '&veh_id=' . $vehiculoId
            );
            exit;
        }
    }

    public function aplicarCredito(): void
    {
        $this->ensureLogged();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo "Solicitud inválida.";
            return;
        }

        $caseId = (int) ($_POST['caso_id'] ?? 0);
        $usuarioId = (int) ($_SESSION['user_id'] ?? 0);
        $montoTexto = str_replace(
            ',',
            '.',
            trim($_POST['monto_credito'] ?? '')
        );
        $token = trim($_POST['token_credito'] ?? '');

        if ($caseId <= 0 || $usuarioId <= 0) {
            echo "Los datos de la operación no son válidos.";
            return;
        }

        if (!preg_match('/^\d+(?:\.\d{1,2})?$/', $montoTexto)) {
            echo "El monto del crédito no es válido.";
            return;
        }

        $montoCentavos = (int) round((float)$montoTexto * 100);

        if ($montoCentavos <= 0) {
            echo "El monto debe ser mayor que cero.";
            return;
        }

        if (!preg_match('/^[a-f0-9]{32}$/', $token)) {
            echo "El identificador de la operación no es válido.";
            return;
        }

        $vehiculoId = 0;

        try {
            $this->pdo->beginTransaction();

            // Bloquear el caso y obtener su cliente
            $stmt = $this->pdo->prepare("
                SELECT
                    c.id,
                    c.vehiculo_id,
                    c.estado,
                    c.precio_cobrado,
                    c.descuento,
                    v.cliente_id
                FROM casos c
                INNER JOIN vehiculos v ON v.id = c.vehiculo_id
                WHERE c.id = :caso_id
                FOR UPDATE
            ");

            $stmt->execute([':caso_id' => $caseId]);
            $caso = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$caso) {
                throw new RuntimeException('La reparación no existe.');
            }

            $vehiculoId = (int)$caso['vehiculo_id'];
            $clienteId = (int)($caso['cliente_id'] ?? 0);

            if ($caso['estado'] !== 'cerrado') {
                throw new RuntimeException(
                    'Solo se puede aplicar crédito a reparaciones cerradas.'
                );
            }

            if ($clienteId <= 0) {
                throw new RuntimeException(
                    'El vehículo no tiene un cliente asociado.'
                );
            }

            // Comprobar si esta operación ya fue procesada
            $stmt = $this->pdo->prepare("
                SELECT id
                FROM movimientos_credito_clientes
                WHERE token_operacion = :token
                LIMIT 1
            ");

            $stmt->execute([':token' => $token]);

            if ($stmt->fetchColumn()) {
                $this->pdo->commit();

                header(
                    'Location: index.php?controller=mechanic&action=viewCase&case_id='
                        . $caseId . '&veh_id=' . $vehiculoId
                );
                exit;
            }

            // Bloquear al cliente para evitar aplicaciones simultáneas
            $stmt = $this->pdo->prepare("
                SELECT id
                FROM clientes
                WHERE id = :cliente_id
                FOR UPDATE
            ");

            $stmt->execute([':cliente_id' => $clienteId]);

            if (!$stmt->fetchColumn()) {
                throw new RuntimeException('El cliente no existe.');
            }

            // Consultar saldo disponible del cliente en centavos
            $stmt = $this->pdo->prepare("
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
            ");

            $stmt->execute([':cliente_id' => $clienteId]);

            $creditoDisponibleCentavos = (int)round(
                (float)$stmt->fetchColumn() * 100
            );

            // Consultar crédito aplicado anteriormente a este caso
            $stmt = $this->pdo->prepare("
                SELECT COALESCE(SUM(monto), 0)
                FROM movimientos_credito_clientes
                WHERE caso_id = :caso_id
                  AND tipo = 'aplicado'
            ");

            $stmt->execute([':caso_id' => $caseId]);

            $creditoAplicadoCentavos = (int)round(
                (float)$stmt->fetchColumn() * 100
            );

            // Consultar abonos reales en efectivo
            $stmt = $this->pdo->prepare("
                SELECT COALESCE(SUM(monto), 0)
                FROM pagos_casos
                WHERE caso_id = :caso_id
            ");

            $stmt->execute([':caso_id' => $caseId]);

            $totalPagadoCentavos = (int)round(
                (float)$stmt->fetchColumn() * 100
            );

            // Calcular saldo pendiente de la reparación
            $valorNetoCentavos = (
                (int)$caso['precio_cobrado']
                - (int)$caso['descuento']
            ) * 100;

            $saldoCentavos =
                $valorNetoCentavos
                - $totalPagadoCentavos
                - $creditoAplicadoCentavos;

            if ($saldoCentavos <= 0) {
                throw new RuntimeException(
                    'Esta reparación ya está completamente cubierta.'
                );
            }

            if ($montoCentavos > $creditoDisponibleCentavos) {
                throw new RuntimeException(
                    'El monto supera el crédito disponible del cliente.'
                );
            }

            if ($montoCentavos > $saldoCentavos) {
                throw new RuntimeException(
                    'El monto supera el saldo pendiente de la reparación.'
                );
            }

            // Registrar exclusivamente la aplicación del crédito
            $this->creditoClienteModel->registrar(
                $clienteId,
                $caseId,
                'aplicado',
                $montoCentavos / 100,
                $usuarioId,
                'Crédito aplicado a la reparación #' . $caseId,
                $token
            );

            $this->pdo->commit();

            header(
                'Location: index.php?controller=mechanic&action=viewCase&case_id='
                    . $caseId . '&veh_id=' . $vehiculoId
            );
            exit;
        } catch (Throwable $e) {

            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            error_log(
                'Error al aplicar crédito al caso #'
                    . $caseId . ': ' . $e->getMessage()
            );

            $_SESSION['error_message'] = $e->getMessage();

            header(
                'Location: index.php?controller=mechanic&action=viewCase&case_id='
                    . $caseId . '&veh_id=' . $vehiculoId
            );
            exit;
        }
    }
}
