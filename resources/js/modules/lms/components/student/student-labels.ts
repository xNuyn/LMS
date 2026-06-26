type Translate = (key: string, options?: { fallback?: string }) => string;

type StudentLabelGroup =
    | 'activity_type'
    | 'assignment_source'
    | 'lesson_type'
    | 'position'
    | 'question_type'
    | 'quiz_type'
    | 'status';

export function studentLabel(
    t: Translate,
    group: StudentLabelGroup,
    value?: string | null,
): string {
    if (!value) {
        return '-';
    }

    return t(`common.lms.${group}.${value}`, {
        fallback: humanizeKey(value),
    });
}

function humanizeKey(value: string): string {
    return value
        .split(/[-_]/)
        .filter(Boolean)
        .map((part) => part.charAt(0).toUpperCase() + part.slice(1))
        .join(' ');
}
