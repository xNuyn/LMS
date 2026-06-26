import { Head, Link, router, useForm } from '@inertiajs/react';
import { ArrowLeft, ClipboardList, Send } from 'lucide-react';
import {
    LmsEmptyState,
    LmsStatusBadge,
    LmsTableShell,
} from '@/modules/lms/components/common';
import { Badge } from '@/shared/components/ui/badge';
import { Button } from '@/shared/components/ui/button';
import { Input } from '@/shared/components/ui/input';
import { Label } from '@/shared/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/shared/components/ui/select';
import {
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/shared/components/ui/table';
import { Textarea } from '@/shared/components/ui/textarea';
import { useDateFormatter } from '@/shared/hooks/use-date-formatter';
import { useTranslation } from '@/shared/hooks/use-translation';
import { dashboard as lmsDashboard } from '@/routes/lms';
import { show as classroomsShow } from '@/routes/lms/classrooms';
import {
    archive as assignmentsArchive,
    close as assignmentsClose,
    publish as assignmentsPublish,
    reopen as assignmentsReopen,
    store as assignmentsStore,
} from '@/routes/lms/classrooms/assignments';
import type {
    ClassroomAssignmentOptions,
    ClassroomAssignmentRow,
    ClassroomSummary,
} from '@/modules/lms/types';
import type { BreadcrumbItem } from '@/shared/types';
import type { FormEvent, ReactNode } from 'react';

type Props = {
    classroom: Pick<ClassroomSummary, 'id' | 'name' | 'code' | 'status'>;
    assignments: ClassroomAssignmentRow[];
    defaults: {
        title: string;
        description: string;
        source_type: string;
        source_id: string;
        source_version_id: string;
        due_at: string;
        max_score: string;
        pass_score: string;
    };
    options: ClassroomAssignmentOptions;
};

export default function ClassroomAssignments({
    assignments,
    classroom,
    defaults,
    options,
}: Props) {
    const { t } = useTranslation();
    const form = useForm(defaults);

    function createAssignment(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        form.post(assignmentsStore(classroom.id).url, {
            preserveScroll: true,
            onSuccess: () => form.reset(),
        });
    }

    return (
        <>
            <Head title={t('head', { name: classroom.name })} />
            <div className="flex flex-1 flex-col gap-5 p-4 md:p-6">
                <div className="flex flex-col gap-4 border-b pb-5 lg:flex-row lg:items-end lg:justify-between">
                    <div className="max-w-3xl space-y-2">
                        <div className="flex flex-wrap items-center gap-2">
                            <Badge variant="outline" className="rounded-md">
                                {t('badge')}
                            </Badge>
                            <LmsStatusBadge status={classroom.status} />
                        </div>
                        <h1 className="text-2xl font-semibold tracking-normal">
                            {t('title')}
                        </h1>
                        <p className="text-sm leading-6 text-muted-foreground">
                            {t('description')}
                        </p>
                    </div>
                    <Button asChild variant="outline">
                        <Link href={classroomsShow(classroom.id)}>
                            <ArrowLeft className="size-4" />
                            {t('actions.back')}
                        </Link>
                    </Button>
                </div>

                <section className="rounded-lg border bg-background p-4">
                    <div className="mb-4 flex items-center gap-2 font-medium">
                        <span className="flex size-8 items-center justify-center rounded-lg border bg-muted text-muted-foreground">
                            <ClipboardList className="size-4" />
                        </span>
                        {t('forms.create_title')}
                    </div>
                    <form
                        onSubmit={createAssignment}
                        className="grid gap-4 lg:grid-cols-2"
                    >
                        <Field
                            label={t('forms.title')}
                            error={form.errors.title}
                        >
                            <Input
                                value={form.data.title}
                                onChange={(event) =>
                                    form.setData('title', event.target.value)
                                }
                            />
                        </Field>
                        <Field
                            label={t('forms.due_at')}
                            error={form.errors.due_at}
                        >
                            <Input
                                type="datetime-local"
                                value={form.data.due_at}
                                onInput={(event) =>
                                    form.setData(
                                        'due_at',
                                        event.currentTarget.value,
                                    )
                                }
                                onChange={(event) =>
                                    form.setData('due_at', event.target.value)
                                }
                            />
                        </Field>
                        <Field
                            label={t('forms.source_type')}
                            error={form.errors.source_type}
                        >
                            <Select
                                value={form.data.source_type}
                                onValueChange={(value) => {
                                    if (value !== null) {
                                        form.setData('source_type', value);
                                    }
                                }}
                            >
                                <SelectTrigger>
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    {options.sourceTypes.map((source) => (
                                        <SelectItem
                                            key={source.value}
                                            value={source.value}
                                        >
                                            {source.label}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                        </Field>
                        {form.data.source_type === 'quiz' ? (
                            <Field
                                label={t('forms.quiz_version')}
                                error={form.errors.source_version_id}
                            >
                                <Select
                                    value={form.data.source_version_id}
                                    onValueChange={(value) => {
                                        const version =
                                            options.quizVersions.find(
                                                (item) => item.id === value,
                                            );

                                        form.setData({
                                            ...form.data,
                                            source_id: version?.quizId ?? '',
                                            source_version_id: value ?? '',
                                        });
                                    }}
                                >
                                    <SelectTrigger>
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {options.quizVersions.map((version) => (
                                            <SelectItem
                                                key={version.id}
                                                value={version.id}
                                            >
                                                {version.label}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </Field>
                        ) : null}
                        <Field
                            label={t('forms.max_score')}
                            error={form.errors.max_score}
                        >
                            <Input
                                type="number"
                                min="0"
                                value={form.data.max_score}
                                onChange={(event) =>
                                    form.setData(
                                        'max_score',
                                        event.target.value,
                                    )
                                }
                            />
                        </Field>
                        <Field
                            label={t('forms.pass_score')}
                            error={form.errors.pass_score}
                        >
                            <Input
                                type="number"
                                min="0"
                                value={form.data.pass_score}
                                onChange={(event) =>
                                    form.setData(
                                        'pass_score',
                                        event.target.value,
                                    )
                                }
                            />
                        </Field>
                        <Field
                            label={t('forms.description')}
                            error={form.errors.description}
                        >
                            <Textarea
                                value={form.data.description}
                                onChange={(event) =>
                                    form.setData(
                                        'description',
                                        event.target.value,
                                    )
                                }
                                className="min-h-24"
                            />
                        </Field>
                        <div className="flex items-end">
                            <Button type="submit" disabled={form.processing}>
                                <ClipboardList className="size-4" />
                                {t('actions.create')}
                            </Button>
                        </div>
                    </form>
                </section>

                {assignments.length === 0 ? (
                    <LmsEmptyState
                        title={t('empty.assignments')}
                        description={t('empty.assignments')}
                    />
                ) : (
                    <AssignmentTable
                        assignments={assignments}
                        classroom={classroom}
                        t={t}
                    />
                )}
            </div>
        </>
    );
}

function AssignmentTable({
    assignments,
    classroom,
    t,
}: {
    assignments: ClassroomAssignmentRow[];
    classroom: Props['classroom'];
    t: ReturnType<typeof useTranslation>['t'];
}) {
    const dates = useDateFormatter();

    return (
        <LmsTableShell>
            <TableHeader>
                <TableRow>
                    <TableHead>{t('table.assignment')}</TableHead>
                    <TableHead>{t('table.source')}</TableHead>
                    <TableHead>{t('table.due')}</TableHead>
                    <TableHead>{t('table.score')}</TableHead>
                    <TableHead>{t('table.status')}</TableHead>
                    <TableHead>{t('table.activity')}</TableHead>
                    <TableHead className="text-right">
                        {t('table.actions')}
                    </TableHead>
                </TableRow>
            </TableHeader>
            <TableBody>
                {assignments.map((assignment) => (
                    <TableRow key={assignment.id}>
                        <TableCell>
                            <div className="font-medium">
                                {assignment.title}
                            </div>
                            <div className="text-xs text-muted-foreground">
                                {assignment.description ?? t('values.empty')}
                            </div>
                        </TableCell>
                        <TableCell>{assignment.sourceType}</TableCell>
                        <TableCell>
                            {dates.dateTime(
                                assignment.dueAt,
                                t('values.empty'),
                            )}
                        </TableCell>
                        <TableCell>
                            {assignment.passScore ?? t('values.empty')} /{' '}
                            {assignment.maxScore ?? t('values.empty')}
                        </TableCell>
                        <TableCell>
                            <LmsStatusBadge status={assignment.status} />
                        </TableCell>
                        <TableCell>
                            {assignment.submissionsCount} /{' '}
                            {assignment.gradesCount}
                        </TableCell>
                        <TableCell>
                            <div className="flex flex-wrap justify-end gap-1">
                                {assignment.status === 'draft' ? (
                                    <ActionButton
                                        icon={<Send className="size-3" />}
                                        label={t('actions.publish')}
                                        onClick={() =>
                                            postTransition(
                                                assignmentsPublish,
                                                classroom.id,
                                                assignment.id,
                                            )
                                        }
                                    />
                                ) : null}
                                {assignment.status === 'published' ? (
                                    <ActionButton
                                        label={t('actions.close')}
                                        onClick={() =>
                                            postTransition(
                                                assignmentsClose,
                                                classroom.id,
                                                assignment.id,
                                            )
                                        }
                                    />
                                ) : null}
                                {assignment.status === 'closed' ? (
                                    <ActionButton
                                        label={t('actions.reopen')}
                                        onClick={() =>
                                            postTransition(
                                                assignmentsReopen,
                                                classroom.id,
                                                assignment.id,
                                            )
                                        }
                                    />
                                ) : null}
                                {assignment.status !== 'archived' ? (
                                    <ActionButton
                                        destructive
                                        label={t('actions.archive')}
                                        onClick={() =>
                                            postTransition(
                                                assignmentsArchive,
                                                classroom.id,
                                                assignment.id,
                                            )
                                        }
                                    />
                                ) : null}
                            </div>
                        </TableCell>
                    </TableRow>
                ))}
            </TableBody>
        </LmsTableShell>
    );
}

function postTransition(
    route: (args: [string, string]) => { url: string },
    classroomId: string,
    assignmentId: string,
) {
    router.post(
        route([classroomId, assignmentId]).url,
        {},
        { preserveScroll: true },
    );
}

function ActionButton({
    destructive = false,
    icon,
    label,
    onClick,
}: {
    destructive?: boolean;
    icon?: ReactNode;
    label: string;
    onClick: () => void;
}) {
    return (
        <Button
            type="button"
            size="sm"
            variant={destructive ? 'destructive' : 'outline'}
            onClick={onClick}
        >
            {icon}
            {label}
        </Button>
    );
}

function Field({
    children,
    error,
    label,
}: {
    children: ReactNode;
    error?: string;
    label: string;
}) {
    return (
        <div className="grid gap-2">
            <Label>{label}</Label>
            {children}
            {error ? <p className="text-xs text-destructive">{error}</p> : null}
        </div>
    );
}

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'LMS',
        href: lmsDashboard(),
    },
];

ClassroomAssignments.layout = {
    breadcrumbs,
};
