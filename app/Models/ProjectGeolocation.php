<?php

namespace App\Models;

use App\Traits\HasCompany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * App\Models\ProjectGeolocation
 *
 * @property int $id
 * @property string $location_name
 * @property string|null $latitude
 * @property string|null $longitude
 * @property string|null $description
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property int|null $added_by
 * @property int|null $last_updated_by
 * @property-read \Illuminate\Database\Eloquent\Collection|\App\Models\Project[] $projects
 * @property-read int|null $projects_count
 * @method static \Illuminate\Database\Eloquent\Builder|ProjectGeolocation newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|ProjectGeolocation newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder|ProjectGeolocation query()
 * @method static \Illuminate\Database\Eloquent\Builder|ProjectGeolocation whereAddedBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder|ProjectGeolocation whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder|ProjectGeolocation whereDescription($value)
 * @method static \Illuminate\Database\Eloquent\Builder|ProjectGeolocation whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder|ProjectGeolocation whereLastUpdatedBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder|ProjectGeolocation whereLatitude($value)
 * @method static \Illuminate\Database\Eloquent\Builder|ProjectGeolocation whereLocationName($value)
 * @method static \Illuminate\Database\Eloquent\Builder|ProjectGeolocation whereLongitude($value)
 * @method static \Illuminate\Database\Eloquent\Builder|ProjectGeolocation whereUpdatedAt($value)
 * @property int|null $company_id
 * @property-read \App\Models\Company|null $company
 * @method static \Illuminate\Database\Eloquent\Builder|ProjectGeolocation whereCompanyId($value)
 * @mixin \Eloquent
 */
class ProjectGeolocation extends BaseModel
{
    use HasCompany;

    protected $table = 'project_geolocations';
    protected $default = ['id', 'location_name'];

    protected $casts = [
        'latitude' => 'decimal:8',
        'longitude' => 'decimal:8',
    ];

    public function projects(): HasMany
    {
        return $this->hasMany(Project::class, 'geolocation_id');
    }

    public static function allGeolocations()
    {
        if (user()->permission('view_project_geolocation') == 'all') {
            return ProjectGeolocation::all();
        } else {
            return ProjectGeolocation::where('added_by', user()->id)->get();
        }
    }
}