import { Head, useForm } from '@inertiajs/react';
import { ImagePlus, RotateCcw, Save } from 'lucide-react';
import { FormEvent, useState } from 'react';
import { ConfirmDialog } from '@/components/campus';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import DashboardLayout from '@/layouts/dashboard-layout';

type Branding = {
    site_name: string;
    primary_color: string;
    accent_color: string;
    welcome_heading: string;
    welcome_message: string;
    footer_text: string;
    support_email: string;
    logo_url: string | null;
};

export default function BrandingSettings({ branding }: { branding: Branding; version: number }) {
    const [resetOpen, setResetOpen] = useState(false);
    const form = useForm({
        site_name: branding.site_name,
        primary_color: branding.primary_color,
        accent_color: branding.accent_color,
        welcome_heading: branding.welcome_heading,
        welcome_message: branding.welcome_message,
        footer_text: branding.footer_text,
        support_email: branding.support_email,
        logo: null as File | null,
        remove_logo: false,
        reason: '',
    });

    function submit(event: FormEvent) {
        event.preventDefault();
        // PHP only reliably parses multipart form bodies for POST requests.
        // Use Laravel's method spoofing so existing text values and an optional
        // logo upload arrive together instead of appearing blank to validation.
        form.transform((data) => ({ ...data, _method: 'put' }));
        form.post('/admin/branding', {
            forceFormData: true,
            preserveScroll: true,
            onFinish: () => form.transform((data) => data),
        });
    }

    return <>
        <Head title="Branding & CMS" />
        <DashboardLayout breadcrumbs={[{ title: 'Administration', href: '/admin' }, { title: 'Branding & CMS', href: '/admin/branding' }]}>
            <main className="mx-auto max-w-5xl space-y-6 p-5 md:p-8">
                <header>
                    <p className="text-sm font-semibold uppercase tracking-wide text-primary">Super Administrator</p>
                    <h1 className="mt-2 text-3xl font-semibold">Branding & CMS</h1>
                    <p className="mt-2 max-w-2xl text-muted-foreground">Manage the portal identity, color theme, public welcome page, and support details. Changes apply to everyone.</p>
                </header>

                <form onSubmit={submit} className="space-y-6">
                    <section className="space-y-5 rounded-xl border bg-card p-5 md:p-6">
                        <div><h2 className="text-lg font-semibold">System identity</h2><p className="mt-1 text-sm text-muted-foreground">Set the school portal name and the logo used across the portal.</p></div>
                        <div className="grid gap-5 md:grid-cols-[1fr_220px]">
                            <div className="space-y-2"><Label htmlFor="site_name">Portal name</Label><Input id="site_name" value={form.data.site_name} onChange={(event) => form.setData('site_name', event.target.value)} maxLength={120}/>{form.errors.site_name && <p className="text-sm text-destructive">{form.errors.site_name}</p>}</div>
                            <div className="space-y-2"><Label>Current logo</Label><div className="flex h-20 items-center justify-center rounded-lg border bg-muted/30 p-3">{branding.logo_url && !form.data.remove_logo ? <img src={branding.logo_url} alt="School logo" className="max-h-full max-w-full object-contain"/> : <ImagePlus className="size-8 text-muted-foreground"/>}</div></div>
                        </div>
                        <div className="space-y-2"><Label htmlFor="logo">Upload logo</Label><Input id="logo" type="file" accept="image/png,image/jpeg,image/webp" onChange={(event) => { form.setData('logo', event.target.files?.[0] ?? null); form.setData('remove_logo', false); }}/><p className="text-xs text-muted-foreground">PNG, JPG, or WEBP. Maximum 2 MB. A square or horizontal logo works best.</p>{form.errors.logo && <p className="text-sm text-destructive">{form.errors.logo}</p>}</div>
                        {branding.logo_url && <label className="flex items-center gap-2 text-sm"><input type="checkbox" checked={form.data.remove_logo} onChange={(event) => { form.setData('remove_logo', event.target.checked); if (event.target.checked) form.setData('logo', null); }}/>Remove the current logo</label>}
                    </section>

                    <section className="space-y-5 rounded-xl border bg-card p-5 md:p-6">
                        <div><h2 className="text-lg font-semibold">Portal theme</h2><p className="mt-1 text-sm text-muted-foreground">Choose the global primary and accent colors used by shared portal components.</p></div>
                        <div className="grid gap-5 sm:grid-cols-2">
                            {[['primary_color', 'Primary color'], ['accent_color', 'Accent color']].map(([key, label]) => <div key={key} className="space-y-2"><Label htmlFor={key}>{label}</Label><div className="flex items-center gap-3"><Input id={key} type="color" className="h-11 w-16 cursor-pointer p-1" value={form.data[key as 'primary_color' | 'accent_color']} onChange={(event) => form.setData(key as 'primary_color' | 'accent_color', event.target.value)}/><Input aria-label={`${label} hex value`} value={form.data[key as 'primary_color' | 'accent_color']} onChange={(event) => form.setData(key as 'primary_color' | 'accent_color', event.target.value)} pattern="^#[0-9A-Fa-f]{6}$"/></div>{form.errors[key as 'primary_color' | 'accent_color'] && <p className="text-sm text-destructive">{form.errors[key as 'primary_color' | 'accent_color']}</p>}</div>)}
                        </div>
                    </section>

                    <section className="space-y-5 rounded-xl border bg-card p-5 md:p-6">
                        <div><h2 className="text-lg font-semibold">Welcome page content</h2><p className="mt-1 text-sm text-muted-foreground">Edit the public landing page text and school contact details.</p></div>
                        <div className="space-y-2"><Label htmlFor="welcome_heading">Main heading</Label><Input id="welcome_heading" value={form.data.welcome_heading} onChange={(event) => form.setData('welcome_heading', event.target.value)} maxLength={180}/>{form.errors.welcome_heading && <p className="text-sm text-destructive">{form.errors.welcome_heading}</p>}</div>
                        <div className="space-y-2"><Label htmlFor="welcome_message">Welcome message</Label><Textarea id="welcome_message" rows={4} value={form.data.welcome_message} onChange={(event) => form.setData('welcome_message', event.target.value)} maxLength={2000}/>{form.errors.welcome_message && <p className="text-sm text-destructive">{form.errors.welcome_message}</p>}</div>
                        <div className="grid gap-5 sm:grid-cols-2">
                            <div className="space-y-2"><Label htmlFor="footer_text">Footer text</Label><Input id="footer_text" value={form.data.footer_text} onChange={(event) => form.setData('footer_text', event.target.value)} maxLength={255}/>{form.errors.footer_text && <p className="text-sm text-destructive">{form.errors.footer_text}</p>}</div>
                            <div className="space-y-2"><Label htmlFor="support_email">Support email</Label><Input id="support_email" type="email" value={form.data.support_email} onChange={(event) => form.setData('support_email', event.target.value)} maxLength={255}/>{form.errors.support_email && <p className="text-sm text-destructive">{form.errors.support_email}</p>}</div>
                        </div>
                    </section>

                    <section className="space-y-2 rounded-xl border bg-card p-5 md:p-6"><Label htmlFor="reason">Reason for change <span className="text-muted-foreground">(optional)</span></Label><Textarea id="reason" minLength={5} rows={2} value={form.data.reason} onChange={(event) => form.setData('reason', event.target.value)} maxLength={500} placeholder="Optional: why are you changing system branding or public content?"/>{form.errors.reason && <p className="text-sm text-destructive">{form.errors.reason}</p>}</section>
                    <div className="flex flex-wrap justify-between gap-3"><Button type="button" variant="outline" onClick={() => setResetOpen(true)} disabled={form.processing}><RotateCcw className="mr-2 size-4"/>Set to default</Button><Button type="submit" disabled={form.processing}><Save className="mr-2 size-4"/>{form.processing ? 'Saving...' : 'Save system branding'}</Button></div>
                </form>
                <ConfirmDialog
                    open={resetOpen}
                    onOpenChange={setResetOpen}
                    title="Restore default branding and content?"
                    description="This will restore the default portal name, colors, welcome page, footer, and remove the uploaded school logo. The reason above is optional; the reset is still recorded in the audit history."
                    processing={form.processing}
                    onConfirm={() => form.put('/admin/branding/reset', {
                        preserveScroll: true,
                        onSuccess: () => {
                            form.setData({ site_name: 'Acadex', primary_color: '#1d4ed8', accent_color: '#0ea5e9', welcome_heading: 'Your campus. Your journey. One place.', welcome_message: 'Stay connected to your college life. Find your subjects, view your grades, and keep up with what is happening on campus.', footer_text: 'College student portal', support_email: '', logo: null, remove_logo: false, reason: '' });
                            setResetOpen(false);
                        },
                    })}
                />
            </main>
        </DashboardLayout>
    </>;
}
