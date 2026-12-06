@extends('layouts.app', ['title' => __('Dashboard')])

@section('content')
    @php($profileImages = app(\App\Services\ProfileImages::class))
    <main class="min-h-[calc(100vh-4rem)] bg-zinc-50 px-4 py-10 text-zinc-900 dark:bg-zinc-950 dark:text-zinc-100 sm:px-6 lg:px-8">
        <div class="mx-auto flex w-full max-w-3xl flex-col gap-6">
            <header class="flex flex-col gap-1">
                <a href="{{ route('home') }}" class="mb-2 w-fit text-xs font-medium text-zinc-600 hover:text-zinc-950 dark:text-zinc-400 dark:hover:text-white">
                    &larr; Back to Home
                </a>
                <h1 class="text-2xl font-semibold tracking-tight">Edit your profile</h1>
                <p class="text-xs leading-5 text-zinc-600 dark:text-zinc-400">Update the details and social links shown on your profile.</p>
            </header>

            @if (session('success'))
                <p role="status" class="rounded-md border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800 dark:border-green-900 dark:bg-green-950 dark:text-green-200">
                    {{ session('success') }}
                </p>
            @endif

            @if (session('warning'))
                <p role="alert" class="rounded-md border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-950 dark:border-amber-800 dark:bg-amber-950 dark:text-amber-100">{{ session('warning') }}</p>
            @endif
            @if ($errors->has('confirmation') || $errors->has('password'))
                <p role="alert" class="rounded-md border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-800 dark:border-red-800 dark:bg-red-950 dark:text-red-200">{{ $errors->first('confirmation') ?: $errors->first('password') }}</p>
            @endif

            <div role="note" class="rounded-md border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-950 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-100">
                If your password was provided to you or is based on your name, change it to a unique password.
                <a href="{{ route('security.edit') }}" class="font-semibold underline underline-offset-2">Change password</a>
            </div>

            <section class="flex flex-col gap-4 rounded-md border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-800 dark:bg-zinc-900 sm:p-6">
                <div>
                    <h2 class="text-base font-semibold">Home page visibility</h2>
                    <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">
                        {{ $user->is_listed ? 'Your profile is set to appear on the home page once it is complete.' : 'Your profile is not listed on the home page.' }}
                        Direct profile links still work when it is unlisted.
                    </p>
                    @if ($user->is_hidden_by_admin)
                        <p class="mt-2 text-sm text-amber-700 dark:text-amber-300">An administrator has hidden your listing. Contact them to restore it.</p>
                    @endif
                </div>
                <form method="POST" action="{{ route('dashboard.listing') }}">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="is_listed" value="{{ $user->is_listed ? '0' : '1' }}">
                    <button type="submit" class="rounded-md border border-zinc-300 px-4 py-2 text-sm font-medium hover:bg-zinc-100 focus-visible:outline-2 focus-visible:outline-offset-2 dark:border-zinc-700 dark:hover:bg-zinc-800">
                        {{ $user->is_listed ? 'Remove from home page' : 'Show on home page' }}
                    </button>
                </form>
            </section>

            @if ($managedUsers !== null)
                <section class="flex flex-col gap-4 rounded-md border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-800 dark:bg-zinc-900 sm:p-6">
                    <div>
                        <h2 class="text-base font-semibold">Manage user listings</h2>
                        <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">Hide or restore listings without deleting accounts. Direct profile links still work.</p>
                    </div>
                    <div class="rounded-md border border-zinc-200 p-4 dark:border-zinc-700">
                        <h3 class="font-semibold">Registration: {{ $registrationOpen ? 'Open' : 'Closed' }}</h3>
                        <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">When open, anyone can register. Closing registration does not affect existing accounts.</p>
                        <form method="POST" action="{{ route('dashboard.registration') }}" class="mt-3">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="registration_open" value="{{ $registrationOpen ? '0' : '1' }}">
                            <button type="submit" class="rounded-md border border-zinc-300 px-3 py-2 text-sm font-medium hover:bg-zinc-100 dark:border-zinc-700 dark:hover:bg-zinc-800">{{ $registrationOpen ? 'Close registration' : 'Open registration' }}</button>
                        </form>
                    </div>
                    @forelse ($managedUsers as $managedUser)
                        <div class="flex flex-col gap-3 border-t border-zinc-200 pt-4 dark:border-zinc-800 sm:flex-row sm:items-center sm:justify-between">
                            <div class="min-w-0">
                                <p class="wrap-break-word font-medium">{{ $managedUser->name }}</p>
                                <p class="break-all text-sm text-zinc-600 dark:text-zinc-400">{{ $managedUser->email }}</p>
                                <p class="mt-1 text-xs text-zinc-600 dark:text-zinc-400">
                                    {{ $managedUser->is_hidden_by_admin ? 'Hidden by administrator' : ($managedUser->is_listed ? 'Student allows listing' : 'Unlisted by student') }}
                                </p>
                                @if (filled($managedUser->bio))
                                    <a href="{{ route('profile.student', $managedUser) }}" class="mt-1 inline-block text-sm underline underline-offset-2">View profile</a>
                                @endif
                            </div>
                            <div class="flex shrink-0 flex-col gap-2">
                            <form method="POST" action="{{ route('dashboard.users.listing', $managedUser) }}">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="is_hidden_by_admin" value="{{ $managedUser->is_hidden_by_admin ? '0' : '1' }}">
                                <button type="submit" class="rounded-md border border-zinc-300 px-3 py-2 text-sm font-medium hover:bg-zinc-100 focus-visible:outline-2 focus-visible:outline-offset-2 dark:border-zinc-700 dark:hover:bg-zinc-800">
                                    {{ $managedUser->is_hidden_by_admin ? 'Restore listing' : 'Hide listing' }}
                                </button>
                            </form>
                            <button type="button" class="text-sm text-red-700 hover:text-red-800 dark:text-red-400 dark:hover:text-red-300" onclick="document.getElementById('delete-modal-{{ $managedUser->id }}').showModal();">Delete account</button>
                            
                            <dialog id="delete-modal-{{ $managedUser->id }}" class="rounded-lg border border-zinc-200 shadow-lg dark:border-zinc-700 dark:bg-zinc-900">
                                <div class="p-6">
                                    <h2 class="text-lg font-semibold text-red-700 dark:text-red-400">Delete account?</h2>
                                    <p class="mt-2 text-sm text-zinc-600 dark:text-zinc-400">This action is permanent and will remove:</p>
                                    <ul class="mt-2 list-inside list-disc text-sm text-zinc-600 dark:text-zinc-400">
                                        <li>{{ $managedUser->name }}'s account</li>
                                        <li>Project information</li>
                                        <li>Saved images</li>
                                    </ul>
                                    
                                    <form method="POST" action="{{ route('dashboard.users.delete', $managedUser) }}" class="mt-6 flex flex-col gap-3">
                                        @csrf
                                        @method('DELETE')
                                        
                                        <div class="flex flex-col gap-2">
                                            <label class="text-xs font-medium">Your password</label>
                                            <input type="password" name="password" autocomplete="current-password" required class="rounded-md border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                                        </div>
                                        
                                        <div class="flex flex-col gap-2">
                                            <label class="text-xs font-medium">Type <code class="rounded bg-zinc-100 px-1 font-mono dark:bg-zinc-800">DELETE</code> to confirm</label>
                                            <input type="text" name="confirmation" pattern="DELETE" required class="rounded-md border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                                        </div>
                                        
                                        <div class="mt-4 flex gap-2">
                                            <button type="submit" class="flex-1 rounded-md bg-red-700 px-3 py-2 text-sm font-medium text-white hover:bg-red-800">Permanently delete</button>
                                            <button type="button" class="flex-1 rounded-md border border-zinc-300 px-3 py-2 text-sm font-medium hover:bg-zinc-100 dark:border-zinc-700 dark:hover:bg-zinc-800" onclick="document.getElementById('delete-modal-{{ $managedUser->id }}').close();">Cancel</button>
                                        </div>
                                    </form>
                                </div>
                            </dialog>
                            </div>
                        </div>
                    @empty
                        <p class="text-sm text-zinc-600 dark:text-zinc-400">No other users yet.</p>
                    @endforelse
                </section>
            @endif

            <form method="POST" action="{{ route('dashboard.store') }}" enctype="multipart/form-data" @if ($profileImages->usesDirectUploads()) data-direct-upload-url="{{ route('dashboard.upload-url') }}" @endif class="flex flex-col gap-6">
                @csrf

                <section class="flex flex-col gap-5 rounded-md border border-zinc-200 bg-white p-5 shadow-sm shadow-zinc-950/5 dark:border-zinc-800 dark:bg-zinc-900 sm:p-6">
                    <div class="flex flex-col gap-1 border-b border-zinc-100 pb-4 dark:border-zinc-800">
                        <h2 class="text-base font-semibold">Profile</h2>
                        <p class="text-xs leading-5 text-zinc-600 dark:text-zinc-400">To appear on the home page, add a bio, profile picture, three to six desktop previews, and both portfolio links. Include a project description when saving your profile.</p>
                    </div>

                    <div class="flex flex-col gap-2" data-image-crop data-crop-ratio="1:1" data-crop-source="{{ $user->profile_photo_path ? $profileImages->url($user->profile_photo_path) : '' }}">
                        
                    <!-- Profile Picture -->
                    <label for="profile_photo" class="text-sm font-medium">Profile picture</label>
                        @if ($user->profile_photo_path)
                            <img data-crop-current src="{{ $profileImages->url($user->profile_photo_path) }}" alt="Current profile picture" class="h-20 w-20 rounded-full object-cover" />
                        @endif
                        <input 
                            id="profile_photo" name="profile_photo" type="file" accept="image/jpeg,image/png,image/webp" 
                            class="w-full min-w-0 rounded-md border border-zinc-300 bg-white p-1.5 text-xs text-zinc-600 file:mr-3 file:rounded-md file:border-0 file:bg-zinc-100 file:px-3 file:py-1.5 file:text-xs file:font-medium file:text-zinc-700 hover:file:bg-zinc-200 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-zinc-500 dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-400 dark:file:bg-zinc-800 dark:file:text-zinc-200 dark:hover:file:bg-zinc-700"
                        />
                        <p class="text-xs leading-5 text-zinc-600 dark:text-zinc-400">JPEG, PNG or WebP, up to 2 MB. Leave empty to keep your current picture.</p>
                        @php($cropId = 'profile_photo')
                        @php($cropType = 'profile')
                        <button type="button" data-crop-edit hidden class="w-fit rounded-md border border-zinc-300 px-3 py-1.5 text-xs dark:border-zinc-700">{{ __('Adjust current crop') }}</button>
                        <div data-crop-editor hidden class="flex flex-col gap-4 rounded-md border border-zinc-200 p-3 dark:border-zinc-700">
                            <p class="text-sm font-medium">Adjust crop</p>
                            <p class="text-xs text-zinc-500">Use the sliders or enter a percentage to adjust the crop. Saving replaces the image; upload the original again to restore cropped-out areas.</p>
                            <div @class(['grid gap-4', 'sm:grid-cols-[8rem_minmax(0,1fr)] sm:items-center' => $cropType === 'profile'])>
                                <canvas data-crop-canvas role="img" aria-label="Crop preview" @class(['w-full bg-zinc-200 ring-1 ring-zinc-200 dark:bg-zinc-800 dark:ring-zinc-700', 'max-w-32 rounded-full' => $cropType === 'profile', 'max-w-32 rounded-md' => $cropType === 'mobile', 'rounded-md' => $cropType === 'desktop'])></canvas>
                                <div class="flex min-w-0 flex-col gap-3">
                                    @foreach (['zoom' => ['Zoom', 100, 300, 100], 'horizontal' => ['Horizontal position', 0, 100, 50], 'vertical' => ['Vertical position', 0, 100, 50]] as $axis => [$label, $minimum, $maximum, $value])
                                        <div data-crop-setting>
                                            <div class="flex items-center justify-between gap-2">
                                                <label for="{{ $cropId }}-{{ $axis }}" class="text-sm font-medium">{{ $label }}</label>
                                                <div class="flex shrink-0 items-center gap-1">
                                                    <input type="number" data-crop-percentage aria-label="{{ $label }} percentage" aria-describedby="{{ $cropId }}-{{ $axis }}-error" min="{{ $minimum }}" max="{{ $maximum }}" step="0.01" value="{{ $value }}" required disabled class="w-20 rounded-md border border-zinc-300 bg-white px-2 py-1 text-right text-xs dark:border-zinc-700 dark:bg-zinc-950">
                                                    <span aria-hidden="true" class="text-xs">%</span>
                                                </div>
                                            </div>
                                            <input id="{{ $cropId }}-{{ $axis }}" data-crop-{{ $axis }} type="range" min="{{ $axis === 'zoom' ? 1 : 0 }}" max="{{ $axis === 'zoom' ? 3 : 100 }}" step="any" value="{{ $axis === 'zoom' ? 1 : $value }}" aria-valuetext="{{ $value }}%" class="crop-range w-full">
                                            <p id="{{ $cropId }}-{{ $axis }}-error" data-crop-percentage-error role="status" hidden class="text-xs text-red-600">Enter a value from {{ $minimum }} to {{ $maximum }}, with up to two decimal places.</p>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                            <button type="button" data-crop-cancel class="w-fit text-xs underline">Cancel crop</button>
                        </div>
                        <p data-crop-error role="alert" hidden class="text-sm text-red-600"></p>
                        <button type="button" data-crop-dismiss hidden class="w-fit text-xs underline">Discard crop</button>
                        @error('profile_photo')
                            <p class="text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="grid gap-5 sm:grid-cols-2">
                        <div class="flex min-w-0 flex-col gap-2">
                            <label for="name" class="text-sm font-medium">Name</label>
                            <input
                                id="name"
                                name="name"
                                type="text"
                                value="{{ old('name', $user->name) }}"
                                autocomplete="name"
                                required
                                class="w-full rounded-md border border-zinc-300 bg-white px-3 py-2 text-sm text-zinc-900 outline-none transition focus:border-zinc-500 focus:ring-2 focus:ring-zinc-500/20 dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100 dark:focus:border-zinc-500"
                            />
                            @error('name')
                                <p class="text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="flex min-w-0 flex-col gap-2">
                            <label for="block" class="text-sm font-medium">Block</label>
                            <select id="block" name="block" required class="w-full rounded-md border border-zinc-300 bg-white px-3 py-2 text-sm text-zinc-900 outline-none transition focus:border-zinc-500 focus:ring-2 focus:ring-zinc-500/20 dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100 dark:focus:border-zinc-500">
                                <option value="">Select a block</option>
                                <option value="BSCS-2A" @selected(old('block', $user->block) === 'BSCS-2A')>BS Computer Science 2A</option>
                            </select>
                            @error('block')
                                <p class="text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="flex flex-col gap-2">
                        <label for="bio" class="text-sm font-medium">Bio</label>
                        <textarea id="bio" name="bio" rows="4" maxlength="2000" class="w-full resize-none rounded-md border border-zinc-300 bg-white px-3 py-2 text-sm text-zinc-900 outline-none transition focus:border-zinc-500 focus:ring-2 focus:ring-zinc-500/20 dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100 dark:focus:border-zinc-500">{{ old('bio', $user->bio) }}</textarea>
                        @error('bio')
                            <p class="text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                        @enderror
                    </div>
                    <div class="flex flex-col gap-2">
                        <label for="project_description" class="text-sm font-medium">Project description</label>
                        <textarea id="project_description" name="project_description" rows="4" maxlength="2000" required class="w-full resize-none rounded-md border border-zinc-300 bg-white px-3 py-2 text-sm text-zinc-900 outline-none transition focus:border-zinc-500 focus:ring-2 focus:ring-zinc-500/20 dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100 dark:focus:border-zinc-500">{{ old('project_description', $user->project_description) }}</textarea>
                        <p class="text-xs leading-5 text-zinc-600 dark:text-zinc-400">Briefly describe your portfolio project.</p>
                        @error('project_description')
                            <p class="text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                        @enderror
                    </div>
                </section>
                
                {{-- Form for Repository Link and Deployed Site --}}
                <section class="flex flex-col gap-5 rounded-md border border-zinc-200 bg-white p-5 shadow-sm shadow-zinc-950/5 dark:border-zinc-800 dark:bg-zinc-900 sm:p-6">
                    <div class="flex flex-col gap-1 border-b border-zinc-100 pb-4 dark:border-zinc-800">
                        <h2 class="text-base font-semibold">Portfolio links</h2>
                        <p class="text-xs leading-5 text-zinc-600 dark:text-zinc-400">Provide your public GitHub repository and the URL of your deployed portfolio.</p>
                    </div>
                    <div class="grid gap-5 sm:grid-cols-2">
                        @foreach (['portfolio_repository_url' => 'Portfolio repository', 'portfolio_site_url' => 'Deployed portfolio'] as $field => $label)
                            <div class="flex min-w-0 flex-col gap-2">
                                <label for="{{ $field }}" class="text-sm font-medium">{{ $label }}</label>
                                <input id="{{ $field }}" name="{{ $field }}" type="url" required maxlength="2048" value="{{ old($field, $user->{$field}) }}" placeholder="https://..." class="w-full min-w-0 rounded-md border border-zinc-300 bg-white px-3 py-2 text-sm text-zinc-900 outline-none transition placeholder:text-zinc-400 focus:border-zinc-500 focus:ring-2 focus:ring-zinc-500/20 dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100 dark:placeholder:text-zinc-500" />
                                @error($field)
                                    <p class="text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                                @enderror
                            </div>
                        @endforeach
                    </div>
                </section>

                {{-- Form for Image Upload --}}
                <section class="flex flex-col gap-5 rounded-md border border-zinc-200 bg-white p-5 shadow-sm shadow-zinc-950/5 dark:border-zinc-800 dark:bg-zinc-900 sm:p-6">
                    <div class="flex flex-col gap-1 border-b border-zinc-100 pb-4 dark:border-zinc-800">
                        <h2 class="text-base font-semibold">
                            Portfolio previews
                        </h2>
                        <p class="text-xs leading-5 text-zinc-600 dark:text-zinc-400">
                            Upload three to six desktop previews. The first three are required; the last three are optional. JPEG, PNG or WebP, up to 2 MB each. Adjust the crop to fit the screen.
                        </p>
                        <p class="text-xs leading-5 text-zinc-600 dark:text-zinc-400">
                            Leave an existing preview empty to keep it.
                        </p>
                    </div>
                    
                    @foreach (range(1, 6) as $index)
                        <fieldset class="min-w-0 rounded-md border border-zinc-200 bg-zinc-50/60 p-4 dark:border-zinc-700 dark:bg-zinc-950/40">
                            
                            <legend class="px-1 text-sm font-semibold">
                                Preview {{ $index }}{{ $index <= 3 ? ' (required)' : ' (optional)' }}
                            </legend>

                            @php($slot = 'desktop_'.$index)

                            <div class="flex min-w-0 flex-col gap-2" data-image-crop data-crop-ratio="16:9" data-crop-source="{{ filled($user->preview_images[$slot] ?? null) ? $profileImages->url($user->preview_images[$slot]) : '' }}">
                                <label for="preview-{{ $slot }}" class="text-sm font-medium">Desktop (16:9)</label>
                                
                                @if (filled($user->preview_images[$slot] ?? null))
                                    <img 
                                        data-crop-current 
                                        src="{{ $profileImages->url($user->preview_images[$slot]) }}"
                                        alt="Current desktop preview {{ $index }}" 
                                        class="aspect-video w-full rounded-md object-cover" 
                                    />
                                @endif

                                <input 
                                    id="preview-{{ $slot }}" 
                                    name="previews[{{ $slot }}]" 
                                    type="file" accept="image/jpeg,image/png,image/webp" 
                                    @required($index <= 3 && blank($user->preview_images[$slot] ?? null)) 
                                    class="w-full min-w-0 rounded-md border border-zinc-300 bg-white p-1.5 text-xs text-zinc-600 file:mr-3 file:rounded-md file:border-0 file:bg-zinc-100 file:px-3 file:py-1.5 file:text-xs file:font-medium file:text-zinc-700 hover:file:bg-zinc-200 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-zinc-500 dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-400 dark:file:bg-zinc-800 dark:file:text-zinc-200 dark:hover:file:bg-zinc-700"
                                />

                                @php($cropId = 'preview-'.$slot)

                                <button 
                                    type="button" 
                                    data-crop-edit hidden 
                                    class="w-fit rounded-md border border-zinc-300 px-3 py-1.5 text-xs dark:border-zinc-700"
                                >
                                    Adjust current crop
                                </button>
                                
                                <div data-crop-editor hidden class="flex flex-col gap-4 rounded-md border border-zinc-200 p-3 dark:border-zinc-700">
                                    <p class="text-sm font-medium">Adjust crop</p>
                                    <p class="text-xs text-zinc-500">Use the sliders or enter a percentage to adjust the crop. Saving replaces the image; upload the original again to restore cropped-out areas.</p>
                                    <div class="grid gap-4">
                                        <canvas data-crop-canvas role="img" aria-label="Crop preview" class="w-full rounded-md bg-zinc-200 ring-1 ring-zinc-200 dark:bg-zinc-800 dark:ring-zinc-700"></canvas>
                                        <div class="flex min-w-0 flex-col gap-3">
                                            @foreach (['zoom' => ['Zoom', 100, 300, 100], 'horizontal' => ['Horizontal position', 0, 100, 50], 'vertical' => ['Vertical position', 0, 100, 50]] as $axis => [$label, $minimum, $maximum, $value])
                                                <div data-crop-setting>
                                                    <div class="flex items-center justify-between gap-2">
                                                        <label for="{{ $cropId }}-{{ $axis }}" class="text-sm font-medium">{{ $label }}</label>
                                                        <div class="flex shrink-0 items-center gap-1">
                                                            <input type="number" data-crop-percentage aria-label="{{ $label }} percentage" aria-describedby="{{ $cropId }}-{{ $axis }}-error" min="{{ $minimum }}" max="{{ $maximum }}" step="0.01" value="{{ $value }}" required disabled class="w-20 rounded-md border border-zinc-300 bg-white px-2 py-1 text-right text-xs dark:border-zinc-700 dark:bg-zinc-950">
                                                            <span aria-hidden="true" class="text-xs">%</span>
                                                        </div>
                                                    </div>
                                                    <input id="{{ $cropId }}-{{ $axis }}" data-crop-{{ $axis }} type="range" min="{{ $axis === 'zoom' ? 1 : 0 }}" max="{{ $axis === 'zoom' ? 3 : 100 }}" step="any" value="{{ $axis === 'zoom' ? 1 : $value }}" aria-valuetext="{{ $value }}%" class="crop-range w-full">
                                                    <p id="{{ $cropId }}-{{ $axis }}-error" data-crop-percentage-error role="status" hidden class="text-xs text-red-600">Enter a value from {{ $minimum }} to {{ $maximum }}, with up to two decimal places.</p>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                    <button type="button" data-crop-cancel class="w-fit text-xs underline">Cancel crop</button>
                                </div>
                                <p data-crop-error role="alert" hidden class="text-sm text-red-600"></p>
                                <button type="button" data-crop-dismiss hidden class="w-fit text-xs underline">Discard crop</button>
                                @error('previews.'.$slot)
                                    <p class="text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                                @enderror
                            </div>
                        </fieldset>
                    @endforeach
                </section>

                <section class="flex flex-col gap-5 rounded-md border border-zinc-200 bg-white p-5 shadow-sm shadow-zinc-950/5 dark:border-zinc-800 dark:bg-zinc-900 sm:p-6">
                    <div class="flex flex-col gap-1 border-b border-zinc-100 pb-4 dark:border-zinc-800">
                        <h2 class="text-base font-semibold">Social links</h2>
                        <p class="text-xs leading-5 text-zinc-600 dark:text-zinc-400">Add the links you want people to find. Leave a field blank to remove it.</p>
                    </div>

                    <div class="grid gap-5 sm:grid-cols-2">
                        @foreach ($socialPlatforms as $platform => $label)
                            @php($fieldId = 'social-'.$platform)
                            <div class="flex flex-col gap-2">
                                <label for="{{ $fieldId }}" class="text-sm font-medium">{{ $label }}</label>
                                <input
                                    id="{{ $fieldId }}"
                                    name="socials[{{ $platform }}]"
                                    type="{{ $platform === 'email' ? 'email' : 'url' }}"
                                    value="{{ old('socials.'.$platform, $socials[$platform] ?? '') }}"
                                    placeholder="{{ $platform === 'email' ? 'you@example.com' : 'https://...' }}"
                                    autocomplete="{{ $platform === 'email' ? 'email' : 'url' }}"
                                    class="w-full rounded-md border border-zinc-300 bg-white px-3 py-2 text-sm text-zinc-900 outline-none transition placeholder:text-zinc-400 focus:border-zinc-500 focus:ring-2 focus:ring-zinc-500/20 dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100 dark:placeholder:text-zinc-500 dark:focus:border-zinc-500"
                                />
                                @error('socials.'.$platform)
                                    <p class="text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                                @enderror
                            </div>
                        @endforeach
                    </div>
                </section>

                <div class="flex justify-end">
                    <button type="submit" class="rounded-md bg-zinc-900 px-4 py-2.5 text-sm font-medium text-white transition hover:bg-zinc-700 focus:outline-none focus:ring-2 focus:ring-zinc-500 focus:ring-offset-2 dark:bg-zinc-100 dark:text-zinc-900 dark:hover:bg-white dark:focus:ring-offset-zinc-950">
                        Save changes
                    </button>
                </div>
            </form>
        </div>
    </main>
@endsection
