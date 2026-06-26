import { usePage } from '@inertiajs/react';
import { useMemo } from 'react';

import { translate } from '@/shared/lib/translation';

import type {
    TranslationReplacements,
    TranslationTree,
} from '@/shared/lib/translation';

type TranslationHookOptions = {
    namespace?: string | null;
};

type TranslationOptions = {
    fallback?: string;
    replacements?: TranslationReplacements;
};

function useTranslation(options: TranslationHookOptions = {}) {
    const { locale, supportedLocales, translationNamespace, translations } =
        usePage().props;
    const namespace = options.namespace ?? translationNamespace;
    const translationTree = translations as TranslationTree;

    const t = useMemo(
        () =>
            (
                key: string,
                replacementsOrOptions?:
                    | TranslationReplacements
                    | TranslationOptions,
                fallback?: string,
            ): string => {
                const translationOptions = normalizeTranslationOptions(
                    replacementsOrOptions,
                    fallback,
                );

                return translate(translationTree, key, {
                    ...translationOptions,
                    namespace,
                });
            },
        [namespace, translationTree],
    );

    return {
        locale,
        namespace,
        supportedLocales,
        t,
        translations: translationTree,
    };
}

function normalizeTranslationOptions(
    replacementsOrOptions?: TranslationReplacements | TranslationOptions,
    fallback?: string,
): TranslationOptions {
    if (isTranslationOptions(replacementsOrOptions)) {
        return replacementsOrOptions;
    }

    return {
        fallback,
        replacements: replacementsOrOptions,
    };
}

function isTranslationOptions(
    value: TranslationReplacements | TranslationOptions | undefined,
): value is TranslationOptions {
    return (
        typeof value === 'object' &&
        value !== null &&
        ('fallback' in value || 'replacements' in value)
    );
}

export { useTranslation };
