<?php

namespace App\Http\Middleware;

use App\Models\AuditLog;
use App\Support\WorkSite;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class AuditCriticalActions
{
    private const SENSITIVE = ['_token', 'password', 'password_confirmation', 'current_password', 'code', 'remember_token'];

    public function handle(Request $request, Closure $next): Response
    {
        if (! in_array($request->method(), ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            return $next($request);
        }

        $before = $this->snapshot($request);
        $response = $next($request);
        $user = $request->user();

        if ($user && $response->getStatusCode() < 400 && ! Str::startsWith((string) $request->route()?->getName(), 'profile.stamp.show')) {
            try {
                $after = $this->snapshot($request);
                $route = (string) $request->route()?->getName();
                [$resourceType, $resourceId] = $this->resource($request);
                AuditLog::create([
                    'user_id' => $user->id,
                    'site_id' => in_array($route, ['security.reset', 'security.restore'], true) ? null : WorkSite::current($request)?->id,
                    'module' => $this->module($route),
                    'action' => $this->action($request->method(), $route),
                    'route_name' => $route ?: null,
                    'resource_type' => $resourceType,
                    'resource_id' => $resourceId,
                    'description' => $this->description($route, $request->method()),
                    'old_values' => $before ?: null,
                    'new_values' => $after ?: $this->sanitize($request->except(self::SENSITIVE)),
                    'ip_address' => $request->ip(),
                    'browser' => $this->browser((string) $request->userAgent()),
                    'user_agent' => Str::limit((string) $request->userAgent(), 1000, ''),
                    'method' => $request->method(),
                    'url' => Str::limit($request->fullUrl(), 2000, ''),
                    'response_status' => $response->getStatusCode(),
                    'created_at' => now(),
                ]);
            } catch (Throwable $exception) {
                report($exception);
            }
        }

        return $response;
    }

    private function snapshot(Request $request): array
    {
        $route = (string) $request->route()?->getName();
        if (Str::startsWith($route, 'logistics.') && $request->route('medication')) {
            return $this->sanitize((array) DB::table('medications')->where('id', $request->route('medication'))->first());
        }
        foreach ($request->route()?->parameters() ?? [] as $value) {
            if ($value instanceof Model) {
                return $this->sanitize($value->fresh()?->getAttributes() ?? $value->getAttributes());
            }
        }

        return [];
    }

    private function resource(Request $request): array
    {
        foreach ($request->route()?->parameters() ?? [] as $key => $value) {
            if ($value instanceof Model) {
                return [class_basename($value), (string) $value->getKey()];
            }
            if (is_scalar($value) && in_array($key, ['medication', 'patient', 'order', 'user', 'role', 'asset', 'incident', 'ticket', 'invoice'], true)) {
                return [Str::headline($key), (string) $value];
            }
        }

        return [null, null];
    }

    private function sanitize(mixed $value, ?string $key = null): mixed
    {
        if ($key && in_array(Str::lower($key), self::SENSITIVE, true)) {
            return '[PROTEGIDO]';
        }
        if ($value instanceof UploadedFile) {
            return ['archivo' => $value->getClientOriginalName(), 'tipo' => $value->getClientMimeType(), 'tamano' => $value->getSize()];
        }
        if (is_object($value)) {
            $value = (array) $value;
        }
        if (is_array($value)) {
            $clean = [];
            foreach ($value as $childKey => $child) {
                $clean[$childKey] = $this->sanitize($child, (string) $childKey);
            }

            return $clean;
        }

        return is_string($value) ? Str::limit($value, 4000, '') : $value;
    }

    private function module(string $route): string
    {
        return match (true) {
            Str::startsWith($route, 'logistics.') => 'Logística',
            Str::startsWith($route, 'patients.') => 'Pacientes',
            Str::startsWith($route, 'attention-orders.') => 'Órdenes de atención',
            Str::startsWith($route, 'clinical-history.') => 'Historia clínica',
            Str::startsWith($route, 'pharmacy.') => 'Farmacia',
            Str::startsWith($route, 'equipment-support.') => 'Equipos y averías',
            Str::startsWith($route, 'support.') => 'Soporte',
            Str::startsWith($route, 'roles.') => 'Roles y permisos',
            Str::startsWith($route, 'access.') => 'Usuarios',
            Str::startsWith($route, 'configuration.') => 'Configuración',
            Str::startsWith($route, 'profile.') => 'Perfil',
            Str::startsWith($route, 'authorizations.') => 'Autorizaciones',
            default => 'Sistema',
        };
    }

    private function action(string $method, string $route): string
    {
        return match (true) {
            $method === 'DELETE' => 'eliminar',
            Str::contains($route, ['status', 'estado']) => 'cambiar_estado',
            Str::contains($route, ['movement', 'dispense', 'execute', 'approve', 'reject']) => 'procesar',
            $method === 'POST' => 'crear',
            in_array($method, ['PUT', 'PATCH'], true) => 'actualizar',
            default => Str::lower($method),
        };
    }

    private function description(string $route, string $method): string
    {
        return sprintf('%s mediante %s', $route ? Str::headline(str_replace('.', ' ', $route)) : 'Operación del sistema', $method);
    }

    private function browser(string $agent): string
    {
        foreach (['Edg' => 'Microsoft Edge', 'OPR' => 'Opera', 'Chrome' => 'Google Chrome', 'Firefox' => 'Mozilla Firefox', 'Safari' => 'Safari'] as $needle => $name) {
            if (str_contains($agent, $needle)) {
                preg_match('/'.preg_quote($needle, '/').'\/([\d.]+)/', $agent, $match);

                return trim($name.' '.($match[1] ?? ''));
            }
        }

        return $agent ? 'Otro navegador' : 'No identificado';
    }
}
