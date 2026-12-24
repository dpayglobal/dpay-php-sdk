<?php

declare(strict_types=1);

namespace DPay\Connect;

use DPay\Internal\ConnectInput;
use DPay\Internal\ConnectRequestor;
use DPay\Webhook\ObjectFields;

/**
 * Invitations of the other representatives and beneficial owners of a company.
 *
 * @phpstan-type InvitationData array{
 *  role?: string, first_name?: string, last_name?: string, email?: string, phone?: string,
 *  external_ref?: string|null, power_of_attorney_document_id?: int|null
 * }
 */
final class InvitationService
{
    private ConnectRequestor $api;

    public function __construct(ConnectRequestor $api)
    {
        $this->api = $api;
    }

    /**
     * Invites a person by e-mail and SMS. With your own `external_ref` a repeated call returns the existing invitation
     * (also a cancelled or expired one) and sends nothing; without it every call invites again.
     *
     * @param array<string, mixed> $data
     * @phpstan-param InvitationData $data `role`: Invitation::ROLE_*; `phone` has 9 digits without a country prefix;
     *        `power_of_attorney_document_id` is UploadedDocument::getDocumentId() of the power of attorney
     */
    public function create(string $ref, array $data): Invitation
    {
        return Invitation::fromArray($this->api->post($this->path($ref), $data));
    }

    /**
     * All invitations of the onboarding, oldest first.
     *
     * @return array<int, Invitation>
     */
    public function list(string $ref): array
    {
        return array_map([Invitation::class, 'fromArray'], ObjectFields::objects($this->api->get($this->path($ref)), 'invitations'));
    }

    /**
     * Sends the invitation again and extends it. At most once a minute: earlier the API answers with a
     * RateLimitException without getRetryAfter().
     */
    public function resend(string $ref, int $id): Invitation
    {
        return Invitation::fromArray($this->api->post($this->path($ref) . '/' . ConnectInput::id($id, 'id') . '/resend'));
    }

    public function cancel(string $ref, int $id): Invitation
    {
        return Invitation::fromArray($this->api->delete($this->path($ref) . '/' . ConnectInput::id($id, 'id')));
    }

    private function path(string $ref): string
    {
        return '/onboarding/' . ConnectInput::ref($ref) . '/invitations';
    }
}
