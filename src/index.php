<?php
require_once __DIR__ . '/modelo.php';

/* --------------------------------------------------------------- arranque */
$aviso = '';
$errores = [];
$estadoBD = 'conectada';

try {
    preparar_esquema(conexion());
} catch (Throwable $err) {
    $estadoBD = 'sin conexion';
    $errores[] = 'No se pudo conectar a la base de datos: ' . $err->getMessage();
}

/* --------------------------------------------------------------- acciones */
$accion = $_GET['accion'] ?? 'lista';
$id     = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$buscar = trim($_GET['q'] ?? '');

if ($estadoBD === 'conectada' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $datos = [
        'codigo'      => trim($_POST['codigo'] ?? ''),
        'nombre'      => trim($_POST['nombre'] ?? ''),
        'categoria'   => trim($_POST['categoria'] ?? ''),
        'precio'      => trim($_POST['precio'] ?? ''),
        'existencias' => trim($_POST['existencias'] ?? ''),
    ];
    $errores = validar($datos);

    if (!$errores) {
        try {
            if ($id > 0) {
                actualizar_producto($id, $datos);
                header('Location: ?aviso=actualizado');
            } else {
                crear_producto($datos);
                header('Location: ?aviso=creado');
            }
            exit;
        } catch (PDOException $err) {
            $errores[] = ((int) $err->getCode() === 23000)
                ? 'Ya existe un producto con ese codigo.'
                : 'No se pudo guardar: ' . $err->getMessage();
        }
    }
}

if ($estadoBD === 'conectada' && $accion === 'eliminar' && $id > 0) {
    eliminar_producto($id);
    header('Location: ?aviso=eliminado');
    exit;
}

$avisos = [
    'creado'      => 'Producto agregado al catalogo.',
    'actualizado' => 'Los cambios quedaron guardados.',
    'eliminado'   => 'El producto fue retirado del catalogo.',
];
$aviso = $avisos[$_GET['aviso'] ?? ''] ?? '';

/* --------------------------------------------------------------- datos */
$productos = [];
$cifras    = ['articulos' => 0, 'categorias' => 0, 'existencias' => 0, 'valor' => 0];
$cats      = [];
$editando  = null;

if ($estadoBD === 'conectada') {
    $productos = listar_productos($buscar);
    $cifras    = resumen();
    $cats      = categorias();
    if ($accion === 'editar' && $id > 0) {
        $editando = obtener_producto($id);
    }
}

$form = $editando ?: ['codigo' => '', 'nombre' => '', 'categoria' => '',
                      'precio' => '', 'existencias' => ''];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $errores) {
    $form = $_POST;
}

function e($v): string { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); }
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="generator" content="PHP <?= e(PHP_VERSION) ?>">
<title>Catalogo de productos — Super Selectos</title>
<style>
:root{
  --tinta:#17241c; --verde:#1d6b3f; --verde-claro:#eaf4ee; --borde:#d8e2da;
  --gris:#5d6b62; --fondo:#f6f8f6; --blanco:#fff; --rojo:#9b2c2c; --ambar:#8a5a12;
}
*{box-sizing:border-box}
body{margin:0;background:var(--fondo);color:var(--tinta);
  font-family:system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;font-size:15px;line-height:1.5}
a{color:var(--verde)}
.barra{background:var(--verde);color:#fff;padding:14px 0}
.barra .in{max-width:1080px;margin:0 auto;padding:0 20px;display:flex;
  align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap}
.marca{display:flex;align-items:center;gap:10px}
.marca .logo{width:34px;height:34px;border-radius:8px;background:#fff;color:var(--verde);
  display:grid;place-items:center;font-weight:700;font-size:15px}
.marca b{font-size:17px;letter-spacing:-.01em}
.marca span{display:block;font-size:12px;opacity:.85;font-weight:400}
.estado{font-size:12.5px;background:rgba(255,255,255,.16);padding:5px 11px;border-radius:999px}
.envoltura{max-width:1080px;margin:0 auto;padding:24px 20px 60px}
.cifras{display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:14px;margin-bottom:22px}
.cifra{background:var(--blanco);border:1px solid var(--borde);border-radius:12px;padding:16px 18px}
.cifra .rot{font-size:12px;color:var(--gris);text-transform:uppercase;letter-spacing:.04em}
.cifra .val{font-size:26px;font-weight:650;margin-top:4px;letter-spacing:-.02em}
.columnas{display:grid;grid-template-columns:minmax(0,1fr) 330px;gap:22px;align-items:start}
@media(max-width:860px){.columnas{grid-template-columns:1fr}}
.tarjeta{background:var(--blanco);border:1px solid var(--borde);border-radius:12px;overflow:hidden}
.tarjeta h2{margin:0;padding:15px 18px;font-size:15.5px;border-bottom:1px solid var(--borde)}
.tarjeta .cuerpo{padding:18px}
table{width:100%;border-collapse:collapse;font-size:14px}
th{text-align:left;font-size:11.5px;text-transform:uppercase;letter-spacing:.05em;
  color:var(--gris);padding:10px 18px;background:#fafcfa;border-bottom:1px solid var(--borde)}
td{padding:11px 18px;border-bottom:1px solid #eef3ef}
tr:last-child td{border-bottom:none}
td.num,th.num{text-align:right}
code{font-family:ui-monospace,Menlo,Consolas,monospace;font-size:12.5px;color:var(--gris)}
.pastilla{display:inline-block;background:var(--verde-claro);color:var(--verde);
  padding:2px 9px;border-radius:999px;font-size:12px}
.bajo{color:var(--ambar);font-weight:600}
label{display:block;margin-bottom:13px}
label span{display:block;font-size:12.5px;color:var(--gris);margin-bottom:5px}
input,select{width:100%;padding:9px 11px;border:1px solid var(--borde);border-radius:8px;
  font-size:14px;font-family:inherit;background:#fff}
input:focus,select:focus{outline:none;border-color:var(--verde);box-shadow:0 0 0 3px rgba(29,107,63,.12)}
.btn{display:inline-block;border:none;border-radius:8px;padding:9px 16px;font-size:14px;
  font-family:inherit;cursor:pointer;text-decoration:none}
.btn-verde{background:var(--verde);color:#fff}
.btn-linea{background:#fff;border:1px solid var(--borde);color:var(--tinta)}
.btn-rojo{background:#fff;border:1px solid #e6cccc;color:var(--rojo);padding:5px 10px;font-size:13px}
.acciones{display:flex;gap:8px;align-items:center}
.buscador{display:flex;gap:8px;padding:14px 18px;border-bottom:1px solid var(--borde)}
.aviso{background:var(--verde-claro);border:1px solid #bfdfcb;color:var(--verde);
  padding:11px 15px;border-radius:10px;margin-bottom:18px;font-size:14px}
.error{background:#fdf3f3;border:1px solid #e9cccc;color:var(--rojo);
  padding:13px 15px;border-radius:10px;margin-bottom:18px;font-size:14px}
.error ul{margin:6px 0 0;padding-left:18px}
.vacio{padding:36px 18px;text-align:center;color:var(--gris)}
.pie{max-width:1080px;margin:0 auto;padding:0 20px;color:var(--gris);font-size:12.5px}
.pie code{color:var(--gris)}
</style>
</head>
<body>

<div class="barra">
  <div class="in">
    <div class="marca">
      <div class="logo">SS</div>
      <div>
        <b>Super Selectos</b>
        <span>Catalogo de productos</span>
      </div>
    </div>
    <div class="estado">
      PHP <?= e(PHP_VERSION) ?> &nbsp;·&nbsp; MySQL <?= e($estadoBD) ?>
      &nbsp;·&nbsp; <a href="tienda.php" style="color:#fff">Tienda en linea</a>
    </div>
  </div>
</div>

<div class="envoltura">

  <?php if ($aviso): ?>
    <div class="aviso"><?= e($aviso) ?></div>
  <?php endif; ?>

  <?php if ($errores): ?>
    <div class="error">
      <b>No se pudo completar la operacion</b>
      <ul><?php foreach ($errores as $x): ?><li><?= e($x) ?></li><?php endforeach; ?></ul>
    </div>
  <?php endif; ?>

  <div class="cifras">
    <div class="cifra">
      <div class="rot">Articulos</div>
      <div class="val"><?= e($cifras['articulos']) ?></div>
    </div>
    <div class="cifra">
      <div class="rot">Categorias</div>
      <div class="val"><?= e($cifras['categorias']) ?></div>
    </div>
    <div class="cifra">
      <div class="rot">Unidades en existencia</div>
      <div class="val"><?= number_format($cifras['existencias']) ?></div>
    </div>
    <div class="cifra">
      <div class="rot">Valor del inventario</div>
      <div class="val">$<?= number_format($cifras['valor'], 2) ?></div>
    </div>
  </div>

  <div class="columnas">

    <div class="tarjeta">
      <h2>Productos en catalogo</h2>
      <form class="buscador" method="get">
        <input type="text" name="q" value="<?= e($buscar) ?>"
               placeholder="Buscar por nombre, codigo o categoria">
        <button class="btn btn-verde" type="submit">Buscar</button>
        <?php if ($buscar): ?>
          <a class="btn btn-linea" href="?">Limpiar</a>
        <?php endif; ?>
      </form>

      <?php if (!$productos): ?>
        <div class="vacio">
          <?= $buscar ? 'Ningun producto coincide con la busqueda.' : 'Todavia no hay productos en el catalogo.' ?>
        </div>
      <?php else: ?>
        <table>
          <thead>
            <tr>
              <th>Codigo</th><th>Producto</th><th>Categoria</th>
              <th class="num">Precio</th><th class="num">Existencias</th><th></th>
            </tr>
          </thead>
          <tbody>
          <?php foreach ($productos as $p): ?>
            <tr>
              <td><code><?= e($p['codigo']) ?></code></td>
              <td><?= e($p['nombre']) ?></td>
              <td><span class="pastilla"><?= e($p['categoria']) ?></span></td>
              <td class="num">$<?= number_format((float) $p['precio'], 2) ?></td>
              <td class="num <?= $p['existencias'] < 60 ? 'bajo' : '' ?>">
                <?= number_format((int) $p['existencias']) ?>
              </td>
              <td>
                <div class="acciones">
                  <a class="btn btn-linea" style="padding:5px 10px;font-size:13px"
                     href="?accion=editar&id=<?= (int) $p['id'] ?>">Editar</a>
                  <a class="btn btn-rojo"
                     href="?accion=eliminar&id=<?= (int) $p['id'] ?>"
                     onclick="return confirm('Retirar este producto del catalogo?')">Borrar</a>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </div>

    <div class="tarjeta">
      <h2><?= $editando ? 'Editar producto' : 'Agregar producto' ?></h2>
      <div class="cuerpo">
        <form method="post" action="?<?= $editando ? 'id=' . (int) $editando['id'] : '' ?>">
          <label>
            <span>Codigo</span>
            <input type="text" name="codigo" value="<?= e($form['codigo']) ?>"
                   placeholder="ABR-004" required>
          </label>
          <label>
            <span>Nombre del producto</span>
            <input type="text" name="nombre" value="<?= e($form['nombre']) ?>"
                   placeholder="Maiz blanco, libra" required>
          </label>
          <label>
            <span>Categoria</span>
            <input type="text" name="categoria" list="cats"
                   value="<?= e($form['categoria']) ?>" placeholder="Abarrotes" required>
            <datalist id="cats">
              <?php foreach ($cats as $c): ?><option value="<?= e($c) ?>"><?php endforeach; ?>
            </datalist>
          </label>
          <label>
            <span>Precio unitario</span>
            <input type="number" name="precio" step="0.01" min="0"
                   value="<?= e($form['precio']) ?>" placeholder="1.25" required>
          </label>
          <label>
            <span>Existencias</span>
            <input type="number" name="existencias" min="0"
                   value="<?= e($form['existencias']) ?>" placeholder="100" required>
          </label>

          <div class="acciones">
            <button class="btn btn-verde" type="submit">
              <?= $editando ? 'Guardar cambios' : 'Agregar al catalogo' ?>
            </button>
            <?php if ($editando): ?>
              <a class="btn btn-linea" href="?">Cancelar</a>
            <?php endif; ?>
          </div>
        </form>
      </div>
    </div>

  </div>
</div>

<div class="pie">
  Aplicacion del inquilino <code>super-selectos</code> &nbsp;·&nbsp;
  PHP <?= e(PHP_VERSION) ?> con PDO &nbsp;·&nbsp;
  base de datos MySQL en <code><?= e(getenv('DB_HOST') ?: 'localhost') ?></code> &nbsp;·&nbsp;
  servida por <code><?= e(gethostname()) ?></code>
</div>

</body>
</html>
