<?php

namespace App\Services;

use Google\Client as GoogleClient;
use GuzzleHttp\Client;
use RuntimeException;
use Throwable;

class FirebaseService
{
    private string $projectId;
    private Client $http;
    private GoogleClient $google;

    public function __construct()
    {
        $this->projectId = (string) config('fcm.project_id', '');
        if ($this->projectId === '') {
            throw new RuntimeException('FIREBASE_PROJECT_ID is not set.');
        }

        $path = (string) config('fcm.service_account_file', '');
        if ($path === '') {
            throw new RuntimeException('FIREBASE_CREDENTIALS is not set.');
        }

        // Support relative path like "storage/app/firebase/service-account.json"
        if (!str_starts_with($path, '/')) {
            $path = base_path($path); // or storage_path('app/firebase/service-account.json')
        }

        $this->google = new GoogleClient();
        $this->google->setAuthConfig($path);
        $this->google->addScope('https://www.googleapis.com/auth/firebase.messaging');

        $this->http = new Client([
            'base_uri' => 'https://fcm.googleapis.com/v1/',
            'timeout'  => 10,
        ]);
    }

    private function accessToken(): string
    {
        try {
            $token = $this->google->fetchAccessTokenWithAssertion();
            if (empty($token['access_token'])) {
                throw new RuntimeException('Unable to fetch Google access token.');
            }
            return $token['access_token'];
        } catch (Throwable $e) {
            throw new RuntimeException('Auth error: '.$e->getMessage());
        }
    }

    /**
     * Send a single FCM message.
     * Pass either 'token', 'topic', or 'condition' in $message. 'data' values must be strings.
     */
    public function send(array $message, bool $validateOnly = false): array
    {
        $access = $this->accessToken();

        $res = $this->http->post("projects/{$this->projectId}/messages:send", [
            'headers' => [
                'Authorization' => "Bearer {$access}",
                'Content-Type'  => 'application/json',
            ],
            'json' => [
                'message'       => $message,
                'validate_only' => $validateOnly,
            ],
        ]);

        return json_decode((string) $res->getBody(), true) ?? [];
    }
}
