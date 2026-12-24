<?php

namespace App\Http\Controllers;

use App\Models\HostedSite;
use App\Models\ManagedDnsZone;
use App\Services\CloudflareDns;
use App\Services\MysiteBridge;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use JsonException;
use Symfony\Component\HttpKernel\Exception\HttpException;

final class DnsController extends Controller
{
    public function __construct(private readonly CloudflareDns $dns) {}

    public function index(Request $request): Response
    {
        $site = $this->site($request);
        $page = max(1, $request->integer('page', 1));
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:120'],
            'type' => ['nullable', Rule::in(CloudflareDns::TYPES)],
            'proxied' => ['nullable', 'in:0,1'],
            'order' => ['nullable', 'in:type,name,content,ttl,proxied'],
            'direction' => ['nullable', 'in:asc,desc'],
        ]);
        $filters = array_filter($filters, fn ($value): bool => $value !== null && $value !== '');
        if (isset($filters['proxied'])) {
            $filters['proxied'] = $filters['proxied'] === '1' ? 'true' : 'false';
        }
        $response = $this->dns->records($site->cloudflare_zone_id, $page, $filters);

        return response()->view('dashboard-dns', [
            'site' => $site,
            'records' => $response['result'],
            'types' => CloudflareDns::TYPES,
            'params' => $this->params($site),
            'page' => $page,
            'totalPages' => (int) data_get($response, 'result_info.total_pages', 1),
            'totalCount' => (int) data_get($response, 'result_info.total_count', count($response['result'])),
        ])->header('Cache-Control', 'no-store');
    }

    public function connectSite(Request $request): RedirectResponse
    {
        $site = $this->site($request);
        $data = $request->validate([
            'target' => ['required', 'string', 'max:253'],
            'verification' => ['required', 'string', 'regex:/\Aepic-verify=[a-f0-9]{40}\z/'],
            'confirmed' => ['accepted'],
        ]);
        $target = strtolower(rtrim($data['target'], '.'));
        $domain = $site->managed_domain;
        if (! filter_var($target, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) || ! str_contains($target, '.')
            || filter_var($target, FILTER_VALIDATE_IP) || $domain === $target || str_ends_with($target, '.'.$domain)) {
            throw ValidationException::withMessages(['target' => 'Usá el destino CNAME externo que te dio EpicStudio.']);
        }

        return $this->attempt($site, 'dashboard.dns.index', function () use ($site, $domain, $target, $data): string {
            $this->dns->connectSite($site->cloudflare_zone_id, $domain, $target, $data['verification']);

            return 'Registros preparados. Volvé a EpicStudio para verificar el dominio y publicar.';
        });
    }

    public function settings(Request $request): Response
    {
        $site = $this->site($request);
        $zone = $this->dns->zone($site->cloudflare_zone_id);
        $dnssec = $this->optional(fn (): array => $this->dns->dnssec($site->cloudflare_zone_id));
        $options = $this->optional(fn (): array => $this->dns->settings($site->cloudflare_zone_id));

        return response()->view('dashboard-dns-settings', [
            'site' => $site, 'zone' => $zone, 'dnssec' => $dnssec, 'options' => $options,
            'params' => $this->params($site),
        ])->header('Cache-Control', 'no-store');
    }

    public function analytics(Request $request): Response
    {
        $site = $this->site($request);
        $days = in_array($request->integer('days'), [1, 7, 30], true) ? $request->integer('days') : 7;

        return response()->view('dashboard-dns-analytics', [
            'site' => $site, 'params' => $this->params($site), 'days' => $days,
            'metrics' => $this->optional(fn (): array => $this->dns->analytics($site->cloudflare_zone_id, $days)),
        ])->header('Cache-Control', 'no-store');
    }

    public function saveSettings(Request $request): RedirectResponse
    {
        $site = $this->site($request);
        $input = $request->validate([
            'setting' => ['required', 'in:dnssec,multi_signer,pre_signed,nsec3,multi_provider,flatten_all_cnames,nameservers'],
            'value' => ['required', 'in:0,1,cloudflare.standard,cloudflare.advanced'],
            'confirmed' => ['accepted'],
        ]);
        $setting = $input['setting'];
        $value = $input['value'];
        abort_unless($setting === 'nameservers' ? str_starts_with($value, 'cloudflare.') : in_array($value, ['0', '1'], true), 422);
        $enabled = $value === '1';

        return $this->attempt($site, 'dashboard.dns.settings', function () use ($site, $setting, $value, $enabled): string {
            $id = $site->cloudflare_zone_id;
            match ($setting) {
                'dnssec' => $this->dns->dnssec($id, ['status' => $enabled ? 'active' : 'disabled']),
                'multi_signer' => $this->dns->dnssec($id, ['dnssec_multi_signer' => $enabled]),
                'pre_signed' => $this->dns->dnssec($id, ['dnssec_presigned' => $enabled]),
                'nsec3' => $this->dns->dnssec($id, ['dnssec_use_nsec3' => $enabled]),
                'nameservers' => $this->dns->settings($id, ['nameservers' => ['type' => $value]]),
                default => $this->dns->settings($id, [$setting => $enabled]),
            };

            return 'Ajuste actualizado.';
        });
    }

    public function export(Request $request): Response
    {
        $site = $this->site($request);

        return response($this->dns->export($site->cloudflare_zone_id), 200, [
            'Content-Type' => 'text/plain; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="'.$site->managed_domain.'.txt"',
            'Cache-Control' => 'no-store',
        ]);
    }

    public function import(Request $request): RedirectResponse
    {
        $site = $this->site($request);
        $request->validate(['zone_file' => ['required', 'file', 'max:256'], 'confirmed' => ['accepted']]);
        $file = $request->file('zone_file')->get();
        if ($file === false || str_contains($file, "\0")) {
            throw ValidationException::withMessages(['zone_file' => 'Seleccioná un archivo de zona BIND en texto.']);
        }

        return $this->attempt($site, 'dashboard.dns.index', function () use ($request, $site, $file): string {
            $result = $this->dns->import($site->cloudflare_zone_id, $file, $request->boolean('proxied'));

            return sprintf(__('Registros importados: %d de %d detectados.'), $result['recs_added'] ?? 0, $result['total_records_parsed'] ?? 0);
        });
    }

    public function store(Request $request): RedirectResponse
    {
        return $this->save($request, 'POST');
    }

    public function update(Request $request, string $record): RedirectResponse
    {
        return $this->save($request, 'PATCH', $record);
    }

    public function destroy(Request $request, string $record): RedirectResponse
    {
        $site = $this->site($request);
        $request->validate(['confirm_delete' => ['accepted']]);

        return $this->change($site, 'DELETE', $record);
    }

    private function save(Request $request, string $method, ?string $record = null): RedirectResponse
    {
        $site = $this->site($request);
        $data = $request->validate([
            'type' => ['required', Rule::in(CloudflareDns::TYPES)],
            'name' => ['required', 'string', 'max:253', 'regex:/\A(?:@|(?:\*\.)?[a-z0-9_-]+(?:\.[a-z0-9_-]+)*\.?)\z/i'],
            'content' => [Rule::requiredIf(! in_array($request->input('type'), CloudflareDns::STRUCTURED_TYPES, true)), 'nullable', 'string', 'max:4096'],
            'ttl' => ['required', 'integer', 'between:1,86400'],
            'priority' => ['exclude_unless:type,MX', 'required', 'integer', 'between:0,65535'],
            'record_data' => ['nullable', 'string', 'max:8192'],
            'proxied' => ['sometimes', 'boolean'],
            'comment' => ['sometimes', 'nullable', 'string', 'max:500'],
            'tags' => ['sometimes', 'nullable', 'string', 'max:1200'],
        ]);
        $name = strtolower(rtrim($data['name'], '.'));
        $domain = $site->managed_domain;
        if ($name === '@' || $name === $domain) {
            $data['name'] = $domain;
        } elseif (str_ends_with($name, '.'.$domain)) {
            $data['name'] = $name;
        } else {
            $data['name'] = $name.'.'.$domain;
        }
        $data['ttl'] = (int) $data['ttl'];
        if (isset($data['priority'])) {
            $data['priority'] = (int) $data['priority'];
        }
        if (in_array($data['type'], CloudflareDns::STRUCTURED_TYPES, true)) {
            try {
                $structured = json_decode((string) ($data['record_data'] ?? ''), false, 16, JSON_THROW_ON_ERROR);
            } catch (JsonException) {
                $structured = null;
            }
            if (! $structured instanceof \stdClass || (array) $structured === []) {
                throw ValidationException::withMessages(['record_data' => 'Ingresá los campos del registro como un objeto JSON.']);
            }
            unset($data['content']);
            $data['data'] = $structured;
        }
        unset($data['record_data']);
        if (isset($data['proxied']) && in_array($data['type'], CloudflareDns::PROXY_TYPES, true)) {
            $data['proxied'] = (bool) $data['proxied'];
            if ($data['proxied']) {
                $data['ttl'] = 1;
            }
        } else {
            unset($data['proxied']);
        }
        if (array_key_exists('tags', $data)) {
            $data['tags'] = array_values(array_filter(array_map('trim', explode(',', (string) $data['tags']))));
        }
        if (strlen($data['name']) > 253) {
            throw ValidationException::withMessages(['name' => 'El nombre completo del registro supera 253 caracteres.']);
        }

        return $this->change($site, $method, $record, $data);
    }

    private function change(HostedSite|ManagedDnsZone $site, string $method, ?string $record, array $data = []): RedirectResponse
    {
        return $this->attempt($site, 'dashboard.dns.index', function () use ($site, $method, $record, $data): string {
            if ($site instanceof ManagedDnsZone && $record !== null) {
                $entry = $this->dns->record($site->cloudflare_zone_id, $record);
                abort_if(str_contains((string) ($entry['content'] ?? ''), '.cfargotunnel.com')
                    || data_get($entry, 'meta.managed_by_apps') || data_get($entry, 'meta.managed_by_argo_tunnel'),
                    422, 'Este registro está administrado por un servicio del proveedor.');
            }
            $this->dns->change($method, $site->cloudflare_zone_id, $record, $data);

            return $method === 'DELETE' ? 'Registro eliminado.' : 'Registro guardado.';
        });
    }

    private function attempt(HostedSite|ManagedDnsZone $site, string $route, callable $callback): RedirectResponse
    {
        $redirect = redirect()->route($route, $this->params($site));
        try {
            return $redirect->with('dns_status', $callback());
        } catch (HttpException $exception) {
            return $redirect->withErrors(['dns' => $exception->getMessage()]);
        }
    }

    private function optional(callable $callback): ?array
    {
        try {
            return $callback();
        } catch (HttpException) {
            return null;
        }
    }

    private function params(HostedSite|ManagedDnsZone $site): array
    {
        return $site instanceof ManagedDnsZone ? ['zone' => $site->getKey()] : [];
    }

    private function site(Request $request): HostedSite|ManagedDnsZone
    {
        $id = $request->query('zone');
        if ($id !== null) {
            abort_unless(is_string($id) && $request->user(), 404);
            $site = ManagedDnsZone::query()->where('user_id', $request->user()->getKey())->findOrFail($id);
        } else {
            $site = HostedSite::selected($request);
            abort_unless($site->allowsManagedDns(), 403);
        }
        abort_if($site->cloudflare_zone_id === null || $site->managed_domain === null
            || ! CloudflareDns::isCustomerDomain($site->managed_domain), 404);
        abort_if(! $request->isMethodSafe() && $request->input('site_id') !== $site->getKey(), 409);

        if ($site instanceof HostedSite) {
            app(MysiteBridge::class)->inventory($site);
        }

        return $site;
    }
}
