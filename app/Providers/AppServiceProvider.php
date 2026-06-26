<?php

namespace App\Providers;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Modules\Core\Models\Company;
use Modules\Core\Models\User;
use Modules\LMS\Models\Course;
use Modules\LMS\Models\Lesson;
use Modules\LMS\Models\QuestionBankQuestion;
use Modules\LMS\Models\Quiz;
use Modules\LMS\Models\Submission;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureFactoryNameGuesses();
        $this->configureDefaults();
        $this->configureMorphMap();
    }

    /**
     * Resolve factories for module models while keeping factories in the Laravel default directory.
     */
    protected function configureFactoryNameGuesses(): void
    {
        /**
         * @param  class-string<Model>  $modelName
         * @return class-string<Factory<Model>>
         */
        Factory::guessFactoryNamesUsing(function (string $modelName): string {
            $classBaseName = class_basename($modelName);

            /** @var class-string<Factory<Model>> $factoryClass */
            $factoryClass = match (true) {
                default => 'Database\\Factories\\'.$classBaseName.'Factory',
            };

            return $factoryClass;
        });

        /**
         * @return class-string<Model>
         */
        Factory::guessModelNamesUsing(function (Factory $factory): string {
            $factoryClass = $factory::class;
            $classBaseName = Str::replaceLast('Factory', '', class_basename($factoryClass));

            /** @var class-string<Model> $modelClass */
            $modelClass = match (true) {
                default => 'Modules\\Core\\Models\\'.$classBaseName,
            };

            return $modelClass;
        });
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        Model::shouldBeStrict(! app()->isProduction());

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }

    /**
     * Preserve compatibility with legacy polymorphic values if data was created pre-module refactor.
     */
    protected function configureMorphMap(): void
    {
        Relation::morphMap([
            'App\\Models\\Company' => Company::class,
            'App\\Models\\User' => User::class,
            'lms_course' => Course::class,
            'lms_lesson' => Lesson::class,
            'lms_question_bank_question' => QuestionBankQuestion::class,
            'lms_quiz' => Quiz::class,
            'lms_submission' => Submission::class,
        ]);
    }
}
