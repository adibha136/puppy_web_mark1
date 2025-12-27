<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\MicrosoftToDoService;
use Illuminate\Console\Command;

class CheckTaskDataStructure extends Command
{
    protected $signature = 'debug:task-structure';
    protected $description = 'Check the data structure of tasks from Microsoft API';

    public function handle()
    {
        $user = User::where('name', 'Selva Kumar')->first();
        \Auth::setUser($user);

        $service = app(MicrosoftToDoService::class);
        $result = $service->fetchAllTodoTasks($user);

        if (!$result['success']) {
            $this->error("Failed to fetch tasks");
            return;
        }

        $tasks = $result['data'] ?? [];
        
        if (empty($tasks)) {
            $this->error("No tasks returned");
            return;
        }

        $this->info("=== First Task Data Structure ===\n");
        $firstTask = $tasks[0];

        $this->line(json_encode($firstTask, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

        $this->info("\n=== Field Types ===");
        foreach ($firstTask as $key => $value) {
            $type = gettype($value);
            if (is_array($value)) {
                $this->line("$key: " . $type . " (keys: " . implode(', ', array_keys($value)) . ")");
            } elseif (is_object($value)) {
                $this->line("$key: " . $type . " (" . get_class($value) . ")");
            } else {
                $this->line("$key: " . $type . " = " . substr((string)$value, 0, 50));
            }
        }

        $this->info("\n=== dueDateTime Content ===");
        $dueDatetime = $firstTask['dueDateTime'] ?? null;
        if ($dueDatetime) {
            $this->line("Type: " . gettype($dueDatetime));
            $this->line("Value: " . json_encode($dueDatetime));
        } else {
            $this->line("NULL or missing");
        }
    }
}
