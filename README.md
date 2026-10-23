# Catalogo de productos — Super Selectos

Aplicacion web del inquilino `super-selectos` de la plataforma PaaS.
CRUD completo de productos sobre una base de datos MySQL administrada.

## Stack

| Capa | Tecnologia |
|---|---|
| Lenguaje | PHP 8.3 |
| Acceso a datos | PDO con consultas preparadas |
| Servidor | Apache 2.4 |
| Base de datos | MySQL 8 |

Sin framework: el profesor pidio una plataforma construida con tecnologia
clasica, de modo que la comparacion con la aplicacion moderna sea real.

## Variables de entorno

Ninguna credencial esta escrita en el codigo. La aplicacion las toma del
entorno, que la plataforma inyecta desde el `values.yaml` del cliente.

| Variable | Para que sirve |
|---|---|
| `DB_HOST` | Servidor de MySQL |
| `DB_PORT` | Puerto, 3306 por omision |
| `DB_NAME` | Nombre de la base |
| `DB_USER` | Usuario |
| `DB_PASSWORD` | Contrasena |

## Funciones

- Listado de productos con buscador por nombre, codigo o categoria
- Alta, edicion y baja de productos
- Resumen del inventario: articulos, categorias, unidades y valor total
- Aviso visual cuando las existencias bajan de 60 unidades

La tabla se crea sola en el primer arranque, con datos de ejemplo.

## Prueba local

```
docker build -t selectos-php .
docker run -p 8081:80 \
  -e DB_HOST=host.docker.internal -e DB_NAME=selectos \
  -e DB_USER=selectos -e DB_PASSWORD=clave selectos-php
```
