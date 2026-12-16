<?php

namespace App\Providers;

use App\Models\AdministrativeUnit;
use App\Models\AdminUser;
use App\Models\Announcement;
use App\Models\BudgetEntry;
use App\Models\BudgetReport;
use App\Models\BusinessCategory;
use App\Models\BusinessProduct;
use App\Models\BusinessProfile;
use App\Models\DemographicSnapshot;
use App\Models\DocumentCategory;
use App\Models\Event;
use App\Models\GalleryAlbum;
use App\Models\GalleryItem;
use App\Models\MediaAsset;
use App\Models\NewsCategory;
use App\Models\NewsPost;
use App\Models\PotentialCategory;
use App\Models\PublicDocument;
use App\Models\SiteSetting;
use App\Models\VillageBoundary;
use App\Models\VillageGreeting;
use App\Models\VillageMission;
use App\Models\VillagePotential;
use App\Models\VillageProfile;
use App\Models\VillageVision;
use App\Support\PublicPageCache;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        ResetPassword::createUrlUsing(fn ($notifiable, string $token): string => route('admin.password.reset', [
            'token' => $token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ]));

        Gate::before(function ($user, string $ability): ?bool {
            if ($user instanceof AdminUser && $user->hasRole('Super Admin', 'admin')) {
                return true;
            }

            return null;
        });

        RateLimiter::for('admin-login', function (Request $request): Limit {
            $username = strtolower((string) $request->input('username', ''));

            return Limit::perMinute(5)->by($username.'|'.$request->ip());
        });

        RateLimiter::for('public-contact', function (Request $request): Limit {
            return Limit::perMinutes(10, 3)->by($request->ip());
        });

        RateLimiter::for('public-download', function (Request $request): Limit {
            return Limit::perMinute(30)->by($request->ip());
        });

        RateLimiter::for('public-search', function (Request $request): Limit {
            return Limit::perMinute(20)->by($request->ip());
        });

        RateLimiter::for('letter-submit', function (Request $request): Limit {
            return Limit::perMinutes(10, 10)->by($request->ip());
        });

        RateLimiter::for('letter-track', function (Request $request): Limit {
            return Limit::perMinute(12)->by($request->ip());
        });

        RateLimiter::for('complaint-submit', function (Request $request): Limit {
            return Limit::perMinutes(10, 6)->by($request->ip());
        });

        RateLimiter::for('complaint-track', function (Request $request): Limit {
            return Limit::perMinute(15)->by($request->ip());
        });

        View::composer(['layouts.public', 'pages.*'], function ($view): void {
            ['profile' => $profile, 'settings' => $settings] = $this->safeLoadPublicChrome();

            $view->with('villageProfile', $profile);
            $view->with('searchEnabled', (bool) ($settings['module_search_enabled'] ?? true));
            $view->with('developmentEnabled', (bool) ($settings['module_development_enabled'] ?? false));
            $view->with('apbdesEnabled', (bool) ($settings['module_apbdes_enabled'] ?? false));
            $view->with('serviceGuideEnabled', (bool) ($settings['module_service_guide_enabled'] ?? false));
            $view->with('letterSubmissionEnabled', (bool) ($settings['module_letter_submission_enabled'] ?? true));
            $view->with('complaintsEnabled', (bool) ($settings['module_complaints_enabled'] ?? true));
        });

        View::composer(['layouts.admin', 'layouts.guest-admin', 'admin.*'], function ($view): void {
            ['profile' => $profile] = $this->safeLoadPublicChrome(loadSettings: false);

            $view->with('villageProfile', $profile);

            if (! array_key_exists('adminUser', $view->getData())) {
                $view->with('adminUser', Auth::guard('admin')->user());
            }
        });

        $this->registerPublicCacheInvalidation();
    }

    /**
     * @return array{profile: VillageProfile|null, settings: array<string, mixed>}
     */
    private function safeLoadPublicChrome(bool $loadSettings = true): array
    {
        $attrKey = $loadSettings ? '_memo_public_chrome_full' : '_memo_public_chrome_profile';

        if (app()->bound('request') && request()->attributes->has($attrKey)) {
            /** @var array{profile: VillageProfile|null, settings: array<string, mixed>} $memoized */
            $memoized = request()->attributes->get($attrKey);

            return $memoized;
        }

        try {
            $result = [
                'profile' => VillageProfile::current(),
                'settings' => $loadSettings ? SiteSetting::allCached() : [],
            ];
        } catch (QueryException) {
            $result = [
                'profile' => null,
                'settings' => [],
            ];
        }

        if (app()->bound('request')) {
            request()->attributes->set($attrKey, $result);
        }

        return $result;
    }

    private function registerPublicCacheInvalidation(): void
    {
        $homeModels = [
            AdministrativeUnit::class,
            VillageBoundary::class,
            VillageGreeting::class,
            VillageVision::class,
            VillageMission::class,
            DemographicSnapshot::class,
            NewsPost::class,
            NewsCategory::class,
            Announcement::class,
            Event::class,
            BusinessProfile::class,
            BusinessProduct::class,
            BusinessCategory::class,
            VillagePotential::class,
            PotentialCategory::class,
            PublicDocument::class,
            DocumentCategory::class,
            GalleryAlbum::class,
            GalleryItem::class,
            MediaAsset::class,
        ];

        foreach ($homeModels as $modelClass) {
            $modelClass::saved(static fn () => PublicPageCache::bumpHome());
            $modelClass::deleted(static fn () => PublicPageCache::bumpHome());

            if (in_array(SoftDeletes::class, class_uses_recursive($modelClass), true)) {
                $modelClass::restored(static fn () => PublicPageCache::bumpHome());
            }
        }

        foreach ([BudgetReport::class, BudgetEntry::class] as $budgetModel) {
            $budgetModel::saved(static fn () => PublicPageCache::bumpBudget());
            $budgetModel::deleted(static fn () => PublicPageCache::bumpBudget());
        }
    }
}
