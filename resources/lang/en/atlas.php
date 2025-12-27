<?php

return [
    'request_atlas' => 'REQUEST ATLAS',
    'request_traces' => 'Request Traces',
    'search_uri' => 'Search URL Path...', 
    'compare_traces' => 'Compare Traces',
    'status' => 'Status',
    'method' => 'Method',
    'uri' => 'URI Path',
    'duration' => 'Duration',
    'time' => 'Time',
    'details' => 'View Story',
    'no_traces' => 'No requests recorded yet. Browse your app to generate activity.',
    'story_view' => 'STORY VIEW',
    'lifecycle_view' => 'LIFECYCLE STEPS',
    'request_story' => 'Request Story',
    'incoming_request' => 'Request Initialization',
    'user_visited' => 'Request started at',
    'app_logic' => 'Controller Logic',
    'handled_by' => 'Handled by',
    'took' => 'Took',
    'no_controller' => 'No controller detected (handled by a Route Closure).',
    'database' => 'Database',
    'database_queries' => 'Database Queries',
    'ran' => 'Executed',
    'queries_total' => 'SQL queries',
    'no_queries' => 'No database queries were executed during this request.',
    'queries' => 'queries',
    'response' => 'HTTP Response',
    'response_sent' => 'Response Dispatched',
    'completed_in' => 'Completed in',
    'with_status' => 'with status',
    'show_details' => 'SHOW DETAILS',
    'hide_details' => 'HIDE DETAILS',
    'atlas_note' => 'Atlas:',
    'ms' => 'ms',
    'inbound' => 'Inbound',
    'outbound' => 'Outbound',
    'the_onion_model' => 'The Middleware Onion',
    'trace_comparison' => 'Trace Comparison',
    'base_trace' => 'Base Trace',
    'comparison_trace' => 'Comparison Trace',
    'performance_gap' => 'Performance Gap',
    'clear_all' => 'Clear All Traces',
    'clear_confirm' => 'Are you sure you want to delete all captured traces? This cannot be undone.',
    'execution_summary' => 'Execution Summary',
    'glossary' => 'Technical Glossary',
    'glossary_desc' => 'Understand the core concepts of the Laravel Request Lifecycle.',
    'search_glossary' => 'Search terms...',

    'terms' => [
        'middleware' => [
            'term' => 'Middleware',
            'def' => 'Checkpoints your request must pass through. They can verify if a user is logged in or modify the request before it reaches your code.'
        ],
        'kernel' => [
            'term' => 'The Kernel',
            'def' => 'The central orchestrator. it receives the request, loads your configuration, and starts the middleware pipeline.'
        ],
        'service_provider' => [
            'term' => 'Service Providers',
            'def' => 'The "bootstrappers" of the app. They tell Laravel how to connect to the database, mail server, and other external tools.'
        ],
        'service_container' => [
            'term' => 'Service Container',
            'def' => 'A giant toolbox where Laravel stores all the classes (tools) your app needs. It makes them easy to find and use anywhere.'
        ],
        'routing' => [
            'term' => 'Routing',
            'def' => 'The mapping system. It looks at the URL path and decides which specific file and function should handle the request.'
        ],
        'controller' => [
            'term' => 'Controller',
            'def' => 'The brain of the operation. It receives data from the request, talks to the database, and returns a response.'
        ],
        'eloquent' => [
            'term' => 'Eloquent ORM',
            'def' => 'A way to talk to your database using PHP code. Instead of writing raw SQL, you interact with your data as objects.'
        ],
        'blade' => [
            'term' => 'Blade',
            'def' => 'Laravel\'s templating engine. It lets you combine PHP variables with HTML to build dynamic, data-driven pages.'
        ],
        'csrftoken' => [
            'term' => 'CSRF Token',
            'def' => 'A security handshake. It proves that a form was submitted by the actual user and not a malicious third-party site.'
        ],
    ],

    // Lifecycle steps
    'entry_point' => 'Entry Point',
    'public_index' => 'index.php',
    'entry_point_desc' => 'The server receives the request and executes the first file. Laravel begins loading its core components.',
    'entry_point_note' => 'This is the starting point for every single Laravel request.',

    'kernel' => 'HTTP Kernel',
    'http_kernel_boot' => 'Kernel Bootstrapping',
    'kernel_desc' => 'The Kernel prepares the environment: it handles error reporting, config loading, and environment detection.',
    'kernel_note' => 'Laravel is now awake and ready to work.',

    'middleware' => 'Middleware Stack',
    'middleware_pipeline' => 'Pipeline Execution',
    'middleware_desc' => 'The request passed through :count middleware layer(s) in :time.',
    'middleware_note' => 'These layers wrap around your code like an onion.',

    'routing' => 'Routing System',
    'route_matching' => 'Route Matching',
    'route_desc' => 'The Router matched the request to :method :uri.',
    'route_note' => 'Now Laravel knows exactly which code is responsible for this request.',

    'controller' => 'Controller Execution',
    'business_logic' => 'Application Logic',
    'controller_desc' => 'Executing the code inside :controller@:method.',
    'controller_note' => 'This is usually where you write your own code and business rules.',
    'closure_action' => 'Route Closure',
    'closure_desc' => 'The request was handled by a simple anonymous function instead of a class.',

    'database_desc' => 'Executed :count database query(ies) in :time.',
    'database_note' => 'Eloquent converts your PHP code into these SQL commands.',

    'cache' => 'Cache System',
    'cache_operations' => 'Cache Activity',
    'cache_desc' => ':hits successful hits and :misses misses across :count operation(s).',
    'cache_note' => 'The cache stores data in fast memory to avoid slow database lookups.',

    'events' => 'Event Dispatcher',
    'events_fired' => 'Events Triggered',
    'events_desc' => 'The system announced :count event(s) during execution.',
    'events_note' => 'Events allow different parts of the system to communicate without being tightly connected.',

    'external_http' => 'HTTP Client',
    'api_calls' => 'Outbound Requests',
    'http_desc' => 'Called an external API or website :count time(s).',
    'http_note' => 'These are requests your server made to other services (like Stripe or AWS).',

    'view' => 'View Rendering',
    'view_rendering' => 'Blade Compilation',
    'view_desc' => 'Compiled :count Blade template(s) into HTML.',
    'view_note' => 'This combines your layout with your actual dynamic data.',

    'response_delivered' => 'Response Delivery',
    'response_desc' => 'The final HTTP response was sent to the user in :time.',
    'response_note' => 'The server is done talking to the browser.',

    'termination' => 'Termination Phase',
    'cleanup_phase' => 'Final Cleanup',
    'termination_desc' => 'Background tasks are executed: session saving, logging, and heavy cleanup.',
    'termination_note' => 'Atlas saves the final trace data here.',

    // Education / Learn More Section
    'learn_more' => 'Learn more about this step',
    'docs_link' => 'Official Documentation',
    'file_path' => 'Associated File',
    'edu' => [
        'entry_point' => [
            'title' => 'What is the Entry Point?',
            'desc' => 'Every Laravel request starts in public/index.php. This file loads the Composer autoloader and retrieves an instance of the Laravel application. It is the gatekeeper for every action in your app.',
            'link' => 'https://laravel.com/docs/lifecycle#first-steps',
            'file' => 'public/index.php'
        ],
        'kernel' => [
            'title' => 'What is the HTTP Kernel?',
            'desc' => 'The Kernel defines a list of "bootstrappers" that run before your code. It handles things like config loading and error handling. It is the manager that makes sure the platform is stable before your logic starts.',
            'link' => 'https://laravel.com/docs/lifecycle#http-console-kernels',
            'file' => 'app/Http/Kernel.php'
        ],
        'middleware' => [
            'title' => 'What is Middleware?',
            'desc' => 'Middleware provides a convenient mechanism for inspecting and filtering HTTP requests entering your application. For example, Laravel includes a middleware that verifies the user of your application is authenticated.',
            'link' => 'https://laravel.com/docs/middleware',
            'file' => 'app/Http/Middleware/'
        ],
        'routing' => [
            'title' => 'How does Routing work?',
            'desc' => 'The Router is responsible for dispatching requests to specific routes. It compares the request method and URI against your route files. When a match is found, it directs the flow to the assigned Controller.',
            'link' => 'https://laravel.com/docs/routing',
            'file' => 'routes/web.php'
        ],
        'controller' => [
            'title' => 'What is a Controller?',
            'desc' => 'Controllers group related request handling logic into a single class. They act as the middleman between your Database (Models) and the User Interface (Views). This is where your custom application logic belongs.',
            'link' => 'https://laravel.com/docs/controllers',
            'file' => 'app/Http/Controllers/'
        ],
        'database' => [
            'title' => 'What are Database Queries?',
            'desc' => 'When you use Eloquent or the Query Builder, Laravel sends SQL commands to your database. Atlas captures these commands, including the time they took, so you can optimize slow or repeated queries.',
            'link' => 'https://laravel.com/docs/queries',
        ],
        'cache' => [
            'title' => 'What is the Cache?',
            'desc' => 'Caching allows you to store data that is expensive to compute in a fast storage area (like Redis). A "Hit" means the data was retrieved instantly from memory, while a "Miss" means Laravel had to compute it again.',
            'link' => 'https://laravel.com/docs/cache',
        ],
        'events' => [
            'title' => 'What are Events?',
            'desc' => 'Laravel\'s events provide a simple observer implementation, allowing you to subscribe and listen for various events that occur in your application. They decouple different parts of your code for better organization.',
            'link' => 'https://laravel.com/docs/events',
        ],
        'view' => [
            'title' => 'What is View Rendering?',
            'desc' => 'Views contain the HTML served by your application. Blade is the powerful templating engine that compiles your .blade.php files into plain PHP and then into HTML. Rendering measures the time this process takes.',
            'link' => 'https://laravel.com/docs/blade',
            'file' => 'resources/views/'
        ],
        'response' => [
            'title' => 'What is an HTTP Response?',
            'desc' => 'All routes and controllers should return a response to be sent back to the user\'s browser. This include the status code, headers (like content-type), and the actual content the user sees.',
            'link' => 'https://laravel.com/docs/responses',
        ],
        'termination' => [
            'title' => 'What happens during Termination?',
            'desc' => 'Once the response is sent, the "terminate" method is called on any middleware or providers that support it. This is used for tasks that don\'t need to finish before the user sees the page, like logging or trace saving.',
            'link' => 'https://laravel.com/docs/middleware#terminable-middleware',
        ],
    ]
];
