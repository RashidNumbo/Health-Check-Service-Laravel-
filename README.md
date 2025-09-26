# Laravel Health Check Service

A Laravel-based health monitoring service that monitors 3 endpoints and exposes metrics via `/health` API endpoint.

## Features

-   **Multi-endpoint monitoring** - Monitors Google, GitHub API, and JSONPlaceholder API
-   **Real-time health status** - Get current status via `/health` endpoint
-   **Historical data tracking** - Stores health check results in SQLite database
-   **Automatic scheduling** - Runs health checks every 5 minutes via Laravel scheduler
-   **Manual health checks** - Trigger checks via command line or POST endpoint
-   **RESTful API** - JSON responses with proper HTTP status codes
-   **Error logging** - Comprehensive error tracking and database storage

## Monitored Endpoints

Based on `config/health.php`:

-   **Google** - https://www.google.com (10s timeout)
-   **GitHub API** - https://api.github.com (15s timeout)
-   **JSONPlaceholder API** - https://jsonplaceholder.typicode.com/posts/1 (10s timeout)

## Installation

### Prerequisites

-   PHP 8.4+
-   Composer
-   Laravel 12.31.1

### Setup

1. **Clone the repository**

    ```bash
    git clone https://github.com/RashidNumbo/Health-Check-Service-Laravel-.git
    cd Health-Check-Service-Laravel-
    ```

2. **Install dependencies**

    ```bash
    composer install
    ```

3. **Environment setup**

    ```bash
    cp .env.example .env
    php artisan key:generate
    ```

4. **Database setup**

    ```bash
    # Create SQLite database
    touch database/database.sqlite

    # Run migrations
    php artisan migrate
    ```

5. **Start the application**

    ```bash
    php artisan serve
    ```

6. **Start the scheduler** (for automatic health checks every 5 minutes)
    ```bash
    php artisan schedule:work
    ```

## Usage

### API Endpoints

#### Get Current Health Status

```bash
GET /health
```

**Response when no checks performed yet:**

```json
{
    "overall_status": "degraded",
    "timestamp": "2025-09-26T17:34:41.086970Z",
    "endpoints": [
        {
            "name": "Google",
            "url": "https://www.google.com",
            "status": "unknown",
            "response_time_ms": null,
            "status_code": null,
            "last_checked": null,
            "uptime_percentage": 0
        },
        {
            "name": "GitHub API",
            "url": "https://api.github.com",
            "status": "unknown",
            "response_time_ms": null,
            "status_code": null,
            "last_checked": null,
            "uptime_percentage": 0
        },
        {
            "name": "JSONPlaceholder API",
            "url": "https://jsonplaceholder.typicode.com/posts/1",
            "status": "unknown",
            "response_time_ms": null,
            "status_code": null,
            "last_checked": null,
            "uptime_percentage": 0
        }
    ],
    "summary": {
        "total_endpoints": 3,
        "up": 0,
        "down": 3,
        "degraded": 0
    }
}
```

**Response after health checks run:**

```json
{
    "overall_status": "up",
    "timestamp": "2025-09-26T17:40:00.000000Z",
    "endpoints": [
        {
            "name": "Google",
            "url": "https://www.google.com",
            "status": "up",
            "response_time_ms": 1328,
            "status_code": 200,
            "last_checked": "2025-09-26T17:39:06.000000Z",
            "uptime_percentage": 100.0
        }
    ],
    "summary": {
        "total_endpoints": 3,
        "up": 3,
        "down": 0,
        "degraded": 0
    }
}
```

#### Manually Trigger Health Check

```bash
POST /health/check
```

#### Get Historical Data

```bash
GET /health/history?endpoint=Google&hours=24
```

### Command Line Usage

```bash
# Run health checks manually
php artisan health:check

# Run with console output
php artisan health:check --show-results

# List scheduled tasks
php artisan schedule:list

# Run scheduler once
php artisan schedule:run
```

## Configuration

The `config/health.php` file contains:

```php
'endpoints' => [
    [
        'name' => 'Google',
        'url' => 'https://www.google.com',
        'method' => 'GET',
        'timeout' => 10,
        'expected_status' => 200,
    ],
    [
        'name' => 'GitHub API',
        'url' => 'https://api.github.com',
        'method' => 'GET',
        'timeout' => 15,
        'expected_status' => 200,
    ],
    [
        'name' => 'JSONPlaceholder API',
        'url' => 'https://jsonplaceholder.typicode.com/posts/1',
        'method' => 'GET',
        'timeout' => 10,
        'expected_status' => 200,
    ],
],
'check_interval' => 5, // minutes between checks
'retention_days' => 30, // days to keep historical data
'max_retries' => 3, // number of retries before marking as down
'retry_delay' => 5, // seconds between retries
```

## Project Structure

```
├── app/
│   ├── Console/
│   │   ├── Kernel.php (scheduler configuration)
│   │   └── Commands/
│   │       └── CheckHealthCommand.php
│   ├── Http/Controllers/
│   │   └── HealthController.php
│   ├── Models/
│   │   ├── User.php
│   │   └── HealthCheck.php
│   └── Services/
│       ├── EndpointChecker.php
│       └── HealthCheckService.php
├── config/
│   └── health.php
├── database/
│   ├── migrations/
│   │   └── 2025_09_26_141202_create_health_checks_table.php
│   └── database.sqlite
└── routes/
    ├── api.php (health API routes)
    └── web.php (web health routes)
```

## Database Schema

The `health_checks` table stores:

-   `id` - Primary key
-   `endpoint_name` - Name of monitored service (e.g., "Google")
-   `endpoint_url` - Full URL being monitored
-   `status` - Current status: "up", "down", "degraded", or "unknown"
-   `response_time_ms` - Response time in milliseconds
-   `status_code` - HTTP status code received
-   `error_message` - Error details when checks fail
-   `response_headers` - Full HTTP response headers (JSON)
-   `created_at` - When the health check was performed
-   `updated_at` - Laravel timestamp (auto-managed)

**Indexes:**

-   `(endpoint_name, created_at)` - For querying endpoint history
-   `(status, created_at)` - For status-based queries

## Status Determination Logic

-   **"up"** - HTTP status matches expected (200) and response time < 5 seconds
-   **"down"** - Connection failed, timeout, or wrong HTTP status code
-   **"degraded"** - Correct status code but response time > 5 seconds
-   **"unknown"** - No health checks performed yet

## Automatic Scheduling

Configured in `app/Console/Kernel.php`:

```php
$schedule->command('health:check')
    ->everyFiveMinutes()
    ->withoutOverlapping()
    ->runInBackground();
```

## Routes

### Web Routes (`routes/web.php`):

-   `GET /` - Welcome page
-   `GET /health` - Health status endpoint
-   `GET /health/history` - Historical data
-   `POST /health/check` - Manual health check trigger

### API Routes (`routes/api.php`):

-   `GET /api/health/` - Health status (same as web)
-   `POST /api/health/check` - Manual check trigger
-   `GET /api/health/history` - Historical data with query parameters

## HTTP Status Codes

-   **200** - All services up or degraded
-   **503** - One or more services down
-   **500** - System error

## Testing

```bash
# Test health endpoint
curl http://localhost:8000/health

# Test manual health check
curl -X POST http://localhost:8000/health/check

# Test with query parameters
curl "http://localhost:8000/health/history?endpoint=Google&hours=12"
```

## Error Handling

-   Connection timeouts logged and stored in database
-   HTTP errors captured with full details
-   All errors logged to Laravel's logging system
-   Failed checks don't break the monitoring of other endpoints

## Production Considerations

For production deployment:

1. Set up proper database (MySQL/PostgreSQL instead of SQLite)
2. Configure cron job: `* * * * * php /path/to/artisan schedule:run`
3. Point load balancers to `/health` endpoint
4. Set up external monitoring to call `/health` endpoint
5. Configure alerts based on HTTP status codes (503 = down)

## Contributing

1. Fork the repository
2. Create your feature branch (`git checkout -b feature/new-feature`)
3. Commit your changes (`git commit -m 'Add new feature'`)
4. Push to the branch (`git push origin feature/new-feature`)
5. Open a Pull Request

## License

This project is open-sourced software licensed under the [MIT license](LICENSE).

## Support

If you encounter any issues, please [open an issue](hhttps://github.com/RashidNumbo/Health-Check-Service-Laravel-/issues).
