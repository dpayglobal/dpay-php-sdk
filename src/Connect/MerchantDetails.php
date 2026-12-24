<?php

declare(strict_types=1);

namespace DPay\Connect;

use DPay\Webhook\ObjectFields;

/** Result of merchants->get(). */
final class MerchantDetails extends Merchant
{
    /** Null for a seller who already had a dpay account and was linked to you - see getConnectBalance(). */
    public function getBalance(): ?MerchantBalance
    {
        $data = ObjectFields::arrayOrNull($this->raw, 'balance');

        return $data === null ? null : MerchantBalance::fromArray($data);
    }

    /** `connect_accounting_not_ready` when getBalance() is null for a linked seller. */
    public function getBalanceStatus(): ?string
    {
        return ObjectFields::string($this->raw, 'balance_status');
    }

    /** Null when the channel has no Connect commercial terms. */
    public function getConnectBalance(): ?ConnectBalance
    {
        $data = ObjectFields::arrayOrNull($this->raw, 'connect_balance');

        return $data === null ? null : ConnectBalance::fromArray($data);
    }
}
