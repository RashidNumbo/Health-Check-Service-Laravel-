<?php

return [
    //
    'endpoints' =>[
        [
            'name'=>'Google',
            'url'=>'https://www.google.com',
            'method'=>'GET',
            'timeout'=>10,
            'expected_status'=>200,

        ],
        [
            'name'=>'GitHub API',
            'url'=>'https://api.github.com',
            'method'=> 'GET',
            'timeout'=>15,
            'expected_status'=>200,
        ],
        [
            'name' =>'JSONPlaceholder API',
            'url'=>'https://jsonplaceholder.typicode.com/posts/1',
            'method'=> 'GET',
            'timeout'=>10,
            'expected_status'=>200,
        ],
    ],

    'check_interval'=>5, //check duration in mins
    'retention_days'=>30, // duration to keep data 
    'max_retries'=>3, // number of retries before marking as down 
    'retry_delay'=>5, //duration between retries in secs
];
