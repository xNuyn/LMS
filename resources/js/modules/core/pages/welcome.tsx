import { Head, Link, router, usePage } from '@inertiajs/react';
import { Check, GraduationCap, Languages } from 'lucide-react';
import { useEffect, useState } from 'react';
import { ModeToggle } from '@/shared/components/mode-toggle';
import { Button } from '@/shared/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/shared/components/ui/dropdown-menu';
import { Highlighter } from '@/shared/components/ui/highlighter';
import { RippleButton } from '@/shared/components/ui/ripple-button';
import WorldMap from '@/shared/components/ui/world-map';
import { cn } from '@/shared/lib/utils';
import { dashboard, login } from '@/routes';
import { home as studentHome } from '@/routes/lms/student';
import type { MapConnection } from '@/shared/components/ui/world-map';

type LandingLocale = 'vi' | 'en' | 'ja';

type LandingCopy = {
    title: string;
    login: string;
    dashboard: string;
    studentArea: string;
    language: string;
    headTitle: string;
    copyright: string;
    slogan: {
        open: string;
        middle: string;
        develop: string;
    };
};

const copy = {
    vi: {
        title: 'OpenDev',
        login: 'Đăng nhập',
        dashboard: 'Dashboard',
        studentArea: 'Khu vực học sinh',
        language: 'Ngôn ngữ',
        headTitle: 'Trang chủ',
        copyright: '© 2026 OpenDev. Mọi quyền được bảo lưu.',
        slogan: {
            open: 'Mở khóa tri thức',
            middle: 'kiến tạo',
            develop: 'tương lai',
        },
    },
    en: {
        title: 'OpenDev',
        login: 'Log in',
        dashboard: 'Dashboard',
        studentArea: 'Student area',
        language: 'Language',
        headTitle: 'Home',
        copyright: '© 2026 OpenDev. All rights reserved.',
        slogan: {
            open: 'Unlock knowledge',
            middle: 'shape the',
            develop: 'future',
        },
    },
    ja: {
        title: 'OpenDev',
        login: 'ログイン',
        dashboard: 'ダッシュボード',
        studentArea: '学生エリア',
        language: '言語',
        headTitle: 'ホーム',
        copyright: '© 2026 OpenDev. 無断転載を禁じます。',
        slogan: {
            open: '知をひらき',
            middle: '未来を',
            develop: 'つくる',
        },
    },
} satisfies Record<LandingLocale, LandingCopy>;

const languageOptions: LandingLocale[] = ['vi', 'en', 'ja'];
const languageNames = {
    vi: 'Tiếng Việt',
    en: 'English',
    ja: '日本語',
} satisfies Record<LandingLocale, string>;

const sloganClassName = {
    vi: 'text-[1.75rem] min-[430px]:text-[2rem] sm:text-5xl lg:text-6xl',
    en: 'text-[1.75rem] min-[430px]:text-[2rem] sm:text-5xl lg:text-6xl',
    ja: 'text-[1.625rem] min-[430px]:text-[1.875rem] sm:text-5xl lg:text-6xl',
} satisfies Record<LandingLocale, string>;

const locations = {
    danang: {
        lat: 16.0544,
        lng: 108.2022,
        label: 'Đà Nẵng',
        labelOffset: { x: -36, y: -24 },
    },
    tokyo: {
        lat: 35.6762,
        lng: 139.6503,
        label: 'Tokyo',
        labelOffset: { x: -56, y: -24 },
    },
} satisfies Record<string, MapConnection['start']>;

const mapConnections: MapConnection[] = [
    {
        start: locations.danang,
        end: locations.tokyo,
    },
];

const getStoredLocale = (): LandingLocale => {
    if (typeof window === 'undefined') {
        return 'vi';
    }

    const storedLocale = localStorage.getItem('landing-locale');

    return languageOptions.includes(storedLocale as LandingLocale)
        ? (storedLocale as LandingLocale)
        : 'vi';
};

export default function Welcome() {
    const { auth, name } = usePage().props;
    const [locale, setLocale] = useState<LandingLocale>(getStoredLocale);
    const labels = copy[locale];
    const appName = name || 'Learning Management System';
    const actionUrl = auth.user ? dashboard.url() : login.url();

    useEffect(() => {
        document.documentElement.lang = locale;
        localStorage.setItem('landing-locale', locale);
    }, [locale]);

    return (
        <>
            <Head title={labels.headTitle} />

            <div className="flex min-h-screen flex-col bg-background text-foreground">
                <header className="sticky top-0 z-30 border-b bg-background/90 px-4 py-3 backdrop-blur sm:px-6 lg:px-10">
                    <div className="mx-auto flex max-w-7xl items-center justify-between gap-4">
                        <div className="flex min-w-0 items-center gap-3">
                            <img
                                src="/logo.svg"
                                alt="OpenDev"
                                className="size-9 shrink-0"
                            />
                            <div className="min-w-0">
                                <p className="text-sm font-semibold tracking-normal">
                                    {labels.title}
                                </p>
                                <p className="truncate text-xs text-muted-foreground">
                                    {appName}
                                </p>
                            </div>
                        </div>

                        <nav className="flex shrink-0 items-center gap-2">
                            <DropdownMenu>
                                <DropdownMenuTrigger asChild>
                                    <Button
                                        type="button"
                                        variant="outline"
                                        size="sm"
                                        className="h-9 rounded-full px-3"
                                        aria-label={labels.language}
                                    >
                                        <Languages className="size-4" />
                                        <span className="text-xs font-semibold uppercase">
                                            {locale}
                                        </span>
                                    </Button>
                                </DropdownMenuTrigger>
                                <DropdownMenuContent align="end">
                                    {languageOptions.map((language) => (
                                        <DropdownMenuItem
                                            key={language}
                                            onClick={() => setLocale(language)}
                                        >
                                            <span className="w-6 text-xs font-semibold uppercase">
                                                {language}
                                            </span>
                                            <span>
                                                {languageNames[language]}
                                            </span>
                                            {locale === language && (
                                                <Check className="ml-auto size-4" />
                                            )}
                                        </DropdownMenuItem>
                                    ))}
                                </DropdownMenuContent>
                            </DropdownMenu>

                            <ModeToggle />

                            <Button
                                asChild
                                variant="outline"
                                size="sm"
                                className="h-9 rounded-full px-3"
                                aria-label={labels.studentArea}
                            >
                                <Link href={studentHome()} prefetch>
                                    <GraduationCap className="size-4" />
                                    <span className="hidden md:inline">
                                        {labels.studentArea}
                                    </span>
                                </Link>
                            </Button>

                            <RippleButton
                                type="button"
                                rippleColor="rgba(255,255,255,0.45)"
                                className={cn(
                                    'h-9 rounded-full border-0 bg-foreground px-4 text-sm font-medium text-background shadow-sm hover:bg-foreground/90',
                                    'focus-visible:border-ring focus-visible:ring-3 focus-visible:ring-ring/30 focus-visible:outline-none',
                                )}
                                onClick={() => router.visit(actionUrl)}
                            >
                                {auth.user ? labels.dashboard : labels.login}
                            </RippleButton>
                        </nav>
                    </div>
                </header>

                <main className="flex flex-1 overflow-hidden">
                    <section className="relative isolate flex min-h-[calc(100vh-104px)] w-full items-center justify-center px-4 py-10 sm:px-6 lg:px-10">
                        <div className="absolute inset-0 -z-10 flex items-center justify-center">
                            <WorldMap
                                connections={mapConnections}
                                lineColor="#06b6d4"
                                className="h-full min-h-full w-full rounded-none bg-transparent opacity-65 dark:opacity-55"
                            />
                        </div>

                        <div className="pointer-events-none absolute inset-x-0 top-0 -z-10 h-40 bg-gradient-to-b from-background via-background/75 to-transparent" />
                        <div className="pointer-events-none absolute inset-x-0 bottom-0 -z-10 h-44 bg-gradient-to-t from-background via-background/75 to-transparent" />

                        <div className="relative z-10 mx-auto w-full max-w-5xl text-center">
                            <h1
                                className={cn(
                                    'mx-auto max-w-full leading-tight font-semibold tracking-normal text-balance text-foreground',
                                    sloganClassName[locale],
                                )}
                            >
                                <Highlighter
                                    action="underline"
                                    color="rgba(249, 115, 22, 0.9)"
                                    strokeWidth={1.8}
                                    padding={4}
                                >
                                    {labels.slogan.open}
                                </Highlighter>{' '}
                                {labels.slogan.middle}{' '}
                                <Highlighter
                                    action="highlight"
                                    color="rgba(6, 182, 212, 0.24)"
                                    strokeWidth={1.1}
                                    padding={5}
                                >
                                    <span className="text-cyan-700 dark:text-cyan-300">
                                        {labels.slogan.develop}
                                    </span>
                                </Highlighter>
                            </h1>
                        </div>
                    </section>
                </main>

                <footer className="mt-auto border-t px-4 py-3 text-center text-xs text-muted-foreground sm:px-6 lg:px-10">
                    {labels.copyright}
                </footer>
            </div>
        </>
    );
}
