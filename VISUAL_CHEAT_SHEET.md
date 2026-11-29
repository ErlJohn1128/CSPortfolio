# 📋 Layout System - Visual Cheat Sheet

> Historical guide: the component diagram below has been replaced by ordinary Blade layouts and sections.

## 🎯 The Big Picture

```
┌──────────────────────────────────────────────────────┐
│                 BLADE LAYOUT SYSTEM                   │
│                   (Template Engine)                   │
└──────────────────────────────────────────────────────┘
            ↓
    ┌───────────────────────────────────┐
    │   layout.blade.php (MASTER)       │
    │  ┌─────────────────────────────┐  │
    │  │ <!DOCTYPE html>             │  │
    │  │ <html>                      │  │
    │  │  <head>                     │  │
    │  │   <meta charset>            │  │
    │  │   <meta viewport>           │  │
    │  │   <title>{{ $title }} ...</title> │
    │  │   <link favicon>            │  │
    │  │   @fonts                    │  │
    │  │   @vite(css, js)            │  │
    │  │   @include(dark mode)       │  │
    │  │  </head>                    │  │
    │  │  <body>                     │  │
    │  │   {{ $slot }}  ← PLACEHOLDER│  │
    │  │  </body>                    │  │
    │  │ </html>                     │  │
    │  └─────────────────────────────┘  │
    └───────────────────────────────────┘
            ↑         ↑          ↑
            │         │          │
      ┌─────┴─────┬───┴───┬──────┴─────┐
      ↓           ↓       ↓            ↓
    landing    profile  email-       terms-
    page       page     verified    conditions
    (content)  (content) (content)   (ready)
```

---

## 🔄 How Data Flows

```
CONTROLLER/ROUTE
       ↓
  Creates view with data:
  view('landing-page', [
    'title' => 'Home',
    'users' => User::all(),
    ...
  ])
       ↓
LANDING-PAGE TEMPLATE
       ↓
  <x-layouts.layout :$title>
    <div>{{ $users->count() }} users</div>
  </x-layouts.layout>
       ↓
LAYOUT TEMPLATE (layout.blade.php)
       ↓
  <!DOCTYPE html>
  <html>
   <head>
    <title>{{ $title }} - CSPortfolio</title>  ← From controller
    ... CSS, JS, fonts ...
   </head>
   <body>
    {{ $slot }}  ← Becomes the landing-page content
   </body>
  </html>
       ↓
BROWSER RECEIVES
       ↓
  <!DOCTYPE html>
  <html>
   <head>
    <title>Home - CSPortfolio</title>
    ... CSS, JS, fonts ...
   </head>
   <body>
    <div>142 users</div>  ← From landing-page
   </body>
  </html>
```

---

## 📝 Blade Syntax Quick Reference

### Component Tag
```blade
<x-layouts.layout>
  content
</x-layouts.layout>

<x-   = Component prefix
layouts = Folder
layout = File (layout.blade.php)
```

### Pass Variables
```blade
<!-- Shorthand -->
<x-layouts.layout :$title>

<!-- Explicit -->
<x-layouts.layout :title="$pageTitle">

<!-- Literal -->
<x-layouts.layout title="My Page">

<!-- Multiple -->
<x-layouts.layout :$title :$description :$user>
```

### Inside Component
```blade
<!-- Parent (layout.blade.php) -->
<title>{{ $title }}</title>  ← Use passed variable
{{ $slot }}                  ← Child content goes here

<!-- Child (page.blade.php) -->
<x-layouts.layout :$title>
  <div>Child content (becomes $slot)</div>
</x-layouts.layout>
```

---

## 🎯 Real-World Mapping

### Your Project

```
Route/Controller
  ↓ sends data
View (landing-page.blade.php)
  ↓ uses component
Layout (layout.blade.php)
  ↓ wraps with HTML
Browser (shows complete page)

─────────────────────────────

Example:
Route::get('/', function () {
    return view('landing-page', [
        'title' => 'Home',      ← Sent here
        'users' => User::all(),
    ]);
});

landing-page.blade.php:
<x-layouts.layout :$title>  ← Received here
  <div>Show {{ count($users) }} users</div>
</x-layouts.layout>

layout.blade.php:
<html>
  <head>
    <title>{{ $title }} - CSPortfolio</title>  ← Used here
  </head>
  <body>
    {{ $slot }}  ← Child content inserted here
  </body>
</html>
```

---

## 🔧 Configuration Overview

### Head Section Elements

```
<head>
  │
  ├─ Meta Tags (Tell browser about page)
  │  ├─ <meta charset="utf-8">
  │  │   └─ Character encoding (international support)
  │  │
  │  ├─ <meta name="viewport" content="...">
  │  │   └─ Mobile responsiveness
  │  │
  │  └─ <meta name="referrer" content="no-referrer">
  │      └─ Privacy (referrer handling)
  │
  ├─ Title (Browser tab text & search results)
  │  └─ <title>{{ $title }} - CSPortfolio</title>
  │
  ├─ Favicon (Browser tab icon)
  │  └─ <link rel="icon" href="...favicon.svg">
  │
  ├─ Fonts (Typography)
  │  └─ @fonts
  │
  ├─ Assets (CSS & JavaScript)
  │  └─ @vite(['resources/css/app.css', 'resources/js/app.js'])
  │
  └─ Styling (Dark mode support)
     └─ @include('partials.appearance')
```

---

## 📊 File Comparison

### BEFORE (Duplicate Code)
```
landing-page.blade.php (341 lines)
  <!DOCTYPE html>
  <html>
  <head>
    <meta charset>
    <meta viewport>
    <title>Home - CSPortfolio</title>
    <link favicon>
    @fonts
    @vite(css, js)
    @include(appearance)
  </head>
  <body>
    ... 300 lines of content ...
  </body>
  </html>

profile.blade.php (155 lines)
  <!DOCTYPE html>
  <html>
  <head>
    <meta charset>
    <meta viewport>
    <title>Profile - CSPortfolio</title>
    <link favicon>
    @fonts
    @vite(css, js)
    @include(appearance)
  </head>
  <body>
    ... 125 lines of content ...
  </body>
  </html>

email-verified.blade.php (12 lines)
  <!DOCTYPE html>
  <html>
  <head>
    <meta charset>
    <meta viewport>
    <title>Email Verified - CSPortfolio</title>
    <link favicon>
    @vite(css, js)
    @include(appearance)
  </head>
  <body>
    ... 2 lines of content ...
  </body>
  </html>

TOTAL: 508 lines (lots of repetition!)
```

### AFTER (DRY)
```
layout.blade.php (20 lines) ← SHARED
  <!DOCTYPE html>
  <html>
  <head>
    <meta charset>
    <meta viewport>
    <title>{{ $title }} - CSPortfolio</title>
    <link favicon>
    @fonts
    @vite(css, js)
    @include(appearance)
  </head>
  <body>
    {{ $slot }}
  </body>
  </html>

landing-page.blade.php (165 lines)
  <x-layouts.layout :$title>
    ... 165 lines of CONTENT ONLY ...
  </x-layouts.layout>

profile.blade.php (82 lines)
  <x-layouts.layout :$title>
    ... 82 lines of CONTENT ONLY ...
  </x-layouts.layout>

email-verified.blade.php (10 lines)
  <x-layouts.layout :title="...">
    ... 10 lines of CONTENT ONLY ...
  </x-layouts.layout>

TOTAL: 277 lines (45% less with zero duplication!)
```

---

## ✅ Implementation Checklist

### For Every New Page

- [ ] Create `resources/views/my-page.blade.php`
- [ ] Wrap content with `<x-layouts.layout :$title>`
- [ ] Send `$title` from controller/route
- [ ] Don't add `<!DOCTYPE>`, `<html>`, `<head>`, `<body>` tags
- [ ] Only include page-specific content
- [ ] Test in browser (press Ctrl+U to view source)

### To Modify Global Settings

- [ ] Change favicon → Edit `layout.blade.php`
- [ ] Add meta tag → Edit `layout.blade.php`
- [ ] Update CSS → Edit `resources/css/app.css`
- [ ] Update JavaScript → Edit `resources/js/app.js`
- [ ] Dark mode → Edit `partials/appearance.blade.php`

---

## 🚨 Common Mistakes & Fixes

### ❌ WRONG: Duplicate <html> tags
```blade
<x-layouts.layout>
  <!DOCTYPE html>  ← DON'T ADD
  <html>           ← DON'T ADD
    <head>         ← DON'T ADD
      <!-- content -->
    </head>
    <body>         ← DON'T ADD
      <!-- content -->
    </body>
  </html>          ← DON'T ADD
</x-layouts.layout>
```

### ✅ CORRECT: Content only
```blade
<x-layouts.layout :$title>
  <!-- Your content -->
  <main>
    <h1>Welcome</h1>
  </main>
</x-layouts.layout>
```

### ❌ WRONG: Title in view
```blade
<!-- landing-page.blade.php -->
<x-layouts.layout>
  <title>Home</title>  ← WRONG (title goes in controller)
  ...
</x-layouts.layout>
```

### ✅ CORRECT: Title from controller
```php
// routes/web.php
Route::get('/', function () {
    return view('landing-page', [
        'title' => 'Home',  ← Title passed here
    ]);
});
```

```blade
<!-- landing-page.blade.php -->
<x-layouts.layout :$title>  ← Received here
  ...
</x-layouts.layout>
```

---

## 🎓 Concepts Summary

| Concept | Explanation | Location |
|---------|-------------|----------|
| **DRY** | Don't Repeat Yourself | Software principle |
| **Layout** | Master template (structure) | `layout.blade.php` |
| **Child** | Page content | `landing-page.blade.php`, etc. |
| **$slot** | Placeholder for child | In `layout.blade.php` |
| **:$title** | Pass variable to component | In child pages |
| **@fonts** | Load web fonts | In layout head |
| **@vite()** | Load CSS & JS | In layout head |
| **Component** | Reusable UI piece | `<x-layouts.layout>` |

---

## 📞 Quick Troubleshooting

| Problem | Solution |
|---------|----------|
| "Template not found" | Check file path in `x-layouts.layout` |
| Styles not loading | Run `npm run build` |
| Title shows "CSPortfolio" | Pass `$title` from controller |
| Dark mode not working | Check `@include('partials.appearance')` |
| Duplicate head tags in source | Remove `<head>` from child pages |
| Page looks broken | Make sure using `<x-layouts.layout>` |

---

## 🎯 Remember

```
Master Template (layout.blade.php)
  ├─ Has <html>, <head>, <body>
  ├─ Loads CSS, JS, fonts
  ├─ Sets up dark mode
  └─ Accepts $title

Child Pages (landing-page, profile, etc.)
  ├─ ONLY have content
  ├─ NO html tags
  ├─ Wrapped in <x-layouts.layout>
  └─ Send $title from controller

Result: Professional, maintainable code! 🚀
```
