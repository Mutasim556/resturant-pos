import type { RestaurantNavigationGroup } from '../types';

export const restaurantNavigation: RestaurantNavigationGroup[] = [
    {
        label: 'WORKSPACE',
        items: [
            { title: 'Dashboard', href: '/restaurant' },
            { title: 'Point of Sale', planned: true },
            { title: 'Orders', planned: true },
            { title: 'Held Orders', planned: true },
        ],
    },
    {
        label: 'KITCHEN MANAGEMENT',
        items: [
            { title: 'Kitchen Display', planned: true },
            { title: 'Kitchen Stations', planned: true },
            { title: 'Waiting Time', planned: true },
            { title: 'Collection Display', planned: true },
        ],
    },
    {
        label: 'MENU MANAGEMENT',
        items: [
            { title: 'Categories', planned: true },
            { title: 'Products', planned: true },
            { title: 'Product Variants', planned: true },
            { title: 'Modifier Groups', planned: true },
            { title: 'Meal Deals', planned: true },
            { title: 'Menu Availability', planned: true },
            { title: 'Allergens', planned: true },
        ],
    },
    {
        label: 'PROMOTIONS',
        items: [
            { title: 'All Promotions', planned: true },
            { title: 'Coupons', planned: true },
            { title: 'Happy Hours', planned: true },
            { title: 'Discount Approvals', planned: true },
        ],
    },
    {
        label: 'DINE-IN & ONLINE',
        items: [
            { title: 'Dining Areas & Tables', planned: true },
            { title: 'Online Orders', planned: true },
            { title: 'Delivery Zones', planned: true },
        ],
    },
    {
        label: 'INVENTORY & PURCHASING',
        items: [
            { title: 'Ingredients & Recipes', planned: true },
            { title: 'Stock Overview', planned: true },
            { title: 'Suppliers & POs', planned: true },
        ],
    },
    {
        label: 'CUSTOMERS, FINANCE & ADMIN',
        items: [
            { title: 'Customers & Loyalty', planned: true },
            { title: 'Payments & Shifts', planned: true },
            { title: 'Reports & VAT', planned: true },
            { title: 'Branches', href: '/restaurant/branches' },
            { title: 'Employees', href: '/restaurant/employees' },
            { title: 'Business Profile', href: '/restaurant/settings/business' },
            { title: 'Compliance Centre', planned: true },
        ],
    },
];
