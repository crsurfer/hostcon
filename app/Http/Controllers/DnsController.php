<?php

namespace App\Http\Controllers;

use App\Models\HostedSite;
use App\Services\CloudflareDns;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpKernel\Exception\HttpException;

final class DnsController extends Controller
{
    public function __construct(private readonly CloudflareDns $dns) {}

    public function index(Request $request): Response
    {
        $site = $this->site($request);
        $page = max(1, $request->integer('page', 1));
        $response = $this->dns->records($site->cloudflare_zone_id, $page);

        return response()->view('dashboard-dns', [
            'site' => $site,
            'records' => $response['result'],
            'types' => CloudflareDns::TYPES,
            'page' => $page,
            'totalPages' => (int) data_get($response, 'result_info.total_pages', 1),
        ])->header('Cache-Control', 'no-store');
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
            'content' => ['required', 'string', 'max:4096'],
            'ttl' => ['required', 'integer', 'between:1,86400'],
            'priority' => ['exclude_unless:type,MX', 'required', 'integer', 'between:0,65535'],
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

        return $this->change($site, $method, $record, $data);
    }

    private function change(HostedSite $site, string $method, ?string $record, array $data = []): RedirectResponse
    {
        try {
            $this->dns->change($method, $site->cloudflare_zone_id, $record, $data);
        } catch (HttpException $exception) {
            if (! in_array($exception->getStatusCode(), [404, 422], true)) {
                throw $exception;
            }

            return redirect()->route('dashboard.dns.index')->withErrors(['dns' => $exception->getMessage()]);
        }

        return redirect()->route('dashboard.dns.index')->with('dns_status',
            $method === 'DELETE' ? 'Registro eliminado.' : 'Registro guardado.');
    }

    private function site(Request $request): HostedSite
    {
        $site = HostedSite::query()->findOrFail($request->session()->get('hosting.site_id', ''));
        abort_unless($site->hasPaidHosting(), 403);
        abort_if($site->cloudflare_zone_id === null || $site->managed_domain === null, 404);
        abort_if(! $request->isMethodSafe() && $request->input('site_id') !== $site->getKey(), 409);

        return $site;
    }
}
