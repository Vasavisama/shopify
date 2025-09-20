<?php

namespace App\Http\Controllers;

use App\Jobs\ApplyThemeToStore;
use App\Models\Store;
use App\Models\Theme;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Cloudinary\Configuration\Configuration;
use Cloudinary\Api\Upload\UploadApi;
class StoreController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    protected $uploadApi;

    public function __construct()
    {
        // Configure Cloudinary
        Configuration::instance(env('CLOUDINARY_URL'));

        // Instantiate UploadApi
        $this->uploadApi = new UploadApi();
    }
    public function index()
    {
        $stores = Store::with('theme')->latest()->paginate(10);
        return view('admin.stores.index', compact('stores'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $themes = Theme::all();
        return view('admin.stores.create', compact('themes'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
{
    $validated = $request->validate([
        'name' => 'required|string|max:255',
        'domain' => 'required|string|max:255|unique:stores',
        'theme_id' => 'required|exists:themes,id',
        'logo' => 'nullable|image|max:2048',
        'description' => 'nullable|string',
        'multi_channel_sales' => 'nullable|boolean',
    ]);

    if ($request->hasFile('logo')) {
        $uploadedFile = $request->file('logo');
        $uploadResult = $this->uploadApi->upload($uploadedFile->getRealPath(), [
            'folder' => 'profiles',
            'resource_type' => 'image',
            'transformation' => [
                ['width' => 300, 'height' => 300, 'crop' => 'fill'],
            ],
        ]);
        $validated['logo_path'] = $uploadResult['secure_url']; // or logo_path
    }

    $validated['user_id'] = auth('api')->id();

    $store = Store::create($validated);

    ApplyThemeToStore::dispatch($store);

    return redirect()->route('admin.stores.index')->with('success', 'Store created successfully. The theme is being applied in the background.');
}


    public function show(Store $store)
    {
        $store->load('products', 'theme');
        return view('admin.stores.show', compact('store'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Store $store)
    {
        $themes = Theme::all();
        return view('admin.stores.edit', compact('store', 'themes'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Store $store)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'domain' => 'required|string|max:255|unique:stores,domain,' . $store->id,
            'theme_id' => 'required|exists:themes,id',
            'logo' => 'nullable|image|max:2048',
            'description' => 'nullable|string',
            'multi_channel_sales' => 'nullable|boolean',
        ]);

        if ($request->hasFile('logo')) {
            if ($store->logo_path) {
                Storage::disk('public')->delete($store->logo_path);
            }
            $validated['logo_path'] = $request->file('logo')->store('logos', 'public');
        }

        $store->update($validated);

        ApplyThemeToStore::dispatch($store);

        return redirect()->route('admin.stores.index')->with('success', 'Store updated successfully. The theme is being applied in the background.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Store $store)
    {
        if ($store->logo_path) {
            Storage::disk('public')->delete($store->logo_path);
        }

        $store->delete();

        return redirect()->route('admin.stores.index')->with('success', 'Store deleted successfully.');
    }
}
