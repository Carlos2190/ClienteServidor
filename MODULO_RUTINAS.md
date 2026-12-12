# Módulo: Gestionar Rutinas de Ejercicios (Grupo #3)

Permite crear rutinas para los miembros del gimnasio y administrar los ejercicios de cada una.

## Ejecutar en dos nodos (Windows, Linux o macOS)

Requisito: Docker Desktop.

```
docker compose up -d --build
```

Abrir <http://localhost:8080> y entrar a **Rutinas**.

| Nodo | IP | Contiene |
|---|---|---|
| 1 - Cliente | `172.28.0.10` | Nginx con CSS/JS. No tiene PHP ni acceso a la base de datos |
| 2 - Servidor | `172.28.0.20` | PHP (router, controladores, modelos, vistas) y PostgreSQL |

```
Navegador ──► NODO 1 cliente ──HTTP──► NODO 2 servidor ──► PostgreSQL (127.0.0.1)
              172.28.0.10              172.28.0.20
```

El servidor no publica puertos: solo se llega a él por la red, desde el nodo cliente.
PostgreSQL escucha solo dentro del nodo servidor, así que el cliente no puede consultarlo directamente.

Sin Docker, la aplicación se ejecuta como indica el `README.md`. La conexión se puede ajustar con las
variables de entorno `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER` y `DB_PASS`.
Si la base ya existía, se debe volver a ejecutar `database/schema.sql` para crear las tablas nuevas.

### Comandos para ver la comunicación

| Qué muestra | Comando |
|---|---|
| IP de cada nodo | `docker network inspect clienteservidor_red-gimnasio` |
| Peticiones cliente → servidor | `docker compose logs -f cliente` |
| Petición directa entre nodos | `docker compose exec cliente curl -I "http://172.28.0.20/index.php?controller=routine"` |
| La base no es accesible desde el cliente | `docker compose exec cliente nc -zv -w 2 172.28.0.20 5432` |
| Servidor caído | `docker compose pause servidor` (volver con `unpause`) |
| Reiniciar los datos | `docker compose down -v` |

## Archivos del módulo

| Capa | Archivo |
|---|---|
| Base de datos | `database/schema.sql`: tablas `routines` y `routine_exercises` |
| Modelo | `models/Routine.php` |
| Controlador | `controllers/RoutineController.php` |
| Vistas | `views/routines/` |
| Router y menú | `public/index.php`, `views/layouts/header.php` |
| Nodos | `docker-compose.yml`, `docker/` |

El módulo sigue el mismo estilo del proyecto: el cliente solo envía peticiones HTTP y muestra el
resultado; la validación, la lógica y los datos están en el servidor.

## Seguridad

| Riesgo | Control |
|---|---|
| Inyección SQL | Todas las consultas del módulo usan sentencias preparadas |
| XSS | Los textos se escapan con `htmlspecialchars`; los números se convierten a entero |
| CSRF | Crear, editar y eliminar exigen POST y un token de sesión |
| Datos inválidos | Validación en el servidor y restricciones `CHECK` en la base |
| Fuga de información | El detalle de los errores va al log, no al navegador |

En el código existente se corrigió además un XSS reflejado en `public/index.php`
(el parámetro `action` se imprimía sin escapar).

## Resultados del pipeline DevSecOps

El pipeline (`.github/workflows/`) no fue modificado. Resultados al analizar el módulo:

| Control | Resultado | Interpretación |
|---|---|---|
| Sintaxis PHP | Sin errores | |
| PHPStan nivel 5 | Sin errores | Con PHPStan 2 el paso del pipeline falla por dos opciones obsoletas en `phpstan.neon`; el resultado es de una ejecución sin ese archivo |
| PHP_CodeSniffer (PSR-12) | 1 error y 1 advertencia por archivo | Falta de *namespace* e inclusión con `require_once`: son convenciones del proyecto |
| `composer audit` | Sin vulnerabilidades | |
| Credenciales en `config/` | Ninguna | |
| Esquema en PostgreSQL 14 | Correcto | |
| Funciones peligrosas | Alerta: **falso positivo** | El patrón `exec` coincide con `->execute()`, que es la sentencia preparada de PDO |
| Salidas sin sanitizar | Alerta: **falso positivo** en este módulo | El patrón marca todo `echo` sin `htmlspecialchars`, incluso textos fijos y enteros `(int)` |
| Consultas sin *prepare* | **El control no se ejecuta** | `grep` interpreta `->query(` como una opción y termina con error. Revisado a mano: el módulo no usa `query()` |

Varios pasos usan `continue-on-error`, por lo que un pipeline en verde no significa cero alertas:
hay que abrir el log de cada paso.
