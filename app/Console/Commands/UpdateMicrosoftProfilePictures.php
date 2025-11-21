<?php

namespace App\Console\Commands;

use App\Models\MicrosoftToken;
use App\Models\User;
use GuzzleHttp\Client;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class UpdateMicrosoftProfilePictures extends Command
{
    protected $signature = 'app:update-microsoft-profile-pictures';

    protected $description = 'Fetch and update Microsoft profile pictures for users';

    public function handle()
    {
        try {
            $tokens = MicrosoftToken::where('expires_at', '>', now())->get();
            
            $updatedCount = 0;
            $client = new Client();

            foreach ($tokens as $token) {
                try {
                    $photoResponse = $client->get('https://graph.microsoft.com/v1.0/me/photo/$value', [
                        'headers' => [
                            'Authorization' => 'Bearer ' . $token->access_token,
                            'Accept' => 'image/jpeg',
                        ],
                    ]);

                    $photoData = $photoResponse->getBody()->getContents();
                    if (!empty($photoData)) {
                        $photoBase64 = 'data:image/jpeg;base64,' . base64_encode($photoData);
                        
                        $token->user->update(['image' => $photoBase64]);
                        $updatedCount++;
                    }
                } catch (\Exception $e) {
                    Log::debug('Failed to update Microsoft profile picture for user ' . $token->user_id, [
                        'error' => $e->getMessage()
                    ]);
                }
            }

            $this->info("Updated {$updatedCount} profile pictures");
        } catch (\Exception $e) {
            Log::error('Microsoft profile pictures update command failed', [
                'error' => $e->getMessage()
            ]);
            $this->error('Command failed: ' . $e->getMessage());
        }
    }
}
