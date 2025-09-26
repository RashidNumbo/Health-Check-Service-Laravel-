<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Exception;

use function Pest\Laravel\get;      

class EndpointChecker{
    public function checkEndpoint(array $endpoint): array{
        $startTime =microtime(true);

        try{
            $response=Http::timeout($endpoint['timeout'])
            ->get($endpoint['url']);

            $endTime=microtime(true);
            $responseTime=round(($endTime-$startTime)*1000);//convert to milliseconds

            $statusCode=$response->status();
            $expectedStatus=$endpoint['expected_status'] ?? 200;

           $status = $this->determineStatus($statusCode, $expectedStatus, $responseTime);

            return [
                'endpoint_name' => $endpoint['name'],
                'endpoint_url' => $endpoint['url'],
                'status' => $status,
                'response_time_ms' => $responseTime,
                'status_code' => $statusCode,
                'error_message' => null,
                'response_headers' => $response->headers(),
                
            ];

        }
        catch (Exception $e) {
            $endTime = microtime(true);
            $responseTime = round(($endTime - $startTime) * 1000);
            
            Log::error("Health check failed for {$endpoint['name']}: " . $e->getMessage());
            
            return [
                'endpoint_name' => $endpoint['name'],
                'endpoint_url' => $endpoint['url'],
                'status' => 'down',
                'response_time_ms' => $responseTime,
                'status_code' => null,
                'error_message' => $e->getMessage(),
                'response_headers' => null,
                
            ];
        }
    }

    private function determineStatus(int $statusCode, int $expectedStatus, int $responseTime): string
    {
       if ($statusCode !== $expectedStatus) {
            return 'down';
        }


        if ($responseTime > 5000)//if response time is over 5 secs 
         {
            return 'degraded';
        }
        
        return 'up';
    }
}