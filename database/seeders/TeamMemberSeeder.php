<?php

namespace Database\Seeders;

use App\Models\TeamMember;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

final class TeamMemberSeeder extends Seeder
{
    public function run(): void
    {
        $members = json_decode(File::get(resource_path('data/team.json')), true, flags: JSON_THROW_ON_ERROR);
        foreach ($members as $member) {
            // Local edits win; importing the bundle never resets an existing profile.
            $profile = TeamMember::query()->firstOrCreate(['slot' => $member['slot']], $member);
            // A teammate may have the same profile but none of the original private uploads.
            if ($profile->nim === $member['nim'] && $profile->photo_path && ! str_starts_with($profile->photo_path, 'bundled:') && ! Storage::disk('local')->exists($profile->photo_path)) {
                $profile->update(['photo_path' => $member['photo_path']]);
            }
        }
    }
}
