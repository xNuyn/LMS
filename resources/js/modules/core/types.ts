export type SelectOption = {
    value: string;
    label: string;
};

export type UserManagementRole = SelectOption;

export type UserManagementItem = {
    id: string;
    name: string;
    email: string;
    status: string;
    privacyLevel: number;
    preferredLocale: string;
    preferredAnswerLanguage: string | null;
    roles: UserManagementRole[];
    lastLoginAt: string | null;
    createdAt: string | null;
    updatedAt: string | null;
    can: {
        view: boolean;
        update: boolean;
        assignRole: boolean;
        suspend: boolean;
    };
};

export type UserManagementFilters = {
    q: string;
    status: string;
    role: string;
    locale: string;
};

export type UserManagementPaginator = {
    data: UserManagementItem[];
    meta: {
        currentPage: number;
        lastPage: number;
        perPage: number;
        from: number | null;
        to: number | null;
        total: number;
    };
    links: {
        previous: string | null;
        next: string | null;
    };
};

export type UserManagementOptions = {
    statuses: SelectOption[];
    roles: SelectOption[];
    roleFilters: SelectOption[];
    locales: SelectOption[];
    answerLanguages: SelectOption[];
    privacyLevels: SelectOption[];
};

export type UserManagementDefaults = {
    name: string;
    email: string;
    password: string;
    role: string;
    status: string;
    privacy_level: string;
    preferred_locale: string;
    preferred_answer_language: string;
};

export type UserManagementStats = {
    total: number;
    active: number;
    suspended: number;
    invited: number;
};

export type UserManagementCan = {
    viewUser: boolean;
    createUser: boolean;
    updateUser: boolean;
    assignRole: boolean;
    suspendUser: boolean;
    updateThisUser?: boolean;
    assignRoleToThisUser?: boolean;
};
