<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Document;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class DocumentController extends Controller
{
    /**
     * GET /documents
     * - Search: q (title/description)
     * - Filter: category_id, department_id, access_level
     * - Access rule:
     *   - Admin: see all
     *   - Non-admin: see public + department (only own department)
     *   - private: admin only
     */
    public function index(Request $request)
    {
        $user = Auth::user();

        $q            = $request->query('q');
        $categoryId   = $request->query('category_id');
        $departmentId = $request->query('department_id');
        $accessLevel  = $request->query('access_level');

        $query = Document::with(['category', 'department']);

       
if (!$user) {
    // tak login → public sahaja
    $query->where('access_level', 'public');
}
elseif ($user->hasRole('admin')) {
    // admin → view all
}
elseif ($user->hasRole('manager')) {
    // manager → public + department sendiri
    $userDeptId = $user->department_id;

    $query->where(function ($sub) use ($userDeptId) {
        $sub->where('access_level', 'public')
            ->orWhere(function ($q2) use ($userDeptId) {
                $q2->where('access_level', 'department')
                   ->where('department_id', $userDeptId);
            });
    });
}
else {
    // employee → public sahaja
    $query->where('access_level', 'public');
}

        // ✅ search
        if (!empty($q)) {
            $query->where(function ($sub) use ($q) {
                $sub->where('title', 'like', "%{$q}%")
                    ->orWhere('description', 'like', "%{$q}%");
            });
        }

        // ✅ filters
        if (!empty($categoryId)) {
            $query->where('category_id', $categoryId);
        }

        if (!empty($departmentId)) {
            $query->where('department_id', $departmentId);
        }

        if (!empty($accessLevel)) {
            $query->where('access_level', $accessLevel);
        }

        $documents = $query->orderBy('created_at', 'desc')->get();

        return response()->json([
            'data' => $documents
        ]);
    }

    /**
     * POST /documents  (Admin only)
     * multipart/form-data:
     * - title (required)
     * - description (optional)
     * - file (required file)
     * - category_id (required)
     * - department_id (required)
     * - access_level (required: public|department|private)
     */
    public function store(Request $request)
    {
    $user = Auth::user();

// employee tak boleh upload
if ($user->hasRole('employee')) {
    return response()->json(['message' => 'Forbidden'], 403);
}
// kalau bukan admin/manager → reject
if (! $user->hasRole('admin') && ! $user->hasRole('manager')) {
    return response()->json(['message' => 'Forbidden'], 403);
}

        $request->validate([
            'title'         => ['required', 'string'],
            'description'   => ['nullable', 'string'],
            'file'          => ['required','file','mimes:pdf','max:10240'], //blh 10MB je
            'category_id'   => ['required','integer','exists:categories,id'],
           'department_id' => ['required','integer','exists:departments,id'],
            'access_level'  => ['required', 'in:public,department,private'],
        ]);

        $file = $request->file('file');
        $path = $file->store('documents', 'public'); 

        $doc = Document::create([
            'title'         => $request->title,
            'description'   => $request->description,
            'file_name'     => $file->getClientOriginalName(),
            'file_type'     => $file->getClientMimeType(),
            'file_size'     => $file->getSize(),
            'file_path'     => $path,
            'category_id'   => $request->category_id,
            'department_id' => $request->department_id,
            'uploaded_by'   => Auth::id(),
            'access_level'  => $request->access_level,
            'download_count'=> 0,
        ]);

        // return with relations
        $doc->load(['category', 'department']);

        return response()->json([
            'message' => 'Document created',
            'data' => $doc
        ], 201);
    }

    /**
     * GET /documents/{id}
     * Non-admin boleh view kalau ikut access rule.
     */
    public function show($id)
    {
        $doc = Document::with(['category', 'department'])->findOrFail($id);

        $this->authorizeView($doc);
        return response()->json([
            'data' => $doc
        ]);
    }

    /**
     * PATCH /documents/{id}  (Admin only)
     * Boleh update title/description/category_id/department_id/access_level
     * Optional file replace
     */
    public function update(Request $request, $id)
    {
        $user = Auth::user();

// employee tak boleh edit
if ($user->hasRole('employee')) {
    return response()->json(['message' => 'Forbidden'], 403);
}

// manager hanya boleh edit own document
if ($user->hasRole('manager') && $document->uploaded_by !== $user->id) {
    return response()->json(['message' => 'Only own document allowed'], 403);
}
        $this->authorizeAdmin();

        $doc = Document::findOrFail($id);

        $request->validate([
            'title'         => ['sometimes', 'required', 'string'],
            'description'   => ['sometimes', 'nullable', 'string'],
            'category_id'   => ['sometimes', 'required'],
            'department_id' => ['sometimes', 'required'],
            'access_level'  => ['sometimes', 'required', 'in:public,department,private'],
            'file'          => ['sometimes', 'file'],
        ]);

        // if replace file
        if ($request->hasFile('file')) {
            // delete old file (if exists)
            if ($doc->file_path && Storage::disk('public')->exists($doc->file_path)) {
                Storage::disk('public')->delete($doc->file_path);
            }

            $file = $request->file('file');
            $path = $file->store('documents', 'public');

            $doc->file_name = $file->getClientOriginalName();
            $doc->file_type = $file->getClientOriginalExtension();
            $doc->file_size = $file->getSize();
            $doc->file_path = $path;
        }

        $doc->fill($request->only([
            'title', 'description', 'category_id', 'department_id', 'access_level'
        ]));

        $doc->save();
        $doc->load(['category', 'department']);

        return response()->json([
            'message' => 'Document updated',
            'data' => $doc
        ]);
    }

    /**
     * DELETE /documents/{id} (Admin only)
     */
    public function destroy($id)
{
    $user = Auth::user();

    // cari document dulu
    $document = Document::findOrFail($id);

    // employee yg biasa tak boleh delete langsung
    if ($user->hasRole('employee')) {
        return response()->json(['message' => 'Forbidden'], 403);
    }

    // manager hanya boleh delete document dia upload
    if ($user->hasRole('manager') && $document->uploaded_by !== $user->id) {
        return response()->json(['message' => 'Only own document allowed'], 403);
    }

    // admin boleh delete semua 
    $document->delete();

    return response()->json([
        'message' => 'Document deleted successfully'
    ]);
}

    /**
     * GET /documents/{id}/download
     * - Admin boleh download semua
     * - Non-admin:
     *   public: boleh
     *   department: kalau department sama
     *   private: tak boleh
     */
    public function download($id)
    {
        $doc = Document::findOrFail($id);

        $this->authorizeView($doc);

        if (!$doc->file_path || !Storage::disk('public')->exists($doc->file_path)) {
            return response()->json(['message' => 'File not found'], 404);
        }

        $doc->increment('download_count');

        return Storage::disk('public')->download($doc->file_path, $doc->file_name ?? 'download');
    }





    private function authorizeView(Document $doc)
    {
        $user = Auth::user();
        if (!$user) abort(401, 'Unauthenticated');

        
        if ($user->hasRole('admin')) return;

    
        if ($doc->access_level === 'public') return;

        if ($doc->access_level === 'department') {
            if ((int)$user->department_id === (int)$doc->department_id) return;
            abort(403, 'Forbidden');
        }

      
        abort(403, 'Forbidden');
    }
    private function authorizeUpload()
{
    $user = auth()->user();
    if (!$user || !$user->hasAnyRole(['admin', 'manager'])) {
        abort(403, 'Forbidden');
    }
}
private function authorizeAdmin(): void
{
    $user = Auth::user();

    if (!$user) {
        abort(401, 'Unauthenticated');
    }

    if (!$user->hasRole('admin')) {
        abort(403, 'Forbidden');
    }
}
}