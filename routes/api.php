<?php

use App\Http\Controllers\Api\AsistenciaCursoController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CalificacionController;
use App\Http\Controllers\Api\CursoAlumnoController;
use App\Http\Controllers\Api\CursoCalificacionController;
use App\Http\Controllers\Api\CursoContenidoController;
use App\Http\Controllers\Api\CursoController;
use App\Http\Controllers\Api\EntregaController;
use App\Http\Controllers\Api\ExamenController;
use App\Http\Controllers\Api\IntentoExamenController;
use App\Http\Controllers\Api\GrupoAlumnoController;
use App\Http\Controllers\Api\GrupoController;
use App\Http\Controllers\Api\ImportacionAlumnosGrupoController;
use App\Http\Controllers\Api\ImportacionUsuariosController;
use App\Http\Controllers\Api\MateriaController;
use App\Http\Controllers\Api\MaterialController;
use App\Http\Controllers\Api\MiAsistenciaController;
use App\Http\Controllers\Api\MiCalificacionController;
use App\Http\Controllers\Api\MiResultadoController;
use App\Http\Controllers\Api\MisCursosController;
use App\Http\Controllers\Api\MisPendientesController;
use App\Http\Controllers\Api\PreguntaController;
use App\Http\Controllers\Api\ResultadoExamenController;
use App\Http\Controllers\Api\RubroController;
use App\Http\Controllers\Api\SeccionController;
use App\Http\Controllers\Api\SemestreController;
use App\Http\Controllers\Api\SesionClaseController;
use App\Http\Controllers\Api\TareaController;
use App\Http\Controllers\Api\TareaEntregaController;
use App\Http\Controllers\Api\UsuarioController;
use Illuminate\Support\Facades\Route;

// ! throttle:login frena a quien prueba muchas cuentas desde la misma IP.
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/mi-perfil', [AuthController::class, 'miPerfil']);
    Route::post('/cambiar-nip', [AuthController::class, 'cambiarNip']);

    // * Gestión de usuarios: los permisos los decide UsuarioPolicy.
    Route::get('/usuarios', [UsuarioController::class, 'index']);
    Route::post('/usuarios', [UsuarioController::class, 'store']);
    Route::put('/usuarios/{usuario}', [UsuarioController::class, 'update']);
    Route::patch('/usuarios/{usuario}/estado', [UsuarioController::class, 'cambiarEstado']);
    Route::post('/usuarios/{usuario}/restablecer-nip', [UsuarioController::class, 'restablecerNip']);
    Route::post('/usuarios/importaciones', [ImportacionUsuariosController::class, 'store']);
    Route::get('/usuarios/importaciones/{id}', [ImportacionUsuariosController::class, 'show']);

    // * Materias por semestre: los permisos los decide MateriaPolicy.
    Route::get('/semestres', [SemestreController::class, 'index']);
    Route::post('/materias', [MateriaController::class, 'store']);
    Route::put('/materias/{materia}', [MateriaController::class, 'update']);
    Route::patch('/materias/{materia}/estado', [MateriaController::class, 'cambiarEstado']);

    // * Grupos: los permisos los decide GrupoPolicy.
    Route::get('/grupos', [GrupoController::class, 'index']);
    Route::post('/grupos', [GrupoController::class, 'store']);
    Route::put('/grupos/{grupo}', [GrupoController::class, 'update']);
    Route::get('/grupos/{grupo}/alumnos', [GrupoAlumnoController::class, 'index']);
    Route::post('/grupos/{grupo}/alumnos', [GrupoAlumnoController::class, 'store']);
    Route::patch('/grupos/{grupo}/alumnos/{alumno}', [GrupoAlumnoController::class, 'cambiarEstado']);
    Route::post('/grupos/{grupo}/alumnos/importaciones', [ImportacionAlumnosGrupoController::class, 'store']);
    Route::get('/grupos/{grupo}/alumnos/importaciones/{id}', [ImportacionAlumnosGrupoController::class, 'show']);

    // * Cursos: los permisos los decide CursoPolicy.
    Route::get('/cursos', [CursoController::class, 'index']);
    Route::post('/cursos', [CursoController::class, 'store']);
    Route::get('/cursos/{curso}', [CursoController::class, 'show']);
    Route::get('/cursos/{curso}/alumnos', [CursoAlumnoController::class, 'index']);
    Route::patch('/cursos/{curso}/docente', [CursoController::class, 'cambiarDocente']);
    Route::get('/mis-cursos', [MisCursosController::class, 'index']);

    // * Contenido del curso: las secciones se guardan en MongoDB.
    Route::get('/cursos/{curso}/contenido', [CursoContenidoController::class, 'index']);
    Route::post('/cursos/{curso}/secciones', [SeccionController::class, 'store']);
    Route::patch('/cursos/{curso}/secciones/orden', [SeccionController::class, 'reordenar']);
    Route::put('/secciones/{seccion}', [SeccionController::class, 'update']);
    Route::delete('/secciones/{seccion}', [SeccionController::class, 'destroy']);
    Route::patch('/secciones/{seccion}/estado', [SeccionController::class, 'cambiarEstado']);
    Route::post('/secciones/{seccion}/materiales', [MaterialController::class, 'store']);
    Route::post('/secciones/{seccion}/materiales/archivo', [MaterialController::class, 'storeArchivo']);
    Route::put('/materiales/{material}', [MaterialController::class, 'update']);
    // * Es POST y no PUT porque PHP solo lee archivos enviados por POST.
    Route::post('/materiales/{material}/archivo', [MaterialController::class, 'reemplazarArchivo']);
    Route::patch('/materiales/{material}/mover', [MaterialController::class, 'mover']);
    Route::patch('/materiales/{material}/estado', [MaterialController::class, 'cambiarEstado']);
    Route::get('/materiales/{material}/descargar', [MaterialController::class, 'descargar']);
    Route::delete('/materiales/{material}', [MaterialController::class, 'destroy']);
    Route::get('/cursos/{curso}/asistencia', [AsistenciaCursoController::class, 'index']);
    Route::get('/cursos/{curso}/mi-asistencia', [MiAsistenciaController::class, 'show']);
    Route::get('/cursos/{curso}/sesiones', [SesionClaseController::class, 'index']);
    Route::post('/cursos/{curso}/sesiones', [SesionClaseController::class, 'store']);
    Route::get('/sesiones/{sesion}', [SesionClaseController::class, 'show']);
    Route::put('/sesiones/{sesion}', [SesionClaseController::class, 'update']);

    // * Rubros de evaluación del curso.
    Route::get('/cursos/{curso}/rubros', [RubroController::class, 'index']);
    Route::post('/cursos/{curso}/rubros', [RubroController::class, 'store']);
    Route::post('/cursos/{curso}/rubros/copiar', [RubroController::class, 'copiar']);
    Route::put('/rubros/{rubro}', [RubroController::class, 'update']);
    Route::delete('/rubros/{rubro}', [RubroController::class, 'destroy']);

    // * Tareas del curso: se guardan en la tabla actividades con tipo tarea.
    Route::get('/cursos/{curso}/tareas', [TareaController::class, 'index']);
    Route::post('/cursos/{curso}/tareas', [TareaController::class, 'store']);
    Route::get('/tareas/{tarea}', [TareaController::class, 'show']);
    Route::put('/tareas/{tarea}', [TareaController::class, 'update']);
    Route::patch('/tareas/{tarea}/estado', [TareaController::class, 'cambiarEstado']);
    Route::delete('/tareas/{tarea}', [TareaController::class, 'destroy']);
    Route::get('/mis-pendientes', [MisPendientesController::class, 'index']);

    // * Exámenes del curso: también son actividades, con tipo examen.
    Route::post('/cursos/{curso}/examenes', [ExamenController::class, 'store']);
    Route::put('/examenes/{examen}', [ExamenController::class, 'update']);
    Route::patch('/examenes/{examen}/estado', [ExamenController::class, 'cambiarEstado']);
    Route::delete('/examenes/{examen}', [ExamenController::class, 'destroy']);
    // Sus preguntas se guardan en MongoDB.
    Route::get('/examenes/{examen}/preguntas', [PreguntaController::class, 'index']);
    Route::post('/examenes/{examen}/preguntas', [PreguntaController::class, 'store']);
    Route::patch('/examenes/{examen}/preguntas/orden', [PreguntaController::class, 'reordenar']);
    Route::put('/preguntas/{pregunta}', [PreguntaController::class, 'update']);
    Route::delete('/preguntas/{pregunta}', [PreguntaController::class, 'destroy']);

    // Las entregas de todo el grupo, para el docente.
    Route::get('/tareas/{tarea}/entregas', [TareaEntregaController::class, 'index']);
    Route::get('/entregas/{entrega}', [TareaEntregaController::class, 'show']);
    // * scopeBindings: el archivo debe ser de esa entrega; si no, responde 404.
    Route::get('/entregas/{entrega}/archivos/{archivo}', [TareaEntregaController::class, 'descargar'])
        ->scopeBindings();

    // * Es por actividad y alumno, no por entrega: también se califica a quien no entregó.
    Route::put('/actividades/{actividad}/calificaciones/{alumno}', [CalificacionController::class, 'update']);
    Route::patch('/actividades/{actividad}/calificaciones/publicar', [CalificacionController::class, 'publicar']);
    Route::patch('/actividades/{actividad}/calificaciones/{alumno}/estado', [CalificacionController::class, 'cambiarEstado']);
    Route::get('/cursos/{curso}/calificaciones', [CursoCalificacionController::class, 'index']);
    Route::get('/cursos/{curso}/mi-calificacion', [MiCalificacionController::class, 'show']);

    // La entrega del alumno que hace la petición (HU-29).
    Route::get('/tareas/{tarea}/entrega', [EntregaController::class, 'show']);
    Route::post('/tareas/{tarea}/entrega', [EntregaController::class, 'store']);
    // * Para mandar archivos se usa POST con _method=PUT: PHP solo lee archivos enviados por POST.
    Route::put('/tareas/{tarea}/entrega', [EntregaController::class, 'update']);
    Route::delete('/tareas/{tarea}/entrega', [EntregaController::class, 'destroy']);

    // El alumno presenta un examen (HU-39).
    Route::post('/examenes/{examen}/iniciar', [IntentoExamenController::class, 'iniciar']);
    Route::get('/intentos/{intento}', [IntentoExamenController::class, 'show']);
    Route::put('/intentos/{intento}/respuestas', [IntentoExamenController::class, 'guardarRespuestas']);
    Route::post('/intentos/{intento}/enviar', [IntentoExamenController::class, 'enviar']);

    // El alumno ve cómo le fue en un examen (HU-41).
    Route::get('/examenes/{examen}/mi-resultado', [MiResultadoController::class, 'show']);
    Route::get('/examenes/{examen}/mi-revision', [MiResultadoController::class, 'revision']);

    // Los resultados de todo el grupo (HU-42).
    Route::get('/examenes/{examen}/resultados', [ResultadoExamenController::class, 'index']);
});
