<?php


namespace App\Console\Commands;

use App\Services\HealthCheckService;
use Illuminate\Console\Command;

class CheckHealthCommand extends Command
{
    protected $signature = 'health:check
                            {--endpoint= : Check specific endpoint only}
                            {--show-results : Display results in console}';

    protected $description = 'Perform health checks on configured endpoints';

    public function __construct(
        private HealthCheckService $healthCheckService
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $this->info('Starting health checks...');

        try {
            $results = $this->healthCheckService->performHealthChecks();

            if ($this->option('show-results')) {
                $this->displayResults($results);
            }

            $this->info('Health checks completed successfully.');
            return Command::SUCCESS;

        } catch (\Exception $e) {
            $this->error('Health checks failed: ' . $e->getMessage());
            return Command::FAILURE;
        }
    }

    private function displayResults(array $results): void
    {
        $headers = ['Endpoint', 'Status', 'Response Time (ms)', 'Status Code'];
        $rows = [];

        foreach ($results as $result) {
            $rows[] = [
                $result['endpoint_name'],
                $result['status'],
                $result['response_time_ms'] ?? 'N/A',
                $result['status_code'] ?? 'N/A',
            ];
        }

        $this->table($headers, $rows);
    }
}