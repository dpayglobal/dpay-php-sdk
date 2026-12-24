<?php

declare(strict_types=1);

namespace DPay\Connect;

use DPay\Currency;
use DPay\Exception\PaymentRejectedException;
use DPay\Internal\BaseUrls;
use DPay\Internal\ConnectInput;
use DPay\Internal\ConnectRequestor;
use DPay\Payment\RegisteredPayment;
use DPay\Payment\RegisterPaymentRequest;

/**
 * Payments registered on behalf of a seller.
 */
final class ConnectPaymentService
{
    private ConnectRequestor $api;

    public function __construct(ConnectRequestor $api)
    {
        $this->api = $api;
    }

    /**
     * Registers a payment for the seller. The request is the same RegisterPaymentRequest as in DPayClient, limited to
     * PLN, transactionType `transfers`, BLIK and online transfers; withConnectFee() sets your fee for this payment.
     *
     * The idempotency key (1-190 printable ASCII characters, per seller) decides whether the buyer is charged twice:
     * - after a network error (TransportException) or a 5xx (ApiServerException) repeat the call with the same key and
     *   the same data - an already registered payment is returned with isIdempotentReplay();
     * - ApiErrorException (HTTP 409) with the code `PAYMENT_IN_PROGRESS` or `PAYMENT_PENDING_RECONCILIATION` means that
     *   the outcome is not known yet - check the payment before you use another key;
     * - a declined payment (PaymentRejectedException) is replayed for the same key, so a new attempt needs a new key.
     * The SDK never repeats a request on its own.
     *
     * @param string $ref your reference of the seller
     */
    public function register(string $ref, RegisterPaymentRequest $request, string $idempotencyKey): RegisteredPayment
    {
        $headers = [
            'On-Behalf-Of' => ConnectInput::ref($ref),
            'Idempotency-Key' => ConnectInput::registrationKey($idempotencyKey),
        ];
        $response = $this->api->sendRaw('POST', BaseUrls::API_PAYMENTS, '/api/v1_0/payments/register', $request->toConnectBody(), $headers);
        if ($response->getStatus() >= 400) {
            throw $this->api->mapError($response);
        }
        $data = $this->api->decodeOrFail($response);
        $replay = strtolower($response->getHeader('Idempotent-Replay') ?? '') === 'true';

        if (($data['error'] ?? false) === true || ($data['status'] ?? true) === false) {
            throw PaymentRejectedException::fromResponse($data, $replay);
        }

        return RegisteredPayment::fromArray($data, Currency::PLN, $replay);
    }
}
