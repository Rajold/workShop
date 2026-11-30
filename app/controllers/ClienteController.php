<?php

class ClienteController extends BaseController
{
    private Cliente $clienteModel;
    private MovimientoCreditoCliente $creditoClienteModel;

    public function __construct(PDO $pdo)
    {
        parent::__construct($pdo);

        $this->clienteModel = new Cliente($pdo);
        require_once __DIR__ . '/../models/MovimientoCreditoCliente.php';

        $this->creditoClienteModel = new MovimientoCreditoCliente($pdo);
    }

    /**
     * Listado general de clientes.
     */
    public function index(): void
    {
        $this->ensureLogged();

        $clientes = $this->clienteModel->all();

        // Mostrar únicamente clientes activos.
        $clientes = array_values(array_filter(
            $clientes,
            fn($cliente) => $cliente['estado'] === 'activo'
        ));

        $this->render('clients/index', [
            'title' => 'Gestión de clientes',
            'clientes' => $clientes
        ]);
    }

    /**
     * Ficha individual del cliente y sus vehículos.
     */
    public function show(): void
    {
        $this->ensureLogged();

        $id = (int)($_GET['id'] ?? 0);

        if ($id <= 0) {
            $this->error('Cliente no válido.');
            $this->redirect(
                'index.php?controller=cliente&action=index'
            );
        }

        $cliente = $this->clienteModel->findById($id);

        if (!$cliente) {
            $this->error('Cliente no encontrado o inactivo.');
            $this->redirect(
                'index.php?controller=cliente&action=index'
            );
        }

        $vehiculos = $this->clienteModel->getVehicles($id);
        $historial = $this->clienteModel->getRepairHistory($id);
        $historialCredito = $this->creditoClienteModel->obtenerHistorial($id);
        $saldoCredito = $this->creditoClienteModel->obtenerSaldo($id);

        $this->render('clients/show', [
            'title' => 'Ficha del cliente',
            'cliente' => $cliente,
            'vehiculos' => $vehiculos,
            'historial' => $historial,
            'historialCredito' => $historialCredito,
            'saldoCredito' => $saldoCredito
        ]);
    }


    /**
     * Muestra el formulario para editar un cliente.
     */
    public function edit(): void
    {
        $this->ensureLogged();

        $id = (int)($_GET['id'] ?? 0);

        if ($id <= 0) {
            $this->error('Cliente no válido.');
            $this->redirect('index.php?controller=cliente&action=index');
        }

        $cliente = $this->clienteModel->findById($id);

        if (!$cliente) {
            $this->error('Cliente no encontrado o inactivo.');
            $this->redirect('index.php?controller=cliente&action=index');
        }

        $this->render('clients/form', [
            'title' => 'Editar cliente',
            'cliente' => $cliente
        ]);
    }

    /**
     * Guarda los cambios de un cliente.
     */
    public function update(): void
    {
        $this->ensureLogged();

        if (!$this->isPost()) {
            $this->redirect('index.php?controller=cliente&action=index');
        }

        $id = (int)($_POST['id'] ?? 0);
        $nombre = trim($_POST['nombre'] ?? '');
        $telefono = trim($_POST['telefono'] ?? '');
        $correo = trim($_POST['correo'] ?? '');

        if ($id <= 0 || $nombre === '') {
            $this->error('El nombre del cliente es obligatorio.');
            $this->redirect(
                'index.php?controller=cliente&action=edit&id=' . $id
            );
        }

        if ($correo !== '' && !filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            $this->error('El correo electrónico no tiene un formato válido.');
            $this->redirect(
                'index.php?controller=cliente&action=edit&id=' . $id
            );
        }

        $actualizado = $this->clienteModel->update([
            'id' => $id,
            'nombre' => $nombre,
            'telefono' => $telefono,
            'correo' => $correo
        ]);

        if ($actualizado) {
            $this->success('Datos del cliente actualizados correctamente.');
            $this->redirect(
                'index.php?controller=cliente&action=show&id=' . $id
            );
        }

        $this->error('No fue posible actualizar los datos del cliente.');
        $this->redirect(
            'index.php?controller=cliente&action=edit&id=' . $id
        );
    }
}
