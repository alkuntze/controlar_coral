import { usePage } from '@inertiajs/react';
import { CircleAlert, CircleCheck } from 'lucide-react';

/** Mensagens de sucesso/erro enviadas pelo backend com ->with('sucesso'|'erro', ...). */
export default function FlashMessages() {
    const { flash } = usePage().props;

    if (!flash?.sucesso && !flash?.erro) {
        return null;
    }

    return (
        <div className="px-4 pt-4">
            {flash.sucesso && (
                <div className="flex items-center gap-2 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800 dark:border-green-900 dark:bg-green-950 dark:text-green-200">
                    <CircleCheck className="size-4 shrink-0" />
                    {flash.sucesso}
                </div>
            )}
            {flash.erro && (
                <div className="flex items-center gap-2 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800 dark:border-red-900 dark:bg-red-950 dark:text-red-200">
                    <CircleAlert className="size-4 shrink-0" />
                    {flash.erro}
                </div>
            )}
        </div>
    );
}
