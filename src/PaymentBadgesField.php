<?php

declare(strict_types=1);

namespace SilverShop\Usp;

use SilverStripe\Forms\FormField;
use SilverStripe\Model\ArrayData;
use SilverStripe\Model\List\ArrayList;
use SilverStripe\View\Requirements;

/**
 * Tick the payment icons to show, and put the chosen ones in order by dragging or with the arrows. Its value is the list
 * of keys in that order, separated by commas.
 */
class PaymentBadgesField extends FormField
{
    protected $schemaDataType = FormField::SCHEMA_DATA_TYPE_CUSTOM;

    public function Field($properties = [])
    {
        Requirements::css('silvershop-suite/usp:client/css/payment-badges-field.css');
        Requirements::javascript('silvershop-suite/usp:client/js/payment-badges-field.js');

        return parent::Field($properties);
    }

    /**
     * Only keys, so nothing else can be saved.
     */
    public function dataValue()
    {
        return implode(',', UspPaymentBadges::keys((string) $this->getValue()));
    }

    /**
     * The groups with their badges; each says whether it is ticked.
     *
     * @return ArrayList<ArrayData>
     */
    public function Groups(): ArrayList
    {
        $chosen = UspPaymentBadges::keys((string) $this->getValue());
        $groups = UspPaymentBadges::singleton()->choices();
        foreach ($groups as $group) {
            foreach ($group->Badges as $badge) {
                $badge->setField('IsChosen', in_array($badge->Key, $chosen, true));
            }
        }

        return $groups;
    }

    /**
     * @return ArrayList<ArrayData>
     */
    public function Chosen(): ArrayList
    {
        return UspPaymentBadges::singleton()->enabled((string) $this->getValue());
    }

    /**
     * How customers can pay now: "Mollie, Invoice".
     */
    public function OfferedNow(): string
    {
        return implode(', ', UspPaymentBadges::singleton()->offeredNow());
    }
}
