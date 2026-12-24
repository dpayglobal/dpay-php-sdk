<?php

declare(strict_types=1);

namespace DPay\Connect;

use DPay\Internal\ConnectInput;
use DPay\Internal\ConnectRequestor;
use Generator;

/**
 * Accounts of your sellers: balance, ledger, settlements. Needs the seller's authorization - without it the API answers with
 * PermissionException.
 */
final class MerchantService
{
    private ConnectRequestor $api;

    public function __construct(ConnectRequestor $api)
    {
        $this->api = $api;
    }

    /**
     * One page of sellers you onboarded, newest first. Sellers linked with an existing dpay account are not listed.
     *
     * @param int|null $perPage up to 200 (API default 50)
     * @param string|null $cursor getNextCursor() of the previous page
     * @return CursorPage<Merchant>
     */
    public function list(?int $perPage = null, ?string $cursor = null): CursorPage
    {
        return CursorPage::fromArray(
            $this->api->get('/merchants', ['per_page' => $perPage, 'cursor' => $cursor]),
            static fn (array $row): Merchant => Merchant::fromArray($row)
        );
    }

    /**
     * Iterates over all sellers page by page, newest first.
     *
     * @return Generator<int, Merchant>
     */
    public function iterate(?int $perPage = null, ?string $cursor = null): Generator
    {
        return CursorPage::iterate(fn (?string $next): CursorPage => $this->list($perPage, $next), $cursor);
    }

    public function get(string $ref): MerchantDetails
    {
        return MerchantDetails::fromArray($this->api->get($this->path($ref)));
    }

    /**
     * One page of the seller's ledger, newest first: payments and, for sellers you onboarded, also refunds, captures and
     * balance charges (see MerchantTransaction).
     *
     * @param int|null $perPage up to 200 (API default 50)
     * @param string|null $cursor getNextCursor() of the previous page
     * @return CursorPage<MerchantTransaction>
     */
    public function transactions(string $ref, ?int $perPage = null, ?string $cursor = null): CursorPage
    {
        return CursorPage::fromArray(
            $this->api->get($this->path($ref) . '/transactions', ['per_page' => $perPage, 'cursor' => $cursor]),
            static fn (array $row): MerchantTransaction => MerchantTransaction::fromArray($row)
        );
    }

    /**
     * @return Generator<int, MerchantTransaction>
     */
    public function iterateTransactions(string $ref, ?int $perPage = null, ?string $cursor = null): Generator
    {
        return CursorPage::iterate(fn (?string $next): CursorPage => $this->transactions($ref, $perPage, $next), $cursor);
    }

    /**
     * One page of settlements, newest first. For a linked seller settlements(), settlement() and accountFrame() throw
     * ApiErrorException (HTTP 409) with getErrorCode() `CONNECT_ACCOUNTING_NOT_READY`.
     *
     * @param int|null $perPage up to 200 (API default 50)
     * @param string|null $cursor getNextCursor() of the previous page
     * @return CursorPage<Settlement>
     */
    public function settlements(string $ref, ?int $perPage = null, ?string $cursor = null): CursorPage
    {
        return CursorPage::fromArray(
            $this->api->get($this->path($ref) . '/settlements', ['per_page' => $perPage, 'cursor' => $cursor]),
            static fn (array $row): Settlement => Settlement::fromArray($row)
        );
    }

    /**
     * @return Generator<int, Settlement>
     */
    public function iterateSettlements(string $ref, ?int $perPage = null, ?string $cursor = null): Generator
    {
        return CursorPage::iterate(fn (?string $next): CursorPage => $this->settlements($ref, $perPage, $next), $cursor);
    }

    /**
     * One settlement with a page of its payments. Unlike the lists it is paged by number.
     *
     * @param int|null $page from 1
     * @param int|null $perPage up to 500 (API default 100)
     */
    public function settlement(string $ref, int $id, ?int $page = null, ?int $perPage = null): SettlementDetails
    {
        return SettlementDetails::fromArray($this->api->get(
            $this->path($ref) . '/settlements/' . ConnectInput::id($id, 'id'),
            ['page' => $page, 'per_page' => $perPage]
        ));
    }

    /** Mints a new address of the embedded account view; call it each time you render the page. */
    public function accountFrame(string $ref): AccountFrame
    {
        return AccountFrame::fromArray($this->api->get($this->path($ref) . '/account-frame'));
    }

    private function path(string $ref): string
    {
        return '/merchants/' . ConnectInput::ref($ref);
    }
}
