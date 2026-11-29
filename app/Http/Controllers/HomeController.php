<?php

namespace App\Http\Controllers;

use App\Models\Blog;

class HomeController extends Controller
{
    // Goal: Show landing page with latest blog posts
    public function index()
    {
        // Get 3 latest published blogs (based on created_at)
        $blog = Blog::published()
            ->latest()
            ->take(3)
            ->get();
        // Tombol "View All" muncul bila blog terbit lebih dari yang ditampilkan (MNT-08)
        $hasMoreBlogs = Blog::published()->count() > 3;

        return view('index', compact('blog', 'hasMoreBlogs'));
    }
}
