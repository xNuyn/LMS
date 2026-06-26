import { Head, Link } from '@inertiajs/react';
import {
    CalendarClock,
    ChevronRight,
    GraduationCap,
    IdCard,
    UsersRound,
} from 'lucide-react';
import { LmsEmptyState } from '@/modules/lms/components/common';
import {
    StudentPageHeader,
    studentLabel,
} from '@/modules/lms/components/student';
import { Badge } from '@/shared/components/ui/badge';
import { Button } from '@/shared/components/ui/button';
import { useTranslation } from '@/shared/hooks/use-translation';
import { formatDate } from '@/shared/lib/date-format';
import { show as studentClassShow } from '@/routes/lms/student/classes';
import type { BreadcrumbItem } from '@/shared/types';

type StudentClassesProps = {
    classes: Array<{
        id: string;
        name: string;
        code: string;
        status: string;
        startsAt?: string | null;
        endsAt?: string | null;
        availability: {
            status: string;
            canAccessLearning: boolean;
            startsAt?: string | null;
            endsAt?: string | null;
        };
        position: string;
        joinedAt?: string | null;
    }>;
};

export default function StudentClasses({ classes }: StudentClassesProps) {
    const { locale, t } = useTranslation();

    return (
        <>
            <Head title={t('head')} />
            <div className="flex flex-col gap-6">
                <StudentPageHeader
                    eyebrow={t('layout.badge')}
                    title={t('title')}
                    description={t('description')}
                />

                {classes.length === 0 ? (
                    <LmsEmptyState
                        icon={<GraduationCap />}
                        title={t('empty.title')}
                        description={t('empty.description')}
                    />
                ) : (
                    <div className="grid gap-6 md:grid-cols-2 xl:grid-cols-3">
                        {classes.map((classroom) => (
                            <div
                                key={classroom.id}
                                className="student-card flex min-h-64 flex-col justify-between rounded-3xl border p-5 sm:p-6"
                            >
                                <div className="space-y-5">
                                    <div className="flex items-start justify-between gap-3">
                                        <span className="flex size-12 shrink-0 items-center justify-center rounded-2xl bg-[var(--student-focus)]/10 text-[var(--student-focus)]">
                                            <UsersRound className="size-6" />
                                        </span>
                                        <Badge variant="outline">
                                            {t(
                                                `availability.status.${classroom.availability.status}`,
                                            )}
                                        </Badge>
                                    </div>

                                    <div className="space-y-2">
                                        <Link
                                            href={studentClassShow(
                                                classroom.id,
                                            )}
                                            className="block text-xl font-semibold tracking-normal text-foreground hover:underline"
                                        >
                                            {classroom.name}
                                        </Link>
                                        <div className="flex flex-wrap gap-2">
                                            <Badge variant="secondary">
                                                {classroom.code}
                                            </Badge>
                                            <Badge variant="outline">
                                                {studentLabel(
                                                    t,
                                                    'position',
                                                    classroom.position,
                                                )}
                                            </Badge>
                                        </div>
                                    </div>

                                    <dl className="grid gap-3 text-sm">
                                        <div className="flex items-center gap-2 text-muted-foreground">
                                            <CalendarClock className="size-4" />
                                            <span>
                                                {availabilitySchedule(
                                                    classroom.availability,
                                                    locale,
                                                    t,
                                                )}
                                            </span>
                                        </div>
                                        <div className="flex items-center gap-2 text-muted-foreground">
                                            <IdCard className="size-4" />
                                            <span>
                                                {classroom.joinedAt
                                                    ? formatDate(
                                                          classroom.joinedAt,
                                                          locale,
                                                      )
                                                    : t('fields.not_available')}
                                            </span>
                                        </div>
                                    </dl>
                                </div>

                                <Button asChild variant="secondary">
                                    <Link href={studentClassShow(classroom.id)}>
                                        {t('actions.open')}
                                        <ChevronRight className="size-4" />
                                    </Link>
                                </Button>
                            </div>
                        ))}
                    </div>
                )}
            </div>
        </>
    );
}

function availabilitySchedule(
    availability: StudentClassesProps['classes'][number]['availability'],
    locale: string,
    t: ReturnType<typeof useTranslation>['t'],
): string {
    if (availability.status === 'upcoming' && availability.startsAt) {
        return t('availability.opens_at', {
            date: formatDate(availability.startsAt, locale),
        });
    }

    if (availability.status === 'ended' && availability.endsAt) {
        return t('availability.ended_at', {
            date: formatDate(availability.endsAt, locale),
        });
    }

    if (availability.status === 'open') {
        return t('availability.open');
    }

    return t('fields.not_available');
}

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Classes', href: '#' }];

StudentClasses.layout = { breadcrumbs };
