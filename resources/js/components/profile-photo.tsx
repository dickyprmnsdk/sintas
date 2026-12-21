import { router } from '@inertiajs/react';
import { Camera, Trash2 } from 'lucide-react';
import { useRef, useState } from 'react';
import ProfilePhotoController from '@/actions/App/Http/Controllers/Settings/ProfilePhotoController';
import InputError from '@/components/input-error';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { Button } from '@/components/ui/button';
import { useInitials } from '@/hooks/use-initials';
import { useTranslation } from '@/hooks/use-translation';
import type { User } from '@/types';

/**
 * The user's photo with upload and remove. Without an upload the photo from
 * SIAKAD Cloud is shown, when the campus provides one.
 */
export function ProfilePhoto({
    user,
    hasUpload,
    hasSiakadPhoto,
}: {
    user: User;
    hasUpload: boolean;
    hasSiakadPhoto: boolean;
}) {
    const { t } = useTranslation();
    const getInitials = useInitials();
    const input = useRef<HTMLInputElement>(null);
    const [error, setError] = useState<string | undefined>();
    const [processing, setProcessing] = useState(false);

    const upload = (file: File): void => {
        setError(undefined);
        router.post(
            ProfilePhotoController.update.url(),
            { photo: file },
            {
                forceFormData: true,
                preserveScroll: true,
                onStart: () => setProcessing(true),
                onFinish: () => {
                    setProcessing(false);

                    if (input.current) {
                        input.current.value = '';
                    }
                },
                onError: (errors) => setError(errors.photo),
            },
        );
    };

    const remove = (): void => {
        router.delete(ProfilePhotoController.destroy.url(), {
            preserveScroll: true,
            onStart: () => setProcessing(true),
            onFinish: () => setProcessing(false),
        });
    };

    const source = hasUpload
        ? t('settings.photo.sourceUpload')
        : hasSiakadPhoto
          ? t('settings.photo.sourceSiakad')
          : t('settings.photo.sourceNone');

    return (
        <div className="flex flex-col gap-4 sm:flex-row sm:items-center">
            <button
                type="button"
                disabled={processing}
                onClick={() => input.current?.click()}
                aria-label={t('settings.photo.change')}
                title={t('settings.photo.change')}
                className="group relative size-20 shrink-0 cursor-pointer rounded-full focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:outline-none disabled:cursor-wait"
            >
                <Avatar className="size-20 overflow-hidden rounded-full border">
                    <AvatarImage
                        src={user.avatar}
                        alt={user.name}
                        className="object-cover"
                    />
                    <AvatarFallback className="rounded-full bg-primary/10 text-xl font-semibold text-primary">
                        {getInitials(user.name)}
                    </AvatarFallback>
                </Avatar>
                <span className="absolute inset-0 flex items-center justify-center rounded-full bg-black/45 text-white opacity-0 transition group-hover:opacity-100 group-focus-visible:opacity-100">
                    <Camera className="size-6" />
                </span>
                <span className="absolute right-0 bottom-0 flex size-7 items-center justify-center rounded-full border-2 border-background bg-primary text-primary-foreground shadow-sm">
                    <Camera className="size-3.5" />
                </span>
            </button>

            <div className="grid gap-2">
                <div className="grid gap-0.5">
                    <p className="text-sm font-medium">
                        {t('settings.photo.title')}
                    </p>
                    <p className="text-xs text-muted-foreground">{source}</p>
                    <p className="text-xs text-muted-foreground">
                        {t('settings.photo.clickHint')}
                    </p>
                </div>

                <div className="flex flex-wrap gap-2">
                    <input
                        ref={input}
                        type="file"
                        accept="image/jpeg,image/png,image/webp"
                        className="hidden"
                        onChange={(event) => {
                            const file = event.target.files?.[0];

                            if (file) {
                                upload(file);
                            }
                        }}
                    />
                    {hasUpload && (
                        <Button
                            type="button"
                            size="sm"
                            variant="outline"
                            disabled={processing}
                            onClick={remove}
                        >
                            <Trash2 />
                            {t('settings.photo.remove')}
                        </Button>
                    )}
                </div>

                <p className="text-xs text-muted-foreground">
                    {t('settings.photo.hint')}
                </p>
                <InputError message={error} />
            </div>
        </div>
    );
}
