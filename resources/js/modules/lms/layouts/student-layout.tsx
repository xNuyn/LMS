import { Link, router, usePage } from '@inertiajs/react';
import {
    ArrowLeft,
    BookOpenCheck,
    Check,
    ClipboardCheck,
    GraduationCap,
    Home,
    Languages,
    LayoutDashboard,
    LineChart,
    LogOut,
    MessageSquareText,
    UserRoundCog,
} from 'lucide-react';
import { Fragment, useEffect, useState } from 'react';
import { ModeToggle } from '@/shared/components/mode-toggle';
import { NavNotifications } from '@/shared/components/nav-notifications';
import {
    Avatar,
    AvatarBadge,
    AvatarFallback,
    AvatarImage,
} from '@/shared/components/ui/avatar';
import { Badge } from '@/shared/components/ui/badge';
import {
    Breadcrumb,
    BreadcrumbItem,
    BreadcrumbLink,
    BreadcrumbList,
    BreadcrumbPage,
    BreadcrumbSeparator,
} from '@/shared/components/ui/breadcrumb';
import { Button } from '@/shared/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuGroup,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/shared/components/ui/dropdown-menu';
import { useInitials } from '@/shared/hooks/use-initials';
import { useMobileNavigation } from '@/shared/hooks/use-mobile-navigation';
import { useTranslation } from '@/shared/hooks/use-translation';
import { userAvatarUrl } from '@/shared/lib/avatar';
import { cn, toUrl } from '@/shared/lib/utils';
import { logout } from '@/routes';
import { dashboard as lmsDashboard } from '@/routes/lms';
import { home as studentHome } from '@/routes/lms/student';
import {
    index as studentAssignmentsIndex,
    show as studentAssignmentShow,
} from '@/routes/lms/student/assignments';
import {
    index as studentClassesIndex,
    show as studentClassShow,
} from '@/routes/lms/student/classes';
import { show as studentCourseShow } from '@/routes/lms/student/classes/courses';
import { show as studentLessonShow } from '@/routes/lms/student/classes/lessons';
import { index as studentFeedbackIndex } from '@/routes/lms/student/feedback';
import { index as studentNotificationsIndex } from '@/routes/lms/student/notifications';
import { edit as profileEdit } from '@/routes/lms/student/profile';
import { index as studentProgressIndex } from '@/routes/lms/student/progress';
import { update as localeUpdate } from '@/routes/locale';
import type { AppLayoutProps } from '@/shared/types';
import type { InertiaLinkProps } from '@inertiajs/react';

type BreadcrumbHref = NonNullable<InertiaLinkProps['href']>;

type StudentBreadcrumb = {
    title: string;
    href?: BreadcrumbHref;
};

type StudentRecord = Record<string, unknown>;

export default function StudentLayout({ children }: AppLayoutProps) {
    const page = usePage();
    const { auth } = page.props;
    const { locale, supportedLocales, t } = useTranslation();
    const cleanup = useMobileNavigation();
    const getInitials = useInitials();
    const [pendingLocale, setPendingLocale] = useState<string | null>(null);
    const languageOptions = Object.entries(supportedLocales);
    const avatarUrl = userAvatarUrl(auth.user);
    const initials = getInitials(auth.user.name);
    const currentPath = page.url.split('?')[0];
    const homeUrl = studentHome.url();
    const canOpenManagementDashboard =
        auth.permissions?.includes('lms.dashboard.view') ?? false;
    const breadcrumbs = buildStudentBreadcrumbs({
        currentPath,
        pageProps: page.props as Record<string, unknown>,
        t,
    });
    const backBreadcrumb = [...breadcrumbs]
        .reverse()
        .find((breadcrumb) => breadcrumb.href);
    const navigationItems = [
        {
            label: t('layout.nav.home'),
            href: studentHome(),
            icon: Home,
        },
        {
            label: t('layout.nav.classes'),
            href: studentClassesIndex(),
            icon: BookOpenCheck,
        },
        {
            label: t('layout.nav.assignments'),
            href: studentAssignmentsIndex(),
            icon: ClipboardCheck,
        },
        {
            label: t('layout.nav.feedback'),
            href: studentFeedbackIndex(),
            icon: MessageSquareText,
        },
        {
            label: t('layout.nav.progress'),
            href: studentProgressIndex(),
            icon: LineChart,
        },
    ];
    const isNavigationActive = (
        href: (typeof navigationItems)[number]['href'],
    ) => {
        const target = toUrl(href);

        if (target === homeUrl) {
            return currentPath === target;
        }

        return currentPath === target || currentPath.startsWith(`${target}/`);
    };

    useEffect(() => {
        document.documentElement.lang = locale;
    }, [locale]);

    function switchLocale(nextLocale: string) {
        if (nextLocale === locale || pendingLocale !== null) {
            return;
        }

        setPendingLocale(nextLocale);

        router.patch(
            localeUpdate().url,
            { locale: nextLocale },
            {
                preserveScroll: true,
                preserveState: false,
                onFinish: () => setPendingLocale(null),
            },
        );
    }

    const handleLogout = () => {
        cleanup();
        router.flushAll();
        router.post(logout.url());
    };

    return (
        <div className="student-shell min-h-screen text-foreground">
            <header className="student-header sticky top-0 z-30 border-b backdrop-blur-xl supports-[backdrop-filter]:bg-background/80">
                <div className="mx-auto flex h-16 w-full max-w-7xl items-center justify-between gap-4 px-4 sm:px-6">
                    <Link
                        href={studentHome()}
                        className="flex min-w-0 items-center gap-3"
                    >
                        <span className="flex size-10 shrink-0 items-center justify-center rounded-2xl bg-[var(--student-learning)] text-white shadow-sm">
                            <GraduationCap className="size-5" />
                        </span>
                        <span className="grid min-w-0">
                            <span className="truncate text-base leading-tight font-semibold">
                                {t('layout.brand')}
                            </span>
                            <span className="hidden truncate text-xs text-muted-foreground sm:block">
                                {t('layout.badge')}
                            </span>
                        </span>
                    </Link>

                    <nav
                        className="student-nav hidden items-center gap-1 text-sm font-medium md:flex"
                        aria-label={t('layout.brand')}
                    >
                        {navigationItems.map((item) => {
                            const Icon = item.icon;
                            const isActive = isNavigationActive(item.href);

                            return (
                                <Link
                                    key={item.label}
                                    href={item.href}
                                    prefetch
                                    className="student-nav-link"
                                    data-active={isActive}
                                    aria-current={isActive ? 'page' : undefined}
                                >
                                    <Icon className="size-4" />
                                    {item.label}
                                </Link>
                            );
                        })}
                    </nav>

                    <div className="flex min-w-0 items-center gap-2">
                        <Badge
                            variant="outline"
                            className="hidden shrink-0 border-[var(--student-border)] bg-[var(--student-surface)] sm:inline-flex md:hidden"
                        >
                            {t('layout.badge')}
                        </Badge>

                        <ModeToggle />

                        <NavNotifications
                            buttonSize="icon"
                            buttonClassName="border-[var(--student-border)] bg-[var(--student-surface)]"
                            indexHref={studentNotificationsIndex()}
                        />

                        <DropdownMenu>
                            <DropdownMenuTrigger asChild>
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    className="h-9 gap-1.5 border-[var(--student-border)] bg-[var(--student-surface)] px-2.5"
                                    aria-label={t('common.language.label')}
                                >
                                    <Languages className="size-4" />
                                    <span className="text-xs font-semibold uppercase">
                                        {locale}
                                    </span>
                                </Button>
                            </DropdownMenuTrigger>
                            <DropdownMenuContent align="end">
                                {languageOptions.map(([language, label]) => (
                                    <DropdownMenuItem
                                        key={language}
                                        disabled={pendingLocale === language}
                                        onClick={() => switchLocale(language)}
                                    >
                                        <span className="w-6 text-xs font-semibold uppercase">
                                            {language}
                                        </span>
                                        <span>{label}</span>
                                        {locale === language && (
                                            <Check className="ml-auto size-4" />
                                        )}
                                    </DropdownMenuItem>
                                ))}
                            </DropdownMenuContent>
                        </DropdownMenu>

                        <DropdownMenu>
                            <DropdownMenuTrigger asChild>
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="icon-lg"
                                    className="rounded-full border-[var(--student-border)] bg-[var(--student-surface)] p-1"
                                    aria-label={t('common.user_menu.menu')}
                                >
                                    <Avatar
                                        size="sm"
                                        className="size-8 bg-background ring-2 ring-[var(--student-border)] ring-offset-2 ring-offset-background after:hidden"
                                    >
                                        {avatarUrl ? (
                                            <AvatarImage
                                                src={avatarUrl}
                                                alt={auth.user.name}
                                            />
                                        ) : null}
                                        <AvatarFallback className="bg-primary/10 text-xs font-semibold text-primary">
                                            {initials}
                                        </AvatarFallback>
                                        <AvatarBadge className="bg-emerald-500" />
                                    </Avatar>
                                </Button>
                            </DropdownMenuTrigger>
                            <DropdownMenuContent align="end" className="w-72">
                                <DropdownMenuGroup>
                                    <DropdownMenuLabel className="p-0 font-normal">
                                        <div className="flex items-center gap-3 rounded-2xl bg-muted/70 p-3 text-left">
                                            <Avatar size="lg">
                                                {avatarUrl ? (
                                                    <AvatarImage
                                                        src={avatarUrl}
                                                        alt={auth.user.name}
                                                    />
                                                ) : null}
                                                <AvatarFallback className="bg-primary/10 font-semibold text-primary">
                                                    {initials}
                                                </AvatarFallback>
                                                <AvatarBadge className="bg-emerald-500" />
                                            </Avatar>
                                            <div className="min-w-0 flex-1">
                                                <p className="text-[11px] font-medium text-muted-foreground uppercase">
                                                    {t(
                                                        'common.user_menu.signed_in_as',
                                                    )}
                                                </p>
                                                <p className="truncate text-sm font-semibold text-foreground">
                                                    {auth.user.name}
                                                </p>
                                                <p className="truncate text-xs text-muted-foreground">
                                                    {auth.user.email}
                                                </p>
                                            </div>
                                        </div>
                                    </DropdownMenuLabel>
                                </DropdownMenuGroup>
                                <DropdownMenuSeparator />
                                <DropdownMenuGroup>
                                    <DropdownMenuItem asChild>
                                        <Link
                                            href={profileEdit()}
                                            prefetch
                                            onClick={cleanup}
                                        >
                                            <UserRoundCog className="size-4" />
                                            {t('common.user_menu.account')}
                                        </Link>
                                    </DropdownMenuItem>
                                    {canOpenManagementDashboard ? (
                                        <DropdownMenuItem asChild>
                                            <Link
                                                href={lmsDashboard()}
                                                prefetch
                                                onClick={cleanup}
                                            >
                                                <LayoutDashboard className="size-4" />
                                                {t(
                                                    'common.navigation.lms_dashboard',
                                                )}
                                            </Link>
                                        </DropdownMenuItem>
                                    ) : null}
                                </DropdownMenuGroup>
                                <DropdownMenuSeparator />
                                <DropdownMenuItem
                                    variant="destructive"
                                    data-test="logout-button"
                                    onClick={handleLogout}
                                >
                                    <LogOut className="size-4" />
                                    {t('common.user_menu.logout')}
                                </DropdownMenuItem>
                            </DropdownMenuContent>
                        </DropdownMenu>
                    </div>
                </div>
            </header>

            {breadcrumbs.length > 0 ? (
                <div className="mx-auto flex w-full max-w-7xl items-center gap-3 px-4 pt-4 sm:px-6 lg:pt-5">
                    {backBreadcrumb?.href ? (
                        <Button
                            asChild
                            variant="outline"
                            size="sm"
                            className="h-8 shrink-0 rounded-full border-[var(--student-border)] bg-[var(--student-surface)] px-2.5"
                        >
                            <Link href={backBreadcrumb.href} prefetch>
                                <ArrowLeft className="size-4" />
                                <span className="hidden sm:inline">
                                    {t('common.actions.back')}
                                </span>
                            </Link>
                        </Button>
                    ) : null}

                    <Breadcrumb className="min-w-0 flex-1">
                        <BreadcrumbList className="flex-nowrap overflow-hidden">
                            {breadcrumbs.map((breadcrumb, index) => {
                                const isLast = index === breadcrumbs.length - 1;

                                return (
                                    <Fragment
                                        key={`${breadcrumb.title}-${index}`}
                                    >
                                        <BreadcrumbItem className="min-w-0 shrink">
                                            {isLast || !breadcrumb.href ? (
                                                <BreadcrumbPage className="block max-w-44 truncate sm:max-w-64 lg:max-w-96">
                                                    {breadcrumb.title}
                                                </BreadcrumbPage>
                                            ) : (
                                                <BreadcrumbLink asChild>
                                                    <Link
                                                        href={breadcrumb.href}
                                                        prefetch
                                                        className="block max-w-32 truncate sm:max-w-48 lg:max-w-72"
                                                    >
                                                        {breadcrumb.title}
                                                    </Link>
                                                </BreadcrumbLink>
                                            )}
                                        </BreadcrumbItem>
                                        {!isLast ? (
                                            <BreadcrumbSeparator className="shrink-0" />
                                        ) : null}
                                    </Fragment>
                                );
                            })}
                        </BreadcrumbList>
                    </Breadcrumb>
                </div>
            ) : null}

            <main className="student-page student-page-enter mx-auto w-full max-w-7xl px-4 pt-6 pb-[calc(5.5rem+env(safe-area-inset-bottom))] sm:px-6 md:pb-8 lg:py-8">
                {children}
            </main>

            <nav className="student-bottom-nav fixed inset-x-0 bottom-0 z-30 border-t px-4 pt-2 shadow-lg backdrop-blur-xl md:hidden">
                <div className="mx-auto grid max-w-md grid-cols-5 gap-1">
                    {navigationItems.map((item) => {
                        const Icon = item.icon;
                        const isActive = isNavigationActive(item.href);

                        return (
                            <Button
                                key={item.label}
                                asChild
                                variant="ghost"
                                className={cn(
                                    'student-bottom-nav-item h-12 min-w-0 flex-col gap-1 rounded-2xl px-1 text-[11px]',
                                    isActive && 'font-semibold',
                                )}
                                data-active={isActive}
                            >
                                <Link
                                    href={item.href}
                                    prefetch
                                    aria-current={isActive ? 'page' : undefined}
                                >
                                    <Icon className="size-4" />
                                    <span className="max-w-full truncate">
                                        {item.label}
                                    </span>
                                </Link>
                            </Button>
                        );
                    })}
                </div>
            </nav>
        </div>
    );
}

function buildStudentBreadcrumbs({
    currentPath,
    pageProps,
    t,
}: {
    currentPath: string;
    pageProps: Record<string, unknown>;
    t: (key: string, replacements?: Record<string, unknown>) => string;
}): StudentBreadcrumb[] {
    const homePath = studentHome.url();

    if (currentPath === homePath) {
        return [];
    }

    const breadcrumbs: StudentBreadcrumb[] = [
        { title: t('layout.nav.home'), href: studentHome() },
    ];

    if (currentPath.startsWith(studentClassesIndex.url())) {
        return classBreadcrumbs(currentPath, pageProps, t, breadcrumbs);
    }

    if (currentPath.startsWith(studentAssignmentsIndex.url())) {
        return assignmentBreadcrumbs(currentPath, pageProps, t, breadcrumbs);
    }

    if (currentPath.startsWith(studentFeedbackIndex.url())) {
        return feedbackBreadcrumbs(currentPath, pageProps, t, breadcrumbs);
    }

    if (currentPath.startsWith(studentProgressIndex.url())) {
        breadcrumbs.push({ title: t('layout.nav.progress') });

        return breadcrumbs;
    }

    if (currentPath.startsWith('/lms/student/quiz-attempts/')) {
        breadcrumbs.push({
            title: t('layout.nav.assignments'),
            href: studentAssignmentsIndex(),
        });
        breadcrumbs.push({ title: t('head') });

        return breadcrumbs;
    }

    if (currentPath.startsWith(profileEdit.url())) {
        breadcrumbs.push({ title: t('head_title') });

        return breadcrumbs;
    }

    return breadcrumbs;
}

function classBreadcrumbs(
    currentPath: string,
    pageProps: Record<string, unknown>,
    t: (key: string, replacements?: Record<string, unknown>) => string,
    breadcrumbs: StudentBreadcrumb[],
): StudentBreadcrumb[] {
    const classesPath = studentClassesIndex.url();
    const classroom = recordProp(pageProps.classroom);
    const classroomId = stringProp(classroom, 'id');
    const classroomName = stringProp(classroom, 'name');

    breadcrumbs.push({
        title: t('layout.nav.classes'),
        href: currentPath === classesPath ? undefined : studentClassesIndex(),
    });

    if (!classroomId) {
        return breadcrumbs;
    }

    const classroomHref = studentClassShow(classroomId);
    const classroomPath = studentClassShow.url(classroomId);
    const course = recordProp(pageProps.course);
    const lesson = recordProp(pageProps.lesson);
    const quiz = recordProp(recordProp(pageProps.quiz)?.quiz);
    const courseId = stringProp(course, 'id');
    const lessonId = stringProp(lesson, 'id');
    const quizTitle = stringProp(quiz, 'title');

    breadcrumbs.push({
        title: classroomName ?? t('layout.nav.classes'),
        href: currentPath === classroomPath ? undefined : classroomHref,
    });

    if (courseId) {
        breadcrumbs.push({
            title: stringProp(course, 'title') ?? t('layout.nav.classes'),
            href: currentPath.includes('/courses/')
                ? undefined
                : studentCourseShow([classroomId, courseId]),
        });
    }

    if (lessonId) {
        breadcrumbs.push({
            title: stringProp(lesson, 'title') ?? t('head'),
            href: currentPath.includes('/lessons/')
                ? undefined
                : studentLessonShow([classroomId, lessonId]),
        });
    }

    if (currentPath.includes('/quizzes/')) {
        breadcrumbs.push({ title: quizTitle ?? t('head') });
    }

    return breadcrumbs;
}

function assignmentBreadcrumbs(
    currentPath: string,
    pageProps: Record<string, unknown>,
    t: (key: string, replacements?: Record<string, unknown>) => string,
    breadcrumbs: StudentBreadcrumb[],
): StudentBreadcrumb[] {
    const assignmentsPath = studentAssignmentsIndex.url();
    const assignment = recordProp(pageProps.assignment);
    const assignmentId = stringProp(assignment, 'id');
    const quiz = recordProp(recordProp(pageProps.quiz)?.quiz);

    breadcrumbs.push({
        title: t('layout.nav.assignments'),
        href:
            currentPath === assignmentsPath
                ? undefined
                : studentAssignmentsIndex(),
    });

    if (assignmentId) {
        breadcrumbs.push({
            title: stringProp(assignment, 'title') ?? t('head'),
            href: currentPath.includes('/quiz/')
                ? studentAssignmentShow(assignmentId)
                : undefined,
        });
    }

    if (currentPath.includes('/quiz/')) {
        breadcrumbs.push({ title: stringProp(quiz, 'title') ?? t('head') });
    }

    return breadcrumbs;
}

function feedbackBreadcrumbs(
    currentPath: string,
    pageProps: Record<string, unknown>,
    t: (key: string, replacements?: Record<string, unknown>) => string,
    breadcrumbs: StudentBreadcrumb[],
): StudentBreadcrumb[] {
    const feedbackPath = studentFeedbackIndex.url();
    const grade = recordProp(pageProps.grade);

    breadcrumbs.push({
        title: t('layout.nav.feedback'),
        href: currentPath === feedbackPath ? undefined : studentFeedbackIndex(),
    });

    if (grade) {
        breadcrumbs.push({
            title: stringProp(grade, 'assignmentTitle') ?? t('head'),
        });
    }

    return breadcrumbs;
}

function recordProp(value: unknown): StudentRecord | null {
    return value !== null && typeof value === 'object'
        ? (value as StudentRecord)
        : null;
}

function stringProp(record: StudentRecord | null, key: string): string | null {
    const value = record?.[key];

    return typeof value === 'string' && value.trim() !== '' ? value : null;
}
