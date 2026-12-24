<?php

declare(strict_types=1);

namespace DPay\Connect;

use DPay\Internal\ConnectInput;
use DPay\Money;

/** Partner fee of one on-behalf payment - RegisterPaymentRequest::withConnectFee(). Amounts in PLN. */
final class ConnectFee
{
    private ?Money $amount;

    /** @var array<int, array{item_ref: string, paid_amount_minor: int, fee_gross_minor: int}> */
    private array $allocation = [];

    private function __construct(?Money $amount)
    {
        $this->amount = $amount === null ? null : ConnectInput::pln($amount, 'Connect fee amount');
    }

    /**
     * @param Money|null $amount gross fee charged to the seller instead of the agreed rate; null keeps the agreed rate
     */
    public static function create(?Money $amount = null): self
    {
        return new self($amount);
    }

    /**
     * Splits the payment and the fee between items of the order. Needed when your terms refund the fee per item; the paid
     * amounts must add up to the payment and the fees to the gross fee.
     *
     * @param string $itemRef your reference of the item, unique in the payment
     */
    public function withAllocation(string $itemRef, Money $paidAmount, Money $feeGross): self
    {
        $this->allocation[] = [
            'item_ref' => $itemRef,
            'paid_amount_minor' => ConnectInput::pln($paidAmount, 'Allocated amount')->getMinor(),
            'fee_gross_minor' => ConnectInput::pln($feeGross, 'Allocated fee')->getMinor(),
        ];

        return $this;
    }

    /**
     * @return array<string, mixed> empty when neither the amount nor the allocation is set
     */
    public function toArray(): array
    {
        $data = [];
        if ($this->amount !== null) {
            $data['fee_amount_minor'] = $this->amount->getMinor();
        }
        if ($this->allocation !== []) {
            $data['fee_allocation'] = $this->allocation;
        }

        return $data;
    }
}
