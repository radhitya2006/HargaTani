<?php

namespace App\Http\Controllers;

use App\Models\TeamMember;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

final class TeamMemberController extends Controller
{
    public function index(): View
    {
        return view('team.edit', ['members' => TeamMember::query()->orderBy('slot')->get()->keyBy('slot')]);
    }

    public function update(Request $request, int $slot): RedirectResponse
    {
        $data = $request->validateWithBag('member'.$slot, [
            'name' => ['required', 'string', 'max:120'],
            'nim' => ['required', 'string', 'max:40'],
            'role' => ['required', 'string', 'max:200'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'extensions:jpg,jpeg,png,webp', 'max:5120', 'dimensions:max_width=6000,max_height=6000'],
            'remove_photo' => ['sometimes', 'boolean'],
        ], ['photo.*' => 'Gunakan foto JPG, PNG, atau WebP maksimal 5 MB dan 6.000 piksel per sisi.'], [
            'name' => 'nama lengkap', 'nim' => 'NIM', 'role' => 'peran',
        ]);
        $member = TeamMember::query()->firstOrNew(['slot' => $slot]);
        $previous = $member->photo_path;
        $path = null;
        if ($request->hasFile('photo')) {
            $path = $request->file('photo')->store('team', 'local');
            if ($path === false) {
                throw ValidationException::withMessages(['photo' => 'Foto gagal disimpan. Silakan coba lagi.'])->errorBag('member'.$slot);
            }
        }
        $member->name = $data['name'];
        $member->nim = $data['nim'];
        $member->role = $data['role'];
        $member->photo_path = $path ?? ($request->boolean('remove_photo') ? null : $previous);
        try {
            $member->save();
        } catch (Throwable $exception) {
            if ($path) {
                Storage::disk('local')->delete($path);
            }
            throw $exception;
        }
        if ($previous && ! str_starts_with($previous, 'bundled:') && $previous !== $member->photo_path) {
            Storage::disk('local')->delete($previous);
        }

        return redirect(route('admin.team.index').'#anggota-'.$slot)->with('status', 'Profil anggota '.$slot.' disimpan dan tampil di beranda.');
    }

    public function destroy(int $slot): RedirectResponse
    {
        $member = TeamMember::query()->where('slot', $slot)->firstOrFail();
        $path = $member->photo_path;
        $member->delete();
        if ($path && ! str_starts_with($path, 'bundled:')) {
            Storage::disk('local')->delete($path);
        }

        return redirect(route('admin.team.index').'#anggota-'.$slot)->with('status', 'Profil anggota dikosongkan.');
    }

    public function photo(int $slot): StreamedResponse|BinaryFileResponse
    {
        $member = TeamMember::query()->where('slot', $slot)->firstOrFail();
        if (str_starts_with($member->photo_path ?? '', 'bundled:')) {
            $file = basename(substr($member->photo_path, 8));
            $path = public_path('images/team/'.$file);
            abort_unless(is_file($path), 404);

            return response()->file($path, ['Cache-Control' => 'public, max-age=3600', 'X-Content-Type-Options' => 'nosniff']);
        }
        abort_unless($member->photo_path && Storage::disk('local')->exists($member->photo_path), 404);

        return Storage::disk('local')->response($member->photo_path, headers: ['Cache-Control' => 'public, max-age=3600', 'X-Content-Type-Options' => 'nosniff']);
    }
}
