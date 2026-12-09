<?php

namespace Modules\Contributions\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * "Sign in with LinkedIn" (OpenID Connect: openid, profile and email scopes).
 * LinkedIn shares only the person's name, photo and email with ordinary apps:
 * education and work history are not available, so ties are looked up
 * elsewhere (see TieFinder). The access token is used once and discarded.
 */
class LinkedInSignIn
{
    private const AUTHORIZE = 'https://www.linkedin.com/oauth/v2/authorization';

    private const TOKEN = 'https://www.linkedin.com/oauth/v2/accessToken';

    private const USERINFO = 'https://api.linkedin.com/v2/userinfo';

    public function configured(): bool
    {
        return filled(config('contributions.linkedin.client_id')) && filled(config('contributions.linkedin.client_secret'));
    }

    public function redirectUri(): string
    {
        return route('join.linkedin.callback');
    }

    public function authorizeUrl(string $state): string
    {
        return self::AUTHORIZE.'?'.http_build_query([
            'response_type' => 'code',
            'client_id' => config('contributions.linkedin.client_id'),
            'redirect_uri' => $this->redirectUri(),
            'state' => $state,
            'scope' => 'openid profile email',
        ]);
    }

    /**
     * Exchange the one-time code for the person's basic profile.
     *
     * @return array{sub: string, name: string, email_domain: ?string, picture: ?string}
     */
    public function exchange(string $code): array
    {
        $token = Http::asForm()->acceptJson()->timeout(15)->post(self::TOKEN, [
            'grant_type' => 'authorization_code',
            'code' => $code,
            'client_id' => config('contributions.linkedin.client_id'),
            'client_secret' => config('contributions.linkedin.client_secret'),
            'redirect_uri' => $this->redirectUri(),
        ])->json('access_token');

        if (! is_string($token) || $token === '') {
            throw new RuntimeException('LinkedIn did not confirm the sign-in.');
        }

        $person = Http::withToken($token)->acceptJson()->timeout(15)->get(self::USERINFO);
        $sub = $person->json('sub');
        $name = trim((string) ($person->json('name') ?: $person->json('given_name').' '.$person->json('family_name')));
        if (! $person->successful() || ! is_string($sub) || $sub === '' || $name === '') {
            throw new RuntimeException('LinkedIn did not share a name.');
        }

        return [
            'sub' => $sub,
            'name' => $name,
            // Only the domain of a verified email is kept: "gmu.edu" supports a current role at George Mason.
            'email_domain' => $person->json('email_verified') === true ? self::domain((string) $person->json('email')) : null,
            'picture' => self::picture($person->json('picture')),
        ];
    }

    public static function domain(string $email): ?string
    {
        $domain = strtolower(trim((string) substr(strrchr($email, '@') ?: '', 1)));

        return preg_match('/^[a-z0-9.-]+\.[a-z]{2,}$/', $domain) ? $domain : null;
    }

    /** LinkedIn photos are served from media.licdn.com; anything else is ignored. */
    public static function picture(mixed $url): ?string
    {
        if (! is_string($url) || ! str_starts_with($url, 'https://')) {
            return null;
        }
        $host = (string) parse_url($url, PHP_URL_HOST);

        return $host === 'licdn.com' || str_ends_with($host, '.licdn.com') ? $url : null;
    }
}
