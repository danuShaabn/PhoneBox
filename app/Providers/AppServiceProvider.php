<?php

namespace App\Providers;

use Aws\CommandInterface;
use Carbon\CarbonImmutable;
use Illuminate\Filesystem\AwsS3V3Adapter;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use LogicException;
use Psr\Http\Message\RequestInterface;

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
        $this->configureR2Storage();
        $this->configureDefaults();
    }

    private function configureR2Storage(): void
    {
        if (config('filesystems.public_disk_driver') !== 'r2') {
            return;
        }

        $disk = Storage::disk('public');

        if (! $disk instanceof AwsS3V3Adapter) {
            throw new LogicException('The public R2 disk must use the S3 filesystem adapter.');
        }

        $disk->getClient()->getHandlerList()->appendInit(
            static fn (callable $handler): callable => static function (
                CommandInterface $command,
                ?RequestInterface $request = null,
            ) use ($handler) {
                unset($command['ACL']);

                return $handler($command, $request);
            },
            'remove-r2-acl',
        );
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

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
}
