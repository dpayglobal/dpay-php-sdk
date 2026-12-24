<?php

declare(strict_types=1);

namespace DPay\Tests\Connect;

use DPay\Connect\ConnectFee;
use DPay\Connect\ConnectRefundRequest;
use DPay\Connect\DocumentUpload;
use DPay\Currency;
use DPay\DPayClient;
use DPay\Money;
use DPay\Payment\RegisterPaymentRequest;
use DPay\Payment\ReturnUrls;
use DPay\Payment\TransactionType;
use DPay\Tests\Support\MockHttpClient;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class ConnectRequestsTest extends TestCase
{
    public function testConnectBodyHasNoServiceAndCarriesTheFee(): void
    {
        $fee = ConnectFee::create(Money::pln(500))
            ->withAllocation('item-1', Money::pln(6000), Money::pln(300))
            ->withAllocation('item-2', Money::pln(4000), Money::pln(200));
        $body = self::request()->withConnectFee($fee)->toConnectBody();

        self::assertArrayNotHasKey('service', $body);
        self::assertArrayNotHasKey('checksum', $body);
        self::assertSame('100.00', $body['value']);
        self::assertSame([
            'fee_amount_minor' => 500,
            'fee_allocation' => [
                ['item_ref' => 'item-1', 'paid_amount_minor' => 6000, 'fee_gross_minor' => 300],
                ['item_ref' => 'item-2', 'paid_amount_minor' => 4000, 'fee_gross_minor' => 200],
            ],
        ], $body['connect']);
    }

    public function testZeroFeeIsSent(): void
    {
        self::assertSame(['fee_amount_minor' => 0], ConnectFee::create(Money::pln(0))->toArray());
    }

    public function testMerchantClientRejectsTheFee(): void
    {
        $http = new MockHttpClient();
        $client = new DPayClient(['service' => 'MyShop', 'secret_hash' => 'secret123', 'http_client' => $http]);

        try {
            $client->payments->register(self::request()->withConnectFee(ConnectFee::create(Money::pln(500))));
            self::fail('Expected an exception');
        } catch (InvalidArgumentException $exception) {
            self::assertSame('A Connect fee can be used only with ConnectClient', $exception->getMessage());
        }
        self::assertSame([], $http->requests());
    }

    public function testMerchantBodyIsUnchanged(): void
    {
        self::assertSame(['service' => 'MyShop'] + self::request()->toConnectBody(), self::request()->toBody('MyShop'));
    }

    public function testForeignCurrencyIsRejected(): void
    {
        $eur = Money::of(100, Currency::EUR);
        $calls = [
            static fn () => ConnectFee::create($eur),
            static fn () => ConnectFee::create()->withAllocation('item-1', $eur, Money::pln(1)),
            static fn () => ConnectFee::create()->withAllocation('item-1', Money::pln(1), $eur),
            static fn () => ConnectRefundRequest::create('tx', $eur),
            static fn () => ConnectRefundRequest::create('tx')->withItemRefund('item-1', $eur),
        ];
        foreach ($calls as $index => $call) {
            try {
                $call();
                self::fail(sprintf('Call %d accepted EUR', $index));
            } catch (InvalidArgumentException $exception) {
                self::assertStringContainsString('must be in PLN', $exception->getMessage());
            }
        }
    }

    public function testRefundRequest(): void
    {
        self::assertSame(['transaction_id' => 'tx'], ConnectRefundRequest::create('tx')->toArray());
        self::assertSame(
            [
                'transaction_id' => 'tx',
                'value' => '25.50',
                'reason' => 'Zwrot towaru',
                'item_refunds' => [['item_ref' => 'item-1', 'amount_minor' => 2550]],
            ],
            ConnectRefundRequest::create('tx', Money::pln(2550))
                ->withReason('Zwrot towaru')
                ->withItemRefund('item-1', Money::pln(2550))
                ->toArray()
        );
    }

    public function testDocumentUploadEncodesTheContents(): void
    {
        self::assertSame(
            ['document_type' => 'krs', 'subject' => 'company', 'filename' => 'krs.pdf', 'content_base64' => 'JVBERgA='],
            DocumentUpload::create(DocumentUpload::TYPE_KRS, 'company', 'krs.pdf', "%PDF\0")->toArray()
        );
        self::assertSame(
            ['document_id' => 7, 'filename' => 'licence.pdf', 'content_base64' => 'JVBERg=='],
            DocumentUpload::regulated(7, 'licence.pdf', '%PDF')->toArray()
        );
    }

    private static function request(): RegisterPaymentRequest
    {
        return RegisterPaymentRequest::create(
            Money::pln(10000),
            TransactionType::TRANSFERS,
            new ReturnUrls('https://shop.example/ok', 'https://shop.example/fail', 'https://shop.example/ipn')
        );
    }
}
