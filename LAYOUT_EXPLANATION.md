# Understanding Blade Layouts & Template Inheritance

> Historical guide: the current views extend `resources/views/layouts/layout.blade.php` or `resources/views/layouts/app.blade.php` using `@extends` and `@section`.

## 🎯 What We Did & Why

Your pages (landing-page, profile, email-verified, etc.) all had **duplicate `<head>` sections** with almost identical content. This violates the **DRY principle** (Don't Repeat Yourself), which is a core software development principle.

### **Before (Problem)**
```
landing-page.blade.php    profile.blade.php    email-verified.blade.php
        ↓                        ↓                        ↓
   Has <head>              Has <head>               Has <head>
   Has <body>              Has <body>               Has <body>
   Has </html>             Has </html>              Has </html>
```
❌ Code duplication = maintenance nightmare

### **After (Solution)**
```
layout.blade.php (Master Template)
        ↓
   Has <head>
   Has <body>
   Has {{ $slot }}  ← Where other pages go
   Has </html>
        ↑
        |
   landing-page.blade.php  profile.blade.php  email-verified.blade.php
        (content only)          (content only)        (content only)
```
✅ Single source of truth

---

## 📝 How It Works (Step by Step)

### 1. **The Master Layout** (`layout.blade.php`)
This file defines the HTML structure that ALL pages inherit:

```html
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="...">
<head>
    <!-- Meta tags -->
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    
    <!-- Title (can be customized per page) -->
    <title>
        {{ filled($title ?? null) ? $title . ' - ' . config('app.name', 'CSPortfolio') : config('app.name', 'CSPortfolio') }}
    </title>
    
    <!-- Favicon -->
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    
    <!-- CSS & JS Assets -->
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    
    <!-- Dark mode support -->
    @include('partials.appearance')
</head>
<body class="font-sans text-zinc-900 dark:text-zinc-100">
    {{ $slot }}  <!-- This is where child pages go -->
</body>
</html>
```

### 2. **Child Pages Use the Layout**

**Example: `landing-page.blade.php`**
```blade
<x-layouts.layout :$title>
    <!-- Only your page-specific content here -->
    <div class="relative isolate flex flex-col...">
        <!-- Your landing page HTML -->
    </div>
</x-layouts.layout>
```

**Example: `profile.blade.php`**
```blade
<x-layouts.layout :$title>
    <!-- Only your profile page content -->
    <main class="mx-auto flex...">
        <!-- Your profile page HTML -->
    </main>
</x-layouts.layout>
```

---

## 🔑 Key Concepts to Understand

### **1. What is `<x-layouts.layout>`?**
- This is a **Blade component** (Laravel's templating system)
- `x-` = Blade component prefix
- `layouts.layout` = location: `resources/views/layouts/layout.blade.php`
- It's a custom tag that includes the layout template

### **2. What is `:$title`?**
- This passes a **variable** to the layout
- `:$title` = shorthand for `:title="$title"`
- If your page has a `$title` variable, it gets passed to the layout
- Example: If your controller sends `$title = "Home"`, the layout receives it

### **3. What is `{{ $slot }}`?**
- Special Blade variable that holds the **child component's content**
- When you use `<x-layouts.layout>...</x-layouts.layout>`, everything inside becomes `$slot`
- It's like a placeholder that gets filled with your page content

---

## 💡 Real-World Example

### **Controller** (sends data to view)
```php
// routes/web.php
Route::get('/landing-page', function () {
    return view('landing-page', [
        'title' => 'Home',  // ← passes this to the view
        'users' => User::all(),
        'blocks' => ['1A' => 'Block 1A', '1B' => 'Block 1B'],
        'search' => request('search', ''),
        'block' => request('block'),
    ]);
});
```

### **Landing Page** (`landing-page.blade.php`)
```blade
<x-layouts.layout :$title>  <!-- receives $title from controller -->
    <div>
        <!-- Page-specific content -->
        @foreach ($users as $student)
            <!-- Show student cards -->
        @endforeach
    </div>
</x-layouts.layout>
```

### **Result** (What browser sees)
```html
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <!-- ... all head content from layout.blade.php ... -->
    <title>Home - CSPortfolio</title>  <!-- Generated from $title -->
</head>
<body>
    <div>
        <!-- Student cards from landing-page.blade.php -->
    </div>
</body>
</html>
```

---

## 🌳 Hierarchy Structure

```
layout.blade.php (Base - has <html>, <head>, <body>, etc.)
    ├── landing-page.blade.php (extends layout)
    ├── profile.blade.php (extends layout)
    ├── email-verified.blade.php (extends layout)
    └── terms-conditions.blade.php (extends layout)
```

---

## ✨ What Changed in the `<head>`

### **Meta Tags**
```html
<meta charset="utf-8">                          <!-- Character encoding -->
<meta name="viewport" content="...">            <!-- Mobile responsiveness -->
<meta name="referrer" content="no-referrer">   <!-- Privacy (don't send referrer) -->
```

### **Title** (Dynamic per page)
```html
<title>
    {{ filled($title ?? null) ? $title . ' - ' . config('app.name', 'CSPortfolio') : config('app.name', 'CSPortfolio') }}
</title>
```
- If `$title` exists → shows "Home - CSPortfolio"
- If `$title` is empty → shows just "CSPortfolio"

### **Assets**
```blade
@fonts                              <!-- Loads Tailwind's web fonts -->
@vite(['resources/css/app.css', 'resources/js/app.js'])  <!-- CSS & JS -->
@include('partials.appearance')     <!-- Dark mode styles -->
```

---

## 🚀 How to Use It Going Forward

### **For New Pages**
1. **Don't** create `<html>`, `<head>`, `<body>` tags
2. **Do** wrap your content in `<x-layouts.layout>`
3. **Do** pass a `$title` from your controller

**Example:**
```blade
<x-layouts.layout :$title>
    <main>
        Your page content here
    </main>
</x-layouts.layout>
```

### **Example Controller**
```php
Route::get('/my-page', function () {
    return view('my-page', [
        'title' => 'My Page Title',  // Passed to layout
        // ... other data ...
    ]);
});
```

---

## 🎓 What You Learned (For Your Studies)

### **DRY Principle (Don't Repeat Yourself)**
- Never duplicate code
- Create reusable templates/components
- Changes in one place affect everywhere

### **Template Inheritance**
- Parent template = layout (base structure)
- Child template = specific page (unique content)
- Used in almost every web framework

### **MVC Architecture**
- **M**odel = Database (User, Student, etc.)
- **V**iew = Template files (.blade.php) → what you just fixed
- **C**ontroller = Logic (passes data to views)

### **Blade Components**
- `<x-` prefix = custom Blade component
- Reusable UI pieces
- Can accept props (variables)

---

## 📊 Benefits Summary

| Before | After |
|--------|-------|
| ❌ 3 `<head>` sections to maintain | ✅ 1 `<head>` section |
| ❌ Duplicate charset, viewport meta | ✅ Defined once in layout |
| ❌ Duplicate CSS/JS includes | ✅ One place to manage |
| ❌ Hard to change globally | ✅ Change once, affects all |
| ❌ Breaks DRY principle | ✅ Follows best practices |

---

## 🔗 Related Resources

- **Laravel Blade Documentation**: https://laravel.com/docs/blade
- **Blade Components**: https://laravel.com/docs/blade#components
- **Template Inheritance Pattern**: Design pattern used everywhere (WordPress, Django, etc.)

---

**Key Takeaway**: This refactoring makes your code **cleaner**, **easier to maintain**, and **follows professional development practices**.
