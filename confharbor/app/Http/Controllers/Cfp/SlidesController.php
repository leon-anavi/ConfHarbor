<?php

namespace App\Http\Controllers\Cfp;

use App\Http\Controllers\Controller;
use App\Models\Proposal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class SlidesController extends Controller
{
    public function store(Request $request, Proposal $proposal)
    {
        $this->authorizeUpload($request, $proposal);
        $request->validate([
            'slides' => ['nullable', $proposal->slides_path ? 'sometimes' : 'required', 'file', 'mimes:pdf', 'extensions:pdf', 'max:'.(config('confharbor.max_slides_mb') * 1024)],
            'slides_public' => 'boolean',
        ]);

        if ($file = $request->file('slides')) {
            $old = $proposal->slides_path;
            $proposal->slides_path = $file->store('slides/'.$proposal->id);
            $proposal->slides_name = mb_substr($file->getClientOriginalName(), 0, 191);
            if ($old) {
                Storage::delete($old);
            }
        }
        $proposal->slides_public = $request->boolean('slides_public');
        $proposal->save();

        return back()->with('success', __('Slides saved.'));
    }

    public function show(Request $request, Proposal $proposal)
    {
        $user = $request->user();
        abort_unless($proposal->hasSpeaker($user) || $user->roleFor($proposal->event) === 'organiser', 404);
        abort_unless($proposal->slides_path && Storage::exists($proposal->slides_path), 404);

        return Storage::download($proposal->slides_path, $proposal->slides_name);
    }

    public function destroy(Request $request, Proposal $proposal)
    {
        $this->authorizeUpload($request, $proposal);
        if ($proposal->slides_path) {
            Storage::delete($proposal->slides_path);
        }
        $proposal->slides_path = $proposal->slides_name = null;
        $proposal->save();

        return back()->with('success', __('Slides removed.'));
    }

    /** Slides can only be uploaded for accepted talks. */
    private function authorizeUpload(Request $request, Proposal $proposal): void
    {
        abort_unless($proposal->hasSpeaker($request->user()), 404);
        abort_unless($proposal->statusForSpeaker() === 'accepted', 403);
    }
}
