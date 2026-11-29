# 🏗️ Architecture Diagram - Layout System

> Historical guide: the current app uses `resources/views/layouts/layout.blade.php` and `resources/views/layouts/app.blade.php` with Blade sections, not the component structure described below.

## Visual Flow Diagram

```
┌─────────────────────────────────────────────────────────────────┐
│                     WEB BROWSER REQUEST                          │
│                     GET /landing-page                            │
└─────────────────────────────────────────────────────────────────┘
                                ↓
┌─────────────────────────────────────────────────────────────────┐
│                    LARAVEL ROUTE                                 │
│         routes/web.php: Route::get('/landing-page', ...)        │
└─────────────────────────────────────────────────────────────────┘
                                ↓
┌─────────────────────────────────────────────────────────────────┐
│                    CONTROLLER (Optional)                         │
│  Sends data to view:                                             │
│    - $title = "Home"                                             │
│    - $users = User::all()                                        │
│    - $blocks = [...]                                             │
└─────────────────────────────────────────────────────────────────┘
                                ↓
┌─────────────────────────────────────────────────────────────────┐
│          VIEW: landing-page.blade.php                            │
│  ┌────────────────────────────────────────────────────────────┐ │
│  │  <x-layouts.layout :$title>                               │ │
│  │      <!-- Page-specific content -->                        │ │
│  │      <div class="...">...</div>                            │ │
│  │  </x-layouts.layout>                                       │ │
│  └────────────────────────────────────────────────────────────┘ │
└─────────────────────────────────────────────────────────────────┘
                                ↓
                        (Blade processes)
                                ↓
┌─────────────────────────────────────────────────────────────────┐
│          LAYOUT: layout.blade.php (Master Template)              │
│  ┌────────────────────────────────────────────────────────────┐ │
│  │ <!DOCTYPE html>                                            │ │
│  │ <html>                                                     │ │
│  │   <head>                                                   │ │
│  │     <meta charset="utf-8">                                │ │
│  │     <meta name="viewport">                                │ │
│  │     <title>{{ $title }} - CSPortfolio</title>            │ │
│  │     <link rel="icon">                                     │ │
│  │     @fonts                                                │ │
│  │     @vite([...])                                          │ │
│  │     @include('partials.appearance')                       │ │
│  │   </head>                                                 │ │
│  │   <body>                                                  │ │
│  │     {{ $slot }}  ← REPLACED WITH PAGE CONTENT             │ │
│  │   </body>                                                 │ │
│  │ </html>                                                   │ │
│  └────────────────────────────────────────────────────────────┘ │
└─────────────────────────────────────────────────────────────────┘
                                ↓
                      (Merge happens here)
                                ↓
┌─────────────────────────────────────────────────────────────────┐
│                  FINAL HTML SENT TO BROWSER                     │
│  ┌────────────────────────────────────────────────────────────┐ │
│  │ <!DOCTYPE html>                                            │ │
│  │ <html>                                                     │ │
│  │   <head>                                                   │ │
│  │     <meta charset="utf-8">                                │ │
│  │     <meta name="viewport">                                │ │
│  │     <title>Home - CSPortfolio</title>  ← From $title      │ │
│  │     <link rel="icon">                                     │ │
│  │     <!-- CSS & JS loaded -->                             │ │
│  │   </head>                                                 │ │
│  │   <body>                                                  │ │
│  │     <!-- landing-page content inserted here -->           │ │
│  │     <div class="relative isolate...">                    │ │
│  │       <header>...</header>                               │ │
│  │       <div>Student cards...</div>                        │ │
│  │     </div>                                                │ │
│  │   </body>                                                 │ │
│  │ </html>                                                   │ │
│  └────────────────────────────────────────────────────────────┘ │
└─────────────────────────────────────────────────────────────────┘
                                ↓
┌─────────────────────────────────────────────────────────────────┐
│                    BROWSER RENDERS PAGE                          │
│                                                                   │
│  ┌─────────────────────────────────────────────────────────┐  │
│  │                   CSPortfolio 🌐                        │  │
│  │  ─────────────────────────────────────────────────────  │  │
│  │  🏠 Dashboard  🌙  Logout                               │  │
│  │  ─────────────────────────────────────────────────────  │  │
│  │                                                           │  │
│  │  Meet CATSU Computer Science                            │  │
│  │  Browse profiles...                                      │  │
│  │  ┌─────────────────────────────────────────────────┐   │  │
│  │  │  🖼️ Student Card 1  │  🖼️ Student Card 2    │   │  │
│  │  │  Name: Alice        │  Name: Bob             │   │  │
│  │  │  Block: 1A          │  Block: 1B             │   │  │
│  │  └─────────────────────────────────────────────────┘   │  │
│  │                                                           │  │
│  └─────────────────────────────────────────────────────────┘  │
│                                                                   │
└─────────────────────────────────────────────────────────────────┘
```

---

## File Tree Before & After

### BEFORE ❌ (Duplicated heads)
```
resources/views/
├── layouts/
│   └── layout.blade.php          (basic, unused)
├── landing-page.blade.php        (165 lines, has own <head>)
├── profile.blade.php             (82 lines, has own <head>)
├── email-verified.blade.php      (12 lines, has own <head>)
└── terms-conditions.blade.php    (0 lines, empty)
```

### AFTER ✅ (DRY - single head)
```
resources/views/
├── layouts/
│   └── layout.blade.php          (20 lines, master <head>)
├── landing-page.blade.php        (165 lines, content only)
├── profile.blade.php             (82 lines, content only)
├── email-verified.blade.php      (10 lines, content only)
└── terms-conditions.blade.php    (0 lines, ready to implement)
```

---

## Component Hierarchy

```
┌─────────────────────────────────────────┐
│   <x-layouts.layout>                    │  ← Component tag
│      :$title                            │  ← Receives $title prop
│   ┌─────────────────────────────────────┤
│   │ Resources:                          │
│   │ - layout.blade.php (20 lines)       │
│   │                                     │
│   │ Provides:                           │
│   │ - <html> structure                  │
│   │ - <head> (all meta tags, CSS, JS)   │
│   │ - <body> wrapper                    │
│   │ - {{ $slot }} for child content     │
│   └─────────────────────────────────────┤
│                   ↑                      │
│    ┌──────────────┼──────────────┐      │
│    │              │              │      │
│    ↓              ↓              ↓      │
│ landing-     profile.blade  email-      │
│ page.blade        .php      verified    │
│    .php                      .blade     │
│                                .php     │
│  Child pages (content only)             │
└─────────────────────────────────────────┘
```

---

## Head Section Breakdown

```
<head>
    │
    ├─ <meta charset="utf-8">
    │  └─ Tells browser: "Use UTF-8 character encoding"
    │     (Supports international characters: é, ñ, 中文, etc.)
    │
    ├─ <meta name="viewport" content="width=device-width, initial-scale=1">
    │  └─ Tells browser: "Mobile phones should use full width"
    │     (Makes page responsive on phones)
    │
    ├─ <meta name="referrer" content="no-referrer">
    │  └─ Tells browser: "Don't send referrer information"
    │     (Privacy: external sites won't know where user came from)
    │
    ├─ <title>{{ filled($title ?? null) ? ... }}</title>
    │  └─ Dynamic title based on current page
    │     Examples:
    │     - Page uses $title="Home" → "Home - CSPortfolio"
    │     - Page doesn't send $title → "CSPortfolio"
    │
    ├─ <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    │  └─ Browser tab icon
    │
    ├─ @fonts
    │  └─ Tailwind CSS web fonts (typography)
    │
    ├─ @vite(['resources/css/app.css', 'resources/js/app.js'])
    │  └─ Loads compiled CSS & JavaScript
    │
    └─ @include('partials.appearance')
       └─ Dark mode / theme support
```

---

## $slot Concept Explained

```
├── When you write:
│
│   <x-layouts.layout :$title>
│       <div>Hello World</div>
│   </x-layouts.layout>
│
├── Blade converts it to:
│
│   <!-- layout.blade.php content -->
│   <!DOCTYPE html>
│   <html>
│     <head>...</head>
│     <body>
│       {{ $slot }}  ← This becomes <div>Hello World</div>
│     </body>
│   </html>
│
└── Browser receives:
    <!DOCTYPE html>
    <html>
      <head>...</head>
      <body>
        <div>Hello World</div>
      </body>
    </html>
```

---

## Why This Matters (Real-World Impact)

### Scenario: "Add Google Fonts"

**BEFORE ❌** (Modify 3 files)
```
1. Edit landing-page.blade.php    → Add @import in <head>
2. Edit profile.blade.php          → Add @import in <head>
3. Edit email-verified.blade.php   → Add @import in <head>
❌ 3 changes = 3 chances to mess up
```

**AFTER ✅** (Modify 1 file)
```
1. Edit layout.blade.php only      → Add @import in <head>
✅ Done! All 3 pages use it instantly
```

---

## Blade Component Syntax

```
<x-layouts.layout>              Path: resources/views/layouts/layout.blade.php
      ↓
      ├─ x-              = Blade component indicator
      ├─ layouts         = Folder inside resources/views/
      └─ layout          = Filename (layout.blade.php)
```

### Passing Variables to Components

```
<!-- Method 1: Shorthand (if variable has same name) -->
<x-layouts.layout :$title>  
    <!-- $title from current view/controller -->
</x-layouts.layout>

<!-- Method 2: Explicit (rename variable) -->
<x-layouts.layout :title="$pageTitle">
    <!-- $pageTitle becomes $title in layout -->
</x-layouts.layout>

<!-- Method 3: Literal value -->
<x-layouts.layout title="My Page">
    <!-- String literal "My Page" passed as $title -->
</x-layouts.layout>
```

---

## Maintenance Benefits

### Changing Favicon
**Before**: Edit 3+ files  
**After**: Edit 1 file (layout.blade.php)

### Adding Meta Tags
**Before**: Add to 3+ files  
**After**: Add to 1 file (layout.blade.php)

### Updating CSS/JS
**Before**: @vite() in 3+ files  
**After**: @vite() in 1 file (layout.blade.php)

### CSS Framework Change
**Before**: Change imports in 3+ files  
**After**: Change imports in 1 file (layout.blade.php)

---

## Summary

```
                  ┌─────────────────────┐
                  │  layout.blade.php   │  Single source of truth
                  │  (Master template)  │  for HTML structure
                  └─────────────────────┘
                           ↑
         ┌─────────────────┼─────────────────┐
         │                 │                 │
    landing-page      profile.blade      email-verified
    .blade.php         .php               .blade.php
    
    ✅ Each page focuses ONLY on its content
    ✅ Layout provides structure & resources
    ✅ DRY principle: No duplication
    ✅ Easy to maintain: Change once, affects all
```

This is professional, scalable architecture! 🎉
