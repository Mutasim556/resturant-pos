import { Head, router, useForm } from '@inertiajs/react';
import { Building2, Globe, Image as ImageIcon, Mail, MapPin, Phone, Scale, ShieldCheck } from 'lucide-react';
import { useState } from 'react';
import { PageHeader } from '@/components/shared/page-header';
import { StatusBadge } from '@/components/shared/status-badge';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Checkbox } from '@/components/ui/checkbox';

interface BusinessData {
    id: string;
    code: string;
    display_name: string;
    legal_name: string | null;
    trading_name: string | null;
    description: string | null;
    business_type: string | null;
    cuisine_type: string | null;
    status: string;
    logo_url: string | null;
    phone_primary: string | null;
    phone_secondary: string | null;
    email: string | null;
    website: string | null;
    address_line_1: string | null;
    address_line_2: string | null;
    city: string | null;
    county: string | null;
    postcode: string | null;
    country: string;
    legal_structure: 'sole_trader' | 'partnership' | 'limited_company' | 'other';
    company_registration_number: string | null;
    vat_registered: boolean;
    vat_number: string | null;
    vat_effective_date: string | null;
    currency: string;
    display_locale: string;
    timezone: string;
    date_format: string;
    time_format: string;
    version: number;
}

const sections = [
    { id: 'general', label: 'General', icon: Building2 },
    { id: 'branding', label: 'Branding', icon: ImageIcon },
    { id: 'contact', label: 'Contact', icon: Phone },
    { id: 'address', label: 'Address', icon: MapPin },
    { id: 'legal', label: 'Legal & VAT', icon: Scale },
    { id: 'regional', label: 'Regional', icon: Globe },
] as const;

export default function BusinessProfile({ business }: { business: BusinessData }) {
    const [activeSection, setActiveSection] = useState<(typeof sections)[number]['id']>('general');

    const form = useForm({
        display_name: business.display_name ?? '',
        legal_name: business.legal_name ?? '',
        trading_name: business.trading_name ?? '',
        description: business.description ?? '',
        business_type: business.business_type ?? '',
        cuisine_type: business.cuisine_type ?? '',
        phone_primary: business.phone_primary ?? '',
        phone_secondary: business.phone_secondary ?? '',
        email: business.email ?? '',
        website: business.website ?? '',
        address_line_1: business.address_line_1 ?? '',
        address_line_2: business.address_line_2 ?? '',
        city: business.city ?? '',
        county: business.county ?? '',
        postcode: business.postcode ?? '',
        country: business.country ?? 'United Kingdom',
        legal_structure: business.legal_structure ?? 'sole_trader',
        company_registration_number: business.company_registration_number ?? '',
        vat_registered: business.vat_registered ?? false,
        vat_number: business.vat_number ?? '',
        vat_effective_date: business.vat_effective_date ?? '',
        currency: business.currency ?? 'GBP',
        display_locale: business.display_locale ?? 'en-GB',
        timezone: business.timezone ?? 'Europe/London',
        date_format: business.date_format ?? 'DD/MM/YYYY',
        time_format: business.time_format ?? '24h',
        version: business.version,
    });

    const handleSubmit = (e: React.FormEvent) => {
        e.preventDefault();
        form.patch('/restaurant/settings/business', {
            preserveScroll: true,
        });
    };

    const handleLogoUpload = (e: React.ChangeEvent<HTMLInputElement>) => {
        const file = e.target.files?.[0];
        if (!file) return;
        router.post('/restaurant/settings/business/logo', { logo: file }, { forceFormData: true });
    };

    return (
        <>
            <Head title="Business Profile" />
            <div className="flex flex-col gap-6 p-6">
                <PageHeader
                    title={business.display_name || 'Business Profile'}
                    description="Central source of truth for restaurant identity, legal details, VAT status, and regional preferences."
                    status={<StatusBadge label={business.status} tone="success" />}
                />

                <div className="flex flex-wrap gap-2">
                    {sections.map((s) => {
                        const Icon = s.icon;
                        const active = activeSection === s.id;
                        return (
                            <Button
                                key={s.id}
                                type="button"
                                variant={active ? 'default' : 'outline'}
                                size="sm"
                                onClick={() => setActiveSection(s.id)}
                                className="gap-2"
                            >
                                <Icon className="h-4 w-4" />
                                {s.label}
                            </Button>
                        );
                    })}
                </div>

                {form.errors.version && (
                    <div className="rounded-xl border border-red-300 bg-red-50 p-3 text-sm text-red-700 dark:bg-red-950/30 dark:text-red-300">
                        {form.errors.version}
                    </div>
                )}

                <form onSubmit={handleSubmit} className="space-y-6">
                    {activeSection === 'general' && (
                        <Card>
                            <CardHeader>
                                <CardTitle>General Information</CardTitle>
                                <CardDescription>Restaurant display identity and trading classification.</CardDescription>
                            </CardHeader>
                            <CardContent className="grid gap-4 md:grid-cols-2">
                                <div className="grid gap-1.5">
                                    <Label htmlFor="display_name">Display Name *</Label>
                                    <Input
                                        id="display_name"
                                        value={form.data.display_name}
                                        onChange={(e) => form.setData('display_name', e.target.value)}
                                        required
                                    />
                                    <InputError message={form.errors.display_name} />
                                </div>
                                <div className="grid gap-1.5">
                                    <Label htmlFor="trading_name">Trading Name</Label>
                                    <Input
                                        id="trading_name"
                                        value={form.data.trading_name}
                                        onChange={(e) => form.setData('trading_name', e.target.value)}
                                    />
                                    <InputError message={form.errors.trading_name} />
                                </div>
                                <div className="grid gap-1.5">
                                    <Label htmlFor="legal_name">Legal Business Name</Label>
                                    <Input
                                        id="legal_name"
                                        value={form.data.legal_name}
                                        onChange={(e) => form.setData('legal_name', e.target.value)}
                                    />
                                    <InputError message={form.errors.legal_name} />
                                </div>
                                <div className="grid gap-1.5">
                                    <Label htmlFor="cuisine_type">Cuisine / Classification</Label>
                                    <Input
                                        id="cuisine_type"
                                        value={form.data.cuisine_type}
                                        onChange={(e) => form.setData('cuisine_type', e.target.value)}
                                    />
                                </div>
                            </CardContent>
                        </Card>
                    )}

                    {activeSection === 'branding' && (
                        <Card>
                            <CardHeader>
                                <CardTitle>Logo & Branding</CardTitle>
                                <CardDescription>Upload PNG, JPEG, or WebP (max 2MB; 512×512 recommended).</CardDescription>
                            </CardHeader>
                            <CardContent className="space-y-4">
                                <div className="flex items-center gap-4">
                                    {business.logo_url ? (
                                        <img src={business.logo_url} alt="Business logo" className="h-20 w-20 rounded-xl border object-contain p-1" />
                                    ) : (
                                        <div className="flex h-20 w-20 items-center justify-center rounded-xl border border-dashed text-xs text-muted-foreground">
                                            No Logo
                                        </div>
                                    )}
                                    <div className="flex flex-col gap-2">
                                        <Input type="file" accept="image/png,image/jpeg,image/webp" onChange={handleLogoUpload} />
                                        {business.logo_url && (
                                            <Button
                                                type="button"
                                                variant="destructive"
                                                size="sm"
                                                onClick={() => router.delete('/restaurant/settings/business/logo')}
                                            >
                                                Remove Logo
                                            </Button>
                                        )}
                                    </div>
                                </div>
                            </CardContent>
                        </Card>
                    )}

                    {activeSection === 'contact' && (
                        <Card>
                            <CardHeader>
                                <CardTitle>Contact Information</CardTitle>
                            </CardHeader>
                            <CardContent className="grid gap-4 md:grid-cols-2">
                                <div className="grid gap-1.5">
                                    <Label htmlFor="phone_primary">Primary Telephone</Label>
                                    <Input id="phone_primary" value={form.data.phone_primary} onChange={(e) => form.setData('phone_primary', e.target.value)} />
                                </div>
                                <div className="grid gap-1.5">
                                    <Label htmlFor="email">Business Email</Label>
                                    <div className="relative">
                                        <Mail className="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
                                        <Input id="email" type="email" className="pl-9" value={form.data.email} onChange={(e) => form.setData('email', e.target.value)} />
                                    </div>
                                    <InputError message={form.errors.email} />
                                </div>
                                <div className="grid gap-1.5 md:col-span-2">
                                    <Label htmlFor="website">Website URL</Label>
                                    <Input id="website" value={form.data.website} onChange={(e) => form.setData('website', e.target.value)} placeholder="https://example.co.uk" />
                                    <InputError message={form.errors.website} />
                                </div>
                            </CardContent>
                        </Card>
                    )}

                    {activeSection === 'address' && (
                        <Card>
                            <CardHeader>
                                <CardTitle>Registered Business Address</CardTitle>
                            </CardHeader>
                            <CardContent className="grid gap-4 md:grid-cols-2">
                                <div className="grid gap-1.5">
                                    <Label htmlFor="address_line_1">Address Line 1</Label>
                                    <Input id="address_line_1" value={form.data.address_line_1} onChange={(e) => form.setData('address_line_1', e.target.value)} />
                                </div>
                                <div className="grid gap-1.5">
                                    <Label htmlFor="city">Town / City</Label>
                                    <Input id="city" value={form.data.city} onChange={(e) => form.setData('city', e.target.value)} />
                                </div>
                                <div className="grid gap-1.5">
                                    <Label htmlFor="postcode">Postcode</Label>
                                    <Input id="postcode" value={form.data.postcode} onChange={(e) => form.setData('postcode', e.target.value)} />
                                    <InputError message={form.errors.postcode} />
                                </div>
                                <div className="grid gap-1.5">
                                    <Label htmlFor="country">Country</Label>
                                    <Input id="country" value={form.data.country} onChange={(e) => form.setData('country', e.target.value)} />
                                </div>
                            </CardContent>
                        </Card>
                    )}

                    {activeSection === 'legal' && (
                        <Card>
                            <CardHeader>
                                <CardTitle>Legal & VAT Information</CardTitle>
                                <CardDescription>Format validation only — does not constitute HMRC verification.</CardDescription>
                            </CardHeader>
                            <CardContent className="grid gap-4 md:grid-cols-2">
                                <div className="grid gap-1.5">
                                    <Label htmlFor="legal_structure">Legal Structure</Label>
                                    <select
                                        id="legal_structure"
                                        className="h-9 rounded-md border bg-background px-3 text-sm"
                                        value={form.data.legal_structure}
                                        onChange={(e) => form.setData('legal_structure', e.target.value as BusinessData['legal_structure'])}
                                    >
                                        <option value="sole_trader">Sole Trader</option>
                                        <option value="partnership">Partnership</option>
                                        <option value="limited_company">Limited Company</option>
                                        <option value="other">Other</option>
                                    </select>
                                </div>
                                {form.data.legal_structure === 'limited_company' && (
                                    <div className="grid gap-1.5">
                                        <Label htmlFor="company_registration_number">Company Registration Number *</Label>
                                        <Input
                                            id="company_registration_number"
                                            value={form.data.company_registration_number}
                                            onChange={(e) => form.setData('company_registration_number', e.target.value)}
                                        />
                                        <InputError message={form.errors.company_registration_number} />
                                    </div>
                                )}
                                <div className="flex items-center space-x-2 md:col-span-2">
                                    <Checkbox
                                        id="vat_registered"
                                        checked={form.data.vat_registered}
                                        onCheckedChange={(v) => form.setData('vat_registered', Boolean(v))}
                                    />
                                    <Label htmlFor="vat_registered">VAT Registered</Label>
                                </div>
                                {form.data.vat_registered && (
                                    <>
                                        <div className="grid gap-1.5">
                                            <Label htmlFor="vat_number">VAT Registration Number *</Label>
                                            <Input
                                                id="vat_number"
                                                value={form.data.vat_number}
                                                onChange={(e) => form.setData('vat_number', e.target.value)}
                                                placeholder="GB123456789"
                                            />
                                            <InputError message={form.errors.vat_number} />
                                        </div>
                                        <div className="grid gap-1.5">
                                            <Label htmlFor="vat_effective_date">VAT Effective Date</Label>
                                            <Input
                                                id="vat_effective_date"
                                                type="date"
                                                value={form.data.vat_effective_date}
                                                onChange={(e) => form.setData('vat_effective_date', e.target.value)}
                                            />
                                        </div>
                                    </>
                                )}
                            </CardContent>
                        </Card>
                    )}

                    {activeSection === 'regional' && (
                        <Card>
                            <CardHeader>
                                <CardTitle>Regional Preferences</CardTitle>
                                <CardDescription>Preview: £1,250.99 · 04/10/2027 · 14:30 (Europe/London)</CardDescription>
                            </CardHeader>
                            <CardContent className="grid gap-4 md:grid-cols-3">
                                <div className="rounded-lg border p-3 text-sm">
                                    <div className="text-xs text-muted-foreground">Currency</div>
                                    <div className="font-semibold">{form.data.currency}</div>
                                </div>
                                <div className="rounded-lg border p-3 text-sm">
                                    <div className="text-xs text-muted-foreground">Locale</div>
                                    <div className="font-semibold">{form.data.display_locale}</div>
                                </div>
                                <div className="rounded-lg border p-3 text-sm">
                                    <div className="text-xs text-muted-foreground">Schedule Timezone</div>
                                    <div className="font-semibold">{form.data.timezone}</div>
                                </div>
                            </CardContent>
                        </Card>
                    )}

                    <div className="flex items-center justify-end gap-3">
                        <Button type="submit" disabled={form.processing} className="gap-2">
                            <ShieldCheck className="h-4 w-4" />
                            Save Changes
                        </Button>
                    </div>
                </form>
            </div>
        </>
    );
}
