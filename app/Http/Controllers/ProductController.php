<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Store;
use Illuminate\Http\Request;
use Cloudinary\Configuration\Configuration;
use Cloudinary\Api\Upload\UploadApi;

class ProductController extends Controller
{
    /**
     * Show the form for creating a new resource.
     */
    protected $uploadApi;

    public function __construct()
    {
        // Configure Cloudinary
        Configuration::instance(env('CLOUDINARY_URL'));

        // Instantiate UploadApi
        $this->uploadApi = new UploadApi();
    }
    public function create(Request $request)
    {
        $stores = Store::all();
        $selectedStore = $request->get('store_id');
        return view('admin.products.create', compact('stores', 'selectedStore'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'store_id' => 'required|exists:stores,id',
            'description' => 'nullable|string',
            'logo' => 'nullable|image|max:2048',
            'price' => 'required|numeric|min:0',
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
        $validated['logo'] = $uploadResult['secure_url']; // or logo_path
    }

        $product = Product::create($validated);

        return redirect()->route('admin.stores.show', $product->store_id)->with('success', 'Product created successfully.');
    }

    public function index()
    {
        $products = Product::with('store')->latest()->paginate(10);
        return view('admin.products.index', compact('products'));
    }

    public function edit(Product $product)
    {
        $stores = Store::all();
        return view('admin.products.edit', compact('product', 'stores'));
    }

    public function update(Request $request, Product $product)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'store_id' => 'required|exists:stores,id',
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:0',
        ]);

        $product->update($validated);

        return redirect()->route('admin.products.index')->with('success', 'Product updated successfully.');
    }

    public function destroy(Product $product)
    {
        $product->delete();

        return redirect()->route('admin.products.index')->with('success', 'Product deleted successfully.');
    }
}
