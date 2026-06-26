import AuthLayoutTemplate from '@/modules/core/layouts/auth/auth-simple-layout';

export default function AuthLayout({
    title = '',
    description = '',
    hideHeader = false,
    children,
}: {
    title?: string;
    description?: string;
    hideHeader?: boolean;
    children: React.ReactNode;
}) {
    return (
        <AuthLayoutTemplate
            title={title}
            description={description}
            hideHeader={hideHeader}
        >
            {children}
        </AuthLayoutTemplate>
    );
}
