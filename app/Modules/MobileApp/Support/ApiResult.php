<?php

declare(strict_types=1);

namespace App\Modules\MobileApp\Support;

use Illuminate\Http\Client\Response;

/**
 * One answer from the shopper API, in the ApiResponses envelope: success, message,
 * data, meta, errors.
 */
final class ApiResult
{
    /**
     * @param  array<string, mixed>|null  $meta
     * @param  array<string, list<string>>  $errors
     */
    public function __construct(
        public readonly int $status,
        public readonly ?string $message,
        public readonly mixed $data,
        public readonly ?array $meta = null,
        public readonly array $errors = [],
    ) {}

    public static function fromResponse(Response $response): self
    {
        $body = $response->json();
        $body = is_array($body) ? $body : [];

        return new self(
            status: $response->status(),
            message: is_string($body['message'] ?? null) ? $body['message'] : null,
            data: $body['data'] ?? null,
            meta: is_array($body['meta'] ?? null) ? $body['meta'] : null,
            errors: is_array($body['errors'] ?? null) ? $body['errors'] : [],
        );
    }

    public function ok(): bool
    {
        return $this->status >= 200 && $this->status < 300;
    }

    public function notFound(): bool
    {
        return $this->status === 404;
    }

    /** A field-level validation error (422 with an errors object). */
    public function invalid(): bool
    {
        return $this->status === 422 && $this->errors !== [];
    }

    /**
     * The message to show the shopper when the call was refused. Business rule refusals
     * carry a message written for the shopper (API_DOCUMENTATION, "Response envelope").
     */
    public function errorMessage(): string
    {
        return match (true) {
            $this->status === 429 => 'Too many attempts. Wait a minute and try again.',
            $this->status === 403 => 'This is not available in the app.',
            $this->status === 404 => 'This could not be found. It may have been removed.',
            default => $this->message ?: 'Something went wrong. Please try again.',
        };
    }

    /**
     * @return array<int|string, mixed>
     */
    public function array(): array
    {
        return is_array($this->data) ? $this->data : [];
    }
}
