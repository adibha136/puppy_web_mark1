<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Contracts\Queue\ShouldQueue;
use App\Models\Task;
use App\Models\ProjectTimeLog;
use Barryvdh\DomPDF\Facade\Pdf;

class TaskCompletionMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public $task;
    public $timeLogs;
    public $totalHours;
    public $assignedUsers;
    public $pdfContent;

    public function __construct(Task $task)
    {
        $this->task = $task->loadMissing('project', 'users');
        
        $this->timeLogs = ProjectTimeLog::where('task_id', $task->id)
            ->where('approved', 1)
            ->orderBy('start_time', 'asc')
            ->get();
        
        $this->assignedUsers = $task->users;
        $this->calculateTotalHours();
        $this->generatePDF();
    }

    private function calculateTotalHours()
    {
        $totalMinutes = 0;
        
        foreach ($this->timeLogs as $log) {
            if ($log->end_time && $log->start_time) {
                $minutes = $log->start_time->diffInMinutes($log->end_time);
                $totalMinutes += $minutes;
            }
        }
        
        $hours = intval($totalMinutes / 60);
        $minutes = $totalMinutes % 60;
        $this->totalHours = sprintf('%02d:%02d', $hours, $minutes);
    }

    private function generatePDF()
    {
        $data = [
            'task' => $this->task,
            'timeLogs' => $this->timeLogs,
            'totalHours' => $this->totalHours,
            'assignedUsers' => $this->assignedUsers,
            'signatureImage' => $this->task->signature_image,
        ];
        
        $this->pdfContent = Pdf::loadView('pdfs.task_completion_report', $data)
            ->output();
    }

    public function build()
    {
        $mail = $this->subject('Task Completion Report - ' . $this->task->heading)
            ->view('mail.task.completion')
            ->attachData(
                $this->pdfContent,
                'task_completion_' . $this->task->id . '.pdf',
                ['mime' => 'application/pdf']
            );

        return $mail;
    }
}
