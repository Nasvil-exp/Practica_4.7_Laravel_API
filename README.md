
# Práctica 4.7 – API REST de academias y cursos

Proyecto realizado para el módulo de Desarrollo Web en Entorno Servidor de 2.º DAW (IES Celia Viñas).

El objetivo de esta práctica es desarrollar una API REST con Laravel que permita gestionar academias, cursos y matrículas de estudiantes. La API utiliza una base de datos MySQL, autenticación mediante tokens de Sanctum y respuestas en formato JSON.

## Tecnologías utilizadas

- Laravel 13 y PHP 8.5.
- Laravel Sanctum para la autenticación.
- Eloquent ORM para los modelos y las relaciones.
- MySQL 8.4 como base de datos.
- Docker y Laravel Sail para el entorno de desarrollo.
- Postman para las pruebas de la API.
- Git y GitHub para el control de versiones.

## Instalación y puesta en marcha

### 1. Clonar el repositorio

```bash
git clone https://github.com/Nasvil-exp/Practica_4.7_Laravel_API.git
cd Practica_4.7_Laravel_API
```

### 2. Instalar las dependencias y preparar el entorno

Se necesita Docker con Docker Compose, Git, PHP compatible con las dependencias (se recomienda PHP 8.5) y Composer para la instalación inicial.

```powershell
composer install
Copy-Item .env.example .env
```

El comando `Copy-Item` está pensado para PowerShell. En Linux o macOS se puede utilizar `cp .env.example .env`. Si ya existe un archivo `.env`, no es necesario sustituirlo.

Configurar o añadir las siguientes variables en `.env`, sin duplicar las existentes:

```dotenv
APP_ENV=local
APP_DEBUG=false
APP_URL=http://localhost:8083
APP_PORT=8083

DB_CONNECTION=mysql
DB_HOST=mysql
DB_PORT=3306
DB_DATABASE=laravel
DB_USERNAME=sail
DB_PASSWORD=password
FORWARD_DB_PORT=3307

WWWUSER=1000
WWWGROUP=1000
CACHE_STORE=database
```

Los valores de la base de datos son para el entorno local de desarrollo. El archivo `.env` no se debe subir al repositorio.

### 3. Iniciar los contenedores y ejecutar las migraciones

Con Docker iniciado, ejecutar:

```bash
docker compose up -d --build
docker compose exec laravel.test php artisan key:generate
docker compose exec laravel.test php artisan migrate
docker compose exec laravel.test php artisan config:clear
```

Si MySQL todavía está iniciándose, esperar a que esté disponible antes de ejecutar las migraciones.

La API estará disponible en:

http://localhost:8083/api

Para consultar las rutas disponibles:

```bash
docker compose exec laravel.test php artisan route:list --path=api
```

## Base de datos y relaciones

| Tabla | Función |
| --- | --- |
| `users` | Usuarios que pueden gestionar academias. |
| `academies` | Academias asociadas a un propietario. |
| `courses` | Cursos asociados a una academia. |
| `students` | Datos de los estudiantes. |
| `course_student` | Tabla pivote que almacena las matrículas y su fecha (`enrolled_at`). |
| `personal_access_tokens` | Tokens de autenticación gestionados por Sanctum. |

Las relaciones principales son:

- **User – Academy (1:N):** un usuario puede tener varias academias.
- **Academy – Course (1:N):** una academia puede tener varios cursos.
- **Course – Student (N:M):** un estudiante puede matricularse en varios cursos y un curso puede tener varios estudiantes.

La tabla pivote tiene una restricción única sobre `course_id` y `student_id` para evitar matrículas duplicadas. Las claves foráneas y el borrado en cascada mantienen la integridad de las relaciones.

## Endpoints de la API

Todas las rutas de las siguientes tablas tienen el prefijo `/api`. Los identificadores entre llaves se sustituyen por el ID correspondiente.

### Autenticación (R2)

| Método | Ruta | Acceso |
| --- | --- | --- |
| POST | `/register` | Público |
| POST | `/login` | Público |
| POST | `/logout` | Autenticado |
| GET | `/user` | Autenticado |

El registro y el inicio de sesión devuelven los datos del usuario y un token. Para acceder a una ruta protegida se envía el token en la cabecera:

```http
Authorization: Bearer TOKEN
Accept: application/json
```

Al cerrar sesión se revoca únicamente el token utilizado en la petición.

### Academias (R3)

| Método | Ruta | Función | Acceso |
| --- | --- | --- | --- |
| GET | `/academies` | Listar academias | Autenticado |
| GET | `/academies/{academy}` | Consultar una academia | Autenticado |
| POST | `/academies` | Crear una academia | Autenticado |
| PUT / PATCH | `/academies/{academy}` | Actualizar una academia | Propietario |
| DELETE | `/academies/{academy}` | Eliminar una academia | Propietario |

### Cursos (R4)

| Método | Ruta | Función | Acceso |
| --- | --- | --- | --- |
| GET | `/courses` | Listar cursos | Autenticado |
| GET | `/courses/{course}` | Consultar un curso | Autenticado |
| POST | `/courses` | Crear un curso | Propietario de la academia |
| PUT / PATCH | `/courses/{course}` | Actualizar un curso | Propietario de la academia |
| DELETE | `/courses/{course}` | Eliminar un curso | Propietario de la academia |

### Consultas y matrículas (R5)

| Método | Ruta | Función | Acceso |
| --- | --- | --- | --- |
| GET | `/academy/{academy}/courses` | Consultar los cursos de una academia | Público |
| GET | `/course/{course}/students` | Consultar los estudiantes de un curso | Autenticado |
| POST | `/courses/{course}/enroll/{student}` | Matricular a un estudiante | Propietario de la academia |
| DELETE | `/courses/{course}/unenroll/{student}` | Desmatricular a un estudiante | Propietario de la academia |

La matriculación y la desmatriculación se realizan mediante `attach()` y `detach()` de Eloquent. Al desmatricular a un estudiante se elimina únicamente su relación con el curso, no el estudiante.

## Seguridad y mejoras adicionales

Además de los requisitos principales de la práctica, se han implementado las siguientes mejoras:

- Contraseñas almacenadas mediante hash y rutas protegidas con Sanctum.
- Validación de los datos y comprobación de los permisos del propietario.
- Límite de cinco intentos fallidos de login por combinación de correo e IP durante una ventana de 60 segundos. Al superar el límite, la API devuelve `429 Too Many Requests`.
- Control de matrículas duplicadas y del aforo máximo de los cursos.
- Transacciones y bloqueos de registros mediante `DB::transaction()` y `lockForUpdate()` para coordinar las matriculaciones y los cambios de capacidad concurrentes.
- Impedir reducir la capacidad de un curso por debajo del número de estudiantes matriculados.
- Cálculo automático de `enrolled_students` y `available_places`, sin añadir columnas redundantes a la base de datos.
- Gestión de errores JSON, incluso si el cliente no solicita explícitamente ese formato. Con `APP_DEBUG=false` se evita mostrar trazas y detalles internos en las respuestas.

### Códigos HTTP utilizados

| Código | Significado |
| --- | --- |
| 200 | Operación realizada correctamente. |
| 201 | Recurso creado correctamente. |
| 204 | Recurso eliminado sin contenido en la respuesta. |
| 401 | Credenciales incorrectas o falta de autenticación. |
| 403 | El usuario no tiene permiso para realizar la operación. |
| 404 | El recurso o la matrícula no existe. |
| 409 | Conflicto, como una matrícula duplicada o un curso lleno. |
| 422 | Error de validación de los datos. |
| 429 | Demasiados intentos de inicio de sesión. |

## Pruebas con Postman

La colección final se encuentra en la carpeta `postman/`, en el archivo `Practica4.7_final.postman_collection.json`.

Contiene 60 peticiones y 102 comprobaciones automáticas, organizadas por requisitos y mejoras de seguridad.

### Preparar los estudiantes de prueba

No se ha implementado un CRUD de estudiantes, ya que no es necesario para los requisitos de la práctica.

Para ejecutar la colección en una base de datos nueva, crear dos estudiantes de prueba mediante Tinker:

```bash
docker compose exec laravel.test php artisan tinker
```

Dentro de Tinker, ejecutar cada una de estas líneas:

```php
$student1 = App\Models\Student::firstOrCreate(['email' => 'daniel@example.com'], ['name' => 'Daniel', 'surname' => 'García López', 'phone' => '612345678', 'date_of_birth' => '2004-05-15']);
$student2 = App\Models\Student::firstOrCreate(['email' => 'pablo@example.com'], ['name' => 'Pablo', 'surname' => 'Martínez López', 'phone' => '623456789', 'date_of_birth' => '2005-03-12']);
$student1->id;
$student2->id;
exit
```

Anotar los dos identificadores que devuelve Tinker.

### Ejecutar la colección

1. Importar el archivo JSON en Postman.
2. Abrir la pestaña **Variables** de la colección y comprobar `base_url` (`http://localhost:8083/api`).
3. Configurar `student_id` y `student_id2` con los identificadores de los dos estudiantes existentes y distintos.
4. Seleccionar **No Environment**, pulsar **Run** y ejecutar todas las peticiones en orden, con una iteración y sin retraso.
5. Comprobar los resultados de las pruebas.

Los usuarios de prueba, tokens e identificadores de academias y cursos se generan automáticamente. Al finalizar correctamente, la colección elimina los cursos y academias que ha creado y revoca los tokens utilizados. Los usuarios de prueba permanecen en la base de datos.

No es necesario copiar tokens manualmente.

### Resultado obtenido

En la última ejecución local de la colección final se obtuvieron los siguientes resultados:

| Resultado | Valor |
| --- | ---: |
| Pruebas superadas | 102/102 |
| Pruebas fallidas | 0 |
| Errores de ejecución | 0 |
| Duración | 1 min 4 s |

Las pruebas comprueban tanto las operaciones correctas como los errores esperados de autenticación, autorización, validación, matrículas y aforo.

La protección frente a peticiones simultáneas está implementada, pero no se ha realizado una prueba específica de concurrencia real. La colección tampoco espera a que expire el bloqueo de login.

## Conclusión

Con esta práctica he aprendido a desarrollar una API REST con Laravel, trabajar con relaciones entre tablas, proteger rutas mediante tokens y controlar qué operaciones puede realizar cada usuario.

También he utilizado Postman para automatizar las pruebas y comprobar que la API responde correctamente tanto en operaciones válidas como en situaciones de error.
