<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreContactInquiryRequest;
use App\Http\Requests\UpdateContactInquiryRequest;
use App\Models\ContactInquiry;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use App\Mail\ContactInquiryReply;
use Throwable;

class ContactInquiryController extends Controller
{
    public function publicStore(StoreContactInquiryRequest $request): JsonResponse
    {
        $inquiry = ContactInquiry::create([
            ...$request->validated(),
            'status' => ContactInquiry::STATUS_NEW,
        ]);

        return response()->json([
            'message' => 'Thank you! Your inquiry has been submitted successfully.',
            'data' => [
                'id' => $inquiry->id,
            ],
        ], 201);
    }

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'integer', Rule::in(array_keys(ContactInquiry::STATUS_LABELS))],
        ]);

        $inquiries = ContactInquiry::query()
            ->when(isset($filters['search']), function ($query) use ($filters) {
                $search = $filters['search'];
                $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', '%' . $search . '%')
                        ->orWhere('email', 'like', '%' . $search . '%')
                        ->orWhere('subject', 'like', '%' . $search . '%');
                });
            })
            ->when(isset($filters['status']), fn ($query) => $query->where('status', $filters['status']))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('contact-inquiries.index', [
            'inquiries' => $inquiries,
            'statuses' => ContactInquiry::STATUS_LABELS,
        ]);
    }

    public function show(ContactInquiry $contactInquiry): View
    {
        if ($contactInquiry->status === ContactInquiry::STATUS_NEW) {
            $contactInquiry->update(['status' => ContactInquiry::STATUS_READ]);
        }

        return view('contact-inquiries.show', [
            'inquiry' => $contactInquiry,
            'statuses' => ContactInquiry::STATUS_LABELS,
        ]);
    }

    public function update(UpdateContactInquiryRequest $request, ContactInquiry $contactInquiry): RedirectResponse
    {
        $contactInquiry->update($request->validated());

        return redirect()
            ->route('contact-inquiries.show', $contactInquiry)
            ->with('success', 'Inquiry status updated successfully.');
    }

    public function destroy(ContactInquiry $contactInquiry): RedirectResponse
    {
        $contactInquiry->delete();

        return redirect()
            ->route('contact-inquiries.index')
            ->with('success', 'Inquiry deleted successfully.');
    }

    public function reply(Request $request, ContactInquiry $contactInquiry): RedirectResponse
    {
        $validated = $request->validate([
            'subject' => ['required', 'string', 'max:255'],
            'message' => ['required', 'string'],
        ]);

        try {
            Mail::to($contactInquiry->email, $contactInquiry->name)
                ->send(new ContactInquiryReply(
                    $contactInquiry,
                    $validated['subject'],
                    $validated['message'],
                ));

            $contactInquiry->update([
                'status' => ContactInquiry::STATUS_REPLIED,
            ]);

            return redirect()
                ->route('contact-inquiries.show', $contactInquiry)
                ->with('success', 'Reply sent successfully to ' . $contactInquiry->email . '.');
        } catch (Throwable $exception) {
            Log::error('Failed to send contact inquiry reply', [
                'inquiry_id' => $contactInquiry->id,
                'email' => $contactInquiry->email,
                'error' => $exception->getMessage(),
            ]);

            return redirect()
                ->route('contact-inquiries.show', $contactInquiry)
                ->withInput()
                ->with('error', 'Could not send the reply. Please check the mail configuration and try again.');
        }
    }
}
