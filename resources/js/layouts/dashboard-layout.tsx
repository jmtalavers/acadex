import type { ReactNode } from 'react';
import { router } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import { Button } from '@/components/ui/button';

export default function DashboardLayout({ children }: { children: ReactNode }) {
    return (
        <div className="mx-auto w-full max-w-7xl space-y-7 p-5 md:p-8">
            <div className="flex justify-start">
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    aria-label="Go back"
                    onClick={() => {
                        if (window.history.length > 1) {
                            window.history.back();
                        } else {
                            router.visit('/dashboard');
                        }
                    }}
                >
                    <ArrowLeft className="size-4" />
                    Back
                </Button>
            </div>
            {children}
        </div>
    );
}
