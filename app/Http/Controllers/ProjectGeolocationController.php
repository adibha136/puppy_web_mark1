<?php

namespace App\Http\Controllers;

use App\Helper\Reply;
use App\Http\Requests\Project\StoreProjectGeolocation;
use App\Models\BaseModel;
use App\Models\ProjectGeolocation;

class ProjectGeolocationController extends AccountBaseController
{
    public function create()
    {
        $this->addPermission = user()->permission('manage_project_geolocation');
        abort_403(!in_array($this->addPermission, ['all', 'added']));

        $this->geolocations = ProjectGeolocation::all();
        return view('projects.create_geolocation', $this->data);
    }

    public function store(StoreProjectGeolocation $request)
    {
        $this->addPermission = user()->permission('manage_project_geolocation');
        abort_403(!in_array($this->addPermission, ['all', 'added']));

        $geolocation = new ProjectGeolocation();
        $geolocation->location_name = $request->location_name;
        $geolocation->latitude = $request->latitude;
        $geolocation->longitude = $request->longitude;
        $geolocation->description = $request->description;
        $geolocation->save();

        $geolocations = ProjectGeolocation::all();
        $options = BaseModel::options($geolocations, $geolocation, 'location_name');

        return Reply::successWithData(__('messages.recordSaved'), ['data' => $options]);
    }

    public function edit($id)
    {
        $this->projectGeolocation = ProjectGeolocation::findOrfail($id);
        return view('projects.edit_geolocation', $this->data);
    }

    public function update(StoreProjectGeolocation $request, $id)
    {
        $geolocation = ProjectGeolocation::findOrFail($id);
        $geolocation->location_name = strip_tags($request->location_name);
        $geolocation->latitude = $request->latitude;
        $geolocation->longitude = $request->longitude;
        $geolocation->description = $request->description;
        $geolocation->save();

        $geolocations = ProjectGeolocation::all();
        $options = BaseModel::options($geolocations, null, 'location_name');

        return Reply::successWithData(__('messages.updateSuccess'), ['data' => $options]);
    }

    public function destroy($id)
    {
        ProjectGeolocation::destroy($id);
        $geolocations = ProjectGeolocation::all();
        $options = BaseModel::options($geolocations, null, 'location_name');

        return Reply::successWithData(__('messages.deleteSuccess'), ['data' => $options]);
    }
}