<?php

declare(strict_types=1);

namespace DPay\Connect;

use DPay\Internal\ConnectInput;
use DPay\Internal\ConnectRequestor;
use Generator;

/**
 * Onboarding of a seller: create a draft, fill in the data segments, then finalize and send the seller to
 * getNextAction()->getUrl().
 *
 * Segment data are arrays named by the API fields and sent exactly as given: a missing key is not sent, null is sent as
 * null. The API validates them and answers with InvalidRequestException (getFieldErrors()). Every update replaces the
 * whole segment, so send all its fields each time.
 *
 * @phpstan-type NewOnboardingData array{
 *  partner_external_ref: string, first_name?: string, last_name?: string, email?: string, phone?: string,
 *  channel?: string|null, consents?: array<int, int>
 * }
 * @phpstan-type CompanyData array{
 *  has_nip?: bool, nip?: string, company_name?: string, registration_type?: int,
 *  street?: string, street_number?: string, apartment_number?: string|null, postal_code?: string, city?: string,
 *  voivodeship?: string|null, country_code?: string,
 *  company_has_other_correspondence_address?: bool|null, company_correspondence_street?: string,
 *  company_correspondence_street_number?: string, company_correspondence_apartment_number?: string|null,
 *  company_correspondence_postal_code?: string, company_correspondence_city?: string,
 *  company_correspondence_voivodeship?: string|null, company_correspondence_country_code?: string
 * }
 * @phpstan-type BankAccountData array{
 *  account_number?: string, no_website?: bool|null, url_address?: string|null, turnover?: int,
 *  avg_transaction_value?: int, monthly_transactions?: int, relationship_purpose?: bool, shop_industry_id?: int,
 *  shop_industry_description?: string|null, no_activity_code?: bool|null, main_activity_code?: string|null,
 *  main_activity_description?: string|null
 * }
 * @phpstan-type IdentityData array{
 *  pesel?: string, document_type?: int, document_issuing_country?: string, document_serial?: string,
 *  document_issuer?: string, document_expiration_date?: string,
 *  street?: string, street_number?: string, apartment_number?: string|null, postal_code?: string, city?: string,
 *  voivodeship?: string|null, country_code?: string,
 *  country_of_birth?: string, citizenships?: array<int, string>,
 *  has_other_registered_address?: bool, registered_street?: string, registered_street_number?: string,
 *  registered_apartment_number?: string|null, registered_postal_code?: string, registered_city?: string,
 *  registered_voivodeship?: string|null, registered_country_code?: string,
 *  has_other_correspondence_address?: bool, correspondence_street?: string, correspondence_street_number?: string,
 *  correspondence_apartment_number?: string|null, correspondence_postal_code?: string, correspondence_city?: string,
 *  correspondence_voivodeship?: string|null, correspondence_country_code?: string
 * }
 * @phpstan-type BeneficiaryData array{
 *  first_name?: string, last_name?: string, pep?: bool, pesel?: string, document_type?: int,
 *  document_issuing_country?: string, document_serial?: string, document_expiration?: string,
 *  street?: string, street_number?: string, apartment_number?: string|null, postal_code?: string, city?: string,
 *  voivodeship?: string|null, country_code?: string,
 *  country_of_birth?: string, citizenships?: array<int, string>,
 *  has_other_registered_address?: bool, registered_street?: string, registered_street_number?: string,
 *  registered_apartment_number?: string|null, registered_postal_code?: string, registered_city?: string,
 *  registered_voivodeship?: string|null, registered_country_code?: string,
 *  has_other_correspondence_address?: bool, correspondence_street?: string, correspondence_street_number?: string,
 *  correspondence_apartment_number?: string|null, correspondence_postal_code?: string, correspondence_city?: string,
 *  correspondence_voivodeship?: string|null, correspondence_country_code?: string,
 *  wealth_sources?: array<int, string>, wealth_sources_other?: string|null, bo_basis?: string|null,
 *  bo_ownership_percent?: int|float|null, bo_control_path?: string|null, control_rights?: array<int, string>|null,
 *  control_rights_note?: string|null
 * }
 */
final class OnboardingService
{
    private ConnectRequestor $api;

    public function __construct(ConnectRequestor $api)
    {
        $this->api = $api;
    }

    /**
     * Creates a draft. Repeating the same call after a network error ends with a validation error on `email`, because
     * the address is already taken - check with get() first and create again only after NotFoundException.
     *
     * @param array<string, mixed> $data
     * @phpstan-param NewOnboardingData $data `partner_external_ref` is your own reference of the seller: at most 128
     *        letters, digits, `.`, `_`, `-`; `phone` has 9 digits without a country prefix; `channel` is needed only
     *        when you have several
     */
    public function create(array $data): Onboarding
    {
        ConnectInput::assertNewRef($data);

        return Onboarding::fromArray($this->api->post('/onboarding', $data));
    }

    public function get(string $ref): OnboardingDetails
    {
        return OnboardingDetails::fromArray($this->api->get($this->path($ref)));
    }

    /**
     * One page of onboardings, newest first.
     *
     * @param int|null $perPage up to 200 (API default 50)
     * @param string|null $cursor getNextCursor() of the previous page
     * @return CursorPage<Onboarding>
     */
    public function list(?int $perPage = null, ?string $cursor = null): CursorPage
    {
        return CursorPage::fromArray(
            $this->api->get('/onboarding', ['per_page' => $perPage, 'cursor' => $cursor]),
            static fn (array $row): Onboarding => Onboarding::fromArray($row)
        );
    }

    /**
     * Iterates over all onboardings page by page, newest first.
     *
     * @return Generator<int, Onboarding>
     */
    public function iterate(?int $perPage = null, ?string $cursor = null): Generator
    {
        return CursorPage::iterate(fn (?string $next): CursorPage => $this->list($perPage, $next), $cursor);
    }

    /**
     * Checks what is missing and returns the next step. It changes nothing and can be repeated in every state.
     */
    public function finalize(string $ref): OnboardingFinalization
    {
        return OnboardingFinalization::fromArray($this->api->post($this->path($ref) . '/finalize'));
    }

    /**
     * Company data. With `has_nip: false` the seller becomes a natural person and company data are cleared.
     *
     * @param array<string, mixed> $data
     * @phpstan-param CompanyData $data
     */
    public function updateCompany(string $ref, array $data): Onboarding
    {
        return Onboarding::fromArray($this->api->patch($this->path($ref) . '/company', $data));
    }

    /**
     * Payout account and business profile. Set the company segment first.
     *
     * @param array<string, mixed> $data
     * @phpstan-param BankAccountData $data `turnover` and `avg_transaction_value` in whole PLN
     */
    public function updateBankAccount(string $ref, array $data): Onboarding
    {
        return Onboarding::fromArray($this->api->patch($this->path($ref) . '/bank-account', $data));
    }

    /**
     * Identity of a natural person or a sole trader (not of a company representative).
     *
     * @param array<string, mixed> $data
     * @phpstan-param IdentityData $data `document_type`: 1 national ID card, 2 residence card, 3 passport. Always send
     *        `apartment_number` and `voivodeship` too, as an empty string when there is none
     */
    public function updateIdentity(string $ref, array $data): Onboarding
    {
        return Onboarding::fromArray($this->api->patch($this->path($ref) . '/identity', $data));
    }

    /** Whether the person who fills in the onboarding may represent the company. Companies only. */
    public function updateRepresentation(string $ref, bool $isRepresentative): OnboardingRepresentation
    {
        return OnboardingRepresentation::fromArray(
            $this->api->patch($this->path($ref) . '/representation', ['is_representative' => $isRepresentative])
        );
    }

    /**
     * Stores a document. Every call stores another file - do not repeat it blindly.
     */
    public function uploadDocument(string $ref, DocumentUpload $document): UploadedDocument
    {
        return UploadedDocument::fromArray($this->api->post($this->path($ref) . '/documents', $document->toArray()));
    }

    /**
     * Adds a beneficial owner of a company. The same PESEL replaces the entry, so the call can be repeated.
     *
     * @param array<string, mixed> $data
     * @phpstan-param BeneficiaryData $data `document_type`: 1 national ID card, 4 passport (other values than in
     *        updateIdentity()); the date is `document_expiration`
     */
    public function addBeneficiary(string $ref, array $data): AddedBeneficiary
    {
        return AddedBeneficiary::fromArray($this->api->post($this->path($ref) . '/beneficiaries', $data));
    }

    /** @param string $uuid AddedBeneficiary::getBeneficiaryUuid() */
    public function removeBeneficiary(string $ref, string $uuid): Onboarding
    {
        return Onboarding::fromArray(
            $this->api->delete($this->path($ref) . '/beneficiaries/' . ConnectInput::segment($uuid, 'uuid'))
        );
    }

    private function path(string $ref): string
    {
        return '/onboarding/' . ConnectInput::ref($ref);
    }
}
