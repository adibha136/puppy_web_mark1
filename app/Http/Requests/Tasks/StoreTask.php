<?php

namespace App\Http\Requests\Tasks;

use Carbon\Carbon;
use App\Models\Task;
use App\Models\Project;
use App\Models\TaskboardColumn;
use App\Models\ProjectMilestone;
use App\Http\Requests\CoreRequest;
use App\Models\TaskSetting;
use App\Traits\CustomFieldsRequestTrait;

class StoreTask extends CoreRequest
{
    use CustomFieldsRequestTrait;

    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        $project = request('project_id') ? Project::findOrFail(request('project_id')) : null;

        if(!is_null($this->milestone_id))
        {
            $milestone = ProjectMilestone::findOrFail($this->milestone_id);
            $milestoneEndDate = $milestone->end_date ? Carbon::parse($milestone->end_date) : null;
        }
        else
        {
            $milestoneEndDate = null;
        }


        $setting = company();
        $taskSetting = TaskSetting::first();
        $unassignedPermission = user()->permission('create_unassigned_tasks');

        $user = user();

        $rules = [
            'heading' => 'required',
            'start_date' => 'required|string',
            'priority' => 'required'
        ];

        $waitingApproval = TaskboardColumn::waitingForApprovalColumn();
        if($project == null){
            $rules['board_column_id'] = 'not_in:' . $waitingApproval->id;
        }else{
            if($project->need_approval_by_admin == 0) {
                $rules['board_column_id'] = 'not_in:' . $waitingApproval->id;
            }
        }


        if(in_array('client', user_roles()) || $taskSetting->project_required == 'yes')
        {
            $rules['project_id'] = 'required';
        }

        if(!$this->has('without_duedate'))
        {
            $rules['due_date'] = 'required|string';
        }


        if (request()->has('project_id') && request()->project_id != 'all' && request()->project_id != '') {
            $rules['start_date'] = 'required|string';
        }
        else {
            $rules['start_date'] = 'required|string';
        }

        if ($this->has('dependent') && $this->dependent_task_id != '') {
            $rules['start_date'] = 'required|string';
        }

        $rules['user_id.0'] = 'required_with:is_private';

        if ($unassignedPermission != 'all') {
            $rules['user_id.0'] = 'required';
        }

        $rules['dependent_task_id'] = 'required_with:dependent';

        if ($this->has('repeat')) {
            $rules['repeat_cycles'] = 'required|numeric';
            $rules['repeat_count'] = 'required|numeric';
        }

        if ($this->has('set_time_estimate')) {
            $rules['estimate_hours'] = 'required|integer|min:0';
            $rules['estimate_minutes'] = 'required|integer|min:0';
        }

        $rules = $this->customFieldRules($rules);

        return $rules;
    }

    public function messages()
    {
        $project = request('project_id') ? Project::findOrFail(request('project_id')) : null;

        return [
            'project_id.required' => __('messages.chooseProject'),
            'due_date.after_or_equal' => __('messages.taskAfterDateValidation'),
            'due_date.before_or_equal' => __('messages.taskBeforeDateValidation'),
            'board_column_id.not_in' => $project == null ? __('messages.selectAnotherStatus') : __('messages.selectStatus'),
        ];
    }

    public function attributes()
    {
        $attributes = [
            'user_id.0' => __('modules.tasks.assignTo'),
            'dependent_task_id' => __('modules.tasks.dependentTask'),
            'board_column_id' => __('modules.tasks.status'),
        ];

        $attributes = $this->customFieldsAttributes($attributes);

        return $attributes;
    }

}
