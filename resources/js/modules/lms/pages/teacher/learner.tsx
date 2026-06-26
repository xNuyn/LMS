import { Head } from '@inertiajs/react';
import { UserRound } from 'lucide-react';
import {
    Card,
    CardContent,
    CardHeader,
    CardTitle,
} from '@/shared/components/ui/card';
import { useTranslation } from '@/shared/hooks/use-translation';

type LearnerProps = {
    learner: { name: string; email: string };
    progress: Array<{
        id: string;
        classroomName?: string | null;
        completionRate: number;
        status: string;
    }>;
};

export default function TeacherLearner({ learner, progress }: LearnerProps) {
    const { t } = useTranslation();

    return (
        <>
            <Head title={learner.name} />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <div>
                    <h1 className="text-2xl font-semibold tracking-normal">
                        {learner.name}
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        {learner.email}
                    </p>
                </div>
                <Card className="rounded-lg">
                    <CardHeader>
                        <CardTitle className="flex items-center gap-2 text-base">
                            <UserRound className="size-4" />
                            {t('progress.title')}
                        </CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-3">
                        {progress.map((item) => (
                            <div
                                key={item.id}
                                className="rounded-md border p-3 text-sm"
                            >
                                <div className="font-medium">
                                    {item.classroomName}
                                </div>
                                <div className="text-muted-foreground">
                                    {item.completionRate}% · {item.status}
                                </div>
                            </div>
                        ))}
                    </CardContent>
                </Card>
            </div>
        </>
    );
}
