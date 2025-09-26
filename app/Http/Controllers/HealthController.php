<?php


namespace App\Http\Controllers;

use App\Services\HealthCheckService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class HealthController extends Controller
{
    public function __construct(
        private HealthCheckService $healthCheckService
    ) {}

    
    public function index(): JsonResponse
    {
        $metrics = $this->healthCheckService->getHealthMetrics();
        
        $statusCode = match ($metrics['overall_status']) {
            'up' => 200,
            'degraded' => 200, // Still accessible but with warnings
            'down' => 503,
            default => 500,
        };

        return response()->json($metrics, $statusCode);
    }

//Manually trigger health checks

    public function check(): JsonResponse
    {
        $results = $this->healthCheckService->performHealthChecks();
        
        return response()->json([
            'message' => 'Health checks completed',
            'results' => $results,
            'timestamp' => now()->toISOString(),
        ]);
    }

    // Get historical data for a specific endpoint
   
    public function history(Request $request): JsonResponse
    {
        $endpointName = $request->query('endpoint');
        $hours = $request->query('hours', 24);
        
        $startTime = now()->subHours($hours);
        
        $query = \App\Models\HealthCheck::query()
            ->where('checked_at', '>=', $startTime)
            ->orderBy('checked_at', 'desc');
            
        if ($endpointName) {
            $query->forEndpoint($endpointName);
        }
        
        $checks = $query->get();
        
        return response()->json([
            'endpoint' => $endpointName,
            'period_hours' => $hours,
            'total_checks' => $checks->count(),
            'checks' => $checks,
        ]);
    }
}