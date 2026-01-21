<?php

namespace App\Http\Controllers\Buyer;

use App\Http\Controllers\Controller;
use App\Models\Buyer\BuyerFile;
use App\Models\AdminJobSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class BuyerFileController extends Controller
{
    public function index(): Response
    {
        $buyer = auth()->user();
        
        $files = BuyerFile::where('buyer_id', $buyer->id)
            ->where('is_active', true)
            ->latest()
            ->get();
        
        $settings = AdminJobSetting::getSettings();
        
        return Inertia::render('buyer/files/Index', [
            'files' => $files,
            'maxFiles' => $settings->max_buyer_files,
            'allowedTypes' => $settings->allowed_file_types ?? ['pdf', 'doc', 'docx', 'txt'],
        ]);
    }

    public function store(Request $request)
    {
        $buyer = auth()->user();
        
        $settings = AdminJobSetting::getSettings();
        $allowedTypes = $settings->allowed_file_types ?? ['pdf', 'doc', 'docx', 'txt'];
        $maxFiles = $settings->max_buyer_files ?? 5;
        
        // Check file count limit
        $currentFileCount = BuyerFile::where('buyer_id', $buyer->id)
            ->where('is_active', true)
            ->count();
        
        if ($currentFileCount >= $maxFiles) {
            return back()->withErrors([
                'file' => "You have reached the maximum limit of {$maxFiles} files. Please delete an existing file to upload a new one."
            ]);
        }
        
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'file' => 'required|file|mimes:' . implode(',', $allowedTypes) . '|max:10240', // 10MB max
        ]);
        
        $file = $request->file('file');
        $path = $file->store('buyer_files', 'public');
        
        BuyerFile::create([
            'buyer_id' => $buyer->id,
            'title' => $validated['title'],
            'file_path' => '/storage/' . $path,
            'file_name' => $file->getClientOriginalName(),
            'file_type' => $file->getClientOriginalExtension(),
            'file_size' => $file->getSize(),
            'is_active' => true,
        ]);
        
        return back()->with('success', 'File uploaded successfully.');
    }

    public function destroy(BuyerFile $buyerFile)
    {
        $buyer = auth()->user();
        
        // Verify the file belongs to the buyer
        if ($buyerFile->buyer_id !== $buyer->id) {
            abort(403);
        }
        
        // Delete the physical file
        $filePath = str_replace('/storage/', '', $buyerFile->file_path);
        if (Storage::disk('public')->exists($filePath)) {
            Storage::disk('public')->delete($filePath);
        }
        
        // Delete the database record
        $buyerFile->delete();
        
        return back()->with('success', 'File deleted successfully.');
    }
}

