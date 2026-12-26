<?php

namespace App\Policies;

use App\Enums\Rol;
use App\Models\Curso;
use App\Models\GrupoAlumno;
use App\Models\Usuario;

/**
 * Permisos para gestionar y consultar los cursos.
 *
 * $actor es quien hace la petición.
 */
class CursoPolicy
{
    /**
     * Quién puede entrar a un curso. Lo usan también las historias de
     * contenido, actividades, asistencia y calificaciones.
     */
    public function view(Usuario $actor, Curso $curso): bool
    {
        if ($actor->rol === Rol::Administrador) {
            return true;
        }

        if ($this->esSuDocente($actor, $curso)) {
            return true;
        }

        return $this->esSuAlumno($actor, $curso);
    }

    /**
     * "Mis cursos" es para docentes y alumnos. El administrador usa la lista
     * de todos los cursos.
     */
    public function verMisCursos(Usuario $actor): bool
    {
        return $actor->rol === Rol::Docente || $actor->rol === Rol::Alumno;
    }

    /**
     * "Mis pendientes" es solo para alumnos: son las tareas y los exámenes que
     * les faltan.
     */
    public function verMisPendientes(Usuario $actor): bool
    {
        return $actor->rol === Rol::Alumno;
    }

    /**
     * Quién puede ver la lista de alumnos de un curso. El alumno no.
     */
    public function verAlumnos(Usuario $actor, Curso $curso): bool
    {
        if ($actor->rol === Rol::Administrador) {
            return true;
        }

        return $this->esSuDocente($actor, $curso);
    }

    /**
     * Quién puede crear, editar, reordenar y borrar el contenido de un curso
     * (secciones y materiales). Solo su docente: el administrador no.
     */
    public function gestionarContenido(Usuario $actor, Curso $curso): bool
    {
        return $this->esSuDocente($actor, $curso);
    }

    /**
     * Quién puede registrar y modificar la asistencia de un curso. Solo su
     * docente: el administrador no pasa lista.
     */
    public function registrarAsistencia(Usuario $actor, Curso $curso): bool
    {
        return $this->esSuDocente($actor, $curso);
    }

    /**
     * Quién puede consultar la asistencia de todo el curso (sesiones, listas y
     * resumen por alumno). Su docente y el administrador; el alumno solo ve la
     * suya en otra historia.
     */
    public function consultarAsistencia(Usuario $actor, Curso $curso): bool
    {
        if ($actor->rol === Rol::Administrador) {
            return true;
        }

        return $this->esSuDocente($actor, $curso);
    }

    /**
     * Quién puede ver "mi asistencia" de un curso. Solo un alumno activo del
     * grupo: el docente y el administrador usan el resumen del curso.
     */
    public function verMiAsistencia(Usuario $actor, Curso $curso): bool
    {
        return $this->esSuAlumno($actor, $curso);
    }

    /**
     * Quién puede crear, editar, borrar y copiar los rubros de un curso. Solo
     * su docente: el administrador no. Para consultarlos basta con view().
     */
    public function gestionarRubros(Usuario $actor, Curso $curso): bool
    {
        return $this->esSuDocente($actor, $curso);
    }

    /**
     * Quién puede crear, editar y borrar las tareas de un curso. Solo su
     * docente: el administrador no.
     */
    public function gestionarTareas(Usuario $actor, Curso $curso): bool
    {
        return $this->esSuDocente($actor, $curso);
    }

    /**
     * Quién puede crear, editar y borrar los exámenes de un curso. Solo su
     * docente: el administrador no.
     */
    public function gestionarExamenes(Usuario $actor, Curso $curso): bool
    {
        return $this->esSuDocente($actor, $curso);
    }

    /**
     * Quién puede ver las entregas de todo el grupo. Solo el docente del curso.
     */
    public function verEntregas(Usuario $actor, Curso $curso): bool
    {
        return $this->esSuDocente($actor, $curso);
    }

    /**
     * Quién puede calificar a los alumnos de un curso. Solo su docente.
     */
    public function calificar(Usuario $actor, Curso $curso): bool
    {
        return $this->esSuDocente($actor, $curso);
    }

    /**
     * Quién puede ver las calificaciones de todo el grupo. Su docente y el
     * administrador; el alumno solo ve la suya.
     */
    public function verCalificaciones(Usuario $actor, Curso $curso): bool
    {
        if ($actor->rol === Rol::Administrador) {
            return true;
        }

        return $this->esSuDocente($actor, $curso);
    }

    /**
     * Quién puede ver "mi calificación" de un curso. Solo un alumno activo del
     * grupo.
     */
    public function verMiCalificacion(Usuario $actor, Curso $curso): bool
    {
        return $this->esSuAlumno($actor, $curso);
    }

    /**
     * Quién puede entregar las tareas de un curso, y ver, modificar o retirar su
     * entrega. Solo los alumnos activos de su grupo.
     */
    public function entregarTareas(Usuario $actor, Curso $curso): bool
    {
        return $this->esSuAlumno($actor, $curso);
    }

    /**
     * Quién puede presentar los exámenes de un curso. Solo los alumnos activos
     * de su grupo.
     */
    public function presentarExamenes(Usuario $actor, Curso $curso): bool
    {
        return $this->esSuAlumno($actor, $curso);
    }

    public function viewAny(Usuario $actor): bool
    {
        return $actor->rol === Rol::Administrador;
    }

    public function create(Usuario $actor): bool
    {
        return $actor->rol === Rol::Administrador;
    }

    public function cambiarDocente(Usuario $actor, Curso $curso): bool
    {
        return $actor->rol === Rol::Administrador;
    }

    // * Solo el docente asignado; si le cambian el curso, pierde el acceso.
    private function esSuDocente(Usuario $actor, Curso $curso): bool
    {
        return $actor->rol === Rol::Docente && $curso->docente_id === $actor->id;
    }

    private function esSuAlumno(Usuario $actor, Curso $curso): bool
    {
        if ($actor->rol !== Rol::Alumno) {
            return false;
        }

        // ! Un alumno dado de baja del grupo ya no entra a sus cursos.
        return GrupoAlumno::activos()
            ->where('grupo_id', $curso->grupo_id)
            ->where('alumno_id', $actor->id)
            ->exists();
    }
}
