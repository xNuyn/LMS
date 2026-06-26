type TranslationLeaf = string | number | boolean | null;
type TranslationValue = TranslationLeaf | TranslationTree | TranslationValue[];
type TranslationReplacements = Record<string, string | number | boolean | null>;

interface TranslationTree {
    [key: string]: TranslationValue;
}

type TranslateOptions = {
    fallback?: string;
    namespace?: string | null;
    replacements?: TranslationReplacements;
};

function translate(
    translations: TranslationTree,
    key: string,
    options: TranslateOptions = {},
): string {
    const namespacedKey =
        options.namespace && !hasTranslation(translations, key)
            ? `${options.namespace}.${key}`
            : key;
    const value = getTranslation(translations, namespacedKey);
    const fallback = options.fallback ?? key;

    if (typeof value !== 'string') {
        return interpolate(fallback, options.replacements);
    }

    return interpolate(value, options.replacements);
}

function hasTranslation(translations: TranslationTree, key: string): boolean {
    return getTranslation(translations, key) !== undefined;
}

function getTranslation(
    translations: TranslationTree,
    key: string,
): TranslationValue | undefined {
    return key
        .split('.')
        .reduce<TranslationValue | undefined>((currentValue, segment) => {
            if (!isTranslationTree(currentValue)) {
                return undefined;
            }

            return currentValue[segment];
        }, translations);
}

function interpolate(
    value: string,
    replacements: TranslationReplacements = {},
): string {
    return Object.entries(replacements)
        .sort(([left], [right]) => right.length - left.length)
        .reduce(
            (message, [key, replacement]) =>
                message.replaceAll(`:${key}`, String(replacement ?? '')),
            value,
        );
}

function isTranslationTree(
    value: TranslationValue | undefined,
): value is TranslationTree {
    return Boolean(value) && typeof value === 'object' && !Array.isArray(value);
}

export type { TranslationReplacements, TranslationTree };
export { translate };
