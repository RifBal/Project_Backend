<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Document;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Auth;

class DocumentController extends Controller
{
    public function store(Request $request)
    {
        if (!Auth::user()->hasAnyRole(['Admin', 'Manager'])) {
            return response()->json([
                'message' => 'Unauthorized'
            ], 403);
        }

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'file' => ['required', 'file', 'mimes:pdf,docx,xlsx,jpg,png', 'max:10240'],
            'category_id' => ['required', 'exists:categories,id'],
            'department_id' => ['required', 'exists:departments,id'],
            'access_level' => ['required', 'in:public,department,private'],
        ]);

        if (Auth::user()->hasRole('Manager') &&
            Auth::user()->department_id != $validated['department_id']) {
            return response()->json([
                'message' => 'Managers can only upload to their own department'
            ], 403);
        }

        $file = $request->file('file');

        $path = $file->store('documents', 'public');

        $document = Document::create([
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'file_name' => $file->getClientOriginalName(),
            'file_path' => $path,
            'file_type' => $file->getClientMimeType(),
            'file_size' => $file->getSize(),
            'category_id' => $validated['category_id'],
            'department_id' => $validated['department_id'],
            'uploaded_by' => Auth::id(),
            'access_level' => $validated['access_level'],
            'download_count' => 0,
        ]);


        return response()->json([
            'message' => 'Document uploaded successfully',
            'document' => $document
        ], 201);
    }


    public function destroy($id)
    {
        $user = Auth::user();

        $document = Document::find($id);

        if (!$document) {
            return response()->json([
                'message' => 'Document not found'
            ], 404);
        }

        if ($user->hasRole('Admin')) {
            Storage::disk('public')->delete($document->file_path);
            $document->delete();

            return response()->json([
                'message' => 'Document deleted successfully'
            ]);
        }

        if ($user->hasRole('Manager') && $document->uploaded_by == $user->id) {
            Storage::disk('public')->delete($document->file_path);
            $document->delete();

            return response()->json([
                'message' => 'Document deleted successfully'
            ]);
        }

        return response()->json([
            'message' => 'Unauthorized'
        ], 403);
    }


    public function update(Request $request, $id)
    {
        $user = Auth::user();

        $document = Document::find($id);

        if (!$document) {
            return response()->json(['message' => 'Document not found'], 404);
        }

        if ($user->hasRole('Admin')) {   
        }

        if ($user->hasRole('Employee')) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        if ($user->hasRole('Manager') && $document->uploaded_by != $user->id) {
            return response()->json([
                'message' => 'Unauthorized'
            ], 403);
        }

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'category_id' => 'required|exists:categories,id',
            'department_id' => 'required|exists:departments,id',
            'access_level' => 'required|in:public,department,private'
        ]);

        if ($user->hasRole('Manager') && isset($validated['department_id'])) {
            if ($validated['department_id'] != $user->department_id) {
                return response()->json([
                    'message' => 'Managers cannot change department'
                ], 403);
            }
        }

        $document->update($validated);

        return response()->json([
            'message' => 'Document updated successfully',
            'document' => $document->load('category','department','uploader')
        ]);
    }


    public function download($id)
    {
        $user = Auth::user();

        $document = Document::find($id);

        if (!$document) {
            return response()->json([
                'message' => 'Document not found'
            ], 404);
        }

        if ($user->hasRole('Admin')) {
            $document->increment('download_count');
            return Storage::disk('public')->download($document->file_path, $document->file_name);
        }

        if ($user->hasRole('Manager')) {

            if (
                $document->access_level === 'public' ||
                ($document->access_level === 'department' && $document->department_id == $user->department_id) ||
                $document->uploaded_by == $user->id
            ) {
                $document->increment('download_count');
                return Storage::disk('public')->download($document->file_path, $document->file_name);
            }

            return response()->json(['message' => 'Unauthorized'], 403);
        }

        if ($user->hasRole('Employee')) {

            if ($document->access_level === 'public') {
                $document->increment('download_count');
                return Storage::disk('public')->download($document->file_path, $document->file_name);
            }

            return response()->json(['message' => 'Unauthorized'], 403);
        }

        return response()->json(['message' => 'Unauthorized'], 403);
    }


    public function index(Request $request)
    {
        $user = Auth::user();

        $query = Document::with(['category', 'department', 'uploader']);

        if ($user->hasRole('Admin')) {
        } elseif ($user->hasRole('Manager')) {
            $query->where(function ($q) use ($user) {
                $q->where('access_level', 'public')
                ->orWhere(function ($sub) use ($user) {
                    $sub->where('access_level', 'department')
                        ->where('department_id', $user->department_id);
                })
                ->orWhere('uploaded_by', $user->id);
            });
        } else {
            $query->where('access_level', 'public');
        }

        if ($request->filled('search')) {
            $search = strtolower($request->search);

            $query->where(function ($q) use ($search) {
                $q->whereRaw('LOWER(title) LIKE ?', ["%{$search}%"])
                ->orWhereRaw('LOWER(description) LIKE ?', ["%{$search}%"]);
            });
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }


        if ($request->filled('department_id')) {
            $query->where('department_id', $request->department_id);
        }

        $documents = $query->get();

        return response()->json([
            'count' => $documents->count(),
            'documents' => $documents
        ]);
    }


    public function show($id)
    {
        $user = Auth::user();

        $document = Document::with(['category', 'department', 'uploader'])->find($id);

        if (!$document) {
            return response()->json([
                'message' => 'Document not found'
            ], 404);
        }

        if ($user->hasRole('Admin')) {
            return response()->json($document);
        }

        if ($user->hasRole('Manager')) {
            if (
                $document->access_level === 'public' ||
                ($document->access_level === 'department' && $document->department_id == $user->department_id) ||
                $document->uploaded_by == $user->id
            ) {
                return response()->json($document);
            }

            return response()->json(['message' => 'Unauthorized'], 403);
        }

        // Employee rules
        if ($user->hasRole('Employee')) {
            if ($document->access_level === 'public') {
                return response()->json($document);
            }

            return response()->json(['message' => 'Unauthorized'], 403);
        }

        return response()->json(['message' => 'Unauthorized'], 403);
    }
}
