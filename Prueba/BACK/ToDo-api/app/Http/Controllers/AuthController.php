<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Tymon\JWTAuth\Facades\JWTAuth;
use Tymon\JWTAuth\Exceptions\JWTException;
use Illuminate\Validation\ValidationException;
use Exception;

class AuthController extends Controller
{
    // REGISTRO
    public function register(Request $request)
    {
        try {
            $validated = $request->validate([
                'name' => 'required|string|max:255',
                'email' => 'required|email|unique:users,email',
                'password' => 'required|string|confirmed|min:6',
            ]);

            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
            ]);

            if (!$user) {
                return response()->json([
                    'error' => 'No se pudo crear el usuario'
                ], 500);
            }

            $token = auth()->login($user);

            if (!$token) {
                return response()->json([
                    'error' => 'Usuario creado pero no se pudo generar el token'
                ], 500);
            }

            return response()->json([
                'message' => 'Usuario registrado correctamente',
                'user'    => $user,
                'token'   => $token
            ], 201);

        } catch (ValidationException $e) {
            return response()->json([
                'error'   => 'Datos inválidos',
                'details' => $e->errors()
            ], 422);

        } catch (Exception $e) {
            return response()->json([
                'error'   => 'Error interno al registrar usuario',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    // LOGIN
    public function login(Request $request)
    {
        try {
            $credentials = $request->validate([
                'email'    => 'required|email',
                'password' => 'required|string',
            ]);

            if (!$token = JWTAuth::attempt($credentials)) {
                return response()->json([
                    'error' => 'Credenciales inválidas'
                ], 401);
            }

            return response()->json([
                'message' => 'Login exitoso',
                'token'   => $token
            ]);

        } catch (ValidationException $e) {
            return response()->json([
                'error'   => 'Datos inválidos',
                'details' => $e->errors()
            ], 422);

        } catch (JWTException $e) {
            return response()->json([
                'error' => 'No se pudo crear el token'
            ], 500);

        } catch (Exception $e) {
            return response()->json([
                'error'   => 'Error interno en el login',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    // USUARIO AUTENTICADO
    public function me()
    {
        try {
            $user = JWTAuth::parseToken()->authenticate();

            if (!$user) {
                return response()->json([
                    'error' => 'Usuario no encontrado'
                ], 404);
            }

            return response()->json($user);

        } catch (Exception $e) {
            return response()->json([
                'error' => 'Token inválido o expirado'
            ], 401);
        }
    }

    // LOGOUT
    public function logout()
    {
        try {
            JWTAuth::invalidate(JWTAuth::getToken());

            return response()->json([
                'message' => 'Sesión cerrada correctamente'
            ]);

        } catch (JWTException $e) {
            return response()->json([
                'error' => 'No se pudo invalidar el token'
            ], 500);
        }
    }
}

