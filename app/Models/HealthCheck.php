<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;


class HealthCheck extends Model
{
    /** @use HasFactory<\Database\Factories\HealthCheckFactory> */
    use HasFactory;

     public $timestamps = true;

    protected $guarded=[];

    protected $casts=[
        'response_headers'=>'array',
        
    ];

    public function scopeLatestForEndpoints($query)
    {
        return $query->whereIn('id', function ($subQuery)
        {
        $subQuery->select(\DB::raw('MAX(id)'))
                ->from('health_checks')
                ->groupBy('endpoint_name');
        });
        
    }
    public function scopeForEndpoint($query, string $endpointName){
        return $query->where('endpoint_name', $endpointName); 
    }

    public function scopeInTimeRange($query, $startTime, $endTime)
    {
        return $query->whereBetween('created_at', [$startTime, $endTime]);
    }
}
