<?php

namespace RequestAtlas\Watchers;

use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Http\Client\Events\RequestSending;
use Illuminate\Http\Client\Events\ResponseReceived;
use RequestAtlas\Services\AtlasCollector;

class HttpClientWatcher
{
    protected AtlasCollector $collector;
    
    // Map spl_object_id of Request to Node ID
    protected array $activeRequests = [];

    public function __construct(AtlasCollector $collector)
    {
        $this->collector = $collector;
    }

    public function register(Dispatcher $events): void
    {
        $events->listen(RequestSending::class, [$this, 'handleSending']);
        $events->listen(ResponseReceived::class, [$this, 'handleResponse']);
    }

    public function handleSending(RequestSending $event): void
    {
        $request = $event->request;
        $key = spl_object_id($request);
        
        $method = $request->method();
        $url = $request->url();

        $nodeId = $this->collector->startNode(
            type: 'http_client',
            label: "HTTP {$method} {$url}",
            payload: [
                'method' => $method,
                'url' => $url,
                // 'headers' => $request->headers(), // Potentially sensitive
            ]
        );

        $this->activeRequests[$key] = $nodeId;
    }

    public function handleResponse(ResponseReceived $event): void
    {
        $request = $event->request;
        $key = spl_object_id($request);

        if (isset($this->activeRequests[$key])) {
            $nodeId = $this->activeRequests[$key];
            
            $response = $event->response;
            
            $this->collector->endNode($nodeId, [
                'status' => $response->status(),
                // 'body_sample' => substr($response->body(), 0, 200), // Optional
            ]);

            unset($this->activeRequests[$key]);
        }
    }
}
