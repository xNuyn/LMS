import { Head, router, useForm } from '@inertiajs/react';
import {
    Bell,
    CheckCircle2,
    ClipboardCheck,
    MessageSquareText,
} from 'lucide-react';
import { Button } from '@/shared/components/ui/button';
import { Input } from '@/shared/components/ui/input';
import { Label } from '@/shared/components/ui/label';
import { Textarea } from '@/shared/components/ui/textarea';
import { useTranslation } from '@/shared/hooks/use-translation';
import { resolve as resolveAlert } from '@/routes/lms/engagement/alerts';
import { store as storeCheckin } from '@/routes/lms/engagement/checkins';
import { store as storeReminder } from '@/routes/lms/engagement/reminders';
import { store as storeTemplate } from '@/routes/lms/engagement/templates';
import type { FormEvent } from 'react';

type ClassroomOption = { id: string; name: string };
type SummaryRow = {
    id: string;
    learnerId: string;
    learnerName: string | null;
    participationScore: string | number | null;
    riskLevel: string;
    lessonsCompletedCount: number;
    assignmentsSubmittedCount: number;
    feedbackUnreadCount: number;
};
type CheckinRow = {
    id: string;
    title: string;
    status: string;
    responsesCount: number;
};
type AlertRow = {
    id: string;
    learnerName: string | null;
    riskLevel: string;
    reason: string | null;
};
type ReminderRow = {
    id: string;
    title: string;
    status: string;
    scheduledAt: string | null;
};
type TemplateRow = {
    id: string;
    title: string;
    category: string | null;
    bodyMd: string;
};

type Props = {
    classrooms: ClassroomOption[];
    summaries: SummaryRow[];
    checkins: CheckinRow[];
    alerts: AlertRow[];
    reminders: ReminderRow[];
    templates: TemplateRow[];
};

export default function EngagementIndex({
    alerts,
    checkins,
    classrooms,
    reminders,
    summaries,
    templates,
}: Props) {
    const { t } = useTranslation();
    const firstClassroomId = classrooms[0]?.id ?? '';
    const checkinForm = useForm({
        classroom_id: firstClassroomId,
        title: '',
        checkin_type: 'pulse',
        questions_json: '[{"key":"mood","label":"How are you?"}]',
        status: 'open',
    });
    const reminderForm = useForm({
        classroom_id: firstClassroomId,
        user_id: summaries[0]?.learnerId ?? '',
        reminder_type: 'follow_up',
        title: '',
        message: '',
    });
    const templateForm = useForm({
        title: '',
        body_md: '',
        category: 'feedback',
    });

    function createCheckin(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        checkinForm.transform((data) => ({
            ...data,
            questions_json: JSON.parse(data.questions_json),
        }));
        checkinForm.post(storeCheckin().url, { preserveScroll: true });
    }

    function createReminder(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        reminderForm.post(storeReminder().url, { preserveScroll: true });
    }

    function createTemplate(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        templateForm.post(storeTemplate().url, { preserveScroll: true });
    }

    return (
        <>
            <Head title={t('head')} />
            <div className="flex flex-1 flex-col gap-5 p-4 md:p-6">
                <div className="border-b pb-5">
                    <h1 className="text-2xl font-semibold tracking-normal">
                        {t('title')}
                    </h1>
                    <p className="mt-2 text-sm text-muted-foreground">
                        {t('description')}
                    </p>
                </div>

                <div className="grid gap-4 xl:grid-cols-3">
                    <FormPanel
                        icon={<ClipboardCheck className="size-4" />}
                        title={t('checkins.create')}
                        onSubmit={createCheckin}
                    >
                        <Field label={t('forms.classroom')}>
                            <Input
                                value={checkinForm.data.classroom_id}
                                onChange={(event) =>
                                    checkinForm.setData(
                                        'classroom_id',
                                        event.target.value,
                                    )
                                }
                            />
                        </Field>
                        <Field label={t('forms.title')}>
                            <Input
                                value={checkinForm.data.title}
                                onChange={(event) =>
                                    checkinForm.setData(
                                        'title',
                                        event.target.value,
                                    )
                                }
                            />
                        </Field>
                        <Field label={t('forms.questions')}>
                            <Textarea
                                value={checkinForm.data.questions_json}
                                onChange={(event) =>
                                    checkinForm.setData(
                                        'questions_json',
                                        event.target.value,
                                    )
                                }
                            />
                        </Field>
                    </FormPanel>
                    <FormPanel
                        icon={<Bell className="size-4" />}
                        title={t('reminders.create')}
                        onSubmit={createReminder}
                    >
                        <Field label={t('forms.learner')}>
                            <Input
                                value={reminderForm.data.user_id}
                                onChange={(event) =>
                                    reminderForm.setData(
                                        'user_id',
                                        event.target.value,
                                    )
                                }
                            />
                        </Field>
                        <Field label={t('forms.title')}>
                            <Input
                                value={reminderForm.data.title}
                                onChange={(event) =>
                                    reminderForm.setData(
                                        'title',
                                        event.target.value,
                                    )
                                }
                            />
                        </Field>
                        <Field label={t('forms.message')}>
                            <Textarea
                                value={reminderForm.data.message}
                                onChange={(event) =>
                                    reminderForm.setData(
                                        'message',
                                        event.target.value,
                                    )
                                }
                            />
                        </Field>
                    </FormPanel>
                    <FormPanel
                        icon={<MessageSquareText className="size-4" />}
                        title={t('templates.create')}
                        onSubmit={createTemplate}
                    >
                        <Field label={t('forms.title')}>
                            <Input
                                value={templateForm.data.title}
                                onChange={(event) =>
                                    templateForm.setData(
                                        'title',
                                        event.target.value,
                                    )
                                }
                            />
                        </Field>
                        <Field label={t('forms.message')}>
                            <Textarea
                                value={templateForm.data.body_md}
                                onChange={(event) =>
                                    templateForm.setData(
                                        'body_md',
                                        event.target.value,
                                    )
                                }
                            />
                        </Field>
                    </FormPanel>
                </div>

                <div className="grid gap-4 xl:grid-cols-[1fr_22rem]">
                    <Panel title={t('summaries.title')}>
                        <div className="grid gap-2">
                            {summaries.map((summary) => (
                                <div
                                    key={summary.id}
                                    className="grid gap-2 rounded-md border p-3 md:grid-cols-[1fr_8rem_8rem]"
                                >
                                    <div>
                                        <div className="font-medium">
                                            {summary.learnerName}
                                        </div>
                                        <div className="text-xs text-muted-foreground">
                                            {t('summaries.activity', {
                                                lessons:
                                                    summary.lessonsCompletedCount,
                                                assignments:
                                                    summary.assignmentsSubmittedCount,
                                            })}
                                        </div>
                                    </div>
                                    <div>{summary.participationScore}</div>
                                    <div>{summary.riskLevel}</div>
                                </div>
                            ))}
                        </div>
                    </Panel>
                    <Panel title={t('alerts.title')}>
                        <div className="space-y-2">
                            {alerts.map((alert) => (
                                <div
                                    key={alert.id}
                                    className="rounded-md border p-3 text-sm"
                                >
                                    <div className="font-medium">
                                        {alert.learnerName}
                                    </div>
                                    <div className="text-muted-foreground">
                                        {alert.reason}
                                    </div>
                                    <Button
                                        className="mt-3"
                                        size="sm"
                                        variant="outline"
                                        onClick={() =>
                                            router.post(
                                                resolveAlert(alert.id).url,
                                                {},
                                                { preserveScroll: true },
                                            )
                                        }
                                    >
                                        <CheckCircle2 className="size-4" />
                                        {t('alerts.resolve')}
                                    </Button>
                                </div>
                            ))}
                        </div>
                    </Panel>
                </div>

                <div className="grid gap-4 xl:grid-cols-3">
                    <ListPanel title={t('checkins.title')} rows={checkins} />
                    <ListPanel title={t('reminders.title')} rows={reminders} />
                    <ListPanel title={t('templates.title')} rows={templates} />
                </div>
            </div>
        </>
    );
}

function FormPanel({
    children,
    icon,
    onSubmit,
    title,
}: {
    children: React.ReactNode;
    icon: React.ReactNode;
    onSubmit: (event: FormEvent<HTMLFormElement>) => void;
    title: string;
}) {
    const { t } = useTranslation();

    return (
        <form
            onSubmit={onSubmit}
            className="grid gap-3 rounded-lg border bg-background p-4"
        >
            <h2 className="flex items-center gap-2 font-medium">
                {icon}
                {title}
            </h2>
            {children}
            <Button type="submit">{t('actions.save')}</Button>
        </form>
    );
}

function Field({
    children,
    label,
}: {
    children: React.ReactNode;
    label: string;
}) {
    return (
        <div className="grid gap-2">
            <Label>{label}</Label>
            {children}
        </div>
    );
}

function Panel({
    children,
    title,
}: {
    children: React.ReactNode;
    title: string;
}) {
    return (
        <section className="rounded-lg border bg-background">
            <div className="border-b px-4 py-3 font-medium">{title}</div>
            <div className="p-4">{children}</div>
        </section>
    );
}

function ListPanel({
    rows,
    title,
}: {
    rows: Array<{
        id: string;
        title: string;
        status?: string;
        category?: string | null;
    }>;
    title: string;
}) {
    return (
        <Panel title={title}>
            <div className="space-y-2">
                {rows.map((row) => (
                    <div key={row.id} className="rounded-md border p-3 text-sm">
                        <div className="font-medium">{row.title}</div>
                        <div className="text-muted-foreground">
                            {row.status ?? row.category ?? '-'}
                        </div>
                    </div>
                ))}
            </div>
        </Panel>
    );
}
