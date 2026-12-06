<?php
// app/controllers/MechanicController.php

declare(strict_types=1);

class MechanicController extends BaseController
{
    protected Vehicle $vehicleModel;
    protected RepairCase $caseModel;
    protected WorkSession $sessionModel;
    protected User $userModel;
    private ModeloMoto $motorcycleModel;
    private Cliente $clienteModel;
    private MovimientoCreditoCliente $creditoClienteModel;

    public function __construct(PDO $pdo)
    {
        parent::__construct($pdo);

        require_once __DIR__ . '/../models/Vehicle.php';
        require_once __DIR__ . '/../models/RepairCase.php';
        require_once __DIR__ . '/../models/WorkSession.php';
        require_once __DIR__ . '/../models/User.php';
        require_once __DIR__ . '/../models/Avance.php';
        require_once __DIR__ . '/../models/CasePart.php';
        require_once __DIR__ . '/../models/CasePurchase.php';
        require_once __DIR__ . '/../models/MovimientoFinanciero.php';
        require_once __DIR__ . '/../models/CasePurchaseObligation.php';
        require_once __DIR__ . '/../models/Cliente.php';
        require_once __DIR__ . '/../models/MovimientoCreditoCliente.php';

        $this->vehicleModel = new Vehicle($pdo);
        $this->caseModel = new RepairCase($pdo);
        $this->sessionModel = new WorkSession($pdo);
        $this->userModel = new User($pdo);
        $this->motorcycleModel = new ModeloMoto($pdo);
        $this->clienteModel = new Cliente($pdo);
        $this->creditoClienteModel = new MovimientoCreditoCliente($pdo);
    }

    public function dashboard(): void
    {
        $this->render('mechanic/dashboard', [
            'title' => 'Taller'
        ]);
    }

    public function searchVehicle(): void
    {
        $vehicles = [];

        $criterio = 'placa';
        $valor = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {

            $criterio = trim($_POST['criterio'] ?? 'placa');
            $valor    = trim($_POST['valor'] ?? '');

            $vehicles = $this->vehicleModel->search(
                $criterio,
                $valor
            );
        }

        $this->render(
            'mechanic/vehicle_search',
            [

                'vehicles' => $vehicles,

                'criterio' => $criterio,

                'valor' => $valor,

                'motorcycleModels' =>
                $this->motorcycleModel->allForPicker()

            ]
        );
    }





    public function searchClients(): void
    {
        header('Content-Type: application/json; charset=utf-8');

        if (empty($_SESSION['user_id'])) {
            http_response_code(401);
            echo json_encode([
                'error' => 'Sesión no autenticada'
            ]);
            return;
        }

        $nombre = trim($_GET['nombre'] ?? '');

        if (mb_strlen($nombre) < 2) {
            echo json_encode([]);
            return;
        }

        try {
            $clientes = $this->clienteModel->searchByName($nombre);

            echo json_encode(
                $clientes,
                JSON_UNESCAPED_UNICODE
            );
        } catch (Throwable $e) {
            error_log('Error al buscar clientes: ' . $e->getMessage());

            http_response_code(500);

            echo json_encode([
                'error' => 'Error al consultar clientes'
            ]);
        }
    }

    public function saveVehicle()
    {
        $this->ensureLogged();




        if ($_SERVER['REQUEST_METHOD'] === 'POST') {

            $data = [
                'placa' => trim($_POST['placa'] ?? ''),
                'marca' => trim($_POST['marca'] ?? ''),
                'modelo' => trim($_POST['modelo'] ?? ''),
                'modelo_moto_id' =>
                !empty($_POST['modelo_moto_id'])
                    ? (int)$_POST['modelo_moto_id']
                    : null,
                'color' => trim($_POST['color'] ?? '')
            ];

            $clienteId = (int)($_POST['cliente_id'] ?? 0);

            $nombreCliente = trim($_POST['nuevo_cliente_nombre'] ?? '');
            $telefonoCliente = trim($_POST['nuevo_cliente_telefono'] ?? '');
            $correoCliente = trim($_POST['nuevo_cliente_correo'] ?? '');

            if ($data['placa'] === '') {
                http_response_code(400);
                exit('La placa es obligatoria.');
            }

            if ($clienteId <= 0 && $nombreCliente === '') {
                http_response_code(400);
                exit('Debes seleccionar un cliente o registrar uno nuevo.');
            }

            if (
                $correoCliente !== '' &&
                !filter_var($correoCliente, FILTER_VALIDATE_EMAIL)
            ) {
                http_response_code(400);
                exit('El correo electrónico no tiene un formato válido.');
            }

            try {
                $this->pdo->beginTransaction();

                // Verificar la placa antes de crear un cliente nuevo
                $existing = $this->vehicleModel->findByPlate($data['placa']);

                if ($existing) {
                    throw new RuntimeException(
                        'La placa ya está registrada. Busca el vehículo existente para continuar.'
                    );
                }

                // Resolver el cliente
                if ($clienteId > 0) {

                    $cliente = $this->clienteModel->findById($clienteId);

                    if (!$cliente) {
                        throw new RuntimeException(
                            'El cliente seleccionado no existe o está inactivo.'
                        );
                    }
                } else {

                    $clienteId = $this->clienteModel->create(
                        $nombreCliente,
                        $telefonoCliente !== '' ? $telefonoCliente : null,
                        $correoCliente !== '' ? $correoCliente : null
                    );

                    $cliente = $this->clienteModel->findById($clienteId);

                    if (!$cliente) {
                        throw new RuntimeException(
                            'No fue posible recuperar el cliente registrado.'
                        );
                    }
                }

                // Mantener compatibilidad con las vistas actuales
                $data['cliente_id'] = $clienteId;
                $data['propietario'] = $cliente['nombre'];
                $data['telefono'] = $cliente['telefono'] ?? '';

                // Crear el vehículo asociado al cliente
                $veh_id = $this->vehicleModel->create($data);

                $this->pdo->commit();
            } catch (Throwable $e) {

                if ($this->pdo->inTransaction()) {
                    $this->pdo->rollBack();
                }

                error_log('Error al guardar vehículo y cliente: ' . $e->getMessage());

                if ($e instanceof RuntimeException) {
                    http_response_code(400);
                    exit(htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8'));
                }

                http_response_code(500);
                exit('No fue posible guardar el cliente y el vehículo. Revisa el registro de errores.');
            }

            // A partir de aquí continúa el código actual de apertura del caso.


            // Nueva: registrar la falla reportada en la tabla "casos"
            $causa = trim($_POST['causa'] ?? '');
            if ($causa !== '') {
                $mec_id = (int)$_SESSION['user_id'];
                $caso_id = $this->caseModel->openCaseIfNone($veh_id, $mec_id, $causa);

                // Redirigir a la ficha del caso recién creado
                header("Location: index.php?controller=mechanic&action=viewCase&veh_id={$veh_id}&case_id={$caso_id}");
                exit;
            }

            // Si no hay causa, mostrar la ficha del vehículo
            header("Location: index.php?controller=mechanic&action=viewCase&veh_id={$veh_id}");
            exit;
        }
    }


    public function viewCase()
    {
        $this->ensureLogged();

        $veh_id = (int)($_GET['veh_id'] ?? 0);
        $case_id = (int)($_GET['case_id'] ?? 0);
        $vehicle = null;
        $caso = null;
        $cases = [];
        $avances = [];
        $activeSession = null;
        $hasOpenCase = false;
        $totales = [
            'mano_obra' => 0,
            'repuestos' => 0,
            'total' => 0
        ];

        $casePurchases = [];
        $caseObligations = [];
        $obligationPayments = [];
        $casePurchaseModel = new CasePurchase($this->pdo);
        $obligationModel = new CasePurchaseObligation($this->pdo);
        $compatibleParts = [];
        $caseParts = [];
        $advanceModel = new Avance($this->pdo);
        $casePartModel = new CasePart($this->pdo);
        $pendingModel = new Pending($this->pdo);
        $pendingItems = [];
        $financial = [
            'mano_obra' => 0,
            'repuestos_venta' => 0,
            'repuestos_costo' => 0,
            'compras_directas_venta' => 0,
            'compras_directas_costo' => 0,
            'total_repuestos_venta' => 0,
            'total_repuestos_costo' => 0,
            'total_venta_teorica' => 0,
            'utilidad_repuestos' => 0
        ];

        // Datos financieros de pagos del cliente
        $movimientoModel = new MovimientoFinanciero($this->pdo);

        $cuentasPago = [];
        $pagos = [];
        $totalPagado = 0.0;
        $valorNeto = null;
        $saldoPendiente = null;
        $tokenPago = null;

        $creditoDisponible = 0.0;
        $creditoAplicado = 0.0;
        $totalCubierto = 0.0;

        if ($veh_id) {
            // 🚗 Obtener datos del vehículo y sus casos
            $vehicle = $this->vehicleModel->findById($veh_id);

            if ($vehicle) {

                $pendingItems = $pendingModel->findOpenByVehicle(
                    (int)$vehicle['id']
                );
            }

            if (!empty($vehicle['modelo_moto_id'])) {

                $partModel = new Part($this->pdo);

                $compatibleParts = $partModel->findByMotorcycleModel(
                    (int)$vehicle['modelo_moto_id']
                );

                foreach ($compatibleParts as &$compatiblePart) {
                    $fullPart = $partModel->findById(
                        (int)$compatiblePart['id']
                    );

                    if ($fullPart) {
                        $compatiblePart['precio_venta'] =
                            (float)$fullPart['precio_venta'];
                    } else {
                        $compatiblePart['precio_venta'] = 0;
                    }
                }

                unset($compatiblePart);
            }
            $cases = $this->caseModel->findByVehicle($veh_id);

            // 🔍 Verificar si hay un caso abierto
            foreach ($cases as $c) {
                if ($c['estado'] === 'abierto') {
                    $hasOpenCase = true;
                    break;
                }
            }

            // 📄 Seleccionar el caso activo o el primero disponible
            if ($case_id) {
                $caso = $this->caseModel->findById($case_id);
            } else {
                $caso = $cases[0] ?? null;
            }

            // ⏱ Calcular tiempo del caso directamente desde MySQL
            $tiempoCaso = null;

            if ($caso && !empty($caso['fecha_ingreso'])) {

                if (
                    $caso['estado'] === 'cerrado' &&
                    !empty($caso['fecha_cierre'])
                ) {

                    $stmtTiempo = $this->pdo->prepare("
            SELECT GREATEST(
                0,
                TIMESTAMPDIFF(
                    SECOND,
                    CONCAT(fecha_ingreso, ' ', COALESCE(hora_ingreso, '00:00:00')),
                    fecha_cierre
                )
            )
            FROM casos
            WHERE id = ?
        ");

                    $stmtTiempo->execute([(int)$caso['id']]);

                    $segundos = (int)$stmtTiempo->fetchColumn();

                    $contadorActivo = false;
                } else {

                    $stmtTiempo = $this->pdo->prepare("
            SELECT GREATEST(
                0,
                TIMESTAMPDIFF(
                    SECOND,
                    CONCAT(fecha_ingreso, ' ', COALESCE(hora_ingreso, '00:00:00')),
                    NOW()
                )
            )
            FROM casos
            WHERE id = ?
        ");

                    $stmtTiempo->execute([(int)$caso['id']]);

                    $segundos = (int)$stmtTiempo->fetchColumn();

                    $contadorActivo = true;
                }

                $tiempoCaso = [
                    'segundos' => $segundos,
                    'activo' => $contadorActivo
                ];
            }



            // 🧾 Cargar avances, totales y sesión activa
            if ($caso) {

                $avances = $advanceModel->getByCase((int)$caso['id']);

                $totales = $advanceModel->getTotalesPorCaso((int)$caso['id']);

                $activeSession = $this->sessionModel->getActiveByCaseAndMechanic(

                    (int)$caso['id'],
                    (int)($_SESSION['user_id'] ?? 0)
                );

                $caseParts = $casePartModel->findByCase(
                    (int)$caso['id']
                );
                $casePurchases = $casePurchaseModel->findByCase(
                    (int)$caso['id']
                );
                // Cargar las fuentes de financiación y los pagos de cada compra.
                foreach ($casePurchases as &$purchase) {
                    $purchase['financiaciones'] =
                        $casePurchaseModel->getFinancingByPurchase(
                            (int)$purchase['id']
                        );
                }
                unset($purchase);
                $caseObligations = $obligationModel->findByCase(
                    (int)$caso['id']
                );

                $obligationPayments = $obligationModel->findPaymentsByCase(
                    (int)$caso['id']
                );
                $caseId = (int)$caso['id'];

                $financial['mano_obra'] =
                    (float)$totales['mano_obra'];

                $financial['repuestos_venta'] =
                    $casePartModel->getTotalVentaByCase($caseId);

                $financial['repuestos_costo'] =
                    $casePartModel->getTotalCostoByCase($caseId);

                $financial['compras_directas_venta'] =
                    $casePurchaseModel->getTotalVentaByCase($caseId);

                $financial['compras_directas_costo'] =
                    $casePurchaseModel->getTotalCostoByCase($caseId);

                $financial['total_repuestos_venta'] =
                    $financial['repuestos_venta'] +
                    $financial['compras_directas_venta'];

                $financial['total_repuestos_costo'] =
                    $financial['repuestos_costo'] +
                    $financial['compras_directas_costo'];

                $financial['total_venta_teorica'] =
                    $financial['mano_obra'] +
                    $financial['total_repuestos_venta'];

                $financial['utilidad_repuestos'] =
                    $financial['total_repuestos_venta'] -
                    $financial['total_repuestos_costo'];


                // PAGOS Y ABONOS DEL CLIENTE
                $cuentasPago = $movimientoModel->cuentas();

                $stmtPagos = $this->pdo->prepare("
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

                $stmtPagos->execute([
                    ':caso_id' => $caseId
                ]);

                $pagos = $stmtPagos->fetchAll(PDO::FETCH_ASSOC);

                $totalPagado = 0.0;

                foreach ($pagos as $pago) {
                    $totalPagado += (float)$pago['monto'];
                }

                // Consultar crédito del cliente y crédito aplicado al caso
                $clienteId = (int)($vehicle['cliente_id'] ?? 0);



                if ($clienteId > 0) {

                    // Saldo global disponible del cliente
                    $creditoDisponible = $this->creditoClienteModel->obtenerSaldo(
                        $clienteId
                    );

                    // Crédito aplicado específicamente a este caso
                    $stmtCredito = $this->pdo->prepare("
        SELECT COALESCE(SUM(monto), 0)
        FROM movimientos_credito_clientes
        WHERE caso_id = :caso_id
          AND tipo = 'aplicado'
    ");

                    $stmtCredito->execute([
                        ':caso_id' => $caseId
                    ]);

                    $creditoAplicado = (float)$stmtCredito->fetchColumn();
                }

                // Total cubierto: efectivo más crédito
                $totalCubierto = $totalPagado + $creditoAplicado;

                $valorNeto = null;
                $saldoPendiente = null;

                if ($caso['estado'] === 'cerrado') {

                    $valorNeto =
                        (float)$caso['precio_cobrado'] -
                        (float)$caso['descuento'];

                    $saldoPendiente = $valorNeto - $totalCubierto;
                }

                $tokenPago = bin2hex(random_bytes(16));
            }
        }

        // 📝 Guardar nuevo avance
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['nuevo_avance']) && isset($caso['id'])) {

            $descripcion = trim($_POST['nuevo_avance']);
            $tipo = trim($_POST['tipo'] ?? '');
            $valor = (int)($_POST['valor'] ?? 0);


            if ($descripcion !== '' && $tipo !== '' && $activeSession) {

                if ($tipo === 'Pendiente') {

                    $pendingModel->add([

                        'vehiculo_id'     => $veh_id,

                        'caso_origen_id'  => $caso['id'],

                        'usuario_id'      => $_SESSION['user_id'],

                        'descripcion'     => $descripcion

                    ]);

                    header(
                        "Location: index.php?controller=mechanic&action=viewCase&case_id={$caso['id']}&veh_id={$veh_id}"
                    );

                    exit;
                }

                $advanceModel->add(
                    (int)$caso['id'],
                    (int)$_SESSION['user_id'],
                    $descripcion,
                    $tipo,
                    $valor
                );

                header("Location: index.php?controller=mechanic&action=viewCase&case_id={$caso['id']}&veh_id={$veh_id}");
                exit;
            }
        }

        // 🧱 Cargar vistas
        $this->render('mechanic/case_view', [
            'veh_id'         => $veh_id,
            'vehicle'        => $vehicle,
            'caso'           => $caso,
            'cases'          => $cases,
            'avances'        => $avances,
            'activeSession'  => $activeSession,
            'hasOpenCase'    => $hasOpenCase,
            'totales'        => $totales,
            'compatibleParts' => $compatibleParts,
            'caseParts' => $caseParts,
            'casePurchases' => $casePurchases,
            'caseObligations' => $caseObligations,
            'obligationPayments' => $obligationPayments,
            'financial' => $financial,
            'pendingItems' => $pendingItems,
            'tiempoCaso' => $tiempoCaso,
            'cuentasPago' => $cuentasPago,
            'pagos' => $pagos,
            'totalPagado' => $totalPagado,
            'valorNeto' => $valorNeto,
            'saldoPendiente' => $saldoPendiente,
            'tokenPago' => $tokenPago,
            'creditoDisponible' => $creditoDisponible,
            'creditoAplicado' => $creditoAplicado,
            'totalCubierto' => $totalCubierto,

        ]);
    }

    public function updateVehicle()
    {
        $this->ensureLogged();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php');
            exit;
        }

        $veh_id = (int)($_POST['veh_id'] ?? 0);
        $case_id = (int)($_POST['case_id'] ?? 0);

        if ($veh_id <= 0) {
            $this->error('Vehículo no válido.');

            header('Location: index.php?controller=mechanic&action=dashboard');
            exit;
        }

        $placa = strtoupper(trim($_POST['placa'] ?? ''));
        $color = trim($_POST['color'] ?? '');
        $propietario = trim($_POST['propietario'] ?? '');
        $telefono = trim($_POST['telefono'] ?? '');

        if ($placa === '') {
            $this->error('La placa no puede estar vacía.');

            header(
                "Location: index.php?controller=mechanic&action=viewCase&veh_id={$veh_id}&case_id={$case_id}"
            );
            exit;
        }

        /*
     * Verificar que la placa no pertenezca a otro vehículo.
     */
        $vehicleWithPlate = $this->vehicleModel->findByPlate($placa);

        if (
            $vehicleWithPlate
            && (int)$vehicleWithPlate['id'] !== $veh_id
        ) {
            $this->error(
                "No se puede usar la placa {$placa} porque ya está registrada en otro vehículo."
            );

            header(
                "Location: index.php?controller=mechanic&action=viewCase&veh_id={$veh_id}&case_id={$case_id}"
            );
            exit;
        }

        $data = [
            'placa'       => $placa,
            'color'       => $color,
            'propietario' => $propietario,
            'telefono'    => $telefono
        ];

        if ($this->vehicleModel->updateBasicData($veh_id, $data)) {

            $this->success('Datos del vehículo actualizados correctamente.');
        } else {

            $this->error('No fue posible actualizar los datos del vehículo.');
        }

        header(
            "Location: index.php?controller=mechanic&action=viewCase&veh_id={$veh_id}&case_id={$case_id}"
        );
        exit;
    }

    public function openCase()
    {
        $this->ensureLogged();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $veh_id = (int)$_POST['veh_id'];
            $mec_id = (int)$_SESSION['user_id'];
            $causa = $_POST['causa'] ?? '';
            $caso_id = $this->caseModel->openCaseIfNone($veh_id, $mec_id, $causa);
            $this->sessionModel->start($caso_id, $mec_id);

            header('Location: index.php?controller=mechanic&action=viewCase&case_id=' . $caso_id . '&veh_id=' . $veh_id);
            exit;
        }
    }

    public function startSession()
    {
        $this->ensureLogged();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $case_id = (int)$_POST['case_id'];

            // obtener vehiculo
            $stmt = $this->pdo->prepare("SELECT vehiculo_id FROM casos WHERE id = :id");
            $stmt->execute([':id' => $case_id]);
            $veh = $stmt->fetch(PDO::FETCH_ASSOC);
            $veh_id = $veh['vehiculo_id'] ?? 0;

            $this->sessionModel->start($case_id, (int)$_SESSION['user_id']);

            header("Location: index.php?controller=mechanic&action=viewCase&case_id={$case_id}&veh_id={$veh_id}");
            exit;
        }
    }

    public function editAdvance()
    {
        $this->ensureLogged();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php');
            exit;
        }

        $advanceModel = new Avance($this->pdo);

        $id = (int)($_POST['id'] ?? 0);

        $avance = $advanceModel->getById($id);

        if (!$avance) {
            $_SESSION['error_message'] = "El avance no existe.";
            header('Location: index.php');
            exit;
        }

        $descripcion = trim($_POST['descripcion'] ?? '');
        $tipo = trim($_POST['tipo'] ?? '');
        $valor = (int)($_POST['valor'] ?? 0);

        if ($advanceModel->update($id, $descripcion, $tipo, $valor)) {
            $_SESSION['success_message'] = "Avance actualizado correctamente.";
        } else {
            $_SESSION['error_message'] = "No fue posible actualizar el avance.";
        }

        header(
            "Location: index.php?controller=mechanic&action=viewCase&veh_id={$avance['vehiculo_id']}&case_id={$avance['caso_id']}"
        );
        exit;
    }

    public function deleteAdvance()
    {
        $this->ensureLogged();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php');
            exit;
        }

        $advanceModel = new Avance($this->pdo);

        $id = (int)($_POST['id'] ?? 0);

        $avance = $advanceModel->getById($id);

        if (!$avance) {
            $_SESSION['error_message'] = "El avance no existe.";
            header('Location: index.php');
            exit;
        }

        // 🔒 Validación de permisos
        if (
            $avance['mecanico_id'] != $_SESSION['user_id']
            && $_SESSION['user_role'] !== 'admin'
        ) {
            $_SESSION['error_message'] = "No tiene permisos para eliminar este avance.";
            header(
                "Location: index.php?controller=mechanic&action=viewCase&veh_id={$avance['vehiculo_id']}&case_id={$avance['caso_id']}"
            );
            exit;
        }

        // 🗑 Eliminar
        if ($advanceModel->delete($id)) {
            $_SESSION['success_message'] = "Avance eliminado.";
        } else {
            $_SESSION['error_message'] = "No fue posible eliminar el avance.";
        }

        header(
            "Location: index.php?controller=mechanic&action=viewCase&veh_id={$avance['vehiculo_id']}&case_id={$avance['caso_id']}"
        );
        exit;
    }

    public function resolvePendingAsLabor()
    {
        $this->ensureLogged();

        $pendingId = (int)($_GET['pending_id'] ?? 0);
        $caseId    = (int)($_GET['case_id'] ?? 0);
        $vehId     = (int)($_GET['veh_id'] ?? 0);

        $pendingModel = new Pending($this->pdo);
        $advanceModel = new Avance($this->pdo);

        $pending = $pendingModel->findById($pendingId);

        if (!$pending) {

            $this->error('Pendiente no encontrado.');

            header(
                "Location: index.php?controller=mechanic&action=viewCase&case_id={$caseId}&veh_id={$vehId}"
            );
            exit;
        }

        $advanceModel->add(

            $caseId,

            $_SESSION['user_id'],

            $pending['descripcion'],

            'Mano de obra',

            0

        );

        $pendingModel->resolve(
            $pendingId,
            $caseId
        );

        $this->success(
            'Pendiente convertido en mano de obra.'
        );

        header(
            "Location: index.php?controller=mechanic&action=viewCase&case_id={$caseId}&veh_id={$vehId}"
        );

        exit;
    }

    public function resolvePending()
    {
        $this->ensureLogged();

        $pendingId = (int)$_POST['pending_id'];
        $caseId    = (int)$_POST['case_id'];
        $vehId     = (int)$_POST['veh_id'];

        $descripcion = trim($_POST['descripcion']);
        $valor = (int)$_POST['valor'];

        $pendingModel = new Pending($this->pdo);
        $advanceModel = new Avance($this->pdo);

        $pending = $pendingModel->findById($pendingId);

        if (!$pending) {

            $_SESSION['error_message'] = 'Pendiente no encontrado.';

            header(
                "Location: index.php?controller=mechanic&action=viewCase&case_id={$caseId}&veh_id={$vehId}"
            );

            exit;
        }

        $advanceModel->add(

            $caseId,

            (int)$_SESSION['user_id'],

            $descripcion,

            'Mano de obra',

            $valor

        );

        $pendingModel->resolve(
            $pendingId,
            $caseId
        );

        $_SESSION['success_message'] =
            'Pendiente convertido en mano de obra.';



        header(
            "Location: index.php?controller=mechanic&action=viewCase&case_id={$caseId}&veh_id={$vehId}"
        );

        exit;
    }

    public function endSession()
    {
        $this->ensureLogged();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $session_id = (int)$_POST['session_id'];
            $this->sessionModel->end($session_id);

            header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? 'index.php'));
            exit;
        }
    }

    public function discardPending(): void
    {
        $this->ensureLogged();

        $pendingId = (int)($_GET['pending_id'] ?? 0);
        $caseId    = (int)($_GET['case_id'] ?? 0);
        $vehId     = (int)($_GET['veh_id'] ?? 0);

        $pendingModel = new Pending($this->pdo);

        if (!$pendingModel->findById($pendingId)) {

            $this->error('Pendiente no encontrado.');
        } elseif ($pendingModel->discard($pendingId)) {

            $this->success('Pendiente descartado correctamente.');
        } else {

            $this->error('No fue posible descartar el pendiente.');
        }

        header(
            "Location: index.php?controller=mechanic&action=viewCase&case_id={$caseId}&veh_id={$vehId}"
        );

        exit;
    }
}
