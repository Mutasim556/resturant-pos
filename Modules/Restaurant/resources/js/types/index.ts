export interface RestaurantModuleConfig {
    identifier: string;
    name: string;
    version: string;
    currency: string;
    displayLocale: string;
    scheduleTimezone: string;
    storageTimezone: string;
}

export interface RestaurantNavigationItem {
    title: string;
    href?: string;
    planned?: boolean;
}

export interface RestaurantNavigationGroup {
    label: string;
    items: RestaurantNavigationItem[];
}

export interface RestaurantDashboardProps {
    module: RestaurantModuleConfig;
    status: string;
}
