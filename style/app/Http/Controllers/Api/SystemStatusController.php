<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\SystemStatusService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SystemStatusController extends Controller
{
    protected SystemStatusService $systemStatusService;

    public function __construct(SystemStatusService $systemStatusService)
    {
        $this->systemStatusService = $systemStatusService;
    }

    /**
     * Obtiene el estado actual del sistema
     * 
     * @return JsonResponse
     */
    public function status(): JsonResponse
    {
        try {
            $status = $this->systemStatusService->getCurrentStatus();
            return response()->json($status);
        } catch (\Exception $e) {
            return response()->json([
                'consistent' => false,
                'error' => 'Error al obtener estado del sistema',
            ], 500);
        }
    }

    /**
     * Verifica el estado del sistema (inventario)
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function verify(Request $request): JsonResponse
    {
        try {
            $status = $this->systemStatusService->verifyInventoryConsistency();
            return response()->json($status);
        } catch (\Exception $e) {
            return response()->json([
                'consistent' => false,
                'error' => 'Error al verificar el sistema',
            ], 500);
        }
    }
}
