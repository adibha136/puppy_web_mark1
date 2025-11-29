<?php
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

$task = \App\Models\Task::find(67);
if ($task) {
    echo "Current status: " . $task->status . "\n";
    $task->update(['status' => 'todo']);
    echo "Updated status to: todo\n";
    echo "New status: " . $task->status . "\n";
} else {
    echo "Task not found\n";
}
