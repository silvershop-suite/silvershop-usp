<?php

declare(strict_types=1);

namespace SilverShop\Usp;

use SilverStripe\AssetAdmin\Forms\UploadField;
use SilverStripe\Assets\Image;
use SilverStripe\Core\Validation\ValidationResult;
use SilverStripe\ORM\DataObject;
use SilverStripe\Security\Permission;
use SilverStripe\SiteConfig\SiteConfig;

/**
 * A payment icon of the shop's own, for a method the list doesn't have (a gift card, a local bank). It is ticked and put
 * in order with the others; a new one is shown at once, as the last.
 *
 * @property string $Title
 * @property int $ImageID
 * @method Image Image()
 */
class UspPaymentIcon extends DataObject
{
    public const KEY_PREFIX = 'own-';

    private static string $table_name = 'SilverShop_UspPaymentIcon';

    private static string $singular_name = 'Payment icon';

    private static string $plural_name = 'Payment icons';

    private static array $db = [
        'Title' => 'Varchar(50)',
    ];

    private static array $has_one = [
        'Image' => Image::class,
    ];

    private static array $owns = [
        'Image',
    ];

    private static string $default_sort = '"ID" ASC';

    /**
     * No SVG: it can carry a script.
     *
     * @var list<string>
     */
    private static array $allowed_extensions = ['png', 'jpg', 'jpeg', 'webp'];

    /**
     * Its key in the list of chosen badges.
     */
    public function Key(): string
    {
        return self::KEY_PREFIX . $this->ID;
    }

    /**
     * The image at three times the size it is shown at (38 x 24), or an empty string without one.
     */
    public function ImageURL(): string
    {
        $image = $this->Image();
        if (!$image->exists()) {
            return '';
        }

        return (string) ($image->FitMax(114, 72)?->getURL() ?: $image->getURL());
    }

    public function getCMSFields()
    {
        $fields = parent::getCMSFields();
        $fields->dataFieldByName('Title')
            ?->setDescription(_t(self::class . '.TitleDesc', 'What it is, for customers who can\'t see the image.'));
        $image = $fields->dataFieldByName('Image');
        if ($image instanceof UploadField) {
            $image->setFolderName('usp')
                ->setAllowedExtensions((array) static::config()->get('allowed_extensions'))
                ->setDescription(_t(
                    self::class . '.ImageDesc',
                    'A png, jpg or webp of 114 x 72 pixels, so it is as large as the others.'
                ));
        }

        return $fields;
    }

    public function validate(): ValidationResult
    {
        $result = parent::validate();
        if (trim((string) $this->Title) === '') {
            $result->addFieldError('Title', _t(self::class . '.TitleRequired', 'Give the icon a name.'));
        }
        if (!$this->ImageID) {
            $result->addFieldError('Image', _t(self::class . '.ImageRequired', 'Add an image.'));
        }

        return $result;
    }

    protected function onAfterWrite(): void
    {
        parent::onAfterWrite();
        if ($this->isChanged('ID', self::CHANGE_VALUE)) {
            $config = SiteConfig::current_site_config();
            $keys = UspPaymentBadges::keys((string) $config->EnabledPaymentBadges);
            $config->EnabledPaymentBadges = implode(',', [...$keys, $this->Key()]);
            $config->write();
        }
    }

    public function canView($member = null)
    {
        return true;
    }

    public function canEdit($member = null)
    {
        return Permission::check('EDIT_SITECONFIG', 'any', $member);
    }

    public function canCreate($member = null, $context = [])
    {
        return Permission::check('EDIT_SITECONFIG', 'any', $member);
    }

    public function canDelete($member = null)
    {
        return Permission::check('EDIT_SITECONFIG', 'any', $member);
    }
}
