<?php

namespace App\Http\Controllers;

use App\Models\ExternalProperty;
use App\Models\ExternalPropertyDetail;
use App\Models\Sites;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class ExternalPropertyController extends Controller
{
    /**
     * Display a listing of external properties.
     */
    public function index()
    {
        $externalProperties = ExternalProperty::with([
            'site',
            'creator',
            'updater'
        ])
            ->latest()
            ->paginate(10);

        return view('externalproperty.index', compact('externalProperties'));
    }

    /**
     * Show the form for creating a new external property.
     */
    public function create()
    {
        $sites = Sites::orderBy('id', 'desc')->get();

        return view('externalproperty.create', [
            'sites' => $sites,
            'categories' => ExternalProperty::CATEGORIES,
        ]);
    }

    /**
     * Store a newly created external property.
     */
    public function store(Request $request)
    {
        $propertyInputs = $request->input('properties', []);
        if (is_array($propertyInputs)) {
            foreach ($propertyInputs as $index => $propertyInput) {
                if (is_array($propertyInput) && isset($propertyInput['property_code']) && is_string($propertyInput['property_code'])) {
                    $propertyInputs[$index]['property_code'] = trim($propertyInput['property_code']);
                }
            }
            $request->merge(['properties' => $propertyInputs]);
        }

        $validated = $request->validate([
            'site_id' => [
                'required',
                'exists:sites,id',
            ],
            'properties' => [
                'required',
                'array',
                'min:1',
                'max:20',
            ],
            'properties.*.property_code' => [
                'required',
                'string',
                'max:50',
                'distinct',
                Rule::unique('external_properties', 'property_code')
                    ->where('site_id', $request->input('site_id')),
            ],
            'properties.*.property_name' => [
                'required',
                'string',
                'max:255',
            ],
            'properties.*.category' => [
                'required',
                Rule::in(ExternalProperty::CATEGORIES),
            ],
            'properties.*.area' => [
                'required',
                'numeric',
                'min:0',
                'max:99999999.99',
            ],
            'properties.*.area_unit' => [
                'required',
                'string',
                'max:30',
            ],
            'properties.*.length' => [
                'nullable',
                'numeric',
                'min:0',
                'max:99999999.99',
            ],
            'properties.*.width' => [
                'nullable',
                'numeric',
                'min:0',
                'max:99999999.99',
            ],
            'properties.*.dimension_unit' => [
                'required',
                'string',
                'in:ft,m',
            ],
            'properties.*.location' => [
                'nullable',
                'string',
                'max:255',
            ],
            'properties.*.status' => [
                'required',
                'integer',
                'in:1,2,3,4',
            ],
            'properties.*.description' => [
                'nullable',
                'string',
            ],
            'properties.*.details' => [
                'nullable',
                'array',
            ],
            'properties.*.details.*.field_name' => [
                'required',
                'string',
                'max:100',
            ],
            'properties.*.details.*.field_value' => [
                'nullable',
                'string',
            ],
            'properties.*.document_title' => [
                'nullable',
                'string',
                'max:255',
            ],
            'properties.*.document_type' => [
                'nullable',
                'string',
                'max:50',
            ],
            'properties.*.document' => [
                'nullable',
                'file',
                'mimes:jpg,jpeg,png,pdf,doc,docx',
                'max:5120',
            ],
        ]);

        $normalizedCodes = array_map(
            fn ($property) => strtolower($property['property_code']),
            $validated['properties']
        );
        if (count(array_unique($normalizedCodes)) !== count($normalizedCodes)) {
            throw ValidationException::withMessages([
                'properties' => 'Property codes must be unique within the batch.',
            ]);
        }

        $storedPaths = [];
        try {
            DB::transaction(function () use ($request, $validated, &$storedPaths) {
                foreach ($validated['properties'] as $index => $propertyData) {
                    $filePath = null;
                    if ($request->hasFile("properties.$index.document")) {
                        $filePath = $request->file("properties.$index.document")
                            ->store('external-properties', 'public');
                        $storedPaths[] = $filePath;
                    }

                    $externalProperty = ExternalProperty::create([
                        'site_id' => $validated['site_id'],
                        'property_code' => trim($propertyData['property_code']),
                        'property_name' => $propertyData['property_name'],
                        'category' => $propertyData['category'],
                        'area' => $propertyData['area'],
                        'area_unit' => $propertyData['area_unit'],
                        'length' => $propertyData['length'] ?? null,
                        'width' => $propertyData['width'] ?? null,
                        'dimension_unit' => $propertyData['dimension_unit'],
                        'location' => $propertyData['location'] ?? null,
                        'status' => $propertyData['status'],
                        'description' => $propertyData['description'] ?? null,
                        'document_title' => $propertyData['document_title'] ?? null,
                        'document_type' => $propertyData['document_type'] ?? null,
                        'file_path' => $filePath,
                        'created_by' => auth()->id(),
                        'updated_by' => auth()->id(),
                    ]);

                    foreach ($propertyData['details'] ?? [] as $detail) {
                        $externalProperty->details()->create([
                            'field_name' => $detail['field_name'],
                            'field_value' => $detail['field_value'] ?? null,
                        ]);
                    }
                }
            });
        } catch (Throwable $exception) {
            foreach ($storedPaths as $storedPath) {
                if (! Storage::disk('public')->delete($storedPath)) {
                    throw new RuntimeException('An uploaded property document could not be removed after the batch failed.', 0, $exception);
                }
            }

            throw $exception;
        }

        $propertyCount = count($validated['properties']);
        $message = $propertyCount === 1
            ? 'External Property created successfully.'
            : $propertyCount.' external properties created successfully.';

        return redirect()
            ->route('external-properties.index')
            ->with('success', $message);
    }

    /**
     * Display the specified external property.
     */
    public function show(ExternalProperty $externalProperty)
    {
        $externalProperty->load([
            'site',
            'creator',
            'updater',
            'details',
        ]);

        return view('externalproperty.show', compact('externalProperty'));
    }

    /**
     * Show the form for editing the specified external property.
     */
    public function edit(ExternalProperty $externalProperty)
    {
        $sites = Sites::orderBy('id', 'desc')->get();

        $externalProperty->load('details');

        return view('externalproperty.edit', [
            'externalProperty' => $externalProperty,
            'sites' => $sites,
            'categories' => ExternalProperty::CATEGORIES,
        ]);
    }

    /**
     * Update the specified external property.
     */
    public function update(Request $request, ExternalProperty $externalProperty)
    {
        $validated = $request->validate([
            'site_id' => [
                'required',
                'exists:sites,id',
            ],

            'property_code' => [
                'required',
                'string',
                'max:50',
                Rule::unique('external_properties', 'property_code')
                    ->where('site_id', $request->site_id)
                    ->ignore($externalProperty->id),
            ],

            'property_name' => [
                'required',
                'string',
                'max:255',
            ],

            'category' => [
                'required',
                Rule::in(array_merge(ExternalProperty::CATEGORIES, [$externalProperty->category])),
            ],

            'area' => [
                'required',
                'numeric',
                'min:0',
                'max:99999999.99',
            ],

            'area_unit' => [
                'required',
                'string',
                'max:30',
            ],

            'length' => [
                'nullable',
                'numeric',
                'min:0',
                'max:99999999.99',
            ],

            'width' => [
                'nullable',
                'numeric',
                'min:0',
                'max:99999999.99',
            ],

            'dimension_unit' => [
                'required',
                'string',
                'in:ft,m',
            ],

            'location' => [
                'nullable',
                'string',
                'max:255',
            ],

            'status' => [
                'required',
                'integer',
                'in:1,2,3,4',
            ],

            'description' => [
                'nullable',
                'string',
            ],

            'details' => [
                'nullable',
                'array',
            ],

            'details.*.field_name' => [
                'required_with:details',
                'string',
                'max:100',
                'distinct',
            ],

            'details.*.field_value' => [
                'nullable',
                'string',
            ],

            'document_title' => [
                'nullable',
                'string',
                'max:255',
            ],

            'document_type' => [
                'nullable',
                'string',
                'max:50',
            ],

            'document' => [
                'nullable',
                'file',
                'mimes:jpg,jpeg,png,pdf,doc,docx',
                'max:5120',
            ],
        ]);

        DB::transaction(function () use (
            $request,
            $validated,
            $externalProperty
        ) {

            $oldFilePath = $externalProperty->file_path;

            $data = [
                'site_id' => $validated['site_id'],
                'property_code' => $validated['property_code'],
                'property_name' => $validated['property_name'],
                'category' => $validated['category'],
                'area' => $validated['area'],
                'area_unit' => $validated['area_unit'],
                'length' => $validated['length'] ?? null,
                'width' => $validated['width'] ?? null,
                'dimension_unit' => $validated['dimension_unit'],
                'location' => $validated['location'] ?? null,
                'status' => $validated['status'],
                'description' => $validated['description'] ?? null,
                'document_title' => $validated['document_title'] ?? null,
                'document_type' => $validated['document_type'] ?? null,
                'updated_by' => auth()->id(),
            ];

            // Upload new document if provided
            if ($request->hasFile('document')) {
                $data['file_path'] = $request->file('document')
                    ->store('external-properties', 'public');
            }

            $externalProperty->update($data);

            // Replace existing dynamic details
            if ($request->has('details') || $request->has('details_submitted')) {
                $externalProperty->details()->delete();

                foreach ($validated['details'] ?? [] as $detail) {
                    $externalProperty->details()->create([
                        'field_name' => $detail['field_name'],
                        'field_value' => $detail['field_value'] ?? null,
                    ]);
                }
            }

            // Delete old document after successful replacement
            if (
                $request->hasFile('document') &&
                $oldFilePath
            ) {
                Storage::disk('public')->delete($oldFilePath);
            }
        });

        return redirect()
            ->route('external-properties.index')
            ->with('success', 'External Property updated successfully.');
    }

    /**
     * Remove the specified external property.
     */
    public function destroy(ExternalProperty $externalProperty)
    {
        $filePath = $externalProperty->file_path;

        $externalProperty->delete();

        if ($filePath) {
            Storage::disk('public')->delete($filePath);
        }

        return redirect()
            ->route('external-properties.index')
            ->with('success', 'External Property deleted successfully.');
    }
}
