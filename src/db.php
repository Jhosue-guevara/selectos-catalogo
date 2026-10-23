<?php
/**
 * Conexion a MySQL.
 *
 * Todas las credenciales llegan por variables de entorno. No hay ninguna
 * cadena de conexion escrita en el codigo, de modo que el repositorio
 * puede ser publico sin exponer nada.
 */

function conexion(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $host   = getenv('DB_HOST')     ?: 'localhost';
    $puerto = getenv('DB_PORT')     ?: '3306';
    $base   = getenv('DB_NAME')     ?: 'selectos';
    $user   = getenv('DB_USER')     ?: 'selectos';
    $clave  = getenv('DB_PASSWORD') ?: '';

    $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $host, $puerto, $base);

    $pdo = new PDO($dsn, $user, $clave, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);

    return $pdo;
}

/**
 * Crea la tabla y carga datos de ejemplo la primera vez que arranca.
 * Asi el despliegue no necesita un paso manual de migracion.
 */
function preparar_esquema(PDO $pdo): void
{
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS productos (
            id          INT AUTO_INCREMENT PRIMARY KEY,
            codigo      VARCHAR(32)   NOT NULL UNIQUE,
            nombre      VARCHAR(120)  NOT NULL,
            categoria   VARCHAR(60)   NOT NULL,
            precio      DECIMAL(10,2) NOT NULL DEFAULT 0,
            existencias INT           NOT NULL DEFAULT 0,
            creado      TIMESTAMP     DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    $hay = (int) $pdo->query('SELECT COUNT(*) FROM productos')->fetchColumn();
    if ($hay === 0) {
        $pdo->exec("
            INSERT INTO productos (codigo, nombre, categoria, precio, existencias) VALUES
            ('ABR-001', 'Frijol rojo de seda, libra', 'Abarrotes', 1.35, 240),
            ('ABR-002', 'Arroz precocido, libra',     'Abarrotes', 0.95, 310),
            ('ABR-003', 'Azucar blanca, libra',       'Abarrotes', 0.80, 280),
            ('LAC-001', 'Leche entera, litro',        'Lacteos',   1.80, 120),
            ('LAC-002', 'Queso duro blandito, libra', 'Lacteos',   4.25,  48),
            ('PAN-001', 'Pan frances, unidad',        'Panaderia', 0.15, 600),
            ('PAN-002', 'Quesadilla, unidad',         'Panaderia', 0.60, 150),
            ('BEB-001', 'Horchata en polvo, bolsa',   'Bebidas',   2.10,  95)
        ");
    }
}
