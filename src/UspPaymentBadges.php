<?php

declare(strict_types=1);

namespace SilverShop\Usp;

use SilverStripe\Core\Config\Configurable;
use SilverStripe\Core\Injector\Injectable;
use SilverStripe\Core\Manifest\ModuleResourceLoader;
use SilverStripe\Model\ArrayData;
use SilverStripe\Model\List\ArrayList;
use SilverStripe\Omnipay\GatewayInfo;
use SilverStripe\ORM\FieldType\DBHTMLText;
use Throwable;

/**
 * The payment icons a shop can show: the logos in `_config/payment-badges.yml` (files in `client/payment-icons/`) and
 * its own ({@see UspPaymentIcon}). Which ones, and in which order, is chosen in the CMS and kept on SiteConfig as a list
 * of keys ({@see UspSiteConfigExtension}, `EnabledPaymentBadges`). Also holds the "secure checkout" badge.
 */
class UspPaymentBadges
{
    use Injectable;
    use Configurable;

    /**
     * The groups in the CMS, in this order. A badge with another group, or none, comes under "Other".
     */
    public const GROUPS = ['cards', 'wallets', 'later', 'benelux', 'europe', 'world', 'other'];

    private const FILES = 'silvershop-suite/usp:client/payment-icons/';

    /**
     * What there is to choose from: key => label, group (one of {@see self::GROUPS}) and, for a project's own, file (a
     * path in the project or `vendor/module:path`). `false` leaves one out. The logos of this module are in
     * `_config/payment-badges.yml`.
     *
     * @var array<string, array{label?: string, group?: string, file?: string}|false>
     */
    private static array $badges = [];

    /**
     * Offer only these keys, when not empty.
     *
     * @var list<string>
     */
    private static array $only = [];

    /**
     * The security/SSL reassurance badge (a padlock + "Secure" wording). Shown via SiteConfig.ShowSecurityBadge.
     */
    private static string $security_svg = '<svg class="usp-badge__svg usp-badge__svg--security" viewBox="0 0 64 30" role="img" aria-label="Secure checkout"><rect x="1" y="1" width="62" height="28" rx="4" fill="none" stroke="currentColor" stroke-width="1.5" opacity="0.5"/><rect x="8" y="13" width="9" height="7" rx="1.2" fill="none" stroke="currentColor" stroke-width="1.5"/><path d="M10 13v-2a2.5 2.5 0 0 1 5 0v2" fill="none" stroke="currentColor" stroke-width="1.5"/><text x="38" y="19" text-anchor="middle" font-family="system-ui,sans-serif" font-size="8" font-weight="600" fill="currentColor">Secure</text></svg>';

    /**
     * What there is to choose from, without the shop's own icons.
     *
     * @return array<string, array{label: string, group: string, file: string}>
     */
    public function badges(): array
    {
        $only = array_filter((array) static::config()->get('only'));
        $badges = [];
        foreach ((array) static::config()->get('badges') as $key => $badge) {
            if (!is_array($badge) || ($only !== [] && !in_array($key, $only, true))) {
                continue;
            }
            $group = (string) ($badge['group'] ?? '');
            $badges[(string) $key] = [
                'label' => _t(self::class . '.badge_' . $key, (string) ($badge['label'] ?? $key)),
                'group' => in_array($group, self::GROUPS, true) ? $group : 'other',
                'file' => (string) ($badge['file'] ?? self::FILES . $key . '.svg'),
            ];
        }

        return $badges;
    }

    /**
     * Everything that can be ticked in the CMS, per group: Title and Badges (Key, Label, URL). The shop's own come last.
     *
     * @return ArrayList<ArrayData>
     */
    public function choices(): ArrayList
    {
        $groups = array_fill_keys(self::GROUPS, []);
        foreach ($this->badges() as $key => $badge) {
            $groups[$badge['group']][] = $this->badge($key, $badge['label'], $this->url($badge['file']));
        }
        $groups['own'] = array_values($this->own());

        $list = ArrayList::create();
        foreach ($groups as $group => $badges) {
            if ($badges !== []) {
                $list->push(ArrayData::create([
                    'Title' => $this->groupTitle($group),
                    'Badges' => ArrayList::create($badges),
                ]));
            }
        }

        return $list;
    }

    /**
     * The chosen ones in the chosen order: Key, Label and URL. One that isn't offered any more is left out.
     *
     * @param string|null $chosen the keys, separated by commas
     * @return ArrayList<ArrayData>
     */
    public function enabled(?string $chosen): ArrayList
    {
        $list = ArrayList::create();
        $keys = self::keys($chosen);
        if ($keys === []) {
            return $list;
        }

        $badges = $this->badges();
        $hasOwn = array_filter($keys, static fn (string $key): bool => str_starts_with($key, UspPaymentIcon::KEY_PREFIX));
        $own = $hasOwn === [] ? [] : $this->own();
        foreach ($keys as $key) {
            if (isset($own[$key])) {
                $list->push($own[$key]);
            } elseif (isset($badges[$key])) {
                $list->push($this->badge($key, $badges[$key]['label'], $this->url($badges[$key]['file'])));
            }
        }

        return $list;
    }

    /**
     * A list of keys as it is kept: each once, in order.
     *
     * @return list<string>
     */
    public static function keys(?string $chosen): array
    {
        $keys = array_map('trim', explode(',', (string) $chosen));

        return array_values(array_unique(array_filter(
            $keys,
            static fn (string $key): bool => preg_match('/^[\w-]+$/', $key) === 1
        )));
    }

    /**
     * How customers can pay in this shop now, as a reminder in the CMS. Empty without silvershop/core.
     *
     * @return list<string>
     */
    public function offeredNow(): array
    {
        if (!class_exists(GatewayInfo::class)) {
            return [];
        }
        try {
            return array_values(GatewayInfo::getSupportedGateways());
        } catch (Throwable) {
            // none configured yet
            return [];
        }
    }

    public function securitySvg(): DBHTMLText
    {
        return DBHTMLText::create()->setValue((string) $this->config()->get('security_svg'));
    }

    /**
     * @return array<string, ArrayData>
     */
    private function own(): array
    {
        $own = [];
        foreach (UspPaymentIcon::get()->sort('ID') as $icon) {
            $url = $icon->ImageURL();
            if ($url !== '') {
                $own[$icon->Key()] = $this->badge($icon->Key(), (string) $icon->Title, $url);
            }
        }

        return $own;
    }

    private function badge(string $key, string $label, string $url): ArrayData
    {
        return ArrayData::create(['Key' => $key, 'Label' => $label, 'URL' => $url]);
    }

    private function url(string $file): string
    {
        return (string) ModuleResourceLoader::resourceURL($file);
    }

    private function groupTitle(string $group): string
    {
        return match ($group) {
            'cards' => _t(self::class . '.GroupCards', 'Cards'),
            'wallets' => _t(self::class . '.GroupWallets', 'Wallets'),
            'later' => _t(self::class . '.GroupLater', 'Pay later'),
            'benelux' => _t(self::class . '.GroupBenelux', 'Netherlands and Belgium'),
            'europe' => _t(self::class . '.GroupEurope', 'Rest of Europe'),
            'world' => _t(self::class . '.GroupWorld', 'Rest of the world'),
            'own' => _t(self::class . '.GroupOwn', 'Your own icons'),
            default => _t(self::class . '.GroupOther', 'Other'),
        };
    }
}
