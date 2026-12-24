<?php

declare(strict_types=1);

namespace DPay\Connect;

use DPay\Internal\ConnectInput;
use DPay\Internal\ConnectRequestor;
use DPay\Internal\HttpTransport;

/**
 * Payouts of the balance of a seller.
 */
final class ConnectPayoutService
{
    private ConnectRequestor $api;

    public function __construct(ConnectRequestor $api)
    {
        $this->api = $api;
    }

    /**
     * Orders a payout of the whole available balance to the seller's account on file.
     *
     * A failed payout is returned, not thrown - check ConnectPayoutResult::isFailed(). After a network error
     * (TransportException) or a 5xx repeat the call with the same key: when the seller's channel has Connect terms, the
     * same payout is returned with its current status. Other sellers have no such protection - the API ignores the key
     * there, and a repeat after the first payout has finished orders another one. A new attempt after a failed payout
     * needs a new key. The SDK never repeats a request on its own.
     *
     * @param string $ref your reference of the seller
     * @param string $idempotencyKey 1-100 characters: letters, digits, `_`, `.`, `:`, `-`; unique across all your sellers
     */
    public function create(string $ref, string $idempotencyKey): ConnectPayoutResult
    {
        $response = $this->api->partnerRaw(
            'POST',
            '/merchants/' . ConnectInput::ref($ref) . '/payouts',
            [],
            ['Idempotency-Key' => ConnectInput::operationKey($idempotencyKey)]
        );
        $status = $response->getStatus();
        $data = $response->decodeJson() ?? [];
        // A failed payout (409) has an object under `payout`; an error has `false` there, or no such key
        if ($status >= 400 && !($status === 409 && is_array($data['payout'] ?? null))) {
            throw $this->api->mapError($response);
        }
        if (!is_string($data['status'] ?? null)) {
            throw HttpTransport::unexpected('Unexpected payout response', $response);
        }

        return ConnectPayoutResult::fromArray($data);
    }
}
