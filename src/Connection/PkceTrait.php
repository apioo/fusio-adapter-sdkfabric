<?php
/*
 * Fusio - Self-Hosted API Management for Builders.
 * For the current version and information visit <https://www.fusio-project.org/>
 *
 * Copyright (c) Christoph Kappestein <christoph.kappestein@gmail.com>
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *     http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 */

namespace Fusio\Adapter\SdkFabric\Connection;

use Fusio\Engine\ParametersInterface;

/**
 * Adds PKCE (S256) to an OAuth2 connection. The engine hooks have no shared state between the authorization redirect
 * and the token request, so the code verifier is derived deterministically from the client secret. This keeps the
 * challenge at the redirect and the verifier at the token request consistent.
 *
 * @author  Christoph Kappestein <christoph.kappestein@gmail.com>
 * @license http://www.apache.org/licenses/LICENSE-2.0
 * @link    https://www.fusio-project.org/
 */
trait PkceTrait
{
    public function getRedirectUriParameters(string $redirectUri, string $state, ParametersInterface $config): array
    {
        $params = parent::getRedirectUriParameters($redirectUri, $state, $config);
        $params['code_challenge'] = $this->generateChallenge($config);
        $params['code_challenge_method'] = 'S256';
        return $params;
    }

    public function getAuthorizationCodeParameters(string $code, string $redirectUri, ParametersInterface $config): array
    {
        $params = parent::getAuthorizationCodeParameters($code, $redirectUri, $config);
        $params['code_verifier'] = $this->generateVerifier($config);
        return $params;
    }

    private function generateVerifier(ParametersInterface $config): string
    {
        // 43 characters of base64url, within the 43-128 range required by RFC 7636
        return $this->base64UrlEncode(hash_hmac('sha256', 'pkce:' . $this->getClientId($config), $this->getClientSecret($config), true));
    }

    private function generateChallenge(ParametersInterface $config): string
    {
        return $this->base64UrlEncode(hash('sha256', $this->generateVerifier($config), true));
    }

    private function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }
}
