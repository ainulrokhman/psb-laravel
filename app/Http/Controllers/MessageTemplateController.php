<?php

namespace App\Http\Controllers;

use App\Models\MessageTemplate;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Validator;
use Yajra\DataTables\DataTables;

class MessageTemplateController extends Controller
{
    /**
     * Display message templates management page
     */
    public function index()
    {
        if (request()->ajax()) {
            $templates = MessageTemplate::with(['createdBy', 'updatedBy', 'jenjang.jenjangKategori']);
            return DataTables::of($templates)
                ->addIndexColumn()
                ->addColumn('type_label', function ($template) {
                    $types = MessageTemplate::getTypes();
                    return $types[$template->type] ?? $template->type;
                })
                ->addColumn('jenjang_name', function ($template) {
                    if ($template->jenjang) {
                        $kategori = $template->jenjang->jenjangKategori 
                            ? ' (' . $template->jenjang->jenjangKategori->kategori . ')' 
                            : '';
                        return $template->jenjang->jenjang . $kategori;
                    }
                    return '<span class="badge bg-info">Default/Umum</span>';
                })
                ->addColumn('status', function ($template) {
                    return $template->is_active ?
                        '<span class="badge bg-success">Active</span>' :
                        '<span class="badge bg-secondary">Inactive</span>';
                })
                ->addColumn('preview', function ($template) {
                    try {
                        $preview = substr($template->getPreview(), 0, 100);
                        return $preview . (strlen($template->getPreview()) > 100 ? '...' : '');
                    } catch (\Exception $e) {
                        return 'Preview error: ' . substr($template->content, 0, 100) . '...';
                    }
                })
                ->addColumn('created_by_name', function ($template) {
                    return $template->createdBy ? $template->createdBy->full_name : 'System';
                })
                ->addColumn('updated_by_name', function ($template) {
                    return $template->updatedBy ? $template->updatedBy->full_name : 'System';
                })
                ->addColumn('action', function ($template) {
                    $toggleClass = $template->is_active ? 'secondary' : 'success';
                    $toggleTitle = $template->is_active ? 'Deactivate' : 'Activate';
                    $toggleIcon = $template->is_active ? 'pause' : 'play';

                    return '
                        <div class="btn-group btn-group-sm" role="group">
                            <button type="button" class="btn btn-primary btn-edit" data-id="' . $template->id . '" title="Edit">
                                <i class="fas fa-edit"></i>
                            </button>
                            <button type="button" class="btn btn-info btn-preview" data-id="' . $template->id . '" title="Preview">
                                <i class="fas fa-eye"></i>
                            </button>
                            <button type="button" class="btn btn-warning btn-duplicate" data-id="' . $template->id . '" title="Duplicate">
                                <i class="fas fa-copy"></i>
                            </button>
                            <button type="button" class="btn btn-' . $toggleClass . ' btn-toggle" data-id="' . $template->id . '" title="' . $toggleTitle . '">
                                <i class="fas fa-' . $toggleIcon . '"></i>
                            </button>
                            <!-- <button type="button" class="btn btn-danger btn-delete" data-id="' . $template->id . '" title="Delete">
                                <i class="fas fa-trash"></i>
                            </button> -->
                        </div>
                    ';
                })
                ->rawColumns(['status', 'jenjang_name', 'action'])
                ->make();
        }

        $data = [
            'page_title' => 'Message Templates',
            'user' => Session::get('user'),
            'template_types' => MessageTemplate::getTypes(),
            'jenjang_options' => \App\Models\Jenjang::with('jenjangKategori')->get(),
            'template_variables' => []
        ];

        // Get variables for each template type
        foreach (MessageTemplate::getTypes() as $type => $name) {
            $data['template_variables'][$type] = MessageTemplate::getVariablesForType($type);
        }

        return view('admin.message-templates.index', $data);
    }


    /**
     * Store a new template
     */
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'type' => 'required|string|in:' . implode(',', array_keys(MessageTemplate::getTypes())),
            'jenjang_id' => 'nullable|exists:jenjangs,id',
            'subject' => 'nullable|string|max:255',
            'content' => 'required|string',
            'variables' => 'nullable|array',
            'is_active' => 'boolean'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $user = Session::get('user');

            $template = MessageTemplate::create([
                'name' => $request->name,
                'type' => $request->type,
                'jenjang_id' => $request->jenjang_id,
                'subject' => $request->subject,
                'content' => $request->content,
                'variables' => $request->variables ?? [],
                'is_active' => $request->boolean('is_active', true),
                'created_by' => $user->id,
                'updated_by' => $user->id
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Template created successfully',
                'data' => $template
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to create template: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update an existing template
     */
    public function update(Request $request, $id): JsonResponse
    {
        $template = MessageTemplate::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'type' => 'required|string|in:' . implode(',', array_keys(MessageTemplate::getTypes())),
            'jenjang_id' => 'nullable|exists:jenjangs,id',
            'subject' => 'nullable|string|max:255',
            'content' => 'required|string',
            'variables' => 'nullable|array',
            'is_active' => 'boolean'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $user = Session::get('user');

            $template->update([
                'name' => $request->name,
                'type' => $request->type,
                'jenjang_id' => $request->jenjang_id,
                'subject' => $request->subject,
                'content' => $request->content,
                'variables' => $request->variables ?? [],
                'is_active' => $request->boolean('is_active', $template->is_active),
                'updated_by' => $user->id
            ]);

            // Refresh the model to get updated data
            $template->refresh();

            return response()->json([
                'success' => true,
                'message' => 'Template updated successfully',
                'data' => $template
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to update template: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get template details
     */
    public function show($id): JsonResponse
    {
        try {
            $template = MessageTemplate::with(['jenjang.jenjangKategori'])->findOrFail($id);
            $template->preview = $template->getPreview();
            $template->variables_list = MessageTemplate::getVariablesForType($template->type);

            return response()->json([
                'success' => true,
                'data' => $template
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Template not found'
            ], 404);
        }
    }

    /**
     * Delete template
     */
    public function destroy($id): JsonResponse
    {
        try {
            $template = MessageTemplate::findOrFail($id);
            $template->delete();

            return response()->json([
                'success' => true,
                'message' => 'Template deleted successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to delete template: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Toggle template active status
     */
    public function toggle($id): JsonResponse
    {
        try {
            $template = MessageTemplate::findOrFail($id);
            $template->is_active = !$template->is_active;
            $template->save();

            return response()->json([
                'success' => true,
                'message' => 'Template status updated successfully',
                'is_active' => $template->is_active
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to update template status: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Duplicate template
     */
    public function duplicate($id): JsonResponse
    {
        try {
            $originalTemplate = MessageTemplate::with(['jenjang'])->findOrFail($id);
            $user = Session::get('user');

            // Generate unique name for copy
            $copyName = $originalTemplate->name . ' (Copy)';
            $counter = 1;
            
            // Check if name already exists, add number if needed
            while (MessageTemplate::where('name', $copyName)->exists()) {
                $counter++;
                $copyName = $originalTemplate->name . ' (Copy ' . $counter . ')';
            }

            $newTemplate = MessageTemplate::create([
                'name' => $copyName,
                'type' => $originalTemplate->type,
                'jenjang_id' => $originalTemplate->jenjang_id,
                'subject' => $originalTemplate->subject,
                'content' => $originalTemplate->content,
                'variables' => $originalTemplate->variables,
                'is_active' => false, // Duplicated templates start as inactive
                'created_by' => $user->id,
                'updated_by' => $user->id
            ]);

            // Load relationship for response
            $newTemplate->load(['jenjang.jenjangKategori']);

            $jenjangInfo = $newTemplate->jenjang 
                ? $newTemplate->jenjang->jenjang 
                : 'Default/Umum';

            return response()->json([
                'success' => true,
                'message' => "Template berhasil diduplikasi sebagai '{$copyName}' ({$jenjangInfo}). Template baru dalam status inactive.",
                'data' => $newTemplate
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to duplicate template: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get template preview
     */
    public function preview($id): JsonResponse
    {
        try {
            $template = MessageTemplate::findOrFail($id);
            $preview = $template->getPreview();

            return response()->json([
                'success' => true,
                'preview' => $preview
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to generate preview: ' . $e->getMessage()
            ], 500);
        }
    }
}
