import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import {
    ArrowLeft,
    CheckCircle2,
    MailPlus,
    RotateCcw,
    Search,
    UserPlus,
    UsersRound,
} from 'lucide-react';
import { useMemo, useState } from 'react';
import {
    LmsEmptyState,
    LmsStatusBadge,
} from '@/modules/lms/components/common';
import {
    AsyncOptionCombobox,
    type AsyncOption,
} from '@/shared/components/forms/async-option-combobox';
import { Badge } from '@/shared/components/ui/badge';
import { Button } from '@/shared/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/shared/components/ui/dialog';
import { Input } from '@/shared/components/ui/input';
import { Label } from '@/shared/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/shared/components/ui/select';
import { Textarea } from '@/shared/components/ui/textarea';
import { useDateFormatter } from '@/shared/hooks/use-date-formatter';
import { useTranslation } from '@/shared/hooks/use-translation';
import { dashboard as lmsDashboard } from '@/routes/lms';
import { show as classroomsShow } from '@/routes/lms/classrooms';
import {
    bulk as invitationsBulk,
    revoke as invitationsRevoke,
    store as invitationsStore,
} from '@/routes/lms/classrooms/invitations';
import {
    reactivate as membersReactivate,
    remove as membersRemove,
    store as membersStore,
    suspend as membersSuspend,
    update as membersUpdate,
} from '@/routes/lms/classrooms/members';
import type {
    ClassroomInvitationRow,
    ClassroomMemberOptions,
    ClassroomMemberRow,
    ClassroomSummary,
} from '@/modules/lms/types';
import type { BreadcrumbItem } from '@/shared/types';
import type { FormEvent, ReactNode } from 'react';

type Props = {
    classroom: Pick<ClassroomSummary, 'id' | 'name' | 'code' | 'status'>;
    members: ClassroomMemberRow[];
    invitations: ClassroomInvitationRow[];
    options: ClassroomMemberOptions;
};

type AddMemberForm = {
    user_id: string;
    position_code: string;
};

type InviteForm = {
    email: string;
    position_code: string;
    expires_at: string;
};

type BulkInviteForm = {
    emails_text: string;
    position_code: string;
    expires_at: string;
};

type MemberOperation = 'add' | 'invite' | 'bulk';

export default function ClassroomMembers({
    classroom,
    invitations,
    members,
    options,
}: Props) {
    const { t } = useTranslation();
    const { auth } = usePage().props;
    const [activeOperation, setActiveOperation] =
        useState<MemberOperation | null>(null);
    const [memberQuery, setMemberQuery] = useState('');
    const [memberStatus, setMemberStatus] = useState('all');
    const [invitationQuery, setInvitationQuery] = useState('');
    const [selfAdding, setSelfAdding] = useState(false);
    const currentUserId = auth.user.id;
    const activeMembers = members.filter((member) => member.status === 'active');
    const currentUserActiveMember = activeMembers.some(
        (member) => member.userId === currentUserId,
    );
    const canSelfAdd = !currentUserActiveMember;
    const canInviteLearners = classroom.status === 'active';
    const suspendedMembers = members.filter(
        (member) => member.status === 'suspended',
    );
    const pendingInvitations = invitations.filter(
        (invitation) => invitation.status === 'pending',
    );
    const filteredMembers = useMemo(
        () =>
            members.filter((member) => {
                const matchesStatus =
                    memberStatus === 'all' || member.status === memberStatus;
                const haystack = normalizeSearch(
                    [
                        member.name,
                        member.email,
                        member.studentCode,
                        member.position,
                        member.status,
                    ]
                        .filter(Boolean)
                        .join(' '),
                );

                return (
                    matchesStatus &&
                    haystack.includes(normalizeSearch(memberQuery))
                );
            }),
        [memberQuery, memberStatus, members],
    );
    const filteredInvitations = useMemo(
        () =>
            invitations.filter((invitation) =>
                normalizeSearch(
                    [
                        invitation.email,
                        invitation.position,
                        invitation.status,
                    ].join(' '),
                ).includes(normalizeSearch(invitationQuery)),
            ),
        [invitationQuery, invitations],
    );

    function addCurrentUserAsStudent() {
        if (!canSelfAdd || selfAdding) {
            return;
        }

        router.post(
            membersStore(classroom.id).url,
            {
                user_id: currentUserId,
                position_code: 'student',
            },
            {
                preserveScroll: true,
                onStart: () => setSelfAdding(true),
                onFinish: () => setSelfAdding(false),
            },
        );
    }

    return (
        <>
            <Head title={t('head', { name: classroom.name })} />
            <div className="flex flex-1 flex-col gap-5 p-4 md:p-6">
                <div className="space-y-5 border-b pb-5">
                    <div className="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                        <div className="max-w-4xl space-y-3">
                            <div className="flex flex-wrap items-center gap-2">
                                <Badge variant="outline" className="rounded-md">
                                    {t('badge')}
                                </Badge>
                                <Badge variant="secondary" className="rounded-md">
                                    {classroom.code}
                                </Badge>
                                <LmsStatusBadge
                                    status={classroom.status}
                                    label={statusLabel(classroom.status, t)}
                                />
                            </div>
                            <div className="space-y-2">
                                <h1 className="text-2xl font-semibold tracking-normal md:text-3xl">
                                    {t('title')}
                                </h1>
                                <p className="max-w-3xl text-sm leading-6 text-muted-foreground">
                                    {t('description', {
                                        name: classroom.name,
                                    })}
                                </p>
                            </div>
                        </div>
                        <div className="flex flex-wrap items-center gap-2 lg:justify-end">
                            <Button
                                type="button"
                                onClick={() => setActiveOperation('add')}
                            >
                                <UserPlus className="size-4" />
                                {t('actions.add')}
                            </Button>
                            <Button
                                type="button"
                                variant="outline"
                                disabled={!canInviteLearners}
                                onClick={() => setActiveOperation('invite')}
                            >
                                <MailPlus className="size-4" />
                                {t('actions.invite')}
                            </Button>
                            <Button asChild variant="outline">
                                <Link href={classroomsShow(classroom.id)}>
                                    <ArrowLeft className="size-4" />
                                    {t('actions.back')}
                                </Link>
                            </Button>
                        </div>
                    </div>

                    <div className="grid gap-2 md:grid-cols-4">
                        <SummaryMetric
                            icon={<UsersRound className="size-4" />}
                            label={t('metrics.total_members')}
                            value={members.length}
                        />
                        <SummaryMetric
                            icon={<CheckCircle2 className="size-4" />}
                            label={t('metrics.active_members')}
                            value={activeMembers.length}
                        />
                        <SummaryMetric
                            icon={<RotateCcw className="size-4" />}
                            label={t('metrics.suspended_members')}
                            value={suspendedMembers.length}
                        />
                        <SummaryMetric
                            icon={<MailPlus className="size-4" />}
                            label={t('metrics.pending_invitations')}
                            value={pendingInvitations.length}
                        />
                    </div>
                </div>

                <div className="grid gap-5 xl:grid-cols-[minmax(0,1fr)_22rem]">
                    <section className="space-y-4">
                        <Panel
                            title={t('panels.members')}
                            description={t('panel_descriptions.members')}
                        >
                            <div className="mb-4 grid gap-2 lg:grid-cols-[minmax(0,1fr)_14rem]">
                                <SearchField
                                    value={memberQuery}
                                    placeholder={t('filters.search_members')}
                                    onChange={setMemberQuery}
                                />
                                <Select
                                    value={memberStatus}
                                    onValueChange={(value) =>
                                        setMemberStatus(value ?? 'all')
                                    }
                                >
                                    <SelectTrigger>
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="all">
                                            {t('filters.all_member_statuses')}
                                        </SelectItem>
                                        {options.memberStatuses.map(
                                            (status) => (
                                                <SelectItem
                                                    key={status.value}
                                                    value={String(
                                                        status.value,
                                                    )}
                                                >
                                                    {statusLabel(
                                                        String(status.value),
                                                        t,
                                                    )}
                                                </SelectItem>
                                            ),
                                        )}
                                    </SelectContent>
                                </Select>
                            </div>

                            {filteredMembers.length === 0 ? (
                                <LmsEmptyState
                                    size="compact"
                                    title={t('empty.members')}
                                    description={t('empty.members_help')}
                                />
                            ) : (
                                <div className="grid gap-2">
                                    {filteredMembers.map((member) => (
                                        <MemberCard
                                            key={member.id}
                                            classroom={classroom}
                                            member={member}
                                            options={options}
                                            t={t}
                                        />
                                    ))}
                                </div>
                            )}
                        </Panel>

                        <Panel
                            title={t('panels.invitations')}
                            description={t('panel_descriptions.invitations')}
                        >
                            <div className="mb-4">
                                <SearchField
                                    value={invitationQuery}
                                    placeholder={t(
                                        'filters.search_invitations',
                                    )}
                                    onChange={setInvitationQuery}
                                />
                            </div>

                            {filteredInvitations.length === 0 ? (
                                <LmsEmptyState
                                    size="compact"
                                    title={t('empty.invitations')}
                                    description={t('empty.invitations_help')}
                                />
                            ) : (
                                <div className="grid gap-2">
                                    {filteredInvitations.map((invitation) => (
                                        <InvitationCard
                                            key={invitation.id}
                                            classroom={classroom}
                                            invitation={invitation}
                                            t={t}
                                        />
                                    ))}
                                </div>
                            )}
                        </Panel>
                    </section>

                    <aside className="space-y-4">
                        <Panel
                            title={t('operations.title')}
                            description={t('operations.description')}
                        >
                            <div className="grid gap-2">
                                {canSelfAdd ? (
                                    <Button
                                        type="button"
                                        variant="secondary"
                                        disabled={selfAdding}
                                        onClick={addCurrentUserAsStudent}
                                    >
                                        <UserPlus className="size-4" />
                                        {t('actions.add_me')}
                                    </Button>
                                ) : null}
                                <Button
                                    type="button"
                                    onClick={() => setActiveOperation('add')}
                                >
                                    <UserPlus className="size-4" />
                                    {t('actions.add')}
                                </Button>
                                <Button
                                    type="button"
                                    variant="outline"
                                    disabled={!canInviteLearners}
                                    onClick={() =>
                                        setActiveOperation('invite')
                                    }
                                >
                                    <MailPlus className="size-4" />
                                    {t('actions.invite')}
                                </Button>
                                <Button
                                    type="button"
                                    variant="outline"
                                    disabled={!canInviteLearners}
                                    onClick={() => setActiveOperation('bulk')}
                                >
                                    <UsersRound className="size-4" />
                                    {t('actions.bulk_invite')}
                                </Button>
                            </div>
                            {!canInviteLearners ? (
                                <p className="rounded-md border bg-muted px-3 py-2 text-sm text-muted-foreground">
                                    {t('operations.invite_disabled')}
                                </p>
                            ) : null}
                        </Panel>

                        <Panel title={t('panels.positions')}>
                            <div className="grid gap-2 text-sm">
                                {options.positions.map((position) => (
                                    <div
                                        key={position.value}
                                        className="rounded-md border px-3 py-2"
                                    >
                                        <div className="font-medium">
                                            {position.label}
                                        </div>
                                        <div className="mt-1 text-muted-foreground">
                                            {t(`positions.${position.value}`)}
                                        </div>
                                    </div>
                                ))}
                            </div>
                        </Panel>
                    </aside>
                </div>
            </div>

            <MemberOperationDialog
                activeOperation={activeOperation}
                classroom={classroom}
                options={options}
                onOpenChange={(open) => {
                    if (!open) {
                        setActiveOperation(null);
                    }
                }}
                onSubmitted={() => setActiveOperation(null)}
            />
        </>
    );
}

function MemberOperationDialog({
    activeOperation,
    classroom,
    onOpenChange,
    onSubmitted,
    options,
}: {
    activeOperation: MemberOperation | null;
    classroom: Props['classroom'];
    onOpenChange: (open: boolean) => void;
    onSubmitted: () => void;
    options: ClassroomMemberOptions;
}) {
    const { t } = useTranslation();

    return (
        <Dialog open={activeOperation !== null} onOpenChange={onOpenChange}>
            <DialogContent className="max-h-[calc(100vh-2rem)] overflow-y-auto rounded-lg sm:max-w-2xl">
                <DialogHeader>
                    <DialogTitle>{operationTitle(activeOperation, t)}</DialogTitle>
                    <DialogDescription>
                        {t('operations.dialog_description')}
                    </DialogDescription>
                </DialogHeader>

                {activeOperation === 'add' ? (
                    <AddMemberPanel
                        classroom={classroom}
                        options={options}
                        onSubmitted={onSubmitted}
                    />
                ) : null}
                {activeOperation === 'invite' ? (
                    <InvitePanel
                        classroom={classroom}
                        options={options}
                        onSubmitted={onSubmitted}
                    />
                ) : null}
                {activeOperation === 'bulk' ? (
                    <BulkInvitePanel
                        classroom={classroom}
                        options={options}
                        onSubmitted={onSubmitted}
                    />
                ) : null}
            </DialogContent>
        </Dialog>
    );
}

function AddMemberPanel({
    classroom,
    onSubmitted,
    options,
}: {
    classroom: Props['classroom'];
    onSubmitted: () => void;
    options: ClassroomMemberOptions;
}) {
    const { t } = useTranslation();
    const form = useForm<AddMemberForm>({
        user_id: '',
        position_code: 'student',
    });
    const userOptions = useMemo(
        () =>
            options.users.map(
                (user): AsyncOption => ({
                    value: user.id,
                    label: user.name,
                    description: user.email,
                }),
            ),
        [options.users],
    );

    function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        form.post(membersStore(classroom.id).url, {
            preserveScroll: true,
            onSuccess: () => {
                form.reset('user_id');
                onSubmitted();
            },
        });
    }

    return (
        <FormPanel
            icon={<UserPlus className="size-4" />}
            title={t('forms.add_title')}
        >
            <form onSubmit={submit} className="grid gap-3">
                <Field label={t('forms.user')} error={form.errors.user_id}>
                    <AsyncOptionCombobox
                        value={form.data.user_id}
                        onValueChange={(value) =>
                            form.setData('user_id', value)
                        }
                        initialOptions={userOptions}
                        loadOptions={(query) =>
                            loadLocalOptions(userOptions, query)
                        }
                        placeholder={t('forms.user_placeholder')}
                        searchPlaceholder={t('forms.user_search')}
                        emptyText={t('forms.user_empty')}
                        loadingText={t('forms.user_loading')}
                        clearLabel={t('forms.user_clear')}
                        allowClear
                        invalid={Boolean(form.errors.user_id)}
                    />
                </Field>
                <PositionSelect
                    error={form.errors.position_code}
                    label={t('forms.position')}
                    options={options}
                    value={form.data.position_code}
                    onChange={(value) => form.setData('position_code', value)}
                />
                <Button type="submit" disabled={form.processing}>
                    <UserPlus className="size-4" />
                    {t('actions.add')}
                </Button>
            </form>
        </FormPanel>
    );
}

function InvitePanel({
    classroom,
    onSubmitted,
    options,
}: {
    classroom: Props['classroom'];
    onSubmitted: () => void;
    options: ClassroomMemberOptions;
}) {
    const { t } = useTranslation();
    const expiresAtHint = t('forms.expires_at_hint', {
        days: options.invitationDefaultExpirationDays,
    });
    const form = useForm<InviteForm>({
        email: '',
        position_code: 'student',
        expires_at: '',
    });

    function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        form.post(invitationsStore(classroom.id).url, {
            preserveScroll: true,
            onSuccess: () => {
                form.reset('email');
                onSubmitted();
            },
        });
    }

    return (
        <FormPanel
            icon={<MailPlus className="size-4" />}
            title={t('forms.invite_title')}
        >
            <form onSubmit={submit} className="grid gap-3">
                <Field label={t('forms.email')} error={form.errors.email}>
                    <Input
                        type="email"
                        value={form.data.email}
                        onChange={(event) =>
                            form.setData('email', event.target.value)
                        }
                        placeholder={t('forms.placeholders.email')}
                    />
                </Field>
                <PositionSelect
                    error={form.errors.position_code}
                    label={t('forms.position')}
                    options={options}
                    value={form.data.position_code}
                    onChange={(value) => form.setData('position_code', value)}
                />
                <Field
                    label={t('forms.expires_at')}
                    error={form.errors.expires_at}
                    hint={expiresAtHint}
                >
                    <Input
                        type="datetime-local"
                        value={form.data.expires_at}
                        onChange={(event) =>
                            form.setData('expires_at', event.target.value)
                        }
                    />
                </Field>
                <Button type="submit" disabled={form.processing}>
                    <MailPlus className="size-4" />
                    {t('actions.invite')}
                </Button>
            </form>
        </FormPanel>
    );
}

function BulkInvitePanel({
    classroom,
    onSubmitted,
    options,
}: {
    classroom: Props['classroom'];
    onSubmitted: () => void;
    options: ClassroomMemberOptions;
}) {
    const { t } = useTranslation();
    const expiresAtHint = t('forms.expires_at_hint', {
        days: options.invitationDefaultExpirationDays,
    });
    const form = useForm<BulkInviteForm>({
        emails_text: '',
        position_code: 'student',
        expires_at: '',
    });

    function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        router.post(
            invitationsBulk(classroom.id).url,
            {
                emails: form.data.emails_text
                    .split(/\r?\n|,/)
                    .map((email) => email.trim())
                    .filter(Boolean),
                position_code: form.data.position_code,
                expires_at: form.data.expires_at,
            },
            {
                preserveScroll: true,
                onSuccess: () => {
                    form.reset('emails_text');
                    onSubmitted();
                },
            },
        );
    }

    return (
        <FormPanel
            icon={<UsersRound className="size-4" />}
            title={t('forms.bulk_title')}
        >
            <form onSubmit={submit} className="grid gap-3">
                <Field
                    label={t('forms.emails')}
                    error={form.errors.emails_text}
                >
                    <Textarea
                        value={form.data.emails_text}
                        onChange={(event) =>
                            form.setData('emails_text', event.target.value)
                        }
                        placeholder={t('forms.placeholders.emails')}
                        className="min-h-28"
                    />
                </Field>
                <PositionSelect
                    error={form.errors.position_code}
                    label={t('forms.position')}
                    options={options}
                    value={form.data.position_code}
                    onChange={(value) => form.setData('position_code', value)}
                />
                <Field
                    label={t('forms.expires_at')}
                    error={form.errors.expires_at}
                    hint={expiresAtHint}
                >
                    <Input
                        type="datetime-local"
                        value={form.data.expires_at}
                        onChange={(event) =>
                            form.setData('expires_at', event.target.value)
                        }
                    />
                </Field>
                <Button type="submit" disabled={form.processing}>
                    <MailPlus className="size-4" />
                    {t('actions.bulk_invite')}
                </Button>
            </form>
        </FormPanel>
    );
}

function MemberCard({
    classroom,
    member,
    options,
    t,
}: {
    classroom: Props['classroom'];
    member: ClassroomMemberRow;
    options: ClassroomMemberOptions;
    t: ReturnType<typeof useTranslation>['t'];
}) {
    const dates = useDateFormatter();
    const displayName = member.name ?? member.email ?? member.userId;

    return (
        <article className="rounded-lg border bg-background px-4 py-3">
            <div className="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                <div className="flex min-w-0 items-center gap-3">
                    <AvatarLabel label={displayName} />
                    <div className="min-w-0">
                        <div className="truncate font-medium">
                            {displayName}
                        </div>
                        <div className="truncate text-sm text-muted-foreground">
                            {member.email ?? t('values.empty')}
                        </div>
                        <div className="mt-2 flex flex-wrap items-center gap-2">
                            {member.studentCode ? (
                                <Badge variant="outline" className="rounded-md">
                                    {member.studentCode}
                                </Badge>
                            ) : null}
                            <Badge variant="outline" className="rounded-md">
                                {sourceLabel(member.source, t)}
                            </Badge>
                            <LmsStatusBadge
                                status={member.status}
                                label={statusLabel(member.status, t)}
                            />
                        </div>
                    </div>
                </div>

                <div className="grid gap-2 lg:min-w-[28rem] lg:grid-cols-[minmax(0,1fr)_auto] lg:items-center">
                    <MemberPositionForm
                        classroom={classroom}
                        member={member}
                        options={options}
                    />
                    <div className="flex flex-wrap justify-start gap-2 lg:justify-end">
                        {member.status === 'active' ? (
                            <Button
                                type="button"
                                size="sm"
                                variant="outline"
                                onClick={() =>
                                    router.post(
                                        membersSuspend([
                                            classroom.id,
                                            member.id,
                                        ]).url,
                                        {},
                                        { preserveScroll: true },
                                    )
                                }
                            >
                                {t('actions.suspend')}
                            </Button>
                        ) : null}
                        {member.status === 'suspended' ? (
                            <Button
                                type="button"
                                size="sm"
                                variant="outline"
                                onClick={() =>
                                    router.post(
                                        membersReactivate([
                                            classroom.id,
                                            member.id,
                                        ]).url,
                                        {},
                                        { preserveScroll: true },
                                    )
                                }
                            >
                                <RotateCcw className="size-3" />
                                {t('actions.reactivate')}
                            </Button>
                        ) : null}
                        {member.status !== 'removed' ? (
                            <Button
                                type="button"
                                size="sm"
                                variant="destructive"
                                onClick={() => {
                                    if (window.confirm(t('confirm.remove'))) {
                                        router.post(
                                            membersRemove([
                                                classroom.id,
                                                member.id,
                                            ]).url,
                                            {},
                                            { preserveScroll: true },
                                        );
                                    }
                                }}
                            >
                                {t('actions.remove')}
                            </Button>
                        ) : null}
                    </div>
                </div>
            </div>
            <div className="mt-3 text-xs text-muted-foreground">
                {t('labels.joined_at', {
                    value: dates.dateTime(member.joinedAt, t('values.empty')),
                })}
            </div>
        </article>
    );
}

function MemberPositionForm({
    classroom,
    member,
    options,
}: {
    classroom: Props['classroom'];
    member: ClassroomMemberRow;
    options: ClassroomMemberOptions;
}) {
    const form = useForm({ position_code: member.position });

    function updatePosition(value: string | null) {
        if (value === null) {
            return;
        }

        form.setData('position_code', value);
        router.patch(
            membersUpdate([classroom.id, member.id]).url,
            { position_code: value },
            { preserveScroll: true },
        );
    }

    return (
        <Select value={form.data.position_code} onValueChange={updatePosition}>
            <SelectTrigger className="w-full">
                <SelectValue />
            </SelectTrigger>
            <SelectContent>
                {options.positions.map((position) => (
                    <SelectItem key={position.value} value={position.value}>
                        {position.label}
                    </SelectItem>
                ))}
            </SelectContent>
        </Select>
    );
}

function InvitationCard({
    classroom,
    invitation,
    t,
}: {
    classroom: Props['classroom'];
    invitation: ClassroomInvitationRow;
    t: ReturnType<typeof useTranslation>['t'];
}) {
    const dates = useDateFormatter();

    return (
        <article className="rounded-lg border bg-background px-4 py-3">
            <div className="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                <div className="min-w-0">
                    <div className="truncate font-medium">
                        {invitation.email}
                    </div>
                    <div className="mt-1 flex flex-wrap items-center gap-2">
                        <Badge variant="outline" className="rounded-md">
                            {positionLabel(invitation.position, t)}
                        </Badge>
                        <LmsStatusBadge
                            status={invitation.status}
                            label={statusLabel(invitation.status, t)}
                        />
                    </div>
                    <div className="mt-2 text-xs text-muted-foreground">
                        {t('labels.expires_at', {
                            value: dates.dateTime(
                                invitation.expiresAt,
                                t('values.empty'),
                            ),
                        })}
                    </div>
                </div>
                {invitation.status === 'pending' ? (
                    <Button
                        type="button"
                        size="sm"
                        variant="destructive"
                        onClick={() => {
                            if (window.confirm(t('confirm.revoke'))) {
                                router.post(
                                    invitationsRevoke([
                                        classroom.id,
                                        invitation.id,
                                    ]).url,
                                    {},
                                    { preserveScroll: true },
                                );
                            }
                        }}
                    >
                        {t('actions.revoke')}
                    </Button>
                ) : null}
            </div>
        </article>
    );
}

function PositionSelect({
    error,
    label,
    onChange,
    options,
    value,
}: {
    error?: string;
    label: string;
    onChange: (value: string) => void;
    options: ClassroomMemberOptions;
    value: string;
}) {
    return (
        <Field label={label} error={error}>
            <Select
                value={value}
                onValueChange={(nextValue) => {
                    if (nextValue !== null) {
                        onChange(nextValue);
                    }
                }}
            >
                <SelectTrigger>
                    <SelectValue />
                </SelectTrigger>
                <SelectContent>
                    {options.positions.map((position) => (
                        <SelectItem key={position.value} value={position.value}>
                            {position.label}
                        </SelectItem>
                    ))}
                </SelectContent>
            </Select>
        </Field>
    );
}

function SearchField({
    onChange,
    placeholder,
    value,
}: {
    onChange: (value: string) => void;
    placeholder: string;
    value: string;
}) {
    return (
        <div className="relative">
            <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
            <Input
                value={value}
                onChange={(event) => onChange(event.target.value)}
                placeholder={placeholder}
                className="pl-9"
            />
        </div>
    );
}

function FormPanel({
    children,
    icon,
    title,
}: {
    children: ReactNode;
    icon: ReactNode;
    title: string;
}) {
    return (
        <section className="rounded-lg border bg-background p-4">
            <div className="mb-4 flex items-center gap-2 font-medium">
                <span className="flex size-8 items-center justify-center rounded-lg border bg-muted text-muted-foreground">
                    {icon}
                </span>
                {title}
            </div>
            {children}
        </section>
    );
}

function SummaryMetric({
    icon,
    label,
    value,
}: {
    icon: ReactNode;
    label: string;
    value: number;
}) {
    return (
        <div className="flex items-center justify-between gap-3 rounded-lg border bg-background px-4 py-3">
            <div className="flex min-w-0 items-center gap-3">
                <span className="flex size-9 shrink-0 items-center justify-center rounded-md border bg-muted text-muted-foreground">
                    {icon}
                </span>
                <span className="truncate text-sm text-muted-foreground">
                    {label}
                </span>
            </div>
            <span className="text-xl font-semibold">{value}</span>
        </div>
    );
}

function Panel({
    children,
    description,
    title,
}: {
    children: ReactNode;
    description?: string;
    title: string;
}) {
    return (
        <section className="rounded-lg border bg-background">
            <div className="space-y-1 border-b px-4 py-3">
                <h2 className="font-medium">{title}</h2>
                {description ? (
                    <p className="text-sm leading-5 text-muted-foreground">
                        {description}
                    </p>
                ) : null}
            </div>
            <div className="p-4">{children}</div>
        </section>
    );
}

function Field({
    children,
    error,
    hint,
    label,
}: {
    children: ReactNode;
    error?: string;
    hint?: string;
    label: string;
}) {
    return (
        <div className="grid gap-2">
            <Label>{label}</Label>
            {children}
            {hint ? (
                <p className="text-xs text-muted-foreground">{hint}</p>
            ) : null}
            {error ? <p className="text-xs text-destructive">{error}</p> : null}
        </div>
    );
}

function AvatarLabel({ label }: { label: string }) {
    const initials = label
        .split(/\s+/)
        .filter(Boolean)
        .slice(0, 2)
        .map((part) => part.charAt(0).toUpperCase())
        .join('');

    return (
        <span className="flex size-10 shrink-0 items-center justify-center rounded-full border bg-muted text-sm font-semibold text-muted-foreground">
            {initials || '?'}
        </span>
    );
}

function operationTitle(
    operation: MemberOperation | null,
    t: ReturnType<typeof useTranslation>['t'],
): string {
    if (operation === 'add') {
        return t('forms.add_title');
    }

    if (operation === 'invite') {
        return t('forms.invite_title');
    }

    if (operation === 'bulk') {
        return t('forms.bulk_title');
    }

    return t('operations.title');
}

function positionLabel(
    position: string,
    t: ReturnType<typeof useTranslation>['t'],
): string {
    return t(`position_labels.${position}`, {
        fallback: humanizeValue(position),
    });
}

function statusLabel(
    status: string,
    t: ReturnType<typeof useTranslation>['t'],
): string {
    return t(`statuses.${status}`, {
        fallback: humanizeValue(status),
    });
}

function sourceLabel(
    source: string,
    t: ReturnType<typeof useTranslation>['t'],
): string {
    return t(`sources.${source}`, {
        fallback: humanizeValue(source),
    });
}

function loadLocalOptions(
    options: AsyncOption[],
    query: string,
): Promise<AsyncOption[]> {
    const normalizedQuery = normalizeSearch(query);

    if (normalizedQuery === '') {
        return Promise.resolve(options);
    }

    return Promise.resolve(
        options.filter((option) =>
            normalizeSearch(
                `${option.label} ${option.description ?? ''}`,
            ).includes(normalizedQuery),
        ),
    );
}

function normalizeSearch(value: string): string {
    return value
        .replace(/đ/g, 'd')
        .replace(/Đ/g, 'D')
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .toLowerCase();
}

function humanizeValue(value: string): string {
    return value
        .split(/[-_]/)
        .filter(Boolean)
        .map((part) => part.charAt(0).toUpperCase() + part.slice(1))
        .join(' ');
}

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'LMS',
        href: lmsDashboard(),
    },
];

ClassroomMembers.layout = {
    breadcrumbs,
};
