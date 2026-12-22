import { Sparkles } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogHeader,
    DialogTitle,
    DialogDescription,
    DialogFooter,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { Textarea } from '@/components/ui/textarea';

const base = '/dashboard/products/images/';
type Generation = {
    id: string;
    status: 'pending' | 'processing' | 'completed' | 'failed';
    error?: string;
};
async function request(path: string, method = 'GET', prompt?: string) {
    const csrf = document.cookie
        .split('; ')
        .find((c) => c.startsWith('XSRF-TOKEN='))
        ?.slice('XSRF-TOKEN='.length);
    const response = await fetch(base + path, {
        method,
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-XSRF-TOKEN': decodeURIComponent(csrf ?? ''),
        },
        body: prompt ? JSON.stringify({ prompt }) : undefined,
    });
    if (!response.ok) {
        const messages: Record<number, string> = {
            401: 'Sign in again.',
            403: 'Only the configured local owner can generate images.',
            404: 'Preview no longer available.',
            409: 'A generation is already running. Wait for it to finish.',
            419: 'Session expired. Refresh the page.',
            429: 'Too many requests. Wait a minute before trying again.',
        };
        throw new Error(
            messages[response.status] ??
                'Unable to complete the image request.',
        );
    }
    return response;
}
function discard(id: string) {
    void request(id, 'DELETE').catch(() => {
        /* Scheduled expiry removes abandoned previews. */
    });
}
export default function GenerateProductImage({
    disabled,
    onAdd,
}: {
    disabled: boolean;
    onAdd: (file: File) => boolean;
}) {
    const trigger = useRef<HTMLButtonElement>(null);
    const sequence = useRef(0);
    const [open, setOpen] = useState(false);
    const [prompt, setPrompt] = useState('');
    const [busy, setBusy] = useState(false);
    const [preview, setPreview] = useState('');
    const [error, setError] = useState('');
    const current = useRef('');
    function fromDetails() {
        const form = trigger.current?.form;
        if (!form) return;
        const data = new FormData(form);
        const description = ['name', 'description']
            .map((k) => {
                const value = data.get(k);
                return typeof value === 'string' ? value.trim() : '';
            })
            .filter(Boolean)
            .join('. ');
        setPrompt(
            description
                ? 'Realistic square ecommerce product photo of ' +
                      description +
                      '. Clean neutral background, soft studio lighting, no added text or watermarks.'
                : '',
        );
    }
    function clear() {
        sequence.current++;
        if (current.current) discard(current.current);
        current.current = '';
        setPreview('');
        setBusy(false);
        setError('');
    }
    useEffect(
        () => () => {
            sequence.current++;
            if (current.current) discard(current.current);
        },
        [],
    );
    function changeOpen(next: boolean) {
        clear();
        if (next) fromDetails();
        setOpen(next);
    }
    async function generate() {
        clear();
        const run = sequence.current;
        setBusy(true);
        try {
            let job: Generation = await (
                await request('generate', 'POST', prompt.trim())
            ).json();
            if (run !== sequence.current) {
                discard(job.id);
                return;
            }
            current.current = job.id;
            const started = Date.now();
            while (job.status === 'pending' || job.status === 'processing') {
                await new Promise((resolve) => setTimeout(resolve, 3000));
                if (sequence.current !== run) return;
                if (
                    Date.now() - started > 660000 ||
                    (job.status === 'pending' && Date.now() - started > 60000)
                )
                    throw new Error(
                        'Image worker unavailable or timed out. Check the product-images queue.',
                    );
                job = await (await request(job.id)).json();
                if (run !== sequence.current) return;
            }
            if (job.status !== 'completed')
                throw new Error(job.error || 'No image generated.');
            setPreview(job.id);
        } catch (e) {
            if (run === sequence.current)
                setError(
                    e instanceof Error
                        ? e.message
                        : 'Unable to generate image.',
                );
        } finally {
            if (run === sequence.current) setBusy(false);
        }
    }
    async function add() {
        const run = sequence.current;
        setBusy(true);
        try {
            const blob = await (await request(preview + '/preview')).blob();
            if (run !== sequence.current) return;
            if (blob.type !== 'image/jpeg') throw new Error();
            if (
                onAdd(
                    new File([blob], 'product-' + preview + '.jpg', {
                        type: blob.type,
                    }),
                )
            )
                changeOpen(false);
            else
                setError(
                    'This image exceeds the remaining gallery upload limit. Save the other images first.',
                );
        } catch {
            if (run === sequence.current)
                setError('Unable to load preview. Try again.');
        } finally {
            if (run === sequence.current) setBusy(false);
        }
    }
    return (
        <Dialog open={open} onOpenChange={changeOpen}>
            <DialogTrigger asChild>
                <Button
                    ref={trigger}
                    type="button"
                    variant="outline"
                    disabled={disabled}
                >
                    <Sparkles />
                    Generate image
                </Button>
            </DialogTrigger>
            <DialogContent className="max-h-[90dvh] overflow-y-auto sm:max-w-xl">
                <DialogHeader>
                    <DialogTitle>Generate product image</DialogTitle>
                    <DialogDescription>
                        Send this prompt to your local Codex CLI. Each
                        generation uses your ChatGPT allowance and may use
                        available credits. Closing this dialog discards the
                        preview, but a running request can still use credits.
                    </DialogDescription>
                </DialogHeader>
                <div className="flex items-center justify-between">
                    <Label htmlFor="image-prompt">Prompt</Label>
                    <Button
                        type="button"
                        size="sm"
                        variant="ghost"
                        disabled={busy}
                        onClick={fromDetails}
                    >
                        Use product details
                    </Button>
                </div>
                <Textarea
                    id="image-prompt"
                    rows={5}
                    value={prompt}
                    disabled={busy}
                    onChange={(e) => setPrompt(e.target.value)}
                    maxLength={12000}
                    placeholder="Describe the product, lighting and background…"
                />
                {preview && (
                    <img
                        className="mx-auto aspect-square max-h-72 rounded-lg object-contain"
                        alt="Generated product preview"
                        src={base + preview + '/preview'}
                    />
                )}
                {busy && (
                    <p
                        role="status"
                        className="flex items-center gap-2 text-sm"
                    >
                        <Spinner />
                        {preview
                            ? 'Adding image…'
                            : 'Generating image… This may take a few minutes.'}
                    </p>
                )}
                <InputError message={error} />
                <DialogFooter>
                    <Button
                        type="button"
                        variant="outline"
                        onClick={() => changeOpen(false)}
                    >
                        Cancel
                    </Button>
                    <Button
                        type="button"
                        disabled={busy || !prompt.trim()}
                        variant={preview ? 'secondary' : 'default'}
                        onClick={generate}
                    >
                        {preview ? 'Regenerate' : 'Generate'}
                    </Button>
                    {preview && (
                        <Button type="button" disabled={busy} onClick={add}>
                            Add to gallery
                        </Button>
                    )}
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}
