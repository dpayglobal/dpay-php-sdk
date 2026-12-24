<?php

declare(strict_types=1);

namespace DPay\Connect;

use DPay\Internal\BaseUrls;
use DPay\Internal\ConnectInput;
use DPay\Internal\ConnectRequestor;
use DPay\Internal\HttpTransport;

/**
 * Refunds of payments registered on behalf of a seller. As of this version the API executes them only in the sandbox; for a live
 * payment it answers with InvalidRequestException and the code `CONNECT_LIVE_REFUND_NOT_READY`.
 */
final class ConnectRefundService
{
    private ConnectRequestor $api;

    public function __construct(ConnectRequestor $api)
    {
        $this->api = $api;
    }

    /**
     * Orders a refund, or returns the current state of the one ordered with this key.
     *
     * A failed refund is returned, not thrown - check ConnectRefund::isFailed(). While it is pending, after a network
     * error (TransportException) and after a 5xx repeat the call with the same key and the same request. A changed
     * amount or reason under the same key is a conflict (`REFUND_IDEMPOTENCY_CONFLICT`), and leaving the amount out is
     * not the same as giving the full amount. The SDK never repeats a request on its own.
     *
     * @param string $ref your reference of the seller
     * @param string $idempotencyKey 1-100 characters: letters, digits, `_`, `.`, `:`, `-`; unique across all your sellers
     */
    public function create(string $ref, ConnectRefundRequest $request, string $idempotencyKey): ConnectRefund
    {
        $headers = [
            'On-Behalf-Of' => ConnectInput::ref($ref),
            'Idempotency-Key' => ConnectInput::operationKey($idempotencyKey),
        ];
        $response = $this->api->sendRaw('POST', BaseUrls::PANEL, '/api/v1/pbl/refund', $request->toArray(), $headers);
        $status = $response->getStatus();
        $data = $response->decodeJson() ?? [];
        // The outcome of a refund, also a failed one (409), has an object under `refund`; an error has `false` there
        if (is_array($data['refund'] ?? null) && ($status < 300 || $status === 409)) {
            return ConnectRefund::fromArray($data);
        }

        throw $status >= 400 ? $this->api->mapError($response) : HttpTransport::unexpected('Unexpected refund response', $response);
    }

    /**
     * Shows how the refund would be financed, without ordering it.
     *
     * @param string $ref your reference of the seller
     */
    public function preview(string $ref, ConnectRefundRequest $request): ConnectRefundPreview
    {
        $response = $this->api->sendRaw(
            'POST',
            BaseUrls::PANEL,
            '/api/v1/pbl/check-refund-availability',
            $request->toArray(),
            ['On-Behalf-Of' => ConnectInput::ref($ref)]
        );
        if ($response->getStatus() >= 400) {
            throw $this->api->mapError($response);
        }
        $data = $this->api->decodeOrFail($response);
        if (!is_array($data['preview'] ?? null)) {
            throw HttpTransport::unexpected('Unexpected refund preview response', $response);
        }

        return ConnectRefundPreview::fromArray($data);
    }
}
