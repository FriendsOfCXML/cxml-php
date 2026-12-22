<?php

declare(strict_types=1);

namespace CXmlTest\Model;

use CXml\Builder;
use CXml\Model\Classification;
use CXml\Model\Credential;
use CXml\Model\Description;
use CXml\Model\ItemDetail;
use CXml\Model\ItemId;
use CXml\Model\ItemIn;
use CXml\Model\Message\PunchOutOrderMessage;
use CXml\Model\Message\PunchOutOrderMessageHeader;
use CXml\Model\MoneyWrapper;
use CXml\Model\MultilanguageString;
use CXml\Model\PayloadIdentity;
use CXml\Model\Tax;
use CXml\Model\TaxDetail;
use CXml\Payload\PayloadIdentityFactoryInterface;
use CXml\Serializer;
use CXml\Validation\DtdValidator;
use DateTime;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[CoversNothing]
final class PunchoutOrderMessageTest extends TestCase implements PayloadIdentityFactoryInterface
{
    private DtdValidator $dtdValidator;

    protected function setUp(): void
    {
        $this->dtdValidator = DtdValidator::fromDtdDirectory(__DIR__ . '/../../metadata/cxml/dtd/1.2.050/');
    }

    public function testMinimumExample(): void
    {
        $from = new Credential(
            'DUNS',
            '83528721',
        );
        $to = new Credential(
            'DUNS',
            '65652314',
        );
        $sender = new Credential(
            'workchairs.com',
            'website 1',
        );

        $punchoutOrderMessage = PunchOutOrderMessage::create(
            '1CX3L4843PPZO',
            new PunchOutOrderMessageHeader(new MoneyWrapper('USD', 76320)),
        )->addPunchoutOrderMessageItem(
            ItemIn::create(
                3,
                new ItemId('5555', null, 'KD5555'),
                ItemDetail::create(
                    Description::createWithShortName('Excelsior Desk Chair', null, 'en'),
                    'EA',
                    new MoneyWrapper('USD', 76320),
                    [
                        new Classification('UNSPSC', 'ean1234'),
                    ],
                ),
            ),
        )->addPunchoutOrderMessageItem(
            ItemIn::create(
                5,
                new ItemId('666', null, 'KD666'),
                ItemDetail::create(
                    Description::createWithShortName('22Excelsior Desk Chair', null, 'en'),
                    'EA',
                    new MoneyWrapper('USD', 76320),
                    [
                        new Classification('UNSPSC', 'ean1234'),
                    ],
                ),
            ),
        );

        $cxml = Builder::create('Workchairs cXML Application', 'en-US', $this)
            ->from($from)
            ->to($to)
            ->sender($sender)
            ->payload($punchoutOrderMessage)
            ->build();

        $this->assertSame('PunchOutOrderMessage_933695160894', (string)$cxml);

        $xml = Serializer::create()->serialize($cxml);
        $this->dtdValidator->validateAgainstDtd($xml);

        $this->assertXmlStringEqualsXmlFile('tests/metadata/cxml/samples/PunchoutOrderMessage.xml', $xml);
    }

    public function testItemWithTax(): void
    {
        $tax = new Tax('EUR', 7447, new MultilanguageString('Value added tax', null, 'de'));
        $tax->addTaxDetail(new TaxDetail('vat', new MoneyWrapper('EUR', 7447), 19));
        $tax->addTaxDetail(new TaxDetail('vat', new MoneyWrapper('EUR', 0), 8.1));

        $punchoutOrderMessage = PunchOutOrderMessage::create(
            '1CX3L4843PPZO',
            new PunchOutOrderMessageHeader(new MoneyWrapper('EUR', 39195)),
        )->addPunchoutOrderMessageItem(
            ItemIn::create(
                1,
                new ItemId('5555'),
                ItemDetail::create(
                    new Description('Bag', null, 'de'),
                    'EA',
                    new MoneyWrapper('EUR', 39195),
                    [
                        new Classification('UNSPSC', '80141605'),
                    ],
                ),
                $tax,
            ),
        );

        $credential = new Credential('DUNS', '83528721');
        $cxml = Builder::create('Workchairs cXML Application', 'en-US', $this)
            ->from($credential)
            ->to($credential)
            ->sender($credential)
            ->payload($punchoutOrderMessage)
            ->build();

        $serializer = Serializer::create();
        $xml = $serializer->serialize($cxml);
        $this->dtdValidator->validateAgainstDtd($xml);

        $itemTax = simplexml_load_string($xml)->Message->PunchOutOrderMessage->ItemIn->Tax;
        $this->assertXmlStringEqualsXmlString(
            '<Tax>
                <Money currency="EUR">74.47</Money>
                <Description xml:lang="de">Value added tax</Description>
                <TaxDetail category="vat" percentageRate="19">
                    <TaxAmount><Money currency="EUR">74.47</Money></TaxAmount>
                </TaxDetail>
                <TaxDetail category="vat" percentageRate="8.1">
                    <TaxAmount><Money currency="EUR">0.00</Money></TaxAmount>
                </TaxDetail>
            </Tax>',
            (string)$itemTax->asXML(),
        );

        $payload = $serializer->deserialize($xml)->message?->payload;
        $this->assertInstanceOf(PunchOutOrderMessage::class, $payload);

        $deserializedTax = $payload->getPunchoutOrderMessageItems()[0]->tax;
        $this->assertSame(7447, $deserializedTax?->money->getValueCent());
        $this->assertSame(['19', '8.1'], array_map(static fn (TaxDetail $taxDetail): ?string => $taxDetail->percentageRate, $deserializedTax->getTaxDetails()));
    }

    public function newPayloadIdentity(): PayloadIdentity
    {
        return new PayloadIdentity(
            '933695160894',
            new DateTime('2021-01-08T23:00:06-08:00'),
        );
    }
}
