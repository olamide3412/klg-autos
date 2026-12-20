<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ContactMessageController extends Controller
{
    public function index(Request $request)
    {
        $filter = $request->string('status')->toString();

        $query = ContactMessage::latest();
        if ($filter === 'unread') {
            $query->where('is_read', false);
        } elseif (in_array($filter, ['new', 'read', 'replied'], true)) {
            $query->where('status', $filter);
        }

        return Inertia::render('Auth/Messages/Index', [
            'messages' => $query->paginate(20)->withQueryString(),
            'filter' => $filter,
            'unreadCount' => ContactMessage::where('is_read', false)->count(),
        ]);
    }

    public function update(Request $request, ContactMessage $contactMessage)
    {
        $validated = $request->validate([
            'status' => 'required|in:new,read,replied',
        ]);

        $contactMessage->update([
            'status' => $validated['status'],
            'is_read' => $validated['status'] !== 'new',
        ]);

        return redirect()->back()->with('success', 'Message status updated.');
    }

    public function destroy(ContactMessage $contactMessage)
    {
        $contactMessage->delete();

        return redirect()->back()->with('success', 'Message deleted.');
    }
}
