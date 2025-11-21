<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Task Completion Report</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 20px;
            color: #333;
        }
        .header {
            text-align: center;
            margin-bottom: 30px;
            border-bottom: 3px solid #007bff;
            padding-bottom: 20px;
        }
        .header h1 {
            color: #007bff;
            margin: 0;
        }
        .company-name {
            color: #666;
            font-size: 12px;
            margin-top: 5px;
        }
        .section {
            margin-bottom: 25px;
        }
        .section h2 {
            color: #007bff;
            border-bottom: 2px solid #007bff;
            padding-bottom: 10px;
            font-size: 16px;
        }
        .info-row {
            display: flex;
            margin-bottom: 10px;
            border-bottom: 1px solid #eee;
            padding: 8px 0;
        }
        .info-label {
            font-weight: bold;
            width: 30%;
            color: #007bff;
        }
        .info-value {
            width: 70%;
            color: #333;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }
        table th {
            background-color: #007bff;
            color: white;
            padding: 10px;
            text-align: left;
            font-weight: bold;
            border: 1px solid #007bff;
        }
        table td {
            padding: 10px;
            border: 1px solid #ddd;
            border-left: none;
            border-right: none;
        }
        table tr:nth-child(even) {
            background-color: #f9f9f9;
        }
        .signature-section {
            margin-top: 40px;
            border-top: 2px solid #007bff;
            padding-top: 20px;
        }
        .signature-image {
            max-width: 300px;
            max-height: 150px;
            margin: 20px 0;
            border: 1px solid #ddd;
            padding: 10px;
        }
        .user-list {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            margin-top: 10px;
        }
        .user-badge {
            background-color: #e9ecef;
            padding: 8px 15px;
            border-radius: 20px;
            font-size: 13px;
            color: #333;
            border-left: 4px solid #007bff;
        }
        .total-hours {
            font-size: 20px;
            color: #007bff;
            font-weight: bold;
            padding: 10px;
            background-color: #f0f7ff;
            border-radius: 5px;
            display: inline-block;
            margin: 10px 0;
        }
        .footer {
            margin-top: 40px;
            text-align: center;
            color: #999;
            font-size: 12px;
            border-top: 1px solid #ddd;
            padding-top: 20px;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>Task Completion Report</h1>
        <div class="company-name">{{ config('app.name') }}</div>
    </div>

    <div class="section">
        <h2>Task Information</h2>
        <div class="info-row">
            <div class="info-label">Task Title:</div>
            <div class="info-value">{{ $task->heading }}</div>
        </div>
        <div class="info-row">
            <div class="info-label">Project:</div>
            <div class="info-value">{{ $task->project->project_name ?? 'N/A' }}</div>
        </div>
        <div class="info-row">
            <div class="info-label">Task ID:</div>
            <div class="info-value">#{{ $task->id }}</div>
        </div>
        <div class="info-row">
            <div class="info-label">Due Date:</div>
            <div class="info-value">{{ $task->due_date ? $task->due_date->format('Y-m-d') : 'N/A' }}</div>
        </div>
        <div class="info-row">
            <div class="info-label">Completed On:</div>
            <div class="info-value">{{ $task->completed_on ? \Carbon\Carbon::parse($task->completed_on)->format('Y-m-d') : 'N/A' }}</div>
        </div>
        @if($task->description)
        <div class="info-row">
            <div class="info-label">Description:</div>
            <div class="info-value">{{ $task->description }}</div>
        </div>
        @endif
    </div>

    <div class="section">
        <h2>Work Summary</h2>
        <div>Total Working Hours: <div class="total-hours">{{ $totalHours ?? '0:00' }}</div></div>
    </div>

    <div class="section">
        <h2>Team Members</h2>
        <div class="user-list">
            @forelse($assignedUsers as $user)
            <div class="user-badge">{{ $user->name }}</div>
            @empty
            <div class="user-badge">No team members assigned</div>
            @endforelse
        </div>
    </div>

    <div class="section">
        <h2>Time Tracking Details</h2>
        <table>
            <thead>
                <tr>
                    <th>Start Time</th>
                    <th>End Time</th>
                    <th>Duration</th>
                    <th>Notes</th>
                </tr>
            </thead>
            <tbody>
                @forelse($timeLogs as $log)
                <tr>
                    <td>{{ $log->start_time->format('Y-m-d H:i') }}</td>
                    <td>{{ $log->end_time ? $log->end_time->format('Y-m-d H:i') : 'N/A' }}</td>
                    <td>{{ $log->total_hours ?? '0 hrs' }}</td>
                    <td>{{ $log->memo ?? '-' }}</td>
                </tr>
                @empty
                <tr>
                    <td colspan="4" style="text-align: center; color: #999;">No time logs found</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($signatureImage)
    <div class="signature-section">
        <h2>Client Signature</h2>
        <p>Signature received and verified:</p>
        <img src="{{ $signatureImage }}" alt="Client Signature" class="signature-image">
        <p><strong>Signed On:</strong> {{ $task->updated_at->format('Y-m-d H:i:s') }}</p>
    </div>
    @endif

    <div class="footer">
        <p>Generated on {{ now()->format('Y-m-d H:i:s') }}</p>
        <p>{{ config('app.name') }} - All Rights Reserved</p>
    </div>
</body>
</html>
