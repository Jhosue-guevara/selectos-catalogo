<?php require_once __DIR__ . '/cola.php'; ?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Tienda en linea — Super Selectos</title>
<style>
body{margin:0;background:#f6f8f6;color:#17241c;font-family:system-ui,Segoe UI,Roboto,sans-serif;font-size:15px}
.barra{background:#1d6b3f;color:#fff;padding:14px 20px;display:flex;justify-content:space-between;align-items:center}
.barra a{color:#fff}
.caja{max-width:960px;margin:24px auto;padding:0 20px;display:grid;grid-template-columns:1fr 1fr;gap:18px}
@media(max-width:800px){.caja{grid-template-columns:1fr}}
.tarjeta{background:#fff;border:1px solid #d8e2da;border-radius:12px;padding:18px}
h2{margin:0 0 12px;font-size:16px}
label{display:block;font-size:12.5px;color:#5d6b62;margin:8px 0 4px}
input{width:100%;box-sizing:border-box;padding:8px 10px;border:1px solid #d8e2da;border-radius:8px}
.botones{display:flex;flex-wrap:wrap;gap:8px;margin-top:14px}
button{border:none;border-radius:8px;padding:9px 14px;cursor:pointer;background:#1d6b3f;color:#fff;font-size:14px}
button.sin{background:#fff;color:#17241c;border:1px solid #d8e2da}
.cola{font-size:34px;font-weight:650}
ul{list-style:none;padding:0;margin:0;font-size:13px;max-height:320px;overflow:auto}
li{padding:6px 0;border-bottom:1px solid #eef3ef}
code{color:#5d6b62}
</style>
</head>
<body>
<div class="barra">
  <b>Super Selectos · Tienda en linea</b>
  <a href="index.php">Catalogo</a>
</div>
<div class="caja">
  <div class="tarjeta">
    <h2>Realizar una accion</h2>
    <label>Nombre</label><input id="nombre" value="Cliente de prueba">
    <label>Correo</label><input id="email" value="cliente@correo.sv">
    <label>Producto (codigo)</label><input id="producto" value="ABR-001">
    <label>Cantidad</label><input id="cantidad" type="number" value="1" min="1">
    <div class="botones">
      <?php foreach (PRIORIDADES as $tipo => $prioridad): ?>
        <button class="<?= $prioridad > 0 ? '' : 'sin' ?>" onclick="enviar('<?= $tipo ?>')">
          <?= ucfirst($tipo) ?> · prioridad <?= $prioridad ?>
        </button>
      <?php endforeach; ?>
    </div>
  </div>
  <div class="tarjeta">
    <h2>Cola <code><?= htmlspecialchars(cola_nombre()) ?></code></h2>
    <div class="cola" id="cola">–</div>
    <div style="font-size:13px;color:#5d6b62">mensajes esperando · <span id="consumidores">–</span> workers conectados</div>
    <h2 style="margin-top:16px">Eventos enviados</h2>
    <ul id="lista"></ul>
  </div>
</div>
<script>
async function enviar(tipo) {
  const datos = {};
  for (const c of ['nombre','email','producto','cantidad']) datos[c] = document.getElementById(c).value;
  const r = await fetch('api.php', {method:'POST', headers:{'Content-Type':'application/json'},
                                    body: JSON.stringify({tipo, datos})});
  const j = await r.json();
  const li = document.createElement('li');
  li.textContent = r.ok ? `${new Date().toLocaleTimeString()} · ${tipo} · prioridad ${j.evento.prioridad} · id ${j.evento.id}`
                        : `Error: ${j.error}`;
  document.getElementById('lista').prepend(li);
}
async function estado() {
  try {
    const j = await (await fetch('api.php')).json();
    document.getElementById('cola').textContent = j.mensajes;
    document.getElementById('consumidores').textContent = j.consumidores;
  } catch (e) {}
}
estado(); setInterval(estado, 2000);
</script>
</body>
</html>
