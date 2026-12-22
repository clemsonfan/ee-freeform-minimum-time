<?php

use ExpressionEngine\Service\Addon\Extension;
use Solspace\Addons\FreeformNext\Library\Composer\Components\Form;
use Solspace\Addons\FreeformNext\Library\DataObjects\FormRenderObject;
use Solspace\Addons\FreeformNext\Repositories\SettingsRepository;

require_once PATH_THIRD . 'freeform_next/vendor/autoload.php';

class Freeform_min_time_ext extends Extension
{
    protected $addon_name = 'freeform_min_time';

    private const CONFIG_KEY = 'freeform_min_completion_time_seconds';
    private const TOKEN_FIELD = 'freeform_min_time_token';
    private const DEFAULT_WAIT_SECONDS = 5;

    public function addSubmissionWaitToken(Form $form, FormRenderObject $renderObject): void
    {
        $waitSeconds = $this->getWaitSeconds();
        if ($waitSeconds < 1) {
            return;
        }

        $payload = [
            'issued_at_ms' => (int) floor(microtime(true) * 1000),
            'form_id' => $form->getId(),
            'form_hash' => $form->getHash(),
            'session_binding' => hash('sha256', session_id()),
        ];

        $serialized = json_encode($payload, JSON_UNESCAPED_SLASHES);
        if ($serialized === false) {
            return;
        }

        $encodedPayload = $this->base64UrlEncode($serialized);
        $signature = ee('Encrypt')->sign($encodedPayload, null, 'sha256');
        $token = $encodedPayload . '.' . $signature;

        $renderObject->appendToOutput(
            '<input type="hidden" name="' . self::TOKEN_FIELD . '" value="'
            . htmlspecialchars($token, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '" />'
        );
    }

    public function validateSubmissionWait(Form $form): void
    {
        $waitSeconds = $this->getWaitSeconds();
        if ($waitSeconds < 1) {
            return;
        }

        $token = ee()->input->post(self::TOKEN_FIELD);
        $payload = is_string($token) ? $this->decodeAndVerifyToken($token) : null;

        $validToken = is_array($payload)
            && isset($payload['issued_at_ms'], $payload['form_id'], $payload['form_hash'], $payload['session_binding'])
            && (int) $payload['form_id'] === $form->getId()
            && hash_equals((string) $form->getHash(), (string) $payload['form_hash'])
            && hash_equals(hash('sha256', session_id()), (string) $payload['session_binding']);

        $nowMs = (int) floor(microtime(true) * 1000);
        $issuedAtMs = $validToken ? filter_var($payload['issued_at_ms'], FILTER_VALIDATE_INT) : false;
        $elapsedMs = $issuedAtMs === false ? -1 : $nowMs - $issuedAtMs;

        if ($validToken && $elapsedMs >= ($waitSeconds * 1000)) {
            return;
        }

        $form->setMarkedAsSpam(
            'external',
            'Submission was made before the minimum wait time.',
            $issuedAtMs === false ? '' : (string) $elapsedMs
        );

        if (!$this->simulateSpamAsSuccessfulPost()) {
            $form->addError('Please wait before submitting this form.');
        }
    }

    private function getWaitSeconds(): int
    {
        $configured = ee()->config->item(self::CONFIG_KEY);
        if ($configured === false || $configured === null || $configured === '') {
            return self::DEFAULT_WAIT_SECONDS;
        }

        $seconds = filter_var($configured, FILTER_VALIDATE_INT);
        if ($seconds === false || $seconds < 0) {
            return self::DEFAULT_WAIT_SECONDS;
        }

        return $seconds;
    }

    private function decodeAndVerifyToken(string $token): ?array
    {
        if (strlen($token) > 1024) {
            return null;
        }

        $parts = explode('.', $token, 2);
        if (count($parts) !== 2 || $parts[0] === '' || $parts[1] === '') {
            return null;
        }

        [$encodedPayload, $signature] = $parts;
        $expectedSignature = ee('Encrypt')->sign($encodedPayload, null, 'sha256');
        if (!is_string($expectedSignature) || !hash_equals($expectedSignature, $signature)) {
            return null;
        }

        $serialized = $this->base64UrlDecode($encodedPayload);
        if ($serialized === null) {
            return null;
        }

        $payload = json_decode($serialized, true);

        return is_array($payload) ? $payload : null;
    }

    private function simulateSpamAsSuccessfulPost(): bool
    {
        return SettingsRepository::getInstance()
            ->getOrCreate()
            ->isSpamBlockLikeSuccessfulPost();
    }

    private function base64UrlEncode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }

    private function base64UrlDecode(string $value): ?string
    {
        $decoded = base64_decode(strtr($value, '-_', '+/') . str_repeat('=', (4 - strlen($value) % 4) % 4), true);

        return $decoded === false ? null : $decoded;
    }
}
