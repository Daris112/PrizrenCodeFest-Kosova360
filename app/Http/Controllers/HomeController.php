<?php

namespace App\Http\Controllers;

use App\Models\CommunityProjectProposal;
use App\Models\Municipality;
use App\Models\MunicipalityAnnouncement;
use App\Models\User;
use App\Models\VolunteerActivity;
use App\Support\SupportedLocale;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Schema;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        $hasMunicipalities = Schema::hasTable('municipalities');
        $citizenMunicipalityId = auth()->user()?->role === 'citizen' ? auth()->user()->municipality_id : null;

        return view('home', [
            'municipalities' => $hasMunicipalities ? Municipality::query()->active()
                ->when($citizenMunicipalityId !== null, fn (Builder $query) => $query->whereKey($citizenMunicipalityId))
                ->orderBy('name_en')->get(SupportedLocale::localizedNameColumns('municipalities', ['id', 'code'])) : collect(),
            'announcements' => $hasMunicipalities && Schema::hasTable('municipality_announcements')
                ? MunicipalityAnnouncement::query()->visible()
                    ->with(['municipality' => fn (BelongsTo $query) => $query->select(SupportedLocale::localizedNameColumns('municipalities', ['id']))])
                    ->when($citizenMunicipalityId !== null, fn (Builder $query) => $query->where('municipality_id', $citizenMunicipalityId))
                    ->latest('published_at')->limit(3)->get()
                : collect(),
            'platformStats' => [
                'citizens' => Schema::hasTable('users') ? User::query()->where('role', 'citizen')->where('is_active', true)->count() : 0,
                'municipalities' => $hasMunicipalities ? Municipality::query()->active()->count() : 0,
                'activities' => Schema::hasTable('volunteer_activities') ? VolunteerActivity::query()->published()->where('starts_at', '>', now())
                    ->when($citizenMunicipalityId !== null, fn (Builder $query) => $query->where(fn (Builder $local) => $local->whereNull('municipality_id')->orWhere('municipality_id', $citizenMunicipalityId)))->count() : 0,
                'projects' => Schema::hasTable('community_project_proposals') ? CommunityProjectProposal::query()->publiclyVisible()
                    ->when($citizenMunicipalityId !== null, fn (Builder $query) => $query->where('municipality_id', $citizenMunicipalityId))->count() : 0,
            ],
        ]);
    }
}
