# 🚀 Quick Reference - Blade Layouts

> Historical guide: current pages use `@extends` and `@section`; the old layout components and partials described below have been removed.

## 📋 What Changed?

| Aspect | Before | After |
|--------|--------|-------|
| **Head sections** | 3 (duplicated) | 1 (layout.blade.php) |
| **CSS includes** | 3 times | 1 time |
| **JS includes** | 3 times | 1 time |
| **Maintenance** | ❌ Hard | ✅ Easy |
| **Code duplication** | ❌ High | ✅ None |

---

## 🎯 Key Files

### Master Layout (Base Template)
📄 **`resources/views/layouts/layout.blade.php`** (20 lines)
```blade
<!DOCTYPE html>
<html>
  <head>
    <!-- All meta tags, CSS, JS go here -->
  </head>
  <body>
    {{ $slot }}  <!-- Child pages content goes here -->
  </body>
</html>
```

### Child Pages (Content Only)
📄 **`resources/views/landing-page.blade.php`**
```blade
<x-layouts.layout :$title>
  <!-- Your content only -->
</x-layouts.layout>
```

📄 **`resources/views/profile.blade.php`**
```blade
<x-layouts.layout :$title>
  <!-- Your content only -->
</x-layouts.layout>
```

📄 **`resources/views/email-verified.blade.php`**
```blade
<x-layouts.layout :title="__('Email verified')">
  <!-- Your content only -->
</x-layouts.layout>
```

---

## 📖 How to Use

### For New Pages

**Step 1:** Create your view file
```
resources/views/my-page.blade.php
```

**Step 2:** Wrap content with layout component
```blade
<x-layouts.layout :$title>
  <!-- Your page content here -->
  <main>
    <h1>Welcome</h1>
  </main>
</x-layouts.layout>
```

**Step 3:** Send $title from controller
```php
Route::get('/my-page', function () {
    return view('my-page', [
        'title' => 'My Page',  // ← This appears in browser tab
    ]);
});
```

---

## 🏷️ Blade Syntax

### Component Tag
```blade
<!-- Opening tag -->
<x-layouts.layout :$title>
  content
</x-layouts.layout>

<!-- Path breakdown -->
<x-
     ↓ Blade component prefix

   layouts.
     ↓ Folder: resources/views/layouts/

   layout>
     ↓ File: layout.blade.php
```

### Passing Variables
```blade
<!-- Method 1: Shorthand (variable name matches) -->
<x-layouts.layout :$title>

<!-- Method 2: Explicit (rename on the fly) -->
<x-layouts.layout :title="$pageTitle">

<!-- Method 3: Literal string -->
<x-layouts.layout title="Home">

<!-- Method 4: Multiple variables -->
<x-layouts.layout :$title :$description>
```

### Inside Component
```blade
<!-- Parent component (layout.blade.php) receives variables -->
<x-layouts.layout :$title>  <!-- $title passed here -->
  ---
  Inside layout.blade.php:
  {{ $title }}  ← Can use it
  {{ $slot }}   ← Child content goes here

<!-- Child component (landing-page.blade.php) -->
<div>
  Child content (this becomes {{ $slot }})
</div>
```

---

## 📝 Head Elements Explained

### Character Encoding
```html
<meta charset="utf-8">
```
✅ Tells browser to use UTF-8  
✅ Supports international characters  
✅ **Required for all modern websites**

### Mobile Responsive
```html
<meta name="viewport" content="width=device-width, initial-scale=1">
```
✅ Tells phone browsers to use full width  
✅ Makes site work on mobile devices  
✅ **Essential for responsive design**

### Privacy (Referrer)
```html
<meta name="referrer" content="no-referrer">
```
✅ Don't tell other websites where user came from  
✅ Improves privacy  
✅ **Good for user privacy**

### Dynamic Title
```blade
<title>
  {{ filled($title ?? null) ? $title . ' - ' . config('app.name', 'CSPortfolio') : config('app.name', 'CSPortfolio') }}
</title>
```
✅ Shows in browser tab  
✅ Shows in search results  
✅ **Important for SEO & UX**

**Examples:**
- If `$title = "Home"` → `"Home - CSPortfolio"`
- If `$title` is empty → `"CSPortfolio"`

### Favicon
```html
<link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
```
✅ Icon in browser tab  
✅ Shows in browser history  
✅ **Nice for branding**

### Fonts
```blade
@fonts
```
✅ Tailwind CSS web fonts  
✅ Provides typography  
✅ **Needed for Tailwind styling**

### CSS & JavaScript
```blade
@vite(['resources/css/app.css', 'resources/js/app.js'])
```
✅ Loads compiled CSS  
✅ Loads JavaScript code  
✅ **Core to making site work & look good**

### Dark Mode Support
```blade
@include('partials.appearance')
```
✅ Loads dark/light theme styles  
✅ Handles theme switching  
✅ **For appearance customization**

---

## 🎓 Concepts Explained

### **1. DRY Principle**
```
Don't Repeat Yourself

Before:
  <head> in landing-page.blade.php  ❌
  <head> in profile.blade.php       ❌
  <head> in email-verified.blade.php ❌
  
After:
  <head> in layout.blade.php only   ✅
```

### **2. Template Inheritance**
```
Layout (Parent)
    ↑
    └── Child pages inherit from it
        
Like a family:
  Grandparent (HTML structure)
        ↑
        └── Parents inherit traits (layout)
            ↑
            └── Children inherit from parents (pages)
```

### **3. Blade Components**
```
<x-component>
  ↓
Custom HTML element
Easy to reuse
Can pass data
Similar to React/Vue components
```

### **4. Slots**
```
{{ $slot }}
  ↓
Placeholder for child content
When you use <x-component>...</x-component>
The ... becomes {{ $slot }}
```

---

## ⚠️ Common Mistakes

### ❌ Don't Add `<html>` Tags in Child Pages
```blade
<!-- WRONG -->
<x-layouts.layout>
  <!DOCTYPE html>  ← Don't add this
  <html>           ← Don't add this
    <!-- content -->
  </html>          ← Don't add this
</x-layouts.layout>

<!-- RIGHT -->
<x-layouts.layout>
  <!-- content only -->
</x-layouts.layout>
```

### ❌ Don't Add `<head>` in Child Pages
```blade
<!-- WRONG -->
<x-layouts.layout>
  <head>           ← Don't add this
    <title>...</title>  ← Title goes in controller
  </head>
  <!-- content -->
</x-layouts.layout>

<!-- RIGHT -->
<x-layouts.layout :$title>  <!-- Pass $title -->
  <!-- content only -->
</x-layouts.layout>
```

### ✅ Do Pass $title from Controller
```php
// In your controller or route
return view('landing-page', [
    'title' => 'Home',  // ← Always pass $title
    'users' => User::all(),
]);
```

### ✅ Do Wrap Content in Layout
```blade
<x-layouts.layout :$title>
  <main>
    <!-- All your content -->
  </main>
</x-layouts.layout>
```

---

## 🔍 Debugging Tips

### How to check if layout is working?

**1. Check page source (Ctrl+U in browser)**
```
Should show:
  <!DOCTYPE html>
  <html>
  <head>
    <meta charset="utf-8">
    <title>...</title>
  </head>
  <body>
    <!-- Your content -->
  </body>
</html>
```

**2. Check Laravel debug bar** (if installed)
- Shows which views were rendered
- Shows which layout was used

**3. Check browser console** (F12)
- Look for JS errors
- Look for CSS issues
- Check Network tab for file loading

---

## 📚 Learning Resources

| Resource | Link |
|----------|------|
| **Laravel Blade** | https://laravel.com/docs/blade |
| **Blade Components** | https://laravel.com/docs/blade#components |
| **Template Inheritance** | Industry standard pattern |
| **DRY Principle** | https://en.wikipedia.org/wiki/Don%27t_repeat_yourself |

---

## ✨ What You Achieved

```
✅ Removed duplicate <head> sections
✅ Cleaned up code (DRY principle)
✅ Made maintenance easier
✅ Followed professional practices
✅ Learned template inheritance
✅ Learned Blade components
✅ Learned best practices for student portfolio site

Professional level: Achieved! 🎉
```

---

## 🎯 Next Steps

1. **Apply this pattern to terms-conditions.blade.php**
   ```blade
   <x-layouts.layout :$title>
     <!-- Terms and conditions content -->
   </x-layouts.layout>
   ```

2. **For any new pages**, always use the layout component

3. **To modify global styles**, edit:
   - `layout.blade.php` → Head section
   - `resources/css/app.css` → Styles
   - `partials/appearance.blade.php` → Dark mode

4. **Keep practicing** this pattern on other projects

---

**Key Takeaway:**
> This refactoring changed your code from "beginner" to "professional" level. You now understand template inheritance, which is used in every web framework! 🚀
