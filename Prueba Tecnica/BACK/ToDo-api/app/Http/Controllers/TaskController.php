<?php

namespace App\Http\Controllers;

use App\Models\Task;
use Illuminate\Http\Request;
use Tymon\JWTAuth\Facades\JWTAuth;
use Illuminate\Validation\ValidationException;
use Tymon\JWTAuth\Exceptions\JWTException;
use Exception;

class TaskController extends Controller
{
    // LISTAR TAREAS DEL USUARIO AUTENTICADO
    public function index()
    {
        try {
            $user = JWTAuth::parseToken()->authenticate();

            if (!$user) {
                return response()->json([
                    'error' => 'Usuario no autenticado'
                ], 401);
            }

            return response()->json(
                Task::where('user_id', $user->id)->get()
            );

        } catch (JWTException $e) {
            return response()->json([
                'error' => 'Token inválido o expirado'
            ], 401);

        } catch (Exception $e) {
            return response()->json([
                'error'   => 'Error al listar tareas',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    // CREAR TAREA
    public function store(Request $request)
    {
        try {
            $user = JWTAuth::parseToken()->authenticate();

            if (!$user) {
                return response()->json([
                    'error' => 'Usuario no autenticado'
                ], 401);
            }

            $validated = $request->validate([
                'title'       => 'required|string|max:255',
                'description' => 'nullable|string',
            ]);

            $task = Task::create([
                'title'       => $validated['title'],
                'description' => $validated['description'] ?? null,
                'user_id'     => $user->id,
            ]);

            if (!$task) {
                return response()->json([
                    'error' => 'No se pudo crear la tarea'
                ], 500);
            }

            return response()->json($task, 201);

        } catch (ValidationException $e) {
            return response()->json([
                'error'   => 'Datos inválidos',
                'details' => $e->errors()
            ], 422);

        } catch (JWTException $e) {
            return response()->json([
                'error' => 'Token inválido o expirado'
            ], 401);

        } catch (Exception $e) {
            return response()->json([
                'error'   => 'Error al crear la tarea',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    // VER TAREA
    public function show(Task $task)
    {
        try {
            $this->authorizeTask($task);
            return response()->json($task);

        } catch (Exception $e) {
            return response()->json([
                'error' => $e->getMessage()
            ], $e->getCode() ?: 500);
        }
    }

    // ACTUALIZAR TAREA
    public function update(Request $request, Task $task)
    {
        try {
            $this->authorizeTask($task);

            $validated = $request->validate([
                'title'       => 'sometimes|string|max:255',
                'description' => 'sometimes|nullable|string',
                'completed'   => 'sometimes|boolean',
            ]);

            $task->update($validated);

            return response()->json($task);

        } catch (ValidationException $e) {
            return response()->json([
                'error'   => 'Datos inválidos',
                'details' => $e->errors()
            ], 422);

        } catch (Exception $e) {
            return response()->json([
                'error' => $e->getMessage()
            ], $e->getCode() ?: 500);
        }
    }

    // ELIMINAR TAREA
    public function destroy(Task $task)
    {
        try {
            $this->authorizeTask($task);

            $task->delete();

            return response()->json([
                'message' => 'Tarea eliminada correctamente'
            ]);

        } catch (Exception $e) {
            return response()->json([
                'error' => $e->getMessage()
            ], $e->getCode() ?: 500);
        }
    }

    // TOGGLE COMPLETADO
    public function toggle(Task $task)
    {
        try {
            $this->authorizeTask($task);

            $task->completed = !$task->completed;
            $task->save();

            return response()->json($task);

        } catch (Exception $e) {
            return response()->json([
                'error' => $e->getMessage()
            ], $e->getCode() ?: 500);
        }
    }

    // 🔐 VALIDAR QUE LA TAREA PERTENEZCA AL USUARIO
    private function authorizeTask(Task $task)
    {
        try {
            $user = JWTAuth::parseToken()->authenticate();

            if (!$user) {
                abort(401, 'Usuario no autenticado');
            }

            if (!$task) {
                abort(404, 'Tarea no encontrada');
            }

            if ($task->user_id !== $user->id) {
                abort(403, 'No tienes permiso para esta tarea');
            }

        } catch (JWTException $e) {
            abort(401, 'Token inválido o expirado');
        }
    }
}
