<?php

class SteamBridge extends BridgeAbstract
{
    const NAME = 'Steam';

    const URI = 'https://store.steampowered.com/';

    private const API_URI = 'https://api.steampowered.com/IWishlistService/';
    private const ASSETS_URI = 'https://shared.fastly.steamstatic.com/store_item_assets/';

    const CACHE_TIMEOUT = 3600; // 1h
    const DESCRIPTION = 'Returns apps list';

    const MAINTAINER = 'jacknumber';

    const PARAMETERS = [
        'Wishlist' => [
            'userid' => [
                'name' => 'Steamid64 (find it on steamid.io)',
                'title' => 'User ID (17 digits). Find your user ID with steamid.io or steamidfinder.com',
                'required' => true,
                'exampleValue' => '76561198821231205',
                'pattern' => '[0-9]{17}',
            ],
            'only_discount' => [
                'name' => 'Only discount',
                'type' => 'checkbox',
            ],
        ],
    ];

    // Names of Steam's numbered app types
    private const APP_TYPES = [
        0 => 'Game',
        2 => 'Mod',
        4 => 'DLC',
        6 => 'Application',
        7 => 'Video',
        8 => 'Series',
        10 => 'Hardware',
        11 => 'Music',
        14 => 'Advertising',
    ];

    public function collectData(): void
    {
        $userid = $this->getInput('userid');

        $query = [
            'steamid' => $userid,
            'context' => ['language' => 'english', 'country_code' => $this->getCountry()],
            'data_request' => [
                'include_assets' => true,
                'include_screenshots' => true,
                'include_all_purchase_options' => true,
            ],
            // Newest first
            'sort_order' => 4,
            'page_size' => 100,
        ];
        if ($this->getInput('only_discount')) {
            $query['filters'] = ['min_discount_percent' => 1];
        }
        $url = self::API_URI . 'GetWishlistSortedFiltered/v1/?' . http_build_query(['input_json' => json_encode($query)]);
        $response = getContents($url, [], [], true);

        $apps = Json::decode($response->getBody(), false)->response->items ?? [];

        // Steam also answers 200 when it refuses, only this header tells that from an empty wishlist
        $result = $response->getHeader('x-eresult');
        if (! $apps && $result === '15') {
            throwClientException('This wishlist is private or does not exist');
        }
        if (! $apps && $result !== '1') {
            throwServerException('Steam refused to return the wishlist, result ' . $result);
        }

        $sort = [];

        // Steam gives details of the first 100 apps only and at times attaches them to the wrong app of the list
        $wishes = array_column($apps, null, 'appid');
        $details = array_column(array_column($apps, 'store_item'), null, 'appid');

        foreach ($details as $id => $element) {
            if (! isset($element->name, $wishes[$id])) {
                continue;
            }

            $appIsBuyable = 0;
            $appHasDiscount = 0;
            $appIsFree = 0;

            // Steam's best_purchase_option can be a bundle with other apps, then take the app's own package.
            // Without one the app is free or not sold, its packages are only extras.
            $packages = array_filter($element->purchase_options ?? [], fn(object $option): bool => isset($option->packageid));
            $purchase = isset($element->best_purchase_option) ? reset($packages) : false;

            if ($purchase) {
                $appIsBuyable = 1;
                $appPrice = $purchase->formatted_final_price;

                if (! empty($purchase->discount_pct)) {
                    $appHasDiscount = 1;
                    $appDiscountValue = '-' . $purchase->discount_pct . '%';
                    $appOldPrice = $purchase->formatted_original_price;
                } else {
                    if ($this->getInput('only_discount')) {
                        continue;
                    }
                }
            } else {
                if ($this->getInput('only_discount')) {
                    continue;
                }

                if (! empty($element->is_free)) {
                    $appIsFree = 1;
                }
            }

            // Older apps have their header image under this name
            $coverUrl = self::ASSETS_URI . "steam/apps/{$id}/" . ($element->assets->header ?? 'header.jpg');

            $item = [];
            $item['uri'] = "http://store.steampowered.com/app/{$id}/";
            $item['title'] = $element->name;
            $item['type'] = self::APP_TYPES[$element->type] ?? '';
            $item['cover'] = $coverUrl;
            $item['timestamp'] = $wishes[$id]->date_added;
            $item['isBuyable'] = $appIsBuyable;
            $item['hasDiscount'] = $appHasDiscount;
            $item['isFree'] = $appIsFree;
            $item['priority'] = $wishes[$id]->priority ?? 0;

            if ($appIsBuyable) {
                $item['price'] = $purchase->final_price_in_cents / 100;
                $item['content'] = $appPrice;
            }

            if ($appIsFree) {
                $item['content'] = 'Free';
            }

            if ($appHasDiscount) {
                $item['discount']['value'] = $appDiscountValue;
                $item['discount']['oldPrice'] = $appOldPrice;
                $item['content'] = '<s>' . $appOldPrice . '</s> <b>' . $appPrice . '</b> (' . $appDiscountValue . ')';
            }

            $item['enclosures'] = [];
            $item['enclosures'][] = $coverUrl;

            foreach (array_slice($element->screenshots->all_ages_screenshots ?? [], 0, 4) as $screenshot) {
                $item['enclosures'][] = self::ASSETS_URI . strtok($screenshot->filename, '?');
            }

            $sort[$id] = $item['priority'];

            $this->items[] = $item;
        }

        array_multisort($sort, SORT_ASC, $this->items);
    }

    /**
     * Prices depend on the country, which the store derives from the address of this server
     */
    private function getCountry(): string
    {
        $response = getContents(self::URI . 'dynamicstore/userdata/', [], [], true);
        foreach ($response->getHeader('set-cookie', true) ?? [] as $cookie) {
            if (preg_match('/^steamCountry=([A-Z]{2})/', $cookie, $match)) {
                return $match[1];
            }
        }

        return 'US';
    }
}
