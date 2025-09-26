<?php


namespace App\Services;

use App\Models\HealthCheck;
use Illuminate\Support\Facades\Config;
use Carbon\Carbon;

class HealthCheckService
{
    public function __construct(
        private EndpointChecker $endpointChecker
    ) {}

    public function performHealthChecks(): array
    {
        $endpoints = Config::get('health.endpoints');
        $results = [];

        foreach ($endpoints as $endpoint) {
            $result = $this->endpointChecker->checkEndpoint($endpoint);
            
            
            HealthCheck::create($result);
            
            $results[] = $result;
        }

        $this->cleanupOldRecords();

        return $results;
    }

    public function getHealthMetrics(): array
    {
        $endpoints = Config::get('health.endpoints');
        $metrics = [
            'overall_status' => 'up',
            'timestamp' => now()->toISOString(),
            'endpoints' => [],
            'summary' => [
                'total_endpoints' => count($endpoints),
                'up' => 0,
                'down' => 0,
                'degraded' => 0,
            ]
        ];

        // latest check for each endpoint
        $latestChecks = HealthCheck::latestForEndpoints()->get()->keyBy('endpoint_name');

        foreach ($endpoints as $endpoint) {
            $latestCheck = $latestChecks->get($endpoint['name']);
            
            if (!$latestCheck) {
                // No checks performed yet
                $endpointMetric = [
                    'name' => $endpoint['name'],
                    'url' => $endpoint['url'],
                    'status' => 'unknown',
                    'response_time_ms' => null,
                    'status_code' => null,
                    'last_checked' => null,
                    'uptime_percentage' => 0,
                ];
                $metrics['summary']['down']++;
                $metrics['overall_status'] = 'degraded';
            } else {
                $endpointMetric = [
                    'name' => $latestCheck->endpoint_name,
                    'url' => $latestCheck->endpoint_url,
                    'status' => $latestCheck->status,
                    'response_time_ms' => $latestCheck->response_time_ms,
                    'status_code' => $latestCheck->status_code,
                    'last_checked' => $latestCheck->created_at->toISOString(),
                    'uptime_percentage' => $this->calculateUptimePercentage($endpoint['name']),
                    'error_message' => $latestCheck->error_message,
                ];
                
                $metrics['summary'][$latestCheck->status]++;
                
                if ($latestCheck->status === 'down') {
                    $metrics['overall_status'] = 'down';
                } elseif ($latestCheck->status === 'degraded' && $metrics['overall_status'] !== 'down') {
                    $metrics['overall_status'] = 'degraded';
                }
            }

            $metrics['endpoints'][] = $endpointMetric;
        }

        return $metrics;
    }

    private function calculateUptimePercentage(string $endpointName): float
    {
        $oneDayAgo = Carbon::now()->subDay();
        
        $totalChecks = HealthCheck::forEndpoint($endpointName)
            ->where('created_at', '>=', $oneDayAgo)
            ->count();

        if ($totalChecks === 0) {
            return 0;
        }

        $upChecks = HealthCheck::forEndpoint($endpointName)
            ->where('created_at', '>=', $oneDayAgo)
            ->where('status', 'up')
            ->count();

        return round(($upChecks / $totalChecks) * 100, 2);
    }

    private function cleanupOldRecords(): void
    {
        $retentionDays = Config::get('health.retention_days', 30);
        $cutoffDate = Carbon::now()->subDays($retentionDays);

        HealthCheck::where('created_at', '<', $cutoffDate)->delete();
    }
}