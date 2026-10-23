<?php
require_once __DIR__ . '/db.php';

/** Las cuatro operaciones del CRUD, con consultas preparadas. */

function listar_productos(string $busqueda = ''): array
{
    $pdo = conexion();

    if ($busqueda !== '') {
        $st = $pdo->prepare(
            'SELECT * FROM productos
             WHERE nombre LIKE :q OR codigo LIKE :q OR categoria LIKE :q
             ORDER BY categoria, nombre'
        );
        $st->execute([':q' => '%' . $busqueda . '%']);
        return $st->fetchAll();
    }

    return $pdo->query('SELECT * FROM productos ORDER BY categoria, nombre')->fetchAll();
}

function obtener_producto(int $id): ?array
{
    $st = conexion()->prepare('SELECT * FROM productos WHERE id = :id');
    $st->execute([':id' => $id]);
    $fila = $st->fetch();
    return $fila ?: null;
}

function crear_producto(array $d): void
{
    $st = conexion()->prepare(
        'INSERT INTO productos (codigo, nombre, categoria, precio, existencias)
         VALUES (:codigo, :nombre, :categoria, :precio, :existencias)'
    );
    $st->execute([
        ':codigo'      => $d['codigo'],
        ':nombre'      => $d['nombre'],
        ':categoria'   => $d['categoria'],
        ':precio'      => $d['precio'],
        ':existencias' => $d['existencias'],
    ]);
}

function actualizar_producto(int $id, array $d): void
{
    $st = conexion()->prepare(
        'UPDATE productos
         SET codigo = :codigo, nombre = :nombre, categoria = :categoria,
             precio = :precio, existencias = :existencias
         WHERE id = :id'
    );
    $st->execute([
        ':id'          => $id,
        ':codigo'      => $d['codigo'],
        ':nombre'      => $d['nombre'],
        ':categoria'   => $d['categoria'],
        ':precio'      => $d['precio'],
        ':existencias' => $d['existencias'],
    ]);
}

function eliminar_producto(int $id): void
{
    $st = conexion()->prepare('DELETE FROM productos WHERE id = :id');
    $st->execute([':id' => $id]);
}

/** Cifras para las tarjetas de la pagina principal. */
function resumen(): array
{
    $pdo = conexion();
    return [
        'articulos'   => (int)   $pdo->query('SELECT COUNT(*) FROM productos')->fetchColumn(),
        'categorias'  => (int)   $pdo->query('SELECT COUNT(DISTINCT categoria) FROM productos')->fetchColumn(),
        'existencias' => (int)   $pdo->query('SELECT COALESCE(SUM(existencias),0) FROM productos')->fetchColumn(),
        'valor'       => (float) $pdo->query('SELECT COALESCE(SUM(precio*existencias),0) FROM productos')->fetchColumn(),
    ];
}

function categorias(): array
{
    return conexion()
        ->query('SELECT DISTINCT categoria FROM productos ORDER BY categoria')
        ->fetchAll(PDO::FETCH_COLUMN);
}

/** Comprueba el formulario antes de tocar la base de datos. */
function validar(array $f): array
{
    $e = [];

    if (trim($f['codigo'] ?? '') === '') {
        $e[] = 'El codigo es obligatorio.';
    } elseif (!preg_match('/^[A-Za-z0-9\-]{2,32}$/', $f['codigo'])) {
        $e[] = 'El codigo solo admite letras, numeros y guiones.';
    }

    if (trim($f['nombre'] ?? '') === '') {
        $e[] = 'El nombre es obligatorio.';
    }
    if (trim($f['categoria'] ?? '') === '') {
        $e[] = 'La categoria es obligatoria.';
    }
    if (!is_numeric($f['precio'] ?? null) || (float) $f['precio'] < 0) {
        $e[] = 'El precio debe ser un numero positivo.';
    }
    if (!ctype_digit((string) ($f['existencias'] ?? ''))) {
        $e[] = 'Las existencias deben ser un numero entero.';
    }

    return $e;
}
