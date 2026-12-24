<?php

declare(strict_types=1);

namespace DPay\Connect;

use DPay\Internal\ConnectInput;
use DPay\Money;

/** Refund of an on-behalf payment, for refunds->create() and refunds->preview(). */
final class ConnectRefundRequest
{
    private string $transactionId;

    private ?Money $amount;

    private ?string $reason = null;

    /** @var array<int, array{item_ref: string, amount_minor: int}> */
    private array $itemRefunds = [];

    private function __construct(string $transactionId, ?Money $amount)
    {
        if ($amount !== null) {
            ConnectInput::pln($amount, 'Refund amount');
        }
        $this->transactionId = $transactionId;
        $this->amount = $amount;
    }

    /**
     * @param string $transactionId RegisteredPayment::getTransactionId()
     * @param Money|null $amount in PLN; null refunds everything not refunded yet
     */
    public static function create(string $transactionId, ?Money $amount = null): self
    {
        return new self($transactionId, $amount);
    }

    public function withReason(string $reason): self
    {
        $this->reason = $reason;

        return $this;
    }

    /**
     * Part of the refund that belongs to one item. Only for payments registered with a fee allocation
     * (ConnectFee::withAllocation()); the items must add up to the refund.
     */
    public function withItemRefund(string $itemRef, Money $amount): self
    {
        $this->itemRefunds[] = ['item_ref' => $itemRef, 'amount_minor' => ConnectInput::pln($amount, 'Item refund amount')->getMinor()];

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $body = ['transaction_id' => $this->transactionId];
        if ($this->amount !== null) {
            $body['value'] = $this->amount->toDecimal();
        }
        if ($this->reason !== null) {
            $body['reason'] = $this->reason;
        }
        if ($this->itemRefunds !== []) {
            $body['item_refunds'] = $this->itemRefunds;
        }

        return $body;
    }
}
