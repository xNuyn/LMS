import { Check, ChevronsUpDown, Loader2, X } from 'lucide-react';
import { useEffect, useMemo, useRef, useState } from 'react';
import { Button } from '@/shared/components/ui/button';
import {
    Command,
    CommandEmpty,
    CommandGroup,
    CommandInput,
    CommandItem,
    CommandList,
    CommandSeparator,
} from '@/shared/components/ui/command';
import {
    Popover,
    PopoverContent,
    PopoverTrigger,
} from '@/shared/components/ui/popover';
import { cn } from '@/shared/lib/utils';

export type AsyncOption = {
    value: string;
    label: string;
    description?: string | null;
};

type AsyncOptionComboboxProps = {
    value: string;
    onValueChange: (value: string) => void;
    initialOptions: AsyncOption[];
    loadOptions: (query: string) => Promise<AsyncOption[]>;
    placeholder: string;
    searchPlaceholder: string;
    emptyText: string;
    loadingText?: string;
    clearLabel: string;
    allowClear?: boolean;
    disabled?: boolean;
    invalid?: boolean;
    className?: string;
};

export function AsyncOptionCombobox({
    allowClear = false,
    className,
    clearLabel,
    disabled = false,
    emptyText,
    initialOptions,
    invalid = false,
    loadingText = 'Loading...',
    loadOptions,
    onValueChange,
    placeholder,
    searchPlaceholder,
    value,
}: AsyncOptionComboboxProps) {
    const [open, setOpen] = useState(false);
    const [query, setQuery] = useState('');
    const [options, setOptions] = useState<AsyncOption[]>(initialOptions);
    const [selectedFallback, setSelectedFallback] =
        useState<AsyncOption | null>(
            () =>
                initialOptions.find((option) => option.value === value) ?? null,
        );
    const [loading, setLoading] = useState(false);
    const requestSequence = useRef(0);

    const selectedOption = useMemo(() => {
        if (value === '') {
            return null;
        }

        return (
            initialOptions.find((option) => option.value === value) ??
            options.find((option) => option.value === value) ??
            (selectedFallback?.value === value ? selectedFallback : null)
        );
    }, [initialOptions, options, selectedFallback, value]);

    useEffect(() => {
        if (!open) {
            return;
        }

        const sequence = requestSequence.current + 1;
        requestSequence.current = sequence;

        const timeout = window.setTimeout(() => {
            setLoading(true);
            loadOptions(query)
                .then((nextOptions) => {
                    if (requestSequence.current === sequence) {
                        setOptions(
                            mergeSelectedOption(nextOptions, selectedOption),
                        );
                    }
                })
                .finally(() => {
                    if (requestSequence.current === sequence) {
                        setLoading(false);
                    }
                });
        }, 250);

        return () => window.clearTimeout(timeout);
    }, [loadOptions, open, query, selectedOption]);

    const currentLabel = useMemo(() => {
        if (value === '') {
            return placeholder;
        }

        return selectedOption?.label ?? placeholder;
    }, [placeholder, selectedOption, value]);

    function selectOption(option: AsyncOption) {
        setSelectedFallback(option);
        onValueChange(option.value);
        setOpen(false);
    }

    function clearSelection() {
        setSelectedFallback(null);
        onValueChange('');
        setOpen(false);
    }

    return (
        <Popover open={open} onOpenChange={setOpen}>
            <PopoverTrigger asChild>
                <Button
                    type="button"
                    variant="outline"
                    role="combobox"
                    aria-expanded={open}
                    aria-invalid={invalid}
                    disabled={disabled}
                    className={cn('w-full justify-between', className)}
                >
                    <span
                        className={cn(
                            'min-w-0 truncate text-left',
                            value === '' && 'text-muted-foreground',
                        )}
                    >
                        {currentLabel}
                    </span>
                    <span className="ml-2 flex shrink-0 items-center gap-1">
                        {allowClear && value !== '' ? (
                            <span
                                role="button"
                                aria-label={clearLabel}
                                className="rounded-full p-0.5 text-muted-foreground hover:bg-muted hover:text-foreground"
                                onClick={(event) => {
                                    event.preventDefault();
                                    event.stopPropagation();
                                    clearSelection();
                                }}
                                onPointerDown={(event) => {
                                    event.preventDefault();
                                    event.stopPropagation();
                                }}
                            >
                                <X className="size-3.5" />
                            </span>
                        ) : null}
                        <ChevronsUpDown className="size-4 opacity-50" />
                    </span>
                </Button>
            </PopoverTrigger>
            <PopoverContent
                align="start"
                className="w-[var(--anchor-width)] min-w-72 gap-0 overflow-hidden rounded-lg p-0"
            >
                <Command shouldFilter={false}>
                    <CommandInput
                        value={query}
                        onValueChange={setQuery}
                        placeholder={searchPlaceholder}
                    />
                    <CommandList>
                        {loading ? (
                            <div className="flex items-center gap-2 px-3 py-3 text-sm text-muted-foreground">
                                <Loader2 className="size-4 animate-spin" />
                                {loadingText}
                            </div>
                        ) : null}
                        {!loading && options.length === 0 ? (
                            <CommandEmpty>{emptyText}</CommandEmpty>
                        ) : null}
                        <CommandGroup>
                            {allowClear && value !== '' ? (
                                <>
                                    <CommandItem
                                        value="__clear"
                                        onSelect={clearSelection}
                                    >
                                        <X className="size-4" />
                                        {clearLabel}
                                    </CommandItem>
                                    <CommandSeparator />
                                </>
                            ) : null}
                            {options.map((option) => (
                                <CommandItem
                                    key={option.value}
                                    value={option.value}
                                    onSelect={() => selectOption(option)}
                                >
                                    <span className="min-w-0 flex-1">
                                        <span className="block truncate">
                                            {option.label}
                                        </span>
                                        {option.description ? (
                                            <span className="block truncate text-xs text-muted-foreground">
                                                {option.description}
                                            </span>
                                        ) : null}
                                    </span>
                                    <Check
                                        className={cn(
                                            'ml-auto',
                                            value === option.value
                                                ? 'opacity-100'
                                                : 'opacity-0',
                                        )}
                                    />
                                </CommandItem>
                            ))}
                        </CommandGroup>
                    </CommandList>
                </Command>
            </PopoverContent>
        </Popover>
    );
}

function mergeSelectedOption(
    options: AsyncOption[],
    selectedOption: AsyncOption | null,
) {
    if (
        selectedOption === null ||
        options.some((option) => option.value === selectedOption.value)
    ) {
        return options;
    }

    return [selectedOption, ...options];
}
