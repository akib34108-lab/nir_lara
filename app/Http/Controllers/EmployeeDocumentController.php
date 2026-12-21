<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\EmployeeDocument;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class EmployeeDocumentController extends Controller
{
    public function index(): View
    {
        return view('hr.documents.index', [
            'documents' => EmployeeDocument::with('employee')->latest()->paginate(30),
            'employees' => Employee::where('status', 'active')->orderBy('first_name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'employee_id' => ['required', 'exists:employees,id'],
            'title' => ['required', 'string', 'max:255'],
            'document_type' => ['required', 'string', 'max:100'],
            'document' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,doc,docx', 'max:10240'],
        ]);

        $file = $validated['document'];
        $path = $file->store('hr/employees/'.$validated['employee_id'].'/documents', 'local');
        if ($path === false) {
            throw new \RuntimeException('The employee document could not be stored.');
        }
        EmployeeDocument::create([
            'employee_id' => $validated['employee_id'],
            'title' => $validated['title'],
            'document_type' => $validated['document_type'],
            'storage_path' => $path,
            'original_name' => $file->getClientOriginalName(),
            'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
            'uploaded_by' => $request->user()->id,
        ]);

        return back()->with('success', 'Employee document uploaded to private storage.');
    }

    public function download(EmployeeDocument $employeeDocument)
    {
        return Storage::disk('local')->download($employeeDocument->storage_path, $employeeDocument->original_name);
    }

    public function destroy(EmployeeDocument $employeeDocument): RedirectResponse
    {
        $disk = Storage::disk('local');
        if ($disk->exists($employeeDocument->storage_path) && !$disk->delete($employeeDocument->storage_path)) {
            throw new \RuntimeException('The employee document could not be deleted from private storage.');
        }
        $employeeDocument->delete();

        return back()->with('success', 'Employee document deleted.');
    }
}
