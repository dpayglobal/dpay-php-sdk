<?php

declare(strict_types=1);

namespace DPay\Tests\Support;

use DPay\Connect\AccountFrame;
use DPay\Connect\ActivationBank;
use DPay\Connect\ActivationPayment;
use DPay\Connect\ActivationStatus;
use DPay\Connect\AddedBeneficiary;
use DPay\Connect\ConnectBalance;
use DPay\Connect\ConnectBalanceAmounts;
use DPay\Connect\ConnectPayout;
use DPay\Connect\ConnectPayoutResult;
use DPay\Connect\ConnectRefund;
use DPay\Connect\ConnectRefundMissing;
use DPay\Connect\ConnectRefundPlan;
use DPay\Connect\ConnectRefundPlanItem;
use DPay\Connect\ConnectRefundPreview;
use DPay\Connect\Consent;
use DPay\Connect\ConsentList;
use DPay\Connect\CursorPage;
use DPay\Connect\Invitation;
use DPay\Connect\Merchant;
use DPay\Connect\MerchantBalance;
use DPay\Connect\MerchantDetails;
use DPay\Connect\MerchantTransaction;
use DPay\Connect\NextAction;
use DPay\Connect\Onboarding;
use DPay\Connect\OnboardingDetails;
use DPay\Connect\OnboardingFinalization;
use DPay\Connect\OnboardingRepresentation;
use DPay\Connect\OwnerVerification;
use DPay\Connect\Settlement;
use DPay\Connect\SettlementDetails;
use DPay\Connect\SettlementSummary;
use DPay\Connect\SettlementTransaction;
use DPay\Connect\UploadedDocument;
use DPay\Money;
use DPay\Payment\RegisteredPayment;
use DPay\Payout\PageMeta;
use LogicException;

/** Reads Connect models through their getters into arrays named like the API response (connect_vectors.json). */
final class ConnectModels
{
    private const ONBOARDING = ['id' => 'getId', 'ref' => 'getRef', 'channel' => 'getChannel', 'status' => 'getStatus'];

    private const MERCHANT = ['ref' => 'getRef', 'channel' => 'getChannel', 'status' => 'getStatus'];

    private const TOTALS = ['net' => 'getNet', 'fee' => 'getFee', 'gross' => 'getGross'];

    /** API field => getter of every model. */
    public const GETTERS = [
        ConsentList::class => ['locale' => 'getLocale', 'audience' => 'getAudience', 'data' => 'getItems'],
        Consent::class => [
            'id' => 'getId',
            'key' => 'getKey',
            'version' => 'getVersion',
            'required' => 'isRequired',
            'title' => 'getTitle',
            'content_markdown' => 'getContentMarkdown',
        ],
        Onboarding::class => self::ONBOARDING,
        OnboardingDetails::class => self::ONBOARDING + ['next_action' => 'getNextAction', 'invited' => 'getInvited'],
        OnboardingFinalization::class => self::ONBOARDING + ['next_action' => 'getNextAction', 'missing' => 'getMissing'],
        OnboardingRepresentation::class => self::ONBOARDING + [
            'representation_mode' => 'getRepresentationMode',
            'requires_invitation_or_poa' => 'requiresInvitationOrPoa',
        ],
        UploadedDocument::class => self::ONBOARDING + ['document_id' => 'getDocumentId'],
        AddedBeneficiary::class => self::ONBOARDING + ['beneficiary_uuid' => 'getBeneficiaryUuid'],
        NextAction::class => [
            'type' => 'getType',
            'status' => 'getStatus',
            'url' => 'getUrl',
            'embeddable' => 'isEmbeddable',
            'expires_at' => 'getExpiresAt',
        ],
        Invitation::class => [
            'invitation_id' => 'getInvitationId',
            'role' => 'getRole',
            'external_ref' => 'getExternalRef',
            'hosted_url' => 'getHostedUrl',
            'status' => 'getStatus',
            'expires_at' => 'getExpiresAt',
        ],
        ActivationBank::class => [
            'bank_id' => 'getBankId',
            'bank_name' => 'getBankName',
            'logo' => 'getLogo',
            'country' => 'getCountry',
            'supports_sender_account' => 'supportsSenderAccount',
            'supports_sole_trader_on_retail' => 'supportsSoleTraderOnRetail',
            'supports_retail' => 'supportsRetail',
            'supports_company' => 'supportsCompany',
        ],
        ActivationPayment::class => [
            'redirect_url' => 'getRedirectUrl',
            'status' => 'getStatus',
            'amount' => 'getAmount',
            'currency' => 'getCurrency',
            'promo_code' => 'getPromoCode',
            'simulated' => 'isSimulated',
        ],
        ActivationStatus::class => [
            'status' => 'getStatus',
            'paid' => 'isPaid',
            'amount' => 'getAmount',
            'base_amount' => 'getBaseAmount',
            'promo_code' => 'getPromoCode',
            'promo_applied' => 'isPromoApplied',
            'currency' => 'getCurrency',
            'sender_account_match' => 'getSenderAccountMatch',
            'owner_result' => 'getOwnerResult',
            'owner_confirmed' => 'isOwnerConfirmed',
            'activated' => 'isActivated',
            'bank_id' => 'getBankId',
            'suggested_variant' => 'getSuggestedVariant',
        ],
        OwnerVerification::class => ['redirect_url' => 'getRedirectUrl'],
        Merchant::class => self::MERCHANT,
        MerchantDetails::class => self::MERCHANT + [
            'balance' => 'getBalance',
            'balance_status' => 'getBalanceStatus',
            'connect_balance' => 'getConnectBalance',
        ],
        MerchantBalance::class => [
            'transfer' => 'getTransfer',
            'paysafecard' => 'getPaysafecard',
            'total' => 'getTotal',
            'currency' => 'getCurrency',
        ],
        ConnectBalance::class => ['status' => 'getStatus', 'currency' => 'getCurrency', 'live' => 'getLive', 'sandbox' => 'getSandbox'],
        ConnectBalanceAmounts::class => [
            'currency' => 'getCurrency',
            'pending_minor' => 'getPendingMinor',
            'available_minor' => 'getAvailableMinor',
            'delayed_minor' => 'getDelayedMinor',
            'reserved_minor' => 'getReservedMinor',
            'refund_reserved_minor' => 'getRefundReservedMinor',
            'payout_reserved_minor' => 'getPayoutReservedMinor',
            'is_simulated' => 'isSimulated',
        ],
        MerchantTransaction::class => [
            'payment_id' => 'getPaymentId',
            'value' => 'getValue',
            'status' => 'getStatus',
            'payment_method' => 'getPaymentMethod',
            'refunded_amount' => 'getRefundedAmountMinor',
            'created_at' => 'getCreatedAt',
            'paid_at' => 'getPaidAt',
        ],
        Settlement::class => self::TOTALS + [
            'id' => 'getId',
            'state' => 'getState',
            'currency' => 'getCurrency',
            'created_at' => 'getCreatedAt',
            'exported_at' => 'getExportedAt',
            'type' => 'getType',
            'declined' => 'isDeclined',
        ],
        SettlementDetails::class => [
            'settlement' => 'getSettlement',
            'summary' => 'getSummary',
            'transactions' => 'getTransactions',
            'meta' => 'getMeta',
        ],
        SettlementSummary::class => self::TOTALS + ['count' => 'getCount'],
        SettlementTransaction::class => self::TOTALS + [
            'payment_id' => 'getPaymentId',
            'date' => 'getDate',
            'service_id' => 'getServiceId',
            'service_name' => 'getServiceName',
            'custom' => 'getCustom',
            'ipksef' => 'getIpksef',
        ],
        PageMeta::class => ['page' => 'getPage', 'per_page' => 'getPerPage', 'total' => 'getTotal', 'total_pages' => 'getTotalPages'],
        AccountFrame::class => ['embed_url' => 'getEmbedUrl', 'expires_at' => 'getExpiresAt'],
        CursorPage::class => ['data' => 'getItems', 'next_cursor' => 'getNextCursor'],
        RegisteredPayment::class => ['transactionId' => 'getTransactionId', 'msg' => 'getMessage'],
        ConnectRefund::class => ['id' => 'getId', 'status' => 'getStatus', 'missing' => 'getMissing'],
        ConnectRefundMissing::class => [
            'seller_missing_minor' => 'getSellerMissingMinor',
            'operator_missing_minor' => 'getOperatorMissingMinor',
        ],
        ConnectRefundPreview::class => [
            'can_request' => 'canRequest',
            'reason' => 'getReason',
            'funding_status' => 'getFundingStatus',
            'missing' => 'getMissing',
            'plan' => 'getPlan',
            'refund_id' => 'getRefundId',
            'status' => 'getRefundStatus',
        ],
        ConnectRefundPlan::class => [
            'model' => 'getModel',
            'currency' => 'getCurrency',
            'refund_policy' => 'getRefundPolicy',
            'refund_minor' => 'getRefundMinor',
            'fee_refund_net_minor' => 'getFeeRefundNetMinor',
            'fee_refund_vat_minor' => 'getFeeRefundVatMinor',
            'fee_refund_gross_minor' => 'getFeeRefundGrossMinor',
            'fee_tax_code' => 'getFeeTaxCode',
            'seller_fee_adjustment_minor' => 'getSellerFeeAdjustmentMinor',
            'seller_funding_minor' => 'getSellerFundingMinor',
            'operator_funding_minor' => 'getOperatorFundingMinor',
            'cumulative_refunded_minor' => 'getCumulativeRefundedMinor',
            'cumulative_fee_refunded_minor' => 'getCumulativeFeeRefundedMinor',
            'cumulative_fee_vat_refunded_minor' => 'getCumulativeFeeVatRefundedMinor',
            'item_refunds' => 'getItemRefunds',
        ],
        ConnectRefundPlanItem::class => [
            'item_ref' => 'getItemRef',
            'amount_minor' => 'getAmountMinor',
            'fee_refund_gross_minor' => 'getFeeRefundGrossMinor',
            'fee_refund_vat_minor' => 'getFeeRefundVatMinor',
            'fee_refund_net_minor' => 'getFeeRefundNetMinor',
            'cumulative_refunded_minor' => 'getCumulativeRefundedMinor',
            'cumulative_fee_refunded_minor' => 'getCumulativeFeeRefundedMinor',
        ],
        ConnectPayoutResult::class => [
            'status' => 'getStatus',
            'payout' => 'getPayout',
            'available' => 'getAvailable',
            'message' => 'getMessage',
        ],
        ConnectPayout::class => [
            'id' => 'getId',
            'status' => 'getStatus',
            'amount' => 'getAmount',
            'currency' => 'getCurrency',
            'account' => 'getAccount',
        ],
    ];

    /** Models whose fields are wrapped in one key of the response. */
    private const WRAPPED = [
        ActivationPayment::class => 'data',
        ActivationStatus::class => 'data',
        OwnerVerification::class => 'data',
        ConnectRefund::class => 'refund',
        ConnectRefundPreview::class => 'preview',
    ];

    /**
     * @param mixed $value
     * @return mixed
     */
    public static function toApi($value)
    {
        if ($value instanceof Money) {
            return $value->getMinor() / 100;
        }
        if (is_array($value)) {
            return array_map([self::class, 'toApi'], $value);
        }
        if (!is_object($value)) {
            return $value;
        }
        $class = get_class($value);
        if (!isset(self::GETTERS[$class])) {
            throw new LogicException(sprintf('No getters of %s', $class));
        }
        $data = [];
        foreach (self::GETTERS[$class] as $field => $getter) {
            $data[$field] = self::toApi(self::call($value, $getter));
        }

        return isset(self::WRAPPED[$class]) ? [self::WRAPPED[$class] => $data] : $data;
    }

    /**
     * @return mixed
     */
    public static function call(object $model, string $getter)
    {
        $callable = [$model, $getter];
        if (!is_callable($callable)) {
            throw new LogicException(sprintf('%s has no %s()', get_class($model), $getter));
        }

        return $callable();
    }

    private function __construct()
    {
    }
}
