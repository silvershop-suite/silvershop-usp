<?php

declare(strict_types=1);

namespace SilverShop\Usp\Tests;

use SilverShop\Usp\Usp;
use SilverShop\Usp\UspSiteConfigExtension;
use SilverStripe\Dev\SapphireTest;
use SilverStripe\Forms\FieldList;
use SilverStripe\Forms\Tab;
use SilverStripe\Forms\TabSet;
use SilverStripe\SiteConfig\SiteConfig;

/**
 * The SiteConfig behaviour extension: the knobs persist, the CMS fields are added and the fallback accessors work.
 */
class UspSiteConfigTest extends SapphireTest
{
    protected $usesDatabase = true;

    public function testExtensionApplied(): void
    {
        $this->assertTrue(SiteConfig::has_extension(UspSiteConfigExtension::class));
    }

    public function testKnobsPersist(): void
    {
        $config = SiteConfig::current_site_config();
        $config->AnnouncementBarEnabled = 1;
        $config->AnnouncementDismissible = 0;
        $config->AnnouncementRotate = 1;
        $config->AnnouncementRotateSeconds = 9;
        $config->EnabledPaymentBadges = 'ideal,klarna';
        $config->ShowSecurityBadge = 1;
        $config->write();

        $fresh = SiteConfig::get()->byID($config->ID);
        $this->assertTrue((bool) $fresh->AnnouncementBarEnabled);
        $this->assertFalse((bool) $fresh->AnnouncementDismissible);
        $this->assertSame(9, (int) $fresh->AnnouncementRotateSeconds);
        $this->assertSame('ideal,klarna', $fresh->EnabledPaymentBadges);
        $this->assertTrue((bool) $fresh->ShowSecurityBadge);
    }

    public function testCMSFieldsAdded(): void
    {
        $config = SiteConfig::current_site_config();
        $fields = $config->getCMSFields();

        $this->assertNotNull($fields->dataFieldByName('AnnouncementBarEnabled'));
        $this->assertNotNull($fields->dataFieldByName('EnabledPaymentBadges'));
        $this->assertNotNull($fields->dataFieldByName('ShowSecurityBadge'));
    }

    /**
     * Another module can make a plain "Shop" tab (fields straight into Root.Shop) before silvershop/core makes its
     * sub-tabs there. That used to throw "'ShopTabs' didn't exist" and broke the whole settings screen.
     */
    public function testPlainShopTabDoesNotBreakTheSettings(): void
    {
        $fields = FieldList::create(TabSet::create('Root', Tab::create('Main'), Tab::create('Shop')));
        $extension = new UspSiteConfigExtension();
        $extension->setOwner(SiteConfig::current_site_config());
        $method = new \ReflectionMethod($extension, 'updateCMSFields');
        $method->invoke($extension, $fields);

        $this->assertNotNull($fields->fieldByName('Root.Usp.EnabledPaymentBadges'));
    }

    public function testFallbackAccessorsOnSiteConfig(): void
    {
        $config = SiteConfig::current_site_config();
        $config->AnnouncementBarEnabled = 1;
        $config->write();

        $usp = Usp::create(['Title' => 'Footer item', 'Placements' => 'footer', 'Active' => 1]);
        $usp->write();

        $this->assertSame(['Footer item'], $config->USPs('footer')->column('Title'));
        $this->assertCount(0, $config->USPs('home'));
    }
}
