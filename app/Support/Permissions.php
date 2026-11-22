<?php

namespace App\Support;

class Permissions
{
    /** Grouped permission catalogue used by the role builder and seeder. */
    public static function grouped(): array
    {
        return [
            __('permissions.groups.catalog') => [
                'products.view' => __('permissions.products_view'),
                'products.manage' => __('permissions.products_manage'),
                'categories.manage' => __('permissions.categories_manage'),
                'brands.manage' => __('permissions.brands_manage'),
                'collections.manage' => __('permissions.collections_manage'),
                'attributes.manage' => __('permissions.attributes_manage'),
                'inventory.view' => __('permissions.inventory_view'),
                'inventory.manage' => __('permissions.inventory_manage'),
            ],
            __('permissions.groups.sales') => [
                'orders.view' => __('permissions.orders_view'),
                'orders.manage' => __('permissions.orders_manage'),
                'customers.view' => __('permissions.customers_view'),
                'customers.manage' => __('permissions.customers_manage'),
                'reviews.manage' => __('permissions.reviews_manage'),
                'coupons.manage' => __('permissions.coupons_manage'),
            ],
            __('permissions.groups.website') => [
                'homepage.manage' => __('permissions.homepage_manage'),
                'banners.manage' => __('permissions.banners_manage'),
                'menus.manage' => __('permissions.menus_manage'),
                'pages.manage' => __('permissions.pages_manage'),
                'appearance.manage' => __('permissions.appearance_manage'),
                'media.manage' => __('permissions.media_manage'),
            ],
            __('permissions.groups.settings') => [
                'settings.manage' => __('permissions.settings_manage'),
                'inbox.manage' => __('permissions.inbox_manage'),
            ],
            __('permissions.groups.team') => [
                'dashboard.view' => __('permissions.dashboard_view'),
                'staff.manage' => __('permissions.staff_manage'),
                'roles.manage' => __('permissions.roles_manage'),
                'activity.view' => __('permissions.activity_view'),
            ],
        ];
    }

    public static function names(): array
    {
        return collect(self::grouped())->flatMap(fn ($group) => array_keys($group))->values()->all();
    }

    /** Sensible default roles shipped with a fresh install. */
    public static function defaultRoles(): array
    {
        return [
            'Manager' => self::names(),
            'Order Clerk' => ['dashboard.view', 'orders.view', 'orders.manage', 'customers.view', 'inventory.view'],
            'Content Editor' => ['dashboard.view', 'homepage.manage', 'banners.manage', 'menus.manage', 'pages.manage', 'media.manage', 'products.view'],
            'Inventory Clerk' => ['dashboard.view', 'products.view', 'inventory.view', 'inventory.manage'],
        ];
    }
}
