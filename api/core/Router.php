<?php
/**
 * FAS System - Router Class
 * 
 * هذه الفئة تقوم بتوجيه الطلبات إلى المعالجات المناسبة
 */

namespace App\Core;

use Exception;

class Router
{
    private $routes = [];
    private $currentGroup = '';
    private $middleware = [];
    
    /**
     * Add a GET route
     */
    public function get(string $path, $handler): self
    {
        return $this->addRoute('GET', $path, $handler);
    }
    
    /**
     * Add a POST route
     */
    public function post(string $path, $handler): self
    {
        return $this->addRoute('POST', $path, $handler);
    }
    
    /**
     * Add a PUT route
     */
    public function put(string $path, $handler): self
    {
        return $this->addRoute('PUT', $path, $handler);
    }
    
    /**
     * Add a DELETE route
     */
    public function delete(string $path, $handler): self
    {
        return $this->addRoute('DELETE', $path, $handler);
    }
    
    /**
     * Add a PATCH route
     */
    public function patch(string $path, $handler): self
    {
        return $this->addRoute('PATCH', $path, $handler);
    }
    
    /**
     * Add a route for any method
     */
    public function any(string $path, $handler): self
    {
        return $this->addRoute(['GET', 'POST', 'PUT', 'DELETE', 'PATCH'], $path, $handler);
    }
    
    /**
     * Add a route with specific methods
     */
    public function match(array $methods, string $path, $handler): self
    {
        foreach ($methods as $method) {
            $this->addRoute($method, $path, $handler);
        }
        return $this;
    }
    
    /**
     * Add a route to the router
     */
    private function addRoute($methods, string $path, $handler): self
    {
        $methods = is_array($methods) ? $methods : [$methods];
        
        foreach ($methods as $method) {
            $this->routes[$method][] = [
                'path' => $this->currentGroup . $path,
                'handler' => $handler,
                'middleware' => $this->middleware
            ];
        }
        
        return $this;
    }
    
    /**
     * Create a route group
     */
    public function group(string $prefix, callable $callback): self
    {
        $previousGroup = $this->currentGroup;
        $this->currentGroup .= $prefix;
        
        $callback($this);
        
        $this->currentGroup = $previousGroup;
        return $this;
    }
    
    /**
     * Add middleware to routes
     */
    public function middleware(array $middleware): self
    {
        $this->middleware = $middleware;
        return $this;
    }
    
    /**
     * Dispatch the request to the appropriate handler
     */
    public function dispatch(Request $request): string
    {
        $method = $request->method();
        $path = $request->path();
        
        // Remove trailing slash except for root
        if (strlen($path) > 1) {
            $path = rtrim($path, '/');
        }
        
        // Find matching route
        $route = $this->findRoute($method, $path);
        
        if (!$route) {
            $response = new Response();
            return $response->notFound('Route not found');
        }
        
        // Extract route parameters
        $params = $this->extractParams($route['path'], $path);
        $request->setParams($params);
        
        // Execute route handler
        return $this->executeHandler($route['handler'], $request);
    }
    
    /**
     * Find a matching route
     */
    private function findRoute(string $method, string $path): ?array
    {
        if (!isset($this->routes[$method])) {
            return null;
        }
        
        foreach ($this->routes[$method] as $route) {
            if ($this->matchesPath($route['path'], $path)) {
                return $route;
            }
        }
        
        return null;
    }
    
    /**
     * Check if path matches route pattern
     */
    private function matchesPath(string $pattern, string $path): bool
    {
        // Convert route pattern to regex
        $regex = preg_replace('/\{([^}]+)\}/', '([^/]+)', $pattern);
        $regex = '#^' . $regex . '$#';
        
        return preg_match($regex, $path);
    }
    
    /**
     * Extract parameters from path
     */
    private function extractParams(string $pattern, string $path): array
    {
        $params = [];
        
        // Get parameter names from pattern
        preg_match_all('/\{([^}]+)\}/', $pattern, $matches);
        $paramNames = $matches[1];
        
        // Convert pattern to regex with named groups
        $regex = preg_replace('/\{([^}]+)\}/', '(?P<$1>[^/]+)', $pattern);
        $regex = '#^' . $regex . '$#';
        
        // Extract values
        if (preg_match($regex, $path, $matches)) {
            foreach ($paramNames as $name) {
                if (isset($matches[$name])) {
                    $params[$name] = $matches[$name];
                }
            }
        }
        
        return $params;
    }
    
    /**
     * Execute route handler
     */
    private function executeHandler($handler, Request $request): string
    {
        try {
            // Handle different types of handlers
            if (is_string($handler) && strpos($handler, '@') !== false) {
                // Controller@method format
                list($controllerName, $method) = explode('@', $handler);
                $controllerClass = "App\\Controllers\\$controllerName";
                
                if (!class_exists($controllerClass)) {
                    throw new Exception("Controller $controllerClass not found");
                }
                
                $controller = new $controllerClass();
                
                if (!method_exists($controller, $method)) {
                    throw new Exception("Method $method not found in controller $controllerClass");
                }
                
                return $controller->$method($request);
                
            } elseif (is_callable($handler)) {
                // Callable function
                return $handler($request);
                
            } else {
                throw new Exception('Invalid route handler');
            }
            
        } catch (Exception $e) {
            $response = new Response();
            return $response->serverError($e->getMessage());
        }
    }
    
    /**
     * Get all routes
     */
    public function getRoutes(): array
    {
        return $this->routes;
    }
    
    /**
     * Clear all routes
     */
    public function clear(): self
    {
        $this->routes = [];
        return $this;
    }
}