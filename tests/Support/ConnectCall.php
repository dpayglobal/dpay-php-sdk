<?php

declare(strict_types=1);

namespace DPay\Tests\Support;

use DPay\Card\CardRecurringRegistration;
use DPay\Connect\ConnectClient;
use DPay\Connect\ConnectFee;
use DPay\Connect\ConnectRefundRequest;
use DPay\Connect\DocumentUpload;
use DPay\Money;
use DPay\Payment\Payer;
use DPay\Payment\PayoutInstruction;
use DPay\Payment\PayoutPosition;
use DPay\Payment\RegisterPaymentRequest;
use DPay\Payment\ReturnUrls;
use DPay\Recurring\RecurringRegistration;
use DPay\Webhook\WebhookTarget;
use LogicException;

/** Executes the `call` of a connect_vectors.json case on a ConnectClient. */
final class ConnectCall
{
    /**
     * @param array<string, mixed> $args
     * @return mixed
     */
    public static function run(ConnectClient $client, string $service, string $method, array $args)
    {
        $target = Json::map(get_object_vars($client))[$service] ?? null;
        if (!is_object($target)) {
            throw new LogicException(sprintf('Unknown service "%s"', $service));
        }

        $arguments = [];
        foreach ((new \ReflectionMethod($target, $method))->getParameters() as $parameter) {
            $name = strtolower((string) preg_replace('/(?<=[a-z])[A-Z]/', '_$0', $parameter->getName()));
            if (!array_key_exists($name, $args)) {
                $arguments[] = $parameter->getDefaultValue();
                continue;
            }
            $arguments[] = self::argument($service, $name, $args[$name]);
            unset($args[$name]);
        }
        if ($args !== []) {
            throw new LogicException(sprintf('Unknown args of %s.%s: %s', $service, $method, implode(', ', array_keys($args))));
        }
        $callable = [$target, $method];
        if (!is_callable($callable)) {
            throw new LogicException(sprintf('Unknown method "%s"', $method));
        }
        $result = $callable(...$arguments);

        return $result instanceof \Traversable ? iterator_to_array($result, false) : $result;
    }

    /**
     * @param mixed $value
     * @return mixed
     */
    private static function argument(string $service, string $name, $value)
    {
        if ($name === 'document') {
            return self::document(Json::map($value));
        }
        if ($name === 'request') {
            return $service === 'payments' ? self::payment(Json::map($value)) : self::refund(Json::map($value));
        }

        return $value;
    }

    /**
     * @param array<string, mixed> $data
     */
    private static function document(array $data): DocumentUpload
    {
        $filename = Json::string($data['filename']);
        $contents = (string) base64_decode(Json::string($data['content_base64']), true);

        return isset($data['document_id'])
            ? DocumentUpload::regulated(Json::int($data['document_id']), $filename, $contents)
            : DocumentUpload::create(Json::string($data['document_type']), Json::string($data['subject']), $filename, $contents);
    }

    /**
     * @param array<string, mixed> $data
     */
    private static function money(array $data): Money
    {
        return Money::of(Json::int($data['value_minor']), Json::string($data['currency'] ?? 'PLN'));
    }

    /**
     * @param array<string, mixed> $data
     */
    private static function refund(array $data): ConnectRefundRequest
    {
        $request = ConnectRefundRequest::create(Json::string($data['transaction_id']), isset($data['value_minor']) ? self::money($data) : null);
        if (isset($data['reason'])) {
            $request->withReason(Json::string($data['reason']));
        }
        foreach (Json::maps($data['item_refunds'] ?? []) as $item) {
            $request->withItemRefund(Json::string($item['item_ref']), Money::pln(Json::int($item['amount_minor'])));
        }

        return $request;
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function payment(array $data): RegisterPaymentRequest
    {
        $string = static fn (string $key): string => Json::string($data[$key] ?? null);
        $request = RegisterPaymentRequest::create(
            self::money($data),
            $string('transactionType'),
            new ReturnUrls($string('url_success'), $string('url_fail'), isset($data['url_ipn']) ? $string('url_ipn') : null)
        );
        /** @var array<string, callable(): RegisterPaymentRequest> $setters */
        $setters = [
            'description' => static fn () => $request->withDescription($string('description')),
            'custom' => static fn () => $request->withCustom($string('custom')),
            'reference' => static fn () => $request->withReference($string('reference')),
            'email' => static fn () => $request->withPayer(Payer::create()->withEmail($string('email'))),
            'creditcard' => static fn () => $request->withCreditCard($data['creditcard'] === true),
            'blik_code' => static fn () => $request->withBlikCode($string('blik_code'), $string('user_agent'), $string('user_ip')),
            'authorize_only' => static fn () => $request->withAuthorizeOnly($data['authorize_only'] === true),
            'recurring_alias' => static fn () => $request->withRecurringAlias($string('recurring_alias')),
            'card_recurring_alias' => static fn () => $request->withCardRecurringAlias($string('card_recurring_alias')),
            'card_recurring_operation' => static fn () => $request->withCardRecurringOperation($string('card_recurring_operation')),
            'recurring_registration' => static function () use ($request, $data): RegisterPaymentRequest {
                $recurring = Json::stringMap($data['recurring_registration']);

                return $request->withRecurringRegistration(RecurringRegistration::create($recurring['label'], $recurring['model'], $recurring['terms_url']));
            },
            'register_card_recurring' => static fn () => $request->withCardRecurring(
                CardRecurringRegistration::create(Json::stringMap($data['register_card_recurring'])['label'])
            ),
            'webhook' => static function () use ($request, $data): RegisterPaymentRequest {
                $webhook = Json::map($data['webhook']);

                return $request->withWebhook(WebhookTarget::create(Json::string($webhook['url']), Json::strings($webhook['events'] ?? [])));
            },
            'payout' => static fn () => $request->withPayout(PayoutInstruction::create(array_map(
                static fn (array $position): PayoutPosition => new PayoutPosition(
                    Json::string($position['iban']),
                    Json::string($position['title']),
                    Money::pln(Json::int($position['amount_minor']))
                ),
                Json::maps(Json::map($data['payout'])['positions'])
            ))),
            'connect' => static fn () => $request->withConnectFee(self::fee(Json::map($data['connect']))),
        ];
        $read = ['value_minor', 'currency', 'transactionType', 'url_success', 'url_fail', 'url_ipn', 'user_agent', 'user_ip'];
        foreach (array_diff(array_keys($data), $read) as $key) {
            $setters[$key]();
        }

        return $request;
    }

    /**
     * @param array<string, mixed> $data
     */
    private static function fee(array $data): ConnectFee
    {
        $fee = ConnectFee::create(isset($data['fee_amount_minor']) ? Money::pln(Json::int($data['fee_amount_minor'])) : null);
        foreach (Json::maps($data['fee_allocation'] ?? []) as $item) {
            $fee->withAllocation(
                Json::string($item['item_ref']),
                Money::pln(Json::int($item['paid_amount_minor'])),
                Money::pln(Json::int($item['fee_gross_minor']))
            );
        }

        return $fee;
    }

    private function __construct()
    {
    }
}
