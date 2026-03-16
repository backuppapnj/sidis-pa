<?php

namespace App\Http\Middleware;

use App\Services\AuditService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class LogAccess
{
    private AuditService $auditService;

    public function __construct(AuditService $auditService)
    {
        $this->auditService = $auditService;
    }

    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Log the access
        $this->logAccess($request, $response);

        return $response;
    }

    /**
     * Log the access to audit trail.
     */
    private function logAccess(Request $request, Response $response): void
    {
        $user = auth()->user();
        $actionType = $this->determineActionType($request);
        $status = $response->isSuccessful() ? 'success' : 'failed';

        // Skip logging for certain routes (e.g., assets, health checks)
        if ($this->shouldSkipLogging($request)) {
            return;
        }

        try {
            $this->auditService->logAccess([
                'user_id' => $user?->id,
                'user_name' => $user?->name,
                'user_role' => $user?->roles->pluck('slug')->toArray(),
                'action_type' => $actionType,
                'action_description' => $this->getActionDescription($request),
                'action_status' => $status,
                'resource_type' => $this->getResourceType($request),
                'resource_id' => $this->getResourceId($request),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'session_id' => session()->getId(),
                'http_method' => $request->method(),
                'url' => $request->fullUrl(),
                'response_status' => $response->getStatusCode(),
            ]);
        } catch (\Exception $e) {
            // Log the error but don't interrupt the request
            \Log::error('Failed to log access: ' . $e->getMessage());
        }
    }

    /**
     * Determine the action type based on the request method.
     */
    private function determineActionType(Request $request): string
    {
        $method = $request->method();

        return match ($method) {
            'GET' => 'READ',
            'POST' => 'CREATE',
            'PUT', 'PATCH' => 'UPDATE',
            'DELETE' => 'DELETE',
            default => 'ACCESS',
        };
    }

    /**
     * Get a human-readable description of the action.
     */
    private function getActionDescription(Request $request): string
    {
        $method = $request->method();
        $path = $request->path();

        return "{$method} request to {$path}";
    }

    /**
     * Get the resource type from the request path.
     */
    private function getResourceType(Request $request): ?string
    {
        $path = $request->path();
        $segments = explode('/', $path);

        // Try to identify resource from path
        $resourceMap = [
            'users' => 'users',
            'pegawai' => 'pegawai',
            'attendance' => 'attendance',
            'events' => 'events',
            'reports' => 'reports',
            'settings' => 'settings',
            'audit-logs' => 'audit_logs',
            'roles' => 'roles',
            'permissions' => 'permissions',
        ];

        foreach ($segments as $segment) {
            if (isset($resourceMap[$segment])) {
                return $resourceMap[$segment];
            }
        }

        return null;
    }

    /**
     * Get the resource ID from the request path.
     */
    private function getResourceId(Request $request): ?string
    {
        $path = $request->path();
        $segments = explode('/', $path);

        // Look for numeric ID in segments
        foreach ($segments as $segment) {
            if (is_numeric($segment)) {
                return $segment;
            }
        }

        // Check route parameters
        if ($request->route()) {
            $params = $request->route()->parameters();
            foreach ($params as $key => $value) {
                if (is_numeric($value) || is_string($value)) {
                    return (string) $value;
                }
            }
        }

        return null;
    }

    /**
     * Check if logging should be skipped for this request.
     */
    private function shouldSkipLogging(Request $request): bool
    {
        $skipPaths = [
            'health',
            'ping',
            'assets',
            'css',
            'js',
            'images',
            'favicon',
            '_debugbar',
            'horizon',
            'telescope',
        ];

        $path = $request->path();

        foreach ($skipPaths as $skip) {
            if (str_contains($path, $skip)) {
                return true;
            }
        }

        return false;
    }
}
