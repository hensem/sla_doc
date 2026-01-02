<?php

namespace App\Services\CouchDb;

use App\Services\LogService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class CouchDbClient
{
    public function __construct(protected array $config) {}

    protected function baseUrl(): string
    {
        return rtrim($this->config['url'] ?? '', '/');
    }

    protected function defaultDb(): string
    {
        return (string) ($this->config['db'] ?? '');
    }

    protected function request(string $method, string $path, array $options = []): array
    {
        $method = strtoupper($method);
        $path = '/'.ltrim($path, '/');

        // Laravel HTTP client options
        $timeout = (int) ($this->config['timeout'] ?? 15);
        $verifySsl = (bool) ($this->config['verify_ssl'] ?? true);
        $noKeepAlive = (bool) ($this->config['no_keepalive'] ?? true);

        $http = Http::baseUrl($this->baseUrl())
            ->timeout($timeout)
            ->retry(0, 0) // avoid hidden retries
            ->withOptions([
                'verify' => $verifySsl,
                'allow_redirects' => false, // optional: keeps behavior predictable
            ]);

        // Basic Auth (CouchDB supports it)
        $user = (string) ($this->config['user'] ?? '');
        $pass = (string) ($this->config['pass'] ?? '');
        if ($user !== '') {
            $http = $http->withBasicAuth($user, $pass);
        }

        // Force close connection to minimize keep-alive reuse (best-effort)
        if ($noKeepAlive) {
            $http = $http->withHeaders([
                'Connection' => 'close',
            ]);
        }

        // Support options: query, json, body, headers
        if (! empty($options['headers'])) {
            $http = $http->withHeaders((array) $options['headers']);
        }

        try {
            /** @var Response $res */
            $res = $http->send($method, $path);
            if (array_key_exists('json', $options)) {
                $res = $http->send($method, $path, ['json' => $options['json']]);
            } elseif (array_key_exists('body', $options)) {
                $res = $http->send($method, $path, ['body' => $options['body']]);
            }
        } catch (ConnectionException $e) {
            throw new RuntimeException("CouchDB connection failed: {$e->getMessage()}", 0, $e);
        }

        // Throw on 4xx/5xx with readable message
        try {
            $res->throw();
        } catch (RequestException $e) {
            $payload = $res->json();
            $msg = is_array($payload) && isset($payload['reason'])
                ? $payload['reason']
                : $res->body();

            throw new RuntimeException("CouchDB {$method} {$path} failed: {$msg}", 0, $e);
        }

        // CouchDB returns JSON for most endpoints
        return $res->json() ?? ['raw' => $res->body()];
    }

    public function ping(): array
    {
        return $this->request('GET', '/');
    }

    public function createDatabase(?string $database = null): array
    {
        $database = $database ?: $this->defaultDb();

        return $this->request('PUT', '/'.$this->encodeDb($database));
    }

    public function getDoc(string $id, ?string $database = null, array $query = []): array
    {
        $database = $database ?: $this->defaultDb();
        $path = '/'.$this->encodeDb($database).'/'.rawurlencode($id);

        if (! empty($query)) {
            $path .= '?'.http_build_query($query);
        }

        try {
            return $this->request('GET', $path);
        } catch (\RuntimeException $e) {
            // CouchDB missing document
            if (str_contains($e->getMessage(), 'missing')) {
                LogService::warning('CouchDB document missing', ['database' => $database, 'docID' => $id]);

                return []; // return empty instead of throw
            }
            throw $e; // retrow again
        }
    }

    public function allDocs(?string $database = null, array $query = []): array
    {
        $database = $database ?: $this->defaultDb();

        $params = array_merge([
            'include_docs' => 'true',
        ], $query);

        $path = '/'.rawurlencode($database).'/_all_docs?'.http_build_query($params);

        $res = $this->request('GET', $path);

        return array_values(array_map(
            fn ($row) => $row['doc'] ?? null,
            $res['rows'] ?? []
        ));
    }

    public function put(string $id, array $doc, ?string $database = null): array
    {
        $database = $database ?: $this->defaultDb();
        $path = '/'.$this->encodeDb($database).'/'.rawurlencode($id);

        return $this->request('PUT', $path, ['json' => $doc]);
    }

    public function post(array $doc, ?string $database = null): array
    {
        $database = $database ?: $this->defaultDb();
        $path = '/'.$this->encodeDb($database);

        return $this->request('POST', $path, ['json' => $doc]);
    }

    public function delete(string $id, string $rev, ?string $database = null): array
    {
        $database = $database ?: $this->defaultDb();
        $path = '/'.$this->encodeDb($database).'/'.rawurlencode($id).'?rev='.rawurlencode($rev);

        return $this->request('DELETE', $path);
    }

    public function find(array $selector, ?string $database = null, array $options = []): array
    {
        $database = $database ?: $this->defaultDb();
        $path = '/'.$this->encodeDb($database).'/_find';

        $payload = array_merge(['selector' => $selector], $options);

        $res = $this->request('POST', $path, ['json' => $payload]);

        // Return ONLY documents (no bookmark, no warnings, no execution stats)
        return array_values($res['docs'] ?? []);
    }

    public function view(string $design, string $view, ?string $database = null, array $query = []): array
    {
        $database = $database ?: $this->defaultDb();

        $path = '/'.$this->encodeDb($database)
            .'/_design/'.rawurlencode($design)
            .'/_view/'.rawurlencode($view);

        if (! empty($query)) {
            $path .= '?'.http_build_query($query);
        }

        $res = $this->request('GET', $path);

        // Return ONLY rows (no total_rows, no offset)
        return array_values($res['rows'] ?? []);
    }

    protected function encodeDb(string $database): string
    {
        // CouchDB db names are usually lowercase and url-safe; just ensure it is encoded for path
        return implode('/', array_map('rawurlencode', explode('/', $database)));
    }
}
