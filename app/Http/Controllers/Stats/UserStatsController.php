<?php

namespace App\Http\Controllers\Stats;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;

class UserStatsController extends Controller
{
    /**
     * * Cantidad de usuarios registrados en un rango de fecha
     */
    public function getCreatedUserByDateRange(Request $request)
    {
        $validated = $request->validate([
            'fecha_inicio' => 'required|date_format:Y-m-d',
            'fecha_fin'    => 'required|date_format:Y-m-d|after_or_equal:fecha_inicio',
        ]);

        $inicio = $validated['fecha_inicio'] . ' 00:00:00';
        $fin    = $validated['fecha_fin'] . ' 23:59:59';

        $users = User::query()
                    ->whereBetween('created_at', [$inicio, $fin])
                    ->paginate(15);

        if ($users->total() == 0) { 
            return response()->json([
                'message' => 'No se han encontrado usuarios en ese rango de fechas.',
            ], 404);
        }

        return response()->json([
            'rango' => $validated,
            'user_created' => $users->total(), 
            'users' => $users,
        ]);
    }
}
