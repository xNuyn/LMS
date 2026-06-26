import { usePage } from '@inertiajs/react';
import { FileUp, Paperclip, Trash2, TriangleAlert } from 'lucide-react';
import { useCallback, useMemo, useRef, useState } from 'react';
import { Button } from '@/shared/components/ui/button';
import { cn } from '@/shared/lib/utils';

type FileValidationConfig = {
    maxFileSize: number;
    allowedExtensions: string[];
    allowedMimetypes: string[];
};

type ExistingFile = {
    downloadUrl?: string;
    id: string;
    name: string;
    size: number;
};

type FileUploadZoneProps = {
    disabled?: boolean;
    existingFiles?: ExistingFile[];
    files: File[];
    onErrorsChange?: (hasErrors: boolean) => void;
    onExistingFileRemove?: (fileId: string) => void;
    onFilesChange: (files: File[]) => void;
};

type FileError = {
    fileName: string;
    message: string;
};

const DEFAULT_FILE_VALIDATION_CONFIG = {
    maxFileSizeKb: 10240,
    allowedExtensions: ['pdf', 'docx'],
    allowedMimetypes: [
        'application/pdf',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    ],
};

function formatFileSize(bytes: number): string {
    if (bytes === 0) {
        return '0 B';
    }

    const units = ['B', 'KB', 'MB', 'GB'];
    const exponent = Math.min(
        Math.floor(Math.log(bytes) / Math.log(1024)),
        units.length - 1,
    );
    const size = bytes / Math.pow(1024, exponent);

    return `${size.toFixed(exponent === 0 ? 0 : 1)} ${units[exponent]}`;
}

function getFileExtension(fileName: string): string {
    const parts = fileName.split('.');

    return parts.length > 1 ? (parts.pop()?.toLowerCase() ?? '') : '';
}

function validateFile(file: File, config: FileValidationConfig): string | null {
    const extension = getFileExtension(file.name);

    if (!config.allowedExtensions.includes(extension)) {
        return `"${file.name}" has an unsupported format. Only ${config.allowedExtensions.map((e) => e.toUpperCase()).join(' and ')} files are allowed.`;
    }

    if (file.type && !config.allowedMimetypes.includes(file.type)) {
        return `"${file.name}" has an invalid file type (${file.type}). Only ${config.allowedExtensions.map((e) => e.toUpperCase()).join(' and ')} files are allowed.`;
    }

    if (file.size > config.maxFileSize) {
        return `"${file.name}" exceeds the ${formatFileSize(config.maxFileSize)} size limit (${formatFileSize(file.size)}).`;
    }

    return null;
}

export function FileUploadZone({
    disabled = false,
    existingFiles = [],
    files,
    onErrorsChange,
    onExistingFileRemove,
    onFilesChange,
}: FileUploadZoneProps) {
    const inputRef = useRef<HTMLInputElement>(null);
    const [errors, setErrors] = useState<FileError[]>([]);
    const [isDragOver, setIsDragOver] = useState(false);

    const { lmsConfig } = usePage().props as any;
    const config = lmsConfig?.assignments || DEFAULT_FILE_VALIDATION_CONFIG;

    const validationConfig: FileValidationConfig = useMemo(
        () => ({
            maxFileSize: config.maxFileSizeKb * 1024,
            allowedExtensions: config.allowedExtensions,
            allowedMimetypes: config.allowedMimetypes,
        }),
        [
            config.allowedExtensions,
            config.allowedMimetypes,
            config.maxFileSizeKb,
        ],
    );

    const acceptString = config.allowedExtensions
        .map((ext: string) => `.${ext}`)
        .join(',');

    const addFiles = useCallback(
        (incoming: FileList | File[]) => {
            const newFiles: File[] = [];
            const newErrors: FileError[] = [];

            for (const file of Array.from(incoming)) {
                const error = validateFile(file, validationConfig);

                if (error) {
                    newErrors.push({ fileName: file.name, message: error });
                } else {
                    const isDuplicate = files.some(
                        (existing) =>
                            existing.name === file.name &&
                            existing.size === file.size,
                    );

                    if (!isDuplicate) {
                        newFiles.push(file);
                    }
                }
            }

            setErrors(newErrors);
            onErrorsChange?.(newErrors.length > 0);

            if (newFiles.length > 0) {
                onFilesChange([...files, ...newFiles]);
            }
        },
        [files, onErrorsChange, onFilesChange, validationConfig],
    );

    const removeFile = useCallback(
        (index: number) => {
            const updated = files.filter((_, i) => i !== index);
            onFilesChange(updated);
            setErrors([]);
            onErrorsChange?.(false);
        },
        [files, onFilesChange, onErrorsChange],
    );

    const handleDrop = useCallback(
        (event: React.DragEvent) => {
            event.preventDefault();
            setIsDragOver(false);

            if (disabled) {
                return;
            }

            addFiles(event.dataTransfer.files);
        },
        [addFiles, disabled],
    );

    const handleDragOver = useCallback(
        (event: React.DragEvent) => {
            event.preventDefault();

            if (!disabled) {
                setIsDragOver(true);
            }
        },
        [disabled],
    );

    const handleDragLeave = useCallback(() => {
        setIsDragOver(false);
    }, []);

    const handleInputChange = useCallback(
        (event: React.ChangeEvent<HTMLInputElement>) => {
            if (event.target.files) {
                addFiles(event.target.files);
            }

            if (inputRef.current) {
                inputRef.current.value = '';
            }
        },
        [addFiles],
    );

    const hasErrors = errors.length > 0;
    const hasFiles = files.length > 0 || existingFiles.length > 0;

    return (
        <div className="space-y-3">
            <div
                className={cn(
                    'relative flex flex-col items-center justify-center gap-2 rounded-2xl border-2 border-dashed px-4 py-6 text-center transition-colors',
                    isDragOver && !disabled
                        ? 'border-[var(--student-learning)] bg-[var(--student-learning)]/5'
                        : 'border-muted-foreground/25 hover:border-muted-foreground/40',
                    disabled && 'pointer-events-none opacity-50',
                )}
                onDragLeave={handleDragLeave}
                onDragOver={handleDragOver}
                onDrop={handleDrop}
            >
                <FileUp className="size-8 text-muted-foreground/60" />
                <div className="text-sm text-muted-foreground">
                    <button
                        className="font-medium text-[var(--student-learning)] underline-offset-2 hover:underline focus:outline-none"
                        disabled={disabled}
                        onClick={() => inputRef.current?.click()}
                        type="button"
                    >
                        Choose files
                    </button>{' '}
                    or drag & drop here
                </div>
                <p className="text-xs text-muted-foreground/70">
                    {validationConfig.allowedExtensions
                        .map((e) => e.toUpperCase())
                        .join(', ')}{' '}
                    — max {formatFileSize(validationConfig.maxFileSize)} per
                    file
                </p>
                <input
                    ref={inputRef}
                    accept={acceptString}
                    className="hidden"
                    disabled={disabled}
                    multiple
                    onChange={handleInputChange}
                    type="file"
                />
            </div>

            {hasErrors ? (
                <div className="space-y-1.5">
                    {errors.map((error, index) => (
                        <div
                            className="flex items-start gap-2 rounded-xl border border-destructive/30 bg-destructive/5 px-3 py-2 text-sm text-destructive"
                            key={index}
                        >
                            <TriangleAlert className="mt-0.5 size-4 shrink-0" />
                            <span>{error.message}</span>
                        </div>
                    ))}
                </div>
            ) : null}

            {hasFiles ? (
                <ul className="space-y-2">
                    {existingFiles.map((file) => (
                        <li
                            className="flex items-center gap-3 rounded-xl border bg-muted/30 px-3 py-2.5"
                            key={`existing-${file.id}`}
                        >
                            <Paperclip className="size-4 shrink-0 text-muted-foreground" />
                            <div className="min-w-0 flex-1">
                                {file.downloadUrl ? (
                                    <a
                                        className="block truncate text-sm font-medium underline-offset-2 hover:underline focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                                        href={file.downloadUrl}
                                    >
                                        {file.name}
                                    </a>
                                ) : (
                                    <p className="truncate text-sm font-medium">
                                        {file.name}
                                    </p>
                                )}
                                <p className="text-xs text-muted-foreground">
                                    {formatFileSize(file.size)} — uploaded
                                </p>
                            </div>
                            {!disabled && onExistingFileRemove ? (
                                <Button
                                    className="size-7 text-muted-foreground hover:text-destructive"
                                    onClick={() =>
                                        onExistingFileRemove(file.id)
                                    }
                                    size="icon"
                                    type="button"
                                    variant="ghost"
                                >
                                    <Trash2 className="size-4" />
                                </Button>
                            ) : null}
                        </li>
                    ))}

                    {files.map((file, index) => (
                        <li
                            className="flex items-center gap-3 rounded-xl border bg-muted/30 px-3 py-2.5"
                            key={`new-${file.name}-${file.size}`}
                        >
                            <Paperclip className="size-4 shrink-0 text-muted-foreground" />
                            <div className="min-w-0 flex-1">
                                <p className="truncate text-sm font-medium">
                                    {file.name}
                                </p>
                                <p className="text-xs text-muted-foreground">
                                    {formatFileSize(file.size)}
                                </p>
                            </div>
                            {!disabled ? (
                                <Button
                                    className="size-7 text-muted-foreground hover:text-destructive"
                                    onClick={() => removeFile(index)}
                                    size="icon"
                                    type="button"
                                    variant="ghost"
                                >
                                    <Trash2 className="size-4" />
                                </Button>
                            ) : null}
                        </li>
                    ))}
                </ul>
            ) : null}
        </div>
    );
}

export { type ExistingFile };
