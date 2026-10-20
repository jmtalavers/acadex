import { Head, useForm } from '@inertiajs/react';
import { ImagePlus, RotateCcw, Save, Trash2, X } from 'lucide-react';
import { FormEvent, useEffect, useState } from 'react';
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
    landing_hero_image_url: string;
    landing_hero_is_custom: boolean;
    landing_hero_position_x: number;
    landing_hero_position_y: number;
    landing_hero_zoom: number;
    landing_gallery_images: { url: string; alt: string }[];
    landing_gallery_is_custom: boolean;
};

export default function BrandingSettings({
    branding,
}: {
    branding: Branding;
    version: number;
}) {
    const [resetOpen, setResetOpen] = useState(false);
    const [heroPreview, setHeroPreview] = useState<string | null>(null);
    const [galleryPreviews, setGalleryPreviews] = useState<
        { url: string; name: string }[]
    >([]);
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
        landing_hero_image: null as File | null,
        remove_landing_hero_image: false,
        landing_hero_position_x: branding.landing_hero_position_x ?? 50,
        landing_hero_position_y: branding.landing_hero_position_y ?? 50,
        landing_hero_zoom: branding.landing_hero_zoom ?? 1,
        landing_gallery_images: [] as File[],
        landing_gallery_remove: [] as number[],
        replace_landing_gallery: false,
        reason: '',
    });

    function resetHeroCrop() {
        form.setData('landing_hero_position_x', 50);
        form.setData('landing_hero_position_y', 50);
        form.setData('landing_hero_zoom', 1);
    }

    const remainingGallery = branding.landing_gallery_images.filter(
        (_, index) => !form.data.landing_gallery_remove.includes(index),
    );
    const gallerySlotsLeft = Math.max(
        0,
        4 -
            (form.data.replace_landing_gallery ? 0 : remainingGallery.length) -
            form.data.landing_gallery_images.length,
    );

    function addGalleryFiles(files: File[]) {
        const capacity = Math.max(
            0,
            4 -
                (form.data.replace_landing_gallery
                    ? 0
                    : remainingGallery.length) -
                form.data.landing_gallery_images.length,
        );
        form.setData('landing_gallery_images', [
            ...form.data.landing_gallery_images,
            ...files.slice(0, capacity),
        ]);
    }

    useEffect(() => {
        if (!form.data.landing_hero_image) {
            setHeroPreview(null);
            return;
        }
        const url = URL.createObjectURL(form.data.landing_hero_image);
        setHeroPreview(url);
        return () => URL.revokeObjectURL(url);
    }, [form.data.landing_hero_image]);

    useEffect(() => {
        const previews = form.data.landing_gallery_images.map((file) => ({
            url: URL.createObjectURL(file),
            name: file.name,
        }));
        setGalleryPreviews(previews);
        return () =>
            previews.forEach((preview) => URL.revokeObjectURL(preview.url));
    }, [form.data.landing_gallery_images]);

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

    return (
        <>
            <Head title="Branding & CMS" />
            <DashboardLayout
                breadcrumbs={[
                    { title: 'Administration', href: '/admin' },
                    { title: 'Branding & CMS', href: '/admin/branding' },
                ]}
            >
                <main className="mx-auto max-w-5xl space-y-6 p-5 md:p-8">
                    <header>
                        <p className="text-sm font-semibold tracking-wide text-primary uppercase">
                            Super Administrator
                        </p>
                        <h1 className="mt-2 text-3xl font-semibold">
                            Branding & CMS
                        </h1>
                        <p className="mt-2 max-w-2xl text-muted-foreground">
                            Manage the portal identity, color theme, public
                            welcome page, and support details. Changes apply to
                            everyone.
                        </p>
                    </header>

                    <form onSubmit={submit} className="space-y-6">
                        <section className="space-y-5 rounded-xl border bg-card p-5 md:p-6">
                            <div>
                                <h2 className="text-lg font-semibold">
                                    System identity
                                </h2>
                                <p className="mt-1 text-sm text-muted-foreground">
                                    Set the school portal name and the logo used
                                    across the portal.
                                </p>
                            </div>
                            <div className="grid gap-5 md:grid-cols-[1fr_220px]">
                                <div className="space-y-2">
                                    <Label htmlFor="site_name">
                                        Portal name
                                    </Label>
                                    <Input
                                        id="site_name"
                                        value={form.data.site_name}
                                        onChange={(event) =>
                                            form.setData(
                                                'site_name',
                                                event.target.value,
                                            )
                                        }
                                        maxLength={120}
                                    />
                                    {form.errors.site_name && (
                                        <p className="text-sm text-destructive">
                                            {form.errors.site_name}
                                        </p>
                                    )}
                                </div>
                                <div className="space-y-2">
                                    <Label>Current logo</Label>
                                    <div className="flex h-20 items-center justify-center rounded-lg border bg-muted/30 p-3">
                                        {branding.logo_url &&
                                        !form.data.remove_logo ? (
                                            <img
                                                src={branding.logo_url}
                                                alt="School logo"
                                                className="max-h-full max-w-full object-contain"
                                            />
                                        ) : (
                                            <ImagePlus className="size-8 text-muted-foreground" />
                                        )}
                                    </div>
                                </div>
                            </div>
                            <div className="space-y-2">
                                <Label htmlFor="logo">Upload logo</Label>
                                <Input
                                    id="logo"
                                    type="file"
                                    accept="image/png,image/jpeg,image/webp"
                                    onChange={(event) => {
                                        form.setData(
                                            'logo',
                                            event.target.files?.[0] ?? null,
                                        );
                                        form.setData('remove_logo', false);
                                    }}
                                />
                                <p className="text-xs text-muted-foreground">
                                    PNG, JPG, or WEBP. Maximum 2 MB. A square or
                                    horizontal logo works best.
                                </p>
                                {form.errors.logo && (
                                    <p className="text-sm text-destructive">
                                        {form.errors.logo}
                                    </p>
                                )}
                            </div>
                            {branding.logo_url && (
                                <label className="flex items-center gap-2 text-sm">
                                    <input
                                        type="checkbox"
                                        checked={form.data.remove_logo}
                                        onChange={(event) => {
                                            form.setData(
                                                'remove_logo',
                                                event.target.checked,
                                            );
                                            if (event.target.checked)
                                                form.setData('logo', null);
                                        }}
                                    />
                                    Remove the current logo
                                </label>
                            )}
                        </section>

                        <section className="space-y-5 rounded-xl border bg-card p-5 md:p-6">
                            <div>
                                <h2 className="text-lg font-semibold">
                                    Landing page photos
                                </h2>
                                <p className="mt-1 max-w-3xl text-sm text-muted-foreground">
                                    Use these default college photos or upload
                                    your own school images. Photos are shown on
                                    the public landing page and can be changed
                                    whenever you need.
                                </p>
                            </div>
                            <div className="space-y-3">
                                <Label htmlFor="landing_hero_image">
                                    Hero photo
                                </Label>
                                <div
                                    className="relative aspect-[16/8] w-full overflow-hidden rounded-xl border bg-slate-100"
                                    aria-label="Preview of the visible landing page hero image area"
                                >
                                    <img
                                        src={
                                            form.data.remove_landing_hero_image
                                                ? '/images/landing/college-campus-default.jpg'
                                                : (heroPreview ??
                                                  branding.landing_hero_image_url)
                                        }
                                        alt="Hero image crop preview"
                                        className="absolute inset-0 size-full object-cover transition-transform"
                                        style={{
                                            objectPosition: `${form.data.landing_hero_position_x}% ${form.data.landing_hero_position_y}%`,
                                            transform: `scale(${form.data.landing_hero_zoom})`,
                                            transformOrigin: `${form.data.landing_hero_position_x}% ${form.data.landing_hero_position_y}%`,
                                        }}
                                    />
                                    <div className="pointer-events-none absolute inset-0 bg-gradient-to-r from-white/85 via-white/45 to-transparent" />
                                    <div className="pointer-events-none absolute inset-3 rounded-lg border border-white/80 shadow-[inset_0_0_0_1px_rgba(15,23,42,0.18)]" />
                                    <span className="absolute bottom-3 left-3 rounded-full bg-slate-950/75 px-3 py-1 text-xs font-medium text-white">
                                        Visible hero area · 16:8 preview
                                    </span>
                                </div>
                                <Input
                                    id="landing_hero_image"
                                    type="file"
                                    accept="image/png,image/jpeg,image/webp"
                                    onChange={(event) => {
                                        form.setData(
                                            'landing_hero_image',
                                            event.target.files?.[0] ?? null,
                                        );
                                        form.setData(
                                            'remove_landing_hero_image',
                                            false,
                                        );
                                    }}
                                />
                                <p className="text-xs text-muted-foreground">
                                    JPG, PNG, or WEBP. Maximum 1.5 MB. A wide
                                    photo works best.
                                </p>
                                {form.errors.landing_hero_image && (
                                    <p className="text-sm text-destructive">
                                        {form.errors.landing_hero_image}
                                    </p>
                                )}
                                <div className="grid gap-4 rounded-lg border bg-muted/20 p-4 sm:grid-cols-2">
                                    <div className="space-y-2 sm:col-span-2">
                                        <div className="flex items-center justify-between gap-3">
                                            <Label htmlFor="landing_hero_zoom">
                                                Zoom
                                            </Label>
                                            <span className="text-xs text-muted-foreground">
                                                {form.data.landing_hero_zoom.toFixed(
                                                    2,
                                                )}
                                                ×
                                            </span>
                                        </div>
                                        <input
                                            id="landing_hero_zoom"
                                            type="range"
                                            min="1"
                                            max="2"
                                            step="0.05"
                                            value={form.data.landing_hero_zoom}
                                            onChange={(event) =>
                                                form.setData(
                                                    'landing_hero_zoom',
                                                    Number(event.target.value),
                                                )
                                            }
                                            className="w-full accent-primary"
                                        />
                                        <div className="flex justify-between text-xs text-muted-foreground">
                                            <span>Fit</span>
                                            <span>Closer crop</span>
                                        </div>
                                        {form.errors.landing_hero_zoom && (
                                            <p className="text-sm text-destructive">
                                                {form.errors.landing_hero_zoom}
                                            </p>
                                        )}
                                    </div>
                                    <div className="space-y-2">
                                        <div className="flex items-center justify-between gap-3">
                                            <Label htmlFor="landing_hero_position_x">
                                                Horizontal position
                                            </Label>
                                            <span className="text-xs text-muted-foreground">
                                                {Math.round(
                                                    form.data
                                                        .landing_hero_position_x,
                                                )}
                                                %
                                            </span>
                                        </div>
                                        <input
                                            id="landing_hero_position_x"
                                            type="range"
                                            min="0"
                                            max="100"
                                            step="1"
                                            value={
                                                form.data
                                                    .landing_hero_position_x
                                            }
                                            onChange={(event) =>
                                                form.setData(
                                                    'landing_hero_position_x',
                                                    Number(event.target.value),
                                                )
                                            }
                                            className="w-full accent-primary"
                                        />
                                        {form.errors
                                            .landing_hero_position_x && (
                                            <p className="text-sm text-destructive">
                                                {
                                                    form.errors
                                                        .landing_hero_position_x
                                                }
                                            </p>
                                        )}
                                    </div>
                                    <div className="space-y-2">
                                        <div className="flex items-center justify-between gap-3">
                                            <Label htmlFor="landing_hero_position_y">
                                                Vertical position
                                            </Label>
                                            <span className="text-xs text-muted-foreground">
                                                {Math.round(
                                                    form.data
                                                        .landing_hero_position_y,
                                                )}
                                                %
                                            </span>
                                        </div>
                                        <input
                                            id="landing_hero_position_y"
                                            type="range"
                                            min="0"
                                            max="100"
                                            step="1"
                                            value={
                                                form.data
                                                    .landing_hero_position_y
                                            }
                                            onChange={(event) =>
                                                form.setData(
                                                    'landing_hero_position_y',
                                                    Number(event.target.value),
                                                )
                                            }
                                            className="w-full accent-primary"
                                        />
                                        {form.errors
                                            .landing_hero_position_y && (
                                            <p className="text-sm text-destructive">
                                                {
                                                    form.errors
                                                        .landing_hero_position_y
                                                }
                                            </p>
                                        )}
                                    </div>
                                    <div className="sm:col-span-2">
                                        <Button
                                            type="button"
                                            size="sm"
                                            variant="outline"
                                            onClick={resetHeroCrop}
                                        >
                                            <RotateCcw className="mr-2 size-4" />
                                            Reset crop
                                        </Button>
                                    </div>
                                </div>
                                {branding.landing_hero_is_custom && (
                                    <label className="flex items-center gap-2 text-sm">
                                        <input
                                            type="checkbox"
                                            checked={
                                                form.data
                                                    .remove_landing_hero_image
                                            }
                                            onChange={(event) => {
                                                form.setData(
                                                    'remove_landing_hero_image',
                                                    event.target.checked,
                                                );
                                                if (event.target.checked)
                                                    form.setData(
                                                        'landing_hero_image',
                                                        null,
                                                    );
                                            }}
                                        />
                                        Use the default Acadex photo instead
                                    </label>
                                )}
                            </div>
                            <div className="space-y-3 border-t pt-5">
                                <div className="flex flex-wrap items-end justify-between gap-2">
                                    <div>
                                        <Label htmlFor="landing_gallery_images">
                                            College life gallery
                                        </Label>
                                        <p className="mt-1 text-xs text-muted-foreground">
                                            Current gallery{' '}
                                            {branding.landing_gallery_is_custom
                                                ? '(custom)'
                                                : '(default)'}
                                        </p>
                                    </div>
                                    <span className="text-xs text-muted-foreground">
                                        {gallerySlotsLeft} upload{' '}
                                        {gallerySlotsLeft === 1
                                            ? 'slot'
                                            : 'slots'}{' '}
                                        left
                                    </span>
                                </div>
                                {form.data.replace_landing_gallery && (
                                    <p className="rounded-lg bg-amber-50 px-3 py-2 text-sm text-amber-900">
                                        Replace mode is on. The selected images
                                        will become the new gallery; without
                                        uploads, the default gallery will be
                                        restored.
                                    </p>
                                )}
                                <div className="grid gap-3 sm:grid-cols-2">
                                    {!form.data.replace_landing_gallery &&
                                        remainingGallery.map((image) => {
                                            const originalIndex =
                                                branding.landing_gallery_images.indexOf(
                                                    image,
                                                );
                                            return (
                                                <figure
                                                    key={`${image.url}-${originalIndex}`}
                                                    className="group relative overflow-hidden rounded-xl border bg-muted/20"
                                                >
                                                    <img
                                                        src={image.url}
                                                        alt={image.alt}
                                                        className="aspect-[4/3] w-full object-cover"
                                                    />
                                                    <Button
                                                        type="button"
                                                        variant="destructive"
                                                        size="icon"
                                                        aria-label={`Delete gallery image ${originalIndex + 1}`}
                                                        className="absolute top-2 right-2 size-8 rounded-full opacity-90 shadow"
                                                        onClick={() =>
                                                            form.setData(
                                                                'landing_gallery_remove',
                                                                [
                                                                    ...form.data
                                                                        .landing_gallery_remove,
                                                                    originalIndex,
                                                                ],
                                                            )
                                                        }
                                                    >
                                                        <Trash2 className="size-4" />
                                                    </Button>
                                                    <figcaption className="sr-only">
                                                        {image.alt}
                                                    </figcaption>
                                                </figure>
                                            );
                                        })}
                                    {galleryPreviews.map((image, index) => (
                                        <figure
                                            key={image.url}
                                            className="group relative overflow-hidden rounded-xl border bg-muted/20"
                                        >
                                            <img
                                                src={image.url}
                                                alt={`Selected photo: ${image.name}`}
                                                className="aspect-[4/3] w-full object-cover"
                                            />
                                            <Button
                                                type="button"
                                                variant="destructive"
                                                size="icon"
                                                aria-label={`Remove selected image ${image.name}`}
                                                className="absolute top-2 right-2 size-8 rounded-full opacity-90 shadow"
                                                onClick={() =>
                                                    form.setData(
                                                        'landing_gallery_images',
                                                        form.data.landing_gallery_images.filter(
                                                            (_, fileIndex) =>
                                                                fileIndex !==
                                                                index,
                                                        ),
                                                    )
                                                }
                                            >
                                                <X className="size-4" />
                                            </Button>
                                            <figcaption className="truncate px-2 py-1 text-xs text-muted-foreground">
                                                {image.name}
                                            </figcaption>
                                        </figure>
                                    ))}
                                    {form.data.replace_landing_gallery &&
                                        galleryPreviews.length === 0 && (
                                            <>
                                                <img
                                                    src="/images/landing/college-study-default.jpg"
                                                    alt="Default students studying photo"
                                                    className="aspect-[4/3] w-full rounded-xl border object-cover"
                                                />
                                                <img
                                                    src="/images/landing/college-community-default.jpg"
                                                    alt="Default college community photo"
                                                    className="aspect-[4/3] w-full rounded-xl border object-cover"
                                                />
                                            </>
                                        )}
                                    {!form.data.replace_landing_gallery &&
                                        remainingGallery.length === 0 &&
                                        galleryPreviews.length === 0 && (
                                            <p className="rounded-lg border border-dashed p-6 text-center text-sm text-muted-foreground">
                                                No photos in the gallery. Upload
                                                images to add some.
                                            </p>
                                        )}
                                </div>
                                {form.data.landing_gallery_remove.length > 0 &&
                                    !form.data.replace_landing_gallery && (
                                        <Button
                                            type="button"
                                            size="sm"
                                            variant="outline"
                                            onClick={() =>
                                                form.setData(
                                                    'landing_gallery_remove',
                                                    [],
                                                )
                                            }
                                        >
                                            Undo image deletions
                                        </Button>
                                    )}
                                <Input
                                    id="landing_gallery_images"
                                    type="file"
                                    accept="image/png,image/jpeg,image/webp"
                                    multiple
                                    disabled={gallerySlotsLeft === 0}
                                    onChange={(event) => {
                                        addGalleryFiles(
                                            Array.from(
                                                event.target.files ?? [],
                                            ),
                                        );
                                        event.target.value = '';
                                    }}
                                />
                                <p className="text-xs text-muted-foreground">
                                    Select multiple JPG, PNG, or WEBP photos at
                                    once, up to four images total. Each image
                                    can be up to 1 MB. You can add more photos
                                    in another selection while slots remain.
                                </p>
                                {form.errors.landing_gallery_images && (
                                    <p className="text-sm text-destructive">
                                        {form.errors.landing_gallery_images}
                                    </p>
                                )}
                                {branding.landing_gallery_is_custom && (
                                    <label className="flex items-center gap-2 text-sm">
                                        <input
                                            type="checkbox"
                                            checked={
                                                form.data
                                                    .replace_landing_gallery
                                            }
                                            onChange={(event) => {
                                                form.setData(
                                                    'replace_landing_gallery',
                                                    event.target.checked,
                                                );
                                                if (event.target.checked)
                                                    form.setData(
                                                        'landing_gallery_remove',
                                                        [],
                                                    );
                                            }}
                                        />
                                        Replace the current gallery with
                                        selected photos
                                    </label>
                                )}
                                {form.errors['landing_gallery_images.0'] && (
                                    <p className="text-sm text-destructive">
                                        {
                                            form.errors[
                                                'landing_gallery_images.0'
                                            ]
                                        }
                                    </p>
                                )}
                                {form.errors.landing_gallery_remove && (
                                    <p className="text-sm text-destructive">
                                        {form.errors.landing_gallery_remove}
                                    </p>
                                )}
                            </div>
                        </section>

                        <section className="space-y-5 rounded-xl border bg-card p-5 md:p-6">
                            <div>
                                <h2 className="text-lg font-semibold">
                                    Portal theme
                                </h2>
                                <p className="mt-1 text-sm text-muted-foreground">
                                    Choose the global primary and accent colors
                                    used by shared portal components.
                                </p>
                            </div>
                            <div className="grid gap-5 sm:grid-cols-2">
                                {[
                                    ['primary_color', 'Primary color'],
                                    ['accent_color', 'Accent color'],
                                ].map(([key, label]) => (
                                    <div key={key} className="space-y-2">
                                        <Label htmlFor={key}>{label}</Label>
                                        <div className="flex items-center gap-3">
                                            <Input
                                                id={key}
                                                type="color"
                                                className="h-11 w-16 cursor-pointer p-1"
                                                value={
                                                    form.data[
                                                        key as
                                                            | 'primary_color'
                                                            | 'accent_color'
                                                    ]
                                                }
                                                onChange={(event) =>
                                                    form.setData(
                                                        key as
                                                            | 'primary_color'
                                                            | 'accent_color',
                                                        event.target.value,
                                                    )
                                                }
                                            />
                                            <Input
                                                aria-label={`${label} hex value`}
                                                value={
                                                    form.data[
                                                        key as
                                                            | 'primary_color'
                                                            | 'accent_color'
                                                    ]
                                                }
                                                onChange={(event) =>
                                                    form.setData(
                                                        key as
                                                            | 'primary_color'
                                                            | 'accent_color',
                                                        event.target.value,
                                                    )
                                                }
                                                pattern="^#[0-9A-Fa-f]{6}$"
                                            />
                                        </div>
                                        {form.errors[
                                            key as
                                                | 'primary_color'
                                                | 'accent_color'
                                        ] && (
                                            <p className="text-sm text-destructive">
                                                {
                                                    form.errors[
                                                        key as
                                                            | 'primary_color'
                                                            | 'accent_color'
                                                    ]
                                                }
                                            </p>
                                        )}
                                    </div>
                                ))}
                            </div>
                        </section>

                        <section className="space-y-5 rounded-xl border bg-card p-5 md:p-6">
                            <div>
                                <h2 className="text-lg font-semibold">
                                    Welcome page content
                                </h2>
                                <p className="mt-1 text-sm text-muted-foreground">
                                    Edit the public landing page text and school
                                    contact details.
                                </p>
                            </div>
                            <div className="space-y-2">
                                <Label htmlFor="welcome_heading">
                                    Main heading
                                </Label>
                                <Input
                                    id="welcome_heading"
                                    value={form.data.welcome_heading}
                                    onChange={(event) =>
                                        form.setData(
                                            'welcome_heading',
                                            event.target.value,
                                        )
                                    }
                                    maxLength={180}
                                />
                                {form.errors.welcome_heading && (
                                    <p className="text-sm text-destructive">
                                        {form.errors.welcome_heading}
                                    </p>
                                )}
                            </div>
                            <div className="space-y-2">
                                <Label htmlFor="welcome_message">
                                    Welcome message
                                </Label>
                                <Textarea
                                    id="welcome_message"
                                    rows={4}
                                    value={form.data.welcome_message}
                                    onChange={(event) =>
                                        form.setData(
                                            'welcome_message',
                                            event.target.value,
                                        )
                                    }
                                    maxLength={2000}
                                />
                                {form.errors.welcome_message && (
                                    <p className="text-sm text-destructive">
                                        {form.errors.welcome_message}
                                    </p>
                                )}
                            </div>
                            <div className="grid gap-5 sm:grid-cols-2">
                                <div className="space-y-2">
                                    <Label htmlFor="footer_text">
                                        Footer text
                                    </Label>
                                    <Input
                                        id="footer_text"
                                        value={form.data.footer_text}
                                        onChange={(event) =>
                                            form.setData(
                                                'footer_text',
                                                event.target.value,
                                            )
                                        }
                                        maxLength={255}
                                    />
                                    {form.errors.footer_text && (
                                        <p className="text-sm text-destructive">
                                            {form.errors.footer_text}
                                        </p>
                                    )}
                                </div>
                                <div className="space-y-2">
                                    <Label htmlFor="support_email">
                                        Support email
                                    </Label>
                                    <Input
                                        id="support_email"
                                        type="email"
                                        value={form.data.support_email}
                                        onChange={(event) =>
                                            form.setData(
                                                'support_email',
                                                event.target.value,
                                            )
                                        }
                                        maxLength={255}
                                    />
                                    {form.errors.support_email && (
                                        <p className="text-sm text-destructive">
                                            {form.errors.support_email}
                                        </p>
                                    )}
                                </div>
                            </div>
                        </section>

                        <section className="space-y-2 rounded-xl border bg-card p-5 md:p-6">
                            <Label htmlFor="reason">
                                Reason for change{' '}
                                <span className="text-muted-foreground">
                                    (optional)
                                </span>
                            </Label>
                            <Textarea
                                id="reason"
                                minLength={5}
                                rows={2}
                                value={form.data.reason}
                                onChange={(event) =>
                                    form.setData('reason', event.target.value)
                                }
                                maxLength={500}
                                placeholder="Optional: why are you changing system branding or public content?"
                            />
                            {form.errors.reason && (
                                <p className="text-sm text-destructive">
                                    {form.errors.reason}
                                </p>
                            )}
                        </section>
                        <div className="flex flex-wrap justify-between gap-3">
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setResetOpen(true)}
                                disabled={form.processing}
                            >
                                <RotateCcw className="mr-2 size-4" />
                                Set to default
                            </Button>
                            <Button type="submit" disabled={form.processing}>
                                <Save className="mr-2 size-4" />
                                {form.processing
                                    ? 'Saving...'
                                    : 'Save system branding'}
                            </Button>
                        </div>
                    </form>
                    <ConfirmDialog
                        open={resetOpen}
                        onOpenChange={setResetOpen}
                        title="Restore default branding and content?"
                        description="This will restore the default portal name, colors, welcome page, photos, footer, and remove uploaded branding images. The reason above is optional; the reset is still recorded in the audit history."
                        processing={form.processing}
                        onConfirm={() =>
                            form.put('/admin/branding/reset', {
                                preserveScroll: true,
                                onSuccess: () => {
                                    form.setData({
                                        site_name: 'Acadex',
                                        primary_color: '#1d4ed8',
                                        accent_color: '#0ea5e9',
                                        welcome_heading:
                                            'Your college. Your journey. One place.',
                                        welcome_message:
                                            'Stay connected to your college life. Find your subjects, view your grades, and keep up with what is happening at school.',
                                        footer_text: 'College student portal',
                                        support_email: '',
                                        logo: null,
                                        remove_logo: false,
                                        landing_hero_image: null,
                                        remove_landing_hero_image: false,
                                        landing_hero_position_x: 50,
                                        landing_hero_position_y: 50,
                                        landing_hero_zoom: 1,
                                        landing_gallery_images: [],
                                        landing_gallery_remove: [],
                                        replace_landing_gallery: false,
                                        reason: '',
                                    });
                                    setResetOpen(false);
                                },
                            })
                        }
                    />
                </main>
            </DashboardLayout>
        </>
    );
}
