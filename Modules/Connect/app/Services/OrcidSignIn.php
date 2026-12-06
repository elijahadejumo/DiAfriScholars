<?php

namespace Modules\Connect\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * "Sign in with ORCID" (OAuth 2, /authenticate scope). Proves the person
 * controls an ORCID iD. We keep the iD and name in the session only; the
 * access token is discarded.
 */
class OrcidSignIn
{
    /** Sign-in is open only when switched on (CONNECT_SIGN_IN=true) and keys are set. */
    public function configured(): bool
    {
        return config('connect.sign_in')
            && filled(config('connect.orcid.client_id'))
            && filled(config('connect.orcid.client_secret'));
    }

    public function host(): string
    {
        return config('connect.orcid.sandbox') ? 'https://sandbox.orcid.org' : 'https://orcid.org';
    }

    public function redirectUri(): string
    {
        return route('connect.orcid.callback');
    }

    public function authorizeUrl(string $state): string
    {
        return $this->host().'/oauth/authorize?'.http_build_query([
            'client_id' => config('connect.orcid.client_id'),
            'response_type' => 'code',
            'scope' => '/authenticate',
            'redirect_uri' => $this->redirectUri(),
            'state' => $state,
        ]);
    }

    /**
     * Exchange the one-time code for the person's iD and name.
     *
     * @return array{orcid: string, name: ?string}
     */
    public function exchange(string $code): array
    {
        $response = Http::asForm()->acceptJson()->timeout(15)->post($this->host().'/oauth/token', [
            'client_id' => config('connect.orcid.client_id'),
            'client_secret' => config('connect.orcid.client_secret'),
            'grant_type' => 'authorization_code',
            'code' => $code,
            'redirect_uri' => $this->redirectUri(),
        ]);

        $orcid = $response->json('orcid');
        if (! $response->successful() || ! is_string($orcid) || ! preg_match('/^\d{4}-\d{4}-\d{4}-\d{3}[\dX]$/', $orcid)) {
            throw new RuntimeException('ORCID did not confirm the sign-in.');
        }

        return ['orcid' => $orcid, 'name' => $response->json('name') ?: null];
    }
}
