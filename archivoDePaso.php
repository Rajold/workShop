CREATE TABLE clientes (
id INT(11) NOT NULL AUTO_INCREMENT,
nombre VARCHAR(200) NOT NULL,
telefono VARCHAR(20) DEFAULT NULL,
correo VARCHAR(150) DEFAULT NULL,
observaciones TEXT DEFAULT NULL,
estado ENUM('activo', 'inactivo') NOT NULL DEFAULT 'activo',
fecha_creacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
fecha_actualizacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
ON UPDATE CURRENT_TIMESTAMP,

PRIMARY KEY (id),
KEY idx_clientes_nombre (nombre),
KEY idx_clientes_telefono (telefono)

) ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_unicode_ci;



ALTER TABLE vehiculos
ADD COLUMN cliente_id INT(11) DEFAULT NULL AFTER telefono,
ADD INDEX idx_vehiculos_cliente (cliente_id),
ADD CONSTRAINT fk_vehiculos_cliente
FOREIGN KEY (cliente_id)
REFERENCES clientes(id)
ON UPDATE CASCADE
ON DELETE RESTRICT;

CREATE TABLE movimientos_credito_clientes (
id BIGINT NOT NULL AUTO_INCREMENT,
cliente_id INT(11) NOT NULL,
caso_id INT(11) NOT NULL,
tipo ENUM('generado', 'aplicado') NOT NULL,
monto DECIMAL(14,2) NOT NULL,
descripcion VARCHAR(255) DEFAULT NULL,
registrado_por INT(11) NOT NULL,
fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

PRIMARY KEY (id),

INDEX idx_credito_cliente (cliente_id),
INDEX idx_credito_caso (caso_id),
INDEX idx_credito_usuario (registrado_por),

CONSTRAINT fk_credito_cliente
FOREIGN KEY (cliente_id)
REFERENCES clientes(id)
ON UPDATE CASCADE
ON DELETE RESTRICT,

CONSTRAINT fk_credito_caso
FOREIGN KEY (caso_id)
REFERENCES casos(id)
ON UPDATE CASCADE
ON DELETE RESTRICT,

CONSTRAINT fk_credito_usuario
FOREIGN KEY (registrado_por)
REFERENCES usuarios(id)
ON UPDATE CASCADE
ON DELETE RESTRICT,

CONSTRAINT chk_credito_monto
CHECK (monto > 0)

) ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_unicode_ci;




ALTER TABLE movimientos_credito_clientes
ADD COLUMN token_operacion CHAR(32) DEFAULT NULL,
ADD UNIQUE KEY uq_credito_token (token_operacion);

sudo /opt/lampp/bin/mysql -u root

limpiar caja y banco

START TRANSACTION;

-- Eliminar pagos de reparaciones vinculados a movimientos
DELETE FROM pagos_casos;

-- Eliminar pagos de compras de inventario
DELETE FROM pagos_compra_inventario;

-- Eliminar pagos de obligaciones
DELETE FROM pagos_obligaciones_compras;

-- Eliminar transferencias financieras
DELETE FROM transferencias_financieras;

-- Eliminar registros de financiación de compras
DELETE FROM financiacion_compras_caso;

-- Eliminar movimientos financieros
DELETE FROM movimientos_financieros;

COMMIT;


comprobación

SELECT 'pagos_casos' AS tabla, COUNT(*) AS registros FROM pagos_casos
UNION ALL
SELECT 'pagos_compra_inventario', COUNT(*) FROM pagos_compra_inventario
UNION ALL
SELECT 'pagos_obligaciones_compras', COUNT(*) FROM pagos_obligaciones_compras
UNION ALL
SELECT 'transferencias_financieras', COUNT(*) FROM transferencias_financieras
UNION ALL
SELECT 'financiacion_compras_caso', COUNT(*) FROM financiacion_compras_caso
UNION ALL
SELECT 'movimientos_financieros', COUNT(*) FROM movimientos_financieros;



insertar datos caja base64_encode

START TRANSACTION;

INSERT INTO movimientos_financieros
(
    cuenta_id,
    tipo,
    sentido,
    monto,
    descripcion,
    fecha_movimiento,
    registrado_por,
    referencia
)
VALUES
(
    1,
    'apertura',
    'entrada',
    150000.00,
    'Saldo de apertura inicial de Caja',
    NOW(),
    3,
    'APERTURA-CAJA-2026'
),
(
    2,
    'apertura',
    'entrada',
    700000.00,
    'Saldo de apertura inicial de Banco',
    NOW(),
    3,
    'APERTURA-BANCO-2026'
);

COMMIT;


Verificar los saldos calculados

SELECT
    id,
    cuenta_id,
    tipo,
    sentido,
    monto,
    descripcion,
    fecha_movimiento,
    registrado_por,
    referencia
FROM movimientos_financieros
WHERE tipo = 'apertura'
ORDER BY id DESC;


Verificar los saldos calculados

SELECT
    c.id,
    c.nombre,
    COALESCE(
        SUM(
            CASE
                WHEN mf.sentido = 'entrada' THEN mf.monto
                WHEN mf.sentido = 'salida' THEN -mf.monto
                ELSE 0
            END
        ), 0
    ) AS saldo_actual
FROM cuentas_financieras c
LEFT JOIN movimientos_financieros mf
    ON mf.cuenta_id = c.id
GROUP BY c.id, c.nombre
ORDER BY c.id;

actual
753000