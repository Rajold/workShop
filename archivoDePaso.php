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