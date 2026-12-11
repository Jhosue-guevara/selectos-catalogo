<?php
/**
 * Consumidor de eventos de Super Selectos.
 *
 * Lee la cola de a un mensaje (prefetch 1), simula el procesamiento,
 * aplica el efecto real en MySQL y confirma (ACK). Escribe en la salida
 * estandar el id, la prioridad y el tenant de cada evento procesado.
 * KEDA escala este proceso segun la longitud de la cola.
 */
require_once '/var/www/html/cola.php';
require_once '/var/www/html/db.php';

$procesoMs = (int) (getenv('PROCESO_MS') ?: 2000);
$tenant = getenv('TENANT') ?: TENANT;
$pod = gethostname();

function log_linea(string $texto): void
{
    fwrite(STDOUT, date('H:i:s') . ' ' . $texto . PHP_EOL);
}

function preparar_tablas(PDO $pdo): void
{
    $pdo->exec("CREATE TABLE IF NOT EXISTS clientes (
        id INT AUTO_INCREMENT PRIMARY KEY,
        nombre VARCHAR(120) NOT NULL,
        email VARCHAR(160) NOT NULL,
        creado TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $pdo->exec("CREATE TABLE IF NOT EXISTS eventos_procesados (
        id VARCHAR(32) PRIMARY KEY,
        tipo VARCHAR(30) NOT NULL,
        prioridad INT NOT NULL,
        pod VARCHAR(80) NOT NULL,
        procesado TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}

function aplicar_evento(?PDO $pdo, array $ev, string $pod): void
{
    if ($pdo === null) {
        return;
    }
    $d = $ev['datos'] ?? [];
    $cantidad = max(1, (int) ($d['cantidad'] ?? 1));
    switch ($ev['tipo']) {
        case 'registro':
            $pdo->prepare('INSERT INTO clientes (nombre, email) VALUES (?, ?)')
                ->execute([$d['nombre'] ?? 'Cliente', $d['email'] ?? 'sin-correo']);
            break;
        case 'compra':
            $pdo->prepare('UPDATE productos SET existencias = GREATEST(existencias - ?, 0) WHERE codigo = ?')
                ->execute([$cantidad, $d['producto'] ?? '']);
            break;
        case 'devolucion':
            $pdo->prepare('UPDATE productos SET existencias = existencias + ? WHERE codigo = ?')
                ->execute([$cantidad, $d['producto'] ?? '']);
            break;
    }
    $pdo->prepare('INSERT IGNORE INTO eventos_procesados (id, tipo, prioridad, pod) VALUES (?, ?, ?, ?)')
        ->execute([$ev['id'], $ev['tipo'], (int) $ev['prioridad'], $pod]);
}

// La base es opcional: si no responde, el worker sigue consumiendo.
$pdo = null;
try {
    $pdo = conexion();
    preparar_tablas($pdo);
} catch (Throwable $e) {
    log_linea("[$tenant] aviso: sin base de datos (" . $e->getMessage() . ")");
    $pdo = null;
}

while (true) {
    try {
        $cnx = amqp_conectar();
        $canal = $cnx->channel();
        declarar_cola($canal);
        $canal->basic_qos(null, 1, null);
        log_linea("[$tenant] worker $pod escuchando " . cola_nombre() . " (proceso {$procesoMs} ms)");

        $canal->basic_consume(cola_nombre(), '', false, false, false, false,
            function ($msg) use ($pdo, $procesoMs, $tenant, $pod) {
                $ev = json_decode($msg->getBody(), true) ?: [];
                $prioridad = $msg->has('priority') ? (int) $msg->get('priority') : 0;
                usleep($procesoMs * 1000);
                try {
                    aplicar_evento($pdo, $ev, $pod);
                } catch (Throwable $e) {
                    log_linea("[$tenant] error al aplicar " . ($ev['id'] ?? '?') . ': ' . $e->getMessage());
                }
                $msg->ack();
                log_linea(sprintf('[%s] [prioridad %2d] %-10s id=%s procesado por %s',
                    $tenant, $prioridad, $ev['tipo'] ?? '?', $ev['id'] ?? '?', $pod));
            });

        while ($canal->is_consuming()) {
            $canal->wait();
        }
    } catch (Throwable $e) {
        log_linea("[$tenant] conexion perdida: " . $e->getMessage() . ' - reintento en 3 s');
        sleep(3);
    }
}
