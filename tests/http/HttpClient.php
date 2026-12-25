<?php
declare(strict_types=1);

namespace Tests\Http;

final class HttpClient
{
    private string $baseUrl;
    private string $cookieFile;
    private array $lastResponse = [];

    public function __construct(string $baseUrl)
    {
        $this->baseUrl = rtrim($baseUrl, '/');
        $this->cookieFile = sys_get_temp_dir() . '/lms-http-cookies-' . uniqid() . '.txt';
        touch($this->cookieFile);
    }

    public function __destruct()
    {
        if (is_file($this->cookieFile)) {
            @unlink($this->cookieFile);
        }
    }

    public function get(string $path): array
    {
        return $this->request('GET', $path, null);
    }

    public function post(string $path, array $data = [], array $files = []): array
    {
        return $this->request('POST', $path, $data, $files);
    }

    public function postJson(string $path, array $data = []): array
    {
        return $this->request('POST', $path, json_encode($data), [], 'application/json');
    }

    public function clearCookies(): void
    {
        file_put_contents($this->cookieFile, '');
    }

    public function url(string $path): string
    {
        return $this->baseUrl . '/' . ltrim($path, '/');
    }

    private function request(
        string $method,
        string $path,
        mixed $data,
        array $files = [],
        ?string $contentType = null
    ): array {
        $ch = curl_init($this->url($path));

        $headers = ['User-Agent: LMS-HttpTest/1.0'];

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HEADER => true,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_COOKIEJAR => $this->cookieFile,
            CURLOPT_COOKIEFILE => $this->cookieFile,
        ]);

        if ($method === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);

            if (!empty($files)) {
                $payload = $data;
                foreach ($files as $field => $filePath) {
                    $payload[$field] = new \CURLFile($filePath);
                }
                curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
            } elseif ($contentType === 'application/json') {
                $headers[] = 'Content-Type: application/json';
                curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
            } else {
                curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
            }
        }

        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

        $raw = curl_exec($ch);
        $error = curl_error($ch);
        $errno = curl_errno($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $headerSize = (int) curl_getinfo($ch, CURLINFO_HEADER_SIZE);
        $effectiveUrl = (string) curl_getinfo($ch, CURLINFO_EFFECTIVE_URL);

        if ($raw === false) {
            fwrite(STDERR, sprintf(
                "[HTTP CLIENT ERROR] %s %s -> errno=%d error=%s\n",
                $method,
                $this->url($path),
                $errno,
                $error
            ));

            return [
                'status' => 0,
                'headers' => [],
                'body' => '',
                'url' => $this->url($path),
                'error' => $error,
                'errno' => $errno,
            ];
        }

        $headersRaw = substr($raw, 0, $headerSize);
        $body = substr($raw, $headerSize);

        $parsed = [];
        foreach (explode("\r\n", $headersRaw) as $line) {
            if (str_contains($line, ':')) {
                [$name, $value] = explode(':', $line, 2);
                $parsed[strtolower(trim($name))] = trim($value);
            }
        }

        $this->lastResponse = [
            'status' => $status,
            'headers' => $parsed,
            'body' => $body,
            'url' => $effectiveUrl,
            'error' => null,
            'errno' => 0,
        ];

        return $this->lastResponse;
    }

    public function extractCsrf(string $html): ?string
    {
        if (preg_match('/name="_csrf"\s+value="([^"]+)"/', $html, $m)) {
            return $m[1];
        }
        return null;
    }

    public function extractFormAction(string $html, string $formIdOrText): ?string
    {
        $pattern = '/<form[^>]*action="([^"]+)"[^>]*>.*?' . preg_quote($formIdOrText, '/') . '/s';
        if (preg_match($pattern, $html, $m)) {
            return html_entity_decode($m[1], ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }
        return null;
    }
}