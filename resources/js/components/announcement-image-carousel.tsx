import { ChevronLeft, ChevronRight } from 'lucide-react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';

export type AnnouncementImage = { id: number; url: string; alt: string };

export default function AnnouncementImageCarousel({
    images,
}: {
    images: AnnouncementImage[];
}) {
    const [active, setActive] = useState(0);
    if (images.length === 0) return null;
    const current = images[active];

    return (
        <div
            className="mt-5 overflow-hidden rounded-xl border bg-slate-50"
            aria-label="Announcement photos"
        >
            <div className="relative flex min-h-56 items-center justify-center sm:min-h-80">
                <img
                    src={current.url}
                    alt={current.alt}
                    className="max-h-[28rem] w-full object-contain"
                />
                {images.length > 1 && (
                    <>
                        <Button
                            type="button"
                            size="icon"
                            variant="secondary"
                            className="absolute left-3 rounded-full shadow"
                            aria-label="Previous photo"
                            onClick={() =>
                                setActive(
                                    (active - 1 + images.length) %
                                        images.length,
                                )
                            }
                        >
                            <ChevronLeft className="size-5" />
                        </Button>
                        <Button
                            type="button"
                            size="icon"
                            variant="secondary"
                            className="absolute right-3 rounded-full shadow"
                            aria-label="Next photo"
                            onClick={() =>
                                setActive((active + 1) % images.length)
                            }
                        >
                            <ChevronRight className="size-5" />
                        </Button>
                        <span className="absolute right-3 bottom-3 rounded-full bg-slate-900/75 px-2.5 py-1 text-xs text-white">
                            {active + 1} / {images.length}
                        </span>
                    </>
                )}
            </div>
            {images.length > 1 && (
                <div
                    className="flex items-center justify-center gap-1.5 border-t bg-white p-2"
                    aria-label="Choose a photo"
                >
                    {images.map((image, index) => (
                        <button
                            key={image.id}
                            type="button"
                            aria-label={`Show photo ${index + 1}`}
                            aria-current={active === index}
                            onClick={() => setActive(index)}
                            className={`size-2.5 rounded-full ${active === index ? 'bg-blue-700' : 'bg-slate-300'}`}
                        />
                    ))}
                </div>
            )}
        </div>
    );
}
