export type SampleOption = {
    value: string;
    label: string;
};

export type SampleOptions = {
    statuses: SampleOption[];
    priorities: SampleOption[];
    categories: SampleOption[];
};

export type SampleItem = {
    id: string;
    sampleCode: string;
    title: string;
    summary: string | null;
    status: string;
    priority: string;
    category: string;
    ownerName: string | null;
    dueDate: string | null;
    estimateHours: string;
    isPublic: boolean;
    tags: string[];
    creatorName: string | null;
    createdAt: string | null;
    updatedAt: string | null;
};

export type SampleFilters = {
    q: string;
    status: string;
    priority: string;
    category: string;
    visibility: 'all' | 'public' | 'private';
    view: 'cards' | 'list';
    sort: 'updated' | 'due_date' | 'title';
};

export type SampleStats = {
    total: number;
    active: number;
    blocked: number;
    archived: number;
    dueSoon: number;
    public: number;
};

export type SamplePaginator = {
    data: SampleItem[];
    meta: {
        currentPage: number;
        lastPage: number;
        perPage: number;
        from: number | null;
        to: number | null;
        total: number;
    };
    links: {
        first: string;
        previous: string | null;
        next: string | null;
        last: string;
    };
};

export type SampleFormDefaults = {
    sample_code: string;
    title: string;
    summary: string;
    status: string;
    priority: string;
    category: string;
    owner_name: string;
    due_date: string;
    estimate_hours: string;
    is_public: boolean;
    tag_list: string;
    return_to: 'detail' | 'list' | 'workbench';
};
