<form method="POST" action="{{ route('interface.locale') }}" class="flex items-center gap-2">
    @csrf
    <label class="sr-only" for="farzad-interface-locale">{{ __('interface.language') }}</label>
    <select name="locale" id="farzad-interface-locale" class="rounded-md border-gray-300 text-sm dark:bg-gray-800">
        <option value="fa" lang="fa" @selected(app()->getLocale() === 'fa')>فارسی</option>
        <option value="en" lang="en" @selected(app()->getLocale() === 'en')>English</option>
    </select>
    <button class="rounded-md px-2 py-1 text-sm font-medium" type="submit">{{ __('interface.apply') }}</button>
</form>
