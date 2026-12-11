<?php
/**
 * Conexion con RabbitMQ y publicacion de eventos priorizados.
 *
 * La prioridad de cada evento esta definida aqui, en el codigo fuente,
 * y viaja en la propiedad "priority" del mensaje AMQP. La cola se declara
 * con x-max-priority = 10 para que RabbitMQ entregue primero los urgentes.
 */
require_once __DIR__ . '/../vendor/autoload.php';

use PhpAmqpLib\Connection\AMQPStreamConnection;
use PhpAmqpLib\Message\AMQPMessage;
use PhpAmqpLib\Wire\AMQPTable;

const TENANT = 'super-selectos';

/**
 * SLA estandar: solo dos eventos son prioritarios.
 * 0 significa sin prioridad (carga normal).
 */
const PRIORIDADES = [
    'compra'     => 10,
    'devolucion' => 5,
    'registro'   => 0,
    'consulta'   => 0,
];

function cola_nombre(): string
{
    return getenv('COLA_EVENTOS') ?: 'eventos-selectos';
}

function amqp_conectar(): AMQPStreamConnection
{
    return new AMQPStreamConnection(
        getenv('AMQP_HOST') ?: 'rabbitmq-service',
        (int) (getenv('AMQP_PORT') ?: 5672),
        getenv('AMQP_USER') ?: 'guest',
        getenv('AMQP_PASS') ?: 'guest'
    );
}

/** Declara la cola con prioridades. Devuelve [nombre, mensajes, consumidores]. */
function declarar_cola($canal): array
{
    return $canal->queue_declare(
        cola_nombre(), false, true, false, false, false,
        new AMQPTable(['x-max-priority' => 10])
    );
}

function publicar_evento(string $tipo, array $datos): array
{
    if (!array_key_exists($tipo, PRIORIDADES)) {
        throw new InvalidArgumentException("Tipo de evento desconocido: $tipo");
    }
    $prioridad = PRIORIDADES[$tipo];
    $evento = [
        'id'        => bin2hex(random_bytes(8)),
        'tenant'    => TENANT,
        'tipo'      => $tipo,
        'prioridad' => $prioridad,
        'datos'     => $datos,
        'creado'    => date('c'),
    ];

    $cnx = amqp_conectar();
    $canal = $cnx->channel();
    declarar_cola($canal);

    $mensaje = new AMQPMessage(json_encode($evento, JSON_UNESCAPED_UNICODE), [
        'content_type'  => 'application/json',
        'delivery_mode' => AMQPMessage::DELIVERY_MODE_PERSISTENT,
        'priority'      => $prioridad,
        'message_id'    => $evento['id'],
    ]);
    $canal->basic_publish($mensaje, '', cola_nombre());

    $canal->close();
    $cnx->close();
    return $evento;
}

function estado_cola(): array
{
    $cnx = amqp_conectar();
    $canal = $cnx->channel();
    [$nombre, $mensajes, $consumidores] = declarar_cola($canal);
    $canal->close();
    $cnx->close();
    return ['cola' => $nombre, 'mensajes' => $mensajes, 'consumidores' => $consumidores];
}
