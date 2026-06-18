<?php

namespace App\Http\Middleware;

use Illuminate\Http\Middleware\TrustHosts as Middleware;

class TrustApplicationHosts extends Middleware
{
    /**
     * @return array<int, string|null>
     */
    public function hosts(): array
    {
        $hosts = [
            $this->allSubdomainsOfApplicationUrl(),
        ];

        foreach (config('security.extra_hosts', []) as $host) {
            if (is_string($host) && $host !== '') {
                $hosts[] = $host;
            }
        }

        return $hosts;
    }

    protected function shouldSpecifyTrustedHosts(): bool
    {
        if (! config('security.trust_hosts', false)) {
            return false;
        }

        return parent::shouldSpecifyTrustedHosts();
    }
}
