<?php

declare(strict_types=1);

namespace CXml\Model;

use JMS\Serializer\Annotation as Serializer;

readonly class TaxDetail
{
    /**
     * Numeric string, as rates can have decimals (i.e. 8.1).
     */
    #[Serializer\XmlAttribute]
    public ?string $percentageRate;

    public function __construct(
        #[Serializer\XmlAttribute]
        public string $category,
        #[Serializer\SerializedName('TaxAmount')]
        public MoneyWrapper $taxAmount,
        int|float|null $percentageRate = null,
        #[Serializer\XmlAttribute]
        public ?string $taxRateType = null,
    ) {
        $this->percentageRate = null === $percentageRate ? null : (string)$percentageRate;
    }
}
