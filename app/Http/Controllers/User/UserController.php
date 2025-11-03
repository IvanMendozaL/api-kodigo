<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Http\Requests\User\StoreUserRequest;
use App\Http\Requests\User\UpdateUserRequest;
use App\Http\Resources\User\UserResource;
use App\Models\User;
use Exception;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Http\Response;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class UserController extends Controller
{

    use HasApiTokens, HasFactory, Notifiable;
    
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
            $usersQuery = User::query();
            $users = $usersQuery
            ->latest()
            ->paginate(15);

        // Retorno de userResource
        return UserResource::collection($users);
    }

    /**
     * Crea un nuevo usuario.
     */
    public function store(StoreUserRequest $request)
    {
        try{
            // ? Transacción
            $user = DB::transaction(function () use ($request) {

                // Usuario registrado con contraseña aleatoria
                $plainPassword = Str::random(10);
                
                $user = User::firstOrCreate([
                    'name' => $request->name,
                    'email' => $request->email,
                    'password' => Hash::make($plainPassword),
                ]);

                return $user;
            });
            
            return (new UserResource($user))->response()->setStatusCode(201);

        } catch (Exception $e) {
            Log::error('Error al crear usuario: ' . $e->getMessage());
            return response()->json([
                'message' => 'Ocurrió un error al intentar crear el usuario.',
                'error' => $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(User $user)
    {
        return new UserResource($user);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateUserRequest $request, User $usuario)
    {
        try {
            // ? Transacción
            DB::transaction(function () use ($request, $usuario) {
                $usuario->update($request->validated());
            });

            $usuario->refresh();
            return new UserResource($usuario);

        } catch (Exception $e) {
            Log::error('Error al actualizar usuario: ' . $e->getMessage());
            return response()->json([
                'message' => 'Ocurrió un error al intentar actualizar el usuario.',
                'error' => $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(User $usuario)
    {
        // ? Transacción
        try{
            DB::transaction(function () use ($usuario) {
                $usuario->delete();
            });
        } catch (Exception $e) {
            
            Log::error('Error al eliminar usuario: ' . $e->getMessage());
            return response()->json([
                'message' => 'Ocurrió un error al intentar eliminar el usuario.',
                'error' => $e->getMessage()
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }

        return response()->json([
            'message' => 'Usuario eliminado correctamente.'
        ], 200);
    }
}
