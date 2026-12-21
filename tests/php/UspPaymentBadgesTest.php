<?php

declare(strict_types=1);

namespace SilverShop\Usp\Tests;

use SilverShop\Usp\PaymentBadgesField;
use SilverShop\Usp\UspPaymentBadges;
use SilverShop\Usp\UspPaymentIcon;
use SilverStripe\Assets\Dev\TestAssetStore;
use SilverStripe\Assets\Image;
use SilverStripe\Dev\SapphireTest;
use SilverStripe\Forms\FieldList;
use SilverStripe\Forms\Form;
use SilverStripe\SiteConfig\SiteConfig;

/**
 * The payment icons: what there is to choose from (a project can change that in YAML), the chosen ones in their order, and
 * the shop's own.
 */
class UspPaymentBadgesTest extends SapphireTest
{
    protected $usesDatabase = true;

    protected function setUp(): void
    {
        parent::setUp();
        TestAssetStore::activate('UspPaymentBadgesTest');
    }

    protected function tearDown(): void
    {
        TestAssetStore::reset();
        parent::tearDown();
    }

    public function testEveryIconInTheListHasALogo(): void
    {
        $folder = dirname(__DIR__, 2) . '/client/payment-icons/';
        $badges = UspPaymentBadges::singleton()->badges();
        $this->assertGreaterThan(60, count($badges));
        foreach ($badges as $key => $badge) {
            $file = $folder . $key . '.svg';
            $this->assertFileExists($file);
            $svg = (string) file_get_contents($file);
            $this->assertDoesNotMatchRegularExpression('/<script|<image|<foreignObject|\son\w+=|javascript:/i', $svg, $key);
            $this->assertContains($badge['group'], UspPaymentBadges::GROUPS);
            $this->assertNotSame('other', $badge['group'], $key);
        }
        $this->assertCount(count($badges), (array) glob($folder . '*.svg'), 'no file without a place in the list');
        $this->assertSame('iDEAL | Wero', $badges['ideal']['label']);
    }

    public function testTheChosenOnesComeInTheChosenOrder(): void
    {
        $chosen = UspPaymentBadges::singleton()->enabled('visa, ideal,bogus,paypal,visa');

        $this->assertSame(['visa', 'ideal', 'paypal'], $chosen->column('Key'));
        $this->assertStringContainsString('client/payment-icons/visa.svg', $chosen->first()->URL);
        $this->assertCount(0, UspPaymentBadges::singleton()->enabled(null));
    }

    public function testAProjectDecidesWhatThereIsToChooseFrom(): void
    {
        UspPaymentBadges::config()->merge('badges', [
            'maestro' => false,
            'girocard' => ['label' => 'girocard', 'group' => 'europe', 'file' => 'silvershop-suite/usp:client/payment-icons/visa.svg'],
            'odd' => ['label' => 'Odd'],
        ]);
        $badges = UspPaymentBadges::singleton()->badges();
        $this->assertArrayNotHasKey('maestro', $badges);
        $this->assertSame('europe', $badges['girocard']['group']);
        $this->assertSame('other', $badges['odd']['group']);
        $this->assertCount(0, UspPaymentBadges::singleton()->enabled('maestro'), 'not in the shop either');

        UspPaymentBadges::config()->set('only', ['visa', 'girocard']);
        $this->assertSame(['visa', 'girocard'], array_keys(UspPaymentBadges::singleton()->badges()));
        $this->assertSame(
            ['Cards', 'Rest of Europe'],
            UspPaymentBadges::singleton()->choices()->column('Title'),
            'no empty groups'
        );
    }

    /**
     * Without this the module's list can come after a project's YAML, and `maestro: false` does nothing.
     */
    public function testTheListComesBeforeAProjectsOwnYaml(): void
    {
        $yaml = (string) file_get_contents(dirname(__DIR__, 2) . '/_config/payment-badges.yml');

        $this->assertMatchesRegularExpression("/^Before: '\\*'$/m", $yaml);
    }

    public function testAnOwnIconIsShownAtOnceAsTheLast(): void
    {
        $config = SiteConfig::current_site_config();
        $config->EnabledPaymentBadges = 'visa,ideal';
        $config->write();

        $icon = $this->icon('Our gift card');
        $kept = (string) SiteConfig::get()->byID($config->ID)->EnabledPaymentBadges;
        $this->assertSame('visa,ideal,own-' . $icon->ID, $kept);

        $icon->Title = 'Gift card';
        $icon->write();
        $this->assertSame($kept, (string) SiteConfig::get()->byID($config->ID)->EnabledPaymentBadges, 'once');

        $chosen = UspPaymentBadges::singleton()->enabled('own-' . $icon->ID . ',visa');
        $this->assertSame(['Gift card', 'Visa'], $chosen->column('Label'));
        $this->assertNotSame('', $chosen->first()->URL);
        $this->assertSame('Your own icons', UspPaymentBadges::singleton()->choices()->last()->Title);

        $icon->delete();
        $this->assertSame(['visa'], UspPaymentBadges::singleton()->enabled('own-' . $icon->ID . ',visa')->column('Key'));
    }

    public function testAnOwnIconNeedsANameAndAnImageThatIsNoSvg(): void
    {
        $this->assertSame(
            ['Title', 'Image'],
            array_column(UspPaymentIcon::create()->validate()->getMessages(), 'fieldName')
        );
        $this->assertNotContains('svg', UspPaymentIcon::config()->get('allowed_extensions'));
    }

    public function testTheFieldInTheCms(): void
    {
        $field = PaymentBadgesField::create('EnabledPaymentBadges', '')->setValue('paypal,visa');
        Form::create(null, 'Form', FieldList::create($field), FieldList::create());
        $html = (string) $field->Field();

        $this->assertStringContainsString('value="paypal,visa"', $html);
        $this->assertMatchesRegularExpression('/data-key="paypal".*data-key="visa"/s', $html);
        $this->assertMatchesRegularExpression('/value="visa" data-usp-tick[^>]* checked/', $html);
        $this->assertDoesNotMatchRegularExpression('/value="amex" data-usp-tick[^>]* checked/', $html);

        $field->setValue('visa,<b>,ideal"');
        $this->assertSame('visa', $field->dataValue(), 'only keys are saved');
    }

    private function icon(string $title): UspPaymentIcon
    {
        $image = Image::create();
        $pixel = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==';
        $image->setFromString((string) base64_decode($pixel, true), 'gift.png');
        $image->write();
        $image->publishSingle();
        $icon = UspPaymentIcon::create(['Title' => $title, 'ImageID' => $image->ID]);
        $icon->write();

        return $icon;
    }
}
